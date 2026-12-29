<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;
use App\Models\PlanModel;
use App\Libraries\PlanLimitService;

class TenantAnalytics extends BaseController
{
    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function index(): string
    {
        $db    = \Config\Database::connect();
        $svc   = new PlanLimitService();
        $model = new TenantModel();
        $pm    = new PlanModel();

        $type    = $this->request->getGet('type')   ?: '';
        $planId  = (int)($this->request->getGet('plan_id') ?? 0);
        $status  = $this->request->getGet('status') ?: '';
        $search  = $this->request->getGet('q')      ?: '';
        $sort    = $this->request->getGet('sort')   ?: 'pct_desc';

        $q = $db->table('nato_tenants t')
            ->select('t.id, t.name, t.email, t.type, t.is_rental, t.status, t.plan_id,
                      p.name AS plan_name, p.max_students, p.max_teachers, p.max_locations,
                      p.max_classes, p.storage_mb, p.price_monthly,
                      (SELECT expires_at FROM nato_subscriptions WHERE tenant_id=t.id ORDER BY started_at DESC LIMIT 1) AS sub_expires')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->where('t.is_rental', 0);

        if ($type === 'school')    $q->where('t.type', 'school');
        elseif ($type === 'affiliate') $q->where('t.type', 'affiliate');
        if ($status) $q->where('t.status', $status);
        if ($planId) $q->where('t.plan_id', $planId);
        if ($search) $q->groupStart()->like('t.name', $search)->orLike('t.email', $search)->groupEnd();

        $tenants = $q->orderBy('t.name', 'ASC')->get()->getResultArray();

        // Enrich each tenant with live usage
        $rows = [];
        foreach ($tenants as $t) {
            $u = $svc->usage((int)$t['id']);
            $stu = $u['students'];
            $tch = $u['teachers'];
            $loc = $u['locations'];
            $cls = $u['classes'];
            $sto = $u['storage'];

            // Calculate highest usage % for sorting
            $pcts = [];
            if (!$stu['unlimited'] && $stu['max']) $pcts[] = round($stu['current'] / $stu['max'] * 100);
            if (!$tch['unlimited'] && $tch['max']) $pcts[] = round($tch['current'] / $tch['max'] * 100);
            if (!$cls['unlimited'] && $cls['max']) $pcts[] = round($cls['current'] / $cls['max'] * 100);
            $maxPct = $pcts ? max($pcts) : 0;

            $rows[] = array_merge($t, [
                'stu'    => $stu,
                'tch'    => $tch,
                'loc'    => $loc,
                'cls'    => $cls,
                'sto'    => $sto,
                'maxPct' => $maxPct,
            ]);
        }

        if ($sort === 'pct_desc') usort($rows, fn($a,$b) => $b['maxPct'] <=> $a['maxPct']);
        elseif ($sort === 'pct_asc') usort($rows, fn($a,$b) => $a['maxPct'] <=> $b['maxPct']);
        elseif ($sort === 'name_asc') usort($rows, fn($a,$b) => strcmp($a['name'], $b['name']));

        // Summary counts
        $atCapacity  = count(array_filter($rows, fn($r) => $r['maxPct'] >= 90));
        $nearCapacity= count(array_filter($rows, fn($r) => $r['maxPct'] >= 70 && $r['maxPct'] < 90));
        $healthy     = count(array_filter($rows, fn($r) => $r['maxPct'] < 70));

        return view('admin/tenant_analytics/index', [
            'title'       => 'Tenant Analytics',
            'rows'        => $rows,
            'plans'       => $pm->getActive(),
            'filters'     => compact('type','planId','status','search','sort'),
            'atCapacity'  => $atCapacity,
            'nearCapacity'=> $nearCapacity,
            'healthy'     => $healthy,
            'total'       => count($rows),
        ]);
    }
}
