<?php

namespace App\Models;

use CodeIgniter\Model;

class SemesterModel extends Model
{
    protected $table         = 'nato_semesters';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'location_id', 'name', 'start_date', 'end_date', 'status', 'priority', 'is_priority'];

    protected $afterInsert = ['syncSearchIndex'];
    protected $afterUpdate = ['syncSearchIndex'];

    protected function syncSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::index('semester', $id); }
        return $data;
    }

    public function getForTenant(int $tenantId): array
    {
        return $this->db->table('nato_semesters s')
            ->select('s.*, l.name AS location_name,
                          (SELECT COUNT(*) FROM nato_classes c WHERE c.semester_id = s.id) AS class_count,
                          (SELECT COUNT(*) FROM nato_enrollments e JOIN nato_classes c ON c.id = e.class_id WHERE c.semester_id = s.id AND e.status = "active") AS enrollment_count')
            ->join('nato_locations l', 'l.id = s.location_id', 'left')
            ->where('s.tenant_id', $tenantId)
            ->orderBy('s.priority', 'ASC')
            ->orderBy('s.start_date', 'DESC')
            ->get()->getResultArray();
    }

    public function getActive(int $tenantId): ?array
    {
        $row = $this->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('priority', 'ASC')->first();
        return $row ?: null;
    }

    public function getForSelect(int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('priority', 'ASC')
            ->findAll();
    }

    // Multiple semesters may be active at once (overlapping semesters are
    // supported), so activating one does NOT deactivate the others.
    public function setActive(int $id, int $tenantId): void
    {
        $this->where('id', $id)->where('tenant_id', $tenantId)
            ->set(['status' => 'active'])->update();
    }

    /** All currently-active semesters (overlap-aware). */
    public function getAllActive(int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)->where('status', 'active')
            ->orderBy('priority', 'ASC')->orderBy('start_date', 'DESC')->findAll();
    }

    public function archive(int $id): void
    {
        // V2.0.006: archiving a semester also drops its Priority flag, so an
        // archived semester can never remain the default academic context.
        $this->update($id, ['status' => 'archived', 'is_priority' => 0]);
    }

    public function canDelete(int $id): bool
    {
        return $this->db->table('nato_classes')->where('semester_id', $id)->countAllResults() === 0;
    }

    // ── Clone a semester (year rollover) ──────────────────────────────────
    //
    // Copies the semester + its classes (schedule, teacher, location, fees).
    // With $withStudents, active enrollments are copied into the cloned classes.
    // Attendance & payments are never copied (they belong to the old term).
    //
    // @return array{semester_id:int, classes:int, students:int}
    public function cloneSemester(int $sourceId, int $tenantId, array $opts): ?array
    {
        $src = $this->where('id', $sourceId)->where('tenant_id', $tenantId)->first();
        if (!$src) return null;

        $withStudents = !empty($opts['with_students']);
        $db = $this->db;
        $db->transStart();

        // 1. New semester (starts active, next priority)
        $priority = (int) $this->where('tenant_id', $tenantId)->countAllResults() + 1;
        $this->insert([
            'tenant_id'  => $tenantId,
            'location_id' => $src['location_id'] ?? null,
            'name'       => trim(($opts['name'] ?? '') ?: ($src['name'] . ' (Copy)')),
            'start_date' => ($opts['start_date'] ?? null) ?: $src['start_date'],
            'end_date'   => ($opts['end_date'] ?? null)   ?: $src['end_date'],
            'status'     => 'active',
            'priority'   => $priority,
        ]);
        $newSemId = (int) $this->getInsertID();

        // 2. Copy each class, building old→new id map
        $classes = $db->table('nato_classes')
            ->where('tenant_id', $tenantId)->where('semester_id', $sourceId)
            // V5.9.613 — archived classes stay behind (archived_at is not a copied
            // field, so they used to come back as active classes in the new term).
            ->where('archived_at IS NULL', null, false)
            ->get()->getResultArray();
        $fromTerm = [$src['start_date'] ?? null, $src['end_date'] ?? null];
        $toTerm   = [($opts['start_date'] ?? null) ?: ($src['start_date'] ?? null), ($opts['end_date'] ?? null) ?: ($src['end_date'] ?? null)];

        $classModel  = new ClassModel();
        $studentCnt  = 0;
        $classCnt    = 0;
        foreach ($classes as $c) {
            $oldClassId = (int) $c['id'];
            unset($c['id'], $c['created_at'], $c['updated_at']);
            $c = ClassModel::mapDatesToTerm($c, $fromTerm, $toTerm);   // V5.9.613
            $c['semester_id'] = $newSemId;
            $c['status']      = 'active';
            $classModel->insert($c);
            $newClassId = (int) $classModel->getInsertID();
            $classModel->copyTeam($oldClassId, $newClassId, $tenantId);
            $classModel->copyMaterials($oldClassId, $newClassId, $tenantId);   // V5.9.618
            $classCnt++;

            if ($withStudents) {
                $studentCnt += $classModel->copyEnrollments($oldClassId, $newClassId, $tenantId, $newSemId);
            }
        }

        $db->transComplete();
        if ($db->transStatus() === false) return null;

        return ['semester_id' => $newSemId, 'classes' => $classCnt, 'students' => $studentCnt];
    }
}
