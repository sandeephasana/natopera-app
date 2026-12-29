<?php

use App\Models\ClassModel;
use App\Models\SemesterModel;
use App\Services\SemesterService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * V5.9.613–614 — Copy Semester / Copy Class / clone review / setup-gated billing regressions.
 *
 * Pure tests always run. Database tests run ONLY against a throwaway MySQL copy
 * whose name starts with zz_ (same guard as SignupPromotionTest), inside a
 * transaction that is rolled back:
 *
 *   COPY_TEST_DB=1 database.tests.hostname=127.0.0.1 database.tests.database=zz_copytest \
 *   database.tests.username=root database.tests.DBDriver=MySQLi database.tests.DBPrefix= \
 *   vendor/bin/phpunit tests/unit/CopyWorkflowTest.php
 *
 * @internal
 */
final class CopyWorkflowTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private const TENANT = 1;

    // ── Dates follow the copy into the new term (pure) ───────────────────

    public function testClassDatesMoveIntoTheNewTerm(): void
    {
        $c = ['start_date' => '2026-08-16', 'end_date' => '2026-12-20', 'fee_due_date' => '2026-08-07'];
        $out = ClassModel::mapDatesToTerm($c, ['2026-08-01', '2026-12-31'], ['2027-01-01', '2027-07-31']);
        $this->assertSame('2027-01-16', $out['start_date']);   // 15 days after the term starts, as before
        $this->assertSame('2027-07-20', $out['end_date']);     // 11 days before the term ends, as before
        $this->assertSame('2027-01-07', $out['fee_due_date']); // shifted with the start
    }

    public function testSameTermOrMissingDatesLeaveTheClassUnchanged(): void
    {
        $c = ['start_date' => '2026-08-16', 'end_date' => '2026-12-20', 'fee_due_date' => null];
        $this->assertSame($c, ClassModel::mapDatesToTerm($c, ['2026-08-01', '2026-12-31'], ['2026-08-01', '2026-12-31']));
        $this->assertSame($c, ClassModel::mapDatesToTerm($c, [null, null], ['2027-01-01', '2027-07-31']));
        $this->assertSame($c, ClassModel::mapDatesToTerm($c, ['2026-08-01', '2026-12-31'], [null, '2027-07-31']));
        $blank = ['start_date' => null, 'end_date' => null, 'fee_due_date' => null];
        $this->assertSame($blank, ClassModel::mapDatesToTerm($blank, ['2026-08-01', '2026-12-31'], ['2027-01-01', '2027-07-31']));
    }

    public function testDatesAreClampedInsideAShorterTerm(): void
    {
        // Long class copied into a 1-month term: stays inside it, end never before start.
        $c = ['start_date' => '2026-09-15', 'end_date' => '2026-10-01'];
        $out = ClassModel::mapDatesToTerm($c, ['2026-08-01', '2026-12-31'], ['2027-02-01', '2027-02-28']);
        $this->assertGreaterThanOrEqual('2027-02-01', $out['start_date']);
        $this->assertLessThanOrEqual('2027-02-28', $out['end_date']);
        $this->assertGreaterThanOrEqual($out['start_date'], $out['end_date']);
    }

    // ── Source contracts (pure) ──────────────────────────────────────────

    public function testEditFormUsesTheTeamWithLeadFallback(): void
    {
        $src = file_get_contents(APPPATH . 'Controllers/Admin/Classes.php');
        $this->assertStringContainsString("'roster'    => (new \\App\\Services\\ClassDashboardService())->team(\$class", $src);
    }

    public function testSavingNeverBlanksTheLeadWhenTeacherIdIsNotPosted(): void
    {
        $src = file_get_contents(APPPATH . 'Controllers/Admin/Classes.php');
        $this->assertMatchesRegularExpression("/getPost\\('teacher_id'\\) === null\\)\\s*\\{\\s*unset\\(\\\$data\\['teacher_id'\\]\\)/", $src);
    }

    // ── Database scenarios (throwaway DB only) ───────────────────────────

    protected $db;

    private function needDb(): void
    {
        if (getenv('COPY_TEST_DB') !== '1') {
            $this->markTestSkipped('Set COPY_TEST_DB=1 and point database.tests.* at a throwaway zz_ MySQL copy.');
        }
        foreach (['BREVO_ENABLED' => 'false', 'BREVO_API_KEY' => 'disabled-in-tests', 'BREVO_SENDER_EMAIL' => 'noreply@invalid.test'] as $k => $v) {
            putenv("{$k}={$v}");
            $_ENV[$k]    = $v;
            $_SERVER[$k] = $v;
        }
        \CodeIgniter\Config\Factories::reset('config');
        $this->db = db_connect();
        $this->assertStringStartsWith('zz_', $this->db->getDatabase(), 'Refusing to run against a non-throwaway database');
        $this->db->transBegin();
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db->transDepth > 0) {
            $this->db->transRollback();
        }
        parent::tearDown();
    }

    private function n(string $sql, array $b = []): int
    {
        return (int) $this->db->query($sql, $b)->getRow()->n;
    }

    /** A source semester with classes, team rows and active enrollments. */
    private function sourceSemester(): array
    {
        $row = $this->db->query(
            "SELECT s.id, s.location_id, s.start_date, s.end_date FROM nato_semesters s
              WHERE s.tenant_id = ? AND s.location_id IS NOT NULL AND s.start_date IS NOT NULL
                AND EXISTS (SELECT 1 FROM nato_class_teachers t JOIN nato_classes c ON c.id = t.class_id WHERE c.semester_id = s.id)
                AND EXISTS (SELECT 1 FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id = s.id AND e.status = 'active')
              ORDER BY s.id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $this->assertNotNull($row, 'fixture: needs a semester with teams and enrollments');
        return $row;
    }

    private function moneyFingerprint(): string
    {
        return $this->db->query(
            "SELECT CONCAT((SELECT COUNT(*) FROM nato_orders), ':', (SELECT COALESCE(SUM(payable_amount + paid_amount), 0) FROM nato_orders), ':',
                           (SELECT COUNT(*) FROM nato_payments), ':', (SELECT COUNT(*) FROM nato_attendance)) f")->getRow()->f;
    }

    public function testSemesterCopyKeepsLocationTeamAndMovesDatesButSkipsArchived(): void
    {
        $this->needDb();
        $src = $this->sourceSemester();
        // archive one source class: it must stay behind
        $arch = $this->db->query("SELECT id FROM nato_classes WHERE semester_id = ? AND archived_at IS NULL ORDER BY id LIMIT 1", [$src['id']])->getRow()->id;
        $this->db->table('nato_classes')->where('id', $arch)->update(['archived_at' => date('Y-m-d H:i:s')]);

        $live = $this->n("SELECT COUNT(*) n FROM nato_classes WHERE semester_id = ? AND archived_at IS NULL", [$src['id']]);
        $team = $this->n("SELECT COUNT(*) n FROM nato_class_teachers t JOIN nato_classes c ON c.id = t.class_id WHERE c.semester_id = ? AND c.archived_at IS NULL", [$src['id']]);

        $r = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ copy', 'start_date' => '2031-01-01', 'end_date' => '2031-07-31']);
        $this->assertNotNull($r);
        $new = (int) $r['semester_id'];

        $this->assertSame((string) $src['location_id'], (string) $this->db->query("SELECT location_id FROM nato_semesters WHERE id = ?", [$new])->getRow()->location_id);
        $this->assertSame($live, $r['classes'], 'archived class must not be copied');
        $this->assertSame($team, $this->n("SELECT COUNT(*) n FROM nato_class_teachers t JOIN nato_classes c ON c.id = t.class_id WHERE c.semester_id = ?", [$new]), 'every co-teacher/assistant copied');
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE semester_id = ? AND (start_date < '2031-01-01' OR end_date > '2031-07-31')", [$new]), 'class dates inside the new term');
        $this->assertSame(0, $this->n(
            "SELECT COUNT(*) n FROM nato_classes c WHERE c.semester_id = ? AND c.teacher_id IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM nato_class_teachers t WHERE t.class_id = c.id AND t.user_id = c.teacher_id)
               AND EXISTS (SELECT 1 FROM nato_classes o JOIN nato_class_teachers t2 ON t2.class_id = o.id
                            WHERE o.semester_id = ? AND o.name = c.name AND t2.user_id = o.teacher_id)", [$new, $src['id']]), 'lead kept in the team');
    }

    public function testCopyWithStudentsCopiesEnrollmentsOnlyNoMoneyOrAttendance(): void
    {
        $this->needDb();
        $src    = $this->sourceSemester();
        $before = $this->moneyFingerprint();
        $active = $this->n("SELECT COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id JOIN nato_students st ON st.id = e.student_id WHERE c.semester_id = ? AND c.archived_at IS NULL AND e.status = 'active' AND st.status = 'active' AND st.archived_at IS NULL", [$src['id']]);

        $r = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ copy', 'with_students' => true]);
        $this->assertSame($active, $r['students']);
        $this->assertSame($before, $this->moneyFingerprint(), 'no invoice, payment or attendance row is created or changed by a copy');
    }

    public function testSetupCompletionBillsOnceUsingTheReviewedFee(): void
    {
        $this->needDb();
        $src = $this->sourceSemester();
        $r   = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ copy', 'with_students' => true]);
        $new = (int) $r['semester_id'];
        $svc = new SemesterService();
        $svc->beginSetup(self::TENANT, $new);

        $maxOrder     = $this->n("SELECT COALESCE(MAX(id), 0) n FROM nato_orders");
        $ordersBefore = $this->db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS(',', id, payable_amount, paid_amount, status) ORDER BY id)) h FROM nato_orders")->getRow()->h;

        // reviewer changes one class fee during setup
        $cls = $this->db->query("SELECT c.id FROM nato_classes c JOIN nato_enrollments e ON e.class_id = c.id AND e.status = 'active' AND e.discount = 0 WHERE c.semester_id = ? AND c.class_fee > 0 ORDER BY c.id LIMIT 1", [$new])->getRow()->id;
        $this->db->table('nato_classes')->where('id', $cls)->update(['class_fee' => 777]);

        $ids = array_column($this->db->query("SELECT id FROM nato_classes WHERE semester_id = ?", [$new])->getResultArray(), 'id');
        $p = null;
        foreach ($ids as $i => $cid) {
            $p = $svc->markClassReviewed(self::TENANT, (int) $cid, $new);
            if ($i < count($ids) - 1) {
                $this->assertFalse($p['complete']);
                $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ?", [$new]), 'no invoice before setup is complete');
            }
        }
        $this->assertTrue($p['complete']);
        $billable = $this->n("SELECT COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id = ? AND e.status = 'active' AND c.class_fee > 0", [$new]);
        $this->assertSame($billable, (int) $p['billing']['created']);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.class_id = ? AND e.discount = 0 AND o.payable_amount <> 777", [$cls]), 'reviewed fee is the billed fee');
        $this->assertSame(0, $svc->completeSetupBilling(self::TENANT, $new)['created'], 'idempotent — no duplicate invoices');

        $after = $this->db->query("SELECT MD5(GROUP_CONCAT(CONCAT_WS(',', id, payable_amount, paid_amount, status) ORDER BY id)) h FROM nato_orders WHERE id <= ?", [$maxOrder])->getRow()->h;
        $this->assertSame($ordersBefore, $after, 'existing invoices untouched');
    }

    public function testSingleClassCopyBillsOnlyTheCopiedClass(): void
    {
        $this->needDb();
        // target term (not in setup) with an older enrollment that has no invoice
        $other = $this->db->query(
            "SELECT e.id, c.semester_id FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id
               JOIN nato_semesters s ON s.id = c.semester_id
              WHERE e.tenant_id = ? AND e.status = 'active' AND c.class_fee > 0 AND (s.setup_status IS NULL OR s.setup_status = 'complete')
                AND NOT EXISTS (SELECT 1 FROM nato_orders o WHERE o.enrollment_id = e.id AND o.invoice_type = 'class_fee' AND o.status <> 'cancelled')
              ORDER BY e.id DESC LIMIT 1", [self::TENANT])->getRowArray();
        if (! $other) {
            $this->markTestSkipped('fixture: needs an unbilled enrollment in a normal semester');
        }
        $sem = (int) $other['semester_id'];
        $srcClass = $this->db->query("SELECT c.id FROM nato_classes c WHERE c.tenant_id = ? AND c.class_fee > 0 AND EXISTS (SELECT 1 FROM nato_enrollments e WHERE e.class_id = c.id AND e.status = 'active') ORDER BY c.id DESC LIMIT 1", [self::TENANT])->getRow()->id;

        $r = (new ClassModel())->cloneInto((int) $srcClass, self::TENANT, $sem, null, true);
        $this->assertGreaterThan(0, $r['students']);
        $res = (new SemesterService())->completeSetupBilling(self::TENANT, $sem, (int) $r['class_id']);

        $this->assertSame($r['students'], $res['enrollments'], 'only the copied class enrollments are considered');
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders WHERE enrollment_id = ?", [$other['id']]), 'unrelated enrollment not billed by a class copy');
    }

    public function testSingleClassCopyKeepsTeamAndMovesDates(): void
    {
        $this->needDb();
        $cls = $this->db->query("SELECT c.id, c.semester_id FROM nato_classes c JOIN nato_semesters s ON s.id = c.semester_id WHERE c.tenant_id = ? AND s.start_date IS NOT NULL AND c.start_date IS NOT NULL AND (SELECT COUNT(*) FROM nato_class_teachers t WHERE t.class_id = c.id) >= 2 ORDER BY c.id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $this->db->table('nato_semesters')->insert(['tenant_id' => self::TENANT, 'name' => 'ZZ target', 'start_date' => '2031-01-01', 'end_date' => '2031-06-30', 'status' => 'active']);
        $target = (int) $this->db->insertID();

        $r = (new ClassModel())->cloneInto((int) $cls['id'], self::TENANT, $target, null, false);
        $team = fn ($id) => $this->db->query("SELECT GROUP_CONCAT(CONCAT(user_id, ':', role) ORDER BY user_id) g FROM nato_class_teachers WHERE class_id = ?", [$id])->getRow()->g;
        $this->assertSame($team($cls['id']), $team($r['class_id']));
        $copy = $this->db->query("SELECT start_date, end_date FROM nato_classes WHERE id = ?", [$r['class_id']])->getRowArray();
        $this->assertGreaterThanOrEqual('2031-01-01', $copy['start_date']);
        $this->assertLessThanOrEqual('2031-06-30', $copy['end_date']);
    }

    public function testSetupProgressIgnoresArchivedClasses(): void
    {
        $this->needDb();
        $src = $this->sourceSemester();
        $r   = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ copy']);
        $new = (int) $r['semester_id'];
        $svc = new SemesterService();
        $svc->beginSetup(self::TENANT, $new);
        $ids = array_column($this->db->query("SELECT id FROM nato_classes WHERE semester_id = ? ORDER BY id", [$new])->getResultArray(), 'id');
        $this->db->table('nato_classes')->where('id', array_pop($ids))->update(['archived_at' => date('Y-m-d H:i:s')]);
        $p = null;
        foreach ($ids as $cid) {
            $p = $svc->markClassReviewed(self::TENANT, (int) $cid, $new);
        }
        $this->assertTrue($p['complete'], 'an archived class must not block setup completion (and billing)');
    }

    public function testClassTeamFallsBackToTheLeadWhenNoTeamRows(): void
    {
        $this->needDb();
        $c = $this->db->query("SELECT * FROM nato_classes WHERE tenant_id = ? AND teacher_id IS NOT NULL ORDER BY id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $this->db->table('nato_class_teachers')->where('class_id', $c['id'])->delete();
        $team = (new \App\Services\ClassDashboardService())->team($c, self::TENANT);
        $this->assertCount(1, $team);
        $this->assertSame((int) $c['teacher_id'], (int) $team[0]['user_id']);
        $this->assertSame('lead', $team[0]['role']);
    }

    // ── Controller: review save → class page, lead kept ──────────────────

    private function asAdmin(): void
    {
        $u = $this->db->query("SELECT id FROM nato_users WHERE tenant_id = ? AND role = 'school_admin' ORDER BY id LIMIT 1", [self::TENANT])->getRow()->id;
        $_SESSION['user_role'] = 'school_admin';
        $_SESSION['tenant_id'] = self::TENANT;
        $_SESSION['user_id']   = (int) $u;
        $_SESSION['user_name'] = 'ZZ Test';
    }

    private function postFor(array $c): array
    {
        return [
            'name' => $c['name'], 'semester_id' => (string) $c['semester_id'], 'location_id' => (string) $c['location_id'],
            'schedule_day' => array_filter(explode(',', (string) $c['schedule_day'])), 'start_time' => $c['start_time'], 'end_time' => $c['end_time'],
            'class_fee' => $c['class_fee'], 'cc_fee' => $c['cc_fee'], 'late_fee' => $c['late_fee'],
            'start_date' => $c['start_date'], 'end_date' => $c['end_date'], 'fee_due_date' => $c['fee_due_date'], 'description' => $c['description'],
        ];
    }

    private function update(int $id, array $post): \CodeIgniter\Test\TestResponse
    {
        $req = service('incomingrequest', null, false);
        $req->setMethod('post');
        $req->setGlobal('post', $post);
        $req->setGlobal('request', $post);
        return $this->withRequest($req)->controller(\App\Controllers\Admin\Classes::class)->execute('update', $id);
    }

    public function testReviewSaveRedirectsToTheSetupReviewPage(): void
    {
        $this->needDb();
        $this->asAdmin();
        $src = $this->sourceSemester();
        $r   = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ copy']);
        $new = (int) $r['semester_id'];
        (new SemesterService())->beginSetup(self::TENANT, $new);
        $c = $this->db->query("SELECT * FROM nato_classes WHERE semester_id = ? ORDER BY id LIMIT 1", [$new])->getRowArray();

        $res = $this->update((int) $c['id'], $this->postFor($c) + ['review_sem' => (string) $new]);
        $this->assertTrue($res->isRedirect());
        $this->assertStringEndsWith('admin/semesters/setup/' . $new, $res->getRedirectUrl());
        $this->assertSame(1, $this->n("SELECT setup_reviewed n FROM nato_classes WHERE id = ?", [$c['id']]));
    }

    public function testSavingWithoutStaffFieldKeepsTheLead(): void
    {
        $this->needDb();
        $this->asAdmin();
        $c = $this->db->query("SELECT * FROM nato_classes WHERE tenant_id = ? AND teacher_id IS NOT NULL AND archived_at IS NULL ORDER BY id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $this->update((int) $c['id'], $this->postFor($c));   // no instructor_ids, no teacher_id
        $this->assertSame((int) $c['teacher_id'], $this->n("SELECT teacher_id n FROM nato_classes WHERE id = ?", [$c['id']]));
    }

    // ══ V5.9.614 — full review: enrollment, setup-gated billing, moves ════

    public function testSemesterDatesMustBeInOrder(): void
    {
        $f = [\App\Controllers\Admin\Semesters::class, 'dateOrderError'];
        $this->assertNull($f('2027-01-01', '2027-06-30'));
        $this->assertNull($f('2027-01-01', '2027-01-01'));
        $this->assertNull($f('', ''));
        $this->assertSame('The end date cannot be before the start date.', $f('2027-06-30', '2027-01-01'));
        $this->assertNotNull($f('not-a-date', '2027-01-01'));
        foreach (['Semesters.php' => 2, 'AcademicYear.php' => 1] as $file => $min) {
            $this->assertGreaterThanOrEqual($min, substr_count(file_get_contents(APPPATH . 'Controllers/Admin/' . $file), 'dateOrderError($this->request'), $file);
        }
    }

    /** An active student of the school who is not in $classId. */
    private function freeStudent(int $classId): int
    {
        return (int) $this->db->query(
            "SELECT st.id FROM nato_students st WHERE st.tenant_id = ? AND st.status = 'active' AND st.archived_at IS NULL
                AND NOT EXISTS (SELECT 1 FROM nato_enrollments e WHERE e.student_id = st.id AND e.class_id = ?)
              ORDER BY st.id DESC LIMIT 1", [self::TENANT, $classId])->getRow()->id;
    }

    public function testEnrollmentBelongsToItsClassSemesterNotThePostedOne(): void
    {
        $this->needDb();
        $c = $this->db->query(
            "SELECT c.id, c.semester_id, c.location_id FROM nato_classes c JOIN nato_semesters s ON s.id = c.semester_id
              WHERE c.tenant_id = ? AND c.archived_at IS NULL AND (s.setup_status IS NULL OR s.setup_status <> 'pending') ORDER BY c.id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $other = (int) $this->db->query("SELECT id FROM nato_semesters WHERE tenant_id = ? AND id <> ? ORDER BY id LIMIT 1", [self::TENANT, $c['semester_id']])->getRow()->id;
        $st = $this->freeStudent((int) $c['id']);

        $r = (new \App\Models\EnrollmentModel())->enrollMany(self::TENANT, $st, [(int) $c['id']], $other);
        $this->assertCount(1, $r['enrolled']);
        $e = $this->db->query("SELECT semester_id, location_id FROM nato_enrollments WHERE student_id = ? AND class_id = ?", [$st, $c['id']])->getRowArray();
        $this->assertSame((int) $c['semester_id'], (int) $e['semester_id'], 'the class decides the semester, not the page filter');
        $this->assertSame((int) $c['location_id'], (int) $e['location_id']);
    }

    public function testEnrollmentRejectsAnotherSchoolsClass(): void
    {
        $this->needDb();
        $foreign = $this->db->query("SELECT id FROM nato_classes WHERE tenant_id <> ? ORDER BY id DESC LIMIT 1", [self::TENANT])->getRow();
        if (! $foreign) {
            $this->markTestSkipped('fixture: needs a class of another school');
        }
        $st = $this->freeStudent((int) $foreign->id);
        $r  = (new \App\Models\EnrollmentModel())->enrollMany(self::TENANT, $st, [(int) $foreign->id], null);
        $this->assertSame([], $r['enrolled']);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE student_id = ? AND class_id = ?", [$st, $foreign->id]));
    }

    /** A copied semester (no students) in setup review; returns [semesterId, classIds with fee > 0 first]. */
    private function pendingCopy(): array
    {
        $src = $this->sourceSemester();
        $r   = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ pending', 'start_date' => '2031-01-01', 'end_date' => '2031-07-31']);
        $new = (int) $r['semester_id'];
        (new SemesterService())->beginSetup(self::TENANT, $new);
        $ids = array_map('intval', array_column($this->db->query("SELECT id FROM nato_classes WHERE semester_id = ? ORDER BY (class_fee > 0) DESC, id", [$new])->getResultArray(), 'id'));
        return [$new, $ids];
    }

    public function testNoInvoiceWhileSetupIsPendingThenExactlyOneOnCompletion(): void
    {
        $this->needDb();
        [$new, $ids] = $this->pendingCopy();
        $cls = $ids[0];
        $this->assertGreaterThan(0, $this->n("SELECT class_fee n FROM nato_classes WHERE id = ?", [$cls]));
        $st     = $this->freeStudent($cls);
        $before = $this->moneyFingerprint();

        // manual enrollment during setup review → enrolled, NOT billed
        $r = (new \App\Models\EnrollmentModel())->enrollMany(self::TENANT, $st, [$cls], null);
        $this->assertCount(1, $r['enrolled']);
        $eid = $this->n("SELECT id n FROM nato_enrollments WHERE student_id = ? AND class_id = ?", [$st, $cls]);
        $this->assertSame($new, $this->n("SELECT semester_id n FROM nato_enrollments WHERE id = ?", [$eid]));
        $inv = new \App\Models\InvoiceModel();
        $this->assertNull($inv->generateForEnrollment(self::TENANT, $eid));
        $reset = $inv->resetClassFeeForEnrollment(self::TENANT, $eid);
        $this->assertFalse($reset['ok']);
        $this->assertStringContainsString('setup review', $reset['msg']);
        $this->assertSame($before, $this->moneyFingerprint(), 'nothing billed, cancelled or paid while setup is pending');

        // finishing the review bills that enrollment once
        $svc = new SemesterService();
        $p = null;
        foreach ($ids as $cid) {
            $p = $svc->markClassReviewed(self::TENANT, $cid, $new);
        }
        $this->assertTrue($p['complete']);
        $this->assertSame(1, (int) $p['billing']['created']);
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_orders WHERE enrollment_id = ? AND invoice_type = 'class_fee' AND status <> 'cancelled'", [$eid]));
        $this->assertNull($inv->generateForEnrollment(self::TENANT, $eid), 'second call never duplicates');
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_orders WHERE enrollment_id = ?", [$eid]));
    }

    public function testInactiveOrArchivedStudentsAreNotCopied(): void
    {
        $this->needDb();
        $src = $this->sourceSemester();
        $two = $this->db->query(
            "SELECT DISTINCT e.student_id FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id JOIN nato_students st ON st.id = e.student_id
              WHERE c.semester_id = ? AND c.archived_at IS NULL AND e.status = 'active' AND st.status = 'active' AND st.archived_at IS NULL ORDER BY e.student_id LIMIT 2", [$src['id']])->getResultArray();
        $this->assertCount(2, $two, 'fixture: needs two active students in the source semester');
        $this->db->table('nato_students')->where('id', $two[0]['student_id'])->update(['status' => 'inactive']);
        $this->db->table('nato_students')->where('id', $two[1]['student_id'])->update(['archived_at' => date('Y-m-d H:i:s')]);

        $r   = (new SemesterModel())->cloneSemester((int) $src['id'], self::TENANT, ['name' => 'ZZ copy', 'with_students' => true]);
        $new = (int) $r['semester_id'];
        $this->assertGreaterThan(0, $r['students']);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id = ? AND e.student_id IN (?, ?)", [$new, $two[0]['student_id'], $two[1]['student_id']]));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id JOIN nato_students st ON st.id = e.student_id WHERE c.semester_id = ? AND (st.status <> 'active' OR st.archived_at IS NOT NULL)", [$new]));
    }

    public function testArchivingTheLastUnreviewedClassCompletesSetupAndBills(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids] = $this->pendingCopy();
        $st = $this->freeStudent($ids[0]);
        (new \App\Models\EnrollmentModel())->enrollMany(self::TENANT, $st, [$ids[0]], null);
        $last = array_pop($ids);
        $svc  = new SemesterService();
        foreach ($ids as $cid) {
            $p = $svc->markClassReviewed(self::TENANT, $cid, $new);
        }
        $this->assertFalse($p['complete']);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ?", [$new]));

        // the Classes page archive action (the last class has no students)
        $req = service('incomingrequest', null, false);
        $req->setMethod('post');
        $req->setGlobal('post', ['status' => 'archived']);
        $req->setGlobal('request', ['status' => 'archived']);
        $this->withRequest($req)->controller(\App\Controllers\Admin\Classes::class)->execute('setStatus', $last);

        $this->assertNotNull($this->db->query("SELECT archived_at a FROM nato_classes WHERE id = ?", [$last])->getRow()->a);
        $this->assertSame('complete', $this->db->query("SELECT setup_status s FROM nato_semesters WHERE id = ?", [$new])->getRow()->s, 'setup must not stay stuck');
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ? AND o.status <> 'cancelled'", [$new]));
    }

    public function testMovingAClassMovesItsEnrollmentsAndUnblocksTheOldSemester(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids] = $this->pendingCopy();
        $st = $this->freeStudent($ids[0]);
        (new \App\Models\EnrollmentModel())->enrollMany(self::TENANT, $st, [$ids[0]], null);
        $moved = array_pop($ids);
        $st2   = $this->freeStudent($moved);
        (new \App\Models\EnrollmentModel())->enrollMany(self::TENANT, $st2, [$moved], null);
        $svc = new SemesterService();
        foreach ($ids as $cid) {
            $svc->markClassReviewed(self::TENANT, $cid, $new);
        }
        $sem = $this->db->query("SELECT * FROM nato_semesters WHERE id = ?", [$new])->getRowArray();
        $this->db->table('nato_semesters')->insert(['tenant_id' => self::TENANT, 'name' => 'ZZ other term', 'start_date' => $sem['start_date'], 'end_date' => $sem['end_date'], 'location_id' => $sem['location_id'], 'status' => 'active']);
        $target = (int) $this->db->insertID();
        $money  = $this->db->query("SELECT CONCAT((SELECT COUNT(*) FROM nato_payments), ':', (SELECT COUNT(*) FROM nato_attendance)) f")->getRow()->f;

        $c   = $this->db->query("SELECT * FROM nato_classes WHERE id = ?", [$moved])->getRowArray();
        $res = $this->update($moved, ['semester_id' => (string) $target] + $this->postFor($c));
        $this->assertTrue($res->isRedirect());

        $this->assertSame($target, $this->n("SELECT semester_id n FROM nato_classes WHERE id = ?", [$moved]));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE class_id = ? AND (semester_id <> ? OR NOT (location_id <=> ?))", [$moved, $target, $c['location_id']]), 'enrollments follow their class');
        $this->assertSame('complete', $this->db->query("SELECT setup_status s FROM nato_semesters WHERE id = ?", [$new])->getRow()->s, 'old semester no longer waits for the class that left');
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ? AND o.status <> 'cancelled'", [$new]), 'the old semester bills only its own remaining enrollment');
        $this->assertSame($money, $this->db->query("SELECT CONCAT((SELECT COUNT(*) FROM nato_payments), ':', (SELECT COUNT(*) FROM nato_attendance)) f")->getRow()->f);
    }

    public function testTransferIntoASemesterInSetupCancelsTheOldUnpaidInvoiceAndDefersTheNewOne(): void
    {
        $this->needDb();
        [$new, $ids] = $this->pendingCopy();
        // an enrollment in a normal semester with a live, completely unpaid, unclaimed class-fee invoice
        $e = $this->db->query(
            "SELECT e.id, e.student_id, o.id order_id FROM nato_enrollments e JOIN nato_orders o ON o.enrollment_id = e.id AND o.invoice_type = 'class_fee' AND o.status IN ('pending','overdue') AND o.paid_amount = 0
              WHERE e.tenant_id = ? AND e.status = 'active'
                AND NOT EXISTS (SELECT 1 FROM nato_payments p WHERE p.order_id = o.id)
                AND NOT EXISTS (SELECT 1 FROM nato_enrollments x WHERE x.student_id = e.student_id AND x.class_id = ?)
              ORDER BY e.id DESC LIMIT 1", [self::TENANT, $ids[0]])->getRowArray();
        if (! $e) {
            $this->markTestSkipped('fixture: needs an unpaid class-fee invoice');
        }
        $payments = $this->n("SELECT COUNT(*) n FROM nato_payments");
        $this->assertTrue((new \App\Models\EnrollmentModel())->transfer((int) $e['id'], self::TENANT, $ids[0]));
        $inv = new \App\Models\InvoiceModel();
        $r   = $inv->repriceForClassTransfer(self::TENANT, (int) $e['id'], 'Class transfer — test.');

        $this->assertTrue($r['ok']);
        $this->assertTrue($r['deferred']);
        $this->assertSame('cancelled', $this->db->query("SELECT status s FROM nato_orders WHERE id = ?", [$e['order_id']])->getRow()->s);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders WHERE enrollment_id = ? AND status <> 'cancelled'", [$e['id']]), 'no invoice while the new semester is in setup');
        // a plain fee reset (not a transfer) is refused during setup and cancels nothing
        $this->assertFalse($inv->resetClassFeeForEnrollment(self::TENANT, (int) $e['id'])['ok']);

        $svc = new SemesterService();
        foreach ($ids as $cid) {
            $svc->markClassReviewed(self::TENANT, $cid, $new);
        }
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_orders WHERE enrollment_id = ? AND invoice_type = 'class_fee' AND status <> 'cancelled'", [$e['id']]), 'billed once when setup completes');
        $this->assertSame($payments, $this->n("SELECT COUNT(*) n FROM nato_payments"));
    }

    public function testClassCopiedIntoAnotherLocationsSemesterTakesThatLocation(): void
    {
        $this->needDb();
        $cls = $this->db->query(
            "SELECT c.id, c.location_id FROM nato_classes c WHERE c.tenant_id = ? AND c.location_id IS NOT NULL
                AND EXISTS (SELECT 1 FROM nato_enrollments e JOIN nato_students st ON st.id = e.student_id WHERE e.class_id = c.id AND e.status = 'active' AND st.status = 'active' AND st.archived_at IS NULL)
              ORDER BY c.id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $otherLoc = $this->db->query("SELECT id FROM nato_locations WHERE tenant_id = ? AND id <> ? ORDER BY id LIMIT 1", [self::TENANT, $cls['location_id']])->getRow();
        if (! $otherLoc) {
            $this->markTestSkipped('fixture: needs two locations');
        }
        $this->db->table('nato_semesters')->insert(['tenant_id' => self::TENANT, 'name' => 'ZZ other studio', 'start_date' => '2031-01-01', 'end_date' => '2031-06-30', 'location_id' => $otherLoc->id, 'status' => 'active']);
        $target = (int) $this->db->insertID();

        $r = (new ClassModel())->cloneInto((int) $cls['id'], self::TENANT, $target, null, true);
        $this->assertSame((int) $otherLoc->id, $this->n("SELECT location_id n FROM nato_classes WHERE id = ?", [$r['class_id']]));
        $this->assertGreaterThan(0, $r['students']);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE class_id = ? AND (semester_id <> ? OR location_id <> ?)", [$r['class_id'], $target, $otherLoc->id]));
        // the edit form never hides the class's own semester (hidden = silently detached on save)
        $this->assertStringContainsString("(int) (\$class['semester_id'] ?? 0) === (int) \$s['id']) ? ' data-current=\"1\"'", file_get_contents(APPPATH . 'Views/admin/classes/form.php'));
    }

    public function testClassCannotBeCopiedIntoAnotherSchoolsSemester(): void
    {
        $this->needDb();
        $foreign = $this->db->query("SELECT id FROM nato_semesters WHERE tenant_id <> ? ORDER BY id DESC LIMIT 1", [self::TENANT])->getRow();
        if (! $foreign) {
            $this->markTestSkipped('fixture: needs a semester of another school');
        }
        $cls    = $this->n("SELECT id n FROM nato_classes WHERE tenant_id = ? ORDER BY id DESC LIMIT 1", [self::TENANT]);
        $before = $this->n("SELECT COUNT(*) n FROM nato_classes");
        $this->assertNull((new ClassModel())->cloneInto($cls, self::TENANT, (int) $foreign->id, null, true));
        $this->assertSame($before, $this->n("SELECT COUNT(*) n FROM nato_classes"));
    }

    // ══ V5.9.617 — delete an empty class ══════════════════════════════════

    private function postTo(string $method, int $id, array $post = []): \CodeIgniter\Test\TestResponse
    {
        $req = service('incomingrequest', null, false);
        $req->setMethod('post');
        $req->setGlobal('post', $post);
        $req->setGlobal('request', $post);
        return $this->withRequest($req)->controller(\App\Controllers\Admin\Classes::class)->execute($method, $id);
    }

    public function testEmptyClassCanBeDeletedWithItsTeamAndNothingElse(): void
    {
        $this->needDb();
        $this->asAdmin();
        $src = $this->db->query("SELECT c.id, c.semester_id FROM nato_classes c WHERE c.tenant_id = ? AND c.semester_id IS NOT NULL AND (SELECT COUNT(*) FROM nato_class_teachers t WHERE t.class_id = c.id) >= 1 ORDER BY c.id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $new = (int) (new ClassModel())->cloneInto((int) $src['id'], self::TENANT, (int) $src['semester_id'], 'ZZ empty class', false)['class_id'];
        $this->assertGreaterThan(0, $new);
        $this->assertGreaterThan(0, $this->n("SELECT COUNT(*) n FROM nato_class_teachers WHERE class_id = ?", [$new]));
        $money   = $this->moneyFingerprint();
        $classes = $this->n("SELECT COUNT(*) n FROM nato_classes");
        $enr     = $this->n("SELECT COUNT(*) n FROM nato_enrollments");
        $search1 = $this->n("SELECT COUNT(*) n FROM nato_search_index WHERE entity_type = 'class' AND entity_id <> ?", [$new]);

        $res = $this->postTo('delete', $new);
        $this->assertTrue($res->isRedirect());
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$new]));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_class_teachers WHERE class_id = ?", [$new]));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_search_index WHERE entity_type = 'class' AND entity_id = ?", [$new]));
        $this->assertSame($classes - 1, $this->n("SELECT COUNT(*) n FROM nato_classes"), 'only that class');
        $this->assertSame($enr, $this->n("SELECT COUNT(*) n FROM nato_enrollments"));
        $this->assertSame($search1, $this->n("SELECT COUNT(*) n FROM nato_search_index WHERE entity_type = 'class' AND entity_id <> ?", [$new]), 'no other search entry removed');
        $this->assertSame($money, $this->moneyFingerprint());
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_audit_logs WHERE action = 'class_deleted' AND entity_id = ?", [$new]));
    }

    public function testClassWithAnyStudentRecordCannotBeDeleted(): void
    {
        $this->needDb();
        $this->asAdmin();
        // current students
        $withActive = $this->n("SELECT class_id n FROM nato_enrollments WHERE tenant_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [self::TENANT]);
        $this->postTo('delete', $withActive);
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$withActive]));
        // only past students (dropped) — still history, still refused
        $src = $this->db->query("SELECT id, semester_id FROM nato_classes WHERE tenant_id = ? AND semester_id IS NOT NULL ORDER BY id DESC LIMIT 1", [self::TENANT])->getRowArray();
        $new = (int) (new ClassModel())->cloneInto((int) $src['id'], self::TENANT, (int) $src['semester_id'], 'ZZ past students', false)['class_id'];
        $st  = $this->freeStudent($new);
        $this->db->table('nato_enrollments')->insert(['tenant_id' => self::TENANT, 'student_id' => $st, 'class_id' => $new, 'status' => 'dropped', 'enrolled_at' => date('Y-m-d H:i:s')]);
        $this->postTo('delete', $new);
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$new]));
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE class_id = ?", [$new]));
    }

    public function testAnotherSchoolsClassCannotBeDeleted(): void
    {
        $this->needDb();
        $this->asAdmin();
        $foreign = $this->db->query("SELECT c.id FROM nato_classes c WHERE c.tenant_id <> ? AND NOT EXISTS (SELECT 1 FROM nato_enrollments e WHERE e.class_id = c.id) ORDER BY c.id DESC LIMIT 1", [self::TENANT])->getRow();
        if (! $foreign) {
            $this->markTestSkipped('fixture: needs an empty class of another school');
        }
        $this->postTo('delete', (int) $foreign->id);
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$foreign->id]));
    }

    public function testDeletingTheLastUnreviewedClassCompletesSetup(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids] = $this->pendingCopy();
        $last = array_pop($ids);
        $svc  = new SemesterService();
        foreach ($ids as $cid) {
            $svc->markClassReviewed(self::TENANT, $cid, $new);
        }
        $this->postTo('delete', $last);
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$last]));
        $this->assertSame('complete', $this->db->query("SELECT setup_status s FROM nato_semesters WHERE id = ?", [$new])->getRow()->s);
    }

    // ══ V5.9.618 — setup review: delete unwanted copied classes; materials copy ══

    private function semPost(string $method, int $semId, int $classId): \CodeIgniter\Test\TestResponse
    {
        $req = service('incomingrequest', null, false);
        $req->setMethod('post');
        return $this->withRequest($req)->controller(\App\Controllers\Admin\Semesters::class)->execute($method, $semId, $classId);
    }

    /**
     * A source semester with at least 3 classes and students, copied WITH students and put in
     * setup review. Returns [newSemesterId, newClassIds (classes with students first), sourceSemesterId].
     */
    private function pendingCopyWithStudents(): array
    {
        $src = $this->db->query(
            "SELECT s.id FROM nato_semesters s WHERE s.tenant_id = ? AND s.location_id IS NOT NULL AND s.start_date IS NOT NULL
                AND (SELECT COUNT(*) FROM nato_classes c WHERE c.semester_id = s.id AND c.archived_at IS NULL AND c.class_fee > 0) >= 3
                AND (SELECT COUNT(DISTINCT e.class_id) FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id JOIN nato_students st ON st.id = e.student_id
                      WHERE c.semester_id = s.id AND c.archived_at IS NULL AND c.class_fee > 0 AND e.status = 'active' AND st.status = 'active' AND st.archived_at IS NULL) >= 3
              ORDER BY s.id DESC LIMIT 1", [self::TENANT])->getRow();
        if (! $src) {
            $this->markTestSkipped('fixture: needs a semester with 3+ classes that have students');
        }
        $r   = (new SemesterModel())->cloneSemester((int) $src->id, self::TENANT, ['name' => 'ZZ review', 'start_date' => '2031-01-01', 'end_date' => '2031-07-31', 'with_students' => true]);
        $new = (int) $r['semester_id'];
        (new SemesterService())->beginSetup(self::TENANT, $new);
        $ids = array_map('intval', array_column($this->db->query(
            "SELECT c.id FROM nato_classes c WHERE c.semester_id = ? ORDER BY (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id = c.id) > 0 DESC, c.id", [$new])->getResultArray(), 'id'));
        return [$new, $ids, (int) $src->id];
    }

    private function resourceFingerprint(): string
    {
        return $this->db->query("SELECT CONCAT(COUNT(*), ':', COALESCE(SUM(CRC32(CONCAT_WS('|', id, product_id, COALESCE(student_id, 0), status, amount))), 0)) f FROM nato_product_assignments")->getRow()->f;
    }

    public function testSetupReviewDeleteRemovesUnwantedClassesAndUpdatesTheCounts(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids, $src] = $this->pendingCopyWithStudents();
        $svc   = new SemesterService();
        $total = count($ids);
        $this->assertSame(['reviewed' => 0, 'total' => $total, 'remaining' => $total], array_intersect_key($svc->setupProgress(self::TENANT, $new), ['reviewed' => 1, 'total' => 1, 'remaining' => 1]));

        $students     = $this->n("SELECT COUNT(*) n FROM nato_students");
        $studentsHash = $this->db->query("SELECT SUM(CRC32(CONCAT_WS('|', id, status, COALESCE(archived_at, '')))) h FROM nato_students")->getRow()->h;
        $parents      = $this->n("SELECT COUNT(*) n FROM nato_parent_accounts");
        $srcEnr       = $this->db->query("SELECT CONCAT(COUNT(*), ':', SUM(CRC32(CONCAT_WS('|', e.id, e.student_id, e.class_id, e.status)))) f FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id <> ?", [$new])->getRow()->f;
        $money        = $this->moneyFingerprint();
        $resources    = $this->resourceFingerprint();
        $classesElsewhere = $this->n("SELECT COUNT(*) n FROM nato_classes WHERE semester_id <> ? OR semester_id IS NULL", [$new]);

        // delete two unwanted classes (both have students copied forward)
        $gone = [$ids[0], $ids[1]];
        $had  = $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE class_id IN (?, ?)", $gone);
        $this->assertGreaterThan(0, $had);
        foreach ($gone as $i => $cid) {
            $res = $this->semPost('deleteSetupClass', $new, $cid);
            $this->assertTrue($res->isRedirect());
            $this->assertStringEndsWith('admin/semesters/setup/' . $new, $res->getRedirectUrl());
            $p = $svc->setupProgress(self::TENANT, $new);
            $this->assertSame($total - ($i + 1), $p['total'], 'deleted classes leave the review total');
            $this->assertSame($total - ($i + 1), $p['remaining']);
            $this->assertSame(0, $p['reviewed']);
        }
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id IN (?, ?)", $gone));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE class_id IN (?, ?)", $gone), 'only that class\'s enrollments go');
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_class_teachers WHERE class_id IN (?, ?)", $gone));
        $this->assertSame(2, $this->n("SELECT COUNT(*) n FROM nato_audit_logs WHERE action = 'class_deleted' AND entity_id IN (?, ?)", $gone));

        // nothing else moved
        $this->assertSame($students, $this->n("SELECT COUNT(*) n FROM nato_students"), 'student accounts kept');
        $this->assertSame($studentsHash, $this->db->query("SELECT SUM(CRC32(CONCAT_WS('|', id, status, COALESCE(archived_at, '')))) h FROM nato_students")->getRow()->h);
        $this->assertSame($parents, $this->n("SELECT COUNT(*) n FROM nato_parent_accounts"), 'parent accounts kept');
        $this->assertSame($srcEnr, $this->db->query("SELECT CONCAT(COUNT(*), ':', SUM(CRC32(CONCAT_WS('|', e.id, e.student_id, e.class_id, e.status)))) f FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id <> ?", [$new])->getRow()->f, 'enrollments of every other semester untouched');
        $this->assertSame($classesElsewhere, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE semester_id <> ? OR semester_id IS NULL", [$new]));
        $this->assertSame($money, $this->moneyFingerprint(), 'no invoice, payment or attendance changed');
        $this->assertSame($resources, $this->resourceFingerprint(), 'School Resource assignments unchanged');

        // review what is left → setup completes; invoices only for the remaining classes
        $left = array_slice($ids, 2);
        $p = null;
        foreach ($left as $i => $cid) {
            $p = $svc->markClassReviewed(self::TENANT, $cid, $new);
            if ($i < count($left) - 1) {
                $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ?", [$new]), 'no invoice before the last review');
            }
        }
        $this->assertTrue($p['complete'], 'deleted classes do not block completion');
        $this->assertSame(count($left), $p['total']);
        $billable = $this->n("SELECT COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id = ? AND e.status = 'active' AND c.class_fee > 0", [$new]);
        $this->assertGreaterThan(0, $billable);
        $this->assertSame($billable, (int) $p['billing']['created']);
        $this->assertSame($billable, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ? AND o.status <> 'cancelled'", [$new]));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM (SELECT enrollment_id FROM nato_orders WHERE enrollment_id IS NOT NULL AND invoice_type = 'class_fee' AND status <> 'cancelled' AND enrollment_id IN (SELECT id FROM nato_enrollments WHERE semester_id = ?) GROUP BY enrollment_id HAVING COUNT(*) > 1) x", [$new]), 'no duplicate invoices');
        $this->assertSame(0, (new SemesterService())->completeSetupBilling(self::TENANT, $new)['created']);
    }

    public function testDeletingTheLastUnreviewedClassInReviewCompletesSetupAndBillsTheRest(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids] = $this->pendingCopyWithStudents();
        $last = array_pop($ids);
        $svc  = new SemesterService();
        foreach ($ids as $cid) {
            $svc->markClassReviewed(self::TENANT, $cid, $new);
        }
        $this->assertSame('pending', $this->db->query("SELECT setup_status s FROM nato_semesters WHERE id = ?", [$new])->getRow()->s);
        $this->semPost('deleteSetupClass', $new, $last);
        $this->assertSame('complete', $this->db->query("SELECT setup_status s FROM nato_semesters WHERE id = ?", [$new])->getRow()->s);
        $billable = $this->n("SELECT COUNT(*) n FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id = ? AND e.status = 'active' AND c.class_fee > 0", [$new]);
        $this->assertSame($billable, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.semester_id = ?", [$new]));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_orders o JOIN nato_enrollments e ON e.id = o.enrollment_id WHERE e.class_id = ?", [$last]), 'nothing billed for the deleted class');
    }

    public function testSetupReviewDeleteIsBlockedByInvoicesOrAttendance(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids] = $this->pendingCopyWithStudents();
        $e = $this->db->query("SELECT id, student_id FROM nato_enrollments WHERE class_id = ? LIMIT 1", [$ids[0]])->getRowArray();

        // an invoice on one of the class's enrollments
        $this->db->table('nato_orders')->insert(['tenant_id' => self::TENANT, 'student_id' => $e['student_id'], 'enrollment_id' => $e['id'], 'bill_id' => 'ZZ-TEST-1', 'invoice_type' => 'class_fee', 'payable_amount' => 10, 'paid_amount' => 0, 'status' => 'pending']);
        $this->semPost('deleteSetupClass', $new, $ids[0]);
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$ids[0]]), 'invoice blocks deletion');
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_orders WHERE bill_id = 'ZZ-TEST-1'"));
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_enrollments WHERE id = ?", [$e['id']]));

        // attendance in another class of the new semester
        $e2 = $this->db->query("SELECT id, student_id FROM nato_enrollments WHERE class_id = ? LIMIT 1", [$ids[1]])->getRowArray();
        $this->db->table('nato_attendance')->insert(['tenant_id' => self::TENANT, 'student_id' => $e2['student_id'], 'class_id' => $ids[1], 'enrollment_id' => $e2['id'], 'attended_date' => '2031-01-10', 'status' => 'present', 'created_at' => date('Y-m-d H:i:s')]);
        $this->semPost('deleteSetupClass', $new, $ids[1]);
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$ids[1]]), 'attendance blocks deletion');
        $this->assertSame(1, $this->n("SELECT COUNT(*) n FROM nato_attendance WHERE class_id = ?", [$ids[1]]));
    }

    public function testSetupReviewDeleteRefusesOriginalOtherSemesterAndOtherSchoolClasses(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids, $src] = $this->pendingCopyWithStudents();
        $classes = $this->n("SELECT COUNT(*) n FROM nato_classes");
        $enr     = $this->n("SELECT COUNT(*) n FROM nato_enrollments");
        $orig    = $this->n("SELECT id n FROM nato_classes WHERE semester_id = ? ORDER BY id LIMIT 1", [$src]);

        $this->semPost('deleteSetupClass', $new, $orig);        // an original class, through the new semester's page
        $this->semPost('deleteSetupClass', $src, $orig);        // …and through its own semester (not in setup review)
        $foreign = $this->db->query("SELECT id, semester_id FROM nato_classes WHERE tenant_id <> ? ORDER BY id DESC LIMIT 1", [self::TENANT])->getRowArray();
        if ($foreign) {
            $this->semPost('deleteSetupClass', $new, (int) $foreign['id']);                                  // another school's class
            $this->semPost('deleteSetupClass', (int) ($foreign['semester_id'] ?: 999999), (int) $foreign['id']);   // another school's semester
        }
        // once setup is complete the page can no longer delete
        $this->db->table('nato_semesters')->where('id', $new)->update(['setup_status' => 'complete']);
        $this->semPost('deleteSetupClass', $new, $ids[0]);

        $this->assertSame($classes, $this->n("SELECT COUNT(*) n FROM nato_classes"), 'nothing was deleted');
        $this->assertSame($enr, $this->n("SELECT COUNT(*) n FROM nato_enrollments"));
        $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_audit_logs WHERE action = 'class_deleted' AND description LIKE '%ZZ review%'"));
    }

    public function testMaterialsAreCopiedOnceAndSharedFilesSurviveADelete(): void
    {
        $this->needDb();
        $this->asAdmin();
        [$new, $ids, $src] = $this->pendingCopyWithStudents();   // warms fixtures; a second copy below carries the materials
        $srcClass = $this->n("SELECT id n FROM nato_classes WHERE semester_id = ? AND archived_at IS NULL ORDER BY id LIMIT 1", [$src]);

        $dir = FCPATH . 'uploads/workfiles/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = 'zz_test_material_' . bin2hex(random_bytes(5)) . '.txt';
        $url  = 'uploads/workfiles/' . $name;
        file_put_contents($dir . $name, 'test');
        try {
            $this->db->table('nato_work_files')->insertBatch([
                ['tenant_id' => self::TENANT, 'class_id' => $srcClass, 'title' => 'ZZ sheet', 'file_url' => $url, 'file_type' => 'document', 'file_size' => 4, 'status' => 1, 'created_at' => date('Y-m-d H:i:s')],
                ['tenant_id' => self::TENANT, 'class_id' => $srcClass, 'title' => 'ZZ link', 'file_url' => 'https://example.invalid/zz-video', 'file_type' => 'video', 'file_size' => 0, 'status' => 1, 'created_at' => date('Y-m-d H:i:s')],
                ['tenant_id' => self::TENANT, 'class_id' => $srcClass, 'title' => 'ZZ hidden', 'file_url' => 'uploads/workfiles/zz_hidden.txt', 'file_type' => 'document', 'file_size' => 1, 'status' => 0, 'created_at' => date('Y-m-d H:i:s')],
            ]);
            $resources = $this->resourceFingerprint();
            $money     = $this->moneyFingerprint();

            // semester copy carries the two ACTIVE materials of that class, not the hidden one
            $r    = (new SemesterModel())->cloneSemester($src, self::TENANT, ['name' => 'ZZ materials', 'start_date' => '2032-01-01', 'end_date' => '2032-07-31']);
            $sem2 = (int) $r['semester_id'];
            (new SemesterService())->beginSetup(self::TENANT, $sem2);
            $copy = $this->n("SELECT c.id n FROM nato_classes c WHERE c.semester_id = ? AND EXISTS (SELECT 1 FROM nato_work_files w WHERE w.class_id = c.id AND w.file_url = ?)", [$sem2, $url]);
            $this->assertGreaterThan(0, $copy);
            $this->assertSame(2, $this->n("SELECT COUNT(*) n FROM nato_work_files WHERE class_id = ?", [$copy]));
            $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_work_files WHERE class_id = ? AND title = 'ZZ hidden'", [$copy]));
            $this->assertSame(2, $this->n("SELECT COUNT(*) n FROM nato_work_files w JOIN nato_classes c ON c.id = w.class_id WHERE c.semester_id = ?", [$sem2]), 'only that class got them');
            // running the copy again never doubles a material; single-class copy carries them too
            $this->assertSame(0, (new ClassModel())->copyMaterials($srcClass, $copy, self::TENANT));
            $single = (int) (new ClassModel())->cloneInto($srcClass, self::TENANT, $sem2, 'ZZ single', false)['class_id'];
            $this->assertSame(2, $this->n("SELECT COUNT(*) n FROM nato_work_files WHERE class_id = ?", [$single]));
            $this->assertSame($resources, $this->resourceFingerprint(), 'School Resources are never copied');
            $this->assertSame($money, $this->moneyFingerprint());

            // deleting the copied class removes ITS material rows only; the shared file stays
            $this->semPost('deleteSetupClass', $sem2, $copy);
            $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_classes WHERE id = ?", [$copy]));
            $this->assertSame(0, $this->n("SELECT COUNT(*) n FROM nato_work_files WHERE class_id = ?", [$copy]));
            $this->assertSame(3, $this->n("SELECT COUNT(*) n FROM nato_work_files WHERE class_id = ?", [$srcClass]), 'source materials untouched');
            $this->assertSame(2, $this->n("SELECT COUNT(*) n FROM nato_work_files WHERE class_id = ?", [$single]));
            $this->assertFileExists($dir . $name, 'a file another class still uses is kept');
            $this->assertSame($resources, $this->resourceFingerprint());

            // the file goes only when the LAST reference is removed
            $this->semPost('deleteSetupClass', $sem2, $single);
            $this->assertFileExists($dir . $name, 'the source class still uses it');
            $this->db->table('nato_work_files')->where('class_id', $srcClass)->where('file_url', $url)->delete();
            $this->assertTrue((new ClassModel())->unlinkMaterialIfUnused($url));
            $this->assertFileDoesNotExist($dir . $name);
        } finally {
            @unlink($dir . $name);
        }
    }
}
