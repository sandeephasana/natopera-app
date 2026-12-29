<?php

if (!function_exists('has_permission')) {
    function has_permission($permission) {
        $session = session();
        
        // Ensure user is logged in
        if (!$session->get('isLoggedIn')) {
            return false;
        }

        $role = $session->get('user_role');

        // Super Admin has full access
        if ($role === 'Super Admin' || $role === 'super_admin') {
            return true;
        }

        // Check against permissions array in session
        $permissions = $session->get('permissions');
        if (empty($permissions) || !is_array($permissions)) {
            return false;
        }

        // 1. Direct Match
        if (in_array($permission, $permissions)) {
            return true;
        }

        // 2. Full Access Logic
        // Determine module from permission string
        $module = null;
        if (strpos($permission, 'employees_') === 0) $module = 'employees_fullaccess';
        elseif (strpos($permission, 'projects_') === 0) $module = 'projects_fullaccess';
        elseif (strpos($permission, 'teams_') === 0) $module = 'teams_fullaccess';
        elseif (strpos($permission, 'leave_') === 0) $module = 'leave_fullaccess';
        elseif (strpos($permission, 'reports_') === 0) $module = 'reports_fullaccess';
        elseif (strpos($permission, 'payslips_') === 0) $module = 'payslips_fullaccess';
        elseif (strpos($permission, 'holidays_') === 0) $module = 'holidays_fullaccess';
        elseif (strpos($permission, 'late_login_') === 0) $module = 'late_login_fullaccess';
        elseif (strpos($permission, 'calendar_') === 0) $module = 'calendar_fullaccess';
        elseif (strpos($permission, 'tasks_') === 0) $module = 'tasks_fullaccess';
        elseif (strpos($permission, 'kanban_') === 0) $module = 'kanban_fullaccess';
        elseif (strpos($permission, 'overtime_') === 0) $module = 'overtime_fullaccess';
        elseif (strpos($permission, 'system_users_') === 0) $module = 'system_users_fullaccess';

        if ($module && in_array($module, $permissions)) {
            return true;
        }

        return false;
    }
}
