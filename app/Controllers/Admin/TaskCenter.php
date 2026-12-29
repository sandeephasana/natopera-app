<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\TaskCenterService;

class TaskCenter extends BaseController
{
    public function index()
    {
        $tenantId = (int) session()->get('tenant_id');
        $userId   = (int) session()->get('user_id');

        // Allow school admins, affiliate admins, and staff
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $service = new TaskCenterService($tenantId, $userId);

        // Filters from GET request
        $filters = [
            'priority'    => $this->request->getGet('priority'),
            'type'        => $this->request->getGet('type'),
            'teacher_id'  => $this->request->getGet('teacher_id'),
            'class_id'    => $this->request->getGet('class_id'),
            'semester_id' => $this->request->getGet('semester_id'),
            'student_id'  => $this->request->getGet('student_id'),
        ];
        
        // Remove empty filters
        $filters = array_filter($filters, fn($val) => $val !== null && $val !== '');

        // One derivation per request: dashboard() already ran all ten sources, so
        // the feed is filtered in memory rather than re-deriving (which cost a
        // second ten queries — E013.3 §"avoid duplicate SQL").
        // The top widgets stay GLOBAL metrics; only the feed narrows.
        $dashboardData = $service->dashboard();
        if (!empty($filters)) {
            $dashboardData['tasks'] = $service->filter($dashboardData['tasks'], $filters);
        }

        // We can fetch options for the filter dropdowns manually without loading heavy models
        $db = \Config\Database::connect();
        
        // Only teaching roles: a task's teacher_id comes from nato_classes.teacher_id,
        // so offering school_admin/staff here would be a filter that can never match.
        // Same role set TeacherModel::getForTenant and ReportModel::filterOptions use.
        $teachers = $db->table('nato_users')
            ->select('id, CONCAT(first_name, " ", last_name) as name')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->where('archived_at IS NULL', null, false)
            ->orderBy('first_name', 'ASC')->get()->getResultArray();

        $classes = $db->table('nato_classes')
            ->select('id, name')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('name', 'ASC')->get()->getResultArray();

        $semesters = $db->table('nato_semesters')
            ->select('id, name')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('name', 'ASC')->get()->getResultArray();
        
        $students = $db->table('nato_students')
            ->select('id, CONCAT(first_name, " ", last_name) as name')
            ->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('first_name', 'ASC')->get()->getResultArray();

        // E013.4 §3 — Saved Views on the Task Center. $filters is already the
        // exact key set SavedViewService whitelists for this module, so the bar
        // saves precisely what the filter bar applied.
        $views = new \App\Services\SavedViewService($tenantId, $userId);

        $data = array_merge([
            'title'        => 'Task Center',
            'filters'      => $filters,
            'ptViewModule' => 'tasks',
            'ptViews'      => $views->forModule('tasks'),
            'ptFilters'    => $filters,
            'teachers'  => $teachers,
            'classes'   => $classes,
            'semesters' => $semesters,
            'students'  => $students,
            'types'     => TaskCenterService::TYPES
        ], $dashboardData);

        return view('admin/task_center', $data);
    }
}
