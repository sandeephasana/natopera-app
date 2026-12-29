<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AffiliateTermsService;
use App\Models\AuditModel;

/**
 * School → Affiliate Terms & Conditions — V6.6.001 (school side), INDIVIDUAL
 * PER AFFILIATE.
 *
 *   index()      pick an affiliate (overview of every affiliate's own status)
 *   affiliate()  manage ONE affiliate's terms: current version, publish the
 *                next, version history, acceptance status + history
 *   publish()    publish a new version FOR THAT AFFILIATE (school_admin only)
 *   version()    read-only view of one version the school authored
 *
 * Same role gate as Admin\Affiliates (school_admin + staff).
 *
 * TENANT SECURITY: the school is always the signed-in tenant. An affiliate id
 * in the URL is honoured only if that affiliate belongs to this school
 * (AffiliateTermsService::affiliateRow — non-rental, parent_tenant_id = school);
 * a version id only if the school authored it. Anything else is a 404, exactly
 * like Affiliates::ownOr404().
 */
class AffiliateTerms extends BaseController
{
    private AffiliateTermsService $svc;
    private int $schoolId;
    private string $role;

    public function __construct()
    {
        $this->role = (string) session()->get('user_role');
        if (!in_array($this->role, ['school_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc      = new AffiliateTermsService();
        $this->schoolId = (int) session()->get('tenant_id');
    }

    /** This school's affiliate, or 404. */
    private function ownAffiliateOr404(int $affiliateId): array
    {
        $aff = $this->svc->affiliateRow($this->schoolId, $affiliateId);
        if (!$aff) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $aff;
    }

    /** GET /admin/affiliate-terms — choose an affiliate. */
    public function index(): string
    {
        $affiliates = $this->svc->affiliatesOf($this->schoolId);

        return view('admin/affiliate_terms/index', [
            'title'      => 'Affiliate Terms & Conditions',
            'affiliates' => $affiliates,
            'statuses'   => $this->svc->statusForAffiliates($this->schoolId, array_column($affiliates, 'id')),
        ]);
    }

    /**
     * GET /admin/affiliate-terms/affiliate/{affiliate_id} — manage THIS
     * affiliate's terms and see its acceptance ("Terms" / "View Terms & Acceptance").
     */
    public function affiliate(int $affiliateId): string
    {
        $aff      = $this->ownAffiliateOr404($affiliateId);
        $current  = $this->svc->current($this->schoolId, $affiliateId);
        $versions = $this->svc->versions($this->schoolId, $affiliateId);
        $status   = $this->svc->status($affiliateId);
        $history  = $this->svc->history($affiliateId, $this->schoolId);

        // Per-version acceptance for the history card: policy_id → acceptance row.
        $accByPolicy = [];
        foreach ($history as $h) {
            $accByPolicy[(int) $h['policy_id']] ??= $h;
        }

        return view('admin/affiliate_terms/affiliate', [
            'title'       => 'Terms & Conditions — ' . $aff['name'],
            'affiliate'   => $aff,
            'current'     => $current,
            'versions'    => $versions,
            'status'      => $status,
            'history'     => $history,
            'accByPolicy' => $accByPolicy,
            'seed'        => $current ? '' : $this->svc->seedText($this->schoolId),
            'canPublish'  => $this->role === 'school_admin',
        ]);
    }

    /** POST /admin/affiliate-terms/affiliate/{affiliate_id}/publish — school_admin only. */
    public function publish(int $affiliateId): \CodeIgniter\HTTP\RedirectResponse
    {
        $aff  = $this->ownAffiliateOr404($affiliateId);
        $back = base_url('admin/affiliate-terms/affiliate/' . $affiliateId);

        if ($this->role !== 'school_admin') {
            return redirect()->to($back)->with('error', 'Only the school admin can publish affiliate terms.');
        }
        if (!$this->request->getPost('confirm_publish')) {
            return redirect()->to($back)->withInput()
                ->with('error', 'Please confirm that publishing a new version requires ' . $aff['name'] . ' to accept again.');
        }

        $res = $this->svc->publish(
            $this->schoolId,
            $affiliateId,
            (string) $this->request->getPost('title'),
            (string) $this->request->getPost('content'),
            (int) session()->get('user_id')
        );
        if (!$res['ok']) {
            return redirect()->to($back)->withInput()->with('error', $res['msg']);
        }

        AuditModel::record('affiliate_terms_published', [
            'entity_type' => 'policy',
            'entity_id'   => $res['id'],
            'description' => 'Terms & Conditions v' . $res['version'] . ' published for affiliate #' . $affiliateId
                           . ' (' . $aff['name'] . '); that affiliate must re-accept.',
        ]);

        return redirect()->to($back)->with('success', $res['msg']);
    }

    /** GET /admin/affiliate-terms/version/{id} — read-only view of one version this school authored. */
    public function version(int $id): string
    {
        $policy = $this->svc->version($this->schoolId, $id);
        if (!$policy) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return view('admin/affiliate_terms/version', [
            'title'         => $policy['title'] . ' — v' . $policy['version'],
            'policy'        => $policy,
            // partials/document_body.php is pulled in with $this->include(), which
            // only sees CONTROLLER view data — never locals set inside the view.
            'heading'       => $policy['title'],
            'body'          => $policy['content'],
            'schoolName'    => (string) session()->get('tenant_name'),
            'affiliateName' => (string) ($policy['affiliate_name'] ?? ''),
            'backUrl'       => base_url('admin/affiliate-terms/affiliate/' . (int) $policy['affiliate_id']),
            'backLabel'     => 'Back to ' . ($policy['affiliate_name'] ?: 'affiliate') . ' terms',
        ]);
    }
}
