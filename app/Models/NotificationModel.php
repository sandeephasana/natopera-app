<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * NotificationModel — Phase 11 Step 37 (nato_notifications)
 * In-app notifications for nato_users across all roles.
 */
class NotificationModel extends Model
{
    protected $table         = 'nato_notifications';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'user_id', 'student_id', 'type', 'title', 'body', 'link', 'icon', 'is_read', 'read_at', 'created_at',
    ];

    // ── Principal-aware API ───────────────────────────────────────────────
    // A "principal" is either a staff/teacher user (column 'user_id') or a
    // student (column 'student_id'). nato_notifications is polymorphic, so the
    // bell + notification center work for BOTH audiences off the same table.

    /** Recent notifications for a principal (unread first). */
    public function feedFor(string $col, int $id, int $limit = 12): array
    {
        return $this->db->table('nato_notifications')
            ->where($col, $id)
            ->orderBy('is_read', 'ASC')->orderBy('created_at', 'DESC')
            ->limit($limit)->get()->getResultArray();
    }

    /** Paged history for the notification center; $filter = 'all' | 'unread'. */
    public function historyFor(string $col, int $id, int $limit = 25, int $offset = 0, string $filter = 'all'): array
    {
        $b = $this->db->table('nato_notifications')->where($col, $id);
        if ($filter === 'unread') $b->where('is_read', 0);
        return $b->orderBy('created_at', 'DESC')->limit($limit, $offset)->get()->getResultArray();
    }

    public function countFor(string $col, int $id, string $filter = 'all'): int
    {
        $b = $this->db->table('nato_notifications')->where($col, $id);
        if ($filter === 'unread') $b->where('is_read', 0);
        return $b->countAllResults();
    }

    public function unreadFor(string $col, int $id): int
    {
        return $this->db->table('nato_notifications')->where($col, $id)->where('is_read', 0)->countAllResults();
    }

    public function markReadFor(string $col, int $id, int $notifId): void
    {
        $this->db->table('nato_notifications')->where('id', $notifId)->where($col, $id)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    public function markAllReadFor(string $col, int $id): void
    {
        $this->db->table('nato_notifications')->where($col, $id)->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    public function clearReadFor(string $col, int $id): void
    {
        $this->db->table('nato_notifications')->where($col, $id)->where('is_read', 1)->delete();
    }

    /** Create one notification. */
    public function push(array $data): int
    {
        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        $this->db->table('nato_notifications')->insert($data);
        return (int) $this->db->insertID();
    }

    /** Create the same notification for many users (single multi-row insert). */
    public function pushBulk(array $userIds, array $base): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (!$userIds) return 0;

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($userIds as $uid) {
            $rows[] = [
                'tenant_id'  => (int) $base['tenant_id'],
                'user_id'    => $uid,
                'type'       => $base['type']  ?? 'general',
                'title'      => $base['title'],
                'body'       => $base['body']  ?? null,
                'link'       => $base['link']  ?? null,
                'icon'       => $base['icon']  ?? null,
                'is_read'    => 0,
                'created_at' => $now,
            ];
        }
        $this->db->table('nato_notifications')->insertBatch($rows);
        return count($rows);
    }

    /** Same as pushBulk but writes student_id instead of user_id. */
    public function pushBulkStudents(array $studentIds, array $base): int
    {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$studentIds) return 0;

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($studentIds as $sid) {
            $rows[] = [
                'tenant_id'  => (int) $base['tenant_id'],
                'student_id' => $sid,
                'type'       => $base['type']  ?? 'general',
                'title'      => $base['title'],
                'body'       => $base['body']  ?? null,
                'link'       => $base['link']  ?? null,
                'icon'       => $base['icon']  ?? null,
                'is_read'    => 0,
                'created_at' => $now,
            ];
        }
        $this->db->table('nato_notifications')->insertBatch($rows);
        return count($rows);
    }

    public function forUser(int $userId, int $limit = 30): array
    {
        return $this->db->table('nato_notifications')
            ->where('user_id', $userId)
            ->orderBy('is_read', 'ASC')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function unreadCount(int $userId): int
    {
        return $this->db->table('nato_notifications')
            ->where('user_id', $userId)->where('is_read', 0)->countAllResults();
    }

    public function markRead(int $id, int $userId): void
    {
        $this->db->table('nato_notifications')
            ->where('id', $id)->where('user_id', $userId)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    public function markAllRead(int $userId): void
    {
        $this->db->table('nato_notifications')
            ->where('user_id', $userId)->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
    }

    public function clearRead(int $userId): void
    {
        $this->db->table('nato_notifications')
            ->where('user_id', $userId)->where('is_read', 1)->delete();
    }

    public function getStats(int $userId): array
    {
        return [
            'total'  => $this->db->table('nato_notifications')->where('user_id', $userId)->countAllResults(),
            'unread' => $this->unreadCount($userId),
        ];
    }
}
