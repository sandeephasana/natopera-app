<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\PayPalClient;
use App\Models\TenantGatewayModel;

/**
 * Settings → Payment Gateways. Each School / Affiliate configures its OWN gateway
 * here to collect student fees into ITS OWN account. These credentials are NEVER
 * used for SaaS subscription billing (that uses the Super Admin platform PayPal).
 */
class PaymentGatewaySettings extends BaseController
{
    private TenantGatewayModel $model;
    private int $tenantId;

    public function __construct()
    {
        // Only the tenant owner manages payout credentials (not generic staff).
        if (! in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new TenantGatewayModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $rows = [];
        foreach ($this->model->forTenant($this->tenantId) as $r) {
            $rows[$r['gateway']] = $r;
        }
        return view('admin/payment_gateways', [
            'title'    => 'Payment Gateways',
            'gateways' => TenantGatewayModel::GATEWAYS,
            'rows'     => $rows,
            'active'   => $this->model->active($this->tenantId),
        ]);
    }

    /** Save credentials for one gateway. */
    public function save(): \CodeIgniter\HTTP\RedirectResponse
    {
        $gateway = (string) $this->request->getPost('gateway');
        if (! array_key_exists($gateway, TenantGatewayModel::GATEWAYS)) {
            return redirect()->back()->with('error', 'Unknown gateway.');
        }

        $this->model->saveGateway($this->tenantId, $gateway, [
            'mode'        => $this->request->getPost('mode'),
            'client_id'   => $this->request->getPost('client_id'),
            'secret'      => $this->request->getPost('secret'),
            'webhook_id'  => $this->request->getPost('webhook_id'),
            'webhook_url' => $this->request->getPost('webhook_url'),
        ]);

        return redirect()->to(base_url('admin/payment-gateways'))
            ->with('success', TenantGatewayModel::GATEWAYS[$gateway] . ' settings saved.');
    }

    /** Make a gateway the active fee collector. */
    public function activate(): \CodeIgniter\HTTP\RedirectResponse
    {
        $gateway = (string) $this->request->getPost('gateway');
        if (! array_key_exists($gateway, TenantGatewayModel::GATEWAYS)) {
            return redirect()->back()->with('error', 'Unknown gateway.');
        }
        $row = $this->model->where('tenant_id', $this->tenantId)->where('gateway', $gateway)->first();
        if (! $row || empty($row['client_id']) || empty($row['secret'])) {
            return redirect()->back()->with('error', 'Add the Client ID and Secret before activating ' . TenantGatewayModel::GATEWAYS[$gateway] . '.');
        }
        $this->model->activate($this->tenantId, $gateway);
        return redirect()->to(base_url('admin/payment-gateways'))
            ->with('success', TenantGatewayModel::GATEWAYS[$gateway] . ' is now collecting your student fees.');
    }

    /** Stop collecting online (manual payments only). */
    public function deactivate(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->deactivateAll($this->tenantId);
        return redirect()->to(base_url('admin/payment-gateways'))
            ->with('success', 'Online fee collection is now off. Students can still pay manually.');
    }

    /** Verify a PayPal gateway's credentials by requesting a token (sandbox/live). */
    public function test(): \CodeIgniter\HTTP\RedirectResponse
    {
        $gateway = (string) $this->request->getPost('gateway');
        $row = $this->model->where('tenant_id', $this->tenantId)->where('gateway', $gateway)->first();
        if (! $row || empty($row['client_id']) || empty($row['secret'])) {
            return redirect()->back()->with('error', 'Add credentials before testing.');
        }
        if ($gateway !== 'paypal') {
            return redirect()->back()->with('error', 'Connection test is currently available for PayPal only.');
        }
        try {
            $client = new PayPalClient($row['client_id'], $row['secret'], $row['mode'] ?? 'sandbox');
            // A throwaway $0.01 order is the cheapest way to prove the creds + mode are valid.
            $client->createOrder(1.00, 'USD', base_url(), base_url(), 'NATOPERA connection test');
        } catch (\Throwable $e) {
            log_message('error', 'Tenant PayPal test failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'PayPal rejected these credentials (' . $row['mode'] . ' mode). Double-check the Client ID / Secret and mode.');
        }
        return redirect()->back()->with('success', 'PayPal credentials look good (' . $row['mode'] . ' mode).');
    }
}
