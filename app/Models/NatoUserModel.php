<?php

namespace App\Models;

use CodeIgniter\Model;

class NatoUserModel extends Model
{
    protected $table      = 'nato_users';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;

    // Roles that access the admin/school dashboard
    public const ADMIN_ROLES   = ['super_admin', 'school_admin', 'affiliate_admin', 'staff'];
    // Roles that have their own portal
    public const TEACHER_ROLES = ['teacher', 'asst_teacher'];

    public function authenticate(string $email, string $password, ?string $tenantSlug = null, ?array $allowedRoles = null): ?array
    {
        $builder = $this->db->table('nato_users u')
            ->select('u.*, t.name AS tenant_name, t.logo AS tenant_logo, t.slug AS tenant_slug, t.plan_id, t.type AS tenant_type, t.is_rental')
            ->join('nato_tenants t', 't.id = u.tenant_id', 'left')
            ->where('u.email', $email)
            ->where('u.status', 'active');

        if ($tenantSlug) {
            $builder->where('t.slug', $tenantSlug);
        }
        // The same email can legitimately exist across tenants/roles (uniqueness
        // is per-tenant). Scope to the portal's roles so the right row is chosen,
        // and order deterministically. A row whose password matches wins.
        if ($allowedRoles) {
            $builder->whereIn('u.role', $allowedRoles);
        }

        $candidates = $builder->orderBy('u.id', 'ASC')->get()->getResultArray();

        $user = null;
        foreach ($candidates as $row) {
            if (password_verify($password, $row['password'])) { $user = $row; break; }
        }
        if (!$user) {
            return null;
        }

        // Record last login
        $this->db->table('nato_users')->where('id', $user['id'])
            ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        return $user;
    }

    public function getById(int $id): ?array
    {
        $row = $this->db->table('nato_users u')
            // t.is_rental MUST travel with the row: setNatoSession() derives the session's is_rental from it, and the
            // remember-me restore (Auth::tryRememberMe) rebuilds a session from this method alone — without it a
            // rental affiliate came back as a plain affiliate (is_rental=0) and slipped past every rental-scope guard.
            ->select('u.*, t.name AS tenant_name, t.logo AS tenant_logo, t.slug AS tenant_slug,
                      t.type AS tenant_type, t.plan_id, t.plan_expires_at, t.is_rental')
            ->join('nato_tenants t', 't.id = u.tenant_id', 'left')
            ->where('u.id', $id)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Update a user's own profile fields.
     *
     * Writes through the query builder with an explicit whitelist: this model
     * declares no $allowedFields, so Model::update() would silently drop
     * everything, and a caller-supplied array must never be able to reach
     * `role`, `status`, `tenant_id` or `password`.
     */
    public function updateProfile(int $userId, array $data): void
    {
        $allowed = ['first_name', 'last_name', 'avatar', 'phone', 'phone_country_code'];
        $set     = array_intersect_key($data, array_flip($allowed));
        if ($set === []) {
            return;
        }
        $set['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_users')->where('id', $userId)->update($set);
    }

    /**
     * Display name for a nato_users row — the table stores first/last separately
     * but most screens want one string.
     */
    public static function displayName(array $user): string
    {
        return trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    }

    /**
     * Split a single "Full Name" input back into first/last for nato_users.
     * Everything after the first space is the surname; a single word leaves
     * last_name empty rather than guessing.
     *
     * @return array{first_name:string,last_name:string}
     */
    public static function splitName(string $full): array
    {
        $full  = trim(preg_replace('/\s+/', ' ', $full));
        $parts = explode(' ', $full, 2);
        return [
            'first_name' => $parts[0] ?? '',
            'last_name'  => $parts[1] ?? '',
        ];
    }

    public function getByEmail(string $email): ?array
    {
        $row = $this->db->table('nato_users')->where('email', $email)->get()->getRowArray();
        return $row ?: null;
    }

    public function createPasswordReset(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        // Delete any existing reset token for this user
        $this->db->table('nato_auth_tokens')
            ->where('user_id', $userId)
            ->where('type', 'reset_password')
            ->delete();
        // Insert new token (expires in 1 hour). Store only the SHA-256 hash at
        // rest — same pattern as the remember-me tokens — so a leaked DB row
        // cannot be replayed as a live reset link. The plaintext is returned
        // once, for the emailed URL only.
        $this->db->table('nato_auth_tokens')->insert([
            'user_id'    => $userId,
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
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function resetPassword(int $userId, string $newPassword): void
    {
        $this->db->table('nato_users')
            ->where('id', $userId)
            ->update(['password' => password_hash($newPassword, PASSWORD_DEFAULT)]);
        // Delete used token
        $this->db->table('nato_auth_tokens')
            ->where('user_id', $userId)
            ->where('type', 'reset_password')
            ->delete();
    }

    public function storeRememberToken(int $userId, string $selector, string $hashedValidator, string $expiry): void
    {
        $this->db->table('nato_auth_tokens')->insert([
            'user_id'    => $userId,
            'token'      => $selector . '.' . $hashedValidator,
            'type'       => 'remember',
            'expires_at' => $expiry,
        ]);
    }

    public function getRememberToken(string $selector): ?array
    {
        $rows = $this->db->table('nato_auth_tokens')
            ->where('type', 'remember')
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->like('token', $selector . '.', 'after')
            ->get()->getResultArray();

        foreach ($rows as $row) {
            [$storedSelector] = explode('.', $row['token'], 2);
            if ($storedSelector === $selector) return $row;
        }
        return null;
    }

    public function deleteRememberToken(string $selector): void
    {
        $rows = $this->db->table('nato_auth_tokens')
            ->where('type', 'remember')
            ->like('token', $selector . '.', 'after')
            ->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('nato_auth_tokens')->where('id', $row['id'])->delete();
        }
    }
}
