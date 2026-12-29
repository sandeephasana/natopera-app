<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * AnnouncementModel — Phase 11 Step 36 (nato_announcements)
 */
class AnnouncementModel extends Model
{
    protected $table         = 'nato_announcements';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'author_id', 'title', 'body', 'audience',
        'class_id', 'pinned', 'published_at', 'expires_at', 'created_at',
    ];

    public const AUDIENCES = ['all', 'students', 'teachers', 'staff', 'parents'];

    public function getForTenant(int $tenantId, array $filters = []): array
    {
        $b = $this->db->table('nato_announcements a')
            ->select('a.*,
                      CONCAT(u.first_name," ",u.last_name) AS author_name,
                      c.name AS class_name')
            ->join('nato_users u',   'u.id = a.author_id', 'left')
            ->join('nato_classes c', 'c.id = a.class_id',  'left')
            ->where('a.tenant_id', $tenantId);

        if (!empty($filters['audience'])) $b->like('a.audience', $filters['audience']);
        if (!empty($filters['search']))   $b->like('a.title', $filters['search']);

        return $b->orderBy('a.pinned', 'DESC')
                 ->orderBy('a.created_at', 'DESC')
                 ->get()->getResultArray();
    }

    public function getById(int $id, int $tenantId): ?array
    {
        $row = $this->db->table('nato_announcements')
            ->where('id', $id)->where('tenant_id', $tenantId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createAnnouncement(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('nato_announcements')->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateAnnouncement(int $id, int $tenantId, array $data): bool
    {
        return $this->db->table('nato_announcements')
            ->where('id', $id)->where('tenant_id', $tenantId)->update($data);
    }

    public function deleteAnnouncement(int $id, int $tenantId): bool
    {
        return $this->db->table('nato_announcements')
            ->where('id', $id)->where('tenant_id', $tenantId)->delete();
    }

    public function togglePin(int $id, int $tenantId): void
    {
        $a = $this->getById($id, $tenantId);
        if ($a) {
            $this->db->table('nato_announcements')->where('id', $id)
                ->update(['pinned' => $a['pinned'] ? 0 : 1]);
        }
    }

    /**
     * Returns ['users' => [user_id, ...], 'students' => [student_id, ...]]
     * so the controller can push to the correct nato_notifications column.
     */
    public function resolveRecipients(int $tenantId, string $audience, ?int $classId = null): array
    {
        $aud          = array_filter(array_map('trim', explode(',', $audience)));
        $wantStudents = in_array('all', $aud) || in_array('students', $aud) || in_array('parents', $aud);
        $userRoles    = [];

        if (in_array('all', $aud)) {
            $userRoles = ['teacher', 'asst_teacher', 'staff'];
        } else {
            if (in_array('teachers', $aud)) { $userRoles[] = 'teacher'; $userRoles[] = 'asst_teacher'; }
            if (in_array('staff', $aud))      $userRoles[] = 'staff';
        }

        // Staff / teacher user IDs (from nato_users)
        $userIds = $userRoles
            ? array_column(
                $this->db->table('nato_users')->select('id')
                    ->where('tenant_id', $tenantId)
                    ->whereIn('role', $userRoles)
                    ->where('status', 'active')
                    ->get()->getResultArray(),
                'id'
              )
            : [];

        // Student IDs (from nato_students, not nato_users)
        $studentIds = [];
        if ($wantStudents) {
            if ($classId) {
                // Class-scoped: only enrolled students in that class
                $studentIds = array_column(
                    $this->db->table('nato_enrollments')->select('student_id')
                        ->where('class_id', $classId)->where('status', 'active')
                        ->get()->getResultArray(),
                    'student_id'
                );
            } else {
                $studentIds = array_column(
                    $this->db->table('nato_students')->select('id')
                        ->where('tenant_id', $tenantId)->where('status', 'active')
                        ->get()->getResultArray(),
                    'id'
                );
            }
        }

        return ['users' => $userIds, 'students' => $studentIds];
    }

    public function getStats(int $tenantId): array
    {
        $db = $this->db;
        return [
            'total'   => $db->table('nato_announcements')->where('tenant_id', $tenantId)->countAllResults(),
            'pinned'  => $db->table('nato_announcements')->where('tenant_id', $tenantId)->where('pinned', 1)->countAllResults(),
            'active'  => $db->table('nato_announcements')->where('tenant_id', $tenantId)
                            ->groupStart()->where('expires_at IS NULL', null, false)->orWhere('expires_at >', date('Y-m-d H:i:s'))->groupEnd()
                            ->countAllResults(),
        ];
    }

    public function getClassesForSelect(int $tenantId): array
    {
        return $this->db->table('nato_classes')
            ->select('id, name')->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('name', 'ASC')->get()->getResultArray();
    }
}
