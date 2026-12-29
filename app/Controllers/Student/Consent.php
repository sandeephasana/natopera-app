<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Libraries\ConsentService;

/**
 * Student consent — V4.7.000.
 *
 * The mandatory Terms & Conditions / Waiver screen plus the two document pages.
 * Routed inside the /student group, so StudentAuth has already established that
 * a student is signed in; StudentAuth exempts these paths from the consent gate
 * itself, otherwise the redirect would loop onto its own target.
 *
 * TENANT SECURITY: the tenant is taken from the authenticated student's own row
 * every time. The {tenant_id} in the document URLs is only ever COMPARED with it
 * — never used to look anything up — so a student who edits the URL gets a 404
 * instead of another school's document.
 */
class Consent extends BaseController
{
    private int $studentId;
    private ConsentService $svc;

    public function __construct()
    {
        $this->studentId = (int) session()->get('user_id');
        $this->svc       = new ConsentService();
    }

    /** The student's own row — the only trusted source of student_id + tenant_id. */
    private function me(): ?array
    {
        return $this->svc->studentRow($this->studentId);
    }

    /** GET /student/consent */
    public function index()
    {
        $me = $this->me();
        if (!$me) {
            return redirect()->to(base_url('student/login'));
        }

        $pending = $this->svc->outstanding($me);
        if (!$pending) {
            // Nothing owed (or the school never wrote a document) — never show the screen.
            return redirect()->to($this->destination());
        }

        return view('student/consent', [
            'title'    => 'Required School Agreements',
            'pending'  => $pending,
            'tenantId' => (int) $me['tenant_id'],
        ]);
    }

    /** POST /student/consent/accept */
    public function accept(): \CodeIgniter\HTTP\RedirectResponse
    {
        $me = $this->me();
        if (!$me) {
            return redirect()->to(base_url('student/login'));
        }

        $pending = $this->svc->outstanding($me);
        if (!$pending) {
            return redirect()->to($this->destination());
        }

        // Server-side validation: every OUTSTANDING consent must be ticked.
        // Checkbox state is never inferred from the page that rendered it.
        $missing = [];
        $accept  = [];
        foreach ($pending as $type) {
            if ($this->request->getPost('accept_' . $type)) {
                $accept[] = $type;
            } else {
                $missing[] = ConsentService::label($type);
            }
        }

        if ($missing) {
            return redirect()->back()->withInput()->with('errors', [
                'You must agree to the ' . implode(' and the ', $missing) . ' to continue.',
            ]);
        }

        $this->svc->accept($this->studentId, $accept, $this->request->getIPAddress());

        return redirect()->to($this->destination())
            ->with('success', 'Thank you — your agreements have been recorded.');
    }

    /** GET /student/terms-conditions/{tenant_id} */
    public function terms(int $tenantId)
    {
        return $this->document('terms', $tenantId);
    }

    /** GET /student/waiver-form/{tenant_id} */
    public function waiver(int $tenantId)
    {
        return $this->document('waiver', $tenantId);
    }

    /**
     * Render one document. The requested tenant must be the signed-in student's
     * own tenant, and the document must exist — anything else is a 404.
     */
    private function document(string $type, int $tenantId)
    {
        $me = $this->me();
        if (!$me) {
            return redirect()->to(base_url('student/login'));
        }

        // Foreign tenant_id in the URL → 404. Never a lookup key.
        if ($tenantId !== (int) $me['tenant_id']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $body = $this->svc->document((int) $me['tenant_id'], $type);
        if ($body === null) {
            // Empty-document rule: nothing to show, so there is no page.
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('student/document', [
            'title'      => ConsentService::label($type),
            'heading'    => ConsentService::label($type),
            'body'       => $body,
            'schoolName' => session()->get('tenant_name'),
            'pending'    => $this->svc->outstanding($me),
        ]);
    }

    /** Where to send the student once nothing is outstanding. */
    private function destination(): string
    {
        $intended = (string) session()->get('consent_redirect');
        session()->remove('consent_redirect');

        // Only ever an in-app student path, never an attacker-supplied absolute URL.
        if ($intended !== '' && preg_match('#^student/[A-Za-z0-9/_\-\?=&\.]*$#', $intended)) {
            return base_url($intended);
        }
        return base_url('student/dashboard');
    }
}
