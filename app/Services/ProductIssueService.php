<?php

namespace App\Services;

use App\Libraries\Notifier;
use App\Models\ProductAssignmentModel;

/**
 * ProductIssueService — E013 §1.
 *
 * Issuing a product to a student is NOT a simple insert: a rental books a
 * deposit and an expected return date, while a purchase raises an invoice in
 * nato_orders and points the student at the pay screen. That logic lived inside
 * Admin\Classes::assignProduct, so a second bulk path would have had to copy it
 * — and any copy would drift (the first draft of the bulk handler invented a
 * `status` value that is not even in the enum, and skipped the invoice).
 *
 * The rule is extracted here verbatim so Classes and BulkOperationService share
 * one implementation. Behaviour is unchanged; only its home moved.
 */
class ProductIssueService
{
    /**
     * Issue one product to one student.
     *
     * @param array  $product  A row from ProductModel::getDetail().
     * @param string $kind     'purchase' | 'rental'
     * @param array  $opts     quantity, expected_return_date, notes, created_by,
     *                         event_id (V2.5.000 — optional; records WHICH event the
     *                         item was issued for. Omitted by every pre-existing
     *                         caller, which stores NULL exactly as before.)
     * @return array{assignment_id:int, order_id:?int, kind:string, amount:float}
     */
    public function issue(int $tenantId, array $product, int $studentId, string $kind, array $opts = []): array
    {
        $qty      = max(1, (int) ($opts['quantity'] ?? 1));
        $returnDt = ($opts['expected_return_date'] ?? '') ?: date('Y-m-d', strtotime('+30 days'));
        $notes    = $opts['notes'] ?? null;
        $userId   = (int) ($opts['created_by'] ?? session()->get('user_id'));
        $now      = date('Y-m-d H:i:s');

        $db       = \Config\Database::connect();
        $assign   = new ProductAssignmentModel();
        $notifier = new Notifier();

        $base = [
            'tenant_id'  => $tenantId,
            'product_id' => (int) $product['id'],
            'student_id' => $studentId,
            // V2.5.000 — event context, or NULL for a class/bulk/manual issue.
            // The caller has already proven the event belongs to this tenant;
            // nothing else about the purchase/rental rule below changes.
            'event_id'   => isset($opts['event_id']) && (int) $opts['event_id'] > 0
                                ? (int) $opts['event_id'] : null,
            'kind'       => $kind,
            'quantity'   => $qty,
            'issue_date' => date('Y-m-d'),
            'notes'      => $notes,
            'created_by' => $userId,
            'created_at' => $now,
        ];

        // V2.6.000 — when this issue belongs to an event, the student notification
        // must say WHICH event and WHAT action, not just "a new product". Resolved
        // once here, tenant-scoped; null for every non-event issue, which leaves
        // the original wording below completely untouched.
        $eventName = null;
        if (!empty($base['event_id'])) {
            $ev = $db->table('nato_events')
                ->select('name')
                ->where('id', (int) $base['event_id'])->where('tenant_id', $tenantId)
                ->get()->getRowArray();
            $eventName = $ev['name'] ?? null;
        }

        if ($kind === 'rental') {
            $fee     = (float) $product['rental_fee'] * $qty;
            $deposit = (float) $product['security_deposit'] * $qty;

            // V5.2.000 — raise an invoice for the rental fee, exactly as the
            // purchase branch below already does. Previously this returned
            // order_id => null, so a rental assigned from a class, an event or
            // the admin screen had NO nato_orders row — and student/pay/{order}
            // needs one. That single omission is why an assigned rental could
            // never be paid from the student portal, regardless of where it came
            // from. Same table, same invoice_type, same status vocabulary: no
            // second billing path is introduced.
            //
            // A zero-fee rental raises no invoice (nothing is owed), which keeps
            // free costume issues behaving exactly as before.
            $rentalOrderId = null;
            if ($fee > 0) {
                $rbill = 'RNT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $db->table('nato_orders')->insert([
                    'tenant_id'      => $tenantId,
                    'student_id'     => $studentId,
                    'product_id'     => (int) $product['id'],
                    'bill_id'        => $rbill,
                    'invoice_type'   => 'product',
                    'payable_amount' => $fee,
                    'paid_amount'    => 0,
                    'status'         => 'pending',
                    'notes'          => 'Rental: ' . $product['name'] . ' ×' . $qty,
                    'created_at'     => $now,
                ]);
                $rentalOrderId = (int) $db->insertID();
            }

            $assign->insert($base + [
                'order_id'             => $rentalOrderId,
                'status'               => 'active',
                'expected_return_date' => $returnDt,
                'amount'               => $fee,
                'deposit'              => $deposit,
                'fee_collected'        => 0,
            ]);
            $assignmentId = (int) $db->insertID();

            $notifier->notifyStudent($tenantId, $studentId, [
                'type'  => 'product', 'icon' => 'ri-hand-coin-line',
                'title' => $eventName
                    ? 'Costume required for ' . $eventName
                    : 'You have been assigned a new product',
                'body'  => ($eventName
                        ? $product['name'] . ' has been assigned to you for ' . $eventName . '. '
                          . 'Type: Rental · Quantity: ' . $qty . ' · '
                          . ($fee > 0 ? 'Amount: $' . number_format($fee, 2) . ' · ' : '')
                          . 'Return by ' . date('d M Y', strtotime($returnDt))
                          . ($deposit > 0 ? ' · Refundable deposit $' . number_format($deposit, 2) : '')
                          . '. Action: Rent / Pay.'
                        : 'Rental: ' . $product['name'] . ' — Fee $' . number_format($fee, 2)
                          . ', return by ' . date('d M Y', strtotime($returnDt))
                          . ($deposit > 0 ? ', refundable deposit $' . number_format($deposit, 2) : ''))
                    . ' Please collect it from the school office and sign the rental agreement.',
                'link'  => $rentalOrderId ? 'student/pay/' . $rentalOrderId : 'student/store',
            ]);

            return ['assignment_id' => $assignmentId, 'order_id' => $rentalOrderId, 'kind' => $kind, 'amount' => $fee];
        }

        // Audio / video (digital media) — one copy per student, never stock.
        // A free media resource raises NO invoice (nothing is owed) and is marked
        // settled so the student can open the file at once; a priced one falls
        // through to the ordinary purchase path below, invoice and all.
        $mediaType = \App\Libraries\ResourceType::of($product);
        if (!empty($opts['media']) && \App\Libraries\ResourceType::isMedia($mediaType)
            && (float) $product['price'] <= 0) {
            $assign->insert(['quantity' => 1] + $base + [
                'order_id'      => null,
                'status'        => 'purchased',
                'amount'        => 0,
                'fee_collected' => 1,
            ]);
            $assignmentId = (int) $db->insertID();
            $label = \App\Libraries\ResourceType::label($mediaType);
            $notifier->notifyStudent($tenantId, $studentId, [
                'type'  => 'product', 'icon' => \App\Libraries\ResourceType::ICONS[$mediaType],
                'title' => $eventName ? $label . ' for ' . $eventName : 'New ' . strtolower($label) . ' shared with you',
                'body'  => $product['name'] . ($eventName ? ' has been shared with you for ' . $eventName . '.' : ' has been shared with you.')
                         . ' Open My School Resources to play or download it. No payment is needed.',
                'link'  => 'student/store',
            ]);

            return ['assignment_id' => $assignmentId, 'order_id' => null, 'kind' => 'purchase', 'amount' => 0.0];
        }

        // Purchase → raise the invoice first, then link the assignment to it.
        $amount = (float) $product['price'] * $qty;
        $bill   = 'PRD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $db->table('nato_orders')->insert([
            'tenant_id'      => $tenantId,
            'student_id'     => $studentId,
            'product_id'     => (int) $product['id'],
            'bill_id'        => $bill,
            'invoice_type'   => 'product',
            'payable_amount' => $amount,
            'paid_amount'    => 0,
            'due_amount'     => $amount,
            'status'         => 'pending',
            'notes'          => $notes ? $notes . ' (' . $product['name'] . ' ×' . $qty . ')'
                                       : $product['name'] . ' ×' . $qty,
            'created_at'     => $now,
        ]);
        $orderId = (int) $db->insertID();

        $assign->insert($base + [
            'order_id'      => $orderId,
            'status'        => 'purchased',
            'amount'        => $amount,
            'fee_collected' => 0,
        ]);
        $assignmentId = (int) $db->insertID();

        $notifier->notifyStudent($tenantId, $studentId, [
            'type'  => 'product', 'icon' => 'ri-shopping-bag-3-line',
            'title' => $eventName
                ? 'Product required for ' . $eventName
                : 'You have been assigned a new product',
            'body'  => $eventName
                ? $product['name'] . ' has been assigned to you for ' . $eventName . '. '
                  . 'Type: Purchase · Quantity: ' . $qty . ' · Amount: $' . number_format($amount, 2)
                  . '. Action: Purchase / Pay.'
                : 'Purchase: ' . $product['name'] . ' — $' . number_format($amount, 2)
                  . '. Tap Buy Now to complete your payment.',
            'link'  => 'student/pay/' . $orderId,
        ]);

        return ['assignment_id' => $assignmentId, 'order_id' => $orderId, 'kind' => $kind, 'amount' => $amount];
    }

    /** Resolve a product's issue kind, honouring a 'both' product's caller choice. */
    public function resolveKind(array $product, ?string $requested): string
    {
        if (($product['kind'] ?? '') === 'both') {
            return $requested === 'rental' ? 'rental' : 'purchase';
        }
        return (string) $product['kind'];
    }
}
