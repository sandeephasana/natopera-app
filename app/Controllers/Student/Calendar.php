<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Libraries\CalendarView;
use App\Models\StudentModel;

/** Student calendar workspace — "My Class Schedule" (only the student's enrolled classes). */
class Calendar extends BaseController
{
    public function index(): string
    {
        if (session()->get('user_role') !== 'student') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $studentId = (int) session()->get('user_id');   // = nato_students.id
        $tenantId  = (int) session()->get('tenant_id');

        return view('admin/calendar/index', CalendarView::build([
            'types' => [
                'class'          => ['label' => 'My Classes',     'color' => '#3b82f6'],
                'event'          => ['label' => 'School Events',  'color' => '#0ea5e9'],
                'rangapravesham' => ['label' => 'Rangapravesham', 'color' => '#64748b'],
            ],
            'calBase'   => 'student/calendar',
            'title'     => 'My Class Schedule',
            'mode'      => 'student',
            'locations' => [],
            'canCreate' => false,
            'eventProvider' => function ($from, $to, $locId) use ($studentId, $tenantId) {
                $rows = (new StudentModel())->getEnrolledClasses($studentId); // class_name/schedule_day/start_time/end_time/location_name
                return array_merge(
                    CalendarView::expandClasses($rows, 'class', $from, $to),
                    CalendarView::fetchEvents($tenantId, $from, $to)
                );
            },
        ]));
    }
}
