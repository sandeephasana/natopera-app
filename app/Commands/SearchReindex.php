<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\SearchIndexService;

/**
 * E011 — Backfill / rebuild nato_search_index for all tenants or a single tenant.
 *
 * Usage:
 *   php spark search:reindex             — rebuild for ALL tenants
 *   php spark search:reindex --tenant=5  — rebuild for tenant 5 only
 *   php spark search:reindex --truncate  — clear index first, then rebuild
 */
class SearchReindex extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'search:reindex';
    protected $description = 'Rebuild the nato_search_index for all (or one) tenant(s).';
    protected $usage       = 'search:reindex [--tenant=<id>] [--truncate]';
    protected $options     = [
        '--tenant'   => 'Tenant ID to reindex (default: all)',
        '--truncate' => 'Truncate the index before rebuilding',
    ];

    public function run(array $params)
    {
        $db = \Config\Database::connect();

        $tenantId = CLI::getOption('tenant') ? (int) CLI::getOption('tenant') : null;
        $truncate = array_key_exists('truncate', $params)
            || in_array('--truncate', $_SERVER['argv'] ?? [], true);

        if ($truncate) {
            if ($tenantId) {
                $db->table('nato_search_index')->where('tenant_id', $tenantId)->delete();
                CLI::write("Cleared index for tenant {$tenantId}.", 'yellow');
            } else {
                $db->table('nato_search_index')->truncate();
                CLI::write("Index truncated.", 'yellow');
            }
        }

        if ($tenantId) {
            $tenants = $db->query("SELECT id, name FROM nato_tenants WHERE id=?", [$tenantId])->getResultArray();
        } else {
            $tenants = $db->query("SELECT id, name FROM nato_tenants WHERE type='school' ORDER BY id")->getResultArray();
        }

        if (empty($tenants)) {
            CLI::write("No tenants found.", 'red');
            return;
        }

        $totals = [];
        $start  = microtime(true);

        foreach ($tenants as $tenant) {
            CLI::write("Indexing tenant [{$tenant['id']}] {$tenant['name']} …", 'cyan');
            $log = SearchIndexService::reindexTenant((int) $tenant['id']);
            foreach ($log['counts'] as $type => $cnt) {
                $totals[$type] = ($totals[$type] ?? 0) + $cnt;
                if ($cnt > 0) CLI::write("  {$type}: {$cnt}", 'light_gray');
            }
        }

        $elapsed = round(microtime(true) - $start, 2);
        CLI::write("", '');
        CLI::write("Done in {$elapsed}s. Index totals:", 'green');
        foreach ($totals as $type => $cnt) {
            CLI::write("  {$type}: {$cnt}");
        }
    }
}
