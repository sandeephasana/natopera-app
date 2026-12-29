<?php

namespace App\Controllers\Parents;

/**
 * E011 — Command Center search for Parent portal.
 * Shows parent-visible entities; personal records filtered to active child.
 */
class CommandSearch extends \App\Controllers\Parents\BaseParent
{
    public function search(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        if (strlen($q) < 1) {
            return $this->response->setJSON(['results' => [], 'total' => 0]);
        }

        $db      = \Config\Database::connect();
        $childId = (int) session()->get('active_child_id');

        $rows = $db->table('nato_search_index')
            ->where('tenant_id', $this->pTenant)
            ->where('searchable', 1)
            ->where("FIND_IN_SET('parent', portal) > 0")
            ->groupStart()
                ->where('owner_id', null)
                ->orWhere('owner_id', $childId > 0 ? $childId : 0)
            ->groupEnd()
            ->groupStart()
                ->like('title',    $q)
                ->orLike('subtitle', $q)
                ->orLike('keywords', $q)
            ->groupEnd()
            ->orderBy('entity_type', 'ASC')
            ->orderBy('title',       'ASC')
            ->limit(30)
            ->get()->getResultArray();

        // Index rows carry the admin destination; rewrite to parent-portal pages.
        $rows = \App\Services\SearchIndexService::mapRowsForPortal($rows, 'parent');

        return $this->response->setJSON([
            'results' => $this->groupResults($rows),
            'total'   => count($rows),
        ]);
    }

    private function groupResults(array $rows): array
    {
        $order  = ['class', 'event', 'semester', 'location', 'goal', 'achievement'];
        $groups = [];
        foreach ($rows as $r) { $groups[$r['entity_type']][] = $r; }
        $sorted = [];
        foreach ($order as $type) {
            if (!empty($groups[$type])) { $sorted[$type] = $groups[$type]; }
        }
        return $sorted;
    }
}
