<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Eligibility and dates for the registration promotion (Config\SignupPromotion).
 *
 * Pure date logic plus one plan lookup — no writes. Used by:
 *   - SchoolProvisioningService (authoritative: decides the subscription that is created),
 *   - SchoolRegistration controller + views (display only: banner / "offer ended" message).
 */
class SignupPromotionService
{
    private \Config\SignupPromotion $config;
    private DateTimeZone $tz;

    public function __construct(?\Config\SignupPromotion $config = null)
    {
        $this->config = $config ?? config('SignupPromotion');
        try {
            $this->tz = new DateTimeZone($this->config->timezone);
        } catch (\Throwable $e) {
            $this->tz = new DateTimeZone('America/New_York');
        }
    }

    public function name(): string
    {
        return $this->config->name;
    }

    public function months(): int
    {
        return $this->config->months;
    }

    /** "January 31, 2027" */
    public function deadlineLabel(): string
    {
        return $this->endOfDeadline()->format('F j, Y');
    }

    /** Is a submission made at $when (default: now) eligible? */
    public function isOpen(?DateTimeImmutable $when = null): bool
    {
        if (! $this->config->enabled || $this->config->endDate === '') {
            return false;
        }
        $when = ($when ?? new DateTimeImmutable('now', $this->tz))->setTimezone($this->tz);

        if ($this->config->startDate !== '') {
            $start = new DateTimeImmutable($this->config->startDate . ' 00:00:00', $this->tz);
            if ($when < $start) {
                return false;
            }
        }

        return $when <= $this->endOfDeadline();
    }

    /** Has the campaign already ended (as opposed to disabled / not started)? */
    public function hasEnded(?DateTimeImmutable $when = null): bool
    {
        if (! $this->config->enabled || $this->config->endDate === '') {
            return false;
        }
        $when = ($when ?? new DateTimeImmutable('now', $this->tz))->setTimezone($this->tz);
        return $when > $this->endOfDeadline();
    }

    /**
     * Was the registration request submitted inside the campaign window?
     *
     * $createdAt is the request row's created_at, written server-side by the model in the
     * application timezone (Config\App::$appTimezone). Never pass browser input here.
     */
    public function isEligibleSubmission(?string $createdAt): bool
    {
        if ($createdAt === null || trim($createdAt) === '') {
            return false;
        }
        try {
            $appTz = new DateTimeZone(config('App')->appTimezone ?: date_default_timezone_get());
            $submitted = new DateTimeImmutable($createdAt, $appTz);
        } catch (\Throwable $e) {
            return false;   // unreadable timestamp → never grant free access by accident
        }
        return $this->isOpen($submitted);
    }

    /**
     * Free-period end: $months CALENDAR months after $start, same time of day.
     * A day that does not exist in the target month is clamped to that month's last day
     * (Nov 30 + 3 → Feb 28/29, never Mar 2; Jan 31 + 3 → Apr 30).
     *
     * @param string $start 'Y-m-d H:i:s' in the application timezone (the subscription start)
     */
    public function expiryFrom(string $start, ?int $months = null): string
    {
        $months = $months ?? $this->config->months;
        $s = new DateTimeImmutable($start);

        $y = (int) $s->format('Y');
        $m = (int) $s->format('n') + $months;
        $y += intdiv($m - 1, 12);
        $m  = (($m - 1) % 12) + 1;

        $lastDay = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
        $d = min((int) $s->format('j'), $lastDay);

        return sprintf('%04d-%02d-%02d %s', $y, $m, $d, $s->format('H:i:s'));
    }

    /** Plan granted during the free period (falls back to the normal provisioning plan). */
    public function planId(): int
    {
        return $this->config->planId > 0
            ? $this->config->planId
            : (int) config('Registration')->provisionPlanId;
    }

    private function endOfDeadline(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->config->endDate . ' 23:59:59', $this->tz);
    }
}
