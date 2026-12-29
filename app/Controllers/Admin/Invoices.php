<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\InvoiceModel;
use App\Models\AuditModel;

/**
 * Step 28 — Invoice System
 * Generate (single + bulk), view/print, due tracking for nato_orders.
 */
class Invoices extends BaseController
{
    private InvoiceModel $model;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new InvoiceModel();
    }

    // ── Index ─────────────────────────────────────────────────────────────

    public function index(): string
    {
        // Auto-flag overdue invoices on each visit
        $this->model->markOverdue($this->tenantId);

        // V3.1.000 — same resolver + session key the Dashboard uses, so the
        // selected term follows the admin between Dashboard, Invoices and Payments.
        $sem        = new \App\Services\SemesterService();
        // V5.7.019 — ?semester_id=active = "All Active Semesters": every semester that is
        // active right now (SemesterService lifecycle). Handled here only — the shared
        // session resolver (Dashboard/Finance/Payments) keeps its int|null contract.
        // $semScope is what every query below filters by: int, int[] or null (= all).
        $activeScope = $this->request->getGet('semester_id') === 'active';
        // V5.9.000 — ?semester_id=none = the "No Semester" group (invoices with no
        // enrollment/semester link). Like 'active', it never touches the shared
        // session resolver and is never assigned to a real semester.
        $noneScope   = $this->request->getGet('semester_id') === 'none';
        $activeSems  = $activeScope ? $sem->activeSemesters($this->tenantId) : [];
        $semesterId  = ($activeScope || $noneScope) ? null : $sem->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));
        $semScope    = $activeScope ? array_map(static fn ($s) => (int) $s['id'], $activeSems)
                     : ($noneScope ? InvoiceModel::NO_SEMESTER : $semesterId);

        $singleDate = $this->request->getGet('date') ?: null;
        $dateFrom   = $this->request->getGet('date_from') ?: $singleDate;
        $dateTo     = $this->request->getGet('date_to')   ?: $singleDate;

        $filters = [
            'status'       => $this->request->getGet('status')       ?: null,
            'invoice_type' => $this->request->getGet('invoice_type') ?: null,
            'search'       => $this->request->getGet('search')       ?: null,
            'date'         => $singleDate,
            'date_from'    => $dateFrom,
            'date_to'      => $dateTo,
            'semester_id'  => $semScope,
        ];

        // ?status=outstanding (the School Dashboard's Outstanding KPI lands here):
        // heading + totals switch to the outstanding definition; everything else
        // (search, date, semester, pager, actions) is untouched.
        $isOutstanding = ($filters['status'] === 'outstanding');

        // V3.4.000 — "Send Reminders" for everyone who has not paid in the
        // selected semester (All Semesters = the whole school, exactly what
        // admin/reminders sends). Same service, so the two never disagree.
        $semesters   = $sem->selectorOptions($this->tenantId);
        $scopeLabel  = $activeScope ? self::activeScopeLabel($activeSems) : ($noneScope ? \App\Services\MetricRules::NO_SEMESTER_LABEL : null);
        foreach ($semesters as $s) {
            if ($semesterId !== null && (int) $s['id'] === $semesterId) { $scopeLabel = $s['name']; break; }
        }
        $reminder        = new \App\Services\PaymentReminderService($this->model);
        // V5.7.021 — reminders follow the list's status filter too (Pending list → only
        // students with pending invoices; Paid/Cancelled list → nobody).
        $remindStatuses  = self::remindStatuses($filters['status'] ?? null);
        $remindStudents  = $reminder->recipients($this->tenantId, $semScope, $remindStatuses);
        if ($remindStatuses && $scopeLabel !== null) {
            $scopeLabel .= ' · ' . implode(', ', $remindStatuses) . ' invoices only';
        }

        // V5.7.017 — Outstanding view is grouped BY STUDENT: one block per
        // student holding all their unpaid invoices. Paged by student (20 per
        // page) so a student's invoices never split across pages. Each student
        // keeps the position of their newest invoice (list order = created_at DESC).
        // Outstanding sets are small (unpaid invoices only), so grouping in PHP is fine.
        $groups = null; $groupPager = null;
        if ($isOutstanding) {
            $byKey = [];
            foreach ($this->model->getInvoices($this->tenantId, $filters, 0) as $row) {
                $key = !empty($row['student_id']) ? 's' . (int) $row['student_id'] : 'i' . (int) $row['id'];
                $byKey[$key]['items'][] = $row;
            }
            $perPage = 20;
            $total   = count($byKey);
            $page    = max(1, min((int) ($this->request->getGet('page') ?: 1), max(1, (int) ceil($total / $perPage))));
            $groups  = array_slice(array_values($byKey), ($page - 1) * $perPage, $perPage);
            $groupPager = [
                'total'    => $total,
                'invoices' => array_sum(array_map(static fn ($g) => count($g['items']), $byKey)),
                'perPage'  => $perPage,
                'page'     => $page,
                'links'    => $total > $perPage ? service('pager')->makeLinks($page, $perPage, $total, 'np_full') : '',
            ];
        }

        return view('admin/invoices/index', [
            'title'    => $isOutstanding ? 'Outstanding Invoices' : 'Invoices',
            'role'     => $this->role,
            'invoices' => $isOutstanding ? array_merge([], ...array_column($groups, 'items')) : $this->model->getInvoices($this->tenantId, $filters, 20),
            'pager'    => $isOutstanding ? null : $this->model->pager,
            'groups'     => $groups,
            'groupPager' => $groupPager,
            'stats'    => $this->model->getStats($this->tenantId, $semScope),
            'semesterChoice'  => $activeScope ? 'active' : ($noneScope ? 'none' : ($semesterId ?? 'all')),
            // V5.9.000 — under All Semesters, the invoices that belong to no semester
            // are reported as their own "No Semester" group (never folded into a term).
            'noSemesterStats' => ($semScope === null) ? $this->model->getOutstandingTotals($this->tenantId, InvoiceModel::NO_SEMESTER)
                                    + ['all' => (int) $this->model->getStats($this->tenantId, InvoiceModel::NO_SEMESTER)['all_count']] : null,
            'activeSemesters' => $activeSems,
            'isOutstanding'     => $isOutstanding,
            // V5.7.015 — always loaded: the Outstanding KPI tile and the outstanding
            // header read the same figure (getStats total_due also nets paid overpayments).
            'outstandingTotals' => $this->model->getOutstandingTotals($this->tenantId, $semScope),
            'classes'  => $this->model->getClassesForSelect($this->tenantId),
            'students' => $this->model->getStudentsForSelect($this->tenantId),
            'types'    => InvoiceModel::TYPES,
            'filters'  => $filters,
            'semesters'          => $semesters,
            'selectedSemesterId' => $semesterId,
            'remind'   => [
                'students'   => $remindStudents,
                'summary'    => $reminder->summary($remindStudents),
                'scopeLabel' => $scopeLabel,
                'emailReady' => (new \App\Libraries\EmailService())->isConfigured(),
                'lastSent'   => $reminder->lastSent($this->tenantId),
            ],
            // E013.4 §1 — Saved Views. array_filter drops the nulls so the bar
            // only ever offers to save filters that are actually applied.
            'ptViewModule' => 'payments',
            'ptViews'      => (new \App\Services\SavedViewService($this->tenantId, (int) session()->get('user_id')))
                                  ->forModule('payments'),
            // semester_id is page CONTEXT, not a saved-view filter — excluding it
            // keeps Saved Views behaving exactly as before V3.1.000.
            'ptFilters'    => array_filter(array_diff_key($filters, ['semester_id' => null])),
        ]);
    }

    // ── Bulk payment reminders (V3.4.000) ─────────────────────────────────

    /**
     * POST admin/invoices/remind — remind every active student with a balance
     * due in the posted semester ("all" = whole school). The recipient set is
     * re-read here, never trusted from the form, and the semester must belong
     * to this school. Delivery = PaymentReminderService (shared with
     * admin/reminders): in-app notification + email to the parent.
     */
    public function remind(): \CodeIgniter\HTTP\RedirectResponse
    {
        $raw        = trim((string) $this->request->getPost('semester_id'));
        $semesterId = null;
        $scopeLabel = null;
        if ($raw === 'active') {
            // V5.7.019 — same scope the list showed: every currently-active semester.
            $activeSems = (new \App\Services\SemesterService())->activeSemesters($this->tenantId);
            if (!$activeSems) {
                return redirect()->back()->with('error', 'No semester is active right now — pick a semester instead.');
            }
            $semesterId = array_map(static fn ($s) => (int) $s['id'], $activeSems);
            $scopeLabel = self::activeScopeLabel($activeSems);
        } elseif ($raw === 'none') {
            $semesterId = InvoiceModel::NO_SEMESTER;   // V5.9.000 — same "No Semester" group the list showed
            $scopeLabel = \App\Services\MetricRules::NO_SEMESTER_LABEL;
        } elseif ($raw !== '' && $raw !== 'all') {
            $semester = ctype_digit($raw) ? (new \App\Services\SemesterService())->getOne($this->tenantId, (int) $raw) : null;
            if (!$semester) {
                return redirect()->back()->with('error', 'Semester not found.');
            }
            $semesterId = (int) $semester['id'];
            $scopeLabel = (string) $semester['name'];
        }

        $svc      = new \App\Services\PaymentReminderService($this->model);
        $statuses = self::remindStatuses(trim((string) $this->request->getPost('status')) ?: null);
        // Admin-facing note only — the parent's message keeps the plain semester name.
        $statusNote = $statuses ? ' (' . implode(', ', $statuses) . ' invoices only)' : '';
        $students = $svc->recipients($this->tenantId, $semesterId, $statuses);
        if (empty($students)) {
            return redirect()->back()->with('error',
                'No students currently have an outstanding balance' . ($scopeLabel ? ' for ' . $scopeLabel : '') . '.');
        }
        // V3.4.002 — only the ticked rows; ids outside the real recipient set are ignored.
        $students = $svc->select($students, \App\Services\PaymentReminderService::postedSelection($this->request));
        if (empty($students)) {
            return redirect()->back()->with('error', 'No students were selected — tick at least one student and try again.');
        }

        $r = $svc->send($this->tenantId, $students, $scopeLabel);

        $msg = 'Payment reminders sent to ' . $r['sent'] . ' student' . ($r['sent'] === 1 ? '' : 's')
             . ($scopeLabel ? ' for ' . $scopeLabel : '') . $statusNote
             . ' — ' . $r['emailed'] . ' parent email' . ($r['emailed'] === 1 ? '' : 's') . ' plus in-app notifications.';
        return redirect()->back()->with('success', $msg);
    }

    /**
     * V5.7.021 — the unpaid statuses a reminder covers for a list status filter:
     * '' / 'outstanding' → null (every unpaid status); 'pending' / 'partial' /
     * 'overdue' → just that one; any other status (paid, cancelled…) → [] (nobody).
     */
    private static function remindStatuses(?string $status): ?array
    {
        if ($status === 'unpaid') {
            return InvoiceModel::UNPAID_STATUSES;   // V5.9.000 — Unpaid Fees list
        }
        if ($status === null || $status === '' || $status === 'outstanding') {
            return null;
        }
        return in_array($status, InvoiceModel::OUTSTANDING_STATUSES, true) ? [$status] : [];
    }

    /** V5.7.019 — "All active semesters (A, B)" for the reminder scope line + email. */
    private static function activeScopeLabel(array $activeSems): string
    {
        return 'All active semesters' . ($activeSems ? ' (' . implode(', ', array_column($activeSems, 'name')) . ')' : '');
    }

    // ── View / print single invoice ───────────────────────────────────────

    public function view(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $invoice = $this->model->getInvoice($id, $this->tenantId);
        if (!$invoice) {
            // The invoice does not exist for this school (deleted, or never this school's). If our own search
            // index still points at it, drop that stale entry so ⌘K stops offering it — but only when the
            // invoice is gone entirely, so another school's row is never touched. Then send the user back to
            // the list with an explanation instead of a bare 404.
            $db = \Config\Database::connect();
            if ($db->table('nato_orders')->where('id', $id)->countAllResults() === 0) {
                $db->table('nato_search_index')->where('tenant_id', $this->tenantId)
                    ->where('entity_type', 'invoice')->where('entity_id', $id)->delete();
            }
            return redirect()->to(base_url('admin/invoices'))
                ->with('error', 'That invoice no longer exists — it may have been deleted. Search the invoice list below.');
        }

        // Payment history for this invoice
        $payments = \Config\Database::connect()->table('nato_payments')
            ->where('order_id', $id)
            ->orderBy('paid_at', 'DESC')
            ->get()->getResultArray();

        return view('admin/invoices/view', [
            'title'    => 'Invoice ' . ($invoice['bill_id'] ?? $id),
            'role'     => $this->role,
            'invoice'  => $invoice,
            'payments' => $payments,
            'types'    => InvoiceModel::TYPES,
            // V3.0.001 — read-only projection over existing records.
            'timeline' => (new \App\Services\InvoiceTimelineService())->forInvoice($id, $this->tenantId),
        ]);
    }

    /**
     * V3.0.001 — Invoice Timeline fragment, used by the Student 360 drawer and
     * the Payment popup. Read-only: renders the same partial the Invoice
     * Details page uses, so the three surfaces can never drift.
     */
    public function timeline(int $id): string
    {
        $invoice = $this->model->getInvoice($id, $this->tenantId);
        if (!$invoice) {
            return '<div class="ds-empty">Invoice not found.</div>';
        }
        return view('partials/timeline', [
            'items'     => (new \App\Services\InvoiceTimelineService())->forInvoice($id, $this->tenantId),
            'emptyText' => 'No history recorded for this invoice yet.',
        ]);
    }

    /** Chrome-less invoice document for the AJAX preview modal (Student 360°, etc.). */
    public function preview(int $id): string
    {
        $invoice = $this->model->getInvoice($id, $this->tenantId);
        if (!$invoice) return '<div style="padding:34px;text-align:center;color:#b91c1c;font-weight:600;">Invoice not found.</div>';

        $payments = \Config\Database::connect()->table('nato_payments')
            ->where('order_id', $id)->orderBy('paid_at', 'DESC')->get()->getResultArray();

        return view('admin/invoices/_preview', [
            'invoice' => $invoice, 'payments' => $payments, 'types' => InvoiceModel::TYPES,
        ]);
    }

    // ── Manual single invoice ─────────────────────────────────────────────

    public function create(): string
    {
        return view('admin/invoices/form', [
            'title'    => 'Create Invoice',
            'role'     => $this->role,
            'students' => $this->model->getStudentsForSelect($this->tenantId),
            'types'    => InvoiceModel::TYPES,
            'errors'   => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'student_id'     => 'required|integer',
            'invoice_type'   => 'required|in_list[class_fee,cc_fee,late_fee,product,membership,other]',
            'payable_amount' => 'required|numeric|greater_than[0]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $sid  = (int) $this->request->getPost('student_id');
        $type = $this->request->getPost('invoice_type');
        $amt  = (float) $this->request->getPost('payable_amount');
        $due  = $this->request->getPost('due_date') ?: null;
        $id = $this->model->createInvoice([
            'tenant_id'      => $this->tenantId,
            'student_id'     => $sid,
            'enrollment_id'  => (int) $this->request->getPost('enrollment_id') ?: null,
            'invoice_type'   => $type,
            'payable_amount' => $amt,
            'paid_amount'    => 0,
            'due_date'       => $due,
            'notes'          => $this->request->getPost('notes'),
        ]);

        $this->notifyInvoice($sid, $type, $amt, $due);
        return redirect()->to(base_url('admin/invoices/view/' . $id))->with('success', 'Invoice created.');
    }

    // ── Bulk generate for a class ─────────────────────────────────────────

    public function generate(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'class_id'     => 'required|integer',
            'invoice_type' => 'required|in_list[class_fee,cc_fee,late_fee]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $res = $this->model->generateForClass(
            $this->tenantId,
            (int) $this->request->getPost('class_id'),
            $this->request->getPost('invoice_type'),
            $this->request->getPost('due_date') ?: null
        );

        foreach ($res['invoices'] ?? [] as $inv) {
            $this->notifyInvoice((int) $inv['student_id'], $this->request->getPost('invoice_type'), (float) $inv['payable'], $this->request->getPost('due_date') ?: null);
        }

        $msg = "Generated {$res['created']} invoice(s)."
             . ($res['skipped'] > 0 ? " Skipped {$res['skipped']} (already billed)." : '');
        return redirect()->to(base_url('admin/invoices'))->with('success', $msg);
    }

    /** Notify a student their new invoice was generated (School → Student). */
    private function notifyInvoice(int $studentId, string $type, float $amount, ?string $due): void
    {
        if ($studentId <= 0) {
            return;
        }
        $label = match ($type) {
            'cc_fee'   => 'Costume / CC fee',
            'late_fee' => 'Late fee',
            'membership' => 'Membership fee',
            'other'    => 'Fee',
            default    => 'Class fee',
        };
        $body = 'A new invoice for ' . $label . ' of $' . number_format($amount, 2) . ' has been generated'
              . ($due ? ', due by ' . date('d M Y', strtotime($due)) : '') . '. Tap to view and pay.';
        $parentEmail = \Config\Database::connect()->table('nato_students')
            ->select('parent_email')->where('id', $studentId)->get()->getRowArray()['parent_email'] ?? null;

        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $studentId, [
            'type'  => 'invoice', 'icon' => 'ri-bill-line',
            'title' => 'New invoice — ' . $label,
            'body'  => $body, 'link' => 'student/fees',
        ], null, array_filter([$parentEmail]));
    }

    // ── AJAX: enrollments for a student (manual form) ─────────────────────

    public function enrollments(int $studentId): \CodeIgniter\HTTP\Response
    {
        return $this->response->setJSON($this->model->getEnrollmentsForStudent($studentId));
    }

    // ── Discount (V5.7.011) ───────────────────────────────────────────────

    /**
     * POST admin/invoices/discount/{id} — % or $ discount on one open invoice.
     * All money rules live in InvoiceDiscountService. AJAX gets JSON (plus a
     * flash so the reloaded list shows the result); a plain post redirects back.
     */
    public function discount(int $id)
    {
        $r = (new \App\Services\InvoiceDiscountService())->apply(
            $this->tenantId, $id,
            $this->request->getPost('discount'),
            $this->request->getPost('discount_type')
        );
        if ($this->request->isAJAX()) {
            if ($r['ok']) session()->setFlashdata('success', $r['msg']);
            return $this->response->setJSON($r + ['csrf' => csrf_hash()]);
        }
        return redirect()->back()->with($r['ok'] ? 'success' : 'error', $r['msg']);
    }

    // ── Cancel ────────────────────────────────────────────────────────────

    public function cancel(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->cancel($id, $this->tenantId)) {
            return redirect()->back()->with('error', 'Paid invoices cannot be cancelled.');
        }
        return redirect()->back()->with('success', 'Invoice cancelled.');
    }

    // ── Delete (pending, never-paid invoices only) ──────────────────────────

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $result = $this->model->deleteIfPending($id, $this->tenantId);
        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['msg']);
        }
        AuditModel::record('invoice_deleted', ['entity_type' => 'order', 'entity_id' => $id,
            'description' => 'Pending class-fee invoice #' . $id . ' deleted (no payment history).']);
        return redirect()->back()->with('success', 'Invoice deleted.');
    }
}
