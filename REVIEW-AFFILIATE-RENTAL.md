# NATOPERA — Affiliate & Rental Affiliate Module Review
**V1.5.001 · Gap analysis (read-only — no code changed)**

---

## The one architectural fact that frames everything

`AdminAuth` (the filter on the entire `/admin` panel) admits **`affiliate_admin`**.
There is **no separate rental role** — a Rental Affiliate is an `affiliate_admin`
whose tenant has `is_rental = 1`. So:

> **The Affiliate portal is the School admin panel with role + tenant filtering —
> not a separate application.** (Confirmed by the nav comment at
> `saasnav_helper.php:264` and by `AdminAuth.php` admitting `affiliate_admin`.)

Everything below follows from that. Affiliates are **complete by reuse**; Rental
Affiliates have a **dedicated feature set** that is largely built, with a few
genuine gaps around presentation (dashboard + menu), not plumbing.

## What already exists (inventory)

| Layer | Affiliate | Rental Affiliate |
|---|---|---|
| **Login** | `Auth::portalLogin/affiliate` + `AffiliateAuth` | `Auth::portalLogin/rental-affiliate` + `RentalAuth` |
| **Controllers** | `Affiliates`, `AffiliateBilling`, `AffiliateReports`, `SuperAffiliates` + the whole `/admin` panel | `RentalAffiliates`, `RentalAgreements`, `RentalSchedules`, `RentalBilling`, `ScheduleChanges`, `AdditionalHours`, `SuperAffiliates::rental*`, `Calendar` |
| **Models** | reuses school models | `RentalAgreementModel`, `RentalScheduleModel`, `RentalBillingModel` (→ `nato_rental_payments`), `RentalSessionOverrideModel`, `AffiliateBilling*Model` |
| **Tables** | reuses tenant tables (+`nato_affiliate_billing_*`) | `nato_rental_agreements`, `nato_rental_schedules`, `nato_rental_timings`, `nato_rental_payments`, `nato_rental_payment_submissions/_proofs`, `nato_rental_session_overrides` |
| **Views** | `affiliates/`, `affiliate_billing/` (+ reused school views) | `rental_affiliates/`, `rental_agreements/`, `rental_schedules/`, `rental_billing/` (index, view, portal, portal_invoice, reports, export_pdf) |
| **Nav** | dedicated `affiliate_admin` branch (`saasnav_helper.php:263`) | same branch (only the dashboard route differs by `is_rental`) |

**Data reality (live):** 4 affiliates, 4 rental affiliates. Every rental affiliate
has **0 students and 0 classes**; their activity is agreements (4), schedules (15)
and rental payments (40). This confirms rental affiliates do **not** run
students/classes — their model is studio rental.

---

## Affiliate (is_rental = 0) — feature matrix

| Feature | Status | Notes |
|---|---|---|
| Login | ✅ Complete | branded portal + `AffiliateAuth` (blocks rental) |
| Dashboard | ✅ Complete | `schoolDashboard` — relevant (they have students/classes) |
| Students / Teachers / Classes / Semesters | ✅ Complete | reuse `/admin/*`, tenant-isolated |
| Attendance | ✅ Complete | reuse `admin/school-attendance` |
| Payments / Invoices | ✅ Complete | reuse student billing (`nato_orders`/`nato_payments`) |
| Notifications | ✅ Complete | reuse general `nato_notifications` |
| Reports | ✅ Complete | `reports-advanced` (self) + `AffiliateReports` (school's view of the affiliate) |
| Profile / Settings | ✅ Complete | `admin/school-settings` |
| Permissions | ✅ Complete | `AffiliateAuth` + `AdminAuth` + per-controller tenant scoping |
| Documents | 🟡 Partial | no affiliate-specific documents; general uploads only (rarely needed) |
| **Management (school side)** | ✅ Complete | `Affiliates` CRUD, `AffiliateBilling` (invoice the affiliate), `SuperAffiliates` (platform oversight) |

**Verdict: Affiliate ≈ Complete.** Nothing to build. The reuse model is correct and
should **not** be changed.

## Rental Affiliate (is_rental = 1) — feature matrix

| Feature | Status | Notes |
|---|---|---|
| Login | ✅ Complete | branded portal + `RentalAuth` |
| Rental Agreements | ✅ Complete | `RentalAgreements` + lifecycle (active/suspended/terminated/expired; date-aware since V1.4.002); school-created |
| Rental Schedules / Availability | ✅ Complete | `RentalSchedules` + `nato_rental_timings` + `nato_rental_session_overrides` |
| Schedule Changes / Additional Hours | ✅ Complete | dedicated controllers |
| Rental Billing / Invoices / Payments | ✅ Complete | `RentalBilling` + portal + payment submissions + proofs + reports + PDF; tenant-isolated by school_id/affiliate_id |
| Rental Calendar | ✅ Complete | `Calendar` rental modes (anonymised cross-tenant slots) |
| Reports | ✅ Complete | `rental-billing/reports` + `export` |
| Profile / Settings | ✅ Complete | `admin/school-settings` |
| Permissions | ✅ Complete | `RentalAuth` + per-controller role checks + isolation |
| **Dashboard** | 🟡 **Partial** | falls through to `schoolDashboard` → student/class/revenue widgets that are **empty/irrelevant** for a rental tenant. No rental-specific view. |
| **Navigation** | 🟡 **Partial** | the `affiliate_admin` nav shows the full school menu (Students, Teachers, Classes, Semesters, Promotion, Attendance) to rental affiliates too — irrelevant to their model. Only the dashboard route is gated by `is_rental`. |
| Documents | 🟡 Partial | agreement **templates** exist on the tenant, but there is no per-agreement printable/signed **document** (unlike rental *billing*, which has `export_pdf`) |
| Notifications | 🟡 Partial | billing has some; **agreement-expiry** notifications rely on the `markExpired` cron with no user-facing alert |
| Students / Teachers / Classes / Attendance | ❌ N/A by model | 0 records across all rental affiliates; exposed in the menu but not part of the rental business |

**Verdict: Rental Affiliate ≈ Complete plumbing, incomplete presentation.** The
billing/scheduling/agreement engines are all built and in use; the gaps are the
**dashboard** and **menu** not being tailored to the rental model, plus two minor
items (agreement document, expiry notification).

## VERIFY checklist (both types)

| | Affiliate | Rental Affiliate |
|---|---|---|
| Login | ✅ | ✅ |
| Dashboard | ✅ | 🟡 (generic) |
| Students | ✅ | ❌ N/A (0 data) |
| Teachers | ✅ | ❌ N/A |
| Classes | ✅ | ❌ N/A |
| Semesters | ✅ | ❌ N/A |
| Attendance | ✅ | ❌ N/A |
| Payments | ✅ | ✅ (rental billing) |
| Invoices | ✅ | ✅ (rental billing) |
| Notifications | ✅ | 🟡 |
| Reports | ✅ | ✅ |
| Documents | 🟡 | 🟡 |
| Profile | ✅ | ✅ |
| Settings | ✅ | ✅ |
| Permissions | ✅ | ✅ |

## Confirmed defects / debt (small)

1. **Phantom role** — `Dashboard::index` (line 26) branches on
   `'rental_affiliate_admin'`, a role that does not exist (`nato_users` has only
   `affiliate_admin`). Dead condition; harmless but misleading.
2. **Nav not `is_rental`-aware** beyond the dashboard route — rental affiliates see
   school-only menus.
3. **`nato_affiliate_billing_*`** and rental **payment submissions** tables are built
   but show **0 rows** — features shipped, not yet exercised (not a defect, worth a
   smoke test before relying on them).

---

## Recommended smallest set of phases

Ordered by value; each **reuses** existing models/controllers and touches the
fewest files.

**Phase A — Rental Affiliate dashboard (highest value).**
Add a rental-specific branch to `Dashboard::index` (or a `rentalDashboard()` method)
rendering a new `admin/rental_dashboard` view from data the models already expose:
active agreement + days-to-expiry (`RentalAgreementModel`), upcoming/this-week
sessions + weekly studio hours (`RentalScheduleModel`), outstanding rental invoices +
recent payments (`RentalBillingModel`). **Reuse** those three models; **don't** touch
`schoolDashboard`. Remove the phantom `rental_affiliate_admin` check while there.

**Phase B — Rental Affiliate navigation gating.**
In the `affiliate_admin` branch of `saasnav_helper.php`, wrap the school-only
sections (People/Academic/Attendance/Promotion) in `if (! $isRental)` and surface a
rental-focused set (Rental Schedules, Availability, Schedule Changes, Additional
Hours, Rental Agreements *(view)*, Rental Billing/Portal, Calendar) for
`$isRental`. Pure nav config — **no new controllers**. (Optional hardening: add a
lightweight route guard so rental affiliates can't deep-link to `/admin/students`
etc.; low priority since there's simply no data.)

**Phase C — Rental agreement document + expiry notification (minor).**
Reuse the `rental_billing/export_pdf` pattern to render a printable agreement from
`nato_rental_agreements` + the tenant's `rental_agreement_template`. Wire an
agreement-expiry notification into the existing `markExpired`/`ops:run` cron using
`NotificationModel` (notify school admin + the rental affiliate). Small, additive.

**Phase D — Verification pass (no build).**
Smoke-test the already-built-but-unused paths end-to-end on staging: affiliate
billing invoice → payment approval, and rental payment **submission → approve/reject**
(both tables currently empty). Confirms the shipped features work before go-live.

### Do NOT change
- The **affiliate = school-panel-reuse** architecture (correct and complete).
- The rental **billing / schedules / agreements** engines (built and in use).
- `AdminAuth` admitting `affiliate_admin`; per-controller tenant isolation.
- Any table — no new tables are required for Phases A–D.

**Bottom line:** Both modules are far more complete than "to build." Affiliate is
done. Rental Affiliate needs a tailored **dashboard** and **menu** (Phases A–B) to
feel like a first-class module, plus two minor additive touches (Phase C) and a
verification pass (Phase D). No rebuilds, no duplicate modules, no new tables.
