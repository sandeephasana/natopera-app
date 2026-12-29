<?php

namespace App\Models;

use CodeIgniter\Model;

class PlanModel extends Model
{
    protected $table         = 'nato_plans';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'name', 'description', 'max_students', 'max_teachers', 'max_locations',
        'max_classes', 'storage_mb', 'price_monthly', 'price_yearly',
        'features', 'status', 'audience', 'trial_days', 'grace_days', 'is_default',
    ];

    public const FEATURE_DEFS = [
        'academics'        => ['label' => 'Academics (Classes, Semesters)',  'group' => 'Core'],
        'attendance'       => ['label' => 'Attendance Tracking',             'group' => 'Core'],
        'announcements'    => ['label' => 'Announcements',                   'group' => 'Core'],
        'work_files'       => ['label' => 'Work Files & Videos',             'group' => 'Core'],
        'finance'          => ['label' => 'Fee & Payment Management',        'group' => 'Finance'],
        'invoices'         => ['label' => 'PDF Invoices',                    'group' => 'Finance'],
        'discounts'        => ['label' => 'Discount Codes',                  'group' => 'Finance'],
        'events'           => ['label' => 'Event Calendar',                  'group' => 'Events'],
        'rangapravesham'   => ['label' => 'Rangapravesham Module',           'group' => 'Events'],
        'affiliates'       => ['label' => 'Affiliate Management',            'group' => 'Advanced'],
        'rental_affiliates'=> ['label' => 'Rental Affiliate Module',         'group' => 'Advanced'],
        'natchat'          => ['label' => 'NatChat (Messaging)',             'group' => 'Advanced'],
        'reports_advanced' => ['label' => 'Advanced Reports & Analytics',    'group' => 'Advanced'],
        'email_reminders'  => ['label' => 'Automated Email Reminders',       'group' => 'Advanced'],
        'api_access'       => ['label' => 'API Access',                      'group' => 'Enterprise'],
        'custom_branding'  => ['label' => 'Custom Branding / Logo',          'group' => 'Enterprise'],
        'priority_support' => ['label' => 'Priority Support',               'group' => 'Enterprise'],
        'white_label'      => ['label' => 'White Label',                    'group' => 'Enterprise'],
    ];

    public function getAll(): array
    {
        return $this->orderBy('price_monthly', 'ASC')->findAll();
    }

    public function getActive(): array
    {
        return $this->where('status', 1)->orderBy('price_monthly', 'ASC')->findAll();
    }

    /** Active plans available to a tenant audience ('school' | 'affiliate'), incl. 'both'. */
    public function byAudience(string $audience): array
    {
        return $this->where('status', 1)
            ->groupStart()->where('audience', $audience)->orWhere('audience', 'both')->groupEnd()
            ->orderBy('price_monthly', 'ASC')->findAll();
    }

    public function getWithStats(): array
    {
        return $this->db->query("
            SELECT p.*,
                   COUNT(DISTINCT s.id)  AS active_subscriptions,
                   COUNT(DISTINCT t.id)  AS total_tenants
            FROM nato_plans p
            LEFT JOIN nato_subscriptions s ON s.plan_id = p.id AND s.status = 'active'
            LEFT JOIN nato_tenants t ON t.plan_id = p.id AND t.status = 'active'
            GROUP BY p.id
            ORDER BY p.price_monthly ASC
        ")->getResultArray();
    }

    public function savePlan(array $data, ?int $id = null): int|bool
    {
        // Encode features array to JSON
        if (isset($data['features']) && is_array($data['features'])) {
            $flags = [];
            foreach (array_keys(self::FEATURE_DEFS) as $key) {
                $flags[$key] = in_array($key, $data['features']);
            }
            $data['features'] = json_encode($flags);
        }

        if ($id) {
            $this->update($id, $data);
            return $id;
        }
        return $this->insert($data);
    }

    public function toggleStatus(int $id): void
    {
        $plan = $this->find($id);
        if ($plan) {
            $this->update($id, ['status' => $plan['status'] ? 0 : 1]);
        }
    }

    public function getFeatures(array $plan): array
    {
        if (empty($plan['features'])) return [];
        $decoded = json_decode($plan['features'], true);
        return is_array($decoded) ? $decoded : [];
    }
}
