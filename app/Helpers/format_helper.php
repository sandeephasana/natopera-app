<?php

/**
 * format_helper — centralized DATE and PHONE formatting for the whole platform.
 *
 * Goal: ONE consistent presentation everywhere (no mixed d-M-Y / Y-m-d / m/d/y).
 *   • Dates  → MM/DD/YYYY            (US locale, e.g. 06/17/2026)
 *   • Phones → 🇺🇸 +1 2147551820     (flag + country_code + national number)
 *
 * Phone numbers are STORED split (country_code + phone_number); these helpers
 * render them back together for display, and split_phone() de-combines legacy
 * single-column values during the incremental rollout.
 */

if (!defined('US_DATE_FMT')) {
    define('US_DATE_FMT', 'm/d/Y');          // 06/17/2026
    define('US_DATETIME_FMT', 'm/d/Y g:i A'); // 06/17/2026 3:45 PM
    define('US_TIME_FMT', 'g:i A');          // 3:45 PM
}

if (!function_exists('to_datetime')) {
    /**
     * Coerce a mixed value (string, timestamp, DateTime) into a DateTime, or
     * null for empty / zero-dates so callers can render a placeholder.
     */
    function to_datetime($value): ?\DateTimeInterface
    {
        if ($value instanceof \DateTimeInterface) {
            return $value;
        }
        if ($value === null || $value === '' || $value === '0000-00-00'
            || $value === '0000-00-00 00:00:00') {
            return null;
        }
        if (is_numeric($value)) {
            return (new \DateTime())->setTimestamp((int) $value);
        }
        try {
            return new \DateTime((string) $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('format_date')) {
    /**
     * Format any date value as MM/DD/YYYY. Returns $empty for blank/invalid.
     */
    function format_date($value, string $empty = '—'): string
    {
        $dt = to_datetime($value);
        return $dt ? $dt->format(US_DATE_FMT) : $empty;
    }
}

if (!function_exists('format_datetime')) {
    /** Format any date value as MM/DD/YYYY h:mm AM/PM. */
    function format_datetime($value, string $empty = '—'): string
    {
        $dt = to_datetime($value);
        return $dt ? $dt->format(US_DATETIME_FMT) : $empty;
    }
}

if (!function_exists('format_time')) {
    /** Format a time value as h:mm AM/PM. */
    function format_time($value, string $empty = '—'): string
    {
        $dt = to_datetime($value);
        return $dt ? $dt->format(US_TIME_FMT) : $empty;
    }
}

if (!function_exists('phone_countries')) {
    /**
     * The canonical dialing-code table for the whole platform: one row per
     * dialing code with its flag, display name and ISO-2 code. Every phone
     * input, the flag lookup and the school-country default read from here, so
     * the country list is defined in exactly one place.
     *
     * @return array<string,array{0:string,1:string,2:string}> code => [flag,name,iso2]
     */
    function phone_countries(): array
    {
        return [
            '+1'   => ['🇺🇸', 'United States', 'US'],
            '+91'  => ['🇮🇳', 'India', 'IN'],
            '+44'  => ['🇬🇧', 'United Kingdom', 'GB'],
            '+61'  => ['🇦🇺', 'Australia', 'AU'],
            '+971' => ['🇦🇪', 'United Arab Emirates', 'AE'],
            '+65'  => ['🇸🇬', 'Singapore', 'SG'],
            '+60'  => ['🇲🇾', 'Malaysia', 'MY'],
            '+64'  => ['🇳🇿', 'New Zealand', 'NZ'],
            '+92'  => ['🇵🇰', 'Pakistan', 'PK'],
            '+880' => ['🇧🇩', 'Bangladesh', 'BD'],
            '+94'  => ['🇱🇰', 'Sri Lanka', 'LK'],
            '+977' => ['🇳🇵', 'Nepal', 'NP'],
            '+63'  => ['🇵🇭', 'Philippines', 'PH'],
            '+62'  => ['🇮🇩', 'Indonesia', 'ID'],
            '+66'  => ['🇹🇭', 'Thailand', 'TH'],
            '+81'  => ['🇯🇵', 'Japan', 'JP'],
            '+82'  => ['🇰🇷', 'South Korea', 'KR'],
            '+86'  => ['🇨🇳', 'China', 'CN'],
            '+852' => ['🇭🇰', 'Hong Kong', 'HK'],
            '+49'  => ['🇩🇪', 'Germany', 'DE'],
            '+33'  => ['🇫🇷', 'France', 'FR'],
            '+34'  => ['🇪🇸', 'Spain', 'ES'],
            '+39'  => ['🇮🇹', 'Italy', 'IT'],
            '+31'  => ['🇳🇱', 'Netherlands', 'NL'],
            '+41'  => ['🇨🇭', 'Switzerland', 'CH'],
            '+353' => ['🇮🇪', 'Ireland', 'IE'],
            '+46'  => ['🇸🇪', 'Sweden', 'SE'],
            '+47'  => ['🇳🇴', 'Norway', 'NO'],
            '+27'  => ['🇿🇦', 'South Africa', 'ZA'],
            '+234' => ['🇳🇬', 'Nigeria', 'NG'],
            '+254' => ['🇰🇪', 'Kenya', 'KE'],
            '+20'  => ['🇪🇬', 'Egypt', 'EG'],
            '+966' => ['🇸🇦', 'Saudi Arabia', 'SA'],
            '+974' => ['🇶🇦', 'Qatar', 'QA'],
            '+973' => ['🇧🇭', 'Bahrain', 'BH'],
            '+965' => ['🇰🇼', 'Kuwait', 'KW'],
            '+968' => ['🇴🇲', 'Oman', 'OM'],
            '+52'  => ['🇲🇽', 'Mexico', 'MX'],
            '+55'  => ['🇧🇷', 'Brazil', 'BR'],
            '+7'   => ['🇷🇺', 'Russia', 'RU'],
        ];
    }
}

if (!function_exists('phone_flag')) {
    /**
     * Emoji flag for a dialing code (best-effort; falls back to a phone glyph).
     */
    function phone_flag(?string $countryCode): string
    {
        $cc = '+' . ltrim(trim((string) $countryCode), '+');
        return phone_countries()[$cc][0] ?? '📞';
    }
}

if (!function_exists('iso_dialing_code')) {
    /** ISO-2 country code ("US", "IN") → dialing code ("+1", "+91") or null. */
    function iso_dialing_code(?string $iso): ?string
    {
        $iso = strtoupper(trim((string) $iso));
        if ($iso === '') {
            return null;
        }
        foreach (phone_countries() as $code => $meta) {
            if ($meta[2] === $iso) {
                return $code;
            }
        }
        return null;
    }
}

if (!function_exists('default_country_code')) {
    /**
     * Default dialing code for a phone input: the school's own country first,
     * then the system default (+1 — NATOPERA is US-based). Never hardcodes +91.
     */
    function default_country_code(?int $tenantId = null): string
    {
        $tenantId = $tenantId ?? (int) (session('tenant_id') ?: 0);
        if ($tenantId > 0) {
            try {
                $row = db_connect()->table('nato_tenants t')
                    ->select('c.code AS iso')
                    ->join('nato_countries c', 'c.id = t.country_id', 'left')
                    ->where('t.id', $tenantId)->get()->getRowArray();
                if (! empty($row['iso']) && ($cc = iso_dialing_code($row['iso']))) {
                    return $cc;
                }
            } catch (\Throwable $e) {
                log_message('error', 'default_country_code failed: ' . $e->getMessage());
            }
        }
        return '+1';
    }
}

if (!function_exists('phone_digits')) {
    /** Digits only — for validation and search normalization. */
    function phone_digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }
}

if (!function_exists('format_phone')) {
    /**
     * Render a split phone for display: "🇺🇸 +1 2147551820".
     *
     * @param string|null $number      national number (digits)
     * @param string|null $countryCode dialing code, with or without '+'
     * @param bool        $withFlag    prefix the country flag emoji
     */
    function format_phone(?string $number, ?string $countryCode = '+1', bool $withFlag = true): string
    {
        $number = trim((string) $number);
        if ($number === '') {
            return '';
        }
        $cc = trim((string) ($countryCode ?: '+1'));
        if ($cc !== '' && $cc[0] !== '+') {
            $cc = '+' . ltrim($cc, '+');
        }
        $out = ($cc !== '' ? $cc . ' ' : '') . $number;
        return $withFlag ? trim(phone_flag($cc) . ' ' . $out) : $out;
    }
}

if (!function_exists('split_phone')) {
    /**
     * Split a possibly-combined phone ("+1 2147551820", "+12147551820",
     * "(214) 755-1820") into ['country_code' => '+1', 'phone_number' => '...'].
     * Used while migrating legacy single-column phones to split storage.
     */
    function split_phone(?string $combined, string $defaultCc = '+1'): array
    {
        $raw = trim((string) $combined);
        if ($raw === '') {
            return ['country_code' => $defaultCc, 'phone_number' => ''];
        }
        // Already split on a space: "+1 2147551820"
        if (preg_match('/^\+(\d{1,4})\s+(.+)$/', $raw, $m)) {
            return ['country_code' => '+' . $m[1], 'phone_number' => trim($m[2])];
        }
        // Leading + with no space: take 1-3 leading digits as the code.
        if ($raw[0] === '+') {
            $digits = preg_replace('/\D/', '', $raw);
            // US/Canada special-case: 11 digits starting with 1.
            if (strlen($digits) === 11 && $digits[0] === '1') {
                return ['country_code' => '+1', 'phone_number' => substr($digits, 1)];
            }
            // Default: first 1-2 digits as code (best-effort).
            $codeLen = strlen($digits) > 10 ? strlen($digits) - 10 : 1;
            return [
                'country_code' => '+' . substr($digits, 0, $codeLen),
                'phone_number' => substr($digits, $codeLen),
            ];
        }
        // No country code present → keep digits, apply default code.
        return ['country_code' => $defaultCc, 'phone_number' => $raw];
    }
}

if (!function_exists('country_codes')) {
    /**
     * Dialing codes for the country-code <select>, labelled "🇮🇳 +91 India".
     * Returns ['+1' => '🇺🇸 +1 United States', ...].
     */
    function country_codes(): array
    {
        $out = [];
        foreach (phone_countries() as $code => $meta) {
            $out[$code] = $meta[0] . ' ' . $code . ' ' . $meta[1];
        }
        return $out;
    }
}

if (!function_exists('phone_field')) {
    /**
     * THE reusable phone input component. Renders a searchable country-code
     * selector + national-number box that submits two fields:
     *   $name              → national number
     *   $name.'_country_code' (or $ccName) → dialing code
     *
     * Every form calls this — no phone markup is written by hand anywhere.
     *
     * @param array{
     *   name:string, value?:string, cc?:string, cc_name?:string,
     *   default_cc?:string, required?:bool, placeholder?:string, id?:string
     * } $o
     */
    function phone_field(array $o): string
    {
        $o['name']       = $o['name'] ?? 'phone';
        $o['cc_name']    = $o['cc_name'] ?? ($o['name'] . '_country_code');
        $o['default_cc'] = $o['default_cc'] ?? default_country_code();
        // old() input wins on validation redisplay.
        $o['value'] = old($o['name'], $o['value'] ?? '');
        $o['cc']    = old($o['cc_name'], $o['cc'] ?? '') ?: $o['default_cc'];

        return view('partials/phone_input', $o);
    }
}

if (!function_exists('validate_phone')) {
    /**
     * Validate a national number against its dialing code. Returns an error
     * string, or '' when valid. Empty input is valid unless $required.
     * Rules: digits only after trim, sensible international length (4–15 total).
     */
    function validate_phone(?string $number, ?string $countryCode, bool $required = false, string $label = 'Phone'): string
    {
        $raw = trim((string) $number);
        if ($raw === '') {
            return $required ? "{$label} is required." : '';
        }
        if (preg_match('/[A-Za-z]/', $raw)) {
            return "{$label} must not contain letters.";
        }
        $digits = phone_digits($raw);
        $ccDigits = phone_digits((string) $countryCode);
        if ($digits === '') {
            return "{$label} must contain digits.";
        }
        $total = strlen($ccDigits) + strlen($digits);
        if (strlen($digits) < 4 || $total < 6 || $total > 15) {
            return "{$label} is not a valid length.";
        }
        return '';
    }
}

/* ═══════════════════════════════════════════════════════════════════════════
 * V2.4.000 — STUDENT AGE + GRADE. The ONE place age is derived, platform-wide.
 *
 * Age is ALWAYS computed from nato_students.dob at render time — there is no
 * age column and there must never be one, or it would be stale the next day.
 * Grade lives in nato_students.grade_level (1–50, nullable for the students who
 * pre-date the field). This helper is autoloaded (Config\Autoload::$helpers),
 * so every controller, view, export and portal calls the same implementation.
 *
 * V2.8.000 — four non-numeric choices (College Grad, University Grad, Housewife,
 * Self Employed) share the SAME column as reserved codes 101–104, defined once
 * in grade_special_options(). The column is a TINYINT UNSIGNED (0–255), so no
 * schema change is needed and every existing 1–50 value keeps its meaning.
 * ═══════════════════════════════════════════════════════════════════════════ */

if (!function_exists('grade_special_options')) {
    /**
     * The non-numeric Grade / Class choices: stored code => label, in the order
     * they are offered. Codes sit well above the 1–50 range so the two can never
     * collide. This is the ONLY place they are listed — the dropdowns, the
     * validation, the labels and the "profile incomplete" SQL all read it.
     * Never renumber an existing code: it is what student rows store.
     */
    function grade_special_options(): array
    {
        return [
            101 => 'College Grad',
            102 => 'University Grad',
            103 => 'Housewife',
            104 => 'Self Employed',
        ];
    }
}

if (!function_exists('grade_is_special')) {
    /** True when $grade is one of the reserved non-numeric codes. */
    function grade_is_special($grade): bool
    {
        if ($grade === null || $grade === '' || !is_scalar($grade)) {
            return false;
        }
        $s = trim((string) $grade);
        return ctype_digit($s) && isset(grade_special_options()[(int) $s]);
    }
}

if (!function_exists('student_age')) {
    /**
     * Whole years between $dob and today, birthday-aware (DateTime::diff already
     * accounts for whether this year's birthday has happened yet).
     *
     * Returns null — never 0 — for a missing, unparseable, zero or future date,
     * so callers can tell "no DOB on file" apart from "this child is under 1".
     */
    function student_age($dob): ?int
    {
        $dt = to_datetime($dob);
        if ($dt === null) {
            return null;
        }
        $today = new \DateTime('today');
        if ($dt > $today) {
            return null;
        }
        return (int) $today->diff($dt)->y;
    }
}

if (!function_exists('age_label')) {
    /** Age as a display string: "12", or $empty when no usable DOB. */
    function age_label($dob, string $empty = '—'): string
    {
        $age = student_age($dob);
        return $age === null ? $empty : (string) $age;
    }
}

if (!function_exists('valid_grade_level')) {
    /**
     * True only for a whole number 1–50 (the numeric Grade / Class range) or one
     * of the reserved codes in grade_special_options().
     */
    function valid_grade_level($grade): bool
    {
        if ($grade === null || $grade === '' || !is_scalar($grade)) {
            return false;
        }
        $s = trim((string) $grade);
        // ctype_digit rejects "-1", "1.5", "1e2", " 1" and any text outright.
        if (!ctype_digit($s)) {
            return false;
        }
        return ((int) $s >= 1 && (int) $s <= 50) || isset(grade_special_options()[(int) $s]);
    }
}

if (!function_exists('grade_label')) {
    /**
     * Grade as a display string: "7", "College Grad" for a reserved code, or
     * $empty when unset/out of range.
     */
    function grade_label($grade, string $empty = '—'): string
    {
        if (!valid_grade_level($grade)) {
            return $empty;
        }
        return grade_special_options()[(int) $grade] ?? (string) (int) $grade;
    }
}

if (!function_exists('student_meta')) {
    /**
     * The compact "Age 12 · Grade 7" line used across lists (student roster,
     * class roster, invoices, payments, dashboard). Returns '' when neither
     * value is on file, so a caller can skip the element entirely rather than
     * printing a row of dashes.
     */
    function student_meta($dob, $grade, string $sep = ' · '): string
    {
        $parts = [];
        $age = student_age($dob);
        if ($age !== null)               { $parts[] = 'Age ' . $age; }
        // "Grade 7", but a reserved choice reads on its own: "College Grad".
        if (valid_grade_level($grade))   { $parts[] = grade_is_special($grade) ? grade_label($grade) : 'Grade ' . (int) $grade; }
        return implode($sep, $parts);
    }
}

if (!function_exists('student_incomplete_sql')) {
    /**
     * The SQL TWIN of student_profile_incomplete(), kept here beside it so the
     * two definitions cannot drift apart (V2.4.002 — they had: the query used a
     * bare `dob IS NULL`, so a zero date or a future date passed the filter
     * while student_age() still reported "no age", hiding such a student from
     * Profiles Incomplete while their age rendered as a dash).
     *
     * A row is INCOMPLETE when either half fails:
     *   dob          — NULL, the zero date, or later than today
     *                  (matches student_age() returning null; a DOB of exactly
     *                  today is age 0, which is complete)
     *   grade_level  — NULL, or neither 1–50 nor a reserved code from
     *                  grade_special_options() (matches valid_grade_level())
     *
     * "Later than today" is measured with PHP's clock, not the database's
     * CURDATE(). student_age() runs in PHP, and an app server and a DB server on
     * different timezones (this environment: PHP on UTC, MySQL on SYSTEM/IST)
     * disagree about "today" for several hours a day — which would make a DOB of
     * today read as complete in SQL and incomplete in PHP. Taking the date from
     * PHP makes the two literally the same clock.
     *
     * Returns a bare boolean expression for a WHERE clause. Nothing user-supplied
     * is interpolated — $alias is the caller's own table alias and the date is
     * server-generated — so this stays injection-safe and needs no bindings.
     */
    function student_incomplete_sql(string $alias = 's'): string
    {
        $a     = preg_replace('/[^A-Za-z0-9_]/', '', $alias) ?: 's';
        $today = date('Y-m-d');
        // Integer keys from our own constant list — nothing user-supplied.
        $codes = implode(',', array_map('intval', array_keys(grade_special_options())));
        return "({$a}.dob IS NULL OR {$a}.dob = '0000-00-00' OR {$a}.dob > '{$today}'"
             . " OR {$a}.grade_level IS NULL OR {$a}.grade_level < 1"
             . " OR ({$a}.grade_level > 50 AND {$a}.grade_level NOT IN ({$codes})))";
    }
}

if (!function_exists('student_profile_incomplete')) {
    /**
     * Which of the two required profile fields are missing, e.g. ['DOB'] or
     * ['DOB','Grade'] — empty array means the profile is complete. Shared by the
     * dashboard attention card and the students list badge so both can never
     * disagree about what "incomplete" means.
     */
    function student_profile_incomplete(?array $student): array
    {
        $missing = [];
        if (student_age($student['dob'] ?? null) === null)          { $missing[] = 'DOB'; }
        if (!valid_grade_level($student['grade_level'] ?? null))    { $missing[] = 'Grade'; }
        return $missing;
    }
}
