<?php

/**
 * Tenant ownership helper (V1.3.012).
 *
 * Single definition of the Domain-B ownership rule shared by the studio-rental
 * controllers (AdditionalHours, RentalSchedules, ScheduleChanges). Each of those
 * already computes a [schoolId, affiliateId] scope from the session role; this
 * helper is the one place that decides whether a fetched row falls inside it.
 *
 * Created because KI-11 (and two more found this phase) were the identical
 * defect copied across controllers: index() scoped the list, but the id-methods
 * fetched by primary key and skipped the check. Rather than paste the same
 * comparison three times, the rule lives here once.
 */

if (! function_exists('scope_owns')) {
    /**
     * Does a row belong to the caller's school/affiliate scope?
     *
     * A non-zero scope id must match the row's corresponding column. Super admin
     * callers pass $schoolId = $affiliateId = 0 (their scope is query-param
     * driven, i.e. unrestricted) — pass $isSuper = true for them.
     *
     * @param array $row         Row containing school_id and/or affiliate_id
     * @param int   $schoolId    Caller's school scope (0 = none)
     * @param int   $affiliateId Caller's affiliate scope (0 = none)
     * @param bool  $isSuper     True for super_admin (unrestricted)
     */
    function scope_owns(array $row, int $schoolId, int $affiliateId, bool $isSuper = false): bool
    {
        if ($isSuper) {
            return true;
        }
        if ($schoolId > 0 && (int) ($row['school_id'] ?? 0) === $schoolId) {
            return true;
        }
        if ($affiliateId > 0 && (int) ($row['affiliate_id'] ?? 0) === $affiliateId) {
            return true;
        }

        return false;
    }
}

if (! function_exists('scope_owns_for_role')) {
    /**
     * Role-aware ownership test for Domain-B (studio-rental) rows.
     *
     * scope_owns() ORs the school and affiliate dimensions, which is right for a
     * school caller but WRONG for an affiliate caller: controllers hand an
     * affiliate [parentSchoolId, ownAffiliateId], so a DIFFERENT affiliate under
     * the SAME school matched on the school id and could read/edit/delete this
     * affiliate's rows. This wrapper is the single place that decides which
     * dimension counts for which role:
     *
     *   super_admin        → any row
     *   affiliate_admin    → own affiliate's rows ONLY  (school id deliberately zeroed)
     *   school_admin/staff → own school's rows          (affiliate id deliberately zeroed)
     *   anything else      → deny
     *
     * scope_owns() itself is unchanged.
     */
    function scope_owns_for_role(array $row, string $role, int $schoolId, int $affiliateId): bool
    {
        if ($role === 'super_admin') {
            return true;
        }
        if ($role === 'affiliate_admin') {
            return $affiliateId > 0 && scope_owns($row, 0, $affiliateId);
        }
        if ($role === 'school_admin' || $role === 'staff') {
            return $schoolId > 0 && scope_owns($row, $schoolId, 0);
        }

        return false;
    }
}

if (! function_exists('scope_affiliate_in_school')) {
    /** Is $affiliateId a RENTAL affiliate whose parent school is $schoolId? (same rule as TenantModel::getRentalAffiliates) */
    function scope_affiliate_in_school(int $affiliateId, int $schoolId): bool
    {
        if ($affiliateId < 1 || $schoolId < 1) {
            return false;
        }

        return \Config\Database::connect()->table('nato_tenants')
            ->where('id', $affiliateId)->where('type', 'affiliate')->where('is_rental', 1)
            ->where('parent_tenant_id', $schoolId)->countAllResults() === 1;
    }
}

if (! function_exists('scope_location_in_school')) {
    /** Does studio/location $locationId belong to school $schoolId? */
    function scope_location_in_school(int $locationId, int $schoolId): bool
    {
        if ($locationId < 1 || $schoolId < 1) {
            return false;
        }

        return \Config\Database::connect()->table('nato_locations')
            ->where('id', $locationId)->where('tenant_id', $schoolId)->countAllResults() === 1;
    }
}

if (! function_exists('scope_location_bookable')) {
    /**
     * May studio $locationId be used for RENTAL-AFFILIATE booking activity at school $schoolId?
     *
     * Ownership as scope_location_in_school() PLUS the school's own availability flag: nato_locations.status
     * (1 = Active = "Available for rental", 0 = Inactive = "Not available for rental" — the Studio Availability
     * page and the Locations toggle). Returns null when bookable, otherwise the validation message the caller
     * returns through its normal response (redirect-with-errors or JSON). Used by every booking path that
     * accepts a location_id: RentalSchedules store/update, AdditionalHours slots/store/update, Calendar
     * book/move/session-reschedule.
     */
    function scope_location_bookable(int $locationId, int $schoolId): ?string
    {
        if ($locationId < 1 || $schoolId < 1) {
            return 'That studio does not belong to this school.';
        }
        $row = \Config\Database::connect()->table('nato_locations')->select('status')
            ->where('id', $locationId)->where('tenant_id', $schoolId)->get()->getRowArray();
        if (!$row) {
            return 'That studio does not belong to this school.';
        }
        if ((int) $row['status'] !== 1) {
            return 'That studio is not available for rental (inactive).';
        }
        return null;
    }
}

if (! function_exists('scope_form_options')) {
    /**
     * Affiliate / school <select> options for a rental form, limited to the
     * caller's own scope so a scoped caller's page never lists other tenants'
     * names. super_admin (global by design) sees everything.
     *
     * @return array{0:array,1:array} [affiliates, schools]
     */
    function scope_form_options(string $role, int $schoolId, int $affiliateId): array
    {
        $tenants = new \App\Models\TenantModel();
        if ($role === 'super_admin') {
            return [$tenants->getRentalAffiliates([]), $tenants->getSchoolsForSelect()];
        }
        $affiliates = $tenants->getRentalAffiliates(['parent_id' => $schoolId]);
        if ($role === 'affiliate_admin') {
            $affiliates = array_values(array_filter($affiliates, static fn ($a) => (int) $a['id'] === $affiliateId));
        }
        $schools = array_values(array_filter($tenants->getSchoolsForSelect(), static fn ($s) => (int) $s['id'] === $schoolId));

        return [$affiliates, $schools];
    }
}

if (! function_exists('scope_resolve_pair')) {
    /**
     * The AUTHORITATIVE [schoolId, affiliateId] for a create-side request.
     *
     * The browser's posted affiliate_id / school_id are never trusted for a
     * scoped caller:
     *   affiliate_admin    → own tenant + its own parent school (posted values ignored)
     *   school_admin/staff → own school; the posted affiliate must be a rental affiliate OF that school
     *   super_admin        → posted pair, but it must be a consistent school/affiliate pair
     * Returns null when the pair is invalid or outside the caller's authority.
     *
     * @return array{0:int,1:int}|null
     */
    function scope_resolve_pair(string $role, int $tenantId, int $postedSchoolId, int $postedAffiliateId): ?array
    {
        if ($role === 'affiliate_admin') {
            $parent = (int) (\Config\Database::connect()->table('nato_tenants')->select('parent_tenant_id')
                ->where('id', $tenantId)->get()->getRowArray()['parent_tenant_id'] ?? 0);

            return scope_affiliate_in_school($tenantId, $parent) ? [$parent, $tenantId] : null;
        }
        if ($role === 'school_admin' || $role === 'staff') {
            return scope_affiliate_in_school($postedAffiliateId, $tenantId) ? [$tenantId, $postedAffiliateId] : null;
        }
        if ($role === 'super_admin') {
            return scope_affiliate_in_school($postedAffiliateId, $postedSchoolId) ? [$postedSchoolId, $postedAffiliateId] : null;
        }

        return null;
    }
}

if (! function_exists('scope_require_tenant')) {
    /**
     * Fail CLOSED for a scoped role that has no usable tenant scope.
     *
     * The rental list/filter paths build their scope as [schoolId, affiliateId] and then apply it with
     * "if ($schoolId) …where()" / "$schoolId ?: $_GET['school_id']". For a school_admin/staff whose session
     * tenant is NULL/0 (such an account exists — nato_users.tenant_id is nullable) that scope is [0,0], every
     * conditional filter is skipped, and the caller is shown EVERY school's agreements, invoices, schedules,
     * additional hours and change requests. Likewise a rental affiliate with no parent school. Only
     * super_admin is global by design; every other role must own a real tenant (and a rental affiliate a real
     * parent school) or gets the standard "not found" response.
     *
     * @param bool $needsParentSchool true for the studio-rental controllers, whose affiliate callers act inside a school
     */
    function scope_require_tenant(string $role, int $tenantId, bool $needsParentSchool = false): void
    {
        if ($role === 'super_admin') {
            return;
        }
        $bad = $tenantId < 1;
        if (!$bad && $needsParentSchool && $role === 'affiliate_admin') {
            $parent = (int) (\Config\Database::connect()->table('nato_tenants')->select('parent_tenant_id')
                ->where('id', $tenantId)->get()->getRowArray()['parent_tenant_id'] ?? 0);
            $bad = $parent < 1;
        }
        if ($bad) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }
}
