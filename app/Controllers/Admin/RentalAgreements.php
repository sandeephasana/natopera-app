<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RentalAgreementModel;
use App\Models\RentalCreditLedgerModel;
use App\Models\RentalReconciliationModel;
use App\Models\TenantModel;
use App\Models\AuditModel;
use App\Services\RentalAgreementBillingService;

/**
 * Phase 7A — Step 23C Rental Agreement Management.
 * Create / renew / suspend / terminate rental agreements between a school
 * and its rental affiliates.
 *
 * V7.1.000 — the agreement carries a recurring WEEKLY SCHEDULE (slots per day,
 * several allowed) from which weekly hours and every invoice are computed
 * server-side; manual weekly/monthly hour entry is gone. New: view() (detail +
 * billing history) and generate() (invoices for the periods that are due).
 */
class RentalAgreements extends BaseController
{
    private RentalAgreementModel $model;
    private RentalAgreementBillingService $billing;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        // School side manages agreements. A rental affiliate may VIEW/PRINT only
        // its OWN agreement: ownOr404() enforces ownership and 404s affiliates on
        // every managing action; index()/store() call schoolOnly() explicitly.
        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff', 'affiliate_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        helper('tenantscope');
        scope_require_tenant($this->role, $this->tenantId, true);   // fail closed: a scoped role with no tenant/parent must never fall through to "all records"
        $this->model   = new RentalAgreementModel();
        $this->billing = new RentalAgreementBillingService();
    }

    /** Affiliates never reach the list or create agreements. */
    private function schoolOnly(): void
    {
        if ($this->role === 'affiliate_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    private function scopeSchool(): ?int
    {
        // school_admin/staff are locked to their own school; super_admin sees all
        return in_array($this->role, ['school_admin', 'staff']) ? $this->tenantId : null;
    }

    /** The agreement, only if the caller may see it (school owner, affiliate owner, or super admin). */
    private function ownOr404(int $id, bool $manage = false): array
    {
        $ag = $this->model->getById($id);
        if (!$ag) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if ($this->role === 'affiliate_admin' && ($manage || (int) $ag['rental_affiliate_id'] !== $this->tenantId)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (in_array($this->role, ['school_admin', 'staff'], true) && (int) $ag['school_id'] !== $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $ag;
    }

    public function index(): string
    {
        $this->schoolOnly();
        $this->model->markExpired();
        $schoolId = $this->scopeSchool();
        $tenantModel = new TenantModel();

        // super_admin: no school_id = every school; ?school_id=X = only school X.
        // (Same pattern as AdditionalHours::getScope(), but the id must be a real
        // school tenant — anything else means "all schools".) school_admin/staff
        // never reach this branch: scopeSchool() already pins them to their own
        // school and a posted/query school_id can NOT widen or move that scope.
        if ($this->role === 'super_admin') {
            $wanted = (int) ($this->request->getGet('school_id') ?? 0);
            $school = $wanted > 0 ? $tenantModel->find($wanted) : null;
            $schoolId = ($school && ($school['type'] ?? '') === 'school') ? $wanted : null;
        }

        // V7.2.001 — default view is ACTIVE agreements only. A first visit has no
        // ?status at all → default to 'active'. Once the status dropdown is
        // submitted (even as "All Statuses", which posts an empty string) that
        // explicit choice is honoured, including showing every status.
        $statusParam  = $this->request->getGet('status');
        $statusFilter = $statusParam !== null ? ($statusParam ?: null) : 'active';

        $filters = [
            'school_id'    => $schoolId,
            'affiliate_id' => $this->request->getGet('affiliate_id') ?: null,
            'status'       => $statusFilter,
        ];

        $agreements = $this->model->getAgreements($filters);
        foreach ($agreements as &$a) {
            $a['slots']        = $this->billing->slotsFor((int) $a['id']);
            $a['weekly_hours_calc'] = RentalAgreementBillingService::weeklyHours($a['slots']);
        }
        unset($a);

        return view('admin/rental_agreements/index', [
            'title'      => 'Rental Agreements',
            'role'       => $this->role,
            'agreements' => $agreements,
            'stats'      => $this->model->getStats($schoolId),
            'affiliates' => $tenantModel->getRentalAffiliates($schoolId ? ['parent_id' => $schoolId] : []),
            'schools'    => $this->role === 'super_admin' ? $tenantModel->getSchoolsForSelect() : [],
            'statuses'   => RentalAgreementModel::STATUSES,
            'filters'    => $filters,
            'schoolId'   => $schoolId,
            'errors'     => session()->getFlashdata('errors') ?? [],
        ]);
    }

    /**
     * Shared server-side validation for store/update: dates, rate, and the
     * weekly schedule (every duration and overlap is recomputed here).
     *
     * @return array{ok:bool, errors:string[], data:array, slots:array}
     */
    private function validateAgreement(bool $creating): array
    {
        $rules = [
            'agreement_start_date' => 'required|valid_date',
            'agreement_end_date'   => 'permit_empty|valid_date',
            'billing_start_date'   => 'permit_empty|valid_date',
            'billing_frequency'    => 'required|in_list[weekly,monthly]',
            'hourly_rate'          => 'required|numeric|greater_than_equal_to[0]',
        ];
        if ($creating) {
            $rules['school_id']           = 'required|integer';
            $rules['rental_affiliate_id'] = 'required|integer';
        }
        $errors = [];
        if (!$this->validate($rules)) {
            $errors = array_values($this->validator->getErrors());
        }
        $start = (string) $this->request->getPost('agreement_start_date');
        $end   = (string) ($this->request->getPost('agreement_end_date') ?: '');
        $bill  = (string) ($this->request->getPost('billing_start_date') ?: '');
        if ($start !== '' && $end !== '' && $end < $start) {
            $errors[] = 'Agreement end date must be on or after the start date.';
        }
        if ($bill !== '' && $start !== '' && ($bill < $start || ($end !== '' && $bill > $end))) {
            $errors[] = 'Billing start date must fall within the agreement dates.';
        }
        $norm = $this->billing->normalizeSlots(
            (array) ($this->request->getPost('slot_day') ?? []),
            (array) ($this->request->getPost('slot_start') ?? []),
            (array) ($this->request->getPost('slot_end') ?? [])
        );
        $errors = array_merge($errors, $norm['errors']);
        if (($this->request->getPost('billing_type') ?: 'hourly') === 'hourly' && !$norm['slots'] && !$errors) {
            $errors[] = 'Add at least one weekly time slot — hourly billing is calculated from the schedule.';
        }

        $weekly  = RentalAgreementBillingService::weeklyHours($norm['slots']);
        $data = [
            'agreement_start_date' => $start,
            'agreement_end_date'   => $end !== '' ? $end : null,
            'billing_frequency'    => $this->request->getPost('billing_frequency'),
            'billing_type'         => $this->request->getPost('billing_type') ?: 'hourly',
            'hourly_rate'          => round((float) $this->request->getPost('hourly_rate'), 2),
            'daily_rate'           => $this->request->getPost('daily_rate')   ? (float) $this->request->getPost('daily_rate')   : null,
            'weekly_rate'          => $this->request->getPost('weekly_rate')  ? (float) $this->request->getPost('weekly_rate')  : null,
            'monthly_rate'         => $this->request->getPost('monthly_rate') ? (float) $this->request->getPost('monthly_rate') : null,
            'fixed_amount'         => $this->request->getPost('fixed_amount') ? (float) $this->request->getPost('fixed_amount') : null,
            'billing_start_date'   => $bill !== '' ? $bill : null,
            'due_day'              => $this->request->getPost('due_day') ? max(1, min(28, (int) $this->request->getPost('due_day'))) : 15,
            // DERIVED from the schedule (never posted). monthly_hours is the
            // legacy 52/12 estimate kept only for older readers (dashboard,
            // calendar); invoices never use it.
            'weekly_hours'         => $weekly,
            'monthly_hours'        => round($weekly * 52 / 12, 2),
            'notes'                => $this->request->getPost('notes'),
        ];
        return ['ok' => !$errors, 'errors' => $errors, 'data' => $data, 'slots' => $norm['slots']];
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->schoolOnly();
        $v = $this->validateAgreement(true);
        if (!$v['ok']) {
            return redirect()->back()->withInput()->with('errors', $v['errors']);
        }
        $schoolId = $this->scopeSchool() ?? (int) $this->request->getPost('school_id');
        $affiliateId = (int) $this->request->getPost('rental_affiliate_id');
        // The affiliate must be a rental affiliate OF this school — never trusted from the form.
        $aff = \Config\Database::connect()->table('nato_tenants')->where('id', $affiliateId)->where('type', 'affiliate')
            ->where('is_rental', 1)->where('parent_tenant_id', $schoolId)->countAllResults();
        if (!$aff) {
            return redirect()->back()->withInput()->with('errors', ['That rental affiliate does not belong to this school.']);
        }

        $id = $this->model->createAgreement($v['data'] + [
            'school_id'           => $schoolId,
            'rental_affiliate_id' => $affiliateId,
            'status'              => 'active',
        ]);
        $this->billing->saveSlots($this->model->getById($id), $v['slots'], (int) session()->get('user_id'));

        AuditModel::record('system', ['entity_type' => 'agreement', 'entity_id' => $id,
            'description' => sprintf('Rental agreement created: %s/week × $%.2f, %s billing, %d slot(s)', $v['data']['weekly_hours'], $v['data']['hourly_rate'], $v['data']['billing_frequency'], count($v['slots']))]);
        return redirect()->to(base_url('admin/rental-agreements/view/' . $id))->with('success', 'Agreement created.');
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $ag = $this->ownOr404($id, true);
        $v  = $this->validateAgreement(false);
        if (!$v['ok']) {
            return redirect()->back()->withInput()->with('errors', $v['errors']);
        }
        // Historical invoices keep their own snapshot; only periods generated
        // from now on use the new schedule / rate.
        $this->model->updateAgreement($id, $v['data']);
        $this->billing->saveSlots($this->model->getById($id), $v['slots'], (int) session()->get('user_id'));

        $invoiced = \Config\Database::connect()->table('nato_rental_payments')->where('agreement_id', $id)->countAllResults();
        AuditModel::record('rental_agreement_updated', ['entity_type' => 'agreement', 'entity_id' => $id,
            'description' => sprintf('Rental agreement #%d updated (rate $%.2f→$%.2f, %s h/week, %d slot(s)); %d existing invoice(s) untouched',
                $id, (float) $ag['hourly_rate'], $v['data']['hourly_rate'], $v['data']['weekly_hours'], count($v['slots']), $invoiced)]);
        return redirect()->to(base_url('admin/rental-agreements/view/' . $id))
            ->with('success', 'Agreement updated.' . ($invoiced ? ' ' . $invoiced . ' existing invoice(s) keep their original calculation; the new schedule and rate apply to future periods.' : ''));
    }

    /** GET /admin/rental-agreements/view/{id} — detail: schedule, hours, billing history. */
    public function view(int $id): string
    {
        $ag      = $this->ownOr404($id);
        $tenants = new TenantModel();
        $slots   = $this->billing->slotsFor($id);

        // Business Case 6 — school-side only (super_admin/school_admin/staff);
        // an affiliate viewing this same shared page never sees reconciliation
        // here at all — their read-only view lives on the portal invoice page
        // (RentalBilling::portalInvoice()), per the approved plan.
        $canSeeReconciliation = $this->role !== 'affiliate_admin';
        $reconciliationByPeriod = [];
        if ($canSeeReconciliation) {
            $reconModel = new RentalReconciliationModel();
            $today = date('Y-m-d');
            foreach ($this->billing->preview($ag) as $p) {
                if (empty($p['invoice']) || $p['period']['end'] >= $today) {
                    continue; // no invoice yet, or period hasn't ended — nothing to reconcile yet
                }
                $reconciliationByPeriod[$p['period']['key']] = $reconModel->findEffectiveForSchool($id, $p['period']['key'], (int) $ag['school_id']);
            }
        }

        // Monthly Activity month: the current month, clamped into the agreement term (so a term that has not
        // started yet opens on its first month and an ended one on its last). An explicit ?month= is honoured as
        // typed — outside the term it simply shows no recurring activity.
        $termFrom = substr((string) ($ag['agreement_start_date'] ?? ''), 0, 7) ?: null;
        $termTo   = substr((string) ($ag['agreement_end_date'] ?? ''), 0, 7) ?: null;
        $month = trim((string) $this->request->getGet('month'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
            if ($termFrom && $month < $termFrom) $month = $termFrom;
            if ($termTo && $month > $termTo)     $month = $termTo;
        }

        return view('admin/rental_agreements/view', [
            'title'     => 'Rental Agreement #' . $id,
            'role'      => $this->role,
            'ag'        => $ag,
            'school'    => $tenants->find($ag['school_id']),
            'affiliate' => $tenants->find($ag['rental_affiliate_id']),
            'slots'     => $slots,
            'weekly'    => RentalAgreementBillingService::weeklyHours($slots),
            'preview'   => $this->billing->preview($ag),
            'invoices'  => array_values($this->billing->invoicesFor($id)),
            'notBillable' => $this->billing->notBillableReason($ag),
            'canManage' => in_array($this->role, ['super_admin', 'school_admin'], true),
            // Business Case 6
            'canSeeReconciliation' => $canSeeReconciliation,
            'canFinalizeReconciliation' => in_array($this->role, ['super_admin', 'school_admin'], true),
            'reconciliationByPeriod' => $reconciliationByPeriod,
            // Monthly Activity — recurring occurrences + overrides/makeups + approved additional hours, combined
            'activityMonth' => $month,
            'activityTerm'  => ['from' => $termFrom, 'to' => $termTo],
            'activity'      => $this->billing->monthlyActivity($ag, $month),
        ]);
    }

    /** POST /admin/rental-agreements/generate/{id} — invoices for every period that is due (or one period_key). */
    public function generate(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'], true)) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $ag  = $this->ownOr404($id, true);
        $key = trim((string) $this->request->getPost('period_key'));
        $uid = (int) session()->get('user_id');
        if ($key !== '') {
            $period = null;
            foreach ($this->billing->periods($ag) as $p) {
                if ($p['key'] === $key) { $period = $p; break; }
            }
            if (!$period) {
                return redirect()->back()->with('error', 'Unknown billing period.');
            }
            $r = $this->billing->generate($ag, $period, 'manual', $uid);
            return redirect()->to(base_url('admin/rental-agreements/view/' . $id))->with($r['ok'] ? 'success' : 'error', $r['msg']);
        }
        $r = $this->billing->generateDueFor($ag, null, 'manual', $uid);
        $msg = $r['created'] . ' invoice(s) generated' . ($r['skipped'] ? ', ' . $r['skipped'] . ' already existed' : '') . ($r['errors'] ? '. ' . implode(' ', $r['errors']) : '.');
        return redirect()->to(base_url('admin/rental-agreements/view/' . $id))->with($r['errors'] && !$r['created'] ? 'error' : 'success', $msg);
    }

    public function renew(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $a = $this->ownOr404($id, true);
        // Extend by 1 year from the later of (current end date, today)
        $base    = ($a['agreement_end_date'] && $a['agreement_end_date'] > date('Y-m-d')) ? $a['agreement_end_date'] : date('Y-m-d');
        $newEnd  = date('Y-m-d', strtotime($base . ' +1 year'));
        $this->model->renew($id, $newEnd);
        return redirect()->back()->with('success', 'Agreement renewed to ' . date('d M Y', strtotime($newEnd)) . '.');
    }

    public function setStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownOr404($id, true);
        $status = $this->request->getPost('status');
        $this->model->setStatus($id, $status);
        return redirect()->back()->with('success', 'Agreement marked ' . esc($status) . '.');
    }

    /**
     * Printable agreement document (V1.5.001). Reuses the platform's HTML-as-PDF
     * print pattern (browser print → PDF). Accessible to the school that owns it
     * and the rental affiliate it belongs to.
     */
    public function pdf(int $id): string
    {
        $ag      = $this->ownOr404($id);
        $tenants = new TenantModel();
        $slots   = $this->billing->slotsFor($id);
        return view('admin/rental_agreements/pdf', [
            'ag'        => $ag,
            'school'    => $tenants->find($ag['school_id']),
            'affiliate' => $tenants->find($ag['rental_affiliate_id']),
            'slots'     => $slots,
            'weekly'    => RentalAgreementBillingService::weeklyHours($slots),
        ]);
    }

    // ── Month-End Reconciliation (Business Case 6, V-RECON-001) ─────────────
    // School-side only. ownOr404($id, true) is used throughout so an
    // affiliate_admin — even one who owns this exact agreement — gets 404 on
    // every one of these three actions; their read-only view is on the
    // portal invoice page (RentalBilling::portalInvoice()), never here.

    /**
     * Locate the period + its already-generated invoice for a reconciliation
     * action, or return a [null,null,error-message] triple. Shared by
     * preview/finalize so both validate identically — server-side, never
     * trusting anything the browser sends beyond the id/periodKey in the URL.
     */
    private function reconciliationTarget(array $ag, string $periodKey): array
    {
        $period = null;
        foreach ($this->billing->periods($ag) as $p) {
            if ($p['key'] === $periodKey) { $period = $p; break; }
        }
        if (!$period) {
            return [null, null, 'Unknown billing period.'];
        }
        $invoice = $this->billing->invoicesFor((int) $ag['id'])[$periodKey] ?? null;
        if (!$invoice) {
            return [null, null, 'No invoice has been generated for ' . $period['label'] . ' yet — nothing to reconcile.'];
        }
        // Defence in depth: invoicesFor() already filters by agreement_id, but
        // an invoice must never be reconciled against the wrong agreement.
        if ((int) $invoice['agreement_id'] !== (int) $ag['id']) {
            return [null, null, 'Invoice does not belong to this agreement.'];
        }
        return [$period, $invoice, null];
    }

    /** GET /admin/rental-agreements/{id}/reconciliation/{periodKey} — LIVE preview, never persisted. */
    public function reconciliationPreview(int $id, string $periodKey): string
    {
        $ag = $this->ownOr404($id, true);
        [$period, $invoice, $error] = $this->reconciliationTarget($ag, $periodKey);
        if ($error) {
            return view('admin/rental_agreements/_reconciliation_card', [
                'mode' => 'error', 'message' => $error, 'ag' => $ag, 'period' => $period ?? ['key' => $periodKey],
            ]);
        }

        $result = $this->billing->reconcile($ag, $invoice);
        return view('admin/rental_agreements/_reconciliation_card', [
            'mode'           => 'preview',
            'ag'             => $ag,
            'period'         => $period,
            'invoice'        => $invoice,
            'result'         => $result,
            'reconciliation' => null,
            'periodEnded'    => $period['end'] < date('Y-m-d'),
        ]);
    }

    /** POST /admin/rental-agreements/{id}/reconciliation/{periodKey}/finalize */
    public function reconciliationFinalize(int $id, string $periodKey): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'], true)) {
            return redirect()->back()->with('error', 'Not authorised to finalize a reconciliation.');
        }
        $ag = $this->ownOr404($id, true);
        [$period, $invoice, $error] = $this->reconciliationTarget($ag, $periodKey);
        if ($error) {
            return redirect()->back()->with('error', $error);
        }
        // Period-end rule is enforced here, server-side — never by UI button visibility alone.
        if ($period['end'] >= date('Y-m-d')) {
            return redirect()->back()->with('error', 'This billing period has not ended yet — reconciliation cannot be finalized until after ' . date('M d, Y', strtotime($period['end'])) . '.');
        }

        $reconModel = new RentalReconciliationModel();
        if ($reconModel->hasEffective($id, $periodKey)) {
            return redirect()->back()->with('error', 'This period already has a finalized reconciliation. Use a correction if the figures need to change.');
        }

        // Recalculated server-side right here, right now — nothing the browser
        // could have submitted for a preview is trusted for the actual finalize.
        $result = $this->billing->reconcile($ag, $invoice);

        $userId = (int) session()->get('user_id');
        $db = \Config\Database::connect();
        $db->transStart();

        $reconId = $reconModel->insertFinalized([
            'agreement_id'             => $id,
            'rental_payment_id'        => (int) $invoice['id'],
            'school_id'                => (int) $ag['school_id'],
            'rental_affiliate_id'      => (int) $ag['rental_affiliate_id'],
            'period_key'               => $periodKey,
            'period_start'             => $period['start'],
            'period_end'               => $period['end'],
            'original_amount'          => $result['original_amount'],
            'original_scheduled_hours' => $result['original_scheduled_hours'],
            'cancelled_hours'          => $result['cancelled_hours'],
            'rescheduled_net_hours'    => $result['rescheduled_net_hours'],
            'additional_hours_new'     => $result['additional_hours_new'],
            'credit_amount'            => $result['credit_amount'],
            'additional_charge_amount' => $result['additional_charge_amount'],
            'net_adjustment'           => $result['net_adjustment'],
            'final_amount'             => $result['final_amount'],
            'calculation_snapshot'     => json_encode($result),
            'finalized_by'             => $userId,
        ]);

        $creditId = null;
        if ($result['net_adjustment'] < 0) {
            $creditId = (new RentalCreditLedgerModel())->createCredit(
                $reconId, $id, (int) $ag['school_id'], (int) $ag['rental_affiliate_id'],
                abs($result['net_adjustment'])
            );
        }

        $db->transComplete();
        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Reconciliation could not be saved — no partial record was created. Please try again.');
        }

        AuditModel::record('rental_reconciliation_finalized', [
            'entity_type' => 'rental_reconciliation', 'entity_id' => $reconId,
            'description' => sprintf(
                'Reconciliation #%d finalized for agreement #%d, invoice %s, period %s: net adjustment $%.2f, final amount $%.2f',
                $reconId, $id, $invoice['invoice_number'] ?: ('#' . $invoice['id']), $period['label'], $result['net_adjustment'], $result['final_amount']
            ),
        ]);

        // Business Case 6B — a fresh credit doesn't have to wait for someone
        // to open a later invoice: if one already exists (e.g. this September
        // reconciliation was finalized late, after October's invoice was
        // already generated), apply it right away. Never touches
        // generate()/computeInvoice() — RentalCreditApplicationService only
        // ever writes to the credit ledger/applications tables.
        if ($creditId) {
            $laterInvoices = $db->table('nato_rental_payments')
                ->where('agreement_id', $id)->where('period_start >', $period['start'])->where('kind', 'studio')   // a resource-rental invoice is never settled by a studio credit
                ->orderBy('period_start', 'ASC')->get()->getResultArray();
            $applier = new \App\Services\RentalCreditApplicationService();
            foreach ($laterInvoices as $later) {
                $applier->apply($id, (int) $later['id'], $userId);
            }
        }

        return redirect()->to(base_url('admin/rental-agreements/reconciliation/view/' . $reconId))
            ->with('success', 'Reconciliation finalized for ' . $period['label'] . '.');
    }

    /** GET /admin/rental-agreements/reconciliation/view/{id} — a persisted, immutable reconciliation. */
    public function reconciliationView(int $reconciliationId): string
    {
        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $schoolId = $this->scopeSchool();
        $reconModel = new RentalReconciliationModel();
        // For super_admin (no school scope), fall back to matching by the row's own school_id.
        $row = $schoolId
            ? $reconModel->findByIdForSchool($reconciliationId, $schoolId)
            : $reconModel->find($reconciliationId);
        if (!$row) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $ag = $this->ownOr404((int) $row['agreement_id']);

        return view('admin/rental_agreements/_reconciliation_card', [
            'mode'           => $row['status'] === 'superseded' ? 'superseded' : 'finalized',
            'ag'             => $ag,
            'period'         => ['key' => $row['period_key'], 'start' => $row['period_start'], 'end' => $row['period_end'],
                                  'label' => date('M d', strtotime($row['period_start'])) . ' – ' . date('M d, Y', strtotime($row['period_end']))],
            'result'         => json_decode($row['calculation_snapshot'], true) ?: [],
            'reconciliation' => $row,
            'periodEnded'    => true,
            'standalone'     => true,
        ]);
    }
}
