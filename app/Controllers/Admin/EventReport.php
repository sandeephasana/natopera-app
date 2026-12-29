<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\EventReportService;

/**
 * Event Report — everything about ONE event on one page, downloadable.
 *
 *   GET admin/school-events/report/{id}                  the report
 *   GET admin/school-events/report/{id}/export/{format}  xlsx (one sheet per section) · pdf · print
 *
 * Opened from the event list (Report on each card) and from the event page. Read-only;
 * the event must belong to the session tenant.
 */
class EventReport extends BaseController
{
    private const ROLES = ['school_admin', 'affiliate_admin', 'staff', 'super_admin'];

    public const SECTIONS = [
        'students'  => 'Students & Costumes',
        'team'      => 'Team & Organisers',
        'checklist' => 'Checklist',
        'budget'    => 'Budget',
    ];

    private int $tenantId;
    private EventReportService $svc;

    public function __construct()
    {
        if (!in_array((string) session()->get('user_role'), self::ROLES, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
        if ($this->tenantId <= 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc = new EventReportService($this->tenantId);
    }

    public function index(int $id): string
    {
        $r = $this->load($id);
        return view('admin/school_events/report', [
            'title' => 'Event Report — ' . $r['event']['name'],
            'r' => $r, 'cols' => $this->cols($r), 'sections' => self::SECTIONS,
        ]);
    }

    public function export(int $id, string $format)
    {
        $format = strtolower($format);
        if (!in_array($format, ['xlsx', 'pdf', 'print'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $r    = $this->load($id);
        $cols = $this->cols($r);
        $ev   = $r['event'];
        $sm   = $r['summary'];
        $fname = 'event-report-' . (trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($ev['name'])), '-') ?: 'event') . '-' . date('Ymd');

        if ($format === 'xlsx') {
            $meta  = ['School' => $this->schoolName(), 'Generated' => date('m/d/Y g:i A T')];
            $money = static fn ($v) => '$' . number_format((float) $v, 2);
            $text  = static fn ($l) => ['label' => $l, 'type' => 'text'];
            $sheets = [[
                'name' => 'Event', 'title' => $ev['name'], 'meta' => $meta,
                'headers' => [$text('Detail'), $text('Value')],
                'rows' => array_merge([
                    ['Event', $ev['name']], ['Type', $ev['type']], ['Status', $ev['status']], ['Date', $ev['date']],
                    ['Time', $ev['time']], ['Venue', $ev['venue']],
                    ['Students', $sm['students'] . ' (' . $sm['confirmed'] . ' confirmed)'],
                    ['Costumes / resources', $sm['items'] . ' (' . $sm['buy'] . ' buy, ' . $sm['rent'] . ' rent)'],
                    ['Costume amount', $money($sm['res_amount'])], ['Costume amount paid', $money($sm['res_paid'])],
                    ['Rentals not returned', $sm['not_returned']],
                ], $r['has_split'] ? [
                    ['Event fees (split)', $money($sm['fee_total'])], ['Event fees paid', $money($sm['fee_paid'])],
                    ['Event fees due', $money($sm['fee_due']) . ' (' . $sm['fee_unpaid'] . ' students)'],
                ] : [], [
                    ['Team / organisers', $sm['team']], ['Checklist', $sm['tasks_done'] . ' of ' . $sm['tasks'] . ' done'],
                    ['Budget estimated', $money($sm['estimated'])], ['Budget actual', $money($sm['actual'])],
                    ['School paid vendors', $money($sm['school_paid'])], ['School still owes', $money($sm['school_outstanding'])],
                    ['Description', $ev['description']],
                ]),
            ]];
            foreach (self::SECTIONS as $k => $label) {
                $keys = array_keys($cols[$k]);
                $sheets[] = [
                    'name' => $label, 'title' => $ev['name'] . ' — ' . $label, 'meta' => $meta,
                    'headers' => array_map(static fn ($c) => ['label' => $c[0], 'type' => $c[1]], array_values($cols[$k])),
                    'rows' => array_map(static fn ($row) => array_map(static fn ($c) => $row[$c] ?? '', $keys), $r[$k]),
                ];
            }
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fname . '.xlsx"')
                ->setHeader('Cache-Control', 'no-store')
                ->setBody(\App\Libraries\XlsxWriter::buildWorkbook($sheets));
        }

        // pdf / print → print-optimised page (browser "Save as PDF"), same convention as the other reports.
        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('admin/school_events/report_print', [
            'r' => $r, 'cols' => $cols, 'sections' => self::SECTIONS, 'school' => $this->schoolName(),
            'pdf' => $format === 'pdf',
        ]));
    }

    private function load(int $id): array
    {
        $r = $this->svc->build($id);
        if ($r === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $r;
    }

    private function cols(array $r): array
    {
        $out = [];
        foreach (array_keys(self::SECTIONS) as $k) {
            $out[$k] = EventReportService::columns($k, $r['has_split']);
        }
        return $out;
    }

    private function schoolName(): string
    {
        $n = (string) session()->get('tenant_name');
        if ($n !== '') return $n;
        $row = \Config\Database::connect()->table('nato_tenants')->select('name')->where('id', $this->tenantId)->get()->getRowArray();
        return (string) ($row['name'] ?? 'School');
    }
}
