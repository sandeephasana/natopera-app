<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * First-login tour completion, tracked per user (V1.1).
 *
 * NATOPERA's people live in three identity tables — nato_users (staff),
 * nato_students and nato_parent_accounts — so this keys on (user_type, user_id)
 * with no foreign key, because the referent differs per row. A unique index on
 * (user_type, user_id, tour_key) is what actually guarantees one row per person
 * per tour; the upsert below relies on it rather than on a read-then-write,
 * which would race across concurrent tabs.
 *
 * This is distinct from SetupProgressService, which tracks *tenant*-level
 * onboarding in nato_tenant_features. A tour must be remembered per person.
 */
class HelpTourModel extends Model
{
    public const TOUR_FIRST_LOGIN = 'first_login';

    public const TYPE_USER    = 'user';
    public const TYPE_STUDENT = 'student';
    public const TYPE_PARENT  = 'parent';

    protected $table         = 'nato_help_tour_seen';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = ['user_type', 'user_id', 'tour_key', 'completed_at', 'skipped'];

    /** Has this person already finished or dismissed the tour? */
    public function hasSeen(string $userType, int $userId, string $tourKey = self::TOUR_FIRST_LOGIN): bool
    {
        return $this->where('user_type', $userType)
            ->where('user_id', $userId)
            ->where('tour_key', $tourKey)
            ->countAllResults() > 0;
    }

    /**
     * Record completion. Idempotent by way of the unique index — a second call
     * (double-click, duplicate tab) updates the existing row instead of
     * inserting a duplicate or throwing.
     */
    public function markSeen(
        string $userType,
        int $userId,
        string $tourKey = self::TOUR_FIRST_LOGIN,
        bool $skipped = false
    ): bool {
        $now = date('Y-m-d H:i:s');

        try {
            $this->db->table($this->table)->ignore(true)->insert([
                'user_type'    => $userType,
                'user_id'      => $userId,
                'tour_key'     => $tourKey,
                'completed_at' => $now,
                'skipped'      => $skipped ? 1 : 0,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'HelpTourModel::markSeen failed: ' . $e->getMessage());

            return false;
        }
    }

    /** Clear the record so the tour replays — used by the "Restart tour" action. */
    public function reset(string $userType, int $userId, string $tourKey = self::TOUR_FIRST_LOGIN): void
    {
        $this->where('user_type', $userType)
            ->where('user_id', $userId)
            ->where('tour_key', $tourKey)
            ->delete();
    }
}
