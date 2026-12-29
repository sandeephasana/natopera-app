# NATOPERA Celebrations v1.2.0 — Production-Readiness Audit (2026-10-23)

Scope: audit of the implemented Smart Celebrations / Real-Time Action Alerts / Full-Screen Confetti feature
(design in `CELEBRATIONS.md`), closure of the workflows that were previously untested, and the deployment
prerequisites. No rebuild. **Nothing was deployed; no production migration was executed.**

Local test environment: PHP 8.4 CLI server on `127.0.0.1:8099` with Brevo hard-off (asserted before boot),
MariaDB 10.4 `natopera`, marker fixtures `ZZCEL` (removed afterwards, zero residue verified). Production runs
PHP 8.2; nothing newer than PHP 8.0 syntax is used.

---

## 1. The five rules — implementation and evidence

| # | Rule | Implementation | Tested by |
|---|---|---|---|
| 1 | Full-screen confetti only for the **current payer's genuinely confirmed payment** (online success, finance-approved manual, confirmed subscription) | `CelebrationService::paymentConfirmedOnline()` (called only inside `settleOnline()` after gateway success/capture), `paymentVerified()` (only after `PaymentModel::approve()` returned a row) and `subscriptionActivated()` with `amount > 0` (after PayPal capture) are the only writers of `level = full`, and only for the payer's principal. Submission, staff-recorded, lineup, settled-for-finance and failed/pending/refunded paths never produce `full`. | Harness T5–T10, T15; browser R1 (simulated gateway → full for payer, finance gets a burst only), R2 (created/unapproved/cancelled PayPal orders → nothing), regression S1/S2 (parent and student full panels), A1 "school side never gets the full-screen blast" |
| 2 | Linked parent and student receive appropriate smaller celebrations/alerts, **subject to authorization and the existing family relationship** | `queueForStudent()` mirrors to parent accounts found by the same `parent_email`+tenant rule the parent portal uses, tags `meta.student_id`, rewrites links with `mapParentLink()`/`parent_link`. Parents' alerts = union of their active children's notifications (`Parents\Notifications` scope). Rows are read only where the principal column equals the session id. | Harness T4 (linkage, link rewrite, child tag), T6/T10/T11/T15 (parent copies); browser S2 (parent portal links, child-scoped burst), R3 "GET celebrate/pending returns only the caller's own rows", A1 "admin cannot ack a student's row" |
| 3 | Event lineup assignments and staff-recorded payments use **smaller** celebrations | `eventLineup()` → `burst` (👍 theme); `paymentRecordedByStaff()` → `burst` for student/parents, `toast` for the recorder. | Harness T9, T15 |
| 4 | Confetti preference **per browser**; no tenant-wide setting | `localStorage nato_celebrate_quiet` only (`NatoCelebrate.setQuiet/isQuiet`, "Turn off confetti" on the full panel). No settings table, no feature flag added. | Browser R8 (toggle stops the canvas, persists across reload, can be re-enabled) |
| 5 | Public **school** self-registration unchanged | `/register-school*` (`SchoolRegistration`, OTP, `registration.submitted` event) untouched — confirmed by `grep`; only **student** self-registration (`Auth::completeStudentRegistration`) gained the school-side burst and the login-page flash. | File diff; browser R5 covers the student flow only |

No conflict with existing business requirements was found. One adjacent proposal is listed in §6 (not implemented).

## 2. Workflow verification matrix

| Workflow | Status | Evidence | Remaining gap |
|---|---|---|---|
| Online fee payment, simulated gateway (student) | **Verified in browser** | R1: pay form → `settleOnline()` → full panel "Payment Successful! 🎉", $75.00, rows invoice/method/reference, "Paid in full" chip; DB payment `completed`, order `paid 75/75 due 0`; finance burst ×2 + invoice-settled ×2; refresh no replay; second attempt on settled invoice refused with no row/celebration | — |
| Online fee payment, **real PayPal sandbox** (parent) | **Partially verified** | R2 with the tenant's existing sandbox gateway: order created, buyer redirected to `sandbox.paypal.com` approval; created-but-unapproved order → no payment row, no celebration; capture of unapproved order → "not completed" flash, no settlement, no celebration; replayed callback → nothing; cancel → nothing; no overlay anywhere | **Blocked:** buyer approval + successful capture needs a sandbox *buyer* login (not available). The post-capture code path (`settleOnline()`) is the same one exercised by R1 and harness T10 |
| Manual payment submission (student/parent) | **Verified** | Harness T5 (restrained burst, "Awaiting verification", never "approved"); regression A1 alert from the existing "verification required" notification; R1 "manual attempt never queues payment success" | — |
| Manual payment approval (finance) | **Verified** | Harness T6 (payer full + approver burst with outstanding balance, replay no-op); regression S1/S2 full panels | Approval screen itself exercised via controller path in harness; UI click covered for the sibling rental/affiliate screens |
| Failed / pending / refunded payments | **Verified** | Harness T7: `logFailed`, `submitManual`, `refund` queue nothing; refund maths unchanged | — |
| Repeated gateway callbacks | **Verified** | Harness T10 (same payment id twice → no new rows); R2 replayed `paypal-return` → nothing; dedupe UNIQUE key | Successful-capture replay not reproducible without buyer login (upstream guard: `fee_intent` removed after success) |
| Rental billing approval (school admin UI) | **Verified in browser** | R3: approve button on `admin/rental-billing/view` → submission `approved`, invoice 100/300 → 150/300 `partially_paid`; burst queued for the affiliate's admins only, type "Payment verified successfully."; existing notification still written; replayed POST → no duplicate celebration, amount unchanged; **cross-tenant** admin cannot view (denied) or approve (state unchanged) | Pre-existing: a replayed approval writes a second *notification* row (see §6) |
| Affiliate billing approval (school admin UI) | **Verified in browser** | R4: approve → payment `approved`, invoice 80/200 `partially_paid`; burst for affiliate admins only; replay → no duplicate (first-approval guard + dedupe) | — |
| Public student self-registration → login page | **Verified in browser** | R5: form submit → pending student → one-shot "Registration submitted!" burst with "Pending approval" on `student/login`; no email/password in the message; refresh after consumption shows nothing; school admin notification written once; 👏 burst queued for admins only, never for the registrant | — |
| School-side 👏 near-real-time | **Verified in browser** | R5: the admin's already-open tab showed "New student registration received!" (clap theme, Review registration → the new student) within the poll interval | Polling (20 s), not a socket |
| Registration approval → welcome | **Verified in browser** | R5: approve via student profile → active; in-app "Registration approved — welcome!" alert; welcome ⭐ on the student's first sign-in (mobile viewport); toggling again never re-queues; refresh no replay | **Defect found and fixed:** `Admin\Students::toggle` referenced an undefined `$this->userId` → notice → 500 after the approval email (would have broken approvals in production). Now `session()->get('user_id')` |
| Enrollment confirmed | Verified (harness + regression) | T11; S1/S2 star burst, class-details link, parent/child link | — |
| Event lineup | Verified (harness) | T15 | No browser run of `addPerformer` (service shape + dedupe covered) |
| Achievements, onboarding milestone, bulk import | Verified (harness) | T15 | No browser run |
| Acknowledgement scope | **Verified** | Harness T3; A1 admin `POST celebrate/ack` on a student's row → `acked 0`; R3 pending returns only own rows | — |
| Concurrent polling / tabs / refresh | **Verified** | R6: two simultaneous polls deliver once (`SELECT … FOR UPDATE` claim); page load re-delivers an un-acknowledged item once (documented fallback); after acknowledgement nothing anywhere; further polls empty | — |
| Notification click | **Verified** | A1: alert → `notify/open/{id}` → marked read → destination | — |
| Celebration failure isolation | **Verified** | R7 with `nato_celebrations` renamed away: student dashboard 200, staff Record Payment writes the payment row (303 redirect), invoice page 200, failures logged | — |
| Unauthenticated access | Verified | `GET celebrate/pending` → 401 JSON; `POST celebrate/ack` → 403 (CSRF) | — |
| Frontend quality | **Verified** | S1/S2/A1/R8: desktop + mobile layouts, bottom sheet inside the visual viewport, reduced motion → no canvas, focus/Esc/Continue, canvas removed on dismissal, no horizontal overflow, assets 200, zero manager JS errors | — |

## 3. Results

**Executed and passed**

| Suite | Result |
|---|---|
| Service harness (CLI, real DB, rolled back) — `harness_service.php` | **72 / 72** |
| Browser regression (Playwright) — `pw_test.js` | **63 / 63** |
| Browser readiness audit (Playwright + HTTP) — `pw_ready.js` | **69 / 69** |
| Unauthenticated probes (curl) | 2 / 2 |

**Failed:** none outstanding. Failures seen during the audit were fixed and re-run:
`Students::toggle` undefined property (real defect); test-script issues (POST redirects are 303, pay-form
amount is read-only, PayPal token must be read from the server redirect, log file is dated in the app timezone,
notification checks must not compare against the MySQL server clock).

**Blocked**

| Test | Why |
|---|---|
| PayPal buyer approval → successful capture → `settleOnline()` with a real capture id | Needs a PayPal sandbox **buyer** account to approve the order; none available here. Order creation, unapproved capture, replay and cancel were exercised against the real sandbox. |

## 4. Hardening applied during the audit

| Change | File | Why |
|---|---|---|
| `INSERT IGNORE` → plain `INSERT`, MySQL error 1062 = duplicate no-op (superseded the interim `ON DUPLICATE KEY UPDATE` at the release gate) | `CelebrationService::queue()` | `IGNORE` would also have swallowed foreign-key/type errors; the result no longer depends on the driver found-rows flag; every other error is logged (harness T17) |
| Poll delivery claims rows with `SELECT … FOR UPDATE` in a short transaction | `CelebrationService::pendingFor()` | Two tabs polling at the same instant could both receive a row (R6 now proves exactly-once) |
| `query()` returning `false` handled | `CelebrationService::pendingFor()` | With `DBDebug=false` (production) a failed query returns `false` instead of throwing |
| `$this->userId` → `session()->get('user_id')` | `Admin\Students::toggle` | Undefined property notice → 500 after approval (found by R5) |

## 5. Schema and deployment safety

* **Consistency:** `database_migration/74_celebrations.sql` and `app/Database/Migrations/2026-10-23-100001_CreateNatoCelebrations.php` define the same 19 columns/types, the UNIQUE `dedupe_key`, 4 secondary indexes and 4 `ON DELETE CASCADE` foreign keys (verified by column diff and `SHOW CREATE TABLE`). The SQL is `CREATE TABLE IF NOT EXISTS` plus a guarded `INSERT` into `migrations`; re-running it is a no-op (verified). `spark migrate:status` lists the migration as migrated.
* **Existing data:** purely additive — no `ALTER`, no writes to `nato_notifications`, `nato_payments`, `nato_orders`, `nato_subscriptions` or any existing table. FKs reference `nato_tenants`, `nato_users`, `nato_students`, `nato_parent_accounts` (all `INT UNSIGNED` ids). Dropping the table removes only celebrations.
* **Migration order:** apply `74_celebrations.sql` (controlled method: backup → dry-run on a throwaway copy → apply) **before** uploading code. If code lands first, every page still renders: `celebrate_boot()` catches the missing table and logs; queue writes fail silently (logged); payments/approvals complete normally (R7).
* **Deployment order / manifest:** upload all files in `CELEBRATIONS.md §2` — new files first (`CelebrationService.php`, `celebrate_helper.php`, `partials/celebrate.php`, `Celebrations.php`, `celebrate.js`, `celebrate.css`), then modified files. Manual deploys here have missed new files before; without the service or helper every page 500s.
* **Required environment:** none. No new `.env` key, queue, cron, socket or vendor package. Polling interval is a constant (`pollMs` 20000) in `celebrate_helper.php`.
* **Rollback:** (1) remove the four `include('partials/celebrate')` lines (layouts admin ×2, app, parent) and the one in `auth/student_login.php` — or simply leave them, the partial degrades to nothing when the table is absent; (2) `DROP TABLE nato_celebrations; DELETE FROM migrations WHERE version='2026-10-23-100001';` (3) the service calls inside controllers are best-effort and can stay. No data outside the new table is affected.
* **Cache/CDN:** asset URLs carry `?v=filemtime`; no manual cache bust needed.

## 6. Open items requiring a business or product decision

1. **PayPal end-to-end capture** remains unverified against the live sandbox (needs a buyer login). Recommended before go-live: one real sandbox payment by the school's own tester, confirming one full-screen panel, one payment row and one set of finance bursts.
2. ~~Replayed rental approval writes a second notification row~~ — **fixed at the release gate** (same-decision replay guard in `RentalBilling::reviewSubmission` and `AffiliateBilling::reviewPayment`, regression-tested; see `CELEBRATIONS-RELEASE-GATE.md` §3).
3. **School-side burst for every online payment** reaches every finance user (spec §2-D). Busy schools may prefer only the invoice-settled burst — one line in `paymentConfirmedOnline()`.
4. No student self-enrollment for events, no registration-rejected workflow, no automatic due-soon/overdue alerts (see `CELEBRATIONS.md §9`).
5. No tenant-wide confetti switch (per rule 4). Public **school** registration unchanged (rule 5); no change proposed.

## 7. Readiness statement

Locally the feature is complete, idempotent, isolated from the financial transactions it decorates, and
exercised across all portals on desktop and mobile with reduced motion. **This is not a production sign-off:**
the live-gateway capture path is unverified end to end, and production differs in PHP version and database
host. Go-live requires the SQL applied by the controlled method, the full new-file manifest uploaded, and one
real sandbox or small live payment observed by a human before announcing the feature.
