<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\PromotionService;
use App\Services\SemesterService;

/**
 * Student Promotion & Batch Transition (V1.4.007).
 *
 * A guided wizard that moves students between semesters/classes without ever
 * destroying history. All heavy lifting lives in PromotionService; this controller
 * is thin: it feeds the wizard, validates via preview, and executes.
 */
class Promotions extends BaseController
{
    private PromotionService $svc;
    private int $tenantId;
    private string $role;

    public function __construct()
    {
        $this->role = (string) session()->get('user_role');
        if (! in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->svc      = new PromotionService();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    /** GET admin/promotions — the wizard. */
    public function index(): string
    {
        $semSvc = new SemesterService();
        $sems   = $semSvc->getForTenant($this->tenantId, ['status' => 'all']);

        // Compact semester + class data the JS wizard drives from.
        $semesters = array_map(static fn ($s) => [
            'id' => (int) $s['id'], 'name' => $s['name'], 'lifecycle' => $s['lifecycle'],
            'location' => $s['location_name'] ?? '', 'year' => $s['academic_year'],
        ], $sems);

        $classes = db_connect()->table('nato_classes c')
            ->select('c.id, c.name, c.semester_id, c.status, c.capacity, c.archived_at,
                      CONCAT(t.first_name," ",t.last_name) AS teacher,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS active_count')
            ->join('nato_users t', 't.id = c.teacher_id', 'left')
            ->where('c.tenant_id', $this->tenantId)
            ->get()->getResultArray();

        $classes = array_map(static fn ($c) => [
            'id' => (int) $c['id'], 'name' => $c['name'], 'semester_id' => (int) $c['semester_id'],
            'status' => $c['status'], 'archived' => $c['archived_at'] !== null,
            'capacity' => (int) $c['capacity'], 'teacher' => $c['teacher'],
            'active_count' => (int) $c['active_count'],
        ], $classes);

        return view('admin/promotions/wizard', [
            'title'       => 'Student Promotion',
            'semesters'   => $semesters,
            'classes'     => $classes,
            'canOverride' => in_array($this->role, ['school_admin', 'affiliate_admin'], true),
        ]);
    }

    /** GET admin/promotions/students?class_id= — eligible (active) students, AJAX. */
    public function students(): \CodeIgniter\HTTP\ResponseInterface
    {
        $classId = (int) $this->request->getGet('class_id');
        return $this->response->setJSON([
            'students' => $classId ? $this->svc->eligibleStudents($this->tenantId, $classId) : [],
        ]);
    }

    /** POST admin/promotions/preview — dry-run validation, AJAX. */
    public function preview(): \CodeIgniter\HTTP\ResponseInterface
    {
        $p = $this->payload();
        return $this->response->setJSON(
            $this->svc->preview($this->tenantId, $p['student_ids'], $p['action'], $p['target'])
        );
    }

    /** POST admin/promotions/execute — perform the promotion, AJAX summary. */
    public function execute(): \CodeIgniter\HTTP\ResponseInterface
    {
        $p        = $this->payload();
        $override = $p['override'] && in_array($this->role, ['school_admin', 'affiliate_admin'], true);

        $result = $this->svc->execute(
            $this->tenantId, $p['student_ids'], $p['action'], $p['target'],
            (int) session()->get('user_id'),
            trim((string) session()->get('user_name')) ?: 'Admin',
            $override
        );

        return $this->response->setJSON($result);
    }

    /** GET admin/promotions/history — promotion history + reports. */
    public function history(): string
    {
        $filters = [
            'action'      => $this->request->getGet('action') ?: '',
            'from'        => $this->request->getGet('from') ?: '',
            'to'          => $this->request->getGet('to') ?: '',
            'semester_id' => (int) ($this->request->getGet('semester_id') ?: 0),
        ];

        return view('admin/promotions/history', [
            'title'   => 'Promotion History',
            'rows'    => $this->svc->report($this->tenantId, $filters),
            'counts'  => $this->svc->reportCounts($this->tenantId),
            'filters' => $filters,
            'semesters' => (new SemesterService())->getForTenant($this->tenantId, ['status' => 'all']),
        ]);
    }

    /** Normalise the JSON/POST body used by preview + execute. */
    private function payload(): array
    {
        $body   = $this->request->getJSON(true) ?: $this->request->getPost();
        $target = [
            'source_class_id'    => (int) ($body['source_class_id'] ?? 0),
            'target_semester_id' => (int) ($body['target_semester_id'] ?? 0),
            'target_class_id'    => (int) ($body['target_class_id'] ?? 0),
            'notes'              => trim((string) ($body['notes'] ?? '')) ?: null,
        ];
        return [
            'action'      => (string) ($body['action'] ?? 'promote'),
            'student_ids' => array_map('intval', (array) ($body['student_ids'] ?? [])),
            'target'      => $target,
            'override'    => ! empty($body['override']),
        ];
    }
}
