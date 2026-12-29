<?php

use App\Libraries\SchoolClock;
use App\Services\ClassService;
use App\Services\SemesterService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * V5.9.624 — every class / semester date rule runs on the SCHOOL's clock.
 *
 * Pure tests always run. Database tests run only against a throwaway zz_ copy:
 *
 *   COPY_TEST_DB=1 database.tests.hostname=127.0.0.1 database.tests.database=zz_copytest \
 *   database.tests.username=root database.tests.DBDriver=MySQLi database.tests.DBPrefix= \
 *   vendor/bin/phpunit tests/unit/SchoolClockTest.php
 *
 * @internal
 */
final class SchoolClockTest extends CIUnitTestCase
{
    private const ZONES = ['Asia/Kolkata', 'America/Chicago', 'America/New_York', 'America/Los_Angeles', 'Pacific/Auckland', 'Pacific/Honolulu'];

    private string $zoneBefore;
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->zoneBefore = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db->transDepth > 0) {
            $this->db->transRollback();
        }
        date_default_timezone_set($this->zoneBefore);
        parent::tearDown();
    }

    private function day(string $zone, string $shift = 'now'): string
    {
        return (new DateTime($shift, new DateTimeZone($zone)))->format('Y-m-d');
    }

    // ── Zone handling (pure) ─────────────────────────────────────────────

    public function testOnlyRealIanaZonesAreAccepted(): void
    {
        $this->assertSame('America/Chicago', SchoolClock::validZone(' America/Chicago '));
        $this->assertSame('Asia/Kolkata', SchoolClock::validZone('Asia/Kolkata'));
        foreach (['', null, 'CST', '-06:00', 'America/Nowhere', "America/Chicago'; DROP"] as $bad) {
            $this->assertSame('', SchoolClock::validZone($bad), var_export($bad, true));
        }
    }

    public function testChicagoSwitchesBetweenCstAndCdtByItself(): void
    {
        $tz = new DateTimeZone('America/Chicago');
        $at = static fn (string $utc) => (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone($tz);
        // Spring forward 2027-03-14: 01:59 CST → 03:00 CDT
        $this->assertSame('2027-03-14 01:59 -06:00', $at('2027-03-14 07:59')->format('Y-m-d H:i P'));
        $this->assertSame('2027-03-14 03:00 -05:00', $at('2027-03-14 08:00')->format('Y-m-d H:i P'));
        // Fall back 2027-11-07: 01:59 CDT → 01:00 CST
        $this->assertSame('2027-11-07 01:59 -05:00', $at('2027-11-07 06:59')->format('Y-m-d H:i P'));
        $this->assertSame('2027-11-07 01:00 -06:00', $at('2027-11-07 07:00')->format('Y-m-d H:i P'));
        // A fixed "CST = UTC-6" would put a summer 11:30 PM class day on the wrong date.
        $this->assertSame('2027-07-02', $at('2027-07-02 05:30')->format('Y-m-d'));                       // 12:30 AM CDT, Jul 2
        $this->assertSame('2027-07-01', (new DateTime('2027-07-02 05:30', new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('-06:00'))->format('Y-m-d'));                                 // fixed offset says Jul 1
    }

    // ── Class + semester status follow the active zone (pure) ────────────

    public function testClassStatusUsesTheSchoolsLocalDate(): void
    {
        foreach (self::ZONES as $zone) {
            date_default_timezone_set($zone);
            $svc = new ClassService();
            $base = ['status' => 'active', 'archived_at' => null];
            $this->assertSame(ClassService::ACTIVE, $svc->deriveStatus($base + ['start_date' => $this->day($zone), 'end_date' => $this->day($zone, '+30 days')]), "$zone: starts today");
            $this->assertSame(ClassService::UPCOMING, $svc->deriveStatus($base + ['start_date' => $this->day($zone, '+1 day'), 'end_date' => $this->day($zone, '+30 days')]), "$zone: starts tomorrow");
            $this->assertSame(ClassService::ACTIVE, $svc->deriveStatus($base + ['start_date' => $this->day($zone, '-30 days'), 'end_date' => $this->day($zone)]), "$zone: ends today");
            $this->assertSame(ClassService::COMPLETED, $svc->deriveStatus($base + ['start_date' => $this->day($zone, '-30 days'), 'end_date' => $this->day($zone, '-1 day')]), "$zone: ended yesterday");
        }
    }

    public function testTheSameClassCanBeActiveInIndiaAndUpcomingInChicago(): void
    {
        $india = $this->day('Asia/Kolkata');
        if ($india === $this->day('America/Chicago')) {
            $this->markTestSkipped('India and Chicago are on the same calendar date right now (true 6:00 AM–6:30 PM UTC).');
        }
        $class = ['status' => 'active', 'archived_at' => null, 'start_date' => $india, 'end_date' => $this->day('Asia/Kolkata', '+30 days')];
        date_default_timezone_set('Asia/Kolkata');
        $this->assertSame(ClassService::ACTIVE, (new ClassService())->deriveStatus($class));
        date_default_timezone_set('America/Chicago');
        $this->assertSame(ClassService::UPCOMING, (new ClassService())->deriveStatus($class));
    }

    public function testNextClassUsesTheSchoolsLocalTimeOfDay(): void
    {
        foreach (['Asia/Kolkata', 'America/Chicago'] as $zone) {
            date_default_timezone_set($zone);
            $now = new DateTime('now', new DateTimeZone($zone));
            if ((int) $now->format('H') === 23 || (int) $now->format('Hi') < 5) {
                continue;   // too close to midnight to place a slot safely on the same day
            }
            $everyDay = 'mon,tue,wed,thu,fri,sat,sun';
            $class = ['status' => 'active', 'archived_at' => null, 'schedule_day' => $everyDay,
                      'start_date' => $this->day($zone, '-10 days'), 'end_date' => $this->day($zone, '+10 days')];
            $svc = new ClassService();
            $later   = $class + ['start_time' => '00:00:00', 'end_time' => (clone $now)->modify('+20 minutes')->format('H:i:s')];
            $earlier = $class + ['start_time' => '00:00:00', 'end_time' => (clone $now)->modify('-3 minutes')->format('H:i:s')];
            $this->assertSame($this->day($zone), $svc->nextSession($later)['date'], "$zone: a slot still running is today's");
            $this->assertSame($this->day($zone, '+1 day'), $svc->nextSession($earlier)['date'], "$zone: a slot that ended moves to tomorrow");
        }
    }

    public function testSemesterStatusUsesTheSchoolsLocalDate(): void
    {
        foreach (self::ZONES as $zone) {
            date_default_timezone_set($zone);
            $svc = new SemesterService();
            $m = new ReflectionProperty(SemesterService::class, 'today');
            $m->setAccessible(true);
            $this->assertSame($this->day($zone), $m->getValue($svc), $zone);
        }
    }

    // ── Wiring (pure) ────────────────────────────────────────────────────

    public function testTheTimezoneIsAppliedBeforeControllersAreBuilt(): void
    {
        $filters = config('Filters');
        $this->assertSame(\App\Filters\SchoolTimezone::class, $filters->aliases['schoolTz']);
        $this->assertContains('schoolTz', $filters->globals['before']);
        $base = file_get_contents(APPPATH . 'Controllers/BaseController.php');
        $this->assertStringContainsString('SchoolClock::applyFromSession()', $base);
        $this->assertStringContainsString('SchoolClock::syncDatabase()', $base);
    }

    public function testBrowserClockIsNotUsedForSchoolDates(): void
    {
        $att = file_get_contents(APPPATH . 'Views/admin/attendance/index.php');
        $this->assertStringContainsString("dt.setUTCDate(dt.getUTCDate()+d)", $att);
        $cal = file_get_contents(APPPATH . 'Views/admin/calendar/index.php');
        $this->assertStringNotContainsString('new Date().toISOString()', $cal);
    }

    // ── PHP and MySQL agree, per school (throwaway DB only) ──────────────

    private function needDb(): void
    {
        if (getenv('COPY_TEST_DB') !== '1') {
            $this->markTestSkipped('Set COPY_TEST_DB=1 and point database.tests.* at a throwaway zz_ MySQL copy.');
        }
        $this->db = db_connect();
        $this->assertStringStartsWith('zz_', $this->db->getDatabase(), 'Refusing to run against a non-throwaway database');
        $this->db->transBegin();
    }

    public function testPhpAndMysqlShareTheSchoolsClock(): void
    {
        $this->needDb();
        $ids = array_map('intval', array_column($this->db->query("SELECT id FROM nato_tenants ORDER BY id LIMIT 2")->getResultArray(), 'id'));
        $this->assertCount(2, $ids);
        $this->db->query("UPDATE nato_tenants SET timezone = 'Asia/Kolkata' WHERE id = ?", [$ids[0]]);
        $this->db->query("UPDATE nato_tenants SET timezone = 'America/Chicago' WHERE id = ?", [$ids[1]]);

        foreach ([$ids[0] => 'Asia/Kolkata', $ids[1] => 'America/Chicago'] as $tenant => $zone) {
            $this->assertSame($zone, SchoolClock::applyForTenant($tenant));
            $this->assertSame($zone, date_default_timezone_get());
            $row = $this->db->query("SELECT CURDATE() d, NOW() n, @@session.time_zone z")->getRow();
            $this->assertSame($this->day($zone), $row->d, "$zone: MySQL CURDATE() is the school's date");
            $this->assertSame((new DateTime('now', new DateTimeZone($zone)))->format('P'), $row->z);
            $this->assertLessThan(5, abs(strtotime($row->n) - time()), "$zone: MySQL NOW() equals PHP's local time");
            $this->assertSame($this->day($zone), SchoolClock::today());
        }
    }

    public function testSchoolsInDifferentZonesStayIndependent(): void
    {
        $this->needDb();
        $ids = array_map('intval', array_column($this->db->query("SELECT id FROM nato_tenants ORDER BY id LIMIT 3")->getResultArray(), 'id'));
        $zones = ['America/Los_Angeles', 'America/New_York', 'Pacific/Auckland'];
        foreach ($ids as $i => $id) {
            $this->db->query("UPDATE nato_tenants SET timezone = ? WHERE id = ?", [$zones[$i], $id]);
        }
        foreach ($ids as $i => $id) {
            $this->assertSame($zones[$i], SchoolClock::applyForTenant($id));
        }
        $this->assertSame($zones[0], SchoolClock::applyForTenant($ids[0]), 'switching back works');
    }

    public function testAMissingOrBrokenZoneFallsBackToTheAppDefault(): void
    {
        $this->needDb();
        $id = (int) $this->db->query("SELECT id FROM nato_tenants ORDER BY id LIMIT 1")->getRow()->id;
        $default = config('App')->appTimezone;
        foreach (['', 'CST', 'Not/AZone'] as $bad) {
            $this->db->query("UPDATE nato_tenants SET timezone = ? WHERE id = ?", [$bad, $id]);
            SchoolClock::applyForTenant(0);            // reset the per-process memo
            $this->assertSame($default, SchoolClock::applyForTenant($id), var_export($bad, true));
        }
        $this->assertSame($default, SchoolClock::zoneFor(999999));
    }
}
