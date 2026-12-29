# NATOPERA v1.0 — Production Troubleshooting Runbook

First-response guide for common production symptoms. Pair with
[OPERATIONS.md](OPERATIONS.md) (monitoring) and [SECURITY.md](SECURITY.md).

> **First diagnostic for almost any issue:**
> ```bash
> tail -n 100 writable/logs/log-$(date +%F).log
> grep -E 'CRITICAL|ERROR' writable/logs/log-$(date +%F).log | tail -20
> ```

---

## Symptom → likely cause → action

### White screen / HTTP 500
- **Cause:** uncaught exception; misconfig; permissions.
- **Check:** today's log; web-server error log.
- **Fix:** ensure `writable/` is writable by the web user; confirm `.env`
  (`encryption.key`, DB creds) is valid; `php spark cache:clear`.
- In production the user sees `app/Views/errors/html/production.php`; the real
  detail is in the log (errors are hidden by design).

### "Please login first" loops / immediate logout
- **Cause:** sessions not persisting.
- **Check:** `writable/session/` is writable; `Config/Cookie::$secure=true`
  but site served over HTTP (cookie dropped); system clock skew.
- **Fix:** correct permissions; ensure HTTPS matches the secure-cookie setting.

### Cannot reach a module (404 / redirect to plan-usage)
- **Not a bug in most cases.** Feature/plan gates and role scoping return 404
  or redirect to `admin/plan-usage`. Confirm the tenant's plan includes the
  feature and the user's role is allowed (see the FeatureGate / SubscriptionGate).

### Cross-tenant "not found"
- **By design.** Tenant isolation returns 404 for records outside the session
  tenant. Verify the record's `tenant_id` matches the logged-in tenant.

### Uploads fail
- **Cause:** `public/uploads/` not writable; file exceeds PHP limits.
- **Check:** log for "upload dir not writable"; `post_max_size` /
  `upload_max_filesize` (the app surfaces a size-limit message).
- **Fix:** `chown -R <webuser> public/uploads && chmod -R 775 public/uploads`;
  raise PHP limits if legitimately needed.

### Emails not sending
- **Cause:** `BREVO_ENABLED` off or `BREVO_API_KEY` unset/invalid; sender not
  verified in Brevo. **Note:** password-reset email is a known TODO
  ([TECH-DEBT.md](TECH-DEBT.md) S2) — the reset link is not emailed yet.
- **Check:** `php spark email:test`; Brevo dashboard for failures/bounces.

### Payments not completing
- **Cause:** `PAYMENT_MODE`/`PAYPAL_MODE` not `live`/`production`; missing live
  credentials. Manual payments require a proof upload + admin verification.
- **Check:** `.env` payment vars; `admin/payment-approvals` for pending proofs.

### Scheduled jobs not running
- **Cause:** crontab missing/wrong PHP path.
- **Check:** `writable/logs/cron-*.log`; run the command manually
  (`php spark ops:run`) to see output.

### Slow pages
- **Baseline:** hot pages render in 30–75 ms with the reference dataset.
- **Check:** MySQL slow-query log; `SHOW PROCESSLIST`; disk/CPU. Indexes are
  comprehensive (see review) — investigate data growth or resource limits
  before adding indexes.

---

## Admin diagnostics (in-app)

- **Audit trail:** `admin/audit-logs` — who did what (logins, changes, deletes;
  recorded from 29 controllers). First stop for "who changed this?".
- **System logs:** `admin/support/system-logs` and
  `admin/support/notification-logs`.
- **Support login-as:** `admin/support` (audited) — reproduce a tenant's view.

## Log quality reference

- Location: `writable/logs/log-YYYY-MM-DD.log` (one per day).
- Production threshold = `4` (errors + criticals only); dev = verbose.
- Sensitive values are **not** logged (reset tokens are dev-only/debug — F3).

## Escalation

1. Capture: the log excerpt, the URL, the tenant/user, and steps to reproduce.
2. Check [TECH-DEBT.md](TECH-DEBT.md) for known limitations (CSRF, reset email).
3. If data integrity is suspected, take a DB backup **before** any change
   (BACKUP-RECOVERY.md §1) and involve engineering.
