# NATOPERA — Billing & Automation Architecture Review
**V1.7.001 · Read-only review (no code changed, no tables created)**

---

## Executive summary — the one thing that matters

Billing **primitives** are complete and production-grade: invoices (`nato_orders`),
payments (partial / manual / approvals / PayPal gateways), rental billing, affiliate
billing, product-rental charges, reminders, and reports all exist and are reused
across the ERP. The scheduler is real (`ops:run` + `nato_scheduled_jobs` +
`ScheduledOperationService` job registry).

**What is missing is the *recurring generation loop*, not the plumbing.** There is
no job that periodically **creates the next period's tuition invoices**; student
invoices are generated **once**, on enrolment/promotion (or by a manual bulk
button). Rental generation exists but is **manual-only** (no cron). And two
operational realities: `nato_scheduled_jobs` is **empty** (no jobs enabled — even
the built reminders aren't running), and **0** affiliate-billing invoices have ever
been generated.

So the recommendation is **additive** — a few new cron jobs that reuse the existing
generation methods — not a billing rebuild.

## Inventory (what exists)

| Layer | Components |
|---|---|
| **Invoices** | `nato_orders` (pending/partial/paid/overdue/cancelled/refunded); `InvoiceModel` (`generateForEnrollment`, `generateForClass`, `computeStatus`, `refreshStatus`, `markOverdue`, `cancel`, stats) |
| **Payments** | `nato_payments`; `PaymentModel` (`recordPayment`, `submitManual`, partial, refunds); `PaymentApprovals` (approve/reject/request-info); `nato_payment_proofs`; gateways: `PayPalClient`, `PaymentGatewayService`, `TenantPaymentGatewayService` |
| **Fees** | `Fees` controller + `FeeModel` (fee *items* + `nato_discounts`); class-level `class_fee`/`cc_fee`/`late_fee`/`fee_due_day` on `nato_classes` |
| **Rental billing** | `RentalBillingModel` (`generateFromSchedules`, `markOverdue`, submissions/proofs) → `nato_rental_payments`; agreements `nato_rental_agreements` (billing_frequency weekly/monthly, rates, hours) |
| **Affiliate billing** | `affiliate-billing:generate` cron; `AffiliateBillingSettings` (per_student/fixed/custom, monthly/quarterly, due_day); `AffiliateBillingInvoiceModel` |
| **Product billing** | `nato_product_rental_agreements` (deposit, return date); `ProductAssignmentModel` (late_fee/damage_fee/loss_fee) → charges into `nato_orders` |
| **Automation** | `ops:run` (ScheduledOps command) + `nato_scheduled_jobs` + `nato_job_runs`; `ScheduledOperationService::JOBS` registry (9 jobs); admin/scheduled-ops UI |
| **Reports** | `rental-billing/reports`+export, `affiliate-billing/reports`+export, `reports-advanced` (payments), `Finance` revenue dashboard |

**Scheduler job registry today:** fee_reminders, attendance_summary,
parent_monthly_summary, teacher_weekly_summary, goal_review_reminders,
achievement_review_reminders, product_return_reminders, event_reminders,
rental_agreement_expiry. **None** generate invoices.

---

## Classification (the VERIFY checklist)

| # | Feature | Status | Evidence |
|---|---|---|---|
| 1 | **Automatic Monthly Tuition Billing** | ❌ Missing | invoices only generate on enrolment/promotion or manual `generateForClass`; no periodic job |
| 2 | **Automatic Weekly Tuition Billing** | ❌ Missing | same — no recurring generation loop |
| 3 | **Recurring Invoice Generation** | 🟡 Partial | event-driven (`generateForEnrollment`) + manual bulk exist; affiliate has a monthly cron; **no student-tuition recurring job** |
| 4 | **Affiliate Monthly Billing** | ✅ Complete | `affiliate-billing:generate` + settings (monthly/quarterly) |
| 5 | **Affiliate Per-Student Billing** | ✅ Complete | `billing_type=per_student`, `rate_per_student` |
| 6 | **Rental Weekly Billing** | 🟡 Partial | `generateFromSchedules` + agreement `billing_frequency`; **manual trigger only** (`rental-billing/generate`), no cron |
| 7 | **Rental Monthly Billing** | 🟡 Partial | same as #6 |
| 8 | **Rental Agreement Billing** | ✅ Complete (mechanism) / 🟡 automation | agreements + rates + hours + portal + submissions; generation manual |
| 9 | **Product Rental Billing** | ✅ Complete | product rental agreements + assignment fees → orders |
| 10 | **Outstanding Product Charges** | ✅ Complete | `order_due` on assignments; surfaced in Student 360 + parent Products; `product_return_reminders` |
| 11 | **Late Fees** | 🟡 Partial | `late_fee` is a class field + a manual invoice type; `markOverdue` flags status but **does not auto-apply a late-fee amount** |
| 12 | **Grace Period** | ❌ Missing | `markOverdue` uses `due_date < today` with no buffer; `grace_days` exists only on `nato_plans` (SaaS subscription) |
| 13 | **Automatic Payment Reminders** | 🟡 Partial | `fee_reminders` job exists (weekly, via `BulkOperationService`), but `nato_scheduled_jobs` is **empty** → not running |
| 14 | **Upcoming Due Reminders** | 🟡 Partial | `fee_reminders` includes pending invoices but is **not date-targeted** ("due in N days") |
| 15 | **Overdue Notices** | 🟡 Partial | overdue invoices are swept into `fee_reminders`; no distinct overdue escalation; `markOverdue` is **lazy** (runs only when the Invoices page is viewed) |
| 16 | **Billing Reports** | ✅ Complete | rental + affiliate reports/exports, reports-advanced payments, Finance dashboard |
| — | Payment processing / partial / manual / approvals | ✅ Complete | `PaymentModel`, `PaymentApprovals`, proofs, gateways |
| — | Scheduler / cron infrastructure | ✅ Complete (built) / ❗ not activated | `ops:run` + `nato_scheduled_jobs` (empty) |
| — | Notification integration | ✅ Complete | `BulkOperationService::payment_reminder`, `Notifier`, `NotificationModel` |

---

## Partially-implemented features — detail

**Recurring Invoice Generation (#1–3).**
*Exists:* `InvoiceModel::generateForEnrollment` (fires on enrol/promote) and
`generateForClass` (manual bulk, from `Admin\Invoices`). Classes carry `class_fee`,
`cc_fee`, `late_fee`, `fee_due_day`.
*Missing:* a scheduled job that, each period, generates the next tuition invoice per
active enrolment/class.
*Reuse:* `InvoiceModel::generateForClass/generateForEnrollment`, the class fee fields,
and the `ScheduledOperationService::JOBS` registry pattern (add a job + handler +
`match` case, exactly like `rental_agreement_expiry`).
*Do NOT change:* `nato_orders` schema, `computeStatus`, or the enrol-time generation.

**Rental Weekly/Monthly Billing (#6–8).**
*Exists:* `RentalBillingModel::generateFromSchedules(affiliate, school, periodStart,
periodEnd, hourlyRate)`; agreements define `billing_frequency`.
*Missing:* a cron that calls it each week/month per active agreement.
*Reuse:* `generateFromSchedules`, `RentalAgreementModel::activeFor`.
*Do NOT change:* the generation method, `nato_rental_payments`, the portal/approval flow.

**Late Fees + Grace (#11–12).**
*Exists:* `late_fee` per class; a manual `late_fee` invoice type; `markOverdue`
(status only).
*Missing:* automatic application of a late-fee charge after a grace window.
*Reuse:* `InvoiceModel` (`generateForClass` with `invoice_type='late_fee'`,
`markOverdue`, `refreshStatus`).
*Do NOT change:* existing overdue status semantics or the manual late-fee path.

**Reminders (#13–15).**
*Exists:* `fee_reminders` (outstanding-balance reminder) + `product_return_reminders`,
both via `BulkOperationService`/`Notifier`.
*Missing:* date-targeted **upcoming-due** and distinct **overdue** notices; and the
jobs are not scheduled (`nato_scheduled_jobs` empty).
*Reuse:* the `fee_reminders` handler pattern, `BulkOperationService::payment_reminder`,
`adminIds()/toUsers()` helpers.
*Do NOT change:* the reminder-sending mechanism or `nato_notifications`.

---

## Recommended smallest phases (additive only — no rebuild, no new tables)

All of these are **new cron jobs in the existing `ScheduledOperationService`
registry**, each reusing an existing generation/reminder method. No schema change is
required (the class/agreement fee fields and `nato_orders` already exist).

**Phase 1 — Recurring tuition generation** *(the core gap).*
Add a `tuition_billing` job: for each active class due this period (by
`fee_due_day`/`billing_frequency`), generate the period's invoices via
`InvoiceModel::generateForClass`, skipping any already billed for the period.
Reuses `InvoiceModel` + class fee fields. Weekly and monthly are the same job with a
frequency parameter.

**Phase 2 — Scheduled rental billing.**
Add a `rental_billing` job that loops active agreements and calls
`RentalBillingModel::generateFromSchedules` for the elapsed week/month. Pure wrapper
over the existing method.

**Phase 3 — Overdue + late-fee automation.**
Add an `overdue_sweep` job that runs `InvoiceModel::markOverdue` platform-wide
(replacing the lazy on-view call) and — after a configurable **grace** window —
optionally raises a `late_fee` invoice using the class's `late_fee`. Grace can be a
job option (no schema change) or, if persistence is wanted later, a single tenant
setting.

**Phase 4 — Targeted reminders.**
Split reminders into `upcoming_due` (invoices due within N days) and `overdue_notice`
(past due), reusing the `fee_reminders` query shape and `BulkOperationService`.

**Phase 0 (operational, not code) — activate the scheduler.**
Populate `nato_scheduled_jobs` per tenant via the existing **admin/scheduled-ops** UI
(or seed defaults) so `fee_reminders`, `product_return_reminders` and the new jobs
actually fire. Also confirm `affiliate-billing:generate` and `ops:run` are in the
host crontab. This is the highest-leverage step and requires **zero code**.

### What must NOT be changed
`nato_orders` / `nato_payments` schemas and statuses; `InvoiceModel` /
`RentalBillingModel` / `AffiliateBillingInvoiceModel` generation logic; the
payment-approval and gateway flow; tenant isolation; the affiliate `affiliate-billing:generate`
cron; the reporting surfaces. Every recommended phase is an **additive job** on top
of these.

**Bottom line:** Billing is substantially implemented. The only true gaps are
scheduled **recurring generation** (tuition, rental) and **overdue/late-fee/grace +
date-targeted reminders** — all achievable as small additive cron jobs reusing
existing models, plus activating the already-built scheduler. No rebuild, no new
tables.
