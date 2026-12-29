# NATOPERA — End-to-End QA & UAT Test Suite
**V2.0.001 · Staging execution pack**

Executable by QA engineers **and** school administrators before production. Every
case targets **verified existing functionality** (no invented features). Run on
**staging** with production-like data.

---

## Conventions

- **ID:** `TC-<MODULE>-<NNN>`. **Priority:** **P1** = smoke/critical (blocks release),
  **P2** = major, **P3** = minor/cosmetic.
- **Result:** record Pass / Fail / Blocked + browser + viewport + notes.
- **Roles / portals (verified routes):** super_admin & staff → `/admin/login`;
  school_admin → `/school/login`; affiliate_admin → `/affiliate/login`; rental
  affiliate → `/rental-affiliate/login`; teacher → `/teacher/login`; student →
  `/student/login`; parent → `/parent/login` (+ `/parent/claim`). Logout → `/logout`.
- **Test tenants:** provision **Tenant A** and **Tenant B** (separate schools) plus
  **Affiliate A1** and **Rental-Affiliate A2** under a host school — required for the
  multi-tenant and rental cases.
- **Cross-browser matrix (per P1 case):** Chrome, Safari, Firefox, Edge.
- **Mobile matrix:** iOS Safari & Android Chrome at **390px** and **768px**.

---

## 1 · Authentication

| ID | Pri | Preconditions | Steps | Expected |
|---|---|---|---|---|
| TC-AUTH-001 | P1 | Valid school_admin | `/school/login` → correct email+password → submit | Redirects to school dashboard; session active |
| TC-AUTH-002 | P1 | Each role has an account | Repeat login on each portal (admin/affiliate/rental/teacher/student/parent) | Each lands on its own dashboard |
| TC-AUTH-003 | P1 | Valid user | Login with **Remember Me** checked; close browser; reopen | Auto-signed in (remember cookie, 30-day) |
| TC-AUTH-004 | P1 | Logged in | Click Logout | Session destroyed; redirected to the role's login; back-button doesn't restore session |
| TC-AUTH-005 | P1 | New session | Note the session cookie value **before** login; log in | **Session ID changes on login** (fixation defense) |
| TC-AUTH-006 | P2 | Staff with `must_change_password` | Log in | Forced to `/admin/change-password` before any other page |
| TC-AUTH-007 | P2 | Parent whose email is a `parent_email` on ≥1 active student, no account yet | `/parent/claim` → set password | Account created; auto-logged-in; sees their children |
| TC-AUTH-008 | P2 | Logged-in user | Change password from Profile (current + new + confirm) | Password updated; old password no longer works |

**Negative** — TC-AUTH-N01 (P1): wrong password → "Invalid email or password", no session.
TC-AUTH-N02 (P1): **6 rapid failed logins from one IP** → after 5, "Too many attempts…"
(throttle 5/min). TC-AUTH-N03 (P2): login on the wrong portal (e.g. student creds at
`/school/login`) → access denied. TC-AUTH-N04 (P2): rental affiliate at `/affiliate/login`
→ redirected to the Rental Affiliate portal. TC-AUTH-N05 (P2): expired/invalid password-
reset token → "Invalid or expired reset link".
**Boundary** — TC-AUTH-B01: password exactly 8 chars accepted; 7 rejected.
TC-AUTH-B02: remember cookie honored at day 29, rejected after 30.
**Permission** — TC-AUTH-P01 (P1): access `/admin/dashboard` while logged out → redirected
to login. **Known limitation:** staff self-service *forgot-password email* is not wired
(token generated, not emailed) — **do not test email receipt**; in-portal change-password
is the supported path.

## 2 · School Setup Wizard (`/admin/school-setup`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-SETUP-001 | P1 | Open on a fresh tenant | Wizard shows weighted progress %, "Next recommended step", locked steps with reasons |
| TC-SETUP-002 | P1 | Complete School Profile → Location → Semester → Class | Each unlocks the next; progress bar rises; locked steps become available |
| TC-SETUP-003 | P2 | View sidebar | Plan/subscription, storage, users, students/teachers/locations usage render |
| TC-SETUP-004 | P2 | Quick actions | Each opens the correct create page; locked ones are disabled with a tooltip |

**Negative** — TC-SETUP-N01: attempt a locked step directly → blocked/disabled.
**Boundary** — TC-SETUP-B01: 0 locations → Locations step shows "not started" and
downstream steps locked. **Mobile** — TC-SETUP-M01: cards/stepper reflow at 390px.

## 3 · Students (`/admin/students`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-STU-001 | P1 | Create student (name, email, **phone with country-code selector**, parent info) | Saved; appears in list; phone stored split (number + country code) |
| TC-STU-002 | P1 | Open Student 360 (`students/view/{id}`) | Tabs: info, attendance, fees, products, events, timeline, promotion history render |
| TC-STU-003 | P1 | Edit student; change phone country code | Persists; 360 shows `+CC number` formatting |
| TC-STU-004 | P2 | List paging | 15/page; pager navigates; filters (status/search) work |
| TC-STU-005 | P2 | Search by phone `9876543210`, `+91 9876543210`, `919876543210` | All three locate the same student |
| TC-STU-006 | P2 | Archive a student | Removed from active lists; excluded from pending-fees widget |

**Negative** — TC-STU-N01 (P1): submit create with blank required fields → inline errors,
first invalid field focused, no save. TC-STU-N02 (P2): phone with letters → rejected.
TC-STU-N03 (P2): duplicate email → validation error.
**Boundary** — TC-STU-B01: phone at min/max valid length; 3-char name boundary.
**Permission** — TC-STU-P01 (P1): teacher/parent/student roles cannot reach `/admin/students`.
**Multi-tenant** — TC-STU-T01 (P1): as Tenant A, open `students/view/{id of Tenant B's
student}` → **404/blocked** (no cross-tenant leak).

## 4 · Parents Portal (`/parent/*`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-PAR-001 | P1 | Parent login → dashboard | Children, upcoming classes, attendance %, pending fees, events, notifications, timeline |
| TC-PAR-002 | P1 | Switch active child | Data scopes to the selected child |
| TC-PAR-003 | P1 | Open Child 360 (`parent/child/{id}`) | **Read-only**: attendance/products/events/fees; no edit/delete controls |
| TC-PAR-004 | P1 | Family Fees → Pay an invoice (online + manual) | Payment flow completes; manual → pending verification |
| TC-PAR-005 | P2 | My Profile → update name/phone; change password | Persists; password change requires current password |
| TC-PAR-006 | P2 | Products page | Aggregated across children: costumes/rentals, return-due, outstanding |
| TC-PAR-007 | P2 | Notifications → mark read / mark all read | Counts update |

**Negative** — TC-PAR-N01 (P2): change-password with wrong current → error, unchanged.
**Permission / Multi-tenant** — TC-PAR-P01 (P1): open `parent/child/{id not linked to this
parent}` → **404** ("Not your child"). TC-PAR-P02 (P1): open `parent/pay/{order of another
family}` → blocked/redirect. **Mobile** — TC-PAR-M01 (P1): hamburger drawer + child switcher
usable at 390px.

## 5 · Teachers Portal (`/teacher/*`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-TEA-001 | P1 | Teacher login → dashboard | Today's classes, roster, notes, performance |
| TC-TEA-002 | P1 | Attendance Entry → mark a class | Saved; reflected in Student 360 + parent view |
| TC-TEA-003 | P2 | Add progress note / performance review for an enrolled student | Saved; visible to admin/parent per sharing rules |

**Permission** — TC-TEA-P01 (P1): teacher cannot open `/admin/*` management pages.
TC-TEA-P02 (P1): teacher can only note/review students they teach (`teachesStudent`).

## 6 · Classes & Semesters (`/admin/classes`, `/admin/semesters`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-CLS-001 | P1 | Create class (location, semester, teacher, schedule, capacity, fee) | Saved; appears under its semester |
| TC-SEM-001 | P1 | Open Semester Management | Default view shows only **Active + Upcoming** (derived from dates); Completed hidden |
| TC-SEM-002 | P1 | Filter tabs (All/Active/Upcoming/Completed/Archived/Priority) + year/location/search | Correct subset each time |
| TC-SEM-003 | P1 | Set a semester as **Priority** | Gold badge; only ONE priority per location (setting another in same location moves it) |
| TC-SEM-004 | P2 | Drag-and-drop reorder cards | Order persists (display order) |
| TC-SEM-005 | P2 | Duplicate semester (name/dates; students opt-in off) | New semester + classes/schedules/teachers/fees copied; students only if checked |
| TC-SEM-006 | P1 | A semester whose end date has passed | Reads **Completed**, drops out of default view (even if stored status was active) |

**Negative** — TC-SEM-N01: duplicate with no name → validation. **Boundary** —
TC-SEM-B01: semester with no dates → treated per stored status. **Multi-tenant** —
TC-SEM-T01 (P1): cannot open another tenant's semester/class by id.

## 7 · Attendance (`/admin/school-attendance`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-ATT-001 | P1 | Open on a weekday with active classes | Only classes that are **active + not archived + have a teacher + active semester + active location + within term dates + scheduled that weekday** appear |
| TC-ATT-002 | P1 | Pick a date → open Manage Attendance modal → mark present/absent/late/excused → save | Saved; stats update; parent/student portals reflect it |
| TC-ATT-003 | P2 | Change the date selector | Class list updates to that date's weekday |

**Negative/Boundary** — TC-ATT-N01 (P1): a class from a **completed semester** does NOT
appear (stale-class regression guard). TC-ATT-B01: on a day with no scheduled classes →
empty state, no error. **Mobile** — TC-ATT-M01: attendance modal usable at 390px.

## 8 · Products, Rentals & Inventory (`/admin/products`, `/admin/product-rentals`, `/admin/product-inventory`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-PRD-001 | P1 | Create product (image upload) | Saved; image stored under uploads |
| TC-PRD-002 | P1 | Assign/issue a rental to a student; set return date | Assignment shows in Student 360 + parent Products; return-due tracked |
| TC-PRD-003 | P2 | Return an item; apply late/damage fee | Status→returned; fee flows into orders |
| TC-PRD-004 | P2 | Inventory / Asset Register + low-stock alert | Per-unit tracking; overdue alert on dashboard |

**Negative** — TC-PRD-N01 (P1): upload a **`.php`/`.svg`/`.html`** as product/material →
**rejected** (allow-list). TC-PRD-N02: non-image as product image → rejected.
**Boundary** — TC-PRD-B01: overdue rental (past return date) flags as overdue.

## 9 · Affiliates & Rental Affiliates

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-AFF-001 | P1 | Affiliate login → runs students/classes/attendance/finance | Full school panel, scoped to the affiliate tenant only |
| TC-RENT-001 | P1 | Rental affiliate login → dashboard | **Rental-specific** dashboard: active agreement + days-to-expiry, sessions, weekly/monthly hours, outstanding, invoices, recent payments |
| TC-RENT-002 | P1 | Rental affiliate nav | Shows only rental sections (schedules/availability/calendar/billing/agreement/profile); **no** students/classes/attendance/semesters |
| TC-RENT-003 | P2 | Agreement Details → download PDF | Printable agreement of **own** agreement only |
| TC-RENT-004 | P2 | Rental billing portal → view/pay invoice | Invoice list + submit payment; approval by school |
| TC-RENT-005 | P2 | Run `ops:run --job=rental_agreement_expiry` for a tenant with an agreement expiring ≤30 days | Admin(s) notified; notification appears |

**Permission / Multi-tenant** — TC-RENT-P01 (P1): open `rental-agreements/pdf/{id of
another affiliate's agreement}` → **404**. TC-RENT-P02 (P1): rental affiliate cannot reach
school-only `rental-agreements` management or `rental-billing/reports`.

## 10 · Payments, Invoices & Billing

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-PAY-001 | P1 | Enrol a student in a paid class | Invoice (`nato_orders`) auto-generated on enrolment |
| TC-PAY-002 | P1 | Student/parent pays online (PayPal sandbox) | Redirect → capture → order marked paid |
| TC-PAY-003 | P1 | Submit **manual** payment with proof | Status `pending_verification`; appears in Payment Approvals |
| TC-PAY-004 | P1 | Admin approves the manual payment | Applied to invoice; balance reduces; **re-approving the same payment → "already processed"** |
| TC-PAY-005 | P2 | Reject a manual payment | Status rejected; balance unchanged; payer notified |
| TC-PAY-006 | P2 | Partial payment | Order status `partial`; remaining due tracked |
| TC-PAY-007 | P2 | Invoices/Payments lists | Paginated (20/page); filters work |
| TC-PAY-008 | P2 | Affiliate billing generate (`affiliate-billing:generate`) | Monthly affiliate invoices created per active settings |

**Negative** — TC-PAY-N01 (P1): double-submit the payment form → no duplicate payment
(idempotent approval). TC-PAY-N02: approve an already-approved/expired submission → guarded.
**Multi-tenant** — TC-PAY-T01 (P1): open an invoice/order id belonging to Tenant B → blocked.

## 11 · Notifications (`/notify`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-NOT-001 | P1 | Trigger an event (payment approved, promotion, enrolment) | Recipient sees a notification in the bell + center |
| TC-NOT-002 | P2 | Mark read / mark all read | Unread badge updates |

**Multi-tenant** — TC-NOT-T01 (P1): a user sees only their tenant's/own notifications.

## 12 · Calendar (`/admin/calendar`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-CAL-001 | P1 | Open school calendar | Classes (date-bounded), events (non-archived), attendance, rental bookings render |
| TC-CAL-002 | P1 | As rental affiliate | Own bookings shown; other tenants' slots **anonymised** ("Occupied"/"Available") |
| TC-CAL-003 | P2 | With a Priority Semester set | Calendar scopes classes to that semester |

**Negative** — TC-CAL-N01 (P1): archived events / bookings under an expired agreement do
**not** appear. **Multi-tenant** — TC-CAL-T01 (P1): no class/student/teacher names leak
across tenants.

## 13 · Reports (`/admin/reports-advanced`)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-REP-001 | P1 | Open Advanced Reports; apply filters (year/location/semester/class) | Correct filtered data across tabs |
| TC-REP-002 | P1 | Export (Excel / CSV / PDF) | File downloads; figures reconcile with the on-screen report |
| TC-REP-003 | P2 | Student 360 export (Excel/PDF) | Phone shows `+CC number`; data matches profile |

**Multi-tenant** — TC-REP-T01 (P1): every report/export contains only the current tenant's
data.

## 14 · Imports & Exports

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-IMP-001 | P1 | Bulk import students (valid CSV/XLSX) | Rows imported; summary of success/skipped |
| TC-IMP-002 | P2 | Import with some invalid rows | Valid rows imported, invalid reported; no partial corruption |
| TC-EXP-001 | P1 | Export a list (students/invoices/report) | Opens in Excel; encoding + columns correct |

**Negative** — TC-IMP-N01 (P1): upload a `.php`/`.exe` as an import file → rejected.
TC-IMP-N02: malformed file → graceful error, no crash. **Boundary** — TC-IMP-B01: large
file within limit imports; over-limit rejected with a message.

## 15 · Security

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-SEC-001 | P1 | Submit any POST form with the CSRF token removed/altered | **403** (CSRF enforced) |
| TC-SEC-002 | P1 | Every AJAX POST (bulk enrol, promotion, payment, mark-read) | Works with the csrf.js shim; no 403 in normal use |
| TC-SEC-003 | P1 | View page source on a live page | No debug toolbar, no stack traces, no secrets |
| TC-SEC-004 | P1 | Response headers | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` present |
| TC-SEC-005 | P1 | Inject `<script>` into a text field (name/notes/search) | Rendered escaped, not executed (no stored/reflected XSS) |
| TC-SEC-006 | P1 | Try SQL metacharacters in search/filter (`' OR 1=1 --`) | Treated as literal; no error, no data leak |
| TC-SEC-007 | P1 | Upload `.php`/`.svg`/`.html` to every upload field | Rejected by allow-list; even if stored, cannot execute (`uploads/.htaccess`) |
| TC-SEC-008 | P2 | Over HTTPS in prod config | `forceGlobalSecureRequests` redirects http→https; cookies `Secure`+`HttpOnly`+`SameSite=Lax` |

## 16 · Tenant Isolation (cross-cutting — run for EVERY id-based route)

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-ISO-001 | P1 | As Tenant A, change the id in the URL to a Tenant B record (student/class/invoice/order/payment/agreement/enrolment) | **404 / blocked** every time |
| TC-ISO-002 | P1 | As Tenant A, POST an action (approve/edit/delete/promote) targeting a Tenant B id | Rejected; no state change |
| TC-ISO-003 | P1 | Global search / reports / exports as Tenant A | Zero Tenant B rows |
| TC-ISO-004 | P1 | Affiliate vs host school | Affiliate sees only its own students/classes/finance |

## 17 · Mobile & Responsive UI

| ID | Pri | Steps | Expected |
|---|---|---|---|
| TC-UI-001 | P1 | Every primary page at 390px & 768px | No horizontal body scroll; content reflows; nav drawer works |
| TC-UI-002 | P1 | Phone fields on mobile | Country-code selector + number usable; searchable |
| TC-UI-003 | P1 | Profile/notification dropdowns | Open/close **smoothly** (single animation, no flicker/double-render) |
| TC-UI-004 | P1 | Global search | Clicking the search bar / ⌘K opens **exactly one** Advanced Search popup; ESC + click-outside close; input auto-focuses; recent searches show |
| TC-UI-005 | P2 | Large dropdowns with `ui-select` (e.g. invoice student picker) | Searchable, arrow-key nav, Enter select, highlight, clear |
| TC-UI-006 | P2 | Toasts / loading states | Consistent motion; button spinner on submit; skeletons on load |
| TC-UI-007 | P2 | `prefers-reduced-motion` on | Animations reduced/disabled |

**Cross-browser** — TC-UI-X01 (P1): repeat TC-UI-001/003/004 on Chrome, Safari, Firefox,
Edge — consistent behaviour, no console errors.

---

## Smoke Test Suite (must all pass before deeper testing — ~20 min)
```
[ ] TC-AUTH-001/002  login all portals
[ ] TC-AUTH-004      logout
[ ] TC-STU-001/002   create student + open 360
[ ] TC-CLS-001       create class
[ ] TC-ATT-002       mark attendance
[ ] TC-PAY-001/003   invoice on enrol + manual payment submit
[ ] TC-PAY-004       approve manual payment
[ ] TC-PAR-001/003   parent dashboard + read-only Child 360
[ ] TC-RENT-001/002  rental dashboard + rental nav
[ ] TC-REP-002       one report export
[ ] TC-NOT-001       one notification delivered
[ ] TC-SEC-001       CSRF 403 without token
[ ] TC-ISO-001       one cross-tenant URL probe blocked
[ ] TC-UI-004        exactly one search popup
```

## Regression Test Suite (run after any change / before each release)
All **P1** cases above, plus the historical-bug guards:
```
[ ] TC-SEM-006 / TC-ATT-N01   completed-semester classes hidden (V1.4.002 fix)
[ ] TC-CAL-N01                archived events + expired-agreement bookings hidden
[ ] TC-PAY-004 / TC-PAY-N01   no duplicate/replayed payment
[ ] TC-AUTH-005               session ID regenerates on login (V1.9 fix)
[ ] TC-UI-004                 single Advanced Search popup (V1.6.002 fix)
[ ] TC-STU-005                phone search with/without country code
[ ] TC-ISO-001..004           full tenant-isolation sweep
[ ] All upload allow-list negatives (TC-PRD-N01, TC-SEC-007, TC-IMP-N01)
```

## UAT Checklist (school administrator, real workflow, per pilot school)
```
[ ] Complete School Setup wizard end-to-end without help docs
[ ] Add locations, semester, classes, teachers
[ ] Enrol students; confirm invoices raise
[ ] Take attendance for a week; confirm parents see it
[ ] Record a manual payment → verify → confirm receipt
[ ] Promote a class of students to the next semester; confirm history intact
[ ] Send/receive a message and a notification
[ ] Run and export one report
[ ] Parent logs in, views child, pays a fee
[ ] Rental affiliate views agreement, schedule and pays a rental invoice
[ ] Every screen's Help (?) opens the correct article
```

## Go-Live Verification Checklist (on the production host)
```
[ ] PHP 8.1+ (+ intl,mbstring,mysqli,curl,gd,json,openssl,fileinfo) ; MySQL 8/MariaDB 10.4+
[ ] Web root → public/ ; valid SSL ; http→https redirect
[ ] Server .env: CI_ENVIRONMENT=production, app.baseURL=https://…,
    forceGlobalSecureRequests=true, cookie.secure=true, cookie.samesite='Lax'
[ ] php spark key:generate ; ROTATE Brevo key + once-committed DB password
[ ] php spark email:test → received  (proves email actually sends)
[ ] Import DB dump (NOT spark migrate) ; chmod 755 writable ; uploads/.htaccess present
[ ] Seed cron: */15 ops:run · daily audit-cleanup · monthly affiliate-billing:generate ·
    weekly search:reindex · daily subscriptions:remind ; logrotate
[ ] Seed nato_scheduled_jobs (admin/scheduled-ops) so reminders fire
[ ] View source on a live page: no debug toolbar / stack trace
[ ] Run the SMOKE suite on the live host — all green
```

## Post-Deployment Verification Checklist (first 24–48h, then weekly)
```
[ ] writable/logs — 0 CRITICAL/ERROR
[ ] nato_audit_logs: login_failed spikes? payment_* activity present? nato_security_events?
[ ] cron: ops:run "Reached" > 0 ; nato_job_runs status=completed ; no failed jobs
[ ] Brevo: bounce/rejection rate acceptable ; reset/invoice/reminder emails arriving
[ ] No 403 clusters on AJAX (CSRF shim) ; 5xx rate near zero
[ ] Cross-tenant spot-check on live data (TC-ISO-001) still blocked
[ ] Nightly mysqldump + uploads/ backup taken AND a restore tested once
[ ] DB growth vs plan limits ; slowest page < 3s under real load
```

---

### Notes for testers (verified limitations — not defects to log)
- Staff **forgot-password email** is not wired (use in-portal change-password); students &
  parents have no self-service reset.
- **Email is a no-op until `BREVO_API_KEY` is set** — email cases require a configured key.
- Overlapping **active semesters** are intentional.
- Reminders/automation only fire once **`nato_scheduled_jobs`** is seeded and cron runs.
- This suite covers **existing** functionality only; recurring tuition/rental billing
  generation is a **roadmap** item (not yet built) — do not test it as present.
