<?php

namespace App\Services;

use App\Models\SchoolRegistrationRequestModel;
use App\Models\SecurityEventModel;
use CodeIgniter\Events\Events;

/**
 * Creates public school-registration REQUESTS.
 *
 * Scope is deliberately narrow (V1.1-004): normalize → store → record signal →
 * announce. It creates no tenant, no school, no user, no subscription, and
 * performs no approval or provisioning.
 */
class RegistrationService
{
    private SchoolRegistrationRequestModel $requests;
    private SecurityEventService $securityEvents;

    public function __construct(?SecurityEventService $securityEvents = null)
    {
        $this->requests       = new SchoolRegistrationRequestModel();
        $this->securityEvents = $securityEvents ?? new SecurityEventService();
    }

    /**
     * Store a registration request.
     *
     * @param array $input   validated form input
     * @param array $context ip, user_agent, captcha_score, email_verified_at (set once the
     *                       address was proven by email OTP — RegistrationOtpService)
     *
     * @return array{success:bool, reference:?string, error:?string}
     */
    public function submitRegistration(array $input, array $context = []): array
    {
        $row = $this->buildRow($input, $context);

        try {
            $id = $this->requests->insert($row, true);

            if ($id === false) {
                // Model validation rejected it (e.g. the UNIQUE email guard).
                log_message('error', 'RegistrationService: insert rejected — '
                    . json_encode($this->requests->errors()));

                return [
                    'success'   => false,
                    'reference' => null,
                    'error'     => 'We could not process this registration. Please check your details and try again.',
                ];
            }
        } catch (\Throwable $e) {
            // Never leak SQL/exception detail to the visitor.
            log_message('error', 'RegistrationService::submitRegistration failed: ' . $e->getMessage());

            return [
                'success'   => false,
                'reference' => null,
                'error'     => 'We could not process this registration right now. Please try again shortly.',
            ];
        }

        $this->securityEvents->record(SecurityEventModel::TYPE_SUBMITTED, [
            'email'                   => $row['email_normalized'],
            'registration_request_id' => (int) $id,
            'reason'                  => 'registration request created',
            'metadata'                => ['reference' => $row['reference_code']],
        ]);

        \App\Models\AuditModel::record('school_registration_submitted', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => (int) $id,
            'email'       => $row['email'],
            'description' => 'Public school registration request "' . $row['school_name'] . '" received'
                           . (! empty($row['email_verified_at']) ? ' (email verified by OTP)' : ''),
        ]);

        // Post-commit announcement. The review alert to support is a listener on this event
        // (Config\Events → RegistrationNotificationService), so this service stays closed to change.
        Events::trigger('registration.submitted', [
            'id'        => (int) $id,
            'reference' => $row['reference_code'],
        ]);

        return ['success' => true, 'reference' => $row['reference_code'], 'error' => null];
    }

    /** Map validated input + request context onto the table row. */
    private function buildRow(array $input, array $context): array
    {
        $email   = trim((string) ($input['email'] ?? ''));
        $name    = trim((string) ($input['school_name'] ?? ''));
        $phone   = trim((string) ($input['phone'] ?? ''));
        $website = trim((string) ($input['website'] ?? ''));

        return [
            'reference_code' => $this->generateReference(),
            'status'         => SchoolRegistrationRequestModel::STATUS_PENDING,
            'review_status'  => SchoolRegistrationRequestModel::REVIEW_PENDING,

            'school_name' => $name,
            'email'       => $email,
            'phone'       => $phone !== '' ? $phone : null,
            'phone_country_code' => trim((string) ($input['phone_country_code'] ?? '')) ?: '+1',
            'website'     => $website !== '' ? $website : null,
            'address'     => $this->nullable($input['address'] ?? null),
            'city'        => $this->nullable($input['city'] ?? null),
            'state'       => $this->nullable($input['state'] ?? null),
            'zipcode'     => $this->nullable($input['zipcode'] ?? null),
            'country'     => $this->country($input['country'] ?? null),

            'admin_first_name' => $this->nullable($input['admin_first_name'] ?? null),
            'admin_last_name'  => $this->nullable($input['admin_last_name'] ?? null),
            // No separate admin email is collected on the public form — the
            // primary contact email is the prospective admin login.
            'admin_email'      => $email,

            'email_normalized'       => DuplicateDetectionService::normalizeEmail($email),
            'school_name_normalized' => DuplicateDetectionService::normalizeName($name),
            'phone_normalized'       => DuplicateDetectionService::normalizePhone($phone) ?: null,
            'website_normalized'     => DuplicateDetectionService::normalizeWebsite($website) ?: null,

            'ip_address'    => $context['ip'] ?? null,
            'user_agent'    => isset($context['user_agent']) ? substr((string) $context['user_agent'], 0, 255) : null,
            'captcha_score' => $context['captcha_score'] ?? null,

            // Proven by the email OTP gate before this request could be submitted. The status stays
            // 'pending' — verifying an address never activates anything.
            'email_verified_at' => $context['email_verified_at'] ?? null,

            // School type and consent flags are captured in review_notes: the
            // approved schema has no dedicated columns and this task must not
            // alter the database layer.
            'review_notes' => $this->contextNotes($input),
        ];
    }

    /** Human-quotable, collision-resistant, non-sequential (no ID leakage). */
    private function generateReference(): string
    {
        return 'REG-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private function contextNotes(array $input): string
    {
        return json_encode([
            'school_type'       => $input['school_type'] ?? null,
            'terms_accepted'    => ! empty($input['terms']),
            'marketing_consent' => ! empty($input['marketing_consent']),
            'submitted_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    private function nullable($value): ?string
    {
        $v = trim((string) ($value ?? ''));
        return $v === '' ? null : $v;
    }

    private function country($value): ?string
    {
        $v = strtoupper(trim((string) ($value ?? '')));
        return strlen($v) === 2 ? $v : null;
    }
}
