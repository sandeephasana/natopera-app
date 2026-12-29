<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Short-lived email OTP state for the public school-registration form.
 *
 * Data layer only — issuing, verifying and rate-limiting live in
 * App\Services\RegistrationOtpService. Rows never hold the plaintext code.
 */
class RegistrationEmailOtpModel extends Model
{
    protected $table            = 'nato_registration_email_otps';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $useSoftDeletes = false;   // ephemeral by design — purged, not archived

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'attempt_hash', 'email_normalized',
        'otp_hash', 'otp_salt',
        'attempts', 'sent_at', 'expires_at',
        'verified_at', 'consumed_at', 'invalidated_at', 'invalidated_reason',
        'ip_address', 'user_agent',
    ];

    /** The newest code issued to this browser session (any state). */
    public function latestForAttempt(string $attemptHash): ?array
    {
        return $this->where('attempt_hash', $attemptHash)->orderBy('id', 'DESC')->first();
    }
}
