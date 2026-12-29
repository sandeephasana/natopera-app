# NATOPERA Celebrations v1.2.0 — Production Release Gate (2026-10-23)

Final gate over the implemented feature (`CELEBRATIONS.md`) and its readiness audit (`CELEBRATIONS-READINESS.md`).
No rebuild. **No production change was made: no deployment, no production migration, no production data touched.**
Everything below that says "verified" was verified **locally** (PHP 8.4.8 CLI server, MariaDB 10.4.21) unless it
explicitly says it was checked against production facts.

---

## 0. Recommendation

**CONDITIONAL GO.** Ship when the five conditions in §9 are met; the two that need a human are (a) one real
PayPal sandbox capture by an authorised sandbox buyer and (b) confirmation of the production MySQL version/engine.

---

## 1. PHP runtime compatibility (production = PHP 8.2)

| Check | Result | Evidence |
|---|---|---|
| Production runtime | PHP **8.2** per `PRODUCTION-CHECKLIST.md` / `PRODUCTION-DEPLOYMENT.md` (`composer.json` requires `^8.1`, CI4 4.6.4) | docs grep |
| Syntax/API newer than PHP 8.0 in new or modified files | **None found.** Static scan for 8.3/8.4 features (`json_validate`, typed class constants, `#[\Override]`, `mb_str_pad`, `str_increment`, `array_find/any/all`, `mb_trim`, property hooks, asymmetric visibility, `new X()->m()` chaining, `\Dom\`) → no hits | grep over the 28 touched PHP files (re-run 2026-10-25) |
| Features used | `match`, `str_starts_with/ends_with/contains`, arrow functions, nullable/union types, `static fn` — all PHP 8.0+ | grep |
| Framework assumptions | `redirect()->with()`, `session()`, `base_url()`, `view()`, `helper()`, Query Builder, `transBegin/Commit/Rollback`, `db->query()->getResultArray()`, `affectedRows()`, `error()` — all CI4 4.x public API; routes registered in `Config/Routes.php`; filters untouched | code |
| `DBDebug=false` in production | A failed `query()` returns `false` instead of throwing — handled in `pendingFor()` and `queue()` | R7 (table missing) + code |
| Lint | `php -l` clean on every touched file under PHP 8.4 | this session |
| **Limitation** | No PHP 8.2 binary exists on this machine (Homebrew `php@8.4`, Herd `php84` only), so 8.2 verification is **static**, not executed | — |

## 2. Database compatibility (production = MySQL 8 target, MariaDB 10.4+ fallback; version **not verified**)

The existing deployment docs record the production MySQL version as *Not Verified*. Everything used is standard
on MySQL 5.7+/8.0 and MariaDB 10.2+ with InnoDB:

| Feature | Where | MySQL 8 | MariaDB 10.4 | Note |
|---|---|---|---|---|
| `CREATE TABLE IF NOT EXISTS`, `ENGINE=InnoDB`, `utf8mb4_unicode_ci` | `74_celebrations.sql` | ✓ | ✓ (local) | utf8mb4_unicode_ci explicitly set (MySQL 8 default would be 0900_ai_ci — harmless either way) |
| `ENUM('full','burst','toast')`, `LONGTEXT`, `DECIMAL(10,2)`, `DATETIME DEFAULT CURRENT_TIMESTAMP` | table | ✓ | ✓ | |
| UNIQUE `dedupe_key` (varchar 140), 4 secondary indexes | table | ✓ | ✓ | |
| 4 FKs `ON DELETE CASCADE` → `nato_tenants/users/students/parent_accounts(id)` | table | ✓ | ✓ | referenced ids are `INT UNSIGNED` PKs; types match |
| `INSERT INTO migrations … SELECT … FROM DUAL WHERE NOT EXISTS` | SQL | ✓ | ✓ | guarded, idempotent (re-run verified) |
| Plain `INSERT` + duplicate-key error **1062** treated as the no-op | `queue()` | ✓ | ✓ | independent of `CLIENT_FOUND_ROWS`; CI4 default `foundRows=false` anyway |
| `SELECT … FOR UPDATE` inside `transBegin/transCommit` | `pendingFor()` | ✓ InnoDB | ✓ InnoDB | row locks on the principal's own rows only; R6 proves exactly-once |
| `FIELD(level,'full','burst','toast')` in ORDER BY | `pendingFor()` | ✓ | ✓ | |
| Transactional semantics | all | InnoDB | InnoDB | `ENGINE=InnoDB` is explicit; FKs require InnoDB |

**Local verification:** SQL file and CI migration define identical 19 columns; `SHOW CREATE TABLE` matches; SQL
re-run is a no-op; `spark migrate:status` lists the migration as applied; FK cascade present.

**Operator pre-check on production (read-only, run before applying):**
```sql
SELECT VERSION();                                   -- expect MySQL 5.7+/8.0 or MariaDB 10.2+
SHOW ENGINES;                                       -- InnoDB = YES/DEFAULT
SHOW CREATE TABLE nato_parent_accounts\G            -- id int unsigned PK (FK target)
SELECT COUNT(*) FROM migrations WHERE version='2026-10-23-100001';   -- 0 before, 1 after
```

## 3. Defect resolution — duplicate notification on replayed approval

**Before:** re-posting an already-approved rental submission re-ran the review write, recomputed the invoice and
wrote a **second** "Rental Payment Approved" notification (celebration was already deduplicated). The affiliate
billing approval had the same shape (second notification; receipt and celebration already guarded).

**Fix (minimal, both controllers):** a replay guard before any write — the *same* decision applied twice is a no-op
with a "already approved. Nothing changed." flash; a different decision (approve → reject correction) still runs.

| File | Change |
|---|---|
| `app/Controllers/Admin/RentalBilling.php` `reviewSubmission()` | `if ($sub['status'] === $decision) return back()` |
| `app/Controllers/Admin/AffiliateBilling.php` `reviewPayment()` | `if ($payment['status'] === $decision) return back()` |

**Regression tests added and passing:**
- Browser/HTTP (`pw_ready.js` R3/R4): approve via the real UI, then replay the POST → notification count
  unchanged, `reviewed_at/by` unchanged, no audit row, `amount_paid` unchanged, no second celebration, page still renders.
  Same for affiliate billing.
- Harness T18: model-level — `reviewSubmission()` + `updateAmountPaid()` twice leaves `amount_paid/status` identical;
  `affiliatePaymentApproved()` twice queues one celebration.

## 4. Idempotency and recipients per payment path (reviewed)

| Path | Trigger point (after success only) | Business idempotency | Celebration dedupe key | Recipients |
|---|---|---|---|---|
| Online payment confirmed | `Student/Parents\Payments::settleOnline()` after simulated success or PayPal `capture()` success | `fee_intent` removed after success; balance re-validated before capture; settled invoice refuses further payments (R1) | `payonline:{paymentId}:{principal}` | payer → **full**; other side of the family → burst; tenant finance roles → burst "Payment verified successfully." |
| Manual payment approved | `PaymentApprovals::approve()` only when `PaymentModel::approve()` returned a row (`pending_verification` → `completed`) | `approve()` returns null when already processed | `payverified:{paymentId}` / `payapproved:{paymentId}` | student + parents → **full**; approver → burst |
| Subscription activated | `PlanUsage::activatePlan()` after PayPal capture (or free plan) | `sub_intent` removed after capture | `sub:{tenant}:{paypalRef}` (free: `free-{plan}-{date}`) | actor → **full** if paid, burst if free |
| Rental approval | `RentalBilling::reviewSubmission()` | **new** same-decision guard + existing balance check | `rentalpay:{submissionId}` | affiliate tenant's `affiliate_admin` users → burst |
| Affiliate billing approval | `AffiliateBilling::reviewPayment()` | **new** same-decision guard + existing first-approval receipt guard | `affiliatepay:{paymentId}` | affiliate tenant's `affiliate_admin` users → burst |
| Staff-recorded payment | `Payments::store()` | balance gate | `payrecorded:{paymentId}` | student + parents → burst; recorder → toast |

Failed, pending, cancelled, refunded and unapproved-capture paths queue nothing (harness T7, R2).

## 5. PayPal sandbox capture — the exact test still required (NOT executed)

Blocked because it needs a PayPal **sandbox buyer** login, which is not available here. Executed instead: order
creation against the real sandbox, capture of an unapproved order (refused, nothing settled), replayed return,
cancel — all without a celebration.

**Procedure (do on the isolated/staging server, Brevo off):**
1. Pre-req: the tenant's PayPal gateway row active in sandbox mode (`nato_tenant_gateways`: `gateway='paypal'`,
   `mode='sandbox'`, `is_active=1`); a sandbox *personal* buyer account from developer.paypal.com → Sandbox → Accounts.
2. Sign in as a student (or parent) with an invoice balance ≥ $5. Open **Pay**, choose **PayPal**, keep "Pay in Full",
   click **Pay Now** → browser lands on `sandbox.paypal.com/checkoutnow?token=…`.
3. Log in as the sandbox buyer and approve. PayPal redirects to `/student/payments/paypal-return?token=…&PayerID=…`.
4. **Expected (all must hold):**
   - redirect to `/student/fees` with "Payment of $X received. Thank you!";
   - full-screen panel "Payment Successful! 🎉", amount $X, rows Invoice / Method **PayPal** / Reference `PAYPAL-<captureId>`;
   - `SELECT status, method, transaction_ref FROM nato_payments WHERE order_id=? ORDER BY id DESC LIMIT 1` → `completed | paypal | PAYPAL-…` (exactly one new row);
   - `nato_orders.paid_amount` increased by X, `status` partial/paid;
   - `nato_celebrations`: one `payment_confirmed`/`full` row for the payer, one `payment_verified_staff` burst per finance user, `invoice_settled` rows only if fully paid;
   - refresh `/student/fees` → nothing replays;
   - re-request the same `paypal-return` URL → "Your payment session expired" and **no** second payment row or celebration.
5. Record the capture id and the row counts in this document before marking the item passed.

## 6. Deployment manifest, sequence, backup, rollback, smoke tests

**New files (8)** — all must be uploaded; manual deploys here have missed new files before. Hashes live in
`CELEBRATIONS-MANIFEST.sha256` (regenerated 2026-10-25 after the post-gate changes in §12; verify with `shasum -a 256 -c`):
`app/Services/CelebrationService.php`, `app/Helpers/celebrate_helper.php`, `app/Views/partials/celebrate.php`,
`app/Controllers/Celebrations.php`, `public/assets/js/celebrate.js`, `public/assets/css/celebrate.css`,
`app/Database/Migrations/2026-10-23-100001_CreateNatoCelebrations.php`, `database_migration/74_celebrations.sql`.

**Modified files (28, all present, lint clean; hashes in the manifest):** `app/Config/Routes.php`; `app/Views/layouts/{admin,app,parent}.php`;
`app/Views/auth/student_login.php`; `app/Helpers/notify_helper.php`; `app/Controllers/{BaseController,Auth,NotificationCenter}.php`;
`app/Controllers/Parents/{Notifications,Payments}.php`; `app/Controllers/Student/Payments.php`;
`app/Controllers/Admin/{PaymentApprovals,Payments,Enrollments,Students,SchoolEvents,Classes,Calendar,PlanUsage,RentalBilling,AffiliateBilling,ImportWizard}.php`;
`app/Controllers/Teacher/Dashboard.php`; `app/Services/{BulkOperationService,SetupProgressService}.php`;
`app/Models/PaymentModel.php`; `CHANGELOG.md`.

**Sequence**
1. **Backup** (production host): `mysqldump --single-transaction --routines --triggers natopera > pre-v1.2.0-$(date +%F).sql`
   and copy the 28 modified files to `backup/pre-v1.2.0/` (the new files have no predecessor).
2. **Pre-check** (§2 queries). Abort if InnoDB is unavailable or the FK target types differ.
3. **Schema**: apply `database_migration/74_celebrations.sql` the controlled way (dry-run on a copy, then apply). Verify
   `SHOW CREATE TABLE nato_celebrations` and `SELECT COUNT(*) FROM migrations WHERE version='2026-10-23-100001'` = 1.
   Never `spark migrate` on this database (TECH-DEBT D1).
4. **Code**: upload new files first, then modified files. Maintenance window not required — pages keep working if the
   table or code arrive in either order (R7).
5. **Smoke tests** (§ below). 6. Announce only after the human-observed payment (§9).

**Rollback** (safe at any point; no other data affected):
`DROP TABLE IF EXISTS nato_celebrations; DELETE FROM migrations WHERE version='2026-10-23-100001';` then restore the 28
modified files from `backup/pre-v1.2.0/` (or leave the code: without the table every page still renders and only logs).

**Post-deployment smoke tests (no money moved)**
1. `curl -si https://application.natopera.com/celebrate/pending` → **401** JSON; `curl -si -X POST …/celebrate/ack` → **403**.
2. Sign in as a school admin: dashboard 200; page source contains `NATO_CELEBRATE`; `/assets/js/celebrate.js` and
   `/assets/css/celebrate.css` → 200; `GET /celebrate/pending?boot=1` → JSON `{celebrations:[],alerts:[],unread:n,max_id:n}`.
3. Sign in as a student and a parent: dashboards 200, no console errors, bell badge unchanged.
4. `tail -200 writable/logs/log-*.log | grep -c CelebrationService` → 0.
5. Business check with real data already in the queue: approve one genuinely pending manual payment → approver burst
   "Payment verified successfully." with the outstanding balance; the payer's next sign-in shows one full panel, once.
6. First real online payment observed by a human (see §5 expectations).

## 7. Finance-alert policy (reported, **not changed**)

**Current behaviour:** for every confirmed online fee payment, every active `school_admin`, `affiliate_admin` and `staff`
user of the tenant receives one "Payment verified successfully." burst (amount, student, invoice, outstanding balance),
plus an "Invoice settled" burst when the invoice becomes fully paid, plus the pre-existing "Payment received" notification
(bell + real-time alert toast).

| Option | Behaviour | Change required |
|---|---|---|
| **A — keep (spec §2-D literal)** | Every authorised finance user gets a burst per successful online payment | none |
| **B — relevant users / settled-only** | Drop the per-payment finance burst; finance keeps the existing "Payment received" alert and the compact "Invoice settled" burst (or restrict the burst to `school_admin` only) | delete (or edit roles of) the `queueForRoles(... 'payment_verified_staff' ...)` block in `CelebrationService::paymentConfirmedOnline()` — ≈12 lines, no schema change |

Recommendation for a 10+ staff tenant: B. Decision owner: product.

## 8. Test results (this gate, final code)

| Suite | Scope | Result |
|---|---|---|
| Service harness (CLI, real DB, rolled back) | dedupe, isolation, ack ownership, all domain events, failed/refund paths, FK error handling, **T18 approval replay**, **T19 click-to-celebrate** | **85 / 85** (re-run 2026-10-25) |
| Repository PHPUnit suite (`vendor/bin/phpunit`) | existing unit/session/database examples | **5 / 5** |
| Browser regression (`pw_test.js`) | student/parent/admin panels, coalescing, alerts, permissions, mobile, reduced motion | **63 / 63** (re-run 2026-10-25) |
| Browser readiness audit (`pw_ready.js`) | simulated online payment, real PayPal sandbox (create/unapproved/replay/cancel), rental + affiliate approval screens incl. cross-tenant and **replay guards**, public registration → login flash → approval → welcome, concurrency, failure isolation, frontend quality | **73 / 73**, **1 blocked** (two consecutive clean runs 2026-10-25) |
| Browser action feedback (`pw_actions.js`, added 2026-10-25) | "sweet alert" toasts for success/error flashes, suppression when a celebration carries the feedback, click-a-notification → 👏 / 🎉 / ⭐ once, pending notifications never celebrate | **20 / 20** |
| Unauthenticated probes | 401 / 403 | 2 / 2 |

**Failed:** none outstanding. One transient failure on the first gate run (R2 "cancel flash" check) passed on the
immediate rerun with diagnostics; the application path is a plain redirect with a flash and is unchanged — recorded as
test flakiness, not a product defect.

**Blocked:** PayPal buyer approval → successful capture (§5).

**Preserved behaviour:** payment calculations (R1: 75/75 → paid, due 0; harness T7/T8 refund and settle maths),
invoice generation, authentication/filters, tenant isolation (R3 cross-tenant denial), existing notifications
(still written once; alerts read them unchanged), subscriptions untouched.

## 9. Conditions for GO

1. Production **MySQL version/engine** confirmed with the §2 pre-check (InnoDB, 5.7+/8.0 or MariaDB 10.2+).
2. SQL applied by the controlled method **before or together with** the code; full **new-file manifest** uploaded (§6).
3. **Smoke tests** §6 steps 1–4 pass on production.
4. One **real sandbox or small live PayPal payment** observed by a human against the §5 expectations (settles once,
   celebrates once, no replay). Until then the live-gateway success path is unverified end to end.
5. Product decision on the **finance-alert policy** (§7) recorded; default is Option A as shipped.

## 10. Known risks

| Risk | Likelihood / impact | Mitigation |
|---|---|---|
| Live PayPal capture path behaves differently from the simulated path | Low / medium (no money is lost — celebration only; settlement code is pre-existing) | Condition 4 |
| Production DB version unknown | Low / high if not InnoDB | Condition 1; SQL is additive and rollback is one DROP |
| Manual deploy misses a new file → 500 on every page | Medium (has happened) / high | Manifest with hashes; smoke test 2 |
| Polling load: 1 request / 20 s per visible tab (3 light indexed queries) | Low | ≈ N/20 req/s for N concurrent visible tabs; raise `pollMs` in `celebrate_helper.php` if needed |
| Burst volume for large finance teams (Option A) | Low / annoyance | §7 Option B |
| Emoji particles depend on the OS emoji font | Low / cosmetic | fallback glyph; themes `paper`/`stars` are vector |
| Out of scope and unchanged: event self-enrollment, registration rejection, automatic due-date alerts | — | awaiting separate approval |

**Local test success ≠ production verification.** Everything above was executed on this workstation; production has
seen no change.

---

## 11. Release preparation status (2026-10-23, after the gate)

| # | Item | Status | Artifact | Locally verified | Production verification |
|---|---|---|---|---|---|
| 1 | Operator checklist: production DB version, InnoDB, FK compatibility (read-only SQL) | **PASS (prepared)** | `database_migration/74_celebrations_precheck.sql` — 13 labelled checkpoints with OK/FAIL/INFO verdicts | Script executes cleanly on MariaDB 10.4.21, zero FAIL | **NOT STARTED** — must be run by the operator on production (read-only) |
| 2 | PayPal sandbox capture test prepared for an authorised buyer | **BLOCKED (awaiting buyer)** | `CELEBRATIONS-PAYPAL-SANDBOX-TEST.md` — prerequisites, gateway activation (local/staging only), procedure, expected rows/celebrations/settlement/replay behaviour, verification SQL, result record, clean-up | Everything up to buyer approval verified (readiness R2); post-capture settle path verified with the simulated gateway (R1) | Not applicable until the sandbox run is recorded in §6 of that runbook; **must not be marked passed by anyone who did not observe it** |
| 3 | Finance-alert policy decision (Option A vs B) | **BLOCKED (awaiting product owner)** | §7 above | Current behaviour (A) is what ships; B is a ≈12-line change | — |
| 4 | Deployment manifest matches final sources | **PASS** | `CELEBRATIONS-MANIFEST.sha256` (8 new + 28 modified files, `shasum -c` format; regenerated 2026-10-25 after §12) | All 36 files verify against the current sources | Re-run `shasum -a 256 -c CELEBRATIONS-MANIFEST.sha256` on the server after upload |
| 5 | Final deployment checklist (backup, controlled SQL, full upload, smoke, rollback, post-deploy) | **PASS (prepared)** | `CELEBRATIONS-DEPLOYMENT-CHECKLIST.md` | — | **NOT STARTED** — nothing executed on production |

Production readiness is **not** claimed: items 2 and 3 are blocked on people, and every production-side step (pre-check,
SQL, upload, smoke tests, first observed payment) is NOT STARTED.

---

## 12. Post-gate changes (2026-10-25) — from the owner's hands-on test on the dev server

The owner exercised the feature on `localhost:8080` and asked for two things; a third defect surfaced while verifying.
The recommendation stays **CONDITIONAL GO** with the same §9 conditions; the manifest was regenerated (36 files).

| Change | What | Files | Tests |
|---|---|---|---|
| **Action feedback toasts ("sweet alert")** | Every page's `success / error / warning / info` flash is also shown as an auto-hiding top-right toast ("Success!" with a green check, "Error!" in red, …), 8–12 s, closable, stacked. Inline banners are untouched. A *success* toast is skipped when a celebration card/toast for the same page load already carries the feedback (no duplicates). Public pages unchanged. | `celebrate_helper.php` (`celebrate_flash_messages()`), `celebrate.js` (`flashToast`, `NatoCelebrate.flash()`), `celebrate.css` (`.ncf-flash`) | `pw_actions.js` F1 a–c |
| **Click a notification → celebrate** | Opening a notification (bell, center, alert toast) that stands for a celebratable outcome plays its celebration **once** on the landing page: registration received → 👏 (several, larger), enrollment → ⭐, payment approved/received → 🎉 burst (never the full-screen blast), event → 👍🎉, achievement → ⭐. Pending-verification, rejected, reminder, invoice and informational notifications never celebrate. Dedupe `notifclick:{notificationId}` per principal, 1-day TTL. | `CelebrationService::celebrateOnOpen()` + `classifyNotification()`, `NotificationCenter::open()`, `Parents\Notifications::read()` | harness T19, `pw_actions.js` F1 d / F2 |
| **Event lineup via class view / calendar** | `Admin\Classes::assignEvent` and `Admin\Calendar::assignEventFromCalendar` insert performers without going through `SchoolEvents::addPerformer`, so the 👍🎉 burst never fired from those screens (the owner's test used one of them). Both now call `eventLineup()` for the rows they actually insert. | `Classes.php`, `Calendar.php` (+ `event_date, venue` in the calendar's event select) | code path covered by harness T15 (service); UI path not browser-tested |
| **Flash messages eaten by background requests (defect, fixed)** | CodeIgniter ages flashdata on *every* request. A background AJAX call (help-tour status, bell count, celebration poll) landing between an action's redirect and its landing page silently removed "Payment approved…"-type messages — reproduced as an intermittent failure of the readiness cancel check and traced request-by-request. Fix: `BaseController::initController` re-keeps existing flash keys on any AJAX request that carries the session cookie; the celebration and notification controllers do the same explicitly. | `BaseController.php`, `Celebrations.php`, `NotificationCenter.php` | readiness suite: 3 failing runs → 2 consecutive clean runs after the fix |

Manifest: `CELEBRATIONS-MANIFEST.sha256` regenerated 2026-10-25 (8 new + 28 modified, all verify). Deployment checklist counts updated.
