<?php

namespace App\Libraries;

/**
 * ConsentService — V4.7.000 Terms & Conditions / Waiver consent.
 *
 * Single source of truth for "does this student still owe a consent?".
 * Registration, the StudentAuth gate and the consent screen all ask this class,
 * so the answer can never drift between them.
 *
 * Document content is NOT stored here. It is read from the columns the school
 * already edits in Admin → School Settings:
 *   terms  → nato_tenants.parent_student_rules_template
 *   waiver → nato_tenants.waiver_form
 *
 * Empty-document rule: a tenant that has not written a document cannot require
 * agreement to it. Each document is judged independently, so Terms-only and
 * Waiver-only schools both work, and the requirement switches itself on the
 * moment a school fills the field in — no backfill, no migration, no flag.
 */
class ConsentService
{
    public const TYPES = ['terms', 'waiver'];

    /** tenant column holding each document. */
    private const COLUMN = [
        'terms'  => 'parent_student_rules_template',
        'waiver' => 'waiver_form',
    ];

    private const LABEL = [
        'terms'  => 'Terms & Conditions',
        'waiver' => 'Waiver Form',
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public static function label(string $type): string
    {
        return self::LABEL[$type] ?? $type;
    }

    /** Raw document text for a tenant, or null when the school has not written one. */
    public function document(int $tenantId, string $type): ?string
    {
        if (!isset(self::COLUMN[$type]) || $tenantId < 1) {
            return null;
        }
        $row = $this->db->table('nato_tenants')
            ->select(self::COLUMN[$type] . ' AS body')
            ->where('id', $tenantId)->get()->getRowArray();

        $body = trim((string) ($row['body'] ?? ''));
        return $body === '' ? null : $body;
    }

    /**
     * Which consents this tenant can require at all.
     * @return array{terms:bool,waiver:bool}
     */
    public function requirements(int $tenantId): array
    {
        $row = $this->db->table('nato_tenants')
            ->select(self::COLUMN['terms'] . ' AS terms, ' . self::COLUMN['waiver'] . ' AS waiver')
            ->where('id', $tenantId)->get()->getRowArray();

        return [
            'terms'  => trim((string) ($row['terms']  ?? '')) !== '',
            'waiver' => trim((string) ($row['waiver'] ?? '')) !== '',
        ];
    }

    /**
     * Consents a specific student still owes: required by the tenant AND not yet
     * accepted. $student must be a nato_students row (or at least the consent
     * columns). Returns e.g. ['waiver'] or [] when nothing is outstanding.
     *
     * @return list<string>
     */
    public function outstanding(array $student): array
    {
        $req = $this->requirements((int) ($student['tenant_id'] ?? 0));
        $out = [];
        foreach (self::TYPES as $type) {
            if ($req[$type] && empty($student[$type . '_accepted_at'])) {
                $out[] = $type;
            }
        }
        return $out;
    }

    /** Consent columns for one student, tenant included. Null when not found. */
    public function studentRow(int $studentId): ?array
    {
        if ($studentId < 1) {
            return null;
        }
        return $this->db->table('nato_students')
            ->select('id, tenant_id, terms_accepted_at, waiver_accepted_at, email_consent, email_consent_at')
            ->where('id', $studentId)->get()->getRowArray() ?: null;
    }

    /**
     * Record acceptance. Only the types listed in $accept are written, and only
     * when the tenant actually requires them — a forged extra type is ignored
     * rather than trusted. The student's tenant is re-read from the database, so
     * nothing here depends on a tenant_id supplied by the browser.
     *
     * @param list<string> $accept
     */
    public function accept(int $studentId, array $accept, ?string $ip = null): bool
    {
        $student = $this->studentRow($studentId);
        if (!$student) {
            return false;
        }
        $req  = $this->requirements((int) $student['tenant_id']);
        $now  = date('Y-m-d H:i:s');
        $data = [];

        foreach (self::TYPES as $type) {
            // Required by this tenant + not already accepted + actually ticked.
            if ($req[$type] && empty($student[$type . '_accepted_at']) && in_array($type, $accept, true)) {
                $data[$type . '_accepted_at'] = $now;
            }
        }
        if (!$data) {
            return false;
        }
        if ($ip !== null && $ip !== '') {
            $data['consent_ip'] = $ip;
        }

        $this->db->table('nato_students')->where('id', $studentId)->update($data);
        return true;
    }
}
