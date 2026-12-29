<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RentalBillingModel;
use App\Models\TenantModel;
use App\Libraries\Notifier;

class RentalBilling extends BaseController
{
    private RentalBillingModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        $allowed = ['super_admin', 'school_admin', 'affiliate_admin', 'staff'];
        if (!in_array($this->role, $allowed)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        helper('tenantscope');
        scope_require_tenant($this->role, $this->tenantId, true);   // fail closed: a scoped role with no tenant/parent must never fall through to "all records"
        $this->model = new RentalBillingModel();
    }

    // ── Index ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        // V7.3.000 — Rental Billing + Rental Billing Reports consolidated into
        // one workspace: ?tab=reports selects the Reports & Export panel, any
        // other (or absent) value is the Invoices workspace. Only the active
        // tab's data is queried — the Reports panel never loads on an Invoices
        // request and vice versa.
        $tab = $this->request->getGet('tab') === 'reports' ? 'reports' : 'invoices';

        if ($tab === 'reports') {
            return $this->reportsTab();
        }

        [$schoolId, $affiliateId] = $this->getScope();

        $filters = [
            'school_id'    => $schoolId    ?: ((int)($this->request->getGet('school_id')    ?? 0) ?: null),
            'affiliate_id' => $affiliateId ?: ((int)($this->request->getGet('affiliate_id') ?? 0) ?: null),
            'status'       => $this->request->getGet('status')       ?: null,
            'period_start' => $this->request->getGet('period_start') ?: null,
            'period_end'   => $this->request->getGet('period_end')   ?: null,
        ];

        $tenantModel = new TenantModel();
        $affiliates  = in_array($this->role, ['super_admin', 'school_admin'])
            ? $tenantModel->getRentalAffiliates(['parent_id' => $schoolId ?: null])
            : [];
        $schools     = $this->role === 'super_admin' ? $tenantModel->getSchoolsForSelect() : [];

        return view('admin/rental_billing/index', [
            'title'       => 'Rental Billing',
            'role'        => $this->role,
            'tab'         => 'invoices',
            'invoices'    => $this->model->getInvoices($filters),
            'stats'       => $this->model->getStats($filters),
            'affiliates'  => $affiliates,
            'schools'     => $schools,
            'filters'     => $filters,
            'schoolId'    => $schoolId,
            'affiliateId' => $affiliateId,
        ]);
    }

    /**
     * Reports & Export tab — V7.3.000, moved from the old standalone reports()
     * action (same permission boundary, same RentalBillingModel::forReport()
     * query, same 300-row cap; exports still go through export() untouched).
     */
    private function reportsTab(): string
    {
        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        [$schoolId, $filters, $rawFilters] = $this->reportFilters();
        $reportAffiliates = (new TenantModel())->getRentalAffiliates($schoolId ? ['parent_id' => $schoolId] : []);

        return view('admin/rental_billing/index', [
            'title'            => 'Rental Billing',
            'role'             => $this->role,
            'tab'              => 'reports',
            'reportInvoices'   => $this->model->forReport($schoolId, $filters, 300),
            'reportFilters'    => $rawFilters,
            'reportAffiliates' => $reportAffiliates,
            'schoolId'         => $schoolId,
            // The Invoices-tab modals below are always rendered (inert on this
            // tab — nothing here has an onclick to open them) and read these
            // keys with null-coalescing/empty() guards, so empty placeholders
            // are enough to avoid undefined-variable notices.
            'affiliates'       => $reportAffiliates,
            'schools'          => [],
            'filters'          => [],
            'affiliateId'      => null,
        ]);
    }

    // ── View single invoice ───────────────────────────────────────────────

    public function view(int $id): string
    {
        $invoice = $this->model->getInvoiceById($id);
        if (!$invoice) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        if (in_array($this->role, ['school_admin', 'staff'], true) && (int)$invoice['school_id'] !== $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if ($this->role === 'affiliate_admin' && (int)$invoice['affiliate_id'] !== $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();

        // V7.1.001 — legacy invoices list the affiliate's BOOKED slots, as before
        // migration 70; agreement-schedule rows (origin='agreement') belong to the
        // frozen calculation of RAI-* invoices and are excluded here.
        $scheduleSlots = $db->table('nato_rental_schedules rs')->where('rs.origin', 'booking')
            ->select('rs.*, l.name AS location_name')
            ->join('nato_locations l', 'l.id = rs.location_id', 'left')
            ->where('rs.affiliate_id', $invoice['affiliate_id'])
            ->where('rs.school_id',    $invoice['school_id'])
            ->where('rs.status',       'active')
            ->orderBy('rs.day_of_week')->orderBy('rs.start_time')
            ->get()->getResultArray();

        $extraHours = $db->table('nato_additional_hours ah')
            ->select('ah.*, l.name AS location_name')
            ->join('nato_locations l', 'l.id = ah.location_id', 'left')
            ->where('ah.affiliate_id',    $invoice['affiliate_id'])
            ->where('ah.school_id',       $invoice['school_id'])
            ->where('ah.status',          'approved')
            ->where('ah.request_date >=', $invoice['period_start'])
            ->where('ah.request_date <=', $invoice['period_end'])
            ->orderBy('ah.request_date')
            ->get()->getResultArray();

        $submissions = $this->model->getSubmissions($id);
        foreach ($submissions as &$s) {
            $s['proofs'] = $this->model->getProofs($s['id']);
        }

        // Business Case 6B — Credit Carry-Forward. Only ever WRITES (draws
        // down open credit) for the school/staff/super_admin side of this
        // shared action; an affiliate_admin viewing the exact same page never
        // triggers a write, only the read-only amount-due-after-credits
        // computation below. agreement_id NULL (legacy/manual invoice) is
        // never eligible — RentalCreditApplicationService::apply() checks
        // that itself and no-ops.
        $creditInfo = ['amount' => (float) $invoice['amount'], 'amount_paid' => (float) $invoice['amount_paid'], 'credit_applied' => 0.0, 'amount_due' => max(0.0, (float) $invoice['amount'] - (float) $invoice['amount_paid']), 'applications' => []];   // V5.9.100 — never negative
        if (\App\Services\RentalCreditApplicationService::creditEligible($invoice)) {   // studio invoices only — never a resource-rental invoice
            $applier = new \App\Services\RentalCreditApplicationService();
            if ($this->role !== 'affiliate_admin') {
                $creditInfo = $applier->apply((int) $invoice['agreement_id'], $id, $this->userId);
            } else {
                $creditInfo = $applier->amountDueAfterCredits($invoice);
            }
        }

        return view('admin/rental_billing/view', [
            'title'         => 'Invoice #' . str_pad($id, 5, '0', STR_PAD_LEFT),
            'role'          => $this->role,
            'invoice'       => $invoice,
            'scheduleSlots' => $scheduleSlots,
            'extraHours'    => $extraHours,
            'submissions'   => $submissions,
            'creditInfo'    => $creditInfo,
        ]);
    }

    // ── Create (manual) ───────────────────────────────────────────────────

    public function create(): string
    {
        // Manual invoices are a school-side action (the button lives on the school list).
        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        [$schoolId, $affiliateId] = $this->getScope();
        helper('tenantscope');
        [$affiliateOpts, $schoolOpts] = scope_form_options($this->role, (int) $schoolId, (int) $affiliateId);

        return view('admin/rental_billing/form', [
            'title'       => 'Create Invoice',
            'role'        => $this->role,
            'affiliates'  => $affiliateOpts,
            'schools'     => $schoolOpts,
            'errors'      => session()->getFlashdata('errors') ?? [],
            'schoolId'    => $schoolId,
            'affiliateId' => $affiliateId,
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        // A rental affiliate must never be able to create an invoice (or set its amount).
        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff'], true)) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $rules = [
            'affiliate_id' => 'required|integer',
            'school_id'    => 'required|integer',
            'period_start' => 'required|valid_date',
            'period_end'   => 'required|valid_date',
            'amount'       => 'required|numeric|greater_than[0]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $start = $this->request->getPost('period_start');
        $end   = $this->request->getPost('period_end');
        if ($start > $end) {
            return redirect()->back()->withInput()
                ->with('errors', ['period_end' => 'Period end must be after period start.']);
        }

        // The posted pair is never trusted: a school caller is pinned to its own
        // school and the affiliate must be a rental affiliate OF that school.
        helper('tenantscope');
        $pair = scope_resolve_pair($this->role, $this->tenantId, (int) $this->request->getPost('school_id'), (int) $this->request->getPost('affiliate_id'));
        if ($pair === null) {
            return redirect()->back()->withInput()
                ->with('errors', ['affiliate_id' => 'That affiliate/school combination is not allowed.']);
        }
        [$schoolIdPost, $affiliateId] = $pair;
        $year         = (int) date('Y', strtotime($start));
        $month        = (int) date('n', strtotime($start));
        $invNum       = $this->model->generateInvoiceNumber($affiliateId, $year, $month);

        $this->model->insert([
            'affiliate_id'   => $affiliateId,
            'school_id'      => $schoolIdPost,
            'period_start'   => $start,
            'period_end'     => $end,
            'amount'         => (float) $this->request->getPost('amount'),
            'billing_type'   => 'manual',
            'invoice_number' => $invNum,
            'notes'          => $this->request->getPost('notes'),
            'status'         => 'pending',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $id = $this->model->db->insertID();
        \App\Models\AuditModel::record('rental_invoice_created', [
            'entity_type' => 'rental_invoice', 'entity_id' => $id,
            'description' => "Manual rental invoice {$invNum} created for affiliate #{$affiliateId}",
        ]);
        return redirect()->to(base_url('admin/rental-billing/view/'.$id))
            ->with('success', 'Invoice created.');
    }

    // ── Auto-generate from schedules ──────────────────────────────────────

    public function generate(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }

        $rules = [
            'affiliate_id' => 'required|integer',
            'school_id'    => 'required|integer',
            'period_start' => 'required|valid_date',
            'period_end'   => 'required|valid_date',
            'hourly_rate'  => 'permit_empty|numeric',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        helper('tenantscope');
        $pair = scope_resolve_pair($this->role, $this->tenantId, (int) $this->request->getPost('school_id'), (int) $this->request->getPost('affiliate_id'));
        if ($pair === null) {
            return redirect()->back()->with('error', 'That affiliate/school combination is not allowed.');
        }
        [$schoolId, $affiliateId] = $pair;
        $start       = $this->request->getPost('period_start');
        $end         = $this->request->getPost('period_end');
        $rate        = (float) $this->request->getPost('hourly_rate');

        if ($start > $end) {
            return redirect()->back()->with('errors', ['period_end' => 'Period end must be after start.']);
        }

        // V7.1.001 — hourly agreements WITH a weekly schedule are billed only by
        // RentalAgreementBillingService (RAI-* invoices, one per period_key).
        // This legacy generator must never produce a second invoice for a
        // period they cover; it keeps working for everything else exactly as
        // before (booking-slot billing, agreements without a schedule).
        $handled = (new \App\Services\RentalAgreementBillingService())->handledAgreementsFor($schoolId, $affiliateId, $start, $end);
        if ($handled) {
            $ag = $handled[0];
            return redirect()->back()->with('error', sprintf(
                'Not generated: agreement #%d with this affiliate is billed automatically from its weekly schedule (%s, $%s/hr). Use "Generate" on the agreement page instead.',
                $ag['id'], $ag['billing_frequency'], number_format((float) $ag['hourly_rate'], 2)))
                ->with('rental_agreement_link', 'admin/rental-agreements/view/' . (int) $ag['id']);
        }

        // Pull active agreement for rate + agreement_id
        $agreementModel = new \App\Models\RentalAgreementModel();
        $agreement      = $agreementModel->activeFor($affiliateId, $schoolId);

        if ($rate <= 0) {
            $rate = (float) ($agreement['hourly_rate'] ?? 0);
        }
        if ($rate <= 0) {
            return redirect()->back()->with('error', 'No hourly rate provided and no active rental agreement found for this affiliate.');
        }

        // Prevent duplicate invoice for same period (keyed by period_start year+month)
        $year  = (int) date('Y', strtotime($start));
        $month = (int) date('n', strtotime($start));
        if ($this->model->alreadyExists($schoolId, $affiliateId, $year, $month)) {
            return redirect()->back()->with('error',
                sprintf('An invoice already exists for %s %d for this affiliate.', date('F', mktime(0,0,0,$month,1)), $year));
        }

        $data = $this->model->generateFromSchedules($affiliateId, $schoolId, $start, $end, $rate);

        $invNum = $this->model->generateInvoiceNumber($affiliateId, $year, $month);
        $notes  = sprintf(
            'Auto-generated: %.2f regular hrs (%.1f weeks × %.2f hrs/week) + %.2f extra hrs @ $%.2f/hr',
            $data['regular_hours'], $data['weeks'],
            round(($data['regular_hours'] / max($data['weeks'], 1)), 2),
            $data['extra_hours'],
            $rate
        );

        $this->model->insert([
            'affiliate_id'   => $data['affiliate_id'],
            'school_id'      => $data['school_id'],
            'period_start'   => $data['period_start'],
            'period_end'     => $data['period_end'],
            'amount'         => $data['amount'],
            'billing_type'   => $data['billing_type'],
            'invoice_number' => $invNum,
            'agreement_id'   => $agreement['id'] ?? null,
            'notes'          => $notes,
            'status'         => 'pending',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $id = $this->model->db->insertID();

        \App\Models\AuditModel::record('rental_invoice_created', [
            'entity_type' => 'rental_invoice', 'entity_id' => $id,
            'description' => "Auto-generated rental invoice {$invNum} for affiliate #{$affiliateId}: \${$data['amount']}",
        ]);

        // Notify affiliate of new invoice
        (new Notifier())->notifyRoles($affiliateId, ['affiliate_admin'], [
            'type'  => 'rental_invoice_generated',
            'title' => 'New Rental Invoice: ' . $invNum,
            'body'  => sprintf('Invoice of $%.2f for %s %d has been generated. Due by the %d.',
                $data['amount'], date('F', mktime(0,0,0,$month,1)), $year, $agreement['due_day'] ?? 15),
            'link'  => 'admin/rental-billing/portal/' . $id,
            'icon'  => 'ri-bill-line',
        ]);

        $msg = sprintf(
            'Invoice %s generated: %s hrs (regular) + %s hrs (extra) = %s hrs × $%s = $%s',
            $invNum, $data['regular_hours'], $data['extra_hours'],
            $data['total_hours'], number_format($rate, 2), number_format($data['amount'], 2)
        );

        return redirect()->to(base_url('admin/rental-billing/view/'.$id))->with('success', $msg);
    }

    // ── Mark paid ─────────────────────────────────────────────────────────

    public function markPaid(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // Financial state change: super_admin / school_admin only. Staff never see the Mark Paid control (view.php
        // gates it on these two roles, exactly like generate() and delete()) — the server now agrees with the UI.
        if (!in_array($this->role, ['super_admin', 'school_admin'], true)) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $inv = $this->model->find($id);
        if (!$inv) return redirect()->back()->with('error', 'Invoice not found.');
        if ($this->role === 'school_admin' && (int)$inv['school_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $ref = trim($this->request->getPost('payment_ref') ?? '');
        if (!$ref) $ref = 'PAY-' . strtoupper(substr(md5(uniqid()), 0, 8));
        // Business Case 6B: credit already applied to this invoice is NOT cash — the cash still owed is amount − credit,
        // so amount_paid + credit never exceeds the (immutable) invoice amount. No credit → unchanged behaviour.
        $credit = (new \App\Models\RentalCreditApplicationModel())->totalAppliedToInvoice($id);
        $this->model->markPaid($id, $ref, $credit);
        \App\Models\AuditModel::record('rental_invoice_paid', [
            'entity_type' => 'rental_invoice', 'entity_id' => $id,
            'description' => "Rental invoice #{$id} manually marked paid. Ref: {$ref}",
        ]);
        return redirect()->back()->with('success', 'Invoice marked as paid. Ref: ' . $ref);
    }

    // ── Mark disputed ─────────────────────────────────────────────────────

    public function markDisputed(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // Disputing is a school-ADMIN action (the form is only on the school invoice page, gated on these two roles);
        // it flips the invoice status, so neither an affiliate nor staff may POST it.
        if (!in_array($this->role, ['super_admin', 'school_admin'], true)) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $inv = $this->model->find($id);
        if (!$inv) return redirect()->back()->with('error', 'Invoice not found.');
        if ($this->role === 'school_admin' && (int)$inv['school_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $notes = trim($this->request->getPost('notes') ?? '');
        $this->model->markDisputed($id, $notes);
        return redirect()->back()->with('success', 'Invoice flagged as disputed.');
    }

    // ── Delete ────────────────────────────────────────────────────────────

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['super_admin', 'school_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $inv = $this->model->find($id);
        if (!$inv) return redirect()->back()->with('error', 'Invoice not found.');
        if ($this->role === 'school_admin' && (int)$inv['school_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        if ($inv['status'] === 'pending') {
            $this->model->delete($id);
            return redirect()->to(base_url('admin/rental-billing'))->with('success', 'Invoice deleted.');
        }
        return redirect()->back()->with('error', 'Only pending invoices can be deleted.');
    }

    // ── Affiliate portal: list own invoices ───────────────────────────────

    public function portalIndex(): string
    {
        if ($this->role !== 'affiliate_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        [$schoolId, $affiliateId] = $this->getScope();
        $invoices = $this->model->getInvoices(['affiliate_id' => $affiliateId]);
        $stats    = $this->model->getStats(['affiliate_id' => $affiliateId]);
        $pending  = $this->model->getPendingSubmissionsForSchool($schoolId); // empty — affiliates can't see school-wide pending

        // Step 5: Pending / Overdue / Outstanding = RentalBillingModel::outstandingSummary() — amount due
        // AFTER month-end credits (amountDueAfterCredits), the same figure as the affiliate dashboard.
        $owed   = $this->model->outstandingSummary(['affiliate_id' => $affiliateId]);
        $totals = ['pending' => $owed['pending'], 'overdue' => $owed['overdue'], 'paid' => 0.0, 'outstanding' => $owed['outstanding']];
        foreach ($invoices as $inv) {
            if ($inv['status'] === 'paid') $totals['paid'] += (float)$inv['amount_paid'];
        }

        // Two views of the SAME affiliate-scoped data (no new tables):
        //   invoices (default)  = invoices still needing/allowing payment
        //   history (?tab=history) = settled/closed invoices + payment records
        // "Closed" mirrors the view's own canPay rule (paid / cancelled).
        $tab      = $this->request->getGet('tab') === 'history' ? 'history' : 'invoices';
        $isClosed = static fn (array $inv): bool => in_array($inv['status'], ['paid', 'cancelled'], true);
        $counts   = [
            'open'   => count(array_filter($invoices, static fn ($i) => !$isClosed($i))),
            'closed' => count(array_filter($invoices, $isClosed)),
        ];
        $invoices = array_values(array_filter($invoices, $tab === 'history' ? $isClosed : static fn ($i) => !$isClosed($i)));

        return view('admin/rental_billing/portal', [
            'title'    => $tab === 'history' ? 'Billing History' : 'Invoices & Payments',
            'role'     => $this->role,
            'tab'      => $tab,
            'counts'   => $counts,
            'invoices' => $invoices,
            'payments' => $tab === 'history' ? $this->model->getSubmissionsForAffiliate($affiliateId) : [],
            'stats'    => $stats,
            'totals'   => $totals,
        ]);
    }

    // ── Affiliate portal: invoice detail + pay form ───────────────────────

    public function portalInvoice(int $id): string
    {
        if ($this->role !== 'affiliate_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        [, $affiliateId] = $this->getScope();
        $invoice = $this->model->getInvoiceWithPaymentInfo($id);
        if (!$invoice || (int)$invoice['affiliate_id'] !== $affiliateId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $submissions = $this->model->getSubmissions($id);
        foreach ($submissions as &$s) {
            $s['proofs'] = $this->model->getProofs($s['id']);
        }

        // Business Case 6 — read-only reconciliation for this invoice, if one
        // has been finalized. agreement_id NULL means this is a legacy
        // booking-origin invoice, which reconciliation never applies to.
        // Business Case 6B — amountDueAfterCredits() is READ-ONLY (sums
        // already-recorded application rows; it never calls apply()), so an
        // affiliate's own page view can never itself trigger a credit write —
        // that only happens from the school/staff side (RentalBilling::view()).
        $reconciliation = null; $reconResult = []; $creditAvailable = 0.0;
        $creditInfo = ['amount' => (float) $invoice['amount'], 'amount_paid' => (float) $invoice['amount_paid'], 'credit_applied' => 0.0, 'amount_due' => max(0.0, (float) $invoice['amount'] - (float) $invoice['amount_paid']), 'applications' => []];   // V5.9.100 — never negative
        if (\App\Services\RentalCreditApplicationService::creditEligible($invoice)) {   // studio invoices only — never a resource-rental invoice
            $reconciliation = (new \App\Models\RentalReconciliationModel())
                ->findEffectiveForAffiliate((int) $invoice['agreement_id'], (string) $invoice['period_key'], $affiliateId);
            if ($reconciliation) {
                $reconResult = json_decode($reconciliation['calculation_snapshot'], true) ?: [];
            }
            $creditAvailable = (new \App\Models\RentalCreditLedgerModel())->remainingCreditFor((int) $invoice['agreement_id']);
            $creditInfo = (new \App\Services\RentalCreditApplicationService())->amountDueAfterCredits($invoice);
        }

        return view('admin/rental_billing/portal_invoice', [
            'title'       => 'Invoice ' . ($invoice['invoice_number'] ?: 'INV-' . str_pad($id, 5, '0', STR_PAD_LEFT)),
            'role'        => $this->role,
            'invoice'     => $invoice,
            'submissions' => $submissions,
            // Business Case 6 — always passed so the view can render nothing when there's no reconciliation yet.
            'reconciliation'  => $reconciliation,
            'reconResult'     => $reconResult,
            'creditAvailable' => $creditAvailable,
            // Business Case 6B
            'creditInfo'      => $creditInfo,
        ]);
    }

    // ── Affiliate submits payment ─────────────────────────────────────────

    public function submitPayment(int $invoiceId): \CodeIgniter\HTTP\RedirectResponse
    {
        if ($this->role !== 'affiliate_admin') {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        [, $affiliateId] = $this->getScope();
        $invoice = $this->model->find($invoiceId);
        if (!$invoice || (int)$invoice['affiliate_id'] !== $affiliateId) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }
        if (in_array($invoice['status'], ['paid', 'cancelled'])) {
            return redirect()->back()->with('error', 'Invoice cannot accept payments.');
        }
        $amount    = (float) $this->request->getPost('amount');
        if ($amount <= 0) return redirect()->back()->with('error', 'Invalid amount.');

        // Prevent overpayment — submitted amount cannot exceed remaining balance. Business Case 6B: for an agreement
        // invoice the balance is what is still owed AFTER credit already applied (credit is not cash), so a payment
        // can never be submitted on top of an invoice the credit has covered.
        $remaining = (float)$invoice['amount'] - (float)$invoice['amount_paid'];
        if (\App\Services\RentalCreditApplicationService::creditEligible($invoice)) {   // studio invoices only — never a resource-rental invoice
            $remaining = (new \App\Services\RentalCreditApplicationService())->amountDueAfterCredits($invoice)['amount_due'];
            if ($remaining <= 0.005) {
                return redirect()->back()->with('error', 'Nothing is due on this invoice — it is already covered by payments and credit.');
            }
        }
        if ($amount > $remaining + 0.01) {
            return redirect()->back()->with('error', sprintf(
                'Submitted amount ($%.2f) exceeds remaining balance ($%.2f).',
                $amount, $remaining
            ));
        }

        $subId = $this->model->addSubmission([
            'invoice_id'     => $invoiceId,
            'affiliate_id'   => $affiliateId,
            'school_id'      => (int) $invoice['school_id'],
            'amount'         => $amount,
            'payment_method' => trim($this->request->getPost('payment_method') ?: ''),
            'transaction_id' => trim($this->request->getPost('transaction_id') ?: ''),
            'payment_date'   => $this->request->getPost('payment_date') ?: date('Y-m-d'),
            'notes'          => trim($this->request->getPost('notes') ?: ''),
            'status'         => 'pending_verification',
        ]);

        // Proof upload — stored OUTSIDE the web root under an unguessable name and served only by proof(), which
        // checks ownership. (Was public/uploads/rental_proofs/proof_<submission id>_<unix time>.<ext>: fetchable by
        // anyone, and guessable from a sequential id plus a nearby timestamp.) The extension comes from the
        // server-detected MIME type, never from the client's file name.
        $proof = $this->request->getFile('proof');
        if ($proof && $proof->isValid() && !$proof->hasMoved()) {
            $extByMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf'];
            $mime      = (string) $proof->getMimeType();
            if (isset($extByMime[$mime]) && $proof->getSize() <= 10 * 1024 * 1024) {
                $dir = WRITEPATH . 'uploads/rental_proofs/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $fname = bin2hex(random_bytes(16)) . '.' . $extByMime[$mime];
                $proof->move($dir, $fname);
                $this->model->addProof($subId, 'private/rental_proofs/' . $fname, $proof->getClientName(), $this->userId);
            }
        }

        // Notify school
        $invLabel = $invoice['invoice_number'] ?: ('INV-' . str_pad($invoiceId, 5, '0', STR_PAD_LEFT));
        (new Notifier())->notifyRoles((int) $invoice['school_id'], ['school_admin', 'staff'], [
            'type'  => 'rental_payment_submitted',
            'title' => 'Rental Payment Submitted',
            'body'  => sprintf('Affiliate submitted $%.2f for invoice %s. Pending verification.', $amount, $invLabel),
            'link'  => 'admin/rental-billing/view/' . $invoiceId,
            'icon'  => 'ri-money-dollar-circle-line',
        ]);
        \App\Models\AuditModel::record('rental_payment_submitted', [
            'entity_type' => 'rental_invoice', 'entity_id' => $invoiceId,
            'description' => sprintf('Affiliate #%d submitted $%.2f for invoice #%d', $affiliateId, $amount, $invoiceId),
        ]);

        return redirect()->to(base_url('admin/rental-billing/portal/' . $invoiceId))
            ->with('success', 'Payment submitted. School will verify shortly.');
    }

    // ── Payment proof download (the ONLY way a proof is served) ────────────

    /**
     * GET /admin/rental-billing/proof/{proofId}. A proof is readable by the affiliate that submitted it, the school
     * that owns the invoice (admin + staff) and super_admin — nobody else (sibling affiliates, other schools and
     * anonymous visitors get "not found" / the login redirect). Reuses the role-aware ownership rule.
     */
    public function proof(int $proofId): \CodeIgniter\HTTP\ResponseInterface
    {
        $row = $this->model->findProofWithOwner($proofId);
        helper('tenantscope');
        $isAff = $this->role === 'affiliate_admin';
        if (!$row || !scope_owns_for_role($row, $this->role, $isAff ? 0 : $this->tenantId, $isAff ? $this->tenantId : 0)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $path = $this->proofPath((string) $row['file_path']);
        if ($path === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $ext   = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf'];
        if (!isset($types[$ext])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) ($row['file_name'] ?: ('proof.' . $ext)));
        return $this->response
            ->setHeader('Content-Type', $types[$ext])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($path));
    }

    /**
     * Resolve a stored proof path to a real file, or null. Two stored forms exist: "private/rental_proofs/<name>"
     * (current: writable/, not web-served) and "uploads/rental_proofs/<name>" (legacy: public/). Only exactly those
     * two shapes are accepted — three path segments, a plain file name, and a realpath that stays inside the
     * expected directory — so a hostile or corrupted row ("../../.env", "/etc/hosts", encoded dots…) is never read.
     */
    private function proofPath(string $stored): ?string
    {
        $stored = str_replace('\\', '/', $stored);
        if (substr_count($stored, '/') !== 2) return null;
        if (str_starts_with($stored, 'private/rental_proofs/'))      $dir = WRITEPATH . 'uploads/rental_proofs/';
        elseif (str_starts_with($stored, 'uploads/rental_proofs/'))  $dir = FCPATH . 'uploads/rental_proofs/';
        else return null;
        $name = substr($stored, strrpos($stored, '/') + 1);
        if ($name === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $name) || str_contains($name, '..')) return null;
        $real = realpath($dir . $name);
        $base = realpath($dir);
        if ($real === false || $base === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) return null;
        return $real;
    }

    // ── School approves / rejects submission ──────────────────────────────

    public function approveSubmission(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->reviewSubmission($subId, 'approved');
    }

    public function rejectSubmission(int $subId): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->reviewSubmission($subId, 'rejected');
    }

    private function reviewSubmission(int $subId, string $decision): \CodeIgniter\HTTP\RedirectResponse
    {
        // Verifying a payment is a school-ADMIN decision: the Approve/Reject controls render only for these two roles.
        // super_admin is allow-listed (and can already mark any invoice paid) but has no school tenant of its own, so
        // the "belongs to my school" test applies to school_admin only — it previously made every super_admin attempt
        // "Submission not found" while the page still offered the buttons.
        if (!in_array($this->role, ['super_admin', 'school_admin'], true)) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $sub = $this->model->findSubmission($subId);
        if (!$sub || ($this->role === 'school_admin' && (int)$sub['school_id'] !== $this->tenantId)) {
            return redirect()->back()->with('error', 'Submission not found.');
        }
        // V1.2.000 release gate — replay guard. The SAME decision applied twice (double-click, browser retry,
        // re-posted form) is a no-op: no second review write, no amount recompute, no second notification,
        // audit row or celebration. A different decision (approve → reject correction) still goes through.
        if (($sub['status'] ?? '') === $decision) {
            return redirect()->back()->with('success', 'This submission was already ' . $decision . '. Nothing changed.');
        }
        $reviewNotes = trim($this->request->getPost('review_notes') ?: '');
        // Never let an approval push payments + credit above the (immutable) invoice amount: credit is separate from
        // payment and amount due may not go negative. Refusing forces the explicit path — reject it with a note —
        // instead of a silent over-collection.
        if ($decision === 'approved' && $sub['status'] !== 'approved') {
            $invoice = $this->model->find((int) $sub['invoice_id']);
            if ($invoice) {
                $credit = (new \App\Models\RentalCreditApplicationModel())->totalAppliedToInvoice((int) $sub['invoice_id']);
                $after  = $this->model->approvedTotal((int) $sub['invoice_id']) + (float) $sub['amount'];
                if ($after + $credit > (float) $invoice['amount'] + 0.005) {
                    return redirect()->back()->with('error', sprintf(
                        'Cannot approve: $%.2f would bring approved payments ($%.2f) plus applied credit ($%.2f) above the invoice amount ($%.2f). Reject this submission with a note instead.',
                        (float) $sub['amount'], $after - (float) $sub['amount'], $credit, (float) $invoice['amount']));
                }
            }
        }
        $this->model->reviewSubmission($subId, $decision, $this->userId, $reviewNotes);
        $this->model->updateAmountPaid((int) $sub['invoice_id']);

        // Notify affiliate (correct routing: affiliateId as tenant_id)
        $title = $decision === 'approved' ? 'Rental Payment Approved' : 'Rental Payment Rejected';
        $body  = $decision === 'approved'
            ? sprintf('Your payment of $%.2f has been approved.', (float) $sub['amount'])
            : 'Your payment was rejected. Reason: ' . ($reviewNotes ?: 'No reason given.');
        (new Notifier())->notifyRoles((int) $sub['affiliate_id'], ['affiliate_admin'], [
            'type'  => 'rental_payment_' . $decision,
            'title' => $title,
            'body'  => $body,
            'link'  => 'admin/rental-billing/portal/' . $sub['invoice_id'],
            'icon'  => $decision === 'approved' ? 'ri-checkbox-circle-line' : 'ri-close-circle-line',
        ]);

        // If the invoice is now fully paid, notify the school too
        if ($decision === 'approved') {
            $invoice = $this->model->find((int) $sub['invoice_id']);
            // V1.2.000 — the affiliate's payment is now verified → burst for its admins (dedupe by submission id).
            (new \App\Services\CelebrationService())->affiliatePaymentApproved(
                (int) $sub['affiliate_id'], 'rental', $subId, (float) $sub['amount'],
                ($invoice['invoice_number'] ?? null) ?: ('INV-' . str_pad((string) $sub['invoice_id'], 5, '0', STR_PAD_LEFT)),
                'admin/rental-billing/portal/' . (int) $sub['invoice_id']
            );
            if ($invoice && $invoice['status'] === 'paid') {
                (new Notifier())->notifyRoles((int) $sub['school_id'], ['school_admin', 'staff'], [
                    'type'  => 'rental_invoice_paid',
                    'title' => 'Rental Invoice Fully Paid',
                    'body'  => sprintf('Invoice %s has been fully paid.',
                        $invoice['invoice_number'] ?: ('INV-' . str_pad($invoice['id'], 5, '0', STR_PAD_LEFT))),
                    'link'  => 'admin/rental-billing/view/' . $invoice['id'],
                    'icon'  => 'ri-checkbox-circle-line',
                ]);
            } elseif ($invoice && $invoice['status'] === 'partially_paid') {
                (new Notifier())->notifyRoles((int) $sub['school_id'], ['school_admin', 'staff'], [
                    'type'  => 'rental_partial_payment',
                    'title' => 'Rental Partial Payment Received',
                    'body'  => sprintf('$%.2f approved. Balance: $%.2f remaining on invoice %s.',
                        (float) $sub['amount'],
                        (float)$invoice['amount'] - (float)$invoice['amount_paid'],
                        $invoice['invoice_number'] ?: ('INV-' . str_pad($invoice['id'], 5, '0', STR_PAD_LEFT))),
                    'link'  => 'admin/rental-billing/view/' . $invoice['id'],
                    'icon'  => 'ri-money-dollar-circle-line',
                ]);
            }
        }

        \App\Models\AuditModel::record('rental_payment_' . $decision, [
            'entity_type' => 'rental_submission', 'entity_id' => $subId,
            'description' => "Rental payment submission #{$subId} {$decision}",
        ]);

        return redirect()->back()->with('success', 'Payment ' . $decision . '.');
    }

    // ── Reports ───────────────────────────────────────────────────────────

    /**
     * V7.3.000 — the standalone Reports page is now the Reports & Export tab
     * of the unified Rental Billing workspace. Kept as a permanent redirect
     * (route left in place, method NOT deleted) so old bookmarks and any
     * external/internal links to /admin/rental-billing/reports never 404;
     * every filter query param is carried over unchanged. The destination
     * (index() -> reportsTab()) re-checks the exact same permission this
     * action used to enforce, so the old URL stays protected.
     */
    public function reports(): \CodeIgniter\HTTP\RedirectResponse
    {
        $qs = $this->request->getGet() ?? [];
        $qs['tab'] = 'reports';
        return redirect()->to(base_url('admin/rental-billing?' . http_build_query($qs)));
    }

    /**
     * Shared by the Reports & Export tab (reportsTab()) and export() — the
     * exact same filter parsing the old standalone reports()/export() each
     * duplicated, extracted once so both read identical filters against the
     * identical RentalBillingModel::forReport() query. No filter/query
     * behaviour changed.
     *
     * @return array{0:int,1:array,2:array} [$schoolId, $filters, $rawFilters]
     */
    private function reportFilters(): array
    {
        [$schoolId,] = $this->getScope();

        $affiliateId = (int) ($this->request->getGet('affiliate_id') ?: 0) ?: null;
        $status      = $this->request->getGet('status') ?: '';
        // V7.5.000 — year always defaults to the current year (never 0) so the
        // Reports tab always has a single-year scope, matching the Affiliate
        // Billing Reports page this UI was aligned with; month narrows within it.
        $year        = (int) ($this->request->getGet('year')  ?: date('Y'));
        $month       = (int) ($this->request->getGet('month') ?: 0);

        $filters = ['affiliate_id' => $affiliateId, 'status' => $status];
        if ($year && $month) {
            $filters['period_start'] = date('Y-m-01', mktime(0,0,0,$month,1,$year));
            $filters['period_end']   = date('Y-m-t',  mktime(0,0,0,$month,1,$year));
        } elseif ($year) {
            $filters['period_start'] = "{$year}-01-01";
            $filters['period_end']   = "{$year}-12-31";
        }

        return [$schoolId, $filters, ['affiliate_id' => $affiliateId, 'status' => $status, 'year' => $year, 'month' => $month]];
    }

    public function export(string $format): void
    {
        if (!in_array($this->role, ['super_admin', 'school_admin', 'staff'])) exit('Forbidden');
        [$schoolId, $filters, $raw] = $this->reportFilters();
        $affiliateId = $raw['affiliate_id']; $status = $raw['status']; $year = $raw['year']; $month = $raw['month'];

        $rows    = $this->model->forReport($schoolId, $filters, 2000);
        $headers = ['Invoice #', 'Affiliate', 'Period', 'Total', 'Paid', 'Balance', 'Due Date', 'Type', 'Status'];
        $data    = array_map(fn($r) => [
            $r['invoice_number'] ?: ('INV-' . str_pad($r['id'], 5, '0', STR_PAD_LEFT)),
            $r['affiliate_name'],
            date('m/d/Y', strtotime($r['period_start'])) . ' – ' . date('m/d/Y', strtotime($r['period_end'])),
            number_format((float)$r['amount'], 2),
            number_format((float)$r['amount_paid'], 2),
            number_format((float)$r['amount'] - (float)$r['amount_paid'], 2),
            $r['due_date'] ? date('m/d/Y', strtotime($r['due_date'])) : '—',
            str_replace('_', ' ', ucfirst($r['billing_type'] ?? '')),
            ucfirst(str_replace('_', ' ', $r['status'])),
        ], $rows);

        $schoolName = session()->get('tenant_name') ?? '';
        $activeFilters = [];
        if ($affiliateId) $activeFilters[] = 'Affiliate #' . $affiliateId;
        if ($status)      $activeFilters[] = 'Status: ' . ucfirst(str_replace('_',' ',$status));
        if ($year)        $activeFilters[] = 'Year: ' . $year;
        if ($month)       $activeFilters[] = 'Month: ' . date('F', mktime(0,0,0,$month,1));

        match($format) {
            'csv'   => $this->exportCsv($headers, $data),
            'excel' => $this->exportExcel($headers, $data),
            'pdf'   => $this->exportPdf($rows, $activeFilters, $schoolName),
            default => redirect()->to(base_url('admin/rental-billing/reports')),
        };
    }

    private function exportCsv(array $headers, array $data): void
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="rental-billing-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($data as $row) fputcsv($out, $row);
        fclose($out); exit;
    }

    private function exportExcel(array $headers, array $data): void
    {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="rental-billing-' . date('Y-m-d') . '.xls"');
        echo '<table border="1"><tr>';
        foreach ($headers as $h) echo '<th>' . esc($h) . '</th>';
        echo '</tr>';
        foreach ($data as $row) {
            echo '<tr>';
            foreach ($row as $cell) echo '<td>' . esc((string)$cell) . '</td>';
            echo '</tr>';
        }
        echo '</table>'; exit;
    }

    private function exportPdf(array $invoices, array $activeFilters, string $schoolName): void
    {
        echo view('admin/rental_billing/export_pdf', compact('invoices', 'activeFilters', 'schoolName'));
        exit;
    }

    // ── Scope helper ──────────────────────────────────────────────────────

    private function getScope(): array
    {
        if ($this->role === 'affiliate_admin') {
            $parent = \Config\Database::connect()
                ->table('nato_tenants')->select('parent_tenant_id')
                ->where('id', $this->tenantId)->get()->getRowArray();
            return [(int)($parent['parent_tenant_id'] ?? 0), $this->tenantId];
        }
        if (in_array($this->role, ['school_admin', 'staff'])) {
            return [$this->tenantId, 0];
        }
        return [
            (int)($this->request->getGet('school_id')    ?? 0),
            (int)($this->request->getGet('affiliate_id') ?? 0),
        ];
    }
}
