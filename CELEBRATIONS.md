# Smart Celebrations, Real-Time Action Alerts & Full-Screen Confetti — V1.2.000

One unified feature built from the two specifications *"Smart Celebrations, Real-Time Action Alerts &
Engagement System"* and *"Full-Screen Confetti & Smart Celebration Effects"*. One server-side service decides
*who* gets *which* celebration strictly after a business operation succeeds; one browser-side manager renders
every celebration type (full-screen paper blast, clapping hands, stars, thumbs-up, compact confetti, toast) and
surfaces new `nato_notifications` rows as smart alerts. Nothing about gateways, approval rules, invoice maths,
subscription logic or the notification schema changed.

---

## 1. Existing components reused

| Reused | How |
|---|---|
| `nato_notifications` + `Notifier` (`notifyStudent/notifyRoles/notifyUser`, `dispatchChannels()`) | Every alert in the catalogue below is an existing notification row. New unread rows are surfaced as real-time toasts; no second notification system. One new in-app row (registration approved) is written through `NotificationModel::pushBulkStudents` so it does not double-email. |
| `NotificationCenter` (`/notify`, `notify/open/{id}`), `Parents\Notifications::read` | Alert click → mark read → follow link, exactly as the bell does. |
| `notify_helper` (`notify_type_meta`, `notify_time_ago`) | Alert icon/colour/label; new `notify_category()` derives `success / info / warning / action_required` from type + icon + title — no schema change. |
| Session principals + filters (`studentAuth`, `parentAuth`, `adminAuth`), CSRF (`csrf.js`), tenant isolation | `CelebrationService::principal()` reads the session only; endpoints are scoped per principal; POST is CSRF-protected. |
| Payment stack (`PaymentModel::recordPayment/approve/submitManual/bumpOrderPaid`, `TenantPaymentGatewayService`, `SubscriptionPaymentService`) | Triggers hang off the existing success points; the duplicate-submission lock, "already processed" guard and intent removal still run first. |
| `AuditModel`, `SetupProgressService`, `ImportService`, `StudentAchievementModel`, `EmailTemplate` | Milestone edges and copy sources; audit entries unchanged. |
| Design system (`theme.css` tokens, Plus Jakarta Sans, Remix icons, `motion.css` conventions), layouts `admin/app/parent` | One partial included at the end of `<body>`; light-mode tokens with fallbacks. |

No new framework or dependency. Vanilla JS + one `<canvas>`.

## 2. Files

**Created**

| File | Role |
|---|---|
| `database_migration/74_celebrations.sql` (+ CI mirror `app/Database/Migrations/2026-10-23-100001_CreateNatoCelebrations.php`) | `nato_celebrations` — per-principal queue; `dedupe_key` UNIQUE; FKs cascade |
| `app/Services/CelebrationService.php` | Only writer of the queue; one domain method per business event; delivery + acknowledgement |
| `app/Controllers/Celebrations.php` | `GET celebrate/pending`, `POST celebrate/ack` |
| `app/Helpers/celebrate_helper.php`, `app/Views/partials/celebrate.php` | Boot payload inlined into every authenticated layout (no extra request on page load) |
| `public/assets/js/celebrate.js`, `public/assets/css/celebrate.css` | The celebration manager (`window.NatoCelebrate`, aliases `CelebrationManager.show(type, data)` / `showCelebration(type, message, options)`) |

**Modified**: `app/Config/Routes.php`; `app/Views/layouts/{admin,app,parent}.php`, `app/Views/auth/student_login.php`;
`app/Helpers/notify_helper.php`; `app/Controllers/Auth.php`; `app/Controllers/Student/Payments.php`;
`app/Controllers/Parents/Payments.php`; `app/Controllers/Admin/{PaymentApprovals,Payments,Enrollments,Students,SchoolEvents,Classes,Calendar,PlanUsage,RentalBilling,AffiliateBilling,ImportWizard}.php`; `app/Controllers/{BaseController,NotificationCenter}.php`; `app/Controllers/Parents/Notifications.php`;
`app/Controllers/Teacher/Dashboard.php`; `app/Services/{BulkOperationService,SetupProgressService}.php`; `app/Models/PaymentModel.php`; `CHANGELOG.md`.

## 3. Architecture

**Principals.** A celebration belongs to exactly one of a staff/teacher/admin user (`user_id`), a student
(`student_id`) or a parent account (`parent_account_id`). A student celebration is mirrored to every active parent
account linked by `parent_email` in the same tenant, tagged with `meta.student_id` (multi-child households) and
with its link rewritten to the parent portal (`parent_link` or `mapParentLink()`).

**Levels** (`CelebrationService` chooses; the manager renders):

| Level | Rendering | Blocking? |
|---|---|---|
| `full` | Paper-confetti blast from the centre + top rain (≈1.5 s burst, ≈3 s fall) + centred white success panel with drawn checkmark, amount, invoice/method/reference rows, "View …" + "Continue". No dark backdrop; host and particle layer are `pointer-events:none`; panel stays until dismissed or navigation. | No — the page stays usable; the panel is a non-modal `role=dialog` with focus on its primary action, Esc closes |
| `burst` | Themed particle pop (≈1–2 s) + banner card, auto-dismiss 7.5 s, hover pauses | No — `role=status`, never steals focus; held while the user is typing in a field (falls back to a toast after 90 s) |
| `toast` | Enhanced toast, no particles | No |

**Themes** (`meta.theme`): `paper` (rectangles + streamers), `stars` (⭐ polygons + ✨), `clap` (👏 + paper),
`thumbs` (👍 + paper), `mini` (a few paper pieces). Every celebration has readable text; emoji only decorate.

**Flow.** action → server validates → DB write succeeds → `CelebrationService::<event>()` writes queue rows
(a plain `INSERT` where only MySQL error 1062 (duplicate key) is the silent no-op and every other DB error is logged) and the existing `Notifier` call writes the notification → the recipient's next page inlines
pending rows (`celebrate_boot()`), or the 20 s poll (`celebrate/pending`) delivers them → the manager renders and
POSTs `celebrate/ack` the moment the item is displayed. Items that are still queued when the user navigates away
are re-delivered on the next page.

## 4. The five business events (+ the others)

| # | Event (fires only after success) | Where | Recipients → celebration |
|---|---|---|---|
| A | Student self-registration received | `Auth::completeStudentRegistration` (after the duplicate check and `createStudent`) | School admins/staff/affiliate admin → **👏 burst** "New student registration received!", student name, chip **Pending approval**, action **Review registration** → `admin/students/view/{id}`. Existing "approval needed" notification → alert + badge. Registrant → one-shot public burst on `student/login`. |
| B | Enrollment confirmed | `Admin\Enrollments::notifyEnrollment` (store, storeForClass, Students::store, transfer) | Student + parents → **⭐ burst** "Congratulations! Your enrollment is confirmed." with class, semester, school; action **View class details** (`student/classes/view/{id}`) / parent **View child's classes** (`parent/child`). Existing enrollment notification + email unchanged. Transfer → toast. Shown once (server-side ack), never on every dashboard visit. |
| C | Payment submitted (manual, with proof) | `Student\Payments::submit`, `Parents\Payments::submit` (after the duplicate guard) | Payer → **🎉 restrained burst** "Payment submitted successfully." amount, invoice, method, chip **Awaiting verification**; never the word "approved". Finance → existing "verification required" notification → `action_required` alert. |
| C′ | Online payment confirmed (simulated charge success / PayPal capture) | `settleOnline()` in both controllers | Payer → **full-screen blast** "Payment Successful! 🎉" / "Your payment has been completed successfully." + amount, invoice, method, reference, "Paid in full" chip when settled. Other side of the family → burst. Finance → **burst** "Payment verified successfully." with amount, student, invoice, updated outstanding balance. |
| D | School approves a manual payment | `Admin\PaymentApprovals::approve` (`approve()` returns null when already processed) | Approver → **🎉 strong burst** "Payment verified successfully." + outstanding balance. Student + parents → **full-screen** "Payment verified! 🎉" on their next page view. Existing audit + student notification unchanged. Refunds/rejections/failed/pending never celebrate. |
| E | Student added to an event lineup | `Admin\SchoolEvents::addPerformer`, `Admin\Classes::assignEvent`, `Admin\Calendar::assignEventFromCalendar` (only rows actually written) | Student + parents → **👍🎉 burst** "You're registered for the event!" with event, date, venue; action **View event details** (`student/calendar` / `parent/child#events`). *(No student self-enrollment flow exists — see §9.)* |
| — | Invoice crosses to paid (any path) | `PaymentModel::bumpOrderPaid` edge | Finance → compact burst "Invoice settled" |
| — | Staff records an offline payment | `Admin\Payments::store` | Student + parents → burst; recorder → toast |
| — | Registration approved | `Admin\Students::toggle` | Parents → ⭐ burst; student → welcome ⭐ burst on first sign-in; admin → toast; **new in-app notification** "Registration approved — welcome!" |
| — | Event created | `Admin\SchoolEvents::store` | Creator → compact burst |
| — | Achievement awarded | `Teacher\Dashboard::addAchievement`, `BulkOperationService::achievementAssign` | Student + parents → ⭐ burst |
| — | Subscription activated | `Admin\PlanUsage::activatePlan` | Paid (PayPal capture) → full-screen "Payment Successful! 🎉"; free → burst |
| — | Affiliate payment approved by the school | `Admin\RentalBilling::reviewSubmission`, `Admin\AffiliateBilling::reviewPayment` (first approval) | Affiliate admins → burst "Payment verified successfully." |
| — | Onboarding checklist complete | `SetupProgressService::recordProgress` (same edge as the `school_setup_completed` audit) | Completing user → ⭐ burst "School setup complete!" once per tenant |
| — | Bulk import finished | `Admin\ImportWizard::run` | Importer → compact burst "N students imported successfully" (verified count, only when > 0) |

Same-invoice items (`meta.group = order:{id}`) collapse into one card; the highest level wins, and on a tie the
newest item is the face of the card so figures such as outstanding balance are current.

## 5. Smart-alert catalogue (recipients + channels)

Delivery = existing in-app row (+ existing email where the call site already sent one) → surfaced as a toast
within ≈20 s while a tab is visible (polling; near-real-time, **not** a socket) and in the bell/notification
center as before. Category is derived (`notify_category()`), destination is the row's link.

| Business action | Exists? | Recipient | Category |
|---|---|---|---|
| New student registration | ✅ (Auth) | school admins/staff | action_required |
| Registration approved | ✅ **added** in-app row (Students::toggle) | student (+ parent inbox) | success |
| Registration rejected | ❌ no reject workflow (pending registrations are deleted) | — | — |
| Payment submitted | ✅ | finance roles | action_required |
| Payment verified | ✅ (approval → student; online → finance) | student/parent, finance | success |
| Payment rejected / info requested | ✅ | student/parent | warning / action_required |
| Invoice created | ✅ | student/parent | info |
| Invoice approaching due date | ⚠️ manual + scheduled `fee_reminders` job only; no automatic "due soon" rule | student/parent | warning |
| Invoice overdue | ⚠️ overdue is computed, not notified automatically | — | — |
| Event registration submitted / confirmed / rejected | ❌ no student self-registration for events; school adds performers (celebration E) | — | — |
| Class or schedule changed | ✅ (`Classes::update`) | students/parents; affiliates for studio slots | info |
| Announcement | ✅ | intended recipients | info |
| Product / rental assignment | ✅ | student/parent, affiliates | info / success |

## 6. Idempotency & acknowledgement

* Deterministic keys per business id **and** principal: `payonline:{paymentId}:s444`, `payverified:{paymentId}:p3`,
  `payrecorded:…`, `settled:{orderId}`, `enroll:{sorted enrollment ids}`, `reg:{studentId}`, `approved:{studentId}`,
  `performer:{eventId}:{studentId}`, `achievement:{id}`, `sub:{tenant}:{paypalRef}`, `setup:{tenant}`, `import:{batchId}`.
  `dedupe_key` is UNIQUE; rows are written with a plain `INSERT` where only MySQL error 1062 (duplicate key) is the silent no-op and every other DB error is logged. Retried gateway returns, double submits and
  replayed approvals queue nothing.
* Upstream guards still run first: `submitManual` advisory lock, `approve()` null when already processed,
  `fee_intent`/`sub_intent` removed after capture, `recentlyAwarded()`, import `ok` flag.
* Acknowledgement is server-side and per principal: a school user's ack never touches the student's row (tested).
  The poll path returns only rows never shown anywhere (`shown_at IS NULL`); the page-load path re-delivers
  un-acknowledged rows as a fallback. Rows expire (14 days default; toasts 1–2 days). Browser storage is used
  only as a secondary guard (ids shown in this tab; highest alert id seen).
* Nothing is triggered from a frontend click or an optimistic response; `CelebrationManager.show()` exists for
  pages that receive a **verified** server response, and repeats within 8 s are ignored.

## 7. Authorization & privacy

Principal from session only; endpoints return 401 JSON without one; POST behind the global CSRF filter.
Rows are read/updated only where the principal column equals the session id. Parents see celebrations addressed
to their own account and alerts for their active children only. Student names appear only to the school's own
users; no gateway payloads, credentials or confidential data are stored — only amount, invoice reference,
method label and the transaction reference the payer already received. All text is rendered with `textContent`.
Deactivated users are stopped by the existing filters before any endpoint runs.

## 8. Accessibility, motion, performance, mobile

* `prefers-reduced-motion: reduce` → no canvas, no entrance motion, checkmark drawn instantly, "Turn off confetti"
  hidden. Persistent per-browser "Turn off confetti" for everyone else. No sound.
* Full panel: non-modal `role=dialog`, labelled/described, focus to the primary action and restored on close;
  Esc / × / Continue / primary link all close it. Bursts: `role=status`, never steal focus. An `aria-live="polite"`
  region announces every celebration and alert.
* One canvas, `requestAnimationFrame`, counts scaled by viewport area and CPU budget, DPR ≤ 2, stops on completion,
  on dismissal and when the tab is hidden; listeners removed with the panel.
* Overlay, canvas and toast stack are sized to the **visual viewport**; the full panel is a bottom sheet under 520 px.

## 9. Gaps requiring a business decision

1. **No student self-registration for events** exists; celebration E fires when the school adds a performer.
   A self-enrollment flow (capacity, approval, payment) would be a new business process — not invented.
2. **No "registration rejected" workflow** (pending registrations are deleted); nothing to notify.
3. **Automatic due-soon / overdue alerts** do not exist beyond the manual and scheduled `fee_reminders` job.
4. `nato_notifications` has no severity or record-id column; category is derived and the destination URL carries
   the record. Adding columns was avoided as an unnecessary schema change.
5. **School-side online-payment burst** goes to every finance user of the tenant (spec §2-D). Busy schools may
   prefer only the "invoice settled" burst — one line in `paymentConfirmedOnline()`.
6. No tenant-level kill switch (per-browser opt-out only).
7. Polling cadence 20 s; the existing 60 s bell-count poll is untouched.

## 10. Deployment

Apply `database_migration/74_celebrations.sql` the controlled way (backup → dry-run → apply; additive, idempotent,
records the CI migration row). Manual deploys have missed new files before — every page 500s without the
service/helper/partial, so upload **all** files listed in §2 "Created". If the table is missing, `celebrate_boot()`
logs and boots with an empty queue. No queue worker, cron or extra infrastructure is required. **Not deployed.**

## 11. Test results (2026-10-23, local)

Both suites run with Brevo hard-off (`BREVO_ENABLED=false` forced before boot and asserted).

**Service harness** — CLI, real DB, one transaction rolled back (no rows left): **70 / 70 passed**. Dedupe on
replay; principal isolation; ack ownership; parent linkage + parent-portal link rewrite + child tagging;
`paymentSubmitted` is a restrained burst that never says "approved/verified"; `paymentVerified` → payer full
(student + parent) with rows + approver burst with updated balance; failed / pending / refunded payments queue
nothing (refund maths unchanged); `recordPayment` → settle edge once per order; `paymentConfirmedOnline` → payer
full with spec copy + rows, family burst, finance verified burst, retry queues nothing; enrollment copy, semester,
single-class link, transfer toast; `registrationReceived` per admin with clap theme / pending chip / review action,
not sent to the student; expiry + ordering; link resolution; lineup/achievement/approval/onboarding/import shapes;
`notify_category()`; service writes no notifications.

**Browser (Playwright/Chromium, isolated `127.0.0.1:8099`, `ZZCEL` fixtures)** — **63 / 63 passed**:
student desktop (full panel: spec title + sentence, $50.00, invoice/reference/method rows, drawn checkmark, canvas,
host + canvas `pointer-events:none`, no dark backdrop, non-modal dialog, View My Fees + Continue, focus on primary,
folded same-invoice burst, live-region announcement; **page interactive under the panel** — a rail link navigates;
queued enrollment ⭐ burst survives the navigation and opens class details; dismissed panel never returns; `?boot=1`
never replays history; refresh replays nothing; mobile panel fits, chip shown, repeat `show()` doesn't stack);
parent mobile with reduced motion (bottom sheet inside the visual viewport, no canvas, parent-portal links,
child-scoped enrollment burst); admin (online payment → "Payment verified successfully." with current balance and
the second payment folded; 👏 registration burst with Pending approval + Review registration + name; coalescing
pair; real-time alert with `action_required` kicker, badge, click → read → destination, no re-toast; **burst held
while typing**, shown after leaving the field; admin cannot ack a student's row); smoke pages; zero manager JS errors.
Unauthenticated: `GET celebrate/pending` → 401 JSON; `POST celebrate/ack` without CSRF → 403.

Defects found and fixed by the tests: mobile bottom sheet off-screen under a wider layout viewport (visual-viewport
sizing); first alert swallowed for a user with no notification history (explicit init handshake); queued bursts
lost on navigation (seen/ack moved to display time); stale balance on coalesced cards (newest wins on a tie);
parent copies carrying student-portal links (parent link rewrite).

**Readiness audit (same day, after the above)** — see `CELEBRATIONS-READINESS.md`: harness **72 / 72**, browser
regression **63 / 63**, readiness browser audit **69 / 69 + 1 blocked** (PayPal buyer approval needs a sandbox buyer
login). Newly covered in a browser: online payment through the school's gateway (simulated), real PayPal sandbox
order creation + unapproved/replayed/cancelled callbacks (no celebration), rental and affiliate approval screens
with cross-tenant denial and replay, public self-registration → login-page flash → approval → first-sign-in welcome,
concurrent polling / multi-tab, failure isolation with the table missing, per-browser confetti setting.
Hardening from the audit + release gate (`CELEBRATIONS-RELEASE-GATE.md`): plain `INSERT` + error-1062 handling instead of `INSERT IGNORE`, same-decision replay guards on rental/affiliate approvals, `SELECT … FOR UPDATE` claim on
poll delivery, `query() === false` handling, and a real defect fixed in `Admin\Students::toggle` (undefined
`$this->userId` → 500 after approval).

---

## 12. Added 2026-10-25 (owner's hands-on feedback)

* **Action feedback toasts ("sweet alert").** Every authenticated page's flash message (`success`, `error`, `warning`,
  `info`) is surfaced by the manager as an auto-hiding toast: "Success!" with a green check, "Error!" in red, "Warning",
  "Notice"; 8–12 s, close ×, hover pauses, stacked top-right, `aria-live`. Inline banners in the views are untouched.
  A **success** toast is skipped when a celebration (card or celebration toast) for the same page load already carries
  the feedback, so approving a payment shows the 🎉 card, not the card plus a duplicate toast. `celebrate_flash_messages()`
  reads flashdata without consuming it; `NatoCelebrate.flash(type, text)` is available to pages.
* **Click a notification → celebrate once.** `NotificationCenter::open()` and `Parents\Notifications::read()` call
  `CelebrationService::celebrateOnOpen()`; `classifyNotification()` maps type + icon + title to: registration received →
  👏 (clap theme, more and larger hands), enrollment / registration approved → ⭐, payment approved / received / recorded →
  🎉 burst (never the full-screen blast), event → 👍🎉, achievement → ⭐. Pending verification, rejected, more-information,
  reminder, overdue, invoice and plain informational notifications never celebrate. Dedupe `notifclick:{notificationId}`
  per principal, 1-day TTL. Parent links are rewritten to the parent portal.
* **Event lineup from the class view and the calendar** (`Admin\Classes::assignEvent`, `Admin\Calendar::assignEventFromCalendar`)
  now queue the 👍🎉 burst for the students actually inserted; previously only `SchoolEvents::addPerformer` did.
* **Flash messages are no longer eaten by background requests.** CodeIgniter ages flashdata on every request; an AJAX call
  (help-tour status, bell count, celebration poll) landing between an action's redirect and its landing page used to remove
  the message. `BaseController::initController` re-keeps existing flash keys on any AJAX request that carries the session
  cookie (routes without an auth filter included); `Celebrations` and `NotificationCenter` do so explicitly as well.
* Tests: harness 85/85 (T19 click-to-celebrate), `pw_actions.js` 20/20, regression 63/63, readiness 73/73 + 1 blocked (two
  consecutive clean runs after the flash fix). Manifest regenerated: 8 new + 28 modified files.
