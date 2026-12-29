<?php

namespace App\Controllers\RentalAffiliate;

use App\Controllers\BaseController;
use App\Models\RentalAgreementModel;
use App\Services\BusinessRules;
use App\Services\RentalAgreementBillingService;

/**
 * Rental-affiliate portal — "My Agreements".
 *
 * Routed inside the /rental-affiliate group, so RentalAuth has already proven
 * an affiliate_admin of a RENTAL affiliate. Ownership is derived ONLY from the
 * session (the affiliate is the session tenant; its school is read from its own
 * tenant row) — nothing is taken from the query string. Read-only: agreement
 * detail/PDF live on the existing, ownership-checked RentalAgreements pages.
 */
class Agreements extends BaseController
{
    public function index(): string
    {
        $db          = \Config\Database::connect();
        $affiliateId = (int) session()->get('tenant_id');
        $schoolId    = (int) ($db->table('nato_tenants')->select('parent_tenant_id')
            ->where('id', $affiliateId)->get()->getRowArray()['parent_tenant_id'] ?? 0);
        if ($affiliateId < 1 || $schoolId < 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $agreements = (new RentalAgreementModel())->getAgreements([
            'affiliate_id' => $affiliateId,
            'school_id'    => $schoolId,
        ]);

        $billing = new RentalAgreementBillingService();
        foreach ($agreements as &$a) {
            $a['slots']          = $billing->slotsFor((int) $a['id']);
            $a['weekly_hours']   = RentalAgreementBillingService::weeklyHours($a['slots']);
            // Date-aware, read-only: a lapsed 'active' agreement shows as expired
            // without waiting for the markExpired() cron (same rule as everywhere).
            $a['display_status'] = ($a['status'] === 'active' && !BusinessRules::isAgreementActive($a))
                ? 'expired' : $a['status'];
        }
        unset($a);

        // Studio names for the slots that carry one (locations belong to the school).
        $locIds = [];
        foreach ($agreements as $a) {
            foreach ($a['slots'] as $s) {
                if (!empty($s['location_id'])) {
                    $locIds[(int) $s['location_id']] = true;
                }
            }
        }
        $locNames = [];
        if ($locIds) {
            foreach ($db->table('nato_locations')->select('id, name')
                ->where('tenant_id', $schoolId)->whereIn('id', array_keys($locIds))
                ->get()->getResultArray() as $l) {
                $locNames[(int) $l['id']] = $l['name'];
            }
        }

        return view('rental_affiliate/agreements/index', [
            'title'      => 'My Agreements',
            'agreements' => $agreements,
            'locNames'   => $locNames,
        ]);
    }
}
