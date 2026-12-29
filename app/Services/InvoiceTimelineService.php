<?php

namespace App\Services;

/**
 * Invoice Timeline (V3.0.001) — read-only.
 *
 * Assembles one invoice's chronological history from records that ALREADY
 * exist. It creates nothing, writes nothing and owns no business rules; it is
 * purely a projection. The assembly pattern (and the returned row shape)
 * deliberately mirrors StudentProfileModel::timeline(), so the same rendering
 * partial serves both.
 *
 * Sources, in order of reliability:
 *   1. nato_orders            — the invoice row itself (created_at is authoritative)
 *   2. nato_payments          — one row per payment: submitted / reviewed / settled
 *   3. nato_payment_proofs    — proof uploads (time only; the table has no uploader)
 *   4. nato_audit_logs        — lifecycle events, resolved to this invoice three ways:
 *        • entity_type='order'      AND entity_id = this invoice
 *        • entity_type='payment'    AND entity_id IN (this invoice's payments)
 *        • entity_type='enrollment' AND entity_id = this invoice's enrollment
 *
 * Returned row shape (identical to StudentProfileModel::timeline()):
 *   ['ts','icon','color','title','detail','actor','amount','status']
 */
class InvoiceTimelineService
{
    private \CodeIgniter\Database\BaseConnection $db;

    /** action => [icon, colour, label] for audit-sourced rows. */
    private const AUDIT_META = [
        'invoice_created'        => ['ri-file-add-line',        '#0ea5e9', 'Invoice created'],
        'invoice_cancelled'      => ['ri-close-circle-line',    '#ef4444', 'Invoice cancelled'],
        'invoice_fee_synced'     => ['ri-refresh-line',         '#0ea5e9', 'Fee synchronised'],
        'invoice_overdue'        => ['ri-alarm-warning-line',   '#d97706', 'Marked overdue'],
        'invoice_paid'           => ['ri-checkbox-circle-line', '#10b981', 'Invoice settled'],
        'invoice_deleted'        => ['ri-delete-bin-line',      '#ef4444', 'Invoice deleted'],
        'class_transferred'      => ['ri-swap-box-line',        '#0ea5e9', 'Class transferred'],
        'discount_changed'       => ['ri-percent-line',         '#0ea5e9', 'Discount changed'],
        'class_fee_reset'        => ['ri-refresh-line',         '#0ea5e9', 'Class fee reset'],
        'payment_submitted'      => ['ri-upload-2-line',        '#d97706', 'Manual payment submitted'],
        'payment_recorded'       => ['ri-money-dollar-circle-line', '#10b981', 'Payment recorded'],
        'payment_approved'       => ['ri-shield-check-line',    '#10b981', 'Manual payment approved'],
        'payment_rejected'       => ['ri-close-circle-line',    '#ef4444', 'Manual payment rejected'],
        'payment_info_requested' => ['ri-question-answer-line', '#d97706', 'More info requested'],
        'payment_refunded'       => ['ri-refund-2-line',        '#d97706', 'Payment refunded'],
    ];

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * @return array<int,array<string,mixed>> newest first
     */
    public function forInvoice(int $orderId, int $tenantId): array
    {
        $order = $this->db->table('nato_orders')
            ->where('id', $orderId)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        if (!$order) {
            return [];
        }

        $items = [];

        // ── 1. The invoice row itself ────────────────────────────────────
        // created_at is authoritative and exists for EVERY invoice, including
        // the two paths that hand-roll their INSERT and so have no audit row.
        $items[] = $this->row(
            $order['created_at'],
            'ri-file-add-line', '#0ea5e9', 'Invoice created',
            ($order['bill_id'] ?: '#' . $order['id']) . ' · ' . str_replace('_', ' ', (string) $order['invoice_type']),
            null, (float) $order['payable_amount'], null
        );

        // ── 2. Payments ──────────────────────────────────────────────────
        $payments = $this->db->table('nato_payments p')
            ->select("p.id, p.amount, p.method, p.status, p.paid_at, p.approved_at, p.review_note, p.notes,
                      CONCAT(rec.first_name,' ',rec.last_name)  AS recorded_by_name,
                      CONCAT(app.first_name,' ',app.last_name)  AS approved_by_name")
            ->join('nato_users rec', 'rec.id = p.recorded_by', 'left')
            ->join('nato_users app', 'app.id = p.approved_by', 'left')
            ->where('p.order_id', $orderId)
            ->get()->getResultArray();

        $paymentIds = [];
        foreach ($payments as $p) {
            $paymentIds[] = (int) $p['id'];
            $amt = (float) $p['amount'];
            $via = 'via ' . str_replace('_', ' ', (string) $p['method']);

            // Submission / recording — paid_at is always populated.
            if ($p['status'] === 'pending_verification') {
                $items[] = $this->row($p['paid_at'], 'ri-upload-2-line', '#d97706',
                    'Manual payment submitted', $via . ' · awaiting verification',
                    $p['recorded_by_name'], $amt, 'pending');
            } else {
                $items[] = $this->row($p['paid_at'], 'ri-money-dollar-circle-line', '#10b981',
                    'Payment recorded', $via, $p['recorded_by_name'], $amt, 'completed');
            }

            // Review outcome. approved_at is set on BOTH approve and reject, so
            // the payment's final status decides which of the two it was.
            if (!empty($p['approved_at'])) {
                if ($p['status'] === 'rejected') {
                    $items[] = $this->row($p['approved_at'], 'ri-close-circle-line', '#ef4444',
                        'Manual payment rejected', trim((string) $p['review_note']) ?: '',
                        $p['approved_by_name'], $amt, 'rejected');
                } else {
                    $items[] = $this->row($p['approved_at'], 'ri-shield-check-line', '#10b981',
                        'Manual payment approved', '', $p['approved_by_name'], $amt, 'completed');
                }
            }

            // Refunds carry no timestamp of their own on nato_payments (only a
            // note), so the audit row below supplies the when/who. Nothing is
            // emitted here to avoid a second, timeless duplicate.
        }

        // ── 3. Proof uploads (no uploader column exists on this table) ────
        foreach ($this->db->table('nato_payment_proofs')
                     ->select('file_name, uploaded_at')
                     ->where('order_id', $orderId)->get()->getResultArray() as $pr) {
            $items[] = $this->row($pr['uploaded_at'], 'ri-attachment-2', '#000',
                'Payment proof uploaded', (string) $pr['file_name'], null, null, null);
        }

        // ── 4. Audit trail, resolved to this invoice three ways ──────────
        $b = $this->db->table('nato_audit_logs')
            ->select('action, description, actor_name, created_at, entity_type, entity_id')
            ->groupStart()
                ->groupStart()->where('entity_type', 'order')->where('entity_id', $orderId)->groupEnd();
        if ($paymentIds) {
            $b->orGroupStart()->where('entity_type', 'payment')->whereIn('entity_id', $paymentIds)->groupEnd();
        }
        if (!empty($order['enrollment_id'])) {
            $b->orGroupStart()->where('entity_type', 'enrollment')
              ->where('entity_id', (int) $order['enrollment_id'])->groupEnd();
        }
        $audits = $b->groupEnd()->orderBy('created_at', 'DESC')->get()->getResultArray();

        foreach ($audits as $a) {
            // 'invoice_created' is already emitted from the row itself in step 1;
            // skipping it here is what stops the same fact appearing twice.
            if ($a['action'] === 'invoice_created') {
                continue;
            }
            // Payment submit/record/approve/reject are already derived from
            // nato_payments in step 2 with richer data — skip the audit twin.
            if (in_array($a['action'], [
                'payment_submitted', 'payment_recorded', 'payment_approved', 'payment_rejected',
            ], true)) {
                continue;
            }
            [$icon, $color, $label] = self::AUDIT_META[$a['action']]
                ?? ['ri-history-line', '#000', ucwords(str_replace('_', ' ', $a['action']))];

            $items[] = $this->row($a['created_at'], $icon, $color, $label,
                (string) $a['description'], $a['actor_name'], null, null);
        }

        usort($items, static fn ($x, $y) => strtotime((string) $y['ts']) <=> strtotime((string) $x['ts']));
        return $items;
    }

    private function row(?string $ts, string $icon, string $color, string $title,
                         string $detail = '', ?string $actor = null,
                         ?float $amount = null, ?string $status = null): array
    {
        return [
            'ts'     => $ts ?: date('Y-m-d H:i:s'),
            'icon'   => $icon,
            'color'  => $color,
            'title'  => $title,
            'detail' => $detail,
            'actor'  => $actor ? trim($actor) : null,
            'amount' => $amount,
            'status' => $status,
        ];
    }
}
