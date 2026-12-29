<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NotificationModel;

/**
 * Phase 11 — Step 37 Notifications Center
 * In-app notification feed for the logged-in nato_user, plus an
 * event-reminder generator. Routed at admin/inbox (admin/notifications
 * is the legacy HR feed).
 */
class Inbox extends BaseController
{
    private NotificationModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff', 'super_admin', 'teacher', 'asst_teacher'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new NotificationModel();
    }

    public function index(): string
    {
        return view('admin/inbox/index', [
            'title'         => 'Notifications',
            'role'          => $this->role,
            'notifications' => $this->model->forUser($this->userId, 50),
            'stats'         => $this->model->getStats($this->userId),
            'canRemind'     => in_array($this->role, ['school_admin', 'staff', 'super_admin']),
        ]);
    }

    /** JSON unread count — for a topbar badge / polling. */
    public function count(): \CodeIgniter\HTTP\Response
    {
        return $this->response->setJSON(['unread' => $this->model->unreadCount($this->userId)]);
    }

    public function markRead(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->markRead($id, $this->userId);
        return redirect()->back();
    }

    public function markAllRead(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->markAllRead($this->userId);
        return redirect()->back()->with('success', 'All notifications marked read.');
    }

    public function clearRead(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->clearRead($this->userId);
        return redirect()->back()->with('success', 'Read notifications cleared.');
    }

    /**
     * Generate reminder notifications for events happening in the next 7 days,
     * fanned out to active students + teachers of the tenant.
     */
    public function eventReminders(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!in_array($this->role, ['school_admin', 'staff', 'super_admin'])) {
            return redirect()->back()->with('error', 'Not authorised.');
        }
        $db = \Config\Database::connect();

        $events = $db->table('nato_events')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('status', ['planning', 'open'])
            ->where('event_date >=', date('Y-m-d'))
            ->where('event_date <=', date('Y-m-d', strtotime('+7 days')))
            ->get()->getResultArray();

        if (!$events) {
            return redirect()->back()->with('error', 'No events in the next 7 days.');
        }

        $recipients = array_column(
            $db->table('nato_users')->select('id')
                ->where('tenant_id', $this->tenantId)
                ->whereIn('role', ['student', 'teacher', 'asst_teacher'])
                ->where('status', 'active')
                ->get()->getResultArray(),
            'id'
        );

        $total = 0;
        foreach ($events as $e) {
            $when = $e['event_date'] ? date('D, d M', strtotime($e['event_date'])) : 'soon';
            $total += $this->model->pushBulk($recipients, [
                'tenant_id' => $this->tenantId,
                'type'      => 'event',
                'title'     => 'Upcoming: ' . $e['name'],
                'body'      => 'Happening ' . $when . ($e['venue'] ? ' at ' . $e['venue'] : '') . '.',
                'link'      => 'student/dashboard',
                'icon'      => 'ri-calendar-event-line',
            ]);
        }

        return redirect()->back()->with('success', count($events) . " event(s) → {$total} reminder(s) sent.");
    }
}
