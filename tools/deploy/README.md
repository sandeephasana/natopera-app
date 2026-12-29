# NATOPERA — Deployment Tooling

Safe, verifiable, no-Git deployment for GoDaddy cPanel.

## Why this exists

The recurring `Unknown column 'o.class_id'` production error was traced to a
deployment archive built from a **downloaded production copy** instead of from
working source. That archive (`app.zip`) was byte-identical to production and
carried `Controllers/Admin/Classes-old.php`, which contains:

```sql
SELECT ... FROM nato_orders o
WHERE o.class_id = ? AND o.student_id = ? ...      -- nato_orders has no class_id
```

Every deploy re-installed it, so each fix appeared to "come back". The bad SQL
sits behind an `if ($due <= 0)` fallback, so it only fires once some student in
the class reaches a zero balance — which is why failures arrived days after a
seemingly successful deploy.

This tooling makes that failure structurally impossible.

## The invariant being protected

```
nato_orders.enrollment_id  ->  nato_enrollments.id
nato_enrollments.class_id  ->  nato_classes.id
nato_classes.semester_id   ->  nato_semesters.id
```

`nato_orders` has **no** `class_id` and **no** `semester_id`. The only route
from an order to a class is through `enrollment_id`.

## Files

| File | Purpose |
|---|---|
| `build-deploy.sh` | Orchestrator. The only command you run. |
| `guard-orders-class-id.php` | Alias-aware `nato_orders.class_id` detector |
| `guard-schema.php` | Read-only DB relationship assertions |
| `verify-remote.php` | Post-upload integrity check (MISSING / EXTRA / MISMATCH) |

Output goes to `dist/` at the project root. Nothing here ever writes inside
`app/`, and nothing ever deletes.

## Why the SQL guard is not a grep

`o.class_id` is **legitimate** in this codebase — these tables are also aliased
`o` and genuinely own a `class_id` column:

- `nato_class_session_overrides`
- `nato_enrollments`
- `nato_attendance`
- `nato_classes`

A plain `grep o.class_id` flags 4 correct lines in `app/` and gets switched off
within a week. The guard resolves the alias instead.

Resolution is **query-scoped, not file-scoped**, because
`app/Controllers/Admin/Calendar.php` binds `o` to both families in one file:

```
line  994 : nato_orders o
line 1662 : nato_class_session_overrides o
line 1736 : nato_class_session_overrides o
```

File-scoped resolution would mark `o` "safe" for the whole file and miss a real
bug near line 994. Each `<alias>.class_id` is therefore resolved against the
**nearest preceding binding** of that alias.

Four violation forms are detected:

| Form | Example |
|---|---|
| aliased builder | `->where('o.class_id', $id)` after `table('nato_orders o')` |
| aliased raw SQL | `FROM nato_orders o ... WHERE o.class_id = ?` |
| literal | `nato_orders.class_id` |
| bare builder | `->where('class_id', …)` on a builder rooted at `nato_orders` |

Files where one alias is bound to both families are reported under **REVIEW**.
That is informational, not a failure.

## Build

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/hrmodule
./tools/deploy/build-deploy.sh
```

Options:

```bash
./tools/deploy/build-deploy.sh --skip-db      # skip DB guard (MySQL offline)
PHP_BIN=/usr/bin/php8.2 ./tools/deploy/build-deploy.sh
```

PHP is auto-detected (requires >= 8.0; the XAMPP 7.4 CLI is rejected).
`PHP_BIN` overrides detection.

### Pipeline

```
[1/6] provenance     refuse to build if app/ contains production markers
[2/6] SQL guard      alias-aware scan of app/
[3/6] schema guard   read-only assertions against the live DB
[4/6] staging        clean copy with exclusions, verified empty
[5/6] SQL guard      re-run against exactly what will ship
[6/6] manifest+zip   SHA-256 per file, uniquely named archive
```

**Fails closed.** Any guard failure means no archive is produced.

### Exclusions

`*-old.php` · `*-old/` · `Views-old/` · `__MACOSX/` · `.DS_Store` · `*.zip`
`*.bak` · `*~` · `*.orig` · `*.rej` · `Tmp*.php` · `*-copy.php` · `*-backup.php`
`backup/` · `backups/` · `*backup*/` · `bkp/` · `*-bkp/` · `* 2.*` · `* copy.*` · `.git/`

### Provenance tripwire

The build **refuses to run** if `app/` contains `Views-old`, `__MACOSX`, or
`Controllers/Admin/Classes-old.php`. Those only appear in production-derived
trees. If this fires, do not work around it — find out why working source looks
like a download.

## Deploy

1. Build. Note the archive name and SHA-256.
2. cPanel → File Manager → project root (`public_html`).
3. Back up the current `app/` folder (compress it, download it, keep it
   **outside** the project directory).
4. Delete the existing `app/` folder.
5. Upload `natopera-app-deploy-YYYY-MM-DD-HHMM.zip`.
6. Extract in place. It expands to `app/` plus `MANIFEST.txt`.
7. Delete the uploaded `.zip` from the server.
8. Verify (below).

Never rename the archive to `app.zip`. The unique timestamped name is what
tells you which build is live.

## Verify after upload

```bash
cd ~/public_html
php tools/deploy/verify-remote.php MANIFEST.txt
```

Reports:

| Class | Meaning |
|---|---|
| **MISSING** | in manifest, absent on server — a newly created file never uploaded |
| **EXTRA** | on server, not in manifest — stale leftovers such as `Classes-old.php` |
| **MISMATCH** | present, different bytes — partial or overwritten upload |

Exit 0 = exact match.

If the host gives you no shell, set `ALLOW_WEB = true` and a long random
`WEB_TOKEN` in `verify-remote.php`, visit
`https://your-site/tools/deploy/verify-remote.php?token=…`, then **delete the
file from the server immediately**. CLI is strongly preferred.

## Rules

1. Build **only** from `app/`. Never from `app-live/`, a backup, or a download.
2. Never name a deployment archive `app.zip`.
3. Never leave `*-old.php` beside a live file in a PSR-4 directory —
   `Classes-old.php` declares `class Classes` in `App\Controllers\Admin`, the
   same FQCN as the real controller. It is inert under PSR-4, but
   `composer.json` sets `"optimize-autoloader": true`; if
   `composer dump-autoload -o` ever runs there, the duplicate FQCN resolves by
   filesystem scan order. Back up outside the app tree.
4. Deploy the whole `app/` tree. Never a subdirectory — that produced the
   6-Aug incident where new Views ran against 7-June controllers.
5. Always run `verify-remote.php` after uploading.
