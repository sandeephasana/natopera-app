<?php

namespace App\Models;

use CodeIgniter\Model;

class ConversationModel extends Model
{
    protected $table         = 'nato_conversations';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'type', 'name', 'description',
        'scope_type', 'scope_id',
        'created_by_id', 'created_by_type',
        'is_archived', 'last_message_at',
        'created_at', 'updated_at',
    ];

    protected $afterInsert = ['syncSearchIndex'];

    protected function syncSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::index('conversation', $id); }
        return $data;
    }

    // ── Fetch conversations for a participant ────────────────────────────────

    public function getForParticipant(
        int    $tenantId,
        int    $participantId,
        string $participantType,
        string $tab = 'inbox'
    ): array {
        $isArchived = ($tab === 'archived') ? 1 : 0;

        $sql = "
            SELECT c.*,
                   cp.last_read_at, cp.muted_until,
                   lm.message AS last_message,
                   lm.sender_type AS last_sender_type,
                   lm.created_at AS last_message_time,
                   (SELECT COUNT(*)
                    FROM nato_messages nm
                    WHERE nm.conversation_id = c.id
                      AND nm.is_deleted_all = 0
                      AND nm.created_at > COALESCE(cp.last_read_at, '2000-01-01')
                      AND NOT (nm.sender_id = ? AND nm.sender_type = ?)
                   ) AS unread_count,
                   (CASE WHEN c.type = 'individual' THEN (
                       SELECT TRIM(CONCAT(
                           COALESCE(ou.first_name, os.first_name, SUBSTRING_INDEX(opa.name, ' ', 1), '?'),
                           ' ',
                           COALESCE(ou.last_name, os.last_name, IF(LOCATE(' ', opa.name) > 0, SUBSTRING(opa.name, LOCATE(' ', opa.name) + 1), ''))
                       ))
                       FROM nato_conversation_participants xcp
                       LEFT JOIN nato_users           ou  ON ou.id  = xcp.participant_id AND xcp.participant_type = 'user'
                       LEFT JOIN nato_students        os  ON os.id  = xcp.participant_id AND xcp.participant_type = 'student'
                       LEFT JOIN nato_parent_accounts opa ON opa.id = xcp.participant_id AND xcp.participant_type = 'parent'
                       WHERE xcp.conversation_id = c.id
                         AND NOT (xcp.participant_id = ? AND xcp.participant_type = ?)
                         AND xcp.left_at IS NULL
                       LIMIT 1
                   ) ELSE c.name END) AS display_name
            FROM nato_conversations c
            INNER JOIN nato_conversation_participants cp
                ON cp.conversation_id = c.id
               AND cp.participant_id = ?
               AND cp.participant_type = ?
               AND cp.left_at IS NULL
            LEFT JOIN nato_messages lm
                ON lm.id = (
                    SELECT id FROM nato_messages
                    WHERE conversation_id = c.id
                      AND is_deleted_all = 0
                    ORDER BY created_at DESC
                    LIMIT 1
                )
            WHERE c.tenant_id = ?
              AND c.is_archived = ?
              AND c.type != 'broadcast'
        ";

        if ($tab === 'starred') {
            $sql .= " AND EXISTS (
                SELECT 1 FROM nato_messages sm
                WHERE sm.conversation_id = c.id
                  AND sm.is_starred = 1
                  AND sm.sender_id = ?
                  AND sm.sender_type = ?
            )";
            $sql .= " ORDER BY COALESCE(c.last_message_at, c.created_at) DESC";
            return $this->withFaces($this->db->query($sql, [
                $participantId, $participantType,   // unread_count
                $participantId, $participantType,   // display_name subquery
                $participantId, $participantType,   // INNER JOIN cp
                $tenantId, $isArchived,             // WHERE
                $participantId, $participantType,   // starred EXISTS
            ])->getResultArray(), $participantId, $participantType);
        }

        if ($tab === 'sent') {
            $sql .= " AND EXISTS (
                SELECT 1 FROM nato_messages sm
                WHERE sm.conversation_id = c.id
                  AND sm.sender_id = ?
                  AND sm.sender_type = ?
                  AND sm.is_deleted_sender = 0
            )";
            $sql .= " ORDER BY COALESCE(c.last_message_at, c.created_at) DESC";
            return $this->withFaces($this->db->query($sql, [
                $participantId, $participantType,   // unread_count
                $participantId, $participantType,   // display_name subquery
                $participantId, $participantType,   // INNER JOIN cp
                $tenantId, $isArchived,             // WHERE
                $participantId, $participantType,   // sent EXISTS
            ])->getResultArray(), $participantId, $participantType);
        }

        $sql .= " ORDER BY COALESCE(c.last_message_at, c.created_at) DESC";
        return $this->withFaces($this->db->query($sql, [
            $participantId, $participantType,   // unread_count
            $participantId, $participantType,   // display_name subquery
            $participantId, $participantType,   // INNER JOIN cp
            $tenantId, $isArchived,             // WHERE
        ])->getResultArray(), $participantId, $participantType);
    }

    /** V5.9.629 — role + photo of the other person, for each one-to-one row ('face_role', 'face_pic'). */
    private function withFaces(array $convs, int $myId, string $myType): array
    {
        $ids = array_map('intval', array_column(array_filter($convs, static fn ($c) => $c['type'] === 'individual'), 'id'));
        if (! $ids) {
            return $convs;
        }
        $faces = [];
        foreach ($this->db->query("
            SELECT cp.conversation_id,
                   COALESCE(u.role, cp.participant_type) AS role,
                   COALESCE(u.avatar, s.photo)           AS pic
            FROM nato_conversation_participants cp
            LEFT JOIN nato_users    u ON u.id = cp.participant_id AND cp.participant_type = 'user'
            LEFT JOIN nato_students s ON s.id = cp.participant_id AND cp.participant_type = 'student'
            WHERE cp.conversation_id IN ? AND cp.left_at IS NULL
              AND NOT (cp.participant_id = ? AND cp.participant_type = ?)
        ", [$ids, $myId, $myType])->getResultArray() as $r) {
            $faces[$r['conversation_id']] ??= $r;
        }
        foreach ($convs as &$c) {
            $c['face_role'] = $faces[$c['id']]['role'] ?? '';
            $c['face_pic']  = $faces[$c['id']]['pic'] ?? '';
        }
        return $convs;
    }

    /** V5.9.629 — everyone else has read the conversation up to this time; null = someone never opened it. */
    public function readUpTo(int $convId, int $myId, string $myType): ?string
    {
        $r = $this->db->query("
            SELECT COUNT(*) AS n, COUNT(last_read_at) AS seen, MIN(last_read_at) AS at
            FROM nato_conversation_participants
            WHERE conversation_id = ? AND left_at IS NULL AND NOT (participant_id = ? AND participant_type = ?)
        ", [$convId, $myId, $myType])->getRowArray();

        return $r && $r['n'] > 0 && $r['n'] === $r['seen'] ? $r['at'] : null;
    }

    // ── Single conversation with participants ────────────────────────────────

    public function getWithParticipants(int $id): ?array
    {
        $conv = $this->find($id);
        if (!$conv) return null;

        $conv['participants'] = $this->db->query("
            SELECT cp.*,
                   COALESCE(u.first_name, s.first_name, SUBSTRING_INDEX(pa.name, ' ', 1)) AS first_name,
                   COALESCE(u.last_name,  s.last_name,  IF(LOCATE(' ', pa.name) > 0, SUBSTRING(pa.name, LOCATE(' ', pa.name) + 1), NULL))  AS last_name,
                   COALESCE(u.email,      s.parent_email, pa.email)     AS email,
                   COALESCE(u.role, cp.participant_type)                AS role,
                   COALESCE(u.avatar, s.photo)                          AS pic
            FROM nato_conversation_participants cp
            LEFT JOIN nato_users           u  ON u.id  = cp.participant_id AND cp.participant_type = 'user'
            LEFT JOIN nato_students        s  ON s.id  = cp.participant_id AND cp.participant_type = 'student'
            LEFT JOIN nato_parent_accounts pa ON pa.id = cp.participant_id AND cp.participant_type = 'parent'
            WHERE cp.conversation_id = ? AND cp.left_at IS NULL
        ", [$id])->getResultArray();

        return $conv;
    }

    // ── Check if participant is in conversation ──────────────────────────────

    public function isParticipant(int $convId, int $participantId, string $participantType): bool
    {
        return $this->db->table('nato_conversation_participants')
            ->where('conversation_id', $convId)
            ->where('participant_id', $participantId)
            ->where('participant_type', $participantType)
            ->where('left_at IS NULL', null, false)
            ->countAllResults() > 0;
    }

    // ── Mark conversation read for participant ───────────────────────────────

    public function markRead(int $convId, int $participantId, string $participantType): void
    {
        $this->db->table('nato_conversation_participants')
            ->where('conversation_id', $convId)
            ->where('participant_id', $participantId)
            ->where('participant_type', $participantType)
            ->update(['last_read_at' => date('Y-m-d H:i:s')]);
    }

    // ── Archive / unarchive ──────────────────────────────────────────────────

    public function setArchived(int $id, bool $archived): void
    {
        $this->update($id, ['is_archived' => $archived ? 1 : 0]);
    }

    // ── Add participant ──────────────────────────────────────────────────────

    public function addParticipant(int $convId, int $participantId, string $participantType, bool $isAdmin = false): void
    {
        $existing = $this->db->table('nato_conversation_participants')
            ->where('conversation_id', $convId)
            ->where('participant_id', $participantId)
            ->where('participant_type', $participantType)
            ->get()->getRowArray();

        if ($existing) {
            $this->db->table('nato_conversation_participants')
                ->where('id', $existing['id'])
                ->update(['left_at' => null, 'joined_at' => date('Y-m-d H:i:s')]);
        } else {
            $this->db->table('nato_conversation_participants')->insert([
                'conversation_id'  => $convId,
                'participant_id'   => $participantId,
                'participant_type' => $participantType,
                'is_admin'         => $isAdmin ? 1 : 0,
                'joined_at'        => date('Y-m-d H:i:s'),
            ]);
        }
    }

    // ── Create conversation with participants atomically ─────────────────────

    public function createWithParticipants(array $convData, array $participants): int
    {
        $convData['created_at'] = $convData['created_at'] ?? date('Y-m-d H:i:s');
        $this->insert($convData);
        // V5.9.627 — getInsertID(), not insertID(): the afterInsert search-index write
        // runs on the same connection, so insertID() returned the INDEX row's id
        // (participants lost → 404 / foreign-key error on every new conversation).
        $id = (int) $this->getInsertID();

        foreach ($participants as $p) {
            $this->db->table('nato_conversation_participants')->insert([
                'conversation_id'  => $id,
                'participant_id'   => $p['id'],
                'participant_type' => $p['type'],
                'is_admin'         => $p['is_admin'] ?? 0,
                'joined_at'        => date('Y-m-d H:i:s'),
            ]);
        }

        return $id;
    }

    // ── Touch last_message_at ────────────────────────────────────────────────

    public function touchLastMessage(int $id): void
    {
        $this->db->table('nato_conversations')
            ->where('id', $id)
            ->update(['last_message_at' => date('Y-m-d H:i:s')]);
    }

    // ── Find existing individual conversation between two participants ────────

    public function findIndividual(
        int $tenantId,
        int $p1Id, string $p1Type,
        int $p2Id, string $p2Type
    ): ?int {
        $row = $this->db->query("
            SELECT c.id
            FROM nato_conversations c
            WHERE c.tenant_id = ?
              AND c.type = 'individual'
              AND EXISTS (SELECT 1 FROM nato_conversation_participants cp1
                          WHERE cp1.conversation_id = c.id
                            AND cp1.participant_id = ? AND cp1.participant_type = ?)
              AND EXISTS (SELECT 1 FROM nato_conversation_participants cp2
                          WHERE cp2.conversation_id = c.id
                            AND cp2.participant_id = ? AND cp2.participant_type = ?)
            LIMIT 1
        ", [$tenantId, $p1Id, $p1Type, $p2Id, $p2Type])->getRowArray();

        return $row ? (int) $row['id'] : null;
    }

    // ── Unread count across all conversations for a participant ──────────────

    public function totalUnread(int $tenantId, int $participantId, string $participantType): int
    {
        $row = $this->db->query("
            SELECT SUM(
                (SELECT COUNT(*)
                 FROM nato_messages nm
                 WHERE nm.conversation_id = c.id
                   AND nm.is_deleted_all = 0
                   AND nm.created_at > COALESCE(cp.last_read_at, '2000-01-01')
                   AND NOT (nm.sender_id = ? AND nm.sender_type = ?)
                )
            ) AS total
            FROM nato_conversations c
            INNER JOIN nato_conversation_participants cp
                ON cp.conversation_id = c.id
               AND cp.participant_id = ?
               AND cp.participant_type = ?
               AND cp.left_at IS NULL
            WHERE c.tenant_id = ?
        ", [$participantId, $participantType, $participantId, $participantType, $tenantId])->getRowArray();

        return (int) ($row['total'] ?? 0);
    }
}
