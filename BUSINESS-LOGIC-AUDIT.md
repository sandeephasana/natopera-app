# NATOPERA — Business Logic & Workflow Consistency Audit
**V1.4.002 · Pre–Affiliate-Module audit**

> Rules-only audit. Every finding below is cited to real code/schema. Nothing is
> assumed correct. Where the *intended* rule is genuinely ambiguous, it is flagged
> as a **Knowledge Gap** and NOT fixed — per the mandate to ask before guessing.

---

## Method & scope
Read the code behind every audited surface: `Admin/Dashboard`, `Admin/Calendar`
(1,977 lines), `Teacher/Dashboard`, `Admin/SchoolAttendance`, the rental stack
(`RentalAgreementModel`, `RentalScheduleModel`, `RentalAgreements`), `ClassModel`,
and the live schema (status enums). Compared the same logical widget across the
screens that render it.

**Lifecycle vocabulary as it ACTUALLY exists (schema truth):**

| Entity | `status` enum | Soft-delete |
|---|---|---|
| Student | pending, active, inactive, suspended | `archived_at` |
| Class | active, inactive, completed | `archived_at` |
| Semester | active, inactive, archived | — (status) |
| Enrollment | active, inactive, dropped, completed | — |
| Order (invoice) | pending, partial, paid, overdue, cancelled, refunded | — |
| Payment | pending, pending_verification, completed, failed, rejected, refunded | — |
| Event | planning, open, closed, completed, cancelled | `archived_at` |
| **Rental Agreement** | **active, suspended, terminated, expired** | — |
| **Rental Schedule (booking)** | **active, pending_approval, inactive** | — |

> ⚠️ The Section-1 lifecycle in the brief (Draft → Pending → Active → Expiring →
> Expired → **Cancelled** → **Archived**) does **not** match the real agreement
> enum (active/suspended/terminated/expired). "Draft", "Expiring", "Cancelled",
> "Archived" do not exist as agreement states. This is **Knowledge Gap #1**.

---

## 1 · Business Logic Audit — the same widget, four different rules

The single most important finding: **"Today's Classes" is implemented four times,
each with a different rule set.**

| # | Screen | Source | archived? | date-in-term? | teacher? | semester? |
|---|---|---|---|---|---|---|
| A | School dashboard "Today's Classes" | `Admin/Dashboard.php:121-124` | ❌ no | ❌ no | ❌ no | ❌ no |
| B | Calendar day-summary "Today's Classes" | `Admin/Calendar.php:173-178` | ❌ no | ❌ no | ❌ no | ❌ no |
| C | Calendar **month view** (recurring expansion) | `Admin/Calendar.php` `expandRecurringClasses` | ✅/partial | ✅ **bounded to class start/end** | ❌ | ❌ |
| D | Attendance class list | `SchoolAttendance.php:36` → `ClassModel::getForTenant` | ✅ **excludes archived** | ❌ no | ❌ no | ❌ no |

Consequences, all confirmed:
- An **archived** class still shows in the dashboard (A) and calendar day-summary
  (B), but not in attendance (D) or `getForTenant`. → *"archived means archived
  everywhere"* is violated.
- A class from a **finished term** (today outside its `start_date`/`end_date`) shows
  in A, B and D, but the month calendar (C) correctly hides it. → a class whose
  dates ended still behaves as active.
- A class with **no teacher assigned** shows everywhere.

These are the exact Section 3/4/10 symptoms ("old classes still appear",
"if semester ended do not display it", "if class archived do not display it").

## 2 · Business Rule Violations (confirmed, with evidence)

| ID | Violation | Evidence | Sections |
|---|---|---|---|
| **BR-01** | "Today's Classes" ignores archived / term dates / teacher (4 divergent impls) | `Dashboard.php:121-124`, `Calendar.php:173-178`, `SchoolAttendance.php:36`, vs `Calendar.php expandRecurringClasses` | 3,4,10,11 |
| **BR-02** | Rental agreement "active" is **status-only, not date-aware** — a past-`agreement_end_date` agreement stays active until the `markExpired()` cron runs | `RentalAgreementModel::activeFor()` L52-61, `getStats()` L106; expiry is lazy via `markExpired()` L90-98 | 1,9,10 |
| **BR-03** | **Bookings are structurally decoupled from agreements** — `nato_rental_schedules` has **no `agreement_id`**; the calendar renders schedules by their own `status != 'inactive'` and never consults the agreement | schema `nato_rental_schedules`; `Calendar.php:315,336,365` | 1,2,8 |
| **BR-04** | Calendar **month view shows archived events**, while the sidebar widget excludes them | month: `Calendar.php:281-283` (no `archived_at IS NULL`); widget: `Calendar.php:218` (has it) | 2,9,10 |
| **BR-05** | **Pending Fees ignores student lifecycle** — orders are filtered by order status but never joined to student `status`/`archived_at`; an archived/inactive student's debt still appears | `Dashboard.php:72-75`, `Calendar.php:199-203` | 6 |
| **BR-06** | **No reusable business-rule services** — the rules live as inline SQL across ~30 controllers/models; none of `isCurrentSemester / isAgreementActive / isActiveEnrollment / isTodayClass / isOutstandingInvoice / isVisibleNotification` exist | grep: 0 hits | 11 |
| **BR-07** | **Notifications are append-only** — no reconciliation to current entity state (a payment reminder is not cleared when the order is paid; a "pending approval" is not cleared on approval). `is_read` exists but nothing ties notification visibility to the entity's live state | `nato_notifications` (no status col); no reconciliation code found | 5 |

**Good news (already correct):** the Orders query for pending fees already excludes
`cancelled`/`refunded` (`status IN ('overdue','pending','partial')`); the month
calendar already bounds classes to their own dates; `getForTenant` already excludes
archived classes; events widget already excludes archived. The problem is these
correct rules are **applied inconsistently**, not that they're unknown.

## 3–7 · Fixes — IMPLEMENTED & VERIFIED

Product-owner answers (V1.4.002): agreement active = **date-aware everywhere**;
bookings **link + cascade** to agreements; today's class requires **teacher +
active semester + active location**; pending fees = **active students only**.
All fixes route through the new `App\Services\BusinessRules` service.

**3 · Dashboard fixes**
- Today's Classes → `BusinessRules::todaysClasses()` (`Admin/Dashboard.php`,
  `Admin/Calendar.php` workspace). `Admin/SchoolAttendance.php` → `classesOnDate($date)`.
- Pending Fees → `BusinessRules::outstandingFees()` / `outstandingFeesSummary()`.

**4 · Calendar fixes**
- Month event query now excludes archived events (`archived_at IS NULL`) — matches
  the sidebar widget.
- Month class queries (3) now exclude archived classes.
- Rental bookings (3 queries) gated by `gateBookingByAgreement()` — a booking shows
  only if unlinked or under a date-aware **active** agreement.

**5 · Notification fixes** — **NOT changed** (BR-07 / Gap #6 needs a design decision:
`nato_notifications` has no entity FK to reconcile against). Flagged, not guessed.

**6 · Finance fixes** — pending fees scoped to active, non-archived students
(BR-05). Cancelled/refunded orders were already excluded.

**7 · Rental fixes**
- `RentalAgreementModel::activeFor()` + `getStats()` now **date-aware** (a past-end
  agreement is never "active", cron-independent) + `BusinessRules::isAgreementActive()`.
- **Migration 51** adds `nato_rental_schedules.agreement_id` (+ index) and backfills
  every booking to its governing agreement (verified: 15/15 linked).
- `RentalSchedules::store()` resolves the active agreement, **blocks new bookings**
  when the pair's agreement is expired/terminated/suspended, and stamps `agreement_id`.

**Bonus consistency bug found & fixed:** `nato_locations.status` is a **tinyint**
(1=active), but `SetupProgressService` and `TenantModel` compared it to the string
`'active'` — which MySQL casts to 0, so they were counting *inactive* locations.
Both corrected to `= 1`. (This is why the V1.4.001 setup wizard showed active
locations as "not started".)

## 8 · Reusable Services — CREATED

`App\Services\BusinessRules` is the single source of truth, now called by every
audited admin screen:

```
classesOnDate($tenantId,$date[,$loc])  // canonical operational classes — the ONE query
todaysClasses($tenantId[,$loc])        // = classesOnDate(today); used by dashboard+calendar
outstandingFees($tenantId[,$limit])    // pending/partial/overdue, balance>0, ACTIVE student
outstandingFeesSummary($tenantId)      // count + $ total, same rule
isAgreementActive($agr[,$on])          // static: status='active' AND (end IS NULL OR end>=on)
whereAgreementActive($builder,$alias)  // date-aware active filter for any agreement join
```

`classesOnDate` encodes the full confirmed rule: `status='active'` + `archived_at IS
NULL` + `teacher_id>0` (active teacher) + active semester + active **location
(tinyint =1)** + today within `start_date`/`end_date` + weekday match. Every screen
calls it, so a class means the same thing everywhere.

**Not built (deferred, by design):** `isVisibleNotification` (Gap #6 — needs an
entity FK first) and role-scoped `todaysClasses` variants for the Teacher/Student
dashboards (they scope by teacher_id / enrollment; see Follow-ups).

## 9 · Knowledge Gap Report (numbered — blocking)

1. **Agreement lifecycle vocabulary.** The brief's states (Draft/Pending/Expiring/
   Cancelled/Archived) don't match the enum (active/suspended/terminated/expired).
   Do we (a) map concepts onto the existing enum, or (b) extend the enum? "Expiring"
   is derivable (active + end within N days); "Cancelled" ≈ terminated?; "Draft"/
   "Archived" have no equivalent today.
2. **Agreement "active" authority.** Should "active" be **date-aware everywhere**
   (`status='active' AND today ≤ end_date`), or is the persisted `status` (updated
   lazily by the `markExpired` cron) the single source of truth?
3. **Agreement ↔ booking model (biggest one for the rental phase).**
   `nato_rental_schedules` has no `agreement_id`. Are schedules meant to be governed
   by an agreement (add the link + cascade expired/terminated → hide bookings, block
   new ones, stop billing), or are the billing *agreement* and the studio *schedule
   grid* deliberately independent systems?
4. **"Today's class" definition.** Which conditions are mandatory? archived-excluded
   and today-within-term seem clearly yes; is **teacher-assigned** required (classes
   may briefly have no teacher), and must the class's **semester be `active`**?
5. **Pending-fees student scope.** Exclude only **archived** students, or also
   `inactive`/`suspended`/`pending`? Does an archived student's genuine debt really
   disappear from the dashboard (Section 6 says ignore archived — confirm intent)?
6. **Notification reconciliation.** Should stale notifications be (a) auto-marked
   read/hidden when the underlying entity changes state (needs an entity link +
   reconciler), or (b) left as an immutable historical feed with a separate "action
   items" view? `nato_notifications` currently has no entity FK or status.
7. **"Current semester" with intentional overlap.** Overlapping active semesters are
   intentional (prior decision). So when a widget needs "the current semester", is it
   *every* `status='active'` semester, or the one whose date range contains today, or
   `priority`-ranked? Affects Today's Classes and any "current term" counter.
8. **`markExpired` scheduling.** Is agreement expiry actually wired into `ops:run`?
   If not, BR-02's date-aware rule becomes the only correct guard.

## 10 · Implementation Summary

**Audit complete, fixes implemented and verified** (after the four blocking
questions were answered — Gaps #2/#3/#4/#5 resolved).

**Verified against live data:**
- Today's Classes: tenant 1 went **5 → 0** (5 stale classes that ended 2026-06-12
  are now correctly hidden — the exact "old classes still appear" symptom); tenant 2
  correctly shows its **3 in-session** Friday classes with all view fields present.
- Agreement gate: all 4 agreements are past-end → **15 → 0** bookings render
  (previously all 15 showed regardless of their expired agreements).
- Pending fees: scoped to active students (16 orders / $2,450 for tenant 1).
- Migration 51 applied: **15/15** bookings linked to their agreement.
- All 9 changed files lint-clean.

**Files changed:** `Services/BusinessRules.php` (new), `Controllers/Admin/Dashboard.php`,
`Controllers/Admin/Calendar.php`, `Controllers/Admin/SchoolAttendance.php`,
`Controllers/Admin/RentalSchedules.php`, `Models/RentalAgreementModel.php`,
`Models/RentalScheduleModel.php`, `Models/TenantModel.php`,
`Services/SetupProgressService.php`, `database_migration/51_*.sql`.

**Remaining knowledge gaps (still open, NOT guessed):** #1 (agreement lifecycle
vocabulary — Draft/Expiring/Cancelled/Archived vs the real enum), #6 (notification
reconciliation — needs an entity FK), #7 (which active semester is "current" under
intentional overlap — current fix accepts *any* active semester, which is safe), #8
(is `markExpired` wired into `ops:run` — now moot for correctness since active is
date-aware). These are the right inputs to settle **before** the Affiliate/Rental
module phase.

**Follow-ups (audit-flagged, not in this pass):** route the Teacher dashboard
(`getTodayClasses`) and Student dashboard today's-class widgets through role-scoped
`BusinessRules` variants; design the notification reconciler (Gap #6).
