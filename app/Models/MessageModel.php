<?php

namespace App\Models;

use CodeIgniter\Model;

class MessageModel extends Model
{
    protected $table         = 'nato_messages';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'conversation_id', 'parent_message_id',
        'sender_id', 'sender_type', 'sender_student_id',
        'receiver_id', 'receiver_type', 'receiver_student_id',
        'message', 'message_type',
        'is_edited', 'edited_at',
        'is_deleted_sender', 'is_deleted_all', 'deleted_at',
        'is_starred', 'is_pinned',
        'is_read', 'read_at',
        'created_at',
    ];

    // ── Fetch messages for a conversation ────────────────────────────────────

    public function forConversation(
        int    $conversationId,
        int    $viewerId,
        string $viewerType,
        int    $limit  = 50,
        ?int   $before = null  // message id — for pagination
    ): array {
        $sql = "
            SELECT m.*,
                   COALESCE(u.first_name, s.first_name, SUBSTRING_INDEX(pa.name, ' ', 1)) AS sender_first_name,
                   COALESCE(u.last_name,  s.last_name,  IF(LOCATE(' ', pa.name) > 0, SUBSTRING(pa.name, LOCATE(' ', pa.name) + 1), NULL))  AS sender_last_name,
                   COALESCE(u.role,       'student',     'parent')     AS sender_role
            FROM nato_messages m
            LEFT JOIN nato_users           u  ON u.id  = m.sender_id AND m.sender_type = 'user'
            LEFT JOIN nato_students        s  ON s.id  = m.sender_id AND m.sender_type = 'student'
            LEFT JOIN nato_parent_accounts pa ON pa.id = m.sender_id AND m.sender_type = 'parent'
            WHERE m.conversation_id = ?
              AND m.is_deleted_all = 0
              AND NOT (m.is_deleted_sender = 1 AND m.sender_id = ? AND m.sender_type = ?)
        ";
        $params = [$conversationId, $viewerId, $viewerType];

        if ($before) {
            $sql .= " AND m.id < ?";
            $params[] = $before;
        }

        $sql .= " ORDER BY m.created_at ASC LIMIT ?";
        $params[] = $limit;

        return $this->db->query($sql, $params)->getResultArray();
    }

    // ── Poll: fetch new messages since a timestamp ───────────────────────────

    public function pollSince(int $conversationId, string $since, int $viewerId = 0, string $viewerType = ''): array
    {
        $params = [$conversationId, $since];
        $deletedSenderClause = '';
        if ($viewerId > 0 && $viewerType !== '') {
            $deletedSenderClause = ' AND NOT (m.is_deleted_sender = 1 AND m.sender_id = ? AND m.sender_type = ?)';
            $params[] = $viewerId;
            $params[] = $viewerType;
        }

        return $this->db->query("
            SELECT m.*,
                   COALESCE(u.first_name, s.first_name, SUBSTRING_INDEX(pa.name, ' ', 1)) AS sender_first_name,
                   COALESCE(u.last_name,  s.last_name,  IF(LOCATE(' ', pa.name) > 0, SUBSTRING(pa.name, LOCATE(' ', pa.name) + 1), NULL))  AS sender_last_name,
                   COALESCE(u.role,       'student',     'parent')     AS sender_role
            FROM nato_messages m
            LEFT JOIN nato_users           u  ON u.id  = m.sender_id AND m.sender_type = 'user'
            LEFT JOIN nato_students        s  ON s.id  = m.sender_id AND m.sender_type = 'student'
            LEFT JOIN nato_parent_accounts pa ON pa.id = m.sender_id AND m.sender_type = 'parent'
            WHERE m.conversation_id = ?
              AND m.is_deleted_all = 0
              AND m.created_at > ?
              {$deletedSenderClause}
            ORDER BY m.created_at ASC
        ", $params)->getResultArray();
    }

    // ── Send a message ───────────────────────────────────────────────────────

    public function send(array $data): int
    {
        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        $this->insert($data);
        return (int) $this->insertID();
    }

    // ── Attachments ──────────────────────────────────────────────────────────

    public function getAttachments(int $messageId): array
    {
        return $this->db->table('nato_message_attachments')
            ->where('message_id', $messageId)
            ->orderBy('created_at')
            ->get()->getResultArray();
    }

    public function addAttachment(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_message_attachments')->insert($data);
        return (int) $this->db->insertID();
    }

    // ── Edit a message ───────────────────────────────────────────────────────

    public function editMessage(int $id, string $newText): void
    {
        $this->db->table('nato_messages')->where('id', $id)->update([
            'message'    => $newText,
            'is_edited'  => 1,
            'edited_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Delete for sender / delete for everyone ──────────────────────────────

    public function deleteForSender(int $id): void
    {
        $this->db->table('nato_messages')->where('id', $id)
            ->update(['is_deleted_sender' => 1]);
    }

    public function deleteForAll(int $id): void
    {
        $this->db->table('nato_messages')->where('id', $id)
            ->update([
                'is_deleted_all' => 1,
                'deleted_at'     => date('Y-m-d H:i:s'),
                'message'        => '[Message deleted]',
            ]);
    }

    // ── Star / pin ───────────────────────────────────────────────────────────

    public function toggleStar(int $id): bool
    {
        $msg = $this->find($id);
        if (!$msg) return false;
        $val = $msg['is_starred'] ? 0 : 1;
        $this->db->table('nato_messages')->where('id', $id)->update(['is_starred' => $val]);
        return (bool) $val;
    }

    public function togglePin(int $id): bool
    {
        $msg = $this->find($id);
        if (!$msg) return false;
        $val = $msg['is_pinned'] ? 0 : 1;
        $this->db->table('nato_messages')->where('id', $id)->update(['is_pinned' => $val]);
        return (bool) $val;
    }

    // ── Broadcasts ───────────────────────────────────────────────────────────

    public function getBroadcasts(int $tenantId, string $status = ''): array
    {
        $b = $this->db->table('nato_broadcast_messages bm')
            ->select('bm.*, u.first_name, u.last_name, u.role')
            ->join('nato_users u', 'u.id = bm.sender_id', 'left')
            ->where('bm.tenant_id', $tenantId)
            ->orderBy('bm.created_at', 'DESC');
        if ($status) $b->where('bm.status', $status);
        return $b->get()->getResultArray();
    }

    public function createBroadcast(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_broadcast_messages')->insert($data);
        return (int) $this->db->insertID();
    }

    public function getBroadcast(int $id): ?array
    {
        $row = $this->db->table('nato_broadcast_messages bm')
            ->select('bm.*, u.first_name, u.last_name')
            ->join('nato_users u', 'u.id = bm.sender_id', 'left')
            ->where('bm.id', $id)
            ->get()->getRowArray();
        return $row ?: null;
    }

    // ── Communication settings ───────────────────────────────────────────────

    public function getSettings(int $tenantId): array
    {
        $row = $this->db->table('nato_communication_settings')
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: [
            'tenant_id'                => $tenantId,
            'edit_window_minutes'      => 60,
            'delete_window_minutes'    => 1440,
            'max_attachment_mb'        => 20,
            'allow_student_to_student' => 0,
            'allow_student_to_teacher' => 1,
            'allow_student_to_admin'   => 1,
            'allow_parent_messaging'   => 1,
            'allow_teacher_broadcast'  => 0,
        ];
    }

    public function saveSettings(int $tenantId, array $data): void
    {
        $exists = $this->db->table('nato_communication_settings')
            ->where('tenant_id', $tenantId)->countAllResults() > 0;
        $data['tenant_id'] = $tenantId;
        if ($exists) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->table('nato_communication_settings')->where('tenant_id', $tenantId)->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('nato_communication_settings')->insert($data);
        }
    }
}
