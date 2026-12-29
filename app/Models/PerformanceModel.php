<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Student Performance Module. Teachers/admins record periodic scorecards
 * (per-criterion ratings on a 5- or 10-point scale) + comments / strengths /
 * areas for improvement. The Student 360 performance tab + report card read from
 * here, alongside objective attendance % and an on-time-payment score.
 */
class PerformanceModel extends Model
{
    protected $table      = 'nato_performance_reviews';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /** Scored criteria (key => label), in display order. */
    public const CRITERIA = [
        'attendance'        => 'Attendance',
        'homework'          => 'Homework',
        'practice'          => 'Practice',
        'creativity'        => 'Creativity',
        'confidence'        => 'Confidence',
        'discipline'        => 'Discipline',
        'participation'     => 'Participation',
        'stage_performance' => 'Stage Performance',
        'dedication'        => 'Dedication',
        'improvement'       => 'Improvement',
    ];

    /** Create a review + its per-criterion scores. Returns review id. */
    public function addReview(array $header, array $scores): int
    {
        $scale = (int) ($header['scale'] ?? 5);
        $scale = $scale === 10 ? 10 : 5;

        // overall % = average of scored criteria normalised to the scale
        $vals = [];
        foreach ($scores as $k => $v) {
            if (array_key_exists($k, self::CRITERIA) && $v !== '' && $v !== null) {
                $vals[$k] = max(0, min($scale, (float) $v));
            }
        }
        $overall = $vals ? round(array_sum($vals) / (count($vals) * $scale) * 100, 1) : 0.0;

        $this->db->table('nato_performance_reviews')->insert([
            'tenant_id'    => (int) $header['tenant_id'],
            'student_id'   => (int) $header['student_id'],
            'class_id'     => $header['class_id'] ?: null,
            'teacher_id'   => $header['teacher_id'] ?: null,
            'author_name'  => $header['author_name'] ?? null,
            'scale'        => $scale,
            'period_label' => $header['period_label'] ?: date('M Y'),
            'overall_pct'  => $overall,
            'comments'     => $header['comments'] ?: null,
            'strengths'    => $header['strengths'] ?: null,
            'improvements' => $header['improvements'] ?: null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        $reviewId = (int) $this->db->insertID();

        $rows = [];
        foreach ($vals as $k => $v) {
            $rows[] = ['review_id' => $reviewId, 'criterion' => $k, 'score' => $v];
        }
        if ($rows) {
            $this->db->table('nato_performance_scores')->insertBatch($rows);
        }
        return $reviewId;
    }

    /** Latest review (header + scores keyed by criterion) for a student, or null. */
    public function latest(int $studentId): ?array
    {
        $r = $this->db->table('nato_performance_reviews')
            ->where('student_id', $studentId)->orderBy('created_at', 'DESC')->limit(1)
            ->get()->getRowArray();
        if (!$r) {
            return null;
        }
        $scores = $this->db->table('nato_performance_scores')->where('review_id', $r['id'])->get()->getResultArray();
        $r['scores'] = [];
        foreach ($scores as $s) {
            $r['scores'][$s['criterion']] = (float) $s['score'];
        }
        return $r;
    }

    /** All reviews for a student (headers only) — newest first. */
    public function reviews(int $studentId): array
    {
        return $this->db->table('nato_performance_reviews')
            ->where('student_id', $studentId)->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
    }

    /** Overall-% trend (oldest → newest) for charting. */
    public function trend(int $studentId, int $limit = 8): array
    {
        $rows = $this->db->table('nato_performance_reviews')
            ->select('overall_pct, period_label, created_at')
            ->where('student_id', $studentId)->orderBy('created_at', 'DESC')->limit($limit)
            ->get()->getResultArray();
        return array_reverse($rows);
    }

    /**
     * Everything the Performance tab / report card needs for a student.
     *
     * Delegates to cards() so there is ONE definition of what a report card
     * contains — E013.5 needed to generate these in bulk, and a second bulk
     * implementation would be free to drift from this one.
     */
    public function card(int $studentId): array
    {
        return $this->cards([$studentId])[$studentId] ?? [];
    }

    /**
     * Report-card data for many students at a fixed query cost — E013.5 §4.
     *
     * card() used to cost ~11 queries; generating 100 of them would have been
     * 1,100. This runs a constant number of set-based queries whatever the
     * count, and assembles per student in PHP.
     *
     * $tenantId, when given, is enforced: bulk callers pass a selection from a
     * list, and a report card is a full disclosure of a child's record — it must
     * never assemble one for another organization's student.
     *
     * @param int[] $studentIds
     * @return array<int, array<string,mixed>> keyed by student id
     */
    public function cards(array $studentIds, ?int $tenantId = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds))));
        if (!$ids) {
            return [];
        }

        $sm  = new StudentModel();
        $spm = new StudentProfileModel();

        // 1. students — via the model's own enriched select (uid, avatar,
        //    school_name/logo), which is what the report card actually renders.
        $students = $sm->getStudentsByIds($ids, $tenantId);
        if (!$students) {
            return [];
        }
        // Anything not ours has already been dropped; work from what survived.
        $ids = array_keys($students);
        $in  = implode(',', $ids);

        // 2. reviews (headers) for everyone — latest + trend + list all derive
        //    from this one ordered set rather than three queries per student.
        $reviewsBy = [];
        foreach ($this->db->table('nato_performance_reviews')
                     ->whereIn('student_id', $ids)->orderBy('created_at', 'DESC')
                     ->get()->getResultArray() as $r) {
            $reviewsBy[(int) $r['student_id']][] = $r;
        }

        // 3. scores, but only for each student's latest review (what the card shows)
        $latestIds = [];
        foreach ($reviewsBy as $sid => $rs) {
            $latestIds[$sid] = (int) $rs[0]['id'];
        }
        $scoresBy = [];
        if ($latestIds) {
            foreach ($this->db->table('nato_performance_scores')
                         ->whereIn('review_id', array_values($latestIds))
                         ->get()->getResultArray() as $s) {
                $scoresBy[(int) $s['review_id']][$s['criterion']] = (float) $s['score'];
            }
        }

        // 4. attendance %, 5. on-time payment score — same expressions as the
        //    single-student versions below, grouped instead of filtered.
        $attBy = [];
        foreach ($this->db->query(
            "SELECT student_id, " . \App\Services\MetricRules::countedSql('status') . " t, " . \App\Services\MetricRules::attendedSql('status') . " a
             FROM nato_attendance WHERE student_id IN ($in) GROUP BY student_id")->getResultArray() as $r) {
            $attBy[(int) $r['student_id']] = ((int) $r['t']) > 0
                ? (int) round(((int) $r['a']) / ((int) $r['t']) * 100) : null;
        }
        $payBy = [];
        foreach ($this->db->query(
            "SELECT p.student_id, COUNT(*) t,
                    SUM(CASE WHEN o.due_date IS NULL OR DATE(p.paid_at) <= o.due_date THEN 1 ELSE 0 END) ontime
             FROM nato_payments p JOIN nato_orders o ON o.id = p.order_id
             WHERE p.student_id IN ($in) AND p.status='completed'
             GROUP BY p.student_id")->getResultArray() as $r) {
            $payBy[(int) $r['student_id']] = ((int) $r['t']) > 0
                ? (int) round(((int) $r['ontime']) / ((int) $r['t']) * 100) : null;
        }

        // 6. financials, 7. classes, 8. goals, 9. achievements
        $finBy = $spm->financialsFor($ids);
        $clsBy = $sm->enrolledClassesFor($ids);
        $goalBy = (new StudentGoalModel())->forStudents($ids, $tenantId);
        $achBy  = (new StudentAchievementModel())->forStudents($ids, $tenantId);

        $out = [];
        foreach ($ids as $sid) {
            $reviews = $reviewsBy[$sid] ?? [];
            $latest  = null;
            if ($reviews) {
                $latest = $reviews[0];
                $latest['scores'] = $scoresBy[(int) $latest['id']] ?? [];
            }
            // trend = oldest → newest, capped, mirroring trend()'s contract.
            $trend = array_reverse(array_map(
                static fn ($r) => ['overall_pct' => $r['overall_pct'], 'period_label' => $r['period_label'],
                                   'created_at' => $r['created_at']],
                array_slice($reviews, 0, 8)
            ));

            $out[$sid] = [
                'student'        => $students[$sid],
                'classes'        => $clsBy[$sid] ?? [],
                'financials'     => $finBy[$sid] ?? ['billed' => 0.0, 'paid' => 0.0, 'due' => 0.0],
                'attendance_pct' => $attBy[$sid] ?? null,
                'payment_score'  => $payBy[$sid] ?? null,
                'latest'         => $latest,
                'reviews'        => $reviews,
                'trend'          => $trend,
                'criteria'       => self::CRITERIA,
                'goals'          => $goalBy[$sid] ?? [],
                'achievements'   => $achBy[$sid] ?? [],
            ];
        }
        return $out;
    }

    /**
     * Objective attendance % all-time — MetricRules rule: (present + late) ÷
     * (all − excused), whole percent; null when nothing is counted. The ONE
     * per-student figure shared by the student dashboard, Student 360, parent
     * portal and report cards.
     */
    public function attendancePct(int $studentId): ?int
    {
        $r = $this->db->query(
            "SELECT " . \App\Services\MetricRules::countedSql('status') . " t, " . \App\Services\MetricRules::attendedSql('status') . " a FROM nato_attendance WHERE student_id=?",
            [$studentId]
        )->getRowArray();
        return ((int) $r['t']) > 0 ? (int) round($r['a'] / $r['t'] * 100) : null;
    }

    /**
     * On-time payment score: % of completed payments made on/before the invoice
     * due date. Null if there's nothing to score.
     */
    public function paymentScore(int $studentId): ?int
    {
        $r = $this->db->query(
            "SELECT COUNT(*) t,
                    SUM(CASE WHEN o.due_date IS NULL OR DATE(p.paid_at) <= o.due_date THEN 1 ELSE 0 END) ontime
             FROM nato_payments p JOIN nato_orders o ON o.id = p.order_id
             WHERE p.student_id=? AND p.status='completed'",
            [$studentId]
        )->getRowArray();
        return ((int) $r['t']) > 0 ? (int) round($r['ontime'] / $r['t'] * 100) : null;
    }
}
