<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\Notifier;
use App\Libraries\PlanLimitService;

/**
 * Subscription reminders — run daily (cron):  php spark subscriptions:remind
 *
 *  • Expiry reminders at 30 / 15 / 7 / 3 days before expiry, and on expiry.
 *  • Marks active subscriptions past their date as expired (→ read-only mode).
 *  • Usage alerts when student usage crosses 80% / 90% / 100% (deduped per tenant).
 *
 * Recipients = the tenant's school_admin / affiliate_admin / staff (in-app + branded email).
 */
class SubscriptionReminders extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'subscriptions:remind';
    protected $description = 'Send subscription expiry + usage reminders (run daily).';

    public function run(array $params)
    {
        $db       = \Config\Database::connect();
        $notifier = new Notifier();
        $svc      = new PlanLimitService();
        $today    = new \DateTime('today');
        $expSent  = 0; $expired = 0; $usageSent = 0;

        // ── Expiry reminders ──
        // E012.1: archived tenants are out of service — never chase them for
        // renewal or flip their subscription state.
        $subs = $db->table('nato_subscriptions s')
            ->select('s.id, s.tenant_id, s.expires_at, p.name AS plan_name')
            ->join('nato_plans p', 'p.id = s.plan_id', 'left')
            ->join('nato_tenants t', 't.id = s.tenant_id', 'inner')
            ->whereNotIn('t.status', \App\Models\TenantModel::BLOCKED_STATUSES)
            ->where('s.status', 'active')->where('s.expires_at IS NOT NULL')
            ->get()->getResultArray();

        foreach ($subs as $s) {
            $exp      = new \DateTime((string) $s['expires_at']);
            $daysLeft = (int) $today->diff($exp)->format('%r%a');
            $tid      = (int) $s['tenant_id'];

            if ($daysLeft < 0) {
                // Lapsed → mark expired + notify once (only when transitioning).
                $db->table('nato_subscriptions')->where('id', $s['id'])->update(['status' => 'expired']);
                $db->table('nato_tenants')->where('id', $tid)->update(['plan_expires_at' => $exp->format('Y-m-d')]);
                $notifier->notifyRoles($tid, ['school_admin', 'affiliate_admin', 'staff'], [
                    'type' => 'system', 'icon' => 'ri-error-warning-line',
                    'title' => 'Subscription expired',
                    'body'  => 'Your ' . $s['plan_name'] . ' subscription has expired. Your account is now read-only — renew to add new students, classes or events.',
                    'link'  => 'admin/plan-usage/plans',
                ]);
                $expired++;
                continue;
            }
            if (in_array($daysLeft, [30, 15, 7, 3, 1, 0], true)) {
                $when = $daysLeft === 0 ? 'today' : 'in ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's');
                $notifier->notifyRoles($tid, ['school_admin', 'affiliate_admin', 'staff'], [
                    'type' => 'system', 'icon' => 'ri-vip-crown-line',
                    'title' => 'Subscription expiring ' . $when,
                    'body'  => 'Your ' . $s['plan_name'] . ' plan expires ' . $when . ' (' . $exp->format('d M Y') . '). Renew now to avoid interruption.',
                    'link'  => 'admin/plan-usage/plans',
                ]);
                $expSent++;
            }
        }

        // ── Usage alerts (students), deduped per tenant via a marker in nato_tenant_features ──
        $tenants = $db->table('nato_tenants')->select('id, name')->whereIn('type', ['school', 'affiliate'])->where('status', 'active')->get()->getResultArray();
        foreach ($tenants as $t) {
            $tid = (int) $t['id'];
            $lim = $svc->checkLimit($tid, 'students');
            if ($lim['unlimited']) { $this->setMarker($db, $tid, 0); continue; }
            $pct    = (int) $lim['pct'];
            $bucket = $pct >= 100 ? 100 : ($pct >= 90 ? 90 : ($pct >= 80 ? 80 : 0));
            $last   = $this->getMarker($db, $tid);

            if ($bucket > $last) {
                $msg = $bucket >= 100
                    ? 'You have used all ' . $lim['max'] . ' student slots (' . $lim['current'] . '/' . $lim['max'] . '). New students are blocked until you upgrade.'
                    : 'You have used ' . $lim['current'] . ' of ' . $lim['max'] . ' student slots (' . $pct . '%). Consider upgrading before you run out.';
                $notifier->notifyRoles($tid, ['school_admin', 'affiliate_admin', 'staff'], [
                    'type' => 'system', 'icon' => 'ri-bar-chart-2-line',
                    'title' => $bucket >= 100 ? 'Student limit reached' : 'Approaching your student limit',
                    'body'  => $msg, 'link' => 'admin/plan-usage/plans',
                ]);
                $usageSent++;
            }
            if ($bucket !== $last) {
                $this->setMarker($db, $tid, $bucket);
            }
        }

        CLI::write("Done. Expiry reminders: {$expSent}, newly expired: {$expired}, usage alerts: {$usageSent}.", 'green');
    }

    private function getMarker($db, int $tid): int
    {
        $row = $db->table('nato_tenant_features')->select('features')->where('tenant_id', $tid)->get()->getRowArray();
        $f   = $row ? (json_decode($row['features'] ?? '{}', true) ?: []) : [];
        return (int) ($f['_usage_bucket_students'] ?? 0);
    }

    private function setMarker($db, int $tid, int $bucket): void
    {
        $row = $db->table('nato_tenant_features')->where('tenant_id', $tid)->get()->getRowArray();
        $f   = $row ? (json_decode($row['features'] ?? '{}', true) ?: []) : [];
        if ((int) ($f['_usage_bucket_students'] ?? -1) === $bucket) {
            return;
        }
        $f['_usage_bucket_students'] = $bucket;
        if ($row) {
            $db->table('nato_tenant_features')->where('tenant_id', $tid)->update(['features' => json_encode($f), 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $db->table('nato_tenant_features')->insert(['tenant_id' => $tid, 'features' => json_encode($f), 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }
}
