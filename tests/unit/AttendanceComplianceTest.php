<?php

use App\Services\AttendanceComplianceService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * V5.8.400 — the session-counting rules behind the Attendance Summary page.
 *
 * @internal
 */
final class AttendanceComplianceTest extends CIUnitTestCase
{
    private function call(string $method, ...$args)
    {
        $svc = (new ReflectionClass(AttendanceComplianceService::class))->newInstanceWithoutConstructor();
        $m   = new ReflectionMethod($svc, $method);
        $m->setAccessible(true);
        return $m->invoke($svc, ...$args);
    }

    public function testOccurrencesFollowScheduleDays(): void
    {
        // Dec 2026: Sundays 6, 13; Wednesdays 2, 9
        $this->assertSame(['2026-12-02', '2026-12-06', '2026-12-09', '2026-12-13'],
            $this->call('occurrences', 'sun, Wed', '2026-12-01', '2026-12-13'));
    }

    public function testUnknownOrEmptyScheduleHasNoSessions(): void
    {
        $this->assertSame([], $this->call('occurrences', '', '2026-12-01', '2026-12-31'));
        $this->assertSame([], $this->call('occurrences', 'xyz', '2026-12-01', '2026-12-31'));
    }

    public function testScheduleLabel(): void
    {
        $this->assertSame('Mon, Thu · 5:30 PM', $this->call('scheduleLabel', 'mon,thu', '17:30:00'));
    }

    public function testMarkerIsNeverSetFromCli(): void
    {
        // scheduled / CLI jobs have no person behind them
        $this->assertNull(\App\Models\NatoAttendanceModel::currentMarker());
    }

    public function testEveryAttendanceWriterRecordsTheMarker(): void
    {
        // V5.8.500 — every path that writes nato_attendance must set marked_by.
        // V5.9.102 — bulkMark() inserts with raw SQL (ON DUPLICATE KEY) and the
        // student-note action now goes through bulkMark(), so Calendar is the only
        // direct writer left among the controllers.
        $model = file_get_contents(APPPATH . 'Models/NatoAttendanceModel.php');
        $this->assertMatchesRegularExpression('/INSERT INTO nato_attendance\s*\([^)]*marked_by, marked_at\)/', $model);
        $this->assertStringContainsString('$upd[\'marked_by\'] = $markedBy;', $model);
        $this->assertStringContainsString('marked_by = IF(status <> VALUES(status)', file_get_contents(APPPATH . 'Controllers/Admin/Calendar.php'));
        $this->assertStringContainsString('NatoAttendanceModel())->bulkMark(', file_get_contents(APPPATH . 'Controllers/Admin/Students.php'));
        $writers = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Controllers')) as $f) {
            if ($f->isFile() && preg_match("/table\\('nato_attendance'\\)->(insert|update|replace)|(INSERT|REPLACE) INTO nato_attendance|UPDATE nato_attendance/", file_get_contents($f->getPathname()))) {
                $writers[] = str_replace(APPPATH, '', $f->getPathname());
            }
        }
        sort($writers);
        $this->assertSame(['Controllers/Admin/Calendar.php'], $writers,
            'a new direct attendance writer must go through NatoAttendanceModel::bulkMark() (or also set marked_by / marked_at)');
    }

    public function testValidDateIsStrict(): void
    {
        // V5.9.101 (S1) — only a real YYYY-MM-DD ever reaches a query
        $ok = '2026-11-30';
        $this->assertSame($ok, \App\Models\NatoAttendanceModel::validDate($ok));
        $this->assertSame('2028-02-29', \App\Models\NatoAttendanceModel::validDate('2028-02-29'));
        foreach (["2026-11-30' OR '1'='1", '2026-02-30', '2026-13-01', '2026/11/30', '30-11-2026',
                  '2026-11-30 00:00:00', ' 2026-11-30', 'now', '', null, 20261130, ['2026-11-30']] as $bad) {
            $this->assertNull(\App\Models\NatoAttendanceModel::validDate($bad), var_export($bad, true));
        }
    }

    public function testDashboardLinksToTheSummary(): void
    {
        $kpis = file_get_contents(APPPATH . 'Views/admin/dashboard/_kpis.php');
        $this->assertStringContainsString("'url' => 'admin/school-attendance/summary'", $kpis);
        $this->assertStringContainsString("admin/school-attendance/summary", file_get_contents(APPPATH . 'Views/admin/school_dashboard.php'));
    }
}
