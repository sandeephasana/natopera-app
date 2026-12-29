<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Product issuance / sale / rental lifecycle. A row is created when a product is
 * issued to a student (purchase or rental); rentals are returned / extended /
 * marked damaged|lost. "Overdue" is DERIVED (active rental past its return date),
 * not stored, so it's always accurate without a cron.
 */
class ProductAssignmentModel extends Model
{
    protected $table         = 'nato_product_assignments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'product_id', 'student_id', 'event_id', 'order_id', 'kind', 'quantity', 'issue_date',
        'expected_return_date', 'returned_date', 'status', 'amount', 'deposit',
        'fee_collected', 'returned_qty', 'damaged_qty', 'lost_qty', 'notes',
        'created_by', 'created_at', 'updated_at',
        // Rental lifecycle (V1.2-003). Without these listed, CI4 silently
        // filters them out of update() and the call fails with
        // "There is no data to update" rather than a useful error.
        'reservation_id', 'return_condition', 'return_remarks', 'return_photo',
        'inspected_by', 'inspected_at', 'late_fee', 'damage_fee', 'loss_fee',
        'deposit_refunded', 'deposit_refunded_at', 'settled_at',
        // V7.0.000 — rental-affiliate renter + its rental invoice (migration 69).
        'affiliate_id', 'rental_invoice_id',
    ];

    private const DISP = "CASE WHEN a.status='active' AND a.kind='rental' AND a.expected_return_date < CURDATE() THEN 'overdue' ELSE a.status END";

    // ── Metric definitions (Step 5 metrics consistency, 2026-12-09) ───────────
    // ONE owner for "on loan", "overdue" and product-invoice money. Every product
    // page, the rentals service and the dashboards read these, never their own SQL.

    /** Statuses in which a rented item is physically away from the school. */
    public const OUT_STATUSES = ['active', 'overdue', 'return_requested'];

    /** Product-invoice statuses that are not money owed/billed. */
    public const VOID_ORDER_STATUSES = ['cancelled', 'refunded'];

    /**
     * ON LOAN = a rental not yet returned: kind='rental' AND status IN OUT_STATUSES
     * (includes 'return_requested' — the renter asked to return it but the school
     * has not received it). Covers student AND rental-affiliate resource rentals,
     * because both take physical stock. Raw SQL fragment for alias $a.
     */
    public static function onLoanSql(string $a = 'a'): string
    {
        return "{$a}.kind = 'rental' AND {$a}.status IN ('active','overdue','return_requested')";
    }

    /**
     * OVERDUE RETURN = a STUDENT rental still on loan whose expected_return_date is
     * before today (tenant timezone, PHP date — the request timezone BaseController
     * sets). 'return_requested' still counts: the item is still out past its due
     * date (lists show a "return requested" badge from a.status). Rental-affiliate
     * resource rentals (affiliate_id set, no student) are excluded — they have their
     * own lifecycle in AffiliateRentalService and are not student overdue returns.
     * Nothing ever STORES status 'overdue', so it is always derived from this.
     */
    public static function overdueSql(string $a = 'a'): string
    {
        return self::onLoanSql($a) . " AND {$a}.affiliate_id IS NULL"
            . " AND {$a}.expected_return_date IS NOT NULL AND {$a}.expected_return_date < '" . date('Y-m-d') . "'";
    }

    /** Uncapped number of overdue student rental returns (same WHERE as overdue()). */
    public function overdueCount(int $tenantId, ?array $studentIds = null): int
    {
        $b = $this->db->table('nato_product_assignments a')
            ->where('a.tenant_id', $tenantId)
            ->where(self::overdueSql('a'), null, false);
        if ($studentIds !== null) {
            if ($studentIds === []) return 0;
            $b->whereIn('a.student_id', array_map('intval', $studentIds));
        }
        return (int) $b->countAllResults();
    }

    /** Number of rental records currently on loan (onLoanSql), uncapped. */
    public function onLoanCount(int $tenantId): int
    {
        return (int) $this->db->table('nato_product_assignments a')
            ->where('a.tenant_id', $tenantId)
            ->where(self::onLoanSql('a'), null, false)
            ->countAllResults();
    }

    /**
     * Product-invoice money — the ONE source for product billed / collected /
     * outstanding. Population = nato_orders.invoice_type='product' (sales AND
     * rental fees are both invoiced as 'product'), each invoice counted once.
     *   billed       = SUM(payable_amount), cancelled/refunded excluded
     *   collected    = SUM(nato_payments.amount) with status='completed'
     *                  (split purchase/rental by the issued line's kind, else the
     *                  product's kind; pending_verification is NOT collected)
     *   outstanding  = SUM(due_amount) where due_amount > 0, cancelled/refunded excluded
     * Optional $studentIds narrows to those students (parent portal).
     *
     * @return array{invoices:int, billed:float, collected:float, collected_purchase:float,
     *               collected_rental:float, outstanding:float, outstanding_purchase:float,
     *               outstanding_rental:float, open_invoices:int, open_purchase:int,
     *               open_rental:int, awaiting_verification:int}
     */
    public function productInvoiceTotals(int $tenantId, ?array $studentIds = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $zero = ['invoices' => 0, 'billed' => 0.0, 'collected' => 0.0, 'collected_purchase' => 0.0,
                 'collected_rental' => 0.0, 'outstanding' => 0.0, 'outstanding_purchase' => 0.0,
                 'outstanding_rental' => 0.0, 'open_invoices' => 0, 'open_purchase' => 0,
                 'open_rental' => 0, 'awaiting_verification' => 0];
        $scope = '';
        $bind  = [$tenantId];
        if ($studentIds !== null) {
            $ids = array_values(array_filter(array_map('intval', $studentIds)));
            if ($ids === []) return $zero;
            $scope .= ' AND o.student_id IN (' . implode(',', $ids) . ')';
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $scope .= ' AND o.created_at >= ?';
            $bind[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== null && $dateTo !== '') {
            $scope .= ' AND o.created_at <= ?';
            $bind[] = $dateTo . ' 23:59:59';
        }
        $void = "('" . implode("','", self::VOID_ORDER_STATUSES) . "')";
        $kindSql = "COALESCE(
            (SELECT a.kind FROM nato_product_assignments a WHERE a.order_id = o.id ORDER BY a.id LIMIT 1),
            CASE WHEN p.kind = 'rental' THEN 'rental' ELSE 'purchase' END)";

        $r = $this->db->query("SELECT
                SUM(o.status NOT IN $void) invoices,
                COALESCE(SUM(CASE WHEN o.status NOT IN $void THEN o.payable_amount ELSE 0 END),0) billed,
                COALESCE(SUM(CASE WHEN o.status NOT IN $void AND o.due_amount > 0 THEN o.due_amount ELSE 0 END),0) outstanding,
                COALESCE(SUM(CASE WHEN o.status NOT IN $void AND o.due_amount > 0 AND $kindSql = 'rental' THEN o.due_amount ELSE 0 END),0) outstanding_rental,
                SUM(o.status NOT IN $void AND o.due_amount > 0) open_invoices,
                SUM(o.status NOT IN $void AND o.due_amount > 0 AND $kindSql = 'rental') open_rental,
                SUM(o.status NOT IN $void AND EXISTS (SELECT 1 FROM nato_payments pv
                     WHERE pv.order_id = o.id AND pv.status = 'pending_verification')) awaiting_verification
            FROM nato_orders o
            LEFT JOIN nato_products p ON p.id = o.product_id
            WHERE o.tenant_id = ? AND o.invoice_type = 'product'$scope", $bind)->getRowArray() ?: [];

        $c = $this->db->query("SELECT
                COALESCE(SUM(pm.amount),0) collected,
                COALESCE(SUM(CASE WHEN $kindSql = 'rental'
                  THEN pm.amount ELSE 0 END),0) collected_rental
            FROM nato_payments pm
            JOIN nato_orders o ON o.id = pm.order_id
            LEFT JOIN nato_products p ON p.id = o.product_id
            WHERE o.tenant_id = ? AND o.invoice_type = 'product' AND pm.status = 'completed'$scope", $bind)->getRowArray() ?: [];

        $collected         = round((float) ($c['collected'] ?? 0), 2);
        $rental            = round((float) ($c['collected_rental'] ?? 0), 2);
        $outstanding       = round((float) ($r['outstanding'] ?? 0), 2);
        $outstandingRental = round((float) ($r['outstanding_rental'] ?? 0), 2);
        $openInvoices      = (int) ($r['open_invoices'] ?? 0);
        $openRental        = (int) ($r['open_rental'] ?? 0);
        return [
            'invoices'              => (int) ($r['invoices'] ?? 0),
            'billed'                => round((float) ($r['billed'] ?? 0), 2),
            'collected'             => $collected,
            'collected_purchase'    => round($collected - $rental, 2),
            'collected_rental'      => $rental,
            'outstanding'           => $outstanding,
            'outstanding_purchase'  => round($outstanding - $outstandingRental, 2),
            'outstanding_rental'    => $outstandingRental,
            'open_invoices'         => $openInvoices,
            'open_purchase'         => max(0, $openInvoices - $openRental),
            'open_rental'           => $openRental,
            'awaiting_verification' => (int) ($r['awaiting_verification'] ?? 0),
        ];
    }

    /**
     * Open product invoices with balance due (same population as productInvoiceTotals()
     * & dashboardResources()), split by purchase vs rental and ordered by date.
     */
    public function openProductDues(int $tenantId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $void = "('" . implode("','", self::VOID_ORDER_STATUSES) . "')";
        $kindSql = "COALESCE(
            (SELECT a.kind FROM nato_product_assignments a WHERE a.order_id = o.id ORDER BY a.id LIMIT 1),
            CASE WHEN p.kind = 'rental' THEN 'rental' ELSE 'purchase' END)";
        $bind  = [$tenantId];
        $scope = '';
        if ($dateFrom !== null && $dateFrom !== '') {
            $scope .= ' AND o.created_at >= ?';
            $bind[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== null && $dateTo !== '') {
            $scope .= ' AND o.created_at <= ?';
            $bind[] = $dateTo . ' 23:59:59';
        }

        return $this->db->query("SELECT
                o.id, o.bill_id, o.student_id, o.status, o.payable_amount, o.paid_amount,
                o.due_amount, o.due_date, o.created_at,
                $kindSql AS kind,
                COALESCE(
                    (SELECT p2.name FROM nato_product_assignments a2
                     JOIN nato_products p2 ON p2.id = a2.product_id
                     WHERE a2.order_id = o.id ORDER BY a2.id LIMIT 1),
                    p.name, 'School Resource') AS product_name,
                COALESCE(
                    (SELECT a3.issue_date FROM nato_product_assignments a3
                     WHERE a3.order_id = o.id ORDER BY a3.id LIMIT 1),
                    DATE(o.created_at)) AS issue_date,
                (SELECT a4.expected_return_date FROM nato_product_assignments a4
                 WHERE a4.order_id = o.id ORDER BY a4.id LIMIT 1) AS expected_return_date,
                CONCAT(s.first_name,' ',s.last_name) AS student_name,
                s.student_code,
                (SELECT COUNT(*) FROM nato_payments pm
                 WHERE pm.order_id = o.id AND pm.status = 'pending_verification') AS pending_verify
            FROM nato_orders o
            LEFT JOIN nato_products p ON p.id = o.product_id
            LEFT JOIN nato_students s ON s.id = o.student_id
            WHERE o.tenant_id = ? AND o.invoice_type = 'product'
              AND o.status NOT IN $void AND o.due_amount > 0$scope
            ORDER BY o.created_at DESC, o.id DESC", $bind)->getResultArray();
    }

    /**
     * V5.9.603 — the dashboard "School Resources" card. Read-only; reuses the rules
     * above, no new definition of money or returns:
     *   purchase / rental dues = productInvoiceTotals() "outstanding" (product invoices,
     *     cancelled/refunded excluded, due_amount > 0) split by the SAME kind rule
     *     productInvoiceTotals() uses for collected (issued line's kind, else product kind);
     *   pending_returns = STUDENT rentals still on loan (onLoanSql, affiliate rentals
     *     excluded, as overdueSql does); overdue = overdueCount().
     *
     * @return array{purchase_due:float, purchase_open:int, rental_due:float, rental_open:int,
     *               pending_returns:int, overdue:int}
     */
    public function dashboardResources(int $tenantId): array
    {
        $void = "('" . implode("','", self::VOID_ORDER_STATUSES) . "')";
        $out  = ['purchase_due' => 0.0, 'purchase_open' => 0, 'rental_due' => 0.0, 'rental_open' => 0];
        foreach ($this->db->query("SELECT
                    CASE WHEN COALESCE(
                        (SELECT a.kind FROM nato_product_assignments a WHERE a.order_id = o.id ORDER BY a.id LIMIT 1),
                        CASE WHEN p.kind = 'rental' THEN 'rental' ELSE 'purchase' END) = 'rental'
                      THEN 'rental' ELSE 'purchase' END AS k,
                    COUNT(*) AS n, COALESCE(SUM(o.due_amount), 0) AS amt
                FROM nato_orders o
                LEFT JOIN nato_products p ON p.id = o.product_id
                WHERE o.tenant_id = ? AND o.invoice_type = 'product'
                  AND o.status NOT IN $void AND o.due_amount > 0
                GROUP BY k", [$tenantId])->getResultArray() as $r) {
            $out[$r['k'] . '_due']  = round((float) $r['amt'], 2);
            $out[$r['k'] . '_open'] = (int) $r['n'];
        }
        $out['pending_returns'] = (int) $this->db->table('nato_product_assignments a')
            ->where('a.tenant_id', $tenantId)
            ->where(self::onLoanSql('a') . ' AND a.affiliate_id IS NULL', null, false)
            ->countAllResults();
        $out['overdue'] = $this->overdueCount($tenantId);
        return $out;
    }

    /** All products a student has purchased or rented. */
    public function forStudent(int $studentId): array
    {
        return $this->db->table('nato_product_assignments a')
            ->select("a.*, p.name AS product_name, p.category, p.image, p.digital_file, p.digital_name,
                      o.status AS order_status, o.due_amount AS order_due,
                      o.payable_amount AS order_payable, o.paid_amount AS order_paid,
                      (SELECT COUNT(*) FROM nato_payments pp WHERE pp.order_id = a.order_id AND pp.status = 'pending_verification') AS pending_pay,
                      " . self::DISP . " AS disp_status")
            ->join('nato_products p', 'p.id = a.product_id', 'left')
            ->join('nato_orders o', 'o.id = a.order_id', 'left')
            ->where('a.student_id', $studentId)
            ->orderBy('a.created_at', 'DESC')->get()->getResultArray();
    }

    /**
     * V2.6.000 — event costume/product requirements for ONE student's dashboard.
     *
     * DERIVED live from nato_product_assignments on every page load — nothing is
     * stored, so the row disappears by itself the moment the assignment is
     * returned or the school removes it. That also means refreshing the dashboard
     * can never create a duplicate: the bell notification is written once by
     * ProductIssueService at assignment time, and this list is a read.
     *
     * Only EVENT-linked assignments qualify (event_id IS NOT NULL) — a class or
     * ad-hoc issue is not an event requirement and must not appear here.
     * 'returned' is excluded so a settled rental stops asking for action.
     *
     * Tenant-scoped AND student-scoped; the caller passes the id from the
     * session, never from the request.
     *
     * Money comes from the linked nato_orders row where one exists (purchases),
     * so the amount shown is the live outstanding balance and reflects payments
     * made through the existing flow. No payment logic is duplicated here.
     */
    public function eventRequirementsForStudent(int $studentId, int $tenantId): array
    {
        return $this->db->table('nato_product_assignments a')
            ->select("a.id, a.kind, a.quantity, a.issue_date, a.expected_return_date,
                      a.status, a.amount, a.deposit, a.order_id, a.fee_collected,
                      e.id AS event_id, e.name AS event_name, e.event_date, e.venue,
                      p.name AS product_name, p.category AS product_category,
                      o.bill_id, o.status AS order_status, o.due_amount, o.payable_amount")
            ->join('nato_events e', 'e.id = a.event_id')
            ->join('nato_products p', 'p.id = a.product_id', 'left')
            ->join('nato_orders o', 'o.id = a.order_id', 'left')
            ->where('a.student_id', $studentId)
            ->where('a.tenant_id', $tenantId)
            ->where('e.tenant_id', $tenantId)
            ->where('a.event_id IS NOT NULL', null, false)
            ->whereNotIn('a.status', ['returned'])
            ->orderBy('e.event_date', 'ASC')
            ->orderBy('a.id', 'DESC')
            ->get()->getResultArray();
    }

    /** Overdue student rental returns (overdueSql); $limit caps the LIST only — use overdueCount() for KPIs. */
    public function overdue(int $tenantId, ?int $limit = null): array
    {
        $b = $this->db->table('nato_product_assignments a')
            ->select("a.*, p.name AS product_name, p.category, p.sku,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name, s.id AS sid,
                      DATEDIFF(CURDATE(), a.expected_return_date) AS days_late")
            ->join('nato_products p', 'p.id = a.product_id', 'left')
            ->join('nato_students s', 's.id = a.student_id', 'left')
            ->where('a.tenant_id', $tenantId)
            ->where(self::overdueSql('a'), null, false)   // the ONE overdue definition (see overdueSql)
            ->orderBy('a.expected_return_date', 'ASC');
        if ($limit) $b->limit($limit);
        return $b->get()->getResultArray();
    }

    /** Assignment ledger (purchases + rentals) with derived status. */
    public function forTenant(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_product_assignments a')
            ->select("a.*, p.name AS product_name, p.category, p.kind AS product_kind,
                      p.quantity AS product_qty, p.rental_fee, p.security_deposit,
                      CONCAT(s.first_name,' ',s.last_name) AS student_name, s.id AS sid,
                      s.student_code, s.parent_email, s.status AS student_status,
                      o.status AS order_status, o.bill_id,
                      o.payable_amount AS order_payable, o.paid_amount AS order_paid,
                      o.due_amount AS order_due,
                      (SELECT pm.method FROM nato_payments pm
                        WHERE pm.order_id = a.order_id AND pm.status = 'completed'
                        ORDER BY pm.id DESC LIMIT 1) AS pay_method,
                      (SELECT COUNT(*) FROM nato_payments pm
                        WHERE pm.order_id = a.order_id AND pm.status = 'pending_verification') AS pay_pending,
                      " . self::DISP . " AS disp_status")
            ->join('nato_products p', 'p.id = a.product_id', 'left')
            ->join('nato_students s', 's.id = a.student_id', 'left')
            ->join('nato_orders o', 'o.id = a.order_id', 'left')
            ->where('a.tenant_id', $tenantId);
        if (!empty($filters['kind']))       $b->where('a.kind', $filters['kind']);
        if (!empty($filters['status']))     $b->where('a.status', $filters['status']);
        if (!empty($filters['search']))     $b->groupStart()
                                                ->like('p.name', $filters['search'])
                                                ->orLike('s.first_name', $filters['search'])
                                                ->orLike('s.last_name', $filters['search'])
                                                ->orLike('s.student_code', $filters['search'])
                                              ->groupEnd();
        if (!empty($filters['product_id'])) $b->where('a.product_id', $filters['product_id']);
        if (!empty($filters['student_id'])) $b->where('a.student_id', $filters['student_id']);
        if (!empty($filters['overdue']))    $b->where(self::overdueSql('a'), null, false);
        if (!empty($filters['on_loan']))    $b->where(self::onLoanSql('a'), null, false);
        if (!empty($filters['date_from']))  $b->where('a.issue_date >=', $filters['date_from']);
        if (!empty($filters['date_to']))    $b->where('a.issue_date <=', $filters['date_to']);
        return $b->orderBy('a.created_at', 'DESC')->get()->getResultArray();
    }

    /**
     * Module KPIs / revenue. active_rentals = items ON LOAN (onLoanSql), overdue =
     * overdueSql, purchase_rev / rental_rev = COLLECTED (completed payments on
     * product invoices, productInvoiceTotals()) — no longer assignment amounts.
     */
    public function stats(int $tenantId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $r = $this->db->query("SELECT
                SUM(" . self::onLoanSql('a') . ") active_rentals,
                SUM(" . self::overdueSql('a') . ") overdue,
                SUM(a.status='returned') returned,
                SUM(a.status='damaged') damaged,
                SUM(a.status='lost') lost,
                COALESCE(SUM(a.quantity),0) issued_qty,
                COALESCE(SUM(a.returned_qty),0) returned_qty,
                COALESCE(SUM(a.damaged_qty),0) damaged_qty,
                COALESCE(SUM(a.lost_qty),0) lost_qty
            FROM nato_product_assignments a WHERE a.tenant_id=?", [$tenantId])->getRowArray();
        foreach ($r as $k => $v) $r[$k] = (int) ($v ?? 0);
        $r['on_loan'] = $r['active_rentals'];

        $inv = $this->productInvoiceTotals($tenantId, null, $dateFrom, $dateTo);
        $r['purchase_rev']       = $inv['collected_purchase'];
        $r['rental_rev']         = $inv['collected_rental'];
        $r['collected']          = $inv['collected'];
        $r['billed']             = $inv['billed'];
        $r['outstanding_amount'] = $inv['outstanding'];
        return $r;
    }

    public function get(int $id, int $tenantId): ?array
    {
        return $this->where('id', $id)->where('tenant_id', $tenantId)->first();
    }

    /** Product-level rental report (per product: out (on loan), returned, damaged, lost, billed). */
    public function productRollup(int $tenantId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $joinDate = '';
        $bind     = [];
        if ($dateFrom !== null && $dateFrom !== '') {
            $joinDate .= ' AND a.issue_date >= ?';
            $bind[]    = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $joinDate .= ' AND a.issue_date <= ?';
            $bind[]    = $dateTo;
        }
        $bind[] = $tenantId;

        return $this->db->query("SELECT p.id, p.name, p.kind, p.category, p.quantity,
                COUNT(a.id) assignments,
                COALESCE(SUM(a.quantity),0) issued,
                COALESCE(SUM(a.returned_qty),0) returned,
                COALESCE(SUM(a.damaged_qty),0) damaged,
                COALESCE(SUM(a.lost_qty),0) lost,
                COALESCE(SUM(CASE WHEN " . self::onLoanSql('a') . " THEN a.quantity-a.returned_qty ELSE 0 END),0) out_now,
                -- billed per product: issued amount, excluding lines whose invoice was cancelled/refunded
                COALESCE(SUM(CASE WHEN o.status IN ('cancelled','refunded') THEN 0 ELSE a.amount END),0) revenue
            FROM nato_products p
            LEFT JOIN nato_product_assignments a ON a.product_id = p.id AND a.tenant_id = p.tenant_id$joinDate
            LEFT JOIN nato_orders o ON o.id = a.order_id
            WHERE p.tenant_id=? GROUP BY p.id ORDER BY revenue DESC", $bind)->getResultArray();
    }
}
