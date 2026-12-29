<?php

namespace App\Libraries;

use App\Models\NotificationModel;

/**
 * Notifier — fires an in-app notification AND a best-effort email together.
 *
 * Wraps NotificationModel (nato_notifications) + EmailService (Brevo) so call
 * sites don't repeat the "push in-app, then email" dance. Email is a no-op when
 * Brevo isn't configured; notifications always persist.
 *
 *   $n = ['type'=>'payment','title'=>'…','body'=>'…','link'=>'admin/…','icon'=>'ri-…'];
 *   (new Notifier())->notifyRoles($tenantId, ['school_admin','staff'], $n);
 */
class Notifier
{
    private \CodeIgniter\Database\BaseConnection $db;
    private NotificationModel $notif;
    private EmailService $email;

    public function __construct()
    {
        $this->db    = \Config\Database::connect();
        $this->notif = new NotificationModel();
        $this->email = new EmailService();
    }

    /** Notify every active user holding one of $roles within a tenant. */
    public function notifyRoles(int $tenantId, array $roles, array $n, ?string $emailHtml = null): int
    {
        $users = $this->db->table('nato_users')->select('id, email')
            ->where('tenant_id', $tenantId)->whereIn('role', $roles)->where('status', 'active')
            ->get()->getResultArray();
        return $this->dispatch($tenantId, $users, $n, $emailHtml);
    }

    /**
     * Notify all super admins (role super_admin, tenant_id NULL). The in-app row
     * is stored against $contextTenantId (the school the event concerns) since
     * nato_notifications.tenant_id is NOT NULL; the inbox filters by user only.
     */
    public function notifySuperAdmins(int $contextTenantId, array $n, ?string $emailHtml = null): int
    {
        $users = $this->db->table('nato_users')->select('id, email')
            ->where('role', 'super_admin')->where('status', 'active')
            ->get()->getResultArray();
        return $this->dispatch($contextTenantId, $users, $n, $emailHtml);
    }

    /** Notify a single user, optionally BCC'ing extra addresses on the email. */
    public function notifyUser(int $tenantId, int $userId, array $n, ?string $emailHtml = null, array $bcc = []): int
    {
        $u = $this->db->table('nato_users')->select('id, email')->where('id', $userId)->get()->getRowArray();
        if (!$u) return 0;
        return $this->dispatch($tenantId, [$u], $n, $emailHtml, $bcc);
    }

    /**
     * Notify a STUDENT (business entity in nato_students, not a system user).
     * Writes the polymorphic nato_notifications.student_id and emails the student
     * (+ any BCC e.g. parent). Students aren't in nato_users, so notifyUser can't reach them.
     */
    public function notifyStudent(int $tenantId, int $studentId, array $n, ?string $emailHtml = null, array $bcc = []): int
    {
        $this->db->table('nato_notifications')->insert([
            'tenant_id'  => $tenantId, 'user_id' => null, 'student_id' => $studentId,
            'type'       => $n['type'] ?? 'system', 'title' => $n['title'], 'body' => $n['body'] ?? null,
            'link'       => $n['link'] ?? null, 'icon' => $n['icon'] ?? null,
            'is_read'    => 0, 'created_at' => date('Y-m-d H:i:s'),
        ]);

        $school = EmailTemplate::brandFor($tenantId);
        // V2.0.012: students have NO email — all student email goes to the parent only.
        $stu = $this->db->table('nato_students')->select('parent_email, parent_phone')->where('id', $studentId)->get()->getRowArray();
        $to  = array_values(array_filter([$stu['parent_email'] ?? null]));
        $recipients = $to ?: $bcc;                    // fall back to bcc if no parent email
        if ($recipients) {
            try {
                // V3.3.000 — append the standard student identity block (name /
                // login ID / registered parent email) to EVERY student email, both
                // the caller-supplied HTML and the default. Presentation only:
                // recipients, routing and the notification row above are untouched.
                $html = ($emailHtml ?? $this->defaultHtml($n, $school))
                    . EmailTemplate::studentIdentityBlock($studentId);

                $this->email->send($recipients, $n['title'], $html,
                    ['bcc' => $to ? $bcc : [], 'school' => $school, 'preheader' => $n['body'] ?? '']);
            } catch (\Throwable $e) {
                log_message('error', 'Notifier student email failed: ' . $e->getMessage());
            }
        }
        // Future channels (SMS/WhatsApp/Push) — no-op until configured in .env.
        $this->dispatchChannels($n, ['email' => $stu['parent_email'] ?? null, 'phone' => $stu['parent_phone'] ?? null]);
        return 1;
    }

    // ── core ──────────────────────────────────────────────────────────────

    private function dispatch(int $tenantId, array $users, array $n, ?string $emailHtml, array $bcc = []): int
    {
        if (!$users) return 0;

        $this->notif->pushBulk(array_column($users, 'id'), [
            'tenant_id' => $tenantId,
            'type'      => $n['type']  ?? 'system',
            'title'     => $n['title'],
            'body'      => $n['body']  ?? null,
            'link'      => $n['link']  ?? null,
            'icon'      => $n['icon']  ?? null,
        ]);

        $school = EmailTemplate::brandFor($tenantId);
        $emails = array_values(array_filter(array_column($users, 'email')));
        if ($emails) {
            try {
                $this->email->send($emails, $n['title'], $emailHtml ?? $this->defaultHtml($n, $school),
                    ['bcc' => $bcc, 'school' => $school, 'preheader' => $n['body'] ?? '']);
            } catch (\Throwable $e) {
                log_message('error', 'Notifier email failed: ' . $e->getMessage());
            }
        }
        // Future channels (SMS/WhatsApp/Push) — no-op until configured in .env.
        $this->dispatchChannels($n, ['email' => $emails[0] ?? null]);
        return count($users);
    }

    /**
     * Extension point for future delivery channels (SMS / WhatsApp / Push).
     *
     * Every notify*() path already does two channels: in-app (nato_notifications)
     * and email (EmailService → Brevo, no-op until configured). This is the single
     * choke-point to fan a notification out to more channels later — add a provider
     * call per channel here and it instantly applies to every notification in the
     * app. $contacts = ['email'=>?, 'phone'=>?, 'whatsapp'=>?, 'push_token'=>?].
     *
     * Channels are read from .env (NOTIFY_CHANNELS=sms,whatsapp,push); each stays a
     * no-op until its provider keys are set, so this is safe to ship now.
     */
    public function dispatchChannels(array $n, array $contacts): void
    {
        $enabled = array_filter(array_map('trim', explode(',', (string) env('NOTIFY_CHANNELS', ''))));
        foreach ($enabled as $channel) {
            try {
                match ($channel) {
                    'sms'      => $this->sendSms($contacts['phone'] ?? null, $n),
                    'whatsapp' => $this->sendWhatsApp($contacts['whatsapp'] ?? $contacts['phone'] ?? null, $n),
                    'push'     => $this->sendPush($contacts['push_token'] ?? null, $n),
                    default    => null,
                };
            } catch (\Throwable $e) {
                log_message('error', "Notifier {$channel} channel failed: " . $e->getMessage());
            }
        }
    }

    // Provider stubs — wire to Twilio / Meta Cloud API / FCM when keys are added.
    private function sendSms(?string $to, array $n): void      { if ($to) log_message('debug', "[SMS→{$to}] {$n['title']}"); }
    private function sendWhatsApp(?string $to, array $n): void { if ($to) log_message('debug', "[WA→{$to}] {$n['title']}"); }
    private function sendPush(?string $token, array $n): void  { if ($token) log_message('debug', "[PUSH] {$n['title']}"); }

    private function defaultHtml(array $n, ?array $school = null): string
    {
        $html = EmailTemplate::paragraph(esc($n['body'] ?? $n['title']));
        if (!empty($n['link'])) {
            $html .= EmailTemplate::button('Open in ' . ($school['name'] ?? 'NATOPERA'), base_url($n['link']), $school['color'] ?? null);
        }
        return $html;
    }
}
