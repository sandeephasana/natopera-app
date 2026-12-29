<?php

namespace App\Services;

/**
 * AffiliateBillingCalculator — V5.6.000.
 *
 * The single place that turns a billing SETTING into the amount for one month.
 * Both generators (the `affiliate-billing:generate` command and
 * Admin\AffiliateBilling::generate()) call this, so the CLI and the button can
 * never disagree about what an affiliate owes.
 *
 * Methods are STANDALONE by design — billing_type is one ENUM value and
 * uq_school_affiliate allows exactly one settings row per affiliate. Combining
 * methods is deliberately NOT supported here.
 *
 * 'custom' never reaches this class: a custom invoice is a manual one-off
 * created by Admin\AffiliateBilling::createManualInvoice() with
 * invoice_kind='manual', and the generator only ever reads settings rows.
 */
class AffiliateBillingCalculator
{
    /**
     * Amount due for ONE billing month.
     *
     * @param array $setting      a nato_affiliate_billing_settings row
     * @param int   $studentCount live count of the affiliate's active students
     * @param int   $periodIndex  1-based month of the contract (1 = first month)
     *
     * @return array{amount:float, skip:bool, reason:?string, semester_total:float}
     */
    public function monthlyAmount(array $setting, int $studentCount, int $periodIndex): array
    {
        $months = $this->contractMonths($setting);
        $type   = (string) $setting['billing_type'];

        switch ($type) {
            case 'per_student':
                // V6.0.000 — SEMESTER students × rate. The count comes from the
                // semester's enrolments, not a live all-students count, and the
                // number of invoices comes from the semester length. Caller-passed
                // $studentCount is only a fallback when no semester is configured.
                $bd = $this->semesterBreakdown($setting);
                if ($bd['ok']) {
                    // V6.2.000 — hand back the count ACTUALLY used so the invoice
                    // snapshot matches its own amount. Previously the generator
                    // stored a separately-computed live count (43) beside an
                    // amount derived from the semester count (39 × $15 = $585).
                    return ['amount' => $bd['monthly'], 'skip' => false, 'reason' => null,
                            'semester_total' => $bd['semester_total'],
                            'students' => $bd['students'], 'months' => $bd['months'],
                            'revenue' => 0.0,
                            // V6.8.000 — the EXACT semester used, so the generator can snapshot it.
                            'semester' => $bd['semester'] ?? null];
                }
                $amount = round($studentCount * (float) $setting['rate_per_student'], 2);
                return ['amount' => $amount, 'skip' => false, 'reason' => null,
                        'semester_total' => round($amount * $months, 2),
                        'students' => $studentCount, 'months' => $months, 'revenue' => 0.0];

            case 'percent_revenue':
                // V6.0.000 — revenue is the SEMESTER's gross billed total, found
                // through the order's enrolment, and is always recomputed here so
                // a stale or tampered revenue_amount can never reach an invoice.
                // Split across the SEMESTER's months with remainder absorption.
                $bd = $this->semesterBreakdown($setting);
                if ($bd['ok']) {
                    return ['amount' => $this->split($bd['semester_total'], $bd['months'], $periodIndex),
                            'skip' => false, 'reason' => null, 'semester_total' => $bd['semester_total'],
                            'students' => $bd['students'], 'months' => $bd['months'],
                            'revenue' => $bd['revenue'],
                            // V6.8.000 — the EXACT semester used, so the generator can snapshot it.
                            'semester' => $bd['semester'] ?? null];
                }
                return ['amount' => 0.0, 'skip' => true,
                        'reason' => $bd['reason'] ?? 'no semester revenue', 'semester_total' => 0.0,
                        'students' => 0, 'months' => 0, 'revenue' => 0.0];

            case 'fixed':
                $total = round((float) $setting['fixed_amount'], 2);
                if (($setting['fixed_mode'] ?? 'split') === 'one_time') {
                    // Charged once, in the FIRST contract month only — never divided.
                    // students are not part of Fixed billing: snapshot 0 rather
                    // than a roster count the amount never used.
                    return $periodIndex === 1
                        ? ['amount' => $total, 'skip' => false, 'reason' => null, 'semester_total' => $total,
                           'students' => 0, 'months' => $months, 'revenue' => 0.0]
                        : ['amount' => 0.0, 'skip' => true,
                           'reason' => 'one-time fixed fee already billed in month 1',
                           'semester_total' => $total,
                           'students' => 0, 'months' => $months, 'revenue' => 0.0];
                }
                return ['amount' => $this->split($total, $months, $periodIndex),
                        'skip' => false, 'reason' => null, 'semester_total' => $total,
                        'students' => 0, 'months' => $months, 'revenue' => 0.0];

            default:
                return ['amount' => 0.0, 'skip' => true,
                        'reason' => 'billing type "' . $type . '" is not auto-generated',
                        'semester_total' => 0.0, 'students' => 0, 'months' => 0, 'revenue' => 0.0];
        }
    }

    /**
     * V5.8.000 — the affiliate's GENERATED revenue for a contract period.
     *
     * Revenue is what the affiliate BILLED its own students, not what it
     * collected, so this sums nato_orders.payable_amount and never touches
     * paid_amount or nato_payments. cancelled/refunded are excluded — the same
     * predicate AnalyticsModel::getRevenueSummary() already uses for "billed",
     * reused deliberately so the app has one definition of revenue.
     *
     * NOT nato_affiliate_billing_invoices: those are the school's invoices TO
     * the affiliate, and billing a percentage of them would be circular.
     *
     * created_at is the basis — "invoices generated during the period". The end
     * date is exclusive-next-day so the whole final day is included whatever
     * time the invoice was created.
     */
    public function revenue(int $affiliateId, ?string $start, ?string $end): float
    {
        if ($affiliateId < 1 || empty($start) || empty($end)) {
            return 0.0;
        }
        $s = date('Y-m-d 00:00:00', strtotime($start));
        $e = date('Y-m-d 00:00:00', strtotime($end . ' +1 day'));

        $row = db_connect()->table('nato_orders')
            ->selectSum('payable_amount', 'revenue')
            ->where('tenant_id', $affiliateId)
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->where('created_at >=', $s)
            ->where('created_at <',  $e)
            ->get()->getRowArray();

        return round((float) ($row['revenue'] ?? 0), 2);
    }

    /** Billing types whose period comes from the SEMESTER, not contract dates. */
    public const SEMESTER_TYPES = ['per_student', 'percent_revenue'];

    /**
     * V6.0.000 — the semester that governs an affiliate's billing.
     *
     * Reuses SemesterService::prioritySemester(), the same resolver the dashboard,
     * finance screens and the affiliate page already use (priority flag, else the
     * first derived-Active semester, never archived). No second notion of
     * "current semester" is introduced.
     */
    public function semesterFor(int $affiliateId): ?array
    {
        return $affiliateId > 0 ? (new SemesterService())->prioritySemester($affiliateId) : null;
    }

    /**
     * V6.0.000 — students billed under a semester.
     *
     * The application's existing student↔semester relationship is
     * nato_enrollments(semester_id, student_id). DISTINCT because a student
     * enrolled in two classes of the same semester is still one student.
     */
    public function semesterStudents(int $affiliateId, int $semesterId): int
    {
        if ($affiliateId < 1 || $semesterId < 1) {
            return 0;
        }
        // V6.2.000 — ACTIVE students only. Both statuses must be active: the
        // enrolment (still enrolled in this semester) AND the student record
        // (not inactive/graduated/archived). Counting either alone overstates
        // the billable roster — the affiliate has 47 students, 43 active, but
        // only 39 actively enrolled in the semester.
        $row = db_connect()->query(
            "SELECT COUNT(DISTINCT e.student_id) AS n
               FROM nato_enrollments e
               JOIN nato_students s ON s.id = e.student_id
              WHERE e.tenant_id = ? AND e.semester_id = ?
                AND e.status = 'active' AND s.status = 'active'",
            [$affiliateId, $semesterId]
        )->getRow();

        return (int) ($row->n ?? 0);
    }

    /**
     * V6.0.000 — gross billed revenue for a semester.
     *
     * Semester membership comes from the ORDER'S ENROLMENT
     * (nato_orders.enrollment_id → nato_enrollments.semester_id), never from
     * created_at: semester fees are commonly raised in advance, so a created_at
     * window silently drops them. This is the same join InvoiceModel::getStats()
     * uses for the affiliate page's "Total Billed", so the two always agree.
     *
     * payable_amount only; cancelled/refunded excluded; paid_amount and
     * nato_payments are never consulted.
     */
    public function semesterRevenue(int $affiliateId, int $semesterId): float
    {
        if ($affiliateId < 1 || $semesterId < 1) {
            return 0.0;
        }
        $stats = (new \App\Models\InvoiceModel())->getStats($affiliateId, $semesterId);
        return round((float) $stats['total_billed'], 2);
    }

    /** Inclusive month span of a semester (Sep 1 → Nov 30 = 3). */
    public function semesterMonths(?array $semester): int
    {
        $m = $this->monthsBetween($semester['start_date'] ?? null, $semester['end_date'] ?? null);
        return $m ?? 1;
    }

    /**
     * V6.0.000 — every figure a semester-billed setting needs, computed
     * server-side. Nothing here trusts a posted value.
     *
     * @return array{semester:?array, months:int, students:int, revenue:float,
     *               percent:float, semester_total:float, monthly:float, ok:bool, reason:?string}
     */
    public function semesterBreakdown(array $setting): array
    {
        $affiliateId = (int) ($setting['affiliate_id'] ?? 0);
        $type        = (string) ($setting['billing_type'] ?? '');
        $sem         = $this->semesterFor($affiliateId);

        $out = ['semester' => $sem, 'months' => 0, 'students' => 0, 'revenue' => 0.0,
                'percent' => (float) ($setting['percent_rate'] ?? 0),
                'semester_total' => 0.0, 'monthly' => 0.0, 'ok' => false, 'reason' => null];

        if (!$sem) {
            $out['reason'] = 'no active semester for this affiliate';
            return $out;
        }
        $out['months']   = $this->semesterMonths($sem);
        $out['students'] = $this->semesterStudents($affiliateId, (int) $sem['id']);

        if ($type === 'per_student') {
            $out['monthly']        = round($out['students'] * (float) ($setting['rate_per_student'] ?? 0), 2);
            $out['semester_total'] = round($out['monthly'] * $out['months'], 2);
            $out['ok'] = true;
            return $out;
        }

        if ($type === 'percent_revenue') {
            $out['revenue']        = $this->semesterRevenue($affiliateId, (int) $sem['id']);
            $out['semester_total'] = round($out['revenue'] * $out['percent'] / 100, 2);
            $out['monthly']        = $out['months'] > 0 ? round($out['semester_total'] / $out['months'], 2) : 0.0;
            $out['ok'] = true;
            return $out;
        }

        $out['reason'] = 'billing type does not use the semester period';
        return $out;
    }

    /**
     * V5.9.003 — the revenue figure a setting should bill against, plus how it
     * was scoped, so the UI can say which window it used.
     *
     * Why this exists: the affiliate page's "Total Billed" comes from
     * InvoiceModel::getStats(), which scopes by the SEMESTER an invoice's
     * enrolment belongs to. revenue() scopes by the invoice's created_at. Those
     * are different questions and gave different answers ($13,560 vs $660 for
     * affiliate 4), and with no contract dates saved revenue() had no window at
     * all and returned $0 — which is what made the form look broken.
     *
     * Resolution: contract dates win when they are set (that IS the contract
     * period, and it is what invoice generation bills on). With no dates, fall
     * back to the ongoing semester using the SAME getStats() the affiliate page
     * uses, so the two screens agree instead of showing $0.
     *
     * @return array{revenue:float, scope:string, label:string}
     */
    public function revenueForSetting(array $setting): array
    {
        $affiliateId = (int) ($setting['affiliate_id'] ?? 0);
        $start = $setting['contract_start'] ?? null;
        $end   = $setting['contract_end']   ?? null;

        if ($affiliateId < 1) {
            return ['revenue' => 0.0, 'scope' => 'none', 'label' => 'no affiliate selected'];
        }

        // 1. A configured contract period is authoritative — this is what
        //    invoice generation bills on (created_at inside the window).
        if (!empty($start) && !empty($end)) {
            return [
                'revenue' => $this->revenue($affiliateId, $start, $end),
                'scope'   => 'contract',
                'label'   => 'invoices raised ' . date('d M Y', strtotime($start))
                             . ' – ' . date('d M Y', strtotime($end)),
            ];
        }

        // 2. No contract set yet → show the ongoing semester's billed total, the
        //    same figure and source as the affiliate page's "Total Billed".
        $sem = (new SemesterService())->prioritySemester($affiliateId);
        if ($sem) {
            $stats = (new \App\Models\InvoiceModel())->getStats($affiliateId, (int) $sem['id']);
            return [
                'revenue' => round((float) $stats['total_billed'], 2),
                'scope'   => 'semester',
                'label'   => 'billed in ' . $sem['name'] . ' — set contract dates to bill on a contract period',
            ];
        }

        // 3. Nothing to scope by → everything billed, cancelled/refunded aside.
        $stats = (new \App\Models\InvoiceModel())->getStats($affiliateId, null);
        return [
            'revenue' => round((float) $stats['total_billed'], 2),
            'scope'   => 'all',
            'label'   => 'all invoices — no contract dates or active semester',
        ];
    }

    /**
     * Percentage-of-revenue figures for a setting, computed server-side.
     *
     * @return array{revenue:float, percent:float, semester_total:float, months:int, monthly:float}
     */
    public function percentBreakdown(array $setting): array
    {
        $res     = $this->revenueForSetting($setting);
        $revenue = $res['revenue'];
        $percent = (float) ($setting['percent_rate'] ?? 0);
        $months  = $this->contractMonths($setting);
        $total   = round($revenue * $percent / 100, 2);

        return [
            'revenue'        => $revenue,
            'scope'          => $res['scope'],
            'scope_label'    => $res['label'],
            'percent'        => $percent,
            'semester_total' => $total,
            'months'         => $months,
            'monthly'        => $months > 0 ? round($total / $months, 2) : 0.0,
        ];
    }

    /**
     * V5.7.000 — how many billing months this contract covers.
     *
     * The DATES are authoritative: Sep 1 → Nov 30 is 3 months, inclusive of both
     * end months. contract_months is only a fallback for a legacy row that has
     * no dates, so a stale month count can never silently divide by the wrong
     * number. saveSetting() rejects a mismatch rather than guessing.
     */
    public function contractMonths(array $setting): int
    {
        // V6.0.000 — Per Student and Percentage of Revenue are billed over the
        // SEMESTER; contract dates do not define their period.
        if (in_array($setting['billing_type'] ?? '', self::SEMESTER_TYPES, true)) {
            $sem = $this->semesterFor((int) ($setting['affiliate_id'] ?? 0));
            if ($sem) {
                return $this->semesterMonths($sem);
            }
        }
        $derived = $this->monthsBetween($setting['contract_start'] ?? null, $setting['contract_end'] ?? null);
        if ($derived !== null) {
            return $derived;
        }
        return max(1, (int) ($setting['contract_months'] ?? 0));
    }

    /** Inclusive month span between two dates, or null when either is missing. */
    public function monthsBetween(?string $start, ?string $end): ?int
    {
        if (empty($start) || empty($end)) {
            return null;
        }
        $s = strtotime($start);
        $e = strtotime($end);
        if ($s === false || $e === false || $e < $s) {
            return null;
        }
        $months = ((int) date('Y', $e) - (int) date('Y', $s)) * 12
                + ((int) date('n', $e) - (int) date('n', $s)) + 1;
        return max(1, $months);
    }

    /**
     * V5.7.000 — may the recurring generator create an invoice for this setting
     * in this period? Enforced SERVER-SIDE; the form switch is only a mirror.
     *
     * @return array{ok:bool, reason:?string, period_index:?int}
     */
    public function mayGenerate(array $setting, int $year, int $month): array
    {
        if (!(int) ($setting['is_active'] ?? 0)) {
            return ['ok' => false, 'reason' => 'billing setting is inactive', 'period_index' => null];
        }
        // Absent column on a not-yet-migrated database defaults to allowed,
        // matching the pre-V5.7.000 behaviour.
        if (array_key_exists('auto_generate', $setting) && !(int) $setting['auto_generate']) {
            return ['ok' => false, 'reason' => 'auto-generate is off for this affiliate', 'period_index' => null];
        }
        if ($setting['billing_type'] === 'custom') {
            return ['ok' => false, 'reason' => 'custom is a manual-invoice workflow', 'period_index' => null];
        }
        $idx = $this->periodIndex($setting, $year, $month);
        if ($idx === null) {
            return ['ok' => false, 'reason' => 'outside the contract period', 'period_index' => null];
        }
        return ['ok' => true, 'reason' => null, 'period_index' => $idx];
    }

    /**
     * Split a total across N months with REMAINDER ABSORPTION: months 1..N-1 get
     * the rounded share and the final month takes whatever is left, so the
     * instalments always add back up to the total exactly.
     *
     *   100.00 / 3  →  33.33, 33.33, 33.34   (sum 100.00, not 99.99)
     */
    public function split(float $total, int $months, int $periodIndex): float
    {
        $months = max(1, $months);
        $share  = round($total / $months, 2);

        if ($periodIndex >= $months) {
            // Final instalment absorbs the rounding remainder.
            return round($total - ($share * ($months - 1)), 2);
        }
        return $share;
    }

    /**
     * Which month of the contract a given billing year/month is (1-based),
     * or null when it falls outside the contract window.
     *
     * A setting with no contract_start keeps the pre-existing unbounded
     * behaviour: it bills every month and is always treated as month 1.
     */
    public function periodIndex(array $setting, int $year, int $month): ?int
    {
        // V6.0.000 — semester-billed types take their window from the semester.
        if (in_array($setting['billing_type'] ?? '', self::SEMESTER_TYPES, true)) {
            $sem = $this->semesterFor((int) ($setting['affiliate_id'] ?? 0));
            if ($sem && !empty($sem['start_date']) && !empty($sem['end_date'])) {
                $setting = array_merge($setting, [
                    'contract_start'  => $sem['start_date'],
                    'contract_end'    => $sem['end_date'],
                    'contract_months' => 0,          // derived from the dates below
                ]);
            }
        }
        $start = $setting['contract_start'] ?? null;
        if (empty($start)) {
            return 1;                       // legacy setting — no contract window
        }

        $sy = (int) date('Y', strtotime($start));
        $sm = (int) date('n', strtotime($start));
        $idx = (($year - $sy) * 12) + ($month - $sm) + 1;

        if ($idx < 1) {
            return null;                    // before the contract starts
        }

        // Dates are authoritative; contract_months is only a legacy fallback.
        $months = $this->contractMonths($setting);
        if ($months > 0 && $idx > $months) {
            return null;                    // past the contracted number of months
        }

        $end = $setting['contract_end'] ?? null;
        if (!empty($end)) {
            // Compare on the first of the billing month so a mid-month end date
            // still bills that month.
            $firstOfMonth = sprintf('%04d-%02d-01', $year, $month);
            if ($firstOfMonth > date('Y-m-t', strtotime($end))) {
                return null;                // past the contract end date
            }
        }
        return $idx;
    }

    /**
     * V6.2.000 — how an EXISTING invoice was calculated, read from its own
     * snapshot columns. Used by every affiliate-billing list, report, invoice
     * detail and the school-payments page so the "Bill Type / Value" wording is
     * identical everywhere and always reflects generation time — never a live
     * recount, which would silently rewrite history when the roster changes.
     *
     * @return array{type:string, label:string, value:string, detail:string, students:int}
     */
    public static function invoiceBasis(array $inv): array
    {
        $type  = (string) ($inv['billing_type'] ?? '');
        $money = static fn ($n) => '$' . number_format((float) $n, 2);

        switch ($type) {
            case 'per_student':
                $n    = (int) ($inv['student_count'] ?? 0);
                $rate = (float) ($inv['rate_per_student'] ?? 0);
                return ['type' => $type, 'label' => 'Per Student',
                        'value'  => $n . ' × ' . $money($rate) . ' = ' . $money($inv['total_amount'] ?? 0),
                        'detail' => $n . ' active semester student' . ($n === 1 ? '' : 's')
                                    . ' × ' . $money($rate) . ' = ' . $money($inv['total_amount'] ?? 0),
                        'students' => $n,
                        // V6.8.000 — the figures behind the strings (views must not recompute them)
                        'rate' => $rate, 'monthly' => (float) ($inv['total_amount'] ?? 0)];

            case 'percent_revenue':
                $rev = (float) ($inv['revenue_amount'] ?? 0);
                $pct = (float) ($inv['percent_rate'] ?? 0);
                $mo  = (int)   ($inv['contract_months'] ?? 0);
                $pctS = rtrim(rtrim(number_format($pct, 3), '0'), '.');
                return ['type' => $type, 'label' => 'Percentage of Revenue',
                        'value'  => $pctS . '% × ' . $money($rev) . ' = ' . $money($rev * $pct / 100),
                        'detail' => $pctS . '% × ' . $money($rev) . ' = ' . $money($rev * $pct / 100)
                                    . ($mo > 0 ? ' ÷ ' . $mo . ' months = ' . $money($inv['total_amount'] ?? 0) : ''),
                        'students' => (int) ($inv['student_count'] ?? 0),
                        // V6.8.000 — the figures behind the strings (views must not recompute them)
                        'revenue' => $rev, 'percent' => $pct, 'percent_label' => $pctS,
                        'semester_amount' => round($rev * $pct / 100, 2), 'months' => $mo,
                        'monthly' => (float) ($inv['total_amount'] ?? 0)];

            case 'fixed':
                return ['type' => $type, 'label' => 'Fixed',
                        'value' => $money($inv['fixed_amount'] ?? $inv['total_amount'] ?? 0),
                        'detail' => 'Fixed amount ' . $money($inv['fixed_amount'] ?? $inv['total_amount'] ?? 0),
                        'students' => 0];

            case 'custom':
                return ['type' => $type, 'label' => 'Custom',
                        'value' => $money($inv['total_amount'] ?? 0),
                        'detail' => 'Manual invoice ' . $money($inv['total_amount'] ?? 0),
                        'students' => 0];
        }
        return ['type' => $type, 'label' => $type ?: '—',
                'value' => $money($inv['total_amount'] ?? 0), 'detail' => '', 'students' => 0];
    }

    /** Human label for the UI. */
    public static function label(string $type): string
    {
        return [
            'per_student'     => 'Per Student',
            'fixed'           => 'Fixed Amount',
            'percent_revenue' => 'Percentage of Revenue',
            'custom'          => 'Custom (manual invoice)',
        ][$type] ?? $type;
    }
}
