# NATOPERA — Enterprise Security & Production Readiness Audit
**V1.9.001**

> Audit-first. Verify, then fix only genuine issues. One real vulnerability was
> found and fixed (session fixation); everything else was verified already-secure or
> is a documented, non-blocking operational item. No redesign, no speculative change.

---

## Security Issues Found

| # | Issue | Severity | Status |
|---|---|---|---|
| 1 | **Session fixation** — no session-ID regeneration on login | Medium | ✅ **Fixed** |

That is the only genuine code-security defect the audit surfaced. Full detail below.

## Verified secure — no action needed (evidence)

**Phase 1 — Authentication.**
- Passwords: `password_hash(…, PASSWORD_DEFAULT)` + `password_verify` for **all**
  account types — staff (`NatoUserModel`), parents (`ParentModel`), students
  (`StudentAccountModel`). No md5/sha1 password hashing (md5 appears only as a
  rate-limit bucket key).
- Login throttling: 5 attempts / IP / minute (`throttler`); public registration
  10 / IP / minute.
- Remember-me: split **selector:validator** token; the validator is stored **hashed
  (sha256) at rest**, 30-day expiry — a leaked DB row can't be replayed.
- Password reset: tokens stored **sha256-hashed** in `nato_auth_tokens`, 1-hour
  expiry, single-use (deleted after use); dev-only URL logging.

**Phase 2 — Authorization.** Per-portal filters (`AdminAuth`, `AffiliateAuth`,
`RentalAuth`, `ParentAuth`, `StudentAuth`, `TeacherAuth`) gate every route group;
controllers re-check roles. Tenant isolation was swept across 81 id-methods in a
prior phase (3 IDOR fixed via `scope_owns()`), and this audit re-verified the
**recent additions**: `RentalAgreements::pdf` enforces per-side ownership
(`rental_affiliate_id`/`school_id` vs session tenant); `Promotions` scopes every
service lookup by `tenant_id`, so a forged cross-tenant `class_id` fails safely;
`Parents\Profile` writes only the session's own `parent_account_id`;
`Parents\Products` reads only via the parent's own children.

**Phase 3 — Input validation.** CSRF enforced globally (`$globals.before` → `csrf`,
`regenerate=false` + the `csrf.js` header shim); query builder / bound params
(no string-concatenated SQL); output escaped with `esc()`; **no mass assignment**
(controllers build explicit arrays; models use `allowedFields`).

**Phase 4 — File security.** `public/uploads/.htaccess` disables PHP/CGI execution
(defense in depth); class-material uploads use an **allow-list that deliberately
refuses `.svg`/`.html`** (stored-XSS vector) and executables; image uploads MIME-check
(`image/jpeg|png|webp|gif`).

**Phase 5 — Payment security.** Manual payments enter `pending_verification` and are
applied **only on approval**; `PaymentApprovals::approve/reject` return "already
processed" when the row isn't in a pending state — preventing double-apply/replay.
PayPal capture → settle is server-verified.

**Phase 6 — Multi-tenant.** `tenant_id` scoping throughout models/controllers; cross-
tenant calendar slots are anonymised (prior phase); exports/reports are tenant-scoped.

**Phase 7 — API.** AJAX endpoints (roster, preview, search, notifications feed) return
small, tenant-scoped JSON behind the same auth filters; no sensitive-data over-exposure
found; login/registration are rate-limited.

**Phase 8 — Cron & scheduler.** `ops:run` and every job command extend
`BaseCommand` (**CLI-only** — not web-reachable). Jobs are short and dispatched one at
a time from `nato_scheduled_jobs`; each run is recorded/audited in `nato_job_runs`.

**Phase 9 — Production config.** `forcehttps` (before) + `secureheaders` (after) are
**global**; CI4 SecureHeaders sets `X-Frame-Options: SAMEORIGIN`,
`X-Content-Type-Options: nosniff`, `X-Download-Options`, `Referrer-Policy`,
`X-Permitted-Cross-Domain-Policies`. Cookies: `httponly=true`, `samesite=Lax`,
`secure` env-driven. `.env.production.example` sets `CI_ENVIRONMENT=production`
(errors hidden, no debug toolbar). Sessions: `regenerateDestroy=true`.

## The fix — session fixation (Phase 1)

*Verified:* none of the three login session setters (`setNatoSession`,
`setParentSession`, `setStudentSession`) regenerated the session ID. CI4 does **not**
auto-regenerate on login, so the pre-authentication session ID persisted after login —
an OWASP session-fixation risk.

*Fix:* added `session()->regenerate(true)` at the moment of authentication in all three
setters. `regenerateDestroy=true` (already configured) destroys the old session file.
Backward-compatible: session data is preserved onto the new ID, remember-me (separate
cookie) is unaffected, and post-login flash messages still work.

*Files modified:* `app/Controllers/Auth.php` (3 lines added). Lint-clean; the 3
`regenerate(true)` calls verified in place.

## Issues Deferred (documented, non-blocking)

1. **Admin/staff password-reset email is a `// TODO`.** The token is generated,
   hashed and (dev-only) logged, but no email is sent in production — so staff
   "forgot password" is non-functional live. **Not a vulnerability** (the token is
   secure); a functionality gap. *Fix path (additive):* wire `EmailService` exactly
   as the existing welcome emails do (`Auth.php:369/625`) + a reset template; requires
   `BREVO_API_KEY`. Deferred to a functionality phase.
2. **No Content-Security-Policy header.** CI4 SecureHeaders omits CSP by default;
   adding one to an app with inline scripts/styles would break the UI — an unsafe
   change to make blindly. Recommended as a deliberate, tested enhancement.
3. **Operational go-live steps** (from prior deploy audits, unchanged): rotate the
   Brevo key + the once-committed DB password; set the production `.env`
   (`cookie.secure=true`, `forceGlobalSecureRequests=true`, HTTPS); import the DB dump.

## Backward Compatibility
The only code change is additive session-ID regeneration on login — no route,
controller, model, API, schema or workflow changed. Password verification, remember-me,
CSRF, and all portals behave exactly as before.

## Production Readiness Score

**Code security: 9/10.** Comprehensive controls (CSRF, headers, tenant isolation,
hashed secrets, upload hardening, throttling, guarded approvals); the one real gap
(session fixation) is now closed. The −1 is the CSP omission + the reset-email TODO —
both non-blocking.

**Operational readiness: gated on the standard go-live checklist** (prod `.env`,
secret rotation, HTTPS on the host) — verifiable only on the deployment server, not
from here.

## Deployment Recommendations
1. Ship the session-fixation fix (done).
2. On the host: set the production `.env` (`CI_ENVIRONMENT=production`,
   `cookie.secure=true`, `forceGlobalSecureRequests=true`), rotate the Brevo key and
   the once-committed DB password, serve over HTTPS.
3. Wire the staff password-reset email before relying on self-service reset.
4. Optionally add a tested Content-Security-Policy once inline scripts are inventoried.
5. Keep `nato_auth_tokens` cleanup and log rotation on cron.

**Bottom line:** NATOPERA's security architecture is strong and enterprise-grade. This
audit found and fixed the single genuine vulnerability (session fixation) and confirmed
the rest is already secure — leaving only the standard operational go-live steps.
