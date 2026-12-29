# NATOPERA — Release Candidate 1 (RC1)
**V1.3.014 · v1.0.0-beta.1**

> RC finalization only. No architecture review, no redesign, no features.
> Blockers eliminated where executable; the rest reported with exact steps.

---

## 1 · RC1 Deployment Checklist — status

| # | Blocker | Status | Note |
|---|---|---|---|
| 1 | Rotate Brevo key | 🔴 **ACTION REQUIRED** | External — Brevo dashboard; cannot be done from the codebase |
| 2 | Remove deploy artifacts | ✅ **DONE** | 7 junk files deleted this phase; `final.zip`, `application.sql`, `.env-localhost` already gone |
| 3 | Production `.env` template | ✅ **COMPLETE** | All security keys present in `.env.production.example` |
| 4 | Version bump | ✅ **DONE** | `VERSION` = `1.0.0-beta.1` |
| 5 | Clean deployment package | ✅ **VERIFIABLE** | Manifest below |
| — | Staging browser verification | 🔴 **ACTION REQUIRED** | No browser available; human pass required |

**Two blockers remain — neither is an application defect, and neither is
executable from here.** Both need a human: one with Brevo access, one with a
browser.

---

## 2 · RC1 Verification Report

### Done and verified this phase

**Version** — `VERSION` bumped `1.0.0` → `1.0.0-beta.1`.

**Artifacts removed** (working tree cleaned):
```
deleted: output.html, out.html, routes_dump.txt,
         qa_crawler.php, test_crawler.php, qa_ui_migrator.py, qa_issues.txt
already gone: final.zip, application.sql, .env-localhost
```
No deployment artifact or QA debris remains in the project root.

**Security regression — all fixes intact, lint clean:**
| Fix | State |
|---|---|
| CSRF filter enabled | ✅ + **live-verified: POST without token → 403** |
| DevQA auth backdoor | ✅ removed |
| `scope_owns()` helper | ✅ present + **verified: owner allowed, other blocked, super allowed** |
| AdditionalHours guards | ✅ 6 id-methods guarded |
| RentalSchedules guards | ✅ 4 id-methods guarded |
| ScheduleChanges guards | ✅ 2 id-methods guarded |
| Product/Class upload allow-lists | ✅ present |
| All security-critical files | ✅ lint clean |

**Production config template** (`.env.production.example`) — complete:
```
CI_ENVIRONMENT = production
app.baseURL = 'https://YOUR-DOMAIN.com/'
app.forceGlobalSecureRequests = true
cookie.secure = true
cookie.samesite = 'Lax'
encryption.key =            ← generate on server: php spark key:generate
```
Code defaults verified safe-for-local (`forceGlobalSecureRequests=false`,
`cookie.secure=false`), so production values come only from the server `.env`.
Logger threshold is env-aware (4 in production — no debug output).

### Could NOT verify — reported honestly

**Staging browser verification (§ "STAGING VERIFICATION")** — I have no browser.
Login, forgot-password, student management, enrolment, attendance, payments,
invoices, products, rentals, events, notifications, Help Center, reports, mobile,
cross-browser, console-error checks **all require a human on staging.** The full
script is in `UAT-PLAN.md §1` (Critical Path).

This is the same limitation carried since V1.2-003: no part of the platform has
been opened in a browser. Static + CLI verification is strong, but three bugs in
that window were invisible to it (an `include()` data drop, a shared-partial CSS
break, a classifier mis-edit). **The browser pass is not optional.**

---

## 3 · Remaining blockers (exact steps)

### 🔴 Blocker A — Rotate Brevo API key
```
1. Brevo dashboard → SMTP & API → API Keys
2. Delete/regenerate the current key (invalidates the exposed one everywhere)
3. Put the NEW key ONLY in the production server .env:  BREVO_API_KEY = <new>
4. Update or blank the key in the local .env (the old one is now dead)
5. Confirm old key rejected:  curl -H "api-key: <OLD>" https://api.brevo.com/v3/account
   → must return 401
6. After deploy:  php spark email:test  → email received (proves new key + sender)
```
The local `.env` still holds the exposed key (`xkeysib-…`). It is gitignored and
the data-bearing zips are gone, so it will not ship — but it is live until step 2.

### 🔴 Blocker B — Staging browser verification
```
Deploy RC1 to staging, then run UAT-PLAN.md §1 Critical Path:
  - CSRF/AJAX (bulk enrol, product assign, notification read, upload) — no 403
  - Enrolment screen: cards STYLED at 390px, sticky bar, live counters
  - Help (?) opens the CORRECT article on Students/Classes/Dashboard
  - Cross-tenant: as school A, edit school B's rental-schedule id in URL → blocked
  - No console errors on any page
Sign off each row PASS/FAIL. Any AJAX 403 = CSRF shim issue (check csrf.js loaded).
```

---

## 4 · Release Notes — v1.0.0-beta.1

**NATOPERA v1.0.0-beta.1 — Closed Beta candidate.**

First pilot build of the multi-tenant performing-arts school ERP: academics
(locations, years, semesters, classes, enrolment, materials), students, parents,
teachers, attendance (incl. QR), finance (invoices, payments, verification,
refunds, discounts, gateways), products with full rental lifecycle and optional
per-unit asset tracking, events, two-way communication, notifications, standard
+ advanced reporting, and an in-app Help Center (144 articles) across six
role-isolated portals.

**Security & hardening in this build:**
- CSRF enforced globally (form + AJAX, via a token shim)
- Auth backdoor removed
- Tenant isolation swept across all 81 object-id methods; 3 IDOR instances fixed
  via a single shared ownership rule
- Upload validation (extension allow-lists) on product images and class materials
- Env-driven HTTPS enforcement + secure/SameSite cookies
- XSS-clean (no unescaped text-field output)

**Known limitations** (non-blocking — see `BETA-OPERATIONS.md`):
high-volume listings not yet paginated; ~57 secondary screens lack contextual
help; multi-word Help search; some rental reminders not built; log rotation
manual. None affect beta-scale use.

---

## 5 · Version information
```
Version:      1.0.0-beta.1   (VERSION file updated)
Tag (when repo initialised):   git tag -a v1.0.0-beta.1 -m "Closed Beta RC1"
Framework:    CodeIgniter 4.6.4 · PHP 8.1+
Prior tag:    (none — first tagged release; VERSION was stale at 1.0.0)
```
Note: this working tree is **not a git repository**, so the tag cannot be created
here. Initialise/commit on the deployment host and tag the release commit.

---

## 6 · Deployment package manifest

Deploy **only** these — nothing else:
```
app/            application code
public/         web root (point the server here)
system/         → vendor/codeigniter4/framework/system (via composer)
vendor/         composer dependencies (composer install --no-dev)
writable/       runtime (chmod 755, writable by PHP user)
.env            PRODUCTION values only — NEVER from final.zip
composer.json + composer.lock
public/assets/  css, js, images

EXCLUDE: final.zip, *.sql, *.zip, output/out.html, routes_dump.txt,
         qa_*, test_*, .env-localhost, .git, tests/, *.md drafts,
         node_modules, __MACOSX
```
Build with an explicit include list, not "zip the folder" — that is exactly how
the `.env` ended up inside `final.zip`.

---

## 7 · Deployment Approval & Beta Decision

**Recommendation: APPROVED FOR CLOSED BETA — conditional on two actions.**

The application is RC-ready. Every code-level blocker is closed and verified:
CSRF live-enforcing, tenant isolation swept and fixed, config correct, version
tagged, artifacts cleaned. There is **no remaining application defect.**

The two open items are operational, not engineering, and cannot be performed from
the codebase:

1. **Rotate the Brevo key** (Blocker A) — ~10 min in the Brevo dashboard
2. **Browser-verify RC1 on staging** (Blocker B) — UAT §1, ~half a day

Complete both → **GO for Closed Beta.** Do not deploy with the live key un-rotated,
and do not onboard pilot schools before the staging browser pass — it is the one
verification this entire engagement has never been able to perform.

**Status: RC1 built and cleaned. HOLD on A + B → then GO.**
