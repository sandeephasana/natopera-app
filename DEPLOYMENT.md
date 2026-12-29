# NATOPERA v1.0 — Deployment Guide

Step-by-step first production deployment. Assumes a Linux host (cPanel or
plain LAMP) with PHP 8.1+, MySQL 8, Composer 2, and shell access.
Complete [PRODUCTION-CHECKLIST.md](PRODUCTION-CHECKLIST.md) alongside this.

**Estimated time:** 60–90 minutes (first deploy), ~15 minutes for later updates.

---

## 0. Conventions

```
DEPLOY_DIR=/home/USER/natopera        # project root on the server
WEB_USER=www-data                     # web-server user (cPanel: your cPanel user)
DB=natopera
```

---

## 1. Server preparation

```bash
php -v                       # confirm 8.1+
php -m | grep -Ei 'intl|mbstring|mysqlnd|curl|openssl|json'   # all present
mysql --version              # 8.x
composer --version           # 2.x
```

Create the database and a least-privilege user:

```sql
CREATE DATABASE natopera CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'natopera_app'@'127.0.0.1' IDENTIFIED BY 'STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON natopera.* TO 'natopera_app'@'127.0.0.1';
-- For running migrations, temporarily also grant DDL, then revoke:
GRANT CREATE, ALTER, INDEX, DROP, REFERENCES ON natopera.* TO 'natopera_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

## 2. Project upload

Upload the accepted v1.0 build to `$DEPLOY_DIR` (git archive, rsync, or
cPanel file manager). **Exclude** `.env`, `writable/*` runtime files, and
optionally `vendor/` (rebuilt in step 3). Keep the root `.htaccess` and
`public/`.

```bash
rsync -av --exclude='.env' --exclude='writable/cache/*' \
  --exclude='writable/logs/*' --exclude='writable/session/*' \
  --exclude='vendor' ./build/ USER@server:$DEPLOY_DIR/
```

## 3. Composer install (production)

```bash
cd $DEPLOY_DIR
composer install --no-dev --optimize-autoloader
```

`--no-dev` omits PHPUnit/Faker; `--optimize-autoloader` builds a classmap.

## 4. Permissions

```bash
cd $DEPLOY_DIR
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod -R 775 writable public/uploads
chown -R $WEB_USER writable public/uploads
chmod 600 .env
```

## 5. Environment setup

```bash
cp .env.production.example .env
# edit .env — set every [REQUIRED] value (see ENVIRONMENT.md)
php spark key:generate           # writes encryption.key into .env
```

Also set in code (one-time, see [ENVIRONMENT.md](ENVIRONMENT.md) §2):
`Config/App::$forceGlobalSecureRequests = true`,
`Config/Cookie::$secure = true`.

## 6. Database

**Path A — fresh schema via migrations (new/empty database):**

```bash
php spark migrate            # applies all 21 CI4 migrations
```

**Path B — restore the accepted dataset (recommended for the initial
go-live, since v1.0 ships with an established schema + accepted data):**

```bash
mysql -u root natopera < natopera-v1.0.sql     # dump from the accepted build
php spark migrate                              # apply any pending migrations
```

Confirm:

```bash
php spark migrate:status     # every row shows a Migrated On / Batch
```

## 7. Seeding

Seeders live in `app/Database/Seeds/`:

- `DemoSchoolSeeder` — demo tenant/data for a **demo/trial** environment.
- `ProjectDataSeeder`, `ProjectImportSeeder` — data-bootstrap helpers.

For a **real customer** production instance, **do not seed demo data** —
onboard the real school through the app (Workflow 1). Seed only on a
demo/sandbox box:

```bash
php spark db:seed DemoSchoolSeeder      # demo/sandbox ONLY
```

## 8. Cache & optimization

```bash
php spark cache:clear
composer dump-autoload --optimize        # if not already done in step 3
```

Opcache is recommended (enable in `php.ini`: `opcache.enable=1`).

## 9. Cron

Add to the deploy user's crontab (`crontab -e`) — adjust the PHP path:

```cron
*/10 * * * *  cd /home/USER/natopera && /usr/bin/php spark ops:run            >> writable/logs/cron-ops.log 2>&1
15   2 * * *  cd /home/USER/natopera && /usr/bin/php spark subscriptions:remind >> writable/logs/cron-subs.log 2>&1
30   2 * * *  cd /home/USER/natopera && /usr/bin/php spark affiliate-billing:generate >> writable/logs/cron-billing.log 2>&1
0    3 * * *  cd /home/USER/natopera && /usr/bin/php spark search:reindex      >> writable/logs/cron-search.log 2>&1
0    4 * * 0  cd /home/USER/natopera && /usr/bin/php spark natopera:audit-cleanup >> writable/logs/cron-audit.log 2>&1
```

`affiliate-billing:generate` runs **daily**: it is idempotent and catches up every eligible month that has no invoice yet, so a missed run is repaired by the next one. Check it with `php spark affiliate-billing:generate --dry-run`.

(Database backup cron: see [BACKUP-RECOVERY.md](BACKUP-RECOVERY.md).)

## 10. Email

```bash
php spark email:test          # confirm Brevo delivers
```

Configure SPF/DKIM for the sending domain in Brevo.

## 11. SSL

Issue and install a certificate (Let's Encrypt example):

```bash
certbot --apache -d YOUR-DOMAIN.com -d www.YOUR-DOMAIN.com
```

Confirm HTTP→HTTPS redirect works and the padlock is valid.

## 12. Verification (smoke test)

```bash
curl -I https://YOUR-DOMAIN.com/                       # 200
curl -I https://YOUR-DOMAIN.com/.env                   # 404 (must NOT serve)
```

Then in a browser: load `/admin/login`, `/school/login`, `/teacher/login`,
`/parent/login`, `/student/login`, `/affiliate/login` — each renders over
HTTPS. Log in as a school admin; confirm the dashboard and a couple of
modules load. Check `writable/logs/` shows no CRITICAL/ERROR.

---

## 13. Rollback procedure

Deployments are reversible. Before any deploy, snapshot the current
release + database (see BACKUP-RECOVERY.md).

**If a deploy fails verification:**

1. Restore the previous code directory (keep the last release in
   `releases/PREVIOUS/`; repoint the symlink or restore files):
   ```bash
   rsync -av --delete releases/PREVIOUS/ $DEPLOY_DIR/
   ```
2. Restore the database from the pre-deploy dump:
   ```bash
   mysql -u root natopera < backups/pre-deploy-YYYYMMDD.sql
   ```
3. `php spark cache:clear`
4. Re-run the step-12 smoke test.

**Migration rollback** (if a migration caused the failure but code is fine):

```bash
php spark migrate:rollback        # steps back one batch
```

Keep each release in a timestamped directory so rollback is a directory
swap, not a re-upload. Target rollback time: **< 10 minutes.**
