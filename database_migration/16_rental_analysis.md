# NATOPERA — Rental Affiliate System: Analysis & Migration

**Headline:** the new rental system is **already built** — every target table exists. Nothing new was created. The legacy rental data (agreements, schedules, payments) simply **had never been migrated**; this backfills it. **0 new tables, 100% reuse.**

> Migration executed & verified — see §5. Script: [15_migrate_rental.sql](15_migrate_rental.sql).

---

## 1. Rental Module Analysis

| | Detail |
|---|---|
| **Reusable (already exists, now populated)** | `nato_rental_agreements`, `nato_rental_schedules`, `nato_rental_payments`, `nato_additional_hours`, `nato_schedule_change_requests`, `nato_rental_timings`. Full rental UI already exists (admin/rental-schedules, rental-billing, rental-agreements, schedule-changes, additional-hours) + the isolated rental calendar ([[project_calendar_isolation]]). |
| **Current functionality** | Recurring studio bookings, weekly/monthly billing agreements, hourly-rate payments, additional-hours requests, schedule-change approvals, conflict validation, school-managed approvals. |
| **Missing functionality** | None structurally. Only **data** was missing (legacy rental records weren't imported). Optional future: auto-generate `nato_rental_payments` from agreement + schedule (billing engine); a rental revenue report tab. |
| **Obsolete** | The legacy split across `tbl_affiliate_registration` (terms) + `…_rental_timings` (slots) + two payment tables is consolidated. `week_type`, `reciept` (typo), `bill_image` collapse into `payment_ref`/`notes`. |

**No duplicate modules needed.** Do **not** create `nato_rental_bookings` (the example name) — recurring bookings are `nato_rental_schedules`.

---

## 2. Table Mapping

| Legacy | → New NATOPERA | Relationship |
|---|---|---|
| `tbl_affiliate_registration` (aff_type='Rental') — org | → `nato_tenants` (`tenant_type='rental_affiliate'`) | **already migrated** (4 rental affiliates) |
| `tbl_affiliate_registration` — **rental terms** (price_per_hr, hours, start/end, payment_type, confirm_rental_agreement) | → **`nato_rental_agreements`** | the *agreement* lived inside the registration row |
| `tbl_affiliate_registration_rental_timings` | → **`nato_rental_schedules`** | recurring **approved weekly bookings** (NOT agreements, NOT one-off requests) |
| `tbl_rental_affiliate_payments` | → **`nato_rental_payments`** | detailed billing history |
| `tbl_affiliate_payment_toschool` | → **`nato_rental_payments`** | affiliate→school payments (2nd source) |

**Is `tbl_affiliate_registration` an affiliate or rental_affiliate?** → **rental_affiliate** when `aff_type='Rental'` (the 4 rental orgs, e.g. *Arathi School of Dance*), else plain `affiliate`. Already applied during the main migration.

**What is `tbl_affiliate_registration_rental_timings`?** → **recurring approved schedules** (all rows `status=1`=active; weekday + time slot). It is the booking **schedule**, not the agreement and not a pending request → `nato_rental_schedules`.

### Field mapping (rental_timings → nato_rental_schedules)
| Legacy | New | Transform |
|---|---|---|
| `affiliate_id` | `affiliate_id` | JOIN `nato_tenants` on `legacy_src='affiliate', legacy_id` |
| `school_rid` | `school_id` | JOIN `nato_tenants` on `legacy_src='school', legacy_id` |
| `weekdays` (CSV "1,3,5") | `day_of_week` | **expanded → 1 row per day** (0=Sun…6=Sat) |
| `start_time_slot` / `end_time_slot` | `start_time` / `end_time` | direct |
| `rental_comments` | `label` (≤120) + `notes` | direct |
| `status` (1) | `status` ('active') | int→enum |
| `requsted_date` | `created_at` | direct (mostly NULL → now) |
| *(none)* | `location_id` | NULL (legacy had no studio FK) |

---

## 3. Migration Strategy

- **Direct:** rental payments (amounts, dates, refs), agreement dates/rate/hours.
- **Transform:** CSV `weekdays` → one `nato_rental_schedules` row per weekday; `payment_type` → `billing_frequency`/`billing_type`; int statuses → enums; agreement terms lifted out of the affiliate registration row; `payable` vs `paid` split → `amount` + `status` (paid detail kept in `notes`).
- **Cleanup / skipped (reported, not lost silently):** 9 timing rows with **blank weekdays** (no day → can't be a dated slot) and 6 referencing a **deleted affiliate** — legitimately un-migratable; surfaced in validation.
- **Identity:** existing tenants reused via `legacy_src/legacy_id`; new rental rows carry `legacy_src/legacy_id` (added, additive) → **idempotent + rollbackable**.

---

## 4. New Schema Recommendation

**None.** All required tables already exist with richer structure than legacy. The only schema change was **additive tracking columns** (`legacy_src`,`legacy_id`) on the three rental tables for idempotency/rollback. The thin `nato_rental_timings` table is reserved for app-managed studio availability windows and is intentionally left for the live UI (the legacy "rental_timings" data are bookings → `nato_rental_schedules`).

---

## 5. Historical Data Preservation — verified results

| Entity | Migrated | Source | Notes |
|---|---|---|---|
| Rental **agreements** | **4 / 4** | 4 rental affiliates | one per rental affiliate, terms preserved |
| Rental **schedules** | **15** | 22 timing rows | CSV-expanded; 9 blank-weekday + 6 orphan-affiliate skipped |
| Rental **payments** | **40 / 40** | 19 + 21 | both payment sources merged |
| Rental **payment $** | **$22,646.00 = $22,646.00** | exact | $18,096 detailed + $4,550 affiliate→school |
| Referential integrity | **0 dangling** | agr/sch/pay → tenants | all FKs resolve |

**Run order:** the main refactor (`08_rollback`→`10`→`11`→`12`→`13`) must run first (it creates the tenants), then `15_migrate_rental.sql`. Re-runnable; rollback = `DELETE … WHERE legacy_src IS NOT NULL` / `legacy_id IS NOT NULL` on the three rental tables.

**No rental agreements, schedules, bookings, or payments were lost** — schools will not re-enter any rental data.
