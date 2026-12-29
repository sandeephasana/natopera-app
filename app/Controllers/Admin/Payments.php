<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentModel;
use App\Models\InvoiceModel;
use App\Libraries\PaymentGatewayService;

/**
 * Step 30 — Payment History (+ Step 29 gateway surface)
 * Records payments against invoices, lists transactions, handles refunds,
 * logs failed gateway attempts, and exposes the gateway status page.
 */
class Payments extends BaseController
{
    private PaymentModel $model;
    private string $role;
    private int    $tenantId;
    private int    $userId;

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

    // ── History list ──────────────────────────────────────────────────────

    public function index(): string
    {
        $gateway = new PaymentGatewayService();

        // V3.1.000 — shared resolver + session key (see SemesterService).
        $sem        = new \App\Services\SemesterService();
        $semesterId = $sem->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));

        $singleDate = $this->request->getGet('date') ?: null;
        $dateFrom   = $this->request->getGet('date_from') ?: $singleDate;
        $dateTo     = $this->request->getGet('date_to')   ?: $singleDate;

        $filters = [
            'status'      => $this->request->getGet('status')    ?: null,
            'method'      => $this->request->getGet('method')    ?: null,
            'search'      => $this->request->getGet('search')    ?: null,
            'date'        => $singleDate,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'semester_id' => $semesterId,
        ];

        $payments = $this->model->getPayments($this->tenantId, $filters, 20);
        $pager    = $this->model->pager;

        return view('admin/payments/index', [
            'title'    => 'Payments',
            'role'     => $this->role,
            'payments' => $payments,
            'pager'    => $pager,
            'stats'    => $this->model->getStats($this->tenantId, $semesterId),
            // V5.9.624 — the dashboard's Paid figure, to explain why this page's total is larger.
            'dashboardPaid' => $semesterId ? null : $this->model->collectedExcludingArchived($this->tenantId),
            'methods'  => $gateway->paymentMethods(),
            'filters'  => $filters,
            'semesters'          => $sem->selectorOptions($this->tenantId),
            'selectedSemesterId' => $semesterId,
        ]);
    }

    // ── Record payment form (linked from an invoice) ──────────────────────

    public function record(int $orderId): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $invModel = new InvoiceModel();
        $invoice  = $invModel->getInvoice($orderId, $this->tenantId);
        if (!$invoice) {
            return redirect()->to(base_url('admin/invoices'))->with('error', 'Invoice not found.');
        }
        if ($invoice['due_amount'] <= 0) {
            return redirect()->to(base_url('admin/invoices/view/'.$orderId))->with('error', 'This invoice is already fully paid.');
        }

        $gateway = new PaymentGatewayService();
        return view('admin/payments/record', [
            'title'   => 'Record Payment',
            'role'    => $this->role,
            'invoice' => $invoice,
            'methods' => $gateway->paymentMethods(),
            'mode'    => $gateway->mode(),
            'errors'  => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'order_id' => 'required|integer',
            'amount'   => 'required|numeric|greater_than[0]',
            'method'   => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $orderId  = (int)   $this->request->getPost('order_id');
        $amount   = (float) $this->request->getPost('amount');
        $method   = $this->request->getPost('method');
        $ref      = trim($this->request->getPost('transaction_ref') ?? '');

        $invModel = new InvoiceModel();
        $invoice  = $invModel->getInvoice($orderId, $this->tenantId);
        if (!$invoice) {
            return redirect()->to(base_url('admin/invoices'))->with('error', 'Invoice not found.');
        }
        if ($amount > (float) $invoice['due_amount'] + 0.001) {
            return redirect()->back()->withInput()
                ->with('errors', ['amount' => 'Amount cannot exceed the balance due ($' . number_format($invoice['due_amount'], 2) . ').']);
        }

        // Admin-recorded payments are an offline ledger entry — the money was already
        // collected (cash/check/transfer, or the student paid online via the school's
        // own gateway in the portal). We never trigger a live charge here, and NEVER
        // touch the Super Admin PayPal (that is subscription-billing only). Online
        // fee collection happens in Student/Parent Payments → TenantPaymentGatewayService.
        $paymentId = $this->model->recordPayment([
            'tenant_id'       => $this->tenantId,
            'order_id'        => $orderId,
            'student_id'      => (int) $invoice['student_id'],
            'amount'          => $amount,
            'method'          => $method,
            'transaction_ref' => $ref ?: null,
            'recorded_by'     => $this->userId,
            'notes'           => $this->request->getPost('notes'),
        ]);

        \App\Models\AuditModel::record('payment_recorded', [
            'entity_type' => 'order',
            'entity_id'   => $orderId,
            'description' => '$' . number_format($amount, 2) . ' via ' . $method . ' on ' . ($invoice['bill_id'] ?? ('#' . $orderId)),
        ]);
        // V1.2.000 — toast for the recorder; burst for the student + parents (their offline payment is now on their account).
        (new \App\Services\CelebrationService())->paymentRecordedByStaff($this->tenantId, $paymentId, $invoice, $amount, $this->userId);

        return redirect()->to(base_url('admin/invoices/view/'.$orderId))
            ->with('success', 'Payment of $' . number_format($amount, 2) . ' recorded.');
    }

    // ── Refund ────────────────────────────────────────────────────────────

    public function refund(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $reason = trim($this->request->getPost('reason') ?? '');
        if (!$this->model->refund($id, $this->tenantId, $reason)) {
            return redirect()->back()->with('error', 'Only completed payments can be refunded.');
        }
        \App\Models\AuditModel::record('payment_refunded', [
            'entity_type' => 'payment',
            'entity_id'   => $id,
            'description' => 'Refund processed' . ($reason ? ': ' . $reason : ''),
        ]);
        return redirect()->back()->with('success', 'Payment refunded.');
    }

    // ── Step 29: gateway status page ──────────────────────────────────────

    public function gateways(): string
    {
        $service = new PaymentGatewayService();
        $config  = config('PaymentGateways');

        $rows = [];
        foreach ($config->gateways as $key => $g) {
            $rows[$key] = $g + [
                'key'        => $key,
                'configured' => $config->isConfigured($key),
            ];
        }

        return view('admin/payments/gateways', [
            'title'    => 'Payment Gateways',
            'role'     => $this->role,
            'gateways' => $rows,
            'mode'     => $config->mode,
            'currency' => $config->currency,
            'manual'   => $config->manualMethods,
        ]);
    }
}
