# NATOPERA

Multi-tenant SaaS platform for performing-arts schools (dance / music academies) —
student management, attendance, fees & payments, events, products/rentals,
communication, reporting, and BI. Built on CodeIgniter 4.

**Version 1.0.0 — Released 2026-07-17**

---

## Stack

| Layer | Technology |
|-------|-----------|
| Language | PHP 8.1+ (production target: PHP 8.2 / cPanel) |
| Framework | CodeIgniter 4 |
| Database | MySQL 8 (InnoDB, utf8mb4) — 39-table `nato_` schema |
| Front end | Server-rendered PHP views + design-system CSS (`ds-*`), vanilla JS |
| Package manager | Composer |

See [ARCHITECTURE.md](ARCHITECTURE.md) for the full directory layout and data model.

## Portals & roles

Six authenticated portals, each with its own login and session isolation:

| Portal | Login | Role |
|--------|-------|------|
| Super Admin | `/admin/login` | `super_admin` |
| School Admin | `/school/login` | `school_admin` |
| Affiliate Admin | `/affiliate/login` · `/rental-affiliate/login` | `affiliate_admin` |
| Teacher | `/teacher/login` | `teacher`, `asst_teacher` |
| Parent | `/parent/login` | `parent` |
| Student | `/student/login` | `student` |

Module-by-module status is tracked in [MODULE_STATUS.md](MODULE_STATUS.md).

## Local setup

Requires PHP 8.1+ and MySQL 8. Under XAMPP, the project lives at
`htdocs/hrmodule`; the root `.htaccess` rewrites all requests into `public/`.

```bash
composer install
cp vendor/codeigniter4/framework/env .env   # if .env is missing; then edit baseURL + database.*
php spark migrate                            # apply CI4 schema migrations
php spark serve                              # dev server on http://localhost:8080
```

> **Note:** the XAMPP-bundled PHP CLI is 7.4 and will not run `spark`. Use a
> PHP 8.1+ binary (e.g. Homebrew `/opt/homebrew/bin/php`) for `spark`/lint.

## Scheduled tasks (cron)

Register these `spark` commands in production cron:

| Command | Purpose |
|---------|---------|
| `php spark ops:run` | Due scheduled operations (fee reminders, digests) |
| `php spark subscriptions:remind` | Subscription expiry / usage reminders |
| `php spark affiliate-billing:generate` | Recurring affiliate invoices — run daily; catches up missed months (`--dry-run`, `--year --month`) |
| `php spark search:reindex` | Rebuild global-search index |
| `php spark natopera:audit-cleanup` | Prune old audit logs |

## Documentation

| Doc | Contents |
|-----|----------|
| [ARCHITECTURE.md](ARCHITECTURE.md) | Stack, directory layout, data model |
| [MODULE_STATUS.md](MODULE_STATUS.md) | Per-module completion status |
| [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) | Official `ds-*` class reference |
| [CHANGELOG.md](CHANGELOG.md) | Epics and significant changes |

## Production deployment

Before going live, complete the production-configuration checklist:
set `CI_ENVIRONMENT=production`, real HTTPS `app.baseURL`, secure cookies
(`Config/Cookie::$secure = true`, `Config/App::$forceGlobalSecureRequests = true`),
a dedicated least-privilege DB user, live payment/email credentials, and the cron
entries above. The web root **must** point at `public/` (or rely on the root
`.htaccess` rewrite). See CHANGELOG E015 for the full RC1 readiness notes.
