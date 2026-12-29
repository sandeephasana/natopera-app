# Deployment Guide — Email OTP for Public School Registration

Adds a one-time email code (6 digits, 5 minutes, 5 attempts) that an applicant must enter before
`/register-school` will accept a registration request, plus the review-alert email to
**support@natopera.com**. Everything else in the v1.1 onboarding pipeline is unchanged
(request → Super Admin approve → provision → activation link → sign in).

> Read `DEPLOYMENT-v1.1.md` §2 first. The same rule applies: **do not run `spark migrate`** on this database.

## 1. What changes

| Area | Change |
|------|--------|
| Public form `/register-school` | Send OTP → 6-digit boxes → Verify OTP → "✓ Email verified". Submit stays disabled **and** is refused server-side until the address is proven. Also fixes a broken `<form>` tag that made the page unsubmittable (CSRF field was emitted inside the `action` attribute). |
| New endpoints | `POST /register-school/otp/send`, `POST /register-school/otp/verify` (JSON, CSRF-protected, behind the same `REG_PUBLIC_ENABLED` switch). |
| Database | **One new table**: `nato_registration_email_otps`. No existing table is altered. |
| Notification | New listener on the existing `registration.submitted` event emails the review inbox. |
| Activation page `/activate/{token}` | Same broken-`<form>`-tag defect fixed (the applicant could not set a password otherwise). |

The school is **not** created and **not** active at registration. It becomes a school only when a Super Admin approves *and*
provisions the request, and the admin can sign in only after using the emailed activation link.

## 2. Files — upload ALL of these (no git: new files are easy to miss)

**New (6):**
```
app/Database/Migrations/2026-09-24-100001_CreateNatoRegistrationEmailOtps.php
app/Models/RegistrationEmailOtpModel.php
app/Services/RegistrationOtpService.php
app/Services/RegistrationNotificationService.php
database_migration/71_registration_email_otps.sql   (the table + migration row — see §3)
DEPLOYMENT-EMAIL-OTP.md                     (this file; optional on the server)
```

**Modified (9 files + changelog):**
```
app/Config/Events.php                       + registration.submitted listener
app/Config/Registration.php                 + OTP settings, reviewNotifyEmail
app/Config/Routes.php                       + 2 POST routes
app/Controllers/SchoolRegistration.php      + sendOtp/verifyOtp, OTP gate in submit()
app/Models/SecurityEventModel.php           + 4 OTP event types (VARCHAR column — no DDL)
app/Services/DuplicateDetectionService.php  + emailInUse()
app/Services/RegistrationService.php        + records email_verified_at
app/Views/auth/school_register.php          OTP UI + form-tag fix
app/Views/auth/activate.php                 form-tag fix
CHANGELOG.md                                (documentation)
```

## 3. Database — apply the controlled way

```bash
# 1. Back up first — always
mysqldump -u <user> -p --single-transaction natopera > pre-email-otp-$(date +%F).sql

# 2. Dry-run on a throwaway database (the table part only — must succeed)
mysql -u <user> -p -e "CREATE DATABASE otp_dryrun CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
sed '/^INSERT INTO migrations/,$d' database_migration/71_registration_email_otps.sql | mysql -u <user> -p otp_dryrun
mysql -u <user> -p otp_dryrun -e "SELECT table_collation FROM information_schema.tables WHERE table_name='nato_registration_email_otps'"   # expect utf8mb4_unicode_ci
mysql -u <user> -p -e "DROP DATABASE otp_dryrun"

# 3. Apply to production — creates the table AND records the migration row
#    (so a future `spark migrate` skips it)
mysql -u <user> -p natopera < database_migration/71_registration_email_otps.sql
```

`database_migration/71_registration_email_otps.sql` is purely additive (one new, empty table, no FKs; collation pinned to match `nato_users` / `nato_tenants`). Its table definition:
```sql
CREATE TABLE `nato_registration_email_otps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attempt_hash` char(64) NOT NULL,
  `email_normalized` varchar(190) NOT NULL,
  `otp_hash` char(64) DEFAULT NULL,
  `otp_salt` char(32) DEFAULT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `sent_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `consumed_at` datetime DEFAULT NULL,
  `invalidated_at` datetime DEFAULT NULL,
  `invalidated_reason` varchar(20) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attempt_hash_id` (`attempt_hash`,`id`),
  KEY `email_normalized_created_at` (`email_normalized`,`created_at`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 4. Configuration (`.env`)

```ini
# REQUIRED — the go-live switch (default is OFF: /register-school and the OTP endpoints return 404)
REG_PUBLIC_ENABLED=true              # leave false until §7 passes

# RECOMMENDED — the activation email ends "Need help? Contact <this address>". When unset it falls back to the
# mail SENDER address (BREVO_SENDER_EMAIL), which is usually a no-reply — applicants would be told to contact it.
REG_SUPPORT_EMAIL=support@natopera.com

# OPTIONAL — defaults are already correct
# REG_REVIEW_NOTIFY_EMAIL=support@natopera.com   # who receives "New school registration requires review"

# Tuning — defaults match the spec; values are clamped so they cannot be weakened:
# REG_OTP_TTL_SECONDS=300            (60–900)
# REG_OTP_MAX_ATTEMPTS=5             (3–10)
# REG_OTP_RESEND_COOLDOWN=60         (min 30)
# REG_OTP_SEND_IP_PER_HOUR=10
# REG_OTP_SEND_EMAIL_PER_HOUR=5
# REG_OTP_VERIFY_IP_PER_HOUR=30
# REG_OTP_VERIFIED_TTL_MIN=30        (how long a proven address may be used to submit)
```
Nothing in the email-provider (Brevo) configuration changes. OTP, review-alert and activation emails all go through the existing `EmailService`.
Pre-flight (all must already be true on the live server): `app.baseURL` is the public HTTPS URL (email links are built from it);
the v1.1 tables exist (`nato_school_registration_requests`, `nato_security_events`, `nato_school_admin_invitations`);
plan id 1 exists in `nato_plans` (`REG_PROVISION_PLAN_ID` default; provisioning refuses to run if it is missing).
If the provider is not configured/failing, Send OTP returns a friendly "could not send" error (it never shows the code on screen).

## 5. Deploy sequence
1. Back up DB + `public/uploads` (§3, step 1).
2. Upload the files in §2 (all of them).
3. Dry-run, then apply the table (§3, steps 2–3).
4. Clear the CI4 cache if you cache config: `writable/cache/` (config files changed).
5. Leave `REG_PUBLIC_ENABLED=false`, run the verification in §7 by temporarily enabling it, then leave it as decided.

## 6. Rollback
```sql
DROP TABLE nato_registration_email_otps;
DELETE FROM migrations WHERE version = '2026-09-24-100001';
```
Then restore the modified files from the pre-deploy backup, or set `REG_PUBLIC_ENABLED=false` (the page and OTP endpoints 404;
nothing else is affected). Requests already submitted stay in the review queue.

## 7. Post-deploy verification (with REAL email — the automated tests capture email instead of sending it)
1. Open `/register-school`; the submit button is disabled.
2. Enter a real mailbox you control → **Send OTP**. The message arrives with subject
   `NATOPERA School Registration - Email Verification OTP`, NATOPERA branding, a 6-digit code, "valid for 5 minutes" and the security notice.
3. Wrong code → "incorrect, N attempts remaining"; correct code → "✓ Email verified" and the submit button enables.
4. Submit the rest of the form → confirmation page. **support@natopera.com receives** "New school registration requires review — …" with a link to the review page.
5. Super Admin → *Registration Requests*: the request shows **Pending Review** with a **Verified** badge → Approve → Provision School → the applicant receives the activation email → set password at `/activate/…` → sign in at `/school/login`.
6. Remove the test school afterwards (see `DEPLOYMENT-v1.1.md` §8) and its `nato_school_registration_requests` row.

## 8. Known limits
- Real Brevo delivery is not exercised by the automated suite (email is captured by a stub so no real mail is ever sent); §7 is the manual check.
- Rate limits are per IP and per address, so several applicants behind one shared IP share the IP limits (10 sends/hour).
- The same broken `<form>` pattern (CSRF field inside the `action` attribute) exists in other admin views — see the release notes; they were intentionally not changed here.
