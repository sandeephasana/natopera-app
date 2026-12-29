<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\PerformanceModel;

/** Student's own performance report card. */
class Performance extends BaseController
{
    public function card(): string
    {
        $sid = (int) session()->get('user_id');
        return view('performance/report_card', (new PerformanceModel())->card($sid) + ['backUrl' => 'student/dashboard']);
    }
}
