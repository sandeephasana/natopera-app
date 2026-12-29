# NATOPERA — Version 1.1 Product Plan

**Author role:** Product Manager + Technical Architect
**Baseline:** v1.0.0 (released 2026-07-17)
**Status:** Planning only — nothing in this document is implemented.

Grounded in [TECH-DEBT.md](TECH-DEBT.md), [SECURITY.md](SECURITY.md),
[RELEASE-NOTES-v1.0.md](RELEASE-NOTES-v1.0.md), [CHANGELOG.md](CHANGELOG.md),
[DESIGN-SYSTEM.md](DESIGN-SYSTEM.md), and the E016 acceptance results.

---

## 1. Version 1.0 Product Review

### Strengths
- **Complete, verified feature set.** Six role-based portals; all 10 business workflows executed end-to-end with zero defects (E016). Financial figures reconcile exactly DB ↔ dashboards ↔ portals.
- **Sound multi-tenant isolation.** Gate-then-trust (`getDetail($id, $tenantId)`), verified on reads *and* writes.
- **Strong data layer.** Bound-parameter queries throughout (no SQLi); comprehensive composite indexes; hot pages render 30–75 ms with the full dataset.
- **Unified design system.** Single `ds-*` vocabulary, light/dark aware, zero undefined classes.
- **Excellent operational documentation.** 16 cross-linked artifacts (deploy, ops, backup, troubleshooting, security, env).

### Weaknesses (current, authoritative)
- **Password-reset email not wired** (TECH-DEBT **S2**, 🔴) — self-service recovery is non-functional in production; customers hit this on day one.
- **CSRF protection disabled** (**S1**, 🔴) — accepted for v1.0; a standing security gap.
- **Payments simulated** — real PayPal live path (`chargeLive` / tenant gateways) needs live credentials + hardening.
- **Certificate PDF generation** incomplete (CRUD only).
- **No health-check endpoint** (**O1**) and **operator-scripted backups** (**O4**).
- **Docs drift:** `MODULE_STATUS.md` is stale (dated 2026-07-05, pre-E009); several items it marks ❌ were built in later epics.

### Technical risks
- **Schema provenance** (**D1**, 🟠) — built via CI4 migrations *and* legacy SQL; `spark migrate` from empty is not a clean baseline. Highest structural risk for future maintenance.
- **Single-node coupling** — file sessions/cache + local-disk uploads (570 MB) block horizontal scaling (SC1).
- **No async queue** (**O3**) — heavy email/report bursts run inline.
- **Audit-log / attendance / notification growth** on high-traffic tenants (D3, SC5).

### Maintenance priorities (top 5)
1. Wire password-reset email (S2) — functional, customer-facing.
2. Re-enable CSRF (S1) — security.
3. Health endpoint + in-app backup command (O1, O4) — operability.
4. Clean migration baseline (D1) — long-term maintainability.
5. Keep `MODULE_STATUS.md` current — doc hygiene.

---

## 2. Version 1.1 Prioritized Backlog

Ranking key — **BV** Business Value · **CI** Customer Impact · **Cost** Dev cost ·
**Risk** Technical risk · each High/Med/Low. **Pri** = overall priority.

### Critical Fixes
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| CF1 | Wire password-reset email to EmailService (S2) | High | High | Low | Low | **High** |
| CF2 | Real PayPal live payments (subscriptions + tenant gateways) | High | High | Med | Med | **High** |
| CF3 | Certificate PDF generation (complete the ⚠️ module) | Med | High | Low | Low | **High** |

### Security
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| SEC1 | Re-enable CSRF protection (tokens on all forms/AJAX) (S1) | High | Med | High | Med | **High** |
| SEC2 | Per-account + endpoint rate limiting (reset, payments) (S4) | Med | Low | Low | Low | Med |
| SEC3 | Product-upload extension allow-list (S3, depth over .htaccess) | Low | Low | Low | Low | Low |

### Operations
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| OPS1 | `/health` endpoint (DB + app status) (O1) | Med | Low | Low | Low | **High** |
| OPS2 | `spark backup:run` command (O4) | Med | Low | Low | Low | Med |
| OPS3 | Structured/JSON logging + log shipping (O2) | Med | Low | Med | Low | Med |
| OPS4 | logrotate integration (O5) | Low | Low | Low | Low | Low |

### Performance
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| PERF1 | Add slow-query logging + monitor on high-traffic tenants | Med | Low | Low | Low | Med |
| PERF2 | Audit-log/attendance growth watch + archival policy (D3) | Med | Low | Low | Low | Med |
| — | *(No index/N+1 work — none measurable in v1.0.)* | — | — | — | — | — |

### Reporting
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| RPT1 | Scheduled/emailed report delivery (leverages EmailService) | Med | Med | Med | Low | Med |
| RPT2 | Saved-view sharing across a tenant's staff | Low | Med | Low | Low | Low |

### Usability Improvements
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| UX1 | In-app first-run onboarding checklist (mirrors Workflow 1) | Med | High | Med | Low | Med |
| UX2 | Bulk actions polish on list pages (from support signals) | Med | Med | Med | Low | Med |
| UX3 | Prune unused `ds-*` utilities; keep DESIGN-SYSTEM current (C5) | Low | Low | Low | Low | Low |

### Customer Requests *(seed — replace with real feedback; see §5 mechanism)*
| ID | Item (anticipated from known gaps) | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| CR1 | Working "forgot password" (same as CF1) | High | High | Low | Low | **High** |
| CR2 | Email/SMS notification channels (hooks exist) | Med | High | Med | Low | Med |
| CR3 | Configurable fee/invoice templates & receipts | Med | Med | Med | Low | Med |

### Technical Debt (v1.x-appropriate)
| ID | Item | BV | CI | Cost | Risk | Pri |
|----|------|----|----|------|------|-----|
| TD1 | Clean migration baseline (D1) | High | Low | High | Med | Med |
| TD2 | Delete dead legacy CI3 tree + `index.php` stub from disk (C1) | Low | Low | Low | Low | Med |
| TD3 | Remove QA student records in inactive tenant 19 (D2) | Low | Low | Low | Low | Low |
| TD4 | Replace `$_GET` in `Employee.php`; prune legacy role strings (C2,C3) | Low | Low | Low | Low | Low |
| TD5 | Consolidate the two upload roots (C4) | Low | Low | Low | Low | Low |
| TD6 | Refresh `MODULE_STATUS.md` to current state | Med | Low | Low | Low | Med |

### Future Features (v2 candidates — not v1.x)
| ID | Item | Notes |
|----|------|-------|
| FF1 | 2FA / MFA for admin accounts (S5) | Security uplift |
| FF2 | SMS / WhatsApp / push channels (beyond email) | Extends CR2 |
| FF3 | Event ticketing | Deferred in v1.0 |
| FF4 | Real async job queue (O3/SC3) | Enables bursts + scale |

---

## 3. Version Roadmap

> **Guiding rule:** v1.x = stability + customer-driven improvements on the
> current architecture. Reserve architectural change for v2.0.

### v1.1 — "Make the promised things work" (target: ~4–6 weeks)
**Theme: functional completeness + operability, no architecture change.**
- CF1 password-reset email · CF3 certificate PDF · OPS1 `/health` · SEC1 CSRF re-enable · CF2 real PayPal (behind flags).
- TD6 doc refresh · TD2/TD3 disk cleanup.
- **Exit criteria:** password recovery, payments, and certificates work end-to-end in production; CSRF on; health endpoint live.

### v1.2 — "Operate at scale confidently" (target: ~6–8 weeks after 1.1)
**Theme: operations, reporting, and the first customer-feedback wave.**
- OPS2 backup command · OPS3 structured logging · PERF1/PERF2 growth monitoring.
- RPT1 scheduled reports · CR2 email/SMS channels · UX1 onboarding checklist.
- TD1 clean migration baseline (prep for v2).
- **Exit criteria:** top-ranked real customer requests delivered; growth signals monitored; backups self-serve.

### v2.0 — "Scale-out architecture" (major, separate track)
**Theme: horizontal scalability + platform features.**
- SC1 Redis sessions/cache + S3 uploads · SC2 read replicas · SC3/FF4 async queue · SC4 CDN · SC5 partitioning.
- FF1 MFA · FF2 full notification channels · FF3 ticketing.
- **Gate:** only start once v1.x stability KPIs (below) are consistently green.

---

## 4. Success Metrics (KPIs)

| Dimension | KPI | v1.0 baseline | v1.1 target |
|-----------|-----|---------------|-------------|
| **System reliability** | Uptime | (establish) | ≥ 99.5% |
| | CRITICAL/ERROR log rate | ~0/day in testing | < 1/day/tenant |
| **Customer adoption** | Active tenants / MAU per portal | (establish at launch) | +growth MoM |
| | Onboarding completion (Workflow 1) | — | ≥ 80% finish setup |
| **Support requests** | Tickets / active tenant / month | (establish) | ↓ trend; 0 password-reset tickets after CF1 |
| | Mean time to resolve | (establish) | < 1 business day |
| **Performance** | p95 page response | 30–75 ms (test) | p95 < 300 ms in prod |
| | Slow queries (>1 s) / day | 0 (test) | 0 |
| **User satisfaction** | CSAT / NPS | — | CSAT ≥ 4/5 |
| **Feature usage** | Payments processed; messages sent; reports run; QR check-ins | (instrument) | adoption per module |

> Most baselines read "(establish)" because v1.0 just shipped — **the first
> job of v1.1 is to instrument these** (health endpoint OPS1 + usage counters)
> so v1.2 is driven by data, not assumptions.

---

## 5. Feedback mechanism (how "Customer Requests" gets real)

The Customer Requests backlog above is **seeded with anticipated items**, not
collected feedback. To make v1.1+ genuinely customer-driven:
1. **Instrument usage** (OPS1 health + lightweight per-module counters) — what's actually used.
2. **Support-ticket tagging** — categorize by module/severity; the top tags become backlog candidates.
3. **In-app feedback channel** + a quarterly tenant admin survey (CSAT/NPS).
4. **Triage cadence** — re-rank this backlog monthly against real signals using the BV/CI/Cost/Risk grid.

---

## 6. Recommended first task for v1.1

### 🥇 CF1 — Wire the password-reset email to EmailService

**Why first:**
- **Highest customer impact, lowest cost/risk.** Every tenant hits "forgot
  password" early; today it silently fails in production (S2, 🔴).
- **Infrastructure already exists** — `EmailService` (Brevo) is wired for other
  notifications; the reset token is already generated and (post-E018) hashed.
  The remaining work is the one `// TODO: send email` line in
  `Auth::forgotPasswordProcess()`.
- **Low blast radius** — no schema, no architecture, no cross-cutting change;
  a single, testable flow.
- **Unblocks a KPI** — drives password-reset support tickets to zero.

**Definition of done:** requesting a reset sends a Brevo email with the
reset link; the link completes a password change; no token is logged in
production (already enforced); covered by a manual end-to-end test.

*(Runner-up: OPS1 `/health` — trivial and unblocks reliability instrumentation.)*
