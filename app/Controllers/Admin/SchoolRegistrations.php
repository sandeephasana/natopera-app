<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SchoolRegistrationRequestModel;
use App\Services\DuplicateDetectionService;
use App\Services\RegistrationReviewService;
use App\Services\SchoolProvisioningService;

/**
 * Super Admin — School Registration Review Center (V1.1-005).
 *
 * Review and triage public registration requests. Actions change the request's
 * STATUS ONLY: no tenant, school, school-admin or subscription is created here.
 * Provisioning is V1.1-006.
 *
 * Super-admin only — every other role gets a 404 (same pattern the other
 * platform-level controllers use, so the route is not even discoverable).
 */
class SchoolRegistrations extends BaseController
{
    private SchoolRegistrationRequestModel $requests;
    private RegistrationReviewService $review;

    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->requests = new SchoolRegistrationRequestModel();
        $this->review   = new RegistrationReviewService();
    }

    /** GET admin/school-registrations — filtered, sorted, paginated list. */
    public function index(): string
    {
        $filters = [
            'search'   => trim((string) $this->request->getGet('q')),
            'status'   => (string) $this->request->getGet('status'),
            'country'  => (string) $this->request->getGet('country'),
            'from'     => (string) $this->request->getGet('from'),
            'to'       => (string) $this->request->getGet('to'),
            'sort'     => (string) $this->request->getGet('sort'),
            'dir'      => (string) $this->request->getGet('dir'),
            'archived' => (string) $this->request->getGet('archived'),
        ];

        $perPage = 20;
        $page    = max(1, (int) $this->request->getGet('page'));
        $result  = $this->requests->forReview($filters, $perPage, $page);

        return view('admin/school_registrations/index', [
            'title'     => 'Registration Requests',
            'rows'      => $result['rows'],
            'total'     => $result['total'],
            'pages'     => $result['pages'],
            'page'      => $page,
            'perPage'   => $perPage,
            'filters'   => $filters,
            'counts'    => $this->requests->statusCounts(),
            'countries' => $this->requests->countriesInUse(),
            'statuses'  => SchoolRegistrationRequestModel::STATUSES,
        ]);
    }

    /** GET admin/school-registrations/view/{id} — full detail. */
    public function view(int $id): string
    {
        $row = $this->requests->findAny($id);
        if ($row === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->review->recordView($row);

        // Provisioning readiness (V1.1-006) — drives the explicit button.
        $gate = (new SchoolProvisioningService())->canProvision($id);

        return view('admin/school_registrations/view', [
            'title'      => $row['reference_code'],
            'r'          => $row,
            'notes'      => $this->review->decodeNotes($row),
            'timeline'   => $this->review->timeline($row),
            'duplicates' => (new DuplicateDetectionService())->warningsFor($row, $id),
            'actions'    => $this->review->allowedActions($row),
            'statuses'   => SchoolRegistrationRequestModel::STATUSES,
            'canProvision'      => $gate['ok'],
            'provisionBlocker'  => $gate['error'],
            'provisionWarnings' => $gate['warnings'],
            'invite'            => $this->latestInvitation($row),
            // Every registration email for this request (recipient / subject / status — never bodies or links).
            'emails'            => (new \App\Models\RegistrationEmailLogModel())->forRequest($id),
            'emailKinds'        => \App\Services\RegistrationNotificationService::KIND_LABELS,
        ]);
    }

    /** Most recent activation invitation for a provisioned request, if any. */
    private function latestInvitation(array $row): ?array
    {
        if (empty($row['provisioned_tenant_id'])) {
            return null;
        }

        return (new \App\Models\SchoolAdminInvitationModel())
            ->where('tenant_id', (int) $row['provisioned_tenant_id'])
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * POST admin/school-registrations/provision/{id}
     *
     * Explicit, separate step from Approve — this is the only place a tenant
     * is created from a registration.
     */
    public function provision(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $result = (new SchoolProvisioningService())->provision($id);

        return redirect()->to(base_url('admin/school-registrations/view/' . $id))
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * POST admin/school-registrations/resend-invite/{id}
     *
     * Re-issue the school-admin activation invitation. Any outstanding
     * invitation for that user is invalidated first, so only one is ever live.
     */
    public function resendInvite(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $back = redirect()->to(base_url('admin/school-registrations/view/' . $id));
        $row  = $this->requests->findAny($id);

        if ($row === null || empty($row['provisioned_tenant_id'])) {
            return $back->with('error', 'This request has not been provisioned yet.');
        }

        $user = db_connect()->table('nato_users')
            ->select('id')
            ->where('tenant_id', (int) $row['provisioned_tenant_id'])
            ->where('email', $row['admin_email'])
            ->get()->getRowArray();

        if ($user === null) {
            return $back->with('error', 'The administrator account for this school could not be found.');
        }

        $result = (new \App\Services\InvitationService())->issue(
            (int) $user['id'],
            (int) $row['provisioned_tenant_id'],
            $id,
            (int) session()->get('user_id')
        );

        return $back->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * POST admin/school-registrations/email-retry/{logId} — resend a failed / skipped registration
     * email. Same dedupe key, so a delivered email can never be sent twice.
     */
    public function emailRetry(int $logId): \CodeIgniter\HTTP\RedirectResponse
    {
        $entry = (new \App\Models\RegistrationEmailLogModel())->find($logId);
        if ($entry === null || empty($entry['registration_request_id'])) {
            return redirect()->to(base_url('admin/school-registrations'))->with('error', 'Email record not found.');
        }
        $res = (new \App\Services\RegistrationNotificationService())->retry($logId);

        return redirect()->to(base_url('admin/school-registrations/view/' . (int) $entry['registration_request_id']))
            ->with(($res['status'] ?? '') === 'sent' ? 'success' : 'error', $res['message'] ?? 'Done.');
    }

    /** POST admin/school-registrations/note/{id} — add an internal note. */
    public function note(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $ok = $this->review->addNote($id, (string) $this->request->getPost('note'));

        return redirect()->to(base_url('admin/school-registrations/view/' . $id))
            ->with($ok ? 'success' : 'error', $ok ? 'Note added.' : 'Please enter a note.');
    }

    /** POST admin/school-registrations/action/{id} — apply a status action. */
    public function action(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $result = $this->review->applyAction($id, (string) $this->request->getPost('action'), [
            'reason' => (string) $this->request->getPost('reason'),
            'note'   => (string) $this->request->getPost('note'),
        ]);

        return redirect()->to(base_url('admin/school-registrations/view/' . $id))
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
