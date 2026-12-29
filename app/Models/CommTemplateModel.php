<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * CommTemplateModel — Phase 11 Step 38 (nato_comm_templates)
 * Reusable email / SMS / push templates with {{placeholder}} substitution.
 */
class CommTemplateModel extends Model
{
    protected $table         = 'nato_comm_templates';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = ['tenant_id', 'name', 'subject', 'body', 'channel', 'created_at'];

    public const CHANNELS = ['email', 'sms', 'push', 'all'];

    /** Placeholders the UI advertises + sample values used for preview. */
    public const PLACEHOLDERS = [
        '{{student_name}}'  => 'Ananya Rao',
        '{{first_name}}'    => 'Ananya',
        '{{school_name}}'   => 'Nataraja Dance Academy',
        '{{class_name}}'    => 'Bharatanatyam Beginners',
        '{{amount}}'        => '$150.00',
        '{{due_date}}'      => 'Jul 15, 2026',
        '{{invoice_no}}'    => 'INV-2026-00001',
        '{{event_name}}'    => "Ananya's Arangetram",
        '{{event_date}}'    => 'Aug 20, 2026',
        '{{login_url}}'     => 'https://app.natopera.com/login',
    ];

    public function getForTenant(int $tenantId): array
    {
        return $this->db->table('nato_comm_templates')
            ->where('tenant_id', $tenantId)
            ->orderBy('channel', 'ASC')->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    public function getById(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_comm_templates')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createTemplate(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_comm_templates')->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateTemplate(int $id, int $tenantId, array $data): bool
    {
        return $this->db->table('nato_comm_templates')
            ->where('id', $id)->where('tenant_id', $tenantId)->update($data);
    }

    public function deleteTemplate(int $id, int $tenantId): bool
    {
        return $this->db->table('nato_comm_templates')
            ->where('id', $id)->where('tenant_id', $tenantId)->delete();
    }

    /** Substitute {{placeholders}} using the supplied (or sample) values. */
    public function render(string $text, array $values = []): string
    {
        $map = $values ?: self::PLACEHOLDERS;
        return strtr($text, $map);
    }

    /** Seed the three default templates for a tenant if none exist. */
    public function seedDefaults(int $tenantId): int
    {
        if ($this->db->table('nato_comm_templates')->where('tenant_id', $tenantId)->countAllResults() > 0) {
            return 0;
        }
        $now  = date('Y-m-d H:i:s');
        $rows = [
            [
                'tenant_id' => $tenantId, 'channel' => 'email',
                'name'    => 'Registration Welcome',
                'subject' => 'Welcome to {{school_name}}, {{first_name}}!',
                'body'    => "Hi {{student_name}},\n\nYour account at {{school_name}} is ready. You can sign in any time at {{login_url}}.\n\nWe're thrilled to have you in {{class_name}}.\n\n— {{school_name}}",
                'created_at' => $now,
            ],
            [
                'tenant_id' => $tenantId, 'channel' => 'email',
                'name'    => 'Payment / Invoice Due',
                'subject' => 'Invoice {{invoice_no}} — {{amount}} due {{due_date}}',
                'body'    => "Dear {{student_name}},\n\nThis is a reminder that invoice {{invoice_no}} for {{amount}} is due on {{due_date}}.\n\nPlease sign in at {{login_url}} to pay online.\n\nThank you,\n{{school_name}}",
                'created_at' => $now,
            ],
            [
                'tenant_id' => $tenantId, 'channel' => 'email',
                'name'    => 'Event Reminder',
                'subject' => 'Reminder: {{event_name}} on {{event_date}}',
                'body'    => "Hi {{first_name}},\n\nThis is a friendly reminder about {{event_name}} on {{event_date}}.\n\nWe look forward to seeing you there!\n\n— {{school_name}}",
                'created_at' => $now,
            ],
        ];
        $this->db->table('nato_comm_templates')->insertBatch($rows);
        return count($rows);
    }
}
