<?php

use App\Services\RegistrationService;
use App\Services\SchoolProvisioningService;
use App\Services\SignupPromotionService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * "NATOPERA THREE MONTHS FREE" registration campaign (Config\SignupPromotion).
 *
 * Date-rule tests need no database. The provisioning scenarios (A–D) need a THROWAWAY MySQL
 * copy of the schema; they are skipped unless PROMO_TEST_DB=1 is set. Run them like this
 * (never against a live or shared database — the tests create schools):
 *
 *   env BREVO_ENABLED=false BREVO_API_KEY=disabled-in-tests BREVO_SENDER_EMAIL=noreply@invalid.test \
 *       PROMO_TEST_DB=1 database.tests.hostname=127.0.0.1 database.tests.port=3307 \
 *       database.tests.database=zz_promo database.tests.username=root database.tests.password= \
 *       database.tests.DBDriver=MySQLi database.tests.DBPrefix= \
 *       vendor/bin/phpunit tests/unit/SignupPromotionTest.php
 *
 * @internal
 */
final class SignupPromotionTest extends CIUnitTestCase
{
    private function svc(array $over = []): SignupPromotionService
    {
        $cfg = new \Config\SignupPromotion();
        foreach ($over as $k => $v) {
            $cfg->{$k} = $v;
        }
        return new SignupPromotionService($cfg);
    }

    // ── Eligibility window ────────────────────────────────────────────────

    public function testScenarioAEligibleOnDeadlineDay(): void
    {
        $s = $this->svc();
        $this->assertTrue($s->isEligibleSubmission('2027-01-31 00:00:00'));
        $this->assertTrue($s->isEligibleSubmission('2027-01-31 23:59:59'));
        $this->assertTrue($s->isEligibleSubmission('2026-12-01 09:00:00'));
    }

    public function testScenarioBIneligibleAfterDeadline(): void
    {
        $s = $this->svc();
        $this->assertFalse($s->isEligibleSubmission('2027-02-01 00:00:00'));
        $this->assertFalse($s->isEligibleSubmission('2027-02-01 12:00:00'));
        $this->assertFalse($s->isEligibleSubmission('2028-01-15 12:00:00'));
    }

    public function testMissingOrGarbageTimestampIsNeverEligible(): void
    {
        $s = $this->svc();
        $this->assertFalse($s->isEligibleSubmission(null));
        $this->assertFalse($s->isEligibleSubmission(''));
        $this->assertFalse($s->isEligibleSubmission('not a date'));
    }

    public function testDisabledCampaignGrantsNothing(): void
    {
        $s = $this->svc(['enabled' => false]);
        $this->assertFalse($s->isEligibleSubmission('2026-12-15 10:00:00'));
        $this->assertFalse($s->isOpen(new DateTimeImmutable('2026-12-15 10:00:00')));
        $this->assertFalse($s->hasEnded(new DateTimeImmutable('2027-03-01 10:00:00')));
    }

    public function testOptionalStartDateIsALowerBound(): void
    {
        $s = $this->svc(['startDate' => '2026-11-01']);
        $this->assertFalse($s->isEligibleSubmission('2026-10-31 23:59:59'));
        $this->assertTrue($s->isEligibleSubmission('2026-11-01 00:00:00'));
    }

    public function testDeadlineIsJudgedInCampaignTimezone(): void
    {
        $s  = $this->svc();
        $ny = new DateTimeZone('America/New_York');
        // 11:30 PM on Jan 31 in New York is already Feb 1 in UTC — still eligible.
        $this->assertTrue($s->isOpen(new DateTimeImmutable('2027-01-31 23:30:00', $ny)));
        $this->assertTrue($s->isOpen(new DateTimeImmutable('2027-02-01 04:30:00', new DateTimeZone('UTC'))));
        $this->assertFalse($s->isOpen(new DateTimeImmutable('2027-02-01 05:00:01', new DateTimeZone('UTC'))));
        $this->assertTrue($s->hasEnded(new DateTimeImmutable('2027-02-01 00:00:00', $ny)));
        $this->assertSame('January 31, 2027', $s->deadlineLabel());
    }

    public function testInvalidEnvDatesFallBackToTheApprovedDeadline(): void
    {
        putenv('PROMO_END_DATE=2027-13-45');
        $_ENV['PROMO_END_DATE'] = '2027-13-45';
        try {
            $this->assertSame('2027-01-31', (new \Config\SignupPromotion())->endDate);
        } finally {
            putenv('PROMO_END_DATE');
            unset($_ENV['PROMO_END_DATE']);
        }
    }

    // ── Three calendar months, month-end safe ─────────────────────────────

    public function testExpiryIsThreeCalendarMonths(): void
    {
        $s = $this->svc();
        $this->assertSame('2027-03-15 10:20:30', $s->expiryFrom('2026-12-15 10:20:30'));
        $this->assertSame('2027-04-30 09:00:00', $s->expiryFrom('2027-01-31 09:00:00')); // Apr has 30 days
        $this->assertSame('2027-02-28 09:00:00', $s->expiryFrom('2026-11-30 09:00:00')); // not Mar 2
        $this->assertSame('2028-02-29 09:00:00', $s->expiryFrom('2027-11-30 09:00:00')); // leap year
        $this->assertSame('2028-01-15 09:00:00', $s->expiryFrom('2027-10-15 09:00:00')); // year roll-over
    }

    // ── Provisioning scenarios (throwaway DB only) ────────────────────────

    private function needDb(): \CodeIgniter\Database\BaseConnection
    {
        if (getenv('PROMO_TEST_DB') !== '1') {
            $this->markTestSkipped('Set PROMO_TEST_DB=1 and point database.tests.* at a throwaway MySQL copy.');
        }
        // MANDATORY no-real-email guard: non-empty overrides in every place env() reads.
        foreach (['BREVO_ENABLED' => 'false', 'BREVO_API_KEY' => 'disabled-in-tests', 'BREVO_SENDER_EMAIL' => 'noreply@invalid.test'] as $k => $v) {
            putenv("{$k}={$v}");
            $_ENV[$k]    = $v;
            $_SERVER[$k] = $v;
        }
        \CodeIgniter\Config\Factories::reset('config');
        $this->assertFalse((new \App\Libraries\EmailService())->isConfigured(), 'Email must be disabled for these tests');
        $db = db_connect();
        $this->assertStringStartsWith('zz_', $db->getDatabase(), 'Refusing to run against a non-throwaway database');
        return $db;
    }

    /** Insert an APPROVED request with a chosen server-side created_at. */
    private function approvedRequest(\CodeIgniter\Database\BaseConnection $db, string $createdAt): array
    {
        $tag   = substr(bin2hex(random_bytes(4)), 0, 8);
        $email = "promo-test-{$tag}@example.invalid";
        $db->table('nato_school_registration_requests')->insert([
            'reference_code'         => 'ZZP-' . strtoupper($tag),
            'status'                 => 'approved',
            'review_status'          => 'approved',
            'school_name'            => 'ZZ Promo Test ' . $tag,
            'email'                  => $email,
            'admin_email'            => $email,
            'email_normalized'       => $email,
            'school_name_normalized' => 'zz promo test ' . $tag,
            'admin_first_name'       => 'Test',
            'admin_last_name'        => 'Owner',
            'phone_country_code'     => '+1',
            'created_at'             => $createdAt,
            'updated_at'             => $createdAt,
        ]);
        return ['id' => (int) $db->insertID(), 'ref' => 'ZZP-' . strtoupper($tag)];
    }

    private function subFor(\CodeIgniter\Database\BaseConnection $db, string $ref): array
    {
        return $db->table('nato_subscriptions')->where('payment_ref', 'registration:' . $ref)->get()->getResultArray();
    }

    public function testScenarioAProvisionGrantsThreeMonthsOnPromoPlan(): void
    {
        $db  = $this->needDb();
        $req = $this->approvedRequest($db, '2027-01-31 23:59:00');

        $res = (new SchoolProvisioningService())->provision($req['id']);
        $this->assertTrue($res['success'], $res['message']);

        $subs = $this->subFor($db, $req['ref']);
        $this->assertCount(1, $subs);
        $promo = new SignupPromotionService();
        $this->assertSame($promo->planId(), (int) $subs[0]['plan_id']);
        $this->assertSame($promo->expiryFrom($subs[0]['started_at']), $subs[0]['expires_at']);

        $tenant = $db->table('nato_tenants')->where('id', $res['tenantId'])->get()->getRowArray();
        $this->assertSame(substr($subs[0]['expires_at'], 0, 10), $tenant['plan_expires_at']);
        $this->assertSame(1, $db->table('nato_audit_logs')->where('action', 'school_promo_access_granted')
            ->where('entity_id', $req['id'])->countAllResults());
    }

    public function testScenarioBLateRequestFollowsNormalRules(): void
    {
        $db  = $this->needDb();
        $req = $this->approvedRequest($db, '2027-02-01 00:00:30');

        $res = (new SchoolProvisioningService())->provision($req['id']);
        $this->assertTrue($res['success'], $res['message']);

        $subs = $this->subFor($db, $req['ref']);
        $this->assertCount(1, $subs);
        $this->assertSame((int) config('Registration')->provisionPlanId, (int) $subs[0]['plan_id']);
        $this->assertNull($subs[0]['expires_at'], 'No free-period end date for an ineligible school');
        $this->assertSame(0, $db->table('nato_audit_logs')->where('action', 'school_promo_access_granted')
            ->where('entity_id', $req['id'])->countAllResults());
    }

    public function testScenarioCExistingSchoolsAreUntouched(): void
    {
        $db = $this->needDb();
        $snap = static fn () => [
            $db->query('SELECT id, plan_id, started_at, expires_at, status FROM nato_subscriptions WHERE payment_ref IS NULL OR payment_ref NOT LIKE "registration:ZZP-%" ORDER BY id')->getResultArray(),
            $db->query('SELECT id, plan_id, plan_expires_at FROM nato_tenants WHERE name NOT LIKE "ZZ Promo Test%" ORDER BY id')->getResultArray(),
        ];
        $before = $snap();

        $req = $this->approvedRequest($db, '2026-12-20 10:00:00');
        $this->assertTrue((new SchoolProvisioningService())->provision($req['id'])['success']);

        $this->assertSame($before, $snap(), 'Existing tenants and subscriptions must not change');
    }

    public function testScenarioDDuplicateProvisioningCreatesOneEntitlement(): void
    {
        $db  = $this->needDb();
        $req = $this->approvedRequest($db, '2026-12-20 10:00:00');
        $svc = new SchoolProvisioningService();

        $this->assertTrue($svc->provision($req['id'])['success']);
        $second = $svc->provision($req['id']);
        $this->assertFalse($second['success']);

        $this->assertCount(1, $this->subFor($db, $req['ref']));
        $this->assertSame(1, $db->table('nato_tenants')->like('name', 'ZZ Promo Test ' . substr($req['ref'], 4), 'after', true, true)
            ->countAllResults());
    }

    public function testScenarioDDuplicateSubmissionIsRefused(): void
    {
        $db  = $this->needDb();
        $req = $this->approvedRequest($db, '2026-12-20 10:00:00');
        $email = $db->table('nato_school_registration_requests')->select('email')->where('id', $req['id'])
            ->get()->getRow()->email;

        $this->assertTrue((new \App\Services\DuplicateDetectionService())->emailInUse($email));
    }

    public function testBrowserCannotChooseTheSubmissionTime(): void
    {
        $db  = $this->needDb();
        $tag = substr(bin2hex(random_bytes(4)), 0, 8);
        $res = (new RegistrationService())->submitRegistration([
            'school_name'      => 'ZZ Promo Test ' . $tag,
            'email'            => "promo-test-{$tag}@example.invalid",
            'admin_first_name' => 'Test',
            'admin_last_name'  => 'Owner',
            'school_type'      => 'dance',
            // Forged by a client — must be ignored.
            'created_at'       => '2026-12-01 00:00:00',
            'promo_eligible'   => '1',
        ], ['ip' => '127.0.0.1']);
        $this->assertTrue($res['success'], (string) $res['error']);

        $row = $db->table('nato_school_registration_requests')->where('reference_code', $res['reference'])
            ->get()->getRowArray();
        $this->assertLessThan(120, abs(time() - strtotime($row['created_at'])));
        $this->assertArrayNotHasKey('promo_eligible', $row);
    }
}
