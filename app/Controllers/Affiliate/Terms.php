<?php

namespace App\Controllers\Affiliate;

use App\Controllers\BaseController;
use App\Libraries\AffiliateTermsService;
use App\Models\AuditModel;

/**
 * Affiliate Terms & Conditions — V6.6.000 (affiliate side).
 *
 * The affiliate admin's view-and-accept screen, routed inside the /affiliate
 * group so AffiliateAuth has already established an affiliate_admin of a
 * non-rental affiliate. AffiliateAuth exempts these paths from its terms gate,
 * otherwise the redirect would loop onto its own target — the same shape as
 * Student\Consent + StudentAuth.
 *
 * TENANT SECURITY: the affiliate is the session tenant, its school is read
 * from the affiliate's own tenant row, and the current version is whatever the
 * school has active. Nothing in the request selects a tenant or a document;
 * the posted policy_id is only COMPARED with the current one as a staleness
 * check.
 */
class Terms extends BaseController
{
    private AffiliateTermsService $svc;
    private int $affiliateId;
    private int $userId;

    public function __construct()
    {
        $this->svc         = new AffiliateTermsService();
        $this->affiliateId = (int) session()->get('tenant_id');
        $this->userId      = (int) session()->get('user_id');
    }

    /** GET /affiliate/terms */
    public function index(): string
    {
        $status  = $this->svc->status($this->affiliateId);
        $history = $this->svc->history($this->affiliateId, $status['school_id']);
        $school  = $status['school_id']
            ? \Config\Database::connect()->table('nato_tenants')->select('name')->where('id', $status['school_id'])->get()->getRowArray()
            : null;

        return view('affiliate/terms', [
            'title'         => 'Terms & Conditions',
            'status'        => $status,
            'history'       => $history,
            'schoolName'    => (string) ($school['name'] ?? 'Your school'),
            'affiliateName' => (string) session()->get('tenant_name'),
        ]);
    }

    /** POST /affiliate/terms/accept */
    public function accept(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Server-side validation: the checkbox must actually be posted; its
        // state is never inferred from the page that rendered it.
        if (!$this->request->getPost('accept_terms')) {
            return redirect()->to(base_url('affiliate/terms'))
                ->with('error', 'You must tick "I have read and agree" to accept the Terms & Conditions.');
        }

        $expected = (int) $this->request->getPost('policy_id') ?: null;
        $res      = $this->svc->accept($this->affiliateId, $this->userId, $this->request->getIPAddress(), $expected);
        if (!$res['ok']) {
            return redirect()->to(base_url('affiliate/terms'))->with('error', $res['msg']);
        }

        AuditModel::record('affiliate_terms_accepted', [
            'entity_type' => 'policy',
            'entity_id'   => (int) $res['policy']['id'],
            'description' => 'Affiliate accepted Terms & Conditions v' . $res['policy']['version'] . ' (IP ' . $this->request->getIPAddress() . ').',
        ]);

        return redirect()->to(base_url('affiliate/dashboard'))->with('success', $res['msg']);
    }

    /** GET /affiliate/terms/version/{id} — read-only view of a version of OUR school's terms. */
    public function version(int $id): string
    {
        $schoolId = $this->svc->schoolOf($this->affiliateId);
        // Scoped to THIS affiliate as well as the school: affiliate A can never
        // open affiliate B's version by changing the id in the URL.
        $policy   = $schoolId ? $this->svc->version($schoolId, $id, $this->affiliateId) : null;
        if (!$policy) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $school = \Config\Database::connect()->table('nato_tenants')->select('name')->where('id', $schoolId)->get()->getRowArray();

        return view('admin/affiliate_terms/version', [
            'title'      => $policy['title'] . ' — v' . $policy['version'],
            'policy'     => $policy,
            // partials/document_body.php is pulled in with $this->include(), which
            // only sees CONTROLLER view data — never locals set inside the view.
            'heading'    => $policy['title'],
            'body'       => $policy['content'],
            'schoolName' => (string) ($school['name'] ?? ''),
            'backUrl'    => base_url('affiliate/terms'),
            'backLabel'  => 'Back to Terms & Conditions',
        ]);
    }
}
