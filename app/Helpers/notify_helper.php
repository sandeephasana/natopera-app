<?php

/**
 * notify_helper — shared resolvers for the two-way notification system.
 * Keeps the bell (partials/nav/topbar), the notification center controller and
 * the dashboard widgets reading nato_notifications the same way for both
 * audiences: students (student_id) and staff/teachers/admins (user_id).
 */

if (!function_exists('notify_principal')) {
    /**
     * The current logged-in principal for notification scoping.
     * @return array{col:string,id:int,tenant:int,isStudent:bool,role:?string}|null
     */
    function notify_principal(): ?array
    {
        $id = (int) session()->get('user_id');
        if (!$id) {
            return null;
        }
        $role      = session()->get('user_role');
        $isStudent = $role === 'student';

        return [
            'col'       => $isStudent ? 'student_id' : 'user_id',
            'id'        => $id,
            'tenant'    => (int) session()->get('tenant_id'),
            'isStudent' => $isStudent,
            'role'      => $role,
        ];
    }
}

if (!function_exists('notify_link')) {
    /**
     * Resolve a stored nato_notifications.link to an openable URL.
     *
     * Links are stored relative to base_url (see Libraries/Notifier), but rows
     * written before E011.1 stored an absolute URL. Feeding one of those back
     * through base_url() yields a doubled host, so pass absolutes through.
     *
     * @param string|null $link  Stored link value.
     * @param string      $fallback Relative destination when link is empty.
     */
    function notify_link(?string $link, string $fallback = 'notify'): string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return base_url($fallback);
        }
        if (preg_match('~^https?://~i', $link)) {
            return $link;
        }
        return base_url($link);
    }
}

if (!function_exists('notify_type_meta')) {
    /** Icon + accent colour + friendly label for a notification type. */
    function notify_type_meta(string $type): array
    {
        return match ($type) {
            'payment'              => ['ri-secure-payment-line', '#16a34a', 'Payment'],
            'product'              => ['ri-shopping-bag-3-line', '#0ea5e9', 'Product'],
            'event'                => ['ri-mic-2-line', '#475569', 'Event'],
            'enrollment', 'class'  => ['ri-graduation-cap-line', '#0284c7', 'Class'],
            'attendance'           => ['ri-calendar-check-line', '#059669', 'Attendance'],
            'schedule'             => ['ri-calendar-event-line', '#d97706', 'Schedule'],
            'invoice'              => ['ri-bill-line', '#ef4444', 'Invoice'],
            'reminder'             => ['ri-mail-send-line', '#f59e0b', 'Reminder'],
            'request'              => ['ri-inbox-archive-line', '#3b82f6', 'Request'],
            'activity'             => ['ri-pulse-line', '#0ea5e9', 'Activity'],
            'announcement'         => ['ri-megaphone-line', '#d97706', 'Announcement'],
            default                => ['ri-notification-3-line', '#0369a1', 'Notification'],
        };
    }
}

if (!function_exists('notify_category')) {
    /**
     * V1.2.000 — smart-alert category derived from what a row already carries
     * (type + icon + title), so no schema change is needed on nato_notifications.
     * Returns one of: success | info | warning | action_required.
     */
    function notify_category(string $type, ?string $icon = null, string $title = ''): string
    {
        $icon = (string) $icon;
        $t    = mb_strtolower($title);
        if (in_array($icon, ['ri-time-line', 'ri-question-line', 'ri-inbox-archive-line', 'ri-user-add-line'], true)
            || preg_match('~\b(required|awaiting|needed|approval needed|needs|pending verification|verification)\b~', $t)) {
            return 'action_required';
        }
        if ($type === 'reminder'
            || in_array($icon, ['ri-alarm-warning-line', 'ri-close-circle-line', 'ri-error-warning-line', 'ri-alert-line'], true)
            || preg_match('~\b(rejected|overdue|cancelled|canceled|declined|failed|expired|disputed|reminder)\b~', $t)) {
            return 'warning';
        }
        if (in_array($icon, ['ri-checkbox-circle-line', 'ri-money-dollar-circle-line', 'ri-secure-payment-line', 'ri-trophy-line',
                             'ri-medal-line', 'ri-user-follow-line', 'ri-vip-crown-line', 'ri-check-line', 'ri-graduation-cap-line'], true)
            || preg_match('~\b(approved|received|confirmed|paid|earned|success|enrolled|welcome|activated)\b~', $t)) {
            return 'success';
        }
        return 'info';
    }
}

if (!function_exists('notify_time_ago')) {
    /** Compact relative time for notification rows. */
    function notify_time_ago(?string $dt): string
    {
        if (!$dt) {
            return '';
        }
        $ts   = strtotime($dt);
        $diff = time() - $ts;
        if ($diff < 60)     return 'just now';
        if ($diff < 3600)   return floor($diff / 60) . 'm ago';
        if ($diff < 86400)  return floor($diff / 3600) . 'h ago';
        if ($diff < 604800) return floor($diff / 86400) . 'd ago';
        return date('d M', $ts);
    }
}
