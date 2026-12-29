# NATOPERA v1.0 — Environment Configuration Reference

Every configuration value, where it lives, and its production setting.
Companion to [`.env.production.example`](.env.production.example).

> **Golden rule:** all secrets live in `.env` (never committed). Config
> classes under `app/Config/` hold non-secret defaults and read secrets
> via `env()`.

---

## 1. Environment variables (`.env`)

| Variable | Class | Prod value | Type |
|----------|-------|-----------|------|
| `CI_ENVIRONMENT` | — | `production` | Required |
| `app.baseURL` | App | `https://YOUR-DOMAIN/` | Required |
| `app.allowedHostnames` | App | your domain(s) | Optional |
| `encryption.key` | Encryption | `php spark key:generate` | Required · **Secret** |
| `database.default.hostname` | Database | `127.0.0.1` | Required |
| `database.default.database` | Database | `natopera` | Required |
| `database.default.username` | Database | dedicated user (not root) | Required |
| `database.default.password` | Database | — | Required · **Secret** |
| `database.default.DBDriver` | Database | `MySQLi` | Required |
| `BREVO_ENABLED` | EmailService | `true` to send mail | Optional |
| `BREVO_API_KEY` | EmailService | — | Required-if-enabled · **Secret** |
| `BREVO_SENDER_EMAIL` / `BREVO_SENDER_NAME` | EmailService | verified sender | Required-if-enabled |
| `PAYMENT_MODE` | Payment services | `live` | Required |
| `PAYPAL_MODE` | Payment services | `production` | Required |
| `PAYPAL_CLIENT_ID` / `PAYPAL_SECRET` | Payment services | — | Required-for-live · **Secret** |
| `PAYMENT_PROOF_MAX_MB` | Payment upload | `10` | Optional |
| `NOTIFY_CHANNELS` | Notifications | in-app default | Optional |

## 2. Config-class settings that MUST change for production

These are **code defaults** shipped for local dev. Set them for production
(edit the class, or override via `.env` where supported). All were verified
against the v1.0 codebase.

| File | Setting | Dev default | Production |
|------|---------|-------------|-----------|
| `app/Config/App.php` | `$forceGlobalSecureRequests` | `false` | **`true`** (redirect all HTTP→HTTPS) |
| `app/Config/Cookie.php` | `$secure` | `false` | **`true`** (cookies only over HTTPS) |
| `app/Config/Cookie.php` | `$httponly` | `true` | keep `true` |
| `app/Config/Cookie.php` | `$samesite` | `Lax` | keep `Lax` |
| `app/Config/Session.php` | `$driver` | `FileHandler` | `FileHandler` ok single-server; use `RedisHandler`/`DatabaseHandler` if multi-node |
| `app/Config/Session.php` | `$savePath` | `writable/session` | keep (ensure writable + not web-served) |
| `app/Config/Logger.php` | `$threshold` | auto → `4` in production | no change (auto-switches on `CI_ENVIRONMENT`) |
| `app/Config/Security.php` | `$redirect` | auto → `true` in production | no change (auto) |

> **HTTPS enforcement** is already wired: `forcehttps` is a required
> before-filter in `app/Config/Filters.php`. Setting
> `$forceGlobalSecureRequests = true` activates the redirect.

## 3. CSRF note (confirm before go-live)

`app/Config/Security.php` uses **cookie-based** CSRF (`$csrfProtection =
'cookie'`), but the global `csrf` filter is **commented out** in
`app/Config/Filters.php` (line ~89). This is an intentional v1.0 decision
(forms/AJAX were built without CSRF tokens). If your threat model requires
CSRF protection, enabling it is a **code change beyond deployment** and must
go through the dev team — it is out of scope for this deployment package.
Documented here so it is a conscious choice, not an oversight.

## 4. Runtime PHP settings (production)

The bundled cPanel `.htaccess` already sets `display_errors Off` and
generous limits (memory 900M, upload 900M, `max_execution_time 3000`).
On non-cPanel hosts, set the equivalents in `php.ini` / vhost:

```ini
display_errors = Off
log_errors = On
memory_limit = 256M            ; 900M only if bulk import/export is heavy
upload_max_filesize = 20M      ; ≥ PAYMENT_PROOF_MAX_MB and product/import files
post_max_size = 25M
max_execution_time = 120       ; higher only for bulk jobs
session.cookie_secure = 1
session.cookie_httponly = 1
```

## 5. Config precedence

`.env` → `app/Config/*.php` defaults. A value in `.env` (dotted key, e.g.
`app.baseURL`) overrides the matching class property. Secrets should **only**
appear in `.env`.
