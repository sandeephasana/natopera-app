<?php

namespace App\Libraries;

/**
 * V5.9.624 — one place that puts a request (or a CLI job) on the SCHOOL's clock.
 *
 * Every date rule in the app ("is this class active?", "today's sessions",
 * "attendance date", semester start/end) is written with date() / strtotime()
 * in PHP and CURDATE() / NOW() in MySQL. Those follow the PHP default timezone
 * and the MySQL session timezone, so the fix is to set both — once, early — to
 * the school's own IANA zone (nato_tenants.timezone, e.g. America/Chicago).
 * IANA zones carry their own daylight-saving rules, so CST/CDT needs no code.
 *
 * Stored values are NOT converted: schedule times and DATETIME columns are
 * school-local wall-clock values and stay exactly as they are.
 */
class SchoolClock
{
    /** Tenant id → zone already applied in this PHP process (0 = app default). */
    private static ?int $appliedTenant = null;
    private static string $appliedZone = '';

    /** A valid IANA zone name, or '' when the value cannot be used. */
    public static function validZone(?string $tz): string
    {
        $tz = trim((string) $tz);
        if ($tz === '') {
            return '';
        }
        try {
            new \DateTimeZone($tz);
            return in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** The zone a tenant is configured for, or the app default. Never throws. */
    public static function zoneFor(int $tenantId): string
    {
        $default = (string) (config('App')->appTimezone ?: 'UTC');
        if ($tenantId <= 0) {
            return $default;
        }
        try {
            $row = \Config\Database::connect()->table('nato_tenants')->select('timezone')
                ->where('id', $tenantId)->get()->getRowArray();
            return self::validZone($row['timezone'] ?? '') ?: $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Put PHP and the MySQL session on this tenant's clock. Safe to call many
     * times (one tenant lookup per process per tenant switch). Used by the
     * web filter, BaseController and per-tenant CLI jobs.
     */
    public static function applyForTenant(int $tenantId): string
    {
        if (self::$appliedTenant === $tenantId && self::$appliedZone !== '') {
            if (date_default_timezone_get() !== self::$appliedZone) {
                date_default_timezone_set(self::$appliedZone);
            }
            return self::$appliedZone;
        }
        $zone = self::zoneFor($tenantId);
        date_default_timezone_set($zone);
        self::syncDatabase();
        self::$appliedTenant = $tenantId;
        self::$appliedZone   = $zone;
        return $zone;
    }

    /**
     * Web requests: use the signed-in user's school. Reads the session only when
     * the browser already sent a session cookie, so anonymous visitors and API
     * clients never get a session created here.
     */
    public static function applyFromSession(): string
    {
        try {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                $cookie = (string) (config('Session')->cookieName ?? 'ci_session');
                if (is_cli() || ! isset($_COOKIE[$cookie])) {
                    return date_default_timezone_get();
                }
            }
            $tenantId = (int) (session()->get('tenant_id') ?? 0);
            if ($tenantId > 0) {
                return self::applyForTenant($tenantId);
            }
        } catch (\Throwable $e) {
            // keep the app default
        }
        return date_default_timezone_get();
    }

    /** Align MySQL's NOW()/CURDATE() with PHP's current zone (DST-aware offset of this moment). */
    public static function syncDatabase(): void
    {
        try {
            $offset = (new \DateTime('now', new \DateTimeZone(date_default_timezone_get())))->format('P');
            \Config\Database::connect()->query("SET time_zone = '{$offset}'");
        } catch (\Throwable $e) {
            // a page must never fail because of this
        }
    }

    /** The school's calendar date right now (Y-m-d), after apply*(). */
    public static function today(): string
    {
        return date('Y-m-d');
    }
}
