<?php

namespace App\Models;

use CodeIgniter\Model;

class LocationModel extends Model
{
    protected $table         = 'nato_locations';
    protected $primaryKey    = 'id';
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';
    protected $allowedFields  = ['tenant_id', 'name', 'address', 'city', 'phone', 'phone_country_code', 'status'];

    protected $afterInsert = ['syncSearchIndex'];
    protected $afterUpdate = ['syncSearchIndex'];
    protected $afterDelete = ['dropSearchIndex'];

    protected function syncSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::index('location', $id); }
        return $data;
    }

    protected function dropSearchIndex(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) { \App\Services\SearchIndexService::remove('location', $id); }
        return $data;
    }

    public function getForTenant(int $tenantId): array
    {
        return $this->db->table('nato_locations l')
            ->select('l.*, (SELECT COUNT(*) FROM nato_classes c WHERE c.location_id = l.id AND c.status = "active") AS class_count')
            ->where('l.tenant_id', $tenantId)
            ->orderBy('l.name', 'ASC')
            ->get()->getResultArray();
    }

    public function getActive(int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)->where('status', 1)->orderBy('name', 'ASC')->findAll();
    }

    public function canDelete(int $id): bool
    {
        return $this->db->table('nato_classes')->where('location_id', $id)->countAllResults() === 0;
    }
}
