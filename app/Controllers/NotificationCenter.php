<?php

namespace App\Controllers;

use App\Models\NotificationModel;

/**
 * Unified notification center + bell feed for ALL principals — students
 * (student_id) and staff/teachers/admins (user_id) — backed by nato_notifications.
 * Reachable from both the student and admin shells (top-level /notify routes).
 */
class NotificationCenter extends BaseController
{
    private NotificationModel $model;
    private ?array $me;

    public function __construct()
    {
        helper('notify');
        $this->model = new NotificationModel();
        $this->me    = notify_principal();
        // V1.2.000 — the 60 s bell poll (feed) must not age the page's flash messages (see Celebrations controller).
        $keep = array_values(array_filter(['success', 'error', 'errors', 'info', 'warning', 'message', 'celebrate_public'],
            static fn ($k) => session()->has($k)));
        if ($keep) {
            session()->keepFlashdata($keep);
        }
    }

    /** Full notification center (history + unread filter + pagination). */
    public function index()
    {
        if (!$this->me) {
            return redirect()->to(base_url('login'));
        }
        $filter  = $this->request->getGet('filter') === 'unread' ? 'unread' : 'all';
        $page    = max(1, (int) $this->request->getGet('page'));
        $perPage = 25;
        $offset  = ($page - 1) * $perPage;

        $total = $this->model->countFor($this->me['col'], $this->me['id'], $filter);
        $items = $this->model->historyFor($this->me['col'], $this->me['id'], $perPage, $offset, $filter);

        return view('notifications/center', [
            'title'    => 'Notifications',
            'items'    => $items,
            'filter'   => $filter,
            'page'     => $page,
            'perPage'  => $perPage,
            'total'    => $total,
            'unread'   => $this->model->unreadFor($this->me['col'], $this->me['id']),
            'allCount' => $this->model->countFor($this->me['col'], $this->me['id'], 'all'),
        ]);
    }

    /** JSON feed for the bell dropdown + badge polling. */
    public function feed(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->me) {
            return $this->response->setStatusCode(401)->setJSON(['count' => 0, 'items' => []]);
        }
        $rows  = $this->model->feedFor($this->me['col'], $this->me['id'], 12);
        $items = [];
        foreach ($rows as $r) {
            [$icon, $color] = notify_type_meta($r['type'] ?? 'general');
            $items[] = [
                'id'      => (int) $r['id'],
                'title'   => $r['title'],
                'body'    => $r['body'],
                'link'    => $r['link'] ? notify_link($r['link']) : '',
                'icon'    => $icon,
                'color'   => $color,
                'unread'  => (int) $r['is_read'] === 0,
                'ago'     => notify_time_ago($r['created_at']),
            ];
        }
        return $this->response->setJSON([
            'count' => $this->model->unreadFor($this->me['col'], $this->me['id']),
            'items' => $items,
        ]);
    }

    /** Mark one read, then redirect to its link (bell item click). */
    public function open(int $id)
    {
        if (!$this->me) {
            return redirect()->to(base_url('login'));
        }
        $row = $this->model->where('id', $id)->where($this->me['col'], $this->me['id'])->first();
        $this->model->markReadFor($this->me['col'], $this->me['id'], $id);
        // V1.2.000 — opening a celebratable notification (registration received, enrollment, payment
        // approved/received, event) plays its celebration once on the landing page (dedupe per notification).
        if ($row) {
            (new \App\Services\CelebrationService())->celebrateOnOpen($row, $this->me);
        }
        return redirect()->to(notify_link($row['link'] ?? null));
    }

    public function read(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($this->me) {
            $this->model->markReadFor($this->me['col'], $this->me['id'], $id);
        }
        return $this->response->setJSON(['ok' => (bool) $this->me]);
    }

    public function readAll(): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($this->me) {
            $this->model->markAllReadFor($this->me['col'], $this->me['id']);
        }
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => (bool) $this->me]);
        }
        return redirect()->back();
    }

    public function clearRead(): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($this->me) {
            $this->model->clearReadFor($this->me['col'], $this->me['id']);
        }
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => (bool) $this->me]);
        }
        return redirect()->back();
    }
}
