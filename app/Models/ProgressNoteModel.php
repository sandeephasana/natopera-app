<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Student progress notes — teacher/admin feedback, performance reviews, practice
 * notes and progress entries. Shared notes surface in the student + parent
 * portals; internal notes stay staff-only.
 */
class ProgressNoteModel extends Model
{
    protected $table         = 'nato_progress_notes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'student_id', 'class_id', 'teacher_id', 'author_name',
        'note_type', 'title', 'body', 'rating', 'shared', 'created_at', 'updated_at',
    ];

    public const TYPES = [
        'feedback' => 'Feedback',
        'review'   => 'Performance Review',
        'practice' => 'Practice Note',
        'progress' => 'Progress Update',
    ];

    /** Notes for a student (optionally only the ones shared with student/parent). */
    public function forStudent(int $studentId, bool $sharedOnly = false): array
    {
        $b = $this->db->table('nato_progress_notes n')
            ->select('n.*, c.name AS class_name')
            ->join('nato_classes c', 'c.id = n.class_id', 'left')
            ->where('n.student_id', $studentId);
        if ($sharedOnly) {
            $b->where('n.shared', 1);
        }
        return $b->orderBy('n.created_at', 'DESC')->get()->getResultArray();
    }

    /** Create a note (created_at stamped here). */
    public function add(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['rating']     = ($data['rating'] ?? null) ?: null;
        $this->db->table('nato_progress_notes')->insert($data);
        return (int) $this->db->insertID();
    }

    /** Recent notes authored by a teacher (for the teacher dashboard). */
    public function recentByTeacher(int $teacherId, int $limit = 8): array
    {
        return $this->db->table('nato_progress_notes n')
            ->select("n.*, CONCAT(s.first_name,' ',s.last_name) AS student_name, c.name AS class_name")
            ->join('nato_students s', 's.id = n.student_id', 'left')
            ->join('nato_classes c', 'c.id = n.class_id', 'left')
            ->where('n.teacher_id', $teacherId)
            ->orderBy('n.created_at', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Per-student note count + latest rating for a set of students (performance tracking). */
    public function summaryForStudents(array $studentIds): array
    {
        if (!$studentIds) {
            return [];
        }
        $rows = $this->db->table('nato_progress_notes')
            ->select('student_id, COUNT(*) AS notes, AVG(rating) AS avg_rating, MAX(created_at) AS last_note')
            ->whereIn('student_id', $studentIds)
            ->groupBy('student_id')->get()->getResultArray();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['student_id']] = [
                'notes'      => (int) $r['notes'],
                'avg_rating' => $r['avg_rating'] !== null ? round((float) $r['avg_rating'], 1) : null,
                'last_note'  => $r['last_note'],
            ];
        }
        return $map;
    }
}
