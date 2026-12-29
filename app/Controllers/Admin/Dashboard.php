<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NatoDashboardModel;

class Dashboard extends BaseController
{
    private NatoDashboardModel $natoModel;

    public function __construct()
    {
        $this->natoModel = new NatoDashboardModel();
    }

    public function index()
    {
        $role     = (string) session()->get('user_role');
        $tenantId = (int)    session()->get('tenant_id');

        if ($role === 'super_admin') {
            return $this->superAdminDashboard();
        }

        // Rental affiliates (affiliate_admin + is_rental) get a dedicated
        // rental-focused dashboard — not the student/class school dashboard.
        if ($role === 'affiliate_admin' && (int) session()->get('is_rental') === 1) {
            return $this->rentalDashboard($tenantId);
        }

        if (in_array($role, ['school_admin', 'affiliate_admin', 'staff'])) {
            return $this->schoolDashboard($tenantId);
        }

        return redirect()->to(base_url('admin/login'))->with('error', 'Access denied.');
    }

    /**
     * Rental Affiliate dashboard (V1.5.001; UX pass V-DASHUX-001). Reuses the existing rental models/services —
     * no new tables, no new business logic, no new availability/billing engine. Everything shown here is read
     * from RentalAgreementModel / RentalScheduleModel / RentalBillingModel / RentalCreditApplicationService /
     * RentalAvailabilityService and the schedule-change / additional-hours models, exactly as the rest of the
     * rental-affiliate portal already reads them. $tenantId is always the SESSION's own tenant id (never a
     * request parameter), so every query below is inherently scoped to this affiliate.
     */
    private function rentalDashboard(int $tenantId): string
    {
        $db          = \Config\Database::connect();
        $agreementM  = new \App\Models\RentalAgreementModel();
        $scheduleM   = new \App\Models\RentalScheduleModel();
        $billingM    = new \App\Models\RentalBillingModel();
        $changeM     = new \App\Models\ScheduleChangeModel();
        $hoursM      = new \App\Models\AdditionalHoursModel();

        // Active agreement (date-aware) + days-to-expiry.
        $agreement = $agreementM->activeFor($tenantId);
        $daysToExpiry = null;
        if ($agreement && ! empty($agreement['agreement_end_date'])) {
            $daysToExpiry = (int) floor((strtotime($agreement['agreement_end_date']) - strtotime(date('Y-m-d'))) / 86400);
        }
        // School the affiliate rents from (from the agreement) — also the tenant every read-only availability
        // lookup below is scoped to; an affiliate with no active agreement has no school context at all.
        $schoolName = null; $schoolId = null;
        if ($agreement && ! empty($agreement['school_id'])) {
            $schoolId = (int) $agreement['school_id'];
            $row = $db->table('nato_tenants')->select('name')->where('id', $schoolId)->get()->getRowArray();
            $schoolName = $row['name'] ?? null;
        }

        // Schedules → today's + next occurrence + weekly/monthly hours. $allSchedules (every status) feeds the
        // Weekly Schedule card so an inactive/pending slot is shown WITH its real status rather than silently
        // dropped; $schedules (active only, the model's existing filter) is what today's/next-session math and
        // the KPI cards already used, unchanged.
        $schedStats    = $scheduleM->getAffiliateStats($tenantId);
        $allSchedules  = $scheduleM->getSchedules(['affiliate_id' => $tenantId]);
        $schedules     = array_values(array_filter($allSchedules, static fn ($s) => $s['status'] === 'active'));
        $todayDow      = (int) date('w');
        $todaySessions = array_values(array_filter($schedules, static fn ($s) => (int) $s['day_of_week'] === $todayDow));
        $weeklyHours   = (float) ($schedStats['hours_week'] ?? 0);
        $monthlyHours  = $agreement && ! empty($agreement['monthly_hours'])
            ? (float) $agreement['monthly_hours'] : round($weeklyHours * 4.345, 1);

        // Next scheduled session — the single nearest upcoming occurrence across every active weekly slot (today's,
        // if its time hasn't passed yet, otherwise the next matching weekday). One calculation, reused by both the
        // agreement card and the Today's Sessions empty-state "Next Session" panel — never re-derived twice.
        $nextSession = null; $nextSessionAt = null;
        $now = time();
        foreach ($schedules as $s) {
            $dow   = (int) $s['day_of_week'];
            $delta = ($dow - $todayDow + 7) % 7;
            $at    = strtotime(date('Y-m-d', strtotime("+{$delta} day")) . ' ' . $s['start_time']);
            if ($delta === 0 && $at <= $now) {
                $at = strtotime(date('Y-m-d', strtotime('+7 day')) . ' ' . $s['start_time']);
            }
            if ($nextSessionAt === null || $at < $nextSessionAt) { $nextSessionAt = $at; $nextSession = $s; }
        }

        // Billing → every invoice fetched once; outstanding (unchanged sum, same fields the existing KPI card
        // already used), the nearest unpaid one (soonest due_date) for "Next payment due" / the agreement card /
        // Needs Attention, a short list for the Billing Summary card, and any disputed invoice for Needs Attention.
        // Business Case 6B credit is read via the SAME read-only RentalCreditApplicationService the affiliate's own
        // invoice page already calls — never recomputed, never written from this page.
        $billStats   = $billingM->getStats(['affiliate_id' => $tenantId]);
        // V5.9.000 — what is really still owed (amount − paid, after month-end
        // credits) from RentalBillingModel::outstandingSummary, the same figure the
        // affiliate's billing portal (the card's link) shows. Was the GROSS invoice
        // amounts by status, which ignored part-payments and credits.
        $outstanding = (float) $billingM->outstandingSummary(['affiliate_id' => $tenantId])['outstanding'];
        $allInvoices = $billingM->getInvoices(['affiliate_id' => $tenantId]);
        $unpaidInvoices = array_values(array_filter($allInvoices, static fn ($i) => in_array($i['status'], ['pending', 'overdue', 'partially_paid'], true)));
        // Soonest due_date first; ties (e.g. several invoices generated on the same billing run, same due day) break
        // by id so the "next" one is always the OLDEST of them — stable across page loads, not DB-return-order luck.
        usort($unpaidInvoices, static fn ($a, $b) => [(string) ($a['due_date'] ?? '9999-99-99'), (int) $a['id']] <=> [(string) ($b['due_date'] ?? '9999-99-99'), (int) $b['id']]);
        $creditSvc = new \App\Services\RentalCreditApplicationService();
        foreach ($unpaidInvoices as &$inv) {
            $inv['credit_info'] = \App\Services\RentalCreditApplicationService::creditEligible($inv) ? $creditSvc->amountDueAfterCredits($inv) : null;
        }
        unset($inv);
        $nextInvoice   = $unpaidInvoices[0] ?? null;
        $disputedInvoice = array_values(array_filter($allInvoices, static fn ($i) => $i['status'] === 'disputed'))[0] ?? null;
        $openInvoices  = array_slice($unpaidInvoices, 0, 5);
        $recentPayments = $db->table('nato_rental_payments')
            ->where('affiliate_id', $tenantId)->where('status', 'paid')
            ->orderBy('paid_at', 'DESC')->limit(5)->get()->getResultArray();

        // Recent schedule changes + additional hours (their own requests). Needs-Attention items are derived from
        // the FULL result, never from the top-5 display slice below — ScheduleChangeModel::getRequests() orders
        // status ASC (so "approved"/"rejected" sort before "pending"), which means a genuinely pending request can
        // sit past position 5 once an affiliate has several decided ones; filtering after the slice would silently
        // lose it (the same LIMIT-then-filter mistake this codebase already fixed once for pendingFeesCount).
        $allChanges    = $changeM->getRequests(['affiliate_id' => $tenantId]);
        $allExtraHours = $hoursM->getRequests(['affiliate_id' => $tenantId]);
        $changes    = array_slice($allChanges, 0, 5);
        $extraHours = array_slice($allExtraHours, 0, 5);
        $pendingChange = array_values(array_filter($allChanges, static fn ($c) => $c['status'] === 'pending'))[0] ?? null;
        $decidedHours  = array_values(array_filter($allExtraHours, static fn ($h) => in_array($h['status'], ['approved', 'rejected'], true)
            && $h['reviewed_at'] && strtotime($h['reviewed_at']) >= strtotime('-7 days')))[0] ?? null;

        // Notifications — one fetch, reused for both the compact Recent Activity feed and the actionable
        // Notifications card; every link opens via the SAME notify/open/(:num) route the topbar bell already uses
        // (marks read + redirects to the notification's own stored destination) — no new notification mechanism.
        $notifs = $db->table('nato_notifications')
            ->select('id, title, body, type, icon, link, is_read, created_at')
            ->where('tenant_id', $tenantId)->where('user_id', (int) session()->get('user_id'))
            ->orderBy('created_at', 'DESC')->limit(10)->get()->getResultArray();
        $unread = (int) $db->table('nato_notifications')
            ->where('tenant_id', $tenantId)->where('user_id', (int) session()->get('user_id'))
            ->where('is_read', 0)->countAllResults();
        $importantNotif = array_values(array_filter($notifs, static fn ($n) => ! $n['is_read']
            && in_array($n['type'], ['invoice', 'payment', 'request', 'schedule'], true)))[0] ?? null;

        // Needs Your Attention — built ONLY from data already fetched above; every action link is an existing
        // route (no new destinations). Capped at 5, most urgent first.
        $money = static fn ($v) => '$' . number_format((float) $v, 2);
        $attention = [];
        if ($nextInvoice) {
            $due = $nextInvoice['credit_info']['amount_due'] ?? ((float) $nextInvoice['amount'] - (float) $nextInvoice['amount_paid']);
            if ($due > 0.009) {
                $overdue = $nextInvoice['status'] === 'overdue';
                $attention[] = ['tone' => $overdue ? 'danger' : 'warning', 'icon' => 'ri-bill-line',
                    'title' => $overdue ? 'Invoice overdue' : 'Invoice due',
                    'body'  => ($nextInvoice['invoice_number'] ?: ('#' . $nextInvoice['id'])) . ' · ' . $money($due)
                        . ($nextInvoice['due_date'] ? ' · due ' . date('M j, Y', strtotime($nextInvoice['due_date'])) : ''),
                    'actionLabel' => 'Pay Now', 'actionUrl' => base_url('admin/rental-billing/portal/' . $nextInvoice['id'] . '#pay-form')];
            }
        }
        if ($disputedInvoice) {
            $attention[] = ['tone' => 'danger', 'icon' => 'ri-error-warning-line', 'title' => 'Invoice disputed',
                'body' => ($disputedInvoice['invoice_number'] ?: ('#' . $disputedInvoice['id'])) . ' — contact the school to resolve',
                'actionLabel' => 'View Invoice', 'actionUrl' => base_url('admin/rental-billing/portal/' . $disputedInvoice['id'])];
        }
        if ($pendingChange) {
            $attention[] = ['tone' => 'info', 'icon' => 'ri-swap-line', 'title' => 'Schedule change pending',
                'body' => \App\Models\ScheduleChangeModel::dayName((int) $pendingChange['original_day']) . ' → ' . \App\Models\ScheduleChangeModel::dayName((int) $pendingChange['new_day']),
                'actionLabel' => 'View Request', 'actionUrl' => base_url('admin/schedule-changes')];
        }
        if ($decidedHours) {
            $attention[] = ['tone' => $decidedHours['status'] === 'approved' ? 'success' : 'danger', 'icon' => 'ri-timer-flash-line',
                'title' => 'Additional hours ' . $decidedHours['status'],
                'body'  => ($decidedHours['request_date'] ? date('M j, Y', strtotime($decidedHours['request_date'])) : '') . ' · ' . format_time($decidedHours['start_time']) . ' – ' . format_time($decidedHours['end_time']),
                'actionLabel' => 'View Request', 'actionUrl' => base_url('admin/additional-hours/view/' . $decidedHours['id'])];
        }
        if ($importantNotif) {
            $attention[] = ['tone' => 'info', 'icon' => $importantNotif['icon'] ?: 'ri-notification-3-line', 'title' => $importantNotif['title'],
                'body' => $importantNotif['body'], 'actionLabel' => 'View', 'actionUrl' => base_url('notify/open/' . $importantNotif['id'])];
        }
        $attention = array_slice($attention, 0, 5);

        // Studio Availability preview — the SAME RentalAvailabilityService engine the full Studio Availability
        // page and the Additional Hours slot picker already use, for the studio tied to the next/today session
        // (falls back to any active slot's studio; hidden entirely when nothing has a studio assigned).
        $previewLocationId = (int) ($todaySessions[0]['location_id'] ?? $nextSession['location_id'] ?? 0);
        if (! $previewLocationId) {
            foreach ($schedules as $s) { if (! empty($s['location_id'])) { $previewLocationId = (int) $s['location_id']; break; } }
        }
        $studioName = null; $studioPreview = [];
        if ($schoolId && $previewLocationId) {
            $studioDate = $todaySessions ? date('Y-m-d') : ($nextSessionAt ? date('Y-m-d', $nextSessionAt) : date('Y-m-d'));
            $studioName = $db->table('nato_locations')->select('name')->where('id', $previewLocationId)->get()->getRowArray()['name'] ?? null;
            $studioPreview = $this->studioAvailabilityPreview($schoolId, $previewLocationId, $studioDate);
        }

        return view('admin/rental_dashboard', [
            'title'          => 'Rental Dashboard',
            'userName'       => session()->get('user_name') ?: 'Affiliate',
            'agreement'      => $agreement,
            'daysToExpiry'   => $daysToExpiry,
            'schoolName'     => $schoolName,
            'schedStats'     => $schedStats,
            'todaySessions'  => $todaySessions,
            'upcoming'       => $allSchedules,
            'nextSession'    => $nextSession,
            'nextSessionAt'  => $nextSessionAt,
            'weeklyHours'    => $weeklyHours,
            'monthlyHours'   => $monthlyHours,
            'billStats'      => $billStats,
            'outstanding'    => $outstanding,
            'nextInvoice'    => $nextInvoice,
            'openInvoices'   => $openInvoices,
            'recentPayments' => $recentPayments,
            'changes'        => $changes,
            'extraHours'     => $extraHours,
            'attention'      => $attention,
            'studioName'     => $studioName,
            'studioPreview'  => $studioPreview,
            'notifs'         => $notifs,
            'unread'         => $unread,
        ]);
    }

    /**
     * Compact occupied/available list for one studio on one date — a short-form rendering of the same
     * RentalAvailabilityService::conflicts() engine the full Studio Availability page and the Additional Hours
     * slot picker already call (that engine is NOT modified or duplicated here, only its output laid out).
     * Simplification vs. the full admin page (documented, not a correctness change to anything already shipped):
     * a location-less rental-schedule/additional-hours row is treated as occupying this studio too, the same
     * conservative rule school events already use everywhere — it can only ever over-report, never hide a real
     * conflict.
     *
     * @return list<array{start:string,end:string,label:string}>
     */
    private function studioAvailabilityPreview(int $schoolId, int $locationId, string $date, string $dayStart = '06:00:00', string $dayEnd = '22:00:00'): array
    {
        $windowStart = substr($dayStart, 0, 5);
        $windowEnd   = substr($dayEnd, 0, 5);
        $rows = [];
        foreach ((new \App\Services\RentalAvailabilityService())->conflicts($schoolId, $locationId, $date, $dayStart, $dayEnd) as $c) {
            $label = match ($c['type']) {
                'class' => 'School Class',
                'event' => 'Event',
                default => 'Rental Booking',   // schedule / makeup / additional_hours
            };
            $s = max($c['start'], $windowStart); $e = min($c['end'], $windowEnd);
            if ($e > $s) $rows[] = ['start' => $s, 'end' => $e, 'label' => $label];
        }
        usort($rows, static fn ($a, $b) => [$a['start'], $a['end']] <=> [$b['start'], $b['end']]);

        // Every occupant is listed on its own row, even one that shares or is fully inside another's time range
        // (e.g. a school class and a rental booking double-booked in the same slot) — dropping it would silently
        // understate what is occupying the studio. $cursor tracks only the UNION of occupied time, to gate the
        // "Available" gaps; it never removes an occupant from the list.
        $timeline = []; $cursor = $windowStart;
        foreach ($rows as $r) {
            if ($r['start'] > $cursor) $timeline[] = ['start' => $cursor, 'end' => $r['start'], 'label' => 'Available'];
            $timeline[] = $r;
            $cursor = max($cursor, $r['end']);
        }
        if ($cursor < $windowEnd) $timeline[] = ['start' => $cursor, 'end' => $windowEnd, 'label' => 'Available'];

        return $timeline;
    }

    private function superAdminDashboard(): string
    {
        $stats           = $this->natoModel->getPlatformStats();
        $people          = $this->natoModel->getPlatformPeopleStats();
        $revenue         = $this->natoModel->getMonthlyRevenue(12);
        $subGrowth       = $this->natoModel->getSubscriptionGrowth(12);
        $schoolGrowth    = $this->natoModel->getSchoolGrowth(12);
        $affiliateGrowth = $this->natoModel->getAffiliateGrowth(12);
        $studentGrowth   = $this->natoModel->getPlatformStudentGrowth(12);
        $activeVsExp     = $this->natoModel->getActiveVsExpired();
        $planDist        = $this->natoModel->getPlanDistribution();
        $recentSchools   = $this->natoModel->getRecentSchools(8);
        $recentActivity  = $this->natoModel->getRecentPlatformActivity(15);
        $loginTrend      = $this->natoModel->getPlatformLoginTrend(30);

        return view('admin/super_dashboard', [
            'title'            => 'Platform Overview',
            'stats'            => $stats,
            'people'           => $people,
            'revenueChart'     => json_encode($revenue),
            'subGrowthChart'   => json_encode($subGrowth),
            'schoolChart'      => json_encode($schoolGrowth),
            'affiliateChart'   => json_encode($affiliateGrowth),
            'studentGrowthChart' => json_encode($studentGrowth),
            'loginTrendChart'  => json_encode($loginTrend),
            'activeVsExp'      => json_encode($activeVsExp),
            'planDist'         => json_encode($planDist),
            'recentSchools'    => $recentSchools,
            'recentActivity'   => $recentActivity,
        ]);
    }

    /**
     * V2.1.001 — resolve which semester the dashboard is scoped to: explicit
     * ?semester_id= GET param (validated + persisted) → session-remembered
     * choice (re-validated, in case of a tenant switch) → default to the
     * school's current Priority Semester (SemesterService — the same "current
     * active semester" resolver used elsewhere in the app). Returns null for
     * "All Time" (no filter), which every widget already treats as its
     * original, pre-V2.1.001 unfiltered behavior.
     */
    private function resolveDashboardSemesterId(int $tenantId): ?int
    {
        // V3.1.000: the body moved verbatim into SemesterService::resolveSelectedId()
        // so Dashboard / Invoices / Payments share ONE implementation and one
        // session key. This stays as a thin delegate — behaviour is identical.
        return (new \App\Services\SemesterService())
            ->resolveSelectedId($tenantId, $this->request->getGet('semester_id'));
    }

    /**
     * V2.2.000 — short-lived memo for the handful of heavy *trend/aggregate*
     * reads the Command Center added (BI trends, at-risk students, revenue
     * summary, rental expiry). Same file-cache idiom already used by
     * App\Services\Help\HelpService. Deliberately NOT used for anything in
     * "Today's Attention" — a command centre must show live operational
     * state, so those counts are always queried fresh.
     */
    private function cached(string $key, int $ttl, callable $fn)
    {
        $hit = cache($key);
        if ($hit !== null) {
            return $hit;
        }
        $value = $fn();
        cache()->save($key, $value, $ttl);
        return $value;
    }

    /**
     * V2.1.001 — builds the full school-dashboard data set, scoped to
     * $semesterId (or unfiltered/"All Time" when null). Shared by the normal
     * page load (schoolDashboard()) and the AJAX refresh endpoint (data())
     * so both render from exactly the same queries — no duplicated logic.
     *
     * Widgets scoped by $semesterId: revenue trend/mix, outstanding+pending
     * fees, payments collected + recent payments, enrollments, attendance
     * summary, today's classes, top classes, upcoming events, student status,
     * pending registrations, and total_classes (KPI hero).
     *
     * Widgets that stay GLOBAL regardless of $semesterId: total_students,
     * total_teachers (getSchoolStats never filters these two), plan/
     * subscription/storage usage (PlanLimitService — no academic-term
     * concept), pending payment approvals, student activity feed, and
     * birthdays (none of these have a clean semester dimension in the
     * schema — notifications/payment-approvals aren't tied to a class or
     * semester, and birthdays are a person attribute, not scoped in the
     * requirements list).
     */
    private function buildSchoolDashboardData(int $tenantId, ?int $semesterId): array
    {
        $db          = \Config\Database::connect();
        $stats       = $this->natoModel->getSchoolStats($tenantId, $semesterId);
        $enrollments = $this->natoModel->getRecentEnrollments($tenantId, 6, $semesterId);
        $attendanceSummary = $this->natoModel->getAttendanceSummary($tenantId, $semesterId);

        // The selected semester's own date range, used to scope the two
        // widgets (events, pending registrations) that have no direct FK to
        // a semester — only a date that can be checked against its term.
        $semRow = $semesterId ? (new \App\Models\SemesterModel())->find($semesterId) : null;

        // Pending fees — active, non-archived students only (BusinessRules —
        // one rule shared with the calendar so both screens agree).
        // NOTE: this list is deliberately LIMITED to 6 — it feeds the "Top Pending
        // Fees" card only. It must never be counted for the KPI (see below).
        $rules       = new \App\Services\BusinessRules();
        $pendingFees = $rules->outstandingFees($tenantId, 6, $semesterId);

        // V3.6.000 — Pending Fees KPI, TRUE count.
        //
        // Was count($pendingFees), which counts an already-LIMIT-6 list and so
        // saturated at 6 no matter how many invoices were really outstanding
        // (semester 27: showed 6, actual 41).
        //
        // The number now comes from InvoiceModel::getStats() — the SAME call, with
        // the SAME tenant + semester scope, that renders the "Pending Invoices"
        // card on admin/invoices, which is where this KPI links. Reusing it means
        // the two screens cannot drift apart, and no new pending-invoice
        // definition is introduced anywhere.
        // V5.9.000 — "Unpaid Fees" (MetricRules #4): pending + partial invoices
        // with a balance due; its link opens ?status=unpaid, the same filter.
        $invStats         = (new \App\Models\InvoiceModel())->getStats($tenantId, $semesterId);
        $pendingFeesCount = (int) $invStats['unpaid_count'];
        // V5.9.000 — Collected = recorded payment transactions (MetricRules #2),
        // the same PaymentModel::getStats() the Payments page (the KPI's link) shows.
        $payStats         = (new \App\Models\PaymentModel())->getStats($tenantId, $semesterId);
        $analytics        = new \App\Models\AnalyticsModel();

        // Revenue trend — V5.9.000: the owner AnalyticsModel::getMonthlyCollections
        // (whole calendar months, zero-filled, labelled by month) instead of an
        // inline query that started mid-month and skipped empty months.
        $semJoin  = $semesterId ? 'JOIN nato_enrollments en ON en.id = o.enrollment_id AND en.semester_id = ?' : '';
        $revTrend = array_map(static fn ($r) => ['label' => date('M Y', strtotime($r['ym'] . '-01')), 'total' => (float) $r['value']],
                              $analytics->getMonthlyCollections($tenantId, 3, $semesterId));
        // Equal-period comparison for the momentum insight (Dec 1–9 vs Nov 1–9).
        $revCompare = $analytics->getCollectionsComparison($tenantId, $semesterId);

        // Student status mix — when scoped, counts students with an active
        // enrollment in the selected semester (DISTINCT, since a student can
        // have more than one enrollment that semester).
        if ($semesterId) {
            $ss = $db->query("
                SELECT COALESCE(SUM(t.status='active'),0) active, COALESCE(SUM(t.status='pending'),0) pending,
                       COALESCE(SUM(t.status='inactive'),0) inactive, COALESCE(SUM(t.status='suspended'),0) suspended
                FROM (SELECT DISTINCT s.id, s.status FROM nato_students s
                      JOIN nato_enrollments e ON e.student_id = s.id AND e.semester_id = ?
                      WHERE s.tenant_id = ?) t
            ", [$semesterId, $tenantId])->getRowArray();
        } else {
            $ss = $db->query("SELECT COALESCE(SUM(status='active'),0) active, COALESCE(SUM(status='pending'),0) pending,
                       COALESCE(SUM(status='inactive'),0) inactive, COALESCE(SUM(status='suspended'),0) suspended
                FROM nato_students WHERE tenant_id = ?", [$tenantId])->getRowArray();
        }

        $recentPaymentsSql = "SELECT CONCAT(s.first_name,' ',s.last_name) name, p.amount, p.method, p.paid_at, o.invoice_type
            FROM nato_payments p JOIN nato_orders o ON o.id = p.order_id LEFT JOIN nato_students s ON s.id = p.student_id
            {$semJoin}
            WHERE o.tenant_id = ? AND p.status = 'completed' ORDER BY p.paid_at DESC LIMIT 6";
        $recentPayments = $db->query($recentPaymentsSql, $semesterId ? [$semesterId, $tenantId] : [$tenantId])->getResultArray();

        // Revenue by category — V5.9.000: billed $ per invoice type from the owner
        // AnalyticsModel::getRevenueByType (cancelled/refunded are not billed —
        // the same "billed" as the Collection Rate card and the Invoices page).
        $labelMap = ['class_fee' => 'Class Fees', 'cc_fee' => 'Costume / CC', 'product' => 'Products', 'other' => 'Other', 'unspecified' => 'Unspecified'];
        $revType  = [];
        foreach ($analytics->getRevenueByType($tenantId, $semesterId) as $r) {
            if ((float) $r['billed'] <= 0) { continue; }
            $revType[] = ['label' => $labelMap[$r['invoice_type']] ?? ucwords(str_replace('_', ' ', $r['invoice_type'])), 'total' => (float) $r['billed']];
        }
        usort($revType, static fn ($a, $b) => $b['total'] <=> $a['total']);

        // Payment status ($) — V5.9.000: paid = completed payments on billed
        // invoices; pending = Unpaid Fees balance; overdue = overdue balance.
        // All three from InvoiceModel::getStats, so paid + pending + overdue and
        // the collection rate describe the same invoices.
        $pay = [
            'paid'    => (float) $invStats['payments_received'],
            'pending' => (float) $invStats['unpaid_amount'],
            'overdue' => (float) $invStats['overdue_amount'],
            'billed'  => (float) $invStats['total_billed'],
        ];

        // Top classes by active enrollment — V5.9.000: the Classes page's own
        // active set (ClassService derived lifecycle), largest first.
        $activeClassList = (new \App\Services\ClassService())->getForTenant($tenantId, ['status' => 'active', 'semester_id' => (int) ($semesterId ?? 0)]);
        $topClasses = array_values(array_filter($activeClassList, static fn ($c) => (int) $c['enrolled'] > 0));
        usort($topClasses, static fn ($a, $b) => (int) $b['enrolled'] <=> (int) $a['enrolled']);
        $topClasses = array_map(static fn ($c) => ['name' => $c['name'], 'cnt' => (int) $c['enrolled']], array_slice($topClasses, 0, 7));

        // Upcoming events — scoped to the selected semester's own date range
        // (nato_events has no semester_id column, so a date-range check
        // against the semester's own term is the only available link).
        $eventsQ = $db->table('nato_events')->select('name, type, event_date, venue')
            ->where('tenant_id', $tenantId)->where('event_date >=', date('Y-m-d'))
            ->whereIn('status', ['planning', 'open']);
        if ($semRow) {
            if (!empty($semRow['start_date'])) { $eventsQ->where('event_date >=', $semRow['start_date']); }
            if (!empty($semRow['end_date']))   { $eventsQ->where('event_date <=', $semRow['end_date']); }
        }
        $events = $eventsQ->orderBy('event_date', 'ASC')->limit(5)->get()->getResultArray();

        $bdays = $db->query("SELECT first_name, last_name, dob, grade_level, student_code, photo FROM nato_students
            WHERE tenant_id = ? AND status = 'active' AND dob IS NOT NULL AND MONTH(dob) = MONTH(CURDATE())
            ORDER BY DAY(dob) ASC LIMIT 6", [$tenantId])->getResultArray();

        // Today's classes — canonical operational rule (active, not archived,
        // within term dates, teacher assigned, active semester & location).
        $todayClasses = $rules->todaysClasses($tenantId, null, $semesterId);
        // V5.9.603 — Today's Schedule lists the whole teaching team (lead, co-teachers,
        // assistants; a substitute for today replaces the lead) — ClassTeamService.
        $todayTeams = (new \App\Services\ClassTeamService())->forDate($tenantId, $todayClasses);
        foreach ($todayClasses as &$tc) { $tc['team'] = $todayTeams[(int) $tc['id']] ?? []; }
        unset($tc);

        // Alert counts. Pending registrations, when scoped, are counted by
        // registration date falling within the selected semester's term
        // (nato_students has no semester_id — a pending registration has no
        // enrollment yet — so date-range against the semester's own dates is
        // the closest honest proxy, same convention as Upcoming Events).
        $newThisMonth = $db->table('nato_students')->where('tenant_id', $tenantId)
            ->where('MONTH(created_at)', date('m'))->where('YEAR(created_at)', date('Y'))->countAllResults();
        // V5.9.000 — every pending (non-archived) registration, exactly the set
        // admin/students?status=pending lists (the card/insight link). A pending
        // registration has no enrollment, so it belongs to no semester; the old
        // created_at-within-term proxy made the count differ from the list.
        $pendingStudents = $db->table('nato_students')->where('tenant_id', $tenantId)->where('status', 'pending')
            ->where('archived_at', null)->countAllResults();
        // V2.2.000: reuse PaymentModel's own count rather than re-expressing the
        // 'pending_verification' rule inline (it owns the Finance Verification Center).
        $pendingPayments = (new \App\Models\PaymentModel())->pendingCount($tenantId);

        // Recent student → school activity (payments, purchases, proof uploads, requests).
        // GLOBAL — notifications carry no class/semester reference in the schema.
        $studentActivity = $db->table('nato_notifications')
            ->select('type, title, body, link, icon, is_read, created_at')
            ->where('tenant_id', $tenantId)
            ->where('user_id', (int) session()->get('user_id'))
            ->whereIn('type', ['payment', 'product', 'activity', 'request', 'event'])
            ->orderBy('created_at', 'DESC')->limit(8)->get()->getResultArray();

        // ── V2.2.000 Command Center additions ────────────────────────────
        // Everything below REUSES an existing service/model. No new business
        // rules are expressed here — this method only assembles for display.

        // V5.9.000 — the list stays 6 rows for display; the COUNT is the owner's
        // uncapped overdueCount() (same definition as admin/product-rentals).
        $paModel             = new \App\Models\ProductAssignmentModel();
        $overdueProducts     = $paModel->overdue($tenantId, 6);
        $overdueProductCount = $paModel->overdueCount($tenantId);

        // ONE TaskCenterService call for the whole "Today's Attention" strip.
        // Its own filter() then slices the already-derived set per card, so the
        // 8 cards cost one pass rather than one query each (this is exactly
        // what filter() was built for). NOTE: we deliberately do NOT pass
        // semester_id into tasks() — payment/verification/product tasks carry a
        // null semester_id, so a semester filter there would silently drop them.
        $taskCenter = new \App\Services\TaskCenterService($tenantId, (int) session()->get('user_id'));
        $allTasks   = $taskCenter->tasks();

        $attnFor = static function (string $type) use ($taskCenter, $allTasks): array {
            $rows = $taskCenter->filter($allTasks, ['type' => $type]);
            return ['count' => count($rows), 'rows' => array_slice($rows, 0, 5)];
        };

        // Attendance-pending IS semester-meaningful (attendance tasks carry the
        // class's semester_id), so it alone gets narrowed when a term is selected.
        $attendanceTasks = $taskCenter->filter($allTasks, ['type' => 'attendance']);
        if ($semesterId) {
            $attendanceTasks = array_values(array_filter(
                $attendanceTasks,
                static fn ($t) => (int) ($t['semester_id'] ?? 0) === $semesterId
            ));
        }

        // Class ids still awaiting attendance today — used by the Today's
        // Schedule timeline to show a per-class chip WITHOUT an N+1
        // getDateStats() call per class.
        $unmarkedClassIds = [];
        foreach ($attendanceTasks as $t) {
            if (!empty($t['class_id'])) {
                $unmarkedClassIds[(int) $t['class_id']] = true;
            }
        }

        // V5.9.501 — "Invoices Due" = EVERY open invoice (pending / partial /
        // overdue with a balance) in the selected semester, not only those due
        // today (owner asked: due-today was almost always 0). BusinessRules owns
        // the outstanding rule; no due-window = all open invoices. Same set as
        // admin/invoices?status=outstanding&semester_id=… (the card's link).
        // Uncapped: the card shows count($dueOpen); rows are sliced to 5 below.
        $dueOpen = $rules->outstandingFees($tenantId, 0, $semesterId);

        $attention = [
            // V5.9.000 — count = PaymentModel::pendingCount() (uncapped; the same
            // figure admin/payment-approvals lists); rows stay the task rows.
            'verification'   => ['count' => (int) $pendingPayments, 'rows' => $attnFor('verification')['rows']],
            // V5.9.000 — uncapped "not marked today" (classesOnDate minus marked,
            // the admin/school-attendance rule) for the selected semester.
            'attendance'     => ['count' => $taskCenter->attendancePendingCount($semesterId), 'rows' => array_slice($attendanceTasks, 0, 5)],
            'product_return' => ['count' => $overdueProductCount, 'rows' => array_slice($overdueProducts, 0, 5)],
            // V5.9.603 — "School Resources" card: purchase dues, rental dues, pending
            // returns (ProductAssignmentModel owns all three rules). Product invoices
            // carry no semester, so this card is school-wide like the returns card was.
            'resources'      => $paModel->dashboardResources($tenantId),
            'due_today'      => ['count' => count($dueOpen), 'rows' => array_slice($dueOpen, 0, 5),
                                 'sub'   => $semesterId ? 'unpaid this semester' : 'unpaid, all semesters',
                                 'url'   => 'admin/invoices?status=outstanding&semester_id=' . ($semesterId ?: 'all')],
            'pending_reg'    => ['count' => (int) $pendingStudents, 'rows' => []],
            'classes_today'  => ['count' => count($todayClasses), 'rows' => []],
            'events'         => ['count' => count($events), 'rows' => []],
            // V2.4.000 — students missing mandatory DOB / Grade. Derived by
            // TaskCenterService, so the count falls on its own as profiles are
            // completed. Deliberately NOT semester-scoped: a profile gap belongs
            // to the student, not to a term.
            // count = the TRUE backlog (the task rows themselves are capped at
            // PER_SOURCE, so count($rows) would saturate and under-report).
            'profile_incomplete' => [
                'count' => $taskCenter->profileIncompleteCount(),
                'rows'  => $attnFor('profile_incomplete')['rows'],
            ],
        ];

        // Trend / analytical reads — the only genuinely expensive additions, so
        // these are memoised for 60s per tenant+semester. Never the counts above.
        $ck = 'dash_v22_' . $tenantId . '_' . ($semesterId ?: 'all');

        $expiringRentals = (int) $this->cached($ck . '_rent', 60, static function () use ($tenantId) {
            return (new \App\Models\RentalAgreementModel())->getStats($tenantId)['expiring'] ?? 0;
        });

        // NOTE: AnalyticsModel::getRevenueSummary() is deliberately NOT used for the
        // collection rate. It costs 5 queries and is tenant-wide only — mixing an
        // unscoped rate into a semester-scoped KPI row would contradict the cards
        // beside it. The rate is derived below from $pay, which IS semester-scoped.

        $bi = $this->cached($ck . '_bi', 60, static function () use ($tenantId, $semesterId) {
            $m = new \App\Models\BIModel();
            return [
                'enrollTrend' => $m->monthlyEnrollments($tenantId, 12),
                'attTrend'    => $m->monthlyAttendance($tenantId, 12, $semesterId),   // V5.9.000 — semester-scoped (cache key already is)
                'utilisation' => $m->classUtilization($tenantId, 14),
            ];
        });

        // V5.9.000 — the at-risk COUNT is the full Absence Tracker list (same
        // method, same rule); only the 6-row preview list is sliced.
        $atRiskAll = $this->cached($ck . '_risk', 60, static function () use ($tenantId) {
            return (new \App\Models\NatoAttendanceModel())->getAtRiskStudents($tenantId);
        });
        $atRiskCount = (new \App\Models\NatoAttendanceModel())->countAtRiskStudents($tenantId);
        $atRisk      = array_slice($atRiskAll, 0, 6);

        // Average class size — V5.9.000: ClassService::activeSummary (the active
        // classes of the selected semester, as the Classes page lists them) — was
        // the 14 largest stored-active classes of ANY semester.
        $avgClassSize = (float) ($stats['avg_class_size'] ?? 0);

        // Attendance % — V5.9.000: MetricRules rate ((present + late) ÷ (all −
        // excused)) over the Attendance Summary page's own class scope
        // (AttendanceComplianceService::statusTotals via getAttendanceSummary),
        // so the card, the KPI fallback and the page show one number.
        $attendancePct = $attendanceSummary['attendance_rate'] ?? null;

        // V5.8.400 — how many sessions held so far actually have attendance
        // (AttendanceComplianceService, the same engine as the Attendance
        // Summary page the card links to). Without it the present rate above
        // only describes the sessions someone happened to mark.
        $attendanceMarking = $this->cached($ck . '_attmark', 60, static function () use ($tenantId, $semesterId) {
            $t = (new \App\Services\AttendanceComplianceService())->build($tenantId, $semesterId)['totals'];
            return ['due' => $t['due'], 'marked' => $t['marked'], 'missing' => $t['missing'], 'pct' => $t['pct']];
        });

        // Collection rate — V5.9.000: the owner InvoiceModel::getStats (payments
        // received ÷ billed), the same figure the Invoices page and Finance show.
        $collectionRate = $invStats['total_billed'] > 0 ? (float) $invStats['collection_rate'] : null;

        // Activity feed — nato_audit_logs already records exactly the events
        // asked for (student_approved, payment_submitted, product_issued,
        // attendance_changed, class_notify …), newest first.
        $activityFeed = (new \App\Models\AuditModel())->getLogs($tenantId, [], 12);

        $inactiveStudents = $db->table('nato_students')->where('tenant_id', $tenantId)
            ->where('status', 'inactive')->where('archived_at', null)->countAllResults();

        // V5.9.000 — overdue insight: the owner InvoiceModel::getOutstandingStudents
        // with the SELECTED semester and status 'overdue' (balance > 0, every
        // student — MetricRules #3), i.e. exactly the students the linked list
        // admin/invoices?status=overdue&semester_id=… shows. Overdue invoices that
        // already have a payment waiting for approval are reported separately.
        $invModel            = new \App\Models\InvoiceModel();
        $overdueStudentCount = count($invModel->getOutstandingStudents($tenantId, $semesterId, ['overdue']));
        $overdueAwaitingQ    = $db->table('nato_orders o')
            ->select('COUNT(DISTINCT o.id) AS n')
            ->join('nato_payments p', "p.order_id = o.id AND p.status = 'pending_verification'")
            ->where('o.tenant_id', $tenantId)->where('o.status', 'overdue')->where('o.due_amount >', 0);
        if ($semesterId) {
            $overdueAwaitingQ->join('nato_enrollments e', 'e.id = o.enrollment_id')->where('e.semester_id', $semesterId);
        }
        $overdueAwaiting = (int) ($overdueAwaitingQ->get()->getRow()->n ?? 0);

        // ── V5.9.603 — Affiliates + Studio Availability cards (school-wide, read-only) ──
        // Affiliates = this school's tenants (parent_tenant_id), split by is_rental. Balances
        // reuse each module's own rule: school affiliates = affiliate billing invoices
        // (same query as admin/affiliates), rental affiliates = RentalBillingModel::outstandingSummary()
        // (credit-aware, the figure the rental billing pages show).
        $affRows = $db->table('nato_tenants')->select('id, name, is_rental, status')
            ->where('parent_tenant_id', $tenantId)->orderBy('status', 'ASC')->orderBy('name', 'ASC')
            ->get()->getResultArray();
        $affIds   = array_map(static fn ($r) => (int) $r['id'], $affRows);
        $affOwe   = [];
        if ($affIds) {
            foreach ($db->table('nato_affiliate_billing_invoices')
                        ->select('affiliate_id, COUNT(*) AS n, COALESCE(SUM(total_amount - amount_paid), 0) AS owed')
                        ->where('tenant_id', $tenantId)->whereIn('status', ['pending', 'partially_paid', 'overdue'])
                        ->whereIn('affiliate_id', $affIds)->groupBy('affiliate_id')->get()->getResultArray() as $r) {
                $affOwe[(int) $r['affiliate_id']] = ['owed' => (float) $r['owed'], 'open' => (int) $r['n']];
            }
        }
        $rentOwe = (new \App\Models\RentalBillingModel())->outstandingSummary(['school_id' => $tenantId])['by_affiliate'] ?? [];
        $affiliatesBox = ['school' => [], 'rental' => []];
        foreach ($affRows as $r) {
            $rid  = (int) $r['id'];
            $rent = (int) $r['is_rental'] === 1;
            $owe  = $rent ? ($rentOwe[$rid] ?? null) : ($affOwe[$rid] ?? null);
            $affiliatesBox[$rent ? 'rental' : 'school'][] = [
                'id'     => $rid,
                'name'   => trim((string) $r['name']) !== '' ? $r['name'] : 'Affiliate #' . $rid,
                'active' => $r['status'] === 'active',
                'owed'   => round((float) ($owe['outstanding'] ?? $owe['owed'] ?? 0), 2),
                'open'   => (int) ($owe['open_invoices'] ?? $owe['open'] ?? 0),
            ];
        }

        // Studio Availability = the school's locations, today, through the ONE occupancy
        // engine (RentalAvailabilityService via studioAvailabilityPreview(): classes,
        // rental bookings, events, additional hours). Inactive locations are never "free".
        $studiosBox = [];
        $nowHm      = date('H:i');
        foreach ((new \App\Models\LocationModel())->getForTenant($tenantId) as $loc) {
            $active = (int) ($loc['status'] ?? 0) === 1;
            $tl     = $active ? $this->studioAvailabilityPreview($tenantId, (int) $loc['id'], date('Y-m-d')) : [];
            $busy   = array_values(array_filter($tl, static fn ($s) => $s['label'] !== 'Available'));
            $nowSeg = null;
            foreach ($busy as $s) { if ($s['start'] <= $nowHm && $nowHm < $s['end']) { $nowSeg = $s; break; } }
            $next = null;
            foreach ($busy as $s) { if ($s['start'] > $nowHm) { $next = $s; break; } }
            $studiosBox[] = [
                'id'       => (int) $loc['id'],
                'name'     => $loc['name'],
                'active'   => $active,
                'classes'  => count(array_filter($busy, static fn ($s) => $s['label'] === 'School Class')),
                'rentals'  => count(array_filter($busy, static fn ($s) => $s['label'] === 'Rental Booking')),
                'events'   => count(array_filter($busy, static fn ($s) => $s['label'] === 'Event')),
                'now'      => $nowSeg,
                'next'     => $next,
                'timeline' => $tl,
            ];
        }

        $out = [
            'affiliatesBox' => $affiliatesBox,   // V5.9.603
            'studiosBox'    => $studiosBox,      // V5.9.603
            // Plan/quota/storage is global and slow-moving (7 queries), and it is
            // never part of the semester-refresh payload — so memoising it keeps
            // it off the hot path for AJAX refreshes entirely.
            'planUsage'         => $this->cached('dash_v22_plan_' . $tenantId, 60,
                                       static fn () => (new \App\Libraries\PlanLimitService())->usage($tenantId)),
            'studentActivity'   => $studentActivity,
            'overdueProducts'   => $overdueProducts,
            'stats'             => $stats,
            'enrollments'       => $enrollments,
            'recentPayments'    => $recentPayments,
            'pendingFees'       => $pendingFees,
            'pendingFeesCount'  => $pendingFeesCount,
            'events'            => $events,
            'bdays'             => $bdays,
            'topClasses'        => $topClasses,
            'todayClasses'      => $todayClasses,
            'attendanceSummary' => $attendanceSummary,
            'attendanceMarking' => $attendanceMarking,
            'newThisMonth'      => $newThisMonth,
            'pendingStudents'   => $pendingStudents,
            'pendingPayments'   => $pendingPayments,
            // V5.9.624 — All Time = everything received except archived semesters.
            'totalCollected'    => $semesterId ? (float) $payStats['collected']
                                       : (new \App\Models\PaymentModel())->collectedExcludingArchived($tenantId),
            'collectionBilled'  => (float) $invStats['total_billed'],
            'revCompare'        => $revCompare,
            'studentStatus'     => $ss,
            'revTrendRaw'       => $revTrend,
            'todayCount'        => count($todayClasses),
            'revTypeRaw'        => $revType,
            'payRaw'            => ['paid' => (float) $pay['paid'], 'pending' => (float) $pay['pending'], 'overdue' => (float) $pay['overdue']],
            'ssRaw'             => ['active' => (int) $ss['active'], 'pending' => (int) $ss['pending'], 'inactive' => (int) $ss['inactive'], 'suspended' => (int) $ss['suspended']],
            'topClassesRaw'     => array_map(fn ($r) => ['name' => $r['name'], 'cnt' => (int) $r['cnt']], $topClasses),

            // ── V2.2.000 ──
            'attention'         => $attention,
            'unmarkedClassIds'  => $unmarkedClassIds,
            'dueToday'          => $dueOpen,   // V5.9.501 — no view reads this; kept for compatibility
            'expiringRentals'   => $expiringRentals,
            'collectionRate'    => $collectionRate,
            'attendancePct'     => $attendancePct,
            'avgClassSize'      => $avgClassSize,
            'enrollTrendRaw'    => $bi['enrollTrend'],
            'attTrendRaw'       => $bi['attTrend'],
            'classUtilization'  => $bi['utilisation'],
            'atRiskStudents'    => $atRisk,
            'atRiskCount'       => $atRiskCount,
            'selectedSemesterId'=> $semesterId,
            'activeClassList'   => $activeClassList,
            'activityFeed'      => $activityFeed,
            'inactiveStudents'  => $inactiveStudents,
            'insightCounts'     => ['overdueStudents' => $overdueStudentCount, 'overdueAwaitingApproval' => $overdueAwaiting],
        ];

        // Smart Insights — derived purely from the array above (zero queries).
        // Swapping RuleBasedInsightProvider for an LLM-backed implementation is
        // a one-line change here; the view never knows the difference.
        $provider = new \App\Services\Insights\RuleBasedInsightProvider();
        $out['insights'] = $provider->insights($out);

        return $out;
    }

    private function schoolDashboard(int $tenantId): string
    {
        $semesterId = $this->resolveDashboardSemesterId($tenantId);
        $data       = $this->buildSchoolDashboardData($tenantId, $semesterId);

        return view('admin/school_dashboard', $data + [
            'title'              => 'School Dashboard',
            'userName'           => session()->get('user_name') ?: 'Admin',
            'semesters'          => (new \App\Models\SemesterModel())->where('tenant_id', $tenantId)
                                        ->where('status !=', 'archived')
                                        ->orderBy('priority', 'ASC')->orderBy('start_date', 'DESC')->findAll(),
            'selectedSemesterId' => $semesterId,
            // V5.9.000 — each term's DERIVED lifecycle (SemesterService) so the
            // selector can mark finished/upcoming terms instead of calling them active.
            'semesterLifecycle'  => (static function () use ($tenantId) {
                $svc = new \App\Services\SemesterService(); $m = [];
                foreach ($svc->selectorOptions($tenantId) as $s) { $m[(int) $s['id']] = $svc->deriveStatus($s); }
                return $m;
            })(),
            'revTrend'           => json_encode($data['revTrendRaw']),
            'revTypeJson'        => json_encode($data['revTypeRaw']),
            'payBreak'           => json_encode($data['payRaw']),
            'ssJson'             => json_encode($data['ssRaw']),
            'topClassesJson'     => json_encode($data['topClassesRaw']),
        ]);
    }

    /**
     * V2.1.001 — AJAX refresh endpoint for the semester selector: same data
     * as schoolDashboard() (via the shared builder above), returned as JSON
     * so the dashboard can update in place without a full page reload. List
     * widgets are rendered through the SAME partial views the initial page
     * load uses (app/Views/admin/dashboard/_*.php), so there is exactly one
     * copy of each widget's markup.
     */
    public function data(): \CodeIgniter\HTTP\ResponseInterface
    {
        $role     = (string) session()->get('user_role');
        $tenantId = (int) session()->get('tenant_id');

        if (!in_array($role, ['school_admin', 'affiliate_admin', 'staff'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Access denied.']);
        }

        $semesterId = $this->resolveDashboardSemesterId($tenantId);
        $data       = $this->buildSchoolDashboardData($tenantId, $semesterId);

        return $this->response->setJSON([
            'ok'                 => true,
            'selectedSemesterId' => $semesterId,
            'kpi' => [
                'totalClasses'   => (int) $data['stats']['total_classes'],
                'collected'      => $data['totalCollected'],
                'feesOutstanding'=> (float) $data['stats']['fees_outstanding'],
                'pendingStudents'=> $data['pendingStudents'],
                'upcomingEvents' => count($data['events']),
            ],
            'charts' => [
                'revTrend'    => $data['revTrendRaw'],
                'revType'     => $data['revTypeRaw'],
                'pay'         => $data['payRaw'],
                'ss'          => $data['ssRaw'],
                'topClasses'  => $data['topClassesRaw'],
                'enrollTrend' => $data['enrollTrendRaw'],
                'attTrend'    => $data['attTrendRaw'],
            ],
            // Every list/section below is rendered through the SAME partial the
            // initial page load uses, so markup can never drift between the two.
            'html' => [
                'recentPayments'    => view('admin/dashboard/_recent_payments', ['recentPayments' => $data['recentPayments']]),
                'pendingFees'       => view('admin/dashboard/_pending_fees', ['pendingFees' => $data['pendingFees']]),
                'enrollments'       => view('admin/dashboard/_enrollments', ['enrollments' => $data['enrollments']]),
                'attendanceSummary' => view('admin/dashboard/_attendance_summary', ['attendanceSummary' => $data['attendanceSummary'], 'attendanceMarking' => $data['attendanceMarking']]),
                'attention'         => view('admin/dashboard/_attention', [
                    'attention' => $data['attention'], 'expiringRentals' => $data['expiringRentals'],
                ]),
                'kpis'              => view('admin/dashboard/_kpis', [
                    'stats' => $data['stats'], 'totalCollected' => $data['totalCollected'],
                    'attendancePct' => $data['attendancePct'], 'attendanceMarking' => $data['attendanceMarking'], 'pendingFees' => $data['pendingFees'],
                    'pendingFeesCount' => $data['pendingFeesCount'],
                    'avgClassSize' => $data['avgClassSize'], 'selectedSemesterId' => $semesterId,
                ]),
                'schedule'          => view('admin/dashboard/_schedule', [
                    'todayClasses' => $data['todayClasses'], 'unmarkedClassIds' => $data['unmarkedClassIds'],
                ]),
                'needsAttention'    => view('admin/dashboard/_needs_attention', ['atRiskStudents' => $data['atRiskStudents']]),
                'insights'          => view('admin/dashboard/_insights', ['insights' => $data['insights']]),
                'rate'              => view('admin/dashboard/_collection_rate', ['collectionRate' => $data['collectionRate'], 'payRaw' => $data['payRaw'], 'collectionBilled' => $data['collectionBilled']]),
                'calendar'          => view('admin/dashboard/_calendar', ['events' => $data['events']]),
                'people'            => view('admin/dashboard/_people', [
                    'pendingStudents' => $data['pendingStudents'], 'inactiveStudents' => $data['inactiveStudents'],
                    'newThisMonth' => $data['newThisMonth'], 'bdays' => $data['bdays'],
                ]),
            ],
        ]);
    }
}
