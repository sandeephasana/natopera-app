<?php

/**
 * celebrate_helper — V1.2.000 Smart Celebrations & Real-Time Action Alerts.
 *
 * Builds the boot payload that partials/celebrate.php inlines into every
 * authenticated layout (admin / app / parent) so the browser-side manager
 * (assets/js/celebrate.js) starts with this principal's pending celebrations
 * already in hand — no extra request on page load — and knows where to poll
 * for new ones and for real-time action alerts (new nato_notifications rows).
 */

use App\Services\CelebrationService;

if (!function_exists('celebrate_boot')) {
    /**
     * Boot payload for the current principal, or null when nobody eligible is
     * signed in. Pending celebrations are marked shown as they are handed out.
     */
    function celebrate_boot(): ?array
    {
        $p = CelebrationService::principal();
        if (!$p) {
            return null;
        }
        $svc = new CelebrationService();
        try {
            $pending = $svc->pendingFor($p, 6, false);
        } catch (\Throwable $e) {
            // Table missing (SQL 74 not applied yet) or any DB hiccup → boot
            // without pending items; the page must never break over confetti.
            log_message('error', 'celebrate_boot: ' . $e->getMessage());
            $pending = [];
        }

        return [
            'principal'   => $p['kind'] . ':' . $p['id'],
            'role'        => $p['role'],
            // Action feedback ("sweet alert"): the request's flash messages, surfaced as auto-hiding toasts
            // by the manager. Views keep their inline banners; reading flashdata here does not consume it.
            'flash'       => celebrate_flash_messages(),
            'pendingUrl'  => base_url('celebrate/pending'),
            'ackUrl'      => base_url('celebrate/ack'),
            // Where a clicked real-time alert goes (marks it read, then follows its link).
            'openUrl'     => $p['kind'] === 'parent' ? base_url('parent/notifications/read/') : base_url('notify/open/'),
            'centerUrl'   => $p['kind'] === 'parent' ? base_url('parent/notifications') : base_url('notify'),
            'badge'       => $p['kind'] === 'parent' ? 'a.pbell[href*="parent/notifications"] .ds-badge' : '#saasNotiCount',
            'badgeHost'   => $p['kind'] === 'parent' ? 'a.pbell[href*="parent/notifications"]' : '.saas-topbar [aria-label="Notifications"]',
            'pollMs'      => 20000,
            'pending'     => $pending,
        ];
    }
}

if (!function_exists('celebrate_flash_messages')) {
    /**
     * The current request's flash messages as [{type, text}] for the toast stack.
     * success | error | warning | info only — validation 'errors' arrays stay inline next to their fields.
     */
    function celebrate_flash_messages(): array
    {
        $out = [];
        foreach (['success', 'error', 'warning', 'info'] as $key) {
            $v = session()->getFlashdata($key);
            if (is_array($v)) {
                $v = implode(' ', array_filter(array_map('strval', $v)));
            }
            if (!is_string($v)) {
                continue;
            }
            $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
            if ($text !== '') {
                $out[] = ['type' => $key, 'text' => mb_substr($text, 0, 300)];
            }
        }
        return $out;
    }
}

if (!function_exists('celebrate_boot_public')) {
    /**
     * Boot payload for a PUBLIC page (no principal): only a one-shot flash
     * celebration, no polling, no acknowledgement. Null when there is nothing.
     */
    function celebrate_boot_public(): ?array
    {
        $flash = session()->getFlashdata('celebrate_public');
        if (!$flash || !is_array($flash)) {
            return null;
        }
        return [
            'principal'  => 'public',
            'role'       => 'public',
            'pendingUrl' => '',
            'ackUrl'     => '',
            'openUrl'    => '',
            'centerUrl'  => '',
            'badge'      => '',
            'badgeHost'  => '',
            'pollMs'     => 0,
            'pending'    => [$flash],
        ];
    }
}
