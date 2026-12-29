<?php

namespace App\Services;

use App\Models\AuditModel;
use App\Models\SchoolRegistrationRequestModel;
use App\Models\SecurityEventModel;
use App\Models\SubscriptionModel;
use App\Models\TenantModel;
use CodeIgniter\Events\Events;

/**
 * Turns an APPROVED registration request into a real tenant (V1.1-006).
 *
 * REUSE, NOT REIMPLEMENTATION: the tenant + school-admin rows are created by
 * the existing TenantModel::createSchool(), and the subscription by the
 * existing SubscriptionModel::assignPlan(). Neither is modified. This service
 * only validates, sequences, and wraps them in ONE transaction.
 *
 * SCOPE: provisioning only. No password setup, no emails, no onboarding —
 * those are V1.1-007+.
 *
 * TRANSACTION NOTE: createSchool() and assignPlan() each call
 * transStart()/transComplete() internally. CI4 nests these safely — only the
 * outermost begin/commit/rollback touches the database (BaseConnection::
 * transCommit/transRollback short-circuit while transDepth > 1) — and
 * transStrict is true by default, so an inner failure cannot be masked.
 * We still drive the outer transaction explicitly and verify each step's
 * return value rather than trusting the status flag alone.
 */
class SchoolProvisioningService
{
    private SchoolRegistrationRequestModel $requests;
    private TenantModel $tenants;
    private SubscriptionModel $subscriptions;
    private SecurityEventService $securityEvents;
    private \Config\Registration $config;
    private SignupPromotionService $promotion;

    public function __construct()
    {
        $this->requests       = new SchoolRegistrationRequestModel();
        $this->tenants        = new TenantModel();
        $this->subscriptions  = new SubscriptionModel();
        $this->securityEvents = new SecurityEventService();
        $this->config         = config('Registration');
        $this->promotion      = new SignupPromotionService();
    }

    // ── Pre-flight validation ────────────────────────────────────────────

    /**
     * Can this request be provisioned right now?
     *
     * @return array{ok:bool, error:?string, warnings:array<int,string>}
     */
    public function canProvision(int $id): array
    {
        $warn = [];
        $row  = $this->requests->findAny($id);

        if ($row === null) {
            return ['ok' => false, 'error' => 'That registration request no longer exists.', 'warnings' => []];
        }
        if (! empty($row['deleted_at'])) {
            return ['ok' => false, 'error' => 'This request is archived. Reopen it before provisioning.', 'warnings' => []];
        }
        if ($row['status'] === SchoolRegistrationRequestModel::STATUS_PROVISIONED
            || ! empty($row['provisioned_tenant_id'])) {
            return ['ok' => false, 'error' => 'This request has already been provisioned.', 'warnings' => []];
        }
        if ($row['status'] === SchoolRegistrationRequestModel::STATUS_REJECTED) {
            return ['ok' => false, 'error' => 'Rejected requests cannot be provisioned.', 'warnings' => []];
        }
        if ($row['status'] !== SchoolRegistrationRequestModel::STATUS_APPROVED) {
            return ['ok' => false, 'error' => 'Only approved requests can be provisioned. Approve it first.', 'warnings' => []];
        }

        // Hard stop: the admin email must not already be a login.
        $existingUser = db_connect()->table('nato_users')
            ->select('id')->where('email', $row['admin_email'])->get()->getRowArray();
        if ($existingUser !== null) {
            return [
                'ok'    => false,
                'error' => 'A user account already exists with the email ' . $row['admin_email']
                         . '. Resolve the conflict before provisioning.',
                'warnings' => [],
            ];
        }

        // Hard stop: a tenant with this contact email already exists.
        $existingTenant = db_connect()->table('nato_tenants')
            ->select('id, name')->where('email', $row['email'])->get()->getRowArray();
        if ($existingTenant !== null) {
            return [
                'ok'    => false,
                'error' => 'A school already exists with the email ' . $row['email']
                         . ' (' . $existingTenant['name'] . ').',
                'warnings' => [],
            ];
        }

        // Warning only: same school name already on the platform.
        $sameName = db_connect()->table('nato_tenants')
            ->select('id')->where('name', $row['school_name'])->get()->getRowArray();
        if ($sameName !== null) {
            $warn[] = 'A school named "' . $row['school_name'] . '" already exists on the platform.';
        }

        // Warning only: duplicate website (never blocks, per spec).
        if (! empty($row['website_normalized'])) {
            $sameSite = db_connect()->table('nato_tenants')
                ->select('id')->like('website', $row['website_normalized'])->get()->getRowArray();
            if ($sameSite !== null) {
                $warn[] = 'Another school uses the website ' . $row['website'] . '.';
            }
        }

        // Configured plan must exist (the campaign plan when this request qualifies for it).
        if (db_connect()->table('nato_plans')->where('id', $this->planFor($row)['planId'])->countAllResults() === 0) {
            return [
                'ok'    => false,
                'error' => 'The configured provisioning plan does not exist. Check REG_PROVISION_PLAN_ID.',
                'warnings' => $warn,
            ];
        }

        return ['ok' => true, 'error' => null, 'warnings' => $warn];
    }

    // ── Provisioning ─────────────────────────────────────────────────────

    /**
     * Provision an approved request. All-or-nothing.
     *
     * @return array{success:bool, message:string, tenantId:?int, userId:?int}
     */
    public function provision(int $id): array
    {
        $started  = microtime(true);
        $reviewer = $this->reviewer();

        $gate = $this->canProvision($id);
        if (! $gate['ok']) {
            return ['success' => false, 'message' => $gate['error'], 'tenantId' => null, 'userId' => null];
        }

        $row = $this->requests->findAny($id);

        AuditModel::record('school_provision_started', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => $id,
            'description' => 'Provisioning started for ' . $row['reference_code'] . ' (' . $row['school_name'] . ')',
        ]);

        $db = db_connect();
        $db->transBegin();

        try {
            // 0) Serialise provisioning of THIS request. canProvision() above is an unlocked read; two
            //    simultaneous clicks could both pass it. The row lock makes the second one wait, then
            //    see the first one's result and stop — so one request can never create two schools
            //    (or send two welcome emails). uq_reg_provisioned_tenant is the schema backstop.
            $locked = $db->query(
                'SELECT status, provisioned_tenant_id, deleted_at FROM nato_school_registration_requests WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();
            if ($locked === null || ! empty($locked['deleted_at']) || ! empty($locked['provisioned_tenant_id'])
                || $locked['status'] !== SchoolRegistrationRequestModel::STATUS_APPROVED) {
                $db->transRollback();
                return ['success' => false, 'message' => 'This request has already been provisioned or is no longer approved.',
                        'tenantId' => null, 'userId' => null];
            }

            // 1) Tenant + school-admin — REUSES the existing creation path.
            //    A random password is set because password setup is V1.1-007;
            //    createSchool() already flags must_change_password = 1, so the
            //    account cannot be used until a password is properly issued.
            $tenantId = $this->tenants->createSchool(
                $this->tenantDataFrom($row),
                (string) $row['admin_email'],
                bin2hex(random_bytes(16)),
                (string) ($row['admin_first_name'] ?? ''),
                (string) ($row['admin_last_name'] ?? '')
            );

            if (! is_int($tenantId) || $tenantId <= 0) {
                throw new \RuntimeException('createSchool did not return a tenant id');
            }

            // 2) Subscription — REUSES the existing assignment logic. The campaign only changes
            //    WHICH plan and WHEN it ends, decided from server-side data (see planFor()).
            $startAt   = date('Y-m-d H:i:s');
            $grant     = $this->planFor($row, $startAt);
            $planId    = $grant['planId'];
            $expiresAt = $grant['expiresAt'];
            $subId = $this->subscriptions->assignPlan(
                $tenantId,
                $planId,
                'monthly',
                0,
                'registration:' . $row['reference_code'],
                $startAt,
                $expiresAt
            );

            if (! is_int($subId) || $subId <= 0) {
                throw new \RuntimeException('assignPlan did not return a subscription id');
            }

            // 3) Resolve the created admin user id (createSchool returns only
            //    the tenant id; we look it up rather than change that method).
            $user = $db->table('nato_users')
                ->select('id')
                ->where('tenant_id', $tenantId)
                ->where('email', $row['admin_email'])
                ->get()->getRowArray();
            $userId = $user['id'] ?? null;

            if ($userId === null) {
                throw new \RuntimeException('school admin user was not created');
            }

            // 4) Close out the registration record.
            $now = date('Y-m-d H:i:s');
            $ok  = $this->requests->update($id, [
                'status'                => SchoolRegistrationRequestModel::STATUS_PROVISIONED,
                'provisioned_tenant_id' => $tenantId,
                'provisioned_at'        => $now,
                'reviewed_by'           => $reviewer['id'],
                'reviewed_at'           => $now,
            ]);

            if ($ok === false) {
                throw new \RuntimeException('registration record could not be updated');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('transaction reported a failed statement');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            // Internal detail to the log only — never to the operator's screen.
            log_message('error', 'SchoolProvisioningService::provision failed for request '
                . $id . ': ' . $e->getMessage());

            $this->failureTrail($id, $row, $e, $started);

            return [
                'success'  => false,
                'message'  => 'Provisioning failed and was rolled back. No school was created. '
                            . 'Please try again, or contact engineering if this persists.',
                'tenantId' => null,
                'userId'   => null,
            ];
        }

        // ── Post-commit only ─────────────────────────────────────────────
        $durationMs = (int) round((microtime(true) - $started) * 1000);

        AuditModel::record('school_provision_completed', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => $id,
            'description' => sprintf(
                'Provisioned %s → tenant #%d, admin user #%d, plan #%d, %dms',
                $row['reference_code'],
                $tenantId,
                $userId,
                $planId,
                $durationMs
            ),
        ]);

        $this->securityEvents->record(SecurityEventModel::TYPE_PROVISIONED, [
            'email'                   => $row['email_normalized'] ?? null,
            'registration_request_id' => $id,
            'reason'                  => 'School provisioned from approved registration',
            'metadata'                => [
                'tenant_id'     => $tenantId,
                'user_id'       => $userId,
                'plan_id'       => $planId,
                'expires_at'    => $expiresAt,
                'promotion'     => $grant['promo'] ? $this->promotion->name() : null,
                'duration_ms'   => $durationMs,
                'reviewer_id'   => $reviewer['id'],
                'reviewer_name' => $reviewer['name'],
                'reference'     => $row['reference_code'],
            ],
        ]);

        if ($grant['promo']) {
            AuditModel::record('school_promo_access_granted', [
                'entity_type' => 'school_registration_request',
                'entity_id'   => $id,
                'description' => sprintf(
                    '%s: %d months free access granted to tenant #%d (plan #%d, %s → %s); request submitted %s',
                    $this->promotion->name(),
                    $this->promotion->months(),
                    $tenantId,
                    $planId,
                    $startAt,
                    $expiresAt,
                    (string) $row['created_at']
                ),
            ]);
        }

        // Emails/onboarding listeners are wired in V1.1-007.
        Events::trigger('school.provisioned', [
            'registration_id' => $id,
            'tenant_id'       => $tenantId,
            'user_id'         => $userId,
            'reference'       => $row['reference_code'],
        ]);

        return [
            'success'  => true,
            'message'  => 'School provisioned successfully (tenant #' . $tenantId . '). '
                        . 'The administrator cannot sign in until a password is issued.',
            'tenantId' => $tenantId,
            'userId'   => $userId,
        ];
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /**
     * Map a registration row onto the tenant payload, mirroring the shape the
     * existing Admin → School creation form submits.
     *
     * `state` / `country` are intentionally NOT mapped: nato_tenants stores
     * state_id / country_id as foreign keys, while the registration captures
     * free text. Guessing an id could attach the wrong record, so the text
     * stays on the registration for reference.
     */
    private function tenantDataFrom(array $row): array
    {
        return [
            'name'     => (string) $row['school_name'],
            'email'    => (string) $row['email'],
            'phone'    => $row['phone'] ?: null,
            'address'  => $row['address'] ?: null,
            'city'     => $row['city'] ?: null,
            'zip'      => $row['zipcode'] ?: null,
            'website'  => $row['website'] ?: null,
            'timezone' => $this->config->provisionTimezone,
            'currency' => $this->config->provisionCurrency,
            'plan_id'  => $this->config->provisionPlanId,
            'status'   => 'active',
        ];
    }

    /**
     * Plan and end date for a new school's first subscription.
     *
     * Campaign (Config\SignupPromotion): a request SUBMITTED on/before the deadline — judged by its
     * own server-side created_at, never by anything from the browser — gets the campaign plan for
     * exactly N calendar months from the subscription start. Every other request keeps the existing
     * rule (REG_PROVISION_PLAN_ID + trialExpiry()). Provisioning runs once per request (row lock +
     * UNIQUE provisioned_tenant_id), so the entitlement can never be granted twice.
     *
     * @return array{planId:int, expiresAt:?string, promo:bool}
     */
    private function planFor(array $row, ?string $startAt = null): array
    {
        if ($this->promotion->isEligibleSubmission($row['created_at'] ?? null)) {
            return [
                'planId'    => $this->promotion->planId(),
                'expiresAt' => $this->promotion->expiryFrom($startAt ?? date('Y-m-d H:i:s')),
                'promo'     => true,
            ];
        }

        return [
            'planId'    => (int) $this->config->provisionPlanId,
            'expiresAt' => $startAt === null ? null : $this->trialExpiry(),
            'promo'     => false,
        ];
    }

    /**
     * Trial expiry from configuration. Order of precedence:
     *   REG_PROVISION_TRIAL_DAYS → the plan's own trial_days → no expiry.
     * Never a hardcoded date.
     */
    private function trialExpiry(): ?string
    {
        $days = $this->config->provisionTrialDays;

        if ($days <= 0) {
            $plan = db_connect()->table('nato_plans')
                ->select('trial_days')->where('id', $this->config->provisionPlanId)
                ->get()->getRowArray();
            $days = (int) ($plan['trial_days'] ?? 0);
        }

        return $days > 0 ? date('Y-m-d H:i:s', strtotime('+' . $days . ' days')) : null;
    }

    private function failureTrail(int $id, ?array $row, \Throwable $e, float $started): void
    {
        $durationMs = (int) round((microtime(true) - $started) * 1000);

        AuditModel::record('school_provision_failed', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => $id,
            'description' => sprintf(
                'Provisioning FAILED for %s after %dms — rolled back, no tenant created',
                $row['reference_code'] ?? ('#' . $id),
                $durationMs
            ),
        ]);

        $this->securityEvents->record(SecurityEventModel::TYPE_PROVISION_FAILED, [
            'email'                   => $row['email_normalized'] ?? null,
            'registration_request_id' => $id,
            'reason'                  => 'Provisioning failed and was rolled back',
            'metadata'                => [
                'duration_ms' => $durationMs,
                // Class name only — no message/stack, which can carry SQL text.
                'error_type'  => get_class($e),
            ],
        ]);
    }

    private function reviewer(): array
    {
        return [
            'id'   => (int) (session()->get('user_id') ?: 0) ?: null,
            'name' => (string) (session()->get('user_name') ?: 'Super Admin'),
        ];
    }
}
