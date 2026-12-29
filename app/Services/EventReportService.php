<?php

namespace App\Services;

use App\Libraries\ResourceType;
use App\Models\NatoEventModel;

/**
 * EventReportService — the report for ONE event (read-only).
 *
 * Everything about the event in one place, used by the screen and by every download:
 *   students  — each performer with the costumes/resources assigned for this event: buy or rent,
 *               amount, whether the invoice is paid, return date and return status; plus the
 *               student's share of split expenses and whether that is paid
 *   team      — organisers / helpers
 *   checklist — tasks
 *   budget    — each cost line, who pays (school or split), and its payment state
 *
 * Budget figures come from EventExpenseService::budgetView() — the same engine as the event's
 * Budget tab. Every query is bound to the session tenant.
 */
class EventReportService
{
    private const DEAD_ORDER = ['cancelled', 'refunded'];

    private \CodeIgniter\Database\BaseConnection $db;
    private int $tenantId;

    public function __construct(int $tenantId)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
    }

    /** @return array|null null when the event is not this school's */
    public function build(int $eventId): ?array
    {
        $event = $this->db->table('nato_events')->where('id', $eventId)->where('tenant_id', $this->tenantId)->get()->getRowArray();
        if (!$event) {
            return null;
        }
        $today = date('Y-m-d');

        // ── Budget (also tells us whether students share costs) ──
        try {
            $bv = (new EventExpenseService())->budgetView($eventId, $this->tenantId);
        } catch (\Throwable $e) {
            $bv = ['items' => [], 'summary' => []];
        }
        $budget = [];
        $hasSplit = false;
        foreach ($bv['items'] ?? [] as $it) {
            $split = ($it['responsibility'] ?? 'school') === 'split';
            $hasSplit = $hasSplit || $split;
            $budget[] = [
                'item' => (string) $it['item'], 'category' => ucfirst((string) $it['category']),
                'who_pays' => $split ? 'Split among students' : 'School',
                'estimated' => round((float) $it['estimated'], 2), 'actual' => round((float) $it['actual'], 2),
                'paid' => round($split ? (float) ($it['split']['collected'] ?? 0) : (float) ($it['school']['paid'] ?? 0), 2),
                'balance' => round($split ? (float) ($it['split']['outstanding'] ?? 0) : (float) ($it['school']['balance'] ?? 0), 2),
                'status' => ucwords(str_replace('_', ' ', (string) ($split ? ($it['split']['status'] ?? '') : ($it['school']['status'] ?? '')))),
            ];
        }

        // ── Split-expense share per student (live invoices only) ──
        $fee = [];
        foreach ($this->db->query(
            "SELECT a.student_id, o.id AS order_id, o.bill_id, o.payable_amount, o.paid_amount, o.due_amount, o.status
               FROM nato_event_budget_allocations a
               JOIN nato_orders o ON o.id = a.order_id AND o.tenant_id = a.tenant_id
              WHERE a.tenant_id = ? AND a.event_id = ? AND a.is_active = 1 AND o.status NOT IN ('cancelled','refunded')",
            [$this->tenantId, $eventId])->getResultArray() as $a) {
            $fee[(int) $a['student_id']][] = $a;
        }

        // ── Resources assigned for this event, by student (one invoice per assignment) ──
        $res = $this->db->table('nato_product_assignments a')
            ->select('a.*, p.name AS product_name, p.type AS product_type, p.category AS product_category, p.digital_file,
                      o.status AS order_status, o.paid_amount, o.due_amount AS order_due')
            ->join('nato_products p', 'p.id = a.product_id', 'left')
            ->join('nato_orders o', 'o.id = a.order_id AND o.tenant_id = a.tenant_id', 'left')
            ->where('a.tenant_id', $this->tenantId)->where('a.event_id', $eventId)
            ->orderBy('a.id', 'ASC')->get()->getResultArray();
        $resBy = [];
        foreach ($res as $r) {
            $resBy[(int) $r['student_id']][] = $r;
        }

        // ── Students: lineup first, then anyone charged / given a resource but not in the lineup ──
        $perf = $this->db->table('nato_event_performers p')
            ->select('p.*, s.student_code, TRIM(CONCAT(COALESCE(s.first_name,""), " ", COALESCE(s.last_name,""))) AS student_name')
            ->join('nato_students s', 's.id = p.student_id AND s.tenant_id = ' . $this->tenantId, 'left')
            ->where('p.event_id', $eventId)
            ->orderBy('p.order_no IS NULL', 'ASC', false)->orderBy('p.order_no', 'ASC')->orderBy('p.id', 'ASC')
            ->get()->getResultArray();
        $people = [];
        foreach ($perf as $p) {
            $people[] = [
                'sid' => (int) $p['student_id'],
                'name' => $p['student_id'] ? ($p['student_name'] ?: 'Student #' . $p['student_id']) : (($p['name'] ?: 'Unnamed') . ' (guest)'),
                'code' => (string) ($p['student_code'] ?? ''), 'performance' => (string) ($p['performance'] ?? ''),
                'status' => ucfirst((string) $p['status']),
            ];
        }
        $seen  = array_filter(array_column($people, 'sid'));
        $extra = array_values(array_diff(array_keys($resBy + $fee), $seen, [0]));
        if ($extra) {
            foreach ($this->db->table('nato_students')->select('id, student_code, first_name, last_name')
                ->where('tenant_id', $this->tenantId)->whereIn('id', $extra)->get()->getResultArray() as $s) {
                $people[] = ['sid' => (int) $s['id'], 'name' => trim($s['first_name'] . ' ' . $s['last_name']),
                             'code' => (string) $s['student_code'], 'performance' => '', 'status' => 'Not in lineup'];
            }
        }

        $students = [];
        $sum = ['students' => 0, 'confirmed' => 0, 'items' => 0, 'rent' => 0, 'buy' => 0, 'res_amount' => 0.0, 'res_paid' => 0.0,
                'not_returned' => 0, 'fee_total' => 0.0, 'fee_paid' => 0.0, 'fee_due' => 0.0, 'fee_unpaid' => 0];
        $done = [];
        $owed = [];                                         // student_id => what is still unpaid for THIS event
        $n = 0;
        foreach ($people as $pp) {
            $sid = $pp['sid'];
            if ($sid && isset($done[$sid])) {
                continue;                                    // listed twice: one block per student
            }
            $done[$sid] = true;
            $n++;
            $sum['students']++;
            if ($pp['status'] === 'Confirmed') $sum['confirmed']++;

            // the student's event fee (split share)
            $fs = $sid ? ($fee[$sid] ?? []) : [];
            $fTotal = $fPaid = $fDue = 0.0; $allPaid = true; $anyPaid = false; $overdue = false;
            foreach ($fs as $a) {
                $fTotal += (float) $a['payable_amount']; $fPaid += (float) $a['paid_amount']; $fDue += (float) $a['due_amount'];
                if ($a['status'] !== 'paid') $allPaid = false;
                if ((float) $a['paid_amount'] > 0) $anyPaid = true;
                if ($a['status'] === 'overdue') $overdue = true;
            }
            foreach ($fs as $a) {
                if ($a['status'] !== 'paid' && (float) $a['due_amount'] > 0) {
                    $owed[$sid]['due'] = ($owed[$sid]['due'] ?? 0) + (float) $a['due_amount'];
                    $owed[$sid]['invoices'] = ($owed[$sid]['invoices'] ?? 0) + 1;
                    $owed[$sid]['items'][] = 'Event fee — $' . number_format((float) $a['due_amount'], 2) . ' due';
                }
            }
            $feeOpen = array_values(array_filter($fs, static fn ($a) => $a['status'] !== 'paid'));
            $fStatus = !$fs ? '' : ($allPaid ? 'Paid' : ($anyPaid ? 'Partially paid' : ($overdue ? 'Overdue' : 'Unpaid')));
            $sum['fee_total'] += $fTotal; $sum['fee_paid'] += $fPaid; $sum['fee_due'] += $fDue;
            if ($fs && !$allPaid) $sum['fee_unpaid']++;

            $base = ['no' => $n, 'student' => $pp['name'], 'student_id' => $pp['code'], 'performance' => $pp['performance'],
                     'status' => $pp['status'], 'fee' => $fs ? round($fTotal, 2) : '', 'fee_status' => $fStatus,
                     // screen-only keys (not columns): drive the row actions on the event page
                     'sid' => $sid, 'first' => true, 'fee_order_id' => (int) ($feeOpen[0]['order_id'] ?? ($fs[0]['order_id'] ?? 0)),
                     'assignment_id' => 0, 'res_order_id' => 0, 'res_due' => 0.0, 'can_return' => false];
            $items = $sid ? ($resBy[$sid] ?? []) : [];
            if (!$items) {
                $students[] = $base + ['resource' => '', 'type' => '', 'buy_rent' => '', 'qty' => '', 'amount' => '',
                                       'pay_status' => '', 'return_by' => '', 'return_status' => ''];
                continue;
            }
            foreach ($items as $i => $r) {
                $rt    = ResourceType::of(['type' => $r['product_type'], 'category' => $r['product_category'], 'digital_file' => $r['digital_file']]);
                $media = ResourceType::isMedia($rt);
                $rent  = !$media && $r['kind'] === 'rental';
                $live  = $r['order_status'] !== null && !in_array($r['order_status'], self::DEAD_ORDER, true);
                $pay   = (float) $r['amount'] <= 0 ? 'Free' : (!$live ? 'No invoice'
                       : match ($r['order_status']) { 'paid' => 'Paid', 'partial' => 'Partially paid', 'overdue' => 'Overdue', default => 'Unpaid' });
                $ret   = '';
                if ($rent) {
                    $ret = match ($r['status']) {
                        'returned' => 'Returned' . ($r['returned_date'] ? ' ' . date('m/d/y', strtotime($r['returned_date'])) : ''),
                        'lost' => 'Lost', 'damaged' => 'Damaged', 'return_requested' => 'Return requested',
                        default => ($r['expected_return_date'] && $r['expected_return_date'] < $today) ? 'Overdue' : 'Not returned yet',
                    };
                    if ($r['status'] !== 'returned') $sum['not_returned']++;
                    $sum['rent']++;
                } elseif (!$media) {
                    $sum['buy']++;
                }
                $sum['items']++;
                $sum['res_amount'] += (float) $r['amount'];
                if ($live) $sum['res_paid'] += (float) $r['paid_amount'];
                $resDue = $live && in_array($r['order_status'], ['pending', 'partial', 'overdue'], true) ? (float) $r['order_due'] : 0.0;
                if ($resDue > 0 && $sid) {
                    $owed[$sid]['due'] = ($owed[$sid]['due'] ?? 0) + $resDue;
                    $owed[$sid]['invoices'] = ($owed[$sid]['invoices'] ?? 0) + 1;
                    $owed[$sid]['items'][] = ($r['product_name'] ?: 'Costume') . ' (' . ($rent ? 'rent' : 'buy') . ') — $' . number_format($resDue, 2) . ' due';
                }

                $row = array_merge($base, [
                    'resource' => (string) ($r['product_name'] ?? ''), 'type' => ResourceType::label($rt),
                    'buy_rent' => $media ? 'Shared' : ($rent ? 'Rent' : 'Buy'), 'qty' => (int) $r['quantity'],
                    'amount' => round((float) $r['amount'], 2), 'pay_status' => $pay,
                    'return_by' => $rent ? ($r['expected_return_date'] ?: '') : '', 'return_status' => $ret,
                    'assignment_id' => (int) $r['id'], 'res_order_id' => $live ? (int) $r['order_id'] : 0, 'res_due' => round($resDue, 2),
                    'can_return' => $rent && in_array($r['status'], ['active', 'overdue', 'return_requested'], true),
                ]);
                if ($i > 0) {                               // same student, next item: don't repeat the student's details
                    $row = array_merge($row, ['no' => '', 'student' => '', 'student_id' => '', 'performance' => '', 'status' => '', 'fee' => '', 'fee_status' => '', 'first' => false, 'fee_order_id' => 0]);
                }
                $students[] = $row;
            }
        }

        // ── Team ──
        $team = array_map(static function ($m) {
            $phone = trim((string) ($m['phone'] ?? ''));
            return [
                'name' => $m['user_id'] ? ($m['user_name'] ?: 'Staff #' . $m['user_id']) : ($m['name'] ?: 'Unnamed'),
                'role' => (string) ($m['role'] ?? ''),
                'kind' => $m['user_id'] ? 'Staff' : 'External',
                'phone' => $phone !== '' ? trim(($m['phone_country_code'] ?? '') . ' ' . $phone) : '',
            ];
        }, $this->db->table('nato_event_team t')
            ->select('t.*, TRIM(CONCAT(COALESCE(u.first_name,""), " ", COALESCE(u.last_name,""))) AS user_name')
            ->join('nato_users u', 'u.id = t.user_id', 'left')
            ->where('t.event_id', $eventId)->orderBy('t.id', 'ASC')->get()->getResultArray());

        // ── Checklist ──
        $checklist = array_map(static fn ($t) => [
            'task' => (string) $t['task'], 'assigned' => (string) ($t['assignee_name'] ?: ''), 'due' => $t['due_date'] ?: '',
            'status' => $t['is_done'] ? 'Done' : (($t['due_date'] && $t['due_date'] < $today) ? 'Overdue' : 'Open'),
        ], $this->db->table('nato_event_checklist k')
            ->select('k.*, TRIM(CONCAT(COALESCE(u.first_name,""), " ", COALESCE(u.last_name,""))) AS assignee_name')
            ->join('nato_users u', 'u.id = k.assigned_to', 'left')
            ->where('k.event_id', $eventId)->orderBy('k.is_done', 'ASC')
            ->orderBy('k.due_date IS NULL', 'ASC', false)->orderBy('k.due_date', 'ASC')->get()->getResultArray());

        $b = $bv['summary'] ?? [];
        foreach (['res_amount', 'res_paid', 'fee_total', 'fee_paid', 'fee_due'] as $k) $sum[$k] = round($sum[$k], 2);
        $sum += [
            'team' => count($team), 'tasks' => count($checklist),
            'tasks_done' => count(array_filter($checklist, static fn ($t) => $t['status'] === 'Done')),
            'estimated' => round((float) ($b['estimated'] ?? 0), 2), 'actual' => round((float) ($b['actual'] ?? 0), 2),
            'school_paid' => round((float) ($b['school_paid'] ?? 0), 2), 'school_outstanding' => round((float) ($b['school_outstanding'] ?? 0), 2),
        ];

        return [
            'event' => [
                'id' => (int) $event['id'], 'name' => (string) $event['name'],
                'type' => NatoEventModel::TYPES[$event['type']] ?? ucfirst((string) $event['type']),
                'status' => ucfirst((string) $event['status']),
                'date' => $event['event_date'] ? date('l, M j, Y', strtotime($event['event_date'])) : 'Date TBD',
                'time' => $event['start_time'] ? date('g:i A', strtotime($event['start_time'])) . ($event['end_time'] ? ' – ' . date('g:i A', strtotime($event['end_time'])) : '') : '',
                'venue' => (string) ($event['venue'] ?? ''), 'description' => (string) ($event['description'] ?? ''),
            ],
            'has_split' => $hasSplit,
            'students'  => $students,
            'team'      => $team,
            'checklist' => $checklist,
            'budget'    => $budget,
            'summary'   => $sum,
            'owed'      => $owed,
        ];
    }

    /**
     * Who to remind for THIS event: students with an unpaid costume/resource invoice or event-fee
     * share from it. Shape matches partials/remind_dialog + PaymentReminderService::send().
     * Only active students (same rule as the other reminder screens).
     */
    public function reminderRecipients(array $report): array
    {
        $owed = $report['owed'] ?? [];
        if (!$owed) {
            return [];
        }
        $out = [];
        foreach ($this->db->table('nato_students')->select('id, first_name, last_name, parent_email, status')
            ->where('tenant_id', $this->tenantId)->whereIn('id', array_keys($owed))->get()->getResultArray() as $s) {
            if (($s['status'] ?? '') !== 'active') continue;
            $o = $owed[(int) $s['id']];
            $out[] = ['student_id' => (int) $s['id'], 'student_name' => trim($s['first_name'] . ' ' . $s['last_name']),
                      'parent_email' => $s['parent_email'] ?: null, 'due' => round($o['due'], 2),
                      'invoices' => (int) $o['invoices'], 'items' => $o['items']];
        }
        usort($out, static fn ($a, $b) => $b['due'] <=> $a['due']);
        return $out;
    }

    /** Column definitions per section: key => [label, type]. Event-fee columns only when costs are split. */
    public static function columns(string $section, bool $hasSplit = true): array
    {
        return match ($section) {
            'students' => [
                'no' => ['#', 'int'], 'student' => ['Student', 'text'], 'student_id' => ['Student ID', 'text'],
                'performance' => ['Performance', 'text'], 'status' => ['Status', 'text'],
                'resource' => ['Costume / Resource', 'text'], 'type' => ['Type', 'text'], 'buy_rent' => ['Buy / Rent', 'text'],
                'qty' => ['Qty', 'int'], 'amount' => ['Amount', 'money'], 'pay_status' => ['Paid?', 'text'],
                'return_by' => ['Return By', 'date'], 'return_status' => ['Return Status', 'text'],
            ] + ($hasSplit ? ['fee' => ['Event Fee', 'money'], 'fee_status' => ['Event Fee Paid?', 'text']] : []),
            'team' => ['name' => ['Name', 'text'], 'role' => ['Role', 'text'], 'kind' => ['Staff / External', 'text'], 'phone' => ['Phone', 'text']],
            'checklist' => ['task' => ['Task', 'text'], 'assigned' => ['Assigned To', 'text'], 'due' => ['Due Date', 'date'], 'status' => ['Status', 'text']],
            'budget' => [
                'item' => ['Item', 'text'], 'category' => ['Category', 'text'], 'who_pays' => ['Who Pays', 'text'],
                'estimated' => ['Estimated', 'money'], 'actual' => ['Actual', 'money'], 'paid' => ['Paid / Collected', 'money'],
                'balance' => ['Balance', 'money'], 'status' => ['Status', 'text'],
            ],
            default => [],
        };
    }
}
