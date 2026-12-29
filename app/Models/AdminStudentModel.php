<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Admin-side student management.
 *
 * Refactor: students live in nato_students (business entity) with an optional
 * login row in nato_student_accounts — NOT in nato_users. Personal + parent
 * fields are columns on nato_students (the old user/profile split is gone).
 */
class AdminStudentModel extends Model
{
    protected $table      = 'nato_students';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;

    /** columns writable on nato_students (avatar/profile_pic are mapped to photo) */
    private array $studentCols = [
        'tenant_id', 'first_name', 'last_name', 'student_login_id', 'phone', 'phone_country_code',
        'student_code', 'photo',
        'gender', 'dob', 'grade_level', 'blood_group', 'address', 'city', 'state_id', 'country_id', 'zip',
        'parent_name', 'parent_email', 'parent_phone', 'parent_phone_country_code',
        'emergency_contact', 'emergency_contact_country_code', 'status',
        // V4.7.000 — consent capture at registration. Additive: existing callers
        // never pass these keys, so mapStudent() drops them exactly as before.
        'terms_accepted_at', 'waiver_accepted_at', 'consent_ip', 'email_consent', 'email_consent_at',
    ];

    // ── Student list for a tenant (paginated) ────────────────────────────
    public function getForTenant(int $tenantId, array $filters = [], ?int $perPage = null, int $page = 1): array
    {
        // V4.9.000 — the CLASSES column counts ONGOING classes only.
        //
        // e.status='active' alone was not enough: nothing closes an enrolment when
        // its term ends, so a student kept counting classes that had finished (and
        // classes an admin had since marked inactive). The extra conditions are the
        // app's existing definition of "ongoing", unchanged and not reinvented —
        // the same rule ClassService::deriveStatus(), AdminStudentModel::
        // getEnrollments() and ClassManageModel::otherActiveClassesFor() use:
        // not archived, stored status active (excludes inactive/completed), and
        // today inside the class's own date window (NULL dates = open-ended).
        //
        // $today comes from PHP, matching every other date check in the app —
        // this DB server runs a different timezone to PHP.
        $today = $this->db->escape(date('Y-m-d'));

        $b = $this->applyStudentFilters($this->db->table('nato_students s')
            ->select('s.id, s.first_name, s.last_name, s.student_login_id, s.phone, s.phone_country_code,
                      s.student_code AS uid, s.photo AS avatar, s.photo AS profile_pic, s.status, s.created_at,
                      s.dob, s.grade_level, s.parent_name, s.parent_phone, s.parent_phone_country_code, s.parent_email,
                      (SELECT COUNT(*) FROM nato_enrollments e
                         JOIN nato_classes c ON c.id = e.class_id
                        WHERE e.student_id = s.id
                          AND e.status = "active"
                          AND c.status = "active"
                          AND c.archived_at IS NULL
                          AND ' . \App\Services\ClassService::semesterOpenSql('c') . '
                          AND (c.start_date IS NULL OR c.start_date <= ' . $today . ')
                          AND (c.end_date   IS NULL OR c.end_date   >= ' . $today . ')) AS enrolled_classes,
                      (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o WHERE o.student_id = s.id AND o.status IN ("pending","overdue","partial")) AS fees_due'),
            $tenantId, $filters);

        if ($perPage) {
            $b->limit($perPage, max(0, ($page - 1) * $perPage));
        }
        // V-SORT-001 — alphabetical by the student's displayed name (the view
        // renders "{first_name} {last_name}", e.g. index.php:278/362), applied
        // in SQL so it holds across pages. first_name/last_name are
        // utf8mb4_unicode_ci, so ORDER BY is already case-insensitive A→Z.
        // `s.id` is a final tiebreaker only — it never affects the visible
        // order, it just keeps identical-name rows in a stable position
        // across separate paginated queries.
        return $b->orderBy('s.first_name', 'ASC')->orderBy('s.last_name', 'ASC')->orderBy('s.id', 'ASC')
            ->get()->getResultArray();
    }

    /** Total students matching the filters (for pagination). */
    public function countForTenant(int $tenantId, array $filters = []): int
    {
        return $this->applyStudentFilters($this->db->table('nato_students s'), $tenantId, $filters)->countAllResults();
    }

    /**
     * Shared WHERE for list + count. Status values: active|pending|inactive|
     * suspended (real), plus the derived "new" = active with no active class.
     */
    /**
     * Every student id matching the current filter — powers "Select all" in the
     * Productivity Toolbar (E013.1 §1) so a selection can span pages.
     * Capped to the bulk framework's own 500-record limit.
     *
     * @return int[]
     */
    public function idsForTenant(int $tenantId, array $filters = [], int $limit = 500): array
    {
        $rows = $this->applyStudentFilters($this->db->table('nato_students s')->select('s.id'), $tenantId, $filters)
            ->orderBy('s.created_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    private function applyStudentFilters($b, int $tenantId, array $filters)
    {
        $b->where('s.tenant_id', $tenantId);

        // E013 §3: archived students are out of the roster unless explicitly asked
        // for (the Archive Center passes archived=1). Applied here so the list and
        // its count can never disagree.
        if (empty($filters['archived'])) {
            $b->where('s.archived_at IS NULL', null, false);
        } else {
            $b->where('s.archived_at IS NOT NULL', null, false);
        }

        $status = $filters['status'] ?? null;
        if ($status === 'new') {
            $b->where('s.status', 'active')
              ->where("NOT EXISTS (SELECT 1 FROM nato_enrollments e WHERE e.student_id = s.id AND e.status = 'active')", null, false);
        } elseif (in_array($status, ['active', 'pending', 'inactive', 'suspended'], true)) {
            $b->where('s.status', $status);
        }
        // V2.4.000 — "profile incomplete" roster: missing DOB and/or Grade. Same
        // definition as student_profile_incomplete() / TaskCenterService, and it
        // lives here so the list and its count can never disagree.
        // V2.4.002 — was a bare `dob IS NULL OR grade_level IS NULL`, which let a
        // zero or future DOB (and an out-of-range grade) escape the filter even
        // though student_age()/valid_grade_level() call them incomplete. Now
        // delegates to student_incomplete_sql(), the SQL twin of the helper.
        if (!empty($filters['incomplete'])) {
            $b->where(student_incomplete_sql('s'), null, false);
        }
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $b->groupStart()
              ->like('s.first_name', $s)->orLike('s.last_name', $s)
              ->orLike('s.student_login_id', $s)->orLike('s.student_code', $s);
            // Phone search that works with OR without a country code: normalise
            // the query to digits and match the national tail, so "9876543210",
            // "+91 9876543210" and "919876543210" all find the same student.
            $digits = preg_replace('/\D/', '', (string) $s);
            if (strlen($digits) >= 4) {
                $nat = substr($digits, -10);
                $b->orLike('s.phone', $digits)->orLike('s.parent_phone', $digits)
                  ->orLike('s.phone', $nat)->orLike('s.parent_phone', $nat);
            }
            $b->groupEnd();
        }
        return $b;
    }

    public function getDetail(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_students s')
            ->select('s.*, s.student_code AS uid, s.photo AS avatar, s.photo AS profile_pic,
                      acc.last_login AS last_login_at, acc.username AS login_username,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.student_id = s.id AND e.status = "active")  AS enrolled_classes,
                      (SELECT COALESCE(SUM(o.due_amount),0) FROM nato_orders o WHERE o.student_id = s.id AND o.status IN ("pending","overdue","partial")) AS fees_due')
            ->join('nato_student_accounts acc', 'acc.student_id = s.id', 'left')
            ->where('s.id', $id)
            ->where('s.tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getEnrollments(int $studentId): array
    {
        $rows = $this->db->table('nato_enrollments e')
            ->select('e.id, e.status, e.enrolled_at, e.discount, e.discount_type,
                      c.name AS class_name, c.class_fee, c.schedule_day, c.start_time,
                      c.start_date, c.end_date, c.archived_at,
                      (SELECT cs.status FROM nato_semesters cs WHERE cs.id = c.semester_id) AS semester_status,
                      s.name AS semester_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name')
            ->join('nato_classes c',    'c.id = e.class_id',    'left')
            ->join('nato_semesters s',  's.id = e.semester_id', 'left')
            ->join('nato_users t',      't.id = c.teacher_id',  'left')   // teacher stays in nato_users
            ->where('e.student_id', $studentId)
            ->orderBy('e.enrolled_at', 'DESC')
            ->get()->getResultArray();

        // V2.0.022: the badge shown on Student 360's "Active Classes" list must
        // reflect the CLASS's own schedule (start_date/end_date), not
        // e.status (which tracks the enrollment record, e.g. active/dropped) —
        // a class can finish while the enrollment row is still "active".
        // Enrollment status itself is left completely untouched; this only adds
        // a separate display-only field.
        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            // V5.9.623 — a class archived itself or with its semester is over, whatever its dates say.
            if (!empty($r['archived_at']) || ($r['semester_status'] ?? '') === 'archived') {
                $r['class_display_status'] = 'completed';
            } elseif (!empty($r['start_date']) && $today < $r['start_date']) {
                $r['class_display_status'] = 'upcoming';
            } elseif (!empty($r['end_date']) && $today > $r['end_date']) {
                $r['class_display_status'] = 'completed';
            } else {
                $r['class_display_status'] = 'active';
            }
        }
        unset($r);

        return $rows;
    }

    /**
     * "Delete Pending Registration" (V2.0.022) — hard-deletes ONE pending
     * student registration: the nato_students row plus its nato_student_accounts
     * login (created at self-registration time, if any). Mirrors
     * InvoiceModel::deleteIfPending() — the same "only-if-pending, refuse if
     * any related record exists, then hard-delete" pattern already used for
     * pending invoices in this codebase.
     *
     * Refuses (ok:false) unless the student is still 'pending' AND has zero
     * rows in every operational table — approved/active students, enrollments,
     * classes, payments, invoices, attendance, notifications, product
     * assignments and event registrations are therefore never touched.
     *
     * @return array{ok:bool, msg:string}
     */
    public function deleteIfPending(int $id, int $tenantId): array
    {
        $db = $this->db;
        $s  = $db->table('nato_students')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$s) {
            return ['ok' => false, 'msg' => 'Registration not found.'];
        }
        if ($s['status'] !== 'pending') {
            return ['ok' => false, 'msg' => 'Only pending registrations can be deleted — this student is ' . $s['status'] . '.'];
        }

        $related = [
            'nato_enrollments'         => 'an enrollment',
            'nato_orders'              => 'an invoice',
            'nato_payments'            => 'a payment',
            'nato_attendance'          => 'an attendance record',
            'nato_notifications'       => 'a notification',
            'nato_product_assignments' => 'a product assignment',
            'nato_event_performers'    => 'an event registration',
        ];
        foreach ($related as $table => $label) {
            if ($db->table($table)->where('student_id', $id)->countAllResults() > 0) {
                return ['ok' => false, 'msg' => "Cannot delete — {$label} already exists for this registration."];
            }
        }

        $db->transStart();
        $db->table('nato_student_accounts')->where('student_id', $id)->delete();
        $db->table('nato_students')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        $db->transComplete();
        if ($db->transStatus() !== false) {
            \App\Services\SearchIndexService::remove('student', $id);   // keep global search in step
        }

        if ($db->transStatus() === false) {
            return ['ok' => false, 'msg' => 'Could not delete the registration — the change was rolled back.'];
        }
        return ['ok' => true, 'msg' => 'Pending registration deleted.'];
    }

    /**
     * Duplicate-registration check (V2.0.029) — used only by student self-
     * registration, before creating a new student. Matches on first name +
     * last name (case-insensitive, trimmed) + date of birth, regardless of
     * the existing record's status (pending or already-approved both count).
     */
    public function hasDuplicateRegistration(int $tenantId, string $firstName, string $lastName, string $dob): bool
    {
        $row = $this->db->query(
            "SELECT id FROM nato_students
             WHERE tenant_id = ?
               AND LOWER(TRIM(first_name)) = LOWER(TRIM(?))
               AND LOWER(TRIM(last_name))  = LOWER(TRIM(?))
               AND dob = ?
             LIMIT 1",
            [$tenantId, $firstName, $lastName, $dob]
        )->getRowArray();
        return $row !== null;
    }

    // ── Create / update ──────────────────────────────────────────────────
    public function createStudent(array $user, array $profile): int
    {
        $db = $this->db;
        $db->transStart();

        $row = $this->mapStudent(array_merge($user, $profile));
        $row['tenant_id'] = $user['tenant_id'];
        $row['status']    = $user['status'] ?? 'active';
        if (empty($row['student_code'])) {
            $row['student_code'] = strtoupper(substr((string) $user['first_name'], 0, 2)) . date('Y')
                . str_pad((string) ($db->table('nato_students')->where('tenant_id', $user['tenant_id'])->countAllResults() + 1), 4, '0', STR_PAD_LEFT);
        }
        // V2.0.012: students have no email. The Student Login ID defaults to the
        // student_code (== accounts.username); it can be changed later in the profile.
        if (empty($row['student_login_id'])) {
            $row['student_login_id'] = $row['student_code'];
        }
        $db->table('nato_students')->insert($row);
        $studentId = (int) $db->insertID();

        // optional portal login — username IS the Student Login ID; no student email.
        if (!empty($user['password'])) {
            $db->table('nato_student_accounts')->insert([
                'student_id' => $studentId,
                'username'   => $row['student_login_id'],
                'email'      => null,
                'password'   => password_hash($user['password'], PASSWORD_DEFAULT),
                'status'     => 'active',
            ]);
        }

        $db->transComplete();
        if ($studentId > 0) {
            \App\Services\SearchIndexService::index('student', $studentId);
        }
        return $studentId;
    }

    public function updateStudent(int $id, array $user, array $profile): void
    {
        $db  = $this->db;
        $row = $this->mapStudent(array_merge($user, $profile));
        unset($row['tenant_id']); // never reassign tenant on edit
        if ($row) $db->table('nato_students')->where('id', $id)->update($row);
        \App\Services\SearchIndexService::index('student', $id);

        // password change → update (or create) the portal account
        if (!empty($user['password'])) {
            $hash = password_hash($user['password'], PASSWORD_DEFAULT);
            if ($db->table('nato_student_accounts')->where('student_id', $id)->countAllResults()) {
                $db->table('nato_student_accounts')->where('student_id', $id)->update(['password' => $hash]);
            } else {
                $code = $db->table('nato_students')->select('student_code')->where('id', $id)->get()->getRowArray()['student_code'] ?? null;
                $db->table('nato_student_accounts')->insert([
                    'student_id' => $id, 'username' => $code, 'email' => null,
                    'password' => $hash, 'status' => 'active',
                ]);
            }
        }
    }

    /** Normalise incoming user+profile arrays to nato_students columns. */
    private function mapStudent(array $data): array
    {
        if (isset($data['avatar']))      { $data['photo'] = $data['avatar']; }
        if (isset($data['profile_pic'])) { $data['photo'] = $data['profile_pic']; }
        if (isset($data['uid']))         { $data['student_code'] = $data['uid']; }
        return array_intersect_key($data, array_flip($this->studentCols));
    }

    public function toggleStatus(int $id, int $tenantId): string
    {
        $row = $this->db->table('nato_students')->where('id', $id)->where('tenant_id', $tenantId)->get()->getRowArray();
        if (!$row) return '';
        $new = $row['status'] === 'active' ? 'inactive' : 'active';
        $this->db->table('nato_students')->where('id', $id)->update(['status' => $new]);
        return $new;
    }

    public function uploadAvatar(int $id, $file): string
    {
        // E014.3: reject anything that is not a real image before it lands in the
        // web-served uploads dir (same allow-list as TenantModel::uploadLogo).
        if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return '';
        }
        $path = 'uploads/students/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0777, true);
        $fname = 'student_' . $id . '_' . time() . '.' . $file->getExtension();
        $file->move(FCPATH . $path, $fname);
        $p = $path . $fname;
        $this->db->table('nato_students')->where('id', $id)->update(['photo' => $p]);
        return $p;
    }

    // ── Registration links (created_by is a staff nato_users row — unchanged) ─
    public function createRegLink(int $tenantId, int $createdBy, ?string $label, ?int $maxUses, ?string $expiresAt): array
    {
        $token = bin2hex(random_bytes(24));
        $this->db->table('nato_reg_links')->insert([
            'tenant_id' => $tenantId, 'token' => $token, 'label' => $label,
            'max_uses' => $maxUses ?: null, 'expires_at' => $expiresAt ?: null,
            'status' => 'active', 'created_by' => $createdBy,
        ]);
        return ['id' => $this->db->insertID(), 'token' => $token];
    }

    public function getRegLinks(int $tenantId): array
    {
        return $this->db->table('nato_reg_links r')
            ->select('r.*, CONCAT(u.first_name," ",u.last_name) AS created_by_name')
            ->join('nato_users u', 'u.id = r.created_by', 'left')
            ->where('r.tenant_id', $tenantId)
            ->orderBy('r.created_at', 'DESC')
            ->get()->getResultArray();
    }

    public function getRegLinkByToken(string $token): ?array
    {
        $row = $this->db->table('nato_reg_links')->where('token', $token)->where('status', 'active')->get()->getRowArray();
        if (!$row) return null;
        if ($row['expires_at'] && strtotime($row['expires_at']) < time()) return null;
        if ($row['max_uses'] && $row['used_count'] >= $row['max_uses']) return null;
        return $row;
    }

    public function revokeRegLink(int $id, int $tenantId): void
    {
        $this->db->table('nato_reg_links')->where('id', $id)->where('tenant_id', $tenantId)->update(['status' => 'inactive']);
    }

    public function incrementRegLinkUsage(string $token): void
    {
        $this->db->query("UPDATE nato_reg_links SET used_count = used_count + 1 WHERE token = ?", [$token]);
    }

    // ── Stats ─────────────────────────────────────────────────────────────
    public function getStats(int $tenantId): array
    {
        $db = $this->db;
        return [
            'total'     => $db->table('nato_students')->where('tenant_id', $tenantId)->countAllResults(),
            'active'    => $db->table('nato_students')->where('tenant_id', $tenantId)->where('status', 'active')->countAllResults(),
            'pending'   => $db->table('nato_students')->where('tenant_id', $tenantId)->where('status', 'pending')->countAllResults(),
            'inactive'  => $db->table('nato_students')->where('tenant_id', $tenantId)->where('status', 'inactive')->where('archived_at IS NULL', null, false)->countAllResults(), // V5.7.009 KPI filter
            'new'       => $db->table('nato_students')->where('tenant_id', $tenantId)->where('status', 'active')
                              ->where("NOT EXISTS (SELECT 1 FROM nato_enrollments e WHERE e.student_id = nato_students.id AND e.status = 'active')", null, false)->countAllResults(),
            'new_month' => $db->table('nato_students')->where('tenant_id', $tenantId)->where('created_at >=', date('Y-m-01'))->countAllResults(),
            'fees_due'  => (float) ($db->query("SELECT COALESCE(SUM(o.due_amount),0) AS t FROM nato_orders o JOIN nato_students s ON s.id=o.student_id WHERE s.tenant_id=? AND o.status IN ('pending','overdue','partial')", [$tenantId])->getRow()->t ?? 0),
        ];
    }
}
