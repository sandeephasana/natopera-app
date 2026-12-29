<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentGoalModel extends Model
{
    protected $table      = 'nato_student_goals';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function forStudent(int $studentId, ?int $tenantId = null): array
    {
        return $this->forStudents([$studentId], $tenantId)[$studentId] ?? [];
    }

    /**
     * Goals for many students in one query, same ordering — E013.5 §4.
     * forStudent() delegates here so the ordering rule lives in one place.
     *
     * @param int[] $studentIds
     * @return array<int, array<int, array<string,mixed>>> keyed by student id
     */
    public function forStudents(array $studentIds, ?int $tenantId = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$ids) {
            return [];
        }

        $q = $this->db->table('nato_student_goals g')
            ->select('g.*, c.name AS class_name')
            ->join('nato_classes c', 'c.id = g.class_id', 'left')
            ->whereIn('g.student_id', $ids)
            ->orderBy("FIELD(g.status,'active','achieved','dropped')", '', false)
            ->orderBy('g.created_at', 'DESC');
        if ($tenantId !== null) {
            $q->where('g.tenant_id', $tenantId);
        }

        $out = [];
        foreach ($q->get()->getResultArray() as $r) {
            $out[(int) $r['student_id']][] = $r;
        }
        return $out;
    }

    public function add(array $data): int
    {
        $this->db->table('nato_student_goals')->insert([
            'tenant_id'   => (int) $data['tenant_id'],
            'student_id'  => (int) $data['student_id'],
            'class_id'    => ($data['class_id'] ?? null) ?: null,
            'set_by'      => ($data['set_by'] ?? null) ?: null,
            'set_by_name' => $data['set_by_name'] ?? null,
            'title'       => $data['title'],
            'description' => ($data['description'] ?? null) ?: null,
            'target_date' => ($data['target_date'] ?? null) ?: null,
            'status'      => 'active',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        if ($id > 0) { \App\Services\SearchIndexService::index('goal', $id); }
        return $id;
    }

    public function updateStatus(int $id, string $status, int $setBy): bool
    {
        $allowed = ['active', 'achieved', 'dropped'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        $data = ['status' => $status];
        if ($status === 'achieved') {
            $data['achieved_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table('nato_student_goals')
            ->where('id', $id)
            ->where('set_by', $setBy)
            ->update($data);
        $ok = $this->db->affectedRows() > 0;
        if ($ok) { \App\Services\SearchIndexService::index('goal', $id); }
        return $ok;
    }

    public function countActive(int $studentId): int
    {
        return (int) $this->db->table('nato_student_goals')
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->countAllResults();
    }
}
