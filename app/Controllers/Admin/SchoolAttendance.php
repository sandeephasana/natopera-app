<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NatoAttendanceModel;
use App\Models\ClassModel;

class SchoolAttendance extends BaseController
{
    private NatoAttendanceModel $attModel;
    private ClassModel          $classModel;
    private int                 $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->attModel   = new NatoAttendanceModel();
        $this->classModel = new ClassModel();
        $this->tenantId   = (int) session()->get('tenant_id');
    }

    // ── Class list overview ───────────────────────────────────────────────

    public function index(): string
    {
        // V5.9.101 (S1) — strict YYYY-MM-DD; anything else shows today, as before.
        $date = NatoAttendanceModel::validDate($this->request->getGet('date')) ?? date('Y-m-d');
        $dow = strtolower(date('D', strtotime($date)));   // mon, tue, …

        // Canonical "operational classes on this date" (BusinessRules): active,
        // not archived, within term dates, teacher assigned, active semester &
        // location, scheduled on the selected weekday — identical to the rule the
        // dashboard and calendar use, so attendance can never show a stale class.
        // V5.9.100 — heldOnDate: cancelled / missed / moved sessions are left out,
        // makeup sessions moved onto this date are listed.
        $rules   = new \App\Services\BusinessRules();
        $classes = $rules->heldOnDate($this->tenantId, $date);
        // V5.9.601 — whole teaching team (lead + co-teachers + assistants, substitute
        // for this date) and who recorded the session, for the redesigned day page.
        $teams = (new \App\Services\ClassTeamService())->forDate($this->tenantId, $classes, $date);
        foreach ($classes as &$c) {
            $c['marked']  = $this->attModel->getDateStats((int) $c['id'], $date);
            $c['team']    = $teams[(int) $c['id']] ?? [];
            $c['markers'] = $c['marked']['marked'] > 0 ? $this->attModel->markersFor((int) $c['id'], $this->tenantId, $date) : [];
        }
        unset($c);

        return view('admin/attendance/index', [
            'title'   => 'Attendance',
            'classes' => $classes,
            'date'    => $date,
            'dow'     => $dow,
            'week'    => $this->weekStrip($rules, $date),
            // E013.4 §3 — Saved Views. Attendance is date-scoped, so a view here
            // bookmarks a specific day ("Recital day"), which is what the module's
            // one filter can express.
            'ptViewModule' => 'attendance',
            'ptViews'      => (new \App\Services\SavedViewService($this->tenantId, (int) session()->get('user_id')))
                                  ->forModule('attendance'),
            'ptFilters'    => ['date' => $date],
        ]);
    }

    // ── V5.8.400 — marking compliance: class-wise + teacher-wise ─────────

    /**
     * Which sessions were due so far this semester, which of them have
     * attendance, per class and per teacher. Read-only; follows the shared
     * dashboard semester selection.
     */
    public function summary(): string
    {
        $semService = new \App\Services\SemesterService();
        $semesterId = $semService->resolveSelectedId($this->tenantId, $this->request->getGet('semester_id'));
        $view       = in_array($this->request->getGet('view'), ['teacher', 'marker'], true) ? $this->request->getGet('view') : 'class';

        return view('admin/attendance/summary', [
            'title'              => 'Attendance Summary',
            'report'             => (new \App\Services\AttendanceComplianceService())->build($this->tenantId, $semesterId),
            'semesters'          => $semService->selectorOptions($this->tenantId),
            'selectedSemesterId' => $semesterId,
            'view'               => $view,
        ]);
    }

    // ── AJAX roster for the Manage-Attendance modal ───────────────────────

    public function roster(int $classId): string
    {
        $class = $this->classModel->getDetail($classId, $this->tenantId);
        if (!$class) return '<div style="padding:34px;text-align:center;color:#b91c1c;font-weight:600;">Class not found.</div>';

        // V5.9.101 (S1) — no date means today; a malformed date is refused.
        $raw  = $this->request->getGet('date');
        $date = ($raw === null || $raw === '') ? date('Y-m-d') : NatoAttendanceModel::validDate($raw);
        if ($date === null) return '<div style="padding:34px;text-align:center;color:#b91c1c;font-weight:600;">Invalid date.</div>';

        return view('admin/attendance/_roster', [
            'class'  => $class,
            'team'   => (new \App\Services\ClassTeamService())->forDate($this->tenantId, [$class], $date)[(int) $class['id']] ?? [],   // V5.9.601
            'roster'  => $this->attModel->getClassRoster($classId, $this->tenantId, $date),
            'markers' => $this->attModel->markersFor($classId, $this->tenantId, $date),   // V5.8.500
            'date'    => $date,
        ]);
    }

    /**
     * V5.9.601 — Mon–Sun week around $date: classes held and classes with
     * attendance per day (same heldOnDate rule as the list itself).
     *
     * @return list<array{date:string, held:int, marked:int}>
     */
    private function weekStrip(\App\Services\BusinessRules $rules, string $date): array
    {
        $mon  = date('Y-m-d', strtotime($date . ' -' . ((int) date('N', strtotime($date)) - 1) . ' days'));
        $sun  = date('Y-m-d', strtotime($mon . ' +6 days'));
        $seen = [];
        foreach (\Config\Database::connect()->table('nato_attendance')->select('class_id, attended_date')->distinct()
                    ->where('tenant_id', $this->tenantId)->where('attended_date >=', $mon)->where('attended_date <=', $sun)
                    ->get()->getResultArray() as $r) {
            $seen[$r['attended_date']][(int) $r['class_id']] = true;
        }
        $out = [];
        for ($i = 0; $i < 7; $i++) {
            $d   = date("Y-m-d", strtotime($mon . " +" . $i . " days"));
            $ids = array_map(static fn ($c) => (int) $c["id"], $rules->heldOnDate($this->tenantId, $d));
            $out[] = ["date" => $d, "held" => count($ids),
                      "marked" => count(array_filter($ids, static fn ($id) => isset($seen[$d][$id])))];
        }
        return $out;
    }

    // ── Legacy per-class page → redirect into the modal flow ──────────────

    public function forClass(int $classId): \CodeIgniter\HTTP\RedirectResponse
    {
        $date = NatoAttendanceModel::validDate($this->request->getGet('date')) ?? date('Y-m-d');   // V5.9.101
        return redirect()->to(base_url('admin/school-attendance?date=' . $date . '&open=' . $classId));
    }

    // ── Save bulk attendance (AJAX) ───────────────────────────────────────

    public function save()
    {
        $classId = (int) $this->request->getPost('class_id');
        $date    = NatoAttendanceModel::validDate($this->request->getPost('date'));   // V5.9.101 (S1): null if malformed
        $ajax    = $this->request->isAJAX();

        $class = $this->classModel->getDetail($classId, $this->tenantId);
        if (!$class || !$date) {
            $msg = !$class ? 'Invalid request.' : 'Invalid date — use YYYY-MM-DD.';
            return $ajax ? $this->response->setJSON(['ok' => false, 'msg' => $msg])
                         : redirect()->back()->with('error', $msg);
        }

        $statuses = $this->request->getPost('status') ?? [];
        $notes    = $this->request->getPost('note')   ?? [];
        // V5.9.101 (S3) — any posted enrollment_id is ignored: bulkMark() derives it
        // from the class's verified active enrollment.

        $records = [];
        foreach ((array) $statuses as $studentId => $status) {
            $records[] = [
                'student_id' => (int) $studentId,
                'status'     => $status,
                'note'       => $notes[$studentId] ?? null,
            ];
        }

        // V5.9.101 (S2) — students without an active enrollment in THIS class of
        // THIS tenant are skipped inside bulkMark(), never written.
        // V5.9.102 (T1) — bulkMark() is one transaction: on any error nothing is saved.
        try {
            $result = $this->attModel->bulkMark($this->tenantId, $classId, $date, $records);
        } catch (\Throwable $e) {
            log_message('error', '[Attendance] admin save failed for class #' . $classId . ' on ' . $date . ': ' . $e->getMessage());
            $msg = 'Attendance could not be saved — nothing was changed. Please try again.';
            return $ajax ? $this->response->setJSON(['ok' => false, 'msg' => $msg])
                         : redirect()->back()->with('error', $msg);
        }

        \App\Models\AuditModel::record('attendance_changed', [
            'entity_type' => 'attendance',
            'entity_id'   => $classId,
            'description' => $result['saved'] . ' record(s) saved for class #' . $classId . ' on ' . $date,
        ]);

        // Notify only students marked absent / late (the actionable cases).
        // V5.9.101 (B5) — and only when that status is new for this session
        // (record created or status changed): re-saving an unchanged roster, or
        // editing just a note, sends nothing.
        $notifier = new \App\Libraries\Notifier();
        $when     = date('d M Y', strtotime($date));
        foreach ($result['changed'] as $r) {
            if (!in_array($r['status'], ['absent', 'late'], true)) {
                continue;
            }
            $isAbsent = $r['status'] === 'absent';
            $notifier->notifyStudent($this->tenantId, $r['student_id'], [
                'type'  => 'attendance',
                'icon'  => $isAbsent ? 'ri-close-circle-line' : 'ri-time-line',
                'title' => $isAbsent ? 'Marked absent' : 'Marked late',
                'body'  => 'You were marked ' . $r['status'] . ' for ' . $class['name'] . ' on ' . $when . '.'
                         . (!empty($r['note']) ? ' Note: ' . $r['note'] : ''),
                'link'  => 'student/attendance',
            ]);
        }

        $msg = 'Attendance saved for ' . $when . '.'
             . ($result['skipped'] ? ' ' . count($result['skipped']) . ' student(s) skipped — not enrolled in this class.' : '');
        if ($ajax) {
            return $this->response->setJSON([
                'ok'    => true,
                'msg'   => $msg,
                'stats' => $this->attModel->getDateStats($classId, $date),
            ]);
        }
        return redirect()->to(base_url('admin/school-attendance?date=' . $date))
            ->with('success', $msg);
    }

    // ── Delete single record ─────────────────────────────────────────────

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->attModel->deleteRecord($id, $this->tenantId);
        return redirect()->back()->with('success', 'Record deleted.');
    }
}
