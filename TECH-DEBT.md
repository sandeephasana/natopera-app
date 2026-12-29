# NATOPERA — Technical Debt Register

Known debt, low-priority improvements, v2 candidates, and scalability work.
**Nothing here is implemented in v1.0** — this is a tracking document for
future planning. Items are grouped by theme and tagged with a rough priority.

Legend: 🔴 High · 🟠 Medium · 🟡 Low · 🔵 v2 / future

---

## Security & auth

| # | Item | Pri | Notes |
|---|------|-----|-------|
| S1 | **CSRF protection disabled** | 🔴 | Cookie CSRF filter commented out; forms/AJAX have no tokens. Re-enabling requires adding `csrf_field()` to every form and a token header to AJAX. See [SECURITY.md](SECURITY.md) §4. |
| S2 | **Password-reset email not wired** | 🔴 | `Auth::forgotPasswordProcess()` has a `// TODO: send email`; the reset link is never emailed (dev logs it). The reset flow is effectively non-functional in production until wired to `EmailService`. Not a security hole (tokens are now hashed), but a functional gap. |
| S3 | Product upload has no extension allow-list | 🟠 | Mitigated by the uploads `.htaccess` (F4). A per-handler allow-list would add depth but risks blocking legitimate product file types. |
| S4 | Rate limiting is IP-only, login-only | 🟡 | 5/min/IP. Consider per-account throttling and applying to password-reset + payment endpoints. |
| S5 | No 2FA / MFA | 🔵 | Future — admin accounts especially. |
| S6 | Session driver is file-based | 🟡 | Fine single-node; a shared secret store (Redis/DB) is needed before horizontal scaling (also S-scale). |

## Operational / SRE

| # | Item | Pri | Notes |
|---|------|-----|-------|
| O1 | **No health-check endpoint** | 🟠 | No `/health` or `/ping` route for load balancers / uptime monitors. Add a lightweight route returning DB-connectivity + app status. (New route — deferred, not built in v1.0.) |
| O2 | No structured/centralized logging | 🟡 | Logs are per-day files in `writable/logs/`. Shipping to a log service (JSON) would improve support. |
| O3 | No queue system | 🟡 | Background work is cron-driven and synchronous. Heavy email/report bursts run inline. A queue (e.g. DB-backed) would smooth spikes. |
| O4 | Backups are operator-scripted | 🟠 | No in-app backup command; relies on cron `mysqldump` + rsync (documented in BACKUP-RECOVERY.md). A `spark backup:run` command would reduce setup error. |
| O5 | Log rotation is manual/cron | 🟡 | `find … -mtime +30 -delete` (OPERATIONS.md). Consider logrotate integration. |

## Code quality / consistency

| # | Item | Pri | Notes |
|---|------|-----|-------|
| C1 | Dead legacy root `index.php` stub | 🟡 | Shadowed by the `.htaccess` rewrite; safe to delete. |
| C2 | `$_GET` used directly in `Employee.php` | 🟡 | `(int)`-cast (safe), but should use `$this->request->getGet()` for consistency. |
| C3 | Legacy role-name strings in filters | 🟡 | `AdminAuth` allows both new (`school_admin`) and legacy (`Admin`, `Manager`, `Team Lead`) role names. Prune once legacy data is fully migrated. |
| C4 | Two upload roots | 🟡 | `public/uploads` (used, ~570 MB) and `writable/uploads` (unused). Consolidate/remove the unused one. |
| C5 | Design-system zero-use utilities | 🟡 | A handful of unused `ds-*` classes (see DESIGN-SYSTEM.md "Recommended removals"). |

## Data / schema

| # | Item | Pri | Notes |
|---|------|-----|-------|
| D1 | Schema built via CI4 migrations **and** legacy SQL | 🟠 | `spark migrate` from empty may not reproduce the full schema; initial deploy imports a dump (DEPLOYMENT.md Path B). Consolidate into a clean migration baseline for v2. |
| D2 | 2 QA student records in inactive tenant 19 | 🟡 | 8 dependent rows; documented in E015. Owner cleanup post-backup. |
| D3 | Audit-log growth | 🟡 | Pruned by `natopera:audit-cleanup`; monitor table size on high-traffic tenants. |

## Scalability (v2 / future) 🔵

| # | Item | Notes |
|---|------|-------|
| SC1 | Horizontal scaling | Move sessions + cache to Redis; uploads to object storage (S3) instead of local disk. |
| SC2 | Read replicas | Reporting/BI queries could target a read replica to offload the primary. |
| SC3 | Async jobs | Introduce a real queue for email, report generation, and bulk imports. |
| SC4 | CDN for assets | Serve `public/assets` + uploads via CDN. |
| SC5 | Partitioning | `nato_attendance`, `nato_notifications`, `nato_audit_logs` may benefit from time-based partitioning at scale. |

## Feature-adjacent (v2 candidates) 🔵

- Real PayPal live integration hardening (currently simulated/sandbox-ready).
- SMS/WhatsApp/push notification channels (hooks exist, not implemented).
- Multi-factor auth (S5).
- In-app backup/restore tooling (O4).

---

**Process note:** items here are **not** to be implemented as part of v1.0
hardening. They are the backlog for v1.x patches and v2 planning.
