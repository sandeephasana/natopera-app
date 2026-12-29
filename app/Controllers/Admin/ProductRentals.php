<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductAssignmentModel;
use App\Models\ProductModel;
use App\Models\ProductRentalAgreementModel;
use App\Models\ProductReservationModel;
use App\Services\ProductRentalService;

/**
 * Student product rentals — Domain A (V1.2-003).
 *
 * Thin controller: every rule lives in ProductRentalService, and issuance still
 * goes through ProductIssueService. This class validates input, enforces tenant
 * scope, and renders.
 *
 * Domain B (RentalBilling / RentalAgreements / RentalSchedules — studio leasing
 * to affiliates) is a different subsystem and is not touched here.
 */
class ProductRentals extends BaseController
{
    private ProductRentalService $svc;
    private ProductReservationModel $reservations;
    private ProductAssignmentModel $assignments;
    private ProductRentalAgreementModel $agreements;
    private ProductModel $products;
    private int $tenantId;

    public function __construct()
    {
        // Same allow-list the Products controller uses — rentals are part of
        // the product module, not a separate permission domain.
        $role = session()->get('user_role');
        if (! in_array($role, ['school_admin', 'affiliate_admin', 'staff', 'super_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        // Rental affiliates (affiliate_admin of a tenant with is_rental=1) have no students or products: the product
        // module is not part of their role (business rule 2026-09-21), so it answers 404 to them like any other page
        // outside their scope. Plain (non-rental) affiliates keep their access.
        if ($role === 'affiliate_admin' && (int) session()->get('is_rental') === 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->svc          = new ProductRentalService();
        $this->reservations = new ProductReservationModel();
        $this->assignments  = new ProductAssignmentModel();
        $this->agreements   = new ProductRentalAgreementModel();
        $this->products     = new ProductModel();
        $this->tenantId     = (int) session()->get('tenant_id');
    }

    // ── Dashboard ────────────────────────────────────────────────────────

    public function index()
    {
        // Opportunistic housekeeping: releases stock held by lapsed
        // reservations so the numbers on screen are already correct.
        $this->svc->expireLapsed();

        return view('admin/product_rentals/index', [
            'title'   => 'Rentals',
            'stats'   => $this->svc->dashboard($this->tenantId),
            'overdue' => $this->overdueRows(10),
            'pending' => $this->reservations->queue($this->tenantId, ProductReservationModel::S_PENDING, 10),
            'policy'  => $this->svc->lateFeePolicy($this->tenantId),
            // V5.3.000 — full product activity ledger (purchases + rentals, every source).
            'txns'    => $this->transactions(),
            'txnFilter' => (string) ($this->request->getGet('f') ?? ''),
            'txnSearch' => trim((string) ($this->request->getGet('q') ?? '')),
            'txnCounts' => $this->transactionCounts(),
            // V7.0.000 — rental-affiliate resource rentals, every state, newest first.
            'affRentals' => (new \App\Services\AffiliateRentalService())->listForSchool($this->tenantId),
            // V3.4.001 — "Send Reminders" to every active student with an unpaid
            // resource invoice in the current chip (same sender as admin/invoices).
            'remind'     => $this->remindData((string) ($this->request->getGet('f') ?? '')),
        ]);
    }

    // ── Bulk payment reminders (V3.4.001) ────────────────────────────────

    /** Chips the reminder honours; anything else = the whole unpaid ledger. */
    private const REMIND_CHIPS = ['pending', 'partial', 'purchase', 'rental', 'active', 'return_requested',
                                  'returned', 'overdue', 'damaged', 'lost', 'purchased'];

    /**
     * One row per ACTIVE student who still owes money on a school resource:
     * summed balance, invoice count and the item lines for the email. The
     * payment-state chips keep their state (Pending → pending only, Partial →
     * partial only); type/status chips keep their rows; otherwise every row
     * that is pending or partial. Search is ignored on purpose — a reminder is
     * about who owes, not what was typed in the box. Money comes from the
     * ORDER (decorate()), never from the product price.
     */
    private function remindRecipients(string $filter): array
    {
        $args   = $this->chipArgs($filter);
        $states = in_array($filter, ['pending', 'partial'], true) ? [$filter] : ['pending', 'partial'];

        $by   = [];
        $seen = [];   // order_id => true — an invoice's balance is counted ONCE, however many items it has
        foreach ($this->assignments->forTenant($this->tenantId, $args) as $r) {
            $r = $this->decorate($r);
            if (empty($r['student_id']) || ($r['student_status'] ?? '') !== 'active') continue;
            if (! in_array($r['pay_state'], $states, true) || $r['remaining'] <= 0) continue;

            $sid = (int) $r['student_id'];
            $by[$sid] ??= ['student_id' => $sid, 'student_name' => (string) $r['student_name'],
                           'parent_email' => $r['parent_email'] ?? null, 'due' => 0.0, 'invoices' => 0, 'items' => []];
            $name = ($r['product_name'] ?: 'Product') . ((int) $r['quantity'] > 1 ? ' ×' . (int) $r['quantity'] : '');
            $oid  = (int) $r['order_id'];   // pay_state pending/partial ⇒ the row has an order
            if (isset($seen[$oid])) {
                // Another item on an invoice already counted: list it, add no money.
                $by[$sid]['items'][] = $name . ' — on invoice ' . ($r['bill_id'] ?: '#' . $oid);
                continue;
            }
            $seen[$oid] = true;
            $by[$sid]['due']      = round($by[$sid]['due'] + (float) $r['remaining'], 2);
            $by[$sid]['invoices']++;
            $by[$sid]['items'][]  = $name . ' — $' . number_format((float) $r['remaining'], 2) . ' due';
        }

        // Product invoices with a balance but NO item rows (older invoices raised
        // straight from the invoice screen) have no kind/item status, so only the
        // payment-state scopes (all / Pending / Partial) can cover them.
        if (in_array($filter, ['', 'pending', 'partial'], true) || ! in_array($filter, self::REMIND_CHIPS, true)) {
            foreach ($this->itemlessProductInvoices() as $o) {
                $state = ((float) $o['paid_amount'] > 0) ? 'partial' : 'pending';   // same rule as decorate()
                if (! in_array($state, $states, true)) continue;

                $sid  = (int) $o['student_id'];
                // V5.9.100 — neutral line text. nato_orders.notes is free text (often a
                // message to parents), so it is never used as a line description; the
                // notes stay on the invoice untouched. Product name when linked, else
                // "Resource fee", plus the invoice's due date.
                $label = trim((string) ($o['product_name'] ?? '')) ?: 'Resource fee';
                $dueOn = ! empty($o['due_date']) ? ' · due ' . date('M j, Y', strtotime((string) $o['due_date'])) : '';
                $by[$sid] ??= ['student_id' => $sid, 'student_name' => (string) $o['student_name'],
                               'parent_email' => $o['parent_email'] ?? null, 'due' => 0.0, 'invoices' => 0, 'items' => []];
                $by[$sid]['due']      = round($by[$sid]['due'] + (float) $o['due_amount'], 2);
                $by[$sid]['invoices']++;
                $by[$sid]['items'][]  = ($o['bill_id'] ?: 'Invoice #' . (int) $o['id']) . ' · ' . $label . $dueOn
                    . ' — $' . number_format((float) $o['due_amount'], 2) . ' due';
            }
        }

        usort($by, static fn ($a, $b) => $b['due'] <=> $a['due']);
        return array_values($by);
    }

    /**
     * Product invoices (invoice_type='product') of ACTIVE students that still owe
     * money (pending/partial/overdue, due_amount > 0 — cancelled/refunded never
     * qualify) and have no nato_product_assignments row, so the item ledger above
     * cannot see them. Same population rule as productInvoiceTotals()['outstanding'].
     */
    private function itemlessProductInvoices(): array
    {
        return \Config\Database::connect()->table('nato_orders o')
            ->select("o.id, o.bill_id, o.student_id, o.due_date, o.paid_amount, o.due_amount, p.name AS product_name,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name, s.parent_email")
            ->join('nato_students s', 's.id = o.student_id')
            ->join('nato_products p', 'p.id = o.product_id', 'left')
            ->where('o.tenant_id', $this->tenantId)
            ->where('o.invoice_type', 'product')
            ->whereIn('o.status', ['pending', 'partial', 'overdue'])
            ->where('o.due_amount >', 0)
            ->where('s.status', 'active')
            ->where('NOT EXISTS (SELECT 1 FROM nato_product_assignments a WHERE a.order_id = o.id)', null, false)
            ->orderBy('o.id', 'ASC')
            ->get()->getResultArray();
    }

    /** What the dialog says it is about, from the chip. */
    private function remindScope(string $filter): string
    {
        return match ($filter) {
            'pending'  => 'Pending resource payments',
            'partial'  => 'Partially paid resources',
            'purchase' => 'Unpaid purchases',
            'rental'   => 'Unpaid rentals',
            default    => in_array($filter, self::REMIND_CHIPS, true)
                              ? 'Unpaid ' . str_replace('_', ' ', $filter) . ' items'
                              : 'All unpaid resource payments',
        };
    }

    private function remindData(string $filter): array
    {
        $svc  = new \App\Services\PaymentReminderService();
        $rows = $this->remindRecipients($filter);
        return [
            'students'   => $rows,
            'summary'    => $svc->summary($rows),
            'scopeLabel' => $this->remindScope($filter),
            'filter'     => in_array($filter, self::REMIND_CHIPS, true) ? $filter : '',
            'emailReady' => (new \App\Libraries\EmailService())->isConfigured(),
            'lastSent'   => $svc->lastSent($this->tenantId),
        ];
    }

    /**
     * POST admin/product-rentals/remind — remind every active student with an
     * unpaid resource invoice in the posted chip. The recipient set is re-read
     * here, never trusted from the form. Delivery = PaymentReminderService
     * (shared with admin/invoices and admin/reminders).
     */
    public function remind()
    {
        $filter   = (string) $this->request->getPost('f');
        $filter   = in_array($filter, self::REMIND_CHIPS, true) ? $filter : '';
        $students = $this->remindRecipients($filter);
        if (empty($students)) {
            return redirect()->back()->with('error', 'No students currently have an unpaid school resource payment.');
        }
        // V3.4.002 — only the ticked rows; ids outside the real recipient set are ignored.
        $svc      = new \App\Services\PaymentReminderService();
        $students = $svc->select($students, \App\Services\PaymentReminderService::postedSelection($this->request));
        if (empty($students)) {
            return redirect()->back()->with('error', 'No students were selected — tick at least one student and try again.');
        }

        $r = $svc->send($this->tenantId, $students, 'school resources');

        return redirect()->back()->with('success',
            'Payment reminders sent to ' . $r['sent'] . ' student' . ($r['sent'] === 1 ? '' : 's') . ' for school resources — '
            . $r['emailed'] . ' parent email' . ($r['emailed'] === 1 ? '' : 's') . ' plus in-app notifications.');
    }

    /**
     * V5.3.000 — every product record for this tenant: purchases AND rentals,
     * however they were created (store, class, event, admin assignment).
     *
     * Reuses ProductAssignmentModel::forTenant(), which is already tenant-scoped
     * and already joins the order — so payment figures come from nato_orders and
     * the method from nato_payments, never recomputed from the product price and
     * never inferred from the assignment merely existing.
     *
     * @return list<array<string,mixed>>
     */
    private function transactions(): array
    {
        $filter = (string) ($this->request->getGet('f') ?? '');
        $search = trim((string) ($this->request->getGet('q') ?? ''));

        $args = $this->chipArgs($filter);
        if ($search !== '') $args['search'] = $search;

        $rows = $this->assignments->forTenant($this->tenantId, $args);

        foreach ($rows as &$r) {
            $r = $this->decorate($r);
        }
        unset($r);

        // Payment-state filters are derived, so they are applied after decoration.
        if (in_array($filter, ['pending', 'partial', 'paid'], true)) {
            $rows = array_values(array_filter($rows, static fn ($r) => $r['pay_state'] === $filter));
        }

        return $rows;
    }

    /**
     * forTenant() filter for a ledger chip (shared by the list, its counts and the
     * reminder). 'overdue' is DERIVED (ProductAssignmentModel::overdueSql — nothing
     * stores status 'overdue'); 'active' / 'return_requested' are rental states, so
     * they are limited to rentals (some purchase rows also carry status 'active').
     */
    private function chipArgs(string $filter): array
    {
        if ($filter === 'overdue') {
            return ['overdue' => 1];
        }
        if (in_array($filter, ['active', 'return_requested'], true)) {
            return ['status' => $filter, 'kind' => 'rental'];
        }
        if (in_array($filter, ['returned', 'damaged', 'lost', 'purchased'], true)) {
            return ['status' => $filter];
        }
        if ($filter === 'purchase' || $filter === 'rental') {
            return ['kind' => $filter];
        }
        return [];
    }

    /**
     * Money + presentation fields for one row. Payment state comes from the
     * ORDER; an item with no invoice and no fee is "No fee", never "paid".
     */
    private function decorate(array $r): array
    {
        $hasOrder = ! empty($r['order_id']);
        $payable  = (float) ($r['order_payable'] ?? $r['amount']);
        $paid     = (float) ($r['order_paid'] ?? 0);

        $r['payable']   = $payable;
        $r['paid']      = $paid;
        $r['remaining'] = round($payable - $paid, 2);

        if ($payable <= 0) {
            $r['pay_state'] = 'free';
        } elseif (in_array($r['order_status'] ?? '', ['cancelled', 'refunded'], true)) {
            $r['pay_state'] = (string) $r['order_status'];
        } elseif (! $hasOrder) {
            // Legacy rental with a fee but no invoice (pre-V5.2.000).
            $r['pay_state'] = ((int) $r['fee_collected'] === 1) ? 'paid' : 'no_invoice';
        } elseif ($r['remaining'] <= 0) {
            $r['pay_state'] = 'paid';
        } elseif ($paid > 0) {
            $r['pay_state'] = 'partial';
        } else {
            $r['pay_state'] = 'pending';
        }

        // Where it came from — derived from columns already on the row.
        $notes = (string) ($r['notes'] ?? '');
        if (! empty($r['event_id']))                       $r['source'] = 'Event';
        elseif (stripos($notes, 'via store') !== false)    $r['source'] = 'Store';
        elseif (! empty($r['created_by']))                 $r['source'] = 'Admin';
        else                                               $r['source'] = 'Assigned';

        $r['method'] = $r['pay_method'] ?: (((int) ($r['pay_pending'] ?? 0)) > 0 ? 'awaiting verification' : null);

        return $r;
    }

    /** Counts for the filter chips, from the unfiltered tenant set. */
    private function transactionCounts(): array
    {
        $all = $this->assignments->forTenant($this->tenantId);
        $c = ['all' => count($all), 'purchase' => 0, 'rental' => 0, 'pending' => 0, 'partial' => 0,
              'paid' => 0, 'active' => 0, 'return_requested' => 0, 'returned' => 0,
              'overdue' => 0, 'damaged' => 0, 'lost' => 0];
        foreach ($all as $row) {
            $d = $this->decorate($row);
            if (isset($c[$d['kind']]))       $c[$d['kind']]++;
            // Rental states count rentals only — same rule as chipArgs(); 'overdue' is derived below.
            if (isset($c[$d['status']]) && $d['status'] !== 'overdue'
                && ($d['kind'] === 'rental' || ! in_array($d['status'], ['active', 'return_requested'], true))) {
                $c[$d['status']]++;
            }
            if (isset($c[$d['pay_state']]))  $c[$d['pay_state']]++;
        }
        $c['overdue'] = $this->assignments->overdueCount($this->tenantId);
        return $c;
    }

    /**
     * Overdue student rentals (ProductAssignmentModel::overdueSql — the one
     * definition; 'return_requested' rows are included and keep that status for
     * their badge). $limit is a display cap only — counts come from overdueCount().
     */
    private function overdueRows(int $limit = 200): array
    {
        return $this->assignments
            ->select('nato_product_assignments.*, p.name AS product_name, s.first_name, s.last_name')
            ->join('nato_products p', 'p.id = nato_product_assignments.product_id', 'left')
            ->join('nato_students s', 's.id = nato_product_assignments.student_id', 'left')
            ->where('nato_product_assignments.tenant_id', $this->tenantId)
            ->where(ProductAssignmentModel::overdueSql('nato_product_assignments'), null, false)
            ->orderBy('nato_product_assignments.expected_return_date', 'ASC')
            ->findAll($limit);
    }

    // ── Reservations ─────────────────────────────────────────────────────

    public function reservations()
    {
        $status = (string) ($this->request->getGet('status') ?? '');

        return view('admin/product_rentals/reservations', [
            'title'  => 'Rental Reservations',
            'rows'   => $this->reservations->queue($this->tenantId, $status ?: null),
            'status' => $status,
        ]);
    }

    public function reserve()
    {
        $res = $this->svc->reserve(
            $this->tenantId,
            (int) $this->request->getPost('product_id'),
            (int) $this->request->getPost('student_id'),
            [
                'quantity' => (int) $this->request->getPost('quantity'),
                'from'     => $this->request->getPost('from') ?: null,
                'to'       => $this->request->getPost('to') ?: null,
                'notes'    => $this->request->getPost('notes'),
            ]
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function approve(int $id)
    {
        $r = $this->guardReservation($id);
        if ($r instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $r;
        }

        $res = $this->svc->approve($id, (int) session()->get('user_id'),
            max(1, (int) ($this->request->getPost('hold_hours') ?: 72)),
            (string) $this->request->getPost('note'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function reject(int $id)
    {
        $r = $this->guardReservation($id);
        if ($r instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $r;
        }

        $res = $this->svc->reject($id, (int) session()->get('user_id'),
            (string) $this->request->getPost('reason'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function cancel(int $id)
    {
        $r = $this->guardReservation($id);
        if ($r instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $r;
        }

        $res = $this->svc->cancel($id, (string) $this->request->getPost('reason'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    /** Approved reservation → issued item. */
    public function issue(int $id)
    {
        $r = $this->guardReservation($id);
        if ($r instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $r;
        }

        $res = $this->svc->fulfil($id, (int) session()->get('user_id'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    // ── Returns ──────────────────────────────────────────────────────────

    /** Open rentals awaiting return. */
    public function outstanding()
    {
        // Selected rental (from the Return / Accept link on the rentals list): ?focus=<assignment id>.
        // The URL fragment alone (#a133) cannot work when the card is not rendered, so the id is sent to
        // the server, validated against this school, fetched even if it falls outside the list limit, and
        // pinned at the top. Read-only: nothing is written on navigation.
        $rows     = $this->openRows();
        $focusId  = (int) $this->request->getGet('focus');
        $focus    = null;
        $focusMsg = null;
        if ($focusId > 0) {
            foreach ($rows as $i => $r) {
                if ((int) $r['id'] === $focusId) { $focus = $r; unset($rows[$i]); break; }
            }
            $rows = array_values($rows);
            if ($focus === null) {
                $focus = $this->openRows($focusId)[0] ?? null;          // on loan but beyond the list limit
            }
            if ($focus === null) {
                $a = $this->assignments->where('id', $focusId)->where('tenant_id', $this->tenantId)->first();
                $focusMsg = ($a && $a['kind'] === 'rental' && !empty($a['returned_date']))
                    ? 'That rental was already returned on ' . date('d M Y', strtotime((string) $a['returned_date'])) . ' — nothing left to record.'
                    : 'That rental could not be found. It may have been removed.';
            }
        }

        return view('admin/product_rentals/outstanding', [
            'title'  => 'Outstanding Rentals',
            'rows'   => $rows,
            'focus'  => $focus,
            'focusMsg' => $focusMsg,
            'policy' => $this->svc->lateFeePolicy($this->tenantId),
            'svc'    => $this->svc,
        ]);
    }

    private function openRows(?int $onlyId = null): array
    {
        // V5.3.001 — the card only had product name + student first/last, so the
        // admin could not see WHO (student code) or WHAT they were settling
        // (fee, what is still owed, when it went out, whether the student has
        // already asked to return it). All of it is additive select/join work on
        // the same tenant-scoped query; money still comes from nato_orders.
        return $this->assignments
            ->select("nato_product_assignments.*,
                      p.name AS product_name, p.category, p.rental_fee,
                      s.first_name, s.last_name, s.student_code,
                      o.bill_id, o.status AS order_status,
                      o.payable_amount AS order_payable, o.paid_amount AS order_paid,
                      o.due_amount AS order_due,
                      (SELECT pm.method FROM nato_payments pm
                        WHERE pm.order_id = nato_product_assignments.order_id
                          AND pm.status = 'completed'
                        ORDER BY pm.id DESC LIMIT 1) AS pay_method")
            ->join('nato_products p', 'p.id = nato_product_assignments.product_id', 'left')
            ->join('nato_students s', 's.id = nato_product_assignments.student_id', 'left')
            ->join('nato_orders o', 'o.id = nato_product_assignments.order_id', 'left')
            ->where('nato_product_assignments.tenant_id', $this->tenantId)
            ->where('nato_product_assignments.kind', 'rental')
            ->where('nato_product_assignments.returned_date IS NULL', null, false)
            ->where($onlyId ? 'nato_product_assignments.id = ' . (int) $onlyId : '1 = 1', null, false)
            ->orderBy('nato_product_assignments.expected_return_date', 'ASC')
            ->findAll($onlyId ? 1 : 300);
    }

    /**
     * Record a return with its inspection result.
     * An optional photo is stored under FCPATH/uploads/rentals with a generated
     * name — a client-supplied filename must never reach the filesystem.
     */
    public function returnItem(int $id)
    {
        $a = $this->assignments->find($id);
        if ($a === null || (int) $a['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Rental not found.');
        }

        $photo = null;
        $file  = $this->request->getFile('photo');
        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $ext  = strtolower($file->getClientExtension());
            $mime = (string) $file->getMimeType();
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)
                && in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)
                && $file->getSize() <= 5 * 1024 * 1024) {
                $dir = FCPATH . 'uploads/rentals/';
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $name = bin2hex(random_bytes(8)) . '.' . $ext;
                $file->move($dir, $name);
                $photo = 'uploads/rentals/' . $name;
            }
        }

        $res = $this->svc->returnItem($id, (string) $this->request->getPost('condition'), [
            'remarks'       => $this->request->getPost('remarks'),
            'photo'         => $photo,
            'inspected_by'  => (int) session()->get('user_id'),
            'returned_date' => $this->request->getPost('returned_date') ?: null,
        ]);

        if (! $res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }

        $msg = sprintf('Return recorded. Late $%s · Damage $%s · Loss $%s · Deposit refunded $%s',
            number_format($res['late_fee'], 2), number_format($res['damage_fee'], 2),
            number_format($res['loss_fee'], 2), number_format($res['refund'], 2));

        // A shortfall is not auto-invoiced — that is a finance decision, and
        // silently raising a charge would surprise the family.
        if ($res['shortfall'] > 0) {
            $msg .= sprintf(' — shortfall of $%s exceeds the deposit and needs invoicing separately.',
                number_format($res['shortfall'], 2));
        }

        // Returned from an event page → go back to that event (only if the item was issued for it).
        $fromEvent = (int) $this->request->getPost('event_id');
        if ($fromEvent > 0 && (int) ($a['event_id'] ?? 0) === $fromEvent) {
            return redirect()->to(base_url('admin/school-events/view/' . $fromEvent))->with('success', $msg);
        }

        return redirect()->to(base_url('admin/product-rentals/outstanding'))->with('success', $msg);
    }

    // ── Agreements ───────────────────────────────────────────────────────

    public function agreement(int $assignmentId)
    {
        $a = $this->assignments->find($assignmentId);
        if ($a === null || (int) $a['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Rental not found.');
        }

        $ag = $this->svc->createAgreement($assignmentId, (int) session()->get('user_id'));

        return view('admin/product_rentals/agreement', [
            'title'      => 'Rental Agreement',
            'agreement'  => $ag,
            'assignment' => $a,
            'product'    => $this->products->find((int) $a['product_id']),
        ]);
    }

    public function sign(int $agreementId)
    {
        $ag = $this->agreements->find($agreementId);
        if ($ag === null || (int) $ag['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Agreement not found.');
        }

        $res = $this->svc->signAgreement($agreementId, (string) $this->request->getPost('signature_name'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    // ── Reports ──────────────────────────────────────────────────────────

    public function reports()
    {
        $from = $this->request->getGet('from') ?: date('Y-m-01');
        $to   = $this->request->getGet('to')   ?: date('Y-m-d');

        // V5.3.003 — student_code and the invoice/payment figures were missing, so
        // a report row could not be tied back to a student record or to what was
        // actually collected. Additive select/join on the same tenant-scoped query.
        $rows = $this->assignments
            ->select("nato_product_assignments.*,
                      p.name AS product_name, p.category,
                      s.first_name, s.last_name, s.student_code,
                      o.bill_id, o.payable_amount AS order_payable, o.paid_amount AS order_paid")
            ->join('nato_products p', 'p.id = nato_product_assignments.product_id', 'left')
            ->join('nato_students s', 's.id = nato_product_assignments.student_id', 'left')
            ->join('nato_orders o', 'o.id = nato_product_assignments.order_id', 'left')
            ->where('nato_product_assignments.tenant_id', $this->tenantId)
            ->where('nato_product_assignments.kind', 'rental')
            ->where('nato_product_assignments.issue_date >=', $from)
            ->where('nato_product_assignments.issue_date <=', $to)
            ->orderBy('nato_product_assignments.issue_date', 'DESC')
            ->findAll(1000);

        return view('admin/product_rentals/reports', [
            'title' => 'Rental Reports',
            'rows'  => $rows,
            'from'  => $from,
            'to'    => $to,
            'stats' => $this->svc->dashboard($this->tenantId),
        ]);
    }

    // ── Late-fee settings ────────────────────────────────────────────────

    public function saveLateFee()
    {
        $ok = $this->svc->saveLateFeePolicy($this->tenantId, [
            'rate'       => $this->request->getPost('rate'),
            'period'     => $this->request->getPost('period'),
            'grace_days' => $this->request->getPost('grace_days'),
            'max'        => $this->request->getPost('max'),
        ]);

        return redirect()->back()->with($ok ? 'success' : 'error',
            $ok ? 'Late-fee policy saved.' : 'Could not save the policy.');
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** Confirm the reservation exists and belongs to this tenant. */
    private function guardReservation(int $id)
    {
        $r = $this->reservations->find($id);
        if ($r === null || (int) $r['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Reservation not found.');
        }
        // A rental-AFFILIATE resource request has its own workflow (AffiliateRentals → invoice, payment, issue). These
        // student-rental endpoints would approve/issue it with no invoice and no payment, so they refuse it.
        if (! empty($r['affiliate_id'])) {
            return redirect()->back()->with('error', 'This is a rental-affiliate resource request — manage it from its own Resource Rental page.');
        }

        return $r;
    }
}
