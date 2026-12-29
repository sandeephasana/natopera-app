# NATOPERA v1.0 — Operations Guide (Monitoring & Maintenance)

Day-2 operations: what to watch, and the routine procedures.

---

## Part A — Monitoring

| Signal | Where | Alert when | How |
|--------|-------|-----------|-----|
| **Application errors** | `writable/logs/log-YYYY-MM-DD.log` | any `CRITICAL`/`ERROR` | tail/grep; ship to a log service |
| **PHP errors** | web-server error log + PHP `error_log` | new fatals / repeated warnings | host log monitor |
| **Cron health** | `writable/logs/cron-*.log` | job missing or non-zero exit | check the per-job logs (DEPLOYMENT.md §9) |
| **Disk usage** | `public/uploads/`, `writable/logs/` | > 80% partition | `df -h`, `du -sh public/uploads writable/logs` |
| **Database health** | MySQL | slow queries, > 80% conns, replication lag | `SHOW PROCESSLIST`, slow-query log |
| **Mail delivery** | Brevo dashboard | bounce/complaint spike, send failures | Brevo reports + `php spark email:test` |
| **SSL expiry** | certificate | < 21 days to expiry | `openssl s_client` check or uptime monitor |
| **Uptime** | `GET /` and `/admin/login` | non-200 | external uptime monitor (e.g. UptimeRobot) |

### Log monitoring commands

```bash
# today's errors
grep -E 'CRITICAL|ERROR' writable/logs/log-$(date +%F).log

# error count trend (last 7 days)
for f in writable/logs/log-*.log; do echo "$f: $(grep -cE 'CRITICAL|ERROR' "$f")"; done | tail -7
```

### SSL expiry check

```bash
echo | openssl s_client -servername YOUR-DOMAIN.com -connect YOUR-DOMAIN.com:443 2>/dev/null \
  | openssl x509 -noout -enddate
```

### Cron monitoring

Each job writes its own log (DEPLOYMENT.md §9). Add a heartbeat: after
`ops:run`, alert if `cron-ops.log` hasn't been updated in > 30 min. For
managed alerting, wrap jobs with a dead-man's-switch (Healthchecks.io etc.).

### There is no queue to monitor

NATOPERA has **no queue/worker system**. All background processing is the
cron commands. "Queue monitoring" = cron monitoring above.

---

## Part B — Maintenance

### Application update procedure (new release)

```bash
# 1. Backup first (BACKUP-RECOVERY.md §1–3)
# 2. Upload the new release to releases/vX/ (keep the old one for rollback)
# 3. Install deps
composer install --no-dev --optimize-autoloader
# 4. Apply DB changes
php spark migrate
# 5. Clear caches
php spark cache:clear && composer dump-autoload --optimize
# 6. Fix permissions (DEPLOYMENT.md §4)
# 7. Smoke test (DEPLOYMENT.md §12)
```

Roll back per DEPLOYMENT.md §13 if verification fails.

### Database migration procedure

```bash
php spark migrate:status          # review pending
php spark migrate                 # apply forward
php spark migrate:rollback        # step back one batch if needed
```

Always dump the DB before migrating (BACKUP-RECOVERY.md §1). Grant the app
user DDL privileges only during the migration window, then revoke.

### Version upgrade process (framework/deps)

CI4 is pinned at `^4.0` (currently **4.6.4**). To take framework patches:

```bash
composer update codeigniter4/framework --with-dependencies
php spark migrate                 # in case the framework adds migrations
# review vendor/codeigniter4/framework/app for config deltas; smoke test
```

Do framework upgrades on **staging first**. Never `composer update` blindly
on production.

### Log cleanup

Logs accumulate one file per day in `writable/logs/`. Rotate/prune:

```bash
find writable/logs -name 'log-*.log'  -mtime +30 -delete    # keep 30 days
find writable/logs -name 'cron-*.log' -size +50M -delete    # trim large cron logs
```

Cron (weekly):

```cron
0 5 * * 0  find /home/USER/natopera/writable/logs -name 'log-*.log' -mtime +30 -delete
```

Audit-log rows in the database are pruned by `php spark natopera:audit-cleanup`
(already scheduled).

### Cache cleanup

```bash
php spark cache:clear             # after any deploy/config change
```

File cache lives in `writable/cache` (TTL 60s) and self-expires; a manual
clear is only needed after deploys.

### Backup schedule (summary — see BACKUP-RECOVERY.md)

| Job | Frequency | Retention |
|-----|-----------|-----------|
| DB dump | daily 01:00 (hourly if low-RPO) | 14 daily / 8 weekly / 3 monthly |
| Uploads rsync | daily 01:30 | mirror + weekly offsite |
| `.env` (encrypted) | on change | secret vault |
| Offsite copy | daily | per retention policy |

### Routine cadence

- **Daily**: check error log + cron logs; confirm backups ran.
- **Weekly**: disk usage; log cleanup; review Brevo deliverability.
- **Monthly**: test-restore a backup; review SSL expiry; apply security patches on staging.
