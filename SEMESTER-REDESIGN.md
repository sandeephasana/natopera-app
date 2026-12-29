# NATOPERA — Semester Management Redesign
**V1.4.005**

A modern academic-management module: current work up front, history in the archive,
a Priority Semester that drives the default context, and drag-&-drop ordering.

---

## Approach (backward-compatible)

- **Derived lifecycle status** (Upcoming → Active → Completed → Archived) is computed
  from dates on read by `SemesterService`. The stored `status` column is **left
  untouched** — it stays the manual/enrollment gate that BusinessRules and existing
  code rely on. So a semester whose end date passed reads as **Completed** and drops
  out of the default view with **no column change and no risk to the enrollment gate**.
- **`priority` (int)** already stored the drag-&-drop display order — **reused**, no
  new ordering column.
- **One new column** (`is_priority tinyint`, migration 53) — the Priority Semester
  flag, one per location.

## Deliverables

| # | Deliverable | Status |
|---|---|---|
| 1 | **Priority Semester** | ✅ `is_priority` flag, one-per-location enforced (verified), gold badge, "Priority" filter, `setPriority` route |
| 2 | **Completed Semester Archive** | ✅ Completed (derived) hidden from default view; "Completed" filter tab + empty-state button; cards show students/classes/attendance/revenue |
| 3 | **Drag & Drop Ordering** | ✅ vanilla HTML5 drag-drop on cards → persists via existing `reorder` route (writes `priority`) |
| 4 | **Semester Switcher** | ✅ global context selector (Priority default / All / specific / Completed); persisted in session; `switch` route |
| 5 | **Semester Progress** | ✅ % elapsed + days remaining, per card and in the health strip |
| 6 | **Semester Cards** | ✅ name, year, location, lifecycle badge, priority badge, dates, progress, class breakdown, students, teachers, revenue |
| 7 | **Quick Actions** | ✅ Classes, Priority, Edit, Duplicate + overflow menu (Attendance, Students, Reports, Activate/Deactivate, Archive, Delete) |
| 8 | **Completed Button** | ✅ filter tab + a "View N Completed Semesters" button in the default empty-state |
| 9 | **Dashboard Integration** | ◐ mechanism shipped (`priority_semester()` / `context_semester_id()` helpers); core widgets not force-scoped (see Notes) |
| 10 | **Calendar Integration** | ✅ calendar classes scope to the selected/priority semester **when one is set** (safe: null = show all) |
| 11 | **Report Integration** | ✅ Advanced Reports already filters by `semester_id`; cards link through `?semester_id=` |

## Default view & filter bar

Opening Semester Management shows **only Active + Upcoming** semesters (current
academic work). Verified on live data: tenant 1 has 9 semesters but the default view
shows **1** (the running June–July term); the two Jan–May terms that were still
`status='active'` correctly read as **Completed** and moved to the archive (3 completed).

Filter bar: **Current · All · Active · Upcoming · Completed · Archived · Priority**
(with counts) + **Year** + **Location** + **Search**.

## Academic Health strip (Priority Semester)

Progress, Days Remaining, Classes Remaining, Attendance %, Revenue, Outstanding —
all live from `SemesterService::academicHealth()`.

## Duplicate Semester

Reuses the existing `cloneSemester()` — copies the semester + its **classes,
schedules, teachers and fee structure** (the class row carries schedule/teacher/fees);
**students are opt-in** (off by default). Modal with new name + dates + a "copy
students" checkbox. (Class→product assignments are not copied — a small follow-up.)

## Files

- **New:** `app/Services/SemesterService.php` (the brain — derived status, batched
  stats, priority, completed archive, switcher, academic health),
  `app/Helpers/semester_helper.php` (autoloaded context accessors),
  `database_migration/53_semester_priority.sql`.
- **Changed:** `Controllers/Admin/Semesters.php` (filters, setPriority, duplicate,
  switchContext), `Views/admin/semesters/index.php` (full card redesign),
  `Models/SemesterModel.php` (allow `is_priority`), `Controllers/Admin/Calendar.php`
  (semester-scoped class queries), `Config/Routes.php`, `Config/Autoload.php`.

## Verification

- Migration applied; `is_priority` present + indexed.
- `SemesterService` tested on live data: derived status, progress, days-remaining,
  class breakdown, students, teachers, revenue, attendance all correct.
- Default view = 1 (current), Completed archive = 3, priority fallback resolves.
- `setPriority` enforces **one flagged semester per location** (verified: flagging a
  semester in another location keeps both, one each).
- All changed PHP files lint-clean; view renders error-free (only the CLI-only
  `csrf_field()` limitation stops a CLI render — works over HTTP).

## Notes / honest scope

- **Overlapping active semesters are intentional** in NATOPERA. So semester scoping
  (calendar/dashboard) is deliberately conservative: `context_semester_id()` returns
  a concrete id **only** when an admin has flagged a Priority Semester or explicitly
  picked one in the switcher — otherwise it returns null and everything shows. This
  honours "Priority Semester controls the default context" without ever silently
  hiding a concurrent semester's data.
- **Dashboard widgets** were not hard-scoped to the priority semester: the school
  dashboard's "today's classes" is tenant-wide via `BusinessRules`, and force-scoping
  it risks hiding a legitimately-overlapping term. The reusable helpers are in place
  for a deliberate, reviewed follow-up if a single-semester dashboard is wanted.
- **Manual status override** remains via the existing Activate/Deactivate/Archive
  controls; the derived lifecycle is the display/default-view driver.
