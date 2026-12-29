<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\AffiliateBillingGenerator;

/**
 * Auto-generates recurring affiliate billing invoices.
 *
 * Run DAILY from cron (safe to run any number of times — it is idempotent):
 *   15 2 * * *  cd /path/to/app && php spark affiliate-billing:generate >> writable/logs/cron-billing.log 2>&1
 *
 * Default: CATCH-UP — for every active setting, every eligible month in its billing window up to the
 * current month that has no recurring invoice yet is generated (oldest first). Months already
 * invoiced are skipped, so a missed run is repaired by the next one instead of being lost.
 *
 * Options:
 *   --year=YYYY --month=M   only that one month (the pre-catch-up behaviour)
 *   --lookback=N            how many months back a catch-up may go (default 12)
 *   --dry-run               list what would be generated, create nothing
 *
 * Eligibility, amounts and duplicate protection come from AffiliateBillingGenerator — the same
 * code the admin "Generate Invoice" button uses.
 */
class GenerateAffiliateBilling extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'affiliate-billing:generate';
    protected $description = 'Generate recurring affiliate billing invoices (catches up missed months).';
    protected $usage       = 'affiliate-billing:generate [--year=YYYY --month=M] [--lookback=N] [--dry-run]';

    /** Last run totals (read by tests). */
    public array $summary = [];

    /** Overridable for tests (e.g. to simulate one affiliate failing). */
    protected function generator(): AffiliateBillingGenerator
    {
        return new AffiliateBillingGenerator();
    }

    public function run(array $params): void
    {
        $year     = (int) CLI::getOption('year');
        $month    = (int) CLI::getOption('month');
        $lookback = CLI::getOption('lookback') !== null ? max(0, (int) CLI::getOption('lookback')) : AffiliateBillingGenerator::DEFAULT_LOOKBACK;
        $dry      = CLI::getOption('dry-run') !== null || in_array('--dry-run', $_SERVER['argv'] ?? [], true);
        $single   = $year > 0 || $month > 0;
        if ($single) {
            $year  = $year  ?: (int) date('Y');
            $month = $month ?: (int) date('n');
        }

        CLI::write(($single ? sprintf('Generating affiliate invoices for %d-%02d', $year, $month)
                            : 'Generating missing affiliate invoices up to ' . date('F Y') . ' (catch-up)')
                   . ($dry ? ' — DRY RUN' : '') . ' ...', 'yellow');

        // Every active billing setting across all schools.
        // E012.1: skip settings whose school OR affiliate is archived.
        $settings = \Config\Database::connect()->table('nato_affiliate_billing_settings s')
            ->select('s.*')
            ->join('nato_tenants st', 'st.id = s.tenant_id',    'inner')
            ->join('nato_tenants af', 'af.id = s.affiliate_id', 'inner')
            ->whereNotIn('st.status', \App\Models\TenantModel::BLOCKED_STATUSES)
            ->whereNotIn('af.status', \App\Models\TenantModel::BLOCKED_STATUSES)
            ->where('s.is_active', 1)
            ->get()->getResultArray();

        $gen = $this->generator();
        $generated = 0; $skipped = 0; $failed = 0;

        foreach ($settings as $setting) {
            $aff = (int) $setting['affiliate_id'];
            // V4.7.000 — isolate per affiliate: one bad setting must not abort the batch.
            try {
                $months = $single ? [[$year, $month]] : $gen->missingMonths($setting, null, $lookback);
                if (!$months) {
                    CLI::write("  SKIP  affiliate #{$aff} (nothing missing)", 'light_gray');
                    $skipped++;
                    continue;
                }
                foreach ($months as [$y, $m]) {
                    $label = AffiliateBillingGenerator::label($y, $m);
                    if ($dry) {
                        CLI::write("  WOULD affiliate #{$aff} → {$label}", 'cyan');
                        continue;
                    }
                    try {
                        $res = $gen->generate($setting, $y, $m, null, 'cron');
                    } catch (\Throwable $e) {
                        // One month failing must not stop this affiliate's other months — retried next run.
                        $failed++;
                        CLI::error("  FAIL  affiliate #{$aff} {$label}: " . $e->getMessage());
                        log_message('error', sprintf('affiliate-billing:generate failed for affiliate #%d (%d-%02d): %s', $aff, $y, $m, $e->getMessage()));
                        continue;
                    }
                    if ($res['status'] === 'created') {
                        CLI::write("  OK    affiliate #{$aff} {$label} → invoice #{$res['invoice_id']} \${$res['amount']}", 'green');
                        $generated++;
                    } else {
                        CLI::write("  SKIP  affiliate #{$aff} {$label} ({$res['reason']})", 'light_gray');
                        $skipped++;
                    }
                }
            } catch (\Throwable $e) {
                $failed++;
                CLI::error("  FAIL  affiliate #{$aff}: " . $e->getMessage());
                log_message('error', sprintf('affiliate-billing:generate failed for affiliate #%d: %s', $aff, $e->getMessage()));
            }
        }

        // Also mark overdue
        $overdue = $dry ? 0 : (new \App\Models\AffiliateBillingInvoiceModel())->markOverdue();

        $this->summary = compact('generated', 'skipped', 'failed');
        CLI::write(sprintf('Done. Generated: %d  Skipped: %d  Failed: %d  Marked overdue: %d', $generated, $skipped, $failed, $overdue),
            $failed > 0 ? 'yellow' : 'green');
    }
}
