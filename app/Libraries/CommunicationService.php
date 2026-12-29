<?php

namespace App\Libraries;

use App\Models\ConversationModel;
use App\Models\MessageModel;
use App\Models\AuditModel;

/**
 * CommunicationService
 *
 * Central service for the Communication Center.
 * Handles participant resolution, permission checks, message sending,
 * file uploads, and notification dispatch for messages.
 *
 * NOTE: Never touches nato_notifications or the Notifier library's
 * existing behavior. Sends a notification as a side-effect only.
 */
class CommunicationService
{
    private ConversationModel $convModel;
    private MessageModel      $msgModel;
    private Notifier          $notifier;

    // Allowed MIME types by category
    private const ALLOWED_MIME = [
        'image'      => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'pdf'        => ['application/pdf'],
        'word'       => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'excel'      => ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'audio'      => ['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp4'],
        'video'      => ['video/mp4', 'video/webm', 'video/ogg'],
        'attachment' => [], // any of the above
    ];

    public function __construct()
    {
        $this->convModel = new ConversationModel();
        $this->msgModel  = new MessageModel();
        $this->notifier  = new Notifier();
    }

    // ── Permission: can this participant message that target? ────────────────

    public function canMessage(
        int    $tenantId,
        int    $senderId,
        string $senderType,
        string $targetRole
    ): bool {
        $settings = $this->msgModel->getSettings($tenantId);
        if ($senderType === 'student') {
            if ($targetRole === 'student' && !$settings['allow_student_to_student']) return false;
            if (in_array($targetRole, ['teacher', 'asst_teacher']) && !$settings['allow_student_to_teacher']) return false;
            // V4.6.001 — affiliate_admin is the admin of an affiliate tenant, so it
            // must obey allow_student_to_admin exactly like school_admin/staff.
            // Without this it fell through to `return true` and the setting was a no-op.
            if (in_array($targetRole, ['school_admin', 'staff', 'affiliate_admin']) && !$settings['allow_student_to_admin']) return false;
        }
        if ($senderType === 'parent' && !$settings['allow_parent_messaging']) return false;
        return true;
    }

    // ── Start or retrieve individual conversation ────────────────────────────

    /**
     * V4.6.001 — resolve and authorise a conversation recipient.
     *
     * people() is a discovery filter, not a security boundary: start() never
     * re-checked it, so a forged recipient_id was accepted. This validates that
     * the recipient exists, is active, belongs to $tenantId, and is a role a
     * student/parent is permitted to open a thread with. Returns the effective
     * target role, or null to reject. Fails closed.
     *
     * @return array{type:string,role:string}|null
     */
    public function resolveRecipient(int $tenantId, int $recipientId, string $recipientType): ?array
    {
        if ($recipientId < 1) return null;

        if ($recipientType === 'student') {
            $row = $this->db()->query(
                "SELECT id FROM nato_students WHERE id = ? AND tenant_id = ? AND status = 'active' LIMIT 1",
                [$recipientId, $tenantId]
            )->getRowArray();
            return $row ? ['type' => 'student', 'role' => 'student'] : null;
        }

        if ($recipientType !== 'user') return null;

        $row = $this->db()->query(
            "SELECT role FROM nato_users
             WHERE id = ? AND tenant_id = ? AND status = 'active'
               AND role IN ('teacher', 'asst_teacher', 'school_admin', 'staff', 'affiliate_admin')
             LIMIT 1",
            [$recipientId, $tenantId]
        )->getRowArray();

        return $row ? ['type' => 'user', 'role' => (string) $row['role']] : null;
    }

    // V5.9.629 — recipient check for conversations started by staff (admin + teacher).
    // Same fail-closed rule as resolveRecipient(), plus parents of this school.
    public function resolveForStaff(int $tenantId, int $senderId, int $recipientId, string $recipientType): ?array
    {
        if ($recipientType === 'user' && $recipientId === $senderId) {
            return null;                                     // no conversation with yourself
        }
        if ($recipientType === 'parent' && $recipientId > 0) {
            $ok = $this->db()->query(
                "SELECT id FROM nato_parent_accounts WHERE id = ? AND tenant_id = ? AND status = 'active' LIMIT 1",
                [$recipientId, $tenantId]
            )->getRowArray();
            return $ok ? ['type' => 'parent', 'role' => 'parent'] : null;
        }
        return $this->resolveRecipient($tenantId, $recipientId, $recipientType);
    }

    // V5.9.629 — a group's class / semester / affiliate must belong to this school.
    public function scopeBelongsTo(int $tenantId, string $scopeType, int $scopeId): bool
    {
        $sql = [
            'class'     => 'SELECT id FROM nato_classes WHERE id = ? AND tenant_id = ? LIMIT 1',
            'semester'  => 'SELECT id FROM nato_semesters WHERE id = ? AND tenant_id = ? LIMIT 1',
            'affiliate' => 'SELECT id FROM nato_tenants WHERE id = ? AND parent_tenant_id = ? LIMIT 1',
        ][$scopeType] ?? null;

        return $sql !== null && $this->db()->query($sql, [$scopeId, $tenantId])->getRowArray() !== null;
    }

    public function startIndividual(
        int    $tenantId,
        int    $senderId,
        string $senderType,
        int    $recipientId,
        string $recipientType
    ): int {
        // Reuse existing thread if it exists
        $existing = $this->convModel->findIndividual(
            $tenantId, $senderId, $senderType, $recipientId, $recipientType
        );
        if ($existing) return $existing;

        return $this->convModel->createWithParticipants([
            'tenant_id'        => $tenantId,
            'type'             => 'individual',
            'scope_type'       => 'direct',
            'created_by_id'    => $senderId,
            'created_by_type'  => $senderType,
        ], [
            ['id' => $senderId,    'type' => $senderType,    'is_admin' => 0],
            ['id' => $recipientId, 'type' => $recipientType, 'is_admin' => 0],
        ]);
    }

    // ── Start group conversation ─────────────────────────────────────────────

    public function startGroup(
        int    $tenantId,
        int    $creatorId,
        string $creatorType,
        string $name,
        string $scopeType,
        ?int   $scopeId,
        array  $participants   // [['id'=>.., 'type'=>..], ...]
    ): int {
        $parts = array_merge(
            [['id' => $creatorId, 'type' => $creatorType, 'is_admin' => 1]],
            array_map(fn($p) => array_merge($p, ['is_admin' => 0]), $participants)
        );

        return $this->convModel->createWithParticipants([
            'tenant_id'       => $tenantId,
            'type'            => 'group',
            'name'            => $name,
            'scope_type'      => $scopeType,
            'scope_id'        => $scopeId,
            'created_by_id'   => $creatorId,
            'created_by_type' => $creatorType,
        ], $parts);
    }

    // ── Send a message ───────────────────────────────────────────────────────

    public function sendMessage(
        int    $tenantId,
        int    $conversationId,
        int    $senderId,
        string $senderType,
        string $text,
        string $messageType  = 'text',
        ?int   $parentMsgId  = null
    ): int {
        $msgId = $this->msgModel->send([
            'tenant_id'         => $tenantId,
            'conversation_id'   => $conversationId,
            'sender_id'         => $senderId,
            'sender_type'       => $senderType,
            'message'           => $text,
            'message_type'      => $messageType,
            'parent_message_id' => $parentMsgId,
        ]);

        $this->convModel->touchLastMessage($conversationId);

        AuditModel::record('message_sent', [
            'entity_type' => 'conversation',
            'entity_id'   => $conversationId,
            'description' => "Message #{$msgId} sent in conversation #{$conversationId}",
        ]);

        $this->notifyParticipants($tenantId, $conversationId, $senderId, $senderType, $text);

        return $msgId;
    }

    // ── Upload attachment and attach to message ──────────────────────────────

    public function attachFile(
        int    $tenantId,
        int    $messageId,
        $file,                 // CodeIgniter UploadedFile
        int    $uploaderId,
        string $uploaderType,
        int    $maxMb
    ): array {
        if (!$file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'error' => 'Invalid file upload.'];
        }
        if ($error = $this->fileError($file, $maxMb)) {
            return ['ok' => false, 'error' => $error];
        }

        $mime      = $file->getMimeType();  // reads magic bytes
        $category  = $this->detectCategory($mime);

        $uploadDir = FCPATH . 'uploads/messages/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $newName = uniqid('msg_', true) . '_' . time() . '.' . $file->getExtension();
        $file->move($uploadDir, $newName);

        $this->msgModel->addAttachment([
            'message_id'       => $messageId,
            'tenant_id'        => $tenantId,
            'file_name'        => $file->getClientName(),
            'file_path'        => 'uploads/messages/' . $newName,
            'file_type'        => $mime,
            'file_size'        => $file->getSize(),
            'uploaded_by_id'   => $uploaderId,
            'uploaded_by_type' => $uploaderType,
        ]);

        AuditModel::record('attachment_uploaded', [
            'entity_type' => 'message',
            'entity_id'   => $messageId,
            'description' => "Attachment uploaded: {$file->getClientName()}",
        ]);

        return ['ok' => true, 'category' => $category, 'file_name' => $file->getClientName()];
    }

    /**
     * V5.9.628 — why this request's file cannot be sent, or null. Asked BEFORE a reply is
     * saved, so a refused file never leaves a half-sent message behind.
     */
    public function uploadError(int $tenantId, $file): ?string
    {
        // Over post_max_size PHP drops the WHOLE request, typed text included, and the
        // reply used to be answered with "Message cannot be empty".
        $post = self::uploadLimits()['post'];
        if ($post > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $post) {
            return $this->tooLarge();
        }
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $this->fileError($file, (int) $this->msgModel->getSettings($tenantId)['max_attachment_mb']);
    }

    private function fileError($file, int $maxMb): ?string
    {
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return $this->tooLarge();
        }
        if (! $file->isValid()) {
            return 'The file did not upload completely. Please try again.';
        }
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            return "That file is too large. The limit is {$maxMb} MB.";
        }
        return $this->detectCategory($file->getMimeType()) ? null
            : 'This type of file cannot be sent. You can send photos, PDF, Word, Excel, audio and video files.';
    }

    private function tooLarge(): string
    {
        return 'That file is too large. The limit is ' . self::mb(self::uploadLimits()['file']) . ' MB.';
    }

    public static function mb(int $bytes): string
    {
        return rtrim(rtrim(number_format(floor($bytes / 104857.6) / 10, 1, '.', ''), '0'), '.');
    }

    /** The server's own limits in bytes (0 = none): 'post' = whole request, 'file' = largest file that fits. */
    public static function uploadLimits(): array
    {
        $bytes = static function (string $key): int {
            $v = trim((string) ini_get($key));
            return (int) ((float) $v * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($v, -1))] ?? 1));
        };
        $post  = $bytes('post_max_size');
        $sizes = array_filter([$bytes('upload_max_filesize'), $post > 0 ? max(1, $post - 102400) : 0]);   // room for the text

        return ['post' => $post, 'file' => $sizes ? min($sizes) : 0];
    }

    /**
     * V5.9.627 — the optional file on a NEW conversation's first message, same rules
     * as replies for every portal. The message itself is already sent, so a refused
     * file is reported, never fatal. Returns the notice to show, or null.
     */
    public function attachToNew(int $tenantId, int $messageId, $file, int $uploaderId, string $uploaderType): ?string
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $maxMb  = (int) $this->msgModel->getSettings($tenantId)['max_attachment_mb'];
        $error  = $this->fileError($file, $maxMb);
        $result = $error ? ['ok' => false, 'error' => $error] : $this->attachFile($tenantId, $messageId, $file, $uploaderId, $uploaderType, $maxMb);

        return $result['ok'] ? null : 'Your message was sent, but the file was not attached. ' . $result['error'];
    }

    /**
     * V5.9.632 — delete a whole conversation for everyone: messages, attachments (rows and
     * files), people, its message notifications and its search entry. All or nothing.
     * Returns the number of messages removed, or null when it is not this school's.
     */
    public function deleteConversation(int $tenantId, int $convId): ?int
    {
        $db   = $this->db();
        $conv = $db->query('SELECT id FROM nato_conversations WHERE id = ? AND tenant_id = ? LIMIT 1', [$convId, $tenantId])->getRowArray();
        if (! $conv) {
            return null;
        }
        $msgIds = array_map('intval', array_column($db->query('SELECT id FROM nato_messages WHERE conversation_id = ?', [$convId])->getResultArray(), 'id'));
        $files  = $msgIds ? array_column($db->query('SELECT file_path FROM nato_message_attachments WHERE message_id IN ?', [$msgIds])->getResultArray(), 'file_path') : [];
        $links  = array_map(static fn ($p) => $p . '/messages/view/' . $convId, ['admin', 'teacher', 'student', 'parent']);

        $db->transStart();
        if ($msgIds) {
            $db->table('nato_message_attachments')->whereIn('message_id', $msgIds)->delete();
            $db->table('nato_messages')->where('conversation_id', $convId)->delete();
        }
        $db->table('nato_conversation_participants')->where('conversation_id', $convId)->delete();
        $db->table('nato_notifications')->where('tenant_id', $tenantId)->where('type', 'message')->whereIn('link', $links)->delete();
        $db->table('nato_conversations')->where('id', $convId)->delete();
        $db->transComplete();
        if (! $db->transStatus()) {
            return null;
        }

        \App\Services\SearchIndexService::remove('conversation', $convId);
        foreach ($files as $f) {                         // only files inside uploads/messages
            $path = FCPATH . 'uploads/messages/' . basename((string) $f);
            if (str_starts_with((string) $f, 'uploads/messages/') && is_file($path)) {
                @unlink($path);
            }
        }
        AuditModel::record('conversation_deleted', [
            'entity_type' => 'conversation',
            'entity_id'   => $convId,
            'description' => 'Conversation #' . $convId . ' deleted with ' . count($msgIds) . ' messages and ' . count($files) . ' files',
        ]);
        return count($msgIds);
    }

    // ── Edit message (within time window) ───────────────────────────────────

    public function editMessage(
        int    $tenantId,
        int    $messageId,
        int    $senderId,
        string $senderType,
        string $newText
    ): bool {
        $msg = $this->msgModel->find($messageId);
        if (!$msg || $msg['tenant_id'] != $tenantId) return false;
        if ($msg['sender_id'] != $senderId || $msg['sender_type'] !== $senderType) return false;
        if ($msg['is_deleted_all']) return false;

        $settings   = $this->msgModel->getSettings($tenantId);
        $windowSecs = $settings['edit_window_minutes'] * 60;
        if (time() - strtotime($msg['created_at']) > $windowSecs) return false;

        $this->msgModel->editMessage($messageId, $newText);

        AuditModel::record('message_edited', [
            'entity_type' => 'message',
            'entity_id'   => $messageId,
            'description' => "Message #{$messageId} edited",
        ]);
        return true;
    }

    // ── Delete message ───────────────────────────────────────────────────────

    public function deleteMessage(
        int    $tenantId,
        int    $messageId,
        int    $senderId,
        string $senderType,
        bool   $forAll = false
    ): bool {
        $msg = $this->msgModel->find($messageId);
        if (!$msg || $msg['tenant_id'] != $tenantId) return false;
        if ($msg['sender_id'] != $senderId || $msg['sender_type'] !== $senderType) return false;

        if ($forAll) {
            $settings   = $this->msgModel->getSettings($tenantId);
            $windowSecs = $settings['delete_window_minutes'] * 60;
            if (time() - strtotime($msg['created_at']) > $windowSecs) {
                $forAll = false; // fall back to delete for self
            }
        }

        if ($forAll) {
            $this->msgModel->deleteForAll($messageId);
        } else {
            $this->msgModel->deleteForSender($messageId);
        }

        AuditModel::record('message_deleted', [
            'entity_type' => 'message',
            'entity_id'   => $messageId,
            'description' => 'Message #' . $messageId . ' deleted ' . ($forAll ? 'for all' : 'for sender'),
        ]);
        return true;
    }

    // ── Send broadcast ───────────────────────────────────────────────────────

    public function sendBroadcast(int $tenantId, int $senderId, array $data): int
    {
        $id = $this->msgModel->createBroadcast([
            'tenant_id'   => $tenantId,
            'sender_id'   => $senderId,
            'title'       => $data['title'],
            'body'        => $data['body'],
            'target_type' => $data['target_type'],
            'target_ids'  => isset($data['target_ids']) ? json_encode($data['target_ids']) : null,
            'status'      => 'sent',
            'sent_at'     => date('Y-m-d H:i:s'),
        ]);

        AuditModel::record('broadcast_sent', [
            'entity_type' => 'broadcast',
            'entity_id'   => $id,
            'description' => "Broadcast #{$id} sent: {$data['title']}",
        ]);

        // Notify target users via existing Notifier
        $this->dispatchBroadcastNotifications($tenantId, $senderId, $data);

        return $id;
    }

    // ── Resolve recipients for a scope type ─────────────────────────────────

    public function resolveGroupParticipants(int $tenantId, string $scopeType, ?int $scopeId): array
    {
        $db   = \Config\Database::connect();
        $parts = [];

        switch ($scopeType) {
            case 'class':
                if (!$scopeId) break;
                // Teachers of the class
                $teachers = $db->query("
                    SELECT u.id FROM nato_users u
                    INNER JOIN nato_classes c ON c.teacher_id = u.id
                    WHERE c.id = ? AND u.tenant_id = ?
                ", [$scopeId, $tenantId])->getResultArray();
                foreach ($teachers as $t) $parts[] = ['id' => $t['id'], 'type' => 'user'];

                // Students enrolled
                $students = $db->query("
                    SELECT e.student_id FROM nato_enrollments e
                    WHERE e.class_id = ? AND e.status = 'active'
                ", [$scopeId])->getResultArray();
                foreach ($students as $s) $parts[] = ['id' => $s['student_id'], 'type' => 'student'];
                break;

            case 'semester':
                if (!$scopeId) break;
                $students = $db->query("
                    SELECT DISTINCT e.student_id FROM nato_enrollments e
                    INNER JOIN nato_classes c ON c.id = e.class_id
                    WHERE c.semester_id = ? AND e.status = 'active'
                ", [$scopeId])->getResultArray();
                foreach ($students as $s) $parts[] = ['id' => $s['student_id'], 'type' => 'student'];
                break;

            case 'affiliate':
                if (!$scopeId) break;
                $users = $db->query("
                    SELECT id FROM nato_users
                    WHERE tenant_id = ? AND status = 'active'
                ", [$scopeId])->getResultArray();
                foreach ($users as $u) $parts[] = ['id' => $u['id'], 'type' => 'user'];
                break;
                


            default:
                break;
        }

        return $parts;
    }

    // ── Private: notify participants about new message ───────────────────────

    private function notifyParticipants(
        int    $tenantId,
        int    $conversationId,
        int    $senderId,
        string $senderType,
        string $text
    ): void {
        $participants = $this->db()->query("
            SELECT cp.participant_id, cp.participant_type
            FROM nato_conversation_participants cp
            WHERE cp.conversation_id = ?
              AND cp.left_at IS NULL
              AND NOT (cp.participant_id = ? AND cp.participant_type = ?)
              AND (cp.muted_until IS NULL OR cp.muted_until < NOW())
        ", [$conversationId, $senderId, $senderType])->getResultArray();

        $preview = mb_substr(strip_tags($text), 0, 60);

        foreach ($participants as $p) {
            if ($p['participant_type'] === 'user') {
                // Teachers use teacher/messages; all other user roles use admin/messages
                $uRow = $this->db()->query(
                    "SELECT role FROM nato_users WHERE id = ? LIMIT 1",
                    [(int)$p['participant_id']]
                )->getRowArray();
                $uRole = $uRow['role'] ?? 'school_admin';
                // Notifier stores links relative to base_url — see Libraries/Notifier.
                $link  = in_array($uRole, ['teacher', 'asst_teacher'])
                    ? 'teacher/messages/view/' . $conversationId
                    : 'admin/messages/view/' . $conversationId;
                $this->notifier->notifyUser($tenantId, (int)$p['participant_id'], [
                    'title'  => 'New message',
                    'body'   => $preview,
                    'link'   => $link,
                    'type'   => 'message',
                    'icon'   => 'ri-message-3-line',
                ]);
            } elseif ($p['participant_type'] === 'student') {
                $this->notifier->notifyStudent($tenantId, (int)$p['participant_id'], [
                    'title'  => 'New message',
                    'body'   => $preview,
                    'link'   => 'student/messages/view/' . $conversationId,
                    'type'   => 'message',
                    'icon'   => 'ri-message-3-line',
                ]);
            } elseif ($p['participant_type'] === 'parent') {
                // Notify parent by pushing to their linked children's student notifications
                // (nato_notifications has no parent_account_id column; parents share child's feed)
                // V5.9.629 — two steps: the two email columns have different collations, so joining
                // them failed and every staff message to a parent ended in an error page.
                $parent   = $this->db()->query(
                    "SELECT email, tenant_id FROM nato_parent_accounts WHERE id = ? LIMIT 1",
                    [(int)$p['participant_id']]
                )->getRowArray();
                $children = $parent ? $this->db()->query(
                    "SELECT id FROM nato_students WHERE parent_email = ? AND tenant_id = ? AND status = 'active' LIMIT 5",
                    [$parent['email'], $parent['tenant_id']]
                )->getResultArray() : [];
                foreach ($children as $child) {
                    $this->notifier->notifyStudent($tenantId, (int)$child['id'], [
                        'title'  => 'New message',
                        'body'   => $preview,
                        'link'   => 'parent/messages/view/' . $conversationId,
                        'type'   => 'message',
                        'icon'   => 'ri-message-3-line',
                    ]);
                }
            }
        }
    }

    private function dispatchBroadcastNotifications(int $tenantId, int $senderId, array $data): void
    {
        $base = [
            'tenant_id' => $tenantId,
            'title'     => $data['title'],
            'body'      => mb_substr(strip_tags($data['body']), 0, 120),
            'link'      => 'admin/messages/broadcast',
            'type'      => 'broadcast',
            'icon'      => 'ri-broadcast-line',
        ];
        $notifModel = new \App\Models\NotificationModel();

        switch ($data['target_type']) {
            case 'all':
                $this->notifier->notifyRoles($tenantId, ['teacher', 'asst_teacher', 'staff', 'school_admin'], $base);
                $studentIds = array_column(
                    $this->db()->query("SELECT id FROM nato_students WHERE tenant_id = ? AND status = 'active'", [$tenantId])->getResultArray(),
                    'id'
                );
                if ($studentIds) $notifModel->pushBulkStudents($studentIds, $base);
                break;

            case 'teachers':
                $this->notifier->notifyRoles($tenantId, ['teacher', 'asst_teacher'], $base);
                break;

            case 'affiliates':
                // V4.6.001 — affiliate admins live in their OWN child tenants
                // (nato_tenants.parent_tenant_id), never in the sender's tenant, so
                // notifyRoles($tenantId, ['affiliate_admin']) resolved to zero
                // recipients and dispatch() returned silently. Resolve exactly the
                // child affiliates the broadcast form offers, then notify each one
                // inside its own tenant. An affiliate with no active admin resolves
                // to zero recipients and is skipped by dispatch() automatically.
                foreach ((new \App\Models\TenantModel())->getAffiliates(['parent_id' => $tenantId]) as $aff) {
                    $this->notifier->notifyRoles((int) $aff['id'], ['affiliate_admin'], $base);
                }
                break;

            case 'class':
                $classIds = array_filter(array_map('intval', (array)($data['target_ids'] ?? [])));
                if ($classIds) {
                    $studentIds = array_column(
                        $this->db()->query("
                            SELECT DISTINCT e.student_id FROM nato_enrollments e
                            WHERE e.class_id IN (" . implode(',', $classIds) . ")
                              AND e.status = 'active'
                        ")->getResultArray(),
                        'student_id'
                    );
                    if ($studentIds) $notifModel->pushBulkStudents($studentIds, $base);
                }
                break;

            case 'semester':
                $semIds = array_filter(array_map('intval', (array)($data['target_ids'] ?? [])));
                if ($semIds) {
                    $studentIds = array_column(
                        $this->db()->query("
                            SELECT DISTINCT e.student_id FROM nato_enrollments e
                            INNER JOIN nato_classes c ON c.id = e.class_id
                            WHERE c.semester_id IN (" . implode(',', $semIds) . ")
                              AND e.status = 'active'
                        ")->getResultArray(),
                        'student_id'
                    );
                    if ($studentIds) $notifModel->pushBulkStudents($studentIds, $base);
                }
                break;



            // ── E013.4 ──────────────────────────────────────────────────────
            // selected_students / selected_parents / location were already in the
            // target_type enum but had no branch here, so a broadcast aimed at
            // them wrote its row and notified NOBODY. They are implemented now,
            // together with the event / product / selected_teachers scopes.
            //
            // BatchCommunicationService has already resolved and tenant-scoped
            // the recipients, and passes them through as `_resolved` — so these
            // branches must not re-query. target_ids remains the source of truth
            // for a broadcast composed by hand.
            case 'selected_students':
                $ids = $this->resolvedIds($data, 'student_ids');
                if ($ids) $notifModel->pushBulkStudents($ids, $base);
                break;

            case 'selected_parents':
                // nato_notifications has no parent_account_id: a parent reads
                // their child's feed (same rule as the parent branch in
                // dispatchMessageNotifications). Point the link at the parent
                // portal and BCC the parent's address.
                $ids = $this->resolvedIds($data, 'student_ids');
                if ($ids) {
                    $rows = $this->db()->table('nato_students')
                        ->select('id, parent_email')
                        ->whereIn('id', $ids)
                        ->get()->getResultArray();
                    foreach ($rows as $r) {
                        $this->notifier->notifyStudent(
                            $tenantId,
                            (int) $r['id'],
                            // array_merge, NOT `+`: the union operator keeps the
                            // LEFT side's existing key, so `$base + [...]` would
                            // silently retain $base's admin-only broadcast link
                            // and send parents somewhere adminAuth rejects.
                            array_merge($base, ['link' => 'parent/notifications']),
                            null,
                            array_filter([$r['parent_email'] ?? null])
                        );
                    }
                }
                break;

            case 'selected_teachers':
                $ids = $this->resolvedIds($data, 'user_ids');
                if ($ids) $notifModel->pushBulk($ids, $base);
                break;

            case 'event':
            case 'product':
                // Unlike class/semester, target_ids here is the EVENT or PRODUCT
                // id, not a list of students — so the usual target_ids fallback
                // would notify whichever students happen to share those ids.
                // Recipients must come from the upstream resolver, and if they
                // are missing there is nobody to notify, not everybody.
                $ids = array_values(array_unique(array_filter(array_map(
                    'intval', (array) ($data['_resolved']['student_ids'] ?? [])
                ))));
                if ($ids) $notifModel->pushBulkStudents($ids, $base);
                break;

            case 'location':
                // Everyone enrolled in a class at the given location(s).
                $locIds = array_filter(array_map('intval', (array)($data['target_ids'] ?? [])));
                if ($locIds) {
                    $studentIds = array_column(
                        $this->db()->query("
                            SELECT DISTINCT e.student_id FROM nato_enrollments e
                            INNER JOIN nato_classes c ON c.id = e.class_id
                            WHERE c.location_id IN (" . implode(',', $locIds) . ")
                              AND e.status = 'active'
                        ")->getResultArray(),
                        'student_id'
                    );
                    if ($studentIds) $notifModel->pushBulkStudents($studentIds, $base);
                }
                break;
        }
    }

    /**
     * Recipients already resolved by BatchCommunicationService, falling back to
     * target_ids for a hand-composed broadcast.
     *
     * @return int[]
     */
    /**
     * Recipients for a batch send come pre-resolved and tenant-scoped from
     * BatchCommunicationService. The target_ids fallback is for a broadcast
     * composed by hand, where target_ids IS the recipient list — it is only
     * valid for scopes whose target_ids are people (see the event/product
     * branches, where it is not).
     */
    private function resolvedIds(array $data, string $key): array
    {
        $ids = $data['_resolved'][$key] ?? $data['target_ids'] ?? [];
        return array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function detectCategory(string $mime): ?string
    {
        foreach (self::ALLOWED_MIME as $cat => $mimes) {
            if ($cat === 'attachment') continue;
            if (in_array($mime, $mimes)) return $cat;
        }
        return null;
    }

    private function db(): \CodeIgniter\Database\BaseConnection
    {
        return \Config\Database::connect();
    }
}
