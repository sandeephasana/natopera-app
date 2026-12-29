<?php

namespace App\Controllers\Teacher;

use App\Controllers\BaseController;

/**
 * E011 — Command Center search for Teacher portal.
 * Filters by FIND_IN_SET('teacher', portal) — teachers see students, classes,
 * events, products, goals, achievements; not billing, affiliates, or admin-only.
 */
class CommandSearch extends BaseController
{
    private int $tenantId;

    public function __construct()
    {
        $role = (string) session()->get('user_role');
        if (!in_array($role, ['teacher', 'asst_teacher'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function search(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        if (strlen($q) < 1) {
            return $this->response->setJSON(['results' => [], 'total' => 0]);
        }

        $db = \Config\Database::connect();

        $rows = $db->table('nato_search_index')
            ->where('tenant_id', $this->tenantId)
            ->where('searchable', 1)
            ->where("FIND_IN_SET('teacher', portal) > 0")
            ->groupStart()
                ->like('title',    $q)
                ->orLike('subtitle', $q)
                ->orLike('keywords', $q)
            ->groupEnd()
            ->orderBy('entity_type', 'ASC')
            ->orderBy('title',       'ASC')
            ->limit(40)
            ->get()->getResultArray();

        // Index rows carry the admin destination; rewrite to teacher-portal pages.
        $rows = \App\Services\SearchIndexService::mapRowsForPortal($rows, 'teacher');

        return $this->response->setJSON([
            'results' => $this->groupResults($rows),
            'total'   => count($rows),
        ]);
    }

    private function groupResults(array $rows): array
    {
        $order  = ['student', 'class', 'semester', 'location', 'product', 'event', 'goal', 'achievement', 'conversation'];
        $groups = [];
        foreach ($rows as $r) { $groups[$r['entity_type']][] = $r; }
        $sorted = [];
        foreach ($order as $type) {
            if (!empty($groups[$type])) { $sorted[$type] = $groups[$type]; }
        }
        return $sorted;
    }
}
