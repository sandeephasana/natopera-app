<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Per-occurrence overrides for recurring CLASSES (makeup / reschedule / cancel /
 * teacher-change / room-change for a single dated session). NEVER touches
 * nato_classes — the recurring schedule_day/start_time/end_time/teacher_id/
 * location_id stay intact; this only annotates or redirects one occurrence.
 *
 * Conflict rules (one active override per class+original_date pair):
 *   - 'rescheduled' and 'cancelled'/'missed' cannot coexist — upsert replaces.
 *   - 'teacher_change' and 'room_change' are additive: they merge with whatever
 *     action is already present (or with each other) on the same override row.
 *   - 'makeup_extra' has no original_date (NULL) — always inserted, never upserted.
 */
class ClassSessionOverrideModel extends Model
{
    protected $table         = 'nato_class_session_overrides';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'tenant_id', 'class_id', 'original_date', 'action',
        'makeup_date', 'makeup_start', 'makeup_end', 'makeup_location_id',
        'override_teacher_id', 'override_room_id', 'notes',
        'reason', 'status', 'created_by', 'created_at', 'updated_at',
    ];

    /** Active overrides touching [$from,$to] (original OR makeup date), with resolved names. */
    public function forRange(array $classIds, string $from, string $to): array
    {
        if (!$classIds) return [];
        return $this->db->table('nato_class_session_overrides o')
            ->select('o.*, l.name AS makeup_location_name,
                      CONCAT(u.first_name," ",u.last_name) AS override_teacher_name,
                      lr.name AS override_room_name')
            ->join('nato_locations l',  'l.id = o.makeup_location_id',   'left')
            ->join('nato_users u',      'u.id = o.override_teacher_id',  'left')
            ->join('nato_locations lr', 'lr.id = o.override_room_id',    'left')
            ->whereIn('o.class_id', $classIds)
            ->where('o.status', 'active')
            ->groupStart()
                ->where('o.original_date >=', $from)->where('o.original_date <=', $to)
            ->orGroupStart()
                ->where('o.makeup_date >=', $from)->where('o.makeup_date <=', $to)
            ->groupEnd()
            ->groupEnd()
            ->get()->getResultArray();
    }

    /** Full override history for one class (newest first), with resolved names. */
    public function forClass(int $classId): array
    {
        return $this->db->table('nato_class_session_overrides o')
            ->select('o.*, l.name AS makeup_location_name,
                      CONCAT(u.first_name," ",u.last_name) AS override_teacher_name,
                      lr.name AS override_room_name')
            ->join('nato_locations l',  'l.id = o.makeup_location_id',   'left')
            ->join('nato_users u',      'u.id = o.override_teacher_id',  'left')
            ->join('nato_locations lr', 'lr.id = o.override_room_id',    'left')
            ->where('o.class_id', $classId)->where('o.status', 'active')
            ->orderBy('o.id', 'DESC')->get()->getResultArray();
    }

    /**
     * Create or replace the override for a specific occurrence
     * (unique per class+original_date). For teacher_change/room_change actions
     * the method MERGES the new field into any existing override row rather than
     * replacing the whole row, so a rescheduled+teacher_changed occurrence can
     * coexist correctly.
     */
    public function upsert(array $data): int
    {
        $existing = $this->where('class_id', $data['class_id'])
            ->where('original_date', $data['original_date'])
            ->where('status', 'active')
            ->first();

        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $merge = ['updated_at' => $now];

            // teacher_change / room_change merge into the existing row
            if ($data['action'] === 'teacher_change') {
                $merge['override_teacher_id'] = $data['override_teacher_id'] ?? null;
                $merge['reason']  = $data['reason'] ?? $existing['reason'];
                $merge['notes']   = $data['notes']  ?? $existing['notes'];
                if (!in_array($existing['action'], ['cancelled', 'missed'], true)) {
                    $merge['action'] = $existing['action']; // keep existing scheduling action
                }
            } elseif ($data['action'] === 'room_change') {
                $merge['override_room_id'] = $data['override_room_id'] ?? null;
                $merge['reason'] = $data['reason'] ?? $existing['reason'];
                $merge['notes']  = $data['notes']  ?? $existing['notes'];
                if (!in_array($existing['action'], ['cancelled', 'missed'], true)) {
                    $merge['action'] = $existing['action'];
                }
            } else {
                // Full replacement — carry forward teacher/room overrides if already set
                $merge = array_merge($data, [
                    'updated_at'         => $now,
                    'override_teacher_id' => $data['override_teacher_id'] ?? $existing['override_teacher_id'],
                    'override_room_id'    => $data['override_room_id']    ?? $existing['override_room_id'],
                ]);
                unset($merge['created_at'], $merge['class_id'], $merge['original_date']);
            }

            $this->update($existing['id'], $merge);
            return (int) $existing['id'];
        }

        $data['created_at'] = $now;
        $this->insert($data);
        return (int) $this->getInsertID();
    }

    /**
     * Apply only the teacher override for an occurrence, creating the row if needed.
     * Does not disturb any existing action (reschedule/cancel/etc.).
     */
    public function upsertTeacherChange(int $tenantId, int $classId, string $origDate, int $teacherId, string $reason, int $createdBy): int
    {
        return $this->upsert([
            'tenant_id'          => $tenantId,
            'class_id'           => $classId,
            'original_date'      => $origDate,
            'action'             => 'teacher_change',
            'override_teacher_id' => $teacherId,
            'reason'             => $reason,
            'status'             => 'active',
            'created_by'         => $createdBy,
        ]);
    }

    /**
     * Apply only the room override for an occurrence, creating the row if needed.
     * Does not disturb any existing action.
     */
    public function upsertRoomChange(int $tenantId, int $classId, string $origDate, int $roomId, string $reason, int $createdBy): int
    {
        return $this->upsert([
            'tenant_id'       => $tenantId,
            'class_id'        => $classId,
            'original_date'   => $origDate,
            'action'          => 'room_change',
            'override_room_id' => $roomId,
            'reason'          => $reason,
            'status'          => 'active',
            'created_by'      => $createdBy,
        ]);
    }

    /** A brand-new makeup session not tied to any missed date (original_date is NULL) — always inserted. */
    public function insertExtra(array $data): int
    {
        $data['original_date'] = null;
        $data['created_at']    = date('Y-m-d H:i:s');
        $this->insert($data);
        return (int) $this->getInsertID();
    }

    /**
     * Compute a composite status label for one occurrence.
     * Returns array of applicable status keys (multiple may apply).
     * e.g. ['rescheduled', 'teacher_changed', 'attendance_completed']
     */
    public static function computeStatus(
        ?array $override,
        bool $hasAttendance,
        bool $isPast,
        bool $isMakeup = false
    ): array {
        $statuses = [];

        if ($isMakeup) {
            $statuses[] = 'makeup';
        } elseif ($override) {
            $action = $override['action'] ?? '';
            if (in_array($action, ['cancelled', 'missed'], true)) {
                $statuses[] = $action;
            } elseif ($action === 'rescheduled') {
                $statuses[] = 'rescheduled';
            }
            if (!empty($override['override_teacher_id'])) {
                $statuses[] = 'teacher_changed';
            }
            if (!empty($override['override_room_id'])) {
                $statuses[] = 'room_changed';
            }
        }

        if (empty($statuses) || !in_array('cancelled', $statuses, true)) {
            if ($hasAttendance) {
                $statuses[] = 'attendance_completed';
            } elseif ($isPast && empty(array_intersect(['cancelled', 'missed'], $statuses))) {
                $statuses[] = 'attendance_pending';
            } else {
                $statuses[] = $statuses ? '' : 'scheduled';
            }
        }

        return array_values(array_filter($statuses));
    }
}
