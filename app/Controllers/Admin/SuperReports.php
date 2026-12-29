<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class SuperReports extends BaseController
{
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->db = \Config\Database::connect();
    }

    public function index(): string
    {
        $tab = $this->request->getGet('tab') ?: 'revenue';

        return view('admin/super_reports/index', [
            'title'   => 'Platform Reports',
            'tab'     => $tab,
            'data'    => $this->getData($tab),
            'plans'   => $this->db->table('nato_plans')->where('status', 1)->orderBy('price_monthly')->get()->getResultArray(),
        ]);
    }

    public function export(): \CodeIgniter\HTTP\Response
    {
        $report = $this->request->getPost('report') ?: 'revenue';
        $format = $this->request->getPost('format') ?: 'csv';

        $data = $this->getData($report);
        $rows = $data['rows'] ?? [];
        $cols = $data['cols'] ?? [];

        if ($format === 'csv') {
            return $this->exportCsv($report, $cols, $rows);
        } elseif ($format === 'excel') {
            return $this->exportExcel($report, $cols, $rows);
        } else {
            return $this->exportPdf($report, $cols, $rows, $data['title'] ?? $report);
        }
    }

    private function getData(string $report): array
    {
        switch ($report) {
            case 'schools':    return $this->reportSchools();
            case 'affiliates': return $this->reportAffiliates();
            case 'expiry':     return $this->reportExpiry();
            case 'renewals':   return $this->reportRenewals();
            case 'plans':      return $this->reportPlanDist();
            case 'usage':      return $this->reportUsage();
            default:           return $this->reportRevenue();
        }
    }

    private function reportRevenue(): array
    {
        $rows = $this->db->query("
            SELECT DATE_FORMAT(started_at,'%Y-%m') AS period,
                   SUM(amount_paid) AS total,
                   COUNT(*) AS count
            FROM nato_subscriptions
            WHERE status IN('active','expired')
            GROUP BY period ORDER BY period DESC LIMIT 24
        ")->getResultArray();
        return [
            'title' => 'Subscription Revenue',
            'cols'  => ['Period','Subscriptions','Total Revenue ($)'],
            'rows'  => array_map(fn($r) => [$r['period'], $r['count'], number_format($r['total'],2)], $rows),
        ];
    }

    private function reportSchools(): array
    {
        $rows = $this->db->query("
            SELECT t.name, t.email, t.status, p.name AS plan_name, p.price_monthly,
                   (SELECT expires_at FROM nato_subscriptions WHERE tenant_id=t.id ORDER BY started_at DESC LIMIT 1) AS expires_at,
                   (SELECT COUNT(*) FROM nato_students WHERE tenant_id=t.id AND status='active') AS students,
                   (SELECT COUNT(*) FROM nato_users WHERE tenant_id=t.id AND role IN('teacher','asst_teacher') AND status='active') AS teachers
            FROM nato_tenants t LEFT JOIN nato_plans p ON p.id=t.plan_id
            WHERE t.type='school' ORDER BY t.name
        ")->getResultArray();
        return [
            'title' => 'Active Schools',
            'cols'  => ['School','Email','Status','Plan','Monthly ($)','Expires','Students','Teachers'],
            'rows'  => array_map(fn($r) => [$r['name'],$r['email'],ucfirst($r['status']),$r['plan_name']??'—',$r['price_monthly']??0,$r['expires_at']?date('d M Y',strtotime($r['expires_at'])):'—',$r['students'],$r['teachers']], $rows),
        ];
    }

    private function reportAffiliates(): array
    {
        $rows = $this->db->query("
            SELECT t.name, t.email, t.status, p.name AS plan_name,
                   par.name AS parent_name,
                   (SELECT expires_at FROM nato_subscriptions WHERE tenant_id=t.id ORDER BY started_at DESC LIMIT 1) AS expires_at,
                   (SELECT COUNT(*) FROM nato_students WHERE tenant_id=t.id AND status='active') AS students
            FROM nato_tenants t LEFT JOIN nato_plans p ON p.id=t.plan_id
            LEFT JOIN nato_tenants par ON par.id=t.parent_tenant_id
            WHERE t.type='affiliate' AND t.is_rental=0 ORDER BY t.name
        ")->getResultArray();
        return [
            'title' => 'Affiliates',
            'cols'  => ['Affiliate','Email','Status','Plan','Parent School','Expires','Students'],
            'rows'  => array_map(fn($r) => [$r['name'],$r['email'],ucfirst($r['status']),$r['plan_name']??'—',$r['parent_name']??'—',$r['expires_at']?date('d M Y',strtotime($r['expires_at'])):'—',$r['students']], $rows),
        ];
    }

    private function reportExpiry(): array
    {
        $days = (int)($this->request->getGet('days') ?: 30);
        $rows = $this->db->query("
            SELECT t.name, t.email, t.type, p.name AS plan_name,
                   s.expires_at, s.billing_cycle, s.status AS sub_status,
                   DATEDIFF(s.expires_at, NOW()) AS days_left
            FROM nato_subscriptions s
            JOIN nato_tenants t ON t.id=s.tenant_id
            LEFT JOIN nato_plans p ON p.id=s.plan_id
            WHERE s.expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL {$days} DAY)
              AND s.status='active'
            ORDER BY s.expires_at ASC
        ")->getResultArray();
        return [
            'title' => 'Expiring Within ' . $days . ' Days',
            'cols'  => ['Org','Email','Type','Plan','Cycle','Expires','Days Left'],
            'rows'  => array_map(fn($r) => [$r['name'],$r['email'],ucfirst($r['type']),$r['plan_name']??'—',ucfirst($r['billing_cycle']),date('d M Y',strtotime($r['expires_at'])),$r['days_left']], $rows),
            'filter_days' => $days,
        ];
    }

    private function reportRenewals(): array
    {
        $rows = $this->db->query("
            SELECT t.name, t.email, t.type, p.name AS plan_name,
                   s.expires_at, s.billing_cycle, s.amount_paid
            FROM nato_subscriptions s
            JOIN nato_tenants t ON t.id=s.tenant_id
            LEFT JOIN nato_plans p ON p.id=s.plan_id
            WHERE s.status='active' AND s.expires_at IS NOT NULL
            ORDER BY s.expires_at ASC LIMIT 100
        ")->getResultArray();
        return [
            'title' => 'Upcoming Renewals',
            'cols'  => ['Org','Email','Type','Plan','Cycle','Expires','Last Amount ($)'],
            'rows'  => array_map(fn($r) => [$r['name'],$r['email'],ucfirst($r['type']),$r['plan_name']??'—',ucfirst($r['billing_cycle']),date('d M Y',strtotime($r['expires_at'])),number_format($r['amount_paid'],2)], $rows),
        ];
    }

    private function reportPlanDist(): array
    {
        $rows = $this->db->query("
            SELECT p.name, p.price_monthly, p.price_yearly,
                   COALESCE(p.audience,'school') AS audience,
                   COUNT(DISTINCT t.id) AS tenants,
                   COUNT(DISTINCT s.id) AS active_subs,
                   SUM(s.amount_paid) AS total_revenue
            FROM nato_plans p
            LEFT JOIN nato_tenants t ON t.plan_id=p.id
            LEFT JOIN nato_subscriptions s ON s.plan_id=p.id AND s.status='active'
            GROUP BY p.id ORDER BY total_revenue DESC
        ")->getResultArray();
        return [
            'title' => 'Plan Distribution',
            'cols'  => ['Plan','Audience','Monthly ($)','Tenants','Active Subs','Revenue ($)'],
            'rows'  => array_map(fn($r) => [$r['name'],ucfirst($r['audience']),$r['price_monthly'],$r['tenants'],$r['active_subs'],number_format($r['total_revenue']??0,2)], $rows),
        ];
    }

    private function reportUsage(): array
    {
        $rows = $this->db->query("
            SELECT t.name, t.type, p.name AS plan_name,
                   p.max_students, p.max_teachers, p.max_classes,
                   (SELECT COUNT(*) FROM nato_students WHERE tenant_id=t.id AND status='active') AS cur_students,
                   (SELECT COUNT(*) FROM nato_users WHERE tenant_id=t.id AND role IN('teacher','asst_teacher') AND status='active') AS cur_teachers,
                   (SELECT COUNT(*) FROM nato_classes WHERE tenant_id=t.id AND status='active') AS cur_classes
            FROM nato_tenants t LEFT JOIN nato_plans p ON p.id=t.plan_id
            WHERE t.type IN('school','affiliate') AND t.is_rental=0
            ORDER BY t.name
        ")->getResultArray();

        $formatted = [];
        foreach ($rows as $r) {
            $stuPct = ($r['max_students']&&$r['max_students']>0) ? round($r['cur_students']/$r['max_students']*100).'%' : '∞';
            $tchPct = ($r['max_teachers']&&$r['max_teachers']>0) ? round($r['cur_teachers']/$r['max_teachers']*100).'%' : '∞';
            $clsPct = ($r['max_classes'] &&$r['max_classes']>0)  ? round($r['cur_classes'] /$r['max_classes'] *100).'%' : '∞';
            $formatted[] = [
                $r['name'], ucfirst($r['type']), $r['plan_name']??'—',
                $r['cur_students'].' / '.($r['max_students']??'∞'),
                $r['cur_teachers'].' / '.($r['max_teachers']??'∞'),
                $r['cur_classes'].' / '.($r['max_classes']??'∞'),
                $stuPct, $tchPct, $clsPct,
            ];
        }
        return [
            'title' => 'Tenant Usage',
            'cols'  => ['Org','Type','Plan','Students (cur/max)','Teachers (cur/max)','Classes (cur/max)','Stu %','Tch %','Cls %'],
            'rows'  => $formatted,
        ];
    }

    private function exportCsv(string $name, array $cols, array $rows): \CodeIgniter\HTTP\Response
    {
        $response = $this->response;
        $response->setHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->setHeader('Content-Disposition', "attachment; filename=natopera_{$name}_".date('Ymd').'.csv');

        ob_start();
        $f = fopen('php://output', 'w');
        fputcsv($f, $cols);
        foreach ($rows as $row) fputcsv($f, $row);
        fclose($f);
        $csv = ob_get_clean();

        return $response->setBody($csv);
    }

    private function exportExcel(string $name, array $cols, array $rows): \CodeIgniter\HTTP\Response
    {
        $html = '<table border="1">';
        $html .= '<tr>' . implode('', array_map(fn($c) => '<th>'.htmlspecialchars($c).'</th>', $cols)) . '</tr>';
        foreach ($rows as $row) {
            $html .= '<tr>' . implode('', array_map(fn($v) => '<td>'.htmlspecialchars($v).'</td>', $row)) . '</tr>';
        }
        $html .= '</table>';

        $response = $this->response;
        $response->setHeader('Content-Type', 'application/vnd.ms-excel');
        $response->setHeader('Content-Disposition', "attachment; filename=natopera_{$name}_".date('Ymd').'.xls');
        return $response->setBody($html);
    }

    private function exportPdf(string $name, array $cols, array $rows, string $title): \CodeIgniter\HTTP\Response
    {
        $html = view('admin/super_reports/pdf', [
            'title' => $title,
            'cols'  => $cols,
            'rows'  => $rows,
        ]);

        $response = $this->response;
        $response->setHeader('Content-Type', 'text/html; charset=UTF-8');
        return $response->setBody($html);
    }
}
