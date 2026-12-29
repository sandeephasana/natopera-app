<?php

namespace App\Controllers\Parents;

/** Family payment view — child-wise outstanding, combined balance, combined history. */
class Fees extends BaseParent
{
    public function index(): string
    {
        $family   = $this->pm->familyFees($this->pEmail, $this->pTenant);
        $children = $this->pm->children($this->pEmail, $this->pTenant);

        // Per-child pending invoices (for the Pay buttons)
        $pending = [];
        foreach ($children as $c) {
            $rows = \App\Services\EventExpenseService::decorate($this->pm->childPending((int) $c['id']));
            if ($rows) {
                $pending[] = ['child' => $c, 'invoices' => $rows];
            }
        }

        return view('parent/fees', [
            'title'    => 'Family Fees',
            'family'   => $family,
            'pending'  => $pending,
            'history'  => $this->pm->combinedHistory($this->pEmail, $this->pTenant, 40),
        ]);
    }
}
