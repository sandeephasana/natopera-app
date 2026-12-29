<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ConsolidatedReportService;

/**
 * School Consolidated Report — student, parent, enrollment, financial and attendance data in one
 * filterable, server-side table with Copy / Excel (.xlsx) / CSV / PDF / Print exports.
 *
 *   GET admin/reports/consolidated               page
 *   GET admin/reports/consolidated/options       dependent dropdowns (active semesters + classes for the chosen locations/semesters)
 *   GET admin/reports/consolidated/data          DataTables server-side JSON (+ summary for the same dataset)
 *   GET admin/reports/consolidated/export/{fmt}  csv | xlsx | pdf | print | copy
 *
 * Read-only. Every query is bound to the session tenant (ConsolidatedReportService); filter ids that do
 * not belong to the school yield no rows. Routes sit in the 'admin' group (adminAuth + subscription +
 * archived-tenant + feature gates); exports are GET requests that change nothing, like the existing
 * Advanced Reports exports.
 */
class ConsolidatedReport extends BaseController
{
    private const ROLES = ['school_admin', 'affiliate_admin', 'staff'];

    private int $tenantId;
    private ConsolidatedReportService $svc;

    public function __construct()
    {
        if (!in_array((string) session()->get('user_role'), self::ROLES, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
        if ($this->tenantId <= 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new ConsolidatedReportService($this->tenantId);
    }

    public function index(): string
    {
        return view('admin/reports/consolidated', [
            'title'      => 'School Consolidated Report',
            'options'    => $this->svc->options(),
            'statuses'   => ConsolidatedReportService::STATUSES,
            'views'      => ConsolidatedReportService::VIEWS,
            'colsByView' => ['student' => ConsolidatedReportService::columns('student'), 'class' => ConsolidatedReportService::columns('class')],
            'pageSizes'  => ConsolidatedReportService::PAGE_SIZES,
            'school'     => $this->schoolName(),
        ]);
    }

    public function options(): \CodeIgniter\HTTP\ResponseInterface
    {
        $f = $this->svc->normaliseFilters($this->request->getGet());
        $o = $this->svc->options($f['location_ids'], $f['semester_ids']);
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setJSON(['semesters' => $o['semesters'], 'classes' => $o['classes'], 'invalid' => $f['invalid']]);
    }

    public function data(): \CodeIgniter\HTTP\ResponseInterface
    {
        $g  = $this->request->getGet();
        $f  = $this->svc->normaliseFilters($g);
        $cols = array_keys(ConsolidatedReportService::columns($f['view']));
        $search = (string) ($g['search']['value'] ?? '');
        $orderIdx = (int) ($g['order'][0]['column'] ?? -1);
        $orderKey = $cols[$orderIdx] ?? 'full_name';
        $length = (int) ($g['length'] ?? 25);
        if (!in_array($length, ConsolidatedReportService::PAGE_SIZES, true)) $length = 25;
        $start = max(0, (int) ($g['start'] ?? 0));

        try {
            $rows = $this->svc->fetch($f, [
                'search' => $search, 'order_key' => $orderKey, 'order_dir' => $g['order'][0]['dir'] ?? 'asc',
                'start' => $start, 'length' => $length,
            ], 500);
            $summary = $this->svc->summary($f, $search);
            $total   = $search !== '' ? $this->svc->total($f) : $summary['rows'];
        } catch (\Throwable $e) {
            log_message('error', 'ConsolidatedReport::data failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'The report could not be generated. Please try again.']);
        }

        $data = [];
        foreach ($rows as $i => $r) {
            $data[] = ConsolidatedReportService::format($r, $f['view'], $start + $i + 1);
        }
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
            'draw'            => (int) ($g['draw'] ?? 0),
            'recordsTotal'    => $total,
            'recordsFiltered' => $summary['rows'],
            'data'            => $data,
            'summary'         => $summary,
            'warning'         => $f['invalid'] ? 'One or more filters do not belong to this school, so no rows are shown.' : null,
        ]);
    }

    public function export(string $format)
    {
        $format = strtolower($format);
        if (!in_array($format, ['csv', 'xlsx', 'pdf', 'print', 'copy'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $g    = $this->request->getGet();
        $f    = $this->svc->normaliseFilters($g);
        $all  = ConsolidatedReportService::columns($f['view']);

        // Visible columns from the client (column-visibility state); whitelisted. Default: all.
        $want = array_values(array_filter(explode(',', (string) ($g['cols'] ?? '')), static fn ($k) => isset($all[$k])));
        $keys = $want ?: array_keys($all);
        if (!in_array('sn', $keys, true)) array_unshift($keys, 'sn');

        $orderKey = isset($all[$g['order_key'] ?? '']) ? (string) $g['order_key'] : 'full_name';
        $html     = in_array($format, ['pdf', 'print'], true);
        $cap      = $html ? ConsolidatedReportService::HTML_MAX : ConsolidatedReportService::EXPORT_MAX;
        $page     = ($g['scope'] ?? 'all') === 'page';
        $start    = $page ? max(0, (int) ($g['start'] ?? 0)) : 0;
        $length   = $page ? (int) ($g['length'] ?? 25) : 0;
        if ($page && !in_array($length, ConsolidatedReportService::PAGE_SIZES, true)) $length = 25;

        $rows = $this->svc->fetch($f, [
            'search' => (string) ($g['search'] ?? ''), 'order_key' => $orderKey, 'order_dir' => $g['order_dir'] ?? 'asc',
            'start' => $start, 'length' => $length,
        ], $cap + 1);
        $truncated = count($rows) > $cap;
        if ($truncated) $rows = array_slice($rows, 0, $cap);

        $summary = $this->svc->summary($f, (string) ($g['search'] ?? ''));
        $meta = [
            'School'          => $this->schoolName(),
            'Generated'       => date('m/d/Y g:i A T'),
            'Generated by'    => (string) (session()->get('user_name') ?: ''),
        ] + $this->svc->describeFilters($f) + array_filter([
            'Search'          => trim((string) ($g['search'] ?? '')) ?: null,
            'Scope'           => $page ? 'Current page only' : 'All matching records',
            'Records'         => count($rows) . ($truncated ? ' (limit reached — narrow the filters)' : ''),
        ]);

        $fname = 'school-consolidated-report-' . date('Ymd-His');
        $headers = array_map(static fn ($k) => ['key' => $k, 'label' => $all[$k]['label'], 'type' => $all[$k]['type']], $keys);
        $mode = in_array($format, ['xlsx', 'csv'], true) ? 'raw' : 'display';
        $out = [];
        foreach ($rows as $i => $r) {
            $row = ConsolidatedReportService::format($r, $f['view'], $start + $i + 1, $mode);
            $out[] = array_map(static fn ($k) => $row[$k] ?? '', $keys);
        }

        if ($format === 'xlsx') {
            $bin = \App\Libraries\XlsxWriter::build('School Consolidated Report', $meta, $headers, $out);
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fname . '.xlsx"')
                ->setHeader('Cache-Control', 'no-store')->setBody($bin);
        }
        if ($format === 'csv' || $format === 'copy') {
            $sep = $format === 'copy' ? "\t" : ',';
            $fh = fopen('php://temp', 'r+');
            if ($format === 'csv') {
                fwrite($fh, "\xEF\xBB\xBF");                          // UTF-8 BOM so Excel reads names correctly
                fputcsv($fh, ['School Consolidated Report']);
                foreach ($meta as $k => $v) fputcsv($fh, [$k, $v]);
                fputcsv($fh, []);
            }
            fputcsv($fh, array_column($headers, 'label'), $sep);
            foreach ($out as $row) {
                // Neutralise spreadsheet formula injection in user-entered text.
                $row = array_map(static fn ($v) => is_string($v) && $v !== '' && strpbrk($v[0], '=+-@') !== false && !is_numeric($v) ? "'" . $v : $v, $row);
                fputcsv($fh, $row, $sep);
            }
            rewind($fh);
            $body = stream_get_contents($fh);
            fclose($fh);
            return $format === 'copy'
                ? $this->response->setHeader('Content-Type', 'text/plain; charset=UTF-8')->setHeader('Cache-Control', 'no-store')->setBody($body)
                : $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                    ->setHeader('Content-Disposition', 'attachment; filename="' . $fname . '.csv"')
                    ->setHeader('Cache-Control', 'no-store')->setBody($body);
        }

        // pdf / print → print-optimised HTML (the browser's Save as PDF), same convention as Advanced Reports.
        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('admin/reports/consolidated_print', [
            'meta' => $meta, 'headers' => $headers, 'rows' => $out, 'summary' => $summary,
            'pdf'  => $format === 'pdf', 'truncated' => $truncated,
        ]));
    }

    private function schoolName(): string
    {
        $n = (string) session()->get('tenant_name');
        if ($n !== '') return $n;
        $row = \Config\Database::connect()->table('nato_tenants')->select('name')->where('id', $this->tenantId)->get()->getRowArray();
        return (string) ($row['name'] ?? 'School');
    }
}
