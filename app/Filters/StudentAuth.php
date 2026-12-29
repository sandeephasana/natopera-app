<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Student portal — student role only, with active-account check. */
class StudentAuth implements FilterInterface
{
    /**
     * V4.7.000 — paths reachable while a consent is outstanding. The consent
     * screen itself and the two documents must stay open, or the gate would
     * redirect onto a page it also blocks (an infinite loop). Logout lives
     * outside the /student group, so it is unaffected either way.
     */
    private const CONSENT_EXEMPT = [
        'student/consent',
        'student/consent/accept',
        'student/terms-conditions',
        'student/waiver-form',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn') || session()->get('user_role') !== 'student') {
            return redirect()->to(base_url('student/login'))->with('error', 'Please sign in to the Student portal.');
        }

        // session user_id holds the nato_students.id for the student portal
        $studentId = (int) session()->get('user_id');
        if ($studentId) {
            // V4.7.000 — the consent columns are read in the SAME query that already
            // ran here for the status check, so the gate costs no extra round-trip.
            $row = \Config\Database::connect()->table('nato_students')
                ->select('status, tenant_id, terms_accepted_at, waiver_accepted_at')
                ->where('id', $studentId)->get()->getRowArray();
            if (!$row || $row['status'] !== 'active') {
                session()->destroy();
                return redirect()->to(base_url('student/login'))->with('error', 'Your account has been deactivated.');
            }

            // ── Terms & Waiver gate ──────────────────────────────────────────
            // Only bites when the school actually has the document AND the
            // student has not accepted it. A tenant with neither document never
            // sees this screen, so existing students are not locked out.
            $path = trim($request->getUri()->getPath(), '/');
            if (!$this->isExempt($path)) {
                $outstanding = (new \App\Libraries\ConsentService())->outstanding($row);
                if ($outstanding) {
                    // Remember where they were headed so they land there afterwards.
                    if ($request->getMethod() === 'GET') {
                        session()->set('consent_redirect', $path);
                    }
                    return redirect()->to(base_url('student/consent'));
                }
            }
        }
    }

    /** True when $path is the consent screen or one of the document pages. */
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
