<?php

namespace App\Controllers\Parents;

use App\Models\ConversationModel;
use App\Models\MessageModel;
use App\Libraries\CommunicationService;

class Communication extends BaseParent
{
    private ConversationModel    $convModel;
    private MessageModel         $msgModel;
    private CommunicationService $svc;
    private int $parentId;  // nato_parent_accounts.id

    public function __construct()
    {
        parent::__construct();

        if (!$this->pEmail) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel = new ConversationModel();
        $this->msgModel  = new MessageModel();
        $this->svc       = new CommunicationService();

        // Resolve parent account ID from email + tenant
        $row = \Config\Database::connect()
            ->table('nato_parent_accounts')
            ->where('email', $this->pEmail)
            ->where('tenant_id', $this->pTenant)
            ->get()->getRowArray();

        $this->parentId = $row ? (int) $row['id'] : 0;
    }

    public function index(): string
    {
        if (!$this->parentId) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $settings = $this->msgModel->getSettings($this->pTenant);
        if (!$settings['allow_parent_messaging']) {
            return view('communication/inbox', [
                'title'             => 'Messages',
                'portal'            => 'parent',
                'role'              => 'parent',
                'conversations'     => [],
                'tab'               => 'inbox',
                'settings'          => $settings,
                'activeConvId'      => null,
                'messages'          => [],
                'conv'              => null,
                'disabled'          => true,
                'myParticipantId'   => $this->parentId,
                'myParticipantType' => 'parent',
            ]);
        }

        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->pTenant, $this->parentId, 'parent', $tab);
        return view('communication/inbox', [
            'title'             => 'Messages',
            'portal'            => 'parent',
            'role'              => 'parent',
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $settings,
            'activeConvId'      => null,
            'messages'          => [],
            'conv'              => null,
            'myParticipantId'   => $this->parentId,
            'myParticipantType' => 'parent',
        ]);
    }

    public function view(int $id): string
    {
        if (!$this->parentId) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        $conv = $this->convModel->getWithParticipants($id);
        if (!$conv || $conv['tenant_id'] != $this->pTenant
            || !$this->convModel->isParticipant($id, $this->parentId, 'parent')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->convModel->markRead($id, $this->parentId, 'parent');
        $tab   = $this->request->getGet('tab') ?: 'inbox';
        $convs = $this->convModel->getForParticipant($this->pTenant, $this->parentId, 'parent', $tab);
        $msgs  = $this->msgModel->forConversation($id, $this->parentId, 'parent');
        foreach ($msgs as &$m) $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);

        return view('communication/inbox', [
            'title'             => 'Messages',
            'portal'            => 'parent',
            'role'              => 'parent',
            'conversations'     => $convs,
            'tab'               => $tab,
            'settings'          => $this->msgModel->getSettings($this->pTenant),
            'activeConvId'      => $id,
            'messages'          => $msgs,
            'conv'              => $conv,
            'myParticipantId'   => $this->parentId,
            'myParticipantType' => 'parent',
        ]);
    }

    public function poll(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId || !$this->convModel->isParticipant($id, $this->parentId, 'parent')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $since = $this->request->getGet('since') ?: date('Y-m-d H:i:s', time() - 30);
        $msgs  = $this->msgModel->pollSince($id, $since, $this->parentId, 'parent');
        foreach ($msgs as &$m) $m['attachments'] = $this->msgModel->getAttachments((int)$m['id']);
        $this->convModel->markRead($id, $this->parentId, 'parent');
        return $this->response->setJSON(['ok' => true, 'messages' => $msgs, 'ts' => date('Y-m-d H:i:s'), 'read' => $this->convModel->readUpTo($id, $this->parentId, 'parent')]);
    }

    public function send(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId || !$this->convModel->isParticipant($id, $this->parentId, 'parent')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Not a participant.']);
        }
        $settings = $this->msgModel->getSettings($this->pTenant);
        if (!$settings['allow_parent_messaging']) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Parent messaging is disabled.']);
        }

        $message  = trim((string) $this->request->getPost('message'));
        $parentId = $this->request->getPost('parent_message_id') ? (int)$this->request->getPost('parent_message_id') : null;
        $file     = $this->request->getFile('attachment');

        // V5.9.628 — refuse a bad file before anything is saved (an oversized one also wipes the text)
        if ($error = $this->svc->uploadError($this->pTenant, $file)) {
            return $this->response->setJSON(['ok' => false, 'error' => $error]);
        }
        if ($message === '' && (!$file || !$file->isValid())) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Empty message.']);
        }

        $msgId = $this->svc->sendMessage($this->pTenant, $id, $this->parentId, 'parent', $message, 'text', $parentId);

        if ($file && $file->isValid()) {
            $result = $this->svc->attachFile($this->pTenant, $msgId, $file, $this->parentId, 'parent', $settings['max_attachment_mb']);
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
        if (!$this->parentId) return redirect()->back()->with('error', 'Session error.');

        $settings = $this->msgModel->getSettings($this->pTenant);
        if (!$settings['allow_parent_messaging']) {
            return redirect()->back()->with('error', 'Parent messaging is disabled.');
        }

        $recipientId   = (int) $this->request->getPost('recipient_id');
        $recipientType = $this->request->getPost('recipient_type') ?: 'user';
        $message       = trim((string) $this->request->getPost('message'));
        if (!$message || !$recipientId) return redirect()->back()->with('error', 'Invalid request.');

        // V4.6.001 — this path previously performed NO recipient validation at all:
        // recipient_id went straight from POST into startIndividual(), so a forged or
        // foreign id became a conversation participant. Fails closed now.
        $target = $this->svc->resolveRecipient($this->pTenant, $recipientId, $recipientType);
        if (!$target) {
            return redirect()->back()->with('error', 'Invalid recipient.');
        }
        $recipientType = $target['type'];

        $convId = $this->svc->startIndividual($this->pTenant, $this->parentId, 'parent', $recipientId, $recipientType);
        $msgId  = $this->svc->sendMessage($this->pTenant, $convId, $this->parentId, 'parent', $message);
        $notice = $this->svc->attachToNew($this->pTenant, $msgId, $this->request->getFile('attachment'), $this->parentId, 'parent');   // V5.9.627
        $to     = redirect()->to(base_url('parent/messages/view/' . $convId));
        return $notice ? $to->with('error', $notice) : $to;
    }

    public function edit(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId) return $this->response->setJSON(['ok' => false]);
        $text = trim((string) $this->request->getPost('message'));
        $ok   = $this->svc->editMessage($this->pTenant, $msgId, $this->parentId, 'parent', $text);
        return $this->response->setJSON(['ok' => $ok]);
    }

    public function delete(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId) return $this->response->setJSON(['ok' => false]);
        $forAll = (bool) $this->request->getPost('for_all');
        $ok     = $this->svc->deleteMessage($this->pTenant, $msgId, $this->parentId, 'parent', $forAll);
        return $this->response->setJSON(['ok' => $ok]);
    }

    public function star(int $msgId): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId) return $this->response->setJSON(['ok' => false]);
        $msg = $this->msgModel->find($msgId);
        if (!$msg || $msg['tenant_id'] != $this->pTenant) return $this->response->setJSON(['ok' => false]);
        $starred = $this->msgModel->toggleStar($msgId);
        return $this->response->setJSON(['ok' => true, 'starred' => $starred]);
    }

    public function markRead(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($this->parentId && $this->convModel->isParticipant($id, $this->parentId, 'parent')) {
            $this->convModel->markRead($id, $this->parentId, 'parent');
        }
        return $this->response->setJSON(['ok' => true]);
    }

    public function archive(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId || !$this->convModel->isParticipant($id, $this->parentId, 'parent')) {
            return $this->response->setJSON(['ok' => false]);
        }
        $conv = $this->convModel->find($id);
        $this->convModel->setArchived($id, !$conv['is_archived']);
        return $this->response->setJSON(['ok' => true]);
    }

    public function people(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q   = $this->request->getGet('q') ?: '';
        $db  = \Config\Database::connect();
        // Parents can only message teachers and school admin
        $rows = $db->query("
            SELECT id, CONCAT(first_name, ' ', last_name) AS name, role AS ptype, email
            FROM nato_users
            WHERE tenant_id = ? AND status = 'active'
              AND role IN ('teacher', 'asst_teacher', 'school_admin', 'staff', 'affiliate_admin')
              AND (first_name LIKE ? OR last_name LIKE ?)
            LIMIT 20
        ", [$this->pTenant, "%{$q}%", "%{$q}%"])->getResultArray();
        return $this->response->setJSON($rows);
    }

    public function loadMore(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!$this->parentId || !$this->convModel->isParticipant($id, $this->parentId, 'parent')) {
            return $this->response->setJSON(['ok' => false, 'error' => 'Access denied']);
        }
        $before = (int) $this->request->getGet('before');
        if ($before < 1) {
            return $this->response->setJSON(['ok' => false, 'error' => 'before required']);
        }
        $msgs = $this->msgModel->forConversation($id, $this->parentId, 'parent', 25, $before);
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
        $count = $this->parentId
            ? $this->convModel->totalUnread($this->pTenant, $this->parentId, 'parent')
            : 0;
        return $this->response->setJSON(['count' => $count]);
    }
}
