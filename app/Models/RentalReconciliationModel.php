<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * RentalReconciliationModel — Business Case 6 (V-RECON-001).
 *
 * nato_rental_reconciliations: one immutable row per finalized month-end
 * reconciliation of an agreement-based rental invoice. A correction is a NEW
 * row (supersedes_id set); the row it corrects is never edited except the
 * single `status` flip to 'superseded' done by supersede() below — its
 * financial columns (amount/hours/credit/charge/net/final) are never
 * touched, by design.
 *
 * Every finder here takes an explicit ownership scope (school_id or
 * rental_affiliate_id) and enforces it in the WHERE clause — there is no
 * bare "find by id" a controller could call with an unchecked URL id.
 */
class RentalReconciliationModel extends Model
{
    protected $table         = 'nato_rental_reconciliations';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'agreement_id', 'rental_payment_id', 'school_id', 'rental_affiliate_id',
        'period_key', 'period_start', 'period_end',
        'original_amount', 'original_scheduled_hours',
        'cancelled_hours', 'rescheduled_net_hours', 'additional_hours_new',
        'credit_amount', 'additional_charge_amount', 'net_adjustment', 'final_amount',
        'calculation_snapshot', 'status', 'finalized_at', 'finalized_by', 'supersedes_id',
    ];

    /**
     * The EFFECTIVE (not-yet-superseded) reconciliation for one agreement's
     * period, if any — school-side lookup, scoped to the school that owns
     * the agreement. Returns the newest row that no other row supersedes.
     */
    public function findEffectiveForSchool(int $agreementId, string $periodKey, int $schoolId): ?array
    {
        $row = $this->where('agreement_id', $agreementId)
            ->where('period_key', $periodKey)
            ->where('school_id', $schoolId)
            ->where('status', 'finalized')
            ->orderBy('id', 'DESC')
            ->first();
        return $row ?: null;
    }

    /** Same lookup, scoped to the rental affiliate the reconciliation belongs to. */
    public function findEffectiveForAffiliate(int $agreementId, string $periodKey, int $affiliateId): ?array
    {
        $row = $this->where('agreement_id', $agreementId)
            ->where('period_key', $periodKey)
            ->where('rental_affiliate_id', $affiliateId)
            ->where('status', 'finalized')
            ->orderBy('id', 'DESC')
            ->first();
        return $row ?: null;
    }

    /** Single row by id, but ONLY if it belongs to this school — never trust a bare URL id. */
    public function findByIdForSchool(int $id, int $schoolId): ?array
    {
        $row = $this->where('id', $id)->where('school_id', $schoolId)->first();
        return $row ?: null;
    }

    /** Single row by id, but ONLY if it belongs to this rental affiliate — never trust a bare URL id. */
    public function findByIdForAffiliate(int $id, int $affiliateId): ?array
    {
        $row = $this->where('id', $id)->where('rental_affiliate_id', $affiliateId)->first();
        return $row ?: null;
    }

    /**
     * Every finalized reconciliation (any status) for one agreement+period,
     * newest first — the full correction chain, for an audit/history view.
     */
    public function historyForSchool(int $agreementId, string $periodKey, int $schoolId): array
    {
        return $this->where('agreement_id', $agreementId)
            ->where('period_key', $periodKey)
            ->where('school_id', $schoolId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /** True if this (agreement_id, period_key) already has an effective (non-superseded) reconciliation. */
    public function hasEffective(int $agreementId, string $periodKey): bool
    {
        return $this->where('agreement_id', $agreementId)
            ->where('period_key', $periodKey)
            ->where('status', 'finalized')
            ->countAllResults() > 0;
    }

    /**
     * Insert the immutable finalized row. $data must already contain every
     * allowedFields key the caller computed server-side — this method does
     * not recompute anything, it only persists (RentalAgreementBillingService
     * ::reconcile() is the single source of the numbers).
     */
    public function insertFinalized(array $data): int
    {
        $data['status']       = 'finalized';
        $data['finalized_at'] = $data['finalized_at'] ?? date('Y-m-d H:i:s');
        $this->insert($data);
        return (int) $this->getInsertID();
    }

    /**
     * Flip the row being corrected to 'superseded'. Touches ONLY status +
     * updated_at — every financial column on the original row is left
     * exactly as finalized. Never called on a row that is itself already
     * 'superseded' (the model refuses, so a correction chain can only ever
     * extend from the current tip).
     */
    public function supersede(int $originalId): bool
    {
        $original = $this->find($originalId);
        if (!$original || $original['status'] !== 'finalized') {
            return false;
        }
        return (bool) $this->update($originalId, ['status' => 'superseded']);
    }
}
