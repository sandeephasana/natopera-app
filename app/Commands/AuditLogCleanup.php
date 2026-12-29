<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Deletes nato_audit_logs entries older than N days (default 90).
 * Schedule via cron:
 *   0 2 * * 0  /opt/homebrew/bin/php /path/to/spark natopera:audit-cleanup
 */
class AuditLogCleanup extends BaseCommand
{
    protected $group       = 'natopera';
    protected $name        = 'natopera:audit-cleanup';
    protected $description = 'Delete audit log entries older than N days (default 90).';
    protected $usage       = 'natopera:audit-cleanup [--days 90] [--dry-run]';
    protected $options     = [
        '--days'    => 'Retention period in days (default: 90)',
        '--dry-run' => 'Show count of rows to delete without deleting',
    ];

    public function run(array $params): void
    {
        $days   = (int) CLI::getOption('days') ?: 90;
        $dryRun = CLI::getOption('dry-run') !== null;
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $db    = \Config\Database::connect();
        $count = $db->table('nato_audit_logs')
            ->where('created_at <', $cutoff)
            ->countAllResults();

        if ($count === 0) {
            CLI::write('No audit log entries to clean up.', 'green');
            return;
        }

        if ($dryRun) {
            CLI::write("[DRY RUN] Would delete {$count} audit log entries older than {$days} days (before {$cutoff}).", 'yellow');
            return;
        }

        $db->table('nato_audit_logs')->where('created_at <', $cutoff)->delete();

        CLI::write("Deleted {$count} audit log entries older than {$days} days.", 'green');

        // Leave a cleanup record in the audit log itself
        $db->table('nato_audit_logs')->insert([
            'action'      => 'audit_cleanup',
            'actor_name'  => 'system',
            'description' => "Cleanup removed {$count} entries older than {$days} days (before {$cutoff})",
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
