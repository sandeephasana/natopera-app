<?php

namespace App\Services;

/**
 * CelebrationService — V1.2.000 Smart Celebrations & Real-Time Action Alerts.
 *
 * ONE place that decides WHO gets WHICH celebration for a business event, and
 * the ONLY writer of nato_celebrations. Controllers call a domain method
 * (paymentConfirmedOnline(), enrollmentConfirmed(), registrationReceived() …)
 * strictly AFTER the business operation has succeeded; the browser-side
 * manager (public/assets/js/celebrate.js) reads the queue through
 * App\Controllers\Celebrations and acknowledges what it has shown.
 *
 * Levels (the manager renders each differently):
 *   full  — full-screen paper-confetti blast + centred success panel. Reserved
 *           for a CONFIRMED successful payment seen by the payer: an online
 *           payment that settled, a manual payment the school verified, or a
 *           paid subscription activation.
 *   burst — short, non-blocking confetti burst + banner card. Milestones:
 *           registration received (👏), enrollment confirmed (⭐), payment
 *           submitted (🎉 restrained), payment verified by staff (🎉 strong),
 *           event lineup (👍🎉), invoice settled, achievements, imports…
 *   toast — enhanced success toast, no confetti. Minor acknowledgements.
 *
 * Themes (meta.theme → particle set in the manager): paper | stars | clap |
 * thumbs | mini | none.
 *
 * Duplicate prevention: every row carries a deterministic dedupe_key
 * ("<event>:<id>:<principal>") under a UNIQUE index and is written with
 * INSERT IGNORE, so a retried gateway callback, a double-click or a replayed
 * approval queues nothing new. Rows expire (default 14 days) so a celebration
 * never surfaces weeks later.
 *
 * Parents: a student celebration is mirrored to every active parent account
 * linked by parent_email in the same tenant, with the link rewritten to the
 * parent portal (parent_link / mapParentLink()).
 *
 * Everything here is best-effort: a failure is logged and swallowed, never
 * thrown into a payment, enrollment or approval request.
 */
class CelebrationService
{
    public const LEVEL_FULL  = 'full';
    public const LEVEL_BURST = 'burst';
    public const LEVEL_TOAST = 'toast';

    /** Finance-side roles that act on payments inside a school / affiliate tenant. */
    public const FINANCE_ROLES = ['school_admin', 'affiliate_admin', 'staff'];

    private const LEVEL_RANK = ['full' => 3, 'burst' => 2, 'toast' => 1];

    private const METHOD_LABELS = [
        'cash' => 'Cash', 'cheque' => 'Check', 'bank_transfer' => 'Bank Transfer', 'zelle' => 'Zelle', 'venmo' => 'Venmo',
        'upi' => 'UPI', 'card' => 'Card', 'stripe' => 'Card (Stripe)', 'paypal' => 'PayPal', 'razorpay' => 'Razorpay',
        'payu' => 'PayU', 'telr' => 'Telr', 'other' => 'Other',
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Principal resolution
    // ══════════════════════════════════════════════════════════════════════

    /**
     * The logged-in principal that owns celebrations, or null.
     * @return array{col:string,id:int,tenant:int,role:string,kind:string}|null
     */
    public static function principal(): ?array
    {
        $s    = session();
        $role = (string) $s->get('user_role');
        if (!$s->get('isLoggedIn') || $role === '') {
            return null;
        }
        if ($role === 'parent') {
            $id = (int) $s->get('parent_account_id');
            return $id ? ['col' => 'parent_account_id', 'id' => $id, 'tenant' => (int) $s->get('tenant_id'), 'role' => $role, 'kind' => 'parent'] : null;
        }
        $id = (int) $s->get('user_id');
        if (!$id) {
            return null;
        }
        if ($role === 'student') {
            return ['col' => 'student_id', 'id' => $id, 'tenant' => (int) $s->get('tenant_id'), 'role' => $role, 'kind' => 'student'];
        }
        // Only NATOPERA roles own celebrations (legacy HR roles never receive any).
        $nato = ['school_admin', 'affiliate_admin', 'rental_affiliate_admin', 'staff', 'teacher', 'asst_teacher', 'super_admin'];
        if (!in_array($role, $nato, true)) {
            return null;
        }
        return ['col' => 'user_id', 'id' => $id, 'tenant' => (int) $s->get('tenant_id'), 'role' => $role, 'kind' => 'user'];
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Low-level queue
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Queue one celebration for one principal. Returns true when a NEW row was
     * written, false when the dedupe key already existed (or on error).
     *
     * $spec: kind, level, title, message?, amount?, link?, link_label?, icon?,
     *        meta? (theme, rows, chip, chip_tone, group, settled …), dedupe
     *        (event part of the key), ttl_days?
     */
    public function queue(int $tenantId, string $principalCol, int $principalId, array $spec): bool
    {
        if ($tenantId <= 0 || $principalId <= 0 || !in_array($principalCol, ['user_id', 'student_id', 'parent_account_id'], true)) {
            return false;
        }
        $level = $spec['level'] ?? self::LEVEL_TOAST;
        if (!isset(self::LEVEL_RANK[$level])) {
            $level = self::LEVEL_TOAST;
        }
        $short = ['user_id' => 'u', 'student_id' => 's', 'parent_account_id' => 'p'][$principalCol];
        $key   = substr((string) ($spec['dedupe'] ?? ($spec['kind'] . ':' . uniqid('', true))), 0, 120) . ':' . $short . $principalId;
        $ttl   = max(1, (int) ($spec['ttl_days'] ?? 14));

        $row = [
            'tenant_id'         => $tenantId,
            'user_id'           => $principalCol === 'user_id' ? $principalId : null,
            'student_id'        => $principalCol === 'student_id' ? $principalId : null,
            'parent_account_id' => $principalCol === 'parent_account_id' ? $principalId : null,
            'kind'              => substr((string) ($spec['kind'] ?? 'generic'), 0, 40),
            'level'             => $level,
            'title'             => mb_substr((string) ($spec['title'] ?? 'Success'), 0, 160),
            'message'           => isset($spec['message']) ? mb_substr((string) $spec['message'], 0, 500) : null,
            'amount'            => isset($spec['amount']) ? round((float) $spec['amount'], 2) : null,
            'link'              => isset($spec['link']) ? substr((string) $spec['link'], 0, 255) : null,
            'link_label'        => isset($spec['link_label']) ? mb_substr((string) $spec['link_label'], 0, 60) : null,
            'icon'              => isset($spec['icon']) ? substr((string) $spec['icon'], 0, 50) : null,
            'meta'              => !empty($spec['meta']) ? json_encode($spec['meta'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'dedupe_key'        => $key,
            'expires_at'        => date('Y-m-d H:i:s', strtotime('+' . $ttl . ' days')),
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        try {
            // Plain INSERT against the UNIQUE dedupe_key: a replay raises MySQL error 1062 (duplicate key),
            // which is the expected no-op and is swallowed quietly; every OTHER error (FK, type, missing
            // table) is logged. Deliberately not INSERT IGNORE (hides FK errors) and not relying on the
            // affected-rows value of ON DUPLICATE KEY UPDATE, which differs with the CLIENT_FOUND_ROWS flag.
            $sql = 'INSERT INTO nato_celebrations ('
                 . implode(',', array_keys($row)) . ') VALUES ('
                 . implode(',', array_fill(0, count($row), '?')) . ')';
            $ok = $this->db->query($sql, array_values($row));
            if ($ok === false) {                      // DBDebug off (production): errors come back as false
                $err = $this->db->error();
                if ((int) ($err['code'] ?? 0) !== 1062) {
                    log_message('error', 'CelebrationService::queue failed: ' . ($err['message'] ?? 'unknown error'));
                }
                return false;
            }
            return $this->db->affectedRows() === 1;
        } catch (\Throwable $e) {
            if ((int) $e->getCode() !== 1062 && !str_contains($e->getMessage(), 'Duplicate entry')) {
                log_message('error', 'CelebrationService::queue failed: ' . $e->getMessage());
            }
            return false;
        }
    }

    /** Queue for one staff/teacher user. */
    public function queueForUser(int $tenantId, int $userId, array $spec): bool
    {
        return $this->queue($tenantId, 'user_id', $userId, $spec);
    }

    /** Queue for every active user holding one of $roles in a tenant. */
    public function queueForRoles(int $tenantId, array $roles, array $spec): int
    {
        if (!$roles) return 0;
        $ids = array_column($this->db->table('nato_users')->select('id')
            ->where('tenant_id', $tenantId)->whereIn('role', $roles)->where('status', 'active')
            ->get()->getResultArray(), 'id');
        $n = 0;
        foreach ($ids as $id) {
            $n += $this->queue($tenantId, 'user_id', (int) $id, $spec) ? 1 : 0;
        }
        return $n;
    }

    /** Queue for one parent account. */
    public function queueForParent(int $tenantId, int $parentAccountId, array $spec): bool
    {
        return $this->queue($tenantId, 'parent_account_id', $parentAccountId, $spec);
    }

    /**
     * Queue for a student and (by default) every active parent account linked to
     * that student by parent_email inside the same tenant — the same linkage the
     * parent portal itself uses (ParentModel::children). The parent copy gets a
     * parent-portal link: $spec['parent_link'] / ['parent_link_label'] when given,
     * otherwise mapParentLink() rewrites the student link.
     */
    public function queueForStudent(int $tenantId, int $studentId, array $spec, bool $includeParents = true): int
    {
        $n = $this->queue($tenantId, 'student_id', $studentId, $spec) ? 1 : 0;
        if ($includeParents) {
            $pSpec = $spec;
            $pSpec['link']       = $spec['parent_link'] ?? self::mapParentLink($spec['link'] ?? null);
            $pSpec['link_label'] = $spec['parent_link_label'] ?? ($spec['link_label'] ?? null);
            $pSpec['meta']       = ($spec['meta'] ?? []) + ['student_id' => $studentId];
            foreach ($this->parentAccountIds($tenantId, $studentId) as $pid) {
                $n += $this->queue($tenantId, 'parent_account_id', $pid, $pSpec) ? 1 : 0;
            }
        }
        return $n;
    }

    /** Rewrite a student-portal link to its parent-portal equivalent. */
    public static function mapParentLink(?string $link): ?string
    {
        if ($link === null || $link === '') return $link;
        $l = ltrim($link, '/');
        if (preg_match('~^https?://~i', $l)) return $l;
        if (str_starts_with($l, 'student/fees'))        return 'parent/fees';
        if (str_starts_with($l, 'student/pay'))         return 'parent/fees';
        if (str_starts_with($l, 'student/classes'))     return 'parent/child';
        if (str_starts_with($l, 'student/calendar'))    return 'parent/child#events';
        if (str_starts_with($l, 'student/report-card')) return 'parent/child';
        if (str_starts_with($l, 'student/'))            return 'parent/dashboard';
        return $l;
    }

    /** Active parent accounts linked to a student (parent_email match, same tenant). */
    public function parentAccountIds(int $tenantId, int $studentId): array
    {
        $stu = $this->db->table('nato_students')->select('parent_email')
            ->where('id', $studentId)->where('tenant_id', $tenantId)->get()->getRowArray();
        $email = trim((string) ($stu['parent_email'] ?? ''));
        if ($email === '') return [];
        return array_map('intval', array_column(
            $this->db->table('nato_parent_accounts')->select('id')
                ->where('tenant_id', $tenantId)->where('email', $email)->where('status', 'active')
                ->get()->getResultArray(), 'id'));
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Delivery + acknowledgement
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Pending celebrations for a principal, highest level first, oldest first
     * within a level. Marks them shown. $onlyUnshown=true is the polling path:
     * it never re-delivers something another tab is already displaying.
     */
    public function pendingFor(array $principal, int $limit = 6, bool $onlyUnshown = false): array
    {
        if (!in_array($principal['col'], ['user_id', 'student_id', 'parent_account_id'], true)) {
            return [];
        }
        $limit = max(1, min(20, $limit));
        $now   = date('Y-m-d H:i:s');

        // The SELECT … FOR UPDATE inside a short transaction serialises concurrent pollers (two tabs
        // polling at the same instant): the second waits for the first's shown_at UPDATE to commit and
        // then sees nothing to deliver, so a celebration is never shown twice.
        $this->db->transBegin();
        try {
            $sql = 'SELECT * FROM nato_celebrations WHERE ' . $principal['col'] . ' = ? AND acknowledged_at IS NULL'
                 . ' AND (expires_at IS NULL OR expires_at > ?)'
                 . ($onlyUnshown ? ' AND shown_at IS NULL' : '')
                 . " ORDER BY FIELD(level,'full','burst','toast'), created_at ASC, id ASC LIMIT " . $limit . ' FOR UPDATE';
            // With DBDebug off (production) a failed query returns false instead of throwing.
            $q    = $this->db->query($sql, [(int) $principal['id'], $now]);
            $rows = $q ? $q->getResultArray() : [];
            if ($rows) {
                $this->db->table('nato_celebrations')->whereIn('id', array_column($rows, 'id'))
                    ->update(['shown_at' => $now]);
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        if (!$rows) return [];

        return array_map([$this, 'present'], $rows);
    }

    /** Mark celebrations acknowledged — only rows owned by this principal. */
    public function acknowledge(array $principal, array $ids): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return 0;
        $this->db->table('nato_celebrations')
            ->where($principal['col'], $principal['id'])
            ->whereIn('id', array_slice($ids, 0, 50))
            ->where('acknowledged_at', null)
            ->update(['acknowledged_at' => date('Y-m-d H:i:s')]);
        return (int) $this->db->affectedRows();
    }

    /** Shape a row for the browser. */
    public function present(array $r): array
    {
        $meta = [];
        if (!empty($r['meta'])) {
            $meta = json_decode((string) $r['meta'], true) ?: [];
        }
        return [
            'id'        => (int) $r['id'],
            'kind'      => (string) $r['kind'],
            'level'     => (string) $r['level'],
            'title'     => (string) $r['title'],
            'message'   => (string) ($r['message'] ?? ''),
            'amount'    => $r['amount'] !== null ? (float) $r['amount'] : null,
            'link'      => !empty($r['link']) ? (preg_match('~^https?://~i', $r['link']) ? $r['link'] : base_url($r['link'])) : '',
            'linkLabel' => (string) ($r['link_label'] ?? ''),
            'icon'      => (string) ($r['icon'] ?? ''),
            'meta'      => $meta,
        ];
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Domain events — call ONLY after the business operation succeeded
    // ══════════════════════════════════════════════════════════════════════

    /**
     * A student or parent paid ONLINE and the gateway confirmed it (simulated
     * charge success or PayPal capture success). Full-screen for the payer; the
     * other side of the family gets a burst; finance roles get the school-side
     * "Payment verified successfully." burst (online payments reach their final
     * verified status without a manual approval step).
     *
     * @param string $actor 'student' | 'parent'
     */
    public function paymentConfirmedOnline(int $tenantId, int $paymentId, array $order, float $amount, string $actor, int $actorId, int $studentId, ?string $reference = null, ?string $method = null): void
    {
        try {
            $orderId = (int) ($order['id'] ?? 0);
            $fresh   = $this->order($orderId) ?: $order;
            $settled = ($fresh['status'] ?? '') === 'paid';
            $due     = max(0.0, (float) ($fresh['due_amount'] ?? 0));
            $ref     = $this->invoiceRef($fresh);
            $student = $this->studentName($studentId);
            $group   = 'order:' . $orderId;
            $rows    = array_filter([
                'Invoice'   => $ref,
                'Method'    => $this->methodLabel($method),
                'Reference' => $reference,
            ]);

            $payer = [
                'kind'    => 'payment_confirmed',
                'level'   => self::LEVEL_FULL,
                'title'   => 'Payment Successful! 🎉',
                'message' => 'Your payment has been completed successfully.'
                           . ($settled ? ' Nothing more is due on ' . $ref . '.' : ' Remaining balance on ' . $ref . ': $' . number_format($due, 2) . '.'),
                'amount'  => $amount,
                'icon'    => 'ri-checkbox-circle-line',
                'meta'    => ['theme' => 'paper', 'settled' => $settled, 'order_id' => $orderId, 'group' => $group, 'rows' => $rows],
                'dedupe'  => 'payonline:' . $paymentId,
            ];
            $family = [
                'kind'    => 'payment_confirmed',
                'level'   => self::LEVEL_BURST,
                'title'   => $settled ? 'Invoice paid in full' : 'Payment received',
                'amount'  => $amount,
                'icon'    => 'ri-secure-payment-line',
                'meta'    => ['theme' => 'paper', 'settled' => $settled, 'group' => $group, 'rows' => $rows],
                'dedupe'  => 'payonline:' . $paymentId,
            ];

            if ($actor === 'parent') {
                $this->queueForParent($tenantId, $actorId, $payer + ['link' => 'parent/fees', 'link_label' => 'View Family Fees']);
                $this->queue($tenantId, 'student_id', $studentId, $family + [
                    'message' => 'A payment of $' . number_format($amount, 2) . ' towards ' . $ref . ' was made by your parent.',
                    'link'    => 'student/fees', 'link_label' => 'View My Fees',
                ]);
            } else {
                $this->queue($tenantId, 'student_id', $studentId, $payer + ['link' => 'student/fees', 'link_label' => 'View My Fees']);
                foreach ($this->parentAccountIds($tenantId, $studentId) as $pid) {
                    $this->queueForParent($tenantId, $pid, $family + [
                        'message' => $student . ' paid $' . number_format($amount, 2) . ' online towards ' . $ref . '.',
                        'link'    => 'parent/fees', 'link_label' => 'View Family Fees',
                    ]);
                }
            }

            // School side — verified final status reached online (spec: short confetti, amount, ref, balance).
            $this->queueForRoles($tenantId, self::FINANCE_ROLES, [
                'kind'    => 'payment_verified_staff',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Payment verified successfully.',
                'message' => $student . ' paid $' . number_format($amount, 2) . ' online towards ' . $ref . '. Outstanding balance: $' . number_format($due, 2) . '.',
                'amount'  => $amount,
                'icon'    => 'ri-secure-payment-line',
                'link'    => 'admin/invoices/view/' . $orderId, 'link_label' => 'Open invoice',
                'meta'    => ['theme' => 'paper', 'settled' => $settled, 'group' => $group, 'rows' => ['Student' => $student] + $rows],
                'dedupe'  => 'payonline:' . $paymentId,
                'ttl_days' => 3,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::paymentConfirmedOnline: ' . $e->getMessage());
        }
    }

    /**
     * A MANUAL payment was submitted with proof and is now pending verification.
     * This is NOT a confirmed payment → restrained burst, explicit
     * "Awaiting verification" state, never the word "approved".
     */
    public function paymentSubmitted(int $tenantId, int $paymentId, float $amount, string $actor, int $actorId, array $order = [], ?string $method = null): void
    {
        try {
            $ref  = $this->invoiceRef($order);
            $spec = [
                'kind'    => 'payment_submitted',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Payment submitted successfully.',
                'message' => 'Your payment of $' . number_format($amount, 2) . ' towards ' . $ref
                           . ' was received and is awaiting verification by the school finance team. You will be notified once the school confirms it.',
                'amount'  => $amount,
                'icon'    => 'ri-time-line',
                'meta'    => ['theme' => 'mini', 'chip' => 'Awaiting verification', 'chip_tone' => 'pending', 'status' => 'pending_verification',
                              'rows' => array_filter(['Invoice' => $ref, 'Method' => $this->methodLabel($method), 'Status' => 'Awaiting verification'])],
                'dedupe'  => 'paysubmit:' . $paymentId,
                'ttl_days' => 2,
            ];
            if ($actor === 'parent') {
                $this->queueForParent($tenantId, $actorId, $spec + ['link' => 'parent/fees', 'link_label' => 'View payment history']);
            } else {
                $this->queue($tenantId, 'student_id', $actorId, $spec + ['link' => 'student/fees', 'link_label' => 'View payment history']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::paymentSubmitted: ' . $e->getMessage());
        }
    }

    /**
     * Finance VERIFIED (approved) a manual payment — now a confirmed successful
     * payment for the payer: full-screen for student + parents, a strong burst
     * with the updated outstanding balance for the approver.
     *
     * @param array $payment the nato_payments row as returned by PaymentModel::approve()
     */
    public function paymentVerified(int $tenantId, array $payment, int $approverUserId): void
    {
        try {
            $paymentId = (int) $payment['id'];
            $amount    = (float) $payment['amount'];
            $orderId   = (int) $payment['order_id'];
            $studentId = (int) $payment['student_id'];
            $order     = $this->order($orderId) ?: ['id' => $orderId];
            $settled   = ($order['status'] ?? '') === 'paid';
            $due       = max(0.0, (float) ($order['due_amount'] ?? 0));
            $ref       = $this->invoiceRef($order);
            $student   = $this->studentName($studentId);
            $group     = 'order:' . $orderId;
            $rows      = array_filter([
                'Invoice'   => $ref,
                'Method'    => $this->methodLabel($payment['method'] ?? null),
                'Reference' => $payment['transaction_ref'] ?? null,
            ]);

            $this->queueForStudent($tenantId, $studentId, [
                'kind'    => 'payment_verified',
                'level'   => self::LEVEL_FULL,
                'title'   => 'Payment verified! 🎉',
                'message' => 'Your payment of $' . number_format($amount, 2) . ' towards ' . $ref . ' has been verified and applied to your account.'
                           . ($settled ? ' Nothing more is due on this invoice. Thank you!' : ' Remaining balance: $' . number_format($due, 2) . '.'),
                'amount'  => $amount,
                'icon'    => 'ri-checkbox-circle-line',
                'link'    => 'student/fees', 'link_label' => 'View My Fees',
                'parent_link' => 'parent/fees', 'parent_link_label' => 'View Family Fees',
                'meta'    => ['theme' => 'paper', 'settled' => $settled, 'order_id' => $orderId, 'group' => $group, 'rows' => $rows],
                'dedupe'  => 'payverified:' . $paymentId,
            ]);

            $this->queueForUser($tenantId, $approverUserId, [
                'kind'    => 'payment_approved',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Payment verified successfully.',
                'message' => '$' . number_format($amount, 2) . ' from ' . $student . ' applied to ' . $ref . '. Outstanding balance: $' . number_format($due, 2) . '.',
                'amount'  => $amount,
                'icon'    => 'ri-checkbox-circle-line',
                'link'    => 'admin/invoices/view/' . $orderId, 'link_label' => 'Open invoice',
                'meta'    => ['theme' => 'paper', 'settled' => $settled, 'group' => $group, 'rows' => ['Student' => $student] + $rows],
                'dedupe'  => 'payapproved:' . $paymentId,
                'ttl_days' => 2,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::paymentVerified: ' . $e->getMessage());
        }
    }

    /**
     * Staff recorded an offline payment against an invoice. Toast for the staff
     * member; a burst for the student + parents (money they already handed over
     * is now reflected on their account — not a confetti-blast moment).
     */
    public function paymentRecordedByStaff(int $tenantId, int $paymentId, array $invoice, float $amount, int $staffUserId): void
    {
        try {
            $orderId   = (int) $invoice['id'];
            $studentId = (int) $invoice['student_id'];
            $order     = $this->order($orderId) ?: $invoice;
            $settled   = ($order['status'] ?? '') === 'paid';
            $ref       = $this->invoiceRef($order);

            $this->queueForUser($tenantId, $staffUserId, [
                'kind'    => 'payment_recorded',
                'level'   => self::LEVEL_TOAST,
                'title'   => 'Payment recorded',
                'message' => '$' . number_format($amount, 2) . ' recorded on ' . $ref . ' for ' . $this->studentName($studentId) . '.',
                'amount'  => $amount, 'icon' => 'ri-money-dollar-circle-line',
                'link'    => 'admin/invoices/view/' . $orderId, 'link_label' => 'Open invoice',
                'meta'    => ['group' => 'order:' . $orderId],
                'dedupe'  => 'payrecorded:' . $paymentId, 'ttl_days' => 1,
            ]);

            $this->queueForStudent($tenantId, $studentId, [
                'kind'    => 'payment_recorded',
                'level'   => self::LEVEL_BURST,
                'title'   => $settled ? 'Invoice paid in full' : 'Payment recorded',
                'message' => 'Your school recorded a payment of $' . number_format($amount, 2) . ' towards ' . $ref
                           . ($settled ? '. Nothing more is due on this invoice. Thank you!' : '. Thank you!'),
                'amount'  => $amount, 'icon' => 'ri-money-dollar-circle-line',
                'link'    => 'student/fees', 'link_label' => 'View fees',
                'meta'    => ['theme' => 'paper', 'settled' => $settled, 'group' => 'order:' . $orderId, 'rows' => ['Invoice' => $ref]],
                'dedupe'  => 'payrecorded:' . $paymentId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::paymentRecordedByStaff: ' . $e->getMessage());
        }
    }

    /**
     * An invoice crossed from not-paid to PAID (any payment path). Finance
     * roles of the tenant get a compact burst. The payer's own celebration
     * already carries meta.settled, so nothing is queued for the student here.
     * Called from PaymentModel::bumpOrderPaid() on the edge only.
     */
    public function invoiceSettled(int $orderId, array $order): void
    {
        try {
            $tenantId = (int) ($order['tenant_id'] ?? 0);
            if ($tenantId <= 0) return;
            $ref = $this->invoiceRef($order + ['id' => $orderId]);
            $this->queueForRoles($tenantId, self::FINANCE_ROLES, [
                'kind'    => 'invoice_settled',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Invoice settled',
                'message' => $ref . ' for ' . $this->studentName((int) ($order['student_id'] ?? 0)) . ' is now paid in full ($'
                           . number_format((float) ($order['payable_amount'] ?? 0), 2) . ').',
                'amount'  => (float) ($order['payable_amount'] ?? 0),
                'icon'    => 'ri-checkbox-circle-line',
                'link'    => 'admin/invoices/view/' . $orderId, 'link_label' => 'Open invoice',
                'meta'    => ['theme' => 'mini', 'settled' => true, 'group' => 'order:' . $orderId],
                'dedupe'  => 'settled:' . $orderId,
                'ttl_days' => 3,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::invoiceSettled: ' . $e->getMessage());
        }
    }

    /**
     * Enrollment(s) created (or a transfer) for a student. Star burst for
     * student + parents; a transfer is informational → toast.
     *
     * @param int[]    $enrollmentIds the nato_enrollments ids just created
     * @param string[] $classNames
     */
    public function enrollmentConfirmed(int $tenantId, int $studentId, array $enrollmentIds, array $classNames, bool $transfer = false, ?string $schoolName = null, ?string $semesterName = null, ?int $singleClassId = null): void
    {
        try {
            $enrollmentIds = array_values(array_unique(array_filter(array_map('intval', $enrollmentIds))));
            if (!$enrollmentIds) return;
            sort($enrollmentIds);
            $classNames = array_values(array_filter(array_map('strval', $classNames)));
            $list = implode(', ', $classNames) ?: 'your class';
            $name = $this->studentName($studentId);
            $link = ($singleClassId && count($classNames) <= 1) ? 'student/classes/view/' . $singleClassId : 'student/classes';

            $this->queueForStudent($tenantId, $studentId, [
                'kind'    => $transfer ? 'class_transfer' : 'enrollment',
                'level'   => $transfer ? self::LEVEL_TOAST : self::LEVEL_BURST,
                'title'   => $transfer ? 'Class updated' : 'Congratulations! Your enrollment is confirmed.',
                'message' => $transfer
                    ? $name . ' has been moved to ' . $list . '.'
                    : $name . ' is now enrolled in ' . $list
                      . ($semesterName ? ' for ' . $semesterName : '')
                      . ($schoolName ? ' at ' . $schoolName : '') . '.',
                'icon'    => 'ri-graduation-cap-line',
                'link'    => $link, 'link_label' => count($classNames) <= 1 ? 'View class details' : 'View my classes',
                'parent_link' => 'parent/child', 'parent_link_label' => "View child's classes",
                'meta'    => ['theme' => 'stars', 'enrollment_ids' => $enrollmentIds, 'student_id' => $studentId,
                              'rows' => array_filter([(count($classNames) > 1 ? 'Classes' : 'Class') => $list, 'Semester' => $semesterName, 'School' => $schoolName])],
                'dedupe'  => ($transfer ? 'transfer:' : 'enroll:') . implode('.', array_slice($enrollmentIds, 0, 12)),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::enrollmentConfirmed: ' . $e->getMessage());
        }
    }

    /**
     * A student self-registered through the school's public link and the row
     * was created (duplicates are refused BEFORE this point). School-side 👏
     * burst for the school's administrators: name (they are authorised), status
     * "Pending approval", action to review. Non-blocking by design (burst).
     */
    public function registrationReceived(int $tenantId, int $studentId, string $studentName, ?string $parentEmail, string $schoolName): void
    {
        try {
            $this->queueForRoles($tenantId, ['school_admin', 'staff', 'affiliate_admin'], [
                'kind'    => 'registration_received',
                'level'   => self::LEVEL_BURST,
                'title'   => 'New student registration received!',
                'message' => $studentName . ' registered through your public link and is pending approval'
                           . ($parentEmail ? ' (parent: ' . $parentEmail . ')' : '') . '.',
                'icon'    => 'ri-user-add-line',
                'link'    => 'admin/students/view/' . $studentId, 'link_label' => 'Review registration',
                'meta'    => ['theme' => 'clap', 'chip' => 'Pending approval', 'chip_tone' => 'pending', 'student_id' => $studentId,
                              'rows' => array_filter(['Student' => $studentName, 'Status' => 'Pending approval'])],
                'dedupe'  => 'reg:' . $studentId,
                'ttl_days' => 7,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::registrationReceived: ' . $e->getMessage());
        }
    }

    /**
     * A pending registration was approved. The parent gets a star burst now;
     * the student gets a welcome burst on their first sign-in; the approving
     * admin gets a toast.
     */
    public function registrationApproved(int $tenantId, int $studentId, string $studentName, string $schoolName, int $adminUserId): void
    {
        try {
            $this->queue($tenantId, 'student_id', $studentId, [
                'kind'    => 'welcome',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Welcome to ' . $schoolName . '!',
                'message' => 'Your registration is approved and your account is active. Explore your classes, fees and calendar from the dashboard.',
                'icon'    => 'ri-sparkling-2-line',
                'link'    => 'student/dashboard', 'link_label' => 'Go to dashboard',
                'meta'    => ['theme' => 'stars'],
                'dedupe'  => 'approved:' . $studentId,
                'ttl_days' => 60,
            ]);
            foreach ($this->parentAccountIds($tenantId, $studentId) as $pid) {
                $this->queueForParent($tenantId, $pid, [
                    'kind'    => 'registration_approved',
                    'level'   => self::LEVEL_BURST,
                    'title'   => 'Registration approved!',
                    'message' => $studentName . '\'s registration at ' . $schoolName . ' has been approved. The Student Login ID was emailed to you.',
                    'icon'    => 'ri-user-follow-line',
                    'link'    => 'parent/child', 'link_label' => 'View child',
                    'meta'    => ['theme' => 'stars', 'student_id' => $studentId],
                    'dedupe'  => 'approved:' . $studentId,
                    'ttl_days' => 30,
                ]);
            }
            $this->queueForUser($tenantId, $adminUserId, [
                'kind'    => 'student_approved',
                'level'   => self::LEVEL_TOAST,
                'title'   => 'Student approved',
                'message' => $studentName . ' can now sign in to the Student Portal.',
                'icon'    => 'ri-user-follow-line',
                'link'    => 'admin/students/view/' . $studentId, 'link_label' => 'Open profile',
                'dedupe'  => 'approved:' . $studentId, 'ttl_days' => 1,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::registrationApproved: ' . $e->getMessage());
        }
    }

    /**
     * Students were added to an event's performer lineup (the school's event
     * registration workflow — there is no student self-enrollment for events).
     * 👍🎉 burst for each student + parents.
     */
    public function eventLineup(int $tenantId, int $eventId, string $eventName, ?string $eventDate, array $studentIds, ?string $venue = null): void
    {
        try {
            $when = $eventDate ? date('D, d M Y', strtotime($eventDate)) : null;
            foreach (array_unique(array_map('intval', $studentIds)) as $sid) {
                if ($sid <= 0) continue;
                $this->queueForStudent($tenantId, $sid, [
                    'kind'    => 'event_lineup',
                    'level'   => self::LEVEL_BURST,
                    'title'   => "You're registered for the event!",
                    'message' => $this->studentName($sid) . ' has been added to the lineup for "' . $eventName . '"' . ($when ? ' on ' . $when : '') . '. Break a leg!',
                    'icon'    => 'ri-thumb-up-line',
                    'link'    => 'student/calendar', 'link_label' => 'View event details',
                    'parent_link' => 'parent/child#events', 'parent_link_label' => 'View event details',
                    'meta'    => ['theme' => 'thumbs', 'event_id' => $eventId, 'student_id' => $sid,
                                  'rows' => array_filter(['Event' => $eventName, 'Date' => $when, 'Venue' => $venue])],
                    'dedupe'  => 'performer:' . $eventId . ':' . $sid,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::eventLineup: ' . $e->getMessage());
        }
    }

    /** Staff created an event. Small burst for the creator. */
    public function eventCreated(int $tenantId, int $eventId, string $eventName, int $userId): void
    {
        try {
            $this->queueForUser($tenantId, $userId, [
                'kind'    => 'event_created',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Event created',
                'message' => '"' . $eventName . '" is on the books. Add performers, team and checklist from the tabs below.',
                'icon'    => 'ri-calendar-event-line',
                'meta'    => ['theme' => 'mini'],
                'dedupe'  => 'event:' . $eventId, 'ttl_days' => 1,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::eventCreated: ' . $e->getMessage());
        }
    }

    /** A student earned an achievement badge. Star burst for student + parents. */
    public function achievementAwarded(int $tenantId, int $studentId, int $achievementId, string $title, ?string $icon = null, ?string $color = null, ?string $awardedBy = null): void
    {
        try {
            $this->queueForStudent($tenantId, $studentId, [
                'kind'    => 'achievement',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Achievement unlocked: ' . $title,
                'message' => $this->studentName($studentId) . ' earned the "' . $title . '" badge' . ($awardedBy ? ' from ' . $awardedBy : '') . '. Keep up the great work!',
                'icon'    => $icon ?: 'ri-trophy-line',
                'link'    => 'student/report-card', 'link_label' => 'View report card',
                'parent_link' => 'parent/child', 'parent_link_label' => "View child's progress",
                'meta'    => ['theme' => 'stars', 'color' => $color ?: '#0ea5e9', 'achievement_id' => $achievementId],
                'dedupe'  => 'achievement:' . $achievementId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::achievementAwarded: ' . $e->getMessage());
        }
    }

    /**
     * A tenant's subscription plan was activated through self-serve checkout.
     * Paid activation = confirmed online payment → full-screen for the actor;
     * free plan → burst.
     */
    public function subscriptionActivated(int $tenantId, int $userId, string $planName, float $amount, ?string $reference, string $expiresLabel): void
    {
        try {
            $paid = $amount > 0;
            $this->queueForUser($tenantId, $userId, [
                'kind'    => 'subscription',
                'level'   => $paid ? self::LEVEL_FULL : self::LEVEL_BURST,
                'title'   => $paid ? 'Payment Successful! 🎉' : $planName . ' plan activated',
                'message' => $paid
                    ? 'Your payment has been completed successfully. The ' . $planName . ' plan is active until ' . $expiresLabel . '.'
                    : 'You are now on the ' . $planName . ' plan.',
                'amount'  => $paid ? $amount : null,
                'icon'    => $paid ? 'ri-checkbox-circle-line' : 'ri-vip-crown-line',
                'link'    => 'admin/plan-usage', 'link_label' => 'View plan & usage',
                'meta'    => ['theme' => $paid ? 'paper' : 'mini', 'rows' => array_filter(['Plan' => $planName, 'Reference' => $reference, 'Active until' => $paid ? $expiresLabel : null])],
                'dedupe'  => 'sub:' . $tenantId . ':' . ($reference ?: ('free-' . $planName . '-' . date('Ymd'))),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::subscriptionActivated: ' . $e->getMessage());
        }
    }

    /**
     * A school approved an affiliate's payment (rental billing or affiliate
     * billing). Burst for the affiliate's admins — their payment is now verified.
     */
    public function affiliatePaymentApproved(int $affiliateTenantId, string $scope, int $submissionId, float $amount, string $invoiceRef, string $link): void
    {
        try {
            $this->queueForRoles($affiliateTenantId, ['affiliate_admin'], [
                'kind'    => $scope . '_payment_verified',
                'level'   => self::LEVEL_BURST,
                'title'   => 'Payment verified successfully.',
                'message' => 'Your payment of $' . number_format($amount, 2) . ' towards ' . $invoiceRef . ' has been approved by the school.',
                'amount'  => $amount,
                'icon'    => 'ri-checkbox-circle-line',
                'link'    => $link, 'link_label' => 'Open invoice',
                'meta'    => ['theme' => 'paper', 'rows' => ['Invoice' => $invoiceRef]],
                'dedupe'  => $scope . 'pay:' . $submissionId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::affiliatePaymentApproved: ' . $e->getMessage());
        }
    }

    /**
     * The school's onboarding checklist reached 100 % for the first time.
     * One small celebration per tenant, for the user who completed it.
     */
    public function onboardingCompleted(int $tenantId, ?int $userId): void
    {
        try {
            $spec = [
                'kind'    => 'onboarding_complete',
                'level'   => self::LEVEL_BURST,
                'title'   => 'School setup complete!',
                'message' => 'Every onboarding step is done — your school is ready to run on NATOPERA.',
                'icon'    => 'ri-rocket-line',
                'link'    => 'admin/dashboard', 'link_label' => 'Go to dashboard',
                'meta'    => ['theme' => 'stars'],
                'dedupe'  => 'setup:' . $tenantId,
                'ttl_days' => 30,
            ];
            if ($userId) {
                $this->queueForUser($tenantId, $userId, $spec);
            } else {
                $this->queueForRoles($tenantId, ['school_admin', 'affiliate_admin'], $spec);
            }
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::onboardingCompleted: ' . $e->getMessage());
        }
    }

    /**
     * A bulk import batch finished with at least one imported row — compact
     * burst for the user who ran it, with the verified count.
     */
    public function importCompleted(int $tenantId, int $userId, int $batchId, int $imported, string $type = 'records'): void
    {
        try {
            if ($imported <= 0) return;
            $noun = match ($type) {
                'students' => $imported === 1 ? 'student' : 'students',
                'teachers' => $imported === 1 ? 'teacher' : 'teachers',
                'classes'  => $imported === 1 ? 'class' : 'classes',
                default    => $imported === 1 ? 'record' : 'records',
            };
            $this->queueForUser($tenantId, $userId, [
                'kind'    => 'import_complete',
                'level'   => self::LEVEL_BURST,
                'title'   => number_format($imported) . ' ' . $noun . ' imported successfully',
                'message' => 'Import batch #' . $batchId . ' finished. Every imported row is now live in your school.',
                'icon'    => 'ri-upload-cloud-2-line',
                'link'    => 'admin/import/summary/' . $batchId, 'link_label' => 'View import summary',
                'meta'    => ['theme' => 'mini', 'rows' => ['Imported' => number_format($imported) . ' ' . $noun]],
                'dedupe'  => 'import:' . $batchId,
                'ttl_days' => 2,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::importCompleted: ' . $e->getMessage());
        }
    }

    /**
     * The user clicked a notification (bell / notification center / alert toast).
     * If the notification stands for a celebratable business outcome, queue the
     * matching celebration ONCE per notification for the clicker — the landing
     * page then plays it (👏 for a received registration, ⭐ for an enrollment,
     * 🎉 for an approved/received payment, 👍🎉 for an event). Pending, rejected,
     * reminder and informational notifications never celebrate.
     *
     * @param array $notif     the nato_notifications row the principal owns
     * @param array $principal ['col' => user_id|student_id|parent_account_id, 'id' => …]
     */
    public function celebrateOnOpen(array $notif, array $principal): bool
    {
        try {
            $spec = self::classifyNotification($notif);
            if ($spec === null || empty($principal['col']) || empty($principal['id'])) {
                return false;
            }
            // Already seen this moment? The business event that wrote this notification
            // usually queued its own celebration at the same time. If this person was
            // already shown that celebration (and closed it), opening the notification
            // must not replay the same message.
            if ($this->alreadyCelebrated($notif, $principal, $spec['kind'])) {
                return false;
            }
            $tenantId = (int) ($notif['tenant_id'] ?? 0);
            $link     = (string) ($notif['link'] ?? '');
            if ($principal['col'] === 'parent_account_id') {
                $link = self::mapParentLink($link) ?? $link;
            }
            return $this->queue($tenantId, $principal['col'], (int) $principal['id'], [
                'kind'       => $spec['kind'],
                'level'      => self::LEVEL_BURST,
                'title'      => $spec['title'],
                'message'    => (string) ($notif['body'] ?? ''),
                'icon'       => $spec['icon'],
                'link'       => $link !== '' ? $link : null,
                'link_label' => $spec['link_label'],
                'meta'       => ['theme' => $spec['theme'], 'notification_id' => (int) $notif['id']] + ($spec['meta'] ?? []),
                'dedupe'     => 'notifclick:' . (int) $notif['id'],
                'ttl_days'   => 1,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'CelebrationService::celebrateOnOpen: ' . $e->getMessage());
            return false;
        }
    }

    /** Celebration kinds that describe the same kind of moment (a click maps to one of each family). */
    private const KIND_FAMILIES = [
        'registration' => ['registration_received', 'registration_approved', 'student_approved'],
        'enrollment'   => ['enrollment', 'registration_approved', 'student_approved', 'welcome'],
        'payment'      => ['payment_confirmed', 'payment_verified', 'payment_verified_staff', 'payment_approved', 'payment_recorded', 'invoice_settled'],
        'event'        => ['event_lineup', 'event_created'],
        'achievement'  => ['achievement'],
    ];

    /**
     * True when this principal was already SHOWN a celebration of the same family
     * around the time the notification was written (±5 minutes — both are written by the same request), or already got
     * the click-celebration for this very notification. Shown = delivered to the
     * screen; acknowledged rows count too (that is the "closed" case).
     */
    public function alreadyCelebrated(array $notif, array $principal, string $kind): bool
    {
        if (!in_array($principal['col'] ?? '', ['user_id', 'student_id', 'parent_account_id'], true)) {
            return false;
        }
        $family = [$kind];
        foreach (self::KIND_FAMILIES as $kinds) {
            if (in_array($kind, $kinds, true)) { $family = array_values(array_unique(array_merge($family, $kinds))); }
        }
        // This very notification already celebrated on an earlier click?
        $nid = (int) ($notif['id'] ?? 0);
        if ($nid > 0 && $this->db->table('nato_celebrations')->where($principal['col'], (int) $principal['id'])
                ->like('dedupe_key', 'notifclick:' . $nid . ':', 'after')->countAllResults() > 0) {
            return true;
        }

        // Same business moment: same family, written within ±5 minutes, already shown — AND it must
        // name the same thing (student name, amount, invoice/reference). Two different students
        // registering a minute apart are two different messages; only the one already seen is held back.
        $at   = strtotime((string) ($notif['created_at'] ?? '')) ?: time();
        $rows = $this->db->table('nato_celebrations')
            ->select('title, message')
            ->where($principal['col'], (int) $principal['id'])
            ->where('shown_at IS NOT NULL', null, false)
            ->whereIn('kind', $family)
            ->where('created_at >=', date('Y-m-d H:i:s', $at - 300))
            ->where('created_at <=', date('Y-m-d H:i:s', $at + 300))
            ->get()->getResultArray();
        if (!$rows) {
            return false;
        }
        $mine = self::identityTokens(($notif['title'] ?? '') . ' ' . ($notif['body'] ?? ''));
        foreach ($rows as $r) {
            $theirs = self::identityTokens(($r['title'] ?? '') . ' ' . ($r['message'] ?? ''));
            if (!$mine || !$theirs || array_intersect($mine, $theirs)) {
                return true;    // nothing identifying on one side → same family + same moment is enough
            }
        }
        return false;
    }

    /**
     * The identifying details in a message: amounts ($50.00), invoice / reference codes
     * (ZZCEL-INV-1, PRD-261017-AB12C) and capitalised name words, minus everyday words.
     * @return list<string>
     */
    public static function identityTokens(string $text): array
    {
        static $common = ['new', 'student', 'students', 'registration', 'received', 'payment', 'payments', 'your', 'the', 'school',
            'invoice', 'class', 'classes', 'approval', 'needed', 'pending', 'approved', 'successful', 'successfully', 'verified',
            'congratulations', 'enrollment', 'confirmed', 'event', 'you', 'welcome', 'tap', 'view', 'online', 'paid', 'recorded',
            'settled', 'full', 'for', 'and', 'has', 'been', 'was', 'via', 'through', 'link', 'public', 'parent', 'this', 'are'];
        preg_match_all('/\$\s?\d[\d,]*(?:\.\d+)?|\b[A-Z0-9]{2,}(?:-[A-Z0-9]+)+\b|\b[A-Z][A-Za-z\'’]{2,}\b/u', $text, $m);
        $out = [];
        foreach ($m[0] as $t) {
            $k = mb_strtolower(str_replace([' ', ','], '', $t));
            if (!in_array($k, $common, true)) { $out[] = $k; }
        }
        return array_values(array_unique($out));
    }

    /**
     * Which celebration (if any) a notification row stands for. Null = none.
     * Decided from type + icon + title — the same signals notify_category() uses.
     * @return array{kind:string,theme:string,title:string,icon:string,link_label:string,meta?:array}|null
     */
    public static function classifyNotification(array $n): ?array
    {
        $type  = (string) ($n['type'] ?? '');
        $icon  = (string) ($n['icon'] ?? '');
        $title = mb_strtolower((string) ($n['title'] ?? ''));

        // Never celebrate something that is pending, negative or merely informational.
        if (preg_match('~verification required|awaiting|rejected|more information|reminder|overdue|cancelled|canceled|declined|failed|expired|disputed|needs|information needed~', $title)
            || in_array($icon, ['ri-time-line', 'ri-close-circle-line', 'ri-question-line', 'ri-alarm-warning-line', 'ri-error-warning-line', 'ri-mail-send-line'], true)) {
            return null;
        }
        if ($type === 'enrollment' && str_starts_with($title, 'new student')) {
            return ['kind' => 'registration_received', 'theme' => 'clap', 'title' => 'New student registration received!', 'icon' => 'ri-user-add-line', 'link_label' => 'Review registration',
                    'meta' => ['chip' => 'Pending approval', 'chip_tone' => 'pending']];
        }
        if ($type === 'enrollment' && preg_match('~enrolled|registration approved|welcome~', $title)) {
            return ['kind' => 'enrollment', 'theme' => 'stars', 'title' => 'Congratulations! Your enrollment is confirmed.', 'icon' => 'ri-graduation-cap-line', 'link_label' => 'View classes'];
        }
        if ($type === 'payment' && (preg_match('~approved|received|recorded|paid|confirmed|successful~', $title)
                || in_array($icon, ['ri-checkbox-circle-line', 'ri-money-dollar-circle-line', 'ri-secure-payment-line'], true))) {
            return ['kind' => 'payment_verified_staff', 'theme' => 'paper', 'title' => (string) $n['title'], 'icon' => 'ri-secure-payment-line', 'link_label' => 'View payment'];
        }
        if ($type === 'event' || preg_match('~added to an event|assigned to:|performer|lineup~', $title)) {
            return ['kind' => 'event_lineup', 'theme' => 'thumbs', 'title' => "You're registered for the event!", 'icon' => 'ri-thumb-up-line', 'link_label' => 'View event details'];
        }
        if (preg_match('~achievement|earned~', $title) || in_array($icon, ['ri-trophy-line', 'ri-medal-line'], true)) {
            return ['kind' => 'achievement', 'theme' => 'stars', 'title' => (string) $n['title'], 'icon' => 'ri-trophy-line', 'link_label' => 'View'];
        }
        return null;
    }

    /**
     * Public (no session) celebration for the page a visitor is redirected to
     * after a successful self-registration. Carried in flashdata, shown once,
     * never stored.
     */
    public static function flashPublic(array $spec): void
    {
        session()->setFlashdata('celebrate_public', [
            'id'        => 0,
            'kind'      => $spec['kind'] ?? 'public',
            'level'     => $spec['level'] ?? self::LEVEL_BURST,
            'title'     => $spec['title'] ?? 'Success',
            'message'   => $spec['message'] ?? '',
            'amount'    => null,
            'link'      => '',
            'linkLabel' => '',
            'icon'      => $spec['icon'] ?? 'ri-checkbox-circle-line',
            'meta'      => $spec['meta'] ?? [],
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════
    //  Helpers
    // ══════════════════════════════════════════════════════════════════════

    private function order(int $orderId): ?array
    {
        if ($orderId <= 0) return null;
        return $this->db->table('nato_orders')->where('id', $orderId)->get()->getRowArray() ?: null;
    }

    private function invoiceRef(array $order): string
    {
        if (!empty($order['bill_id'])) return (string) $order['bill_id'];
        if (!empty($order['id']))      return 'Invoice #' . (int) $order['id'];
        return 'your invoice';
    }

    private function methodLabel(?string $method): ?string
    {
        if (!$method) return null;
        return self::METHOD_LABELS[$method] ?? ucwords(str_replace('_', ' ', $method));
    }

    private function studentName(int $studentId): string
    {
        if ($studentId <= 0) return 'The student';
        $s = $this->db->table('nato_students')->select('first_name, last_name')->where('id', $studentId)->get()->getRowArray();
        $n = trim((string) ($s['first_name'] ?? '') . ' ' . (string) ($s['last_name'] ?? ''));
        return $n !== '' ? $n : 'The student';
    }
}
