# NATOPERA — Legacy Data Migration Plan

**Source:** MariaDB `application` (81 `tbl_*` tables — the old CodeIgniter‑3 system, dumped in `/application.sql`)
**Target:** MariaDB `natopera` (the clean `nato_*` schema — see `02_nato_clean_schema.sql`)
**Status:** Built **and executed** against the live dev DB. Core domains migrated with **exact financial parity** (payments 755/755 rows, **$354,696 = $354,696, diff $0**) and **0 dangling foreign keys**.

> We are **not** starting from an empty database. The target already held a few seed/test rows; the migration coexists with them by using high "offset" IDs and never updates/deletes anything in either database.

---

## 1. Deliverables (this folder)

| File | Purpose |
|------|---------|
| `05_legacy_migration_plan.md` | This document — analysis, mapping, feasibility, rules, plan, checklist |
| `06_migrate_legacy.sql` | Idempotent, non‑destructive migration (geo → tenants → users → … → events) |
| `07_validate_migration.sql` | Reconciliation + financial integrity + anomaly + FK‑integrity report |
| `08_rollback_migration.sql` | Removes only migrated rows (keeps seed/test data) |
| `app/Commands/MigrateLegacy.php` | `php spark migrate:legacy --dry-run \| --run \| --validate \| --rollback` |

**Run order:** `--dry-run` (transaction + rollback, reports counts) → `--run` → `--validate`. `--rollback` undoes everything.

---

## 2. Existing database analysis

81 legacy tables; **71 hold data**. The system is split into a **school** side and a parallel **affiliate** side (most tables exist twice). Populated highlights:

| Domain | Legacy tables (rows) |
|--------|----------------------|
| Schools | `tbl_school_registration` (3), `tbl_affiliate_registration` (6) |
| People | `tbl_student_registration` (170), `tbl_affiliate_student_registration` (57), `tbl_teacher_registration` (15), `tbl_gsa_admin` (2) |
| Classes | `tbl_school_classes` (83), `tbl_affiliate_classes` (21) |
| Semesters | `tbl_school_semesters` (10), `tbl_affiliate_semesters` (6) |
| Locations | `tbl_school_locations` (5), `tbl_affiliate_locations` (3) |
| Enrollments | `tbl_student_classes` (525), `tbl_affiliate_student_classes` (138) |
| Attendance | `tbl_school_absent_tracker` (38), `tbl_affiliate_absent_tracker` (1) |
| **Orders / Invoices** | `tbl_school_orders` (556), `tbl_affiliate_orders` (63) |
| **Payments (history)** | `tbl_school_part_payment` (682), `tbl_affiliate_part_payment` (73) |
| Events | `tbl_school_event_calendar` (7), `tbl_affiliate_event_calendar` (4) |
| Rangapravesham | `tbl_rangapravesham_events` (4) + `…_a_events` (1) + calendar/checklist/org_team/performers |
| Geo | `tbl_country` (2), `tbl_states` (12) |
| Plans/Billing | `tbl_membership` (12), `tbl_plans` (4), `tbl_membership_orders` (27) |
| Misc | faqs (73), communication (46), group_reminders (43), products, announcements, reviews, discounts, policies, rental_* |

**There is no `nato_invoices` table — legacy orders ARE the invoices → `nato_orders`** (it has `bill_id`, `invoice_type`, `payable/paid/due_amount`, `status`). **There is no dedicated Rangapravesham table — it maps to `nato_events` (`type='rangapravesham'`)** + the `nato_event_*` family.

---

## 3. Old → New mapping (authoritative)

The `nato_*` schema's own comments already declare the intended consolidation (81 → ~48). Summary for migrated domains:

| Legacy | → New | Notes |
|--------|-------|-------|
| `tbl_school_registration` (org), `tbl_affiliate_registration` (org) | `nato_tenants` | `type` school/affiliate; affiliate `parent_tenant_id` = its school |
| `tbl_gsa_admin`, `tbl_school_registration`, `tbl_affiliate_registration`, `tbl_teacher_registration`, `tbl_student_registration`, `tbl_affiliate_student_registration` | `nato_users` (+ `nato_user_profiles`) | one login per person; `role` set per source |
| `tbl_country` / `tbl_states` | `nato_countries` / `nato_states` | original ids kept |
| `tbl_school_semesters` + `tbl_affiliate_semesters` | `nato_semesters` | |
| `tbl_school_locations` + `tbl_affiliate_locations` | `nato_locations` | |
| `tbl_school_classes` + `tbl_affiliate_classes` | `nato_classes` | weekdays CSV→`schedule_day` SET; teacher/sem/loc remapped |
| `tbl_student_classes` + `tbl_affiliate_student_classes` | `nato_enrollments` | |
| `tbl_school_absent_tracker` + `tbl_affiliate_absent_tracker` | `nato_attendance` | legacy = absences → `status='absent'` |
| `tbl_school_orders` + `tbl_affiliate_orders` | **`nato_orders`** (invoices) | status derived from paid vs payable |
| `tbl_school_part_payment` + `tbl_affiliate_part_payment` | **`nato_payments`** | full payment **history** preserved |
| `tbl_rangapravesham_events` + `…_a_events` | `nato_events` | `type='rangapravesham'` |
| `tbl_*_event_calendar` (school/affiliate) | `nato_event_calendar` | standalone calendar entries |

**Deferred** (mapped, not yet scripted — same pattern): products, plans/membership→`nato_plans`, membership_orders→`nato_subscriptions`, announcements, work_files, faqs, communication/chat→`nato_messages`+`nato_comm_templates`, group_reminders, reviews, rental_* , discounts, policies, otp, rangapravesham child tables (checklist/org_team/performers). See §7.

---

## 4. Feasibility report (per domain)

| Domain | Verdict | Why |
|--------|---------|-----|
| Geo, semesters, locations, events, calendar | **Direct** | clean 1:1 columns |
| Tenants | **Transform** | merge school+affiliate, country/state name→id lookup, status int→enum, US locale defaults |
| Users | **Transform + cleanup** | merge 6 sources; `role` per source; **email NOT NULL & unique(email,tenant)** → synthesize email when blank, plus‑address on in‑tenant clash; carry legacy password hash |
| Classes | **Transform** | numeric weekday CSV → `SET`; `fee_due_date`→`fee_due_day`; remap teacher/sem/loc FKs |
| Enrollments | **Transform + cleanup** | dedupe natural duplicates; drop `class_id=0` stubs |
| Orders/Invoices | **Transform** | status from amounts; `invoice_type` from legacy paytype; `product_id` left NULL (products deferred) |
| **Payments** | **Transform** | type from `invoiceType`; status from flag; **`method` unknown in legacy → `'other'`/`'card'`, flagged for review** |
| Rangapravesham | **Transform** | event header → `nato_events`; child tables deferred |
| `tbl_*_employes`, `tbl_student_copy_promote`, `*_review_details` (empty), `tbl_orders_temp_cart`, `*_in_cart` | **Obsolete** | empty or transient/cart scratch data |

---

## 5. Data transformation rules

**5.1 Identity (no collisions, relationships preserved).** Legacy max id < 1,000, so each source gets a disjoint 10‑million block; FKs remap by simple arithmetic and never clash with the small seed ids already in the target.

```
tenants    school 10,000,000+id   affiliate 20,000,000+id
users      super 39M | school_admin 31M | affiliate_admin 32M
           teacher 33M | student 34M | affiliate_student 35M    (+ legacy id)
sem/loc/class/enroll/attend/order/pay   school 10M+id   affiliate 20M+id
events     rangapravesham 10M+id | a‑variant 20M+id
calendar   school 30M+id | affiliate 40M+id
```
A ledger table **`nato_migration_map`** (`entity, legacy_table, legacy_id, new_id`) records every mapping → powers validation & rollback.

**5.2 Enum / status translation** (examples):
- tenant/user status `1→active, 2→suspended, 0→inactive`
- class/enrollment/semester `1→active else inactive`; semester `hidden=1→archived`
- order status = `paid≥payable→paid · paid>0→partial · else pending`
- payment status `1→completed, -1→rejected, 0→pending`; type `Partpay→partial else full`
- order `invoice_type`: `CC Payment→cc_fee, Buy→product, Rental→other, else class_fee`
- weekdays `"0..6"` CSV (0=Sun…6=Sat) → `schedule_day` SET `mon..sun`

**5.3 Tenant scoping.** Every business row is stamped with `tenant_id` (the school/affiliate). Affiliates carry `parent_tenant_id`. US locale defaults applied: `currency='USD'`, `timezone='America/New_York'`.

**5.4 Cleanliness & integrity.**
- zero‑dates (`0000-00-00`) and empty strings → `NULL`; `varchar` dates validated by regex.
- collation bridged (`utf8mb4_general_ci` → `utf8mb4_unicode_ci`) on name lookups.
- **Idempotent:** every insert guarded by `NOT EXISTS`; re‑running fills gaps only.
- **Dedup:** `ROW_NUMBER()` collapses exact duplicate enrollments/attendance.
- **Orphans preserved, not lost:** rows whose parent school/student/class was deleted in the legacy app get a clearly‑labelled **INACTIVE placeholder** (`Legacy School #N`, `Legacy Student #N`, `Legacy Class #N`) so their orders/payments/enrollments keep a valid home (PHASE 1.5 / 2g / 5.5).

---

## 6. Validation checklist (results from the executed run)

- [x] Tenants 9 real (+6 legacy placeholders) — all schools & affiliates present
- [x] Users 253/253 real (+26 placeholder students) — every login migrated
- [x] Profiles 242/242
- [x] Semesters 16/16 · Locations 8/8 · Classes 104/104 (+1 placeholder)
- [x] Enrollments 643/663 — delta = **2 exact duplicates + 18 `class_id=0` stubs** (no real loss)
- [x] Attendance 38/39 — delta = 1 exact duplicate
- [x] **Orders 619/619**
- [x] **Payments 755/755 — $354,696 = $354,696, diff $0** ✔ (history intact)
- [x] Events 5/5
- [x] Referential integrity: payments→order, payments→student, orders→student, enrollments→class, classes→tenant, users→tenant — **all 0 dangling**

Run `07_validate_migration.sql` (or `php spark migrate:legacy --validate`) any time to reproduce.

---

## 7. Known items for manual review / follow‑up

1. **224 students have `email == uid`** — the legacy app stored a UID where there was no real email. They cannot log in by email until updated (password‑reset / email‑capture flow). Identified in report §4.
2. **`nato_payments.method`** was not stored in legacy `part_payment` → set to `card` (CC) / `other`; reconcile against `tbl_cc_transaction` if exact methods are needed.
3. **18 `class_id=0` enrollments** are class‑less stubs — confirm they are truly meaningless before discarding.
4. **status code `2`** (students/schools) mapped to `suspended`/`inactive` — confirm the intended business meaning (e.g., "graduated").
5. **Placeholder tenants/students/classes** are `inactive` and labelled `Legacy …#N` — business should review, reassign, or purge.
6. **Deferred domains** (§3) — products, plans, subscriptions, announcements, messages, reviews, rental_*, faqs, discounts, policies, work_files, otp, Rangapravesham child tables. Each follows the identical block pattern (offset id, `NOT EXISTS` guard, enum/date cleanup, tenant stamp); add as new PHASEs in `06_*` and re‑run (idempotent).

---

## 8. Rollback strategy

`08_rollback_migration.sql` (or `--rollback`) deletes **only** migrated rows — every business row uses an offset id `>= 10,000,000`, so seed/test rows (small ids) are untouched; geography is removed by matching the legacy id set; the ledger is truncated. Because the whole migration is also idempotent and the insert phase runs inside a transaction under `--dry-run`, the safe loop is: **dry-run → inspect → run → validate → (if needed) rollback → fix → repeat.**
