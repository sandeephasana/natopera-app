<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;
use App\Libraries\CalendarView;

/** Teacher calendar workspace — "Teaching Schedule" (only classes this teacher runs). */
class Calendar extends BaseController
{
    public function index(): string
    {
        if (!in_array(session()->get('user_role'), ['teacher', 'asst_teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $teacherId = (int) session()->get('user_id');
        $tenantId  = (int) session()->get('tenant_id');

        return view('admin/calendar/index', CalendarView::build([
            'types' => [
                'class'          => ['label' => 'My Classes',     'color' => '#3b82f6'],
                'event'          => ['label' => 'School Events',  'color' => '#0ea5e9'],
                'rangapravesham' => ['label' => 'Rangapravesham', 'color' => '#64748b'],
            ],
            'calBase'   => 'teacher/calendar',
            'title'     => 'Teaching Schedule',
            'mode'      => 'teacher',
            'locations' => [],
            'canCreate' => false,
            'eventProvider' => function ($from, $to, $locId) use ($teacherId, $tenantId) {
                $rows = \Config\Database::connect()->table('nato_classes c')
                    ->select('c.name, c.schedule_day, c.start_time, c.end_time, c.start_date, c.end_date, c.status, l.name AS location_name,
                              (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS enrolled')
                    ->join('nato_locations l', 'l.id = c.location_id', 'left')
                    ->where(\App\Services\ClassTeacherService::teachesSql((int) $teacherId), null, false)->where('c.status', 'active')   // V5.7.000
                    ->get()->getResultArray();
                return array_merge(
                    CalendarView::expandClasses($rows, 'class', $from, $to),
                    CalendarView::fetchEvents($tenantId, $from, $to)
                );
            },
        ]));
    }
}
