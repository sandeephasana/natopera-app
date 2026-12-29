# NATOPERA v1.0 — Production Environment Checklist

Tick every box before go-live. Values verified against the v1.0 codebase
(CodeIgniter **4.6.4**).

---

## Platform

- [ ] **PHP 8.1+** (target **8.2**; `composer.json` requires `^8.1`). PHP 7.4/8.0 are EOL and will not run `spark`.
- [ ] **PHP extensions** enabled: `intl`, `mbstring`, `json`, `mysqlnd` (or `mysqli`), `curl`, `openssl`. (`intl` + `mbstring` are hard CI4 requirements; `curl`/`openssl` are needed for Brevo email and PayPal.)
- [ ] **MySQL 8** (InnoDB, `utf8mb4`). MariaDB 10.4+ is a compatible fallback.
- [ ] **Web server**: Apache with `mod_rewrite` (bundled `.htaccess` rewrites `/` → `public/`). Nginx works with an equivalent `try_files` rule pointing at `public/index.php`.
- [ ] **`AllowOverride All`** on the served directory. Besides the rewrite, the deny-all `.htaccess` files in `public/uploads/rental_proofs/` and `public/uploads/payment_proofs/` are what keep proof files uploaded before 2026-09-21 (still stored there) from being fetched by URL; new proofs are stored under `writable/` and served only through the ownership-checked endpoints. Verified on Apache 2.4: `AllowOverride All` → 403, `AllowOverride None` → the files are served. **On nginx `.htaccess` is ignored** — add `location ~ ^/uploads/(rental_proofs|payment_proofs)/ { deny all; }` (or move those legacy files under `writable/uploads/` and rewrite their `file_path` rows to `private/…`).
- [ ] **mod_php hosts**: `public/uploads/.htaccess` (E018) uses `php_admin_flag engine off` inside `<IfModule mod_php*.c>` blocks; `php_admin_flag` is not permitted in `.htaccess`, so on a mod_php build every request under `public/uploads/` answers 500 (product images and logos included). PHP-FPM/CGI hosts skip those blocks. If production runs mod_php, change the three directives to `php_flag engine off` after testing.
- [ ] **Composer 2.x** available on the server (or vendor/ uploaded pre-built).

## Document root & files

- [ ] Web root points at the **project root** (the bundled root `.htaccess` rewrites into `public/`) **or** directly at `public/`. Never expose `app/`, `writable/`, or `.env`.
- [ ] Verify `.env`, `app/Config/App.php`, and other source files return **404** over HTTP (confirmed behavior in v1.0).
- [ ] Remove the legacy root `index.php` stub (dead code, shadowed by the rewrite) — optional cleanup.

## Permissions

- [ ] Application files: `644` (files) / `755` (dirs), owned by the deploy user.
- [ ] `writable/` and all subdirs (`cache`, `logs`, `session`, `uploads`, `debugbar`): **writable by the web-server user** (`775` or owned by that user).
- [ ] `public/uploads/`: **writable by the web-server user** (this is the real upload store — ~570 MB on the reference dataset).
- [ ] `.env`: `600` (owner read/write only).

## Configuration

- [ ] `.env` created from [`.env.production.example`](.env.production.example) with all **Required** values set.
- [ ] `CI_ENVIRONMENT = production`.
- [ ] `app.baseURL` = production HTTPS URL (trailing slash).
- [ ] `encryption.key` generated on the server: `php spark key:generate`.
- [ ] Dedicated **least-privilege DB user** (not `root`).
- [ ] `Config/App::$forceGlobalSecureRequests = true` and `Config/Cookie::$secure = true` (see [ENVIRONMENT.md](ENVIRONMENT.md) §2).
- [ ] CSRF decision confirmed (see [ENVIRONMENT.md](ENVIRONMENT.md) §3).

## Storage

- [ ] Disk headroom for `public/uploads/` growth (payment proofs, product files, banners) — start with **≥ 5 GB** free, monitor.
- [ ] `writable/logs/` and `writable/session/` on a partition with room; rotation configured (see [OPERATIONS.md](OPERATIONS.md)).

## Sessions & cache

- [ ] Session driver = `FileHandler`, path `writable/session` (fine for single server). For multi-node, switch to Redis/DB handler (see ENVIRONMENT.md §2).
- [ ] Cache handler = `file` (`writable/cache`, TTL 60s). Redis optional for multi-node.
- [ ] **Queue:** none required — NATOPERA has **no queue/worker system**. Background work runs via cron commands (below).

## Cron jobs

Register these `spark` commands (see [OPERATIONS.md](OPERATIONS.md) for schedules):

- [ ] `php spark ops:run` — due scheduled operations (fee reminders, digests)
- [ ] `php spark subscriptions:remind` — subscription expiry/usage reminders
- [ ] `php spark affiliate-billing:generate` — affiliate invoices, run **daily** (catches up missed months)
- [ ] `php spark search:reindex` — rebuild global-search index
- [ ] `php spark natopera:audit-cleanup` — prune old audit logs
- [ ] A **database backup** cron (see [BACKUP-RECOVERY.md](BACKUP-RECOVERY.md))

## Mail

- [ ] Brevo account with a **verified sender** matching `BREVO_SENDER_EMAIL`.
- [ ] `BREVO_ENABLED=true`, `BREVO_API_KEY` set. Send a test: `php spark email:test`.
- [ ] SPF/DKIM configured for the sending domain (via Brevo) to avoid spam filtering.

## HTTPS / SSL / DNS

- [ ] Valid TLS certificate for the domain (Let's Encrypt or commercial).
- [ ] HTTP→HTTPS redirect active (via `$forceGlobalSecureRequests` and/or web server).
- [ ] DNS `A`/`AAAA` (and `www` `CNAME`) point at the server; propagation confirmed.
- [ ] Certificate auto-renewal configured; expiry monitored (see OPERATIONS.md).

## Pre-launch verification

- [ ] `php spark migrate` reports all migrations applied (or DB dump imported — see DEPLOYMENT.md).
- [ ] Each of the six login portals loads over HTTPS and authenticates.
- [ ] `writable/logs/` shows no CRITICAL/ERROR after a smoke test.
- [ ] A test payment-proof upload lands in `public/uploads/`.
- [ ] Backup + restore rehearsed once on staging.
