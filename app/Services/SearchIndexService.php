<?php

namespace App\Services;

/**
 * SearchIndexService — E011 Global Command Center
 *
 * Single point of truth for nato_search_index maintenance.
 * Models call index() / remove() from their CI4 event callbacks.
 * No search logic lives here — search queries are in the portal controllers.
 *
 * Portal values (comma-separated in `portal` column):
 *   admin   — school/affiliate/rental-affiliate admins + staff
 *   teacher — teacher and asst_teacher
 *   student — student portal (combined with owner_id filtering)
 *   parent  — parent portal (combined with owner_id filtering)
 *
 * owner_id — for personal records (goals, achievements) = student_id
 *            NULL for shared records (classes, events, products, pages)
 */
class SearchIndexService
{
    // ─── Public API ───────────────────────────────────────────────────────────

    /** Re-build (or insert) the index entry for a given entity. */
    public static function index(string $type, int $entityId): void
    {
        try {
            $entry = match ($type) {
                'student'      => self::buildStudent($entityId),
                'teacher'      => self::buildTeacher($entityId),
                'parent'       => self::buildParent($entityId),
                'affiliate'    => self::buildAffiliate($entityId),
                'class'        => self::buildClass($entityId),
                'semester'     => self::buildSemester($entityId),
                'location'     => self::buildLocation($entityId),
                'product'      => self::buildProduct($entityId),
                'event'        => self::buildEvent($entityId),
                'invoice'      => self::buildInvoice($entityId),
                'payment'      => self::buildPayment($entityId),
                'conversation' => self::buildConversation($entityId),
                'goal'         => self::buildGoal($entityId),
                'achievement'  => self::buildAchievement($entityId),
                default        => null,
            };
            if ($entry !== null) {
                self::upsert($entry);
            }
        } catch (\Throwable $e) {
            // Never block the main operation for an index failure
            log_message('error', '[SearchIndex] index failed: ' . $e->getMessage());
        }
    }

    /**
     * Resolve an index row to the destination for a given portal.
     *
     * The `url` column stores the canonical admin destination, but rows are
     * shared across portals via the `portal` column — and teacher/student/parent
     * roles are rejected by the adminAuth filter, so an admin URL handed to them
     * is a dead link. Each portal therefore resolves its own destination here.
     *
     * Returns null when the portal has no page for that entity; callers drop the
     * row rather than offer a link that cannot open.
     *
     * @param array $row An indexed row (entity_type, entity_id, owner_id, url).
     */
    public static function portalUrl(array $row, string $portal): ?string
    {
        $type  = $row['entity_type'] ?? '';
        $id    = (int) ($row['entity_id'] ?? 0);
        $owner = (int) ($row['owner_id'] ?? 0);

        return match ($portal) {
            'admin' => $row['url'] ?? null,

            'student' => match ($type) {
                'class'                  => 'student/classes/view/' . $id,
                'event'                  => 'student/calendar',
                'product'                => 'student/store',
                'goal', 'achievement'    => 'student/report-card',
                default                  => null,
            },

            'teacher' => match ($type) {
                'student'                => 'teacher/students/' . $id,
                'goal', 'achievement'    => $owner > 0 ? 'teacher/students/' . $owner : null,
                'class'                  => 'teacher/classes',
                'event'                  => 'teacher/calendar',
                'conversation'           => 'teacher/messages',
                default                  => null,
            },

            'parent' => match ($type) {
                'class', 'event'         => 'parent/child',
                'goal', 'achievement'    => 'parent/child/report-card',
                'conversation'           => 'parent/messages',
                default                  => null,
            },

            default => null,
        };
    }

    /**
     * Rewrite rows to a portal's own destinations, dropping any entity the
     * portal cannot open. Used by the non-admin Command Center controllers.
     */
    public static function mapRowsForPortal(array $rows, string $portal): array
    {
        $out = [];
        foreach ($rows as $r) {
            $url = self::portalUrl($r, $portal);
            if ($url === null) {
                continue;
            }
            $r['url'] = $url;
            $out[]    = $r;
        }
        return $out;
    }

    /** Remove an entity from the index. Safe to call even if not indexed. */
    public static function remove(string $type, int $entityId): void
    {
        try {
            \Config\Database::connect()
                ->table('nato_search_index')
                ->where('entity_type', $type)
                ->where('entity_id', $entityId)
                ->delete();
        } catch (\Throwable $e) {
            log_message('error', '[SearchIndex] remove failed: ' . $e->getMessage());
        }
    }

    /** Wipe and rebuild the entire index for a tenant (used by SearchReindex command). */
    public static function reindexTenant(int $tenantId): array
    {
        $db  = \Config\Database::connect();
        $log = ['tenant_id' => $tenantId, 'counts' => []];

        // Students
        $ids = $db->query("SELECT id FROM nato_students WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('student', (int) $r['id']); }
        $log['counts']['students'] = count($ids);

        // Teachers (nato_users with teacher roles)
        $ids = $db->query("SELECT id FROM nato_users WHERE tenant_id=? AND role IN('teacher','asst_teacher','staff') AND status='active'", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('teacher', (int) $r['id']); }
        $log['counts']['teachers'] = count($ids);

        // Parents
        $ids = $db->query("SELECT id FROM nato_parent_accounts WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('parent', (int) $r['id']); }
        $log['counts']['parents'] = count($ids);

        // Classes
        $ids = $db->query("SELECT id FROM nato_classes WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('class', (int) $r['id']); }
        $log['counts']['classes'] = count($ids);

        // Semesters
        $ids = $db->query("SELECT id FROM nato_semesters WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('semester', (int) $r['id']); }
        $log['counts']['semesters'] = count($ids);

        // Locations
        $ids = $db->query("SELECT id FROM nato_locations WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('location', (int) $r['id']); }
        $log['counts']['locations'] = count($ids);

        // Products
        $ids = $db->query("SELECT id FROM nato_products WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('product', (int) $r['id']); }
        $log['counts']['products'] = count($ids);

        // Events
        $ids = $db->query("SELECT id FROM nato_events WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('event', (int) $r['id']); }
        $log['counts']['events'] = count($ids);

        // Invoices
        $ids = $db->query("SELECT id FROM nato_orders WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('invoice', (int) $r['id']); }
        $log['counts']['invoices'] = count($ids);

        // Payments
        $ids = $db->query("SELECT id FROM nato_payments WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('payment', (int) $r['id']); }
        $log['counts']['payments'] = count($ids);

        // Conversations
        $ids = $db->query("SELECT id FROM nato_conversations WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('conversation', (int) $r['id']); }
        $log['counts']['conversations'] = count($ids);

        // Student Goals
        $ids = $db->query("SELECT id FROM nato_student_goals WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('goal', (int) $r['id']); }
        $log['counts']['goals'] = count($ids);

        // Student Achievements
        $ids = $db->query("SELECT id FROM nato_student_achievements WHERE tenant_id=?", [$tenantId])->getResultArray();
        foreach ($ids as $r) { self::index('achievement', (int) $r['id']); }
        $log['counts']['achievements'] = count($ids);

        return $log;
    }

    // ─── Private: upsert ─────────────────────────────────────────────────────

    private static function upsert(array $entry): void
    {
        $db = \Config\Database::connect();
        $entry['updated_at'] = date('Y-m-d H:i:s');

        $existing = $db->table('nato_search_index')
            ->where('entity_type', $entry['entity_type'])
            ->where('entity_id',   $entry['entity_id'])
            ->get()->getRowArray();

        if ($existing) {
            $db->table('nato_search_index')
                ->where('id', $existing['id'])
                ->update($entry);
        } else {
            $db->table('nato_search_index')->insert($entry);
        }
    }

    // ─── Entity Builders ─────────────────────────────────────────────────────

    private static function buildStudent(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT s.id, s.tenant_id, s.first_name, s.last_name, s.student_login_id, s.student_code, s.status,
                    t.name AS school_name
             FROM nato_students s
             LEFT JOIN nato_tenants t ON t.id = s.tenant_id
             WHERE s.id = ?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $name = trim($r['first_name'] . ' ' . $r['last_name']);
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'student',
            'entity_id'   => $id,
            'owner_id'    => $id,
            'title'       => $name,
            'subtitle'    => ($r['student_code'] ?? '') . ($r['student_login_id'] ? ' · ' . $r['student_login_id'] : ''),
            'keywords'    => implode(' ', array_filter([$name, $r['student_code'], $r['student_login_id'], $r['status']])),
            'url'         => 'admin/students/view/' . $id,
            'icon'        => 'ri-user-line',
            'portal'      => 'admin,teacher',
            'searchable'  => 1,
        ];
    }

    private static function buildTeacher(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT id, tenant_id, first_name, last_name, email, role, status FROM nato_users WHERE id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $name = trim($r['first_name'] . ' ' . $r['last_name']);
        $roleLabel = ucwords(str_replace('_', ' ', $r['role'] ?? 'teacher'));
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'teacher',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $name,
            'subtitle'    => $roleLabel . ($r['email'] ? ' · ' . $r['email'] : ''),
            'keywords'    => implode(' ', array_filter([$name, $r['email'], $r['role']])),
            'url'         => 'admin/teachers/view/' . $id,
            'icon'        => 'ri-user-star-line',
            'portal'      => 'admin',
            'searchable'  => 1,
        ];
    }

    private static function buildParent(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT p.id, p.tenant_id, p.name, p.email, p.phone, p.status,
                    (SELECT COUNT(*) FROM nato_students s WHERE s.parent_account_id = p.id) AS children
             FROM nato_parent_accounts p WHERE p.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'parent',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'] ?? '',
            'subtitle'    => $r['email'] . ($r['phone'] ? ' · ' . $r['phone'] : ''),
            'keywords'    => implode(' ', array_filter([$r['name'], $r['email'], $r['phone']])),
            'url'         => 'admin/students?parent_email=' . urlencode($r['email'] ?? ''),
            'icon'        => 'ri-parent-line',
            'portal'      => 'admin',
            'searchable'  => 1,
        ];
    }

    private static function buildAffiliate(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT id, name, email, phone, status, is_rental, school_id
             FROM nato_tenants WHERE id=? AND type='affiliate'", [$id]
        )->getRowArray();

        if (!$r) return null;

        $type = $r['is_rental'] ? 'Rental Affiliate' : 'Affiliate';
        return [
            'tenant_id'   => (int) ($r['school_id'] ?? $id),
            'entity_type' => 'affiliate',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'] ?? '',
            'subtitle'    => $type . ($r['email'] ? ' · ' . $r['email'] : ''),
            'keywords'    => implode(' ', array_filter([$r['name'], $r['email'], $r['phone'], $type])),
            'url'         => $r['is_rental'] ? 'admin/rental-affiliates/view/' . $id : 'admin/affiliates/view/' . $id,
            'icon'        => $r['is_rental'] ? 'ri-building-4-line' : 'ri-store-2-line',
            'portal'      => 'admin',
            'searchable'  => 1,
        ];
    }

    private static function buildClass(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT c.id, c.tenant_id, c.name, c.status, c.schedule_day, c.start_time, c.end_time,
                    s.name AS semester, l.name AS location,
                    CONCAT(t.first_name,' ',t.last_name) AS teacher
             FROM nato_classes c
             LEFT JOIN nato_semesters s ON s.id = c.semester_id
             LEFT JOIN nato_locations l ON l.id = c.location_id
             LEFT JOIN nato_users t     ON t.id = c.teacher_id
             WHERE c.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $sub = array_filter([$r['semester'], $r['location'], $r['teacher']]);
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'class',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'],
            'subtitle'    => implode(' · ', $sub),
            'keywords'    => implode(' ', array_filter([$r['name'], $r['semester'], $r['location'], $r['teacher'], $r['schedule_day'], $r['status']])),
            'url'         => 'admin/classes/view/' . $id,
            'icon'        => 'ri-book-open-line',
            'portal'      => 'admin,teacher,student,parent',
            'searchable'  => 1,
        ];
    }

    private static function buildSemester(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT s.id, s.tenant_id, s.name, s.status, s.start_date, s.end_date,
                    l.name AS location
             FROM nato_semesters s
             LEFT JOIN nato_locations l ON l.id = s.location_id
             WHERE s.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $dates = '';
        if ($r['start_date']) {
            $dates = date('M j, Y', strtotime($r['start_date']));
            if ($r['end_date']) $dates .= ' – ' . date('M j, Y', strtotime($r['end_date']));
        }
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'semester',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'],
            'subtitle'    => implode(' · ', array_filter([$r['location'], $dates])),
            'keywords'    => implode(' ', array_filter([$r['name'], $r['location'], $r['status']])),
            'url'         => 'admin/semesters',
            'icon'        => 'ri-calendar-2-line',
            'portal'      => 'admin,teacher',
            'searchable'  => 1,
        ];
    }

    private static function buildLocation(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT id, tenant_id, name, address, city, status FROM nato_locations WHERE id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'location',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'],
            'subtitle'    => implode(', ', array_filter([$r['address'], $r['city']])),
            'keywords'    => implode(' ', array_filter([$r['name'], $r['address'], $r['city'], $r['status']])),
            'url'         => 'admin/locations',
            'icon'        => 'ri-map-pin-2-line',
            'portal'      => 'admin,teacher',
            'searchable'  => 1,
        ];
    }

    private static function buildProduct(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT id, tenant_id, name, description, category, sku, price, rental_fee, kind, type, status
             FROM nato_products WHERE id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $priceStr = $r['kind'] === 'rental'
            ? '$' . number_format((float) ($r['rental_fee'] ?? 0), 2) . '/month'
            : '$' . number_format((float) ($r['price'] ?? 0), 2);
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'product',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'],
            'subtitle'    => ucfirst($r['category'] ?? '') . ' · ' . $priceStr,
            'keywords'    => implode(' ', array_filter([$r['name'], $r['sku'], $r['category'], $r['description'], $r['type']])),
            'url'         => 'admin/products',
            'icon'        => 'ri-box-3-line',
            'portal'      => 'admin,teacher,student',
            'searchable'  => 1,
        ];
    }

    private static function buildEvent(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT id, tenant_id, name, description, type, status, event_date, venue
             FROM nato_events WHERE id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $dateStr = $r['event_date'] ? date('M j, Y', strtotime($r['event_date'])) : '';
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'event',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'],
            'subtitle'    => implode(' · ', array_filter([ucfirst($r['type'] ?? ''), $dateStr, $r['venue']])),
            'keywords'    => implode(' ', array_filter([$r['name'], $r['type'], $r['venue'], $r['status'], $dateStr])),
            // nato_events is served by Admin\SchoolEvents — admin/events is the legacy Administrative Management Tool.
            'url'         => 'admin/school-events/view/' . $id,
            'icon'        => 'ri-mic-2-line',
            'portal'      => 'admin,teacher,student,parent',
            'searchable'  => 1,
        ];
    }

    private static function buildInvoice(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT o.id, o.tenant_id, o.bill_id, o.payable_amount, o.due_amount, o.status, o.created_at,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name, s.id AS student_id
             FROM nato_orders o
             LEFT JOIN nato_students s ON s.id = o.student_id
             WHERE o.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'invoice',
            'entity_id'   => $id,
            'owner_id'    => $r['student_id'] ? (int) $r['student_id'] : null,
            'title'       => 'Invoice ' . ($r['bill_id'] ?? '#' . $id),
            'subtitle'    => ($r['student_name'] ?? '') . ' · $' . number_format((float) $r['payable_amount'], 2) . ' · ' . ucfirst($r['status'] ?? ''),
            'keywords'    => implode(' ', array_filter([$r['bill_id'], $r['student_name'], $r['status']])),
            'url'         => 'admin/invoices/view/' . $id,
            'icon'        => 'ri-file-list-3-line',
            'portal'      => 'admin',
            'searchable'  => 1,
        ];
    }

    private static function buildPayment(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT p.id, p.tenant_id, p.amount, p.status, p.paid_at, p.transaction_ref, p.method,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name, s.id AS student_id
             FROM nato_payments p
             LEFT JOIN nato_students s ON s.id = p.student_id
             WHERE p.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $dateStr = $r['paid_at'] ? date('M j, Y', strtotime($r['paid_at'])) : '';
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'payment',
            'entity_id'   => $id,
            'owner_id'    => $r['student_id'] ? (int) $r['student_id'] : null,
            'title'       => '$' . number_format((float) $r['amount'], 2) . ' Payment',
            'subtitle'    => implode(' · ', array_filter([$r['student_name'], ucfirst($r['method'] ?? ''), $dateStr])),
            'keywords'    => implode(' ', array_filter([$r['transaction_ref'], $r['student_name'], $r['status'], $r['method']])),
            'url'         => 'admin/payments',
            'icon'        => 'ri-bank-card-line',
            'portal'      => 'admin',
            'searchable'  => 1,
        ];
    }

    private static function buildConversation(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT c.id, c.tenant_id, c.name, c.created_at,
                    (SELECT GROUP_CONCAT(DISTINCT COALESCE(u.first_name,'') SEPARATOR ', ')
                     FROM nato_conversation_participants cp
                     LEFT JOIN nato_users u ON u.id=cp.participant_id AND cp.participant_type='user'
                     WHERE cp.conversation_id=c.id) AS participants
             FROM nato_conversations c WHERE c.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'conversation',
            'entity_id'   => $id,
            'owner_id'    => null,
            'title'       => $r['name'] ?: 'Conversation',
            'subtitle'    => $r['participants'] ?? '',
            'keywords'    => implode(' ', array_filter([$r['name'], $r['participants']])),
            'url'         => 'admin/messages',
            'icon'        => 'ri-chat-3-line',
            'portal'      => 'admin,teacher',
            'searchable'  => 1,
        ];
    }

    private static function buildGoal(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT g.id, g.tenant_id, g.student_id, g.title, g.description, g.status, g.target_date,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name
             FROM nato_student_goals g
             LEFT JOIN nato_students s ON s.id = g.student_id
             WHERE g.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $dueStr = $r['target_date'] ? date('M j, Y', strtotime($r['target_date'])) : '';
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'goal',
            'entity_id'   => $id,
            'owner_id'    => (int) $r['student_id'],
            'title'       => $r['title'],
            'subtitle'    => implode(' · ', array_filter([$r['student_name'], ucfirst($r['status'] ?? ''), $dueStr ? 'Due ' . $dueStr : ''])),
            'keywords'    => implode(' ', array_filter([$r['title'], $r['description'], $r['student_name'], $r['status']])),
            'url'         => 'admin/students/view/' . (int) $r['student_id'],
            'icon'        => 'ri-flag-line',
            'portal'      => 'admin,teacher,student,parent',
            'searchable'  => 1,
        ];
    }

    private static function buildAchievement(int $id): ?array
    {
        $r = \Config\Database::connect()->query(
            "SELECT a.id, a.tenant_id, a.student_id, a.title, a.description, a.badge_icon, a.awarded_date,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name
             FROM nato_student_achievements a
             LEFT JOIN nato_students s ON s.id = a.student_id
             WHERE a.id=?", [$id]
        )->getRowArray();

        if (!$r) return null;

        $dateStr = $r['awarded_date'] ? date('M j, Y', strtotime($r['awarded_date'])) : '';
        return [
            'tenant_id'   => (int) $r['tenant_id'],
            'entity_type' => 'achievement',
            'entity_id'   => $id,
            'owner_id'    => (int) $r['student_id'],
            'title'       => $r['title'],
            'subtitle'    => implode(' · ', array_filter([$r['student_name'], $dateStr])),
            'keywords'    => implode(' ', array_filter([$r['title'], $r['description'], $r['student_name']])),
            'url'         => 'admin/students/view/' . (int) $r['student_id'],
            'icon'        => $r['badge_icon'] ?: 'ri-trophy-line',
            'portal'      => 'admin,teacher,student,parent',
            'searchable'  => 1,
        ];
    }
}
