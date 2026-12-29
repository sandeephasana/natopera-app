# NATOPERA v1.0 — Backup & Recovery

What to back up, how, and how to restore. NATOPERA state is three things:
the **database**, the **uploads**, and the **code + `.env`**.

---

## What to back up

| Asset | Location | Size (ref) | Change rate | Priority |
|-------|----------|-----------|-------------|----------|
| Database | MySQL `natopera` | schema + rows | high (hourly-daily) | **Critical** |
| Uploads | `public/uploads/` | ~570 MB | medium | **Critical** |
| Environment | `.env` | tiny | rare | **Critical (secret)** |
| Code | project dir | — | per release | Recoverable from build artifact |
| Logs | `writable/logs/` | grows | — | Optional |

> `writable/cache`, `writable/session`, `writable/debugbar` are **transient**
> — do not back up; they regenerate.

---

## 1. Database backup

**On-demand:**

```bash
mysqldump --single-transaction --quick --routines \
  -u root natopera | gzip > /backups/natopera-db-$(date +\%Y\%m\%d-\%H\%M).sql.gz
```

`--single-transaction` gives a consistent snapshot without locking (InnoDB).

**Scheduled (cron, daily 01:00, keep 14 days):**

```cron
0 1 * * *  mysqldump --single-transaction --quick --routines -u root natopera | gzip > /backups/db/natopera-$(date +\%Y\%m\%d).sql.gz && find /backups/db -name 'natopera-*.sql.gz' -mtime +14 -delete
```

For low-RPO needs, add an hourly dump or enable MySQL binary logging for
point-in-time recovery.

## 2. Uploads backup

`public/uploads/` holds payment proofs, product files, event banners, and
photos — **not reproducible**. Mirror it incrementally:

```bash
rsync -a --delete public/uploads/ /backups/uploads/          # local mirror
# or offsite:
rsync -az --delete public/uploads/ USER@backup-host:/backups/natopera-uploads/
```

**Scheduled (cron, daily 01:30):**

```cron
30 1 * * *  rsync -a --delete /home/USER/natopera/public/uploads/ /backups/uploads/
```

## 3. Application (code + secrets) backup

- **Code**: keep the release artifact for each version (or git tag). No need
  to back up `vendor/` (rebuilt via `composer install`).
- **`.env`**: back up separately to an encrypted secret store (it contains
  DB, Brevo, PayPal, and encryption secrets). **Never** place it in the same
  public bucket as uploads/db dumps.

```bash
gpg -c .env && mv .env.gpg /secure-vault/natopera-env-$(date +%Y%m%d).gpg
```

## 4. Offsite / retention

- Copy `/backups/` to offsite storage (S3, B2, another host) daily.
- Retention: **14 daily**, **8 weekly**, **3 monthly** (tune to policy).
- Periodically **test-restore** (below) — an untested backup is not a backup.

---

## 5. Restore process

**Database:**

```bash
gunzip < /backups/db/natopera-YYYYMMDD.sql.gz | mysql -u root natopera
php spark migrate            # apply any migrations newer than the dump
php spark cache:clear
```

**Uploads:**

```bash
rsync -a /backups/uploads/ /home/USER/natopera/public/uploads/
chown -R www-data public/uploads && chmod -R 775 public/uploads
```

**Environment:**

```bash
gpg -d /secure-vault/natopera-env-YYYYMMDD.gpg > .env && chmod 600 .env
```

**Verify:** run the [DEPLOYMENT.md](DEPLOYMENT.md) §12 smoke test.

---

## 6. Disaster recovery

Full rebuild on a new host (RTO target: **≤ 2 hours**):

1. Provision host; install PHP 8.1+, MySQL 8, Composer, web server (PRODUCTION-CHECKLIST.md).
2. Deploy the v1.0 code artifact; `composer install --no-dev --optimize-autoloader`.
3. Restore `.env` from the secret vault; run `php spark key:generate` **only if** the key was lost (note: a new key does not affect data — sessions reset).
4. `CREATE DATABASE natopera ...`; restore the latest DB dump; `php spark migrate`.
5. Restore `public/uploads/` from the uploads mirror.
6. Fix permissions (DEPLOYMENT.md §4); repoint DNS; reissue/attach TLS cert.
7. Smoke test; re-enable cron.

**RPO** is bounded by your backup interval (daily dumps ⇒ up to 24h data
loss; hourly ⇒ ≤ 1h). Choose the interval to match the business tolerance.

**Key facts for DR planning:**
- No queue/worker to rebuild — background jobs are cron-driven and stateless.
- Sessions are file-based and disposable (users simply re-login).
- The encryption key protects the encrypter service; losing it does not
  corrupt stored business data, but keep it backed up to avoid surprises.
