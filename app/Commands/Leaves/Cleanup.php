<?php

namespace App\Commands\Leaves;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Cleanup extends BaseCommand
{
    protected $group = 'Leaves';
    protected $name = 'leaves:cleanup_task';
    protected $description = 'Cleanup and Restore Sahithi Balance';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        
        // Restore Sahithi (ID 25) Balance
        // Previous state: Used 1.0. 
        // Current state (after test): Used 0.0, Remaining 4.5.
        // Target: Used 1.0, Remaining 3.5.
        $db->query("UPDATE epms_leave_balances SET used_leaves = 1.0, remaining_leaves = 3.5 WHERE employee_id = 25 AND year = 2026");
        CLI::write("Restored Sahithi's balance.", 'green');
        
        // Remove files
        $files = [
            APPPATH . 'Commands/Leaves/TestPeriodLeave.php',
            APPPATH . 'Commands/Leaves/DebugColumns.php',
            APPPATH . 'Commands/Leaves/DebugGender.php',
            // FixDuplicates.php, Debug.php, Check.php should be gone already
        ];
        
        foreach ($files as $file) {
            if (file_exists($file)) {
                unlink($file);
                CLI::write("Deleted " . basename($file), 'yellow');
            }
        }
        
    }
}
