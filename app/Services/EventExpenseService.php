<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\AuditModel;
use App\Models\InvoiceModel;

/**
 * EventExpenseService — V2.7.000 event expense responsibility.
 *
 * A budget line (nato_event_budget) is either:
 *   • school — the school pays the vendor; payments are recorded in
 *              nato_event_budget_payments and the status is DERIVED from them.
 *   • split  — the Actual amount is divided among the event's student performers
 *              and each share is raised as an ordinary invoice.
 *
 * There is no second billing system here. A student charge is a nato_orders row
 * created by InvoiceModel::createInvoice() (bill number, status, search index and
 * audit all come from that one choke point), paid through the existing pay
 * screens, and cancelled with InvoiceModel::cancel(). This class only decides
 * WHO owes WHAT and remembers the link in nato_event_budget_allocations.
 *
 * Money rules, in one place:
 *   • Shares are computed in whole cents; leftover cents are spread one each, so
 *     the charges always add up to the expense exactly.
 *   • Adding a split line bills the performers in the SAME transaction: the
 *     line, its allocations and its invoices exist together or not at all.
 *   • One LIVE charge per (expense, student) — enforced by a unique key — and a
 *     one-time form token on the line itself, so a refresh, a double submit or a
 *     retry can never bill a student twice.
 *   • An invoice that has received money (or has a payment awaiting verification)
 *     is never altered or cancelled by this class. Adjusting only cancels and
 *     re-issues invoices nobody has paid toward, the same cancel-don't-rewrite
 *     rule InvoiceModel::resetClassFeeForEnrollment() already follows.
 */
class EventExpenseService
{
    public const INVOICE_TYPE = 'event_expense';

    public const RESPONSIBILITIES = ['school', 'split'];

    /** nato_event_budget.category enum. */
    public const CATEGORIES = ['venue', 'costume', 'catering', 'decor', 'publicity', 'honorarium', 'logistics', 'other'];

    public const MSG_NO_PERFORMERS = 'No eligible performers are available for this split expense.';

    /** Methods a school can record for a vendor payment (same vocabulary as nato_payments.method). */
    public const PAYMENT_METHODS = [
        'bank_transfer' => 'Bank Transfer',
        'cheque'        => 'Check',
        'cash'          => 'Cash',
        'card'          => 'Card',
        'zelle'         => 'Zelle',
        'venmo'         => 'Venmo',
        'other'         => 'Other',
    ];

    public const STATUS_LABELS = [
        'not_issued'     => 'Not issued',
        'pending'        => 'Pending',
        'partial'        => 'Partial',
        'paid'           => 'Paid',
        'overdue'        => 'Overdue',
        'unpaid'         => 'Unpaid',
        'partially_paid' => 'Partially Paid',
    ];

    /** An order in one of these states is no longer a charge. */
    private const DEAD_ORDER = ['cancelled', 'refunded'];

    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // ── Pure helpers ──────────────────────────────────────────────────────

    public static function cents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * Split $amount into $n shares that sum to it EXACTLY. $1,000 / 6 gives
     * four shares of 166.67 and two of 166.66 — never six of 166.67.
     *
     * @return float[]
     */
    public static function splitAmount(float $amount, int $n): array
    {
        if ($n <= 0) {
            return [];
        }
        $total = self::cents($amount);
        $base  = intdiv($total, $n);
        $extra = $total - $base * $n;

        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $out[] = ($base + ($i < $extra ? 1 : 0)) / 100.0;
        }
        return $out;
    }

    public static function schoolStatus(float $actual, float $paid): string
    {
        if ($paid > 0 && $actual > 0 && self::cents($paid) >= self::cents($actual)) {
            return 'paid';
        }
        return $paid > 0 ? 'partially_paid' : 'unpaid';
    }

    /** Roll the existing per-invoice statuses up into one label for the line. */
    private static function splitStatus(array $live): string
    {
        if (!$live) {
            return 'not_issued';
        }
        $allPaid = true; $anyPaid = false; $anyOverdue = false;
        foreach ($live as $c) {
            if ($c['order_status'] !== 'paid')      { $allPaid = false; }
            if ((float) $c['paid_amount'] > 0)      { $anyPaid = true; }
            if ($c['order_status'] === 'overdue')   { $anyOverdue = true; }
        }
        if ($allPaid) { return 'paid'; }
        if ($anyPaid) { return 'partial'; }
        return $anyOverdue ? 'overdue' : 'pending';
    }

    // ── Reads ─────────────────────────────────────────────────────────────

    /** A budget line, proven to belong to this event AND this tenant. */
    public function getItem(int $eventId, int $budgetId, int $tenantId): ?array
    {
        $row = $this->db->table('nato_event_budget b')
            ->select('b.*, e.name AS event_name, e.tenant_id')
            ->join('nato_events e', 'e.id = b.event_id')
            ->where('b.id', $budgetId)->where('b.event_id', $eventId)->where('e.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Who shares a split expense: this event's STUDENT performers that are not
     * marked cancelled. Guests have no student record (nothing to invoice), and
     * a student listed twice on the lineup still pays one share.
     *
     * @return list<array{student_id:int,name:string}>
     */
    public function eligiblePerformers(int $eventId, int $tenantId): array
    {
        $rows = $this->db->query(
            "SELECT p.student_id,
                    MAX(CONCAT(s.first_name, ' ', s.last_name)) AS name,
                    MIN(COALESCE(p.order_no, 32767)) AS ord,
                    MIN(p.id) AS pid
               FROM nato_event_performers p
               JOIN nato_events e   ON e.id = p.event_id
               JOIN nato_students s ON s.id = p.student_id
              WHERE p.event_id = ? AND e.tenant_id = ? AND s.tenant_id = ?
                AND p.student_id IS NOT NULL AND p.status <> 'cancelled'
              GROUP BY p.student_id
              ORDER BY ord ASC, pid ASC",
            [$eventId, $tenantId, $tenantId]
        )->getResultArray();

        return array_map(static fn ($r) => [
            'student_id' => (int) $r['student_id'],
            'name'       => trim((string) $r['name']) ?: 'Student #' . (int) $r['student_id'],
        ], $rows);
    }

    /** Active allocation rows (with their invoice) grouped by budget line. */
    private function activeAllocations(array $budgetIds): array
    {
        if (!$budgetIds) {
            return [];
        }
        $in   = implode(',', array_map('intval', $budgetIds));
        $rows = $this->db->query(
            "SELECT a.id, a.budget_id, a.student_id, a.order_id, a.share_amount, a.expense_amount,
                    a.performer_count, a.created_at,
                    o.bill_id, o.payable_amount, o.paid_amount, o.due_amount, o.status AS order_status, o.due_date,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    (SELECT COUNT(*) FROM nato_payments p
                      WHERE p.order_id = a.order_id AND p.status = 'pending_verification') AS pending_verifs
               FROM nato_event_budget_allocations a
               LEFT JOIN nato_orders o   ON o.id = a.order_id
               LEFT JOIN nato_students s ON s.id = a.student_id
              WHERE a.budget_id IN ({$in}) AND a.is_active = 1
              ORDER BY a.id ASC"
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['budget_id']][] = $r;
        }
        return $out;
    }

    /** Only allocations whose invoice still exists and is not cancelled/refunded. */
    private static function liveOnly(array $allocations): array
    {
        return array_values(array_filter($allocations, static fn ($c) =>
            $c['order_status'] !== null && !in_array($c['order_status'], self::DEAD_ORDER, true)));
    }

    private function paymentsFor(array $budgetIds): array
    {
        if (!$budgetIds) {
            return [];
        }
        $rows = $this->db->table('nato_event_budget_payments p')
            ->select('p.*, CONCAT(u.first_name, " ", u.last_name) AS recorded_by_name')
            ->join('nato_users u', 'u.id = p.recorded_by', 'left')
            ->whereIn('p.budget_id', array_map('intval', $budgetIds))
            ->orderBy('p.paid_on', 'ASC')->orderBy('p.id', 'ASC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['budget_id']][] = $r;
        }
        return $out;
    }

    /**
     * Everything the Budget tab renders: each line with its derived
     * responsibility/payment state, plus the eight summary figures. Read-only.
     */
    public function budgetView(int $eventId, int $tenantId): array
    {
        $items = $this->db->table('nato_event_budget b')
            ->select('b.*')
            ->join('nato_events e', 'e.id = b.event_id')
            ->where('b.event_id', $eventId)->where('e.tenant_id', $tenantId)
            ->orderBy('b.category', 'ASC')->orderBy('b.id', 'ASC')
            ->get()->getResultArray();

        $eligible = $this->eligiblePerformers($eventId, $tenantId);
        $ids      = array_map(static fn ($i) => (int) $i['id'], $items);
        $allocs   = $this->activeAllocations($ids);
        $pays     = $this->paymentsFor($ids);

        $sum = [
            'estimated' => 0.0, 'actual' => 0.0,
            'student_recoverable' => 0.0, 'student_issued' => 0.0,
            'student_collected' => 0.0, 'student_outstanding' => 0.0,
            'school_expense' => 0.0, 'school_paid' => 0.0, 'school_outstanding' => 0.0,
        ];

        foreach ($items as &$it) {
            $id     = (int) $it['id'];
            $actual = (float) $it['actual'];
            $sum['estimated'] += (float) $it['estimated'];
            $sum['actual']    += $actual;

            if (($it['responsibility'] ?? 'school') === 'split') {
                $live      = self::liveOnly($allocs[$id] ?? []);
                $issued    = (bool) $live;
                $total     = 0.0; $collected = 0.0; $outstanding = 0.0;
                foreach ($live as $c) {
                    $total       += (float) $c['payable_amount'];
                    $collected   += (float) $c['paid_amount'];
                    $outstanding += max(0.0, (float) $c['due_amount']);
                }

                $block = null; $preview = [];
                if (!$issued) {
                    if ($actual <= 0) {
                        $block = 'Enter the Actual amount first — student shares are split from it.';
                    } elseif (!$eligible) {
                        $block = self::MSG_NO_PERFORMERS . ' Add student performers on the Performers tab (guests and cancelled performers are not charged).';
                    } elseif (self::cents($actual) < count($eligible)) {
                        $block = 'The amount is too small to split among ' . count($eligible) . ' performers.';
                    } else {
                        foreach (self::splitAmount($actual, count($eligible)) as $i => $share) {
                            $preview[] = $eligible[$i] + ['amount' => $share];
                        }
                    }
                }

                $shares = $issued
                    ? array_map(static fn ($c) => (float) $c['payable_amount'], $live)
                    : array_column($preview, 'amount');
                $plan = $issued ? $this->buildPlan($it, $eligible, $live) : null;

                $it['split'] = [
                    'issued'       => $issued,
                    'charges'      => $live,
                    'count'        => $issued ? count($live) : count($eligible),
                    'share_min'    => $shares ? min($shares) : 0.0,
                    'share_max'    => $shares ? max($shares) : 0.0,
                    'charge_total' => $total,
                    'collected'    => $collected,
                    'outstanding'  => $outstanding,
                    'status'       => self::splitStatus($live),
                    'preview'      => $preview,
                    'can_issue'    => !$issued && $block === null,
                    'issue_block'  => $block,
                    'plan'         => $plan,
                    'needs_adjust' => $plan !== null && ($plan['changes'] || $plan['error'] !== null),
                    // Nothing existing has to change — some performers just lack a charge.
                    'missing_only' => $plan !== null && $plan['error'] === null && $plan['create'] && !$plan['cancel'],
                ];
                $it['school'] = null;

                $sum['student_recoverable'] += $actual;
                $sum['student_issued']      += $total;
                $sum['student_collected']   += $collected;
                $sum['student_outstanding'] += $outstanding;
            } else {
                $rows = $pays[$id] ?? [];
                $paid = 0.0;
                foreach ($rows as $p) { $paid += (float) $p['amount']; }
                $balance = max(0.0, round($actual - $paid, 2));

                $it['school'] = [
                    'payments' => $rows,
                    'paid'     => $paid,
                    'balance'  => $balance,
                    'status'   => self::schoolStatus($actual, $paid),
                ];
                $it['split'] = null;

                $sum['school_expense']     += $actual;
                $sum['school_paid']        += $paid;
                $sum['school_outstanding'] += $balance;
            }
        }
        unset($it);

        $sum['student_unissued'] = max(0.0, round($sum['student_recoverable'] - $sum['student_issued'], 2));

        return ['items' => $items, 'summary' => $sum, 'eligible' => $eligible];
    }

    /** Live student charges on any budget line of this event (blocks deleting the event). */
    public function eventLiveChargeCount(int $eventId, int $tenantId): int
    {
        return (int) ($this->db->query(
            "SELECT COUNT(*) AS n
               FROM nato_event_budget_allocations a
               JOIN nato_orders o ON o.id = a.order_id
              WHERE a.event_id = ? AND a.tenant_id = ? AND a.is_active = 1
                AND o.status NOT IN ('cancelled','refunded')",
            [$eventId, $tenantId]
        )->getRowArray()['n'] ?? 0);
    }

    // ── Guards for the existing add/edit/delete actions ───────────────────

    /** Why $item cannot switch to $to, or null when it can. */
    public function responsibilityChangeBlock(array $item, string $to): ?string
    {
        $id = (int) $item['id'];
        if ($to === 'school' && self::liveOnly($this->activeAllocations([$id])[$id] ?? [])) {
            return 'Student charges have been issued for this expense. Cancel those invoices before changing it to a School Expense.';
        }
        if ($to === 'split' && ($this->paymentsFor([$id])[$id] ?? [])) {
            return 'School payments are recorded for this expense. Remove them before splitting it among performers.';
        }
        return null;
    }

    /** Why $item cannot be deleted, or null when it can. */
    public function deleteBlock(array $item): ?string
    {
        $id   = (int) $item['id'];
        $live = self::liveOnly($this->activeAllocations([$id])[$id] ?? []);
        if ($live) {
            return count($live) . ' student charge' . (count($live) === 1 ? '' : 's')
                 . ' exist for this expense. Cancel the invoices first — a budget line with live charges cannot be deleted.';
        }
        if ($this->paymentsFor([$id])[$id] ?? []) {
            return 'School payments are recorded for this expense. Remove them first.';
        }
        return null;
    }

    // ── Create / update a budget line ─────────────────────────────────────

    /**
     * Add a budget line.
     *
     * For a SPLIT line this is ONE atomic unit: the budget line, an allocation
     * per eligible performer and an invoice per allocation are committed
     * together or not at all. A split that cannot be billed (no eligible
     * performers, no Actual amount) is refused and nothing is saved — a new line
     * can never be "split, but nobody charged".
     *
     * Replays: the Add form carries a one-time idem_key. A double submit, a
     * Back-then-resubmit or a network retry carries the same key, finds the line
     * already there and creates nothing — no second line, hence no second set of
     * invoices. (The per-student unique key cannot cover this on its own: without
     * the token a replay would be a DIFFERENT budget line.)
     *
     * Families are notified only after the commit.
     *
     * @param array $in item, category, estimated, actual, responsibility, notes, due_date, idem_key
     * @return array{ok:bool,msg:string,created?:int,notified?:int,duplicate?:bool}
     */
    public function createExpense(int $eventId, int $tenantId, int $userId, array $in): array
    {
        $event = $this->db->table('nato_events')->select('id, name')
            ->where('id', $eventId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$event) {
            return ['ok' => false, 'msg' => 'Event not found.'];
        }

        $name = self::clip($in['item'] ?? null, 255);
        if ($name === null) {
            return ['ok' => false, 'msg' => 'Budget item required.'];
        }
        $responsibility = ($in['responsibility'] ?? 'school') === 'split' ? 'split' : 'school';
        $category  = in_array($in['category'] ?? '', self::CATEGORIES, true) ? (string) $in['category'] : 'other';
        $estimated = self::money($in['estimated'] ?? 0);
        $actual    = self::money($in['actual'] ?? 0);
        $dueDate   = $in['due_date'] ?? null;
        $idem      = preg_match('/^[a-f0-9]{32}$/', (string) ($in['idem_key'] ?? '')) ? (string) $in['idem_key'] : null;

        $duplicate = ['ok' => true, 'duplicate' => true, 'created' => 0, 'notified' => 0,
            'msg' => 'This expense was already saved — the repeated submission was ignored and no additional charges were created.'];
        // Service-level replay check; the unique key below is the race-proof backstop.
        if ($idem !== null && $this->db->table('nato_event_budget')->where('idem_key', $idem)->countAllResults() > 0) {
            return $duplicate;
        }

        $created = []; $item = null; $performers = 0;
        $this->db->transBegin();
        try {
            $this->db->query(
                'INSERT IGNORE INTO nato_event_budget
                    (event_id, item, category, estimated, actual, responsibility, notes, idem_key, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$eventId, $name, $category, $estimated, $actual, $responsibility,
                 self::clip($in['notes'] ?? null, 500), $idem, date('Y-m-d H:i:s')]
            );
            if ($this->db->affectedRows() !== 1) {            // lost a race on idem_key
                $this->db->transRollback();
                return $duplicate;
            }
            $budgetId = (int) $this->db->insertID();
            $item     = $this->getItem($eventId, $budgetId, $tenantId);

            AuditModel::record('event_expense_created', [
                'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
                'entity_type' => 'event', 'entity_id' => $eventId,
                'description' => 'Budget item "' . $name . '" added — '
                    . ($responsibility === 'split' ? 'Split Among Performers' : 'School Expense')
                    . ', actual $' . number_format($actual, 2),
            ]);

            if ($responsibility === 'split') {
                $res = $this->issueAll($item, $tenantId, $userId, $dueDate);
                if (!$res['ok']) {
                    $this->db->transRollback();               // the line is not kept either
                    return ['ok' => false, 'msg' => $res['msg']];
                }
                $created    = $res['created'];
                $performers = $res['performers'];
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not save the expense. Nothing was created.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'EventExpenseService::createExpense failed: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'Could not save the expense. Nothing was created.'];
        }

        $notified = $this->notifyCharges($tenantId, $created, $item, $dueDate);

        if ($responsibility !== 'split') {
            return ['ok' => true, 'msg' => 'Budget item added.', 'created' => 0, 'notified' => 0, 'budget_id' => (int) $item['id']];
        }
        return ['ok' => true, 'budget_id' => (int) $item['id'], 'created' => count($created), 'notified' => $notified,
            'msg' => 'Expense created successfully. ' . self::chargeSummary($created, $actual, $notified)];
    }

    /**
     * Edit a budget line. Never touches invoices that already exist. The one
     * case that creates charges is switching a School Expense to Split, which
     * bills the performers in the same transaction as the change (and is
     * refused, leaving the line as it was, if it cannot be billed).
     *
     * @param array $in item, category, estimated, actual, responsibility (optional), notes, due_date
     */
    public function updateExpense(int $eventId, int $budgetId, int $tenantId, int $userId, array $in): array
    {
        $cur = $this->getItem($eventId, $budgetId, $tenantId);
        if (!$cur) {
            return ['ok' => false, 'msg' => 'Budget item not found.'];
        }
        $name = self::clip($in['item'] ?? null, 255);
        if ($name === null) {
            return ['ok' => false, 'msg' => 'Budget item required.'];
        }
        // Only a valid posted value changes responsibility; a locked (disabled)
        // control posts nothing and the stored value stays.
        $responsibility = in_array($in['responsibility'] ?? null, self::RESPONSIBILITIES, true)
            ? (string) $in['responsibility'] : (string) $cur['responsibility'];
        if ($responsibility !== $cur['responsibility'] && ($why = $this->responsibilityChangeBlock($cur, $responsibility))) {
            return ['ok' => false, 'msg' => $why];
        }
        $category     = in_array($in['category'] ?? '', self::CATEGORIES, true) ? (string) $in['category'] : 'other';
        $estimated    = self::money($in['estimated'] ?? 0);
        $actual       = self::money($in['actual'] ?? 0);
        $dueDate      = $in['due_date'] ?? null;
        $becomesSplit = $responsibility === 'split' && $cur['responsibility'] !== 'split';
        $hadCharges   = (bool) self::liveOnly($this->activeAllocations([$budgetId])[$budgetId] ?? []);

        $created = []; $item = $cur;
        $this->db->transBegin();
        try {
            $this->lockLine($budgetId);
            $this->db->table('nato_event_budget')->where('id', $budgetId)->where('event_id', $eventId)->update([
                'item' => $name, 'category' => $category, 'estimated' => $estimated, 'actual' => $actual,
                'responsibility' => $responsibility, 'notes' => self::clip($in['notes'] ?? null, 500),
            ]);
            $item = $this->getItem($eventId, $budgetId, $tenantId);

            if ($responsibility !== $cur['responsibility']) {
                AuditModel::record('event_expense_responsibility_changed', [
                    'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
                    'entity_type' => 'event', 'entity_id' => $eventId,
                    'description' => 'Budget item "' . $name . '" responsibility changed: '
                        . ($cur['responsibility'] === 'split' ? 'Split Among Performers' : 'School Expense') . ' → '
                        . ($responsibility === 'split' ? 'Split Among Performers' : 'School Expense'),
                ]);
            }

            if ($becomesSplit) {
                $res = $this->issueAll($item, $tenantId, $userId, $dueDate);
                if (!$res['ok']) {
                    $this->db->transRollback();               // the edit is not kept either
                    return ['ok' => false, 'msg' => $res['msg']];
                }
                $created = $res['created'];
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not update the budget item. Nothing was changed.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'EventExpenseService::updateExpense failed: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'Could not update the budget item. Nothing was changed.'];
        }

        $notified = $this->notifyCharges($tenantId, $created, $item, $dueDate);

        $msg = 'Budget item updated.';
        if ($created) {
            $msg .= ' ' . self::chargeSummary($created, $actual, $notified);
        } elseif ($responsibility === 'split' && $hadCharges && self::cents($actual) !== self::cents($cur['actual'])) {
            // Editing never rewrites issued invoices; the admin decides.
            $msg .= ' Existing student charges were NOT changed — open the item and use Recalculate / Adjust if they should be.';
        }
        return ['ok' => true, 'msg' => $msg, 'created' => count($created), 'notified' => $notified];
    }

    // ── Split: issue ──────────────────────────────────────────────────────

    /**
     * Bill every eligible performer for $item. MUST run inside a transaction —
     * the caller commits (and only then notifies) or rolls everything back.
     *
     * @return array{ok:bool,msg?:string,created?:list<array>,performers?:int}
     */
    private function issueAll(array $item, int $tenantId, int $userId, ?string $dueDate): array
    {
        $budgetId = (int) $item['id'];
        $this->lockLine($budgetId);

        $eligible = $this->eligiblePerformers((int) $item['event_id'], $tenantId);
        if (!$eligible) {
            return ['ok' => false, 'msg' => self::MSG_NO_PERFORMERS];
        }
        $amount = round((float) $item['actual'], 2);
        if ($amount <= 0) {
            return ['ok' => false, 'msg' => 'Enter the Actual amount for a split expense — each student\'s share is calculated from it.'];
        }
        $n = count($eligible);
        if (self::cents($amount) < $n) {
            return ['ok' => false, 'msg' => 'The amount is too small to split among ' . $n . ' performers.'];
        }

        $created = [];
        foreach (self::splitAmount($amount, $n) as $i => $share) {
            $orderId = $this->createCharge($item, $eligible[$i]['student_id'], $share, $amount, $n, $userId, $dueDate);
            if ($orderId !== null) {
                $created[] = ['student_id' => $eligible[$i]['student_id'], 'order_id' => $orderId, 'amount' => $share, 'adjusted' => false];
            }
        }

        AuditModel::record('event_expense_charges_issued', [
            'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
            'entity_type' => 'event', 'entity_id' => (int) $item['event_id'],
            'description' => 'Expense "' . $item['item'] . '" ($' . number_format($amount, 2) . ') split among '
                . $n . ' performer(s): ' . count($created) . ' student charge(s) issued for event "' . $item['event_name'] . '"',
        ]);

        return ['ok' => true, 'created' => $created, 'performers' => $n];
    }

    /**
     * Recovery action — "Issue Missing Student Charges". Creates ONLY what is
     * missing and never alters an existing charge:
     *   • a split line with no live charges at all (saved before charges were
     *     created automatically) → every eligible performer is billed;
     *   • a line where some performers simply have no charge (e.g. one invoice
     *     was cancelled in Invoices) → just those are billed.
     * If the existing charges would have to change (performers or amount moved),
     * it refuses and points at Recalculate / Adjust. Running it again is a no-op.
     *
     * @return array{ok:bool,msg:string,created?:int}
     */
    public function issueMissingCharges(int $eventId, int $budgetId, int $tenantId, int $userId, ?string $dueDate = null): array
    {
        $item = $this->getItem($eventId, $budgetId, $tenantId);
        if (!$item) {
            return ['ok' => false, 'msg' => 'Budget item not found.'];
        }
        if ($item['responsibility'] !== 'split') {
            return ['ok' => false, 'msg' => 'This expense is a School Expense — it has no student charges.'];
        }

        $created = [];
        $this->db->transBegin();
        try {
            $this->lockLine($budgetId);
            $this->reconcile($budgetId);

            $live = self::liveOnly($this->activeAllocations([$budgetId])[$budgetId] ?? []);
            if (!$live) {
                $res = $this->issueAll($item, $tenantId, $userId, $dueDate);
                if (!$res['ok']) {
                    $this->db->transRollback();
                    return ['ok' => false, 'msg' => $res['msg']];
                }
                $created = $res['created'];
            } else {
                $eligible = $this->eligiblePerformers($eventId, $tenantId);
                $plan     = $this->buildPlan($item, $eligible, $live);
                if ($plan['error'] !== null) {
                    $this->db->transRollback();
                    return ['ok' => false, 'msg' => $plan['error']];
                }
                if ($plan['cancel']) {
                    $this->db->transRollback();
                    return ['ok' => false, 'msg' => 'The performers or the amount changed since these charges were issued, so existing charges would have to change. Nothing was created — use Recalculate / Adjust.'];
                }
                if (!$plan['create']) {
                    $this->db->transRollback();
                    return ['ok' => true, 'created' => 0, 'msg' => 'Every eligible performer already has a charge — nothing was created.'];
                }

                $amount = round((float) $item['actual'], 2);
                foreach ($plan['create'] as $x) {
                    $orderId = $this->createCharge($item, (int) $x['student_id'], (float) $x['amount'], $amount, count($eligible), $userId, $dueDate);
                    if ($orderId !== null) {
                        $created[] = ['student_id' => (int) $x['student_id'], 'order_id' => $orderId, 'amount' => (float) $x['amount'], 'adjusted' => false];
                    }
                }
                AuditModel::record('event_expense_charges_issued', [
                    'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
                    'entity_type' => 'event', 'entity_id' => $eventId,
                    'description' => 'Expense "' . $item['item'] . '": ' . count($created) . ' missing student charge(s) issued for event "' . $item['event_name'] . '"',
                ]);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not issue the student charges. Nothing was created.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'EventExpenseService::issueMissingCharges failed: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'Could not issue the student charges. Nothing was created.'];
        }

        $notified = $this->notifyCharges($tenantId, $created, $item, $dueDate);

        return ['ok' => true, 'created' => count($created), 'notified' => $notified,
            'msg' => self::chargeSummary($created, array_sum(array_column($created, 'amount')), $notified)];
    }

    /** "Student charges created: 5 · Total: $1,000.00 · Per student: $200.00 · Notifications sent: 5" */
    private static function chargeSummary(array $created, float $total, int $notified): string
    {
        $amounts = array_column($created, 'amount');
        $min = $amounts ? min($amounts) : 0.0;
        $max = $amounts ? max($amounts) : 0.0;
        $each = self::cents($min) === self::cents($max)
            ? '$' . number_format($min, 2)
            : '$' . number_format($min, 2) . '–$' . number_format($max, 2);

        return 'Student charges created: ' . count($created)
             . ' · Total: $' . number_format($total, 2)
             . ' · Per student: ' . $each
             . ' · Notifications sent: ' . $notified;
    }

    /**
     * Tell each family about its new charge. Called strictly AFTER the commit,
     * so a rolled-back invoice can never be announced.
     *
     * @return int how many notifications went out
     */
    private function notifyCharges(int $tenantId, array $created, ?array $item, ?string $dueDate): int
    {
        $sent = 0;
        foreach ($created as $c) {
            if ($this->notifyCharge($tenantId, (int) $c['student_id'], (int) $c['order_id'], (float) $c['amount'], $item, $dueDate, !empty($c['adjusted']))) {
                $sent++;
            }
        }
        return $sent;
    }

    // ── Split: recalculate / adjust ───────────────────────────────────────

    /**
     * What "Recalculate / Adjust" would do right now. Pure — writes nothing.
     *
     * Charges that have received money (or have a payment awaiting verification)
     * are LOCKED: kept exactly as they are. The rest of the expense is re-split
     * among the current performers who are not locked; an unpaid charge whose
     * amount changes is cancelled and re-issued, and an unpaid charge for someone
     * no longer performing is cancelled.
     */
    public function buildPlan(array $item, array $eligible, array $live): array
    {
        $total       = self::cents($item['actual']);
        $eligibleIds = array_map(static fn ($e) => (int) $e['student_id'], $eligible);
        $names       = array_column($eligible, 'name', 'student_id');

        $locked = []; $open = [];
        foreach ($live as $c) {
            $isLocked = (float) $c['paid_amount'] > 0
                     || (int) $c['pending_verifs'] > 0
                     || $c['order_status'] === 'paid';
            if ($isLocked) { $locked[] = $c; } else { $open[(int) $c['student_id']] = $c; }
        }

        $lockedCents = 0; $lockedIds = []; $orphans = [];
        foreach ($locked as $c) {
            $lockedCents += self::cents($c['payable_amount']);
            $lockedIds[]  = (int) $c['student_id'];
            if (!in_array((int) $c['student_id'], $eligibleIds, true)) { $orphans[] = $c; }
        }

        $plan = [
            'error' => null, 'locked' => $locked, 'orphans' => $orphans,
            'keep' => [], 'cancel' => [], 'create' => [],
            'locked_total' => $lockedCents / 100.0, 'remaining' => 0.0, 'unallocated' => 0.0,
            'changes' => false,
        ];

        $remaining = $total - $lockedCents;
        if ($remaining < 0) {
            $plan['error'] = 'Charges that already have payments total $' . number_format($lockedCents / 100.0, 2)
                . ', more than the expense amount of $' . number_format($total / 100.0, 2)
                . '. They cannot be reduced automatically — correct those invoices in Invoices, or raise the Actual amount.';
            return $plan;
        }
        $plan['remaining'] = $remaining / 100.0;

        $targets = array_values(array_filter($eligibleIds, static fn ($sid) => !in_array($sid, $lockedIds, true)));

        // Hand out the new shares so anyone whose current amount is still a valid
        // share keeps it — reordering the lineup must not reshuffle odd cents.
        $assign = [];
        if ($targets) {
            $shares = array_map([self::class, 'cents'], self::splitAmount($remaining / 100.0, count($targets)));
            $hi = max($shares); $lo = min($shares);
            $hiLeft = $hi === $lo ? 0 : count(array_keys($shares, $hi, true));
            $loLeft = count($shares) - $hiLeft;

            foreach ($targets as $sid) {
                if (!isset($open[$sid])) { continue; }
                $cur = self::cents($open[$sid]['payable_amount']);
                if ($hiLeft > 0 && $cur === $hi)      { $assign[$sid] = $hi; $hiLeft--; }
                elseif ($loLeft > 0 && $cur === $lo)  { $assign[$sid] = $lo; $loLeft--; }
            }
            foreach ($targets as $sid) {
                if (isset($assign[$sid])) { continue; }
                if ($hiLeft > 0) { $assign[$sid] = $hi; $hiLeft--; } else { $assign[$sid] = $lo; $loLeft--; }
            }
        } else {
            $plan['unallocated'] = $remaining / 100.0;
        }

        foreach ($targets as $sid) {
            $share = $assign[$sid];
            $cur   = $open[$sid] ?? null;
            unset($open[$sid]);

            if ($cur && self::cents($cur['payable_amount']) === $share) {
                $plan['keep'][] = $cur;
                continue;
            }
            if ($cur) {
                $plan['cancel'][] = ['charge' => $cur, 'reason' => 'adjusted', 'new_amount' => $share / 100.0];
            }
            if ($share > 0) {
                $plan['create'][] = [
                    'student_id' => $sid,
                    'name'       => $names[$sid] ?? 'Student #' . $sid,
                    'amount'     => $share / 100.0,
                    'replaces'   => $cur ? (float) $cur['payable_amount'] : null,
                ];
            }
        }
        // Whatever is left in $open belongs to someone no longer performing.
        foreach ($open as $cur) {
            $plan['cancel'][] = ['charge' => $cur, 'reason' => 'performer_removed', 'new_amount' => null];
        }

        $plan['changes'] = (bool) ($plan['cancel'] || $plan['create']);
        return $plan;
    }

    /**
     * Apply the plan. The plan is rebuilt server-side inside the transaction —
     * nothing the browser sent is trusted — and applying an unchanged state is a
     * no-op, so a refresh or double submit changes nothing.
     *
     * @return array{ok:bool,msg:string}
     */
    public function adjustCharges(int $eventId, int $budgetId, int $tenantId, int $userId, ?string $dueDate = null): array
    {
        $item = $this->getItem($eventId, $budgetId, $tenantId);
        if (!$item) {
            return ['ok' => false, 'msg' => 'Budget item not found.'];
        }
        if ($item['responsibility'] !== 'split') {
            return ['ok' => false, 'msg' => 'This expense is a School Expense — it has no student charges.'];
        }

        $created = []; $cancelledOnly = []; $plan = null; $n = 0;
        $this->db->transBegin();
        try {
            $this->lockLine($budgetId);
            $this->reconcile($budgetId);

            $live = self::liveOnly($this->activeAllocations([$budgetId])[$budgetId] ?? []);
            if (!$live) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'No student charges have been issued for this expense yet — use Issue Student Charges.'];
            }

            $eligible = $this->eligiblePerformers($eventId, $tenantId);
            $plan     = $this->buildPlan($item, $eligible, $live);
            if ($plan['error'] !== null) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => $plan['error']];
            }
            if (!$plan['changes']) {
                $this->db->transRollback();
                return ['ok' => true, 'msg' => 'Student charges already match the current performers and amount — nothing was changed.'];
            }

            $invoices = new InvoiceModel();
            $replaced = [];
            foreach ($plan['cancel'] as $x) {
                $c = $x['charge'];
                // cancel() refuses a paid invoice; an open charge is by definition unpaid.
                if (!$invoices->cancel((int) $c['order_id'], $tenantId)) {
                    throw new \RuntimeException('Invoice #' . (int) $c['order_id'] . ' could not be cancelled.');
                }
                $this->db->table('nato_event_budget_allocations')->where('id', (int) $c['id'])->update([
                    'is_active' => null, 'closed_reason' => $x['reason'], 'closed_at' => date('Y-m-d H:i:s'),
                ]);
                if ($x['reason'] === 'adjusted') {
                    $replaced[(int) $c['student_id']] = true;
                } else {
                    $cancelledOnly[] = ['student_id' => (int) $c['student_id'], 'amount' => (float) $c['payable_amount']];
                }
            }

            $amount = round((float) $item['actual'], 2);
            $n      = count($eligible);
            foreach ($plan['create'] as $x) {
                $orderId = $this->createCharge($item, (int) $x['student_id'], (float) $x['amount'], $amount, $n, $userId, $dueDate);
                if ($orderId !== null) {
                    $created[] = ['student_id' => (int) $x['student_id'], 'order_id' => $orderId, 'amount' => (float) $x['amount'],
                                  'adjusted' => isset($replaced[(int) $x['student_id']])];
                }
            }

            AuditModel::record('event_expense_adjusted', [
                'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
                'entity_type' => 'event', 'entity_id' => $eventId,
                'description' => 'Expense "' . $item['item'] . '" ($' . number_format($amount, 2) . ') re-allocated for event "'
                    . $item['event_name'] . '": ' . count($plan['cancel']) . ' unpaid charge(s) cancelled, '
                    . count($created) . ' issued, ' . count($plan['locked']) . ' with payments left unchanged ($'
                    . number_format($plan['locked_total'], 2) . ').',
            ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not adjust the student charges. Nothing was changed.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'EventExpenseService::adjustCharges failed: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'Could not adjust the student charges. Nothing was changed.'];
        }

        foreach ($created as $c) {
            $this->notifyCharge($tenantId, $c['student_id'], $c['order_id'], $c['amount'], $item, $dueDate, $c['adjusted']);
        }
        foreach ($cancelledOnly as $c) {
            $this->notifyCancelled($tenantId, $c['student_id'], $c['amount'], $item);
        }

        $msg = 'Student charges adjusted: ' . count($plan['cancel']) . ' unpaid charge(s) cancelled, ' . count($created) . ' issued.';
        if ($plan['locked']) {
            $msg .= ' ' . count($plan['locked']) . ' charge(s) with payments were left unchanged.';
        }
        return ['ok' => true, 'msg' => $msg];
    }

    // ── School expense: vendor payments ───────────────────────────────────

    /**
     * Record a payment the school made to a vendor.
     *
     * @param array $in amount, paid_on, method, paid_to, reference, notes, idem_key
     * @return array{ok:bool,msg:string}
     */
    public function recordSchoolPayment(int $eventId, int $budgetId, int $tenantId, int $userId, array $in): array
    {
        $item = $this->getItem($eventId, $budgetId, $tenantId);
        if (!$item) {
            return ['ok' => false, 'msg' => 'Budget item not found.'];
        }
        if ($item['responsibility'] !== 'school') {
            return ['ok' => false, 'msg' => 'This expense is split among performers — students pay it through their invoices.'];
        }

        $amount = round((float) ($in['amount'] ?? 0), 2);
        $paidOn = (string) ($in['paid_on'] ?? '');
        $method = (string) ($in['method'] ?? '');
        $d      = \DateTime::createFromFormat('Y-m-d', $paidOn);

        if ($amount <= 0) {
            return ['ok' => false, 'msg' => 'Enter a payment amount greater than zero.'];
        }
        if (!$d || $d->format('Y-m-d') !== $paidOn) {
            return ['ok' => false, 'msg' => 'Enter a valid payment date.'];
        }
        // One day of slack: an admin whose clock is ahead of the server's timezone
        // must still be able to enter "today".
        if ($paidOn > date('Y-m-d', strtotime('+1 day'))) {
            return ['ok' => false, 'msg' => 'The payment date cannot be in the future.'];
        }
        if (!isset(self::PAYMENT_METHODS[$method])) {
            return ['ok' => false, 'msg' => 'Choose a payment method.'];
        }
        $idem = preg_match('/^[a-f0-9]{32}$/', (string) ($in['idem_key'] ?? '')) ? (string) $in['idem_key'] : null;

        $before = 'unpaid'; $after = 'unpaid';
        $this->db->transBegin();
        try {
            $this->lockLine($budgetId);

            $actual = (float) $item['actual'];
            $paid   = (float) ($this->db->query(
                'SELECT COALESCE(SUM(amount), 0) AS t FROM nato_event_budget_payments WHERE budget_id = ?', [$budgetId]
            )->getRowArray()['t'] ?? 0);
            $balance = round($actual - $paid, 2);

            if ($actual <= 0) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Enter the Actual amount for this expense before recording a payment.'];
            }
            if (self::cents($amount) > self::cents($balance)) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => $balance <= 0
                    ? 'This expense is already fully paid — no payment was recorded.'
                    : 'The payment ($' . number_format($amount, 2) . ') is more than the balance of $' . number_format($balance, 2) . '.'];
            }

            // INSERT IGNORE: a re-submitted form carries the same idem_key, hits
            // the unique key and inserts nothing.
            $this->db->query(
                'INSERT IGNORE INTO nato_event_budget_payments
                    (tenant_id, event_id, budget_id, amount, paid_on, method, paid_to, reference, notes, idem_key, recorded_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $tenantId, $eventId, $budgetId, $amount, $paidOn, $method,
                    self::clip($in['paid_to'] ?? null, 200), self::clip($in['reference'] ?? null, 255),
                    self::clip($in['notes'] ?? null, 500), $idem, $userId ?: null, date('Y-m-d H:i:s'),
                ]
            );
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();
                return ['ok' => true, 'msg' => 'That payment was already recorded — the duplicate submission was ignored.'];
            }

            $before = self::schoolStatus($actual, $paid);
            $after  = self::schoolStatus($actual, $paid + $amount);

            AuditModel::record('event_expense_payment_recorded', [
                'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
                'entity_type' => 'event', 'entity_id' => $eventId,
                'description' => 'School payment of $' . number_format($amount, 2) . ' recorded for expense "' . $item['item']
                    . '" (' . self::PAYMENT_METHODS[$method]
                    . (trim((string) ($in['paid_to'] ?? '')) !== '' ? ', paid to ' . trim((string) $in['paid_to']) : '')
                    . (trim((string) ($in['reference'] ?? '')) !== '' ? ', ref ' . trim((string) $in['reference']) : '')
                    . ') — event "' . $item['event_name'] . '"',
            ]);
            if ($before !== $after) {
                $this->auditStatusChange($tenantId, $userId, $eventId, $item, $before, $after);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not record the payment.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'EventExpenseService::recordSchoolPayment failed: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'Could not record the payment.'];
        }

        return ['ok' => true, 'msg' => 'Payment of $' . number_format($amount, 2) . ' recorded — expense is now '
            . self::STATUS_LABELS[$after] . '.'];
    }

    /** Remove a mistakenly recorded vendor payment. */
    public function deleteSchoolPayment(int $eventId, int $budgetId, int $paymentId, int $tenantId, int $userId): array
    {
        $item = $this->getItem($eventId, $budgetId, $tenantId);
        if (!$item) {
            return ['ok' => false, 'msg' => 'Budget item not found.'];
        }

        $this->db->transBegin();
        try {
            $this->lockLine($budgetId);

            $row = $this->db->table('nato_event_budget_payments')
                ->where('id', $paymentId)->where('budget_id', $budgetId)->where('tenant_id', $tenantId)
                ->get()->getRowArray();
            if (!$row) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Payment not found for this expense.'];
            }

            $actual = (float) $item['actual'];
            $paid   = (float) ($this->db->query(
                'SELECT COALESCE(SUM(amount), 0) AS t FROM nato_event_budget_payments WHERE budget_id = ?', [$budgetId]
            )->getRowArray()['t'] ?? 0);

            $this->db->table('nato_event_budget_payments')->where('id', $paymentId)->delete();

            $before = self::schoolStatus($actual, $paid);
            $after  = self::schoolStatus($actual, $paid - (float) $row['amount']);

            AuditModel::record('event_expense_payment_deleted', [
                'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
                'entity_type' => 'event', 'entity_id' => $eventId,
                'description' => 'School payment of $' . number_format((float) $row['amount'], 2) . ' (' . $row['paid_on']
                    . ') removed from expense "' . $item['item'] . '" — event "' . $item['event_name'] . '"',
            ]);
            if ($before !== $after) {
                $this->auditStatusChange($tenantId, $userId, $eventId, $item, $before, $after);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not remove the payment.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'EventExpenseService::deleteSchoolPayment failed: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'Could not remove the payment.'];
        }

        return ['ok' => true, 'msg' => 'Payment removed.'];
    }

    // ── Internals ─────────────────────────────────────────────────────────

    /** Serialise concurrent money actions on one budget line. */
    private function lockLine(int $budgetId): void
    {
        $this->db->query('SELECT id FROM nato_event_budget WHERE id = ? FOR UPDATE', [$budgetId]);
    }

    /**
     * Close allocations whose invoice is gone or was cancelled/refunded from the
     * Invoices module, so the student can be charged again if the admin chooses.
     */
    private function reconcile(int $budgetId): void
    {
        $this->db->query(
            "UPDATE nato_event_budget_allocations a
               LEFT JOIN nato_orders o ON o.id = a.order_id
                SET a.is_active = NULL, a.closed_reason = 'invoice_cancelled', a.closed_at = ?
              WHERE a.budget_id = ? AND a.is_active = 1
                AND (o.id IS NULL OR o.status IN ('cancelled','refunded'))",
            [date('Y-m-d H:i:s'), $budgetId]
        );
    }

    /**
     * Claim (expense, student) FIRST, then raise the invoice. If the claim hits
     * the unique key the student already has a live charge and nothing is
     * created — this is what makes a duplicate impossible, not a prior SELECT.
     *
     * @return int|null the new invoice id, or null when the student was skipped
     */
    private function createCharge(array $item, int $studentId, float $share, float $expenseAmount, int $performerCount, int $userId, ?string $dueDate): ?int
    {
        $this->db->query(
            'INSERT IGNORE INTO nato_event_budget_allocations
                (tenant_id, event_id, budget_id, student_id, expense_amount, performer_count, share_amount, is_active, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)',
            [(int) $item['tenant_id'], (int) $item['event_id'], (int) $item['id'], $studentId,
             $expenseAmount, $performerCount, $share, $userId ?: null, date('Y-m-d H:i:s')]
        );
        if ($this->db->affectedRows() !== 1) {
            return null;
        }
        $allocationId = (int) $this->db->insertID();

        $orderId = (new InvoiceModel())->createInvoice([
            'tenant_id'      => (int) $item['tenant_id'],
            'student_id'     => $studentId,
            'invoice_type'   => self::INVOICE_TYPE,
            'payable_amount' => $share,
            'paid_amount'    => 0,
            'due_date'       => $dueDate,
            'notes'          => self::chargeDescription($item),
        ]);
        if ($orderId <= 0) {
            throw new \RuntimeException('Invoice could not be created for student #' . $studentId);
        }

        $this->db->table('nato_event_budget_allocations')->where('id', $allocationId)->update(['order_id' => $orderId]);
        return $orderId;
    }

    /** "Event XYZ - Van expense" — stored on the invoice and shown to the family. */
    public static function chargeDescription(array $item): string
    {
        return mb_substr('Event ' . $item['event_name'] . ' - ' . $item['item'] . ' expense', 0, 500);
    }

    private function notifyCharge(int $tenantId, int $studentId, int $orderId, float $amount, array $item, ?string $dueDate, bool $adjusted): bool
    {
        try {
            $parentEmail = $this->db->table('nato_students')->select('parent_email')
                ->where('id', $studentId)->get()->getRowArray()['parent_email'] ?? null;
            $lead = $adjusted ? 'Updated event expense' : 'New event expense';

            (new Notifier())->notifyStudent($tenantId, $studentId, [
                'type'  => 'invoice', 'icon' => 'ri-bill-line',
                'title' => $lead . ' — ' . $item['item'],
                'body'  => $lead . ': $' . number_format($amount, 2) . ' for ' . $item['item'] . ' – ' . $item['event_name'] . '.'
                         . ($dueDate ? ' Due by ' . date('d M Y', strtotime($dueDate)) . '.' : '')
                         . ' Tap to view and pay.',
                'link'  => 'student/pay/' . $orderId,
            ], null, array_filter([$parentEmail]));
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Event expense notification failed: ' . $e->getMessage());
            return false;
        }
    }

    private function notifyCancelled(int $tenantId, int $studentId, float $amount, array $item): void
    {
        try {
            (new Notifier())->notifyStudent($tenantId, $studentId, [
                'type'  => 'invoice', 'icon' => 'ri-bill-line',
                'title' => 'Event expense cancelled — ' . $item['item'],
                'body'  => 'Your $' . number_format($amount, 2) . ' charge for ' . $item['item'] . ' – ' . $item['event_name']
                         . ' was cancelled. Nothing further is due for it.',
                'link'  => 'student/fees',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Event expense notification failed: ' . $e->getMessage());
        }
    }

    private function auditStatusChange(int $tenantId, int $userId, int $eventId, array $item, string $before, string $after): void
    {
        AuditModel::record('event_expense_status_changed', [
            'tenant_id' => $tenantId, 'user_id' => $userId ?: null,
            'entity_type' => 'event', 'entity_id' => $eventId,
            'description' => 'Expense "' . $item['item'] . '" payment status: ' . self::STATUS_LABELS[$before]
                . ' → ' . self::STATUS_LABELS[$after] . ' — event "' . $item['event_name'] . '"',
        ]);
    }

    /** A non-negative amount that fits decimal(10,2). */
    private static function money($value): float
    {
        return round(min(99999999.99, max(0.0, (float) $value)), 2);
    }

    /**
     * Add event_name / expense_item to invoice rows of type event_expense so the
     * student and parent screens can label them ("Van — Annual Event") instead of
     * a bare type. Rows of any other type are returned untouched, and no query
     * runs at all unless the list actually contains an event-expense invoice.
     */
    public static function decorate(array $rows): array
    {
        $ids = [];
        foreach ($rows as $r) {
            if (($r['invoice_type'] ?? '') === self::INVOICE_TYPE && !empty($r['id'])) {
                $ids[] = (int) $r['id'];
            }
        }
        if (!$ids) {
            return $rows;
        }
        $map = [];
        $found = \Config\Database::connect()->query(
            'SELECT a.order_id, b.item, e.name
               FROM nato_event_budget_allocations a
               JOIN nato_event_budget b ON b.id = a.budget_id
               JOIN nato_events e       ON e.id = a.event_id
              WHERE a.order_id IN (' . implode(',', $ids) . ')'
        )->getResultArray();
        foreach ($found as $x) {
            $map[(int) $x['order_id']] = $x;
        }
        foreach ($rows as &$r) {
            $m = $map[(int) ($r['id'] ?? 0)] ?? null;
            if ($m) {
                $r['expense_item'] = $m['item'];
                $r['event_name']   = $m['name'];
            }
        }
        unset($r);
        return $rows;
    }

    private static function clip($value, int $max): ?string
    {
        $v = trim((string) ($value ?? ''));
        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
