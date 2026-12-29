# NATOPERA — Browser UAT & Acceptance Plan
**Version 1.3.007 · Closed Beta gate**

---

## How to use this plan

Work **Section 1 first**. It covers everything that has never been opened in a
browser, and it is where failures are most likely. If Section 1 passes, the rest
is confirmation rather than discovery.

Mark each row `PASS` / `FAIL` / `N/A` and record browser + viewport for failures.

**Test on a staging copy with a database restored from a backup — not production.**
Several tests create real invoices, send real notifications and issue real items.

### Login URLs

| Role | URL |
|---|---|
| Super Admin / School Admin / Staff | `/admin/login` |
| School Admin (branded) | `/school/login` |
| Affiliate Admin | `/affiliate/login` |
| Rental Affiliate | `/rental-affiliate/login` |
| Teacher | `/teacher/login` |
| Student | `/student/login` |
| Parent | `/parent/login` |

---

# 1 · Critical Path — never browser-verified

Everything below was built or changed without a browser pass. Highest risk first.

## 1.1 CSRF (enabled V1.3.006 — highest risk)

CSRF was switched on globally and verified only via curl. A failure shows as a
**403** or a silently dead button. Keep the browser console open throughout.

| # | Test | Expected |
|---|---|---|
| C1 | Log in as each role | Succeeds; no 403 |
| C2 | Submit any normal form (create student) | Saves; no 403 |
| C3 | **Bulk enrol** students (AJAX) | Succeeds; no console 403 |
| C4 | **Assign product** to a class (AJAX) | Succeeds |
| C5 | **Mark notification read** via the bell | Succeeds |
| C6 | Help drawer → complete/skip the tour | POST succeeds |
| C7 | **Upload a file** (product image, class material) | Uploads; no 403 |
| C8 | Fire **two AJAX actions in quick succession** | Both succeed — token rotation is off, so neither should 403 |
| C9 | Leave a tab idle **30+ min**, then submit | Works, or shows a clear message — never a blank 403 |
| C10 | Open the same page in **two tabs**, submit in both | Both succeed |
| C11 | jQuery screens (kanban, work pool) POST | Succeeds |
| C12 | Log out, press Back, resubmit a form | Redirects to login — no stack trace |

> **If any AJAX 403s:** confirm `csrf.js` loaded (Network tab) and that the page
> uses `layouts/admin`, `layouts/parent` or `layouts/app`. Standalone pages with
> their own `<head>` do not get the shim.

## 1.2 Student Enrolment redesign (V1.3.004 + CSS fix V1.3.005)

The mobile cards rendered completely unstyled until the last fix. Re-verify.

| # | Test | Expected |
|---|---|---|
| E1 | `/admin/enrollments/create?class_id=…` on **desktop** | Table renders; sticky header stays on scroll |
| E2 | Same page on **mobile (375px)** | **Cards are styled** — bordered, avatar circle, buttons aligned |
| E3 | Tick one student | Sticky bar **slides up** from the bottom |
| E4 | Scroll the page with a selection | Bar stays visible |
| E5 | Counters: Total / Enrolled / Selected / Remaining | All update live |
| E6 | Click **Enroll** on one row | Flips to ✓ Enrolled, no page reload, toast appears |
| E7 | Select 3 → **Enroll selected** | Confirmation dialog → all 3 flip → selection clears |
| E8 | Tick on desktop row, switch to mobile width | Same student ticked on the card (mirroring) |
| E9 | Tick someone, then filter them out | They are **deselected** (not silently enrolled) |
| E10 | Set Discount % then enrol | Discount applied to the enrolment |
| E11 | "Not enrolled only" toggle | Filters correctly; on by default |
| E12 | Enrol someone already enrolled | Shows ✓ Enrolled, not selectable |

## 1.3 Help Center (injector rewritten V1.3.003)

The heading-detection logic was rewritten; icons may attach to the wrong element.

| # | Test | Expected |
|---|---|---|
| H1 | `?` icon appears on **Students, Classes, Products, Dashboard** | Present, beside the page title |
| H2 | `?` is **not** inside a card, table or modal | Attached to the page heading only |
| H3 | Click `?` on Students | Opens **"The Student Roster"** — not a workflow |
| H4 | Click `?` on Classes | Opens "The Class List" |
| H5 | Click `?` on an undocumented screen | Clean empty state, not an error |
| H6 | Help drawer → search "fee" | Returns results |
| H7 | Search "reset password" (multi-word) | **Known gap** — may return 0; log it |
| H8 | Open Help as student | Cannot see admin articles |
| H9 | Help drawer on mobile | Full-width, Esc closes, focus returns |
| H10 | FAQ accordion expands | Works without JS errors |

## 1.4 Mobile layouts (calculated, never observed)

Test at **360px, 390px and 414px**.

| # | Screen | Expected |
|---|---|---|
| M1 | `/admin/semesters` | Location name + address readable — **not one word per line** |
| M2 | `/admin/semesters` | Count pills on their own row; buttons don't crush the title |
| M3 | `/admin/classes` | KPI labels fit; tabs scroll horizontally as one row |
| M4 | `/admin/classes` | Filters: search full width, 2 selects, 2 buttons |
| M5 | `/admin/classes/view/{id}` | Student cards styled; quick actions in 2 columns |
| M6 | `/admin/classes/view/{id}` | Card shows View + reminder + Enrolled; labels don't wrap |
| M7 | Any long list | No horizontal page scroll |
| M8 | All sticky bars | Stay visible; don't cover the last row |

## 1.5 Product Rental & Inventory (V1.2-003/004/005 — never clicked)

| # | Test | Expected |
|---|---|---|
| R1 | Set late-fee policy (rate, grace, max) | Saves and persists |
| R2 | Student requests a rental | Appears in Reservations as pending |
| R3 | Approve → **Issue item** | Stock decrements; agreement created |
| R4 | Open the rental agreement | Number `RA-YYYY-NNNNNN`; terms show the deposit |
| R5 | Sign the agreement (typed name) | Records name + timestamp |
| R6 | Return as **Good** | Full deposit refunded; no charges |
| R7 | Return as **Minor damage**, 5 days late | Late fee + 25% of deposit deducted; refund correct |
| R8 | Return as **Lost** | Charged at item price; refund £0; **shortfall reported** |
| R9 | Reject a reservation | Stock released; student notified |
| R10 | Add an asset to a product | Product flips to unit-tracked; quantity syncs |
| R11 | Issue a tracked product | Specific unit allocated; availability correct (no double-count) |
| R12 | Return damaged tracked unit | Unit → maintenance; job auto-raised |
| R13 | Complete maintenance | Unit returns to stock; cost recorded |
| R14 | Print asset labels | QR + barcode render (needs internet) |
| R15 | Retire / mark lost | Excluded from stock; cannot be re-issued |

---

# 2 · Role Test Matrix

Repeat for each role. `—` = not applicable to that role.

| Area | Super Admin | School Admin | Staff | Teacher | Parent | Student | Affiliate | Rental Aff. |
|---|---|---|---|---|---|---|---|---|
| Login / Logout | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Dashboard loads | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Navigation (no dead links) | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| CRUD in own scope | ✓ | ✓ | ✓ | limited | — | — | ✓ | limited |
| Search | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | — |
| Filters | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | ✓ |
| Reports / exports | ✓ | ✓ | ✓ | — | — | — | ✓ | ✓ |
| Notifications | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Help Center | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Mobile | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Permission boundary | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

## 2.1 Permission boundaries — must all FAIL to access

| # | As | Attempt | Expected |
|---|---|---|---|
| P1 | Student | `/admin/students` | Redirect / 404 — **never** the page |
| P2 | Student | `/admin/fees` | Blocked |
| P3 | Parent | `/admin/payments` | Blocked |
| P4 | Teacher | `/admin/school-settings` | Blocked |
| P5 | Teacher | Another teacher's class | Not visible |
| P6 | Affiliate A | Affiliate B's students | Not visible |
| P7 | School Admin | `/admin/subscriptions` (super only) | 404 |
| P8 | Parent | Another family's child (URL id) | Blocked |
| P9 | Student | Another student's profile (URL id) | Blocked |
| P10 | Affiliate | `/admin/schools` | Blocked |
| P11 | Any non-super | `/admin/documentation` (Help CMS) | 404 |
| P12 | Logged out | Any `/admin/*` URL | Redirect to login |

> **P8 / P9 are the highest-value tests here** — they check object-level access,
> not just menu hiding. Edit the id in the URL directly.

---

# 3 · End-to-End Workflows

## W1 · School onboarding
1. Public `/register-school` → submit
2. Super Admin → Registration Requests → Approve
3. School provisioned; admin invitation email sent
4. Admin activates via link, sets password
5. Setup checklist appears on first login
6. **Verify:** tenant, admin user and subscription all created; no partial school

## W2 · Student registration → certificate (full lifecycle)
1. Share the permanent registration link → student self-registers
2. Confirm student appears in the roster with a Student ID
3. Add parent email → parent claims the account → sees the child
4. Enrol student into a class
5. Generate invoice → verify it appears in student **and** parent portals
6. Record a payment → verify balance clears
7. Mark attendance → verify parent sees it
8. Assign a product → verify on Student 360
9. Register for an event
10. Issue a certificate → student downloads it
> **Verify at each step:** the record appears in *all* portals that should see it.

## W3 · Attendance
1. Mark a register (Manage Attendance panel)
2. Verify percentages update on Class 360
3. Correct a mark → verify it overwrites, not duplicates
4. QR check-in for one student
5. Absence Tracker reflects the pattern

## W4 · Invoice → payment → refund
1. Bulk-generate invoices for a class
2. Family pays online (if gateway configured)
3. Family submits a manual payment with proof
4. **Verify it does NOT clear until approved**
5. Approve in Payment Verification → balance clears
6. Issue a partial refund → balances recalculate

## W5 · Product rental — see §1.5 (R1–R9)

## W6 · Event
1. Create event (draft) → confirm families **cannot** see it
2. Publish → confirm it appears
3. Assign a class to the event
4. Verify notification delivered to students and parents

## W7 · Notification delivery
1. Send a notification to a class
2. Verify: bell badge, notification centre, parent portal, student portal
3. Mark read → badge decrements
4. Verify email delivery **only if `BREVO_API_KEY` is set** (otherwise no-op)

---

# 4 · Browser & Device Matrix

| | Chrome | Firefox | Edge | Safari |
|---|---|---|---|---|
| Desktop 1920 | ✓ full | ✓ smoke | ✓ smoke | ✓ smoke |
| Desktop 1366 | ✓ full | — | — | — |
| Tablet 768 | ✓ | — | — | ✓ |
| Mobile 390 | ✓ full | — | — | ✓ **full** |

**Full** = §1 + §2 + §3. **Smoke** = login, dashboard, one CRUD, one AJAX action.

### Safari-specific (most likely to differ)
| # | Test | Expected |
|---|---|---|
| S1 | Sticky bars / headers | Stay pinned (Safari handles `position:sticky` differently) |
| S2 | Date inputs | Usable |
| S3 | `fetch` + FormData uploads | Work (CSRF shim path) |
| S4 | Drawer/modal scroll lock | Background does not scroll |
| S5 | iOS input zoom | Page does not zoom on focus |

### Dark mode — every browser
Toggle dark mode and check the newest screens: enrolment, rentals, inventory,
Help drawer, semesters. **Look for white-on-white or black-on-black.**

---

# 5 · Regression Checklist

Areas most likely broken by recent changes.

| # | Because of | Test |
|---|---|---|
| G1 | CSRF enablement | Every form in §3 still saves |
| G2 | Card CSS extraction | **Class hub** cards still styled (`/admin/classes/view/{id}`) |
| G3 | Card partial flags | Class hub card shows the payment-reminder button |
| G4 | Card partial flags | Enrolment card shows a checkbox, **no** reminder button |
| G5 | Help `include()` fix | Help CMS role checkboxes **show saved roles** when editing |
| G6 | Help `include()` fix | Help CMS tabs highlight the active tab |
| G7 | Semesters mobile CSS | Desktop ≥641px unchanged |
| G8 | Classes mobile CSS | Desktop KPI row still 4 columns |
| G9 | `Enrollments::create` change | Page lists all students (enrolled marked), not only unenrolled |
| G10 | Upload allow-lists | Product image `.jpg` ✓ / `.svg` ✗ ; class material `.pdf` ✓ / `.svg` ✗ |
| G11 | HTTPS env-driven | Local dev over HTTP still works |
| G12 | Login-as removal | `/qa/login-as/super_admin` returns **404** |

---

# 6 · AJAX, Uploads & Errors

| # | Test | Expected |
|---|---|---|
| A1 | Every AJAX action | Loading indicator, then success/error toast |
| A2 | Kill network mid-request | Friendly error, not a silent failure |
| A3 | Submit an invalid form | Field-level errors, values preserved |
| A4 | Upload oversized file | Clear message about the limit |
| A5 | Upload wrong type | Rejected with a message |
| A6 | Empty states (new school) | Helpful text + a next action, not a blank panel |
| A7 | Double-click a submit button | No duplicate record |
| A8 | Browser Back after submit | No duplicate submission |

---

# 7 · Release Sign-Off

**Blocking — must be complete before beta users**

```
[ ] Section 1 (Critical Path) fully passed
[ ] Permission boundaries P1–P12 all correctly BLOCKED
[ ] Workflows W1, W2, W4 pass end-to-end
[ ] Deleted from server: application.sql, final.zip, output.html,
    out.html, routes_dump.txt, .env-localhost
[ ] Production .env set:
      CI_ENVIRONMENT=production
      app.forceGlobalSecureRequests=true
      cookie.secure=true
      cookie.samesite='Lax'
      encryption.key set
[ ] Credentials rotated (DB, encryption.key, Brevo, PayPal)
[ ] Web root points at public/
[ ] Database restored from a verified backup
[ ] Cron jobs scheduled (ops:run, subscriptions:remind,
    affiliate-billing:generate, search:reindex, audit-cleanup)
```

**Non-blocking — log and triage**

```
[ ] Multi-word Help search returns nothing (known)
[ ] ~57 secondary screens have no Help article (known)
[ ] FIFO rental allocation ignores size/colour (known)
[ ] Rental "due tomorrow" / "overdue" notifications not built (known)
[ ] QR/barcode labels need internet on first load (known)
```

**Sign-off**

| Role | Name | Date | Result |
|---|---|---|---|
| QA Lead | | | PASS / FAIL |
| Product Owner | | | PASS / FAIL |
| Technical Lead | | | PASS / FAIL |

---

## Defect reporting template

```
ID:          UAT-###
Severity:    Critical / High / Medium / Low
Role:        which login
Browser:     name + version + viewport
URL:
Steps:       1. 2. 3.
Expected:
Actual:
Console:     any JS errors (F12)
Screenshot:
```

**Severity guide**
- **Critical** — data loss, permission bypass, payment error, blocks a core workflow
- **High** — core feature broken with no workaround
- **Medium** — feature broken but workaround exists
- **Low** — cosmetic, copy, minor layout
