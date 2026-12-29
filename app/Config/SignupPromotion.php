<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Promotional free-access campaign for NEW school registrations.
 *
 * Single source of truth for the "NATOPERA THREE MONTHS FREE" campaign. Read only through
 * App\Services\SignupPromotionService — controllers and views never compare dates themselves.
 *
 * Business rule (approved 2026-12-01):
 *   - A school whose public registration request was SUBMITTED on or before the end date
 *     (inclusive, end of day in $timezone) is eligible.
 *   - Eligibility uses the request's server-side created_at only — never anything the browser sends.
 *   - The free period is $months calendar months, starting when the school is provisioned
 *     (the existing trial-start policy: the subscription starts at provisioning).
 *   - Ineligible / existing schools follow the normal provisioning rules (Config\Registration).
 *
 * All keys are optional .env overrides; the defaults below ARE the approved campaign.
 *
 *   PROMO_ENABLED     = true|false   master switch (false = nobody is eligible, banners hidden)
 *   PROMO_START_DATE  = YYYY-MM-DD   optional first eligible day (empty = no lower bound)
 *   PROMO_END_DATE    = 2027-01-31   last eligible day, inclusive
 *   PROMO_MONTHS      = 3            free calendar months (1–12)
 *   PROMO_PLAN_ID     = (empty)      plan granted during the free period; empty = REG_PROVISION_PLAN_ID
 *   PROMO_TIMEZONE    = America/New_York   timezone of the start/end dates (= App::$appTimezone)
 */
class SignupPromotion extends BaseConfig
{
    public string $name = 'NATOPERA THREE MONTHS FREE';
    public bool $enabled;
    public string $startDate;
    public string $endDate;
    public int $months;
    /** 0 = use Config\Registration::$provisionPlanId. */
    public int $planId;
    public string $timezone;

    public function __construct()
    {
        parent::__construct();

        $v = env('PROMO_ENABLED');
        $this->enabled   = ($v === null || $v === '') ? true : filter_var($v, FILTER_VALIDATE_BOOLEAN);
        $this->startDate = $this->date((string) (env('PROMO_START_DATE') ?: ''), '');
        $this->endDate   = $this->date((string) (env('PROMO_END_DATE') ?: ''), '2027-01-31');
        $this->months    = max(1, min(12, (int) (env('PROMO_MONTHS') ?: 3)));
        $this->planId    = max(0, (int) (env('PROMO_PLAN_ID') ?: 0));
        $this->timezone  = (string) (env('PROMO_TIMEZONE') ?: 'America/New_York');
    }

    /** Accept only a real YYYY-MM-DD; anything else falls back so a typo can never widen the offer. */
    private function date(string $value, string $fallback): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($d !== false && $d->format('Y-m-d') === $value) ? $value : $fallback;
    }
}
