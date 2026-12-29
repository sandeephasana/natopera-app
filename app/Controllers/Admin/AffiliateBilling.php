<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AffiliateBillingSettingsModel;
use App\Models\AffiliateBillingInvoiceModel;
use App\Models\AffiliateBillingPaymentModel;

class AffiliateBilling extends BaseController
{
    private AffiliateBillingSettingsModel $settings;
    private AffiliateBillingInvoiceModel  $invoices;
    private AffiliateBillingPaymentModel  $payments;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        if (!in_array(session()->get('user_role'), ['school_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->settings = new AffiliateBillingSettingsModel();
        $this->invoices = new AffiliateBillingInvoiceModel();
        $this->payments = new AffiliateBillingPaymentModel();
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    // ── Dashboard ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        $filters = [
            'affiliate_id' => $this->request->getGet('affiliate') ?: '',
            'status'       => $this->request->getGet('status')    ?: '',
            'year'         => $this->request->getGet('year')      ?: '',
            'month'        => $this->request->getGet('month')     ?: '',
        ];
        $perPage  = 20;
        $page     = max(1, (int) $this->request->getGet('page'));
        $offset   = ($page - 1) * $perPage;
        $total    = $this->invoices->countForSchool($this->tenantId, $filters);
        $list     = $this->invoices->forSchool($this->tenantId, $filters, $perPage, $offset);
        $stats    = $this->invoices->dashboardStats($this->tenantId);
        $pending  = $this->payments->pendingForSchool($this->tenantId);

        $affiliates = $this->db()->table('nato_tenants')
            ->select('id, name')->where('parent_tenant_id', $this->tenantId)
            ->whereIn('type', ['affiliate'])->orderBy('name')->get()->getResultArray();

        // V6.9.000 — per-affiliate roll-up for the "By affiliate" strip: ONE
        // grouped query over the school's invoices (unfiltered, it is an
        // overview). Same outstanding rule as dashboardStats().
        $byAffiliate = $this->db()->query("
            SELECT i.affiliate_id, t.name AS affiliate_name, COUNT(*) AS invoices,
                   COALESCE(SUM(CASE WHEN i.status IN ('pending','partially_paid','overdue') THEN i.total_amount - i.amount_paid END), 0) AS outstanding,
                   SUM(i.status = 'overdue') AS overdue,
                   SUM(i.status = 'paid')    AS paid,
                   MAX(CONCAT(i.billing_year, '-', LPAD(i.billing_month, 2, '0'))) AS last_period
              FROM nato_affiliate_billing_invoices i
              JOIN nato_tenants t ON t.id = i.affiliate_id
             WHERE i.tenant_id = ?
             GROUP BY i.affiliate_id, t.name
             ORDER BY outstanding DESC, t.name ASC", [$this->tenantId])->getResultArray();

        // Months that should already be invoiced but are not (e.g. a missed cron run).
        $gen     = new \App\Services\AffiliateBillingGenerator();
        $names   = array_column($affiliates, 'name', 'id');
        $missing = [];
        foreach ($this->activeSettings() as $st) {
            $months = $gen->missingMonths($st);
            if ($months) {
                $missing[] = ['affiliate_id' => (int) $st['affiliate_id'],
                              'name' => $names[$st['affiliate_id']] ?? ('Affiliate #' . $st['affiliate_id']),
                              'months' => array_map(static fn ($ym) => \App\Services\AffiliateBillingGenerator::label($ym[0], $ym[1]), $months)];
            }
        }

        return view('admin/affiliate_billing/index', [
            'title'       => 'Affiliate Billing',
            'missing'     => $missing,
            'stats'       => $stats,
            'invoices'    => $list,
            'pending'     => $pending,
            'affiliates'  => $affiliates,
            'byAffiliate' => $byAffiliate,
            'filters'     => $filters,
            'page'        => $page,
            'perPage'     => $perPage,
            'total'       => $total,
        ]);
    }

    // ── Settings: configure billing per affiliate ─────────────────────────────

    public function settings(): string
    {
        $configured = $this->settings->forSchool($this->tenantId);
        $configuredIds = array_column($configured, 'affiliate_id');

        // V4.3.000 — rental affiliates lease studio time and hold no students, so
        // they must never enter the per-student/fixed billing model. `type` is
        // 'affiliate' for BOTH kinds, so filter on the established rental test
        // (is_rental / tenant_type) used elsewhere in the app rather than `type`.
        $all = $this->db()->table('nato_tenants')
            ->select('id, name, email')
            ->where('parent_tenant_id', $this->tenantId)
            ->whereIn('type', ['affiliate'])
            ->where('is_rental', 0)
            ->groupStart()
                ->where('tenant_type IS NULL', null, false)
                ->orWhere('tenant_type !=', 'rental_affiliate')
            ->groupEnd()
            ->orderBy('name')->get()->getResultArray();

        $unconfigured = array_filter($all, fn($a) => !in_array($a['id'], $configuredIds));

        return view('admin/affiliate_billing/settings', [
            'title'        => 'Billing Settings',
            'configured'   => $configured,
            'unconfigured' => array_values($unconfigured),
        ]);
    }

    public function saveSetting(): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliateId = (int) $this->request->getPost('affiliate_id');
        if (!$affiliateId) return redirect()->back()->with('error', 'Invalid affiliate.');

        $aff = $this->db()->table('nato_tenants')
            ->where('id', $affiliateId)->where('parent_tenant_id', $this->tenantId)->get()->getRowArray();
        if (!$aff) return redirect()->back()->with('error', 'Affiliate not found.');

        // V4.3.000 — defence in depth: hiding rental affiliates from the picker is
        // not enough, a forged affiliate_id must be rejected here too.
        $isRental = ($aff['tenant_type'] ?? '') === 'rental_affiliate' || (int) ($aff['is_rental'] ?? 0) === 1;
        if ($isRental) {
            return redirect()->back()
                ->with('error', 'Rental affiliates are billed through Rental Billing, not student billing.');
        }

        // V5.6.000 — contract + percentage inputs. All validated server-side;
        // an unknown billing_type falls back to the existing default, so a
        // crafted POST can never store a type the generator cannot compute.
        $type = (string) ($this->request->getPost('billing_type') ?: 'per_student');
        if (!in_array($type, ['per_student', 'fixed', 'custom', 'percent_revenue'], true)) {
            $type = 'per_student';
        }
        $fixedMode = $this->request->getPost('fixed_mode') === 'one_time' ? 'one_time' : 'split';
        $months    = max(0, min(120, (int) $this->request->getPost('contract_months')));
        $start     = trim((string) $this->request->getPost('contract_start')) ?: null;
        $end       = trim((string) $this->request->getPost('contract_end')) ?: null;

        $autoGenerate = $this->request->getPost('auto_generate') === '0' ? 0 : 1;

        // V6.0.000 — Per Student and Percentage of Revenue are billed over the
        // SEMESTER, so contract dates are neither required nor used for them.
        // Only Fixed still uses a contract period. 'custom' never enters
        // recurring generation at all.
        $semesterBilled = in_array($type, \App\Services\AffiliateBillingCalculator::SEMESTER_TYPES, true);
        $isRecurring    = $type === 'fixed';

        if ($start && $end && strtotime($end) < strtotime($start)) {
            return redirect()->back()->withInput()
                ->with('error', 'Contract end date cannot be before the start date.');
        }

        // Dates are required for anything the generator will run on. A one-time
        // Fixed fee still needs a start so "month 1" is defined.
        if ($isRecurring && $autoGenerate) {
            if (!$start) {
                return redirect()->back()->withInput()
                    ->with('error', 'Contract start date is required for automatic invoice generation.');
            }
            if (!$end && !($type === 'fixed' && $fixedMode === 'one_time')) {
                return redirect()->back()->withInput()
                    ->with('error', 'Contract end date is required for automatic invoice generation.');
            }
        }

        $calc = new \App\Services\AffiliateBillingCalculator();

        // Semester-billed types need an active semester, not contract dates.
        if ($semesterBilled) {
            $sem = $calc->semesterFor($affiliateId);
            if (!$sem) {
                return redirect()->back()->withInput()->with('error',
                    'This affiliate has no active semester. ' . ucfirst(str_replace('_', ' ', $type))
                    . ' billing takes its period from the semester, so set one up first.');
            }
        }

        // Months come from the dates. If the admin also typed a length and it
        // disagrees, reject rather than silently dividing by the wrong number.
        $derived = $calc->monthsBetween($start, $end);
        if ($derived !== null && $months > 0 && $months !== $derived) {
            return redirect()->back()->withInput()->with('error', sprintf(
                'Contract length (%d months) does not match the dates you entered (%s to %s = %d months). '
                . 'Clear the length to use the dates, or correct one of them.',
                $months, date('d M Y', strtotime($start)), date('d M Y', strtotime($end)), $derived));
        }
        if ($derived !== null) {
            $months = $derived;             // dates win
        }

        // Without dates, a split/percentage contract still needs a divisor.
        if ($derived === null) {
            // percent_revenue divides by the SEMESTER length now, so it needs no
            // contract months here.
            if ($type === 'fixed' && $fixedMode === 'split' && $months < 1) {
                return redirect()->back()->withInput()
                    ->with('error', 'A split Fixed Amount needs contract dates or a contract length in months.');
            }
        }

        $this->settings->upsert($this->tenantId, $affiliateId, [
            'billing_type'     => $type,
            'rate_per_student' => (float) $this->request->getPost('rate_per_student'),
            'fixed_amount'     => (float) $this->request->getPost('fixed_amount'),
            // V5.8.000 — the posted revenue_amount is DELIBERATELY IGNORED. The
            // field is read-only in the form and is display-only; a crafted POST
            // of revenue_amount=999999 cannot influence billing. The stored value
            // is recomputed here from nato_orders and is only a display cache —
            // invoice generation recomputes it again at generation time.
            'revenue_amount'   => $type === 'percent_revenue'
                                    ? $calc->semesterBreakdown(
                                          ['affiliate_id' => $affiliateId, 'billing_type' => $type,
                                           'percent_rate' => (float) $this->request->getPost('percent_rate')]
                                      )['revenue']
                                    : 0.00,
            'percent_rate'     => max(0, min(100, (float) $this->request->getPost('percent_rate'))),
            'fixed_mode'       => $fixedMode,
            'contract_months'  => $months,
            'contract_start'   => $start ? date('Y-m-d', strtotime($start)) : null,
            'contract_end'     => $end   ? date('Y-m-d', strtotime($end))   : null,
            'billing_cycle'    => $this->request->getPost('billing_cycle') ?: 'monthly',
            'due_day'          => max(1, min(28, (int) $this->request->getPost('due_day') ?: 15)),
            'currency'         => 'USD',
            'notes'            => trim($this->request->getPost('notes') ?: ''),
            'is_active'        => (int) $this->request->getPost('is_active'),
            'auto_generate'    => $autoGenerate,
        ]);

        \App\Models\AuditModel::record('affiliate_billing_setting_saved', [
            'entity_type' => 'affiliate', 'entity_id' => $affiliateId,
            'description' => 'Billing setting updated for affiliate #' . $affiliateId,
        ]);

        return redirect()->to(base_url('admin/affiliate-billing/settings'))
            ->with('success', 'Billing setting saved for ' . esc($aff['name']));
    }

    // ── Additional (manual) invoices ──────────────────────────────────────────
    //
    // V4.8.000 — Phase 2.8. A one-off School → Affiliate charge (Joining Fee,
    // Event Fee, Costume Fee …). Completely separate from recurring billing:
    // invoice_kind='manual' keeps recurring_period_key NULL, so uq_recurring_period
    // does not apply and any number of these can coexist with the month's
    // recurring invoice. Everything downstream — affiliate view, payment, proof,
    // approval, receipt, audit — is the EXISTING Flow B, unchanged.

    /** Eligible affiliates for this school: own, normal (non-rental), active. */
    private function billableAffiliates(): array
    {
        return $this->db()->table('nato_tenants')
            ->select('id, name')
            ->where('parent_tenant_id', $this->tenantId)
            ->whereIn('type', ['affiliate'])
            ->where('is_rental', 0)
            ->groupStart()
                ->where('tenant_type IS NULL', null, false)
                ->orWhere('tenant_type !=', 'rental_affiliate')
            ->groupEnd()
            ->where('status', 'active')
            ->orderBy('name')
            ->get()->getResultArray();
    }

    public function manualForm(): string
    {
        return view('admin/affiliate_billing/manual_form', [
            'title'      => 'Create Additional Invoice',
            'affiliates' => $this->billableAffiliates(),
        ]);
    }

    public function createManualInvoice(): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliateId = (int) $this->request->getPost('affiliate_id');
        $description = trim((string) $this->request->getPost('description'));
        $amount      = round((float) $this->request->getPost('amount'), 2);
        $dueDate     = (string) $this->request->getPost('due_date');
        $notes       = trim((string) $this->request->getPost('notes'));

        if ($description === '')            return redirect()->back()->withInput()->with('error', 'Description is required.');
        if ($amount <= 0)                   return redirect()->back()->withInput()->with('error', 'Amount must be greater than zero.');
        if (!$dueDate || !strtotime($dueDate)) return redirect()->back()->withInput()->with('error', 'A valid due date is required.');

        // Ownership is resolved SERVER-SIDE from the authenticated school. A
        // forged affiliate_id belonging to another school, a rental affiliate or
        // an inactive tenant simply will not be in this list.
        $allowed = array_column($this->billableAffiliates(), 'id');
        if (!$affiliateId || !in_array($affiliateId, array_map('intval', $allowed), true)) {
            return redirect()->back()->withInput()->with('error', 'Affiliate not found.');
        }

        $year  = (int) date('Y', strtotime($dueDate));
        $month = (int) date('n', strtotime($dueDate));

        $invoiceId = (int) $this->invoices->insert([
            'tenant_id'        => $this->tenantId,
            'affiliate_id'     => $affiliateId,
            'invoice_number'   => $this->invoices->nextManualNumber($this->tenantId, $affiliateId, $year, $month),
            'billing_year'     => $year,
            'billing_month'    => $month,
            'billing_type'     => 'custom',
            'invoice_kind'     => 'manual',
            'description'      => mb_substr($description, 0, 160),
            'student_count'    => 0,
            'rate_per_student' => 0.00,
            'fixed_amount'     => $amount,
            'total_amount'     => $amount,
            'amount_paid'      => 0.00,
            'due_date'         => date('Y-m-d', strtotime($dueDate)),
            'status'           => 'pending',
            'generated_by'     => $this->userId,
            'notes'            => $notes ?: null,
        ]);

        $number = $this->invoices->find($invoiceId)['invoice_number'] ?? '';

        // Existing Notifier — no NotificationModel::create(), no target_role.
        (new \App\Libraries\Notifier())->notifyRoles(
            $affiliateId,
            ['affiliate_admin'],
            [
                'type'  => 'invoice',
                'icon'  => 'ri-bill-line',
                'title' => 'New Invoice: ' . $description,
                'body'  => sprintf('An additional invoice of $%s (%s) has been issued. Invoice %s.',
                    number_format($amount, 2), $description, $number),
                'link'  => 'admin/school-payments/' . $invoiceId,
            ]
        );

        \App\Models\AuditModel::record('affiliate_billing_manual_invoice_created', [
            'entity_type' => 'invoice', 'entity_id' => $invoiceId,
            'description' => sprintf('Additional invoice %s ($%s — %s) created for affiliate #%d by user #%d',
                $number, number_format($amount, 2), $description, $affiliateId, $this->userId),
        ]);

        return redirect()->to(base_url('admin/affiliate-billing'))
            ->with('success', 'Additional invoice ' . $number . ' created for $' . number_format($amount, 2) . '.');
    }

    // ── Generate invoice manually ─────────────────────────────────────────────

    /**
     * POST admin/affiliate-billing/generate — one affiliate, one chosen month.
     * Same gate, amount and duplicate protection as the cron (AffiliateBillingGenerator).
     */
    public function generate(): \CodeIgniter\HTTP\RedirectResponse
    {
        $affiliateId = (int) $this->request->getPost('affiliate_id');
        $year        = (int) $this->request->getPost('year')  ?: (int) date('Y');
        $month       = (int) $this->request->getPost('month') ?: (int) date('m');

        $setting = $this->settings->getForPair($this->tenantId, $affiliateId);
        if (!$setting || !$setting['is_active']) {
            return redirect()->back()->with('error', 'No active billing setting for this affiliate.');
        }
        $res = (new \App\Services\AffiliateBillingGenerator())->generate($setting, $year, $month, $this->userId, 'manual');
        if ($res['status'] === 'exists') {
            return redirect()->back()->with('error', 'Invoice already exists for this period.');
        }
        if ($res['status'] !== 'created') {
            // Nothing was generated — say why rather than reporting a false success.
            return redirect()->back()->with('error', 'No invoice generated — ' . $res['reason'] . '.');
        }
        return redirect()->to(base_url('admin/affiliate-billing'))
            ->with('success', 'Invoice generated.');
    }

    /**
     * POST admin/affiliate-billing/generate-missing — safety net for a missed cron run: creates every
     * eligible, not-yet-invoiced month up to today for this school's affiliates (optionally one).
     * Same rules as the cron; existing invoices are never touched.
     */
    public function generateMissing(): \CodeIgniter\HTTP\RedirectResponse
    {
        $only = (int) $this->request->getPost('affiliate_id');
        $gen  = new \App\Services\AffiliateBillingGenerator();
        $made = []; $failed = 0;
        foreach ($this->activeSettings() as $setting) {
            if ($only > 0 && (int) $setting['affiliate_id'] !== $only) continue;
            foreach ($gen->missingMonths($setting) as [$y, $m]) {
                try {
                    $res = $gen->generate($setting, $y, $m, $this->userId, 'manual');
                    if ($res['status'] === 'created') $made[] = \App\Services\AffiliateBillingGenerator::label($y, $m);
                } catch (\Throwable $e) {
                    $failed++;
                    log_message('error', sprintf('affiliate billing generate-missing failed (affiliate #%d %d-%02d): %s',
                        (int) $setting['affiliate_id'], $y, $m, $e->getMessage()));
                }
            }
        }
        if (!$made) {
            return redirect()->back()->with($failed ? 'error' : 'success',
                $failed ? 'Could not generate the missing invoices — see the error log.' : 'Nothing to generate — every eligible month is already invoiced.');
        }
        return redirect()->to(base_url('admin/affiliate-billing'))->with('success',
            count($made) . ' missing invoice' . (count($made) === 1 ? '' : 's') . ' generated: ' . implode(', ', $made) . '.'
            . ($failed ? ' ' . $failed . ' failed — see the error log.' : ''));
    }

    /** Active billing settings of this school whose school and affiliate are not archived (same rule as the cron). */
    private function activeSettings(): array
    {
        return $this->db()->table('nato_affiliate_billing_settings s')->select('s.*')
            ->join('nato_tenants af', 'af.id = s.affiliate_id', 'inner')
            ->where('s.tenant_id', $this->tenantId)->where('s.is_active', 1)
            ->whereNotIn('af.status', \App\Models\TenantModel::BLOCKED_STATUSES)
            ->get()->getResultArray();
    }
    // ── Invoice detail ────────────────────────────────────────────────────────

    public function invoice(int $id): string
    {
        // V4.2.000 — scope explicitly to the school side. $this->tenantId is the
        // authenticated school. The check below is kept as defence in depth.
        $invoice  = $this->invoices->getDetail($id, $this->tenantId);
        if (!$invoice || (int)$invoice['tenant_id'] !== $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $payments = $this->payments->forInvoice($id);
        foreach ($payments as &$p) {
            $p['proofs'] = $this->payments->proofsFor($p['id']);
        }

        return view('admin/affiliate_billing/invoice', [
            'title'    => 'Invoice ' . $invoice['invoice_number'],
            'invoice'  => $invoice,
            'payments' => $payments,
        ]);
    }

    // ── Approve / Reject payment ──────────────────────────────────────────────

    public function approvePayment(int $paymentId): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->reviewPayment($paymentId, 'approved');
    }

    public function rejectPayment(int $paymentId): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->reviewPayment($paymentId, 'rejected');
    }

    // ── Delete (V6.4.000) ───────────────────────────────────────────────────

    /**
     * Hard-delete an affiliate invoice that has no payment history.
     * Authorization is SERVER-SIDE: school_admin only (staff may generate and
     * approve, but not destroy), then the model re-checks tenant ownership and
     * the deletable rule. The button in the view is only a mirror of that rule.
     */
    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (session()->get('user_role') !== 'school_admin') {
            return redirect()->back()->with('error', 'Only the school admin can delete affiliate invoices.');
        }
        $res = $this->invoices->deleteIfUnpaid($id, $this->tenantId);
        if (!$res['ok']) {
            return redirect()->back()->with('error', $res['msg']);
        }
        \App\Models\AuditModel::record('affiliate_invoice_deleted', [
            'entity_type' => 'affiliate_billing_invoice',
            'entity_id'   => $id,
            'description' => 'Affiliate invoice ' . $res['invoice']['invoice_number']
                . ' ($' . number_format((float) $res['invoice']['total_amount'], 2) . ', '
                . $res['invoice']['status'] . ', no payment history) deleted.',
        ]);
        return redirect()->back()->with('success', $res['msg']);
    }

    private function reviewPayment(int $paymentId, string $decision): \CodeIgniter\HTTP\RedirectResponse
    {
        $payment = $this->payments->find($paymentId);
        if (!$payment || (int)$payment['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Payment not found.');
        }
        // V1.2.000 release gate — replay guard (same decision twice = no-op: no second review write, recompute,
        // notification, audit row, receipt or celebration). A different decision still goes through.
        if (($payment['status'] ?? '') === $decision) {
            return redirect()->back()->with('success', 'This payment was already ' . $decision . '. Nothing changed.');
        }

        // V4.6.000 — receipt idempotency WITHOUT a schema change: the payment's
        // own status is the record of whether it has already been approved. A
        // second approval of an already-approved payment must not send a second
        // receipt. Also capture the invoice's paid total BEFORE recomputation so
        // the receipt can show a real "previous balance" rather than inferring it.
        $alreadyApproved = ($payment['status'] ?? '') === 'approved';
        $prevInvoice     = $this->invoices->find((int) $payment['invoice_id']);
        $prevPaid        = (float) ($prevInvoice['amount_paid'] ?? 0);

        $this->payments->update($paymentId, [
            'status'       => $decision,
            'reviewed_by'  => $this->userId,
            'reviewed_at'  => date('Y-m-d H:i:s'),
            'review_notes' => trim($this->request->getPost('review_notes') ?: ''),
        ]);

        $this->invoices->updateAmountPaid((int) $payment['invoice_id']);

        $notifTitle = $decision === 'approved' ? 'Payment Approved' : 'Payment Rejected';
        $notifBody  = $decision === 'approved'
            ? 'Your payment has been approved by the school.'
            : 'Your payment was rejected. Reason: ' . trim($this->request->getPost('review_notes') ?: 'No reason provided.');
        $this->notifyAffiliate((int) $payment['affiliate_id'], $notifTitle, $notifBody);

        \App\Models\AuditModel::record('affiliate_billing_payment_' . $decision, [
            'entity_type' => 'payment', 'entity_id' => $paymentId,
            'description' => "Payment #{$paymentId} {$decision}",
        ]);

        // V4.6.000 — approval receipt. Only on approval, and only on the FIRST
        // approval (see $alreadyApproved above). Rejection sends no receipt; the
        // existing rejection notification above is unchanged. Figures are read
        // back from the invoice AFTER updateAmountPaid(), never inferred.
        if ($decision === 'approved' && !$alreadyApproved) {
            $this->emailApprovalReceipt($paymentId, $payment, $prevPaid);
            // V1.2.000 — the affiliate's payment is now verified → burst for its admins (first approval only).
            (new \App\Services\CelebrationService())->affiliatePaymentApproved(
                (int) $payment['affiliate_id'], 'affiliate', $paymentId, (float) $payment['amount'],
                (string) (($prevInvoice['invoice_number'] ?? null) ?: ('Invoice #' . (int) $payment['invoice_id'])),
                'admin/school-payments/' . (int) $payment['invoice_id']
            );
        }

        return redirect()->back()->with('success', 'Payment ' . $decision . '.');
    }

    // ── Reports ───────────────────────────────────────────────────────────────

    public function reports(): string
    {
        $filters = [
            'affiliate_id' => $this->request->getGet('affiliate') ?: '',
            'status'       => $this->request->getGet('status')    ?: '',
            'year'         => (int) ($this->request->getGet('year')  ?: date('Y')),
            'month'        => $this->request->getGet('month') ?: '',
        ];
        $invoices   = $this->invoices->forSchool($this->tenantId, $filters, 200, 0);
        $affiliates = $this->db()->table('nato_tenants')
            ->select('id, name')->where('parent_tenant_id', $this->tenantId)
            ->whereIn('type', ['affiliate'])->orderBy('name')->get()->getResultArray();

        return view('admin/affiliate_billing/reports', [
            'title'      => 'Affiliate Billing Reports',
            'invoices'   => $invoices,
            'affiliates' => $affiliates,
            'filters'    => $filters,
        ]);
    }

    public function export(string $format): void
    {
        $filters = [
            'affiliate_id' => $this->request->getGet('affiliate') ?: '',
            'status'       => $this->request->getGet('status')    ?: '',
            'year'         => (int) ($this->request->getGet('year') ?: date('Y')),
            'month'        => $this->request->getGet('month') ?: '',
        ];
        $rows = $this->invoices->forSchool($this->tenantId, $filters, 1000, 0);
        $months = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

        $headers = ['Invoice #', 'Affiliate', 'Period', 'Students', 'Rate', 'Total', 'Paid', 'Due Date', 'Status'];
        $data    = array_map(fn($r) => [
            $r['invoice_number'],
            $r['affiliate_name'],
            ($months[(int)$r['billing_month']] ?? '') . ' ' . $r['billing_year'],
            $r['student_count'],
            number_format($r['rate_per_student'], 2),
            number_format($r['total_amount'], 2),
            number_format($r['amount_paid'], 2),
            date('m/d/Y', strtotime($r['due_date'])),
            ucfirst(str_replace('_', ' ', $r['status'])),
        ], $rows);

        match($format) {
            'csv'   => $this->exportCsv($headers, $data, 'affiliate-billing'),
            'excel' => $this->exportExcel($headers, $data, 'affiliate-billing'),
            'pdf'   => $this->exportPdf($headers, $data, $filters),
            default => redirect()->to(base_url('admin/affiliate-billing/reports')),
        };
    }

    private function exportCsv(array $headers, array $data, string $name): void
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($data as $row) fputcsv($out, $row);
        fclose($out);
        exit;
    }

    private function exportExcel(array $headers, array $data, string $name): void
    {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.xls"');
        echo '<table border="1"><tr>';
        foreach ($headers as $h) echo '<th>' . esc($h) . '</th>';
        echo '</tr>';
        foreach ($data as $row) {
            echo '<tr>';
            foreach ($row as $cell) echo '<td>' . esc((string)$cell) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        exit;
    }

    private function exportPdf(array $headers, array $data, array $filters): void
    {
        $months = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        echo view('admin/affiliate_billing/export_pdf', [
            'headers' => $headers, 'data' => $data, 'filters' => $filters, 'months' => $months,
        ]);
        exit;
    }

    // ── Notification helpers ──────────────────────────────────────────────────

    /**
     * V4.6.000 — Affiliate → School payment receipt, sent when the school
     * APPROVES a payment.
     *
     * Reuses the Flow A receipt pattern verbatim (EmailTemplate::brandFor +
     * EmailTemplate::build + EmailService::send); no new receipt system, no new
     * template file, no new table.
     *
     * Recipients are resolved SERVER-SIDE from nato_users — active
     * affiliate_admin accounts belonging to the paying affiliate tenant — using
     * the same query shape as Notifier::notifyRoles(). No address is ever taken
     * from request data, so Affiliate A can never receive Affiliate B's receipt.
     *
     * All figures are read back from the invoice AFTER updateAmountPaid() has
     * recomputed it, so nothing is inferred incrementally. $prevPaid is the
     * invoice's paid total captured before recomputation.
     */
    private function emailApprovalReceipt(int $paymentId, array $payment, float $prevPaid): void
    {
        try {
            $affiliateId = (int) $payment['affiliate_id'];

            // Recipients: this affiliate's own active admins only.
            $emails = array_values(array_filter(array_column(
                $this->db()->table('nato_users')->select('email')
                    ->where('tenant_id', $affiliateId)
                    ->where('role', 'affiliate_admin')
                    ->where('status', 'active')
                    ->get()->getResultArray(),
                'email'
            )));
            if (!$emails) {
                return;   // nobody to send to — nothing else to do
            }

            $invoice = $this->invoices->getDetail((int) $payment['invoice_id'], $this->tenantId);
            if (!$invoice) {
                return;
            }

            $total     = (float) $invoice['total_amount'];
            $paidNow   = (float) $invoice['amount_paid'];
            $remaining = round($total - $paidNow, 2);
            $brand     = \App\Libraries\EmailTemplate::brandFor($this->tenantId);   // the SCHOOL being paid
            $affName   = $invoice['affiliate_name'] ?? ('Affiliate #' . $affiliateId);
            $settled   = $remaining <= 0.001;

            $html = \App\Libraries\EmailTemplate::build([
                'school'    => $brand,
                'title'     => 'Payment receipt',
                'intro'     => 'This confirms a payment made by <strong>' . esc($affName)
                             . '</strong> to <strong>' . esc($brand['name']) . '</strong>, approved by the school.',
                'panel'     => $settled
                    ? '<strong style="color:#059669;">✓ Payment approved</strong> — this invoice is now fully paid.'
                    : '<strong style="color:#059669;">✓ Payment approved</strong> — thank you.',
                'rows'      => array_filter([
                    'Affiliate'        => esc($affName),
                    'Paid to'          => esc($brand['name']),
                    'Invoice'          => esc($invoice['invoice_number']),
                    // V4.8.000 — additional invoices carry a description; recurring
                    // ones have none, and array_filter drops the empty row.
                    'For'              => !empty($invoice['description']) ? esc($invoice['description']) : null,
                    'Payment ref'      => '#' . $paymentId,
                    'Payment amount'   => '<strong>$' . number_format((float) $payment['amount'], 2) . '</strong>',
                    'Method'           => esc(ucwords(str_replace('_', ' ', (string) $payment['payment_method']))),
                    'Payment date'     => esc((string) $payment['payment_date']),
                    'Invoice total'    => '$' . number_format($total, 2),
                    'Previously paid'  => '$' . number_format($prevPaid, 2),
                    'Total paid'       => '<strong>$' . number_format($paidNow, 2) . '</strong>',
                    'Remaining balance' => '<strong>$' . number_format(max(0, $remaining), 2) . '</strong>',
                    'Invoice status'   => esc(ucwords(str_replace('_', ' ', (string) $invoice['status']))),
                ]),
                'cta'       => ['label' => 'View Invoice', 'url' => base_url('admin/school-payments/' . (int) $payment['invoice_id'])],
                'note'      => 'Keep this email as your record. This is an automated receipt.',
                'preheader' => 'Receipt for $' . number_format((float) $payment['amount'], 2)
                             . ' — invoice ' . $invoice['invoice_number'],
            ]);

            (new \App\Libraries\EmailService())->send(
                $emails,
                'Payment receipt — ' . $invoice['invoice_number'] . ' — ' . $brand['name'],
                $html,
                ['wrap' => false]
            );
        } catch (\Throwable $e) {
            // A receipt must never break an approval that has already been applied.
            log_message('error', 'Affiliate payment receipt failed: ' . $e->getMessage());
        }
    }

    private function notifyAffiliate(int $affiliateId, string $title, string $body): void
    {
        // V4.4.000 — same correction; used by approve / reject / request-info.
        (new \App\Libraries\Notifier())->notifyRoles(
            $affiliateId,
            ['affiliate_admin'],
            [
                'type'  => 'payment',
                'icon'  => 'ri-bill-line',
                'title' => $title,
                'body'  => $body,
                'link'  => 'admin/school-payments',
            ]
        );
    }

    private function db(): \CodeIgniter\Database\BaseConnection
    {
        return \Config\Database::connect();
    }
}
