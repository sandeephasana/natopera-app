<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * One-time activation invitations for provisioned school admins (V1.1-007).
 *
 * Only the SHA-256 hash of the token is persisted. Data layer only — issuing,
 * validating and consuming live in InvitationService.
 */
class SchoolAdminInvitationModel extends Model
{
    protected $table            = 'nato_school_admin_invitations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $useSoftDeletes   = false;

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'user_id', 'tenant_id', 'token_hash', 'expires_at', 'used_at',
        'registration_request_id', 'created_by', 'ip_address', 'user_agent',
    ];

    protected $validationRules = [
        'user_id'    => 'required|is_natural_no_zero',
        'tenant_id'  => 'required|is_natural_no_zero',
        'token_hash' => 'required|exact_length[64]',
        'expires_at' => 'required',
    ];

    protected array $casts = [
        'id'                      => 'int',
        'user_id'                 => 'int',
        'tenant_id'               => 'int',
        'registration_request_id' => '?int',
        'created_by'              => '?int',
    ];

    /** Look up by token hash (the only lookup path — plaintext is never stored). */
    public function findByHash(string $tokenHash): ?array
    {
        return $this->where('token_hash', $tokenHash)->first();
    }

    /** The live (unused, unexpired) invitation for a user, if any. */
    public function activeForUser(int $userId): ?array
    {
        return $this->where('user_id', $userId)
                    ->where('used_at', null)
                    ->where('expires_at >', date('Y-m-d H:i:s'))
                    ->orderBy('id', 'DESC')
                    ->first();
    }

    /**
     * Invalidate every outstanding invitation for a user by expiring it.
     * Used on resend so only one invitation is ever live.
     */
    public function invalidateAllForUser(int $userId): int
    {
        $now = date('Y-m-d H:i:s');

        $this->builder()
            ->where('user_id', $userId)
            ->where('used_at', null)
            ->where('expires_at >', $now)
            ->update(['expires_at' => $now, 'updated_at' => $now]);

        return $this->db->affectedRows();
    }
}
