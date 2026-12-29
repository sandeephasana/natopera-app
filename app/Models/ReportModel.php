<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Advanced Reports — filtered, tabular report builders. Every report returns a
 * uniform shape so the view and the Excel/CSV/PDF exporters are generic:
 *   ['summary' => [label => value, ...], 'columns' => [...], 'rows' => [[...], ...]]
 *
 * Filters ($f): year, location_id, semester_id, class_id, teacher_id,
 * student_id, event_id, from, to, group.
 */
class ReportModel extends Model
{
    protected $table = 'nato_students';
    protected $db2;

    public function __construct()
    {
        parent::__construct();
        $this->db2 = \Config\Database::connect();
    }

    /** Dropdown options for the filter bar. */
    public function filterOptions(int $tenantId): array
    {
        $d = $this->db2;
        $years = array_column($d->query(
            "SELECT DISTINCT YEAR(start_date) y FROM nato_semesters WHERE tenant_id=? AND start_date IS NOT NULL
             UNION SELECT DISTINCT YEAR(created_at) FROM nato_students WHERE tenant_id=?
             ORDER BY y DESC", [$tenantId, $tenantId])->getResultArray(), 'y');
        return [
            'years'     => array_values(array_filter($years)),
            'locations' => $d->table('nato_locations')->select('id,name')->where('tenant_id', $tenantId)->orderBy('name')->get()->getResultArray(),
            'semesters' => $d->table('nato_semesters')->select('id,name')->where('tenant_id', $tenantId)->orderBy('start_date', 'DESC')->get()->getResultArray(),
            'classes'   => $d->table('nato_classes')->select('id,name')->where('tenant_id', $tenantId)->orderBy('name')->get()->getResultArray(),
            'teachers'  => $d->query("SELECT id, CONCAT(first_name,' ',last_name) name FROM nato_users WHERE tenant_id=? AND role IN('teacher','asst_teacher') ORDER BY first_name", [$tenantId])->getResultArray(),
            'students'  => $d->query("SELECT id, CONCAT(first_name,' ',last_name) name FROM nato_students WHERE tenant_id=? AND status='active' ORDER BY first_name", [$tenantId])->getResultArray(),
            'events'    => $d->table('nato_events')->select('id,name')->where('tenant_id', $tenantId)->orderBy('event_date', 'DESC')->get()->getResultArray(),
        ];
    }

    // ── 1. Student Reports ────────────────────────────────────────────────
    public function students(int $tenantId, array $f): array
    {
        $b = $this->db2->table('nato_students s')->distinct()
            ->select("s.id, CONCAT(s.first_name,' ',s.last_name) AS name, s.student_code AS uid, s.status, s.created_at,
                      (SELECT GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') FROM nato_enrollments e JOIN nato_classes c ON c.id=e.class_id WHERE e.student_id=s.id AND e.status='active') AS classes")
            ->where('s.tenant_id', $tenantId);
        $this->applyEnrollmentFilters($b, $f, 's.id');
        if (!empty($f['student_id'])) $b->where('s.id', (int) $f['student_id']);
        if (!empty($f['year']))       $b->where('YEAR(s.created_at)', (int) $f['year']);
        $rows = $b->orderBy('s.first_name')->get()->getResultArray();

        $total = count($rows);
        $active = $new = $withdrawn = 0;
        foreach ($rows as $r) {
            if ($r['status'] === 'active') $active++;
            if (in_array($r['status'], ['inactive', 'dropped', 'withdrawn'], true)) $withdrawn++;
            if (!empty($f['year']) ? true : (strtotime($r['created_at']) >= strtotime('-1 year'))) {
                if ((int) date('Y', strtotime($r['created_at'])) === (int) ($f['year'] ?: date('Y'))) $new++;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = [$r['name'], $r['uid'] ?? '', $r['classes'] ?? '—', ucfirst($r['status']), $r['created_at'] ? date('d M Y', strtotime($r['created_at'])) : ''];
        }
        return [
            'summary' => ['Total Students' => $total, 'Active' => $active, 'New Admissions' => $new, 'Withdrawn' => $withdrawn],
            'columns' => ['Student', 'UID', 'Classes', 'Status', 'Joined'],
            'rows'    => $out,
        ];
    }

    // ── 2. Attendance Reports (grouped) ───────────────────────────────────
    public function attendance(int $tenantId, array $f): array
    {
        $group = in_array($f['group'] ?? '', ['student', 'class', 'semester', 'teacher', 'location'], true) ? $f['group'] : 'class';
        [$sel, $label] = match ($group) {
            'student'  => ["CONCAT(s.first_name,' ',s.last_name)", 'Student'],
            'semester' => ['sem.name', 'Semester'],
            'teacher'  => ["CONCAT(u.first_name,' ',u.last_name)", 'Teacher'],
            'location' => ['loc.name', 'Location'],
            default    => ['c.name', 'Class'],
        };
        $b = $this->db2->table('nato_attendance a')
            ->select("$sel AS grp,
                      SUM(a.status='present') present, SUM(a.status='absent') absent,
                      SUM(a.status='late') late, SUM(a.status='excused') excused, COUNT(*) total")
            ->join('nato_classes c', 'c.id = a.class_id', 'left')
            ->join('nato_students s', 's.id = a.student_id', 'left')
            ->join('nato_semesters sem', 'sem.id = c.semester_id', 'left')
            ->join('nato_users u', 'u.id = c.teacher_id', 'left')
            ->join('nato_locations loc', 'loc.id = c.location_id', 'left')
            ->where('a.tenant_id', $tenantId);
        if (!empty($f['from']))        $b->where('a.attended_date >=', $f['from']);
        if (!empty($f['to']))          $b->where('a.attended_date <=', $f['to']);
        if (!empty($f['class_id']))    $b->where('a.class_id', (int) $f['class_id']);
        if (!empty($f['student_id']))  $b->where('a.student_id', (int) $f['student_id']);
        if (!empty($f['semester_id'])) $b->where('c.semester_id', (int) $f['semester_id']);
        if (!empty($f['teacher_id']))  $b->where('c.teacher_id', (int) $f['teacher_id']);
        if (!empty($f['location_id'])) $b->where('c.location_id', (int) $f['location_id']);
        if (!empty($f['year']))        $b->where('YEAR(a.attended_date)', (int) $f['year']);
        $rows = $b->groupBy('grp')->orderBy('grp')->get()->getResultArray();

        // Rates follow MetricRules: (present + late) ÷ (all − excused); "—" when nothing counts.
        $tP = $tA = $tL = $tE = $tT = 0; $out = [];
        foreach ($rows as $r) {
            $pct = \App\Services\MetricRules::attendanceRate((int) $r['present'], (int) $r['late'], (int) $r['absent'], (int) $r['excused'], 0);
            $tP += (int) $r['present']; $tA += (int) $r['absent']; $tL += (int) $r['late']; $tE += (int) $r['excused']; $tT += (int) $r['total'];
            $out[] = [$r['grp'] ?: '—', (int) $r['present'], (int) $r['absent'], (int) $r['late'], (int) $r['excused'], $pct === null ? '—' : (int) $pct . '%'];
        }
        $rate = \App\Services\MetricRules::attendanceRate($tP, $tL, $tA, $tE, 0);
        return [
            'summary' => ['Records' => $tT, 'Present' => $tP, 'Absent' => $tA, 'Attendance Rate' => $rate === null ? '—' : (int) $rate . '%'],
            'columns' => [$label, 'Present', 'Absent', 'Late', 'Excused', 'Rate'],
            'rows'    => $out,
            'group'   => $group,
        ];
    }

    // ── 3. Payment Reports ────────────────────────────────────────────────
    public function payments(int $tenantId, array $f): array
    {
        $b = $this->db2->table('nato_orders o')
            ->select("o.id, o.bill_id, CONCAT(s.first_name,' ',s.last_name) AS student, o.invoice_type,
                      o.payable_amount, o.paid_amount, o.due_amount, o.status, o.due_date, o.created_at, c.name AS class_name,
                      " . \App\Models\InvoiceModel::paymentsOnOrderSql('o') . " AS received", false)
            ->join('nato_students s', 's.id = o.student_id', 'left')
            ->join('nato_enrollments e', 'e.id = o.enrollment_id', 'left')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->where('o.tenant_id', $tenantId)->whereNotIn('o.status', \App\Services\MetricRules::NOT_BILLED_STATUSES);
        if (!empty($f['student_id']))  $b->where('o.student_id', (int) $f['student_id']);
        if (!empty($f['class_id']))    $b->where('e.class_id', (int) $f['class_id']);
        if (!empty($f['semester_id'])) $b->where('e.semester_id', (int) $f['semester_id']);
        if (!empty($f['location_id'])) $b->where('e.location_id', (int) $f['location_id']);
        if (!empty($f['year']))        $b->where('YEAR(o.created_at)', (int) $f['year']);
        if (!empty($f['from']))        $b->where('o.created_at >=', $f['from'] . ' 00:00:00');
        if (!empty($f['to']))          $b->where('o.created_at <=', $f['to'] . ' 23:59:59');
        $orders = $b->orderBy('o.created_at', 'DESC')->get()->getResultArray();

        // V5.9.000 — "Collected" = completed payment transactions on the listed
        // invoices (MetricRules #2; was paid_amount of fully-paid invoices only,
        // which ignored part-payments). Balances count only when > 0.
        $paid = $pending = $partial = $overdue = 0.0; $cPaid = $cPend = $cPart = $cOver = 0;
        $out = [];
        foreach ($orders as $o) {
            $paid += (float) $o['received'];
            $due   = max(0.0, (float) $o['due_amount']);
            switch ($o['status']) {
                case 'paid':     $cPaid++; break;
                case 'partial':  $partial += $due; $cPart++; break;
                case 'overdue':  $overdue += $due; $cOver++; break;
                default:         $pending += $due; $cPend++; break;
            }
            $out[] = [$o['student'] ?: '—', $o['bill_id'] ?: ('#' . $o['id']), ucwords(str_replace('_', ' ', $o['invoice_type'])),
                      number_format($o['payable_amount'], 2), number_format((float) $o['received'], 2), number_format($o['due_amount'], 2),
                      ucfirst($o['status']), $o['created_at'] ? date('d M Y', strtotime($o['created_at'])) : ''];
        }
        return [
            'summary' => [
                'Collected'=> '$' . number_format($paid, 0) . " ($cPaid paid in full)",
                'Pending'  => '$' . number_format($pending, 0) . " ($cPend)",
                'Partial'  => '$' . number_format($partial, 0) . " ($cPart)",
                'Overdue'  => '$' . number_format($overdue, 0) . " ($cOver)",
            ],
            'columns' => ['Student', 'Invoice', 'Type', 'Payable', 'Received', 'Due', 'Status', 'Date'],
            'rows'    => $out,
        ];
    }

    // ── 4. Product Reports ────────────────────────────────────────────────
    public function products(int $tenantId, array $f): array
    {
        $rows = (new ProductAssignmentModel())->productRollup($tenantId);
        $sales = $rentals = 0; $rev = 0.0; $out = [];
        foreach ($rows as $r) {
            $rev += (float) $r['revenue'];
            $sales   += (int) $r['issued'];
            $out[] = [$r['name'], ucfirst($r['kind']), $r['category'] ?: '—', (int) $r['issued'], (int) $r['returned'],
                      (int) $r['out_now'], '$' . number_format($r['revenue'], 0)];
        }
        $a = (new ProductAssignmentModel())->stats($tenantId);
        return [
            'summary' => [
                'Product Sales'   => '$' . number_format($a['purchase_rev'], 0),
                'Rental Revenue'  => '$' . number_format($a['rental_rev'], 0),
                'Active Rentals'  => (int) $a['active_rentals'],
                'Outstanding'     => (int) $a['overdue'] . ' overdue',
            ],
            'columns' => ['Product', 'Kind', 'Category', 'Issued', 'Returned', 'Out Now', 'Revenue'],
            'rows'    => $out,
        ];
    }

    // ── 5. Event Reports ──────────────────────────────────────────────────
    public function events(int $tenantId, array $f): array
    {
        $b = $this->db2->table('nato_events ev')
            ->select("ev.id, ev.name, ev.type, ev.event_date, ev.status, ev.venue,
                      (SELECT COUNT(*) FROM nato_event_performers p WHERE p.event_id=ev.id) AS performers,
                      (SELECT COUNT(*) FROM nato_event_performers p WHERE p.event_id=ev.id AND p.status='confirmed') AS confirmed")
            ->where('ev.tenant_id', $tenantId);
        if (!empty($f['event_id'])) $b->where('ev.id', (int) $f['event_id']);
        if (!empty($f['year']))     $b->where('YEAR(ev.event_date)', (int) $f['year']);
        if (!empty($f['from']))     $b->where('ev.event_date >=', $f['from']);
        if (!empty($f['to']))       $b->where('ev.event_date <=', $f['to']);
        $evs = $b->orderBy('ev.event_date', 'DESC')->get()->getResultArray();

        $totalPerf = 0; $out = [];
        foreach ($evs as $e) {
            $totalPerf += (int) $e['performers'];
            $out[] = [$e['name'], ucfirst($e['type']), $e['event_date'] ? date('d M Y', strtotime($e['event_date'])) : 'TBD',
                      ucfirst($e['status']), (int) $e['performers'], (int) $e['confirmed'], $e['venue'] ?: '—'];
        }
        return [
            'summary' => ['Events' => count($evs), 'Total Registrations' => $totalPerf,
                          'Upcoming' => count(array_filter($evs, fn ($e) => $e['event_date'] >= date('Y-m-d')))],
            'columns' => ['Event', 'Type', 'Date', 'Status', 'Registrations', 'Confirmed', 'Venue'],
            'rows'    => $out,
        ];
    }

    // ── 6. Rangapravesham Reports ─────────────────────────────────────────
    public function rangapravesham(int $tenantId, array $f): array
    {
        $evs = $this->db2->table('nato_events ev')
            ->select("ev.id, ev.name, ev.event_date, ev.status, ev.venue,
                      (SELECT COUNT(*) FROM nato_event_performers p WHERE p.event_id=ev.id) AS performers,
                      (SELECT COALESCE(SUM(estimated),0) FROM nato_event_budget bg WHERE bg.event_id=ev.id) AS budget_est,
                      (SELECT COALESCE(SUM(actual),0) FROM nato_event_budget bg WHERE bg.event_id=ev.id) AS budget_act")
            ->where('ev.tenant_id', $tenantId)->where('ev.type', 'rangapravesham')
            ->orderBy('ev.event_date', 'DESC')->get()->getResultArray();

        $active = $completed = 0; $estTot = $actTot = 0.0; $perfTot = 0; $out = [];
        foreach ($evs as $e) {
            if ($e['status'] === 'completed') $completed++; else $active++;
            $estTot += (float) $e['budget_est']; $actTot += (float) $e['budget_act']; $perfTot += (int) $e['performers'];
            $out[] = [$e['name'], $e['event_date'] ? date('d M Y', strtotime($e['event_date'])) : 'TBD', ucfirst($e['status']),
                      (int) $e['performers'], '$' . number_format($e['budget_est'], 0), '$' . number_format($e['budget_act'], 0)];
        }
        return [
            'summary' => ['Rangapravesham' => count($evs), 'Active' => $active, 'Completed' => $completed,
                          'Budget (est)' => '$' . number_format($estTot, 0)],
            'columns' => ['Event', 'Date', 'Status', 'Performers', 'Budget Est', 'Budget Actual'],
            'rows'    => $out,
        ];
    }

    /**
     * Performance Reports — E013.5 §2.
     *
     * Added to the engine rather than built beside it: every consumer of
     * ReportModel (Advanced Reports' tabs, Bulk Reports, any future one) then
     * gets performance for free and on the same filter contract. One set-based
     * query over each student's LATEST review — no per-student lookup.
     */
    public function performance(int $tenantId, array $f): array
    {
        $b = $this->db2->table('nato_students s')->distinct()
            ->select("s.id, CONCAT(s.first_name,' ',s.last_name) AS name, s.student_code AS uid,
                      r.overall_pct, r.period_label, r.created_at AS reviewed_at, r.author_name AS reviewer,
                      (SELECT COUNT(*) FROM nato_performance_reviews r2 WHERE r2.student_id = s.id) AS reviews,
                      (SELECT ROUND(" . \App\Services\MetricRules::attendedSql('a.status') . " * 100 / NULLIF(" . \App\Services\MetricRules::countedSql('a.status') . ", 0))
                         FROM nato_attendance a WHERE a.student_id = s.id) AS attendance_pct")
            // The student's most recent review, if any — via a derived table
            // rather than a correlated subquery in the ON clause. The latter
            // looked correct in isolation but CI4's join() identifier-protection
            // mangled the raw multi-line condition (silently truncated it after
            // the FROM clause), producing a 500 in the real app despite passing
            // a standalone SQL test. This form has none of that machinery to
            // trip over. LEFT throughout so a student with no review still
            // appears — that they have none is the finding.
            //
            // The reviewer's name is nato_performance_reviews.author_name,
            // stored directly on the review (see addReview()) — there is no
            // reviewer_id / nato_users join to make.
            ->join('(SELECT student_id, MAX(id) AS latest_id FROM nato_performance_reviews GROUP BY student_id) lr',
                   'lr.student_id = s.id', 'left')
            ->join('nato_performance_reviews r', 'r.id = lr.latest_id', 'left')
            ->where('s.tenant_id', $tenantId)
            ->where('s.archived_at IS NULL', null, false);

        $this->applyEnrollmentFilters($b, $f, 's.id');
        if (!empty($f['student_id'])) $b->where('s.id', (int) $f['student_id']);
        if (!empty($f['from']))       $b->where('DATE(r.created_at) >=', $f['from']);
        if (!empty($f['to']))         $b->where('DATE(r.created_at) <=', $f['to']);

        $rows = $b->orderBy('s.first_name')->get()->getResultArray();

        $scored = 0; $unreviewed = 0; $sum = 0.0; $out = [];
        foreach ($rows as $r) {
            if ($r['overall_pct'] === null) {
                $unreviewed++;
            } else {
                $scored++;
                $sum += (float) $r['overall_pct'];
            }
            $out[] = [
                $r['name'],
                $r['uid'] ?? '',
                (int) $r['reviews'],
                $r['overall_pct'] === null ? '—' : round((float) $r['overall_pct']) . '%',
                $r['attendance_pct'] === null ? '—' : (int) $r['attendance_pct'] . '%',
                $r['period_label'] ?: '—',
                $r['reviewer'] ?: '—',
                $r['reviewed_at'] ? date('d M Y', strtotime($r['reviewed_at'])) : '—',
            ];
        }

        return [
            'summary' => [
                'Students'        => count($rows),
                'Reviewed'        => $scored,
                'Not yet reviewed' => $unreviewed,
                'Average score'   => $scored > 0 ? round($sum / $scored) . '%' : '—',
            ],
            'columns' => ['Student', 'UID', 'Reviews', 'Latest Score', 'Attendance', 'Period', 'Reviewer', 'Reviewed'],
            'rows'    => $out,
        ];
    }

    /** Join enrollments + apply class/teacher/semester/location filters to a students query. */
    private function applyEnrollmentFilters($b, array $f, string $studentKey): void
    {
        $needsJoin = !empty($f['class_id']) || !empty($f['teacher_id']) || !empty($f['semester_id']) || !empty($f['location_id']);
        if (!$needsJoin) return;
        $b->join('nato_enrollments ef', "ef.student_id = $studentKey AND ef.status='active'", 'inner')
          ->join('nato_classes cf', 'cf.id = ef.class_id', 'left');
        if (!empty($f['class_id']))    $b->where('ef.class_id', (int) $f['class_id']);
        if (!empty($f['semester_id'])) $b->where('ef.semester_id', (int) $f['semester_id']);
        if (!empty($f['location_id'])) $b->where('ef.location_id', (int) $f['location_id']);
        if (!empty($f['teacher_id']))  $b->where('cf.teacher_id', (int) $f['teacher_id']);
    }

    /** Dispatch a report by key. */
    public function build(string $key, int $tenantId, array $f): array
    {
        return match ($key) {
            'attendance'     => $this->attendance($tenantId, $f),
            'payments'       => $this->payments($tenantId, $f),
            'products'       => $this->products($tenantId, $f),
            'events'         => $this->events($tenantId, $f),
            'rangapravesham' => $this->rangapravesham($tenantId, $f),
            'performance'    => $this->performance($tenantId, $f),
            default          => $this->students($tenantId, $f),
        };
    }
}
