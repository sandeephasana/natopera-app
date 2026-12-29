<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\SemesterModel;
use App\Models\ClassModel;
use App\Models\EnrollmentModel;
use App\Models\AuditModel;

/**
 * Academic Year management — clone semesters / classes (year rollover) and
 * bulk-promote students between classes.
 *
 *   • Clone Semester  — structure only OR with student enrollments
 *   • Clone Class     — Option to Copy With / With Out Students
 *   • Promote Students — bulk move/copy active students from one class to another
 *
 * Attendance & payments are never copied (they belong to the original term).
 */
class AcademicYear extends BaseController
{
    private SemesterModel $semesters;
    private ClassModel    $classes;
    private int           $tenantId;

    public function __construct()
    {
        $role = session()->get('user_role');
        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->semesters = new SemesterModel();
        $this->classes   = new ClassModel();
        $this->tenantId  = (int) session()->get('tenant_id');
    }

    // ── Clone hub ───────────────────────────────────────────────────────────

    public function index(): string
    {
        // V5.9.606 — preview counts for the student choice (read-only): distinct
        // actively-enrolled students per semester / class, and how many have a
        // parent email on file (the enrollment email goes to the parent).
        $semPeople = [];
        $rows = db_connect()->query(
            "SELECT c.semester_id, COUNT(DISTINCT e.student_id) students,
                    COUNT(DISTINCT CASE WHEN COALESCE(st.parent_email,'') <> '' THEN e.student_id END) emails
               FROM nato_enrollments e
               JOIN nato_classes c  ON c.id = e.class_id
               JOIN nato_students st ON st.id = e.student_id
              WHERE e.tenant_id = ? AND e.status = 'active' AND c.semester_id IS NOT NULL
                AND c.archived_at IS NULL AND st.status = 'active' AND st.archived_at IS NULL
              GROUP BY c.semester_id", [$this->tenantId])->getResultArray();   // V5.9.614: same people the copy enrolls
        foreach ($rows as $r) {
            $semPeople[(int) $r['semester_id']] = ['students' => (int) $r['students'], 'emails' => (int) $r['emails']];
        }
        $classEmails = $classStudents = [];
        $rows = db_connect()->query(
            "SELECT e.class_id, COUNT(DISTINCT e.student_id) students,
                    COUNT(DISTINCT CASE WHEN COALESCE(st.parent_email,'') <> '' THEN e.student_id END) emails
               FROM nato_enrollments e JOIN nato_students st ON st.id = e.student_id
              WHERE e.tenant_id = ? AND e.status = 'active'
                AND st.status = 'active' AND st.archived_at IS NULL
              GROUP BY e.class_id", [$this->tenantId])->getResultArray();   // V5.9.614: same people the copy enrolls
        foreach ($rows as $r) {
            $classEmails[(int) $r['class_id']]   = (int) $r['emails'];
            $classStudents[(int) $r['class_id']] = (int) $r['students'];
        }

        return view('admin/academic/index', [
            'title'     => 'Copy Center',
            'semPeople'   => $semPeople,
            'classEmails' => $classEmails,
            'classStudents' => $classStudents,
            'semesters' => $this->semesters->getForTenant($this->tenantId),
            'classes'   => $this->classes->getForTenant($this->tenantId),
            'source'    => (int) ($this->request->getGet('source') ?? 0),
            'sourceClass' => (int) ($this->request->getGet('class') ?? 0),
            'errors'    => session()->getFlashdata('errors') ?? [],
        ]);
    }

    // ── Clone a whole semester ───────────────────────────────────────────────

    public function cloneSemester(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'source_id' => 'required|integer',
            'name'      => 'required|min_length[2]|max_length[200]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // V5.9.614 — the new term cannot end before it starts (class dates are mapped into it).
        if ($dateErr = Semesters::dateOrderError($this->request->getPost('start_date'), $this->request->getPost('end_date'))) {
            return redirect()->back()->withInput()->with('error', $dateErr);
        }

        $result = $this->semesters->cloneSemester(
            (int) $this->request->getPost('source_id'),
            $this->tenantId,
            [
                'name'          => trim($this->request->getPost('name')),
                'start_date'    => $this->request->getPost('start_date') ?: null,
                'end_date'      => $this->request->getPost('end_date')   ?: null,
                'with_students' => $this->studentsMode() !== 'none',
            ]
        );

        if (!$result) {
            return redirect()->back()->with('error', 'Could not clone the semester. Please try again.');
        }

        // V5.9.606 — optional enrollment email for the copied students.
        $mailed = $this->studentsMode() === 'email' && $result['students'] > 0
            ? $this->emailCopiedStudents('c.semester_id = ?', [(int) $result['semester_id']])
            : 0;

        AuditModel::record('semester_cloned', [
            'entity_type' => 'semester', 'entity_id' => $result['semester_id'],
            'description' => 'Cloned semester → "' . trim($this->request->getPost('name')) . '" ('
                . $result['classes'] . ' classes, ' . $result['students'] . ' students'
                . ($this->studentsMode() === 'email' ? ', enrollment email to ' . $mailed . ' student(s)' : '') . ')',
        ]);

        // UX (V2.0.010): mark the new semester "Setup Pending" and land on its setup
        // page for class-by-class review. No business logic is affected.
        (new \App\Services\SemesterService())->beginSetup($this->tenantId, (int) $result['semester_id']);

        // Clone Review notification (V2.0.011): notify ONLY the acting administrator
        // that the cloned semester awaits review. Reuses Notifier, type='class'.
        $actingUserId = (int) session()->get('user_id');
        if ($actingUserId > 0) {
            (new \App\Libraries\Notifier())->notifyUser($this->tenantId, $actingUserId, [
                'type'  => 'class',
                'title' => 'Semester setup pending review',
                'body'  => '"' . trim($this->request->getPost('name')) . '" was cloned with ' . $result['classes']
                    . ' class(es). Review and update each class before using the semester.',
                'link'  => 'admin/semesters/setup/' . $result['semester_id'],
                'icon'  => 'ri-play-list-add-line',
            ]);
        }

        return redirect()->to(base_url('admin/semesters/setup/' . $result['semester_id']))
            ->with('success', "Semester copied — {$result['classes']} class(es) and {$result['students']} student enrollment(s) copied"
                . $this->mailNote($mailed, (int) $result['students']) . '. Please review each class before using the semester.');
    }

    // ── Clone a single class ─────────────────────────────────────────────────

    public function cloneClass(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'class_id'           => 'required|integer',
            'target_semester_id' => 'required|integer',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $result = $this->classes->cloneInto(
            (int) $this->request->getPost('class_id'),
            $this->tenantId,
            (int) $this->request->getPost('target_semester_id'),
            $this->request->getPost('new_name') ?: null,
            $this->studentsMode() !== 'none'
        );

        if (!$result) {
            return redirect()->back()->with('error', 'Could not clone the class.');
        }

        // V2.0.014: a single-class clone (into an existing semester) has NO Setup
        // Review gate of its own — unlike a full semester clone, there is normally
        // no later "Setup Complete" event to defer billing to. So when students were
        // copied, bill them immediately, using the target semester's CURRENT
        // class_fee. Reuses the same idempotent InvoiceModel::generateForEnrollment()
        // via completeSetupBilling() — scoped to the target semester, so it only
        // affects enrollments with no invoice yet (already-billed ones untouched).
        // EXCEPTION: if the target semester is itself still mid clone-review
        // (setup_status='pending'), defer to THAT semester's own Setup Complete —
        // completeSetupBilling() there will already cover this newly-added class.
        if ($result['students'] > 0) {
            $svc = new \App\Services\SemesterService();
            $targetSemId = (int) $this->request->getPost('target_semester_id');
            if (!$svc->setupProgress($this->tenantId, $targetSemId)['in_setup']) {
                $svc->completeSetupBilling($this->tenantId, $targetSemId, (int) $result['class_id']);   // V5.9.613: this class only
            }
        }

        // V5.9.606 — optional enrollment email, AFTER billing above so the
        // email shows the real invoice amount when one was generated.
        $mailed = $this->studentsMode() === 'email' && $result['students'] > 0
            ? $this->emailCopiedStudents('c.id = ?', [(int) $result['class_id']])
            : 0;

        AuditModel::record('class_cloned', [
            'entity_type' => 'class', 'entity_id' => $result['class_id'],
            'description' => 'Cloned class (' . $result['students'] . ' students copied'
                . ($this->studentsMode() === 'email' ? ', enrollment email to ' . $mailed : '') . ')',
        ]);

        return redirect()->to(base_url('admin/classes/view/' . $result['class_id']))
            ->with('success', "Class copied — {$result['students']} student(s) copied" . $this->mailNote($mailed, (int) $result['students']) . '.');
    }

    // ── V5.9.606 — student choice + enrollment email ─────────────────────────

    /**
     * 'none'  = structure only, 'email' = copy students + send the enrollment
     * email, 'quiet' = copy students, send nothing. An older cached form that
     * still posts the with_students checkbox maps to 'quiet' (it never emailed).
     */
    private function studentsMode(): string
    {
        $m = (string) $this->request->getPost('students_mode');
        if (in_array($m, ['none', 'email', 'quiet'], true)) {
            return $m;
        }
        return $this->request->getPost('with_students') ? 'quiet' : 'none';
    }

    /**
     * Sends the standard enrollment email (Enrollments::notifyEnrollment — the
     * same email, in-app notice and teacher notice as a manual enrollment) to
     * every student actively enrolled in the copied class(es). One email per
     * student listing all their copied classes. Returns the number of students
     * notified. Read-only on enrollments/invoices.
     */
    private function emailCopiedStudents(string $where, array $binds): int
    {
        $rows = db_connect()->query(
            "SELECT e.student_id, GROUP_CONCAT(DISTINCT e.class_id) class_ids
               FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id
              WHERE e.tenant_id = ? AND e.status = 'active' AND $where
              GROUP BY e.student_id",
            array_merge([$this->tenantId], $binds))->getResultArray();
        if (!$rows) {
            return 0;
        }
        @set_time_limit(max(120, count($rows) * 5));
        ignore_user_abort(true);
        $enroll = new Enrollments();
        $n = 0;
        foreach ($rows as $r) {
            try {
                $enroll->notifyEnrollment((int) $r['student_id'], array_map('intval', explode(',', (string) $r['class_ids'])), false, '', false);
                $n++;
            } catch (\Throwable $e) {
                log_message('error', 'Copy Center enrollment email failed for student ' . (int) $r['student_id'] . ': ' . $e->getMessage());
            }
        }
        return $n;
    }

    private function mailNote(int $mailed, int $copied): string
    {
        $mode = $this->studentsMode();
        if ($mode === 'email' && $copied > 0) {
            return " — enrollment email sent for {$mailed} student(s)";
        }
        if ($mode === 'quiet' && $copied > 0) {
            return ' — no emails sent';
        }
        return '';
    }

    // ── Bulk student promotion ───────────────────────────────────────────────

    public function promote(): string
    {
        $fromId  = (int) ($this->request->getGet('from') ?? 0);
        $students = [];
        $fromClass = null;
        if ($fromId) {
            $fromClass = $this->classes->getDetail($fromId, $this->tenantId);
            if ($fromClass) {
                $students = (new EnrollmentModel())->getForClass($fromId, $this->tenantId);
                // only active students are eligible to promote
                $students = array_values(array_filter($students, fn($s) => $s['status'] === 'active'));
            }
        }

        return view('admin/academic/promote', [
            'title'     => 'Promote Students',
            'classes'   => $this->classes->getForTenant($this->tenantId),
            'fromId'    => $fromId,
            'fromClass' => $fromClass,
            'students'  => $students,
        ]);
    }

    public function promoteStore(): \CodeIgniter\HTTP\RedirectResponse
    {
        $fromClassId = (int) $this->request->getPost('from_class_id');
        $toClassId   = (int) $this->request->getPost('to_class_id');
        $studentIds  = (array) ($this->request->getPost('student_ids') ?? []);
        $mode        = $this->request->getPost('mode') === 'move' ? 'move' : 'copy';
        $completeOld = (bool) $this->request->getPost('complete_old');

        if (!$toClassId || !$fromClassId) {
            return redirect()->back()->withInput()->with('error', 'Select both a source and a target class.');
        }
        if ($toClassId === $fromClassId) {
            return redirect()->back()->withInput()->with('error', 'Target class must differ from the source class.');
        }
        if (empty($studentIds)) {
            return redirect()->back()->withInput()->with('error', 'Select at least one student to promote.');
        }

        $r = (new EnrollmentModel())->bulkPromote(
            $this->tenantId, $studentIds, $fromClassId, $toClassId, $mode, $completeOld
        );

        AuditModel::record('students_promoted', [
            'entity_type' => 'class', 'entity_id' => $toClassId,
            'description' => ucfirst($mode) . ' promotion: ' . $r['promoted'] . ' promoted, ' . $r['skipped'] . ' skipped',
        ]);

        return redirect()->to(base_url('admin/academic/promote?from=' . $toClassId))
            ->with('success', "{$r['promoted']} student(s) promoted" . ($r['skipped'] ? ", {$r['skipped']} skipped (already enrolled)." : '.'));
    }
}
