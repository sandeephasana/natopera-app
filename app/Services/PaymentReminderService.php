<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\AuditModel;
use App\Models\InvoiceModel;

/**
 * V3.4.000 — Bulk payment reminders, ONE implementation.
 *
 * Two screens offer "remind everyone who has not paid":
 *   • admin/reminders            — the whole school (the original page)
 *   • admin/invoices (header)    — the semester currently selected on the page
 *
 * Both call this service, so the recipient rule, the message, the parent email
 * and the audit entry cannot drift apart. The per-student delivery is still
 * Notifier::notifyStudent() (in-app row + email to the parent), untouched.
 */
class PaymentReminderService
{
    /** nato_audit_logs.action written once per bulk send (existing value). */
    public const AUDIT_ACTION = 'reminders_sent';

    private InvoiceModel $invoices;

    public function __construct(?InvoiceModel $invoices = null)
    {
        $this->invoices = $invoices ?? new InvoiceModel();
    }

    /**
     * Students (active or inactive) with a balance due — one row per student with the summed
     * due and invoice count. $semesterId narrows it to invoices of that term
     * (same enrollment path the Invoices page itself filters by); null = all.
     */
    public function recipients(int $tenantId, int|array|null $semesterId = null, ?array $statuses = null): array
    {
        // V5.7.019 — $semesterId: int = one semester, int[] = All Active Semesters,
        // null = everything. Each row also carries `items` (one line per unpaid
        // invoice in that SAME scope) — shown in the dialog and listed in the email.
        // V5.7.021 — $statuses narrows to the list's status filter (null = every unpaid status).
        $students = $this->invoices->getOutstandingStudents($tenantId, $semesterId, $statuses);
        if ($students) {
            $lines = $this->invoices->getOutstandingLines($tenantId, $semesterId, $statuses);
            foreach ($students as &$s) {
                $s['items'] = $lines[(int) $s['student_id']] ?? [];
            }
            unset($s);
        }
        return $students;
    }

    /**
     * V3.4.002 — narrow a recipients() result to the dialog's ticked rows.
     * $ids null = the form had no checkboxes → everyone. Otherwise only
     * students that are BOTH in the server-computed set and in $ids: an id
     * that is not a legitimate recipient is ignored, never added, and an
     * empty selection yields [] (the caller refuses to send).
     */
    public function select(array $students, $ids): array
    {
        if ($ids === null) {
            return $students;
        }
        $want = [];
        foreach ((array) $ids as $id) {
            if (is_scalar($id) && ctype_digit((string) $id)) {
                $want[(int) $id] = true;
            }
        }
        return array_values(array_filter($students, static fn ($s) => isset($want[(int) ($s['student_id'] ?? 0)])));
    }

    /**
     * The posted selection for select(): null when the form was not the
     * checkbox dialog (`selected_only` absent), else the `student_ids[]` list
     * (possibly empty — nothing ticked).
     */
    public static function postedSelection(\CodeIgniter\HTTP\IncomingRequest $req): ?array
    {
        if ($req->getPost('selected_only') === null) {
            return null;
        }
        $ids = $req->getPost('student_ids');
        return is_array($ids) ? $ids : [];
    }

    /** Totals for the confirm dialogs, from a recipients() result. */
    public function summary(array $students): array
    {
        return [
            'students' => count($students),
            'invoices' => (int) array_sum(array_column($students, 'invoices')),
            'due'      => (float) array_sum(array_column($students, 'due')),
            // Students have no email of their own — without a parent email the
            // reminder is in-app only. Surfaced so the admin knows before sending.
            'no_email' => count(array_filter($students, static fn ($s) => empty($s['parent_email']))),
        ];
    }

    /**
     * Send one reminder per student in $students (a recipients() result).
     * $scopeLabel (e.g. the semester name, or "school resources") is woven into
     * the message so a parent knows what the balance refers to; null = whole
     * account. A row may carry 'items' (list of strings) — they are listed in
     * the email so the parent sees exactly what is owed for.
     *
     * @return array{sent:int, emailed:int}
     */
    public function send(int $tenantId, array $students, ?string $scopeLabel = null): array
    {
        $schoolName = session()->get('tenant_name') ?: 'your school';
        $notifier   = new Notifier();
        $scope      = trim((string) $scopeLabel);
        $for        = $scope !== '' ? ' for ' . $scope : '';
        $sent = 0;
        $emailed = 0;

        foreach ($students as $s) {
            $due      = number_format((float) $s['due'], 2);
            $invoices = (int) $s['invoices'];
            $noun     = $invoices . ' invoice' . ($invoices === 1 ? '' : 's');
            $body     = 'You have an outstanding balance of $' . $due . ' across ' . $noun . $for
                . '. Please complete your payment.';

            $emailHtml = '<p>Dear ' . esc($s['student_name'] ?: 'Student') . ' / Parent,</p>'
                . '<p>This is a friendly reminder from <strong>' . esc($schoolName) . '</strong>. '
                . 'Your account has an outstanding balance of <strong style="color:#dc2626;">$' . $due . '</strong> across '
                . $noun . esc($for) . '.</p>'
                . $this->itemsHtml($s['items'] ?? null)
                . '<p>Please sign in to review and complete your payment. If you have already paid, you can ignore this message.</p>'
                . '<p><a href="' . base_url('student/fees') . '" style="display:inline-block;background:#111111;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:700;">Pay / View Fees</a></p>';

            $bcc = array_filter([$s['parent_email'] ?? null]);

            $notifier->notifyStudent($tenantId, (int) $s['student_id'], [
                'type'  => 'reminder',
                'title' => 'Payment reminder — ' . $schoolName,
                'body'  => $body,
                'link'  => 'student/fees',
                'icon'  => 'ri-mail-send-line',
            ], $emailHtml, $bcc);

            $sent++;
            if (!empty($s['parent_email'])) {
                $emailed++;
            }
        }

        AuditModel::record(self::AUDIT_ACTION, [
            'tenant_id'   => $tenantId,          // explicit: lastSent() filters on it
            'entity_type' => 'tenant', 'entity_id' => $tenantId,
            'description' => 'Sent payment reminders to ' . $sent . ' student(s)' . ($scope !== '' ? ' — ' . $scope : ''),
        ]);

        return ['sent' => $sent, 'emailed' => $emailed];
    }

    /** "<ul>" of the item lines a recipient row carries, or '' when it has none. */
    private function itemsHtml($items): string
    {
        $items = array_values(array_filter(is_array($items) ? $items : [], static fn ($i) => is_string($i) && trim($i) !== ''));
        if (!$items) {
            return '';
        }
        return '<ul style="margin:0 0 12px 18px;padding:0;">'
            . implode('', array_map(static fn ($i) => '<li>' . esc($i) . '</li>', $items))
            . '</ul>';
    }

    /** The school's most recent bulk send (for a "Last sent …" line), or null. */
    public function lastSent(int $tenantId): ?array
    {
        $row = \Config\Database::connect()->table('nato_audit_logs')
            ->select('created_at, description, actor_name')
            ->where('tenant_id', $tenantId)
            ->where('action', self::AUDIT_ACTION)
            ->orderBy('id', 'DESC')->limit(1)
            ->get()->getRowArray();
        return $row ?: null;
    }
}
