# NATOPERA — Database Architecture Refactor (students out of users, auto-increment, codes)

**Status:** Schema + data + migrations **built and executed on the dev DB, validated green.**
Per agreement, **models / auth flow / RBAC are the NEXT pass** (this pass is the data foundation).

---

## 1. Recommendation (the review you asked for)

| Dimension | Verdict |
|---|---|
| Maintainability | ✅ Better — `nato_users` drops from 280→27 rows and is now role-coherent (staff only). |
| Student management | ✅ Better — student fields (parent, DOB, code) get a first-class home (`nato_students`). |
| Reporting / Finance | ✅ Better — "customers" (students) vs "operators" (staff) is the correct boundary. |
| SaaS expansion | ✅ Better — clean tenant→staff and tenant→students separation. |
| Scalability | ➖ Neutral — a clarity win, not a perf one. |
| Auth complexity | ⚠️ Slightly higher — login now spans `nato_users` (staff) + `nato_student_accounts` (students). Worth it. |

**Recommended and done:** the split, **auto-increment IDs** (the old `31000001`-style ids were a migration-time collision device, never meant to persist), and **display codes**. The one design call — shared staff/student tables (notifications, messages, terms, tokens) — uses **polymorphic actor columns** (nullable `student_id` beside `user_id`).

---

## 2. Refactored schema (what changed)

**New tables**
- `nato_students` — business entity: tenant_id, student_code (STD-…), name, gender, dob, contact, photo, address, parent_*, status, (+legacy_src/legacy_id).
- `nato_student_accounts` — optional portal login: student_id, username, email (unique), password, last_login, status.

**Altered**
- `nato_tenants` → `tenant_type ENUM(school, affiliate, rental_affiliate)`, `code` (SCH-/AFF-/RAF-). (`type`/`is_rental` kept for now; reconciled in the code pass.)
- `nato_users` → `code` (TCH-/SAD-/USR-); **students removed** (role enum value `student` now unused).
- Shared tables `nato_notifications`, `nato_terms_acceptance`, `nato_auth_tokens`, `nato_messages` → nullable `student_id` (+`sender/receiver_student_id`) FK→`nato_students`.
- Student-owned tables `nato_enrollments`, `nato_attendance`, `nato_orders`, `nato_payments`, `nato_event_performers`, `nato_reviews`, `nato_payment_proofs` → `student_id` **re-pointed** from `nato_users` to `nato_students`.
- All migrated tables carry `legacy_src` + `legacy_id` (traceability + idempotency + rollback).

**IDs:** all standard `AUTO_INCREMENT`, small (tenants 1-19, users 1-29, students 1-344). **Display codes are separate columns, never primary keys.**

---

## 3. ER diagram (core)

```mermaid
erDiagram
    nato_tenants ||--o{ nato_tenants : "parent_tenant_id"
    nato_tenants ||--o{ nato_users : "tenant_id (staff)"
    nato_tenants ||--o{ nato_students : "tenant_id (customers)"
    nato_students ||--o| nato_student_accounts : "1:1 portal login"
    nato_tenants ||--o{ nato_classes : ""
    nato_users   ||--o{ nato_classes : "teacher_id"
    nato_tenants ||--o{ nato_semesters : ""
    nato_tenants ||--o{ nato_locations : ""
    nato_students ||--o{ nato_enrollments : ""
    nato_classes  ||--o{ nato_enrollments : ""
    nato_students ||--o{ nato_attendance : ""
    nato_students ||--o{ nato_orders : ""
    nato_orders   ||--o{ nato_payments : ""
    nato_students ||--o{ nato_payments : ""
    nato_students ||--o{ nato_payment_proofs : ""
    nato_students }o--o{ nato_notifications : "polymorphic (user_id|student_id)"

    nato_tenants  { int id PK "code SCH-/AFF-/RAF-" enum tenant_type }
    nato_users    { int id PK "code TCH-/SAD-/USR-" enum role "staff only" }
    nato_students { int id PK "student_code STD-" int tenant_id FK }
    nato_student_accounts { int id PK int student_id FK "username/email/password" }
```

---

## 4. Old (single nato_users) → New mapping

| Was in `nato_users` (role) | Now lives in |
|---|---|
| super_admin, school_admin, affiliate_admin, teacher, asst_teacher, (manager/finance/reception → future) | **`nato_users`** (staff) |
| student | **`nato_students`** (+ `nato_student_accounts` if they had a login) |
| student profile fields (were in `nato_user_profiles`) | **`nato_students`** columns |
| `enrollments/orders/payments/attendance/...student_id` → users | → **`nato_students`** |

Legacy source → new (via `legacy_src`): `tbl_student_registration`→`nato_students[school_student]`, `tbl_affiliate_student_registration`→`nato_students[affiliate_student]`, staff sources→`nato_users`, schools/affiliates→`nato_tenants`.

---

## 5. Files & run order

| File | Role |
|---|---|
| `09_refactor_plan.md` | this doc |
| `10_refactor_schema.sql` | additive schema (new tables, codes, tenant_type, polymorphic, legacy cols) |
| `11_drop_student_user_fks.sql` | drop student_id→users FKs (pre-load) |
| `12_migrate_v2.sql` | **auto-increment** data load: students split, codes, FK remap by legacy JOIN |
| `13_add_student_fks.sql` | add student_id→`nato_students` FKs (post-load) |
| `14_refactor_rollback.sql` | undo (data; optional schema revert) |
| `backups/natopera_pre_refactor_*.sql` | full pre-refactor dump (ultimate revert) |
| `app/Database/Migrations/2026-06-07-2000*` | CI4 migration files mirroring the DDL |

**Executed sequence (proven):**
```
08_rollback_migration.sql      # clear old offset rows
10_refactor_schema.sql         # additive schema
11_drop_student_user_fks.sql   # drop student→users FKs
12_migrate_v2.sql              # load (auto-inc + student split + codes)
13_add_student_fks.sql         # student→students FKs
```

> CI4 note: the existing `migrations` table only tracks 1 of 12 files (the nato_ schema was built via raw SQL, not `spark migrate`). The new CI4 migration files are faithful mirrors of the **tested** SQL; apply them with `spark migrate` only after reconciling the migrations table, otherwise run the SQL files directly (what was validated here).

---

## 6. Validation results (executed)

- `nato_users`: teacher 15, affiliate_admin 6, super_admin 3, school_admin 3 — **0 students**.
- `nato_students`: 253 (+227 portal accounts). Codes: SCH-00001, AFF-00004, TCH-…, STD-00001.
- **Financial history intact:** completed payments **$351,816 = $351,816**, rows **755/755**.
- Referential integrity: enroll/orders/payments/attendance/accounts → students, payments→orders, students→tenants — **all 0 dangling**.
- All IDs small auto-increment.

---

## 7. NEXT pass (deferred, for your review first)

1. **Models:** new `StudentModel` (→`nato_students`), `StudentAccountModel`; trim `NatoUserModel`/`User` to staff; deprecate student rows in user models.
2. **Auth flow:** `Auth` + `StudentAuth` resolve student logins against `nato_student_accounts` (not `nato_users`); keep staff login on `nato_users`.
3. **RBAC:** roles now strictly staff (super_admin, school_admin, affiliate_admin, manager, teacher, asst_teacher, finance, receptionist); students are not roles. Update `nato_roles`/permissions + the SaaS nav (`saasnav_helper`) student branch to read `nato_students`.
4. **Controllers:** the 6 `Student\*` controllers + the 360 profile / payment-verification reads switch to `nato_students`/`nato_student_accounts`.
5. Optionally drop `legacy_src/legacy_id` once traceability is no longer needed, and remove the unused `student` value from `nato_users.role`.
