# Rental Agreement Scheduling + Automatic Billing — V7.1.000

Studio-rental agreements between a School and a Rental Affiliate now carry a
**recurring weekly schedule** (several slots per day allowed). Weekly hours and
every invoice are derived from that schedule on the server; the old manual
"Weekly Hours / Monthly Hours" inputs are gone (the columns stay, derived, for
older readers).

## Architecture (reused, not duplicated)
| Concern | Where |
|---|---|
| Agreement | `nato_rental_agreements` (unchanged schema) — `RentalAgreementModel` |
| Weekly schedule | `nato_rental_schedules` rows with **`origin='agreement'`** (`agreement_id`, `day_of_week` 0=Sun…6=Sat, `start_time`, `end_time`). Affiliate-booked slots keep `origin='booking'` and are never touched |
| Invoice | `nato_rental_payments` (existing affiliate billing: portal, submissions, approvals, partial payments) + frozen snapshot columns |
| Engine | `app/Services/RentalAgreementBillingService.php` |
| Automation | `ScheduledOperationService::JOBS['rental_agreement_billing']` (daily; enable per school at **admin/scheduled-ops**; `spark ops:run --tenant N --job rental_agreement_billing [--dry-run]`) |
| Manual | Agreement detail page → *Generate Due Invoices* / per-period *Generate* (school_admin / super_admin) |

## Migration 70 — `database_migration/70_rental_agreement_schedule_billing.sql` (idempotent)
* `nato_rental_schedules` + `origin ENUM('booking','agreement') NOT NULL DEFAULT 'booking'`, index `idx_rs_agreement_origin (agreement_id, origin, status)`
* `nato_rental_payments` + `scheduled_hours DECIMAL(8,2)`, `extra_hours DECIMAL(8,2)`, `hourly_rate DECIMAL(10,2)`, `billing_frequency ENUM('weekly','monthly')`, `period_key VARCHAR(40)`, `calc_snapshot TEXT` (all NULL), **UNIQUE `uq_rp_agreement_period (agreement_id, period_key)`**, FK `fk_rp_agreement` → agreements ON DELETE SET NULL
* No row is rewritten. Existing invoices (40 locally, $22,646) are untouched and render exactly as before.

## Hours & billing
* **Weekly hours** = Σ slot durations (server-computed; overlaps within a day rejected; end > start; day 0–6).
* **Periods** — weekly: consecutive 7-day windows anchored on `billing_start_date` (else agreement start); monthly: calendar months. Both are **clipped to the agreement dates** → partial first/last periods (Oct 15 → Oct 31, Dec 1 → Dec 20).
* **Period hours** = the ACTUAL occurrences of each scheduled weekday inside the period (e.g. October 15–31 2026 with Mon 2h/Thu 4h/Sat 6h/Sun 6h = Mon×2 + Thu×3 + Sat×3 + Sun×2 = 46 h). Never "weekly × 4".
* Approved `nato_additional_hours` inside the period are added at the same rate (`extra_hours`) — only those approved **before** generation.
* `amount = (scheduled_hours + extra_hours) × hourly_rate`. Due date: monthly → `due_day` of the period's month (not before the period start); weekly → period end.
* Invoice number `RAI-{agreement}-M{YYYYMM}` / `RAI-{agreement}-W{YYYYMMDD}`; `billing_type` `auto_monthly` / `auto_weekly`.
* Generation happens when a period has **started** (billed in advance, like rent). Nothing is generated after the agreement end date; suspended/terminated/expired, non-hourly or $0 agreements are skipped.

## Immutability
Every invoice stores hours, rate, frequency, period and a `calc_snapshot` (per-day occurrences, slots, extra hours, agreement id/rate/dates). Editing the schedule or rate changes **future periods only**; the school invoice page and the affiliate portal show the frozen calculation (`_agreement_calc.php`) instead of the live schedule.

## Duplicate protection
1. `generateDueFor()` skips periods that already have an invoice (`period_key`).
2. `generate()` re-checks before inserting.
3. DB `UNIQUE (agreement_id, period_key)` — a concurrent run gets `false`/exception → reported as duplicate, never a second row.

## Files
New: `database_migration/70_rental_agreement_schedule_billing.sql`, `app/Services/RentalAgreementBillingService.php`, `app/Views/admin/rental_agreements/view.php`, `app/Views/admin/rental_billing/_agreement_calc.php`
Changed: `app/Controllers/Admin/RentalAgreements.php`, `app/Views/admin/rental_agreements/index.php`, `app/Views/admin/rental_agreements/pdf.php`, `app/Views/admin/rental_billing/view.php`, `app/Views/admin/rental_billing/portal_invoice.php`, `app/Models/RentalScheduleModel.php`, `app/Models/RentalBillingModel.php`, `app/Services/ScheduledOperationService.php`, `app/Config/Routes.php`

Routes: `GET admin/rental-agreements/view/{id}` (school + owning affiliate, read-only), `POST admin/rental-agreements/generate/{id}` (school_admin / super_admin).

## Deploy
1. Upload every file above (4 are NEW — manual deploys miss new files).
2. Run migration 70 (safe to re-run).
3. On each school: **admin/scheduled-ops → Rental Agreement Billing → enable (daily)**, or cron `spark ops:run --job rental_agreement_billing`.
4. Existing agreements have no schedule yet → open *Edit*, add the weekly slots; until then they show "No schedule" and are skipped by billing (legacy hours still displayed).

## Duplicate protection vs the legacy generator — V7.1.001
Two generators write `nato_rental_payments` studio invoices:

| Path | Trigger | Numbering | Dedupe | Owns |
|---|---|---|---|---|
| Legacy `Admin\RentalBilling::generate()` | POST `admin/rental-billing/generate` (Auto-Generate modal only; no CLI, no scheduler) | `RBI-YYYYMM-affiliate` | one per affiliate per month | booking-slot billing (`origin='booking'`), agreements **without** a schedule, non-hourly agreements |
| `RentalAgreementBillingService` | `rental_agreement_billing` job + agreement page *Generate* | `RAI-{agreement}-M/W…` | `period_key` + DB UNIQUE | **active + hourly + rate>0 + weekly schedule** agreements |

Guards (no legacy code removed, no invoice ever deleted):
1. **Legacy → new:** `RentalBilling::generate()` first asks `RentalAgreementBillingService::handledAgreementsFor(school, affiliate, period_start, period_end)`; if any owned agreement's dates overlap the requested period, it refuses with a message naming the agreement. The check is period-based, not "active today", so past/future periods are blocked too.
2. **Legacy hours engine:** `RentalBillingModel::generateFromSchedules()` and the legacy invoice page's live slot list now read `origin='booking'` rows only — exactly the data they had before migration 70; agreement-schedule rows are never counted twice.
3. **New → legacy (reverse):** `generate()` refuses a period that overlaps an existing non-cancelled studio invoice without a `period_key` (legacy auto or manual) for the same school/affiliate — reported as "skipped" by the job and as an error on the page. Resource-rental invoices (`kind='resource'`) never block.
4. **Final:** `UNIQUE (agreement_id, period_key)`.

Test: `scratchpad/rab_conflict.php` (37 checks, transaction-rolled-back, `BREVO_ENABLED=false` forced).
