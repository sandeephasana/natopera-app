<?php

namespace App\Services;

use App\Libraries\PlanLimitService;
use App\Models\AuditModel;
use App\Models\PerformanceModel;
use App\Models\ReportModel;

/**
 * BulkReportService — E013.5 §2.
 *
 * Owns two things and nothing else: WHICH report a user may generate, and how a
 * report becomes a file. The report DATA always comes from the existing engine:
 *
 *   attendance / performance / payments / events → ReportModel::build(), the
 *       same call Advanced Reports' tabs make, on the same filter contract.
 *   report_cards → PerformanceModel::cards(), the batched sibling of the card()
 *       that already renders one student's report card.
 *
 * render() is the single definition of "report array → downloadable file", and
 * Admin\AdvancedReports::export() delegates to it too, so CSV/Excel/PDF behave
 * identically wherever a report is exported from.
 */
class BulkReportService
{
    /**
     * report_key => [label, ReportModel key or null, feature flag or null, roles].
     *
     * A null engine key means the report is not a ReportModel table (report
     * cards are per-student documents, not rows).
     */
    public const REPORTS = [
        'report_cards' => ['Student Report Cards', null,          'performance', ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'attendance'   => ['Attendance Reports',   'attendance',  null,          ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'performance'  => ['Performance Reports',  'performance', 'performance', ['school_admin', 'affiliate_admin', 'staff', 'teacher']],
        'payments'     => ['Fee Reports',          'payments',    null,          ['school_admin', 'affiliate_admin', 'staff']],
        'events'       => ['Event Reports',        'events',      'events',      ['school_admin', 'affiliate_admin', 'staff']],
    ];

    public const FORMATS = ['pdf' => 'PDF', 'excel' => 'Excel', 'csv' => 'CSV'];

    /**
     * Report cards are whole-record disclosures rather than summary rows, and
     * each one is a page. Mirrors the 500-record ceiling the bulk framework and
     * batch communication already use.
     */
    public const MAX_CARDS = 500;

    private \CodeIgniter\Database\BaseConnection $db;
    private int    $tenantId;
    private int    $userId;
    private string $role;
    private PlanLimitService $plans;

    public function __construct(int $tenantId, int $userId, string $role)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->userId   = $userId;
        $this->role     = $role;
        $this->plans    = new PlanLimitService();
    }

    public function can(string $key): bool
    {
        if (!isset(self::REPORTS[$key])) {
            return false;
        }
        [, , $flag, $roles] = self::REPORTS[$key];
        if (!in_array($this->role, $roles, true)) {
            return false;
        }
        // The Reports module gates the lot; a per-report flag gates the rest.
        if (!$this->plans->featureEnabled($this->tenantId, 'reports')) {
            return false;
        }
        return $flag === null || $this->plans->featureEnabled($this->tenantId, $flag);
    }

    /** Reports this user may actually generate — drives the UI. */
    public function available(): array
    {
        $out = [];
        foreach (self::REPORTS as $k => [$label, $engineKey, $flag, $roles]) {
            if ($this->can($k)) {
                $out[$k] = ['label' => $label, 'formats' => self::FORMATS];
            }
        }
        return $out;
    }

    /**
     * Build a report's data.
     *
     * @return array{ok:bool, error:?string, kind:string, title:string,
     *               report:?array, cards:?array, count:int}
     */
    public function build(string $key, array $filters = [], array $ids = []): array
    {
        if (!$this->can($key)) {
            return $this->fail('That report is not available to you.');
        }
        [$label, $engineKey] = self::REPORTS[$key];

        if ($key === 'report_cards') {
            $ids = $this->scopeStudents($ids, $filters);
            if (!$ids) {
                return $this->fail('No students matched — select some students, or widen the filters.');
            }
            if (count($ids) > self::MAX_CARDS) {
                return $this->fail('That would generate ' . count($ids) . ' report cards (limit '
                    . self::MAX_CARDS . '). Narrow the selection.');
            }
            // Tenant id passed through: a report card is a full disclosure of a
            // child's record, so the model drops anything outside this tenant
            // rather than trusting the ids it was handed.
            $cards = (new PerformanceModel())->cards($ids, $this->tenantId);
            return ['ok' => true, 'error' => null, 'kind' => 'cards', 'title' => $label,
                    'report' => null, 'cards' => $cards, 'count' => count($cards)];
        }

        $report = (new ReportModel())->build($engineKey, $this->tenantId, $this->normalise($filters));
        return ['ok' => true, 'error' => null, 'kind' => 'table', 'title' => $label,
                'report' => $report, 'cards' => null, 'count' => count($report['rows'] ?? [])];
    }

    /**
     * Turn a built report into a downloadable file.
     *
     * The single definition of the three formats — Advanced Reports exports
     * through here too.
     *
     * @return array{content_type:?string, filename:string, body:string}
     */
    public function render(array $built, string $format): array
    {
        $format = array_key_exists($format, self::FORMATS) ? $format : 'pdf';
        $fname  = strtolower(str_replace(' ', '-', $built['title'])) . '-' . date('Ymd');

        if ($built['kind'] === 'cards') {
            if ($format === 'csv' || $format === 'excel') {
                // A spreadsheet of report cards is a summary row per student —
                // the card itself is a document, and flattening every criterion
                // into a cell would be unreadable.
                $report = $this->cardsAsTable($built['cards']);
                return $this->renderTable($report, $built['title'], $format, $fname);
            }
            $body = view('admin/reports/_report_cards', [
                'title' => $built['title'],
                'cards' => $built['cards'],
                'pdf'   => true,
            ]);
            return ['content_type' => null, 'filename' => $fname . '.html', 'body' => $body];
        }

        return $this->renderTable($built['report'], $built['title'], $format, $fname);
    }

    private function renderTable(array $report, string $title, string $format, string $fname): array
    {
        if ($format === 'csv') {
            $out = fopen('php://temp', 'r+');
            fputcsv($out, $report['columns']);
            foreach ($report['rows'] as $r) {
                fputcsv($out, $r);
            }
            rewind($out);
            $csv = stream_get_contents($out);
            fclose($out);
            return ['content_type' => 'text/csv', 'filename' => $fname . '.csv', 'body' => $csv];
        }

        // Excel and PDF share the same print-friendly HTML the app has always
        // used: .xls is that HTML with a spreadsheet content type, PDF is the
        // browser's own save-as-PDF. No new dependency either way.
        $html = view('admin/reports/_export', [
            'title' => $title, 'report' => $report, 'pdf' => $format === 'pdf',
        ]);

        return $format === 'excel'
            ? ['content_type' => 'application/vnd.ms-excel; charset=UTF-8', 'filename' => $fname . '.xls', 'body' => $html]
            : ['content_type' => null, 'filename' => $fname . '.html', 'body' => $html];
    }

    /** Report cards flattened to one row per student, for CSV/Excel. */
    private function cardsAsTable(array $cards): array
    {
        $rows = [];
        $reviewed = 0;
        foreach ($cards as $c) {
            $s = $c['student'] ?? [];
            $latest = $c['latest'] ?? null;
            if ($latest) {
                $reviewed++;
            }
            $rows[] = [
                trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')),
                $s['uid'] ?? '',
                $latest ? round((float) $latest['overall_pct']) . '%' : '—',
                $c['attendance_pct'] === null ? '—' : $c['attendance_pct'] . '%',
                $c['payment_score'] === null ? '—' : $c['payment_score'] . '%',
                count($c['goals'] ?? []),
                count($c['achievements'] ?? []),
                '$' . number_format((float) ($c['financials']['due'] ?? 0), 2),
                $latest ? date('d M Y', strtotime($latest['created_at'])) : '—',
            ];
        }
        return [
            'summary' => ['Report cards' => count($cards), 'With a review' => $reviewed,
                          'Not yet reviewed' => count($cards) - $reviewed],
            'columns' => ['Student', 'UID', 'Latest Score', 'Attendance', 'On-time Payment',
                          'Goals', 'Achievements', 'Balance Due', 'Last Reviewed'],
            'rows'    => $rows,
        ];
    }

    /**
     * Which students a bulk report card run covers: an explicit selection when
     * the Student List sent one, otherwise everyone matching the filters.
     *
     * Reuses AdminStudentModel::idsForTenant — the same query the roster and its
     * select-all use — so "generate for the filtered list" always means exactly
     * what the admin can see on screen.
     *
     * @return int[]
     */
    private function scopeStudents(array $ids, array $filters): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids) {
            // Tenant scoping is enforced again in PerformanceModel::cards(); this
            // keeps the count shown to the user honest.
            $rows = $this->db->table('nato_students')->select('id')
                ->whereIn('id', $ids)->where('tenant_id', $this->tenantId)
                ->where('archived_at IS NULL', null, false)
                ->get()->getResultArray();
            return array_map('intval', array_column($rows, 'id'));
        }

        $status = (string) ($filters['status'] ?? 'active');
        return (new \App\Models\AdminStudentModel())->idsForTenant($this->tenantId, [
            'status'   => ($status === '' || $status === 'all') ? null : $status,
            'search'   => $filters['q'] ?? null,
            'archived' => false,
        ], self::MAX_CARDS);
    }

    /** Only the filter keys the Report Engine understands. */
    private function normalise(array $f): array
    {
        $keys = ['year', 'location_id', 'semester_id', 'class_id', 'teacher_id',
                 'student_id', 'event_id', 'from', 'to', 'group'];
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = (string) ($f[$k] ?? '');
        }
        return $out;
    }

    /**
     * Record that a report was generated (§5). The file itself is not stored —
     * it is streamed from the engine on demand, so there is no stale copy and
     * nothing to expire.
     */
    public function record(string $key, string $format, array $filters, int $rowCount): void
    {
        $this->db->table('nato_bulk_report_runs')->insert([
            'tenant_id'  => $this->tenantId,
            'report_key' => $key,
            'format'     => $format,
            'filters'    => json_encode($this->safeFilters($filters)),
            'row_count'  => $rowCount,
            'created_by' => $this->userId ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        AuditModel::record('bulk_report_generated', [
            'tenant_id'   => $this->tenantId,
            'user_id'     => $this->userId ?: null,
            'entity_type' => 'report',
            'description' => (self::REPORTS[$key][0] ?? $key) . ' — ' . strtoupper($format)
                           . ', ' . $rowCount . ' record(s)',
        ]);
    }

    private function safeFilters(array $f): array
    {
        return array_filter(array_intersect_key($f, array_flip([
            'year', 'location_id', 'semester_id', 'class_id', 'teacher_id',
            'student_id', 'event_id', 'from', 'to', 'group', 'status', 'q',
        ])), static fn ($v) => $v !== '' && $v !== null);
    }

    public function history(int $limit = 20): array
    {
        $rows = $this->db->table('nato_bulk_report_runs r')
            ->select('r.*, CONCAT(u.first_name," ",u.last_name) AS actor')
            ->join('nato_users u', 'u.id = r.created_by', 'left')
            ->where('r.tenant_id', $this->tenantId)
            ->orderBy('r.created_at', 'DESC')->limit($limit)
            ->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['label']   = self::REPORTS[$r['report_key']][0] ?? $r['report_key'];
            $r['filters'] = json_decode((string) $r['filters'], true) ?: [];
        }
        return $rows;
    }

    private function fail(string $msg): array
    {
        return ['ok' => false, 'error' => $msg, 'kind' => 'table', 'title' => '',
                'report' => null, 'cards' => null, 'count' => 0];
    }
}
