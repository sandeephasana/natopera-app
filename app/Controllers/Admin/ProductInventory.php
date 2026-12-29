<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductUnitMaintenanceModel;
use App\Models\ProductUnitModel;
use App\Services\ProductUnitService;

/**
 * Asset register UI — Inventory v2 (V1.2-005).
 *
 * PRESENTATION ONLY. Every state change delegates to ProductUnitService, which
 * was built and tested in V1.2-004; nothing here recomputes stock, decides a
 * status transition or writes an audit row. Reads go through the existing
 * models. No backend logic is duplicated or modified.
 *
 * Scope note: this covers unit-tracked products only. Quantity-only products
 * have no rows in nato_product_units and simply never appear here — which is
 * the intended behaviour, not an omission.
 */
class ProductInventory extends BaseController
{
    private ProductUnitService $svc;
    private ProductUnitModel $units;
    private ProductUnitMaintenanceModel $maint;
    private ProductModel $products;
    private int $tenantId;

    public function __construct()
    {
        // Same allow-list as Products and ProductRentals — inventory is part of
        // the product module, not a separate permission domain.
        if (! in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin', 'staff', 'super_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        // Rental affiliates (affiliate_admin of a tenant with is_rental=1) have no students or products: the product
        // module is not part of their role (business rule 2026-09-21), so it answers 404 to them like any other page
        // outside their scope. Plain (non-rental) affiliates keep their access.
        if (session()->get('user_role') === 'affiliate_admin' && (int) session()->get('is_rental') === 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->svc      = new ProductUnitService();
        $this->units    = new ProductUnitModel();
        $this->maint    = new ProductUnitMaintenanceModel();
        $this->products = new ProductModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    // ── Asset register ───────────────────────────────────────────────────

    public function index()
    {
        $filters = [
            'status'     => (string) ($this->request->getGet('status') ?? ''),
            'product_id' => (int) ($this->request->getGet('product') ?? 0),
            'q'          => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $rows = $this->units->register($this->tenantId, array_filter($filters));

        // Condition and location are filtered here rather than in the model:
        // the register() signature belongs to the tested backend and this phase
        // may not change it. The result set is capped at 500, so filtering in
        // PHP is bounded and cheap.
        $condition = (string) ($this->request->getGet('condition') ?? '');
        $location  = trim((string) ($this->request->getGet('location') ?? ''));
        if ($condition !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => $r['condition'] === $condition));
        }
        if ($location !== '') {
            $rows = array_values(array_filter(
                $rows,
                static fn ($r) => stripos((string) ($r['location'] ?? ''), $location) !== false
            ));
        }

        return view('admin/product_inventory/register', [
            'title'      => 'Asset Register',
            'rows'       => $rows,
            'summary'    => $this->svc->summary($this->tenantId),
            'filters'    => $filters + ['condition' => $condition, 'location' => $location],
            'products'   => $this->trackedProducts(),
            'categories' => $this->categories(),
        ]);
    }

    /** Products that opted into unit tracking — the only ones with assets. */
    private function trackedProducts(): array
    {
        return $this->products
            ->select('id, name, category')
            ->where('tenant_id', $this->tenantId)
            ->where('track_units', 1)
            ->orderBy('name', 'ASC')
            ->findAll(200);
    }

    private function categories(): array
    {
        $out = [];
        foreach ($this->trackedProducts() as $p) {
            if (! empty($p['category'])) {
                $out[$p['category']] = true;
            }
        }

        return array_keys($out);
    }

    // ── Asset detail ─────────────────────────────────────────────────────

    public function view(int $id)
    {
        $unit = $this->guard($id);
        if (! is_array($unit)) {
            return $unit;
        }

        // Rental history for this unit, via the junction written at allocation.
        $rentals = db_connect()->table('nato_product_assignment_units au')
            ->select('au.created_at AS allocated_at, au.released_at,
                      a.id AS assignment_id, a.issue_date, a.expected_return_date, a.returned_date,
                      a.status, a.return_condition, s.first_name, s.last_name')
            ->join('nato_product_assignments a', 'a.id = au.assignment_id', 'left')
            ->join('nato_students s', 's.id = a.student_id', 'left')
            ->where('au.unit_id', $id)
            ->orderBy('au.created_at', 'DESC')
            ->get(100)->getResultArray();

        $events = $this->svc->history($id);

        return view('admin/product_inventory/detail', [
            'title'       => 'Asset ' . $unit['asset_tag'],
            'unit'        => $unit,
            'product'     => $this->products->find((int) $unit['product_id']),
            'events'      => $events,
            'rentals'     => $rentals,
            'maintenance' => $this->maint->forUnit($id),
            // Inspections are the subset of the trail that carries a condition.
            'inspections' => array_values(array_filter(
                $events,
                static fn ($e) => in_array($e['event'], ['returned', 'inspected', 'damaged'], true)
            )),
        ]);
    }

    // ── Unit actions (all delegate to the service) ───────────────────────

    public function addUnit()
    {
        $res = $this->svc->addUnit(
            $this->tenantId,
            (int) $this->request->getPost('product_id'),
            [
                'asset_tag'     => $this->request->getPost('asset_tag'),
                'serial_no'     => $this->request->getPost('serial_no'),
                'barcode'       => $this->request->getPost('barcode'),
                'qr_code'       => $this->request->getPost('qr_code'),
                'size'          => $this->request->getPost('size'),
                'color'         => $this->request->getPost('color'),
                'purchase_date' => $this->request->getPost('purchase_date'),
                'purchase_cost' => $this->request->getPost('purchase_cost'),
                'condition'     => $this->request->getPost('condition'),
                'location'      => $this->request->getPost('location'),
                'notes'         => $this->request->getPost('notes'),
            ],
            (int) session()->get('user_id')
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function sendToMaintenance(int $id)
    {
        $unit = $this->guard($id);
        if (! is_array($unit)) {
            return $unit;
        }

        $res = $this->svc->startMaintenance($id, [
            'type'       => $this->request->getPost('type'),
            'cost'       => $this->request->getPost('cost'),
            'vendor'     => $this->request->getPost('vendor'),
            'started_at' => $this->request->getPost('started_at'),
            'notes'      => $this->request->getPost('notes'),
        ], (int) session()->get('user_id'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function retire(int $id)
    {
        $unit = $this->guard($id);
        if (! is_array($unit)) {
            return $unit;
        }

        $res = $this->svc->retire($id, (string) $this->request->getPost('reason'), (int) session()->get('user_id'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function markLost(int $id)
    {
        $unit = $this->guard($id);
        if (! is_array($unit)) {
            return $unit;
        }

        $res = $this->svc->markLost($id, (string) $this->request->getPost('reason'), (int) session()->get('user_id'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    // ── Maintenance ──────────────────────────────────────────────────────

    public function maintenance()
    {
        $completed = $this->maint
            ->select('nato_product_unit_maintenance.*, u.asset_tag, p.name AS product_name')
            ->join('nato_product_units u', 'u.id = nato_product_unit_maintenance.unit_id', 'left')
            ->join('nato_products p', 'p.id = u.product_id', 'left')
            ->where('nato_product_unit_maintenance.tenant_id', $this->tenantId)
            ->where('nato_product_unit_maintenance.completed_at IS NOT NULL', null, false)
            ->orderBy('nato_product_unit_maintenance.completed_at', 'DESC')
            ->findAll(100);

        return view('admin/product_inventory/maintenance', [
            'title'     => 'Maintenance',
            'open'      => $this->maint->open($this->tenantId),
            'completed' => $completed,
            'summary'   => $this->svc->summary($this->tenantId),
        ]);
    }

    public function completeMaintenance(int $jobId)
    {
        $job = $this->maint->find($jobId);
        if ($job === null || (int) $job['tenant_id'] !== $this->tenantId) {
            return redirect()->back()->with('error', 'Maintenance job not found.');
        }

        $res = $this->svc->completeMaintenance($jobId, [
            'cost'         => $this->request->getPost('cost'),
            'vendor'       => $this->request->getPost('vendor'),
            'notes'        => $this->request->getPost('notes'),
            'condition'    => $this->request->getPost('condition'),
            'completed_at' => $this->request->getPost('completed_at'),
        ], (int) session()->get('user_id'));

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    // ── Reports ──────────────────────────────────────────────────────────

    public function reports()
    {
        $all = $this->units->register($this->tenantId);

        $by = static fn (array $rows, string $st) => array_values(array_filter(
            $rows,
            static fn ($r) => $r['status'] === $st
        ));

        // Utilisation = share of a product's units currently issued. A blunt
        // measure, but it answers "what are we actually using?" without a
        // time-weighted calculation the backend does not provide.
        $utilisation = [];
        foreach ($all as $r) {
            $k = $r['product_name'] ?? '—';
            $utilisation[$k] ??= ['total' => 0, 'issued' => 0];
            $utilisation[$k]['total']++;
            if ($r['status'] === ProductUnitModel::ST_ISSUED) {
                $utilisation[$k]['issued']++;
            }
        }
        foreach ($utilisation as $k => $v) {
            $utilisation[$k]['pct'] = $v['total'] > 0 ? round($v['issued'] / $v['total'] * 100) : 0;
        }
        uasort($utilisation, static fn ($a, $b) => $b['pct'] <=> $a['pct']);

        return view('admin/product_inventory/reports', [
            'title'       => 'Asset Reports',
            'summary'     => $this->svc->summary($this->tenantId),
            'available'   => $by($all, ProductUnitModel::ST_AVAILABLE),
            'issued'      => $by($all, ProductUnitModel::ST_ISSUED),
            'maintenance' => $by($all, ProductUnitModel::ST_MAINTENANCE),
            'damaged'     => $by($all, ProductUnitModel::ST_DAMAGED),
            'lost'        => $by($all, ProductUnitModel::ST_LOST),
            'retired'     => $by($all, ProductUnitModel::ST_RETIRED),
            'utilisation' => $utilisation,
            'maintCost'   => $this->maint->totalCost($this->tenantId),
        ]);
    }

    // ── Labels ───────────────────────────────────────────────────────────

    /**
     * Printable QR / barcode labels.
     *
     * Rendering is client-side via the same qrcodejs CDN already used by
     * student/qr.php, plus JsBarcode for Code128 — consistent with existing
     * precedent rather than introducing a server-side dependency. Both need a
     * network connection the first time; the view says so plainly.
     */
    public function labels()
    {
        $ids  = array_filter(array_map('intval', (array) $this->request->getGet('ids')));
        $rows = $ids !== []
            ? $this->units->select('nato_product_units.*, p.name AS product_name')
                ->join('nato_products p', 'p.id = nato_product_units.product_id', 'left')
                ->where('nato_product_units.tenant_id', $this->tenantId)
                ->whereIn('nato_product_units.id', $ids)->findAll(200)
            : $this->units->register($this->tenantId, ['status' => ProductUnitModel::ST_AVAILABLE]);

        return view('admin/product_inventory/labels', [
            'title' => 'Asset Labels',
            'rows'  => $rows,
        ]);
    }

    /** CSV of label data, for an external label printer. */
    public function exportLabels()
    {
        $rows = $this->units->register($this->tenantId);

        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['asset_tag', 'product', 'serial_no', 'barcode', 'qr_code', 'size', 'color', 'status', 'location']);
        foreach ($rows as $r) {
            fputcsv($fh, [
                $r['asset_tag'], $r['product_name'] ?? '', $r['serial_no'] ?? '', $r['barcode'] ?? '',
                $r['qr_code'] ?? '', $r['size'] ?? '', $r['color'] ?? '', $r['status'], $r['location'] ?? '',
            ]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="asset-labels-' . date('Ymd') . '.csv"')
            ->setBody($csv);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** Confirm the unit exists and belongs to this tenant. */
    private function guard(int $id)
    {
        $unit = $this->units->find($id);
        if ($unit === null || (int) $unit['tenant_id'] !== $this->tenantId) {
            return redirect()->to(base_url('admin/product-inventory'))->with('error', 'Asset not found.');
        }

        return $unit;
    }
}
