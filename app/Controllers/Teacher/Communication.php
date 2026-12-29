<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;
use App\Models\ConversationModel;
use App\Models\MessageModel;
use App\Libraries\CommunicationService;

class Communication extends BaseController
{
    private ConversationModel    $convModel;
    private MessageModel         $msgModel;
    private CommunicationService $svc;
    private int $tenantId;
    private int $userId;

    public function __construct()
    {
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!$this->userId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel = new ConversationModel();
        $this->msgModel  = new MessageModel();
        $this->svc       = new CommunicationService();
    }

    public function index(): string
    {
        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->tenantId, $this->userId, 'user', $tab);
        return view('communication/inbox', [
            'title'             => 'Messages',
            'portal'            => 'teacher',
            'role'              => 'teacher',
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->tenantId),
            'activeConvId'      => null,
            'messages'          => [],
            'conv'              => null,
            'myParticipantId'   => $this->userId,
            'myParticipantType' => 'user',
        ]);
    }

    public function view(int $id): string
    {
        $conv = $this->convModel->getWithParticipants($id);
        if (!$conv || $conv['tenant_id'] != $this->tenantId
            || !$this->convModel->isParticipant($id, $this->userId, 'user')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel->markRead($id, $this->userId, 'user');
        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->tenantId, $this->userId, 'user', $tab);
        $msgs  = $this->msgModel->forConversation($id, $this->userId, 'user');
        foreach ($msgs as &$m) $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);

        return view('communication/inbox', [
            'title'             => 'Messages',
            'portal'            => 'teacher',
            'role'              => 'teacher',
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->tenantId),
            'activeConvId'      => $id,
            'messages'          => $msgs,
            'conv'              => $conv,
            'myParticipantId'   => $this->userId,
            'myParticipantType' => 'user',
        ]);
    }

    public function poll(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $since = $this->request->getGet('since') ?: date('Y-m-d H:i:s', time() - 30);
        $msgs  = $this->msgModel->pollSince($id, $since, $this->userId, 'user');
        foreach ($msgs as &$m) $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);
        $this->convModel->markRead($id, $this->userId, 'user');
        return $this->response->setJSON(['ok' => true, 'messages' => $msgs, 'ts' => date('Y-m-d H:i:s'), 'read' => $this->convModel->readUpTo($id, $this->userId, 'user')]);
    }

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
            return $this->response->setJSON(['ok' => false, 'error' => 'Empty message.']);
        }

        $msgId = $this->svc->sendMessage($this->tenantId, $id, $this->userId, 'user', $message, 'text', $parentId);

        if ($file && $file->isValid()) {
            $settings = $this->msgModel->getSettings($this->tenantId);
            $result   = $this->svc->attachFile($this->tenantId, $msgId, $file, $this->userId, 'user', $settings['max_attachment_mb']);
            if (!$result['ok']) {
                if (!$message) $this->msgModel->delete($msgId);
                return $this->response->setJSON(['ok' => false, 'error' => $result['error']]);
            }
        }

        $msg = $this->msgModel->find($msgId);
        $msg['attachments'] = $this->msgModel->getAttachments($msgId);
        return $this->response->setJSON(['ok' => true, 'message' => $msg]);
    }

    public function start(): \CodeIgniter\HTTP\RedirectResponse
    {
        $recipientId   = (int) $this->request->getPost('recipient_id');
        $recipientType = $this->request->getPost('recipient_type') ?: 'student';
        $message       = trim((string) $this->request->getPost('message'));
        if (!$message || !$recipientId) return redirect()->back()->with('error', 'Invalid request.');

        // V5.9.629 — the recipient must be an active member of this school
        $target = $this->svc->resolveForStaff($this->tenantId, $this->userId, $recipientId, $recipientType);
        if (! $target) return redirect()->back()->with('error', 'You cannot message this person. They are not active in your school.');
        $recipientType = $target['type'];

        $convId = $this->svc->startIndividual($this->tenantId, $this->userId, 'user', $recipientId, $recipientType);
        $msgId  = $this->svc->sendMessage($this->tenantId, $convId, $this->userId, 'user', $message);
        $notice = $this->svc->attachToNew($this->tenantId, $msgId, $this->request->getFile('attachment'), $this->userId, 'user');   // V5.9.627
        $to     = redirect()->to(base_url('teacher/messages/view/' . $convId));
        return $notice ? $to->with('error', $notice) : $to;
    }

    public function edit(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $text = trim((string) $this->request->getPost('message'));
        $ok   = $this->svc->editMessage($this->tenantId, $msgId, $this->userId, 'user', $text);
        return $this->response->setJSON(['ok' => $ok]);
    }

    public function delete(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $forAll = (bool) $this->request->getPost('for_all');
        $ok     = $this->svc->deleteMessage($this->tenantId, $msgId, $this->userId, 'user', $forAll);
        return $this->response->setJSON(['ok' => $ok]);
    }

    public function star(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $msg = $this->msgModel->find($msgId);
        if (!$msg || $msg['tenant_id'] != $this->tenantId) return $this->response->setJSON(['ok' => false]);
        $starred = $this->msgModel->toggleStar($msgId);
        return $this->response->setJSON(['ok' => true, 'starred' => $starred]);
    }

    public function markRead(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($this->convModel->isParticipant($id, $this->userId, 'user')) {
            $this->convModel->markRead($id, $this->userId, 'user');
        }
        return $this->response->setJSON(['ok' => true]);
    }

    public function archive(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->userId, 'user')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $conv = $this->convModel->find($id);
        $this->convModel->setArchived($id, !$conv['is_archived']);
        return $this->response->setJSON(['ok' => true]);
    }

    public function people(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q    = $this->request->getGet('q') ?: '';
        $type = $this->request->getGet('type') ?: 'student';
        $db   = \Config\Database::connect();
        $rows = [];

        if ($type === 'student' || $type === 'all') {   // V5.9.629 — 'all' = own students + school office
            $rows = $db->query("
                SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS name, 'student' AS ptype, s.parent_email AS email
                FROM nato_students s
                INNER JOIN nato_enrollments e ON e.student_id = s.id
                INNER JOIN nato_classes c ON c.id = e.class_id AND " . \App\Services\ClassTeacherService::teachesSql($this->userId) . "
                WHERE s.tenant_id = ? AND s.status = 'active'
                  AND (s.first_name LIKE ? OR s.last_name LIKE ?)
                GROUP BY s.id
                LIMIT 20
            ", [$this->tenantId, "%{$q}%", "%{$q}%"])->getResultArray();
        }
        if ($type !== 'student') {
            $rows = array_merge($db->query("
                SELECT id, CONCAT(first_name, ' ', last_name) AS name, role AS ptype, email
                FROM nato_users
                WHERE tenant_id = ? AND status = 'active'
                  AND role IN ('school_admin', 'staff')
                  AND (first_name LIKE ? OR last_name LIKE ?)
                LIMIT 20
            ", [$this->tenantId, "%{$q}%", "%{$q}%"])->getResultArray(), $rows);
        }

        return $this->response->setJSON($rows);
    }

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

    public function unreadCount(): \CodeIgniter\HTTP\ResponseInterface
    {
        $count = $this->convModel->totalUnread($this->tenantId, $this->userId, 'user');
        return $this->response->setJSON(['count' => $count]);
    }
}
