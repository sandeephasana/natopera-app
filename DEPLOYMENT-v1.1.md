# Deployment Guide — v1.1 School Onboarding

Incremental deployment on top of a running v1.0 install. Complements
[DEPLOYMENT.md](DEPLOYMENT.md) (base install) — **read that first** if this is a
fresh server.

**Deployment posture:** the feature ships **disabled**. Code and schema can be
deployed safely at any time; the public funnel only opens when you set one flag.

---

## 1. What changes

| Layer | Change |
|-------|--------|
| Schema | **3 new tables**, additive only. No existing table is altered. |
| Code | 20 new files; 9 existing files touched **additively** (routes, filters, config, events, 1 dashboard view +5 lines, 1 view/controller extended) |
| Config | ~20 new `.env` keys, **all optional with safe defaults** |
| Cron | none added |
| Dependencies | none added |

## 2. ⚠️ Migrations — read this

`spark migrate` is **unsafe on this database** (TECH-DEBT **D1**: 23 migration
files, only 1 recorded as run; the live schema came from a SQL dump). Running it
would attempt 20+ "pending" migrations that re-create existing tables and ALTER
live ones.

**Use the controlled method** (the same one used for v1.1's own tables):

```bash
# 1. Back up first — always
mysqldump -u <user> -p --single-transaction natopera > pre-v1.1-$(date +%F).sql

# 2. Dry-run the DDL on a throwaway database
mysql -u <user> -p -e "CREATE DATABASE natopera_dry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u <user> -p natopera_dry < deploy/v1.1-schema.sql     # see §3
mysql -u <user> -p -e "DROP DATABASE natopera_dry;"

# 3. Apply to production
mysql -u <user> -p natopera < deploy/v1.1-schema.sql

# 4. Record the migrations so a future `spark migrate` skips them
mysql -u <user> -p natopera -e "
INSERT INTO migrations (version, class, \`group\`, namespace, time, batch) VALUES
('2026-07-18-090001','App\\\\Database\\\\Migrations\\\\CreateNatoSchoolRegistrationRequests','default','App',UNIX_TIMESTAMP(),2),
('2026-07-18-090002','App\\\\Database\\\\Migrations\\\\CreateNatoSecurityEvents','default','App',UNIX_TIMESTAMP(),2),
('2026-07-18-120001','App\\\\Database\\\\Migrations\\\\CreateNatoSchoolAdminInvitations','default','App',UNIX_TIMESTAMP(),3);"
```

> **Collation matters.** Create the tables with `COLLATE=utf8mb4_unicode_ci`.
> This database has mixed collations; the new tables JOIN against `nato_users`
> and `nato_tenants` (both `unicode_ci`). Getting this wrong produces
> "Illegal mix of collations" at runtime.

## 3. Schema to apply

The exact DDL is in the migration files:

- `app/Database/Migrations/2026-07-18-090001_CreateNatoSchoolRegistrationRequests.php`
- `app/Database/Migrations/2026-07-18-090002_CreateNatoSecurityEvents.php`
- `app/Database/Migrations/2026-07-18-120001_CreateNatoSchoolAdminInvitations.php`

Verify after applying:

```sql
SELECT table_name, engine, table_collation
FROM information_schema.tables
WHERE table_schema='natopera'
  AND table_name IN ('nato_school_registration_requests',
                     'nato_security_events',
                     'nato_school_admin_invitations');
-- expect 3 rows, InnoDB, utf8mb4_unicode_ci
```

## 4. Deploy sequence

1. **Backup** database + `public/uploads`.
2. **Deploy code** (files are additive; no existing behaviour changes while the flag is off).
3. **Apply schema** (§2).
4. **Clear caches:** `php spark cache:clear`.
5. **Smoke test with the feature still OFF:**
   - `/register-school` → **404** (correct — flag off)
   - all six portal logins → 200
   - `admin/schools`, `admin/schools/create` → 200 (existing school creation unaffected)
6. **Configure** (§5), then enable when ready.

## 5. Configuration

Minimum to open the funnel:

```ini
REG_PUBLIC_ENABLED = true

# Strongly recommended before going public
REG_CAPTCHA_PROVIDER = turnstile
REG_CAPTCHA_SITE_KEY = 0x...
REG_CAPTCHA_SECRET   = 0x...

# Provisioning target
REG_PROVISION_PLAN_ID    = 1
REG_PROVISION_TRIAL_DAYS = 30      # 0 = plan's trial_days, else no expiry
REG_PROVISION_TIMEZONE   = America/New_York
REG_PROVISION_CURRENCY   = USD
```

**Email is required for the invitation to reach anyone.** Set `BREVO_ENABLED`,
`BREVO_API_KEY` and a verified `BREVO_SENDER_EMAIL`. Without it, provisioning
still succeeds and the invitation is created — the UI reports that the email
could not be sent, and a super admin can resend once email works.

All remaining keys and their defaults are in `.env.production.example`.

## 6. Rollback

**Feature rollback (instant, no data loss):**
```ini
REG_PUBLIC_ENABLED = false
```
`/register-school` returns 404 immediately. Nothing else is affected — no
existing module depends on this feature.

**Code rollback:** redeploy the previous release. The three tables remain but are
inert; no v1.0 code references them.

**Schema rollback (only if truly required):**
```sql
DROP TABLE nato_security_events;              -- FK child first
DROP TABLE nato_school_admin_invitations;
DROP TABLE nato_school_registration_requests;
DELETE FROM migrations WHERE version IN
  ('2026-07-18-090001','2026-07-18-090002','2026-07-18-120001');
```

⚠️ **Schools already provisioned are real tenants and are NOT rolled back** —
they are live customers. Only the onboarding records disappear.

## 7. Post-deploy verification

```
[ ] /register-school renders (flag on) / 404s (flag off)
[ ] Submit a test registration → appears in admin/school-registrations
[ ] Approve → status approved, NO tenant created yet
[ ] Provision → tenant + admin + subscription created, invitation issued
[ ] Activation email received; link sets a password; admin can sign in
[ ] First login redirects to admin/school-setup with a live checklist
[ ] Remove the test school afterwards (see §8)
```

## 8. Removing a test school

```sql
SET @t = <tenant_id>;
DELETE FROM nato_school_admin_invitations WHERE tenant_id=@t;
DELETE FROM nato_subscriptions           WHERE tenant_id=@t;
DELETE FROM nato_users                   WHERE tenant_id=@t;
DELETE FROM nato_tenant_features         WHERE tenant_id=@t;
DELETE FROM nato_tenants                 WHERE id=@t;
```
Run only for a school you created for testing — a real tenant has dependent data
across ~42 tables.
