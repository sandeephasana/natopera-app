# NATOPERA Design System — Official ds-* Class Reference

> **Single source of truth:** every `ds-*` class is defined **once**, in
> [`public/assets/css/components.css`](public/assets/css/components.css).
> Tokens live in [`theme.css`](public/assets/css/theme.css) (light) and
> [`dark-theme.css`](public/assets/css/dark-theme.css) (dark overrides).
> No other stylesheet may define a `ds-*` rule. View `<style>` blocks may add
> *contextual layout overrides* on ds- classes (documented below) but never colors.
>
> Generated from a full application audit — 2026-07-17. Updated for the
> **v1.0 RC1** release: every previously-undefined `ds-*` class is now defined —
> the vocabulary is complete and there are **zero broken classes** in the app.

**Status legend:**
✅ active (used in views) · 🔄 dynamic (emitted via `ds-badge-<?= $status ?>`) ·
💤 defined but unused · ✳️ added in RC1 (was undefined, now resolved)

---

## Layout

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-page` | 💤 | 0 | Page wrapper |
| `ds-page-hd` | 💤 | 0 | Page header row |
| `ds-page-title` | ✅ | 16 | Page `<h1>` style |
| `ds-page-sub` | 💤 | 0 | Page subtitle |
| `ds-section-label` | 💤 | 0 | Uppercase section eyebrow |
| `ds-hr` | 💤 | 0 | Token-colored divider |
| `ds-scroll` | 💤 | 0 | Themed thin scrollbar |
| `ds-bg-page` / `ds-bg-card` / `ds-bg-card-2` | 💤 | 0 | Background utilities |
| `ds-border` / `ds-border-t` / `ds-border-b` | 💤 | 0 | Border utilities |
| `ds-text-primary` `-secondary` `-muted` `-accent` `-success` `-warning` `-danger` | 💤 | 0 | Text-color utilities (7) |
| `ds-grid` `ds-grid-2` `ds-grid-3` `ds-grid-4` `ds-grid-span-2` | ❌ | 21 | **Undefined** — only in affiliate_billing/school_payments |
| `ds-pre-wrap` | ❌ | 1 | **Undefined** |

## Navigation

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-toolbar` | ✅ | 8 | Action bar above content |
| `ds-filter-bar` | ✅ | 10 | Filter/search row |
| `ds-pager` | ✅ | 1 | Pagination container (legacy `ds-pagination` migrated to this in RC1) |
| `ds-pager-btn` | ✅ | 1 | Pagination button (`.active` state) |

## Cards

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-card` | ✅ | 317 | Card surface (`.ds-card + .ds-card` auto-stacks 16px) |
| `ds-card-hd` | ✅ | 228 | Card header |
| `ds-card-bd` | ✅ | 44 | Card body (20px padding) |
| `ds-card-hd-meta` | ✅ | 1 | Right-aligned header meta (legacy `ds-card-actions` migrated here) |
| `ds-card-title` | ✳️ | 13 | Heading element inside `.ds-card-hd` (resets UA heading styles) |
| `ds-card-subtitle` | ✳️ | 2 | Muted subtitle inside a card header |
| `ds-card-lg` | 💤 | 0 | Large-radius card |
| `ds-profile-card` | 💤 | 0 | Hover-lift profile card |
| ~~`ds-card-header` `ds-card-body` `ds-card-actions` `ds-card-bordered` `ds-card-kpi`~~ | — | 0 | Migrated in RC1 → `ds-card-hd` / `ds-card-bd` / `ds-card-hd-meta` / (plain card) / `ds-kpi` |

## Tables

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-tbl` | ✅ | 16 | Table wrapper (styles inner `table/th/td`, row hover, `tr.clickable`). RC1: a `.ds-tbl` nested in a `.ds-card` inherits the card chrome (no double border) |

## Buttons

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-btn` | ✅ | 72 | Primary gradient button (accent) |
| `ds-btn-ghost` | ✅ | 26 | Outline/secondary button |
| `ds-btn-danger` | ✅ | 4 | Destructive button |
| `ds-btn-info` | 💤 | 0 | Info button |
| `ds-btn-sm` / `ds-btn-xs` | ✅ | 51 / 4 | Size modifiers |
| ~~`ds-btn-primary` `ds-btn-secondary` `ds-btn-success`~~ | — | 0 | Migrated in RC1 → `ds-btn` (primary) / `ds-btn-ghost` (secondary). `ds-btn` *is* the primary style |

## Forms

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-field` | ✅ | 17 | Field wrapper (margin). Legacy `ds-form-group` migrated here in RC1 |
| `ds-label` | ✅ | 17 | Uppercase field label |
| `ds-input` | ✅ | 26 | Text input |
| `ds-input-sm` | ✳️ | 8 | Small/compact input (filter bars) |
| `ds-select` | 💤 | 0 | Select (styled with `ds-input` group) |
| `ds-textarea` | 💤 | 0 | Textarea (vertical resize) |

## Modals

DS pattern: `.ds-modal-bg` (overlay, toggled with `.open`) → `.ds-modal` (dialog) → `.ds-modal-title` / `.ds-modal-note` / `.ds-modal-footer`. Driven by [`partials/ds_modal_js.php`](app/Views/partials/ds_modal_js.php): `data-modal-open="<id>"` opens, `data-modal-close` / backdrop-click / Esc closes. Include the partial once per page that uses modals.

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-modal-bg` | ✅ | 10 | Overlay backdrop (`.open` shows) |
| `ds-modal` | ✅ | 5 | Dialog box |
| `ds-modal-title` | ✅ | 6 | Dialog title (also styles a nested `<h5>`) |
| `ds-modal-close` | ✳️ | 6 | Header close (×) button |
| `ds-modal-lg` | ✳️ | 2 | Wider (640px) dialog modifier |
| `ds-modal-footer` | ✅ | 5 | Dialog action row |
| `ds-modal-note` | 💤 | 0 | Dialog helper text |
| ~~`ds-modal-dialog` `ds-modal-header` `ds-modal-body`~~ | — | 0 | Migrated in RC1 → `ds-modal` / `ds-modal-title` / (plain wrapper) |

## Alerts

Flash-message banner. Colors reuse the semantic state tokens.

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-alert` | ✳️ | 10 | Base alert (neutral) |
| `ds-alert-success` | ✳️ | 5 | Success banner |
| `ds-alert-warning` | ✳️ | 0 | Warning banner |
| `ds-alert-danger` | ✳️ | 5 | Error banner |
| `ds-alert-info` | ✳️ | 0 | Info banner |

## Badges

Base anatomy comes from `.ds-badge, [class^="ds-badge-"], [class*=" ds-badge-"]` —
**every variant is standalone-safe** (no base class required). Views may emit
`class="ds-badge-<?= $row['status'] ?>"` directly. Add new statuses to the matching
token group in components.css — never in a view.

| Class | Status | Uses | Token group |
|---|---|---:|---|
| `ds-badge` | ✅ | 137 | base anatomy |
| `ds-badge-success` | ✅ | 17 | success |
| `ds-badge-warning` | ✅ | 15 | warning |
| `ds-badge-danger` | ✅ | 17 | danger |
| `ds-badge-info` | ✅ | 5 | info |
| `ds-badge-muted` | ✅ | 7 | muted |
| `ds-badge-accent` | 💤 | 0 | accent |
| `ds-badge-secondary` | ✅ | 6 | muted (alias) |
| **Status variants** (dynamic, 50 emit sites; live DB values in bold) | | | |
| **`-paid`** `-approved` **`-present`** **`-active`** `-completion` `-notified`✅ `-sub-active` | 🔄 | | success |
| **`-pending`** **`-late`** `-pending_approval` `-pending_verification`✅ `-disputed` `-planning` `-achievement` `-elite` `-holiday`✅ | 🔄 | | warning |
| **`-overdue`** **`-absent`** `-rejected`✅ `-suspended` `-dropped` `-expired` `-revoked` `-streak`✅ `-sub-expired` | 🔄 | | danger |
| **`-partial`** `-partially_paid` `-excused` `-review`✅ `-open` `-manual` `-participation` `-new`✅ `-default` **`-completed`** | 🔄 | | info |
| **`-inactive`** **`-cancelled`** `-refunded` `-custom` `-free` `-sub-cancelled` | 🔄 | | muted |
| `-plan`✅ `-essential` `-auto_hourly` `-auto_weekly` `-auto_monthly` | 🔄 | | accent |
| `-premium` `-excellence` | 🔄 | | pink |
| **Companions** (shape from base rule, color from paired status class) | | | |
| `ds-badge-es` | ✅ | 1 | enrollment-status companion ([student/profile.php](app/Views/student/profile.php)) |
| `ds-badge-status` | ✅ | 1 | slot mini-badge, view-defined layout override ([rental_schedules](app/Views/admin/rental_schedules/index.php)) |

**Documented contextual overrides** (layout only, colors stay global):
- [reports_calendar.php](app/Views/admin/reports_calendar.php) — `.ds-badge-holiday` block layout in calendar cells, hidden on mobile
- [rental_schedules/index.php](app/Views/admin/rental_schedules/index.php) — `.ds-badge-status` uppercase mini badge; `.ds-badge-status.ds-badge-active` intentionally **info** (occupied ≠ success)

## Components (widgets)

| Class | Status | Uses | Purpose |
|---|---|---:|---|
| `ds-kpi` | ✅ | 206 | KPI stat card |
| `ds-kpi-grid` / `ds-kpi-ic` / `ds-kpi-val` / `ds-kpi-lbl` / `ds-kpi-sub` | 💤 | 0 | KPI internals (views use `ds-kpi` with inline-styled children) |
| `ds-empty` | ✅ | 80 | Empty-state block |
| `ds-avatar` | 💤 | 0 | Avatar circle |
| `ds-drawer` / `-hd` / `-title` / `-body` / `-ft` | 💤 | 0 | Slide-in drawer (`.open` state) |
| `ds-seg` / `ds-seg-opt` | 💤 | 0 | Segmented control |
| `ds-note` | 💤 | 0 | Inline note box |
| `ds-progress` / `ds-progress-bar` | ✳️ | 4 | Progress track + gradient fill (set `width` inline) |
| `ds-link` | ✳️ | 6 | Accent inline link |
| `ds-help` | ✳️ | 4 | Small field hint text |
| `ds-dl` | ✳️ | 2 | Two-column definition list (`<dl>`) |
| `ds-pre-wrap` | ✳️ | 1 | Wrapping `<pre>` for bank/instruction text |
| ~~`ds-empty-state`~~ | — | 0 | Migrated in RC1 → `ds-empty` |
| **Grid utilities** `ds-grid` `ds-grid-2..4` `ds-grid-span-2` | ✳️ | 21 | Responsive grid (collapses to 2-up / 1-up) |

---

## Audit results — v1.0 RC1 (2026-07-17)

| Metric | Count |
|---|---:|
| **Total distinct ds-\* classes** (defined ∪ used) | **~160** |
| Defined in components.css | 141 |
| Used in application (static class attributes) | 61 |
| **Duplicate definitions** | **0** — components.css is the only definer; all multi-rule classes are additive (pseudo-classes, child selectors, state/color modifiers) |
| **Undefined / broken classes** | **0** — every class used in markup resolves. The lone apparent exception, `ds-badge-es`, is a shape-only companion that gets its anatomy from the `[class^="ds-badge-"]` base rule by design |
| Defined but unused | structural kit reserved for the ongoing migration + badge status variants reachable only via dynamic `ds-badge-<?= $status ?>` emit (**keep**) |

### RC1 resolution (was: 36 undefined across 7 files)

The `admin/affiliate_billing/*` + `admin/school_payments/*` files (built against a
Bootstrap-style vocabulary that never existed) were migrated to the real vocabulary,
and the genuine component gaps were filled in components.css. Nothing is broken now.

**Migrated (markup → real class):** `ds-card-header`→`ds-card-hd`, `ds-card-body`→`ds-card-bd`,
`ds-card-actions`→`ds-card-hd-meta`, `ds-table`→`ds-tbl`, `ds-btn-primary`→`ds-btn`,
`ds-btn-secondary`→`ds-btn-ghost`, `ds-btn-success`→`ds-btn`, `ds-empty-state`→`ds-empty`,
`ds-form-group`→`ds-field`, `ds-pagination`→`ds-pager`, `ds-page-btn`→`ds-pager-btn`,
`ds-modal-dialog`→`ds-modal`, `ds-modal-header`→`ds-modal-title`, `ds-modal-body`→plain wrapper,
`ds-card-bordered`/`ds-card-kpi`→plain card / `ds-kpi`.

**Added to the design system (real gaps, token-driven):** `ds-alert*`, `ds-progress`/`ds-progress-bar`,
`ds-grid`/`ds-grid-2..4`/`ds-grid-span-2`, `ds-card-title`, `ds-card-subtitle`, `ds-link`, `ds-help`,
`ds-dl`, `ds-input-sm`, `ds-modal-close`, `ds-modal-lg`, `ds-pre-wrap`, plus the `partials/ds_modal_js.php` driver.

### Recommended removals (deferred — not part of RC1)

Zero-use classes with no roadmap value (safe to delete from components.css):

- `ds-bg-page`, `ds-bg-card`, `ds-bg-card-2` — background utilities nobody adopted
- `ds-border`, `ds-border-t`, `ds-border-b` — border utilities nobody adopted
- `ds-hr`, `ds-note` — one-off utilities, unused
- `ds-btn-info` — unused button variant; semantic set is btn/ghost/danger

**Keep despite zero static uses:** all badge status variants (dynamic emit),
`ds-drawer*`, `ds-modal-bg/title/note`, `ds-seg*`, `ds-pager*`, `ds-kpi-*` internals,
`ds-avatar`, `ds-profile-card`, `ds-scroll`, `ds-page*`, `ds-field`, `ds-select`,
`ds-textarea`, `ds-text-*` — structural kit for the ongoing view migration.

### Rules going forward

1. New `ds-*` rules go in components.css **only**, colors via theme.css tokens **only**.
2. Views never define `.ds-*` selectors except documented layout-only contextual overrides.
3. New status badges: add the status name to the matching token group — never a per-view rule.
4. Before inventing a class name, check this reference — the Jul-4 module breakage came from guessing Bootstrap-style names.

## Palette & type change — 2026-11-23

Brand is now **light blue · black · gray**, typeface **EB Garamond** (was purple + Plus Jakarta Sans).

| Token | Light | Dark | Use |
|---|---|---|---|
| `--accent` | `#0ea5e9` | `#38bdf8` | highlights, icons, indicators, borders, progress |
| `--accent-2` | `#38bdf8` | `#7dd3fc` | lighter end of blue gradients |
| `--accent-light` | `#e0f2fe` | `rgba(14,165,233,.18)` | tint backgrounds (badges, active rows) |
| `--accent-text` | `#0369a1` | `#7dd3fc` | small blue text / links (readable on white) |
| `--accent-grad` | black `#111111 → #2b2f36` | deep blue `#0ea5e9 → #0369a1` | **primary buttons** and selected states (`.ds-btn`, `.ds-seg-opt.active`, `.ds-pager-btn.active`, nav Create button) |
| `--font` | `'EB Garamond', Garamond, 'Times New Roman', Georgia, serif` | — | `body { font-family: var(--font) }` in components.css; layouts load it from Google Fonts |

Rules applied by `_backup-2026-11-23-theme/apply-theme.php` (idempotent; originals kept beside it):
text purple → `#0369a1`; solid purple buttons → black; purple→purple 120–159° gradients → `var(--accent-grad)`;
violet/indigo → blue scale; pink → slate; teal → deep blue; navy/lavender neutrals → true grays; semantic
green/amber/red untouched. Dark mode keeps buttons visible by swapping `--accent-grad` to deep blue.
Standalone pages (auth, print, public forms) that do not load theme.css carry the literal black gradient.

### Follow-up (same day): type size, weight, KPI variety

- **+2px on every declared font size** (views, project CSS/JS; rem sizes → `calc(Xrem + 2px)`), applied by `_backup-2026-11-23-theme/apply-font-size.php` (guarded, one-shot). Bootstrap base bumped too in components.css: body 14→16px, `.btn`/`.form-control`/`.form-select` 14→16px, `small` 12→14px. Body weight 500 (EB Garamond 400 reads thin).
- **Categorical KPI palette** (blue-led, so neighbouring tiles differ): `blue` sky `#0284c7`/`#e0f2fe` · `purple` slot = royal `#2563eb`/`#dbeafe` (`--color-royal`) · `teal` slot = cyan `#0891b2`/`#cffafe` (`--color-cyan`) · `pink` slot = slate `#475569`/`#f1f5f9` · green/amber/red semantic. Former teal/indigo usages across the app were restored to cyan/royal from the originals.
- Nav rail: `--saas-rail-w` 84→96px, labels wrap to two lines instead of truncating.
