<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BIModel;
use App\Models\AnalyticsModel;

/** Business Intelligence Center — admin/bi */
class BI extends BaseController
{
    private int $tenantId;
    private int $userId;

    public function __construct()
    {
        $role = (string) session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'rental_affiliate_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    public function index(): string
    {
        $bi = new BIModel();
        $am = new AnalyticsModel();
        $tid = $this->tenantId;
        $uid = $this->userId;

        // Executive
        $exec = $bi->executiveSummary($tid, $uid);

        // Academic
        $attTrend    = $bi->monthlyAttendance($tid, 12);
        $perfTrend   = $bi->performanceTrend($tid, 8);
        $goals       = $bi->goalStats($tid);
        $achieveDist = $bi->achievementDistribution($tid, 8);
        $attByClass  = $am->getAttendanceByClass($tid, date('Y-m-01', strtotime('-3 months')), date('Y-m-d'));

        // Financial — reuse AnalyticsModel
        $revSummary     = $am->getRevenueSummary($tid);
        $monthlyColl    = $am->getMonthlyCollections($tid, 12);
        $revByType      = $am->getRevenueByType($tid);
        $topOutstanding = $am->getTopOutstanding($tid, 8);
        $semReports     = $am->getSemesterReports($tid);

        // Operational
        $enrollTrend = $bi->monthlyEnrollments($tid, 12);
        $classUtil   = $bi->classUtilization($tid);
        $teacherWork = $bi->teacherWorkload($tid);
        $events      = $bi->eventParticipation($tid);

        $money = fn ($n) => '$' . number_format((float) $n, 0);

        return view('admin/bi', [
            'title'          => 'Business Intelligence',
            'exec'           => $exec,
            'money'          => $money,
            // Academic (JSON for charts)
            'attTrendJson'   => json_encode($attTrend,   JSON_THROW_ON_ERROR),
            'perfTrendJson'  => json_encode($perfTrend,  JSON_THROW_ON_ERROR),
            'goals'          => $goals,
            'achieveJson'    => json_encode($achieveDist, JSON_THROW_ON_ERROR),
            'attByClass'     => $attByClass,
            // Financial (JSON + PHP for tables)
            'revSummary'     => $revSummary,
            'monthlyCollJson'=> json_encode($monthlyColl, JSON_THROW_ON_ERROR),
            'revByTypeJson'  => json_encode($revByType,   JSON_THROW_ON_ERROR),
            'topOutstanding' => $topOutstanding,
            'semReports'     => $semReports,
            // Operational (JSON + PHP for tables)
            'enrollJson'     => json_encode($enrollTrend, JSON_THROW_ON_ERROR),
            'classUtilJson'  => json_encode($classUtil,   JSON_THROW_ON_ERROR),
            'teacherWork'    => $teacherWork,
            'events'         => $events,
        ]);
    }
}
