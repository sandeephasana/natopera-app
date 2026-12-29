<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * AuditModel — Phase 13 Step 39 (nato_audit_logs)
 * Lightweight audit trail. Call AuditModel::record(...) from anywhere.
 */
class AuditModel extends Model
{
    protected $table         = 'nato_audit_logs';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'user_id', 'actor_name', 'action', 'entity_type',
        'entity_id', 'description', 'ip_address', 'user_agent', 'created_at',
    ];

    /** Action → display metadata (icon + colour class). */
    public const ACTIONS = [
        'login'               => ['Login',              'ri-login-circle-line',     'a-green'],
        'login_failed'        => ['Failed login',       'ri-error-warning-line',    'a-red'],
        'logout'              => ['Logout',             'ri-logout-circle-line',    'a-gray'],
        'student_created'     => ['Student created',    'ri-user-add-line',         'a-blue'],
        'student_updated'     => ['Student updated',    'ri-user-settings-line',    'a-blue'],
        'payment_recorded'    => ['Payment recorded',   'ri-money-dollar-circle-line','a-green'],
        'payment_refunded'    => ['Payment refunded',   'ri-refund-2-line',         'a-amber'],
        'attendance_changed'  => ['Attendance change',  'ri-calendar-check-line',   'a-blue'],
        'announcement_posted' => ['Announcement',       'ri-megaphone-line',        'a-purple'],
        'plan_limit_blocked'  => ['Limit blocked',      'ri-lock-2-line',           'a-red'],
        // V3.0.001 — invoice lifecycle (also drives the Invoice Timeline labels).
        'invoice_created'     => ['Invoice created',    'ri-file-add-line',         'a-blue'],
        'invoice_cancelled'   => ['Invoice cancelled',  'ri-close-circle-line',     'a-red'],
        'invoice_fee_synced'  => ['Fee synchronised',   'ri-refresh-line',          'a-purple'],
        'invoice_overdue'     => ['Marked overdue',     'ri-alarm-warning-line',    'a-amber'],
        'invoice_paid'        => ['Invoice settled',    'ri-checkbox-circle-line',  'a-green'],
        'class_transferred'   => ['Class transferred',  'ri-swap-box-line',         'a-blue'],
        'discount_changed'    => ['Discount changed',   'ri-percent-line',          'a-purple'],
    ];

    /**
     * Write an audit entry. Safe to call anywhere — never throws into the
     * caller (failures are swallowed so logging can't break a request).
     */
    public static function record(string $action, array $opts = []): void
    {
        try {
            $session = session();
            $req     = service('request');
            $db      = \Config\Database::connect();

            // getUserAgent() exists on IncomingRequest, not on CLIRequest. Calling
            // it under `spark` raised an Error that this method's own catch then
            // swallowed — so every audit write from a command (E013.5's scheduled
            // jobs included) was silently dropped. Scheduled work is exactly what
            // most needs a trail, so CLI records its context instead of guessing.
            $isHttp = $req instanceof \CodeIgniter\HTTP\IncomingRequest;

            $db->table('nato_audit_logs')->insert([
                'tenant_id'   => $opts['tenant_id']   ?? ($session->get('tenant_id') ?: null),
                'user_id'     => $opts['user_id']     ?? ($session->get('user_id') ?: null),
                'actor_name'  => $opts['actor_name']  ?? ($session->get('user_name') ?: ($opts['email'] ?? null)),
                'action'      => $action,
                'entity_type' => $opts['entity_type'] ?? null,
                'entity_id'   => $opts['entity_id']   ?? null,
                'description' => $opts['description']  ?? null,
                'ip_address'  => $req->getIPAddress(),
                'user_agent'  => $isHttp ? mb_substr((string) $req->getUserAgent(), 0, 255) : 'CLI',
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Audit log failed: ' . $e->getMessage());
        }
    }

    // ── Viewer queries ────────────────────────────────────────────────────

    public function getLogs(?int $tenantId, array $filters = [], int $perPage = 50, int $offset = 0): array
    {
        $b = $this->db->table('nato_audit_logs')->orderBy('created_at', 'DESC')->limit($perPage, $offset);
        if ($tenantId) $b->groupStart()->where('tenant_id', $tenantId)->orWhere('tenant_id', null)->groupEnd();
        if (!empty($filters['action'])) $b->where('action', $filters['action']);
        if (!empty($filters['search'])) {
            $b->groupStart()->like('actor_name', $filters['search'])->orLike('description', $filters['search'])->orLike('ip_address', $filters['search'])->groupEnd();
        }
        if (!empty($filters['date_from'])) $b->where('created_at >=', $filters['date_from'] . ' 00:00:00');
        if (!empty($filters['date_to']))   $b->where('created_at <=', $filters['date_to'] . ' 23:59:59');
        return $b->get()->getResultArray();
    }

    public function countLogs(?int $tenantId, array $filters = []): int
    {
        $b = $this->db->table('nato_audit_logs');
        if ($tenantId) $b->groupStart()->where('tenant_id', $tenantId)->orWhere('tenant_id', null)->groupEnd();
        if (!empty($filters['action'])) $b->where('action', $filters['action']);
        if (!empty($filters['search'])) {
            $b->groupStart()->like('actor_name', $filters['search'])->orLike('description', $filters['search'])->orLike('ip_address', $filters['search'])->groupEnd();
        }
        if (!empty($filters['date_from'])) $b->where('created_at >=', $filters['date_from'] . ' 00:00:00');
        if (!empty($filters['date_to']))   $b->where('created_at <=', $filters['date_to'] . ' 23:59:59');
        return $b->countAllResults();
    }

    public function getStats(?int $tenantId): array
    {
        $base = fn() => $this->db->table('nato_audit_logs')->groupStart()
            ->where('tenant_id', $tenantId)->orWhere('tenant_id', null)->groupEnd();
        $all = $tenantId ? $base() : $this->db->table('nato_audit_logs');

        $today = (clone $all)->where('created_at >=', date('Y-m-d') . ' 00:00:00')->countAllResults();
        $allCnt = ($tenantId ? $base() : $this->db->table('nato_audit_logs'))->countAllResults();
        $fails = ($tenantId ? $base() : $this->db->table('nato_audit_logs'))->where('action', 'login_failed')->countAllResults();
        $logins = ($tenantId ? $base() : $this->db->table('nato_audit_logs'))->where('action', 'login')->countAllResults();

        return ['total' => $allCnt, 'today' => $today, 'logins' => $logins, 'failed' => $fails];
    }
}
