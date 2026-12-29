<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * V5.9.620 — global listing-state preservation ("return to the same view").
 *
 * Problem: after an action (update, delete, archive, bulk…) most controllers
 * finish with redirect()->to(base_url('admin/<list>')), the bare list URL, so
 * the tab, filters, search, sorting and page the user was on are lost.
 *
 * Solution (one place, no per-controller code):
 *  1. REMEMBER — every successful, non-AJAX HTML GET of a LISTING page (a path
 *     with no numeric id segment) stores its query string in the user's own
 *     session, keyed by path. Opening the list with no query clears it (the user
 *     chose the default view).
 *  2. RESTORE — when any request on another path answers with a redirect to
 *     exactly that list path WITHOUT a query, the stored query is appended.
 *  3. LINK — a GET of `<list>?_restore=1` (for JS navigations) redirects to the
 *     list with its stored state, or the bare list if none.
 *
 * Safety: the destination path is never taken from user input — only the query
 * of a redirect the controller already chose is filled in, rebuilt with
 * http_build_query from whitelisted key names. So no open redirect is possible;
 * CSRF, auth filters, tenant isolation and permissions are untouched (the list
 * controller still validates every parameter as on a normal visit). Redirects
 * that already carry a query (deliberate destinations) are never changed.
 * Create flows (…/store, …/create) are skipped so a new record is not hidden by
 * an old filter.
 */
class ListState implements FilterInterface
{
    private const KEY        = '_list_state';
    private const MAX_PATHS  = 40;
    private const MAX_QUERY  = 2000;

    /** Query keys never remembered: one-shot actions, modal openers, exports, tokens. */
    private const DROP_KEYS = ['_restore', 'open', 'print', 'autoprint', 'export', 'download', 'format',
        'token', 'csrf_test_name', 'success', 'error', 'msg', 'new', 'created', 'just',
        'next', 'return', 'return_to', 'returnurl', 'redirect', 'redirect_to', 'url', 'goto', 'continue'];

    /** Path fragments that are never listings (auth / onboarding / files). */
    private const SKIP_PATH = '#(^|/)(login|logout|register|register-school|forgot|reset|password|consent|verify|otp|api|uploads|files|download|export|print)(/|$)#i';

    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) !== 'GET' || (string) $request->getGet('_restore') !== '1') {
            return null;
        }
        $path = self::path($request);
        if ($path === '' || ! self::isListPath($path)) {
            return null;
        }
        $qs = self::stored($path);
        return redirect()->to(self::url($path, $qs));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        try {
            $path = self::path($request);
            if ($response instanceof RedirectResponse || in_array($response->getStatusCode(), [301, 302, 303, 307, 308], true)) {
                $this->restore($request, $response, $path);
            } elseif (strtoupper($request->getMethod()) === 'GET') {
                $this->remember($request, $response, $path);
            }
        } catch (\Throwable $e) {
            // Navigation nicety only — never break a request over it.
            log_message('error', 'ListState: ' . $e->getMessage());
        }
        return $response;
    }

    // ── remember ────────────────────────────────────────────────────────

    private function remember(RequestInterface $request, ResponseInterface $response, string $path): void
    {
        if ($path === '' || ! self::isListPath($path) || $response->getStatusCode() !== 200) return;
        if (method_exists($request, 'isAJAX') && $request->isAJAX()) return;
        $ct = strtolower($response->getHeaderLine('Content-Type'));
        if ($ct !== '' && strpos($ct, 'text/html') === false) return;   // exports, JSON, files

        $qs    = self::clean((string) ($_SERVER['QUERY_STRING'] ?? $request->getUri()->getQuery()));
        $state = (array) (session()->get(self::KEY) ?? []);
        unset($state[$path]);
        if ($qs !== '') {
            $state[$path] = $qs;                                   // most recent last
            if (count($state) > self::MAX_PATHS) {
                $state = array_slice($state, -self::MAX_PATHS, null, true);
            }
        }
        session()->set(self::KEY, $state);
    }

    // ── restore ─────────────────────────────────────────────────────────

    private function restore(RequestInterface $request, ResponseInterface $response, string $current): void
    {
        $loc = $response->getHeaderLine('Location');
        if ($loc === '') return;
        $u = parse_url($loc);
        if ($u === false || isset($u['query']) || isset($u['user']) || isset($u['pass'])) return;

        $base = parse_url(base_url('/'));
        if (isset($u['host']) && (strcasecmp($u['host'], (string) ($base['host'] ?? '')) !== 0
            || (int) ($u['port'] ?? 0) !== (int) ($base['port'] ?? 0))) {
            return;                                                // another site — never touch
        }
        $target = self::relative((string) ($u['path'] ?? ''));
        if ($target === '' || $target === $current || ! self::isListPath($target)) return;
        if (preg_match('#/(store|create)$#', $current)) return;    // a new record must not be hidden by an old filter

        $qs = self::stored($target);
        if ($qs === '') return;
        $response->setHeader('Location', self::url($target, $qs) . (isset($u['fragment']) ? '#' . $u['fragment'] : ''));
    }

    // ── helpers ─────────────────────────────────────────────────────────

    /** The app-relative path of a URL path ('/admin/classes/' → 'admin/classes'). */
    private static function relative(string $urlPath): string
    {
        $basePath = trim((string) (parse_url(base_url('/'), PHP_URL_PATH) ?? ''), '/');
        $p = trim(rawurldecode($urlPath), '/');
        if ($basePath !== '' && stripos($p . '/', $basePath . '/') === 0) {
            $p = trim(substr($p, strlen($basePath)), '/');
        }
        $p = preg_replace('#^index\.php/?#', '', $p);
        return preg_match('#^[A-Za-z0-9/_\-]+$#', $p) ? strtolower($p) : '';
    }

    private static function path(RequestInterface $request): string
    {
        return self::relative((string) $request->getUri()->getPath());
    }

    /** Listing pages only: no numeric id segment, not an auth/file path. */
    private static function isListPath(string $p): bool
    {
        return $p !== '' && ! preg_match('#(^|/)\d+(/|$)#', $p) && ! preg_match(self::SKIP_PATH, $p);
    }

    /** Rebuild a query from safe key names and scalar (or flat array) values. */
    private static function clean(string $qs): string
    {
        if ($qs === '') return '';
        parse_str($qs, $in);
        $out = [];
        foreach ($in as $k => $v) {
            if (! is_string($k) || ! preg_match('/^[A-Za-z0-9_\-]{1,40}$/', $k) || in_array(strtolower($k), self::DROP_KEYS, true)) continue;
            if (is_array($v)) {
                $v = array_values(array_filter($v, static fn ($x) => is_scalar($x) && strlen((string) $x) <= 200));
                if ($v) $out[$k] = array_map('strval', $v);
            } elseif (is_scalar($v) && strlen((string) $v) <= 200) {
                $out[$k] = (string) $v;
            }
        }
        $q = http_build_query($out);
        return strlen($q) <= self::MAX_QUERY ? $q : '';
    }

    private static function stored(string $path): string
    {
        $state = session()->get(self::KEY);
        return is_array($state) && isset($state[$path]) && is_string($state[$path]) ? self::clean($state[$path]) : '';
    }

    private static function url(string $path, string $qs): string
    {
        return base_url($path) . ($qs !== '' ? '?' . $qs : '');
    }
}
