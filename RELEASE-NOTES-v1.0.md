# NATOPERA — Release Notes v1.0

**Release date:** 2026-07-17
**Status:** Production release (accepted after E016 end-to-end acceptance testing)
**Platform:** CodeIgniter 4.6.4 · PHP 8.1+ · MySQL 8

---

## Overview

NATOPERA v1.0 is the first production release of the multi-tenant SaaS
platform for performing-arts schools (dance / music academies). It covers
the full lifecycle: school onboarding, daily operations, fee collection,
events, products & rentals, communication, and reporting — across six
role-based portals.

## Portals

- **Super Admin** — platform operations (schools, subscriptions, super-affiliates, audit)
- **School Admin** — full school management
- **Affiliate Admin** — affiliate/rental-affiliate branch management
- **Teacher** — classes, attendance, notes, performance
- **Parent** — multi-child family view (fees, attendance, report cards, messages)
- **Student** — classes, attendance, fees, store, calendar, messages

Each portal has its own login and enforced session/tenant isolation.

## Feature summary

- **Onboarding & academics** — schools, locations, semesters, classes, academic-year rollover, enrollment
- **People** — students (360° profiles), teachers, parents (multi-child), affiliates
- **Attendance** — schedule-driven marking, QR check-in, absence tracking
- **Fees & payments** — invoices/orders, reminders, manual + online (PayPal) payment, proof upload & verification, receipts
- **Products & rentals** — catalogue, issuance/return lifecycle, inventory, rental scheduling & billing
- **Events** — event management, performers/team, participant reminders
- **Communication** — user-to-user messaging across all portals (all directions), broadcasts, attachments, unread counts, archive, search
- **Notifications** — unified in-app notification centre (bell + feed), with SMS/WhatsApp/push integration hooks
- **Performance** — scorecards, progress notes, report cards (PDF)
- **Reporting & BI** — advanced reports, analytics, BI dashboard, exports (Excel/CSV/PDF)
- **Subscriptions** — plan tiers with per-resource limits and feature gates
- **Admin tooling** — global search, import wizard, bulk operations, task centre, saved views, batch communication, audit logs, archive

## Design system

All portals share a single CSS design system (`ds-*` component vocabulary,
light/dark aware). See [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md). As of v1.0 the
vocabulary is complete with **zero undefined classes** application-wide.

## Quality & acceptance

- **E015 (RC1 hardening):** design-system completion, legacy-view migration, config review. Zero undefined `ds-*` classes; zero PHP warnings across all portals.
- **E016 (end-to-end acceptance):** all 10 business workflows executed against a running instance across all six portals — **zero defects**. Financial figures reconcile exactly between database, dashboards, and every portal. Tenant isolation and permissions verified on both reads and writes.
- Acceptance score: **96/100**. Verdict: **Ready for v1.0 release.**

## Known limitations / notes

- **CSRF**: forms/AJAX ship without CSRF tokens; the cookie-based CSRF filter is intentionally disabled in v1.0. Enabling it is a future code change. See [ENVIRONMENT.md](ENVIRONMENT.md) §3.
- **Email**: no-op until Brevo (`BREVO_API_KEY`) is configured.
- **Online payments**: PayPal only; runs in simulation until live credentials are set.
- **Scaling**: file-based sessions/cache suit a single server. Multi-node requires Redis/DB session & cache handlers (documented, not code-blocked).
- **No queue system**: background work is cron-driven (5 scheduled commands).

## Upgrade path

First release — no upgrade from a prior version. Future updates follow
[OPERATIONS.md](OPERATIONS.md) → "Application update procedure".

## Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md), [PRODUCTION-CHECKLIST.md](PRODUCTION-CHECKLIST.md),
and [ENVIRONMENT.md](ENVIRONMENT.md). For continuity, see
[BACKUP-RECOVERY.md](BACKUP-RECOVERY.md) and [OPERATIONS.md](OPERATIONS.md).

Full change history in [CHANGELOG.md](CHANGELOG.md).
