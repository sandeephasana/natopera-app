<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * nato_registration_email_log — one row per school-registration email.
 *
 * The UNIQUE dedupe_key is the duplicate guard: claim() inserts the row (or re-claims a
 * failed/skipped/stale one for a retry) and only the caller that wins the claim sends.
 * A row already marked 'sent' can never be claimed again, so a replayed event is a no-op.
 *
 * Never stores message bodies, OTP codes or activation links — recipient, subject and status only.
 */
class RegistrationEmailLogModel extends Model
{
    protected $table         = 'nato_registration_email_log';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['registration_request_id', 'kind', 'dedupe_key', 'recipient', 'subject',
                                'status', 'attempts', 'last_error', 'sent_at', 'created_at', 'updated_at'];
    protected $useTimestamps = false;

    /** A 'pending' claim older than this is treated as abandoned (crashed request) and may be retried. */
    private const STALE_PENDING_MINUTES = 10;

    /**
     * Claim the right to send this email.
     *
     * @return array{ok:bool, id:?int, reason:?string}  reason: already_sent | in_progress
     */
    public function claim(?int $requestId, string $kind, string $dedupeKey, string $recipient, string $subject): array
    {
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            'INSERT IGNORE INTO ' . $this->table . ' (registration_request_id, kind, dedupe_key, recipient, subject, status, attempts, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, \'pending\', 0, ?, ?)',
            [$requestId, $kind, $dedupeKey, mb_substr($recipient, 0, 190), mb_substr($subject, 0, 255), $now, $now]
        );
        if ($this->db->affectedRows() === 1) {
            return ['ok' => true, 'id' => (int) $this->db->insertID(), 'reason' => null];
        }

        $row = $this->where('dedupe_key', $dedupeKey)->first();
        if ($row === null) {
            return ['ok' => false, 'id' => null, 'reason' => 'in_progress'];
        }
        if ($row['status'] === 'sent') {
            return ['ok' => false, 'id' => (int) $row['id'], 'reason' => 'already_sent'];
        }

        // Retry: atomically move failed / skipped / stale-pending back to pending. Only one caller can win.
        $stale = date('Y-m-d H:i:s', time() - self::STALE_PENDING_MINUTES * 60);
        $this->db->query(
            'UPDATE ' . $this->table . ' SET status = \'pending\', recipient = ?, subject = ?, updated_at = ?
              WHERE id = ? AND (status IN (\'failed\', \'skipped\') OR (status = \'pending\' AND updated_at < ?))',
            [mb_substr($recipient, 0, 190), mb_substr($subject, 0, 255), $now, (int) $row['id'], $stale]
        );

        return $this->db->affectedRows() === 1
            ? ['ok' => true, 'id' => (int) $row['id'], 'reason' => null]
            : ['ok' => false, 'id' => (int) $row['id'], 'reason' => 'in_progress'];
    }

    /** Record the outcome of a claimed send. */
    public function finish(int $id, string $status, ?string $error = null): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            'UPDATE ' . $this->table . ' SET status = ?, attempts = attempts + 1, last_error = ?, sent_at = ?, updated_at = ? WHERE id = ?',
            [$status, $error !== null ? mb_substr($error, 0, 255) : null, $status === 'sent' ? $now : null, $now, $id]
        );
    }

    /** Most recent row of one of $kinds for a request (used to suppress repeating the same decision). */
    public function latestOfKinds(int $requestId, array $kinds): ?array
    {
        return $this->where('registration_request_id', $requestId)->whereIn('kind', $kinds)
            ->orderBy('id', 'DESC')->first();
    }

    public function forRequest(int $requestId): array
    {
        return $this->where('registration_request_id', $requestId)->orderBy('id', 'ASC')->findAll();
    }
}
