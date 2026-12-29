<?php

namespace App\Controllers\RentalAffiliate;

use App\Controllers\BaseController;
use App\Services\AffiliateRentalService;

/**
 * Rental-affiliate portal — resource rentals (V7.0.000).
 *
 * Routed inside the /rental-affiliate group, so RentalAuth has already proven
 * an affiliate_admin of a RENTAL affiliate. The affiliate is the session
 * tenant; its school is read from its own tenant row. Every list and every
 * action is scoped to that affiliate inside AffiliateRentalService — an id
 * belonging to another affiliate is simply "not found".
 *
 * Payments are made through the affiliate's EXISTING rental-invoice portal
 * (admin/rental-billing/portal/{invoice}); this controller only links to it.
 */
class Rentals extends BaseController
{
    private AffiliateRentalService $svc;
    private int $affiliateId;
    private int $schoolId;

    public function __construct()
    {
        // Business rule (2026-09-21): Rental Affiliates do NOT rent products/resources from the school — their
        // scope is studio/rental activity under the rental agreement. The routes to this controller were removed;
        // this guard keeps it unreachable even if a route were ever re-added by mistake.
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        // @phpstan-ignore-next-line unreachable — kept so the school-side AffiliateRentalService contract stays documented here
        $this->svc         = new AffiliateRentalService();
        $this->affiliateId = (int) session()->get('tenant_id');
        $this->schoolId    = (int) ($this->svc->schoolOf($this->affiliateId) ?? 0);
        if ($this->schoolId < 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    private function own(int $id): array
    {
        $r = $this->svc->get($id, null, $this->affiliateId);
        if (!$r) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $r;
    }

    /** GET /rental-affiliate/rentals — everything, grouped by state. */
    public function index(): string
    {
        $rows   = $this->svc->listForAffiliate($this->affiliateId);
        $groups = ['requests' => [], 'payments' => [], 'active' => [], 'returns' => [], 'completed' => [], 'closed' => []];
        foreach ($rows as $r) {
            switch ($r['state']) {
                case 'pending':                              $groups['requests'][]  = $r; break;
                case 'payment_pending': case 'partially_paid': case 'paid': $groups['payments'][] = $r; break;
                case 'active': case 'overdue':               $groups['active'][]    = $r; break;
                case 'return_requested':                     $groups['returns'][]   = $r; break;
                case 'completed':                            $groups['completed'][] = $r; break;
                default:                                     $groups['closed'][]    = $r;
            }
        }
        $due = array_sum(array_map(fn($r) => $r['balance'], $groups['payments']));
        return view('rental_affiliate/rentals/index', [
            'title'      => 'Resource Rentals',
            'groups'     => $groups,
            'all'        => $rows,
            'dueTotal'   => $due,
            'agreement'  => $this->svc->activeAgreement($this->affiliateId, $this->schoolId),
        ]);
    }

    /** GET /rental-affiliate/rentals/request */
    public function request(): string
    {
        return view('rental_affiliate/rentals/request', [
            'title'     => 'Request a Resource',
            'products'  => $this->svc->availableProducts($this->schoolId),
            'agreement' => $this->svc->activeAgreement($this->affiliateId, $this->schoolId),
        ]);
    }

    /** POST /rental-affiliate/rentals/request */
    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $res = $this->svc->request(
            $this->affiliateId,
            (int) $this->request->getPost('product_id'),
            (int) $this->request->getPost('quantity'),
            $this->request->getPost('from') ?: null,
            $this->request->getPost('to') ?: null,
            $this->request->getPost('notes')
        );
        if (!$res['ok']) {
            return redirect()->to(base_url('rental-affiliate/rentals/request'))->withInput()->with('error', $res['msg']);
        }
        return redirect()->to(base_url('rental-affiliate/rentals/' . $res['id']))->with('success', $res['msg']);
    }

    /** GET /rental-affiliate/rentals/{id} */
    public function view(int $id): string
    {
        $r = $this->own($id);
        return view('rental_affiliate/rentals/view', [
            'title'    => 'Rental #' . $id,
            'r'        => $r,
            'payments' => $this->svc->payments($r['invoice_id'] ? (int) $r['invoice_id'] : null),
        ]);
    }

    public function cancel(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        $res = $this->svc->cancel($this->affiliateId, $id);
        return redirect()->to(base_url('rental-affiliate/rentals/' . $id))->with($res['ok'] ? 'success' : 'error', $res['msg']);
    }

    public function requestReturn(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->own($id);
        $res = $this->svc->requestReturn($id, $this->affiliateId, null, 'affiliate');
        return redirect()->to(base_url('rental-affiliate/rentals/' . $id))->with($res['ok'] ? 'success' : 'error', $res['msg']);
    }
}
