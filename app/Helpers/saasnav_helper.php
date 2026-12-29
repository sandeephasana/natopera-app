<?php

/**
 * NATOPERA — SaaS two-panel navigation: data layer.
 *
 * Single source of truth for the new (parallel) navigation. The existing
 * sidebar (app/Views/partials/sidenav.php + topbar.php) is intentionally left
 * untouched; this helper powers the new partials under app/Views/partials/nav/.
 *
 * Architecture: a flat list of top-level "sections" (the primary icon rail).
 * Each section either links somewhere directly (no groups) or owns a set of
 * link "groups" rendered in the contextual secondary panel. Adding a future
 * NATOPERA module = one new array row. Routes & permissions are unchanged.
 *
 * Section shape:
 *   [
 *     'key'    => 'people',                // stable slug (rail data-attr)
 *     'label'  => 'People',
 *     'icon'   => 'ri-team-line',          // Remix icon class
 *     'route'  => 'admin/students',        // optional: direct link (no panel)
 *     'perm'   => 'employees_view',        // optional: section-level gate
 *     'groups' => [                         // optional: contextual panel content
 *        ['label' => 'Directory', 'links' => [
 *            ['label'=>'Students','route'=>'admin/students','icon'=>'ri-user-3-line','desc'=>'Roster & profiles'],
 *            ...['perm'=>'...']             // per-link gate (legacy HR roles)
 *        ]],
 *     ],
 *   ]
 */

if (! function_exists('saas_nav_can')) {
    /** Permission gate that degrades gracefully when the helper is absent. */
    function saas_nav_can(?string $perm): bool
    {
        if ($perm === null || $perm === '') {
            return true;
        }
        return function_exists('has_permission') ? (bool) has_permission($perm) : true;
    }
}

if (! function_exists('saas_nav_sections')) {
    /**
     * Build the navigation tree for the current session's role.
     * Result is memoised for the request.
     *
     * @return array<int,array<string,mixed>>
     */
    function saas_nav_sections(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $role     = session()->get('user_role');
        $isRental = (bool) session()->get('is_rental');
        $sections = [];

        if ($role === 'super_admin') {
            $sections = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => 'admin/dashboard'],

                // Help Center authoring (V1.1 Phase 5) — super admin only.
                ['key' => 'documentation', 'label' => 'Documentation', 'icon' => 'ri-book-2-line', 'groups' => [
                    ['label' => 'Help Content', 'links' => [
                        ['label' => 'Overview',    'route' => 'admin/documentation',             'icon' => 'ri-dashboard-line',       'desc' => 'Help Center at a glance'],
                        ['label' => 'Categories',  'route' => 'admin/documentation/categories',  'icon' => 'ri-folder-3-line',        'desc' => 'Group guides by topic'],
                        ['label' => 'Articles',    'route' => 'admin/documentation/articles',    'icon' => 'ri-article-line',         'desc' => 'Guides and workflows'],
                        ['label' => 'FAQ',         'route' => 'admin/documentation/faq',         'icon' => 'ri-question-answer-line', 'desc' => 'Frequently asked questions'],
                        ['label' => 'Screenshots', 'route' => 'admin/documentation/screenshots', 'icon' => 'ri-image-line',           'desc' => 'Image library'],
                    ]],
                    ['label' => 'Maintenance', 'links' => [
                        ['label' => 'Import / Export', 'route' => 'admin/documentation/import',   'icon' => 'ri-download-cloud-line',  'desc' => 'Backup and restore docs'],
                    ]],
                ]],

                ['key' => 'organizations', 'label' => 'Organizations', 'icon' => 'ri-building-4-line', 'groups' => [
                    ['label' => 'Registration Requests', 'links' => [
                        ['label' => 'All Requests',  'route' => 'admin/school-registrations',                  'icon' => 'ri-inbox-line',        'desc' => 'Public school signup requests'],
                        ['label' => 'Pending Review', 'route' => 'admin/school-registrations?status=pending',  'icon' => 'ri-time-line',         'desc' => 'Awaiting a decision'],
                        ['label' => 'Approved',      'route' => 'admin/school-registrations?status=approved',  'icon' => 'ri-check-double-line', 'desc' => 'Approved, not yet provisioned'],
                        ['label' => 'Rejected',      'route' => 'admin/school-registrations?status=rejected',  'icon' => 'ri-close-circle-line', 'desc' => 'Declined applications'],
                    ]],
                    ['label' => 'Schools', 'links' => [
                        ['label' => 'All Schools',       'route' => 'admin/schools',                  'icon' => 'ri-government-line',       'desc' => 'Subscription & usage overview'],
                        ['label' => 'Active Schools',    'route' => 'admin/schools?status=active',    'icon' => 'ri-checkbox-circle-line',   'desc' => 'Currently live tenants'],
                        ['label' => 'Suspended Schools', 'route' => 'admin/schools?status=suspended', 'icon' => 'ri-pause-circle-line',      'desc' => 'Paused or disabled tenants'],
                        ['label' => 'Onboard School',    'route' => 'admin/schools/create',           'icon' => 'ri-add-circle-line',        'desc' => 'Register a new school'],
                    ]],
                    ['label' => 'Affiliates', 'links' => [
                        ['label' => 'All Affiliates',       'route' => 'admin/super-affiliates',                   'icon' => 'ri-community-line',        'desc' => 'Platform-level affiliate view'],
                        ['label' => 'Active Affiliates',    'route' => 'admin/super-affiliates?status=active',     'icon' => 'ri-checkbox-circle-line',  'desc' => 'Currently live affiliates'],
                        ['label' => 'Suspended Affiliates', 'route' => 'admin/super-affiliates?status=suspended',  'icon' => 'ri-pause-circle-line',     'desc' => 'Suspended affiliates'],
                    ]],
                    ['label' => 'Rental Affiliates', 'links' => [
                        ['label' => 'All Rental Affiliates',    'route' => 'admin/super-rental-affiliates',                   'icon' => 'ri-home-office-line',     'desc' => 'Studio-rental tenants (is_rental=1)'],
                        ['label' => 'Active Rental Affiliates', 'route' => 'admin/super-rental-affiliates?status=active',     'icon' => 'ri-checkbox-circle-line', 'desc' => 'Active rental affiliates'],
                        ['label' => 'Suspended',                'route' => 'admin/super-rental-affiliates?status=suspended',  'icon' => 'ri-pause-circle-line',    'desc' => 'Suspended rental affiliates'],
                    ]],
                ]],

                ['key' => 'analytics', 'label' => 'Analytics', 'icon' => 'ri-bar-chart-line', 'groups' => [
                    ['label' => 'Usage & Growth', 'links' => [
                        ['label' => 'Tenant Analytics', 'route' => 'admin/tenant-analytics', 'icon' => 'ri-pie-chart-line',      'desc' => 'Per-tenant resource usage bars'],
                        ['label' => 'Platform Reports', 'route' => 'admin/super-reports',    'icon' => 'ri-file-chart-line',     'desc' => 'Revenue, expiry, plan dist., usage'],
                    ]],
                    ['label' => 'Activity', 'links' => [
                        ['label' => 'Activity Timeline', 'route' => 'admin/activity', 'icon' => 'ri-pulse-line', 'desc' => 'Platform-wide audit event feed'],
                    ]],
                ]],

                ['key' => 'billing', 'label' => 'Billing', 'icon' => 'ri-vip-crown-line', 'groups' => [
                    ['label' => 'Subscriptions', 'links' => [
                        ['label' => 'Subscriptions',     'route' => 'admin/subscriptions', 'icon' => 'ri-refresh-line',        'desc' => 'Renewals, upgrades, downgrades'],
                        ['label' => 'Membership Plans',  'route' => 'admin/plans',         'icon' => 'ri-price-tag-3-line',    'desc' => 'Pricing tiers, limits & features'],
                    ]],
                ]],

                ['key' => 'settings', 'label' => 'Settings', 'icon' => 'ri-settings-3-line', 'groups' => [
                    ['label' => 'Platform Config', 'links' => [
                        ['label' => 'System Settings',  'route' => 'admin/system-settings',   'icon' => 'ri-tools-line',           'desc' => 'Maintenance mode, upload limits'],
                        ['label' => 'Email Templates',  'route' => 'admin/email-templates',   'icon' => 'ri-mail-settings-line',   'desc' => 'Branded notification templates'],
                        ['label' => 'Feature Flags',    'route' => 'admin/feature-flags',     'icon' => 'ri-toggle-line',          'desc' => 'Enable / disable modules per tenant'],
                    ]],
                ]],

                ['key' => 'support', 'label' => 'Support', 'icon' => 'ri-customer-service-2-line', 'groups' => [
                    ['label' => 'Tools', 'links' => [
                        ['label' => 'Support Hub',       'route' => 'admin/support',                    'icon' => 'ri-user-shared-line',    'desc' => 'Login-As + support utilities'],
                        ['label' => 'Notification Logs', 'route' => 'admin/support/notification-logs',  'icon' => 'ri-notification-2-line', 'desc' => 'Platform notification history'],
                    ]],
                ]],

                ['key' => 'security', 'label' => 'Security', 'icon' => 'ri-shield-keyhole-line', 'groups' => [
                    ['label' => 'Audit & Monitoring', 'links' => [
                        ['label' => 'Activity Timeline', 'route' => 'admin/activity',    'icon' => 'ri-pulse-line',           'desc' => 'Cross-tenant real-time event feed'],
                        ['label' => 'Audit Logs',        'route' => 'admin/audit-logs',  'icon' => 'ri-file-list-3-line',     'desc' => 'All recorded platform actions'],
                        ['label' => 'Monitoring',        'route' => 'admin/security',    'icon' => 'ri-radar-line',           'desc' => 'Live security signals'],
                    ]],
                ]],
            ];
        } elseif (in_array($role, ['school_admin', 'staff', 'affiliate_admin'], true)) {
            // V3.8.000 — ONE master navigation definition shared by School Admin,
            // staff and (non-rental) Affiliates. Previously these were two large
            // independent $sections arrays which drifted apart.
            //
            // The School Admin menu is the master structure: sections, groups,
            // labels, icons and ordering are defined once here. Visibility is
            // expressed per node with an optional 'roles' allow-list, applied by
            // the pruning pass at the end of this function:
            //     'roles' => ['school_admin','staff']  → school-only
            //     'roles' => ['affiliate_admin']       → affiliate-only
            //     (absent)                             → visible to all three
            //
            // Every affiliate-visible link below was verified against its
            // controller's own role gate before being exposed here.
            // Rental affiliates keep their dedicated menu (see $isRental below).
            $dash = $role === 'affiliate_admin' ? 'affiliate/dashboard' : 'school/dashboard';
            $sections = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => $dash],
               // ['key' => 'taskcenter', 'label' => 'Task Center', 'icon' => 'ri-list-check-2', 'route' => 'admin/task-center'],
               ['key' => 'academics', 'label' => 'Scheduling', 'icon' => 'ri-book-open-line', 'groups' => [
                    ['label' => 'Structure', 'links' => [
                        ['label' => 'Locations', 'route' => 'admin/locations', 'icon' => 'ri-map-pin-line', 'desc' => 'Campuses & studios'],
                        ['label' => 'Semesters', 'route' => 'admin/semesters', 'icon' => 'ri-calendar-2-line', 'desc' => 'Academic terms'],
                        ['label' => 'Classes', 'route' => 'admin/classes', 'icon' => 'ri-presentation-line', 'desc' => 'Class catalogue & rosters'],
                        ['label' => 'Copy Center', 'route' => 'admin/academic', 'icon' => 'ri-calendar-todo-line', 'desc' => 'Copy terms & promote students'],
                        ['label' => 'Student Promotion', 'route' => 'admin/promotions', 'icon' => 'ri-arrow-up-circle-line', 'desc' => 'Promote, transfer & graduate'],
                    ]],
                    
                ]],
                ['key' => 'people', 'label' => 'Staff/Students', 'icon' => 'ri-team-line', 'groups' => 
                
                [
                    ['label' => 'Directory', 'links' => [
                        ['label' => 'Students', 'route' => 'admin/students', 'icon' => 'ri-user-3-line', 'desc' => 'Roster, profiles & 360 view'],
                        ['label' => 'Staff', 'route' => 'admin/teachers', 'icon' => 'ri-user-star-line', 'desc' => 'Faculty & assignments'],
                        ['label' => 'Registration Links', 'route' => 'admin/students/reg-links', 'icon' => 'ri-link-m', 'desc' => 'Self-enrol invite links'],
                    ]],
                ]],
                // V3.8.001 — Attendance promoted from a group under People to a
                // main sidebar section. Same routes, same labels, same icons,
                // same permissions (all three controllers already admit
                // affiliate_admin); only the nesting changed.
                ['key' => 'attendance', 'label' => 'Attendance', 'icon' => 'ri-calendar-check-line', 'groups' => [
                    ['label' => 'Recording', 'links' => [
                        ['label' => 'Attendance', 'route' => 'admin/school-attendance', 'icon' => 'ri-calendar-check-line', 'desc' => 'Daily attendance records'],
                        ['label' => 'QR Attendance', 'route' => 'admin/qr-attendance', 'icon' => 'ri-qr-scan-2-line', 'desc' => 'Scan-to-check-in'],
                    ]],
                    ['label' => 'Review', 'links' => [
                        ['label' => 'Absence Tracker', 'route' => 'admin/absence-tracker', 'icon' => 'ri-user-unfollow-line', 'desc' => 'Flag & follow up absences'],
                    ]],
                ]],
                // V3.8.001 — Products promoted from Finance → Store to a main
                // sidebar section. Routes/labels/icons unchanged.
                ['key' => 'products', 'label' => 'School Resources', 'icon' => 'ri-shopping-bag-3-line', 'groups' => [
                    ['label' => 'Catalogue', 'links' => [
                        ['label' => 'School Resources', 'route' => 'admin/products', 'icon' => 'ri-shopping-bag-3-line', 'desc' => 'Sell & rent school resources'],
                        ['label' => 'Payments', 'route' => 'admin/product-rentals', 'icon' => 'ri-hand-coin-line', 'desc' => 'Items lent to students'],
                        ['label' => 'Asset Register', 'route' => 'admin/product-inventory', 'icon' => 'ri-archive-drawer-line', 'desc' => 'Individually tracked items'],
                        ['label' => 'Inventory', 'route' => 'admin/products/inventory', 'icon' => 'ri-archive-2-line', 'desc' => 'Stock health & low-stock alerts'],
                        ['label' => 'School Resource Reports', 'route' => 'admin/products/reports', 'icon' => 'ri-bar-chart-box-line', 'desc' => 'Inventory, rentals & revenue'],
                    ]],
                    
                ]],
                
                // V6.6.000 — Affiliate-only: the school's Terms & Conditions the
                // affiliate must accept (Affiliate\Terms, behind affiliateAuth).
                ['key' => 'agreements', 'label' => 'Agreements', 'icon' => 'ri-file-shield-2-line', 'roles' => ['affiliate_admin'], 'groups' => [
                    ['label' => 'School Agreements', 'links' => [
                        ['label' => 'Terms & Conditions', 'route' => 'affiliate/terms', 'icon' => 'ri-file-shield-2-line', 'desc' => "Review & accept your school's affiliate terms"],
                    ]],
                ]],
                // School-only: Admin\Affiliates gates on ['school_admin','staff']
                // — affiliates cannot manage other affiliates. Whole section
                // hidden for affiliate_admin.
                // V-NAV-001 — split from the old combined 'Partners' section so
                // the normal affiliate workflow and the studio-rental workflow
                // each get their own top-level nav item. Routes, controllers and
                // role gates are unchanged; only the grouping moved.
                ['key' => 'affiliate', 'label' => 'Affiliate', 'icon' => 'ri-community-line', 'roles' => ['school_admin', 'staff'], 'groups' => [
                    ['label' => 'Affiliates', 'links' => [
                        ['label' => 'Affiliates', 'route' => 'admin/affiliates', 'icon' => 'ri-building-2-line', 'desc' => 'Partner studios'],
                        ['label' => 'Add Affiliate', 'route' => 'admin/affiliates/create', 'icon' => 'ri-add-circle-line', 'desc' => 'Onboard an affiliate'],
                        // V6.6.000 — versioned School → Affiliate terms + acceptance.
                        ['label' => 'Affiliate Terms', 'route' => 'admin/affiliate-terms', 'icon' => 'ri-file-shield-2-line', 'desc' => 'Terms & Conditions and acceptance'],
                    ]],
                    // School-only: Admin\AffiliateBilling gates on
                    // ['school_admin','staff'] — this is the school billing its
                    // affiliates, not something an affiliate administers.
                    ['label' => 'Affiliate Billing', 'roles' => ['school_admin', 'staff'], 'links' => [
                        ['label' => 'Affiliate Billing', 'route' => 'admin/affiliate-billing', 'icon' => 'ri-building-4-line', 'desc' => 'Invoice & collect from affiliate branches'],
                        ['label' => 'Billing Settings', 'route' => 'admin/affiliate-billing/settings', 'icon' => 'ri-settings-3-line', 'desc' => 'Configure rates per affiliate'],
                        // V4.8.000 — one-off School → Affiliate charge.
                        ['label' => 'Additional Invoice', 'route' => 'admin/affiliate-billing/manual', 'icon' => 'ri-file-add-line', 'desc' => 'Raise a one-off charge (joining, event, costume)'],
                        ['label' => 'Billing Reports', 'route' => 'admin/affiliate-billing/reports', 'icon' => 'ri-bar-chart-box-line', 'desc' => 'Affiliate invoice history & export'],
                    ]],
                ]],
                // V-NAV-001 — the complete studio-rental workflow in ONE section
                // (was split across the old 'Partners → Rentals' group and the
                // 'Scheduling → Studio & Rentals' group). Same 8 routes, same
                // controllers, same ['school_admin','staff'] gate each link had
                // before — navigation-only regrouping, nothing else changed.
                // Workflow this section follows: Rental Affiliate → Agreement →
                // Studio Availability → Rental Schedule → Schedule Changes →
                // Additional Hours → Rental Billing.
                // (The old 'Billing Reports' link to admin/rental-billing/reports
                // is dropped here — that page now redirects into Rental Billing's
                // own Reports & Export tab, so it would just duplicate the
                // 'Rental Billing' link above.)
                ['key' => 'rental_affiliate', 'label' => 'Rental Affiliate', 'icon' => 'ri-home-office-line', 'roles' => ['school_admin', 'staff'], 'groups' => [
                    ['links' => [
                        ['label' => 'Rental Affiliates', 'route' => 'admin/rental-affiliates', 'icon' => 'ri-home-office-line', 'desc' => 'Studio rental partners'],
                        ['label' => 'Add Rental Affiliate', 'route' => 'admin/rental-affiliates/create', 'icon' => 'ri-add-circle-line', 'desc' => 'Onboard a rental partner'],
                        ['label' => 'Rental Agreements', 'route' => 'admin/rental-agreements', 'icon' => 'ri-file-paper-2-line', 'desc' => 'Rental contracts & schedules'],
                        ['label' => 'Rental Billing', 'route' => 'admin/rental-billing', 'icon' => 'ri-bill-line', 'desc' => 'Studio rental invoices & payments'],
                        ['label' => 'Rental Schedules', 'route' => 'admin/rental-schedules', 'icon' => 'ri-time-line', 'desc' => 'Booked studio sessions'],
                        ['label' => 'Studio Availability', 'route' => 'admin/rental-schedules/availability', 'icon' => 'ri-door-open-line', 'desc' => 'Open studio slots'],
                        ['label' => 'Schedule Changes', 'route' => 'admin/schedule-changes', 'icon' => 'ri-calendar-event-line', 'desc' => 'Reschedule requests'],
                        ['label' => 'Additional Hours', 'route' => 'admin/additional-hours', 'icon' => 'ri-timer-flash-line', 'desc' => 'Extra session logging'],
                    ]],
                ]],
                ['key' => 'scheduling', 'label' => 'Calendar', 'icon' => 'ri-calendar-2-line', 'groups' => [
                    // Calendar moved to the top navbar (role-based Calendar Workspace) — not a sidebar page.
                    // The topbar entry (partials/nav/topbar.php) already covers
                    // school_admin/staff/affiliate_admin/super_admin.
                    // V-NAV-001 — for school_admin/staff, admin/calendar resolves
                    // mode='school' (classes + events + rental bookings together;
                    // see Admin\Calendar::calendarScope()) — a general school-wide
                    // calendar, not rental-only, so it is NOT part of the new
                    // Rental Affiliate section above and keeps its existing spot
                    // here. This one link used to be written out twice (once for
                    // affiliate_admin under 'Planning', once for school_admin/staff
                    // inside the now-removed 'Studio & Rentals' group); it is the
                    // same link for all three roles, so it is now defined once.
                    ['label' => 'Planning', 'links' => [
                        ['label' => 'Calendar', 'route' => 'admin/calendar', 'icon' => 'ri-calendar-2-line', 'desc' => 'Classes, events & session changes'],
                    ]],
                ]],
                ['key' => 'finance', 'label' => 'Finance', 'icon' => 'ri-wallet-3-line', 'groups' => [
                    ['label' => 'Overview', 'links' => [
                        ['label' => 'Finance Dashboard', 'route' => 'admin/finance', 'icon' => 'ri-dashboard-3-line', 'desc' => 'Revenue, collections & dues'],
                    ]],
                    ['label' => 'Payments', 'links' => [
                        ['label' => 'Payments', 'route' => 'admin/payments', 'icon' => 'ri-secure-payment-line', 'desc' => 'All received payments'],
                        ['label' => 'Manual Approvals', 'route' => 'admin/payment-approvals', 'icon' => 'ri-checkbox-multiple-line', 'desc' => 'Verify proof-of-payment'],
                        ['label' => 'Payment Reminders', 'route' => 'admin/reminders', 'icon' => 'ri-alarm-warning-line', 'desc' => 'Automated dues nudges'],
                    ]],
                    ['label' => 'Billing', 'links' => [
                        ['label' => 'Invoices', 'route' => 'admin/invoices', 'icon' => 'ri-file-list-3-line', 'desc' => 'Issued invoices'],
                        ['label' => 'Fee Structure', 'route' => 'admin/fees', 'icon' => 'ri-money-dollar-circle-line', 'desc' => 'Fee plans & schedules'],
                    ]],
                    
                    // Affiliate-only: the other side of the same relationship.
                    // Admin\SchoolPayments requires role === 'affiliate_admin'.
                    ['label' => 'Outgoing', 'roles' => ['affiliate_admin'], 'links' => [
                        ['label' => 'School Payments', 'route' => 'admin/school-payments', 'icon' => 'ri-building-4-line', 'desc' => 'Pay your school invoices'],
                    ]],
                    // Store group moved out to the top-level 'products' section
                    // (V3.8.001). Finance keeps Overview / Payments / Billing /
                    // Affiliate Billing / Outgoing exactly as before.
                ]],
                ['key' => 'events', 'label' => 'Performances', 'icon' => 'ri-star-smile-line', 'groups' => [
                    ['label' => 'Performances', 'links' => [
                        ['label' => 'All    Performances', 'route' => 'admin/school-events', 'icon' => 'ri-calendar-event-line', 'desc' => 'Recitals, shows & more'],
                        ['label' => 'Performance Calendar', 'route' => 'admin/school-events/calendar', 'icon' => 'ri-calendar-2-line', 'desc' => 'Performance on a calendar'],
                    ]],
                    ['label' => 'Recognition', 'links' => [
                        ['label' => 'Certificates', 'route' => 'admin/certificates', 'icon' => 'ri-award-line', 'desc' => 'Issue & print student certificates'],
                    ]],
                ]],
                ['key' => 'reports', 'label' => 'Reports', 'icon' => 'ri-bar-chart-box-line', 'route' => 'admin/analytics', 'groups' => [
                    ['label' => 'Reports & Analytics', 'links' => [
                        ['label' => 'School Consolidated Report', 'route' => 'admin/reports/consolidated', 'icon' => 'ri-table-line', 'desc' => 'Students, parents, fees, payments & attendance in one table'],
                        ['label' => 'Advanced Reports', 'route' => 'admin/reports-advanced', 'icon' => 'ri-filter-3-line', 'desc' => 'Filterable reports + Excel/CSV/PDF'],
                        ['label' => 'Bulk Reports', 'route' => 'admin/bulk-reports', 'icon' => 'ri-file-copy-2-line', 'desc' => 'Report cards, attendance, performance & more — for many at once'],
                        ['label' => 'Student Reports', 'route' => 'admin/analytics?tab=students', 'icon' => 'ri-user-heart-line', 'desc' => 'Enrolment & student insights'],
                        ['label' => 'Academic Reports', 'route' => 'admin/analytics?tab=academic', 'icon' => 'ri-graduation-cap-line', 'desc' => 'Semester, class & teacher'],
                        ['label' => 'Financial Reports', 'route' => 'admin/analytics?tab=financial', 'icon' => 'ri-money-dollar-circle-line', 'desc' => 'Revenue & collections'],
                        // School-only: this tab reports on partner studios, which
                        // an affiliate does not have.
                        ['label' => 'Affiliate Reports', 'route' => 'admin/analytics?tab=affiliates', 'icon' => 'ri-community-line', 'desc' => 'Partner performance', 'roles' => ['school_admin', 'staff']],
                        ['label' => 'YoY Comparison', 'route' => 'admin/analytics?tab=comparison', 'icon' => 'ri-line-chart-line', 'desc' => 'Year-over-year trends'],
                    ]],
                ]],
                ['key' => 'comms', 'label' => 'Comms', 'icon' => 'ri-chat-3-line', 'groups' => [
                    ['label' => 'Messaging', 'links' => [
                        ['label' => 'Messages',       'route' => 'admin/messages',            'icon' => 'ri-message-3-line',    'desc' => 'Chat with students, parents & staff'],
                        ['label' => 'Notifications',          'route' => 'admin/inbox',               'icon' => 'ri-inbox-line',        'desc' => 'System notifications'],
                        ['label' => 'Announcements',  'route' => 'admin/announcements',       'icon' => 'ri-megaphone-line',    'desc' => 'Announcements to members'],
                        ['label' => 'Email Templates','route' => 'admin/email-templates',     'icon' => 'ri-mail-settings-line','desc' => 'Reusable email content'],
                    ]],
                    ['label' => 'Settings', 'links' => [
                        ['label' => 'Communication Settings', 'route' => 'admin/communication-settings', 'icon' => 'ri-settings-3-line', 'desc' => 'Permissions & time windows'],
                    ]],
                ]],
                ['key' => 'admin', 'label' => 'Admin', 'icon' => 'ri-settings-4-line', 'groups' => [
                    ['label' => 'Workspace', 'links' => [
                        ['label' => 'School Settings', 'route' => 'admin/school-settings', 'icon' => 'ri-building-line', 'desc' => 'Logo, name & branding'],
                        ['label' => 'Plan & Subscription', 'route' => 'admin/plan-usage', 'icon' => 'ri-vip-crown-line', 'desc' => 'Your plan & usage'],
                        ['label' => 'Payment Gateways', 'route' => 'admin/payment-gateways', 'icon' => 'ri-bank-card-line', 'desc' => 'Collect fees to your account'],
                       // ['label' => 'Import Wizard', 'route' => 'admin/import', 'icon' => 'ri-upload-2-line', 'desc' => 'Bulk-import from CSV or Excel'],
                        ['label' => 'Scheduled Operations', 'route' => 'admin/scheduled-ops', 'icon' => 'ri-time-line', 'desc' => 'Automated reminders & digests'],
                        ['label' => 'Archive Center', 'route' => 'admin/archive', 'icon' => 'ri-inbox-archive-line', 'desc' => 'Restore archived records'],
                        // School-only: Admin\AuditLogs gates on
                        // ['super_admin','school_admin','staff'].
                        ['label' => 'Audit Logs', 'route' => 'admin/audit-logs', 'icon' => 'ri-file-list-3-line', 'desc' => 'Activity history', 'roles' => ['school_admin', 'staff']],
                    ]],
                ]],
            ];

            // V3.8.000 — Rental affiliates keep their dedicated menu. The
            // shared school/affiliate structure above does not fit the
            // studio-rental model, so it is replaced wholesale here. Unchanged.
            if ($role === "affiliate_admin" && $isRental) {
                $sections = [
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => 'rental-affiliate/dashboard'],
                    // 'aliases' keeps this item highlighted on the pages it links to
                    // but that live outside its own path (agreement detail / PDF).
                    ['key' => 'agreement', 'label' => 'My Agreements', 'icon' => 'ri-file-paper-2-line', 'route' => 'rental-affiliate/agreements', 'aliases' => ['admin/rental-agreements']],
                    ['key' => 'scheduling', 'label' => 'Scheduling', 'icon' => 'ri-calendar-2-line', 'groups' => [
                        ['label' => 'Studio', 'links' => [
                            ['label' => 'Rental Schedules', 'route' => 'admin/rental-schedules', 'icon' => 'ri-time-line', 'desc' => 'Your booked sessions'],
                            ['label' => 'Studio Availability', 'route' => 'admin/rental-schedules/availability', 'icon' => 'ri-door-open-line', 'desc' => 'Open studio slots'],
                            ['label' => 'Calendar', 'route' => 'admin/calendar', 'icon' => 'ri-calendar-todo-line', 'desc' => 'Your studio calendar'],
                            ['label' => 'Schedule Changes', 'route' => 'admin/schedule-changes', 'icon' => 'ri-calendar-event-line', 'desc' => 'Reschedule requests'],
                            ['label' => 'Additional Hours', 'route' => 'admin/additional-hours', 'icon' => 'ri-timer-flash-line', 'desc' => 'Request extra hours'],
                        ]],
                    ]],
                    // (The 'Resources' section — Resource Rentals — was removed on 2026-09-21: rental affiliates
                    // never rent products/resources from the school; see Routes.php.)
                    ['key' => 'billing', 'label' => 'Billing', 'icon' => 'ri-bill-line', 'groups' => [
                        ['label' => 'Rental Invoices', 'links' => [
                            ['label' => 'Invoices & Payments', 'route' => 'admin/rental-billing/portal', 'icon' => 'ri-secure-payment-line', 'desc' => 'View & pay rental invoices'],
                            ['label' => 'Billing History', 'route' => 'admin/rental-billing/portal?tab=history', 'icon' => 'ri-file-list-3-line', 'desc' => 'Your invoice history'],
                        ]],
                    ]],
                    ['key' => 'account', 'label' => 'Account', 'icon' => 'ri-settings-3-line', 'groups' => [
                        ['label' => 'Settings', 'links' => [
                            ['label' => 'Notifications', 'route' => 'notify', 'icon' => 'ri-notification-3-line', 'desc' => 'Your alerts'],
                            ['label' => 'Profile & Settings', 'route' => 'admin/school-settings', 'icon' => 'ri-building-2-line', 'desc' => 'Your details & payment info'],
                            ['label' => 'My Profile', 'route' => 'admin/profile', 'icon' => 'ri-user-line', 'desc' => 'Account & password'],
                        ]],
                    ]],
                ];
            }
        } elseif ($role === 'student') {
            $sections = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => 'student/dashboard'],
                ['key' => 'classes', 'label' => 'My Classes', 'icon' => 'ri-book-open-line', 'route' => 'student/classes'],
                ['key' => 'attendance', 'label' => 'Attendance', 'icon' => 'ri-calendar-check-line', 'route' => 'student/attendance'],
                ['key' => 'qr', 'label' => 'My QR Code', 'icon' => 'ri-qr-code-line', 'route' => 'student/qr'],
                ['key' => 'reportcard', 'label' => 'Report Card', 'icon' => 'ri-medal-line', 'route' => 'student/report-card'],
                ['key' => 'fees', 'label' => 'Fees & Payments', 'icon' => 'ri-bill-line', 'route' => 'student/fees'],
                ['key' => 'store',    'label' => 'Store',    'icon' => 'ri-store-2-line',   'route' => 'student/store'],
                ['key' => 'messages', 'label' => 'Messages', 'icon' => 'ri-message-3-line', 'route' => 'student/messages'],
                ['key' => 'profile',  'label' => 'My Profile','icon' => 'ri-user-line',     'route' => 'student/profile'],
            ];
        } elseif (in_array($role, ['teacher', 'asst_teacher'], true)) {
            $sections = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => 'teacher/dashboard'],
                ['key' => 'classes', 'label' => 'My Classes', 'icon' => 'ri-book-open-line', 'route' => 'teacher/classes'],
                ['key' => 'attendance', 'label' => 'Attendance Entry', 'icon' => 'ri-calendar-check-line', 'route' => 'teacher/attendance'],
                ['key' => 'messages',  'label' => 'Messages',        'icon' => 'ri-message-3-line',        'route' => 'teacher/messages'],
                ['key' => 'profile',   'label' => 'My Profile',      'icon' => 'ri-user-line',             'route' => 'teacher/profile'],
            ];
        } elseif ($role === 'admin' || in_array($role, ['Super Admin', 'Admin', 'Manager', 'Team Lead'], true)) {
            // Legacy HR admin — permission-gated, grouped into the two-panel model.
            $sections = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => 'admin/dashboard', 'perm' => 'dashboard_view'],
                ['key' => 'people', 'label' => 'People', 'icon' => 'ri-group-line', 'groups' => [
                    ['label' => 'Workforce', 'links' => [
                        ['label' => 'Employees', 'route' => 'admin/employees', 'icon' => 'ri-group-line', 'desc' => 'Staff directory', 'perm' => 'employees_view'],
                    ]],
                ]],
                ['key' => 'work', 'label' => 'Work', 'icon' => 'ri-briefcase-line', 'groups' => [
                    ['label' => 'Delivery', 'links' => [
                        ['label' => 'Projects', 'route' => 'admin/projects', 'icon' => 'ri-briefcase-line', 'desc' => 'Active projects', 'perm' => 'projects_view'],
                        ['label' => 'Tasks', 'route' => 'admin/tasks', 'icon' => 'ri-task-line', 'desc' => 'Task list', 'perm' => 'tasks_view'],
                        ['label' => 'Work Pool', 'route' => 'admin/work-pool', 'icon' => 'ri-stack-line', 'desc' => 'Unassigned work', 'perm' => 'tasks_view'],
                        ['label' => 'Kanban', 'route' => 'admin/kanban', 'icon' => 'ri-layout-column-line', 'desc' => 'Board view', 'perm' => 'kanban_view'],
                        ['label' => 'Client Links', 'route' => 'admin/client-links', 'icon' => 'ri-links-line', 'desc' => 'Shared client links', 'perm' => 'tasks_view'],
                    ]],
                ]],
                ['key' => 'reports', 'label' => 'Reports', 'icon' => 'ri-file-chart-line', 'route' => 'admin/reports', 'perm' => 'reports_view'],
                ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'ri-calendar-event-line', 'groups' => [
                    ['label' => 'Schedule', 'links' => [
                        ['label' => 'Holidays', 'route' => 'admin/holidays', 'icon' => 'ri-calendar-event-line', 'desc' => 'Company holidays', 'perm' => 'holidays_view'],
                        ['label' => 'Events', 'route' => 'admin/events', 'icon' => 'ri-star-smile-line', 'desc' => 'Company events'],
                    ]],
                ]],
            ];
        } elseif ($role === 'employee') {
            $sections = [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ri-dashboard-3-line', 'route' => 'employee/dashboard'],
                ['key' => 'reports', 'label' => 'Daily Reports', 'icon' => 'ri-file-chart-line', 'route' => 'employee/reports'],
                ['key' => 'tasks', 'label' => 'My Tasks', 'icon' => 'ri-task-line', 'route' => 'employee/tasks'],
                ['key' => 'attendance', 'label' => 'My Attendance', 'icon' => 'ri-time-line', 'route' => 'employee/attendance'],
                ['key' => 'kanban', 'label' => 'Kanban Board', 'icon' => 'ri-layout-column-line', 'route' => 'employee/kanban'],
                ['key' => 'events', 'label' => 'Active Events', 'icon' => 'ri-star-smile-line', 'route' => 'employee/events'],
            ];
        }

        // Prune permission-gated entries the current user cannot see.
        // V3.8.000 — role visibility for the shared school/affiliate menu.
        // A node with no 'roles' key is visible to everyone who reached this
        // branch; otherwise the current role must appear in the allow-list.
        // Applied at section, group and link level so one master definition can
        // serve School Admin, staff and Affiliates.
        $roleOk = static function (array $node) use ($role): bool {
            if (empty($node['roles'])) {
                return true;
            }
            return in_array($role, (array) $node['roles'], true);
        };

        $pruned = [];
        foreach ($sections as $sec) {
            if (! saas_nav_can($sec['perm'] ?? null) || ! $roleOk($sec)) {
                continue;
            }
            if (! empty($sec['groups'])) {
                $groups = [];
                foreach ($sec['groups'] as $grp) {
                    if (! $roleOk($grp)) {
                        continue;
                    }
                    $links = array_values(array_filter(
                        $grp['links'] ?? [],
                        static fn ($lnk) => saas_nav_can($lnk['perm'] ?? null) && $roleOk($lnk)
                    ));
                    if ($links) {
                        $grp['links'] = $links;
                        $groups[]     = $grp;
                    }
                }
                // A grouped section with no visible links is dropped entirely.
                if (! $groups) {
                    continue;
                }
                $sec['groups'] = $groups;
            }
            $pruned[] = $sec;
        }

        return $cache = $pruned;
    }
}

if (! function_exists('saas_nav_is_active')) {
    /**
     * Exact-match active check for individual nav links.
     *
     * Rules:
     *  - Path must match exactly (no prefix/child-route matching).
     *  - If the route carries query params, every one must be present in the
     *    current request (e.g. admin/schools?status=active).
     *  - If the route has NO query params, the current URL must also have no
     *    query params — so "All Schools" (admin/schools) is not active while
     *    on admin/schools?status=active.
     */
    function saas_nav_is_active(string $route): bool
    {
        static $cur = null, $curQuery = null;
        if ($cur === null) {
            $cur      = trim(uri_string(), '/');
            $curQuery = service('request')->getGet() ?? [];
        }

        $path = trim((string) (parse_url($route, PHP_URL_PATH) ?: $route), '/');

        // Must be an exact path match — child pages (create, view/1, edit/1) don't
        // activate the parent list link.
        if ($path === '' || $cur !== $path) {
            return false;
        }

        $qs = parse_url($route, PHP_URL_QUERY);
        if ($qs) {
            // Route has query params — every one must match the current request.
            parse_str($qs, $want);
            foreach ($want as $k => $v) {
                if ((string) ($curQuery[$k] ?? '') !== (string) $v) {
                    return false;
                }
            }
        } elseif (!empty($curQuery)) {
            // V5.9.621 — a plain link (no query) stays active when the list is
            // filtered (e.g. admin/classes?status=all), UNLESS another nav link
            // for the same page carries a query that matches the current request
            // (e.g. admin/schools?status=active) — then that more specific link
            // is the active one, so two links never light up together.
            static $siblings = null;
            if ($siblings === null) {
                $siblings = [];
                $walk = function ($node) use (&$walk, &$siblings) {
                    if (!is_array($node)) return;
                    if (isset($node['route']) && is_string($node['route']) && strpos($node['route'], '?') !== false) {
                        $siblings[] = $node['route'];
                    }
                    foreach ($node as $child) $walk($child);
                };
                try { $walk(saas_nav_sections()); } catch (\Throwable $e) { /* nav must never break a page */ }
            }
            foreach ($siblings as $sib) {
                if (trim((string) parse_url($sib, PHP_URL_PATH), '/') !== $path) continue;
                parse_str((string) parse_url($sib, PHP_URL_QUERY), $want);
                $all = true;
                foreach ($want as $k => $v) {
                    if ((string) ($curQuery[$k] ?? '') !== (string) $v) { $all = false; break; }
                }
                if ($all) return false;
            }
        }

        return true;
    }
}

if (! function_exists('saas_nav_path_under')) {
    /**
     * Prefix check used by section detection only: true when the current URI is
     * the route path itself OR a sub-page of it (e.g. admin/schools/create is
     * under admin/schools). This keeps the section highlighted on detail/create
     * pages without lighting up individual list links.
     */
    function saas_nav_path_under(string $route): bool
    {
        static $cur = null;
        if ($cur === null) {
            $cur = trim(uri_string(), '/');
        }
        $path = trim((string) (parse_url($route, PHP_URL_PATH) ?: $route), '/');
        return $path !== '' && ($cur === $path || str_starts_with($cur . '/', $path . '/'));
    }
}

if (! function_exists('saas_nav_section_active')) {
    /**
     * True if any link/route inside the section owns the current page.
     * Uses prefix matching (saas_nav_path_under) so the section stays active
     * on sub-pages like /create, /view/1, /edit/1.
     */
    function saas_nav_section_active(array $section): bool
    {
        if (! empty($section['route']) && saas_nav_path_under($section['route'])) {
            return true;
        }
        // Optional extra path prefixes this section also owns (see 'aliases').
        foreach ($section['aliases'] ?? [] as $alias) {
            if (saas_nav_path_under($alias)) {
                return true;
            }
        }
        foreach ($section['groups'] ?? [] as $grp) {
            foreach ($grp['links'] ?? [] as $lnk) {
                if (saas_nav_path_under($lnk['route'])) {
                    return true;
                }
            }
        }
        return false;
    }
}

if (! function_exists('saas_nav_active_key')) {
    /**
     * Which section should be shown in the context panel on load — ONLY a section
     * that genuinely owns the current page. If nothing matches (e.g. the Calendar
     * workspace opened from the top bar, profile, etc.) return '' so no rail item is
     * highlighted and the context panel collapses (content widens via .saas-panel-empty),
     * instead of wrongly defaulting to the first menu ("People").
     */
    function saas_nav_active_key(): string
    {
        foreach (saas_nav_sections() as $sec) {
            if (saas_nav_section_active($sec)) {
                return $sec['key'];
            }
        }
        return '';
    }
}

if (! function_exists('saas_quick_create')) {
    /**
     * Role-appropriate "Quick Create" actions for the topbar (+ button).
     * Every route here is a verified GET create endpoint.
     *
     * @return array<int,array{label:string,route:string,icon:string}>
     */
    function saas_quick_create(): array
    {
        $role = session()->get('user_role');

        if ($role === 'super_admin') {
            // E012.2: no "Affiliate" entry — affiliates are owned by the School
            // (Admin\Affiliates admits school_admin/staff only), so
            // admin/affiliates/create 404'd for super admin. The platform-level
            // view is admin/super-affiliates, which is read-only by design.
            return [
                ['label' => 'School', 'route' => 'admin/schools/create', 'icon' => 'ri-government-line'],
                ['label' => 'Membership Plan', 'route' => 'admin/plans/create', 'icon' => 'ri-price-tag-3-line'],
            ];
        }
        // A Rental Affiliate (affiliate_admin + is_rental) has none of the school's Student/Teacher/Class/Event/
        // Invoice authority — those routes 404 for it anyway (V-STUDIOUX-001), but offering them in the topbar is
        // still the wrong menu for this role. Its own "create-style" actions: request additional hours, request a
        // schedule change, jump to Studio Availability, or pay an invoice — every route already used elsewhere in
        // its portal, none of them new.
        if ($role === 'affiliate_admin' && (int) session()->get('is_rental') === 1) {
            return [
                ['label' => 'Additional Hours', 'text' => 'Request Additional Hours', 'route' => 'admin/additional-hours/create', 'icon' => 'ri-timer-flash-line'],
                ['label' => 'Schedule Change',   'text' => 'Request Schedule Change',  'route' => 'admin/schedule-changes',        'icon' => 'ri-calendar-event-line'],
                ['label' => 'Availability',      'text' => 'View Availability',        'route' => 'admin/rental-schedules/availability', 'icon' => 'ri-calendar-check-line'],
                ['label' => 'Invoice',           'text' => 'Pay Invoice',              'route' => 'admin/rental-billing/portal',   'icon' => 'ri-secure-payment-line'],
            ];
        }
        if ($role === 'school_admin' || $role === 'staff' || $role === 'affiliate_admin') {
            return [
                ['label' => 'Student', 'route' => 'admin/students/create', 'icon' => 'ri-user-add-line'],
                ['label' => 'Teacher', 'route' => 'admin/teachers/create', 'icon' => 'ri-user-star-line'],
                ['label' => 'Class', 'route' => 'admin/classes/create', 'icon' => 'ri-presentation-line'],
                ['label' => 'Event', 'route' => 'admin/school-events/create', 'icon' => 'ri-star-smile-line'],
                ['label' => 'Invoice', 'route' => 'admin/invoices/create', 'icon' => 'ri-bill-line'],
            ];
        }
        if ($role === 'admin' || in_array($role, ['Super Admin', 'Admin', 'Manager', 'Team Lead'], true)) {
            $items = [];
            if (saas_nav_can('tasks_create') || saas_nav_can('tasks_view')) {
                $items[] = ['label' => 'Task', 'route' => 'admin/tasks/create', 'icon' => 'ri-task-line'];
            }
            $items[] = ['label' => 'Event', 'route' => 'admin/events/create', 'icon' => 'ri-star-smile-line'];
            return $items;
        }

        return [];
    }
}
