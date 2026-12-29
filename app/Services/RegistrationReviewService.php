<?php

namespace App\Services;

use App\Models\AuditModel;
use App\Models\SchoolRegistrationRequestModel;
use App\Models\SecurityEventModel;
use CodeIgniter\Events\Events;

/**
 * Super Admin review operations for school-registration requests (V1.1-005).
 *
 * SCOPE: status transitions, reviewer notes, and the review timeline ONLY.
 * This service creates no tenant, school, user or subscription — approving a
 * request marks it approved and nothing more. Provisioning arrives in V1.1-006.
 *
 * Every transition writes an audit log AND a security event, both stamped with
 * the reviewer and time.
 */
class RegistrationReviewService
{
    private SchoolRegistrationRequestModel $requests;
    private SecurityEventService $securityEvents;

    public function __construct()
    {
        $this->requests       = new SchoolRegistrationRequestModel();
        $this->securityEvents = new SecurityEventService();
    }

    // ── Status transitions ───────────────────────────────────────────────

    /**
     * Which actions are legal from the request's current state.
     * Terminal states are immutable except for reopen/archive housekeeping.
     */
    public function allowedActions(array $row): array
    {
        $status   = (string) $row['status'];
        $archived = ! empty($row['deleted_at']);

        if ($archived) {
            return ['reopen'];
        }

        return match ($status) {
            SchoolRegistrationRequestModel::STATUS_PENDING,
            SchoolRegistrationRequestModel::STATUS_EMAIL_PENDING
                => ['approve', 'reject', 'request_info', 'archive'],

            SchoolRegistrationRequestModel::STATUS_APPROVED
                => ['reopen', 'archive'],   // not yet provisioned — reversible

            SchoolRegistrationRequestModel::STATUS_REJECTED,
            SchoolRegistrationRequestModel::STATUS_CANCELLED
                => ['reopen', 'archive'],

            // Once provisioned the request is historical: no status changes.
            default => [],
        };
    }

    /**
     * Apply a review action.
     *
     * @return array{success:bool, message:string}
     */
    public function applyAction(int $id, string $action, array $opts = []): array
    {
        $row = $this->requests->findAny($id);
        if ($row === null) {
            return ['success' => false, 'message' => 'Registration request not found.'];
        }

        if (! in_array($action, $this->allowedActions($row), true)) {
            return ['success' => false, 'message' => 'That action is not available for this request.'];
        }

        $reviewer = $this->reviewer();
        $now      = date('Y-m-d H:i:s');

        try {
            switch ($action) {
                case 'approve':
                    // STATUS ONLY — no tenant/school/user/subscription is created.
                    // Conditional update inside a transaction: only a request that is STILL pending can be
                    // approved, so a double click / replayed POST changes nothing and fires no second email.
                    $won = $this->decide($id, [
                        'status'        => SchoolRegistrationRequestModel::STATUS_APPROVED,
                        'review_status' => SchoolRegistrationRequestModel::REVIEW_APPROVED,
                        'reviewed_by'   => $reviewer['id'],
                        'reviewed_at'   => $now,
                        'approved_at'   => $now,
                    ], fn () => $this->trail($id, $row, SecurityEventModel::TYPE_APPROVED, 'school_registration_approved',
                        'Registration approved (status only — provisioning not yet run)'));
                    if (! $won) {
                        return ['success' => false, 'message' => 'This request was already processed.'];
                    }
                    // After commit: approval email to the school contact (listener in Config\Events).
                    Events::trigger('registration.approved', ['id' => $id]);
                    return ['success' => true, 'message' => 'Request approved and the school has been notified by email. Provisioning is the next step.'];

                case 'reject':
                    $reason = trim((string) ($opts['reason'] ?? ''));
                    if ($reason === '') {
                        return ['success' => false, 'message' => 'A rejection reason is required.'];
                    }
                    $won = $this->decide($id, [
                        'status'           => SchoolRegistrationRequestModel::STATUS_REJECTED,
                        'review_status'    => SchoolRegistrationRequestModel::REVIEW_REJECTED,
                        'reviewed_by'      => $reviewer['id'],
                        'reviewed_at'      => $now,
                        'rejected_at'      => $now,
                        'rejection_reason' => mb_substr($reason, 0, 255),
                    ], fn () => $this->trail($id, $row, SecurityEventModel::TYPE_REJECTED, 'school_registration_rejected',
                        'Registration rejected: ' . $reason));
                    if (! $won) {
                        return ['success' => false, 'message' => 'This request was already processed.'];
                    }
                    // After commit: rejection email (public reason only) to the school contact.
                    Events::trigger('registration.rejected', ['id' => $id]);
                    return ['success' => true, 'message' => 'Request rejected and the school has been notified by email.'];

                case 'request_info':
                    // Keeps the request pending; the ask is recorded as an
                    // internal note + trail. No applicant email in this task.
                    $note = trim((string) ($opts['note'] ?? ''));
                    if ($note === '') {
                        return ['success' => false, 'message' => 'Describe what information is required.'];
                    }
                    $this->addNote($id, 'Information requested: ' . $note);
                    $this->requests->update($id, [
                        'reviewed_by' => $reviewer['id'],
                        'reviewed_at' => $now,
                    ]);
                    $this->trail($id, $row, SecurityEventModel::TYPE_INFO_REQUESTED, 'school_registration_info_requested',
                        'More information requested: ' . $note);
                    return ['success' => true, 'message' => 'Information request recorded.'];

                case 'archive':
                    // Archive = soft delete: the row leaves the queue but all
                    // abuse/audit evidence is retained (per the approved design).
                    $this->requests->delete($id);
                    $this->trail($id, $row, SecurityEventModel::TYPE_ARCHIVED, 'school_registration_archived',
                        'Registration archived');
                    return ['success' => true, 'message' => 'Request archived.'];

                case 'reopen':
                    if (! empty($row['deleted_at'])) {
                        // Restore from archive (model soft-delete has no undelete).
                        $this->requests->builder()->where('id', $id)->update(['deleted_at' => null]);
                    }
                    $this->requests->update($id, [
                        'status'           => SchoolRegistrationRequestModel::STATUS_PENDING,
                        'review_status'    => SchoolRegistrationRequestModel::REVIEW_PENDING,
                        'approved_at'      => null,
                        'rejected_at'      => null,
                        'rejection_reason' => null,
                        'reviewed_by'      => $reviewer['id'],
                        'reviewed_at'      => $now,
                    ]);
                    $this->trail($id, $row, SecurityEventModel::TYPE_REOPENED, 'school_registration_reopened',
                        'Registration reopened to pending');
                    return ['success' => true, 'message' => 'Request reopened and returned to the pending queue.'];
            }
        } catch (\Throwable $e) {
            log_message('error', 'RegistrationReviewService::applyAction failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'The action could not be completed. Please try again.'];
        }

        return ['success' => false, 'message' => 'Unknown action.'];
    }

    // ── Reviewer notes (internal only — never shown to applicants) ────────

    public function addNote(int $id, string $note): bool
    {
        $note = trim($note);
        if ($note === '') {
            return false;
        }

        $row = $this->requests->findAny($id);
        if ($row === null) {
            return false;
        }

        $payload  = $this->decodeNotes($row);
        $reviewer = $this->reviewer();

        $payload['reviewer_notes'][] = [
            'at'      => date('Y-m-d H:i:s'),
            'by'      => $reviewer['name'],
            'user_id' => $reviewer['id'],
            'note'    => mb_substr($note, 0, 2000),
        ];

        $this->requests->update($id, ['review_notes' => json_encode($payload)]);

        AuditModel::record('school_registration_note_added', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => $id,
            'description' => 'Reviewer note added to ' . $row['reference_code'],
        ]);

        return true;
    }

    /** Submission context + reviewer notes, decoded. */
    public function decodeNotes(array $row): array
    {
        $decoded = json_decode((string) ($row['review_notes'] ?? ''), true);
        if (! is_array($decoded)) {
            $decoded = [];
        }
        $decoded['reviewer_notes'] = $decoded['reviewer_notes'] ?? [];

        return $decoded;
    }

    // ── Timeline ─────────────────────────────────────────────────────────

    /**
     * Chronological history assembled from the request's own timestamps,
     * its reviewer notes, and its security events.
     *
     * @return array<int,array{at:string,label:string,detail:?string,icon:string,kind:string}>
     */
    public function timeline(array $row): array
    {
        $items = [];
        $push = static function (?string $at, string $label, ?string $detail, string $icon, string $kind) use (&$items) {
            if (! empty($at)) {
                $items[] = ['at' => $at, 'label' => $label, 'detail' => $detail, 'icon' => $icon, 'kind' => $kind];
            }
        };

        $push($row['created_at'] ?? null, 'Registration submitted', $row['reference_code'] ?? null, 'ri-inbox-line', 'submitted');
        $push($row['email_verified_at'] ?? null, 'Email verified', null, 'ri-mail-check-line', 'verified');
        $push($row['reviewed_at'] ?? null, 'Reviewed', null, 'ri-eye-line', 'viewed');
        $push($row['approved_at'] ?? null, 'Approved', 'Status only — not provisioned', 'ri-check-double-line', 'approved');
        $push($row['rejected_at'] ?? null, 'Rejected', $row['rejection_reason'] ?? null, 'ri-close-circle-line', 'rejected');
        $push($row['provisioned_at'] ?? null, 'Provisioned', null, 'ri-building-line', 'provisioned');
        $push($row['deleted_at'] ?? null, 'Archived', null, 'ri-archive-line', 'archived');

        foreach ($this->decodeNotes($row)['reviewer_notes'] as $n) {
            $push($n['at'] ?? null, 'Note added by ' . ($n['by'] ?? 'reviewer'), $n['note'] ?? null, 'ri-sticky-note-line', 'note');
        }

        foreach ((new SecurityEventModel())->forRequest((int) $row['id']) as $e) {
            $push(
                $e['created_at'] ?? null,
                SecurityEventModel::TYPES[$e['event_type']] ?? $e['event_type'],
                $e['reason'] ?? null,
                'ri-shield-check-line',
                'security'
            );
        }

        usort($items, static fn ($a, $b) => strcmp((string) $a['at'], (string) $b['at']));

        return $items;
    }

    /** Record that a reviewer opened the request (timeline "Viewed"). */
    public function recordView(array $row): void
    {
        AuditModel::record('school_registration_viewed', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => (int) $row['id'],
            'description' => 'Viewed registration request ' . $row['reference_code'],
        ]);
    }

    // ── Internals ────────────────────────────────────────────────────────

    /** Writes both an audit log and a security event for one transition. */
    /**
     * Apply a decision (approve / reject) only if the request is still pending, in one transaction
     * with its audit trail. Returns false when another request already decided it (nothing changed).
     */
    private function decide(int $id, array $data, callable $trail): bool
    {
        $db = db_connect();
        $db->transBegin();
        try {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->requests->builder()
                ->where('id', $id)
                ->whereIn('status', [SchoolRegistrationRequestModel::STATUS_PENDING, SchoolRegistrationRequestModel::STATUS_EMAIL_PENDING])
                ->where('deleted_at', null)
                ->update($data);
            if ($db->affectedRows() !== 1) {
                $db->transRollback();
                return false;
            }
            $trail();
            $db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    private function trail(int $id, array $row, string $eventType, string $auditAction, string $description): void
    {
        $reviewer = $this->reviewer();

        $this->securityEvents->record($eventType, [
            'email'                   => $row['email_normalized'] ?? null,
            'registration_request_id' => $id,
            'reason'                  => $description,
            'metadata'                => [
                'reviewer_id'   => $reviewer['id'],
                'reviewer_name' => $reviewer['name'],
                'reference'     => $row['reference_code'] ?? null,
            ],
        ]);

        AuditModel::record($auditAction, [
            'entity_type' => 'school_registration_request',
            'entity_id'   => $id,
            'description' => $description . ' (' . ($row['reference_code'] ?? '') . ')',
        ]);
    }

    private function reviewer(): array
    {
        return [
            'id'   => (int) (session()->get('user_id') ?: 0) ?: null,
            'name' => (string) (session()->get('user_name') ?: 'Super Admin'),
        ];
    }
}
