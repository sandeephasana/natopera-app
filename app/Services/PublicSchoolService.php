<?php

namespace App\Services;

/**
 * Public school resolution for the permanent registration URL (V1.2.0).
 *
 *     /school/{slug}/register
 *
 * Turns a public slug into a validated tenant and the branding context the
 * public page needs. It performs NO registration work — it only resolves the
 * school so the existing student-registration flow can run unchanged.
 *
 * Security posture:
 *   • the slug is never trusted — it is normalised and character-checked
 *     before it reaches a query, and is only ever used as a bound parameter
 *   • only ACTIVE schools resolve; inactive / suspended / archived return null
 *     so the caller can show the standard 404
 *   • no tenant id is ever emitted to the client
 */
class PublicSchoolService
{
    /** Feature key that can switch a school's public registration off. */
    public const FEATURE_KEY = 'public_registration';

    /**
     * Resolve a public slug to an active school.
     *
     * @return array|null the tenant row, or null when it must 404
     */
    public function resolve(?string $slug): ?array
    {
        $slug = $this->normaliseSlug($slug);
        if ($slug === null) {
            return null;
        }

        // V4.0.000 — normal Affiliates run their own students, so they get the
        // same public registration page as a school. Previously this was
        // ->where('type','school'), which 404'd every affiliate slug even though
        // the Registration Links page advertises that exact URL.
        //
        // Rental affiliates are excluded: they lease studio time and hold no
        // students. Detection mirrors the established test used elsewhere in the
        // app (see Admin\Calendar::calendarScope()) — tenant_type OR is_rental —
        // rather than introducing a third interpretation. nato_tenants carries
        // both `type` (school|affiliate) and `tenant_type`
        // (school|affiliate|rental_affiliate); `type` gates the coarse kind and
        // `tenant_type`/`is_rental` separate rental from normal affiliates.
        $tenant = db_connect()->table('nato_tenants')
            ->where('slug', $slug)          // bound parameter; unique index
            ->whereIn('type', ['school', 'affiliate'])
            ->where('status', 'active')     // excludes inactive/suspended/archived
            ->where('is_rental', 0)
            ->groupStart()
                ->where('tenant_type IS NULL', null, false)
                ->orWhere('tenant_type !=', 'rental_affiliate')
            ->groupEnd()
            ->get()->getRowArray();

        if ($tenant === null) {
            return null;
        }

        // Belt and braces: the enum should already exclude these.
        if (! empty($tenant['archived_at'])) {
            return null;
        }

        if (! $this->registrationEnabled((int) $tenant['id'])) {
            return null;
        }

        return $tenant;
    }

    /**
     * Public registration is ON for every active school by default — the URL is
     * automatic and needs no setup. A school can opt out by setting
     * {"public_registration": false} in its tenant features.
     */
    public function registrationEnabled(int $tenantId): bool
    {
        try {
            $row = db_connect()->table('nato_tenant_features')
                ->select('features')->where('tenant_id', $tenantId)->get()->getRowArray();

            $features = json_decode((string) ($row['features'] ?? '{}'), true);
            if (! is_array($features) || ! array_key_exists(self::FEATURE_KEY, $features)) {
                return true; // default ON
            }

            return (bool) $features[self::FEATURE_KEY];
        } catch (\Throwable $e) {
            log_message('error', 'PublicSchoolService::registrationEnabled failed: ' . $e->getMessage());
            return true; // fail open — never take a school's signup page down on a read error
        }
    }

    /**
     * Build the `$link`-shaped array the existing registration flow expects.
     * The permanent URL has no token, no expiry and no usage cap — the shape is
     * matched so BOTH entry points feed identical downstream logic.
     */
    public function virtualLink(array $tenant): array
    {
        return [
            'id'         => null,
            'tenant_id'  => (int) $tenant['id'],
            'token'      => null,
            'status'     => 'active',
            'expires_at' => null,
            'max_uses'   => null,
            'used_count' => 0,
            'source'     => 'permanent_url',
        ];
    }

    /** Branding + contact details for the public page and its SEO tags. */
    public function brand(array $tenant): array
    {
        return [
            'name'        => $tenant['name'] ?? 'School',
            'logo'        => $tenant['logo'] ?? null,
            'description' => $tenant['description'] ?? null,
            'address'     => $tenant['address'] ?? null,
            'city'        => $tenant['city'] ?? null,
            'phone'       => $tenant['phone'] ?? null,
            'website'     => $tenant['website'] ?? null,
            'maps'        => $tenant['google_maps_link'] ?? null,
            'social'      => $this->socialLinks($tenant),
            'slug'        => $tenant['slug'] ?? null,
        ];
    }

    /** The permanent public URL for a school (also used for the canonical tag). */
    public function registrationUrl(string $slug): string
    {
        return base_url('school/' . $slug . '/register');
    }

    // ── Internals ────────────────────────────────────────────────────────

    /**
     * Normalise and validate an untrusted slug.
     * Anything outside [a-z0-9-] or over the column length is rejected outright.
     */
    private function normaliseSlug(?string $slug): ?string
    {
        $slug = strtolower(trim((string) $slug));

        if ($slug === '' || strlen($slug) > 120) {
            return null;
        }

        return preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) === 1 ? $slug : null;
    }

    /**
     * `social_media` is free-form TEXT. Accept either a JSON object of
     * platform => url, or newline/comma separated URLs.
     *
     * @return array<int,array{label:string,url:string,icon:string}>
     */
    private function socialLinks(array $tenant): array
    {
        $raw = trim((string) ($tenant['social_media'] ?? ''));
        if ($raw === '') {
            return [];
        }

        $icons = [
            'facebook'  => 'ri-facebook-circle-fill',
            'instagram' => 'ri-instagram-line',
            'youtube'   => 'ri-youtube-fill',
            'twitter'   => 'ri-twitter-x-fill',
            'x'         => 'ri-twitter-x-fill',
            'linkedin'  => 'ri-linkedin-box-fill',
            'tiktok'    => 'ri-tiktok-fill',
            'whatsapp'  => 'ri-whatsapp-line',
        ];

        $out     = [];
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            foreach ($decoded as $platform => $url) {
                $url = trim((string) $url);
                if ($url === '' || ! $this->isSafeUrl($url)) {
                    continue;
                }
                $key   = strtolower((string) $platform);
                $out[] = ['label' => ucfirst($key), 'url' => $url, 'icon' => $icons[$key] ?? 'ri-links-line'];
            }

            return $out;
        }

        foreach (preg_split('/[\r\n,]+/', $raw) as $url) {
            $url = trim($url);
            if ($url === '' || ! $this->isSafeUrl($url)) {
                continue;
            }
            $host  = strtolower((string) parse_url($url, PHP_URL_HOST));
            $icon  = 'ri-links-line';
            $label = 'Website';
            foreach ($icons as $key => $ic) {
                if (str_contains($host, $key)) {
                    $icon  = $ic;
                    $label = ucfirst($key);
                    break;
                }
            }
            $out[] = ['label' => $label, 'url' => $url, 'icon' => $icon];
        }

        return $out;
    }

    /** Only http(s) links are ever rendered — blocks javascript: and data: URIs. */
    private function isSafeUrl(string $url): bool
    {
        return (bool) preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
