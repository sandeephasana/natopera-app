<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ConversationModel;
use App\Models\MessageModel;
use App\Models\TenantModel;
use App\Models\ClassModel;
use App\Models\SemesterModel;
use App\Models\LocationModel;
use App\Libraries\CommunicationService;

class Communication extends BaseController
{
    private ConversationModel  $convModel;
    private MessageModel       $msgModel;
    private CommunicationService $svc;
    private string $role;
    private int    $tenantId;
    private int    $userId;

    public function __construct()
    {
        $this->role     = (string) session()->get('user_role');
        $this->tenantId = (int)    session()->get('tenant_id');
        $this->userId   = (int)    session()->get('user_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'rental_affiliate_admin', 'staff', 'teacher', 'asst_teacher'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel = new ConversationModel();
        $this->msgModel  = new MessageModel();
        $this->svc       = new CommunicationService();
    }

    // ── Inbox ────────────────────────────────────────────────────────────────

    // ── Shared select-list data for compose modal + broadcast form ──────────

    private function selectData(): array
    {
        $classModel    = new ClassModel();
        $semModel      = new SemesterModel();
        $locModel      = new LocationModel();
        $tenantModel   = new TenantModel();
        return [
            'classes'    => $classModel->getForSelect($this->tenantId),
            'semesters'  => $semModel->getForSelect($this->tenantId),
            'locations'  => $locModel->getForTenant($this->tenantId),
            'affiliates' => $tenantModel->getAffiliates(['parent_id' => $this->tenantId]),
        ];
    }

    public function index(): string
    {
        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->tenantId, $this->userId, 'user', $tab);

        return view('communication/inbox', array_merge($this->selectData(), [
            'title'             => 'Messages',
            'collapsePanel'     => true,      // V5.9.629 — the page has its own folder menu
            'portal'            => 'admin',
            'role'              => $this->role,
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->tenantId),
            'activeConvId'      => null,
            'messages'          => [],
            'conv'              => null,
            'myParticipantId'   => $this->userId,
            'myParticipantType' => 'user',
        ]));
    }

    // ── View a conversation ──────────────────────────────────────────────────

    public function view(int $id): string
    {
        $conv = $this->convModel->getWithParticipants($id);
        if (!$conv || $conv['tenant_id'] != $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel->markRead($id, $this->userId, 'user');

        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->tenantId, $this->userId, 'user', $tab);
        $msgs  = $this->msgModel->forConversation($id, $this->userId, 'user');

        // Attach attachments to each message
        foreach ($msgs as &$m) {
            $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);
        }

        return view('communication/inbox', array_merge($this->selectData(), [
            'title'             => 'Messages',
            'collapsePanel'     => true,      // V5.9.629 — the page has its own folder menu
            'portal'            => 'admin',
            'role'              => $this->role,
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->tenantId),
            'activeConvId'      => $id,
            'messages'          => $msgs,
            'conv'              => $conv,
            'myParticipantId'   => $this->userId,
            'myParticipantType' => 'user',
        ]));
    }

    // ── AJAX: poll for new messages ──────────────────────────────────────────

    public function poll(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $since = $this->request->getGet('since') ?: date('Y-m-d H:i:s', time() - 30);
        $msgs  = $this->msgModel->pollSince($id, $since, $this->userId, 'user');
        foreach ($msgs as &$m) {
            $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);
        }
        $this->convModel->markRead($id, $this->userId, 'user');
        return $this->response->setJSON(['ok' => true, 'messages' => $msgs, 'ts' => date('Y-m-d H:i:s'), 'read' => $this->convModel->readUpTo($id, $this->userId, 'user')]);
    }

    // ── Start conversation ───────────────────────────────────────────────────

    public function start(): \CodeIgniter\HTTP\RedirectResponse
    {
        $type         = $this->request->getPost('type') ?: 'individual';
        $recipientId  = (int) $this->request->getPost('recipient_id');
        $recipientType = $this->request->getPost('recipient_type') ?: 'user';
        $message      = trim((string) $this->request->getPost('message'));

        if (!$message) return redirect()->back()->with('error', 'Message cannot be empty.');

        if ($type === 'individual' && $recipientId) {
            // V5.9.629 — the recipient must be an active member of this school
            $target = $this->svc->resolveForStaff($this->tenantId, $this->userId, $recipientId, $recipientType);
            if (! $target) return redirect()->back()->with('error', 'You cannot message this person. They are not active in your school.');
            $recipientType = $target['type'];
            $convId = $this->svc->startIndividual(
                $this->tenantId, $this->userId, 'user', $recipientId, $recipientType
            );
        } elseif ($type === 'group') {
            $name      = trim((string) $this->request->getPost('group_name')) ?: 'Group';
            $scopeType = $this->request->getPost('scope_type') ?: 'custom';
            $scopeId   = $this->request->getPost('scope_id') ? (int)$this->request->getPost('scope_id') : null;
            $rawParts  = (array) $this->request->getPost('participants');  // JSON string
            $parts     = [];
            foreach ($rawParts as $rp) {
                $decoded = json_decode($rp, true);
                if ($decoded && isset($decoded['id'], $decoded['type'])) {
                    if (! $this->svc->resolveForStaff($this->tenantId, $this->userId, (int) $decoded['id'], (string) $decoded['type'])) {
                        return redirect()->back()->with('error', 'The group was not created. One of the people is not active in your school.');
                    }
                    $parts[] = ['id' => (int)$decoded['id'], 'type' => $decoded['type']];
                }
            }
            if ($scopeType !== 'custom' && ! $this->svc->scopeBelongsTo($this->tenantId, (string) $scopeType, (int) $scopeId)) {
                return redirect()->back()->with('error', 'The group was not created. Choose a class, semester or affiliate of your school.');
            }
            if ($scopeType !== 'custom' && $scopeId) {
                $parts = array_merge($parts, $this->svc->resolveGroupParticipants($this->tenantId, $scopeType, $scopeId));
            }
            $convId = $this->svc->startGroup(
                $this->tenantId, $this->userId, 'user', $name, $scopeType, $scopeId, $parts
            );
        } else {
            return redirect()->back()->with('error', 'Invalid conversation type.');
        }

        // V5.9.627 — the file goes on the message just sent (it used to be looked up as the
        // conversation's FIRST message, i.e. the oldest one when the thread already existed).
        $msgId  = $this->svc->sendMessage($this->tenantId, $convId, $this->userId, 'user', $message);
        $notice = $this->svc->attachToNew($this->tenantId, $msgId, $this->request->getFile('attachment'), $this->userId, 'user');
        $to     = redirect()->to(base_url('admin/messages/view/' . $convId));
        return $notice ? $to->with('error', $notice) : $to;
    }

    // ── Send message in existing conversation ────────────────────────────────

    public function send(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Not a participant.']);
        }

        $message  = trim((string) $this->request->getPost('message'));
        $parentId = $this->request->getPost('parent_message_id') ? (int)$this->request->getPost('parent_message_id') : null;
        $file     = $this->request->getFile('attachment');

        // V5.9.628 — refuse a bad file before anything is saved (an oversized one also wipes the text)
        if ($error = $this->svc->uploadError($this->tenantId, $file)) {
            return $this->response->setJSON(['ok' => false, 'error' => $error]);
        }
        if ($message === '' && (!$file || !$file->isValid())) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Message cannot be empty.']);
        }

        $msgId = $this->svc->sendMessage(
            $this->tenantId, $id, $this->userId, 'user', $message, 'text', $parentId
        );

        // Handle attachment
        if ($file && $file->isValid()) {
            $settings = $this->msgModel->getSettings($this->tenantId);
            $result   = $this->svc->attachFile(
                $this->tenantId, $msgId, $file, $this->userId, 'user', $settings['max_attachment_mb']
            );
            if (!$result['ok']) {
                // Roll back orphan message when text was empty and file failed
                if (!$message) $this->msgModel->delete($msgId);
                return $this->response->setJSON(['ok' => false, 'error' => $result['error']]);
            }
        }

        $msg = $this->msgModel->find($msgId);
        $msg['attachments'] = $this->msgModel->getAttachments($msgId);

        return $this->response->setJSON(['ok' => true, 'message' => $msg]);
    }

    // ── Edit a message ───────────────────────────────────────────────────────

    public function edit(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $text = trim((string) $this->request->getPost('message'));
        $ok   = $this->svc->editMessage($this->tenantId, $msgId, $this->userId, 'user', $text);
        return $this->response->setJSON(['ok' => $ok]);
    }

    // ── Delete a message ─────────────────────────────────────────────────────

    public function delete(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $forAll = (bool) $this->request->getPost('for_all');
        $ok     = $this->svc->deleteMessage($this->tenantId, $msgId, $this->userId, 'user', $forAll);
        return $this->response->setJSON(['ok' => $ok]);
    }

    // ── V5.9.632 — delete a whole conversation (school admins only) ──────────

    public function deleteConversation(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (! in_array($this->role, ['school_admin', 'affiliate_admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Only a school admin can delete a conversation.']);
        }
        if (! $this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Conversation not found.']);
        }
        $n = $this->svc->deleteConversation($this->tenantId, $id);
        return $this->response->setJSON($n === null ? ['ok' => false, 'error' => 'The conversation could not be deleted.'] : ['ok' => true, 'messages' => $n]);
    }

    // ── Star a message ───────────────────────────────────────────────────────

    public function star(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $msg = $this->msgModel->find($msgId);
        if (!$msg || $msg['tenant_id'] != $this->tenantId) {
            return $this->response->setJSON(['ok' => false]);
        }
        $starred = $this->msgModel->toggleStar($msgId);
        return $this->response->setJSON(['ok' => true, 'starred' => $starred]);
    }

    // ── Pin a message ────────────────────────────────────────────────────────

    public function pin(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $msg = $this->msgModel->find($msgId);
        if (!$msg || $msg['tenant_id'] != $this->tenantId) {
            return $this->response->setJSON(['ok' => false]);
        }
        $pinned = $this->msgModel->togglePin($msgId);
        return $this->response->setJSON(['ok' => true, 'pinned' => $pinned]);
    }

    // ── Mark conversation read ───────────────────────────────────────────────

    public function markRead(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($this->convModel->isParticipant($id, $this->userId, 'user')) {
            $this->convModel->markRead($id, $this->userId, 'user');
        }
        return $this->response->setJSON(['ok' => true]);
    }

    // ── Archive conversation ─────────────────────────────────────────────────

    public function archive(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $conv = $this->convModel->find($id);
        $this->convModel->setArchived($id, !$conv['is_archived']);
        return $this->response->setJSON(['ok' => true]);
    }

    // ── AJAX: list people to message (search) ────────────────────────────────

    public function people(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q    = $this->request->getGet('q') ?: '';
        $type = $this->request->getGet('type') ?: 'all';  // default: return everyone
        $db   = \Config\Database::connect();
        $like = "%{$q}%";
        $rows = [];

        if ($type === 'student') {
            $rows = $db->query("
                SELECT id, CONCAT(first_name, ' ', last_name) AS name, 'student' AS ptype, parent_email AS email
                FROM nato_students
                WHERE tenant_id = ? AND status = 'active'
                  AND (first_name LIKE ? OR last_name LIKE ? OR parent_email LIKE ?)
                LIMIT 20
            ", [$this->tenantId, $like, $like, $like])->getResultArray();

        } elseif ($type === 'user') {
            $rows = $db->query("
                SELECT id, CONCAT(first_name, ' ', last_name) AS name, role AS ptype, email
                FROM nato_users
                WHERE tenant_id = ? AND status = 'active'
                  AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)
                LIMIT 20
            ", [$this->tenantId, $like, $like, $like])->getResultArray();

        } else {
            // 'all' — merge users + students so the admin can reach anyone
            $users = $db->query("
                SELECT id, CONCAT(first_name, ' ', last_name) AS name, role AS ptype, email,
                       'user' AS participant_type
                FROM nato_users
                WHERE tenant_id = ? AND status = 'active'
                  AND id != ?
                  AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)
                LIMIT 15
            ", [$this->tenantId, $this->userId, $like, $like, $like])->getResultArray();

            $students = $db->query("
                SELECT id, CONCAT(first_name, ' ', last_name) AS name, 'student' AS ptype, parent_email AS email,
                       'student' AS participant_type
                FROM nato_students
                WHERE tenant_id = ? AND status = 'active'
                  AND (first_name LIKE ? OR last_name LIKE ? OR parent_email LIKE ?)
                LIMIT 15
            ", [$this->tenantId, $like, $like, $like])->getResultArray();

            $rows = array_merge($users, $students);
        }

        return $this->response->setJSON($rows);
    }

    // ── Load earlier messages (pagination) ──────────────────────────────────

    public function loadMore(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Access denied']);
        }
        $before = (int) $this->request->getGet('before');
        if ($before < 1) {
            return $this->response->setJSON(['ok' => false, 'error' => 'before required']);
        }
        $msgs = $this->msgModel->forConversation($id, $this->userId, 'user', 25, $before);
        foreach ($msgs as &$m) {
            $m['attachments'] = $this->msgModel->getAttachments((int) $m['id']);
        }
        return $this->response->setJSON([
            'ok'       => true,
            'messages' => $msgs,
            'has_more' => count($msgs) >= 25,
        ]);
    }

    // ── Unread badge count (for header bell) ────────────────────────────────

    public function unreadCount(): \CodeIgniter\HTTP\ResponseInterface
    {
        $count = $this->convModel->totalUnread($this->tenantId, $this->userId, 'user');
        return $this->response->setJSON(['count' => $count]);
    }

    // ── Broadcast list ───────────────────────────────────────────────────────

    public function broadcasts(): string
    {
        $broadcasts = $this->msgModel->getBroadcasts($this->tenantId);

        // E013.4 §2 — the composer offers a recipient group only when this user
        // may actually send to it, so the roles and feature flags behind
        // BatchCommunicationService decide the UI as well as the send.
        // Fetched here rather than in selectData(): the inbox has no use for
        // them and should not pay for the queries.
        $scopes = (new \App\Services\BatchCommunicationService($this->tenantId, $this->userId, $this->role))
                      ->availableScopes();

        return view('communication/broadcasts', array_merge($this->selectData(), [
            'title'      => 'Broadcasts',
            'portal'     => 'admin',
            'role'       => $this->role,
            'broadcasts' => $broadcasts,
            'settings'   => $this->msgModel->getSettings($this->tenantId),
            'scopes'     => $scopes,
            'events'     => isset($scopes['event'])
                ? (new \App\Models\NatoEventModel())->getEvents($this->tenantId, ['status' => 'upcoming'])
                : [],
            'products'   => isset($scopes['product'])
                ? (new \App\Models\ProductModel())->getForTenant($this->tenantId, ['status' => 'active'])
                : [],
        ]));
    }

    // ── Send a broadcast ─────────────────────────────────────────────────────

    public function sendBroadcast(): \CodeIgniter\HTTP\RedirectResponse
    {
        $title      = trim((string) $this->request->getPost('title'));
        $body       = trim((string) $this->request->getPost('body'));
        $targetType = $this->request->getPost('target_type') ?: 'all';
        $targetIds  = $this->request->getPost('target_ids') ? (array) $this->request->getPost('target_ids') : null;

        if (!$title || !$body) {
            return redirect()->back()->with('error', 'Title and message are required.');
        }

        // E013.4 §2 — "Event participants" and "Product assignees" are groups
        // whose members have to be looked up, and BatchCommunicationService
        // already owns those resolvers (plus their feature-flag and tenant
        // checks). Hand them over rather than teach the composer to resolve
        // them a second way; it calls straight back into sendBroadcast, so the
        // broadcast record and dispatch are identical either way.
        if (in_array($targetType, ['event', 'product'], true)) {
            $batch = new \App\Services\BatchCommunicationService($this->tenantId, $this->userId, $this->role);
            $r = $batch->send($targetType, $title, $body, ['scope_id' => (int) ($targetIds[0] ?? 0)]);

            return $r['ok']
                ? redirect()->to(base_url('admin/messages/broadcast'))->with('success', $r['message'])
                : redirect()->back()->withInput()->with('error', $r['error']);
        }

        $this->svc->sendBroadcast($this->tenantId, $this->userId, [
            'title'       => $title,
            'body'        => $body,
            'target_type' => $targetType,
            'target_ids'  => $targetIds,
        ]);

        return redirect()->to(base_url('admin/messages/broadcast'))->with('success', 'Broadcast sent successfully.');
    }
}
