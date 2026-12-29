<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\ConversationModel;
use App\Models\MessageModel;
use App\Libraries\CommunicationService;

class Communication extends BaseController
{
    private ConversationModel    $convModel;
    private MessageModel         $msgModel;
    private CommunicationService $svc;
    private int    $tenantId;
    private int    $studentId;

    public function __construct()
    {
        $this->tenantId  = (int) session()->get('tenant_id');
        $this->studentId = (int) session()->get('user_id');  // student portal uses user_id for student id

        if (!$this->studentId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel = new ConversationModel();
        $this->msgModel  = new MessageModel();
        $this->svc       = new CommunicationService();
    }

    public function index(): string
    {
        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->tenantId, $this->studentId, 'student', $tab);
        return view('communication/inbox', [
            'title'             => 'Messages',
            'portal'            => 'student',
            'role'              => 'student',
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->tenantId),
            'activeConvId'      => null,
            'messages'          => [],
            'conv'              => null,
            'myParticipantId'   => $this->studentId,
            'myParticipantType' => 'student',
        ]);
    }

    public function view(int $id): string
    {
        $conv = $this->convModel->getWithParticipants($id);
        if (!$conv || $conv['tenant_id'] != $this->tenantId
            || !$this->convModel->isParticipant($id, $this->studentId, 'student')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel->markRead($id, $this->studentId, 'student');
        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->tenantId, $this->studentId, 'student', $tab);
        $msgs  = $this->msgModel->forConversation($id, $this->studentId, 'student');
        foreach ($msgs as &$m) $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);

        return view('communication/inbox', [
            'title'             => 'Messages',
            'portal'            => 'student',
            'role'              => 'student',
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->tenantId),
            'activeConvId'      => $id,
            'messages'          => $msgs,
            'conv'              => $conv,
            'myParticipantId'   => $this->studentId,
            'myParticipantType' => 'student',
        ]);
    }

    public function poll(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->studentId, 'student')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $since = $this->request->getGet('since') ?: date('Y-m-d H:i:s', time() - 30);
        $msgs  = $this->msgModel->pollSince($id, $since, $this->studentId, 'student');
        foreach ($msgs as &$m) $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);
        $this->convModel->markRead($id, $this->studentId, 'student');
        return $this->response->setJSON(['ok' => true, 'messages' => $msgs, 'ts' => date('Y-m-d H:i:s'), 'read' => $this->convModel->readUpTo($id, $this->studentId, 'student')]);
    }

    public function send(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->studentId, 'student')) {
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

        $settings = $this->msgModel->getSettings($this->tenantId);

        // Enforce per-role communication settings against every other participant
        if (!$settings['allow_student_to_student'] || !$settings['allow_student_to_teacher'] || !$settings['allow_student_to_admin']) {
            $participants = $this->convModel->getWithParticipants($id)['participants'] ?? [];
            foreach ($participants as $p) {
                // Skip self
                if ($p['participant_type'] === 'student' && (int)$p['participant_id'] === $this->studentId) continue;
                $targetRole = $p['role'] ?? $p['participant_type'];
                if (!$this->svc->canMessage($this->tenantId, $this->studentId, 'student', $targetRole)) {
                    return $this->response->setJSON(['ok' => false, 'error' => 'Messaging not permitted by school settings.']);
                }
            }
        }

        $msgId = $this->svc->sendMessage($this->tenantId, $id, $this->studentId, 'student', $message, 'text', $parentId);

        if ($file && $file->isValid()) {
            $result = $this->svc->attachFile($this->tenantId, $msgId, $file, $this->studentId, 'student', $settings['max_attachment_mb']);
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
        $recipientType = $this->request->getPost('recipient_type') ?: 'user';
        $message       = trim((string) $this->request->getPost('message'));
        if (!$message || !$recipientId) return redirect()->back()->with('error', 'Invalid request.');

        // V4.6.001 — validate the recipient server-side before doing anything else.
        // The old code defaulted $targetRole to 'school_admin' when the lookup
        // missed and carried on, so a forged or foreign recipient_id was accepted.
        // resolveRecipient() fails closed: exists + active + same tenant + allowed role.
        $target = $this->svc->resolveRecipient($this->tenantId, $recipientId, $recipientType);
        if (!$target) {
            return redirect()->back()->with('error', 'Invalid recipient.');
        }
        $recipientType = $target['type'];
        $targetRole    = $target['role'];

        if (!$this->svc->canMessage($this->tenantId, $this->studentId, 'student', $targetRole)) {
            return redirect()->back()->with('error', 'Messaging not permitted by school settings.');
        }

        $convId = $this->svc->startIndividual($this->tenantId, $this->studentId, 'student', $recipientId, $recipientType);
        $msgId  = $this->svc->sendMessage($this->tenantId, $convId, $this->studentId, 'student', $message);
        $notice = $this->svc->attachToNew($this->tenantId, $msgId, $this->request->getFile('attachment'), $this->studentId, 'student');   // V5.9.627
        $to     = redirect()->to(base_url('student/messages/view/' . $convId));
        return $notice ? $to->with('error', $notice) : $to;
    }

    public function edit(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $text = trim((string) $this->request->getPost('message'));
        $ok   = $this->svc->editMessage($this->tenantId, $msgId, $this->studentId, 'student', $text);
        return $this->response->setJSON(['ok' => $ok]);
    }

    public function delete(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        $forAll = (bool) $this->request->getPost('for_all');
        $ok     = $this->svc->deleteMessage($this->tenantId, $msgId, $this->studentId, 'student', $forAll);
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
        if ($this->convModel->isParticipant($id, $this->studentId, 'student')) {
            $this->convModel->markRead($id, $this->studentId, 'student');
        }
        return $this->response->setJSON(['ok' => true]);
    }

    public function archive(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->studentId, 'student')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $conv = $this->convModel->find($id);
        $this->convModel->setArchived($id, !$conv['is_archived']);
        return $this->response->setJSON(['ok' => true]);
    }

    public function people(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q        = $this->request->getGet('q') ?: '';
        $settings = $this->msgModel->getSettings($this->tenantId);
        $db       = \Config\Database::connect();

        $rows = $db->query("
            SELECT id, CONCAT(first_name, ' ', last_name) AS name, role AS ptype, email
            FROM nato_users
            WHERE tenant_id = ? AND status = 'active'
              AND role IN ('teacher', 'asst_teacher', 'school_admin', 'staff', 'affiliate_admin')
              AND (first_name LIKE ? OR last_name LIKE ?)
            LIMIT 20
        ", [$this->tenantId, "%{$q}%", "%{$q}%"])->getResultArray();

        if ($settings['allow_student_to_student']) {
            $students = $db->query("
                SELECT id, CONCAT(first_name, ' ', last_name) AS name, 'student' AS ptype, parent_email AS email
                FROM nato_students
                WHERE tenant_id = ? AND status = 'active' AND id != ?
                  AND (first_name LIKE ? OR last_name LIKE ?)
                LIMIT 20
            ", [$this->tenantId, $this->studentId, "%{$q}%", "%{$q}%"])->getResultArray();
            $rows = array_merge($rows, $students);
        }

        return $this->response->setJSON($rows);
    }

    public function loadMore(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->convModel->isParticipant($id, $this->studentId, 'student')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Access denied']);
        }
        $before = (int) $this->request->getGet('before');
        if ($before < 1) {
            return $this->response->setJSON(['ok' => false, 'error' => 'before required']);
        }
        $msgs = $this->msgModel->forConversation($id, $this->studentId, 'student', 25, $before);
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
        $count = $this->convModel->totalUnread($this->tenantId, $this->studentId, 'student');
        return $this->response->setJSON(['count' => $count]);
    }
}
