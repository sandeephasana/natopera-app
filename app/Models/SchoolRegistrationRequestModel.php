<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Public school-signup requests (V1.1 SaaS onboarding).
 *
 * A request is NOT a tenant. Nothing here joins the tenant graph until a
 * super-admin approves it and provisioning creates the nato_tenants row; the
 * link is then recorded in `provisioned_tenant_id` (a plain column, not a FK,
 * so registration data stays isolated from tenant data).
 *
 * Data layer only — no business logic, no state transitions, no provisioning.
 */
class SchoolRegistrationRequestModel extends Model
{
    protected $table            = 'nato_school_registration_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    // Abuse/audit evidence must survive a "delete".
    protected $useSoftDeletes = true;
    protected $deletedField   = 'deleted_at';

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'reference_code', 'status',
        'school_name', 'email', 'phone', 'phone_country_code', 'website',
        'address', 'city', 'state', 'zipcode', 'country',
        'admin_first_name', 'admin_last_name', 'admin_email',
        'email_normalized', 'school_name_normalized', 'phone_normalized', 'website_normalized',
        'review_status', 'reviewed_by', 'reviewed_at',
        'approved_at', 'rejected_at', 'rejection_reason', 'review_notes',
        'provisioned_tenant_id', 'provisioned_at',
        'ip_address', 'user_agent', 'captcha_score',
        'email_verify_token_hash', 'email_verify_sent_at', 'email_verified_at',
    ];

    protected $validationRules = [
        'reference_code'         => 'required|max_length[20]|is_unique[nato_school_registration_requests.reference_code,id,{id}]',
        'status'                 => 'required|in_list[draft,pending,email_pending,approved,rejected,cancelled,provisioned]',
        'school_name'            => 'required|min_length[2]|max_length[150]',
        'email'                  => 'required|valid_email|max_length[190]',
        'admin_email'            => 'required|valid_email|max_length[190]',
        'email_normalized'       => 'required|max_length[190]|is_unique[nato_school_registration_requests.email_normalized,id,{id}]',
        'school_name_normalized' => 'required|max_length[150]',
        'review_status'          => 'permit_empty|in_list[pending,approved,rejected]',
        'country'                => 'permit_empty|exact_length[2]',
        'website'                => 'permit_empty|max_length[190]',
        'phone'                  => 'permit_empty|max_length[40]',
        'captcha_score'          => 'permit_empty|decimal',
    ];

    protected $validationMessages = [
        'email_normalized' => [
            'is_unique' => 'A registration request already exists for this email address.',
        ],
    ];

    // Skip validation on partial updates (e.g. status-only writes) so callers
    // are not forced to resupply every required field.
    protected $skipValidation = false;

    protected array $casts = [
        'id'                    => 'int',
        'reviewed_by'           => '?int',
        'provisioned_tenant_id' => '?int',
        'captcha_score'         => '?float',
    ];

    // ── Registration status ──────────────────────────────────────────────
    public const STATUS_DRAFT         = 'draft';
    public const STATUS_PENDING       = 'pending';
    public const STATUS_EMAIL_PENDING = 'email_pending';
    public const STATUS_APPROVED      = 'approved';
    public const STATUS_REJECTED      = 'rejected';
    public const STATUS_CANCELLED     = 'cancelled';
    public const STATUS_PROVISIONED   = 'provisioned';

    /** Canonical status list with display labels. */
    public const STATUSES = [
        self::STATUS_DRAFT         => 'Draft',
        self::STATUS_PENDING       => 'Pending Review',
        self::STATUS_EMAIL_PENDING => 'Awaiting Email Verification',
        self::STATUS_APPROVED      => 'Approved',
        self::STATUS_REJECTED      => 'Rejected',
        self::STATUS_CANCELLED     => 'Cancelled',
        self::STATUS_PROVISIONED   => 'Provisioned',
    ];

    /** Terminal states — no further transition is permitted. */
    public const TERMINAL_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
        self::STATUS_PROVISIONED,
    ];

    // ── Review / approval status ─────────────────────────────────────────
    public const REVIEW_PENDING  = 'pending';
    public const REVIEW_APPROVED = 'approved';
    public const REVIEW_REJECTED = 'rejected';

    public const REVIEW_STATUSES = [
        self::REVIEW_PENDING  => 'Pending',
        self::REVIEW_APPROVED => 'Approved',
        self::REVIEW_REJECTED => 'Rejected',
    ];

    // ── Query scopes (read-only helpers, no business logic) ──────────────

    /** Requests awaiting super-admin review, oldest first (FIFO queue). */
    public function scopePending(): array
    {
        return $this->whereIn('status', [self::STATUS_PENDING, self::STATUS_EMAIL_PENDING])
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
    }

    /** Look up a request by its public reference code. */
    public function findByReference(string $referenceCode): ?array
    {
        return $this->where('reference_code', $referenceCode)->first();
    }

    /** Look up by normalized email (duplicate detection support). */
    public function findByNormalizedEmail(string $emailNormalized): ?array
    {
        return $this->where('email_normalized', $emailNormalized)->first();
    }

    // ── Review-center queries (V1.1-005, read-only) ──────────────────────

    /**
     * Filtered + sorted + paginated list for the Super Admin review center.
     *
     * @param array $f  search, status, country, from, to, sort, dir, archived
     * @return array{rows:array, total:int, pages:int}
     */
    public function forReview(array $f, int $perPage = 20, int $page = 1): array
    {
        $sortable = ['created_at', 'reviewed_at', 'school_name', 'status', 'country'];
        $sort = in_array($f['sort'] ?? '', $sortable, true) ? $f['sort'] : 'created_at';
        $dir  = strtolower($f['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

        // Archived requests are soft-deleted; show them only on request.
        $build = function () use ($f) {
            $b = ! empty($f['archived']) ? $this->onlyDeleted() : $this;

            if (! empty($f['search'])) {
                $s = trim($f['search']);
                $b = $b->groupStart()
                        ->like('school_name', $s)
                        ->orLike('email', $s)
                        ->orLike('reference_code', $s)
                        ->orLike('admin_first_name', $s)
                        ->orLike('admin_last_name', $s)
                        ->orLike('phone', $s)
                     ->groupEnd();
            }
            if (! empty($f['status']))  { $b = $b->where('status', $f['status']); }
            if (! empty($f['country'])) { $b = $b->where('country', strtoupper($f['country'])); }
            if (! empty($f['from']))    { $b = $b->where('created_at >=', $f['from'] . ' 00:00:00'); }
            if (! empty($f['to']))      { $b = $b->where('created_at <=', $f['to']   . ' 23:59:59'); }

            return $b;
        };

        $total = $build()->countAllResults();
        $rows  = $build()->orderBy($sort, $dir)->findAll($perPage, ($page - 1) * $perPage);

        return [
            'rows'  => $rows,
            'total' => $total,
            'pages' => (int) ceil($total / max(1, $perPage)),
        ];
    }

    /** Counts per status for the review-center summary tiles. */
    public function statusCounts(): array
    {
        $out = array_fill_keys(array_keys(self::STATUSES), 0);

        $rows = $this->select('status, COUNT(*) AS c')->groupBy('status')->findAll();
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['c'];
        }
        $out['archived'] = $this->onlyDeleted()->countAllResults();

        return $out;
    }

    /** Distinct countries present, for the country filter. */
    public function countriesInUse(): array
    {
        $rows = $this->select('country')->where('country IS NOT NULL')
                     ->groupBy('country')->orderBy('country', 'ASC')->findAll();

        return array_values(array_filter(array_column($rows, 'country')));
    }

    /** Find one including archived (soft-deleted) rows. */
    public function findAny(int $id): ?array
    {
        return $this->withDeleted()->find($id);
    }
}
