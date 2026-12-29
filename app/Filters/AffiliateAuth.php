<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Affiliate portal — affiliate_admin whose tenant is NOT a rental affiliate. */
class AffiliateAuth implements FilterInterface
{
    /**
     * V6.6.000 — paths reachable while the school's Terms & Conditions are
     * unaccepted. The terms screen, its POST and the read-only version page
     * must stay open or the gate would redirect onto a page it also blocks.
     * Same shape as StudentAuth::CONSENT_EXEMPT.
     */
    private const CONSENT_EXEMPT = [
        'affiliate/terms',
        'affiliate/terms/accept',
        'affiliate/terms/version',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')
            || session()->get('user_role') !== 'affiliate_admin'
            || (int) session()->get('is_rental') === 1) {
            return redirect()->to(base_url('affiliate/login'))->with('error', 'Please sign in to the Affiliate portal.');
        }

        // ── Terms & Conditions gate ──────────────────────────────────────
        // Only bites when the school has PUBLISHED terms the affiliate has
        // not accepted (or has accepted an older version). A school with no
        // terms never triggers it. The tenant is the session tenant; the
        // service re-reads its school from the affiliate's own row.
        $path = trim($request->getUri()->getPath(), '/');
        if (!$this->isExempt($path)) {
            $affiliateId = (int) session()->get('tenant_id');
            if ($affiliateId && (new \App\Libraries\AffiliateTermsService())->outstanding($affiliateId)) {
                return redirect()->to(base_url('affiliate/terms'));
            }
        }
    }

    /** True when $path is the terms screen or one of its sub-pages. */
    private function isExempt(string $path): bool
    {
        foreach (self::CONSENT_EXEMPT as $exempt) {
            if ($path === $exempt || str_starts_with($path, $exempt . '/')) {
                return true;
            }
        }
        return false;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
