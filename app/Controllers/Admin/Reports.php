<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Report;

use App\Models\Employee;

class Reports extends BaseController
{
    private $reportModel;
    private $employeeModel;

    public function __construct()
    {
        $this->reportModel = new Report();
        $this->employeeModel = new Employee();
    }

    public function index()
    {
        if (!has_permission('reports_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $selectedDate = $this->request->getGet('date');
        $selectedMonth = $this->request->getGet('month');
        $selectedEmployee = $this->request->getGet('employee_id');

        // Default to current date if nothing selected only if NOT viewing monthly
        if (!$selectedDate && !$selectedMonth) {
            $selectedDate = date('Y-m-d');
        }

        $filters = [];
        if ($selectedDate) {
            $filters['date'] = $selectedDate;
        }
        if ($selectedMonth) {
            $filters['month'] = $selectedMonth;
            // Clear specific date if month filter is active to avoid conflict in view logic
             $filters['date'] = null; 
             $selectedDate = null;
        }
        if ($selectedEmployee) {
            $filters['employee_id'] = $selectedEmployee;
        }

        $projectModel = new \App\Models\Project();
        
        $data = [
            'reports' => $this->reportModel->getAllReports($filters),
            'employees' => $this->employeeModel->getAllEmployees('active'),
            'projects' => $projectModel->getAllProjects(),
            'selectedDate' => $selectedDate,
            'selectedMonth' => $selectedMonth,
            'selectedEmployee' => $selectedEmployee
        ];
        
        // Only fetch missing reports if looking at a specific single date
        if ($selectedDate) {
             $data['missingReports'] = $this->reportModel->getMissingReports($selectedDate);
        } else {
             $data['missingReports'] = [];
        }

        // Grouping Logic
        $rawReports = $this->reportModel->getAllReports($filters);
        $groupedReports = [];

        foreach ($rawReports as $report) {
            $date = $report['report_date'];
            $empId = $report['employee_id'];

            if (!isset($groupedReports[$date])) {
                $groupedReports[$date] = [];
            }
            if (!isset($groupedReports[$date][$empId])) {
                $groupedReports[$date][$empId] = [
                    'empName' => $report['first_name'] . ' ' . $report['last_name'],
                    'first_name' => $report['first_name'],
                    'last_name' => $report['last_name'],
                    'empEmail' => $report['empEmail'],
                    'totalHours' => 0,
                    'tasks' => []
                ];
            }

            $groupedReports[$date][$empId]['tasks'][] = [
                'project_name' => $report['project_name'],
                'hours_worked' => $report['hours_worked'],
                'task_description' => $report['task_description'],
                'work_type' => $report['work_type'] ?? 'Other',
                'submitted_at' => $report['submitted_at']
            ];
            $groupedReports[$date][$empId]['totalHours'] += $report['hours_worked'];
        }
        
        $data['groupedReports'] = $groupedReports;

        return view('admin/reports', $data);
    }
    public function calendar()
    {
        if (!has_permission('calendar_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $selectedMonth = $this->request->getGet('month') ?? date('Y-m');
        $selectedEmployee = $this->request->getGet('employee_id');

        $year = date('Y', strtotime($selectedMonth));
        $month = date('m', strtotime($selectedMonth));
        $daysInMonth = (int)date('t', mktime(0, 0, 0, $month, 1, $year));

        // Fetch Holidays for this month
        $holidayModel = new \App\Models\Holiday();
        $holidays = $holidayModel->getHolidays($month, $year);
        $holidayMap = [];
        foreach ($holidays as $h) {
            $holidayMap[$h['holiday_date']] = $h['title'];
        }

        // Determine Weekly Holidays (Default Sat/Sun or Team specific)
        $weeklyOffs = [6, 7]; // Default
        if ($selectedEmployee) {
            $weeklyOffs = $this->employeeModel->getTeamHolidays($selectedEmployee);
        }

        // Fetch Reports for this month
        $filters = ['month' => $selectedMonth];
        if ($selectedEmployee) {
            $filters['employee_id'] = $selectedEmployee;
        }
        $reports = $this->reportModel->getAllReports($filters);
        
        // Group reports by date
        $reportMap = [];
        foreach ($reports as $r) {
            $date = $r['report_date'];
            if (!isset($reportMap[$date])) {
                $reportMap[$date] = [];
            }
            $reportMap[$date][] = $r;
        }

        // Fetch Attendance for this month
        $attendanceModel = new \App\Models\Attendance();
        $attendanceRecords = $attendanceModel->getMonthlyReport($month, $year, $selectedEmployee);
        $attendanceMap = [];
        foreach ($attendanceRecords as $att) {
            $attendanceMap[$att['attendance_date']] = $att;
        }

        // Fetch Approved Leaves
        $leaveModel = new \App\Models\Leave();
        $approvedLeaves = $leaveModel->getApprovedLeaves($month, $year, $selectedEmployee);
        $leaveMap = [];
        
        foreach ($approvedLeaves as $leave) {
            // Expand range to dates
            $start = new \DateTime($leave['from_date']);
            $end = new \DateTime($leave['to_date']);
            $end->modify('+1 day');
            
            $period = new \DatePeriod($start, new \DateInterval('P1D'), $end);
            foreach ($period as $dt) {
                $d = $dt->format('Y-m-d');
                $leaveMap[$d] = [
                    'type'       => $leave['leave_type'],
                    'is_half_day'=> !empty($leave['is_half_day']),
                    'session'    => $leave['half_day_session'] ?? null,
                ];
            }
        }

        // Fetch Approved WFH
        $wfhModel = new \App\Models\WfhRequest();
        $approvedWfh = $wfhModel->getApprovedWfh($month, $year, $selectedEmployee);
        $wfhMap = [];
        foreach ($approvedWfh as $w) {
            $start = new \DateTime($w['from_date']);
            $end = new \DateTime($w['to_date']);
            $end->modify('+1 day');
            $period = new \DatePeriod($start, new \DateInterval('P1D'), $end);
            foreach ($period as $dt) {
                $d = $dt->format('Y-m-d');
                $wfhMap[$d] = true;
            }
        }

        // ── Summary Stats (employee-scoped) ────────────────────────────
        $totalWorkingDays = 0;
        $totalReports     = 0;
        $missingDetect    = 0;

        // Summary counters (only meaningful when employee is selected)
        $totalWorkingHours = 0.0;   // sum of hours_worked from submitted daily reports
        $lateLoginCount    = 0;     // days marked Late in attendance (is_late = 1)
        $totalLeaveDays    = 0.0;   // approved leave days within this month (0.5 for half-day)
        $overtimeHours     = 0.0;   // sum of approved overtime hours

        if ($selectedEmployee) {
            $monthStart = "$year-$month-01";
            $monthEnd   = date('Y-m-t', strtotime($monthStart));

            // ── Total hours: sum hours_worked from all submitted reports ──
            foreach ($reports as $r) {
                $totalWorkingHours += (float)($r['hours_worked'] ?? 0);
            }

            // ── Leave days within this month ──
            foreach ($leaveMap as $ld => $lt) {
                if ($ld >= $monthStart && $ld <= $monthEnd) {
                    $totalLeaveDays += (!empty($lt['is_half_day']) ? 0.5 : 1);
                }
            }

            // ── Late login count from attendance records ──
            foreach ($attendanceRecords as $att) {
                if (!empty($att['is_late']) && (int)$att['is_late'] === 1) {
                    $lateLoginCount++;
                }
            }

            // ── Approved Overtime hours ──
            $overtimeModel = new \App\Models\Overtime();
            $otRecords = $overtimeModel->getAllRequests([
                'employee_id' => $selectedEmployee,
                'month'       => $selectedMonth,
                'status'      => 'approved'
            ]);
            foreach ($otRecords as $ot) {
                $overtimeHours += (float)($ot['ot_hours'] ?? 0);
            }
        }

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%s-%02d-%02d', $year, $month, $day);
            $dayOfWeek = date('N', strtotime($date)); // 1 (Mon) to 7 (Sun)
            $isWeekend = in_array($dayOfWeek, $weeklyOffs);
            $isHoliday = isset($holidayMap[$date]);
            
            $status = 'working';
            if ($isWeekend) $status = 'weekend';
            if ($isHoliday) $status = 'holiday';
            
            // Check Leave
            $isLeave       = isset($leaveMap[$date]);
            $leaveInfo     = $isLeave ? $leaveMap[$date] : null;
            $leaveType     = $leaveInfo['type']        ?? null;
            $isHalfDay     = !empty($leaveInfo['is_half_day']);
            $halfDaySession= $leaveInfo['session']     ?? null;

            // Check WFH
            $isWfh = isset($wfhMap[$date]);

            // Check Reports (Work Log)
            $dayReports = $reportMap[$date] ?? [];
            $hasReport = !empty($dayReports);
            
            // Check Attendance (Login)
            $dayAttendance = $attendanceMap[$date] ?? null;

            // Stats Logic
            $isMissing = false; 

            if ($selectedEmployee) {
                if ($hasReport) {
                    $totalReports++; 
                } else {
                    $isWorkingDay = ($status == 'working');
                    
                    if ($isLeave) {
                        $isWorkingDay = false;
                    }

                    if ($date == date('Y-m-d')) {
                         if (time() < strtotime(date('Y-m-d') . ' 19:00:00')) {
                             $isWorkingDay = false;
                         }
                    }
                    
                    if ($isWorkingDay && strtotime($date) <= time()) {
                        $missingDetect++;
                        $isMissing = true;
                    }
                }
            }
            
            if ($status == 'working' && strtotime($date) <= time()) {
                 if (!$isLeave) {
                     $totalWorkingDays++;
                 }
            }

            $calendar[$day] = [
                'date'          => $date,
                'day'           => $day,
                'dayName'       => date('D', strtotime($date)),
                'status'        => $status,
                'holidayTitle'  => $holidayMap[$date] ?? null,
                'reports'       => $dayReports,
                'hasReport'     => $hasReport,
                'attendance'    => $dayAttendance,
                'isLeave'       => $isLeave,
                'leaveType'     => $leaveType,
                'isHalfDay'     => $isHalfDay,
                'halfDaySession'=> $halfDaySession,
                'isWfh'         => $isWfh,
                'isMissing'     => $isMissing
            ];
        }

        $data = [
            'calendar'         => $calendar,
            'reports'          => $reports,          // needed for project-wise breakdown
            'employees'        => $this->employeeModel->getAllEmployees('active'),
            'selectedMonth'    => $selectedMonth,
            'selectedEmployee' => $selectedEmployee,
            'stats' => [
                'totalWorkingDays'  => $totalWorkingDays,
                'submitted'         => $totalReports,
                'missing'           => $missingDetect,
                'totalWorkingHours' => round($totalWorkingHours, 1),
                'lateLogins'        => $lateLoginCount,
                'totalLeaveDays'    => $totalLeaveDays,
                'overtimeHours'     => round($overtimeHours, 1),
            ]
        ];

        return view('admin/reports_calendar', $data);
    }
    public function store()
    {
        if (!has_permission('reports_add')) {
            return redirect()->to('admin/reports')->with('error', 'Access Denied');
        }
        $employeeId = $this->request->getPost('employee_id');
        $projectId = $this->request->getPost('project_id');
        $taskDescription = $this->request->getPost('task_description');
        $hoursWorked = $this->request->getPost('hours');
        $reportDate = $this->request->getPost('report_date');
        $workType = $this->request->getPost('work_type') ?? 'Other';
        
        // Validation: Check if report already exists
        if ($this->reportModel->checkReportExistsForDate($employeeId, $reportDate)) {
             return redirect()->back()->with('error', 'A report for this employee on this date already exists.');
        }

        if ($this->reportModel->submit($employeeId, $projectId, $taskDescription, $hoursWorked, $reportDate, $workType, 'admin')) {
             return redirect()->back()->with('success', 'Report added successfully.');
        } else {
             return redirect()->back()->with('error', 'Failed to add report.');
        }
    }
}
