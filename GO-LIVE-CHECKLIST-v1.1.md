# Go-Live Checklist — v1.1 School Onboarding

Sign-off sheet for opening the public school-signup funnel. Work top to bottom;
do not enable the flag until every **blocking** item is ticked.

Legend: 🔴 blocking · 🟠 strongly recommended · 🟡 optional

---

## A. Pre-deployment

| | Item | Pri |
|---|---|---|
| ☐ | Database backup taken and **restore-tested** | 🔴 |
| ☐ | `public/uploads` backed up | 🔴 |
| ☐ | Deployment window agreed; rollback owner identified | 🔴 |
| ☐ | Read [DEPLOYMENT-v1.1.md](DEPLOYMENT-v1.1.md) §2 — **do not run `spark migrate`** | 🔴 |

## B. Schema

| | Item | Pri |
|---|---|---|
| ☐ | DDL dry-run on a throwaway database succeeded | 🔴 |
| ☐ | 3 tables created: `..._registration_requests`, `nato_security_events`, `..._admin_invitations` | 🔴 |
| ☐ | All three are **InnoDB / utf8mb4_unicode_ci** | 🔴 |
| ☐ | 3 migration rows inserted so future `spark migrate` skips them | 🟠 |
| ☐ | Existing table count unchanged (only +3) | 🔴 |

## C. Configuration

| | Item | Pri |
|---|---|---|
| ☐ | `REG_PUBLIC_ENABLED = false` for the initial deploy | 🔴 |
| ☐ | `REG_PROVISION_PLAN_ID` points at a **real, active** plan | 🔴 |
| ☐ | `REG_PROVISION_TRIAL_DAYS` set deliberately (0 = no expiry) | 🟠 |
| ☐ | `REG_PROVISION_TIMEZONE` / `_CURRENCY` correct for your market | 🟠 |
| ☐ | **CAPTCHA configured** (`REG_CAPTCHA_PROVIDER` + site key + secret) | 🔴 before public |
| ☐ | Rate limits reviewed (`REG_RATE_IP_PER_HOUR`, `REG_RATE_EMAIL_PER_DAY`) | 🟠 |
| ☐ | `REG_DISPOSABLE_ENABLED`, `REG_COUNTRY_MODE` decided | 🟡 |
| ☐ | `REG_INVITE_EXPIRY_HOURS` (72) and `REG_INVITE_MIN_PASSWORD` (10) confirmed | 🟡 |
| ☐ | `REG_SETUP_BANNER_THRESHOLD` (80) confirmed | 🟡 |

## D. Email — the funnel is useless without it

| | Item | Pri |
|---|---|---|
| ☐ | `BREVO_ENABLED=true`, valid `BREVO_API_KEY` | 🔴 before public |
| ☐ | `BREVO_SENDER_EMAIL` is a **verified sender** in Brevo | 🔴 before public |
| ☐ | `php spark email:test` delivers | 🔴 before public |
| ☐ | Test activation email arrives (not spam); link works | 🔴 before public |
| ☐ | `REG_SUPPORT_EMAIL` set — it appears in the welcome email | 🟠 |

> If email is unavailable at launch, the funnel still works but **no applicant
> can activate**. Either wait, or staff must resend invitations once email is live.

## E. Deploy-time verification (flag still OFF)

| | Item | Pri |
|---|---|---|
| ☐ | `/register-school` → **404** | 🔴 |
| ☐ | All six portal logins → 200 | 🔴 |
| ☐ | `admin/schools` + `admin/schools/create` → 200 (existing creation intact) | 🔴 |
| ☐ | `admin/subscriptions`, `admin/plans` → 200 | 🔴 |
| ☐ | Application log shows no new errors | 🔴 |

## F. Staged rollout (flag ON, unadvertised)

| | Item | Pri |
|---|---|---|
| ☐ | Submit a real test registration end-to-end | 🔴 |
| ☐ | Approve → confirm **no tenant created yet** | 🔴 |
| ☐ | Provision → tenant + admin + subscription created | 🔴 |
| ☐ | Activation email received; password set; admin signs in | 🔴 |
| ☐ | First login lands on the setup checklist; items reflect reality | 🟠 |
| ☐ | Duplicate submission is blocked | 🟠 |
| ☐ | Honeypot / rate-limit rejections appear in `nato_security_events` | 🟠 |
| ☐ | **Test school removed** (DEPLOYMENT-v1.1 §8) | 🔴 |

## G. Public launch

| | Item | Pri |
|---|---|---|
| ☐ | Link `/register-school` from your marketing site | — |
| ☐ | Super admins briefed: **Approve ≠ Provision** (two deliberate steps) | 🔴 |
| ☐ | Support briefed on resend-invitation and the 72 h expiry | 🟠 |
| ☐ | Someone owns the review queue with an agreed SLA | 🟠 |

## H. First-week monitoring

| | Item | Pri |
|---|---|---|
| ☐ | Review queue depth / oldest pending age | 🟠 |
| ☐ | `nato_security_events` — captcha_failed, rate_limit_exceeded, ip_blocked trend | 🟠 |
| ☐ | `school_provision_failed` audit entries — should be zero | 🔴 |
| ☐ | Invitations issued vs accepted (activation drop-off) | 🟠 |
| ☐ | Registration→provision conversion | 🟡 |
| ☐ | Table growth on `nato_security_events` | 🟡 |

---

## Rollback triggers

Set `REG_PUBLIC_ENABLED=false` immediately if:

- provisioning fails more than once,
- spam gets past the bot layers,
- activation emails are not being delivered,
- any regression appears in existing school management.

Rollback is instant and lossless. **Already-provisioned schools are real
customers and are never rolled back.**

## Sign-off

| Role | Name | Date |
|------|------|------|
| Engineering | | |
| Operations | | |
| Product | | |
