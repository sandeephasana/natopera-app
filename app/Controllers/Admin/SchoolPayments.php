<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AffiliateBillingInvoiceModel;
use App\Models\AffiliateBillingPaymentModel;

class SchoolPayments extends BaseController
{
    private AffiliateBillingInvoiceModel $invoices;
    private AffiliateBillingPaymentModel $payments;
    private int $tenantId;
    private int $userId;

    public function __construct()
    {
        if (session()->get('user_role') !== 'affiliate_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->invoices = new AffiliateBillingInvoiceModel();
        $this->payments = new AffiliateBillingPaymentModel();
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    // ── Invoice list ──────────────────────────────────────────────────────────

    public function index(): string
    {
        $invoices = $this->invoices->forAffiliate($this->tenantId);

        $totals = [
            'pending'  => 0.0,
            'overdue'  => 0.0,
            'paid'     => 0.0,
            'outstanding' => 0.0,
        ];
        foreach ($invoices as $inv) {
            $remaining = (float)$inv['total_amount'] - (float)$inv['amount_paid'];
            if ($inv['status'] === 'paid') $totals['paid'] += (float)$inv['amount_paid'];
            if (in_array($inv['status'], ['pending','partially_paid'])) $totals['pending'] += $remaining;
            if ($inv['status'] === 'overdue') $totals['overdue'] += $remaining;
            if (in_array($inv['status'], ['pending','partially_paid','overdue'])) $totals['outstanding'] += $remaining;
        }

        return view('admin/school_payments/index', [
            'title'    => 'School Payments',
            'invoices' => $invoices,
            'totals'   => $totals,
        ]);
    }

    // ── Invoice detail ────────────────────────────────────────────────────────

    public function invoice(int $id): string
    {
        // V4.2.000 — scope explicitly to this affiliate. $this->tenantId is the
        // authenticated affiliate tenant. The check below is kept as defence in depth.
        $invoice = $this->invoices->getDetail($id, null, $this->tenantId);
        if (!$invoice || (int)$invoice['affiliate_id'] !== $this->tenantId) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $payments = $this->payments->forInvoice($id);
        foreach ($payments as &$p) {
            $p['proofs'] = $this->payments->proofsFor($p['id']);
        }

        return view('admin/school_payments/invoice', [
            'title'    => 'Invoice ' . $invoice['invoice_number'],
            'invoice'  => $invoice,
            'payments' => $payments,
        ]);
    }

    // ── Submit payment ────────────────────────────────────────────────────────

    public function pay(int $invoiceId): \CodeIgniter\HTTP\RedirectResponse
    {
        // V4.2.000 — scoped to this affiliate at the model layer as well.
        $invoice = $this->invoices->getDetail($invoiceId, null, $this->tenantId);
        if (!$invoice || (int)$invoice['affiliate_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }
        // V4.5.000 — same rejection as before, split only so the message matches
        // the reason. A settled invoice now returns the identical wording the
        // balance gate below uses, instead of the generic "cannot accept
        // payments"; 'cancelled' keeps the original message. No logic change —
        // both branches still reject before any side-effect.
        if ($invoice['status'] === 'cancelled') {
            return redirect()->back()->with('error', 'This invoice cannot accept payments.');
        }
        if ($invoice['status'] === 'paid') {
            return redirect()->back()->with('error', 'This invoice is already fully paid. No payment is due.');
        }

        // V4.1.000 — outstanding-balance gate. total_amount/amount_paid come from
        // the RESOLVED invoice (already ownership-checked above), never from the
        // request. Covers zero and negative remaining. Returning here means no
        // payment row, no proof, no notification and no audit entry — every
        // side-effect lives below. updateAmountPaid() is untouched.
        $remaining = round((float) $invoice['total_amount'] - (float) $invoice['amount_paid'], 2);
        if ($remaining <= 0) {
            return redirect()->back()->with('error', 'This invoice is already fully paid. No payment is due.');
        }

        $amount = round((float) $this->request->getPost('amount'), 2);
        if ($amount <= 0) return redirect()->back()->with('error', 'Invalid amount.');
        if ($amount > $remaining + 0.001) {
            return redirect()->back()
                ->with('error', 'Amount cannot exceed the balance due ($' . number_format($remaining, 2) . ').');
        }

        // V4.1.000 — advisory-locked, duplicate-guarded insert (see
        // AffiliateBillingPaymentModel::submitPayment). affiliate_id is taken
        // from the session and tenant_id from the resolved invoice — never POST.
        $paymentId = $this->payments->submitPayment([
            'invoice_id'     => $invoiceId,
            'tenant_id'      => (int) $invoice['tenant_id'],
            'affiliate_id'   => $this->tenantId,
            'amount'         => $amount,
            'payment_method' => trim($this->request->getPost('payment_method') ?: ''),
            'transaction_id' => trim($this->request->getPost('transaction_id') ?: ''),
            'payment_date'   => $this->request->getPost('payment_date') ?: date('Y-m-d'),
            'notes'          => trim($this->request->getPost('notes') ?: ''),
        ]);

        // Duplicate submission (double-click / retry): the payment is already
        // queued, so stop before the one-per-submission side-effects — no second
        // proof, no second school notification, no second audit row.
        if ($this->payments->lastSubmitWasDuplicate) {
            return redirect()->to(base_url('admin/school-payments/' . $invoiceId))
                ->with('success', 'This payment of $' . number_format($amount, 2)
                    . ' has already been submitted and is awaiting school verification. '
                    . 'We have not created a second payment.');
        }

        // Handle proof upload
        $proof = $this->request->getFile('proof');
        if ($proof && $proof->isValid() && !$proof->hasMoved()) {
            $allowed = ['image/jpeg','image/png','image/webp','image/gif','application/pdf'];
            if (in_array($proof->getMimeType(), $allowed, true) && $proof->getSize() <= 10 * 1024 * 1024) {
                $dir  = 'uploads/billing_proofs/';
                if (!is_dir(FCPATH . $dir)) mkdir(FCPATH . $dir, 0755, true);
                // unguessable name (was proof_<payment id>_<unix time> — derivable from a sequential id + a nearby timestamp)
                $fname = 'proof_' . $paymentId . '_' . bin2hex(random_bytes(12)) . '.' . $proof->getExtension();
                $proof->move(FCPATH . $dir, $fname);
                $this->payments->addProof((int) $paymentId, $dir . $fname, $proof->getClientName(), $this->userId);
            }
        }

        // Notify school
        // V4.4.000 — was NotificationModel::create(), which does not exist
        // (NotificationModel extends CodeIgniter\Model, which provides insert()),
        // so this threw BadMethodCallException AFTER the payment row was written:
        // the school was never notified and the audit line below never ran.
        // Routed through the project's Notifier instead. `target_role` is dropped
        // because nato_notifications has no such column — notifyRoles() resolves
        // the recipients from nato_users by tenant + role, which is the same
        // intent expressed correctly. Title/body/link/type are preserved verbatim.
        (new \App\Libraries\Notifier())->notifyRoles(
            (int) $invoice['tenant_id'],
            ['school_admin', 'staff'],
            [
                // 'payment' is the nato_notifications.type enum value for this;
                // 'affiliate_billing' is NOT in the enum and stored as '' (V4.4.000).
                'type'  => 'payment',
                'icon'  => 'ri-secure-payment-line',
                'title' => 'Payment Submitted — ' . $invoice['invoice_number'],
                'body'  => sprintf('Affiliate submitted a payment of $%.2f for invoice %s. Pending verification.', $amount, $invoice['invoice_number']),
                'link'  => 'admin/affiliate-billing/invoice/' . $invoiceId,
            ]
        );

        \App\Models\AuditModel::record('affiliate_billing_payment_submitted', [
            'entity_type' => 'invoice', 'entity_id' => $invoiceId,
            'description' => sprintf('Affiliate #%d submitted payment $%.2f for invoice %s', $this->tenantId, $amount, $invoice['invoice_number']),
        ]);

        return redirect()->to(base_url('admin/school-payments/' . $invoiceId))
            ->with('success', 'Payment submitted. Awaiting school verification.');
    }
}
