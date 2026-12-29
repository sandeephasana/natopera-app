<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\InvoiceModel;
use App\Services\PaymentReminderService;

/**
 * Bulk Payment Reminders — notify every student with an outstanding balance
 * (in-app + email, parent BCC'd). Reuses the Brevo EmailService via Notifier.
 * V3.4.000 — the sending itself lives in PaymentReminderService, shared with
 * the Invoices page's semester-scoped "Send Reminders" action.
 */
class Reminders extends BaseController
{
    private InvoiceModel $invoices;
    private int          $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->invoices = new InvoiceModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $students = $this->invoices->getOutstandingStudents($this->tenantId);
        return view('admin/reminders/index', [
            'title'      => 'Payment Reminders',
            'students'   => $students,
            'totalDue'   => array_sum(array_column($students, 'due')),
            'emailReady' => (new \App\Libraries\EmailService())->isConfigured(),
        ]);
    }

    public function send(): \CodeIgniter\HTTP\RedirectResponse
    {
        $svc      = new PaymentReminderService($this->invoices);
        $students = $svc->recipients($this->tenantId);
        if (empty($students)) {
            return redirect()->back()->with('error', 'No students currently have an outstanding balance.');
        }

        $r = $svc->send($this->tenantId, $students);

        return redirect()->back()->with('success', "Reminders sent to {$r['sent']} student(s) with outstanding balances.");
    }
}
