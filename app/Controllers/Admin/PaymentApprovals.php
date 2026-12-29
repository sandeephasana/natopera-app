<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Models\NotificationModel;
use App\Models\AuditModel;

/**
 * Finance Verification Center — review manual payments submitted by students.
 *
 *   Pending Verification  →  Approve (settles invoice)  |  Reject (reason)  |  Request more info
 */
class PaymentApprovals extends BaseController
{
    private PaymentModel $model;
    private string       $role;
    private int          $tenantId;
    private int          $userId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new PaymentModel();
    }

    // ── Verification queue ──────────────────────────────────────────────────

    public function index(): string
    {
        $filters  = ['search' => $this->request->getGet('search') ?: null];
        $pending  = $this->model->pendingVerifications($this->tenantId, $filters);
        $proofModel = new PaymentProofModel();

        // Attach proofs to each pending payment
        foreach ($pending as &$p) {
            $p['proofs'] = $proofModel->forPayment((int) $p['id']);
        }
        unset($p);

        return view('admin/payment_approvals/index', [
            'title'   => 'Manual Payment Approvals',
            'role'    => $this->role,
            'pending' => $pending,
            'filters' => $filters,
        ]);
    }

    // ── Serve an uploaded proof (scoped to tenant) ──────────────────────────

    public function proof(int $id)
    {
        // Tenant-scoped (school_admin / affiliate_admin / staff of the proof's tenant). The file itself is resolved and
        // served by PaymentProofModel::respond() — path-validated, nosniff, never cached — the same code path the
        // student and parent portals use for their own proofs.
        $proof = (new PaymentProofModel())->getScoped($id, $this->tenantId);
        if (!$proof) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return PaymentProofModel::respond($proof, $this->response);
    }

    // ── Approve ─────────────────────────────────────────────────────────────

    public function approve(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $p = $this->model->approve($id, $this->tenantId, $this->userId);
        if (!$p) {
            return redirect()->back()->with('error', 'Payment not found or already processed.');
        }

        $this->notifyStudent(
            (int) $p['student_id'],
            'Payment approved',
            'Your payment of $' . number_format((float) $p['amount'], 2) . ' has been approved and applied to your account.',
            'ri-checkbox-circle-line'
        );
        AuditModel::record('payment_approved', [
            'entity_type' => 'payment', 'entity_id' => $id,
            'description' => 'Approved manual payment $' . number_format((float) $p['amount'], 2),
        ]);
        // V1.2.000 — payment VERIFIED: full-screen celebration for the student + parents on their next
        // page view, toast for the approver. approve() returns null when already processed, so a
        // replayed approval never reaches here; the dedupe key guards the queue as well.
        (new \App\Services\CelebrationService())->paymentVerified($this->tenantId, $p, $this->userId);

        return redirect()->to(base_url('admin/payment-approvals'))
            ->with('success', 'Payment approved and applied to the invoice.');
    }

    // ── Reject (reason required) ────────────────────────────────────────────

    public function reject(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $reason = trim($this->request->getPost('reason') ?? '');
        if ($reason === '') {
            return redirect()->back()->with('error', 'A rejection reason is required.');
        }

        $p = $this->model->reject($id, $this->tenantId, $this->userId, $reason);
        if (!$p) {
            return redirect()->back()->with('error', 'Payment not found or already processed.');
        }

        $this->notifyStudent(
            (int) $p['student_id'],
            'Payment rejected',
            'Your payment of $' . number_format((float) $p['amount'], 2) . ' was rejected: ' . $reason
                . ' You can re-submit from your Fees page.',
            'ri-close-circle-line'
        );
        AuditModel::record('payment_rejected', [
            'entity_type' => 'payment', 'entity_id' => $id,
            'description' => 'Rejected manual payment $' . number_format((float) $p['amount'], 2) . ' — ' . $reason,
        ]);

        return redirect()->to(base_url('admin/payment-approvals'))
            ->with('success', 'Payment rejected and the student has been notified.');
    }

    // ── Request more information ────────────────────────────────────────────

    public function requestInfo(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $message = trim($this->request->getPost('message') ?? '');
        if ($message === '') {
            return redirect()->back()->with('error', 'Please enter the information you need.');
        }

        $p = $this->model->requestInfo($id, $this->tenantId, $this->userId, $message);
        if (!$p) {
            return redirect()->back()->with('error', 'Payment not found or already processed.');
        }

        $this->notifyStudent(
            (int) $p['student_id'],
            'More information needed',
            'The finance team needs more information about your $' . number_format((float) $p['amount'], 2)
                . ' payment: ' . $message,
            'ri-question-line'
        );
        AuditModel::record('payment_info_requested', [
            'entity_type' => 'payment', 'entity_id' => $id,
            'description' => 'Requested more info on manual payment #' . $id,
        ]);

        return redirect()->back()->with('success', 'Request sent to the student.');
    }

    // ── Helper ───────────────────────────────────────────────────────────

    private function notifyStudent(int $studentId, string $title, string $body, string $icon): void
    {
        // Students live in nato_students (NOT nato_users) → must write student_id.
        // Notifier::notifyStudent persists the in-app row with student_id AND emails
        // the student (+ parent BCC). Using NotificationModel::push with user_id here
        // would have mis-filed the row against a staff user id, so the student never
        // saw payment approvals/rejections in their bell.
        $parentEmail = \Config\Database::connect()->table('nato_students')
            ->select('parent_email')->where('id', $studentId)->get()->getRowArray()['parent_email'] ?? null;

        $html = '<p>' . esc($body) . '</p>'
            . '<p><a href="' . base_url('student/fees') . '" style="display:inline-block;background:#111111;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:700;">View My Fees</a></p>';

        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, $studentId, [
            'type'  => 'payment',
            'title' => $title,
            'body'  => $body,
            'link'  => 'student/fees',
            'icon'  => $icon,
        ], $html, array_filter([$parentEmail]));
    }
}
