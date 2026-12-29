# Database Design — School Registration (V1.1-003)

Database layer for the public School Registration & Approval workflow.
**Additive only** — no existing table, migration, or model was modified.

---

## 1. ER Diagram

```mermaid
erDiagram
    nato_school_registration_requests ||--o{ nato_security_events : "registration_request_id (FK, SET NULL)"

    nato_school_registration_requests {
        bigint id PK
        varchar reference_code UK
        varchar status
        varchar email_normalized UK
        varchar school_name_normalized IDX
        int provisioned_tenant_id "plain column - NO FK"
        int reviewed_by "plain column - NO FK"
        datetime deleted_at "soft delete"
    }
    nato_security_events {
        bigint id PK
        varchar event_type
        varchar ip_address IDX
        bigint registration_request_id FK
        text metadata "JSON"
    }
    nato_tenants {
        int id PK
        string type
    }
    nato_users {
        int id PK
        string role
    }
```

**Deliberate absence of edges:** `nato_tenants` and `nato_users` appear above but
are **not linked by foreign keys**. See §5.

---

## 2. Table definitions

### 2.1 `nato_school_registration_requests`

A public signup request. **A request is not a tenant.** It carries no
`tenant_id` and joins nothing in the tenant graph until approval.

| Group | Columns | Purpose |
|-------|---------|---------|
| Identity | `id` (BIGINT UNSIGNED PK), `reference_code` (VARCHAR 20, **UNIQUE**) | `reference_code` is the human-quotable ref shown to the applicant and used by support |
| Lifecycle | `status` (VARCHAR 20, default `pending`) | `draft, pending, email_pending, approved, rejected, cancelled, provisioned` — see `SchoolRegistrationRequestModel::STATUSES` |
| School info | `school_name`, `email`, `phone`, `website`, `address`, `city`, `state`, `zipcode`, `country` (CHAR 2) | As typed by the applicant; `country` is ISO-3166 alpha-2 for country allow/blocklists |
| Primary contact | `admin_first_name`, `admin_last_name`, `admin_email` | Prospective school admin; `admin_email` is re-checked against `nato_users` at provisioning time |
| Normalized | `email_normalized` (**UNIQUE**), `school_name_normalized`, `phone_normalized`, `website_normalized` | Deterministic, index-backed duplicate detection |
| Review | `review_status`, `reviewed_by`, `reviewed_at`, `review_notes` | Who decided and when |
| Approval / rejection | `approved_at`, `rejected_at`, `rejection_reason` | Explicit decision timestamps for audit and applicant messaging |
| Provisioning | `provisioned_tenant_id`, `provisioned_at` | Reference to the created tenant (set only after approval) |
| Forensics | `ip_address` (45), `user_agent` (255), `captcha_score` (DECIMAL 3,2) | Abuse investigation; 45 chars covers IPv6 |
| Email verification | `email_verify_token_hash` (CHAR 64), `email_verify_sent_at`, `email_verified_at` | **SHA-256 hash only** — never the plaintext token |
| Audit | `created_at`, `updated_at`, `deleted_at` | `deleted_at` = soft delete |

### 2.2 `nato_security_events`

Append-only abuse/security signal log for the registration funnel.

| Column | Purpose |
|--------|---------|
| `id` (BIGINT UNSIGNED PK) | identity |
| `event_type` (VARCHAR 40) | see `SecurityEventModel::TYPES` (12 types) |
| `ip_address` (45), `user_agent` (255) | source forensics; primary abuse-grouping key |
| `email` (190) | correlate an applicant across IPs |
| `registration_request_id` (BIGINT UNSIGNED, **FK**) | nullable — blocked attempts are logged even when no request row is created |
| `reason` (VARCHAR 255) | human-readable cause, e.g. "captcha score 0.10 < 0.50" |
| `metadata` (TEXT) | JSON payload (provider responses, thresholds hit) |
| `created_at` | time-series ordering |

No `updated_at`, no soft delete — records are **immutable**.

---

## 3. Indexes

### `nato_school_registration_requests`
| Index | Columns | Optimizes |
|-------|---------|-----------|
| PRIMARY | `id` | — |
| UNIQUE `reference_code` | `reference_code` | lookup by public ref; guarantees uniqueness |
| UNIQUE `email_normalized` | `email_normalized` | **hard duplicate guard at the DB level** |
| `status_created_at` | `status`, `created_at` | the super-admin queue: pending, ordered by date (composite = single index scan) |
| `review_status` | `review_status` | filter by review outcome |
| `created_at` | `created_at` | date-range reporting |
| `school_name_normalized` | `school_name_normalized` | duplicate detection + search by school name |
| `phone_normalized` | `phone_normalized` | duplicate detection + search by phone |
| `website_normalized` | `website_normalized` | duplicate detection |
| `admin_email` | `admin_email` | collision check against prospective logins |
| `ip_address` | `ip_address` | abuse investigation by source |
| `provisioned_tenant_id` | `provisioned_tenant_id` | reverse lookup "which request created this tenant?" |

### `nato_security_events`
| Index | Columns | Optimizes |
|-------|---------|-----------|
| PRIMARY | `id` | — |
| `ip_address_created_at` | `ip_address`, `created_at` | **auto-block evaluation** — count events per IP in a time window |
| `event_type_created_at` | `event_type`, `created_at` | reporting — volume per signal type over time |
| `email` | `email` | correlate abuse by applicant |
| `registration_request_id` | `registration_request_id` | all signals for one request |

Composite ordering is deliberate: the leading column is the equality filter and
the trailing column is the range/sort, so each query is one index range scan.

---

## 4. Relationships

| From | To | Type | On delete |
|------|----|------|-----------|
| `nato_security_events.registration_request_id` | `nato_school_registration_requests.id` | FK `fk_secevent_regreq` | **SET NULL** |

**Only one foreign key exists in this feature.** `SET NULL` (not CASCADE) is
deliberate: if a request row is ever purged, the security signal must survive —
deleting abuse evidence because the request was removed would defeat the purpose
of the log. *Verified behaviourally: deleting the parent left the event row with
a NULL reference.*

---

## 5. Design decisions and rationale

**Why no FK to `nato_tenants` (`provisioned_tenant_id` is a plain column).**
The task mandates that registration requests stay completely isolated from
tenant data until approval. A FK would create a hard schema dependency between
a public, bot-exposed table and the tenant root (which carries 51 incoming FKs).
Keeping it a plain column means: the registration table can be archived or
truncated independently, bot volume can never impact tenant integrity, and no
lock contention is introduced on `nato_tenants`. Referential correctness is
enforced by the provisioning service at approval time, not by the schema.

**Why no FK on `reviewed_by`.** Same isolation principle — `nato_users` is
tenant-scoped data. A reviewer is a super-admin whose account may later be
deactivated or removed; the historical record of *who approved* must not be
destroyed or block that operation.

**Why `email_normalized` is UNIQUE rather than `email`.** Application-layer
duplicate checks are racy under concurrent submissions. A DB-level unique index
on the normalized form is the only guarantee that the same address cannot
create two requests, regardless of casing or whitespace.

**Why separate `nato_security_events` from `nato_audit_logs`.** Abuse detection
requires high-volume writes and fast time-window aggregation per IP to drive
auto-blocking. Mixing that traffic into the business audit trail would bloat and
slow it. Business lifecycle events (approved/rejected) are still written to
`nato_audit_logs` — which already records IP and user-agent — so the human audit
trail stays complete.

**Why soft delete on requests but not on events.** Requests may need to be
"removed" from the queue while their abuse/audit evidence is retained → soft
delete. Security events are an append-only log; mutation or deletion would
undermine their evidentiary value.

**Why the token is stored hashed.** `email_verify_token_hash` mirrors the
existing password-reset and remember-me pattern established in E018: a leaked
DB row must not yield a usable live token.

**Why TEXT for `metadata` instead of native JSON.** Matches the existing project
convention (`nato_saved_views.filters` stores JSON in TEXT) and keeps
compatibility across MySQL configurations.

**Why `VARCHAR` for `status`/`event_type` instead of `ENUM`.** The project uses
VARCHAR + application constants elsewhere; ENUM changes require DDL on every new
state, which is exactly the kind of migration churn to avoid on a live system.
The allowed values are enforced by model validation (`in_list[...]`) and the
`STATUSES` / `TYPES` constants.

---

## 6. Naming & convention compliance

| Convention | Applied |
|-----------|---------|
| `nato_` table prefix | ✅ both tables |
| Migration file `YYYY-MM-DD-HHMMSS_ClassName.php` | ✅ `2026-07-18-090001_…`, `2026-07-18-090002_…` |
| `namespace App\Database\Migrations`, extends `Migration`, `up()`/`down()` | ✅ |
| `$this->forge->addField([...])` array style with `constraint`/`unsigned`/`null` | ✅ matches `CreateNatoSavedViews` |
| Model: `namespace App\Models`, extends `CodeIgniter\Model`, `$returnType='array'` | ✅ |
| Constants as `public const` on the model (as in `ProgressNoteModel::TYPES`) | ✅ |
| JSON stored as TEXT | ✅ |

---

## 7. Constants (single source of truth)

Defined on the models so no string is hardcoded elsewhere in the project.

- `SchoolRegistrationRequestModel`: `STATUS_DRAFT|PENDING|EMAIL_PENDING|APPROVED|REJECTED|CANCELLED|PROVISIONED`, `STATUSES` (labels), `TERMINAL_STATUSES`, `REVIEW_PENDING|APPROVED|REJECTED`, `REVIEW_STATUSES`.
- `SecurityEventModel`: 12 `TYPE_*` constants, `TYPES` (labels), `ABUSE_TYPES`.

Verified: `STATUSES` covers all 7 statuses; `TERMINAL_STATUSES` and
`ABUSE_TYPES` are strict subsets of their label maps.

---

## 8. Verification performed

- DDL executed successfully in a throwaway database (`natopera_v11_verify`, since dropped).
- All 12 + 5 indexes created as designed, including the composites.
- `email_normalized` UNIQUE **rejected a duplicate** (MySQL error 1062).
- FK `SET NULL` verified: deleting the parent request left the security event intact with a NULL reference.
- Both models load and were inspected by reflection (table, returnType, soft-delete, timestamps, 33/7 allowed fields, 12/4 validation rules, casts, constants).
- `natopera` itself was **not modified** — still 86 tables; see the delivery report for the migration-runner blocker.
