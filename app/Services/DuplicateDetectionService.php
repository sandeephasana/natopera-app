<?php

namespace App\Services;

use App\Models\SchoolRegistrationRequestModel;
use Config\Registration as RegistrationConfig;

/**
 * Duplicate detection for public school registrations.
 *
 * Also owns the canonical normalization rules — normalized values are what get
 * stored in the *_normalized columns, so matching is deterministic and
 * index-backed rather than computed per query.
 *
 * Checks (in order of confidence):
 *   email    — exact, on the normalized form (also enforced by a UNIQUE index)
 *   phone    — exact, digits only
 *   website  — exact, host only
 *   name     — similarity against existing requests AND existing tenants
 */
class DuplicateDetectionService
{
    private SchoolRegistrationRequestModel $requests;
    private RegistrationConfig $config;

    public function __construct(?RegistrationConfig $config = null)
    {
        $this->requests = new SchoolRegistrationRequestModel();
        $this->config   = $config ?? config('Registration');
    }

    // ── Normalization (single source of truth) ───────────────────────────

    public static function normalizeEmail(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    /** Digits only — strips spaces, dashes, parentheses, country-code plus. */
    public static function normalizePhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }

    /** Host only — drops scheme, www., path, trailing slash. */
    public static function normalizeWebsite(?string $website): string
    {
        $w = strtolower(trim((string) $website));
        if ($w === '') {
            return '';
        }
        $w = preg_replace('#^https?://#', '', $w) ?? $w;
        $w = preg_replace('#^www\.#', '', $w) ?? $w;
        $w = explode('/', $w)[0];
        return rtrim($w, '.');
    }

    /** Lowercase, strip punctuation, collapse whitespace, drop filler words. */
    public static function normalizeName(?string $name): string
    {
        $n = strtolower(trim((string) $name));
        $n = preg_replace('/[^a-z0-9\s]/', ' ', $n) ?? $n;
        $n = preg_replace('/\b(the|school|academy|of|and|institute|centre|center|studio)\b/', ' ', $n) ?? $n;
        $n = preg_replace('/\s+/', ' ', $n) ?? $n;
        return trim($n);
    }

    // ── Detection ────────────────────────────────────────────────────────

    /**
     * @return array{
     *   hardBlock: bool,
     *   reason: ?string,
     *   matches: array<int,string>
     * }
     */
    public function check(array $data): array
    {
        $emailN   = self::normalizeEmail($data['email'] ?? null);
        $phoneN   = self::normalizePhone($data['phone'] ?? null);
        $websiteN = self::normalizeWebsite($data['website'] ?? null);
        $nameN    = self::normalizeName($data['school_name'] ?? null);

        $matches = [];

        if ($emailN !== '' && $this->existsBy('email_normalized', $emailN)) {
            $matches[] = 'email';
        }
        if ($phoneN !== '' && $this->existsBy('phone_normalized', $phoneN)) {
            $matches[] = 'phone';
        }
        if ($websiteN !== '' && $this->existsBy('website_normalized', $websiteN)) {
            $matches[] = 'website';
        }
        if ($nameN !== '' && $this->similarNameExists($nameN)) {
            $matches[] = 'school name';
        }

        if ($matches === []) {
            return ['hardBlock' => false, 'reason' => null, 'matches' => []];
        }

        return [
            // 'flag' mode records the signal but still lets the request through
            // for a human to judge; 'block' rejects it outright.
            'hardBlock' => $this->config->duplicateMode === 'block',
            'reason'    => 'duplicate ' . implode(', ', $matches),
            'matches'   => $matches,
        ];
    }

    /**
     * Duplicate warnings for a request already stored (review center).
     * Unlike check(), this excludes the request itself and returns the actual
     * matching records so a reviewer can see what conflicts. Never blocks.
     *
     * @return array<int,array{type:string,label:string,matches:array}>
     */
    public function warningsFor(array $row, int $excludeId): array
    {
        $warnings = [];

        $probes = [
            ['email_normalized',       (string) ($row['email_normalized'] ?? ''),       'Existing Email'],
            ['phone_normalized',       (string) ($row['phone_normalized'] ?? ''),       'Existing Phone'],
            ['website_normalized',     (string) ($row['website_normalized'] ?? ''),     'Existing Website'],
        ];

        foreach ($probes as [$column, $value, $label]) {
            if ($value === '') {
                continue;
            }
            $matches = $this->requests
                ->select('id, reference_code, school_name, email, phone, website, status, created_at')
                ->where($column, $value)
                ->where('id !=', $excludeId)
                ->findAll(10);

            if ($matches !== []) {
                $warnings[] = ['type' => $column, 'label' => $label, 'matches' => $matches];
            }
        }

        // Similar school name (fuzzy) against other requests.
        $nameN = (string) ($row['school_name_normalized'] ?? '');
        if ($nameN !== '') {
            $threshold = $this->config->nameSimilarity * 100;
            $similar   = [];

            $candidates = $this->requests
                ->select('id, reference_code, school_name, school_name_normalized, email, status, created_at')
                ->where('id !=', $excludeId)
                ->findAll(500);

            foreach ($candidates as $c) {
                if ($this->similarity($nameN, (string) $c['school_name_normalized']) >= $threshold) {
                    $similar[] = $c;
                }
            }
            if ($similar !== []) {
                $warnings[] = ['type' => 'school_name', 'label' => 'Similar School Name', 'matches' => $similar];
            }
        }

        // Already a live tenant with this name/email?
        try {
            $tenantMatches = db_connect()->table('nato_tenants')
                ->select('id, name, email, status')
                ->groupStart()
                    ->where('email', (string) ($row['email'] ?? ''))
                    ->orWhere('name', (string) ($row['school_name'] ?? ''))
                ->groupEnd()
                ->get()->getResultArray();

            if ($tenantMatches !== []) {
                $warnings[] = ['type' => 'tenant', 'label' => 'Existing Tenant on Platform', 'matches' => $tenantMatches];
            }
        } catch (\Throwable $e) {
            log_message('error', 'DuplicateDetectionService::warningsFor tenant scan failed: ' . $e->getMessage());
        }

        return $warnings;
    }

    /**
     * Is this address already taken — by ANY registration request (every status,
     * archived included: the UNIQUE index on email_normalized makes a second
     * request impossible whatever its state), by a login, or by a school?
     *
     * Used before an OTP is issued so nobody verifies an address that could never
     * be registered, and again at submit as a server-side backstop.
     */
    public function emailInUse(?string $email): bool
    {
        $emailN = self::normalizeEmail($email);
        if ($emailN === '') {
            return false;
        }

        if ($this->requests->withDeleted()->where('email_normalized', $emailN)->countAllResults() > 0) {
            return true;
        }

        $db = db_connect();

        return $db->table('nato_users')->where('email', $emailN)->countAllResults() > 0
            || $db->table('nato_tenants')->where('email', $emailN)->countAllResults() > 0;
    }

    /** Any non-deleted, non-rejected request already using this value? */
    private function existsBy(string $column, string $value): bool
    {
        return $this->requests
            ->where($column, $value)
            ->whereNotIn('status', [
                SchoolRegistrationRequestModel::STATUS_REJECTED,
                SchoolRegistrationRequestModel::STATUS_CANCELLED,
            ])
            ->countAllResults() > 0;
    }

    /**
     * Fuzzy school-name match against existing requests and existing tenants.
     * Uses similar_text() percentage against the configured threshold.
     */
    private function similarNameExists(string $nameN): bool
    {
        $threshold = $this->config->nameSimilarity * 100;

        // Existing requests
        $rows = $this->requests
            ->select('school_name_normalized')
            ->whereNotIn('status', [
                SchoolRegistrationRequestModel::STATUS_REJECTED,
                SchoolRegistrationRequestModel::STATUS_CANCELLED,
            ])
            ->findAll(500);

        foreach ($rows as $r) {
            if ($this->similarity($nameN, (string) $r['school_name_normalized']) >= $threshold) {
                return true;
            }
        }

        // Existing tenants (a school already on the platform). Read-only.
        try {
            $tenants = db_connect()->table('nato_tenants')
                ->select('name')->where('type', 'school')->get()->getResultArray();
            foreach ($tenants as $t) {
                if ($this->similarity($nameN, self::normalizeName($t['name'])) >= $threshold) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DuplicateDetectionService tenant scan failed: ' . $e->getMessage());
        }

        return false;
    }

    private function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 100.0;
        }
        similar_text($a, $b, $percent);
        return (float) $percent;
    }
}
