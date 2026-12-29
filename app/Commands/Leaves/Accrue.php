<?php

namespace App\Commands\Leaves;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\Employee;
use App\Models\Leave;
use CodeIgniter\I18n\Time;

class Accrue extends BaseCommand
{
    /**
     * The Command's Group
     *
     * @var string
     */
    protected $group = 'Leaves';

    /**
     * The Command's Name
     *
     * @var string
     */
    protected $name = 'leaves:accrue';

    /**
     * The Command's Description
     *
     * @var string
     */
    protected $description = 'Accrues 1.5 leaves for all active employees for the current month.';

    /**
     * The Command's Usage
     *
     * @var string
     */
    protected $usage = 'leaves:accrue';

    /**
     * The Command's Arguments
     *
     * @var array
     */
    protected $arguments = [];

    /**
     * The Command's Options
     *
     * @var array
     */
    protected $options = [];

    /**
     * Actually execute a command.
     *
     * @param array $params
     */
    public function run(array $params)
    {
        CLI::write('Starting Monthly Leave Accrual...', 'yellow');

        $employeeModel = new Employee();
        $leaveModel = new Leave();
        $leaveLogModel = new \App\Models\LeaveLog();

        // 0. Guard: Check if accrual already ran this month
        // We use date('n') for numeric month (1-12) to match SQL MONTH()
        if ($leaveLogModel->checkIfAccrualRan(date('n'), date('Y'))) {
            CLI::error('Monthly accrual has already been processed for this month (' . date('F Y') . '). Aborting.');
            return;
        }
        
        // 1. Get all active employees
        $employees = $employeeModel->getActiveEmployees();
        $count = count($employees);
        
        CLI::write("Found {$count} active employees.", 'cyan');

        $year = date('Y');
        $month = date('F'); // Full month name for logging
        $accrualAmount = 1.5;

        // Progress Bar
        $curr = 0;
        
        foreach ($employees as $emp) {
            $curr++;
            $empId = $emp['id'];
            $empName = $emp['empName'];
            
            // Ensure balance record exists for this year
            // We use createBalance which checks and inserts if missing
            // But createBalance might init with 0 or pro-rata. 
            // If it's a new year, we might want to carry forward from last year?
            // The user says "if this leve not used this 1.5 leave carry forworde to next month".
            // This implies accumulation.
            
            // First, ensure a record exists.
            $leaveModel->createBalance($empId, $year);
            
            // Now, simply ADD 1.5 to the existing balance.
            // This handles carry-forward naturally (Previous + 1.5).
            
            // We need a method in Leave model to add Accrual.
            // I'll call adjustBalance with 'accrual' type.
            
            $leaveModel->adjustBalance(
                $empId, 
                $accrualAmount, 
                'accrual', 
                "Monthly Accrual for {$month} {$year}", 
                0 // System/Admin ID 0
            );

            // Period Leave Logic for Females
            // Check gender: F, Female, etc (case-insensitive)
            $gender = strtoupper(trim($emp['empGender']));
            if (in_array($gender, ['F', 'FEMALE', 'WOMAN'])) {
                // RESET period_leaves to 1.0 (No Carry Forward)
                // We use a direct query or new method. adjustBalance is incremental.
                // Let's do a direct update via Leave model? No, let's keep it here or add method.
                // Simple update query
                $db = \Config\Database::connect();
                $db->query("UPDATE epms_leave_balances SET period_leaves = 1.0 WHERE employee_id = ? AND year = ?", [$empId, $year]);
                
                // Log it?
                $leaveLogModel->log($empId, 'period_credit', 1.0, "Monthly Women Wellness Leave Reset for {$month}", 0);

                CLI::write(" - Reset Women Wellness Leave to 1.0 for {$empName} ({$gender})", 'purple');
            }

            CLI::write("Accrued 1.5 leaves for {$empName} ($empId)", 'green');
        }

        CLI::write('Done! Monthly accrual completed.', 'yellow');
    }
}
