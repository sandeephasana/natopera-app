# Celebrations v1.2.0 — Production deployment checklist

Operator checklist. Source of truth for conditions and evidence: `CELEBRATIONS-RELEASE-GATE.md`.
Nothing here has been executed against production. Tick boxes as you go; keep the completed sheet with the backup.

Legend: ☐ not started · ☑ done · ✗ failed (stop and roll back)

## 0. Go / no-go gate (all required before step 1)

- ☐ `CELEBRATIONS-RELEASE-GATE.md §9` conditions reviewed; finance-alert policy decision recorded (A as shipped / B).
- ☐ PayPal sandbox capture test executed by an authorised buyer and recorded in `CELEBRATIONS-PAYPAL-SANDBOX-TEST.md §6` → PASS.
- ☐ Maintenance contact available for 30 minutes after the upload (no downtime expected; pages keep working whichever lands first).

## 1. Backup (production host)

- ☐ Database: `mysqldump --single-transaction --routines --triggers <db> > pre-v1.2.0-$(date +%F-%H%M).sql` and verify size > 0 and `tail -1` shows `-- Dump completed`.
- ☐ Files: copy the 28 modified files listed in `CELEBRATIONS-MANIFEST.sha256` (section "MODIFIED") to `backup/pre-v1.2.0/` preserving paths.
- ☐ Record the current `SELECT MAX(id) FROM nato_notifications;` and `SELECT COUNT(*) FROM nato_payments;` (baseline for the post-deploy comparison).

## 2. Database pre-check (read-only)

- ☐ `mysql -u <user> -p <db> < database_migration/74_celebrations_precheck.sql`
- ☐ Every row verdict is `OK` or `INFO`; checkpoint 1 shows MySQL 5.7+/8.0 or MariaDB 10.2+; 2–5 are OK (InnoDB, FK targets INT UNSIGNED PKs); 9 is OK.
- ☐ Any `FAIL` → stop; do not continue. Any `REVIEW` → confirm with the DBA before continuing.

## 3. Controlled SQL application

- ☐ Dry run: load the production dump into a throwaway database and apply `database_migration/74_celebrations.sql` there first; confirm `SHOW CREATE TABLE nato_celebrations` shows 19 columns, `uq_celebration_dedupe`, 4 `KEY`, 4 `CONSTRAINT … ON DELETE CASCADE`.
- ☐ Apply to production: `mysql -u <user> -p <db> < database_migration/74_celebrations.sql`
- ☐ Verify: `SHOW CREATE TABLE nato_celebrations\G` (as above); `SELECT COUNT(*) FROM migrations WHERE version='2026-10-23-100001';` → 1; `SELECT COUNT(*) FROM nato_celebrations;` → 0.
- ☐ Never run `spark migrate` on this database (TECH-DEBT D1); the SQL already records the migration row.

## 4. Full file upload (new files first)

- ☐ Upload the 8 **NEW** files from `CELEBRATIONS-MANIFEST.sha256`: `app/Services/CelebrationService.php`, `app/Helpers/celebrate_helper.php`, `app/Views/partials/celebrate.php`, `app/Controllers/Celebrations.php`, `public/assets/js/celebrate.js`, `public/assets/css/celebrate.css`, `app/Database/Migrations/2026-10-23-100001_CreateNatoCelebrations.php`, `database_migration/74_celebrations.sql`.
- ☐ Upload the 28 **MODIFIED** files from the manifest.
- ☐ On the server, in the application root: `shasum -a 256 -c CELEBRATIONS-MANIFEST.sha256` (upload the manifest too) → every line `OK`. Any `FAILED` → re-upload that file before continuing.
- ☐ Permissions unchanged (same owner/mode as neighbouring files); `writable/` untouched.
- ☐ If an opcode cache is enabled (OPcache with `validate_timestamps=0`), reset it (restart PHP-FPM / `opcache_reset`).

## 5. Smoke tests (no money moved)

- ☐ `curl -si https://application.natopera.com/celebrate/pending` → `401` with JSON body.
- ☐ `curl -si -X POST https://application.natopera.com/celebrate/ack` → `403`.
- ☐ `curl -sI https://application.natopera.com/assets/js/celebrate.js` and `…/assets/css/celebrate.css` → `200`.
- ☐ Sign in as a school admin: dashboard loads; view-source contains `NATO_CELEBRATE`; browser console has no errors; bell badge count unchanged from before.
- ☐ Signed in, open `https://application.natopera.com/celebrate/pending?boot=1` → JSON `{"celebrations":[],"alerts":[],"unread":<n>,"max_id":<n>}`.
- ☐ Sign in as one student and one parent (test accounts): dashboards load, no console errors, no unexpected celebration.
- ☐ `grep -c "CelebrationService\|celebrate_boot" writable/logs/log-$(date +%Y-%m-%d).log` → 0 (note: the log date follows the app timezone).
- ☐ Baseline comparison: `SELECT COUNT(*) FROM nato_payments;` unchanged; `SELECT MAX(id) FROM nato_notifications;` unchanged by the smoke tests themselves.

## 6. Post-deployment verification (first business day)

- ☐ A genuinely pending manual payment approved by finance → approver sees one "Payment verified successfully." burst with the outstanding balance; `nato_celebrations` has one `payment_verified` row per student/parent and one `payment_approved` row for the approver; the payer's next sign-in shows one full-screen panel, once.
- ☐ First real online payment observed by a human against `CELEBRATIONS-PAYPAL-SANDBOX-TEST.md §4` expectations (settles once, celebrates once, replay does nothing).
- ☐ `SELECT level, COUNT(*) FROM nato_celebrations GROUP BY level;` and `SELECT COUNT(*) FROM nato_celebrations WHERE acknowledged_at IS NULL AND created_at < NOW() - INTERVAL 1 DAY;` reviewed (unacknowledged backlog should be small; rows expire after 14 days).
- ☐ Error log reviewed for `CelebrationService` entries for 24 h → none.
- ☐ Feature announced to schools only after this section is complete.

## 7. Rollback (any time; no other data affected)

- ☐ `DROP TABLE IF EXISTS nato_celebrations;`
- ☐ `DELETE FROM migrations WHERE version='2026-10-23-100001';`
- ☐ Restore the 28 modified files from `backup/pre-v1.2.0/` and delete the 8 new files (or leave the code: without the table every page still renders and only logs).
- ☐ Reset OPcache if applicable; re-run smoke tests 5.1–5.4 (the celebrate endpoints will then 404, which is correct after rollback).
- ☐ Record the reason and the time in the deployment log.
