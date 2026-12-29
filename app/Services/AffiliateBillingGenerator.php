<?php

namespace App\Services;

use App\Models\AffiliateBillingInvoiceModel;

/**
 * AffiliateBillingGenerator — the ONE place a recurring affiliate invoice is created.
 *
 * Used by the admin "Generate Invoice" button, the "Generate missing invoices" safety net and the
 * `affiliate-billing:generate` cron, so all three share the same eligibility gate, the same amount
 * maths (AffiliateBillingCalculator) and the same duplicate protection.
 *
 * Why it exists: the cron used to bill only the CURRENT calendar month, once. A month in which the
 * cron did not run (not installed, server down, setting saved after the 1st) was never billed — the
 * next run only looked at its own month. missingMonths() finds every eligible, un-invoiced month in
 * the billing window up to today, so a later run catches up instead of skipping.
 *
 * Duplicate safety, in layers:
 *   1. alreadyExists() pre-check (recurring invoices only — manual "additional" invoices never block);
 *   2. the check + insert run in a transaction holding a row lock on the billing setting, so the cron
 *      and a button click for the same affiliate cannot interleave;
 *   3. the existing UNIQUE key uq_recurring_period (tenant-affiliate-year-month) is the backstop —
 *      a duplicate-key error is reported as "already invoiced", not as a failure.
 */
class AffiliateBillingGenerator
{
    /** How far back a catch-up run may look (months before the current one). */
    public const DEFAULT_LOOKBACK = 12;

    private const MONTHS = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July',
                            'August', 'September', 'October', 'November', 'December'];

    private \CodeIgniter\Database\BaseConnection $db;
    private AffiliateBillingInvoiceModel $invoices;
    private AffiliateBillingCalculator $calc;

    public function __construct()
    {
        $this->db       = \Config\Database::connect();
        $this->invoices = new AffiliateBillingInvoiceModel();
        $this->calc     = new AffiliateBillingCalculator();
    }

    /**
     * Months that SHOULD have a recurring invoice by today: inside the billing window, passing the
     * billing-cycle rule and the calculator's gate (active, auto-generate on, not custom, in window).
     * Never a future month and never past the window end.
     *
     * Window start: the priority semester's start (semester-billed types), else contract_start —
     * but never before the month the billing setting was created: months from before billing was
     * configured were never due from the generator, so a catch-up must not back-bill them.
     * A legacy setting with neither keeps the old behaviour — the current month only — because an
     * unbounded window has no first month to catch up from.
     *
     * @return list<array{0:int,1:int}>  [year, month] oldest first
     */
    public function dueMonths(array $setting, ?string $today = null, int $lookback = self::DEFAULT_LOOKBACK): array
    {
        $today = $today ?: date('Y-m-d');
        $cy = (int) date('Y', strtotime($today));
        $cm = (int) date('n', strtotime($today));

        $start = null;
        if (in_array($setting['billing_type'] ?? '', AffiliateBillingCalculator::SEMESTER_TYPES, true)) {
            $sem   = $this->calc->semesterFor((int) ($setting['affiliate_id'] ?? 0));
            $start = $sem['start_date'] ?? null;
        }
        if (empty($start)) {
            $start = $setting['contract_start'] ?? null;
        }

        if (empty($start)) {
            $candidates = [[$cy, $cm]];
        } else {
            $serial = static fn (string $d) => (int) date('Y', strtotime($d)) * 12 + (int) date('n', strtotime($d)) - 1;
            $floor  = ($cy * 12 + $cm - 1) - max(0, $lookback);          // month serial of the lookback limit
            $from   = max($serial($start), $floor);
            if (!empty($setting['created_at'])) {
                $from = max($from, $serial($setting['created_at']));
            }
            $to    = $cy * 12 + $cm - 1;
            $candidates = [];
            for ($s = $from; $s <= $to; $s++) {
                $candidates[] = [intdiv($s, 12), $s % 12 + 1];
            }
        }

        $out = [];
        foreach ($candidates as [$y, $m]) {
            if (($setting['billing_cycle'] ?? 'monthly') === 'quarterly' && !in_array($m, [1, 4, 7, 10], true)) {
                continue;                                               // quarterly bills on quarter-start months only
            }
            if ($this->calc->mayGenerate($setting, $y, $m)['ok']) {
                $out[] = [$y, $m];
            }
        }
        return $out;
    }

    /** dueMonths() minus the months that already have a recurring invoice. */
    public function missingMonths(array $setting, ?string $today = null, int $lookback = self::DEFAULT_LOOKBACK): array
    {
        return array_values(array_filter($this->dueMonths($setting, $today, $lookback), fn ($ym) =>
            !$this->invoices->alreadyExists((int) $setting['tenant_id'], (int) $setting['affiliate_id'], $ym[0], $ym[1])));
    }

    /**
     * Create the recurring invoice for one setting + month, if it is eligible and does not exist.
     *
     * @param string $source 'manual' | 'cron' — for the audit trail only
     * @return array{status:string, invoice_id:int, amount:float, reason:?string}
     *         status: created | exists | skipped
     */
    public function generate(array $setting, int $year, int $month, ?int $userId = null, string $source = 'manual'): array
    {
        $tenantId    = (int) $setting['tenant_id'];
        $affiliateId = (int) $setting['affiliate_id'];
        $out = static fn ($st, $reason = null, $id = 0, $amt = 0.0) => ['status' => $st, 'invoice_id' => $id, 'amount' => $amt, 'reason' => $reason];

        if (($setting['billing_cycle'] ?? 'monthly') === 'quarterly' && !in_array($month, [1, 4, 7, 10], true)) {
            return $out('skipped', 'quarterly billing — not a quarter-start month');
        }
        $gate = $this->calc->mayGenerate($setting, $year, $month);
        if (!$gate['ok']) {
            return $out('skipped', $gate['reason']);
        }
        $periodIndex  = $gate['period_index'];
        $studentCount = (int) $this->db->table('nato_students')
            ->where('tenant_id', $affiliateId)->where('status', 'active')->countAllResults();
        $calcRes = $this->calc->monthlyAmount($setting, $studentCount, $periodIndex);
        if ($calcRes['skip']) {
            return $out('skipped', (string) $calcRes['reason']);
        }
        $total   = (float) $calcRes['amount'];
        $dueDay  = max(1, min(28, (int) $setting['due_day']));
        $dueDate = date('Y-m-d', mktime(0, 0, 0, $month + 1, $dueDay, $year));

        $this->db->transBegin();
        try {
            // Serialise every generator for this school↔affiliate pair (cron vs button).
            $this->db->query('SELECT id FROM nato_affiliate_billing_settings WHERE id = ? FOR UPDATE', [(int) $setting['id']]);
            if ($this->invoices->alreadyExists($tenantId, $affiliateId, $year, $month)) {
                $this->db->transRollback();
                return $out('exists', 'an invoice already exists for this period');
            }
            $invoiceId = (int) $this->invoices->insert([
                'tenant_id'        => $tenantId,
                'affiliate_id'     => $affiliateId,
                'invoice_number'   => $this->invoices->generateNumber($tenantId, $affiliateId, $year, $month),
                'billing_year'     => $year,
                'billing_month'    => $month,
                'billing_type'     => $setting['billing_type'],
                // V6.2.000 — the count the AMOUNT was derived from, not a separate live count.
                'student_count'    => (int) ($calcRes['students'] ?? $studentCount),
                'rate_per_student' => (float) $setting['rate_per_student'],
                'fixed_amount'     => (float) $setting['fixed_amount'],
                // V5.6.000 / V6.2.000 — snapshot of how the amount was derived.
                'revenue_amount'   => (float) ($calcRes['revenue'] ?? 0),
                'percent_rate'     => (float) ($setting['percent_rate'] ?? 0),
                'contract_months'  => (int) ($calcRes['months'] ?? ($setting['contract_months'] ?? 0)),
                'period_index'     => $periodIndex,
                // V6.8.000 — the exact semester used, with an immutable snapshot of its name/dates.
                'semester_id'         => isset($calcRes['semester']['id']) ? (int) $calcRes['semester']['id'] : null,
                'semester_name'       => $calcRes['semester']['name'] ?? null,
                'semester_start_date' => $calcRes['semester']['start_date'] ?? null,
                'semester_end_date'   => $calcRes['semester']['end_date'] ?? null,
                'total_amount'     => $total,
                'amount_paid'      => 0.00,
                'due_date'         => $dueDate,
                'status'           => 'pending',
                'generated_by'     => $userId,
            ]);
            if ($invoiceId <= 0) {
                // With DBDebug off (production) a failed insert returns false instead of throwing.
                $err = $this->db->error();
                if ((int) ($err['code'] ?? 0) === 1062) {
                    $this->db->transRollback();
                    return $out('exists', 'an invoice already exists for this period');   // uq_recurring_period backstop
                }
                throw new \RuntimeException('invoice insert failed: ' . ($err['message'] ?? 'unknown error'));
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ((int) $e->getCode() === 1062 || str_contains($e->getMessage(), 'Duplicate entry')) {
                return $out('exists', 'an invoice already exists for this period');   // uq_recurring_period backstop
            }
            throw $e;
        }

        // After commit: tell the affiliate and audit (a notification problem must not undo the invoice).
        $label = (self::MONTHS[$month] ?? $month) . ' ' . $year;
        try {
            (new \App\Libraries\Notifier())->notifyRoles($affiliateId, ['affiliate_admin'], [
                'type'  => 'invoice',
                'icon'  => 'ri-bill-line',
                'title' => 'New Invoice: ' . $label,
                'body'  => sprintf('Invoice of $%.2f for %s has been generated. Due by %s.', $total, $label, date('m/d/Y', strtotime($dueDate))),
                'link'  => 'admin/school-payments/' . $invoiceId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'affiliate billing: notify failed for invoice #' . $invoiceId . ': ' . $e->getMessage());
        }
        \App\Models\AuditModel::record('affiliate_billing_invoice_generated', [
            'tenant_id'   => $tenantId,
            'entity_type' => 'affiliate', 'entity_id' => $affiliateId,
            'description' => sprintf('%s: invoice generated %d-%02d $%.2f for affiliate #%d',
                $source === 'cron' ? 'Cron' : 'Invoice generated', $year, $month, $total, $affiliateId),
        ]);

        return $out('created', null, $invoiceId, $total);
    }

    /** "October 2026" for flash messages and CLI output. */
    public static function label(int $year, int $month): string
    {
        return (self::MONTHS[$month] ?? (string) $month) . ' ' . $year;
    }
}
