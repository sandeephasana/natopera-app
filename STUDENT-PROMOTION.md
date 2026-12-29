# NATOPERA — Student Promotion & Batch Transition
**V1.4.007**

Move students into a new semester/class through a guided wizard — history is never
touched.

---

## How it preserves history (the core guarantee)

Promotion **creates a NEW `nato_enrollments` row** (active) and **closes the old
one** (its status becomes `completed`/`inactive`/`dropped`). The original enrollment
keeps every attendance record, invoice and payment attached to it — nothing is
overwritten or deleted. This reuses the exact mechanic the existing
`EnrollmentModel::bulkPromote` already used (new enrollment + `InvoiceModel`
invoice + old → completed).

Every action is written to a new **`nato_enrollment_promotions` ledger**
(migration 54) — the only schema change, purely additive. It records the lineage
(source/target enrollment, class, semester), the action, and who/when — powering
Student-360 history and reports. **Students and Enrollments schemas are untouched.**

## The 5 actions

| Action | Target enrollment? | Source becomes |
|---|---|---|
| **Promote** | ✅ new (active) + invoice | `completed` |
| **Transfer** | ✅ new (active) + invoice | `inactive` |
| **Graduate** | — | `completed` |
| **Archive** | — | `inactive` |
| **Drop** | — | `dropped` |

## Deliverables

| Deliverable | Status |
|---|---|
| **Promotion Wizard** | ✅ 7 steps (Action → Source Sem → Source Class → Target Sem → Target Class → Students → Review/Confirm); target steps auto-skip for terminal actions |
| **Bulk Promotion** | ✅ "Entire Class" method + multi-select |
| **Individual Promotion** | ✅ "Individual" method |
| **Transfer Student** | ✅ transfer action |
| **Graduate Student** | ✅ graduate action (+ archive, drop) |
| **Promotion History** | ✅ `nato_enrollment_promotions` ledger, `admin/promotions/history` |
| **Student 360 Integration** | ✅ chronological Promotion History card on the profile |
| **Reports** | ✅ history report filterable by action / semester / date range, with per-action counts |
| **Notifications** | ✅ reuses `NotificationModel` — students, target-class teacher, school admins |
| **Audit Logging** | ✅ `AuditModel::record('students_promoted', …)` with who/when/source/target/counts |
| **Validation** | ✅ (below) |

## Validation (verified on live data)

- **No duplicate enrollment** — skips a student already active in the target class.
- **No promotion into a completed/archived semester** — blocked (`"Cannot promote into a completed semester."`).
- **No promotion into an inactive/archived class** — blocked.
- **Target class must belong to the target semester** and **differ from the source**.
- **Source must be actively enrolled** — otherwise skipped with a reason.
- **Class capacity** — the preview shows `after/capacity` and warns when exceeded;
  proceeding requires an **override** available only to school/affiliate admins.

## Wizard flow

Preloads semesters (with derived lifecycle from `SemesterService`) + classes as
JSON; AJAX for the student roster, a **preview** (dry-run per-student outcome +
capacity, writes nothing), then **execute**. The Review step shows Students
Selected · Source · Target · existing-enrollment check · warnings · conflicts. The
result screen shows **Promoted / Skipped / Failed** with per-student reasons.

## Files

- **New:** `app/Services/PromotionService.php`, `app/Controllers/Admin/Promotions.php`,
  `app/Views/admin/promotions/wizard.php`, `app/Views/admin/promotions/history.php`,
  `database_migration/54_enrollment_promotions.sql`.
- **Changed:** `Controllers/Admin/Students.php` + `Views/admin/students/view.php`
  (360 promotion history), `Config/Routes.php`, `Helpers/saasnav_helper.php` (nav link).

## Verification

- Migration applied; ledger table present.
- End-to-end on live data (with full cleanup): **promote** creates the new
  enrollment (+invoice), closes the old as `completed`, writes the ledger, and
  Student-360 history shows it. **Graduate** closes the source with no new
  enrollment. **Duplicate**/same-class/completed-semester all correctly rejected.
- Each student processed in its own transaction — one failure never rolls back the
  batch (failed count surfaced separately).
- All changed PHP files lint-clean; view content renders error-free (only the
  layout's CLI-only `csrf` call blocks a CLI render — works over HTTP).
- AJAX uses `X-CSRF-TOKEN` (matches config; `regenerate=false`) + the app's csrf.js
  shim, so preview/execute authenticate.

## Honest scope

- **Selection methods:** Individual / Selected / Entire Class are fully implemented
  (the class→class flow the success criteria describes). A true **"Entire Semester"**
  promote (every class → its mapped target) needs per-class target mapping and is a
  clean follow-up on this architecture; terminal actions (graduate/drop) over a whole
  semester would use a multi-class source path.
- **Archive action** closes the *enrollment* (status inactive); it deliberately does
  not touch `nato_students.archived_at` (that's the Student module's own archive),
  keeping this feature within the enrollment lifecycle as instructed.
- Reuses the existing per-enrollment invoice generation; historical invoices/payments
  stay on the original enrollment by construction.
