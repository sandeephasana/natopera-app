<?php

namespace App\Commands;

use App\Services\ScheduledOperationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * The scheduler — E013.5 §1.  Run every 15 minutes from cron:
 *
 *   *\/15 * * * * cd /path/to/app && php spark ops:run >> writable/logs/ops.log 2>&1
 *
 * This is the ONLY scheduler. It holds no job logic and no schedule arithmetic
 * of its own: it asks ScheduledOperationService what is due and tells it to run
 * each one. Adding a ninth job means adding a handler there, not touching this.
 *
 * Options:
 *   --tenant=ID    only this tenant
 *   --job=KEY      only this job key (ignores whether it is due — used to fire
 *                  one by hand from the CLI)
 *   --dry-run      list what would run, run nothing
 *
 * Every run is recorded in nato_job_runs and audited, including skips and
 * failures — a reminder that did NOT go out is exactly what someone will need
 * to reconstruct later.
 */
class ScheduledOps extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'ops:run';
    protected $description = 'Run scheduled operations that are due (fee reminders, digests, etc).';
    protected $usage       = 'ops:run [--tenant=ID] [--job=KEY] [--dry-run]';

    public function run(array $params)
    {
        $tenant = $this->opt($params, 'tenant');
        $jobKey = $this->opt($params, 'job');
        $dry    = array_key_exists('dry-run', $params) || in_array('--dry-run', $_SERVER['argv'] ?? [], true);

        if ($jobKey !== null && !isset(ScheduledOperationService::JOBS[$jobKey])) {
            CLI::error('Unknown job "' . $jobKey . '". Known: ' . implode(', ', array_keys(ScheduledOperationService::JOBS)));
            return;
        }

        $due = $jobKey !== null && $tenant !== null
            // An explicit --tenant --job is a manual fire: run it whether or not
            // its schedule says it is due (there may be no schedule at all).
            ? [['id' => null, 'tenant_id' => (int) $tenant, 'job_key' => $jobKey, 'options' => null, 'tenant_name' => null]]
            : ScheduledOperationService::due();

        if ($tenant !== null) {
            $due = array_values(array_filter($due, static fn ($j) => (int) $j['tenant_id'] === (int) $tenant));
        }
        if ($jobKey !== null) {
            $due = array_values(array_filter($due, static fn ($j) => $j['job_key'] === $jobKey));
        }

        if (!$due) {
            CLI::write('Nothing due.', 'dark_gray');
            return;
        }

        CLI::write(($dry ? 'Would run ' : 'Running ') . count($due) . ' job(s) at ' . date('Y-m-d H:i:s'), 'yellow');

        $ok = 0; $bad = 0;
        foreach ($due as $j) {
            $label = (ScheduledOperationService::JOBS[$j['job_key']][0] ?? $j['job_key'])
                   . ' · tenant ' . $j['tenant_id'] . ($j['tenant_name'] ? ' (' . $j['tenant_name'] . ')' : '');

            if ($dry) {
                CLI::write('  would run  ' . $label, 'dark_gray');
                continue;
            }

            $svc = new ScheduledOperationService((int) $j['tenant_id']);
            $r   = $svc->run(
                $j['job_key'],
                json_decode((string) ($j['options'] ?? ''), true) ?: [],
                $j['id'] === null ? 'manual' : 'cron',
                $j['id'] !== null ? (int) $j['id'] : null
            );

            $colour = match ($r['status']) {
                'completed' => 'green',
                'partial'   => 'yellow',
                'skipped'   => 'dark_gray',
                default     => 'red',
            };
            CLI::write(sprintf('  %-9s %-58s %s', $r['status'], $label, $r['message']), $colour);
            foreach (array_slice($r['errors'], 0, 3) as $e) {
                CLI::write('             ' . $e, 'red');
            }
            $r['ok'] || $r['status'] === 'skipped' ? $ok++ : $bad++;
        }

        if (!$dry) {
            CLI::write('Done. ' . $ok . ' ok, ' . $bad . ' failed.', $bad > 0 ? 'red' : 'green');
        }
    }

    /** --key=value in either of the shapes spark hands us. */
    private function opt(array $params, string $key): ?string
    {
        if (array_key_exists($key, $params) && $params[$key] !== null && $params[$key] !== true) {
            return (string) $params[$key];
        }
        foreach ($_SERVER['argv'] ?? [] as $a) {
            if (str_starts_with($a, '--' . $key . '=')) {
                return substr($a, strlen($key) + 3);
            }
        }
        return null;
    }
}
