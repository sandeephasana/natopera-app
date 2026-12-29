<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Orchestrates the legacy `application` ➜ nato_ migration.
 *
 *   php spark migrate:legacy --dry-run    # run in a transaction, report, roll back
 *   php spark migrate:legacy --run        # execute & persist
 *   php spark migrate:legacy --validate   # reconciliation report (read-only)
 *   php spark migrate:legacy --rollback   # remove migrated rows (keeps test data)
 *
 * The heavy lifting lives in plain, reviewable SQL (database_migration/06..08);
 * this command just sequences it, keeps @session vars on one connection, wraps
 * the insert phase in a transaction for dry-runs, and prints a summary.
 */
class MigrateLegacy extends BaseCommand
{
    protected $group       = 'Migration';
    protected $name        = 'migrate:legacy';
    protected $description  = 'Migrate legacy `application` data into the NATOPERA nato_ schema.';
    protected $usage        = 'migrate:legacy [--dry-run|--run|--validate|--rollback] [--force]';
    protected $options = [
        '--dry-run'  => 'Execute inside a transaction then roll back; report counts only (default).',
        '--run'      => 'Execute the migration and persist.',
        '--validate' => 'Print the reconciliation / integrity report (read-only).',
        '--rollback' => 'Delete all migrated rows (offset ids >= 10,000,000); keeps seed/test data.',
        '--force'    => 'Skip the confirmation prompt for --rollback / --run.',
    ];

    private string $dir;

    public function run(array $params)
    {
        $this->dir = ROOTPATH . 'database_migration' . DIRECTORY_SEPARATOR;
        $db = Database::connect();

        if (CLI::getOption('validate')) { return $this->report($db); }
        if (CLI::getOption('rollback')) { return $this->rollback($db); }

        $persist = (bool) CLI::getOption('run');
        $mode    = $persist ? 'RUN (persist)' : 'DRY-RUN (rollback)';
        CLI::write("Legacy migration — mode: {$mode}", $persist ? 'red' : 'yellow');

        if ($persist && ! CLI::getOption('force')
            && CLI::prompt('This writes to the `natopera` database. Continue?', ['y', 'n']) !== 'y') {
            CLI::write('Aborted.', 'yellow');
            return EXIT_SUCCESS;
        }

        [$pre, $txn] = $this->loadStatements('06_migrate_legacy.sql');

        try {
            foreach ($pre as $sql) { $db->query($sql); }          // SET vars + CREATE ledger (no txn)

            $db->transBegin();
            $n = 0;
            foreach ($txn as $sql) { $db->query($sql); $n++; }
            CLI::write("Executed {$n} insert statements.", 'green');

            $this->printCounts($db);                              // counts visible inside the txn

            if ($persist) { $db->transCommit();  CLI::write('Committed. ✔', 'green'); }
            else          { $db->transRollback(); CLI::write('Rolled back (dry-run). No changes persisted.', 'yellow'); }
        } catch (\Throwable $e) {
            $db->transRollback();
            CLI::error('Migration failed and was rolled back: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        if (! $persist) {
            CLI::write('Looks good? Re-run with --run to persist, then --validate.', 'cyan');
        } else {
            CLI::write('Now run:  php spark migrate:legacy --validate', 'cyan');
        }
        return EXIT_SUCCESS;
    }

    /**
     * Parse a .sql file into individual statements. Strips `--` line comments
     * FIRST (they can legitimately contain semicolons), then splits on ';'.
     * The migration SQL contains no string literals with `--`, so this is safe.
     */
    private function loadOrdered(string $file): array
    {
        $path = $this->dir . $file;
        if (! is_file($path)) {
            throw new \RuntimeException("SQL file not found: {$path}");
        }
        $clean = preg_replace('/--[^\n]*/', '', file_get_contents($path));
        $out = [];
        foreach (explode(';', $clean) as $chunk) {
            $sql = trim($chunk);
            if ($sql !== '') {
                $out[] = $sql;
            }
        }
        return $out;
    }

    /** Split into [preStatements (SET/CREATE…), transactionStatements (INSERT/UPDATE/DELETE)]. */
    private function loadStatements(string $file): array
    {
        $pre = [];
        $txn = [];
        foreach ($this->loadOrdered($file) as $sql) {
            $keyword = strtoupper(strtok($sql, " \n\t("));
            if (in_array($keyword, ['INSERT', 'UPDATE', 'DELETE'], true)) {
                $txn[] = $sql;
            } else {
                $pre[] = $sql;
            }
        }
        return [$pre, $txn];
    }

    private function printCounts($db): void
    {
        $rows = [];
        foreach ([
            'tenants' => 'nato_tenants', 'users' => 'nato_users', 'profiles' => 'nato_user_profiles',
            'semesters' => 'nato_semesters', 'locations' => 'nato_locations', 'classes' => 'nato_classes',
            'enrollments' => 'nato_enrollments', 'attendance' => 'nato_attendance',
            'orders' => 'nato_orders', 'payments' => 'nato_payments', 'events' => 'nato_events',
        ] as $label => $table) {
            $n = $db->query("SELECT COUNT(*) c FROM {$table} WHERE id >= 10000000")->getRow()->c ?? 0;
            $rows[] = [$label, (int) $n];
        }
        CLI::table($rows, ['migrated entity', 'rows']);
    }

    private function report($db): int
    {
        CLI::write('Reconciliation report:', 'cyan');
        $pay = $db->query("SELECT
              (SELECT COUNT(*) FROM application.tbl_school_part_payment)+(SELECT COUNT(*) FROM application.tbl_affiliate_part_payment) leg_rows,
              (SELECT COUNT(*) FROM nato_payments WHERE id>=10000000) mig_rows,
              ROUND((SELECT COALESCE(SUM(amount_paid),0) FROM application.tbl_school_part_payment)+(SELECT COALESCE(SUM(amount_paid),0) FROM application.tbl_affiliate_part_payment),2) leg_sum,
              ROUND((SELECT COALESCE(SUM(amount),0) FROM nato_payments WHERE id>=10000000),2) mig_sum")->getRow();
        CLI::table([
            ['payment rows', $pay->leg_rows, $pay->mig_rows, $pay->mig_rows - $pay->leg_rows],
            ['payment $',    $pay->leg_sum,  $pay->mig_sum,  round($pay->mig_sum - $pay->leg_sum, 2)],
        ], ['metric', 'legacy', 'migrated', 'diff']);
        CLI::write($pay->mig_sum == $pay->leg_sum ? 'Financial integrity: PASS ✔' : 'Financial integrity: MISMATCH ✗',
            $pay->mig_sum == $pay->leg_sum ? 'green' : 'red');
        CLI::write('Full report:  mysql -u root natopera < database_migration/07_validate_migration.sql', 'cyan');
        return EXIT_SUCCESS;
    }

    private function rollback($db): int
    {
        if (! CLI::getOption('force')
            && CLI::prompt('Delete ALL migrated rows (offset ids)? Seed/test data is kept.', ['y', 'n']) !== 'y') {
            CLI::write('Aborted.', 'yellow');
            return EXIT_SUCCESS;
        }
        foreach ($this->loadOrdered('08_rollback_migration.sql') as $sql) { $db->query($sql); }
        CLI::write('Rollback complete. Migrated rows removed. ✔', 'green');
        return EXIT_SUCCESS;
    }
}
