<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentAchievementModel extends Model
{
    protected $table      = 'nato_student_achievements';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /** Preset achievement types: title => [icon, color]. */
    public const PRESETS = [
        'Best Performer'       => ['ri-trophy-line',          '#0ea5e9'],
        'Stage Star'           => ['ri-star-line',            '#f59e0b'],
        'Perfect Attendance'   => ['ri-calendar-check-line',  '#059669'],
        'Most Improved'        => ['ri-arrow-up-circle-line', '#0284c7'],
        'Dedication Award'     => ['ri-heart-line',           '#ef4444'],
        'Creative Excellence'  => ['ri-lightbulb-line',       '#d97706'],
        'Outstanding Practice' => ['ri-music-2-line',         '#0891b2'],
        'Custom'               => ['ri-award-line',           '#000'],
    ];

    public function forStudent(int $studentId, ?int $tenantId = null): array
    {
        return $this->forStudents([$studentId], $tenantId)[$studentId] ?? [];
    }

    /**
     * Achievements for many students in one query — E013.5 §4.
     * forStudent() delegates here so there is one definition.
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

        $q = $this->db->table('nato_student_achievements')
            ->whereIn('student_id', $ids)
            ->orderBy('awarded_date', 'DESC');
        if ($tenantId !== null) {
            $q->where('tenant_id', $tenantId);
        }

        $out = [];
        foreach ($q->get()->getResultArray() as $r) {
            $out[(int) $r['student_id']][] = $r;
        }
        return $out;
    }

    /** Returns true if the same title was awarded to this student within the past 7 days. */
    public function recentlyAwarded(int $studentId, int $tenantId, string $title): bool
    {
        return (bool) $this->db->table('nato_student_achievements')
            ->where('student_id', $studentId)
            ->where('tenant_id', $tenantId)
            ->where('title', $title)
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-7 days')))
            ->countAllResults();
    }

    public function award(array $data): int
    {
        $title = $data['title'];
        $icon  = $data['badge_icon'] ?? 'ri-award-line';
        $color = $data['badge_color'] ?? '#0ea5e9';

        if (isset(self::PRESETS[$title])) {
            [$icon, $color] = self::PRESETS[$title];
        }

        $this->db->table('nato_student_achievements')->insert([
            'tenant_id'       => (int) $data['tenant_id'],
            'student_id'      => (int) $data['student_id'],
            'awarded_by'      => ($data['awarded_by'] ?? null) ?: null,
            'awarded_by_name' => $data['awarded_by_name'] ?? null,
            'title'           => $title,
            'description'     => ($data['description'] ?? null) ?: null,
            'badge_icon'      => $icon,
            'badge_color'     => $color,
            'awarded_date'    => ($data['awarded_date'] ?? null) ?: date('Y-m-d'),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        if ($id > 0) { \App\Services\SearchIndexService::index('achievement', $id); }
        return $id;
    }
}
