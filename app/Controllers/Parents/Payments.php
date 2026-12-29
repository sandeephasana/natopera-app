<?php

namespace App\Controllers\Parents;

use App\Models\PaymentModel;
use App\Models\PaymentProofModel;
use App\Models\NotificationModel;
use App\Libraries\TenantPaymentGatewayService;

/**
 * Parent payments. A parent can pay any invoice belonging to one of their
 * children — full or partial, online (instant) or manual (proof → verification).
 * Authorization is by parent→child ownership; the payment is recorded against
 * the CHILD (student_id from the order), not the parent.
 *
 * Online fees go through the CHILD'S SCHOOL gateway (TenantPaymentGatewayService),
 * so money lands in the school/affiliate account — never the Super Admin PayPal.
 */
class Payments extends BaseParent
{
    private const MANUAL_METHODS = [
        'cash'          => 'Cash',
        'cheque'        => 'Check',
        'bank_transfer' => 'Bank Transfer',
        'zelle'         => 'Zelle',
        'venmo'         => 'Venmo',
        'other'         => 'Other',
    ];

    public function pay(int $orderId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $order = $this->pm->ownedOrder($this->pEmail, $this->pTenant, $orderId);
        if (!$order) {
            return redirect()->to(base_url('parent/fees'))->with('error', 'Invoice not found for your children.');
        }
        if ((float) $order['due_amount'] <= 0) {
            return redirect()->to(base_url('parent/fees'))->with('error', 'This invoice is already fully paid.');
        }

        return view('student/pay', [
            'title'         => 'Pay Invoice — ' . ($order['student_name'] ?? ''),
            'order'         => \App\Services\EventExpenseService::decorate([$order])[0],
            'manualMethods' => self::MANUAL_METHODS,
            'gateways'      => $this->onlineOptions(),
            'maxUpload'     => $this->maxUploadMb(),
            'schoolPayment' => (new \App\Models\TenantModel())->paymentDetails($this->pTenant),
            'errors'        => session()->getFlashdata('errors') ?? [],
            // reuse the student pay view inside the parent shell
            'payLayout'     => 'layouts/parent',
            'payBack'       => 'parent/fees',
            'paySubmit'     => 'parent/pay/submit',
        ]);
    }

    public function submit(): \CodeIgniter\HTTP\RedirectResponse
    {
        $orderId = (int) $this->request->getPost('order_id');
        $order   = $this->pm->ownedOrder($this->pEmail, $this->pTenant, $orderId);
        if (!$order) {
            return redirect()->to(base_url('parent/fees'))->with('error', 'Invoice not found for your children.');
        }
        $childId = (int) $order['student_id'];

        $due    = round((float) $order['due_amount'], 2);
        $amount = round((float) $this->request->getPost('amount'), 2);
        $method = (string) $this->request->getPost('method');

        // V3.6.000 — balance gate on the POST path (same guard as the student
        // portal). Returns before every side-effect: no payment row, no proof,
        // no notification, no receipt, no audit entry.
        if ($due <= 0) {
            return redirect()->to(base_url('parent/fees'))
                ->with('error', 'This invoice is already fully paid. No payment is due.');
        }

        if (!$this->validate(['amount' => 'required|numeric|greater_than[0]', 'method' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($amount > $due + 0.001) {
            return redirect()->back()->withInput()->with('errors', ['amount' => 'Amount cannot exceed the balance due ($' . number_format($due, 2) . ').']);
        }

        $isOnline = in_array($method, PaymentModel::ONLINE_METHODS, true);
        $isManual = array_key_exists($method, self::MANUAL_METHODS);
        if (!$isOnline && !$isManual) {
            return redirect()->back()->withInput()->with('errors', ['method' => 'Please choose a valid payment method.']);
        }

        $paymentType = ($amount + 0.001 >= $due) ? 'full' : 'partial';
        $payModel    = new PaymentModel();
        $payer       = 'Parent (' . $this->pEmail . ')';

        // ── Online → the CHILD'S SCHOOL gateway (never Super Admin) ──
        if ($isOnline) {
            $tps = new TenantPaymentGatewayService($this->pTenant);
            if (!$tps->isConfigured()) {
                return redirect()->back()->withInput()->with('error', 'Online payments are not enabled by this school yet. Please choose a manual method.');
            }
            $method = $tps->gatewayType();

            // Real PayPal → redirect + capture (funds → school).
            if ($tps->isLive()) {
                session()->set('fee_intent', [
                    'order_id' => $orderId, 'child_id' => $childId, 'amount' => $amount,
                    'method'   => $method,  'payment_type' => $paymentType,
                ]);
                $school = \App\Libraries\EmailTemplate::brandFor($this->pTenant)['name'] ?? 'School';
                $invRef = $order['bill_id'] ?? ('Invoice #' . $orderId);
                $childName = $order['student_name'] ?? 'student';
                try {
                    $o = $tps->createOrder($amount, 'USD',
                        base_url('parent/payments/paypal-return'),
                        base_url('parent/payments/paypal-cancel'),
                        $school . ' — Fee for ' . $childName . ' (' . $invRef . ')',
                        ['name' => $school . ' — Fee payment', 'description' => $childName . ' · ' . $invRef]);
                } catch (\Throwable $e) {
                    session()->remove('fee_intent');
                    $payModel->logFailed(['tenant_id' => $this->pTenant, 'order_id' => $orderId, 'student_id' => $childId, 'amount' => $amount, 'method' => $method, 'notes' => 'PayPal create failed: ' . $e->getMessage()]);
                    return redirect()->back()->withInput()->with('error', 'Could not start online checkout. Please try again.');
                }
                if (empty($o['approveUrl'])) {
                    session()->remove('fee_intent');
                    return redirect()->back()->withInput()->with('error', 'The gateway did not return an approval link.');
                }
                return redirect()->to($o['approveUrl']);
            }

            // Other gateways → simulated for now.
            $result = $tps->simulateCharge($method, $amount);
            if (empty($result['success'])) {
                $payModel->logFailed(['tenant_id' => $this->pTenant, 'order_id' => $orderId, 'student_id' => $childId, 'amount' => $amount, 'method' => $method, 'notes' => 'Gateway declined.']);
                return redirect()->back()->withInput()->with('error', 'Your payment was declined. Please try again.');
            }
            $this->settleOnline($order, $childId, $amount, $method, $paymentType, $result['reference']);
            return redirect()->to(base_url('parent/fees'))->with('success', 'Payment of $' . number_format($amount, 2) . ' received. Thank you!');
        }

        // ── Manual → proof + verification ──
        $proof = $this->request->getFile('proof');
        if (!$proof || !$proof->isValid()) {
            return redirect()->back()->withInput()->with('errors', ['proof' => 'Please upload payment proof (JPG, PNG or PDF).']);
        }
        if (!in_array(strtolower($proof->getExtension() ?: ''), PaymentProofModel::ALLOWED_EXT, true)) {
            return redirect()->back()->withInput()->with('errors', ['proof' => 'Proof must be a JPG, JPEG, PNG or PDF file.']);
        }
        if ($proof->getSize() > $this->maxUploadMb() * 1024 * 1024) {
            return redirect()->back()->withInput()->with('errors', ['proof' => 'File is too large (max ' . $this->maxUploadMb() . ' MB).']);
        }

        $paymentId = $payModel->submitManual([
            'tenant_id' => $this->pTenant, 'order_id' => $orderId, 'student_id' => $childId,
            'amount' => $amount, 'payment_type' => $paymentType, 'method' => $method,
            'transaction_ref' => trim($this->request->getPost('transaction_ref') ?? '') ?: null,
            'paid_at' => $this->request->getPost('payment_date') ? date('Y-m-d H:i:s', strtotime($this->request->getPost('payment_date'))) : date('Y-m-d H:i:s'),
            'recorded_by' => null, 'notes' => trim($this->request->getPost('notes') ?? '') ?: ('Submitted by ' . $payer),
        ]);
        // V3.4.000 — duplicate submission (double-click / retry). Already queued,
        // so stop before the one-per-submission side-effects. Same guard as the
        // student portal; both share PaymentModel::submitManual().
        if ($payModel->lastSubmitWasDuplicate) {
            return redirect()->to(base_url('parent/fees'))
                ->with('success', 'This payment of $' . number_format($amount, 2)
                    . ' has already been submitted and is pending verification by the school finance team. '
                    . 'We have not created a second payment.');
        }

        (new PaymentProofModel())->store(['tenant_id' => $this->pTenant, 'payment_id' => $paymentId, 'student_id' => $childId, 'order_id' => $orderId], $proof);

        $this->notifyFinance($order, 'Manual payment — verification required',
            $payer . ' submitted a manual payment of $' . number_format($amount, 2) . ' via ' . self::MANUAL_METHODS[$method] . ' for ' . ($order['student_name'] ?? 'a student') . $this->invoiceLabel($order) . '. Verification required.', 'pending');
        $this->emailReceipt($order, $childId, $amount, $method, 'pending');
        \App\Models\AuditModel::record('payment_submitted', ['entity_type' => 'order', 'entity_id' => $orderId, 'description' => 'Manual parent payment $' . number_format($amount, 2) . ' via ' . $method . ' awaiting verification']);
        // V1.2.000 — submission acknowledgement only (NOT a confirmed payment → toast, no confetti).
        (new \App\Services\CelebrationService())->paymentSubmitted($this->pTenant, $paymentId, $amount, 'parent', (int) session()->get('parent_account_id'), $order, $method);

        return redirect()->to(base_url('parent/fees'))->with('success', 'Your payment of $' . number_format($amount, 2) . ' was submitted and is pending verification by the school finance team.');
    }

    // ── PayPal redirect return (school gateway) ──
    public function paypalReturn(): \CodeIgniter\HTTP\RedirectResponse
    {
        $orderId = (string) $this->request->getGet('token');
        $intent  = session()->get('fee_intent');
        if ($orderId === '' || !$intent) {
            return redirect()->to(base_url('parent/fees'))->with('error', 'Your payment session expired. Please try again.');
        }
        $order = $this->pm->ownedOrder($this->pEmail, $this->pTenant, (int) $intent['order_id']);
        if (!$order) {
            session()->remove('fee_intent');
            return redirect()->to(base_url('parent/fees'))->with('error', 'Invoice not found for your children.');
        }
        $childId = (int) $order['student_id'];
        $amount  = round((float) $intent['amount'], 2);
        if ($amount > round((float) $order['due_amount'], 2) + 0.001) {
            session()->remove('fee_intent');
            return redirect()->to(base_url('parent/fees'))->with('error', 'This invoice balance changed. Please review and pay again.');
        }

        try {
            $cap = (new TenantPaymentGatewayService($this->pTenant))->capture($orderId);
        } catch (\Throwable $e) {
            log_message('error', 'Parent fee PayPal capture failed: ' . $e->getMessage());
            return redirect()->to(base_url('parent/fees'))->with('error', 'We could not confirm your payment. If you were charged, contact the school.');
        }
        if (empty($cap['success'])) {
            return redirect()->to(base_url('parent/fees'))->with('error', 'Payment was not completed (status: ' . $cap['status'] . ').');
        }

        session()->remove('fee_intent');
        $this->settleOnline($order, $childId, $amount, (string) $intent['method'], (string) $intent['payment_type'], $cap['reference']);
        return redirect()->to(base_url('parent/fees'))->with('success', 'Payment of $' . number_format($amount, 2) . ' received. Thank you!');
    }

    public function paypalCancel(): \CodeIgniter\HTTP\RedirectResponse
    {
        session()->remove('fee_intent');
        return redirect()->to(base_url('parent/fees'))->with('error', 'Online payment was cancelled.');
    }

    // ── helpers (mirror Student\Payments) ──

    /** Record a settled online payment for a child + notify finance + receipt + audit. */
    private function settleOnline(array $order, int $childId, float $amount, string $method, string $paymentType, ?string $reference): void
    {
        $payer = 'Parent (' . $this->pEmail . ')';
        $paymentId = (new PaymentModel())->recordPayment([
            'tenant_id' => $this->pTenant, 'order_id' => (int) $order['id'], 'student_id' => $childId,
            'amount' => $amount, 'payment_type' => $paymentType, 'method' => $method,
            'transaction_ref' => $reference, 'status' => 'completed',
            'recorded_by' => null, 'notes' => 'Online payment by ' . $payer . ' (school gateway).',
        ]);
        $this->notifyFinance($order, 'Payment received', $payer . ' paid $' . number_format($amount, 2) . ' online for ' . ($order['student_name'] ?? 'a student') . $this->invoiceLabel($order) . '.', 'completed');
        $this->emailReceipt($order, $childId, $amount, $method, 'completed');
        \App\Models\AuditModel::record('payment_recorded', ['entity_type' => 'order', 'entity_id' => (int) $order['id'], 'description' => 'Online parent payment $' . number_format($amount, 2) . ' via ' . $method]);
        // V1.2.000 — CONFIRMED online payment → full-screen celebration for the paying parent (child gets a burst).
        (new \App\Services\CelebrationService())->paymentConfirmedOnline(
            $this->pTenant, $paymentId, $order, $amount, 'parent', (int) session()->get('parent_account_id'), $childId, $reference, $method
        );
    }

    /** Online options for the pay view — the school's single active gateway, or none. */
    private function onlineOptions(): array
    {
        $type = (new TenantPaymentGatewayService($this->pTenant))->gatewayType();
        if (!$type) {
            return [];
        }
        $labels = ['paypal' => 'PayPal', 'stripe' => 'Card (Stripe)', 'razorpay' => 'Razorpay', 'payu' => 'PayU'];
        $icons  = ['paypal' => 'ri-paypal-line', 'stripe' => 'ri-bank-card-line', 'razorpay' => 'ri-currency-line', 'payu' => 'ri-wallet-3-line'];
        return [['method' => $type, 'label' => $labels[$type] ?? ucfirst($type), 'icon' => $icons[$type] ?? 'ri-secure-payment-line']];
    }

    private function notifyFinance(array $order, string $title, string $body, string $state): void
    {
        $users = (new \App\Models\NatoUserModel())->builder()
            ->select('id, email')->where('tenant_id', $this->pTenant)
            ->whereIn('role', ['school_admin', 'affiliate_admin', 'staff'])->where('status', 'active')
            ->get()->getResultArray();
        if (!$users) return;
        $link = $state === 'pending' ? 'admin/payment-approvals' : 'admin/payments';
        (new NotificationModel())->pushBulk(array_column($users, 'id'), [
            'tenant_id' => $this->pTenant, 'type' => 'payment', 'title' => $title, 'body' => $body,
            'link' => $link, 'icon' => $state === 'pending' ? 'ri-time-line' : 'ri-money-dollar-circle-line',
        ]);
        $emails = array_filter(array_column($users, 'email'));
        if ($emails) {
            $brand = \App\Libraries\EmailTemplate::brandFor($this->pTenant);
            $html  = \App\Libraries\EmailTemplate::build([
                'school' => $brand, 'title' => $title, 'intro' => esc($body),
                'cta' => ['label' => 'Open in ' . $brand['name'], 'url' => base_url($link)],
            ]);
            try { (new \App\Libraries\EmailService())->send(array_values($emails), $title, $html, ['wrap' => false]); }
            catch (\Throwable $e) { log_message('error', 'Finance email failed: ' . $e->getMessage()); }
        }
    }

    private function invoiceLabel(array $order): string
    {
        if (!empty($order['bill_id']))    return ' towards ' . $order['bill_id'];
        if (!empty($order['class_name'])) return ' towards ' . $order['class_name'];
        return '';
    }

    /** Email a receipt to the parent (+ child BCC). */
    private function emailReceipt(array $order, int $childId, float $amount, string $method, string $state): void
    {
        $to = array_filter([$this->pEmail]);
        if (!$to) return;
        $childEmail = \Config\Database::connect()->table('nato_students')->select('parent_email')->where('id', $childId)->get()->getRowArray()['parent_email'] ?? null;

        $brand   = \App\Libraries\EmailTemplate::brandFor($this->pTenant);
        $method  = ucwords(str_replace('_', ' ', $method));
        $ref     = $order['bill_id'] ?? ('#' . $order['id']);
        $done    = $state === 'completed';
        $child   = esc($order['student_name'] ?? 'your child');
        $html = \App\Libraries\EmailTemplate::build([
            'school'    => $brand,
            'title'     => $done ? 'Payment received' : 'Payment submitted',
            'panel'     => $done
                ? '<strong style="color:#059669;">✓ Payment received</strong> for <strong>' . $child . '</strong> — thank you!'
                : '<strong style="color:#d97706;">⏳ Pending verification</strong> — your payment for <strong>' . $child . '</strong> will be verified shortly.',
            'rows'      => [
                // 'Student' moved into the standard identity block below (V3.3.000).
                'Amount'  => '<strong>$' . number_format($amount, 2) . '</strong>',
                'Method'  => esc($method),
                'Invoice' => esc($ref),
                'Date'    => format_datetime('now'),
            ],
            'cta'       => ['label' => 'View Family Fees', 'url' => base_url('parent/fees')],
            // V3.3.000 — identifies WHICH child this receipt is for. Recipient
            // ($to = the parent account email) is unchanged.
            'identity'  => $childId,
            'note'      => 'Keep this email as your record. This is an automated receipt.',
            'preheader' => ($done ? 'Receipt for $' : 'Payment submitted: $') . number_format($amount, 2),
        ]);
        $subject = ($done ? 'Payment receipt — ' : 'Payment submitted — ') . $brand['name'];
        try { (new \App\Libraries\EmailService())->send($to, $subject, $html, ['wrap' => false, 'bcc' => array_filter([$childEmail])]); }
        catch (\Throwable $e) { log_message('error', 'Parent receipt email failed: ' . $e->getMessage()); }
    }

    private function maxUploadMb(): int { return (int) (env('PAYMENT_PROOF_MAX_MB') ?: 5); }
    /** GET parent/payments/proof/{id} — a proof of one of THIS parent's own children (ownership via ParentModel::ownsChild). */
    public function proof(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $row = (new \App\Models\PaymentProofModel())->find($id);
        if (!$row || (int) $row['tenant_id'] !== $this->pTenant || !$this->pm->ownsChild($this->pEmail, $this->pTenant, (int) $row['student_id'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return \App\Models\PaymentProofModel::respond($row, $this->response);
    }
}
