<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Rental reservations — Domain A (V1.2-003).
 *
 * A reservation is a claim on stock made before issuance. It never decrements
 * nato_products.quantity; availability is computed instead (see
 * ProductRentalService::availability), so an abandoned or expired reservation
 * cannot permanently strand stock.
 */
class ProductReservationModel extends Model
{
    public const S_PENDING   = 'pending';
    public const S_APPROVED  = 'approved';
    public const S_REJECTED  = 'rejected';
    public const S_CANCELLED = 'cancelled';
    public const S_EXPIRED   = 'expired';
    public const S_FULFILLED = 'fulfilled';

    /** States that hold stock against availability. */
    public const HOLDING = [self::S_PENDING, self::S_APPROVED];

    protected $table         = 'nato_product_reservations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'tenant_id', 'product_id', 'student_id', 'quantity',
        'requested_from', 'requested_to', 'status', 'expires_at',
        'decided_by', 'decided_at', 'decision_note', 'assignment_id', 'notes',
        // V7.0.000 — rental-affiliate renter (migration 69): who, the fee
        // snapshot taken at request time, and the rental invoice raised on approval.
        'affiliate_id', 'rental_fee', 'rental_invoice_id',
    ];

    protected $validationRules = [
        'tenant_id'  => 'required|is_natural_no_zero',
        'product_id' => 'required|is_natural_no_zero',
        // V7.0.000 — a reservation is owned by a student OR a rental affiliate;
        // AffiliateRentalService guarantees exactly one is set.
        'student_id'   => 'permit_empty|is_natural_no_zero',
        'affiliate_id' => 'permit_empty|is_natural_no_zero',
        'quantity'   => 'required|is_natural_no_zero',
    ];

    /** Reservations for a tenant, newest first, with product and student joined. */
    public function queue(int $tenantId, ?string $status = null, int $limit = 200): array
    {
        $b = $this->select('nato_product_reservations.*,
                p.name AS product_name, p.rental_fee, p.security_deposit, p.quantity AS stock,
                s.first_name, s.last_name')
            ->join('nato_products p', 'p.id = nato_product_reservations.product_id', 'left')
            ->join('nato_students s', 's.id = nato_product_reservations.student_id', 'left')
            ->where('nato_product_reservations.tenant_id', $tenantId);

        if ($status !== null && $status !== '') {
            $b->where('nato_product_reservations.status', $status);
        }

        return $b->orderBy('nato_product_reservations.created_at', 'DESC')->findAll($limit);
    }

    /** Quantity currently held against a product by live reservations. */
    public function heldQuantity(int $productId, ?int $exceptId = null): int
    {
        $b = $this->selectSum('quantity', 'q')
            ->where('product_id', $productId)
            ->whereIn('status', self::HOLDING);

        if ($exceptId !== null) {
            $b->where('id !=', $exceptId);
        }

        return (int) ($b->first()['q'] ?? 0);
    }

    /** Approved reservations whose hold has lapsed. */
    public function lapsed(string $now): array
    {
        return $this->where('status', self::S_APPROVED)
            ->where('expires_at IS NOT NULL', null, false)
            ->where('expires_at <', $now)
            ->findAll(500);
    }

    public function forStudent(int $studentId, int $tenantId): array
    {
        return $this->select('nato_product_reservations.*, p.name AS product_name')
            ->join('nato_products p', 'p.id = nato_product_reservations.product_id', 'left')
            ->where('nato_product_reservations.student_id', $studentId)
            ->where('nato_product_reservations.tenant_id', $tenantId)
            ->orderBy('nato_product_reservations.created_at', 'DESC')
            ->findAll(100);
    }
}
