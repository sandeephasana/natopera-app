# NATOPERA THREE MONTHS FREE — campaign implementation (2026-12-01)

## Business rule
- A school whose registration request is **submitted on or before January 31, 2027**
  (end of day, America/New_York) gets **3 calendar months** of free access.
- Eligibility uses the request row's server-side `created_at` (set by the model in the app
  timezone, America/New_York). Nothing the browser sends is trusted.
- The free period starts when the school is provisioned (existing trial-start policy) and ends
  exactly 3 calendar months later, clamped to month end (Nov 30 → Feb 28/29, Jan 31 → Apr 30).
- After the end date the EXISTING subscription rules apply: reminders at 30/15/7/3/1/0 days
  (`php spark subscriptions:remind`), then the admin area becomes read-only and points to the
  plan picker. No card is on file, so nothing is charged automatically.
- Requests submitted after the deadline follow the normal provisioning rules unchanged.
- Existing schools are never touched; provisioning runs once per request (row lock +
  UNIQUE provisioned_tenant_id), so the entitlement cannot be granted twice.

## Configuration (all optional .env keys — defaults ARE the approved campaign)
| Key | Default | Meaning |
|---|---|---|
| PROMO_ENABLED | true | master switch |
| PROMO_END_DATE | 2027-01-31 | last eligible day, inclusive |
| PROMO_START_DATE | (empty) | optional first eligible day |
| PROMO_MONTHS | 3 | free calendar months |
| PROMO_PLAN_ID | (empty = REG_PROVISION_PLAN_ID) | plan granted during the free period |
| PROMO_TIMEZONE | America/New_York | timezone of the dates |

The website copy reads `natopera/includes/promo.php` — keep its end date and months in sync.

## Files
App (application.natopera.com):
- NEW `app/Config/SignupPromotion.php`
- NEW `app/Services/SignupPromotionService.php`
- NEW `tests/unit/SignupPromotionTest.php`
- `app/Services/SchoolProvisioningService.php` (planFor(), audit `school_promo_access_granted`)
- `app/Controllers/SchoolRegistration.php`
- `app/Views/auth/school_register.php`, `app/Views/auth/school_register_success.php`
- `app/Views/admin/school_registrations/view.php` (eligibility note on Provision School)

Website (natopera.com):
- NEW `includes/promo.php`
- `index.php`, `includes/site-footer.php`, `includes/site-head.php` (asset version),
  `css/site.css`, `js/site.js`, `blogs.php`, `blog-details.php`
- Backups: `natopera/_backup-2026-12-01/`

No database changes. No migrations.

## Tests
`vendor/bin/phpunit tests/unit/SignupPromotionTest.php` — date rules always run; provisioning
scenarios A–D need a throwaway MySQL copy (see the file header). Never run them against live.

## Open business decisions
1. **Which plan the free months are on.** Default = REG_PROVISION_PLAN_ID (plan 1 "Free":
   30 students, reports/parent portal/events OFF). With an end date, a Free-plan school would be
   locked read-only after 3 months until it re-selects a plan. Recommended: set PROMO_PLAN_ID to
   the plan you actually want to give (e.g. 3 = Professional, all features).
2. **$25/month** is shown on the website but no $25 plan exists in nato_plans
   (Basic $29, Professional $79, Enterprise $199). Create the plan or change the website copy.
