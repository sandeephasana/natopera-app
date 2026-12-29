<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\StudentModel;

class Dashboard extends BaseController
{
    private StudentModel $studentModel;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
    }

    public function index(): string
    {
        $userId   = (int) session()->get('user_id');
        $tenantId = (int) session()->get('tenant_id');
        $month    = (int) date('m');
        $year     = (int) date('Y');

        $student  = $this->studentModel->getStudentById($userId);
        $classes  = $this->studentModel->getEnrolledClasses($userId);
        $summary  = $this->studentModel->getAttendanceSummary($userId, $month, $year);
        $fees     = $this->studentModel->getOutstandingFees($userId);
        $events   = $this->studentModel->getUpcomingEvents($tenantId);
        $notices  = $this->studentModel->getAnnouncements($tenantId, 3);

        $totalFeesDue = array_sum(array_column($fees, 'due_amount'));

        // Today's classes
        $dayMap     = [0=>'sun',1=>'mon',2=>'tue',3=>'wed',4=>'thu',5=>'fri',6=>'sat'];
        $todayKey   = $dayMap[(int) date('w')];
        $todayClasses = array_values(array_filter($classes, function($c) use ($todayKey) {
            $days = array_map('trim', explode(',', $c['schedule_day'] ?? ''));
            return in_array($todayKey, $days);
        }));
        // V5.9.100 — leave out a class whose session today was cancelled / moved.
        $todayClasses = (new \App\Services\BusinessRules())->dropCancelledSessions($todayClasses, date('Y-m-d'), 'class_id');

        // ── Headline KPI cards ───────────────────────────────────────────
        // Overall attendance % — MetricRules rule via the one per-student owner
        // (PerformanceModel::attendancePct), the same figure Student 360, the
        // parent portal and report cards show.
        $attendancePct = (new \App\Models\PerformanceModel())->attendancePct($userId);

        // Class sessions scheduled in the next 7 days (from each class's schedule_day)
        $upcomingClasses = 0;
        for ($i = 0; $i < 7; $i++) {
            $tok = $dayMap[(int) date('w', strtotime("+$i days"))];
            foreach ($classes as $c) {
                $cdays = array_map('trim', explode(',', $c['schedule_day'] ?? ''));
                if (in_array($tok, $cdays, true)) {
                    $upcomingClasses++;
                }
            }
        }

        // Weekly attendance chart data — last 7 days
        $weeklyAtt = [];
        for ($i = 6; $i >= 0; $i--) {
            $d   = date('Y-m-d', strtotime("-$i days"));
            $row = \Config\Database::connect()->query(
                "SELECT
                    SUM(status='present') AS present,
                    SUM(status='absent')  AS absent,
                    SUM(status='late')    AS late
                 FROM nato_attendance
                 WHERE student_id=? AND attended_date=?",
                [$userId, $d]
            )->getRowArray();
            $weeklyAtt[] = [
                'label'   => date('D', strtotime($d)),
                'present' => (int)($row['present'] ?? 0),
                'absent'  => (int)($row['absent']  ?? 0),
                'late'    => (int)($row['late']     ?? 0),
            ];
        }

        // Recent attendance history (last 10 records)
        $recentAtt = \Config\Database::connect()
            ->table('nato_attendance a')
            ->select('a.attended_date, a.status, a.note, c.name AS class_name')
            ->join('nato_classes c', 'c.id = a.class_id', 'left')
            ->where('a.student_id', $userId)
            ->orderBy('a.attended_date', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        return view('student/dashboard', [
            'title'        => 'My Dashboard',
            'student'      => $student,
            'classes'      => $classes,
            'todayClasses' => $todayClasses,
            'attSummary'   => $summary,
            'recentAtt'    => $recentAtt,
            'weeklyAtt'    => json_encode($weeklyAtt),
            'fees'         => $fees,
            'totalFeesDue' => $totalFeesDue,
            'events'       => $events,
            'notices'      => $notices,
            'month'        => $month,
            'year'         => $year,
            // headline KPI cards
            'totalClasses'    => count($classes),
            'attendancePct'   => $attendancePct,
            'upcomingClasses' => $upcomingClasses,
            'upcomingEvents'  => count($events),
            // recent notifications widget
            'notifs'          => (new \App\Models\NotificationModel())->feedFor('student_id', $userId, 6),
            // teacher feedback (shared progress notes)
            'feedback'        => (new \App\Models\ProgressNoteModel())->forStudent($userId, true),
            // certificates
            'certificates'    => (new \App\Models\CertificateModel())->forStudent($userId),
            // V2.6.000 — event costume/product requirements. Ids come from the
            // SESSION (student + tenant), never from the request, and the query is
            // scoped to both. Derived live, so it clears itself on return/removal.
            'eventProducts'   => (new \App\Models\ProductAssignmentModel())
                                    ->eventRequirementsForStudent($userId, $tenantId),
        ]);
    }
}
