<?php

namespace App\Models;

use CodeIgniter\Model;

class ClassModel extends Model
{
    protected $table         = 'nato_classes';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'semester_id', 'location_id', 'teacher_id',
        'name', 'description', 'start_date', 'end_date', 'schedule_day', 'start_time', 'end_time',
        'capacity', 'class_fee', 'cc_fee', 'late_fee', 'fee_due_day', 'fee_due_date', 'status',
        'is_priority', 'display_order',
    ];

    protected $afterInsert = ['syncSearchIndex'];
    protected $afterUpdate = ['syncSearchIndex'];
    protected $afterDelete = ['dropSearchIndex'];

    protected function syncSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::index('class', $id); }
        return $data;
    }

    protected function dropSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::remove('class', $id); }
        return $data;
    }

    public function getForTenant(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_classes c')
            ->select('c.*,
                      s.name   AS semester_name,
                      l.name   AS location_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name,
                      t.avatar AS teacher_avatar,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = "active") AS enrolled_count')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users t',     't.id = c.teacher_id',  'left')
            ->where('c.tenant_id', $tenantId)
            // E013 §3: archived classes are hidden from the operational list.
            ->where('c.archived_at IS NULL', null, false);

        if (!empty($filters['semester_id'])) $b->where('c.semester_id', $filters['semester_id']);
        if (!empty($filters['status']))      $b->where('c.status', $filters['status']);
        if (!empty($filters['teacher_id']))  $b->where('c.teacher_id', $filters['teacher_id']);
        if (!empty($filters['location_id'])) $b->where('c.location_id', $filters['location_id']);
        if (!empty($filters['search']))      $b->like('c.name', $filters['search']);

        return $b->orderBy('c.semester_id', 'DESC')
                 ->orderBy('c.start_time',  'ASC')
                 ->get()->getResultArray();
    }

    public function getDetail(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_classes c')
            ->select('c.*,
                      s.name   AS semester_name,
                      l.name   AS location_name, l.address AS location_address,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name, t.email AS teacher_email, t.avatar AS teacher_avatar,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = "active")  AS enrolled_count,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id)                           AS total_enrolled')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users t',     't.id = c.teacher_id',  'left')
            ->where('c.id', $id)->where('c.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getEnrolledStudents(int $classId): array
    {
        return $this->db->table('nato_enrollments e')
            ->select('e.id AS enrollment_id, e.status AS enrollment_status, e.enrolled_at, e.discount, e.discount_type,
                      u.id AS student_id, CONCAT(u.first_name," ",u.last_name) AS student_name,
                      u.student_login_id, u.photo AS avatar, u.student_code AS uid,
                      u.parent_name, u.parent_phone')
            ->join('nato_students u', 'u.id = e.student_id', 'left')
            ->where('e.class_id', $classId)
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Classes for a select/enroll dropdown. `$currentOnly` (V2.0.013) excludes
     * date-completed classes — the stored status column stays 'active' for old
     * terms, so an enrol list must also drop classes whose end_date has passed
     * (keeps active-now + upcoming). Left off by default so other consumers
     * (e.g. messaging) still see every active-status class.
     */
    public function getForSelect(int $tenantId, bool $currentOnly = false): array
    {
        $b = $this->db->table('nato_classes c')
            ->select('c.id, c.name, c.class_fee, s.name AS semester_name')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->where('c.tenant_id', $tenantId)->where('c.status', 'active')
            ->where('c.archived_at IS NULL', null, false);
        if ($currentOnly) {
            $b->where(\App\Services\ClassService::semesterOpenSql('c'), null, false);   // V5.9.623
            $b->groupStart()
                ->where('c.end_date IS NULL', null, false)
                ->orWhere('c.end_date >=', date('Y-m-d'))
              ->groupEnd();
        }
        return $b->orderBy('c.name', 'ASC')->get()->getResultArray();
    }

    public function getTeachers(int $tenantId): array
    {
        return $this->db->table('nato_users')
            ->select('id, CONCAT(first_name," ",last_name) AS name, role, avatar')
            ->where('tenant_id', $tenantId)
            ->whereIn('role', ['teacher', 'asst_teacher'])
            ->where('status', 'active')
            ->orderBy('first_name', 'ASC')
            ->get()->getResultArray();
    }

    public function duplicate(int $id, int $tenantId, int $newSemesterId): int|bool
    {
        $class = $this->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$class) return false;

        $srcSemId = (int) ($class['semester_id'] ?? 0);
        unset($class['id'], $class['created_at'], $class['updated_at']);
        $class = self::mapDatesToTerm($class, $this->termDates($srcSemId, $tenantId), $this->termDates($newSemesterId, $tenantId));
        $class['semester_id'] = $newSemesterId;
        $class['name']        = $class['name'] . ' (Copy)';
        $class['status']      = 'active';
        $newId = $this->insert($class);
        if ($newId) { $this->copyTeam($id, (int) $newId, $tenantId); $this->copyMaterials($id, (int) $newId, $tenantId); }
        return $newId;
    }

    // ── Clone one class into a target semester (year rollover) ────────────
    //
    // @return array{class_id:int, students:int}|null
    public function cloneInto(int $id, int $tenantId, int $targetSemesterId, ?string $newName, bool $withStudents): ?array
    {
        $class = $this->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$class) return null;

        // V5.9.614 — the target semester must be this school's (it was never checked).
        $target = $this->db->table('nato_semesters')->select('id, location_id')
            ->where('id', $targetSemesterId)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$target) return null;

        $db = $this->db;
        $db->transStart();

        $oldId = (int) $class['id'];
        $srcSemId = (int) ($class['semester_id'] ?? 0);
        unset($class['id'], $class['created_at'], $class['updated_at']);
        // V5.9.613 — move the class dates into the target term (see mapDatesToTerm).
        $class = self::mapDatesToTerm($class, $this->termDates($srcSemId, $tenantId), $this->termDates($targetSemesterId, $tenantId));
        $class['semester_id'] = $targetSemesterId;
        // V5.9.614 — a class lives at its semester's location. Copied into a semester of
        // ANOTHER location it kept the old one; the edit form (semesters are listed per
        // location) then dropped it out of the semester on the next save.
        if (!empty($target['location_id'])) {
            $class['location_id'] = (int) $target['location_id'];
        }
        $class['name']        = trim((string) $newName) ?: ($class['name'] . ' (Copy)');
        $class['status']      = 'active';
        $this->insert($class);
        $newId = (int) $this->getInsertID();
        $this->copyTeam($oldId, $newId, $tenantId);
        $this->copyMaterials($oldId, $newId, $tenantId);   // V5.9.618

        $students = $withStudents
            ? $this->copyEnrollments($oldId, $newId, $tenantId, $targetSemesterId)
            : 0;

        $db->transComplete();
        if ($db->transStatus() === false) return null;

        return ['class_id' => $newId, 'students' => $students];
    }

    // ── V5.9.613 — class dates follow the copy into its new term ─────────
    //
    // A copied class used to keep the OLD term's start/end/fee-due dates, so a
    // class inside a Jan–Jul 2027 semester still ran Aug–Dec 2026 (and its derived
    // status read "completed"). When both terms have dates and they differ, each
    // date keeps its distance from the matching term edge:
    //   start    = new term start + (class start − old term start)
    //   end      = new term end   − (old term end − class end)
    //   fee due  = shifted by the same amount as the start
    // start/end are clamped inside the new term and end is never before start.
    // A class with no dates, or a copy where either term has no dates or the
    // term dates are identical, is returned unchanged.

    /** @return array{0:?string,1:?string} [start_date, end_date] of a semester (nulls when unknown). */
    public function termDates(int $semesterId, int $tenantId): array
    {
        if ($semesterId < 1) return [null, null];
        $s = $this->db->table('nato_semesters')->select('start_date, end_date')
            ->where('id', $semesterId)->where('tenant_id', $tenantId)->get()->getRowArray();
        return [$s['start_date'] ?? null, $s['end_date'] ?? null];
    }

    public static function mapDatesToTerm(array $class, array $fromTerm, array $toTerm): array
    {
        [$fs, $fe] = $fromTerm + [null, null];
        [$ts, $te] = $toTerm + [null, null];
        if (!$fs || !$fe || !$ts || !$te || ($fs === $ts && $fe === $te)) {
            return $class;
        }
        $day   = static fn (string $d): int => (int) floor(strtotime($d . ' 00:00:00 UTC') / 86400);
        $fmt   = static fn (int $n): string => gmdate('Y-m-d', $n * 86400);
        $clamp = static fn (int $n): int => max($day($ts), min($day($te), $n));
        $shift = $day($ts) - $day($fs);

        if (!empty($class['start_date'])) {
            $class['start_date'] = $fmt($clamp($day($class['start_date']) + $shift));
        }
        if (!empty($class['end_date'])) {
            $end = $clamp($day($te) - ($day($fe) - $day($class['end_date'])));
            if (!empty($class['start_date'])) {
                $end = max($end, $day($class['start_date']));
            }
            $class['end_date'] = $fmt($end);
        }
        if (!empty($class['fee_due_date'])) {
            $class['fee_due_date'] = $fmt($day($class['fee_due_date']) + $shift);
        }
        return $class;
    }

    // ── V5.9.618 — copy a class's ACTIVE materials (nato_work_files) ─────
    //
    // Materials belong to one class, so a copied class used to start with none.
    // Only the ROW is copied — it points at the same uploaded file (or link), so
    // nothing is duplicated on disk. A file the target already has is skipped, so
    // running a copy twice never doubles a material. School Resources
    // (nato_product_assignments) are per STUDENT and are never copied here.
    public function copyMaterials(int $fromClassId, int $toClassId, int $tenantId): int
    {
        if ($fromClassId === $toClassId
            || ! $this->db->table('nato_classes')->where('id', $toClassId)->where('tenant_id', $tenantId)->countAllResults()) {
            return 0;
        }
        $rows = $this->db->table('nato_work_files')
            ->where('tenant_id', $tenantId)->where('class_id', $fromClassId)->where('status', 1)
            ->orderBy('id', 'ASC')->get()->getResultArray();
        $have = array_column($this->db->table('nato_work_files')->select('file_url')
            ->where('tenant_id', $tenantId)->where('class_id', $toClassId)->get()->getResultArray(), 'file_url');
        $n = 0;
        foreach ($rows as $r) {
            if (in_array($r['file_url'], $have, true)) continue;
            $this->db->table('nato_work_files')->insert([
                'tenant_id' => $tenantId, 'class_id' => $toClassId, 'uploader_id' => $r['uploader_id'],
                'title' => $r['title'], 'file_url' => $r['file_url'], 'file_type' => $r['file_type'],
                'file_size' => $r['file_size'], 'status' => 1, 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $have[] = $r['file_url'];
            $n++;
        }
        return $n;
    }

    /** Remove an uploaded material file from disk — only when NO material row still points at it. */
    public function unlinkMaterialIfUnused(string $fileUrl): bool
    {
        if ($fileUrl === '' || preg_match('#^https?://#i', $fileUrl)) return false;   // external link
        if ($this->db->table('nato_work_files')->where('file_url', $fileUrl)->countAllResults() > 0) return false;
        $path = FCPATH . ltrim($fileUrl, '/');
        return is_file($path) && str_contains($path, '/uploads/workfiles/') && @unlink($path);
    }

    /**
     * V5.9.617/618 — the ONE place a class is deleted.
     *
     * Refused (nothing changes) when the class has attendance, an invoice on any of
     * its enrollments, or other academic records. $withEnrollments = false also
     * refuses when ANY enrollment exists (Classes page: empty classes only);
     * true removes this class's own enrollment rows (Semester Setup Review: an
     * unwanted copied class). Students, parents, their other enrollments, invoices,
     * payments and School Resource assignments are never touched. Teacher-team rows,
     * session notes and overrides go with the class (database cascade).
     *
     * @return array{ok:bool, msg:string, students?:int, materials?:int}
     */
    public function removeClass(int $id, int $tenantId, bool $withEnrollments = false): array
    {
        $db    = $this->db;
        $class = $db->table('nato_classes')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (! $class) return ['ok' => false, 'msg' => 'Class not found.'];
        $name = $class['name'];

        $n = fn (string $sql) => (int) ($db->query($sql, [$id])->getRow()->n ?? 0);
        if ($n('SELECT COUNT(*) n FROM nato_attendance WHERE class_id = ?') > 0) {
            return ['ok' => false, 'msg' => "'{$name}' cannot be deleted — it has attendance records."];
        }
        if ($n('SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.class_id = ?') > 0) {
            return ['ok' => false, 'msg' => "'{$name}' cannot be deleted — invoices exist for its students. Invoices and payments are never removed."];
        }
        foreach (['nato_progress_notes', 'nato_performance_reviews', 'nato_reviews', 'nato_student_goals', 'nato_certificates'] as $t) {
            if ($n("SELECT COUNT(*) n FROM {$t} WHERE class_id = ?") > 0) {
                return ['ok' => false, 'msg' => "'{$name}' cannot be deleted — it has student progress records."];
            }
        }
        if ((int) ($db->query('SELECT COUNT(*) n FROM nato_enrollment_promotions WHERE source_class_id = ? OR target_class_id = ?', [$id, $id])->getRow()->n ?? 0) > 0) {
            return ['ok' => false, 'msg' => "'{$name}' cannot be deleted — students were promoted into or out of it."];
        }
        $students = $n('SELECT COUNT(*) n FROM nato_enrollments WHERE class_id = ?');
        if ($students > 0 && ! $withEnrollments) {
            return ['ok' => false, 'msg' => "'{$name}' cannot be deleted — it has {$students} student record(s), current or past. Archive it instead."];
        }

        $files = $db->table('nato_work_files')->where('class_id', $id)->where('tenant_id', $tenantId)->get()->getResultArray();

        $db->transStart();
        if ($students > 0) {
            $db->table('nato_enrollments')->where('class_id', $id)->where('tenant_id', $tenantId)->delete();
        }
        $db->table('nato_work_files')->where('class_id', $id)->where('tenant_id', $tenantId)->delete();
        $db->table('nato_classes')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        $db->transComplete();
        if ($db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Could not delete the class — nothing was changed.'];
        }

        foreach (array_unique(array_column($files, 'file_url')) as $url) {
            $this->unlinkMaterialIfUnused((string) $url);   // a file another class still uses stays
        }
        \App\Services\SearchIndexService::remove('class', $id);

        return ['ok' => true, 'msg' => "'{$name}' deleted.", 'students' => $students, 'materials' => count($files), 'class' => $class];
    }

    // ── Copy the teaching team (lead + co-teachers + assistants) ─────────
    //
    // nato_class_teachers rows are per class, so a copied class otherwise keeps
    // only the lead (nato_classes.teacher_id). Runs inside the caller's clone
    // transaction. Returns the number of team rows copied.
    public function copyTeam(int $fromClassId, int $toClassId, int $tenantId): int
    {
        $rows = $this->db->table('nato_class_teachers')
            ->select('user_id, role')
            ->where('tenant_id', $tenantId)->where('class_id', $fromClassId)
            ->get()->getResultArray();
        if (! $rows) {
            return 0;
        }
        $now = date('Y-m-d H:i:s');
        $ins = [];
        foreach ($rows as $r) {
            $ins[] = ['tenant_id' => $tenantId, 'class_id' => $toClassId,
                      'user_id' => (int) $r['user_id'], 'role' => $r['role'], 'created_at' => $now];
        }
        $this->db->table('nato_class_teachers')->insertBatch($ins);
        return count($ins);
    }

    // ── Copy ACTIVE enrollments from one class to another ─────────────────
    //
    // Skips students already actively enrolled in the target. Creates the
    // ENROLLMENT ONLY — no invoice/order is generated here (V2.0.014 · Option B).
    // A cloned semester goes through Setup Review, where the admin may still
    // change class_fee/fee_due_day; generating nato_orders at clone time would
    // freeze the OLD fee before review, producing stale invoices. Billing is
    // deferred to Setup Completion (SemesterService::completeSetupBilling()),
    // which generates every enrollment's invoice using the FINAL reviewed fee via
    // the same InvoiceModel::generateForEnrollment() used by manual enrollment.
    // Attendance and payment/receipt history are intentionally NOT copied — they
    // remain attached to the previous enrollment.
    //
    // Runs inside the caller's clone transaction (cloneInto / cloneSemester), so
    // any failure rolls the whole clone back. Returns the number copied.
    public function copyEnrollments(int $fromClassId, int $toClassId, int $tenantId, int $newSemesterId): int
    {
        $db = $this->db;
        $target = $db->table('nato_classes')->where('id', $toClassId)->get()->getRowArray();
        if (!$target) return 0;

        // V5.9.614 — only ACTIVE, non-archived students move to the new term: an
        // inactive student still holding an old active enrollment is not re-enrolled
        // (and so never billed) by a copy.
        $source = $db->table('nato_enrollments e')->select('e.*')
            ->join('nato_students st', 'st.id = e.student_id')
            ->where('e.class_id', $fromClassId)->where('e.tenant_id', $tenantId)
            ->where('e.status', 'active')
            ->where('st.status', 'active')->where('st.archived_at IS NULL', null, false)
            ->get()->getResultArray();

        $count = 0;
        $now   = date('Y-m-d H:i:s');
        foreach ($source as $e) {
            $exists = $db->table('nato_enrollments')
                ->where('student_id', $e['student_id'])->where('class_id', $toClassId)
                ->where('status', 'active')->countAllResults();
            if ($exists) continue;   // already enrolled → skip (no duplicate enrollment)

            $db->table('nato_enrollments')->insert([
                'tenant_id'   => $tenantId,
                'student_id'  => $e['student_id'],
                'class_id'    => $toClassId,
                'semester_id' => $newSemesterId,
                'location_id' => $target['location_id'],
                'discount'    => $e['discount'],
                'discount_type' => $e['discount_type'] ?? 'percent',   // V5.6.000: keep % vs $
                'status'      => 'active',
                'enrolled_at' => $now,
            ]);
            $count++;
        }
        return $count;
    }
}
