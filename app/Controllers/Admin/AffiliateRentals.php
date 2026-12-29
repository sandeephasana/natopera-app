<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AffiliateRentalService;

/**
 * Rental-affiliate resource rentals — SCHOOL side (V7.0.000).
 *
 * Lives under /admin/product-rentals/affiliate/… so /admin/product-rentals stays
 * the one rental-management page. Thin: every rule, transition check and
 * ownership check is in AffiliateRentalService; this class validates input,
 * fixes the tenant scope to the signed-in school, and renders.
 */
class AffiliateRentals extends BaseController
{
    private AffiliateRentalService $svc;
    private int $schoolId;
    private int $userId;

    public function __construct()
    {
        if (!in_array(session()->get('user_role'), ['school_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc      = new AffiliateRentalService();
        $this->schoolId = (int) session()->get('tenant_id');
        $this->userId   = (int) session()->get('user_id');
    }

    private function own(int $id): array
    {
        $r = $this->svc->get($id, $this->schoolId);
        if (!$r) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $r;
    }

    private function back(int $id, array $res): \CodeIgniter\HTTP\RedirectResponse
    {
        return redirect()->to(base_url('admin/product-rentals/affiliate/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['msg']);
    }

    /** GET /admin/product-rentals/affiliate/{id} */
    public function view(int $id): string
    {
        $r = $this->own($id);
        return view('admin/product_rentals/affiliate_view', [
            'title'    => 'Resource Rental #' . $id,
            'r'        => $r,
            'payments' => $this->svc->payments($r['invoice_id'] ? (int) $r['invoice_id'] : null),
            'canAct'   => true,
        ]);
    }

    public function approve(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        return $this->back($id, $this->svc->approve($this->schoolId, $id, $this->userId, trim((string) $this->request->getPost('note'))));
    }

    public function reject(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        return $this->back($id, $this->svc->reject($this->schoolId, $id, $this->userId, trim((string) $this->request->getPost('reason'))));
    }

    public function recordPayment(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        return $this->back($id, $this->svc->recordPayment($this->schoolId, $id, (float) $this->request->getPost('amount'), [
            'method'    => $this->request->getPost('method'),
            'reference' => $this->request->getPost('reference'),
            'date'      => $this->request->getPost('date'),
            'notes'     => $this->request->getPost('notes'),
        ], $this->userId));
    }

    public function issue(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        return $this->back($id, $this->svc->issue($this->schoolId, $id, $this->userId));
    }

    public function requestReturn(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        return $this->back($id, $this->svc->requestReturn($id, null, $this->schoolId, 'school'));
    }

    /** Accept the return with the inspection result; optional photo like ProductRentals::returnItem(). */
    public function acceptReturn(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        $photo = null;
        $file  = $this->request->getFile('photo');
        if ($file !== null && $file->isValid() && !$file->hasMoved()) {
            $ext  = strtolower($file->getClientExtension());
            $mime = (string) $file->getMimeType();
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)
                && in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)
                && $file->getSize() <= 5 * 1024 * 1024) {
                $dir = FCPATH . 'uploads/rentals/';
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $name = bin2hex(random_bytes(8)) . '.' . $ext;   // never the client's filename
                $file->move($dir, $name);
                $photo = 'uploads/rentals/' . $name;
            }
        }
        return $this->back($id, $this->svc->acceptReturn($this->schoolId, $id, (string) $this->request->getPost('condition'), [
            'remarks'       => $this->request->getPost('remarks'),
            'photo'         => $photo,
            'returned_date' => $this->request->getPost('returned_date'),
        ], $this->userId));
    }
}
