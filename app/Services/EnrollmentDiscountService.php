<?php

namespace App\Services;

use App\Libraries\EnrollmentDiscount;
use App\Models\AuditModel;
use App\Models\EnrollmentModel;
use App\Models\InvoiceModel;

/**
 * V5.6.000 — set ONE enrollment's discount (% or fixed $) and, optionally, re-price
 * its unpaid class-fee invoice. Shared by the class hub (Admin\Classes::setDiscount)
 * and Student 360 (Admin\Enrollments::updateDiscount) so both behave identically.
 *
 * Invoice rules (unchanged money-safety guarantees):
 *   • unpaid live class_fee invoice   → re-priced through the EXISTING
 *     InvoiceModel::resetClassFeeForEnrollment() (cancel + regenerate; never deleted)
 *   • any payment / pending approval  → discount saved, invoice NOT touched
 *   • no invoice yet (Billing Pending) → discount saved, used when it is created
 */
class EnrollmentDiscountService
{
    /**
     * @param int|null $classId when given, the enrollment must belong to this class
     * @return array{ok:bool, msg:string, repriced?:bool, payable?:float}
     */
    public function apply(int $tenantId, int $enrollmentId, $rawValue, $rawType, bool $applyInvoice, ?int $classId = null): array
    {
        $type  = EnrollmentDiscount::type($rawType);
        $raw   = trim((string) $rawValue);
        if ($raw === '' || !is_numeric($raw)) {
            return ['ok' => false, 'msg' => $type === EnrollmentDiscount::AMOUNT
                ? 'Enter a discount amount in dollars.' : 'Enter a discount between 0% and 100%.'];
        }
        $value = round((float) $raw, 2);

        $db = \Config\Database::connect();
        $q  = $db->table('nato_enrollments e')
            ->select('e.*, c.name AS class_name, c.class_fee')
            ->join('nato_classes c', 'c.id = e.class_id', 'left')
            ->where('e.id', $enrollmentId)->where('e.tenant_id', $tenantId);
        if ($classId !== null) {
            $q->where('e.class_id', $classId);
        }
        $enr = $q->get()->getRowArray();
        if (!$enr) {
            return ['ok' => false, 'msg' => $classId !== null ? 'Enrollment not found in this class.' : 'Enrollment not found.'];
        }

        $fee = (float) ($enr['class_fee'] ?? 0);
        if ($err = EnrollmentDiscount::error($value, $type, $fee)) {
            return ['ok' => false, 'msg' => $err];
        }
        // 0 is 0 whichever way it is written — store it as a plain "no discount".
        if (!EnrollmentDiscount::has($value)) {
            $type = EnrollmentDiscount::PERCENT;
        }

        $prevVal  = (float) $enr['discount'];
        $prevType = EnrollmentDiscount::type($enr['discount_type'] ?? null);
        $changed  = abs($prevVal - $value) > 0.001 || ($prevType !== $type && EnrollmentDiscount::has($value));
        $label    = EnrollmentDiscount::label($value, $type);

        if ($changed) {
            (new EnrollmentModel())->updateDiscount($enrollmentId, $tenantId, $value, $type);
            AuditModel::record('discount_changed', [
                'entity_type' => 'enrollment', 'entity_id' => $enrollmentId,
                'description' => 'Enrollment discount changed from ' . EnrollmentDiscount::label($prevVal, $prevType)
                    . ' to ' . $label . ' (class "' . ($enr['class_name'] ?? '') . '").',
            ]);
        }

        $saved = EnrollmentDiscount::has($value)
            ? ($changed ? 'Discount set to ' . $label . ' off.' : 'Discount is already ' . $label . ' off.')
            : ($changed ? 'Discount removed.' : 'No discount is set.');

        if (!$applyInvoice) {
            return ['ok' => true, 'msg' => $saved . ' The current invoice was left as it is.'];
        }

        $live = $db->table('nato_orders')
            ->where('enrollment_id', $enrollmentId)->where('invoice_type', 'class_fee')
            ->where('status !=', 'cancelled')
            ->get()->getRowArray();
        if (!$live) {
            return ['ok' => true, 'msg' => $saved . ' No invoice yet — it will be used when the invoice is created.'];
        }

        $expected = EnrollmentDiscount::payable($fee, $value, $type);
        if (abs((float) $live['payable_amount'] - $expected) < 0.005) {
            return ['ok' => true, 'msg' => $saved . ' The invoice is already $' . number_format($expected, 2) . '.',
                    'repriced' => false, 'payable' => $expected];
        }

        $r = (new InvoiceModel())->resetClassFeeForEnrollment(
            $tenantId, $enrollmentId, 'Cancelled — re-priced after discount changed to ' . $label . '.'
        );
        if (!$r['ok']) {
            // Refused because money is already on the invoice — the discount itself is saved.
            return ['ok' => true, 'msg' => $saved . ' The invoice was NOT changed: '
                . lcfirst(preg_replace('/^Cannot reset — /u', '', $r['msg']))];
        }

        AuditModel::record('class_fee_reset', [
            'entity_type' => 'enrollment', 'entity_id' => $enrollmentId,
            'description' => 'Class fee re-priced to $' . number_format($expected, 2) . ' after a ' . $label
                . ' discount for enrollment #' . $enrollmentId . ' in class "' . ($enr['class_name'] ?? '') . '"',
        ]);

        return ['ok' => true, 'msg' => $saved . ' Invoice updated to $' . number_format($expected, 2) . '.',
                'repriced' => true, 'payable' => $expected];
    }
}
