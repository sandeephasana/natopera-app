<?php

namespace App\Services;

use App\Libraries\EnrollmentDiscount;
use App\Models\AuditModel;
use App\Models\EnrollmentModel;
use App\Models\InvoiceModel;

/**
 * V5.7.011 — give a discount (% or fixed $) straight from the invoice list.
 *
 * Class-fee invoice (linked to an enrollment):
 *   the discount is stored on the ENROLLMENT (nato_enrollments.discount/_type),
 *   exactly like the class hub and Student 360, so every later re-price
 *   (fee sync, transfer, reset) keeps it. It REPLACES any earlier enrollment
 *   discount and is worked out from the class fee — the same
 *   EnrollmentDiscount::payable() formula every invoice price uses.
 * Any other invoice (product, CC / late fee, membership, other):
 *   the discount comes off the invoice's current amount.
 *
 * Money-safety rules (same spirit as repriceForClassTransfer):
 *   • only pending / partial / overdue invoices; never paid, cancelled, refunded
 *   • refused while a payment is awaiting verification
 *   • paid_amount and nato_payments are never written — only payable_amount
 *     and the recomputed status change (due_amount is a generated column)
 *   • the new amount can never fall below what is already paid, nor reach $0
 *     (a full waiver is "Cancel invoice")
 *   The invoice is re-priced IN PLACE, so it keeps its invoice number.
 */
class InvoiceDiscountService
{
    private const OPEN = ['pending', 'partial', 'overdue'];

    /** @return array{ok:bool, msg:string, payable?:float, due?:float, status?:string} */
    public function apply(int $tenantId, int $orderId, $rawValue, $rawType): array
    {
        $db    = \Config\Database::connect();
        $order = $db->table('nato_orders')->where('id', $orderId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$order) {
            return ['ok' => false, 'msg' => 'Invoice not found.'];
        }
        if (!in_array($order['status'], self::OPEN, true)) {
            return ['ok' => false, 'msg' => 'Only unpaid or part-paid invoices can get a discount (this one is ' . $order['status'] . ').'];
        }
        $pending = $db->table('nato_payments')->where('order_id', $orderId)->where('status', 'pending_verification')->countAllResults();
        if ($pending > 0) {
            return ['ok' => false, 'msg' => 'A payment for this invoice is awaiting verification. Approve or reject it first, then give the discount.'];
        }

        $type = EnrollmentDiscount::type($rawType);
        $raw  = trim((string) $rawValue);
        if ($raw === '' || !is_numeric($raw)) {
            return ['ok' => false, 'msg' => $type === EnrollmentDiscount::AMOUNT ? 'Enter a discount amount in dollars.' : 'Enter a discount between 0% and 100%.'];
        }
        $value  = round((float) $raw, 2);
        $paid   = (float) $order['paid_amount'];
        $oldPay = (float) $order['payable_amount'];
        $bill   = $order['bill_id'] ?: ('#' . $orderId);

        // ── which amount the discount is worked out from ────────────────────
        $enr = null;
        if ($order['invoice_type'] === 'class_fee' && !empty($order['enrollment_id'])) {
            $enr = $db->table('nato_enrollments e')
                ->select('e.id, e.discount, e.discount_type, c.class_fee, c.name AS class_name')
                ->join('nato_classes c', 'c.id = e.class_id AND c.tenant_id = e.tenant_id', 'left')
                ->where('e.id', (int) $order['enrollment_id'])->where('e.tenant_id', $tenantId)
                ->get()->getRowArray() ?: null;
        }
        $isClass = $enr !== null && (float) ($enr['class_fee'] ?? 0) > 0;
        $base    = $isClass ? (float) $enr['class_fee'] : $oldPay;

        if ($err = EnrollmentDiscount::error($value, $type, $base)) {
            return ['ok' => false, 'msg' => str_replace('the class fee', $isClass ? 'the class fee' : 'the invoice amount', $err)];
        }
        if (!$isClass && !EnrollmentDiscount::has($value)) {
            return ['ok' => false, 'msg' => 'Enter a discount greater than 0.'];
        }

        $label   = EnrollmentDiscount::label($value, $type);
        $payable = EnrollmentDiscount::payable($base, $value, $type);
        if ($payable <= 0.0) {
            return ['ok' => false, 'msg' => 'A discount cannot bring the invoice to $0. To waive the whole invoice, cancel it instead.'];
        }
        if ($payable < $paid - 0.005) {
            return ['ok' => false, 'msg' => 'That discount would make the invoice $' . number_format($payable, 2)
                . ', less than the $' . number_format($paid, 2) . ' already paid. Use a smaller discount.'];
        }

        $prevLabel = $isClass && EnrollmentDiscount::has($enr['discount'])
            ? EnrollmentDiscount::label($enr['discount'], $enr['discount_type'] ?? null) : null;
        $sameEnr   = $isClass && abs((float) $enr['discount'] - $value) < 0.001
            && (EnrollmentDiscount::type($enr['discount_type'] ?? null) === $type || !EnrollmentDiscount::has($value));
        if (abs($payable - $oldPay) < 0.005 && (!$isClass || $sameEnr)) {
            return ['ok' => true, 'msg' => 'Invoice ' . $bill . ' is already $' . number_format($oldPay, 2) . ' — nothing changed.',
                    'payable' => $oldPay, 'due' => round($oldPay - $paid, 2), 'status' => $order['status']];
        }

        $note = $isClass
            ? (EnrollmentDiscount::has($value) ? 'Discount ' . $label . ' off the class fee $' . number_format($base, 2) : 'Discount removed')
              . ' — invoice re-priced from $' . number_format($oldPay, 2) . ' to $' . number_format($payable, 2) . '.'
            : 'Discount ' . $label . ' — invoice reduced from $' . number_format($oldPay, 2) . ' to $' . number_format($payable, 2) . '.';

        $db->transStart();
        if ($isClass && !$sameEnr) {
            (new EnrollmentModel())->updateDiscount((int) $enr['id'], $tenantId, $value, EnrollmentDiscount::has($value) ? $type : EnrollmentDiscount::PERCENT);
            AuditModel::record('discount_changed', [
                'entity_type' => 'enrollment', 'entity_id' => (int) $enr['id'],
                'description' => 'Enrollment discount changed from ' . ($prevLabel ?? '0%') . ' to ' . $label
                    . ' (class "' . ($enr['class_name'] ?? '') . '") from invoice ' . $bill . '.',
            ]);
        }
        if (abs($payable - $oldPay) >= 0.005) {
            // paid_amount is deliberately absent — payments are never rewritten.
            $db->table('nato_orders')->where('id', $orderId)->where('tenant_id', $tenantId)->update([
                'payable_amount' => $payable,
                'notes'          => trim((($order['notes'] ?? '') !== '' ? $order['notes'] . ' | ' : '') . $note),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            AuditModel::record('invoice_discounted', [
                'entity_type' => 'order', 'entity_id' => $orderId,
                'description' => $note . ($paid > 0 ? ' Paid $' . number_format($paid, 2) . ' preserved.' : ''),
            ]);
            (new InvoiceModel())->refreshStatus($orderId);   // status + "invoice_paid" edge
        }
        $db->transComplete();
        if (!$db->transStatus()) {
            return ['ok' => false, 'msg' => 'Could not save the discount — nothing was changed. Please try again.'];
        }

        $after  = $db->table('nato_orders')->select('payable_amount, paid_amount, status')->where('id', $orderId)->get()->getRowArray();
        $due    = round((float) $after['payable_amount'] - (float) $after['paid_amount'], 2);
        $msg    = (EnrollmentDiscount::has($value) ? $label . ' discount given on ' : 'Discount removed from ') . $bill
                . ' — new amount $' . number_format((float) $after['payable_amount'], 2)
                . ($due > 0 ? ', balance $' . number_format($due, 2) . '.' : ', now fully paid.');

        return ['ok' => true, 'msg' => $msg, 'payable' => (float) $after['payable_amount'], 'due' => $due, 'status' => $after['status']];
    }
}
