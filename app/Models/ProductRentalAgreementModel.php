<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Product rental agreements — Domain A (V1.2-003).
 *
 * NOT to be confused with nato_rental_agreements, which is Domain B: a lease
 * between the school and a rental affiliate for studio space. This table is a
 * loan agreement between the school and a student for a physical item.
 *
 * `terms` holds a snapshot of the wording at signing time rather than a
 * reference to current policy, so amending the policy later never rewrites
 * agreements already signed.
 */
class ProductRentalAgreementModel extends Model
{
    public const S_DRAFT  = 'draft';
    public const S_ISSUED = 'issued';
    public const S_SIGNED = 'signed';
    public const S_CLOSED = 'closed';
    public const S_VOID   = 'void';

    protected $table         = 'nato_product_rental_agreements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'tenant_id', 'assignment_id', 'student_id', 'agreement_no', 'terms',
        'parent_email', 'deposit', 'expected_return_date',
        'signature_name', 'signed_at', 'status', 'created_by',
    ];

    /**
     * Next agreement number for a tenant, e.g. RA-2026-000014.
     *
     * Derived from the count of existing rows rather than a sequence table.
     * The unique index on (tenant_id, agreement_no) is what actually guarantees
     * uniqueness — on the rare collision the caller retries.
     */
    public function nextNumber(int $tenantId): string
    {
        $n = $this->where('tenant_id', $tenantId)->countAllResults() + 1;

        return sprintf('RA-%s-%06d', date('Y'), $n);
    }

    public function forAssignment(int $assignmentId): ?array
    {
        return $this->where('assignment_id', $assignmentId)->first();
    }
}
