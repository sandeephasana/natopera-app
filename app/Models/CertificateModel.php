<?php

namespace App\Models;

use CodeIgniter\Model;

class CertificateModel extends Model
{
    protected $table         = 'nato_certificates';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'tenant_id', 'student_id', 'class_id', 'certificate_type',
        'title', 'subtitle', 'issued_by_id', 'issued_by_name',
        'issued_date', 'expiry_date', 'notes', 'status',
    ];
    protected $useTimestamps = true;

    public function forStudent(int $studentId): array
    {
        return $this->db->table('nato_certificates c')
            ->select('c.*, nc.name AS class_name')
            ->join('nato_classes nc', 'nc.id = c.class_id', 'left')
            ->where('c.student_id', $studentId)
            ->where('c.status', 'active')
            ->orderBy('c.issued_date', 'DESC')
            ->get()->getResultArray();
    }

    public function forTenant(int $tenantId, array $filters = [], int $perPage = 50, int $offset = 0): array
    {
        $q = $this->db->table('nato_certificates c')
            ->select('c.*, ns.student_code, ns.first_name, ns.last_name, nc.name AS class_name')
            ->join('nato_students ns', 'ns.id = c.student_id', 'left')
            ->join('nato_classes nc', 'nc.id = c.class_id', 'left')
            ->where('c.tenant_id', $tenantId)
            ->orderBy('c.issued_date', 'DESC')
            ->limit($perPage, $offset);

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $q->groupStart()
              ->like('c.title', $s)
              ->orLike('ns.first_name', $s)
              ->orLike('ns.last_name', $s)
              ->orLike('ns.student_code', $s)
              ->groupEnd();
        }
        if (!empty($filters['type']))   $q->where('c.certificate_type', $filters['type']);
        if (!empty($filters['status'])) $q->where('c.status', $filters['status']);
        if (!empty($filters['class']))  $q->where('c.class_id', $filters['class']);

        return $q->get()->getResultArray();
    }

    public function countForTenant(int $tenantId, array $filters = []): int
    {
        $q = $this->db->table('nato_certificates c')
            ->join('nato_students ns', 'ns.id = c.student_id', 'left')
            ->where('c.tenant_id', $tenantId);

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $q->groupStart()
              ->like('c.title', $s)
              ->orLike('ns.first_name', $s)
              ->orLike('ns.last_name', $s)
              ->orLike('ns.student_code', $s)
              ->groupEnd();
        }
        if (!empty($filters['type']))   $q->where('c.certificate_type', $filters['type']);
        if (!empty($filters['status'])) $q->where('c.status', $filters['status']);
        if (!empty($filters['class']))  $q->where('c.class_id', $filters['class']);

        return $q->countAllResults();
    }

    public function getWithStudent(int $id): ?array
    {
        $row = $this->db->table('nato_certificates c')
            ->select('c.*, ns.first_name, ns.last_name, ns.student_code, nc.name AS class_name')
            ->join('nato_students ns', 'ns.id = c.student_id', 'left')
            ->join('nato_classes nc', 'nc.id = c.class_id', 'left')
            ->where('c.id', $id)
            ->get()->getRowArray();
        return $row ?: null;
    }
}
