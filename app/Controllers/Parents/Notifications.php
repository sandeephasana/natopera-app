<?php

namespace App\Controllers\Parents;

use App\Models\NotificationModel;

/**
 * Parent notification inbox = the union of all their children's notifications
 * (nato_notifications keyed by student_id). Parents also receive these by email
 * (BCC) at the source; this is the in-app view.
 */
class Notifications extends BaseParent
{
    public function index(): string
    {
        return view('parent/notifications', [
            'title'  => 'Notifications',
            'items'  => $this->pm->notifications($this->pEmail, $this->pTenant, 60),
            'unread' => $this->pm->unreadCount($this->pEmail, $this->pTenant),
        ]);
    }

    /** Mark one read (only if it belongs to one of this parent's children) → deep-link to target. */
    public function read(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $kids = $this->pm->childIds($this->pEmail, $this->pTenant);
        $row  = (new NotificationModel())->where('id', $id)->first();
        if ($row && in_array((int) $row['student_id'], $kids, true)) {
            \Config\Database::connect()->table('nato_notifications')
                ->where('id', $id)->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
            // V1.2.000 — a celebratable notification plays its celebration once on the parent's landing page.
            if ($p = \App\Services\CelebrationService::principal()) {
                (new \App\Services\CelebrationService())->celebrateOnOpen($row, $p);
            }

            if (!empty($row['link'])) {
                $link = $row['link'];
                // Links are stored relative to base_url, but rows written before
                // E011.1 stored an absolute URL — compare on the path either way.
                $path = ltrim((string) preg_replace('~^https?://[^/]+~i', '', $link), '/');
                // Direct parent/ links are already correct (e.g. message notifications)
                if (str_starts_with($path, 'parent/')) {
                    return redirect()->to(base_url($path));
                }
                // Map by notification type for non-parent links
                $type = $row['type'] ?? '';
                if ($type === 'message' || str_contains($link, '/messages/')) {
                    // Extract conversation ID if present
                    if (preg_match('/messages\/view\/(\d+)/', $link, $m)) {
                        return redirect()->to(base_url('parent/messages/view/'.$m[1]));
                    }
                    return redirect()->to(base_url('parent/messages'));
                }
                if (in_array($type, ['payment', 'invoice', 'overdue'], true)
                    || str_contains($link, 'pay') || str_contains($link, 'fee')) {
                    return redirect()->to(base_url('parent/fees'));
                }
                if ($type === 'attendance' || str_contains($link, 'attendance')) {
                    return redirect()->to(base_url('parent/child#attendance'));
                }
                if ($type === 'event' || str_contains($link, 'event')) {
                    return redirect()->to(base_url('parent/child#events'));
                }
                if ($type === 'product' || str_contains($link, 'product')) {
                    return redirect()->to(base_url('parent/child#products'));
                }
                // Default: child 360 profile
                return redirect()->to(base_url('parent/child'));
            }
        }
        return redirect()->to(base_url('parent/notifications'));
    }

    public function readAll(): \CodeIgniter\HTTP\RedirectResponse
    {
        $kids = $this->pm->childIds($this->pEmail, $this->pTenant);
        if ($kids) {
            \Config\Database::connect()->table('nato_notifications')
                ->whereIn('student_id', $kids)->where('is_read', 0)
                ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
        }
        return redirect()->to(base_url('parent/notifications'));
    }
}
