<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductAssignmentModel;

/**
 * Student-facing product store. Browse the school's catalogue, BUY purchase
 * products (creates an invoice → routed into the existing student payment flow),
 * REQUEST rentals (notifies the school to issue), and access owned digital files.
 */
class Store extends BaseController
{
    private ProductModel           $products;
    private ProductAssignmentModel $assign;
    private int                    $userId;
    private int                    $tenantId;

    public function __construct()
    {
        $this->products = new ProductModel();
        $this->assign   = new ProductAssignmentModel();
        $this->userId   = (int) session()->get('user_id');     // = nato_students.id
        $this->tenantId = (int) session()->get('tenant_id');
    }

    private function db(): \CodeIgniter\Database\BaseConnection
    {
        return \Config\Database::connect();
    }

    public function index(): string
    {
        return view('student/store', [
            'title'    => 'Store',
            'products' => $this->products->getActive($this->tenantId),
            'mine'     => $this->assign->forStudent($this->userId),
        ]);
    }

    /** Buy a purchase product → create an invoice + assignment, then go pay it. */
    public function buy(int $productId): \CodeIgniter\HTTP\RedirectResponse
    {
        $p = $this->products->getDetail($productId, $this->tenantId);
        if (!$p || !$p['status'] || $p['kind'] === 'rental') {
            return redirect()->to(base_url('student/store'))->with('error', 'This product is not available for purchase.');
        }
        $qty    = max(1, (int) $this->request->getPost('quantity'));
        $amount = (float) $p['price'] * $qty;
        if ($amount <= 0) return redirect()->to(base_url('student/store'))->with('error', 'This product has no price set.');

        $db = \Config\Database::connect();

        // V5.1.000 — duplicate-buy guard. Every click used to insert another
        // order + assignment unconditionally, so "My Products" filled with
        // repeats of the same unpaid item. If a LIVE (still payable) invoice for
        // this same student + product already exists, reuse it and send the
        // student to the existing payment page instead of creating a second one.
        //
        // Scope is deliberately narrow: only invoice_type='product' rows for this
        // tenant/student/product that are still awaiting money. A PAID order is
        // NOT matched — nothing in this schema marks a product as one-time-only
        // (quantity is stock, not a per-student cap), so buying a second one
        // after paying for the first stays allowed, exactly as before.
        $existing = $db->table('nato_orders')
            ->select('id')
            ->where('tenant_id', $this->tenantId)
            ->where('student_id', $this->userId)
            ->where('product_id', $productId)
            ->where('invoice_type', 'product')
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if ($existing) {
            // No second invoice, no second assignment, and no second notification
            // (which would also mean a second email to the school).
            return redirect()->to(base_url('student/pay/' . (int) $existing['id']))
                ->with('success', 'You already have an unpaid invoice for "' . $p['name'] . '" — complete that payment.');
        }
        $bill = 'PRD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $db->table('nato_orders')->insert([
            'tenant_id' => $this->tenantId, 'student_id' => $this->userId, 'product_id' => $productId,
            'bill_id' => $bill, 'invoice_type' => 'product', 'payable_amount' => $amount,
            'paid_amount' => 0, 'due_amount' => $amount, 'status' => 'pending',
            'notes' => 'Product purchase: ' . $p['name'] . ' ×' . $qty, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $orderId = (int) $db->insertID();

        $this->assign->insert([
            'tenant_id' => $this->tenantId, 'product_id' => $productId, 'student_id' => $this->userId,
            'order_id' => $orderId, 'kind' => 'purchase', 'quantity' => $qty, 'issue_date' => date('Y-m-d'),
            'status' => 'purchased', 'amount' => $amount, 'fee_collected' => 0,
            'notes' => 'Self-purchase via store', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Notify the school of the purchase (Student → School activity feed).
        // V4.6.000 — affiliate_admin added for the same reason as the
        // registration notice in Auth.php: on an affiliate tenant there is no
        // school_admin/staff user, so this resolved to zero recipients.
        $who = trim((string) session()->get('user_name')) ?: 'A student';
        (new \App\Libraries\Notifier())->notifyRoles($this->tenantId, ['school_admin', 'staff', 'affiliate_admin'], [
            'type'  => 'activity', 'icon' => 'ri-shopping-bag-3-line',
            'title' => 'School resource purchase',
            'body'  => $who . ' is purchasing "' . $p['name'] . '" ×' . $qty . ' ($' . number_format($amount, 2) . '). Invoice ' . $bill . ' created — awaiting payment.',
            'link'  => 'admin/students/view/' . $this->userId,
        ]);

        return redirect()->to(base_url('student/pay/' . $orderId))
            ->with('success', 'Invoice created — complete payment to confirm your purchase of "' . $p['name'] . '".');
    }

    /**
     * V5.1.000 — student cancels their OWN still-unpaid product invoice.
     *
     * Reuses the existing cancellation mechanism (InvoiceModel::cancel), which
     * soft-cancels to status='cancelled' and writes the audit row — no new
     * deletion system, and the invoice survives as history. The ownership row in
     * nato_product_assignments is removed, because that row is what puts the item
     * in "My Products"; it carries no money of its own (the invoice does).
     *
     * Never touches: nato_payments, nato_payment_proofs, the product, or stock.
     *
     * Identity comes only from the session — student_id and tenant_id are never
     * read from the request, and the order must match BOTH plus still be unpaid.
     */
    public function cancelPending(int $orderId): \CodeIgniter\HTTP\RedirectResponse
    {
        $db  = \Config\Database::connect();
        $back = redirect()->to(base_url('student/store'));

        // Scoped by the authenticated student AND their tenant.
        $order = $db->table('nato_orders')
            ->where('id', $orderId)
            ->where('student_id', $this->userId)
            ->where('tenant_id', $this->tenantId)
            ->where('invoice_type', 'product')
            ->get()->getRowArray();

        if (!$order) {
            return $back->with('error', 'Order not found.');
        }
        if (!in_array($order['status'], ['pending', 'overdue'], true)) {
            return $back->with('error', 'Only an unpaid order can be removed — this one is ' . $order['status'] . '.');
        }
        if ((float) $order['paid_amount'] > 0) {
            return $back->with('error', 'Cannot remove — a payment has already been made for this order.');
        }
        // A submitted payment awaiting the school's verification also blocks it.
        if ($db->table('nato_payments')->where('order_id', $orderId)->countAllResults() > 0) {
            return $back->with('error', 'Cannot remove — a payment for this order is awaiting verification.');
        }
        if ($db->table('nato_payment_proofs')->where('order_id', $orderId)->countAllResults() > 0) {
            return $back->with('error', 'Cannot remove — a payment proof has been uploaded for this order.');
        }

        $name = $db->table('nato_products')->select('name')
            ->where('id', (int) $order['product_id'])->get()->getRowArray()['name'] ?? 'the product';

        $db->transStart();
        // Existing soft-cancel — keeps the invoice for audit.
        (new \App\Models\InvoiceModel())->cancel($orderId, $this->tenantId);
        // Remove ONLY this student's ownership row for this order.
        $db->table('nato_product_assignments')
            ->where('order_id', $orderId)
            ->where('student_id', $this->userId)
            ->where('tenant_id', $this->tenantId)
            ->delete();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $back->with('error', 'Could not remove the order — no change was made.');
        }

        return $back->with('success', 'Removed your unpaid order for "' . $name . '".');
    }

    /**
     * Request to rent a product.
     *
     * V5.2.000 — this used to send a notification and persist NOTHING: no
     * assignment, no invoice, so the admin's notification led to a screen with
     * no record on it and the student had nothing to pay. It now creates the
     * same pair the admin/event/class path creates (assignment + rental
     * invoice), so both entry points converge on one record shape.
     */
    public function requestRental(int $productId): \CodeIgniter\HTTP\RedirectResponse
    {
        $p = $this->products->getDetail($productId, $this->tenantId);
        if (!$p || $p['kind'] === 'purchase') return redirect()->to(base_url('student/store'))->with('error', 'This product is not available for rental.');

        $db = \Config\Database::connect();

        // Duplicate guard — one live rental of the same product per student.
        // 'returned', 'damaged' and 'lost' are finished, so renting again later
        // stays allowed; only an in-flight rental blocks a second request.
        $open = $db->table('nato_product_assignments')
            ->where('tenant_id', $this->tenantId)
            ->where('student_id', $this->userId)
            ->where('product_id', $productId)
            ->where('kind', 'rental')
            ->whereIn('status', ['active', 'overdue', 'return_requested'])
            ->countAllResults();
        if ($open > 0) {
            return redirect()->to(base_url('student/store'))
                ->with('error', 'You already have "' . $p['name'] . '" on rental — see My Rentals below.');
        }

        // Respect stock: never hand out more than the school has.
        // getDetail() returns the bare product row (no out_qty), so the live
        // out-on-rent figure is computed here with the SAME expression the
        // catalogue uses in ProductModel::getForTenant() — including
        // 'return_requested', which is still physically with the student.
        $outQty = (int) ($this->db()->query(
            "SELECT COALESCE(SUM(a.quantity - a.returned_qty),0) AS n
               FROM nato_product_assignments a
              WHERE a.product_id = ? AND a.tenant_id = ? AND a.kind = 'rental'
                AND a.status IN ('active','overdue','return_requested')",
            [$productId, $this->tenantId]
        )->getRow()->n ?? 0);

        if ((int) $p['quantity'] > 0 && $outQty >= (int) $p['quantity']) {
            return redirect()->to(base_url('student/store'))
                ->with('error', '"' . $p['name'] . '" is currently out of stock.');
        }

        $fee     = (float) $p['rental_fee'];
        $deposit = (float) $p['security_deposit'];
        $now     = date('Y-m-d H:i:s');

        $db->transStart();

        // Rental fee invoice — existing table, existing invoice_type/status.
        $orderId = null;
        if ($fee > 0) {
            $db->table('nato_orders')->insert([
                'tenant_id' => $this->tenantId, 'student_id' => $this->userId, 'product_id' => $productId,
                'bill_id' => 'RNT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
                'invoice_type' => 'product', 'payable_amount' => $fee, 'paid_amount' => 0,
                'status' => 'pending', 'notes' => 'Rental: ' . $p['name'] . ' ×1', 'created_at' => $now,
            ]);
            $orderId = (int) $db->insertID();
        }

        $this->assign->insert([
            'tenant_id' => $this->tenantId, 'product_id' => $productId, 'student_id' => $this->userId,
            'order_id' => $orderId, 'kind' => 'rental', 'quantity' => 1,
            'issue_date' => date('Y-m-d'),
            'expected_return_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'active', 'amount' => $fee, 'deposit' => $deposit, 'fee_collected' => 0,
            'notes' => 'Self-requested via store', 'created_at' => $now,
        ]);
        $assignmentId = (int) $db->insertID();

        $db->transComplete();
        if ($db->transStatus() === false) {
            return redirect()->to(base_url('student/store'))->with('error', 'Could not create your rental request — please try again.');
        }

        $name = trim((string) session()->get('user_name')) ?: 'A student';
        (new \App\Libraries\Notifier())->notifyRoles($this->tenantId, ['school_admin', 'staff', 'affiliate_admin'], [
            'type'  => 'system',
            'title' => 'Rental request',
            'body'  => $name . ' requested to rent "' . $p['name'] . '"'
                . ($fee > 0 ? ' ($' . number_format($fee, 2) . ' rental fee, invoice raised)' : '')
                . ($deposit > 0 ? ' · $' . number_format($deposit, 2) . ' deposit' : '')
                . '. Review it in Products → Rentals.',
            'link'  => 'admin/products/rentals#a' . $assignmentId, 'icon' => 'ri-hand-coin-line',
        ]);
        return redirect()->to(base_url('student/store'))->with('success',
            'Rental request created for "' . $p['name'] . '"'
            . ($fee > 0 ? ' — pay the $' . number_format($fee, 2) . ' rental fee from My Rentals below.' : '.'));
    }

    /**
     * V5.2.000 — student asks to return a rental they hold.
     *
     * Sets status='return_requested' ONLY. The student can never complete their
     * own return: only Admin\Products::returnItem() writes 'returned', and stock
     * stays consumed until it does (ProductModel counts return_requested as out).
     */
    public function requestReturn(int $assignmentId): \CodeIgniter\HTTP\RedirectResponse
    {
        $back = redirect()->to(base_url('student/store'));

        // Scoped by the authenticated student AND their tenant.
        $a = \Config\Database::connect()->table('nato_product_assignments')
            ->where('id', $assignmentId)
            ->where('student_id', $this->userId)
            ->where('tenant_id', $this->tenantId)
            ->where('kind', 'rental')
            ->get()->getRowArray();

        if (!$a) {
            return $back->with('error', 'Rental not found.');
        }
        if ($a['status'] === 'return_requested') {
            return $back->with('error', 'A return is already in progress for this item.');
        }
        if (!in_array($a['status'], ['active', 'overdue'], true)) {
            return $back->with('error', 'This rental is already ' . $a['status'] . '.');
        }

        $this->assign->update($assignmentId, [
            'status' => 'return_requested', 'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $product = $this->products->getDetail((int) $a['product_id'], $this->tenantId);
        $pname   = $product['name'] ?? 'a rental item';
        $who     = trim((string) session()->get('user_name')) ?: 'A student';

        (new \App\Libraries\Notifier())->notifyRoles($this->tenantId, ['school_admin', 'staff', 'affiliate_admin'], [
            'type'  => 'system', 'icon' => 'ri-arrow-go-back-line',
            'title' => 'Return requested',
            'body'  => $who . ' wants to return "' . $pname . '". Accept the return once you have the item back.',
            'link'  => 'admin/products/rentals#a' . $assignmentId,
        ]);

        return $back->with('success', 'Return requested for "' . $pname . '" — your school will confirm once they receive it.');
    }

    /** Gated digital download for an item this student owns. */
    public function file(int $assignmentId)
    {
        $a = $this->assign->find($assignmentId);
        if (!$a || (int) $a['student_id'] !== $this->userId) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $product = $this->products->getDetail((int) $a['product_id'], $this->tenantId);
        if (!$product || empty($product['digital_file'])) return redirect()->back()->with('error', 'No digital file for this product.');

        if ($a['kind'] === 'purchase' && !$a['fee_collected']) {
            return redirect()->back()->with('error', 'Complete payment to access this download.');
        }
        if ($a['kind'] === 'rental') {
            $expired = $a['status'] !== 'active' || ($a['expected_return_date'] && $a['expected_return_date'] < date('Y-m-d'));
            if ($expired) return redirect()->back()->with('error', 'Your rental access has expired.');
        }
        $path = \App\Libraries\ResourceType::filePath($product['digital_file']);
        if (!$path) return redirect()->back()->with('error', 'File missing on server.');
        return $this->response->download($path, null)->setFileName($product['digital_name'] ?: basename($path));
    }
}
