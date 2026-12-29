<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;

/**
 * E011 — Command Center search for Student portal.
 * Shows only student-portal entities; personal records (goals, achievements)
 * filtered by owner_id = this student's ID.
 */
class CommandSearch extends BaseController
{
    private int $tenantId;
    private int $studentId;

    public function __construct()
    {
        if ((string) session()->get('user_role') !== 'student') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenantId  = (int) session()->get('tenant_id');
        $this->studentId = (int) session()->get('user_id');
    }

    public function search(): \CodeIgniter\HTTP\ResponseInterface
    {
        $q = trim((string) ($this->request->getGet('q') ?? ''));

        if (strlen($q) < 1) {
            return $this->response->setJSON(['results' => [], 'total' => 0]);
        }

        $db = \Config\Database::connect();

        // Shared records (no owner, student-visible) OR personal records owned by this student
        $rows = $db->table('nato_search_index')
            ->where('tenant_id', $this->tenantId)
            ->where('searchable', 1)
            ->where("FIND_IN_SET('student', portal) > 0")
            ->groupStart()
                ->where('owner_id', null)
                ->orWhere('owner_id', $this->studentId)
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

        // Index rows carry the admin destination; rewrite to student-portal pages.
        $rows = \App\Services\SearchIndexService::mapRowsForPortal($rows, 'student');

        return $this->response->setJSON([
            'results' => $this->groupResults($rows),
            'total'   => count($rows),
        ]);
    }

    private function groupResults(array $rows): array
    {
        $order  = ['class', 'event', 'product', 'semester', 'location', 'goal', 'achievement'];
        $groups = [];
        foreach ($rows as $r) { $groups[$r['entity_type']][] = $r; }
        $sorted = [];
        foreach ($order as $type) {
            if (!empty($groups[$type])) { $sorted[$type] = $groups[$type]; }
        }
        return $sorted;
    }
}
