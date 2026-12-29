<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Business Intelligence Model.
 * Provides aggregated analytics for the BI Center (admin/bi).
 * Financial + demographic queries delegate to AnalyticsModel.
 */
class BIModel extends Model
{
    protected $table = 'nato_students';

    // ─── Executive Summary ────────────────────────────────────────────────────

    /** All 11 executive KPIs in a single pass. */
    public function executiveSummary(int $tenantId, int $adminUserId): array
    {
        $db  = \Config\Database::connect();
        $ms  = date('Y-m-01');
        $dow = strtolower(date('D'));

        $students = (int) $db->table('nato_students')
            ->where('tenant_id', $tenantId)->where('status', 'active')->countAllResults();

        $teachers = (int) $db->query(
            "SELECT COUNT(*) c FROM nato_users WHERE tenant_id=? AND role IN('teacher','asst_teacher') AND status='active'",
            [$tenantId]
        )->getRow()->c;

        $parents = (int) $db->table('nato_parent_accounts')
            ->where('tenant_id', $tenantId)->where('status', 'active')->countAllResults();

        $att = $db->query(
            "SELECT " . \App\Services\MetricRules::countedSql('status') . " t, " . \App\Services\MetricRules::attendedSql('status') . " a FROM nato_attendance WHERE tenant_id=? AND attended_date>=?",
            [$tenantId, $ms]
        )->getRow();
        $attPct = (int) $att->t > 0 ? (float) round($att->a / $att->t * 100, 1) : null;

        $revMtd = (float) ($db->table('nato_payments')
            ->selectSum('amount', 's')
            ->where('tenant_id', $tenantId)->where('status', 'completed')
            ->where('paid_at >=', $ms . ' 00:00:00')
            ->get()->getRow()->s ?? 0);

        $outstanding = (float) ($db->table('nato_orders')
            ->selectSum('due_amount', 's')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->get()->getRow()->s ?? 0);

        $upcomingEvents = (int) $db->table('nato_events')
            ->where('tenant_id', $tenantId)
            ->where('event_date >=', date('Y-m-d'))
            ->where('event_date <=', date('Y-m-d', strtotime('+30 days')))
            ->whereIn('status', ['planning', 'open'])
            ->countAllResults();

        $pendingStudents  = (int) $db->table('nato_students')
            ->where('tenant_id', $tenantId)->where('status', 'pending')->countAllResults();
        $pendingPayments  = (int) $db->table('nato_payments')
            ->where('tenant_id', $tenantId)->where('status', 'pending_verification')->countAllResults();

        $unreadMsgs = (int) $db->table('nato_messages')
            ->where('tenant_id', $tenantId)
            ->where('receiver_id', $adminUserId)->where('receiver_type', 'user')
            ->where('is_read', 0)->where('is_deleted_all', 0)
            ->countAllResults();

        // nato_enrollments dates the row with enrolled_at (there is no created_at).
        $newEnrollments = (int) $db->table('nato_enrollments')
            ->where('tenant_id', $tenantId)
            ->where('enrolled_at >=', $ms . ' 00:00:00')
            ->countAllResults();

        // V5.9.100 — same "held today" rule as the dashboard and Attendance page
        // (active term, teacher assigned, cancelled sessions excluded).
        $todayClasses = count((new \App\Services\BusinessRules())->todaysClasses($tenantId));

        return [
            'students'          => $students,
            'teachers'          => $teachers,
            'parents'           => $parents,
            'attendance_pct'    => $attPct,
            'revenue_mtd'       => $revMtd,
            'outstanding_fees'  => $outstanding,
            'upcoming_events'   => $upcomingEvents,
            'pending_approvals' => $pendingStudents + $pendingPayments,
            'unread_messages'   => $unreadMsgs,
            'new_enrollments'   => $newEnrollments,
            'todays_classes'    => $todayClasses,
        ];
    }

    // ─── Academic Analytics ───────────────────────────────────────────────────

    /**
     * Monthly attendance rate (%) for the last $months months — MetricRules rule
     * (late = attended, excused not counted). A month with nothing counted is
     * null (a gap / "—"), never 0%.
     *
     * @param int|null $semesterId optional: only attendance of classes in that
     *   semester (nato_attendance.class_id → nato_classes.semester_id), the same
     *   scoping every other attendance figure uses. Null = whole tenant.
     */
    public function monthlyAttendance(int $tenantId, int $months = 12, ?int $semesterId = null): array
    {
        $db   = \Config\Database::connect();
        $from = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
        $join = $semesterId ? 'JOIN nato_classes c ON c.id = a.class_id AND c.semester_id = ?' : '';
        $rows = $db->query(
            "SELECT DATE_FORMAT(a.attended_date,'%Y-%m') ym,
                    " . \App\Services\MetricRules::countedSql('a.status') . " total,
                    " . \App\Services\MetricRules::attendedSql('a.status') . " attended
             FROM nato_attendance a {$join}
             WHERE a.tenant_id=? AND a.attended_date>=?
             GROUP BY ym ORDER BY ym",
            $semesterId ? [$semesterId, $tenantId, $from] : [$tenantId, $from]
        )->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['ym']] = (int) $r['total'] > 0
                ? round($r['attended'] / $r['total'] * 100, 1) : null;
        }
        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ym       = date('Y-m', strtotime("-{$i} months"));
            $series[] = ['label' => date("M 'y", strtotime($ym . '-01')), 'value' => $map[$ym] ?? null];
        }
        return $series;
    }

    /** Monthly average performance score (%) for the last $months months. */
    public function performanceTrend(int $tenantId, int $months = 8): array
    {
        $db   = \Config\Database::connect();
        $from = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
        $rows = $db->query(
            "SELECT DATE_FORMAT(created_at,'%Y-%m') ym,
                    ROUND(AVG(overall_pct),1) avg_pct,
                    COUNT(*) reviews
             FROM nato_performance_reviews WHERE tenant_id=? AND created_at>=?
             GROUP BY ym ORDER BY ym",
            [$tenantId, $from]
        )->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['ym']] = ['avg' => (float) $r['avg_pct'], 'cnt' => (int) $r['reviews']];
        }
        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ym       = date('Y-m', strtotime("-{$i} months"));
            $series[] = [
                'label' => date("M 'y", strtotime($ym . '-01')),
                'avg'   => $map[$ym]['avg'] ?? null,
                'cnt'   => $map[$ym]['cnt'] ?? 0,
            ];
        }
        return $series;
    }

    /** Goal completion counts and rate. */
    public function goalStats(int $tenantId): array
    {
        $rows = \Config\Database::connect()->query(
            "SELECT status, COUNT(*) cnt FROM nato_student_goals WHERE tenant_id=? GROUP BY status",
            [$tenantId]
        )->getResultArray();

        $out = ['active' => 0, 'achieved' => 0, 'dropped' => 0];
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['cnt'];
        }
        $out['total'] = array_sum($out);
        $closed = $out['achieved'] + $out['dropped'];
        $out['rate'] = $closed > 0 ? round($out['achieved'] / $closed * 100, 1) : null;
        return $out;
    }

    /** Achievement counts by type (top N). */
    public function achievementDistribution(int $tenantId, int $limit = 8): array
    {
        return \Config\Database::connect()->query(
            "SELECT title, badge_icon, badge_color, COUNT(*) cnt
             FROM nato_student_achievements WHERE tenant_id=? GROUP BY title ORDER BY cnt DESC LIMIT ?",
            [$tenantId, $limit]
        )->getResultArray();
    }

    // ─── Operational Analytics ────────────────────────────────────────────────

    /** Monthly new enrollment counts for the last $months months. */
    public function monthlyEnrollments(int $tenantId, int $months = 12): array
    {
        $db   = \Config\Database::connect();
        $from = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
        $rows = $db->query(
            "SELECT DATE_FORMAT(enrolled_at,'%Y-%m') ym, COUNT(*) cnt
             FROM nato_enrollments WHERE tenant_id=? AND enrolled_at>=?
             GROUP BY ym ORDER BY ym",
            [$tenantId, $from]
        )->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['ym']] = (int) $r['cnt'];
        }
        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ym       = date('Y-m', strtotime("-{$i} months"));
            $series[] = ['label' => date("M 'y", strtotime($ym . '-01')), 'value' => $map[$ym] ?? 0];
        }
        return $series;
    }

    /** Active class utilization: enrolled vs capacity per class. */
    public function classUtilization(int $tenantId, int $limit = 14): array
    {
        return \Config\Database::connect()->query(
            "SELECT c.name,
                    COALESCE(c.capacity, 0) capacity,
                    COUNT(e.id) enrolled,
                    CASE WHEN c.capacity > 0 THEN ROUND(COUNT(e.id)/c.capacity*100,0) ELSE NULL END fill_pct,
                    CONCAT(t.first_name,' ',t.last_name) teacher_name
             FROM nato_classes c
             LEFT JOIN nato_enrollments e ON e.class_id=c.id AND e.status='active'
             LEFT JOIN nato_users t ON t.id=c.teacher_id
             WHERE c.tenant_id=? AND c.status='active'
             GROUP BY c.id ORDER BY enrolled DESC LIMIT ?",
            [$tenantId, $limit]
        )->getResultArray();
    }

    /** Teacher workload: active classes and student count per teacher. */
    public function teacherWorkload(int $tenantId): array
    {
        return \Config\Database::connect()->query(
            "SELECT CONCAT(t.first_name,' ',t.last_name) name, t.avatar, t.email,
                    COUNT(DISTINCT c.id)          classes,
                    COUNT(DISTINCT e.student_id)  students,
                    ROUND(AVG(pr.overall_pct),1)  avg_score
             FROM nato_users t
             LEFT JOIN nato_classes c ON c.teacher_id=t.id AND c.status='active' AND c.tenant_id=?
             LEFT JOIN nato_enrollments e ON e.class_id=c.id AND e.status='active'
             LEFT JOIN nato_performance_reviews pr ON pr.teacher_id=t.id AND pr.tenant_id=?
             WHERE t.tenant_id=? AND t.role IN('teacher','asst_teacher') AND t.status='active'
             GROUP BY t.id ORDER BY students DESC, classes DESC",
            [$tenantId, $tenantId, $tenantId]
        )->getResultArray();
    }

    /** Recent events with performer count. */
    public function eventParticipation(int $tenantId, int $limit = 8): array
    {
        return \Config\Database::connect()->query(
            // nato_events has no capacity column — the old e.max_participants
            // reference made this query (and the whole BI page) fatal.
            "SELECT e.name, e.event_date, e.status, e.type,
                    COUNT(ep.id) performers
             FROM nato_events e
             LEFT JOIN nato_event_performers ep ON ep.event_id=e.id AND ep.status != 'cancelled'
             WHERE e.tenant_id=?
             GROUP BY e.id ORDER BY e.event_date DESC LIMIT ?",
            [$tenantId, $limit]
        )->getResultArray();
    }
}
