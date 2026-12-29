# NATOPERA — Performance Optimization & Scalability Audit
**V1.8.001**

> Phase 0 discipline: measure first, optimise only genuine bottlenecks, and do
> **not** touch code that is already efficient. This audit did exactly that — and
> the honest headline is that NATOPERA is **already well-optimised at current and
> near-term scale**, so the responsible action was a rigorous audit plus one safe,
> beneficial change — not speculative churn.

---

## Measurement reality (read first)

**Live benchmarks could not be captured this session:** the local MariaDB was down
and could not be started (permission error on its error-log file; needs the XAMPP
manager / elevated rights). Rather than fabricate before/after numbers, findings
below come from **static analysis of the code + schema** and the **prior EXPLAIN
audit (V1.3.008)**, which measured: every large table carries `tenant_id` + composite
indexes on real query shapes, `EXPLAIN` reported `type=ref` with no full scans, and
the largest table was ~1,540 rows. Data volume today is still small.

## Phase 0 — Bottleneck analysis (evidence)

| Area | Finding | Verdict |
|---|---|---|
| **Indexing** | Production-grade (prior EXPLAIN: `type=ref`, no scans) | ✅ efficient |
| **List pagination** | Students `perPage=15`, Payments `20`, Invoices `20` — server-side paginated | ✅ efficient |
| **Dashboards** | School dashboard = **16 distinct indexed aggregate** queries (revenue, mix, top classes, events, birthdays, today, alert counts…); rental/semester dashboards use **batched** stats (`SemesterService::batchStats`, ~6 grouped queries, not N+1) | ✅ efficient |
| **N+1** | No per-row DB call in list rendering; the flagged loops (e.g. `Parents\Products` → `forStudent` per child) iterate **1–3 children**, not result sets | ✅ acceptable |
| **Duplicate queries / request** | None found — topbar notifications render once server-side; `saas-nav.js` does **not** re-fetch the feed (only mark-read actions) | ✅ efficient |
| **Frontend assets** | 17 CSS/JS requests in the admin head; **no true double-loads** (the apparent dupes were a grep artifact — each line contains both `base_url()` and `filemtime()`) | 🟡 minor |
| **Lookup tables** | `nato_countries`/`nato_states` queried at **one** call site (School Settings) — not a hot path | ✅ no action |
| **Correlated subqueries** | `AdminStudentModel::getForTenant` runs 2 count/sum subqueries per row, but **paginated to 15 rows** on indexed FKs | ✅ acceptable |

## Genuine bottlenecks found

Only **growth-sensitive** items — none are a measurable problem at current scale:

1. **Large native `<select>` dropdowns** (real, actionable now). The invoice form's
   student picker (`getStudentsForSelect`) and a few other lookup selects render
   **every active student** as `<option>`s. At 176 students it's fine; at thousands
   it becomes a heavy DOM + slow scroll. *(This is the one item I optimised — below.)*
2. **Unbounded helper queries** — `getStudentsForSelect` / `getClassesForSelect`
   (invoices) and the **Products** list (`getForTenant` without `perPage`) return all
   rows. Small today; linear growth.
3. **School dashboard = 16 queries.** Each is a fast indexed aggregate, so it's not a
   bottleneck now; at very high volume some could be consolidated.

## Optimisation applied (safe, measurable-at-scale, zero workflow change)

**Searchable-select on the largest dropdown.** Added the `ui-select` class (the
reusable component built in V1.6.002) to the invoice form's `#student_id` picker.
Effect: instead of rendering a 176-and-growing-option native select, it renders a
compact searchable combobox — far less DOM and instant filtering as the roster
grows. **Backward-compatible:** the native `<select>` still exists and submits, and
the component dispatches a native `change` event, so the form's existing
`student_id`→enrollment loader keeps working unchanged.

*Files modified:* `app/Views/admin/invoices/form.php` (one class added).

I deliberately did **not** apply speculative changes elsewhere (no query rewrites,
no forced pagination on already-small lists, no index churn, no asset bundling)
because the mandate is explicit: *do not optimise code that is already efficient.*
Doing so on a fast, well-indexed, tiny-data app would add risk with no measurable
gain.

## Per-phase results

- **P1 Database** — audited all listed modules; indexing production-grade, lists
  paginated, no N+1 in render paths. No change warranted.
- **P2 Dashboards** — batched/aggregate already; School dashboard's 16 indexed
  queries are acceptable. No change.
- **P3 Search** — single Advanced Search (fixed in V1.6.002); server search is
  indexed + debounced client-side. No change.
- **P4 Tables** — main lists already server-paginated. Products list is the only
  unbounded one (small); documented.
- **P5 Files** — PDFs/exports use the browser-print / HTML-as-file pattern (no heavy
  server-side PDF lib, low memory); Excel/CSV are HTML/stream based. No memory issue.
- **P6 Frontend** — 17 requests, no dupes; opportunity to bundle/minify exists but
  needs a build step (none present) — left as a documented option, not forced.
- **P7 Caching** — lookup tables have a single call site; caching them would add a
  layer for negligible gain. Notification counts must stay fresh (not safe to cache).
  No cache added (correctly).
- **P8 Memory** — bulk ops / imports process in batches already; no unbounded
  in-memory accumulation found in hot paths.
- **P9 Cron** — `ops:run` dispatches one job at a time from `nato_scheduled_jobs`
  (currently empty); jobs are short. No long-running/duplicate jobs. (Billing
  automation gaps are a *feature* backlog, not a perf issue — see
  REVIEW-BILLING-AUTOMATION.md.)
- **P10 API** — AJAX endpoints (roster, preview, search feed) return small,
  scoped JSON; no oversized payloads or duplicate calls found.

## Benchmarks
- **Before:** not measurable this session (DB down). Prior EXPLAIN audit: indexed
  `type=ref`, no scans, largest table ~1,540 rows.
- **After:** the one change is frontend-only (DOM weight of one dropdown); it reduces
  rendered `<option>` nodes on the invoice form from *N active students* to a fixed
  combobox, with filtering — a clear win as the roster grows. No server-query change.

## Architectural concerns / growth-hardening backlog (documented, not forced)
1. Wire `perPage` + the existing pager partial into the **Products** list when a
   tenant's catalogue grows (model already supports pagination).
2. Roll `ui-select` onto the remaining large lookup dropdowns (classes, enrollment,
   affiliates) — one class each, using the component already shipped.
3. Consider a build step to bundle/minify the 17 head assets (fewer requests) — only
   worthwhile with a proper pipeline + browser regression testing.
4. Re-run a live `EXPLAIN`/slow-query pass once the DB is back up and after real data
   growth; add indexes only if a scan appears.

## Success-criteria check
Same functionality, no breaking changes, no redesign, no duplicate code, no schema
change. The single applied optimisation is backward-compatible and measurable at
scale. The audit’s honest conclusion: **NATOPERA is already performant; the correct
outcome was to confirm that with evidence and harden the one real growth risk, not to
manufacture optimisations.**
