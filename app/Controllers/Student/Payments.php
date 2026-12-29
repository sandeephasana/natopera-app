<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\StudentModel;
use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Models\NotificationModel;
use App\Models\TenantModel;
use App\Libraries\TenantPaymentGatewayService;

/**
 * Student / Parent self-service payments.
 *
 *  • Full or partial payment against an outstanding invoice (nato_orders).
 *  • Online  → routed through the SCHOOL's OWN gateway (TenantPaymentGatewayService),
 *              so fees land in the school/affiliate's account — never the Super Admin
 *              PayPal (which is subscription-only). PayPal uses a redirect+capture flow;
 *              other gateways use a simulated charge until their SDK is wired.
 *  • Manual  → proof upload required, lands in `pending_verification` for the
 *              school Finance team to approve/reject (see Admin\PaymentApprovals).
 */
class Payments extends BaseController
{
    /** Manual methods offered to students (US-based platform). */
    private const MANUAL_METHODS = [
        'cash'          => 'Cash',
        'cheque'        => 'Check',
        'bank_transfer' => 'Bank Transfer',
        'zelle'         => 'Zelle',
        'venmo'         => 'Venmo',
        'other'         => 'Other',
    ];

    private StudentModel $studentModel;
    private int          $userId;
    private int          $tenantId;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
        $this->userId       = (int) session()->get('user_id');
        $this->tenantId     = (int) session()->get('tenant_id');
    }

    // ── Payment form ──────────────────────────────────────────────────────

    public function pay(int $orderId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $order = $this->studentModel->getOrderForPayment($orderId, $this->userId);
        if (!$order) {
            return redirect()->to(base_url('student/fees'))->with('error', 'Invoice not found.');
        }
        if ((float) $order['due_amount'] <= 0) {
            return redirect()->to(base_url('student/fees'))->with('error', 'This invoice is already fully paid.');
        }

        return view('student/pay', [
            'title'          => 'Pay Invoice',
            'order'          => \App\Services\EventExpenseService::decorate([$order])[0],
            'manualMethods'  => self::MANUAL_METHODS,
            'gateways'       => $this->onlineOptions(),
            'maxUpload'      => $this->maxUploadMb(),
            'errors'         => session()->getFlashdata('errors') ?? [],
            'schoolPayment'  => (new TenantModel())->paymentDetails($this->tenantId),
        ]);
    }

    // ── Submit a payment ────────────────────────────────────────────────────

    public function submit(): \CodeIgniter\HTTP\RedirectResponse
    {
        $orderId = (int) $this->request->getPost('order_id');
        $order   = $this->studentModel->getOrderForPayment($orderId, $this->userId);
        if (!$order) {
            return redirect()->to(base_url('student/fees'))->with('error', 'Invoice not found.');
        }

        $due    = round((float) $order['due_amount'], 2);
        $amount = round((float) $this->request->getPost('amount'), 2);
        $method = (string) $this->request->getPost('method');

        // V3.6.000 — balance gate on the POST path. pay() already blocks opening
        // the form on a settled invoice, but a stale tab, a Back-then-resubmit or
        // a direct POST could still reach here after the balance reached zero.
        // Returning here means no payment row, no proof, no notification, no
        // receipt and no audit entry — every side-effect lives further down.
        // Covers negative due_amount (over-paid invoices) too.
        if ($due <= 0) {
            return redirect()->to(base_url('student/fees'))
                ->with('error', 'This invoice is already fully paid. No payment is due.');
        }

        // ── Validation ──────────────────────────────────────────────────────
        $rules = [
            'amount' => 'required|numeric|greater_than[0]',
            'method' => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($amount > $due + 0.001) {
            return redirect()->back()->withInput()
                ->with('errors', ['amount' => 'Amount cannot exceed the balance due ($' . number_format($due, 2) . ').']);
        }

        $isOnline     = in_array($method, PaymentModel::ONLINE_METHODS, true);
        $isManual     = array_key_exists($method, self::MANUAL_METHODS);
        if (!$isOnline && !$isManual) {
            return redirect()->back()->withInput()->with('errors', ['method' => 'Please choose a valid payment method.']);
        }

        $paymentType = ($amount + 0.001 >= $due) ? 'full' : 'partial';
        $payModel    = new PaymentModel();

        // ── Online payment → the SCHOOL's own gateway (never Super Admin) ──────
        if ($isOnline) {
            $tps = new TenantPaymentGatewayService($this->tenantId);
            if (!$tps->isConfigured()) {
                return redirect()->back()->withInput()
                    ->with('error', 'Online payments are not enabled by your school yet. Please choose a manual method.');
            }
            // Charge the tenant's actual gateway type, whatever the form said.
            $method = $tps->gatewayType();

            // Real PayPal → redirect to approval, capture on return (funds → school).
            if ($tps->isLive()) {
                session()->set('fee_intent', [
                    'order_id' => $orderId, 'amount' => $amount,
                    'method'   => $method,  'payment_type' => $paymentType,
                ]);
                $school = (string) (session()->get('tenant_name') ?: 'School');
                $invRef = $order['bill_id'] ?? ('Invoice #' . $orderId);
                try {
                    $o = $tps->createOrder($amount, 'USD',
                        base_url('student/payments/paypal-return'),
                        base_url('student/payments/paypal-cancel'),
                        $school . ' — Fee payment (' . $invRef . ')',
                        ['name' => $school . ' — Fee payment', 'description' => $invRef]);
                } catch (\Throwable $e) {
                    session()->remove('fee_intent');
                    $payModel->logFailed([
                        'tenant_id'  => $this->tenantId, 'order_id' => $orderId,
                        'student_id' => $this->userId,   'amount'   => $amount,
                        'method'     => $method,         'notes'    => 'PayPal create failed: ' . $e->getMessage(),
                    ]);
                    return redirect()->back()->withInput()->with('error', 'Could not start online checkout. Please try again.');
                }
                if (empty($o['approveUrl'])) {
                    session()->remove('fee_intent');
                    return redirect()->back()->withInput()->with('error', 'The gateway did not return an approval link.');
                }
                return redirect()->to($o['approveUrl']);   // → school's PayPal
            }

            // Other gateways (Stripe/Razorpay/PayU) → simulated charge for now.
            $result = $tps->simulateCharge($method, $amount);
            if (empty($result['success'])) {
                $payModel->logFailed([
                    'tenant_id'  => $this->tenantId, 'order_id' => $orderId,
                    'student_id' => $this->userId,   'amount'   => $amount,
                    'method'     => $method,         'notes'    => 'Gateway declined.',
                ]);
                return redirect()->back()->withInput()->with('error', 'Your payment was declined. Please try again.');
            }
            $this->settleOnline($order, $amount, $method, $paymentType, $result['reference']);
            return redirect()->to(base_url('student/fees'))
                ->with('success', 'Payment of $' . number_format($amount, 2) . ' received. Thank you!');
        }

        // ── Manual payment → require proof, queue for verification ──────────
        $proof = $this->request->getFile('proof');
        if (!$proof || !$proof->isValid()) {
            return redirect()->back()->withInput()
                ->with('errors', ['proof' => 'Please upload payment proof (JPG, PNG or PDF).']);
        }
        $ext = strtolower($proof->getExtension() ?: '');
        if (!in_array($ext, PaymentProofModel::ALLOWED_EXT, true)) {
            return redirect()->back()->withInput()
                ->with('errors', ['proof' => 'Proof must be a JPG, JPEG, PNG or PDF file.']);
        }
        if ($proof->getSize() > $this->maxUploadMb() * 1024 * 1024) {
            return redirect()->back()->withInput()
                ->with('errors', ['proof' => 'File is too large (max ' . $this->maxUploadMb() . ' MB).']);
        }

        $paymentId = $payModel->submitManual([
            'tenant_id'       => $this->tenantId,
            'order_id'        => $orderId,
            'student_id'      => $this->userId,
            'amount'          => $amount,
            'payment_type'    => $paymentType,
            'method'          => $method,
            'transaction_ref' => trim($this->request->getPost('transaction_ref') ?? '') ?: null,
            'paid_at'         => $this->request->getPost('payment_date')
                ? date('Y-m-d H:i:s', strtotime($this->request->getPost('payment_date')))
                : date('Y-m-d H:i:s'),
            'recorded_by'     => $this->userId,
            'notes'           => trim($this->request->getPost('notes') ?? '') ?: null,
        ]);

        // V3.4.000 — duplicate submission (double-click / retry). The payment is
        // already queued, so stop here: no second proof, no second notification,
        // no second receipt, no second audit row. Approval workflow untouched.
        if ($payModel->lastSubmitWasDuplicate) {
            return redirect()->to(base_url('student/fees'))
                ->with('success', 'This payment of $' . number_format($amount, 2)
                    . ' has already been submitted and is pending verification by the school finance team. '
                    . 'We have not created a second payment.');
        }

        (new PaymentProofModel())->store([
            'tenant_id'  => $this->tenantId,
            'payment_id' => $paymentId,
            'student_id' => $this->userId,
            'order_id'   => $orderId,
        ], $proof);

        $this->notifyFinance(
            $order,
            'Manual payment — verification required',
            $this->studentName() . ' submitted a manual payment of $' . number_format($amount, 2)
                . ' via ' . self::MANUAL_METHODS[$method] . $this->invoiceLabel($order) . '. Verification required.',
            'pending'
        );
        $this->emailReceipt($order, $amount, $method, 'pending');
        \App\Models\AuditModel::record('payment_submitted', [
            'entity_type' => 'order', 'entity_id' => $orderId,
            'description' => 'Manual payment $' . number_format($amount, 2) . ' via ' . $method . ' awaiting verification',
        ]);
        // V1.2.000 — submission acknowledgement only (NOT a confirmed payment → toast, no confetti).
        (new \App\Services\CelebrationService())->paymentSubmitted($this->tenantId, $paymentId, $amount, 'student', $this->userId, $order, $method);

        return redirect()->to(base_url('student/fees'))
            ->with('success', 'Your payment of $' . number_format($amount, 2)
                . ' was submitted and is pending verification by the school finance team.');
    }

    // ── PayPal redirect return (school gateway) ─────────────────────────────

    /** School-gateway PayPal sends the buyer back here (?token=ORDER_ID) → capture + settle. */
    public function paypalReturn(): \CodeIgniter\HTTP\RedirectResponse
    {
        $orderId = (string) $this->request->getGet('token');
        $intent  = session()->get('fee_intent');
        if ($orderId === '' || !$intent) {
            return redirect()->to(base_url('student/fees'))->with('error', 'Your payment session expired. Please try again.');
        }
        // Re-load + re-validate the invoice (it must still owe at least this much).
        $order = $this->studentModel->getOrderForPayment((int) $intent['order_id'], $this->userId);
        if (!$order) {
            session()->remove('fee_intent');
            return redirect()->to(base_url('student/fees'))->with('error', 'Invoice not found.');
        }
        $amount = round((float) $intent['amount'], 2);
        if ($amount > round((float) $order['due_amount'], 2) + 0.001) {
            session()->remove('fee_intent');
            return redirect()->to(base_url('student/fees'))->with('error', 'This invoice balance changed. Please review and pay again.');
        }

        try {
            $cap = (new TenantPaymentGatewayService($this->tenantId))->capture($orderId);
        } catch (\Throwable $e) {
            log_message('error', 'Student fee PayPal capture failed: ' . $e->getMessage());
            return redirect()->to(base_url('student/fees'))->with('error', 'We could not confirm your payment. If you were charged, contact your school.');
        }
        if (empty($cap['success'])) {
            return redirect()->to(base_url('student/fees'))->with('error', 'Payment was not completed (status: ' . $cap['status'] . ').');
        }

        session()->remove('fee_intent');
        $this->settleOnline($order, $amount, (string) $intent['method'], (string) $intent['payment_type'], $cap['reference']);
        return redirect()->to(base_url('student/fees'))
            ->with('success', 'Payment of $' . number_format($amount, 2) . ' received. Thank you!');
    }

    public function paypalCancel(): \CodeIgniter\HTTP\RedirectResponse
    {
        session()->remove('fee_intent');
        return redirect()->to(base_url('student/fees'))->with('error', 'Online payment was cancelled.');
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** Record a settled online payment + notify finance + email receipt + audit. */
    private function settleOnline(array $order, float $amount, string $method, string $paymentType, ?string $reference): void
    {
        $paymentId = (new PaymentModel())->recordPayment([
            'tenant_id'       => $this->tenantId,
            'order_id'        => (int) $order['id'],
            'student_id'      => $this->userId,
            'amount'          => $amount,
            'payment_type'    => $paymentType,
            'method'          => $method,
            'transaction_ref' => $reference,
            'status'          => 'completed',
            'recorded_by'     => $this->userId,
            'notes'           => 'Online payment by student (school gateway).',
        ]);

        $this->notifyFinance(
            $order,
            'Payment received',
            $this->studentName() . ' paid $' . number_format($amount, 2) . ' online' . $this->invoiceLabel($order) . '.',
            'completed'
        );
        $this->emailReceipt($order, $amount, $method, 'completed');
        \App\Models\AuditModel::record('payment_recorded', [
            'entity_type' => 'order', 'entity_id' => (int) $order['id'],
            'description' => 'Online student payment $' . number_format($amount, 2) . ' via ' . $method,
        ]);
        // V1.2.000 — CONFIRMED online payment (gateway success / PayPal capture) → full-screen celebration
        // for the payer on the fees page they are redirected to. Keyed by payment id, so a retried
        // callback can never queue a second one; the browser acknowledges it once shown.
        (new \App\Services\CelebrationService())->paymentConfirmedOnline(
            $this->tenantId, $paymentId, $order, $amount, 'student', $this->userId, $this->userId, $reference, $method
        );
    }

    /** Online options for the pay view — the school's single active gateway, or none. */
    private function onlineOptions(): array
    {
        $tps = new TenantPaymentGatewayService($this->tenantId);
        $type = $tps->gatewayType();
        if (!$type) {
            return [];
        }
        $labels = ['paypal' => 'PayPal', 'stripe' => 'Card (Stripe)', 'razorpay' => 'Razorpay', 'payu' => 'PayU'];
        $icons  = ['paypal' => 'ri-paypal-line', 'stripe' => 'ri-bank-card-line', 'razorpay' => 'ri-currency-line', 'payu' => 'ri-wallet-3-line'];
        return [[
            'method' => $type,
            'label'  => $labels[$type] ?? ucfirst($type),
            'icon'   => $icons[$type] ?? 'ri-secure-payment-line',
        ]];
    }

    /** In-app + email notification to every active admin/finance user of the tenant. */
    private function notifyFinance(array $order, string $title, string $body, string $state): void
    {
        $users = (new \App\Models\NatoUserModel())->builder()
            ->select('id, email')
            ->where('tenant_id', $this->tenantId)
            ->whereIn('role', ['school_admin', 'affiliate_admin', 'staff'])
            ->where('status', 'active')
            ->get()->getResultArray();
        if (!$users) return;

        $link = $state === 'pending' ? 'admin/payment-approvals' : 'admin/payments';

        (new NotificationModel())->pushBulk(array_column($users, 'id'), [
            'tenant_id' => $this->tenantId,
            'type'      => 'payment',
            'title'     => $title,
            'body'      => $body,
            'link'      => $link,
            'icon'      => $state === 'pending' ? 'ri-time-line' : 'ri-money-dollar-circle-line',
        ]);

        // Best-effort email (no-op if Brevo isn't configured).
        $emails = array_filter(array_column($users, 'email'));
        if ($emails) {
            $brand = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
            $html  = \App\Libraries\EmailTemplate::build([
                'school' => $brand, 'title' => $title, 'intro' => esc($body),
                'cta' => ['label' => 'Open in ' . $brand['name'], 'url' => base_url($link)],
            ]);
            try { (new \App\Libraries\EmailService())->send(array_values($emails), $title, $html, ['wrap' => false]); }
            catch (\Throwable $e) { log_message('error', 'Finance email failed: ' . $e->getMessage()); }
        }
    }

    private function studentName(): string
    {
        return trim((string) session()->get('user_name')) ?: 'A student';
    }

    /** Email a payment receipt / submission confirmation to the student (+ parent BCC). */
    private function emailReceipt(array $order, float $amount, string $method, string $state): void
    {
        // V2.0.012: students have no email — the receipt goes to the parent only.
        $stu = \Config\Database::connect()->table('nato_students')
            ->select('parent_email')->where('id', $this->userId)->get()->getRowArray();
        $to = array_filter([$stu['parent_email'] ?? null]);
        if (!$to) return;

        $brand   = \App\Libraries\EmailTemplate::brandFor($this->tenantId);
        $method  = ucwords(str_replace('_', ' ', $method));
        $ref     = $order['bill_id'] ?? ('#' . $order['id']);
        $done    = $state === 'completed';
        $html = \App\Libraries\EmailTemplate::build([
            'school'    => $brand,
            'title'     => $done ? 'Payment received' : 'Payment submitted',
            'panel'     => $done
                ? '<strong style="color:#059669;">✓ Payment received</strong> — thank you!'
                : '<strong style="color:#d97706;">⏳ Pending verification</strong> — your payment was submitted and the finance team will verify it shortly.',
            'rows'      => [
                'Amount'  => '<strong>$' . number_format($amount, 2) . '</strong>',
                'Method'  => esc($method),
                'Invoice' => esc($ref),
                'Date'    => format_datetime('now'),
            ],
            'cta'       => ['label' => 'View My Fees', 'url' => base_url('student/fees')],
            // V3.3.000 — standard identity block. Recipient ($to) is unchanged.
            'identity'  => (int) $this->userId,
            'note'      => 'Keep this email as your record. This is an automated receipt.',
            'preheader' => ($done ? 'Receipt for $' : 'Payment submitted: $') . number_format($amount, 2),
        ]);
        $subject = ($done ? 'Payment receipt — ' : 'Payment submitted — ') . $brand['name'];
        try { (new \App\Libraries\EmailService())->send($to, $subject, $html, ['wrap' => false, 'bcc' => array_filter([$stu['parent_email'] ?? null])]); }
        catch (\Throwable $e) { log_message('error', 'Payment receipt email failed: ' . $e->getMessage()); }
    }

    private function invoiceLabel(array $order): string
    {
        if (!empty($order['bill_id'])) return ' towards ' . $order['bill_id'];
        if (!empty($order['class_name'])) return ' towards ' . $order['class_name'];
        return '';
    }

    private function maxUploadMb(): int
    {
        return (int) (env('PAYMENT_PROOF_MAX_MB') ?: 5);
    }
    /** GET student/payments/proof/{id} — the signed-in student's OWN proof, streamed through the shared validated responder. */
    public function proof(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $proof = (new PaymentProofModel())->getForStudent($id, $this->tenantId, $this->userId);
        if (!$proof) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return PaymentProofModel::respond($proof, $this->response);
    }
}
