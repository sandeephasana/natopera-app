<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * RentalAgreementModel — Phase 7A Step 23C
 * Rental agreements between a school and a rental affiliate: rate, hours,
 * billing frequency, term and lifecycle (active/suspended/terminated/expired).
 */
class RentalAgreementModel extends Model
{
    protected $table         = 'nato_rental_agreements';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'school_id', 'rental_affiliate_id', 'agreement_start_date', 'agreement_end_date',
        'billing_frequency', 'billing_type',
        'hourly_rate', 'daily_rate', 'weekly_rate', 'monthly_rate', 'fixed_amount',
        'weekly_hours', 'monthly_hours', 'billing_start_date', 'due_day',
        'notes', 'status', 'created_at', 'updated_at',
    ];

    public const STATUSES = ['active', 'suspended', 'terminated', 'expired'];

    public function getAgreements(array $filters = []): array
    {
        $b = $this->db->table('nato_rental_agreements a')
            ->select('a.*,
                      aff.name AS affiliate_name, aff.logo AS affiliate_logo,
                      s.name AS school_name,
                      DATEDIFF(a.agreement_end_date, CURDATE()) AS days_to_end')
            ->join('nato_tenants aff', 'aff.id = a.rental_affiliate_id', 'left')
            ->join('nato_tenants s',   's.id = a.school_id',            'left');

        if (!empty($filters['school_id']))    $b->where('a.school_id', $filters['school_id']);
        if (!empty($filters['affiliate_id'])) $b->where('a.rental_affiliate_id', $filters['affiliate_id']);
        if (!empty($filters['status']))       $b->where('a.status', $filters['status']);

        return $b->orderBy('a.status', 'ASC')->orderBy('a.agreement_end_date', 'ASC')
                 ->get()->getResultArray();
    }

    public function getById(int $id): ?array
    {
        $row = $this->db->table('nato_rental_agreements')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Active agreement for an affiliate (latest by start date).
     *
     * Date-aware (V1.4.002): "active" means status='active' AND not past its end
     * date, so a lapsed agreement is never returned as active even if the
     * markExpired() cron has not yet flipped its status. "Expired is expired
     * everywhere."
     */
    public function activeFor(int $affiliateId, ?int $schoolId = null): ?array
    {
        $today = date('Y-m-d');
        $b = $this->db->table('nato_rental_agreements')
            ->where('rental_affiliate_id', $affiliateId)
            ->where('status', 'active')
            ->groupStart()
                ->where('agreement_end_date IS NULL', null, false)
                ->orWhere('agreement_end_date >=', $today)
            ->groupEnd()
            ->orderBy('agreement_start_date', 'DESC')->limit(1);
        if ($schoolId) $b->where('school_id', $schoolId);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    public function createAgreement(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_rental_agreements')->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateAgreement(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->table('nato_rental_agreements')->where('id', $id)->update($data);
    }

    public function setStatus(int $id, string $status): void
    {
        if (in_array($status, self::STATUSES)) {
            $this->updateAgreement($id, ['status' => $status]);
        }
    }

    /** Renew: extend the end date by one term and reactivate. */
    public function renew(int $id, string $newEndDate): void
    {
        $this->updateAgreement($id, ['agreement_end_date' => $newEndDate, 'status' => 'active']);
    }

    /** Flag past-end agreements as expired. Returns count. */
    public function markExpired(): int
    {
        $this->db->table('nato_rental_agreements')
            ->where('status', 'active')
            ->where('agreement_end_date IS NOT NULL', null, false)
            ->where('agreement_end_date <', date('Y-m-d'))
            ->update(['status' => 'expired', 'updated_at' => date('Y-m-d H:i:s')]);
        return $this->db->affectedRows();
    }

    public function getStats(?int $schoolId = null): array
    {
        $base = fn() => $schoolId
            ? $this->db->table('nato_rental_agreements')->where('school_id', $schoolId)
            : $this->db->table('nato_rental_agreements');

        $today = date('Y-m-d');
        // Date-aware active: status='active' AND not past end date (V1.4.002).
        $activeScope = fn($b) => $b->where('status', 'active')
            ->groupStart()
                ->where('agreement_end_date IS NULL', null, false)
                ->orWhere('agreement_end_date >=', $today)
            ->groupEnd();

        $active = $activeScope($base())->countAllResults();
        $total  = $base()->countAllResults();
        $expiringSoon = $base()->where('status', 'active')
            ->where('agreement_end_date IS NOT NULL', null, false)
            ->where('agreement_end_date >=', $today)
            ->where('agreement_end_date <=', date('Y-m-d', strtotime('+30 days')))
            ->countAllResults();

        // Contracted monthly value across active agreements (date-aware)
        $rows = $activeScope($base()->select('billing_frequency, hourly_rate, weekly_hours, monthly_hours'))
            ->get()->getResultArray();
        $monthlyValue = 0.0;
        foreach ($rows as $r) {
            $monthlyValue += $r['billing_frequency'] === 'weekly'
                ? (float) $r['hourly_rate'] * (float) $r['weekly_hours'] * 4.345
                : (float) $r['hourly_rate'] * (float) $r['monthly_hours'];
        }

        return [
            'total' => $total, 'active' => $active,
            'expiring' => $expiringSoon, 'monthly_value' => round($monthlyValue, 2),
        ];
    }
}
