<?php

namespace App\Controllers;

use App\Services\CelebrationService;

/**
 * Celebrations — V1.2.000 Smart Celebrations & Real-Time Action Alerts.
 *
 * Two JSON endpoints for the browser-side manager (assets/js/celebrate.js),
 * reachable by every signed-in principal — staff/teachers/admins (user_id),
 * students (student_id) and parents (parent_account_id) — strictly scoped to
 * that principal's own rows. Nothing here creates celebrations; only
 * App\Services\CelebrationService does, and only after a business operation
 * has succeeded.
 *
 *   GET  celebrate/pending?after=<notifId>  → { celebrations, alerts, unread, max_id }
 *   POST celebrate/ack   ids[]              → { ok, acked }
 */
class Celebrations extends BaseController
{
    private ?array $me;
    private CelebrationService $svc;

    public function __construct()
    {
        helper('notify');
        $this->me  = CelebrationService::principal();
        $this->svc = new CelebrationService();
        // Background polls must be flash-neutral: CI4 ages flashdata on EVERY request, so a poll that lands
        // between an action's redirect and its landing page would silently eat "Payment approved…" messages
        // (seen as a race in the readiness audit). Re-mark whatever flash exists so the next real page gets it.
        $keep = array_values(array_filter(['success', 'error', 'errors', 'info', 'warning', 'message', 'celebrate_public'],
            static fn ($k) => session()->has($k)));
        if ($keep) {
            session()->keepFlashdata($keep);
        }
    }

    /**
     * Poll: celebrations not yet shown anywhere + real-time alerts = unread
     * nato_notifications newer than the id the client last saw.
     */
    public function pending(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->me) {
            return $this->response->setStatusCode(401)->setJSON(['celebrations' => [], 'alerts' => [], 'unread' => 0, 'max_id' => 0]);
        }
        // `after` absent = first contact from this browser → return max_id only (history is never
        // replayed as alerts). `after=0` is a VALID initialised state for a principal with no history yet.
        $afterRaw = $this->request->getGet('after');
        $after    = $afterRaw === null ? null : max(0, (int) $afterRaw);

        try {
            $celebrations = $this->svc->pendingFor($this->me, 6, true);
        } catch (\Throwable $e) {
            log_message('error', 'Celebrations::pending: ' . $e->getMessage());
            $celebrations = [];
        }

        [$alerts, $unread, $maxId] = $this->alerts($after);

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON(['celebrations' => $celebrations, 'alerts' => $alerts, 'unread' => $unread, 'max_id' => $maxId]);
    }

    /** Mark the given celebrations as shown-and-acknowledged (owner only). */
    public function ack(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->me) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false]);
        }
        $ids = $this->request->getPost('ids');
        if ($ids === null) {
            $json = $this->request->getJSON(true);
            $ids  = $json['ids'] ?? [];
        }
        $n = $this->svc->acknowledge($this->me, (array) $ids);
        return $this->response->setJSON(['ok' => true, 'acked' => $n]);
    }

    /**
     * Unread notifications newer than $after for this principal (parents: the
     * union of their children's rows, exactly like Parents\Notifications).
     * @return array{0:array,1:int,2:int} [alerts, unread, max_id]
     */
    private function alerts(?int $after): array
    {
        $db = \Config\Database::connect();
        $b  = $db->table('nato_notifications');

        if ($this->me['kind'] === 'parent') {
            $kids = (new \App\Models\ParentModel())->childIds((string) session()->get('parent_email'), $this->me['tenant']);
            if (!$kids) return [[], 0, 0];
            $scope = static function ($q) use ($kids) { return $q->whereIn('student_id', $kids); };
        } else {
            $col = $this->me['col'];
            $id  = $this->me['id'];
            $scope = static function ($q) use ($col, $id) { return $q->where($col, $id); };
        }

        $maxRow = $scope($db->table('nato_notifications')->selectMax('id', 'm'))->get()->getRowArray();
        $maxId  = (int) ($maxRow['m'] ?? 0);
        $unread = $scope($db->table('nato_notifications'))->where('is_read', 0)->countAllResults();

        $alerts = [];
        if ($after !== null && $maxId > $after) {
            $rows = $scope($db->table('nato_notifications'))
                ->where('id >', $after)->where('is_read', 0)
                ->orderBy('id', 'DESC')->limit(5)->get()->getResultArray();
            foreach (array_reverse($rows) as $r) {
                // Same moment already on screen as a celebration (delivered in this very poll or
                // earlier)? Don't pop the same message a second time as an alert toast. The
                // notification itself stays unread in the bell.
                $spec = \App\Services\CelebrationService::classifyNotification($r);
                if ($spec !== null && $this->svc->alreadyCelebrated($r, $this->me, $spec['kind'])) {
                    continue;
                }
                [$icon, $color, $label] = notify_type_meta((string) ($r['type'] ?? 'general'));
                $alerts[] = [
                    'id'       => (int) $r['id'],
                    'title'    => (string) $r['title'],
                    'body'     => (string) ($r['body'] ?? ''),
                    'icon'     => $icon,
                    'color'    => $color,
                    'label'    => $label,
                    // success | info | warning | action_required — derived, no schema change (notify_helper).
                    'category' => notify_category((string) ($r['type'] ?? 'general'), $r['icon'] ?? null, (string) $r['title']),
                    'ago'      => notify_time_ago($r['created_at']),
                ];
            }
        }
        return [$alerts, $unread, $maxId];
    }
}
