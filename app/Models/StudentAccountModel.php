<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Student portal authentication (separate from staff nato_users auth).
 * A login lives in nato_student_accounts (1:1 with nato_students); remember
 * tokens reuse nato_auth_tokens via its polymorphic student_id column.
 */
class StudentAccountModel extends Model
{
    protected $table      = 'nato_student_accounts';
    protected $primaryKey = 'id';

    /**
     * Verify a student login by their Student Login ID (nato_student_accounts.username).
     * V2.0.012: students have no email — login is by username only (email-based login
     * removed). Returns a session-ready row.
     */
    public function authenticate(string $login, string $password): ?array
    {
        $row = $this->db->table('nato_student_accounts a')
            ->select('a.id AS account_id, a.password, a.status AS account_status,
                      s.id, s.tenant_id, s.first_name, s.last_name, s.student_login_id, s.photo, s.status,
                      t.name AS tenant_name, t.logo AS tenant_logo, t.is_rental')
            ->join('nato_students s', 's.id = a.student_id')
            ->join('nato_tenants t',  't.id = s.tenant_id', 'left')
            ->where('a.username', $login)
            ->get()->getRowArray();

        if (!$row || empty($row['password']) || !password_verify($password, $row['password'])) {
            return null;
        }
        if ($row['account_status'] !== 'active' || $row['status'] !== 'active') {
            return null; // deactivated account or student
        }

        $this->db->table('nato_student_accounts')->where('id', $row['account_id'])
            ->update(['last_login' => date('Y-m-d H:i:s')]);

        return $row;
    }

    /** Load a session-ready row by student id (used for remember-me / auto-login). */
    public function getByStudentId(int $studentId): ?array
    {
        $row = $this->db->table('nato_students s')
            ->select('a.id AS account_id, s.id, s.tenant_id, s.first_name, s.last_name, s.student_login_id, s.photo, s.status,
                      t.name AS tenant_name, t.logo AS tenant_logo, t.is_rental')
            ->join('nato_student_accounts a', 'a.student_id = s.id', 'left')
            ->join('nato_tenants t',          't.id = s.tenant_id', 'left')
            ->where('s.id', $studentId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Forgot / reset password (V2.0.030) — mirrors NatoUserModel's
    // email-based reset flow, keyed on student_login_id/parent_email instead.
    // Same token shape (random 32-byte hex, SHA-256-hashed at rest, 1-hour
    // expiry, nato_auth_tokens.type='reset_password') — only stored against
    // student_id instead of user_id.

    /** Look up a student by their Student Login ID, for the forgot-password flow. */
    public function getByLoginId(string $loginId): ?array
    {
        $row = $this->db->table('nato_students s')
            ->select('s.id, s.tenant_id, s.first_name, s.last_name, s.parent_email, s.student_login_id')
            ->join('nato_student_accounts a', 'a.student_id = s.id')
            ->where('a.username', $loginId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createPasswordReset(int $studentId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->table('nato_auth_tokens')
            ->where('student_id', $studentId)
            ->where('type', 'reset_password')
            ->delete();
        $this->db->table('nato_auth_tokens')->insert([
            'student_id' => $studentId,
            'token'      => hash('sha256', $token),
            'type'       => 'reset_password',
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        ]);
        return $token;
    }

    public function getValidResetToken(string $token): ?array
    {
        $row = $this->db->table('nato_auth_tokens')
            ->where('token', hash('sha256', $token))
            ->where('type', 'reset_password')
            ->where('student_id IS NOT NULL', null, false)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function resetPassword(int $studentId, string $newPassword): void
    {
        $this->db->table('nato_student_accounts')
            ->where('student_id', $studentId)
            ->update(['password' => password_hash($newPassword, PASSWORD_DEFAULT)]);
        $this->db->table('nato_auth_tokens')
            ->where('student_id', $studentId)
            ->where('type', 'reset_password')
            ->delete();
    }

    // ── Remember-me (nato_auth_tokens.student_id) ────────────────────────
    public function storeRememberToken(int $studentId, string $selector, string $hashedValidator, string $expiry): void
    {
        $this->db->table('nato_auth_tokens')->insert([
            'student_id' => $studentId,
            'token'      => $selector . '.' . $hashedValidator,
            'type'       => 'remember',
            'expires_at' => $expiry,
        ]);
    }

    public function getRememberToken(string $selector): ?array
    {
        $rows = $this->db->table('nato_auth_tokens')
            ->where('type', 'remember')->where('student_id IS NOT NULL', null, false)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getResultArray();
        foreach ($rows as $r) {
            if (strpos($r['token'], $selector . '.') === 0) return $r;
        }
        return null;
    }

    public function deleteRememberToken(string $selector): void
    {
        foreach ($this->db->table('nato_auth_tokens')->where('type', 'remember')->get()->getResultArray() as $r) {
            if (strpos($r['token'], $selector . '.') === 0) {
                $this->db->table('nato_auth_tokens')->where('id', $r['id'])->delete();
            }
        }
    }
}
