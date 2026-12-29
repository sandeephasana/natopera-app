<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantModel extends Model
{
    protected $table         = 'nato_tenants';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'type', 'is_rental', 'name', 'slug', 'logo', 'email', 'phone',
        'address', 'city', 'state_id', 'country_id', 'zip',
        'website', 'timezone', 'currency', 'phone_country_code',
        'plan_id', 'plan_expires_at', 'parent_tenant_id', 'status',
        'payment_url', 'payment_qr', 'payment_instructions',
        'payment_contact_name', 'payment_contact_phone', 'payment_contact_country_code',
        'bank_details', 'zelle_details', 'upi_details', 'signature_image',
        // School Profile (migration 32)
        'school_type', 'contact_first_name', 'contact_last_name', 'language',
        'google_maps_link', 'description',
        'alt_contact_first_name', 'alt_contact_last_name',
        'alt_contact_phone', 'alt_contact_country_code', 'alt_contact_email',
        'affiliate_payment_url', 'aff_payment_qr', 'aff_bank_details', 'aff_payment_instructions',
        // Rental affiliate payment info (migration 38)
        'rental_payment_url', 'rental_payment_qr', 'rental_bank_details', 'rental_payment_instructions',
        'affiliate_terms_template', 'parent_student_rules_template', 'waiver_form', 
        'teacher_rules_template', 'rental_agreement_template', 'social_media',
    ];

    /**
     * E012.1 — Tenant statuses that take an organization out of service.
     *
     * Archiving is a soft delete: the data stays for reporting, but nobody may
     * sign in, no scheduled job may act on it and no money may be taken. This
     * constant is the single authority — Auth, the Commands and the payment
     * controllers all defer to isOperational() rather than testing status
     * strings of their own.
     *
     * 'suspended' is deliberately absent: TenantModel::toggleStatus() already
     * mirrors it onto nato_users, and 'inactive' is a normal dormant state used
     * by legacy tenants.
     */
    public const BLOCKED_STATUSES = ['archived'];

    /**
     * May this tenant be used at all? A missing tenant id (super admin / legacy
     * HR roles have no tenant of their own) is not blocked.
     */
    public function isOperational(?int $tenantId): bool
    {
        if (empty($tenantId)) {
            return true;
        }
        $row = $this->select('status')->where('id', $tenantId)->asArray()->first();
        if (!$row) {
            return true; // unknown tenant — not this guard's call to make
        }
        return !in_array($row['status'], self::BLOCKED_STATUSES, true);
    }

    /**
     * Payment details shown to a student/parent during manual payment.
     * Returns null when no fields have been configured so the pay screen
     * can hide the panel entirely.
     */
    public function paymentDetails(int $tenantId): ?array
    {
        $row = $this->select('name, payment_url, payment_qr, payment_instructions,
                              payment_contact_name, payment_contact_phone, payment_contact_country_code,
                              bank_details, zelle_details, upi_details')
            ->find($tenantId);
        if (!$row) {
            return null;
        }
        $hasAny = (string) ($row['payment_url'] ?? '') !== ''
            || (string) ($row['payment_qr'] ?? '') !== ''
            || (string) ($row['payment_instructions'] ?? '') !== ''
            || (string) ($row['bank_details'] ?? '') !== ''
            || (string) ($row['zelle_details'] ?? '') !== ''
            || (string) ($row['upi_details'] ?? '') !== ''
            || (string) ($row['payment_contact_name'] ?? '') !== ''
            || (string) ($row['payment_contact_phone'] ?? '') !== '';
        return $hasAny ? $row : null;
    }

    public function getSchools(array $filters = []): array
    {
        $b = $this->db->table('nato_tenants t')
            ->select('t.*, p.name AS plan_name,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role="school_admin") AS admin_count,
                      (SELECT expires_at FROM nato_subscriptions s WHERE s.tenant_id=t.id AND s.status="active" ORDER BY s.expires_at DESC LIMIT 1) AS sub_expires')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->where('t.type', 'school');

        if (!empty($filters['status']))  $b->where('t.status', $filters['status']);
        if (!empty($filters['plan_id'])) $b->where('t.plan_id', $filters['plan_id']);
        if (!empty($filters['search']))  $b->groupStart()->like('t.name', $filters['search'])->orLike('t.email', $filters['search'])->groupEnd();

        return $b->orderBy('t.created_at', 'DESC')->get()->getResultArray();
    }

    public function getSchoolsWithUsage(array $filters = []): array
    {
        $b = $this->db->table('nato_tenants t')
            ->select('t.id, t.name, t.email, t.logo, t.status, t.created_at, t.plan_expires_at,
                      p.name AS plan_name, p.price_monthly,
                      p.max_students, p.max_teachers, p.max_locations, p.max_classes, p.storage_mb,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS cur_students,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS cur_teachers,
                      (SELECT COUNT(*) FROM nato_locations l WHERE l.tenant_id=t.id AND l.status=1) AS cur_locations,
                      (SELECT expires_at FROM nato_subscriptions s WHERE s.tenant_id=t.id AND s.status="active" ORDER BY s.started_at DESC LIMIT 1) AS sub_expires,
                      (SELECT billing_cycle FROM nato_subscriptions s WHERE s.tenant_id=t.id AND s.status="active" ORDER BY s.started_at DESC LIMIT 1) AS billing_cycle')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->where('t.type', 'school');

        if (!empty($filters['status']))  $b->where('t.status', $filters['status']);
        if (!empty($filters['plan_id'])) $b->where('t.plan_id', $filters['plan_id']);
        if (!empty($filters['search']))  $b->groupStart()->like('t.name', $filters['search'])->orLike('t.email', $filters['search'])->groupEnd();

        return $b->orderBy('t.created_at', 'DESC')->get()->getResultArray();
    }

    public function getAffiliatesWithUsage(array $filters = []): array
    {
        $b = $this->db->table('nato_tenants t')
            ->select('t.id, t.name, t.email, t.logo, t.status, t.created_at, t.plan_expires_at, t.parent_tenant_id,
                      p.name AS plan_name, p.price_monthly,
                      p.max_students, p.max_teachers, p.max_classes, p.storage_mb,
                      pt.name AS parent_name,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS cur_students,
                      (SELECT COUNT(*) FROM nato_classes c WHERE c.tenant_id=t.id AND c.status="active") AS cur_classes,
                      (SELECT expires_at FROM nato_subscriptions s WHERE s.tenant_id=t.id AND s.status="active" ORDER BY s.started_at DESC LIMIT 1) AS sub_expires,
                      (SELECT billing_cycle FROM nato_subscriptions s WHERE s.tenant_id=t.id AND s.status="active" ORDER BY s.started_at DESC LIMIT 1) AS billing_cycle')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->join('nato_tenants pt', 'pt.id = t.parent_tenant_id', 'left')
            ->where('t.type', 'affiliate')
            ->where('t.is_rental', 0);

        if (!empty($filters['status']))  $b->where('t.status', $filters['status']);
        if (!empty($filters['plan_id'])) $b->where('t.plan_id', $filters['plan_id']);
        if (!empty($filters['search']))  $b->groupStart()->like('t.name', $filters['search'])->orLike('t.email', $filters['search'])->groupEnd();

        return $b->orderBy('t.created_at', 'DESC')->get()->getResultArray();
    }

    public function getRentalAffiliatesWithUsage(array $filters = []): array
    {
        $b = $this->db->table('nato_tenants t')
            ->select('t.id, t.name, t.email, t.logo, t.status, t.created_at, t.parent_tenant_id,
                      pt.name AS parent_name, pt.email AS parent_email,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS cur_students,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS cur_teachers,
                      (SELECT COUNT(*) FROM nato_classes c WHERE c.tenant_id=t.id AND c.status="active") AS cur_classes,
                      (SELECT COUNT(*) FROM nato_enrollments e JOIN nato_classes c ON c.id=e.class_id WHERE c.tenant_id=t.id AND e.status="active") AS cur_enrollments')
            ->join('nato_tenants pt', 'pt.id = t.parent_tenant_id', 'left')
            ->where('t.type', 'affiliate')
            ->where('t.is_rental', 1);

        if (!empty($filters['status']))    $b->where('t.status', $filters['status']);
        if (!empty($filters['parent_id'])) $b->where('t.parent_tenant_id', $filters['parent_id']);
        if (!empty($filters['search']))    $b->groupStart()->like('t.name', $filters['search'])->orLike('t.email', $filters['search'])->groupEnd();

        return $b->orderBy('t.name', 'ASC')->get()->getResultArray();
    }

    public function getSchoolDetail(int $id): ?array
    {
        $row = $this->db->table('nato_tenants t')
            ->select('t.*, p.name AS plan_name, p.max_students,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS teacher_count,
                      (SELECT COUNT(*) FROM nato_classes c WHERE c.tenant_id=t.id AND c.status="active") AS class_count')
            ->join('nato_plans p', 'p.id = t.plan_id', 'left')
            ->where('t.id', $id)->where('t.type', 'school')
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getSchoolAdmin(int $tenantId): ?array
    {
        $row = $this->db->table('nato_users')
            ->where('tenant_id', $tenantId)
            ->where('role', 'school_admin')
            ->orderBy('id', 'ASC')
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function slugify(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $base = $slug;
        $i = 1;
        while ($this->where('slug', $slug)->countAllResults()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function createSchool(array $data, string $adminEmail, string $adminPassword, string $adminFirst, string $adminLast): int
    {
        $db = $this->db;
        $db->transStart();

        $data['type'] = 'school';
        $data['slug'] = $this->slugify($data['name']);
        $tenantId = $this->insert($data);

        // Create school admin user — must change temp password on first login
        $db->table('nato_users')->insert([
            'tenant_id'           => $tenantId,
            'role'                => 'school_admin',
            'email'               => $adminEmail,
            'password'            => password_hash($adminPassword, PASSWORD_DEFAULT),
            'first_name'          => $adminFirst,
            'last_name'           => $adminLast,
            'status'              => $data['status'] ?? 'active',
            'email_verified'      => 1,
            'must_change_password' => 1,
        ]);

        $db->transComplete();
        return (int) $tenantId;
    }

    public function toggleStatus(int $id, string $newStatus): void
    {
        $this->update($id, ['status' => $newStatus]);
        // Mirror status on all school users
        if ($newStatus === 'suspended') {
            $this->db->table('nato_users')->where('tenant_id', $id)->update(['status' => 'suspended']);
        } elseif ($newStatus === 'active') {
            $this->db->table('nato_users')->where('tenant_id', $id)->where('status', 'suspended')->update(['status' => 'active']);
        }
    }

    private const ALLOWED_IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private function validateImageUpload($file): void
    {
        if (!in_array($file->getMimeType(), self::ALLOWED_IMAGE_MIMES, true)) {
            throw new \RuntimeException('Invalid file type. Only JPEG, PNG, WebP, and GIF images are allowed.');
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new \RuntimeException('File too large. Maximum size is 5 MB.');
        }
    }

    public function uploadLogo(int $id, $file): string
    {
        $this->validateImageUpload($file);
        $path = 'uploads/tenants/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0755, true);
        $fname = 'tenant_' . $id . '_' . time() . '.jpg';
        $file->move(FCPATH . $path, $fname);
        $logoPath = $path . $fname;
        $this->update($id, ['logo' => $logoPath]);
        return $logoPath;
    }

    public function uploadPaymentQr(int $id, $file): string
    {
        $this->validateImageUpload($file);
        $path = 'uploads/tenants/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0755, true);
        $fname = 'qr_' . $id . '_' . time() . '.png';
        $file->move(FCPATH . $path, $fname);
        $qrPath = $path . $fname;
        $this->update($id, ['payment_qr' => $qrPath]);
        return $qrPath;
    }

    public function uploadAffPaymentQr(int $id, $file): string
    {
        $this->validateImageUpload($file);
        $path = 'uploads/tenants/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0755, true);
        $fname = 'affqr_' . $id . '_' . time() . '.png';
        $file->move(FCPATH . $path, $fname);
        $qrPath = $path . $fname;
        $this->update($id, ['aff_payment_qr' => $qrPath]);
        return $qrPath;
    }

    public function uploadRentalPaymentQr(int $id, $file): string
    {
        $this->validateImageUpload($file);
        $path = 'uploads/tenants/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0755, true);
        $fname = 'rentalqr_' . $id . '_' . time() . '.png';
        $file->move(FCPATH . $path, $fname);
        $qrPath = $path . $fname;
        $this->update($id, ['rental_payment_qr' => $qrPath]);
        return $qrPath;
    }

    public function uploadSignature(int $id, $file): string
    {
        $this->validateImageUpload($file);
        $path = 'uploads/tenants/';
        if (!is_dir(FCPATH . $path)) mkdir(FCPATH . $path, 0755, true);
        $fname = 'sig_' . $id . '_' . time() . '.png';
        $file->move(FCPATH . $path, $fname);
        $sigPath = $path . $fname;
        $this->update($id, ['signature_image' => $sigPath]);
        return $sigPath;
    }

    // ════════════════════════════════════════════════════════════════════
    // AFFILIATE METHODS (Step 21)
    // ════════════════════════════════════════════════════════════════════

    public function getAffiliates(array $filters = []): array
    {
        $b = $this->db->table('nato_tenants t')
            ->select('t.*,
                      pt.name AS parent_school_name,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS teacher_count,
                      (SELECT COUNT(*) FROM nato_classes  c WHERE c.tenant_id=t.id AND c.status="active") AS class_count,
                      (SELECT u.email FROM nato_users u WHERE u.tenant_id=t.id AND u.role="affiliate_admin" ORDER BY u.id ASC LIMIT 1) AS admin_email')
            ->join('nato_tenants pt', 'pt.id = t.parent_tenant_id', 'left')
            ->where('t.type', 'affiliate')
            ->where('t.is_rental', 0);   // regular affiliates only

        if (!empty($filters['status']))  $b->where('t.status', $filters['status']);
        if (!empty($filters['search']))  $b->groupStart()->like('t.name', $filters['search'])->orLike('t.email', $filters['search'])->groupEnd();
        if (!empty($filters['parent_id'])) $b->where('t.parent_tenant_id', $filters['parent_id']);

        return $b->orderBy('t.created_at', 'DESC')->get()->getResultArray();
    }

    public function getAffiliateDetail(int $id): ?array
    {
        $row = $this->db->table('nato_tenants t')
            ->select('t.*,
                      pt.name AS parent_school_name,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS teacher_count,
                      (SELECT COUNT(*) FROM nato_classes  c WHERE c.tenant_id=t.id AND c.status="active") AS class_count,
                      (SELECT COUNT(*) FROM nato_enrollments e JOIN nato_classes c ON c.id=e.class_id WHERE c.tenant_id=t.id AND e.status="active") AS enrollment_count')
            ->join('nato_tenants pt', 'pt.id = t.parent_tenant_id', 'left')
            ->where('t.id', $id)->where('t.type', 'affiliate')
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getAffiliateAdmin(int $tenantId): ?array
    {
        $row = $this->db->table('nato_users')
            ->where('tenant_id', $tenantId)
            ->where('role', 'affiliate_admin')
            ->orderBy('id', 'ASC')
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createAffiliate(array $data, string $adminEmail, string $adminPassword, string $adminFirst, string $adminLast): int
    {
        $db = $this->db;
        $db->transStart();

        $data['type']      = 'affiliate';
        $data['is_rental'] = $data['is_rental'] ?? 0;
        $data['slug']      = $this->slugify($data['name']);
        $tenantId = $this->insert($data);

        $db->table('nato_users')->insert([
            'tenant_id'           => $tenantId,
            'role'                => 'affiliate_admin',
            'email'               => $adminEmail,
            'password'            => password_hash($adminPassword, PASSWORD_DEFAULT),
            'first_name'          => $adminFirst,
            'last_name'           => $adminLast,
            'status'              => $data['status'] ?? 'active',
            'email_verified'      => 1,
            'must_change_password' => 1,
        ]);

        $db->transComplete();
        return (int) $tenantId;
    }

    public function getSchoolsForSelect(): array
    {
        return $this->db->table('nato_tenants')
            ->select('id, name')
            ->where('type', 'school')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    public function getAffiliateStudents(int $tenantId, int $limit = 10): array
    {
        return $this->db->table('nato_students u')
            ->select('u.id, u.first_name, u.last_name, u.student_login_id, u.student_code AS uid, u.photo AS avatar, u.status, u.created_at,
                      u.parent_name AS parent_name,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.student_id=u.id AND e.status="active") AS classes')
            ->where('u.tenant_id', $tenantId)
            ->orderBy('u.created_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function getAffiliateTeachers(int $tenantId): array
    {
        return $this->db->table('nato_users u')
            ->select('u.id, u.first_name, u.last_name, u.email, u.role, u.avatar, u.status,
                      p.specialization,
                      (SELECT COUNT(*) FROM nato_classes c WHERE c.teacher_id=u.id AND c.tenant_id=u.tenant_id AND c.status="active") AS classes')
            ->join('nato_user_profiles p', 'p.user_id = u.id', 'left')
            ->where('u.tenant_id', $tenantId)
            ->whereIn('u.role', ['teacher', 'asst_teacher'])
            ->orderBy('u.first_name', 'ASC')
            ->get()->getResultArray();
    }

    // ════════════════════════════════════════════════════════════════════
    // RENTAL AFFILIATE METHODS (Step 23)
    // Rental affiliates = affiliates with parent_tenant_id set (renting
    // studio space from a parent school and operating independently).
    // ════════════════════════════════════════════════════════════════════

    public function getRentalAffiliates(array $filters = []): array
    {
        $b = $this->db->table('nato_tenants t')
            ->select('t.*,
                      pt.name AS parent_school_name, pt.city AS parent_city,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS teacher_count,
                      (SELECT COUNT(*) FROM nato_classes  c WHERE c.tenant_id=t.id AND c.status="active") AS class_count,
                      (SELECT COUNT(*) FROM nato_enrollments e JOIN nato_classes c ON c.id=e.class_id WHERE c.tenant_id=t.id AND e.status="active") AS enrollment_count,
                      (SELECT u.email FROM nato_users u WHERE u.tenant_id=t.id AND u.role="affiliate_admin" ORDER BY u.id ASC LIMIT 1) AS admin_email')
            ->join('nato_tenants pt', 'pt.id = t.parent_tenant_id', 'inner') // INNER = must have parent
            ->where('t.type', 'affiliate')
            ->where('t.is_rental', 1);   // rental affiliates only

        if (!empty($filters['status']))    $b->where('t.status', $filters['status']);
        if (!empty($filters['parent_id'])) $b->where('t.parent_tenant_id', $filters['parent_id']);
        if (!empty($filters['search']))    $b->groupStart()->like('t.name', $filters['search'])->orLike('t.email', $filters['search'])->groupEnd();

        return $b->orderBy('t.created_at', 'DESC')->get()->getResultArray();
    }

    public function getRentalAffiliateDetail(int $id): ?array
    {
        $row = $this->db->table('nato_tenants t')
            ->select('t.*,
                      pt.name AS parent_school_name, pt.email AS parent_school_email,
                      pt.city AS parent_city, pt.phone AS parent_phone,
                      (SELECT COUNT(*) FROM nato_students u WHERE u.tenant_id=t.id AND u.status="active") AS student_count,
                      (SELECT COUNT(*) FROM nato_users u WHERE u.tenant_id=t.id AND u.role IN ("teacher","asst_teacher") AND u.status="active") AS teacher_count,
                      (SELECT COUNT(*) FROM nato_classes c WHERE c.tenant_id=t.id AND c.status="active") AS class_count,
                      (SELECT COUNT(*) FROM nato_enrollments e JOIN nato_classes c ON c.id=e.class_id WHERE c.tenant_id=t.id AND e.status="active") AS enrollment_count')
            ->join('nato_tenants pt', 'pt.id = t.parent_tenant_id', 'left')
            ->where('t.id', $id)
            ->where('t.type', 'affiliate')
            ->where('t.parent_tenant_id IS NOT NULL', null, false)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function createRentalAffiliate(array $data, string $adminEmail, string $adminPassword, string $adminFirst, string $adminLast): int
    {
        // parent_tenant_id is required for rental affiliates
        if (empty($data['parent_tenant_id'])) {
            throw new \InvalidArgumentException('Rental affiliate must have a parent school.');
        }
        // Same flow as createAffiliate; is_rental=1 marks it as a studio renter
        $data['is_rental'] = 1;
        return $this->createAffiliate($data, $adminEmail, $adminPassword, $adminFirst, $adminLast);
    }

    public function getRentalAffiliateClasses(int $tenantId): array
    {
        return $this->db->table('nato_classes c')
            ->select('c.id, c.name, c.schedule_day, c.start_time, c.end_time, c.class_fee, c.capacity, c.status,
                      s.name AS semester_name,
                      l.name AS location_name,
                      CONCAT(t.first_name," ",t.last_name) AS teacher_name,
                      (SELECT COUNT(*) FROM nato_enrollments e WHERE e.class_id=c.id AND e.status="active") AS enrolled_count')
            ->join('nato_semesters s', 's.id = c.semester_id', 'left')
            ->join('nato_locations l', 'l.id = c.location_id', 'left')
            ->join('nato_users t',     't.id = c.teacher_id',  'left')
            ->where('c.tenant_id', $tenantId)
            ->orderBy('c.status', 'ASC')
            ->orderBy('c.start_time', 'ASC')
            ->get()->getResultArray();
    }
}
