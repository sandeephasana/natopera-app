# NATOPERA — Class Management Modernization: Analysis
**V2.0.002 · Phase 0–4 ANALYSIS ONLY (no code, no migrations, no SQL)**

> This document is analysis and planning only. Nothing was implemented or modified.
> Implementation waits for your approval + the file upload confirmation.

---

## 1 · Analysis Summary

**The Semester experience (target, built in V1.4.005):**
- `SemesterService` = the brain — **derived lifecycle status from dates**
  (upcoming → active → completed → archived), **batched per-card stats**
  (classes/students/teachers/revenue/attendance/progress/days-remaining), **priority
  resolution** (`is_priority`, one per location), **completed archive**, **switcher
  context**, **academic health**.
- `semester_helper.php` — autoloaded context accessors (`priority_semester`,
  `context_semester_id`).
- `Views/admin/semesters/index.php` — **card grid** + **filter bar** (Current / All /
  Active / Upcoming / Completed / Archived / Priority + Year + Location + Search) +
  **academic-health strip** + **drag-&-drop ordering** + **duplicate modal** + **quick
  actions + overflow menu** + **global switcher**.
- `Semesters` controller — filters, `setPriority`, `duplicate`, `switchContext`,
  `reorder`. Migration 53 added `is_priority`; the existing `priority` INT was reused as
  **display order**.

**The Class module today (already fairly modern):**
- `Classes` controller (585 lines): `index` (filters: semester/status/teacher/location/
  search; **KPI stats**; **status counts**), `create/store/view/edit/update`,
  **`setStatus`**, **`duplicate`**, plus rich management — `assignProduct`, `assignEvent`,
  `notifyStudents`, `remindFees`, `exportStudents`, material add/delete.
- `ClassModel` / `ClassManageModel` — `getForTenant` (semester/location/teacher names +
  `enrolled_count`), `getDetail` (+ email/avatar, total enrolled), `getForSelect`,
  `getTeachers`.
- `Views/admin/classes/index.php` (273 lines) — **already a card grid** with **KPIs**
  and a **filter bar** and status **tabs** (Active / Inactive / Completed / All).
- Schema `nato_classes`: `status enum('active','inactive','completed')`, `archived_at`,
  `start_date`/`end_date`, `capacity`, fee fields, `schedule_day`. **No** `is_priority`,
  **no** display-order column.

**Bottom line:** the Class list already shares much of the Semester DNA (cards, KPIs,
filters, duplicate, status). The modernization is a **targeted uplift**, not a rebuild —
mostly reusing existing Semester patterns and the V1.6.002 motion/interaction system.

## 2 · Feature Gap Analysis (Class vs. Semester experience)

| Capability | Semester | Class today | Gap |
|---|---|---|---|
| Card-grid layout | ✅ | ✅ | — (already present) |
| KPI header | ✅ | ✅ | — |
| Filter bar + search | ✅ (7 tabs + year + loc) | ✅ (Active/Inactive/Completed/All + sem/teacher/loc) | 🟡 add **Upcoming / Archived / Priority** tabs; optional **Year** filter |
| **Derived status from dates** | ✅ upcoming/active/completed/archived | ❌ stored status only | ❌ derive from `start_date`/`end_date` (dates already exist) |
| **Priority flag** (1 per location) | ✅ `is_priority` | ❌ | ❌ needs a column |
| **Drag-&-drop ordering** | ✅ (`priority` int + `reorder`) | ❌ no order column | ❌ needs a column + route |
| Rich card stats | ✅ students/teachers/revenue/attendance/progress/days | 🟡 enrolled_count + fee + capacity + schedule | 🟡 add **attendance %, revenue, progress %, days-remaining, today/upcoming session** |
| Quick actions + overflow menu | ✅ standard set | 🟡 View/Students/Edit + status | 🟡 standardize (add Attendance/Reports/Duplicate/Archive/Delete + Priority) |
| Duplicate | ✅ **modal** w/ options | ✅ plain POST (`duplicate`) | 🟡 upgrade to the **duplicate modal** (copy-students opt-in) |
| Academic-health / featured strip | ✅ (priority semester) | ❌ | 🟡 optional "featured/priority class" strip |
| Global switcher / context | ✅ (semester context) | ❌ | 🟢 optional — classes are already scoped by the semester filter |
| Motion / searchable dropdowns | ✅ (motion.css/ui.js global) | inherited via layout | 🟡 adopt `ui-select` on the filter/teacher/semester selects + drag-drop JS |
| Archive lifecycle | ✅ | ✅ (`archived_at`) | — (present; surface an **Archived** tab) |
| Tenant isolation / business logic | ✅ | ✅ | — **preserve as-is** |

**Missing (concrete):** derived date-status, Upcoming/Archived/Priority tabs, priority
flag, drag-drop order, richer card stats, standardized quick-action/overflow, duplicate
modal, (optional) featured strip. **Nothing about the underlying class business logic,
enrolment, materials, or management actions needs to change.**

## 3 · Required Upload File List (mandatory)

*(You already have these in the repo; listed so we agree on the exact surface. "Modify"
= will be edited during implementation; "Reference" = read for pattern reuse, unchanged.)*

**Controllers**
- `app/Controllers/Admin/Classes.php` — **modify** (enrich `index`; add `setPriority`,
  `reorder`; upgrade `duplicate` to accept modal options)
- `app/Controllers/Admin/Semesters.php` — **reference** (pattern for filters/priority/reorder)

**Models**
- `app/Models/ClassModel.php` — **modify** (add derived-status-friendly selects; batched stats)
- `app/Models/ClassManageModel.php` — **reference/modify** (reuse existing management queries)
- `app/Models/SemesterModel.php` — **reference** (`cloneSemester`, priority helpers)

**Services**
- `app/Services/SemesterService.php` — **reference** (the exact pattern to mirror)
- `app/Services/BusinessRules.php` — **reference** (canonical class-status rule already lives here)

**Views**
- `app/Views/admin/classes/index.php` — **modify** (card + filter-bar + quick-action uplift)
- `app/Views/admin/classes/form.php`, `view.php` — **reference** (keep; minor `ui-select` adoption)
- `app/Views/admin/semesters/index.php` — **reference** (card/filter/drag-drop/modal markup + inline CSS/JS to reuse)

**JavaScript / CSS**
- `public/assets/css/motion.css` — **reference/reuse** (already global)
- `public/assets/js/ui.js` — **reference/reuse** (toast, `ui-select`, form helpers — already global)
- *(Semester drag-drop + duplicate-modal JS live inline in `semesters/index.php` — reuse that pattern; no separate file)*

**Routes**
- `app/Config/Routes.php` — **modify** (add `classes/set-priority/(:num)`, `classes/reorder`
  if Priority + drag-drop are approved)

**Config**
- `app/Config/Autoload.php` — **reference** (`format`, `semester` helpers already autoloaded)

**Helpers**
- `app/Helpers/format_helper.php` — **reference** (money/date/`phone_field`)
- `app/Helpers/semester_helper.php` — **reference** (context-accessor pattern, if a class
  context is wanted)

## 4 · Optional Upload File List

- `app/Services/ClassService.php` — **optional/new** (a parallel to `SemesterService` for
  derived class status + batched card stats). *Preferred over bloating the controller;
  reuses the pattern, does not duplicate semester logic.*
- `app/Views/admin/classes/_class_card.php` — **optional/new** (extract the card partial
  for reuse across list + dashboard, mirroring the semester card).
- `app/Models/AttendanceModel` / `PaymentModel` / `InvoiceModel` — **optional reference**
  (only if the richer card adds attendance % / revenue per class — reuse, don't re-query).
- `app/Views/admin/semesters/*` supporting partials — reference only.
- Language files — **not applicable** (project has no i18n layer in use).
- SQL dumps — **not required** (see §5).

## 5 · Database Change Assessment

- **Derived lifecycle status, richer stats, filter-tab parity, duplicate modal, quick
  actions, motion/searchable UI:** **Existing database structure is sufficient.**
  `nato_classes` already has `start_date`, `end_date`, `status`, `archived_at`,
  `capacity`, fee fields and `schedule_day` — enough to derive upcoming/active/completed/
  archived and compute all card stats.

- **Priority Class flag + drag-&-drop ordering:** **require a change** (classes have
  neither a priority flag nor a display-order column — unlike semesters, which already had
  a `priority` INT to reuse). If these two features are approved, the minimal additive
  change would be:
  - **New columns (on `nato_classes`):** `is_priority TINYINT(1) NOT NULL DEFAULT 0`;
    `display_order INT NOT NULL DEFAULT 0`.
  - **New index:** composite `(tenant_id, semester_id, is_priority)` for priority lookup /
    ordered listing.
  - **No** new tables, **no** foreign-key changes, **no** modified columns, **no** data
    migration.

  *If you prefer zero schema change, we descope Priority + drag-drop and keep everything
  else — then "existing database structure is sufficient" applies fully.*

*(No migration and no SQL have been generated — awaiting your decision on the two
columns.)*

## 6 · Implementation Roadmap

Ordered to deliver value early and isolate the one DB-touching step.

**Phase 1 — Derived status + stats brain (no DB change).**
Add `ClassService` (mirroring `SemesterService`): derive class lifecycle from dates
(reusing the canonical rule already in `BusinessRules`), batched per-card stats
(enrolled/capacity/attendance %/revenue/progress/days-remaining/today's session).
*Dependencies:* SemesterService/BusinessRules (reference). *Risk:* low. *BC:* additive.

**Phase 2 — Card + filter uplift (no DB change).**
Rebuild `classes/index.php` on the semester card/filter pattern: add Upcoming/Completed/
Archived tabs (derived) + Priority tab (Phase 3), richer cards, standardized quick-actions
+ overflow menu, duplicate **modal**, `ui-select` on filters. Reuse `motion.css`/`ui.js`
and the semester inline CSS/JS.
*Dependencies:* Phase 1. *Risk:* medium (visual regression — mitigate with the QA suite).
*BC:* same routes/controller data; view-level change.

**Phase 3 — Priority + drag-&-drop (requires the 2 columns — gated on §5 approval).**
Migration for `is_priority` + `display_order` + index; `Classes::setPriority` (one per
location) and `Classes::reorder`; wire the Priority badge/tab and drag-drop JS (reuse
semester's). *Dependencies:* DB approval. *Risk:* low-medium. *BC:* additive columns +
routes; existing lists unaffected until used.

**Phase 4 — Polish + integration.**
Optional featured/priority-class strip; extract `_class_card.php`; adopt `ui-select` in
`form.php`; verify against TEST-SUITE.md (regression + tenant-isolation + mobile).
*Risk:* low. *BC:* preserved.

**Cross-cutting:**
- **Dependencies:** SemesterService + BusinessRules + motion.css/ui.js (all existing).
- **Risks:** visual regression in the list (browser/UAT pass needed — the standing
  environment limitation); the DB step is the only irreversible-ish action (additive, safe).
- **Backward compatibility:** all existing routes, controller signatures, management
  actions (assign product/event, notify, remind fees, export, materials), enrolment and
  tenant isolation are **preserved**; changes are additive (service, view, 2 columns).

---

**Nothing implemented. Awaiting your approval of §5 (the two columns: Priority + drag-drop
ordering) and your confirmation to proceed before any code, migration or SQL is written.**
