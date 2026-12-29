<?php

namespace App\Services;

use App\Libraries\EmailService;
use App\Libraries\EmailTemplate;
use App\Models\AuditModel;
use App\Models\SchoolAdminInvitationModel;
use App\Models\SecurityEventModel;

/**
 * School-admin activation invitations (V1.1-007).
 *
 * Issues a one-time, hashed, expiring token that lets a provisioned school
 * admin set their first password. Provisioning itself is untouched — this
 * service is driven by the `school.provisioned` event.
 *
 * Security model (mirrors the E018 reset/remember-me pattern):
 *   • token = 32 random bytes, hex — returned once, never stored
 *   • only SHA-256(token) is persisted
 *   • lookup by hash + hash_equals constant-time comparison
 *   • single use (used_at), time-limited, one live invitation per user
 */
class InvitationService
{
    private SchoolAdminInvitationModel $invitations;
    private SecurityEventService $securityEvents;
    private \Config\Registration $config;

    public function __construct()
    {
        $this->invitations    = new SchoolAdminInvitationModel();
        $this->securityEvents = new SecurityEventService();
        $this->config         = config('Registration');
    }

    // ── Issuing ──────────────────────────────────────────────────────────

    /**
     * Issue a fresh invitation, invalidating any outstanding one.
     *
     * @return array{success:bool, message:string, url:?string}
     */
    public function issue(int $userId, int $tenantId, ?int $registrationId = null, ?int $createdBy = null): array
    {
        $user = db_connect()->table('nato_users')
            ->select('id, tenant_id, email, first_name, last_name, status, role')
            ->where('id', $userId)->get()->getRowArray();

        if ($user === null) {
            return ['success' => false, 'message' => 'That administrator account no longer exists.', 'url' => null];
        }
        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'That administrator account is not active.', 'url' => null];
        }

        // Only one live invitation per user.
        $this->invitations->invalidateAllForUser($userId);

        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + ($this->config->invitationExpiryHours * 3600));

        $request = service('request');
        $isHttp  = $request instanceof \CodeIgniter\HTTP\IncomingRequest;

        $id = $this->invitations->insert([
            'user_id'                 => $userId,
            'tenant_id'               => $tenantId,
            'token_hash'              => hash('sha256', $token),
            'expires_at'              => $expiresAt,
            'registration_request_id' => $registrationId,
            'created_by'              => $createdBy,
            'ip_address'              => $isHttp ? $request->getIPAddress() : null,
            'user_agent'              => $isHttp ? substr((string) $request->getUserAgent(), 0, 255) : null,
        ], true);

        if ($id === false) {
            log_message('error', 'InvitationService::issue insert failed: ' . json_encode($this->invitations->errors()));
            return ['success' => false, 'message' => 'The invitation could not be created.', 'url' => null];
        }

        $url = base_url('activate/' . $token);

        $sent = $this->sendWelcomeEmail($user, $tenantId, $url, $expiresAt, (int) $id, $registrationId);

        AuditModel::record('school_admin_invitation_issued', [
            'tenant_id'   => $tenantId,
            'entity_type' => 'nato_users',
            'entity_id'   => $userId,
            'description' => 'Activation invitation issued to ' . $user['email']
                           . ' (expires ' . $expiresAt . ', email ' . ($sent ? 'sent' : 'NOT sent') . ')',
        ]);

        $this->securityEvents->record(SecurityEventModel::TYPE_INVITE_ISSUED, [
            'email'                   => $user['email'],
            'registration_request_id' => $registrationId,
            'reason'                  => 'Activation invitation issued',
            'metadata'                => [
                'user_id' => $userId, 'tenant_id' => $tenantId,
                'expires_at' => $expiresAt, 'email_sent' => $sent,
            ],
        ]);

        // SECURITY: the activation URL contains a live credential. It is only
        // ever surfaced outside the email in non-production, for local testing.
        if (! $sent && ENVIRONMENT !== 'production') {
            log_message('debug', "[dev] Activation URL for {$user['email']}: {$url}");
        }

        return [
            'success' => true,
            'message' => $sent
                ? 'Invitation sent to ' . $user['email'] . '.'
                : ((new EmailService())->isConfigured()
                    ? 'Invitation created, but the email provider did not accept the message. Use "Resend invite" to try again.'
                    : 'Invitation created, but the email could not be sent (email is not configured).'),
            'url'     => null, // never returned to the caller/UI
        ];
    }

    // ── Validation / consumption ─────────────────────────────────────────

    /**
     * Validate a plaintext token.
     *
     * @return array{valid:bool, reason:?string, invitation:?array, user:?array, tenant:?array}
     */
    public function validate(string $token): array
    {
        $fail = static fn (string $r) => ['valid' => false, 'reason' => $r, 'invitation' => null, 'user' => null, 'tenant' => null];

        if ($token === '' || ! ctype_xdigit($token)) {
            return $fail('invalid');
        }

        $row = $this->invitations->findByHash(hash('sha256', $token));
        if ($row === null) {
            return $fail('invalid');
        }

        // Constant-time confirmation (the lookup already matched, but this keeps
        // the comparison uniform and guards against future lookup changes).
        if (! hash_equals((string) $row['token_hash'], hash('sha256', $token))) {
            return $fail('invalid');
        }

        if (! empty($row['used_at'])) {
            return $fail('used');
        }
        if (strtotime((string) $row['expires_at']) < time()) {
            return $fail('expired');
        }

        $db   = db_connect();
        $user = $db->table('nato_users')
            ->select('id, tenant_id, email, first_name, last_name, status, role, must_change_password')
            ->where('id', $row['user_id'])->get()->getRowArray();

        if ($user === null || $user['status'] !== 'active') {
            return $fail('user_inactive');
        }

        $tenant = $db->table('nato_tenants')
            ->select('id, name, status, logo')
            ->where('id', $row['tenant_id'])->get()->getRowArray();

        if ($tenant === null || $tenant['status'] !== 'active') {
            return $fail('tenant_inactive');
        }

        return ['valid' => true, 'reason' => null, 'invitation' => $row, 'user' => $user, 'tenant' => $tenant];
    }

    /**
     * Consume an invitation: set the password, clear must_change_password,
     * mark the invitation used. All inside one transaction.
     *
     * @return array{success:bool, message:string}
     */
    public function activate(string $token, string $password): array
    {
        $check = $this->validate($token);
        if (! $check['valid']) {
            return ['success' => false, 'message' => $this->reasonMessage($check['reason'])];
        }

        $invitation = $check['invitation'];
        $user       = $check['user'];

        $db = db_connect();
        $db->transBegin();

        try {
            // Guard against a concurrent second submission: only claim the
            // invitation if it is still unused.
            $claimed = $db->table('nato_school_admin_invitations')
                ->where('id', $invitation['id'])
                ->where('used_at', null)
                ->update(['used_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

            if (! $claimed || $db->affectedRows() === 0) {
                throw new \RuntimeException('invitation already consumed');
            }

            $updated = $db->table('nato_users')->where('id', $user['id'])->update([
                'password'             => password_hash($password, PASSWORD_DEFAULT),
                'must_change_password' => 0,
                'email_verified'       => 1,
            ]);

            if (! $updated) {
                throw new \RuntimeException('password update failed');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('transaction reported a failed statement');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'InvitationService::activate failed: ' . $e->getMessage());

            return ['success' => false, 'message' => 'We could not activate your account. Please request a new invitation.'];
        }

        AuditModel::record('school_admin_activated', [
            'tenant_id'   => (int) $invitation['tenant_id'],
            'user_id'     => (int) $user['id'],
            'entity_type' => 'nato_users',
            'entity_id'   => (int) $user['id'],
            'description' => 'School administrator activated their account (' . $user['email'] . ')',
        ]);

        $this->securityEvents->record(SecurityEventModel::TYPE_INVITE_ACCEPTED, [
            'email'                   => $user['email'],
            'registration_request_id' => $invitation['registration_request_id'] ?? null,
            'reason'                  => 'Account activated and password set',
            'metadata'                => ['user_id' => $user['id'], 'tenant_id' => $invitation['tenant_id']],
        ]);

        return ['success' => true, 'message' => 'Your account is active. You can now sign in.'];
    }

    /** Friendly copy for each failure reason — no internals. */
    public function reasonMessage(?string $reason): string
    {
        return match ($reason) {
            'expired'         => 'This invitation link has expired. Please ask your administrator to send a new one.',
            'used'            => 'This invitation link has already been used. Try signing in, or request a new link.',
            'user_inactive'   => 'This account is no longer active. Please contact support.',
            'tenant_inactive' => 'This school is not active. Please contact support.',
            default           => 'This invitation link is not valid. Please check the link or request a new one.',
        };
    }

    /** Record a failed/blocked activation attempt. */
    public function recordFailure(string $reason, ?string $token = null): void
    {
        $this->securityEvents->record(SecurityEventModel::TYPE_INVITE_FAILED, [
            'reason'   => 'Activation attempt rejected: ' . $reason,
            // Never log the token itself — only a short fingerprint for correlation.
            'metadata' => ['token_fp' => $token ? substr(hash('sha256', $token), 0, 12) : null],
        ]);
    }

    // ── Email ────────────────────────────────────────────────────────────

    /**
     * Welcome + activation email to the administrator (admin_email) — never a password, only the
     * one-time activation link. Composed by RegistrationNotificationService (template, escaping,
     * plain-text part) and logged in nato_registration_email_log under "invite:{id}" — never the link.
     */
    private function sendWelcomeEmail(array $user, int $tenantId, string $url, string $expiresAt, int $invitationId = 0, ?int $registrationId = null): bool
    {
        try {
            $school = EmailTemplate::brandFor($tenantId);
            $notify = new RegistrationNotificationService();
            $msg    = RegistrationNotificationService::composeWelcome([
                'school_name'    => (string) $school['name'],
                'admin_name'     => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
                'admin_email'    => (string) $user['email'],
                'activation_url' => $url,
                'expires_at'     => $expiresAt,
                'hours'          => (int) $this->config->invitationExpiryHours,
            ]);

            $res = $notify->deliver($registrationId, RegistrationNotificationService::KIND_ACTIVATION,
                'invite:' . ($invitationId > 0 ? $invitationId : bin2hex(random_bytes(8))), (string) $user['email'], $msg);

            return ($res['status'] ?? '') === 'sent';
        } catch (\Throwable $e) {
            // Email must never break invitation creation.
            log_message('error', 'InvitationService::sendWelcomeEmail failed (' . get_class($e) . ')');
            return false;
        }
    }
}
