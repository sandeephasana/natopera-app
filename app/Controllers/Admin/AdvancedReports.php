<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ReportModel;

/**
 * Advanced Reports — unified filter bar (academic year, location, semester,
 * class, teacher, student, event) across 6 report categories, each exportable
 * to Excel / CSV / PDF.
 */
class AdvancedReports extends BaseController
{
    private ReportModel $model;
    private int $tenantId;

    private const TABS = [
        'students'       => 'Student Reports',
        'attendance'     => 'Attendance Reports',
        'payments'       => 'Payment Reports',
        'products'       => 'School Resource Reports',
        'events'         => 'Event Reports',
        'rangapravesham' => 'Rangapravesham Reports',
    ];

    public function __construct()
    {
        if (!in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin', 'staff', 'super_admin'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model    = new ReportModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $tab = $this->request->getGet('tab');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'students';
        $f   = $this->filters();

        return view('admin/reports/advanced', [
            'title'   => 'Advanced Reports',
            'tabs'    => self::TABS,
            'tab'     => $tab,
            'filters' => $f,
            'options' => $this->model->filterOptions($this->tenantId),
            'report'  => $this->model->build($tab, $this->tenantId, $f),
        ]);
    }

    public function export(string $format): \CodeIgniter\HTTP\ResponseInterface
    {
        $tab = $this->request->getGet('tab');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'students';
        $report = $this->model->build($tab, $this->tenantId, $this->filters());
        $title  = self::TABS[$tab];
        $fname  = strtolower(str_replace(' ', '-', $title)) . '-' . date('Ymd');

        if ($format === 'csv') {
            $out = fopen('php://temp', 'r+');
            fputcsv($out, $report['columns']);
            foreach ($report['rows'] as $r) fputcsv($out, $r);
            rewind($out);
            $csv = stream_get_contents($out);
            fclose($out);
            return $this->response->setHeader('Content-Type', 'text/csv')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fname . '.csv"')->setBody($csv);
        }

        $html = view('admin/reports/_export', ['title' => $title, 'report' => $report, 'pdf' => $format === 'pdf']);

        if ($format === 'excel') {
            return $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fname . '.xls"')->setBody($html);
        }
        // pdf → print-friendly HTML (browser save-as-PDF)
        return $this->response->setBody($html);
    }

    private function filters(): array
    {
        $g = fn ($k) => $this->request->getGet($k) ?: '';

        // V3.2.000 — this page's semester filter now comes from the SHARED
        // resolver, so it defaults to the Priority Semester and stays in step
        // with the Dashboard / Invoices / Payments via one session key. The
        // page's own ?semester_id= still wins when supplied; ReportModel's
        // existing $f['semester_id'] handling is unchanged.
        $semesterId = (new \App\Services\SemesterService())
            ->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));

        return [
            'year'        => $g('year'),
            'location_id' => $g('location_id'),
            'semester_id' => $semesterId ? (string) $semesterId : '',
            'class_id'    => $g('class_id'),
            'teacher_id'  => $g('teacher_id'),
            'student_id'  => $g('student_id'),
            'event_id'    => $g('event_id'),
            'from'        => $g('from'),
            'to'          => $g('to'),
            'group'       => $g('group'),
        ];
    }
}
