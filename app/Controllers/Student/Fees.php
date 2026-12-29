<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\StudentModel;
use App\Models\PaymentModel;

class Fees extends BaseController
{
    private StudentModel $studentModel;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
    }

    public function index(): string
    {
        $userId  = (int) session()->get('user_id');
        // V2.7.001 — event-expense invoices carry their event + expense name for display.
        $pending = \App\Services\EventExpenseService::decorate($this->studentModel->getOutstandingFees($userId));
        $history = $this->studentModel->getPaymentHistory($userId, 30);
        $submissions = (new PaymentModel())->getStudentSubmissions($userId, 50);
        $totalDue = array_sum(array_column($pending, 'due_amount'));

        // Payments the student submitted that are still awaiting verification
        $awaiting = array_values(array_filter($submissions, fn($s) => $s['status'] === 'pending_verification'));
        // Recently rejected (so the student knows to re-submit)
        $rejected = array_values(array_filter($submissions, fn($s) => $s['status'] === 'rejected'));

        // Extra summary info
        $totalPaid        = (float) array_sum(array_column($history, 'amount'));
        $totalBilled      = $totalPaid + $totalDue;
        $awaitingOrderIds = array_map('intval', array_column($awaiting, 'order_id'));
        $nextDue = null;
        foreach ($pending as $f) {
            if (!empty($f['due_date']) && !in_array((int) $f['id'], $awaitingOrderIds, true)) {
                $nextDue = ($nextDue === null || $f['due_date'] < $nextDue) ? $f['due_date'] : $nextDue;
            }
        }

        return view('student/fees', [
            'title'            => 'My Fees',
            'pending'          => $pending,
            'history'          => $history,
            'awaiting'         => $awaiting,
            'rejected'         => $rejected,
            'totalDue'         => $totalDue,
            'totalPaid'        => $totalPaid,
            'totalBilled'      => $totalBilled,
            'nextDue'          => $nextDue,
            'awaitingOrderIds' => $awaitingOrderIds,
        ]);
    }
}
