# Architecture — NATOPERA

## Stack

| Layer | Technology |
|-------|-----------|
| Language | PHP 8.1+ |
| Framework | CodeIgniter 4 |
| Database | MySQL 8 (InnoDB, utf8mb4) |
| Web server | Apache (XAMPP) |
| Package manager | Composer |
| Testing | PHPUnit 10 |

---

## Directory Layout

```
hrmodule/
├── app/
│   ├── Commands/Leaves/        # CLI: leave accrual, cleanup
│   ├── Config/                 # CI4 config (App, Database, Routes, Filters…)
│   ├── Controllers/
│   │   ├── Admin/              # One class per admin feature
│   │   ├── Api/V1/             # REST API — one class per resource
│   │   ├── Clients/            # Public work-request portal
│   │   ├── Cron/               # Scheduled tasks (leave accrual)
│   │   ├── Employee/           # Employee portal
│   │   ├── Student/            # Student portal
│   │   ├── Teacher/            # Teacher portal
│   │   ├── Auth.php            # Single auth controller (all login flows)
│   │   ├── AdminController.php # Base for admin (legacy)
│   │   └── EmployeeController.php
│   ├── Database/
│   │   ├── Migrations/         # CI4 migrations (applied via spark migrate)
│   │   └── Seeds/              # Data seeders
│   ├── Filters/                # AdminAuth, Auth, AuthApiFilter
│   ├── Helpers/                # permission_helper, time_helper
│   ├── Models/                 # One model per entity
│   ├── Services/               # FaceVerificationService
│   └── Views/
│       ├── admin/              # Admin portal views
│       ├── auth/               # Login pages (admin, employee, student, teacher)
│       ├── employee/           # Employee portal views
│       ├── student/            # Student portal views
│       ├── teacher/            # Teacher portal views
│       ├── partials/           # Shared: topbar, sidenav, footer, head-css
│       ├── public/             # Unauthenticated pages (work request, task tracker)
│       └── layouts/admin.php   # Master layout
│
├── database_migration/         # SQL schema files + CI3→CI4 bridge guide
├── old code/                   # CI3 legacy (reference only, not loaded)
├── public/                     # Web root (index.php, .htaccess)
├── uploads/                    # Uploaded files (payslips, documents, avatars)
├── writable/                   # CI4 cache, logs, debugbar
├── .env                        # Environment config (gitignored in prod)
├── composer.json
└── spark                       # CI4 CLI
```

---

## Request Lifecycle

```
Browser → Apache → public/index.php
  → CI4 bootstrap
  → Config/Routes.php (auto-routing disabled)
  → Filter (Auth / AdminAuth / AuthApiFilter)
  → Controller → Model → View
```

Auth filters are in `app/Filters/`. Route groups apply them declaratively in `Routes.php`.

---

## Authentication

Three separate session/token paths:

| Context | Mechanism | Filter class |
|---------|-----------|--------------|
| Admin portal | PHP session (`admin_user_id`) | `AdminAuth` |
| Employee/Student/Teacher portal | PHP session (`employee_id`) | `Auth` |
| Mobile API v1 | Bearer token (stored in `login_tokens` table) | `AuthApiFilter` |

Login page: `app/Views/auth/admin_login.php` — dance-themed split layout (hero left, form right).

---

## Data Model

### Target schema: `nato_` prefix (39 tables)

Two root tables anchor everything:

```
nato_tenants          — schools and affiliates (type = 'school' | 'affiliate')
nato_users            — single login for ALL roles
  ├── role: super_admin | school_admin | affiliate_admin | teacher | asst_teacher | student | staff
  └── tenant_id → nato_tenants.id  (NULL = platform-level super_admin)
```

Domain tables (current CI4 app, not yet fully nato_-prefixed):

| Group | Tables |
|-------|--------|
| HR core | employees, teams, attendance, leaves, leave_logs, overtime, wfh_requests |
| Payroll | payslips |
| Projects | projects, project_employees, project_expenditures |
| Tasks | tasks, work_pool, kanban (status column on tasks) |
| School | classes, semesters, locations, holidays |
| Client portal | client_task_links, client_task_submissions |
| Events | events, event_participants, event_ratings |
| Platform | plans, subscriptions, notifications, login_tokens, employee_documents |

Full DDL: `database_migration/02_nato_clean_schema.sql`  
Migration guide: `database_migration/03_ci3_to_ci4_bridge.md`

---

## Module Map

```
Admin routes  (/admin/*)     → app/Controllers/Admin/*
Employee      (/employee/*)  → app/Controllers/Employee/*
Student       (/student/*)   → app/Controllers/Student/*
Teacher       (/teacher/*)   → app/Controllers/Teacher/*
API v1        (/api/v1/*)    → app/Controllers/Api/V1/*
Public        (/work-request, /track-task)  → app/Controllers/Clients/*
Auth          (/admin/login, /employee/login, /student/login, /teacher/login)
Cron          (/cron/leave-accrual)  → app/Controllers/Cron/*
```

---

## Key Design Decisions

- **Single `nato_users` table** — replaces separate per-role auth tables from the CI3 system. Role + tenant_id determine access scope.
- **`nato_tenants`** unifies schools and affiliates under one table; `type` column discriminates.
- **Compatibility VIEWs** — the bridge strategy to let any remaining CI3 code reference old table names without a full rewrite. See `03_ci3_to_ci4_bridge.md`.
- **Auto-routing disabled** — all routes are explicit in `Config/Routes.php`.
- **API filter** uses `login_tokens` table (not JWT library) for stateless mobile auth.
- **Client links** are token-based (UUID), shareable, expirable — no login required for submitters.

---

## Legacy Code

`old code/` contains the original CI3 controllers, models, views, and helpers. It is **not autoloaded** and serves as a reference during the CI4 migration. Safe to delete once migration is complete and verified.
