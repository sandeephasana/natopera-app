# School Registration & Approval — Architecture & Impact Analysis

**Task:** V1.1-001 · **Type:** ANALYSIS ONLY (no code, no migrations, no
controllers, no views) · **Objective:** zero regression in NATOPERA v1.0.

> `SAAS-ONBOARDING-WORKFLOW.md` was not present in the repository; this analysis
> is grounded in the actual v1.0 codebase and the workflow described in the task
> (public registration → super-admin approval → provisioning).

---

## Part A — Existing-state findings (grounded in code)

### 1. Existing School creation flow

**There is no public school signup today.** A School is created only by a
super-admin, synchronously, through the authenticated admin panel.

| Concern | File(s) | Notes |
|---------|---------|-------|
| Controller | `app/Controllers/Admin/Schools.php` → `store()` | Validates, builds tenant data, calls model, assigns plan, notifies |
| Model (genesis) | `app/Models/TenantModel.php` → `createSchool()` | **DB transaction**: inserts `nato_tenants` (`type=school`, slug) + one `nato_users` (`role=school_admin`, `must_change_password=1`, `email_verified=1`) |
| Model (subscription) | `app/Models/SubscriptionModel.php` → `assignPlan()` | Own transaction; **called after** genesis, **outside** the genesis transaction |
| Model (plan lookup) | `app/Models/PlanModel.php` | `find($planId)` |
| Notifications | `app/Libraries/Notifier.php` → `notifySuperAdmins()` | In-app + email "New school registered" |
| Validation | Inline rules in `store()` | `name`, `email`, `admin_email`, `admin_password(min 8)` |
| Routes | `app/Config/Routes.php` (admin group) | `GET admin/schools/create`, `POST admin/schools/store`, `view/edit/update/suspend/archive/assign-plan` |
| Views | `app/Views/admin/schools/form.php`, `index.php`, `view.php`, `login_history.php` | Form JS is inline in `form.php` |
| Events | *(none)* | No CI4 event dispatch in the flow |
| Emails | Via `Notifier`→`EmailService` (Brevo) | No-op until `BREVO_API_KEY` set |
| Jobs / Queue | *(none)* | Fully synchronous; no queue system exists |
| DB transactions | `createSchool()` (tenant+admin) **only** | ⚠️ subscription + logo + notify are **outside** the atomic boundary |

**Key facts:**
- Genesis is atomic for *tenant + admin* but **not** for *subscription* (a partial state — tenant with no subscription — is reachable if `assignPlan` fails).
- The existing flow is **super-admin-trusted input** — no bot/abuse protection, because it was never public.

### 2. Authentication

| Aspect | Current behaviour |
|--------|-------------------|
| School-admin creation | Inside `createSchool()`; `password_hash(PASSWORD_DEFAULT)`; `must_change_password=1` |
| Password hashing | `password_hash` / `password_verify` (bcrypt default) throughout |
| Password reset | 256-bit token, **SHA-256 hashed at rest**, 1-h expiry, enumeration-safe — **but the reset email is a `// TODO`, never sent** (`Auth::forgotPasswordProcess`) |
| Email verification | `nato_users.email_verified` column exists and is set to `1` on creation, **but login does not check it** (no enforcement anywhere) |
| Login flow | `Auth::adminLoginProcess` → `NatoUserModel::authenticate` (role-scoped, `password_verify`) → `setNatoSession` → audit → dashboard |
| Remember me | selector\:validator, validator SHA-256-hashed, `hash_equals`, 30-day expiry |
| First-login handling | `AdminAuth` filter forces `admin/change-password` while `must_change_password` is set |

### 3. Subscription

- **Assignment:** `SubscriptionModel::assignPlan()` (transactional) — cancels the active sub, inserts a new one, syncs `tenant.plan_id`. Called from `Schools::store()` with `expires_at = null`.
- **Trials:** there is **no time-boxed trial** by default; `expires_at=null` = perpetual. A trial requires explicitly passing an expiry.
- **Limit enforcement:** `PlanLimitService::canCreate()` at each resource-creation point; `SubscriptionGate` (before `admin/*`) blocks everything but renew/logout **only when an expiry date is in the past**.
- **No subscription:** `subscriptionStatus` returns `none` / not-expired → **the tenant is NOT gated**; plan limits still apply via `plan_id` (default `1`).

### 4. Multi-tenant

- **Isolation key:** `tenant_id` on ~42 tables (Phase-1: `nato_tenants` is referenced by **51 FKs**).
- **Context load:** `tenant_id` is read from the **session** (`setNatoSession`), never from request input.
- **Middleware (filters):** `adminAuth` → `subscription` → `archivedGate` → `featureGate` wrap `admin/*`; the same `archivedGate`/`featureGate` wrap the other portals.
- **Helpers/services that assume a tenant exists:** every admin controller (`$this->tenantId = session('tenant_id')`), `PlanLimitService`, `FeatureGate`, `SubscriptionGate`, `Notifier`. **All assume a live tenant + session.** The public registration flow has *neither* — it must run entirely outside this tenant-scoped world until approval.

### 5. Default data created with a School

**Almost nothing.** `createSchool()` creates exactly two rows: the `nato_tenants`
row and one `school_admin` `nato_users` row.

| Expected default | Auto-created today? |
|------------------|---------------------|
| Settings / school settings | ❌ (columns default on the tenant row only) |
| Roles / Permissions | ❌ — `nato_roles`, `nato_permissions`, `nato_role_permissions` exist but have **0 rows**; RBAC is **hardcoded role strings** on `nato_users.role` |
| Notification settings | ❌ |
| Email settings / templates | ❌ (global `EmailTemplate` / Brevo, not per-tenant) |
| Academic defaults (semester, location) | ❌ — must be created manually before classes |
| Subscription | ⚠️ assigned **after**, outside the genesis transaction |

This is the single most important provisioning gap: a freshly created school is
**empty** and cannot create a class until a semester + location exist.

### 6. School dependencies (what breaks if School id/status/settings/admin change)

- **School ID:** ~42 tables via `tenant_id` FKs (Phase-1 §10). Every module.
- **School status:** `TenantModel::toggleStatus` mirrors `suspended`/`active` onto all `nato_users` of the tenant; `archivedGate` blocks archived tenants; `SubscriptionGate` on expiry.
- **School settings:** stored as columns on `nato_tenants` (timezone, currency, payment_url/qr/instructions, logo, etc.) — read across payments, calendar, formatting.
- **School admin:** the `school_admin` `nato_users` row is the login identity + the actor for audit/notifications; deleting/suspending it locks the tenant out.

### 7. Affiliate dependencies

- **Linkage:** `Admin\Affiliates::store()` → `createAffiliate()` inserts a `nato_tenants` row with `type=affiliate`, `parent_tenant_id = <managing school>` (never orphaned), plus an `affiliate_admin` user. `is_rental` separates rental affiliates.
- **Invitations:** **none** — affiliates are created directly with a temp password (same pattern as schools); there is no invite/accept email handshake today.
- **Permissions:** role string `affiliate_admin`; affiliates use the shared `admin/*` screens scoped to their own `tenant_id`; billing via `admin/affiliate-billing` (school side) ↔ `admin/school-payments` (affiliate side), gated by the `affiliates` feature.

### 8. Communication during onboarding

- **Exists today:** `Notifier::notifySuperAdmins()` fires on school creation (in-app + email).
- **Available infra:** `EmailService` (Brevo), `EmailTemplate`, `Notifier`, `NotificationModel` (in-app), `AuditModel` (logs IP + UA).
- **Gaps for the new workflow:** no "registration submitted/approved/rejected" emails, no "welcome / password-setup" email, and the **password-reset/setup email is currently a TODO** (must be wired for the applicant to set their password).

---

## Part B — Deliverables

### Deliverable 1 — Current School-creation architecture

```
[Super Admin] → POST admin/schools/store (Admin\Schools)
     │  validate (inline rules)
     ▼
TenantModel::createSchool()  ── TRANSACTION ──┐  tenant row + school_admin user
     │                                        │  (must_change_password=1)
     ▼  (outside tx)
SubscriptionModel::assignPlan()  (own tx)     │  ⚠️ not atomic with genesis
     │
     ▼
logo upload (optional) → Notifier::notifySuperAdmins() (in-app + email)
```
Synchronous, controller-orchestrated, trusted input, no public surface, no
bot protection, no event layer.

### Deliverable 2 — Complete dependency graph (new workflow)

```
PUBLIC visitor
  │
  ▼
[NEW] Public Registration route  ──guarded by──►  BotProtection filter
  │                                                 (honeypot, rate-limit,
  │                                                  captcha, country)
  ▼
[NEW] SubmitRegistration action ──uses──► DuplicateDetectionService
  │                                        DisposableEmailService
  │                                        CaptchaService
  │                                        (writes) nato_school_registrations  ◄── NOT a tenant yet
  │                                        (writes) nato_security_events / audit
  ▼
[NEW] (optional) Email verification ──► EmailService (Brevo)
  ▼
[NEW] Notify Super Admins  ──uses──► Notifier
  ▼
[Super Admin] approves/rejects  ──►  ApproveRegistration / RejectRegistration action
  │ approve                              │ reject
  ▼                                       ▼
[NEW] SchoolProvisioningService ──uses──► TenantModel::createSchool (REUSED)
  │                                        SubscriptionModel::assignPlan (REUSED, trial expiry)
  │                                        + seed defaults (semester, location)
  │                                        EmailService (welcome + password-setup)
  ▼
LIVE TENANT (enters existing multi-tenant world)     RejectRegistration → applicant email
```

Everything left of "Super Admin approves" runs **outside** the tenant-scoped
world (no `tenant_id`, no session, no admin filters). A tenant is only born at
approval, through the **existing** `createSchool` primitive.

### Deliverable 3 — Files that WILL change (additive) or be created

*Created (new):*
- Config: `Config\Registration` (thresholds, toggles, provider) + `.env` keys.
- Filter: a `botprotection` filter (registered in `Config\Filters`, applied **only** to the new public route).
- Services: `SchoolRegistrationService`, `SchoolProvisioningService`, `CaptchaService` (+ provider adapters), `DuplicateDetectionService`, `DisposableEmailService`, `SecurityEventService`.
- Action classes: `SubmitRegistration`, `VerifyRegistrationEmail`, `ApproveRegistration`, `RejectRegistration`.
- Controllers: one public `SchoolRegistration` controller (thin) + super-admin `Admin\SchoolRegistrations` (list/approve/reject).
- Views: public registration page + confirmation + super-admin review screens.
- Migrations: `nato_school_registrations`, `nato_security_events` (+ optional `nato_disposable_domains`).
- Email templates: submitted / approved / rejected / welcome / password-setup.

*Minimally touched (additive only — append, don't alter existing behaviour):*
- `app/Config/Routes.php` — add the new public + review routes.
- `app/Config/Filters.php` — register the `botprotection` alias + map to the new route only.
- `app/Libraries/Notifier.php` — add new notification helpers (new methods, existing untouched).
- `.env` / `.env.production.example` — new keys.

### Deliverable 4 — Files that MUST NOT change (backward-compat guarantee)

- `app/Controllers/Auth.php` **studentRegister / studentRegisterProcess** and route `register/(:segment)` — the existing public (student) registration, explicitly preserved.
- `app/Controllers/Admin/Schools.php::store()` and `TenantModel::createSchool()` **signature/behaviour** — the new flow *calls* `createSchool` but must not change it (reuse, don't refactor).
- `SubscriptionModel::assignPlan`, `PlanLimitService`, `SubscriptionGate`, `FeatureGate`, `AdminAuth` and the other auth filters — reused as-is.
- The six portal login flows and session model.
- Global filter stack (`forcehttps`, `secureheaders`, etc.).

### Deliverable 5 — Risk assessment

| Risk | Likelihood | Impact | Mitigation (design) |
|------|-----------|--------|---------------------|
| **Duplicate schools** (same org registers twice / bot floods) | High (public) | High | Registration is a *request*, not a tenant; `DuplicateDetectionService` (email/phone/name-similarity/website) at submit; unique index on normalized email in `nato_school_registrations` |
| **Duplicate users** (admin email already a `nato_users`) | Med | High | Pre-provision check: reject/flag if `admin_email` exists in `nato_users`; enforce at approval, not just submit |
| **Orphan records / partial tenant** | Med | High | Provision inside **one transaction** (tenant+admin+subscription+defaults) — fixes today's non-atomic subscription gap; nothing created until approval |
| **Subscription issues** (no/への wrong trial) | Med | Med | Provisioning assigns an explicit trial plan + `expires_at`; never leave `expires_at=null` implicitly for public signups |
| **Tenant initialization** (empty school can't function) | High | Med | Provisioning seeds default semester + location (the current manual gap) |
| **Permissions** | Low | Med | RBAC is role-string based (tables empty); no per-tenant role seeding needed today — do **not** introduce a new RBAC model here |
| **Authentication** (applicant can't set password) | High | High | Wire the password-setup/reset email (today's TODO) as part of provisioning; token already hashed |
| **Email failures** (Brevo down/unconfigured) | Med | Med | Provisioning must **not** depend on email success — create tenant in tx, dispatch email via event *after commit*; surface a manual "resend" for super-admin |
| **Rollback problems** | Med | High | Approval provisioning is one transaction → clean rollback; a failed approval leaves the registration in `pending` (retryable), never a half tenant |
| **Bot / spam / fake schools** | High | High | Layered protection (Part C) as a filter + services, before any DB write of substance |
| **Regression to existing school creation** | Low | High | New flow reuses primitives and adds a parallel path; existing `admin/schools/store` untouched |

### Deliverable 6 — Recommended implementation order (safest → last)

1. **Data foundation** — `nato_school_registrations` + `nato_security_events` migrations; `Config\Registration` + `.env` keys. (No behaviour change.)
2. **Security services** (pure, testable, no side effects) — `CaptchaService` (+adapters), `DuplicateDetectionService`, `DisposableEmailService`, `SecurityEventService`.
3. **BotProtection filter** — orchestrates the services; registered but applied only to the (not-yet-existing) public route.
4. **Provisioning service** — `SchoolProvisioningService` wrapping `createSchool`+`assignPlan`+defaults in one transaction; unit-verify it produces a working tenant. (Not yet wired to any public path.)
5. **Registration submit path** — public controller + `SubmitRegistration` action + view, behind the filter. Writes a *request* only.
6. **Email verification** (optional, configurable) + applicant emails.
7. **Super-admin review** — list/approve/reject screens + `ApproveRegistration`/`RejectRegistration` actions (approval calls the provisioning service).
8. **Notifications & events** — submitted/approved/rejected/welcome wiring via post-commit events.
9. **End-to-end regression pass** — confirm existing student registration + admin school creation are byte-for-byte unchanged.

Each step is independently shippable and reversible; the public path only goes
live at step 5, and only creates real tenants at step 7.

### Deliverable 7 — Recommended database design (conceptual — no migration)

**`nato_school_registrations`** (the request, decoupled from tenant):
- identity: `id`, `status` (`pending`｜`email_pending`｜`approved`｜`rejected`｜`provisioned`), `reference_code`
- applicant: `school_name`, `school_name_normalized`, `email`, `email_normalized` (unique), `phone`, `phone_normalized`, `website`, `website_normalized`, `country`, `admin_first`, `admin_last`, `admin_email`
- security: `ip_address`, `user_agent`, `captcha_score`, `email_verified_at`, `email_verify_token_hash`
- lifecycle: `reviewed_by`, `reviewed_at`, `reject_reason`, `provisioned_tenant_id` (FK once approved), `created_at`, `updated_at`
- indexes: unique(`email_normalized`), index(`status`), index(`ip_address`), index(`school_name_normalized`)

**`nato_security_events`** (queryable abuse analytics + auto-block):
- `id`, `event_type` (`registration_submitted`｜`captcha_failed`｜`duplicate_attempt`｜`rate_limited`｜`ip_blocked`｜`approved`｜`rejected`), `ip_address`, `user_agent`, `email`, `registration_id?`, `detail` (JSON), `created_at`
- indexes: index(`ip_address`,`created_at`), index(`event_type`,`created_at`)

**Optional `nato_disposable_domains`** (or a config array): blocklist of disposable email domains.

Rationale: keeping registrations **out of `nato_tenants`** is the core safety
decision — bots and duplicates never touch the tenant graph, so there are no
orphan tenants, no cascade cleanup, and the 51-FK tenant world only ever sees
approved, real schools.

### Deliverable 8 — Recommended services

| Service | Responsibility | Notes |
|---------|----------------|-------|
| `SchoolRegistrationService` | Create/read/transition a registration request | State machine over `status` |
| `SchoolProvisioningService` | Approval → **atomic** tenant+admin+subscription+defaults | Wraps existing `createSchool`/`assignPlan` in one transaction |
| `CaptchaService` (+ `TurnstileAdapter`, `RecaptchaV3Adapter`) | Verify token via provider; provider chosen by `.env` | Interface so providers are swappable |
| `DuplicateDetectionService` | email/phone exact + school-name similarity + website normalization | Similarity via normalized comparison (lower/trim/strip punctuation) |
| `DisposableEmailService` | Configurable disposable-domain block | Toggle via config |
| `SecurityEventService` | Record + evaluate abuse; trigger auto-block | Writes `nato_security_events`; escalation thresholds from config |

All logic lives in services/filters — **never in controllers** (per requirement).

### Deliverable 9 — Recommended events (CI4 Events, in-process)

- `registration.submitted` → super-admin notification + applicant "received" email.
- `registration.email_verified` → advance state; notify super-admin it's ready to review.
- `registration.approved` → provision (or provision-then-emit) → welcome + password-setup email.
- `registration.rejected` → applicant rejection email.
- `security.abuse_detected` → record event; optional super-admin alert + auto-block.

**Fire side-effects *after* the DB commit** so email/Brevo failures never roll
back a real tenant. Events keep actions thin and make v2 queue-migration a
drop-in (swap the listener to enqueue).

### Deliverable 10 — Final implementation roadmap

- **Phase 1 (data + config):** registration + security-event tables, `Config\Registration`, `.env` keys.
- **Phase 2 (security core):** captcha/duplicate/disposable/security-event services + `botprotection` filter (tested in isolation).
- **Phase 3 (provisioning):** `SchoolProvisioningService` (atomic; seeds defaults; assigns trial) — verified to yield a working tenant, still unwired.
- **Phase 4 (public submit):** public controller + action + view behind the filter; writes requests only.
- **Phase 5 (verification + emails):** optional email verification; wire the (currently-TODO) password-setup email.
- **Phase 6 (review + approval):** super-admin review UI + approve/reject actions calling provisioning.
- **Phase 7 (events + notifications):** post-commit event wiring for all five communications.
- **Phase 8 (regression gate):** prove existing student registration and admin school creation are unchanged; smoke all six portals.

---

## Part C — Public-registration security architecture

**Principle:** layered defense, implemented as **reusable filter + services**,
fully configurable, integrating with the existing throttler / honeypot / audit
primitives — **no security logic in controllers.**

### Layer stack (order of evaluation in the `botprotection` filter)

1. **Honeypot** — CI4 Honeypot is already *configured* (`Config\Honeypot`, hidden field `honeypot`) but *disabled*. Reuse it: reject if the hidden field is populated. Zero user friction, near-zero cost. **First** because it's the cheapest reject.
2. **Rate limiting** — CI4 `throttler` (already used for login) keyed by **IP** and by **email-hash**, configurable buckets (e.g. N/hour/IP, M/day/email). Escalating temporary block on repeated breach; each breach recorded as a security event.
3. **CAPTCHA** — invisible verification via `CaptchaService`; provider switchable via `.env`. Verify server-side; low score → reject + security event.
4. **Duplicate detection** — `DuplicateDetectionService`: exact email/phone, normalized website, school-name similarity. Soft-flag vs hard-reject configurable.
5. **Disposable email** — optional, configurable domain blocklist.
6. **Country restriction** — optional allowlist/blocklist (config); `nato_countries` exists (2 rows — would need seeding).

Only after all layers pass does the `SubmitRegistration` action run.

### CAPTCHA provider recommendation

**Primary: Cloudflare Turnstile.** Invisible, privacy-preserving (no
cross-site tracking), free with generous limits, no Google dependency, simple
server verify. **Alternate: reCAPTCHA v3** behind the same `CaptchaService`
interface, selectable via `REGISTRATION_CAPTCHA_PROVIDER` in `.env`. Rationale:
Turnstile gives the best privacy/cost with equal UX; the adapter keeps you free
to switch.

### Rate-limiting strategy

- Reuse the framework `throttler` (no new infra).
- Two keys: `reg_ip_<ip>` and `reg_email_<sha256(email)>`.
- Thresholds from `Config\Registration` / `.env` (per-IP/hour, per-email/day).
- On repeated breach from one IP → write `ip_blocked` security event + temporary block window (config) + optional super-admin alert.

### Storage of security events

**Dedicated `nato_security_events` table** (not just `nato_audit_logs`).
Rationale: registration abuse needs *queryable analytics* ("how many
captcha_failed from this /24 in the last hour?") and drives *auto-block logic*;
mixing it into the general audit log would bloat and slow that trail. Keep
business-lifecycle events (approved/rejected) **also** in `nato_audit_logs`
(which already stores IP + UA) for the standard audit trail; keep abuse signals
in the dedicated table.

### Configuration (all thresholds in config/.env)

`Config\Registration` + `.env` keys (illustrative names): captcha provider &
keys, honeypot on/off, per-IP / per-email rate limits, block window & threshold,
duplicate-check mode, disposable-email on/off, country mode + list, email-
verification-before-review on/off, super-admin abuse alerts on/off.

### Future scalability

- Events fired post-commit → v2 can move email + heavy checks to a **queue** with no redesign.
- Security-event table is the seed for later analytics / rules / IP reputation.
- Provider adapters (captcha) and config-driven thresholds mean tuning needs no code change.
- The registration-request table cleanly separates abuse volume from the tenant
  graph, so scaling the public funnel never threatens tenant data integrity.

---

## Bottom line

The safest design makes a **registration a first-class request that is not a
tenant until a super-admin approves it**, routes the public entry point through
a **layered bot-protection filter + services (never controller logic)**, and
provisions the real tenant through the **existing `createSchool` primitive
wrapped in one transaction** that also fixes today's gaps (non-atomic
subscription, empty-tenant defaults, unsent password email). The existing
student registration and admin school-creation paths are **reused or left
untouched**, giving zero regression.

*Analysis only — nothing above is implemented.*
