# NATOPERA v1.0 — Security Posture & Hardening (E018)

Security review by a Principal Engineer / Security Reviewer, with the fixes
applied during E018. Grounded in the actual codebase.

---

## 1. Posture summary

| Area | Status | Notes |
|------|--------|-------|
| Authentication | ✅ Strong | Per-role login + filters; password hashing `password_hash(PASSWORD_DEFAULT)`; active-status re-checked every request; forced first-login password change |
| Authorization / RBAC | ✅ Strong | Per-role before-filters (`adminAuth`, `studentAuth`, …); permission gates on sensitive actions |
| Tenant isolation | ✅ Strong | Gate-then-trust: `getDetail($id, $tenantId)` → 404 on cross-tenant; verified on reads **and** writes (E016) |
| SQL injection | ✅ Safe | CI4 query builder + bound `?` params throughout; no user input interpolated into SQL; int type-hints |
| XSS | ✅ Fixed | Views use `esc()` (2000+ sites); one stored-XSS vector in the message menu **fixed** (below) |
| File download authz | ✅ Strong | Every download endpoint scoped by tenant/ownership before serving |
| File upload execution | ✅ Hardened | Added `public/uploads/.htaccess` disabling script execution tree-wide (below) |
| Password reset | ✅ Hardened | 256-bit token, 1-h expiry, email-enumeration-safe; token now **hashed at rest** (below) |
| Remember-me tokens | ✅ Strong | Selector/validator, validator SHA-256 hashed, `hash_equals` constant-time, 30-day expiry |
| Rate limiting | ✅ Present | Login throttled 5/min per IP |
| Sensitive-value logging | ✅ Fixed | Reset token no longer logged in production (below) |
| API surface | ✅ None | No REST API exposed — smaller attack surface |
| CSRF | ⚠️ Disabled | Intentional v1.0 decision — see §4 |
| Transport | ⚠️ Config | HTTPS/secure-cookies enforced via config at deploy — see ENVIRONMENT.md §2 |

## 2. Findings fixed in E018

### F1 — Stored XSS in the messaging inbox *(Medium)* — FIXED
`app/Views/communication/inbox.php` inlined message bodies into `onclick`
handlers via `addslashes()`. In an HTML attribute, `addslashes` leaves a raw
`"` (it produces `\"`, and the `"` still closes the attribute), allowing a
sender to inject event handlers that fire when a recipient opens their inbox.
Shared view → all four portals were affected.
**Fix:** replaced `addslashes(...)` with `esc(..., 'js')` (Laminas escapeJs
hex-encodes `"`, `'`, `<`, `>` → safe in both JS-string and HTML-attribute
context). 3 lines; no behaviour change. Verified the visible body was already
escaped (`nl2br(esc(...))`).

### F2 — Password-reset token stored in plaintext at rest *(Medium)* — FIXED
`nato_auth_tokens.token` held the raw reset token, so a leaked DB row/backup
could be replayed within the 1-hour window. Remember-me tokens were already
hashed; reset tokens were not.
**Fix:** `NatoUserModel::createPasswordReset()` now stores `hash('sha256',
$token)`; `getValidResetToken()` looks up by the hash. Verified end-to-end:
stored value = `sha256(plaintext)`, lookup by plaintext still succeeds.

### F3 — Reset token written to logs *(Low; prod-suppressed)* — FIXED
`Auth::forgotPasswordProcess()` logged the full reset URL at `info`. Production
already suppresses `info` (log threshold 4), but the line was fragile.
**Fix:** guarded to non-production and downgraded to `debug`; the token never
reaches production logs regardless of threshold.

### F4 — Uploads tree web-executable *(Medium, defense-in-depth)* — FIXED
Uploads land under `public/uploads/` (web root) and the product digital-file
handler (`Products::storeUpload`) applies no extension allow-list. An
authenticated admin could upload `evil.php` and hit it directly → RCE on
Apache+mod_php.
**Fix:** added `public/uploads/.htaccess` that disables the PHP engine, strips
script handlers, denies direct `.php/.cgi/.pl/...` requests, and turns off
indexes — protecting **every** upload type (products, proofs, photos, logos)
at the storage layer, independent of per-handler validation.
> **Nginx note:** `.htaccess` is Apache-only. On Nginx, add to the server
> block: `location ^~ /uploads/ { location ~ \.php$ { return 403; } }` (or
> serve uploads from a `location` without the PHP `fastcgi_pass`).

## 3. Confirmed-strong areas (no change needed)

- **Tenant isolation** — `getDetail($id, $tenantId)` pattern throughout; E016 confirmed cross-tenant access returns 404, and a tenant-scoped write (saved view) was invisible to another tenant.
- **Downloads** — `products/file` (tenant + rental window), `student/store/file` (ownership + payment + rental), `payment-approvals/proof` (tenant-scoped), `student photo` (image MIME allow-list). All gated.
- **SQLi** — 199 raw queries all use bound parameters; the one interpolated query (`SET time_zone`) uses a server-derived value, not user input.

## 4. Accepted risk — CSRF (confirm before go-live)

The cookie-based CSRF filter is **globally disabled** (`app/Config/Filters.php`,
`'csrf'` commented out). Forms and AJAX were built without CSRF tokens. This is
a conscious v1.0 decision. Enabling CSRF is a **code change beyond hardening**
(every form + AJAX call needs a token) and must be scheduled with the dev team.
Tracked in [TECH-DEBT.md](TECH-DEBT.md). Interim mitigations: `SameSite=Lax`
cookies (already set) reduce cross-site POST risk.

## 5. Operational security recommendations (no code change)

- Enforce HTTPS + secure cookies at deploy (ENVIRONMENT.md §2).
- Dedicated least-privilege DB user (not root).
- Rotate `.env` secrets; store `.env` backups encrypted (BACKUP-RECOVERY.md).
- Monitor `writable/logs/` for `login_failed` spikes (audit events already recorded).
