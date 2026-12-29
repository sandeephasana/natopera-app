<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductAssignmentModel;
use App\Models\AuditModel;

class Products extends BaseController
{
    private ProductModel           $products;
    private ProductAssignmentModel $assign;
    private int                    $tenantId;
    private int                    $userId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        // Rental affiliates (affiliate_admin of a tenant with is_rental=1) have no students or products: the product
        // module is not part of their role (business rule 2026-09-21), so it answers 404 to them like any other page
        // outside their scope. Plain (non-rental) affiliates keep their access.
        if ($role === 'affiliate_admin' && (int) session()->get('is_rental') === 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->products = new ProductModel();
        $this->assign   = new ProductAssignmentModel();
        $this->tenantId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    /**
     * V5.2.001 — Rental Management.
     *
     * The screen the rental notifications link to. Reuses
     * ProductAssignmentModel::forTenant() (already tenant-scoped) for the list
     * and the existing collectFee()/acceptReturn() endpoints for the actions —
     * no new model, no new payment or return mechanism.
     */
    public function rentals(): string
    {
        $filters = ['kind' => 'rental'];
        $status  = (string) $this->request->getGet('status');
        $search  = trim((string) $this->request->getGet('q'));
        // 'overdue' is derived (ProductAssignmentModel::overdueSql), never a stored status.
        if ($status === 'overdue')  $filters['overdue'] = 1;
        elseif ($status !== '')     $filters['status'] = $status;
        if ($search !== '') $filters['search'] = $search;

        $rows = $this->assign->forTenant($this->tenantId, $filters);

        // Money is read from the ORDER, never recomputed from the product price.
        foreach ($rows as &$r) {
            $r['payable']   = (float) ($r['order_payable'] ?? $r['amount']);
            $r['paid']      = (float) ($r['order_paid'] ?? 0);
            $r['remaining'] = round($r['payable'] - $r['paid'], 2);
            $r['pay_state'] = $r['payable'] <= 0 ? 'free'
                : ($r['remaining'] <= 0 ? 'paid' : ($r['paid'] > 0 ? 'partial' : 'unpaid'));
        }
        unset($r);

        // Counts for the filter chips — from the unfiltered rental set.
        $all    = $this->assign->forTenant($this->tenantId, ['kind' => 'rental']);
        $counts = ['all' => count($all), 'active' => 0, 'return_requested' => 0, 'returned' => 0, 'overdue' => 0];
        foreach ($all as $a) {
            if (isset($counts[$a['status']]) && $a['status'] !== 'overdue') $counts[$a['status']]++;
        }
        $counts['overdue'] = $this->assign->overdueCount($this->tenantId);

        return view('admin/products/rentals', [
            'title'   => 'Rental Management',
            'rows'    => $rows,
            'counts'  => $counts,
            'status'  => $status,
            'search'  => $search,
        ]);
    }

    // ── Inventory ─────────────────────────────────────────────────────────
    public function index(): string
    {
        $filters = [
            'kind'     => $this->request->getGet('kind'),
            'category' => $this->request->getGet('category'),
            'search'   => $this->request->getGet('q'),
            'status'   => $this->request->getGet('status'),
        ];
        return view('admin/products/index', [
            'title'     => 'School Resources',
            'products'  => $this->products->getForTenant($this->tenantId, $filters),
            'invStats'  => $this->products->inventoryStats($this->tenantId),
            'aStats'    => $this->assign->stats($this->tenantId),
            'overdue'   => $this->assign->overdue($this->tenantId),
            'students'  => $this->studentOptions(),
            'filters'   => $filters,
            'categories'=> ProductModel::CATEGORIES,
            // E013.4 §1 — Saved Views. The bar stores the GET keys this list
            // reads, so 'search' is stored under its real name, 'q'.
            'ptViewModule' => 'products',
            'ptViews'      => (new \App\Services\SavedViewService($this->tenantId, (int) session()->get('user_id')))
                                  ->forModule('products'),
            'ptFilters'    => array_filter([
                'kind'     => $filters['kind'],
                'category' => $filters['category'],
                'status'   => $filters['status'],
                'q'        => $filters['search'],
            ]),
        ]);
    }

    public function reports(): string
    {
        $from = (string) ($this->request->getGet('from') ?? '');
        $to   = (string) ($this->request->getGet('to') ?? '');
        $dues = (string) ($this->request->getGet('dues') ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = '';
        if ($from && $to && $from > $to) [$from, $to] = [$to, $from];
        if (!in_array($dues, ['purchase', 'rental'], true)) $dues = 'all';

        $ledgerFilters = array_filter([
            'date_from' => $from ?: null,
            'date_to'   => $to ?: null,
        ]);

        return view('admin/products/reports', [
            'title'       => 'School Resource Reports',
            'rollup'      => $this->assign->productRollup($this->tenantId, $from ?: null, $to ?: null),
            'overdue'     => $this->assign->overdue($this->tenantId),
            'ledger'      => $this->assign->forTenant($this->tenantId, $ledgerFilters),
            'aStats'      => $this->assign->stats($this->tenantId, $from ?: null, $to ?: null),
            'invStats'    => $this->products->inventoryStats($this->tenantId),
            'invTotals'   => $this->assign->productInvoiceTotals($this->tenantId, null, $from ?: null, $to ?: null),
            'openDues'    => $this->assign->openProductDues($this->tenantId, $from ?: null, $to ?: null),
            'dashRes'     => $this->assign->dashboardResources($this->tenantId),
            'dateFrom'    => $from,
            'dateTo'      => $to,
            'duesTab'     => $dues,
        ]);
    }

    /** Inventory Management — low-stock alerts, stock health, rental tracking, usage. */
    public function inventory(): string
    {
        $threshold = (int) ($this->request->getGet('threshold') ?: 3);
        $products  = $this->products->getForTenant($this->tenantId);
        $rentalSvc = new \App\Services\ProductRentalService();

        $low = 0; $out = 0; $value = 0.0;
        foreach ($products as &$p) {
            $qty     = (int) $p['quantity'];
            $tracked = (int) ($p['track_units'] ?? 0) === 1;
            // Availability is owned by ProductRentalService::availability(): unit-aware
            // (Inventory v2) and net of live reservations, never negative.
            $avail = $rentalSvc->availability((int) $p['id']);
            $p['available']   = $avail;
            $p['stock_state'] = ($qty <= 0 && ! $tracked) ? 'untracked' : ($avail <= 0 ? 'out' : ($avail <= $threshold ? 'low' : 'ok'));
            if ($p['stock_state'] === 'low') $low++;
            if ($p['stock_state'] === 'out') $out++;
            $value += $qty * (float) $p['price'];
        }
        unset($p);

        // Low/out first, then by available ascending
        usort($products, function ($a, $b) {
            $rank = ['out' => 0, 'low' => 1, 'ok' => 2, 'untracked' => 3];
            return [$rank[$a['stock_state']], $a['available']] <=> [$rank[$b['stock_state']], $b['available']];
        });

        return view('admin/products/inventory', [
            'title'     => 'Inventory',
            'products'  => $products,
            'threshold' => $threshold,
            'lowCount'  => $low,
            'outCount'  => $out,
            'invValue'  => $value,
            'invStats'  => $this->products->inventoryStats($this->tenantId),
            'aStats'    => $this->assign->stats($this->tenantId),
            'overdue'   => $this->assign->overdue($this->tenantId, 8),
            'ledger'    => array_slice($this->assign->forTenant($this->tenantId), 0, 12),
        ]);
    }

    // ── Product CRUD ────────────────────────────────────────────────────────
    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        if ($e = $this->oversizeError()) return redirect()->back()->with('error', $e);
        // 'both' is offered by the form and supported everywhere else; it was
        // missing from this list, so "Both (Sell & Rent)" could never be created.
        if (!$this->validate(['name' => 'required|min_length[2]', 'kind' => 'required|in_list[purchase,rental,both]'])) {
            return redirect()->back()->withInput()->with('error', 'School resource name and type are required.');
        }
        $data = $this->buildProduct();
        if (is_string($data)) {
            return redirect()->back()->withInput()->with('error', $data);
        }
        $this->products->insert($data);

        // V2.5.002 — optional return trip. The Event → Costumes tab sends the
        // admin here when the catalogue has nothing to assign; this drops them
        // back on that event afterwards instead of on the product list. The
        // product itself is created by exactly the same code as always, and the
        // new row is NOT assigned to anybody.
        if ($to = $this->safeReturnTo()) {
            return redirect()->to($to)->with('success', 'School resource added — now select it and the performers below.');
        }
        return redirect()->to(base_url('admin/products'))->with('success', 'School resource added.');
    }

    /**
     * Resolve the posted return_to into an absolute URL, or null.
     *
     * Deliberately an ALLOW-LIST of one shape rather than "any relative path":
     * echoing a caller-supplied target into a redirect is how open redirects
     * happen, and this feature only ever needs to come back to one screen.
     * Anything that is not literally an event costumes tab is ignored and the
     * caller falls through to the normal admin/products redirect.
     */
    private function safeReturnTo(): ?string
    {
        $raw = trim((string) $this->request->getPost('return_to'));
        if ($raw === '' || !preg_match('#^admin/school-events/view/([0-9]+)\?tab=costumes$#', $raw, $m)) {
            return null;
        }
        // Re-resolve the event against THIS tenant — a forged id in the return
        // path must not become a working link into another school's event.
        $event = (new \App\Models\NatoEventModel())->getEvent((int) $m[1], $this->tenantId);
        return $event ? base_url($raw) : null;
    }

    /** Detect an upload that blew past PHP's post_max_size (empty $_POST despite a body). */
    private function oversizeError(): ?string
    {
        if (strtoupper($this->request->getMethod()) !== 'POST') return null;
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($len > 0 && empty($_POST) && empty($_FILES)) {
            $lim = ini_get('post_max_size') ?: '?';
            return 'The upload was too large for the server (post_max_size = ' . $lim . '). Use a smaller file or raise the PHP limits.';
        }
        return null;
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if ($e = $this->oversizeError()) return redirect()->back()->with('error', $e);
        $current = $this->products->getDetail($id, $this->tenantId);
        if (!$current) return redirect()->to(base_url('admin/products'));
        $data = $this->buildProduct($current);
        if (is_string($data)) {
            return redirect()->back()->withInput()->with('error', $data);
        }
        unset($data['tenant_id'], $data['created_at']);
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->products->update($id, $data);
        return redirect()->to(base_url('admin/products'))->with('success', 'School resource updated.');
    }

    /**
     * V5.0.000 — delete a product.
     *
     * The old guard refused whenever ANY assignment row existed, which blocked
     * products that had only been issued and returned with no money involved —
     * test rows, mistakes, discontinued stock. The line that actually matters is
     * MONEY: once a student has been invoiced or has paid, deleting the product
     * would strip real revenue out of the finance reports and change that
     * student's balance, so those stay protected and must be set inactive.
     *
     * Allowed to delete → issuance history goes with it: nato_product_assignments,
     * nato_product_reservations and nato_product_units are all ON DELETE CASCADE,
     * so the database removes them in the same statement. Cancelled/refunded
     * invoices are deliberately left in place — they are financial history and
     * already carry the product name in their notes.
     */
    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        // Tenant-scoped: a product id from another school never resolves.
        $product = $this->products->getDetail($id, $this->tenantId);
        if (!$product) {
            // Previously this fell through to "Product deleted." — a false success
            // for a stale card or a forged id.
            return redirect()->back()->with('error', 'School resource not found.');
        }

        $db = \Config\Database::connect();

        // Money guard, tenant-scoped on both sides.
        $liveOrders = $db->table('nato_orders')
            ->where('product_id', $id)->where('tenant_id', $this->tenantId)
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->countAllResults();
        $paidOrders = $db->table('nato_orders')
            ->where('product_id', $id)->where('tenant_id', $this->tenantId)
            ->where('paid_amount >', 0)
            ->countAllResults();

        if ($liveOrders > 0 || $paidOrders > 0) {
            return redirect()->back()->with('error',
                'Cannot delete "' . $product['name'] . '" — it has ' . $liveOrders . ' active invoice(s)'
                . ($paidOrders > 0 ? ' and ' . $paidOrders . ' with payments received' : '')
                . '. Deleting it would remove that money from your reports. Set it inactive instead.');
        }

        $history = $this->assign->where('product_id', $id)->countAllResults();

        $this->products->delete($id);

        \App\Models\AuditModel::record('product_deleted', [
            'entity_type' => 'product', 'entity_id' => $id,
            'description' => 'Deleted product "' . $product['name'] . '"'
                . ($history > 0 ? ' along with ' . $history . ' issuance record(s)' : '') . '.',
        ]);

        return redirect()->back()->with('success',
            'School resource deleted' . ($history > 0 ? ' with ' . $history . ' issuance record(s).' : '.'));
    }

    /**
     * Product row from the posted form, or an error message (string) to show.
     *
     * Resource type (Costume / Material / Audio / Video) is stored in the existing
     * nato_products.type column. Audio and video are digital, never stock: they
     * are saved as a purchase-kind resource with no quantity, rental fee or
     * deposit, and must carry a matching audio/video file.
     *
     * @param array|null $current the row being edited (null on create)
     * @return array|string
     */
    private function buildProduct(?array $current = null)
    {
        $postedKind = (string) $this->request->getPost('kind');
        // 'both' was silently saved as 'purchase' before, so editing a
        // sell-and-rent resource quietly turned it into sale-only.
        $kind = in_array($postedKind, ['purchase', 'rental', 'both'], true) ? $postedKind : 'purchase';

        // Resource type: an explicit choice wins; otherwise keep what the row
        // already has (legacy 'class' rows keep deriving their type), new rows
        // default to the legacy 'class' value exactly as before.
        $postedType = (string) $this->request->getPost('resource_type');
        $type = in_array($postedType, \App\Libraries\ResourceType::TYPES, true)
            ? $postedType
            : ($current['type'] ?? 'class');
        $effective = \App\Libraries\ResourceType::of([
            'type' => $type, 'category' => $this->request->getPost('category'),
            'digital_file' => $current['digital_file'] ?? null,
        ]);
        $isMedia = \App\Libraries\ResourceType::isMedia($effective);

        // Image (failed/oversized uploads are logged + skipped, never a 500).
        $img   = $this->storeUpload('image', 'products', 'prod');
        $image = $img['path'] ?? ($this->request->getPost('image_existing') ?: null);

        // Digital file — validated against the resource type and stored OUTSIDE
        // the web root, so it is only reachable through the access-checked routes.
        $dig = $this->storeDigital($isMedia ? $effective : null);
        if (isset($dig['error'])) {
            return $dig['error'];
        }
        // Existing file values are only trusted from the row itself, never from
        // the hidden form fields (which a user could point at any path).
        $digital = $dig['path'] ?? ($current['digital_file'] ?? null);
        $dname   = $dig['name'] ?? ($current['digital_name'] ?? null);

        if ($isMedia) {
            if (!$digital) {
                return 'Upload the ' . strtolower(\App\Libraries\ResourceType::label($effective)) . ' file for this resource.';
            }
            $ext = strtolower(pathinfo((string) $digital, PATHINFO_EXTENSION));
            if (!in_array($ext, \App\Libraries\ResourceType::MEDIA_EXT[$effective], true)) {
                return 'The attached file is not ' . ($effective === 'audio' ? 'an audio' : 'a video') . ' file. Upload a '
                    . implode(', ', \App\Libraries\ResourceType::MEDIA_EXT[$effective]) . ' file.';
            }
            $kind = 'purchase';
        }

        return [
            'tenant_id'        => $this->tenantId,
            'kind'             => $kind,
            'type'             => $type,
            'category'         => trim((string) $this->request->getPost('category')) ?: null,
            'sku'              => trim((string) $this->request->getPost('sku')) ?: null,
            'quantity'         => $isMedia ? 0 : (int) $this->request->getPost('quantity'),
            'name'             => trim((string) $this->request->getPost('name')),
            'description'      => trim((string) $this->request->getPost('description')) ?: null,
            'price'            => max(0, (float) $this->request->getPost('price')),
            'rental_fee'       => $isMedia ? 0 : max(0, (float) $this->request->getPost('rental_fee')),
            'security_deposit' => $isMedia ? 0 : max(0, (float) $this->request->getPost('security_deposit')),
            'image'            => $image,
            'digital_file'     => $digital,
            'digital_name'     => $dname,
            'status'           => $this->request->getPost('status') === '0' ? 0 : 1,
            'created_at'       => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Store the optional digital file privately (WRITEPATH/uploads/products/files).
     *
     * For an audio/video resource the extension AND the sniffed content type must
     * both be audio (or video); anything else is refused with a message rather
     * than silently dropped. Other resources keep the original allow-list.
     *
     * @return array{path?:string,name?:string,error?:string} empty array when no file was sent
     */
    private function storeDigital(?string $mediaType): array
    {
        $file = $this->request->getFile('digital_file');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) return [];
        if (!$file->isValid() || $file->hasMoved()) {
            return ['error' => 'The file could not be uploaded (' . $file->getErrorString() . ').'];
        }
        $ext  = strtolower((string) ($file->getClientExtension() ?: $file->getExtension()));
        $mime = strtolower((string) $file->getMimeType());
        if ($mediaType !== null) {
            $allowed = \App\Libraries\ResourceType::MEDIA_EXT[$mediaType];
            $family  = explode('/', $mime)[0];
            // Containers sniff loosely (an .m4a is often video/mp4, an .ogg application/ogg).
            $mimeOk  = $family === $mediaType
                || ($mediaType === 'audio' && in_array($mime, ['video/mp4', 'application/ogg', 'video/webm'], true) && in_array($ext, ['m4a', 'ogg'], true));
            if (!in_array($ext, $allowed, true) || !$mimeOk) {
                log_message('warning', 'Rejected ' . $mediaType . ' upload: ext=' . $ext . ' mime=' . $mime);
                return ['error' => 'That file is not a valid ' . $mediaType . ' file. Allowed: ' . implode(', ', $allowed) . '.'];
            }
        } elseif (!in_array($ext, self::UPLOAD_ALLOW['digital_file'], true)) {
            log_message('warning', 'Rejected product upload: field=digital_file ext=' . $ext);
            return ['error' => 'That file type is not allowed. Allowed: ' . implode(', ', self::UPLOAD_ALLOW['digital_file']) . '.'];
        }
        try {
            $dir = WRITEPATH . 'uploads/products/files/';
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                return ['error' => 'The server could not store the file. Please try again.'];
            }
            $stored = 'dig_' . $this->tenantId . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $file->move($dir, $stored);
            return ['path' => \App\Libraries\ResourceType::PRIVATE_PREFIX . 'products/files/' . $stored, 'name' => $file->getClientName()];
        } catch (\Throwable $e) {
            log_message('error', 'Product digital upload failed: ' . $e->getMessage());
            return ['error' => 'The file could not be saved. Please try again.'];
        }
    }

    /** Move an uploaded file under public/uploads/<subdir>; returns ['path','name'] or null. Never throws. */
    /**
     * Extensions accepted per upload field (V1.3.005 QA).
     *
     * The form carries accept="image/*" and accept="audio/*,video/*,.pdf", but
     * `accept` is a client-side hint only. Without a server-side list this
     * method stored whatever extension arrived, so an .html or .svg could be
     * uploaded and then served from our own origin — stored XSS, since
     * uploads/.htaccess blocks PHP execution but not markup or SVG script.
     */
    private const UPLOAD_ALLOW = [
        'image'        => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'digital_file' => ['mp3', 'wav', 'm4a', 'aac', 'ogg', 'mp4', 'mov', 'webm', 'm4v', 'pdf'],
    ];

    private function storeUpload(string $field, string $subdir, string $prefix): ?array
    {
        $file = $this->request->getFile($field);
        if (!$file || !$file->isValid() || $file->hasMoved()) return null;

        // Reject anything outside the field's allow-list before it is stored.
        $allow = self::UPLOAD_ALLOW[$field] ?? [];
        $given = strtolower((string) ($file->getClientExtension() ?: $file->getExtension()));
        if ($allow && !in_array($given, $allow, true)) {
            log_message('warning', 'Rejected product upload: field=' . $field . ' ext=' . $given);
            return null;
        }

        try {
            $dir = FCPATH . 'uploads/' . $subdir . '/';
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                log_message('error', 'Product upload dir not writable: ' . $dir);
                return null;
            }
            $orig   = $file->getClientName();
            $ext    = $file->getExtension() ?: ($file->getClientExtension() ?: 'dat');
            $stored = $prefix . '_' . $this->tenantId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $file->move($dir, $stored);
            return ['path' => 'uploads/' . $subdir . '/' . $stored, 'name' => $orig];
        } catch (\Throwable $e) {
            log_message('error', 'Product upload failed (' . $field . '): ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Access-gated download of a digital product for an assignment.
     * Purchase → permanent. Rental → only while active and not past the return date.
     */
    public function file(int $assignmentId)
    {
        $a = $this->assign->get($assignmentId, $this->tenantId);
        if (!$a) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $product = $this->products->getDetail((int) $a['product_id'], $this->tenantId);
        if (!$product || empty($product['digital_file'])) {
            return redirect()->back()->with('error', 'No digital file attached to this product.');
        }
        // Rental access window
        if ($a['kind'] === 'rental') {
            $expired = $a['status'] !== 'active' || ($a['expected_return_date'] && $a['expected_return_date'] < date('Y-m-d'));
            if ($expired) return redirect()->back()->with('error', 'Rental access has expired or the item was returned.');
        }
        $path = \App\Libraries\ResourceType::filePath($product['digital_file']);
        if (!$path) return redirect()->back()->with('error', 'File missing on server.');
        return $this->response->download($path, null)->setFileName($product['digital_name'] ?: basename($path));
    }

    /**
     * Inline preview / stream of a resource's audio or video for school staff.
     *
     * Tenant-scoped (getDetail filters by this school), never a public URL. Honours
     * single HTTP Range requests so browsers can seek and Safari can play video.
     */
    public function media(int $productId)
    {
        $product = $this->products->getDetail($productId, $this->tenantId);
        $path    = $product ? \App\Libraries\ResourceType::filePath($product['digital_file'] ?? null) : null;
        if (!$path) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return \App\Libraries\MediaStream::send($this->request, $this->response, $path);
    }

    // ── Lifecycle (AJAX JSON) ────────────────────────────────────────────────
    public function issue(): \CodeIgniter\HTTP\Response
    {
        $productId = (int) $this->request->getPost('product_id');
        $studentId = (int) $this->request->getPost('student_id');
        $qty       = max(1, (int) $this->request->getPost('quantity'));
        $product   = $this->products->getDetail($productId, $this->tenantId);
        if (!$product || !$studentId) return $this->json(false, 'Pick a product and a student.');
        // the student must belong to this tenant (a posted id from another school is refused)
        if (!$this->db()->table('nato_students')->where('id', $studentId)->where('tenant_id', $this->tenantId)->countAllResults()) {
            return $this->json(false, 'That student is not available.');
        }

        // A "both" product is issued as whatever the admin chose; fixed-kind products use their own kind.
        $kind = $product['kind'] === 'both'
            ? ($this->request->getPost('issue_as') === 'rental' ? 'rental' : 'purchase')
            : $product['kind'];
        $data = [
            'tenant_id'  => $this->tenantId, 'product_id' => $productId, 'student_id' => $studentId,
            'kind'       => $kind, 'quantity' => $qty,
            'issue_date' => $this->request->getPost('issue_date') ?: date('Y-m-d'),
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by' => $this->userId, 'created_at' => date('Y-m-d H:i:s'),
        ];
        if ($kind === 'rental') {
            $data['status']               = 'active';
            $data['expected_return_date'] = $this->request->getPost('expected_return_date') ?: date('Y-m-d', strtotime('+14 days'));
            $data['amount']               = (float) ($this->request->getPost('rental_fee') ?: $product['rental_fee']) * $qty;
            $data['deposit']              = (float) ($this->request->getPost('security_deposit') ?: $product['security_deposit']) * $qty;
        } else {
            $data['status']        = 'purchased';
            $data['amount']        = (float) ($this->request->getPost('price') ?: $product['price']) * $qty;
            $data['fee_collected'] = 1;
            if (\App\Libraries\ResourceType::isMedia(\App\Libraries\ResourceType::of($product))) {
                // Audio / video is a shared file, not stock: one copy, nothing leaves inventory.
                $data['quantity'] = 1;
                $data['amount']   = (float) ($this->request->getPost('price') ?: $product['price']);
            } else {
                $this->products->adjustStock($productId, -$qty);   // sold → leaves stock
            }
        }

        $id = $this->assign->insert($data);
        AuditModel::record('product_issued', ['entity_type' => 'product', 'entity_id' => $productId,
            'description' => ucfirst($kind) . ' "' . $product['name'] . '" ×' . $qty . ' to student #' . $studentId]);
        return $this->json(true, ucfirst($kind) . ' recorded.', ['id' => $id]);
    }

    public function returnItem(int $id): \CodeIgniter\HTTP\Response
    {
        $a = $this->assign->get($id, $this->tenantId);
        if (!$a) return $this->json(false, 'Assignment not found.');
        $this->assign->update($id, [
            'status'        => 'returned',
            'returned_date' => $this->request->getPost('returned_date') ?: date('Y-m-d'),
            'returned_qty'  => (int) ($this->request->getPost('returned_qty') ?: $a['quantity']),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        AuditModel::record('product_returned', ['entity_type' => 'product', 'entity_id' => (int) $a['product_id'],
            'description' => 'Returned rental #' . $id]);
        return $this->json(true, 'Marked returned.');
    }

    public function extend(int $id): \CodeIgniter\HTTP\Response
    {
        $a = $this->assign->get($id, $this->tenantId);
        $new = $this->request->getPost('expected_return_date');
        if (!$a || !$new) return $this->json(false, 'Pick a new return date.');
        $this->assign->update($id, ['expected_return_date' => substr($new, 0, 10), 'status' => 'active', 'updated_at' => date('Y-m-d H:i:s')]);
        return $this->json(true, 'Return date extended to ' . date('d M Y', strtotime($new)) . '.');
    }

    public function damaged(int $id): \CodeIgniter\HTTP\Response { return $this->markState($id, 'damaged'); }
    public function lost(int $id): \CodeIgniter\HTTP\Response    { return $this->markState($id, 'lost'); }

    private function markState(int $id, string $state): \CodeIgniter\HTTP\Response
    {
        $a = $this->assign->get($id, $this->tenantId);
        if (!$a) return $this->json(false, 'Assignment not found.');
        $qty = max(1, (int) ($this->request->getPost('qty') ?: $a['quantity']));
        $upd = ['status' => $state, 'notes' => trim((string) $this->request->getPost('notes')) ?: $a['notes'], 'updated_at' => date('Y-m-d H:i:s')];
        $upd[$state . '_qty'] = $qty;
        $this->assign->update($id, $upd);
        if ($state === 'lost') $this->products->adjustStock((int) $a['product_id'], -$qty);   // gone for good
        AuditModel::record('product_' . $state, ['entity_type' => 'product', 'entity_id' => (int) $a['product_id'],
            'description' => 'Marked ' . $state . ' (#' . $id . ', ×' . $qty . ')']);
        return $this->json(true, 'Marked ' . $state . '.');
    }

    /**
     * Record a manual (cash / offline) payment against a product or rental.
     *
     * V5.2.000 — this used to write fee_collected=1 straight onto the assignment.
     * That left NO payment history, could not express a partial payment, and the
     * order kept saying $0 paid, so the student portal still showed the fee as
     * outstanding. It now goes through PaymentModel::recordPayment(), the same
     * method the admin payment screen already uses: one nato_payments row, then
     * bumpOrderPaid() updates the order and flips fee_collected once the invoice
     * is fully settled. No completed payment is ever rewritten.
     *
     * An amount may be posted for a part payment; omitted means "the rest".
     */
    public function collectFee(int $id): \CodeIgniter\HTTP\Response
    {
        $a = $this->assign->get($id, $this->tenantId);
        if (!$a) return $this->json(false, 'Assignment not found.');

        $db    = \Config\Database::connect();
        $order = !empty($a['order_id'])
            ? $db->table('nato_orders')->where('id', (int) $a['order_id'])->where('tenant_id', $this->tenantId)->get()->getRowArray()
            : null;

        // Legacy rows (rentals created before V5.2.000) carry no invoice. Keep the
        // original behaviour for those rather than inventing one retroactively.
        if (!$order) {
            $this->assign->update($id, ['fee_collected' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
            AuditModel::record('product_fee_collected', ['entity_type' => 'product', 'entity_id' => (int) $a['product_id'],
                'description' => 'Collected $' . number_format((float) $a['amount'], 2) . ' for #' . $id . ' (no invoice on record)']);
            return $this->json(true, 'Fee marked collected ($' . number_format((float) $a['amount'], 2) . ').');
        }

        $due    = round((float) $order['due_amount'], 2);
        if ($due <= 0) return $this->json(false, 'This invoice is already fully paid.');

        $posted = (float) $this->request->getPost('amount');
        $amount = $posted > 0 ? round(min($posted, $due), 2) : $due;   // never overpay
        if ($amount <= 0) return $this->json(false, 'Enter an amount greater than zero.');

        (new \App\Models\PaymentModel())->recordPayment([
            'tenant_id'   => $this->tenantId,
            'student_id'  => (int) $a['student_id'],
            'order_id'    => (int) $order['id'],
            'amount'      => $amount,
            'method'      => $this->request->getPost('method') ?: 'cash',
            'status'      => 'completed',
            'notes'       => trim((string) $this->request->getPost('notes')) ?: 'Manual payment recorded by school',
            'recorded_by' => $this->userId,
        ]);

        $after = $db->table('nato_orders')->where('id', (int) $order['id'])->get()->getRowArray();
        AuditModel::record('product_fee_collected', ['entity_type' => 'order', 'entity_id' => (int) $order['id'],
            'description' => 'Manual payment $' . number_format($amount, 2) . ' recorded for assignment #' . $id
                . ' — paid $' . number_format((float) $after['paid_amount'], 2)
                . ' of $' . number_format((float) $after['payable_amount'], 2)]);

        return $this->json(true, 'Recorded $' . number_format($amount, 2) . '. Remaining $'
            . number_format((float) $after['due_amount'], 2) . '.');
    }

    /**
     * V5.2.000 — accept a student's return request (or an admin-side return).
     * This is the ONLY path that writes 'returned', so a student can never
     * complete their own return; stock frees up here and nowhere else.
     */
    public function acceptReturn(int $id): \CodeIgniter\HTTP\Response
    {
        $a = $this->assign->get($id, $this->tenantId);
        if (!$a) return $this->json(false, 'Assignment not found.');
        if ($a['status'] === 'returned') return $this->json(false, 'This rental is already returned.');

        $this->assign->update($id, [
            'status'        => 'returned',
            'returned_date' => $this->request->getPost('returned_date') ?: date('Y-m-d'),
            'returned_qty'  => (int) ($this->request->getPost('returned_qty') ?: $a['quantity']),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        AuditModel::record('product_returned', ['entity_type' => 'product', 'entity_id' => (int) $a['product_id'],
            'description' => 'Return accepted for rental #' . $id]);

        (new \App\Libraries\Notifier())->notifyStudent($this->tenantId, (int) $a['student_id'], [
            'type'  => 'product', 'icon' => 'ri-checkbox-circle-line',
            'title' => 'Return completed',
            'body'  => 'Your school has confirmed the return. Thank you!',
            'link'  => 'student/store',
        ]);

        return $this->json(true, 'Return accepted.');
    }

    // ── helpers ──────────────────────────────────────────────────────────────
    private function studentOptions(): array
    {
        return $this->db()->table('nato_students')->select('id, CONCAT(first_name," ",last_name) AS name, student_code')
            ->where('tenant_id', $this->tenantId)->where('status', 'active')
            ->orderBy('first_name', 'ASC')->get()->getResultArray();
    }

    private function db() { return \Config\Database::connect(); }

    private function json(bool $ok, string $msg, array $extra = []): \CodeIgniter\HTTP\Response
    {
        return $this->response->setJSON(array_merge(['ok' => $ok, 'msg' => $msg], $extra));
    }
}
