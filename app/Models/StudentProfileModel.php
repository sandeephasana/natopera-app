<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * StudentProfileModel — data aggregation for the 360° Student Profile.
 *
 * Each method returns one tab's worth of data for the admin student dashboard
 * (Attendance, Invoices, Payments, Events, Rangapravesham, Documents, Timeline).
 * Overview + Classes are already served by AdminStudentModel.
 */
class StudentProfileModel extends Model
{
    protected $table      = 'nato_students';
    protected $primaryKey = 'id';

    // ── Attendance ──────────────────────────────────────────────────────────

    public function attendance(int $studentId): array
    {
        $counts = $this->db->table('nato_attendance')
            ->select("SUM(status='present') AS present,
                      SUM(status='absent')  AS absent,
                      SUM(status='late')    AS late,
                      SUM(status='excused') AS excused,
                      COUNT(*) AS total")
            ->where('student_id', $studentId)
            ->get()->getRowArray();

        $total   = (int) ($counts['total'] ?? 0);
        $present = (int) ($counts['present'] ?? 0);
        $late    = (int) ($counts['late'] ?? 0);
        // MetricRules: late = attended, excused not counted; null ("—") when
        // nothing counts. Whole percent — equals PerformanceModel::attendancePct().
        $rate = \App\Services\MetricRules::attendanceRate($present, $late, (int) ($counts['absent'] ?? 0), (int) ($counts['excused'] ?? 0), 0);
        $rate = $rate === null ? null : (int) $rate;

        $history = $this->db->table('nato_attendance a')
            ->select('a.attended_date, a.status, a.note, c.name AS class_name')
            ->join('nato_classes c', 'c.id = a.class_id', 'left')
            ->where('a.student_id', $studentId)
            ->orderBy('a.attended_date', 'DESC')
            ->limit(40)
            ->get()->getResultArray();

        // Last 3 months trend (% attended per month)
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = date('Y-m', strtotime("-$i months"));
            $row = $this->db->table('nato_attendance')
                ->select(\App\Services\MetricRules::attendedSql('status') . " AS att, " . \App\Services\MetricRules::countedSql('status') . " AS tot")
                ->where('student_id', $studentId)
                ->where("DATE_FORMAT(attended_date,'%Y-%m')", $m)
                ->get()->getRowArray();
            $tot = (int) ($row['tot'] ?? 0);
            $trend[] = [
                'label' => date('M', strtotime($m . '-01')),
                'rate'  => $tot > 0 ? round(((int) $row['att'] / $tot) * 100) : null,
            ];
        }

        return [
            'rate'    => $rate,
            'present' => $present,
            'absent'  => (int) ($counts['absent'] ?? 0),
            'late'    => $late,
            'excused' => (int) ($counts['excused'] ?? 0),
            'total'   => $total,
            // sessions that count toward the rate (total − excused)
            'counted' => $total - (int) ($counts['excused'] ?? 0),
            'history' => $history,
            'trend'   => $trend,
        ];
    }

    // ── Invoices (nato_orders) ────────────────────────────────────────────

    public function invoices(int $studentId): array
    {
        return $this->db->table('nato_orders o')
            // V2.2.001: pending_verification_count is a read-only display flag. A manual
            // payment sitting in the Finance Verification Center already represents money
            // claimed against this invoice, so the UI offers "Payment Approval" instead of
            // "Record Payment" to stop the admin double-recording it. Counting only — no
            // payment or approval logic is touched.
            // (Keep this comment in PHP, not inside select(): CI's identifier escaping
            //  mangles SQL `--` comments embedded in a select string.)
            ->select("o.id, o.bill_id, o.invoice_type, o.payable_amount, o.paid_amount, o.due_amount,
                      o.status, o.due_date, o.created_at, o.notes, c.name AS class_name,
                      (SELECT COUNT(*) FROM nato_payments p WHERE p.order_id = o.id) AS payment_count,
                      (SELECT COUNT(*) FROM nato_payment_proofs pp WHERE pp.order_id = o.id) AS proof_count,
                      (SELECT COUNT(*) FROM nato_payments p2
                        WHERE p2.order_id = o.id AND p2.status = 'pending_verification') AS pending_verification_count", false)
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c',     'c.id = e.class_id',      'left')
            ->where('o.student_id', $studentId)
            ->orderBy('o.created_at', 'DESC')
            ->get()->getResultArray();
    }

    public function financials(int $studentId): array
    {
        return $this->financialsFor([$studentId])[$studentId]
            ?? ['billed' => 0.0, 'paid' => 0.0, 'due' => 0.0];
    }

    /**
     * Billed / paid / due for many students in one grouped query — E013.5 §4.
     * financials() delegates here so the totals are defined once.
     *
     * @param int[] $studentIds
     * @return array<int, array{billed:float, paid:float, due:float}>
     */
    public function financialsFor(array $studentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$ids) {
            return [];
        }

        // V2.2.002: cancelled/refunded invoices are NOT money owed or billed, so they
        // must never reach these totals. Without this filter a cancelled invoice kept
        // its positive generated due_amount (payable - paid) and inflated "outstanding"
        // — e.g. a $400 invoice cancelled by Reset Class Fee still showed alongside its
        // $600 replacement as $1,000 due. This matches the exclusion InvoiceModel::
        // getStats() has always applied; financialsFor() had simply drifted from it.
        $rows = $this->db->table('nato_orders')
            ->select('student_id,
                      COALESCE(SUM(payable_amount),0) AS billed,
                      COALESCE(SUM(paid_amount),0)   AS paid,
                      COALESCE(SUM(due_amount),0)    AS due')
            ->whereIn('student_id', $ids)
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->groupBy('student_id')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['student_id']] = [
                'billed' => (float) $r['billed'],
                'paid'   => (float) $r['paid'],
                'due'    => (float) $r['due'],
            ];
        }
        // A student with no orders has no row: financials() has always answered
        // zeroes rather than nothing for them, so keep that.
        foreach ($ids as $id) {
            $out[$id] ??= ['billed' => 0.0, 'paid' => 0.0, 'due' => 0.0];
        }
        return $out;
    }

    // ── Payments (with proofs) ────────────────────────────────────────────

    public function payments(int $studentId): array
    {
        $payments = $this->db->table('nato_payments p')
            ->select('p.id, p.amount, p.payment_type, p.method, p.status, p.transaction_ref,
                      p.paid_at, p.approved_at, p.review_note, o.bill_id, o.invoice_type')
            ->join('nato_orders o', 'o.id = p.order_id', 'left')
            ->where('p.student_id', $studentId)
            ->orderBy('p.paid_at', 'DESC')
            ->get()->getResultArray();

        if ($payments) {
            $ids = array_column($payments, 'id');
            $proofs = $this->db->table('nato_payment_proofs')
                ->whereIn('payment_id', $ids)
                ->get()->getResultArray();
            $byPayment = [];
            foreach ($proofs as $pr) {
                $byPayment[$pr['payment_id']][] = $pr;
            }
            foreach ($payments as &$p) {
                $p['proofs'] = $byPayment[$p['id']] ?? [];
            }
            unset($p);
        }
        return $payments;
    }

    // ── Events the student participated in ────────────────────────────────

    public function events(int $studentId): array
    {
        return $this->db->table('nato_event_performers ep')
            ->select('ev.id, ev.name, ev.type, ev.venue, ev.event_date, ev.status,
                      ep.performance, ep.status AS performer_status')
            ->join('nato_events ev', 'ev.id = ep.event_id', 'inner')
            ->where('ep.student_id', $studentId)
            ->orderBy('ev.event_date', 'DESC')
            ->get()->getResultArray();
    }

    // ── Rangapravesham (events of type rangapravesham, with details) ──────

    public function rangapravesham(int $studentId): array
    {
        $events = $this->db->table('nato_event_performers ep')
            ->select('ev.*, ep.performance')
            ->join('nato_events ev', 'ev.id = ep.event_id', 'inner')
            ->where('ep.student_id', $studentId)
            ->where('ev.type', 'rangapravesham')
            ->orderBy('ev.event_date', 'DESC')
            ->get()->getResultArray();

        foreach ($events as &$e) {
            $eid = (int) $e['id'];

            $checklist = $this->db->table('nato_event_checklist')
                ->where('event_id', $eid)->orderBy('id', 'ASC')->get()->getResultArray();
            $done = count(array_filter($checklist, fn($c) => (int) $c['is_done'] === 1));
            $e['checklist'] = $checklist;
            $e['progress']  = count($checklist) > 0 ? round(($done / count($checklist)) * 100) : 0;

            $e['team'] = $this->db->table('nato_event_team')
                ->where('event_id', $eid)->orderBy('id', 'ASC')->get()->getResultArray();

            $budget = $this->db->table('nato_event_budget')
                ->select('COALESCE(SUM(estimated),0) AS estimated, COALESCE(SUM(actual),0) AS actual')
                ->where('event_id', $eid)->get()->getRowArray();
            $e['budget_estimated'] = (float) $budget['estimated'];
            $e['budget_actual']    = (float) $budget['actual'];
        }
        unset($e);
        return $events;
    }

    // ── Documents (payment proofs uploaded by/for the student) ────────────

    public function documents(int $studentId): array
    {
        return $this->db->table('nato_payment_proofs pp')
            ->select('pp.id, pp.file_name, pp.file_path, pp.file_type, pp.file_size, pp.uploaded_at,
                      o.bill_id, "Payment Proof" AS doc_type')
            ->join('nato_orders o', 'o.id = pp.order_id', 'left')
            ->where('pp.student_id', $studentId)
            ->orderBy('pp.uploaded_at', 'DESC')
            ->get()->getResultArray();
    }

    // ── Activity timeline (assembled from real records) ───────────────────

    public function timeline(int $studentId): array
    {
        $items = [];

        // Registration
        $u = $this->db->table('nato_students')->select('created_at')->where('id', $studentId)->get()->getRowArray();
        if ($u) {
            $items[] = ['ts' => $u['created_at'], 'icon' => 'ri-user-add-line', 'color' => '#0ea5e9',
                        'title' => 'Student registered', 'detail' => ''];
        }

        // Enrollments
        $enr = $this->db->table('nato_enrollments e')
            ->select('e.enrolled_at, c.name AS class_name')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->where('e.student_id', $studentId)->get()->getResultArray();
        foreach ($enr as $r) {
            $items[] = ['ts' => $r['enrolled_at'], 'icon' => 'ri-book-open-line', 'color' => '#0ea5e9',
                        'title' => 'Enrolled in ' . ($r['class_name'] ?? 'a class'), 'detail' => ''];
        }

        // Payments
        $pays = $this->db->table('nato_payments')
            ->select('amount, method, status, paid_at, approved_at')
            ->where('student_id', $studentId)->whereIn('status', ['completed', 'pending_verification', 'rejected'])
            ->get()->getResultArray();
        foreach ($pays as $p) {
            $map = [
                'completed'            => ['ri-checkbox-circle-line', '#10b981', 'Paid $' . number_format($p['amount'], 2)],
                'pending_verification' => ['ri-time-line', '#d97706', 'Submitted $' . number_format($p['amount'], 2) . ' (pending verification)'],
                'rejected'             => ['ri-close-circle-line', '#ef4444', 'Payment of $' . number_format($p['amount'], 2) . ' rejected'],
            ];
            [$icon, $color, $title] = $map[$p['status']];
            $items[] = ['ts' => $p['paid_at'], 'icon' => $icon, 'color' => $color,
                        'title' => $title, 'detail' => 'via ' . str_replace('_', ' ', $p['method'])];
        }

        // Event participation
        $evs = $this->db->table('nato_event_performers ep')
            ->select('ev.name, ev.type, ev.event_date, ev.status, ev.created_at')
            ->join('nato_events ev', 'ev.id = ep.event_id', 'inner')
            ->where('ep.student_id', $studentId)->get()->getResultArray();
        foreach ($evs as $e) {
            $items[] = ['ts' => $e['created_at'] ?: $e['event_date'], 'icon' => 'ri-star-smile-line', 'color' => '#f59e0b',
                        'title' => ($e['type'] === 'rangapravesham' ? 'Registered for Rangapravesham: ' : 'Joined event: ') . $e['name'],
                        'detail' => $e['event_date'] ? date('d M Y', strtotime($e['event_date'])) : ''];
        }

        usort($items, fn($a, $b) => strtotime($b['ts']) <=> strtotime($a['ts']));
        return $items;
    }
}
