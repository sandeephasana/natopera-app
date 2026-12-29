# School Onboarding — Feature & Operations Guide (v1.1)

The public school-signup pipeline: a visitor registers, a super admin reviews and
approves, provisioning creates the tenant, the new administrator activates their
account, and a setup checklist guides initial configuration.

Built across V1.1-003 → V1.1-008. **Ships disabled** — the public page returns
404 until `REG_PUBLIC_ENABLED=true`.

---

## 1. The pipeline

```
Visitor                Super Admin              New School Admin
   │                        │                          │
   ▼                        │                          │
/register-school            │                          │
   │ bot protection         │                          │
   ▼                        │                          │
REQUEST (pending) ─────────►│                          │
   │                        ▼                          │
   │                  review · notes · duplicates      │
   │                        │                          │
   │                   Approve (status only)           │
   │                        │                          │
   │                   Provision School  ◄── explicit, separate button
   │                        │  ONE transaction:
   │                        │  tenant + admin + subscription
   │                        ▼                          │
   │                  invitation issued ──────────────►│
   │                                                   ▼
   │                                            /activate/{token}
   │                                              set password
   │                                                   ▼
   │                                              school/login
   │                                                   ▼
   │                                         Setup Dashboard (checklist)
```

**Key property:** a registration is *not* a tenant. Nothing enters the tenant
graph until a super admin explicitly provisions it, so bot/spam volume can never
create schools or orphan records.

## 2. Stages

| Stage | Route | Who | Creates |
|-------|-------|-----|---------|
| Register | `GET/POST /register-school` | public | a request row only |
| Review | `admin/school-registrations` | super admin | notes, status changes |
| Approve | `POST .../action/{id}` | super admin | **status only** |
| Provision | `POST .../provision/{id}` | super admin | tenant + admin + subscription |
| Activate | `GET/POST /activate/{token}` | new admin | sets password |
| Setup | `admin/school-setup` | school admin | nothing (read-only checklist) |

## 3. Data

| Table | Purpose |
|-------|---------|
| `nato_school_registration_requests` | The request; isolated from the tenant graph (no FK to `nato_tenants`) |
| `nato_security_events` | Abuse/lifecycle signals; drives auto-blocking |
| `nato_school_admin_invitations` | One-time activation tokens (SHA-256 hashed) |

Onboarding bookkeeping (first login, dismissal, seen-items) is stored as
underscore-prefixed keys inside the existing `nato_tenant_features` JSON — no
extra table.

## 4. Security model

**Public form** — layered, cheapest-reject-first, all in the `botprotection`
filter (never in a controller), mapped to `POST /register-school` only:

`honeypot → rate limit (IP + email) → CAPTCHA → duplicates → disposable email → country`

Every rejection writes a `nato_security_events` row; repeated abuse from one IP
triggers a temporary auto-block.

**Tokens** — activation tokens are 32 random bytes, stored only as SHA-256,
compared with `hash_equals`, single-use, and expire (72 h default). One live
invitation per user; resending invalidates the previous link.

**Isolation** — `tenant_id` always comes from the session, never from request
input. Review center is super-admin-only; setup dashboard is tenant-admin-only.

## 5. Configuration

All keys are optional with safe defaults (see `.env.production.example`).

| Group | Keys |
|-------|------|
| Master switch | `REG_PUBLIC_ENABLED` (default **false**) |
| Bot protection | `REG_HONEYPOT_ENABLED`, `REG_RATE_IP_PER_HOUR`, `REG_RATE_EMAIL_PER_DAY`, `REG_BLOCK_THRESHOLD`, `REG_BLOCK_WINDOW_MIN` |
| CAPTCHA | `REG_CAPTCHA_PROVIDER` (`turnstile`\|`recaptcha`\|`none`), `..._SITE_KEY`, `..._SECRET`, `..._MIN_SCORE` |
| Duplicates / email / geo | `REG_DUP_MODE`, `REG_DUP_NAME_SIMILARITY`, `REG_DISPOSABLE_ENABLED`, `REG_COUNTRY_MODE`, `REG_COUNTRY_LIST` |
| Provisioning | `REG_PROVISION_PLAN_ID`, `REG_PROVISION_TRIAL_DAYS`, `REG_PROVISION_TIMEZONE`, `REG_PROVISION_CURRENCY` |
| Invitations | `REG_INVITE_EXPIRY_HOURS`, `REG_INVITE_MIN_PASSWORD`, `REG_INVITE_RATE_PER_HOUR`, `REG_SUPPORT_EMAIL` |
| Setup dashboard | `REG_SETUP_BANNER_THRESHOLD` |

## 6. Operations runbook

**Approve but don't provision** — approval is reversible (reopen/archive);
provisioning is not. Use the gap to do final checks.

**Provisioning failed** — nothing was created (single transaction, verified by
fault injection). The request stays `approved`; fix the cause and retry. Check
`school_provision_failed` in the audit log for the duration and failure class.

**Admin never received the invitation** — open the request → *Resend
invitation*. This invalidates the old link. If email is unconfigured the UI says
so explicitly; the invitation still exists.

**Applicant says the link is dead** — links are single-use and expire after
72 h. Resend.

**Suspected abuse** — query `nato_security_events` by `ip_address` /
`event_type`. `ip_blocked` rows show the auto-block firing. Tune thresholds in
`.env`; no deploy needed.

**Setup checklist looks wrong** — it is computed live from real data on every
request, never stored, so it cannot drift. If an item reads *Not Started*, that
module genuinely has no qualifying record.

## 7. Known mappings (deliberate)

- **Academic Year** — NATOPERA has no academic-year entity; `admin/academic`
  operates on semesters. The item means *"a semester is currently active"*,
  distinct from **Semesters** (*≥1 exists*).
- **Communication Settings** — email is platform-level (Brevo via `.env`); there
  is no per-school SMTP. The item tracks `nato_communication_settings`, the real
  per-tenant messaging configuration.
- **Reports** — informational only; excluded from scoring (no completion signal
  exists to infer), so the bar can reach 100%.
