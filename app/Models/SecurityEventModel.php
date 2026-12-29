<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Append-only security/abuse signal log for the public registration funnel.
 *
 * Separate from nato_audit_logs on purpose: this table is written at bot
 * volume and read with time-window aggregations per IP to drive auto-blocking.
 * Business lifecycle events (approved/rejected) are also written to
 * nato_audit_logs, which remains the human audit trail.
 *
 * Data layer only — no detection logic, no blocking decisions.
 */
class SecurityEventModel extends Model
{
    protected $table            = 'nato_security_events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    // Append-only: events are never soft-deleted or updated.
    protected $useSoftDeletes = false;

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // no updated_at column — records are immutable

    protected $allowedFields = [
        'event_type', 'ip_address', 'user_agent', 'email',
        'registration_request_id', 'reason', 'metadata',
    ];

    protected $validationRules = [
        'event_type' => 'required|max_length[40]',
        'ip_address' => 'permit_empty|max_length[45]',
        'email'      => 'permit_empty|max_length[190]',
        'reason'     => 'permit_empty|max_length[255]',
    ];

    protected array $casts = [
        'id'                      => 'int',
        'registration_request_id' => '?int',
    ];

    // ── Security event types ─────────────────────────────────────────────
    public const TYPE_SUBMITTED          = 'registration_submitted';
    public const TYPE_CAPTCHA_PASSED     = 'captcha_passed';
    public const TYPE_CAPTCHA_FAILED     = 'captcha_failed';
    public const TYPE_HONEYPOT_TRIPPED   = 'honeypot_tripped';
    public const TYPE_DUPLICATE_ATTEMPT  = 'duplicate_attempt';
    public const TYPE_DISPOSABLE_BLOCKED = 'disposable_email_blocked';
    public const TYPE_COUNTRY_BLOCKED    = 'country_blocked';
    public const TYPE_RATE_LIMITED       = 'rate_limit_exceeded';
    public const TYPE_IP_BLOCKED         = 'ip_blocked';
    public const TYPE_EMAIL_VERIFIED     = 'email_verified';
    public const TYPE_APPROVED           = 'registration_approved';
    public const TYPE_REJECTED           = 'registration_rejected';
    // Review-center lifecycle (V1.1-005). Added as new VARCHAR values — the
    // schema deliberately avoids ENUM so new states need no DDL.
    public const TYPE_INFO_REQUESTED     = 'registration_info_requested';
    public const TYPE_ARCHIVED           = 'registration_archived';
    public const TYPE_REOPENED           = 'registration_reopened';
    // Provisioning outcomes (V1.1-006).
    public const TYPE_PROVISIONED        = 'school_provisioned';
    public const TYPE_PROVISION_FAILED   = 'school_provision_failed';
    // Activation invitations (V1.1-007).
    public const TYPE_INVITE_ISSUED      = 'invitation_issued';
    public const TYPE_INVITE_ACCEPTED    = 'invitation_accepted';
    public const TYPE_INVITE_FAILED      = 'invitation_failed';
    // Email OTP on the public form. The code itself is never recorded — only that something happened.
    public const TYPE_OTP_SENT           = 'otp_sent';
    public const TYPE_OTP_SEND_FAILED    = 'otp_send_failed';
    public const TYPE_OTP_FAILED         = 'otp_failed';
    public const TYPE_OTP_LOCKED         = 'otp_locked';

    /** Canonical event-type list with display labels. */
    public const TYPES = [
        self::TYPE_SUBMITTED          => 'Registration Submitted',
        self::TYPE_CAPTCHA_PASSED     => 'CAPTCHA Passed',
        self::TYPE_CAPTCHA_FAILED     => 'CAPTCHA Failed',
        self::TYPE_HONEYPOT_TRIPPED   => 'Honeypot Tripped',
        self::TYPE_DUPLICATE_ATTEMPT  => 'Duplicate Attempt',
        self::TYPE_DISPOSABLE_BLOCKED => 'Disposable Email Blocked',
        self::TYPE_COUNTRY_BLOCKED    => 'Country Blocked',
        self::TYPE_RATE_LIMITED       => 'Rate Limit Exceeded',
        self::TYPE_IP_BLOCKED         => 'IP Blocked',
        self::TYPE_EMAIL_VERIFIED     => 'Email Verified',
        self::TYPE_APPROVED           => 'Registration Approved',
        self::TYPE_REJECTED           => 'Registration Rejected',
        self::TYPE_INFO_REQUESTED     => 'More Information Requested',
        self::TYPE_ARCHIVED           => 'Registration Archived',
        self::TYPE_REOPENED           => 'Registration Reopened',
        self::TYPE_PROVISIONED        => 'School Provisioned',
        self::TYPE_PROVISION_FAILED   => 'Provisioning Failed',
        self::TYPE_INVITE_ISSUED      => 'Activation Invitation Issued',
        self::TYPE_INVITE_ACCEPTED    => 'Account Activated',
        self::TYPE_INVITE_FAILED      => 'Activation Attempt Rejected',
        self::TYPE_OTP_SENT           => 'Email OTP Sent',
        self::TYPE_OTP_SEND_FAILED    => 'Email OTP Send Failed',
        self::TYPE_OTP_FAILED         => 'Email OTP Incorrect',
        self::TYPE_OTP_LOCKED         => 'Email OTP Locked (too many attempts)',
    ];

    /** Types that represent a rejected/blocked attempt (abuse signals). */
    public const ABUSE_TYPES = [
        self::TYPE_CAPTCHA_FAILED,
        self::TYPE_HONEYPOT_TRIPPED,
        self::TYPE_DUPLICATE_ATTEMPT,
        self::TYPE_DISPOSABLE_BLOCKED,
        self::TYPE_COUNTRY_BLOCKED,
        self::TYPE_RATE_LIMITED,
        self::TYPE_IP_BLOCKED,
        self::TYPE_OTP_LOCKED,   // five wrong codes in a row is an abuse signal, not a typo
    ];

    // ── Query scopes (read-only helpers, no business logic) ──────────────

    /** Events for one IP since a cut-off (auto-block evaluation support). */
    public function scopeForIpSince(string $ip, string $since): array
    {
        return $this->where('ip_address', $ip)
                    ->where('created_at >=', $since)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    /** Events of a given type since a cut-off (reporting support). */
    public function scopeByTypeSince(string $type, string $since): array
    {
        return $this->where('event_type', $type)
                    ->where('created_at >=', $since)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    /** All events attached to one registration request. */
    public function forRequest(int $requestId): array
    {
        return $this->where('registration_request_id', $requestId)
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
    }
}
