<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Auth::adminLogin');

// ── NATOPERA Auth Routes ──────────────────────────────────────────────
// Admin / School / Affiliate login
$routes->get('admin/login',   'Auth::adminLogin');
$routes->post('admin/login',  'Auth::adminLoginProcess');
$routes->addRedirect('admin', 'admin/login');

// Force password change (must_change_password flag)
$routes->get('admin/change-password',       'Admin\ChangePassword::index');
$routes->post('admin/change-password/save', 'Admin\ChangePassword::save');

// Student portal login
$routes->get('student/login',  'Auth::studentLogin');
$routes->post('student/login', 'Auth::studentLoginProcess');

// Student self-registration via token link
$routes->get('register/(:segment)',  'Auth::studentRegister/$1');
$routes->post('register',            'Auth::studentRegisterProcess');

// V1.2.0 — Permanent public registration URL, one per active school.
// Resolved by slug (no token, no expiry, no usage limit) and rendered by the
// SAME view + registration logic as a generated link. Declared before the
// authenticated `school` group so the 3-segment pattern is matched first; it
// cannot shadow school/login or school/dashboard (both 2-segment).
$routes->get('school/(:segment)/register',  'Auth::schoolRegister/$1');
$routes->post('school/(:segment)/register', 'Auth::schoolRegisterProcess/$1');
// V4.7.001 — public Terms/Waiver for prospective students (linked from the
// registration form, which anonymous visitors must be able to read before agreeing).
$routes->get('school/(:segment)/terms-conditions', 'Auth::schoolTerms/$1');
$routes->get('school/(:segment)/waiver-form',      'Auth::schoolWaiver/$1');

// V1.1-007 — Public school-admin account activation (invitation link).
// Separate from the existing /forgot-password + /reset-password flow.
$routes->get('activate/(:segment)', 'Activation::show/$1');
$routes->post('activate',           'Activation::submit');

// V1.1 — Public school registration REQUEST (no tenant/school is created here).
// Gated by Config\Registration::$publicEnabled; POST is wrapped by botprotection.
$routes->get('register-school',           'SchoolRegistration::index');
$routes->get('register-school/submitted', 'SchoolRegistration::submitted');
$routes->post('register-school',          'SchoolRegistration::submit', ['filter' => 'botprotection']);
// Email OTP for that form (JSON). CSRF applies globally; rate limits, cooldown and attempt caps live in
// RegistrationOtpService. Same master switch as the page.
$routes->post('register-school/otp/send',   'SchoolRegistration::sendOtp');
$routes->post('register-school/otp/verify', 'SchoolRegistration::verifyOtp');

// Teacher portal login
$routes->get('teacher/login',  'Auth::teacherLogin');
$routes->post('teacher/login', 'Auth::teacherLoginProcess');

// Branded admin-side portals (school / affiliate / rental affiliate)
$routes->get('school/login',            'Auth::portalLogin/school');
$routes->post('school/login',           'Auth::portalLoginProcess/school');
$routes->get('affiliate/login',         'Auth::portalLogin/affiliate');
$routes->post('affiliate/login',        'Auth::portalLoginProcess/affiliate');
$routes->get('rental-affiliate/login',  'Auth::portalLogin/rental-affiliate');
$routes->post('rental-affiliate/login', 'Auth::portalLoginProcess/rental-affiliate');

// Per-role landing dashboards (role-isolated). Inner pages remain under /admin/*.
$routes->group('school',           ['filter' => 'schoolAuth'],    function($routes) { $routes->get('dashboard', 'Admin\Dashboard::index', ['filter' => 'setupGate']); });
$routes->group('affiliate',        ['filter' => 'affiliateAuth'], function($routes) {
    $routes->get('dashboard',             'Admin\Dashboard::index');
    // V6.6.000 — Affiliate Terms & Conditions: view + accept. AffiliateAuth
    // exempts these three paths from its terms gate (see CONSENT_EXEMPT there).
    $routes->get('terms',                 'Affiliate\Terms::index');
    $routes->post('terms/accept',         'Affiliate\Terms::accept');
    $routes->get('terms/version/(:num)',  'Affiliate\Terms::version/$1');
});
$routes->group('rental-affiliate', ['filter' => 'rentalAuth'],    function($routes) {
    $routes->get('dashboard',                'Admin\Dashboard::index');
    // My Agreements — the affiliate's own agreements (read-only list; each row
    // links to the existing ownership-checked admin/rental-agreements/view/{id}).
    $routes->get('agreements',               'RentalAffiliate\Agreements::index');
    // Resource Rentals (V7.0.000 Phase 1) were REMOVED from the Rental Affiliate role on 2026-09-21: rental
    // affiliates rent studio time under their agreement, never products/resources from the school. The
    // school-side and student product-rental functionality is untouched; only this portal exposure is gone
    // (RentalAffiliate\Rentals now 404s on construction as well, and auto-routing is off).
});

// Forgot / Reset password
$routes->get('forgot-password',           'Auth::forgotPassword');
$routes->post('forgot-password',          'Auth::forgotPasswordProcess');
$routes->get('reset-password/(:segment)', 'Auth::resetPassword/$1');
$routes->post('reset-password',           'Auth::resetPasswordProcess');

// Student Forgot / Reset password (V2.0.030) — by Student Login ID, not email
$routes->get('student/forgot-password',           'Auth::studentForgotPassword');
$routes->post('student/forgot-password',          'Auth::studentForgotPasswordProcess');
$routes->get('student/reset-password/(:segment)', 'Auth::studentResetPassword/$1');
$routes->post('student/reset-password',           'Auth::studentResetPasswordProcess');

$routes->get('logout', 'Auth::logout');
$routes->get('login',  'Auth::adminLogin');

// 👪 Parent Portal auth (public)
$routes->get('parent/login',         'Auth::parentLogin');
$routes->post('parent/login',        'Auth::parentLoginProcess');
$routes->get('parent/claim',         'Auth::parentClaim');
$routes->post('parent/claim',        'Auth::parentClaimProcess');
$routes->get('parent/school-picker', 'Auth::parentSchoolPicker');
$routes->post('parent/school-picker','Auth::parentSchoolSelect');

// 🔔 Unified notification center + bell feed (any logged-in principal: student or staff)
$routes->get('notify',                 'NotificationCenter::index');
$routes->get('notify/feed',            'NotificationCenter::feed');
$routes->get('notify/open/(:num)',     'NotificationCenter::open/$1');
$routes->get('notify/read/(:num)',     'NotificationCenter::read/$1');
$routes->post('notify/read/(:num)',    'NotificationCenter::read/$1');
$routes->match(['GET', 'POST'], 'notify/read-all',  'NotificationCenter::readAll');
$routes->match(['GET', 'POST'], 'notify/clear-read','NotificationCenter::clearRead');
// V1.2.000 — Smart Celebrations & Real-Time Action Alerts: pending queue + acknowledgement.
// Any signed-in principal (staff/teacher/admin, student, parent); rows are scoped per principal in-controller.
$routes->get('celebrate/pending',  'Celebrations::pending');
$routes->post('celebrate/ack',     'Celebrations::ack');


// 🎓 Student Module Routes
$routes->group('student', ['filter' => 'studentAuth'], function($routes) {
    // V4.7.000 — Terms & Waiver consent. StudentAuth exempts these three paths
    // from the consent gate so the redirect cannot loop onto its own target.
    $routes->get('consent',                    'Student\Consent::index');
    $routes->post('consent/accept',            'Student\Consent::accept');
    $routes->get('terms-conditions/(:num)',    'Student\Consent::terms/$1');
    $routes->get('waiver-form/(:num)',         'Student\Consent::waiver/$1');

    $routes->get('dashboard',      'Student\Dashboard::index');
    $routes->get('profile',        'Student\Profile::index');
    $routes->post('profile/update','Student\Profile::update');
    $routes->get('attendance',     'Student\Attendance::index');
    $routes->get('qr',                     'Student\Qr::index');
    $routes->get('report-card',            'Student\Performance::card');
    $routes->get('classes',                'Student\Classes::index');
    $routes->get('classes/view/(:num)',    'Student\Classes::view/$1');
    $routes->get('classes/material/(:num)', 'Student\Classes::material/$1');
    $routes->get('calendar',       'Student\Calendar::index');
    $routes->get('fees',           'Student\Fees::index');
    $routes->get('pay/(:num)',     'Student\Payments::pay/$1');
    $routes->post('pay/submit',    'Student\Payments::submit');
    $routes->get('payments/paypal-return', 'Student\Payments::paypalReturn');
    $routes->get('payments/paypal-cancel', 'Student\Payments::paypalCancel');
    $routes->get('payments/proof/(:num)', 'Student\Payments::proof/$1');   // own payment proof, authorised download
    // Product store
    $routes->get('store',                  'Student\Store::index');
    $routes->post('store/buy/(:num)',      'Student\Store::buy/$1');
    $routes->post('store/request/(:num)',  'Student\Store::requestRental/$1');
    // V5.1.000 — student removes their own still-unpaid product order.
    $routes->post('store/cancel/(:num)',   'Student\Store::cancelPending/$1');
    // V5.2.000 — student asks to return a rental they hold.
    $routes->post('store/return/(:num)',   'Student\Store::requestReturn/$1');
    $routes->get('store/file/(:num)',      'Student\Store::file/$1');

    // Communication Center — Step 39
    $routes->get('messages',                  'Student\Communication::index');
    $routes->get('messages/view/(:num)',      'Student\Communication::view/$1');
    $routes->get('messages/poll/(:num)',      'Student\Communication::poll/$1');
    $routes->post('messages/start',           'Student\Communication::start');
    $routes->post('messages/send/(:num)',     'Student\Communication::send/$1');
    $routes->post('messages/edit/(:num)',     'Student\Communication::edit/$1');
    $routes->post('messages/delete/(:num)',   'Student\Communication::delete/$1');
    $routes->post('messages/star/(:num)',     'Student\Communication::star/$1');
    $routes->post('messages/read/(:num)',     'Student\Communication::markRead/$1');
    $routes->post('messages/archive/(:num)', 'Student\Communication::archive/$1');
    $routes->get('messages/people',              'Student\Communication::people');
    $routes->get('messages/unread-count',        'Student\Communication::unreadCount');
    $routes->get('messages/load-more/(:num)',    'Student\Communication::loadMore/$1');
    $routes->get('command-search',               'Student\CommandSearch::search');
});

// 👪 Parent Portal Routes
$routes->group('parent', ['filter' => 'parentAuth'], function($routes) {
    $routes->get('dashboard',          'Parents\Dashboard::index');
    $routes->get('switch/(:num)',      'Parents\Dashboard::switchChild/$1');
    $routes->get('child',              'Parents\Child::view');
    $routes->get('child/report-card',  'Parents\Child::reportCard');
    $routes->get('child/(:num)',       'Parents\Child::view/$1');
    $routes->get('fees',               'Parents\Fees::index');
    $routes->get('products',           'Parents\Products::index');
    $routes->get('profile',            'Parents\Profile::index');
    $routes->post('profile/update',    'Parents\Profile::update');
    $routes->post('profile/password',  'Parents\Profile::changePassword');
    $routes->get('notifications',      'Parents\Notifications::index');
    $routes->get('notifications/read/(:num)', 'Parents\Notifications::read/$1');
    $routes->get('notifications/read-all',    'Parents\Notifications::readAll');
    // payments (full / partial / manual / online) — authorized parent → child
    $routes->get('pay/(:num)',         'Parents\Payments::pay/$1');
    $routes->post('pay/submit',        'Parents\Payments::submit');
    $routes->get('payments/paypal-return', 'Parents\Payments::paypalReturn');
    $routes->get('payments/paypal-cancel', 'Parents\Payments::paypalCancel');
    $routes->get('payments/proof/(:num)', 'Parents\Payments::proof/$1');   // a child's payment proof, authorised download

    // Communication Center — Step 39
    $routes->get('messages',                  'Parents\Communication::index');
    $routes->get('messages/view/(:num)',      'Parents\Communication::view/$1');
    $routes->get('messages/poll/(:num)',      'Parents\Communication::poll/$1');
    $routes->post('messages/start',           'Parents\Communication::start');
    $routes->post('messages/send/(:num)',     'Parents\Communication::send/$1');
    $routes->post('messages/edit/(:num)',     'Parents\Communication::edit/$1');
    $routes->post('messages/delete/(:num)',   'Parents\Communication::delete/$1');
    $routes->post('messages/star/(:num)',     'Parents\Communication::star/$1');
    $routes->post('messages/read/(:num)',     'Parents\Communication::markRead/$1');
    $routes->post('messages/archive/(:num)', 'Parents\Communication::archive/$1');
    $routes->get('messages/people',              'Parents\Communication::people');
    $routes->get('messages/unread-count',        'Parents\Communication::unreadCount');
    $routes->get('messages/load-more/(:num)',    'Parents\Communication::loadMore/$1');
    $routes->get('command-search',               'Parents\CommandSearch::search');
});

// 👩‍🏫 Teacher Portal
$routes->group('teacher', ['filter' => 'teacherAuth'], function($routes) {
    $routes->get('dashboard',       'Teacher\Dashboard::index');
    $routes->get('classes',         'Teacher\Dashboard::classes');
    $routes->get('students',        'Teacher\Dashboard::students');
    $routes->get('students/(:num)', 'Teacher\Dashboard::studentNotes/$1');
    $routes->post('notes/add',            'Teacher\Dashboard::addNote');
    $routes->post('review/add',           'Teacher\Dashboard::saveReview');
    $routes->post('goals/add',            'Teacher\Dashboard::addGoal');
    $routes->post('goals/update/(:num)',  'Teacher\Dashboard::updateGoal/$1');
    $routes->post('achievements/add',     'Teacher\Dashboard::addAchievement');
    $routes->get('calendar',        'Teacher\Calendar::index');
    $routes->get('profile',         'Teacher\Dashboard::profile');
    $routes->post('profile/update', 'Teacher\Dashboard::updateProfile');

    // Attendance — Step 19
    $routes->get('attendance',              'Teacher\Attendance::index');
    $routes->get('attendance/mark/(:num)',   'Teacher\Attendance::mark/$1');
    $routes->post('attendance/save',         'Teacher\Attendance::save');

    // Communication Center — Step 39
    $routes->get('messages',                  'Teacher\Communication::index');
    $routes->get('messages/view/(:num)',      'Teacher\Communication::view/$1');
    $routes->get('messages/poll/(:num)',      'Teacher\Communication::poll/$1');
    $routes->post('messages/start',           'Teacher\Communication::start');
    $routes->post('messages/send/(:num)',     'Teacher\Communication::send/$1');
    $routes->post('messages/edit/(:num)',     'Teacher\Communication::edit/$1');
    $routes->post('messages/delete/(:num)',   'Teacher\Communication::delete/$1');
    $routes->post('messages/star/(:num)',     'Teacher\Communication::star/$1');
    $routes->post('messages/read/(:num)',     'Teacher\Communication::markRead/$1');
    $routes->post('messages/archive/(:num)', 'Teacher\Communication::archive/$1');
    $routes->get('messages/people',              'Teacher\Communication::people');
    $routes->get('messages/unread-count',        'Teacher\Communication::unreadCount');
    $routes->get('messages/load-more/(:num)',    'Teacher\Communication::loadMore/$1');
    $routes->get('command-search',               'Teacher\CommandSearch::search');
});

// 👑 Admin Module Routes
$routes->group('admin', ['filter' => 'adminAuth'], function($routes) {
    $routes->get('dashboard', 'Admin\Dashboard::index');
    $routes->get('dashboard/data', 'Admin\Dashboard::data'); // V2.1.001 — semester-filtered AJAX refresh
    $routes->get('insights/(:segment)', 'Admin\Insights::show/$1'); // V5.9.503 — Smart Insight logic pages

    // ── Membership Plans ──
    $routes->get('plans',                  'Admin\Plans::index');
    $routes->get('plans/create',           'Admin\Plans::create');
    $routes->post('plans/store',           'Admin\Plans::store');
    $routes->get('plans/edit/(:num)',      'Admin\Plans::edit/$1');
    $routes->post('plans/update/(:num)',   'Admin\Plans::update/$1');
    $routes->post('plans/toggle/(:num)',   'Admin\Plans::toggleStatus/$1');
    $routes->post('plans/delete/(:num)',   'Admin\Plans::delete/$1');

    // ── Schools ──
    $routes->get('schools',                    'Admin\Schools::index');
    $routes->get('schools/create',             'Admin\Schools::create');
    $routes->post('schools/store',             'Admin\Schools::store');
    $routes->get('schools/view/(:num)',        'Admin\Schools::view/$1');
    $routes->get('schools/edit/(:num)',        'Admin\Schools::edit/$1');
    $routes->post('schools/update/(:num)',     'Admin\Schools::update/$1');
    $routes->post('schools/suspend/(:num)',       'Admin\Schools::suspend/$1');
    $routes->post('schools/archive/(:num)',       'Admin\Schools::archive/$1');
    $routes->get('schools/login-history/(:num)', 'Admin\Schools::loginHistory/$1');
    $routes->post('schools/assign-plan/(:num)',  'Admin\Schools::assignPlan/$1');

    // ── V1.1-005: School Registration Review Center (super_admin only;
    // the controller 404s every other role). Status changes only —
    // provisioning is a separate step. ──
    $routes->get('school-registrations',             'Admin\SchoolRegistrations::index');
    $routes->get('school-registrations/view/(:num)', 'Admin\SchoolRegistrations::view/$1');
    $routes->post('school-registrations/note/(:num)',   'Admin\SchoolRegistrations::note/$1');
    $routes->post('school-registrations/action/(:num)', 'Admin\SchoolRegistrations::action/$1');
    // V1.1-006: explicit provisioning step (approved → tenant). Separate from
    // approval so the super admin gets a final review point.
    $routes->post('school-registrations/provision/(:num)', 'Admin\SchoolRegistrations::provision/$1');
    // V1.1-007: resend the school-admin activation invitation (super_admin only).
    $routes->post('school-registrations/resend-invite/(:num)', 'Admin\SchoolRegistrations::resendInvite/$1');
    // Retry a failed / skipped registration email (super_admin only).
    $routes->post('school-registrations/email-retry/(:num)', 'Admin\SchoolRegistrations::emailRetry/$1');

    // ── V1.1-008: School Setup Dashboard (read-only progress; links into the
    // existing module pages). Tenant admin roles only — the controller 404s
    // everyone else. ──
    $routes->get('school-setup',           'Admin\SchoolSetup::index');
    $routes->post('school-setup/dismiss',  'Admin\SchoolSetup::dismiss');
    $routes->post('school-setup/restore',  'Admin\SchoolSetup::restore');

    // ── E012: Feature Flags ──
    $routes->get('feature-flags',                'Admin\FeatureFlags::index');
    $routes->post('feature-flags/toggle/(:num)', 'Admin\FeatureFlags::toggle/$1');
    $routes->post('feature-flags/bulk-set/(:num)','Admin\FeatureFlags::bulkSet/$1');

    // ── E012: Global Activity Timeline ──
    $routes->get('activity', 'Admin\ActivityTimeline::index');

    // ── E013 §3: Archive Center (never deletes; archive/restore + history) ──
    $routes->get('archive',                          'Admin\Archive::index');
    $routes->get('archive/history',                  'Admin\Archive::history');
    $routes->post('archive/archive/(:alpha)/(:num)', 'Admin\Archive::archive/$1/$2');
    $routes->post('archive/restore/(:alpha)/(:num)', 'Admin\Archive::restore/$1/$2');

    // ── E013.4 §1: Saved Views (named filter sets; the module still owns filtering) ──
    $routes->post('views/save',            'Admin\SavedViews::save');
    $routes->get('views/list/(:alpha)',    'Admin\SavedViews::forModule/$1');
    $routes->get('views/apply/(:num)',     'Admin\SavedViews::apply/$1');
    $routes->post('views/rename/(:num)',   'Admin\SavedViews::rename/$1');
    $routes->post('views/delete/(:num)',   'Admin\SavedViews::delete/$1');
    $routes->post('views/pin/(:num)',      'Admin\SavedViews::pin/$1');
    $routes->post('views/default/(:num)',  'Admin\SavedViews::setDefault/$1');

    // ── E013.4 §2: Batch Communication (resolves recipients → sendBroadcast) ──
    $routes->get('batch-comm/scopes',   'Admin\BatchComm::scopes');
    $routes->post('batch-comm/preview', 'Admin\BatchComm::preview');
    $routes->post('batch-comm/send',    'Admin\BatchComm::send');

    // ── E013.5 §1: Scheduled Operations (one scheduler: spark ops:run) ──
    // (:segment) rather than (:alpha): job keys are snake_case (fee_reminders),
    // which (:alpha)'s [a-zA-Z]+ does not match — every one of these 404'd.
    $routes->get('scheduled-ops',                     'Admin\ScheduledOpsController::index');
    $routes->post('scheduled-ops/save/(:segment)',    'Admin\ScheduledOpsController::save/$1');
    $routes->post('scheduled-ops/toggle/(:num)',      'Admin\ScheduledOpsController::toggle/$1');
    $routes->post('scheduled-ops/run-now/(:segment)', 'Admin\ScheduledOpsController::runNow/$1');
    $routes->get('scheduled-ops/history',             'Admin\ScheduledOpsController::history');

    // ── E013.5 §2: Bulk Reports (reuses ReportModel/PerformanceModel) ──
    // Same fix: report_cards is snake_case too.
    $routes->get('bulk-reports',                              'Admin\BulkReports::index');
    $routes->post('bulk-reports/preview/(:segment)',          'Admin\BulkReports::preview/$1');
    $routes->post('bulk-reports/generate/(:segment)/(:alpha)', 'Admin\BulkReports::generate/$1/$2');

    // ── E013.2: Import Wizard (upload → validate → preview → import → summary) ──
    $routes->get('import',                     'Admin\ImportWizard::index');
    $routes->post('import/upload',             'Admin\ImportWizard::upload');
    $routes->get('import/preview/(:num)',      'Admin\ImportWizard::preview/$1');
    $routes->post('import/run/(:num)',         'Admin\ImportWizard::run/$1');
    $routes->get('import/summary/(:num)',      'Admin\ImportWizard::summary/$1');
    $routes->get('import/history',             'Admin\ImportWizard::history');
    $routes->get('import/errors/(:num)',       'Admin\ImportWizard::errors/$1');
    $routes->get('import/template/(:alpha)',   'Admin\ImportWizard::template/$1');

    // ── E013 §1: Bulk Operations framework (single endpoint for every list) ──
    $routes->post('bulk/run',        'Admin\BulkOps::run');
    $routes->get('bulk/operations',  'Admin\BulkOps::operations');
    // E013.1: Export Selected streams a file, so it cannot go through run().
    $routes->post('bulk/export',     'Admin\BulkOps::export');
    $routes->get('bulk/history',     'Admin\BulkOps::history');

    // ── Affiliates (Step 21) — super_admin only ──
    $routes->get('affiliates',                    'Admin\Affiliates::index');
    $routes->get('affiliates/create',             'Admin\Affiliates::create');
    $routes->post('affiliates/store',             'Admin\Affiliates::store');
    $routes->get('affiliates/view/(:num)',         'Admin\Affiliates::view/$1');
    // V5.5.000 — affiliate-scoped student list (target of "Manage all").
    $routes->get('affiliates/students/(:num)',     'Admin\Affiliates::students/$1');
    $routes->get('affiliates/edit/(:num)',         'Admin\Affiliates::edit/$1');
    $routes->post('affiliates/update/(:num)',      'Admin\Affiliates::update/$1');
    $routes->post('affiliates/suspend/(:num)',     'Admin\Affiliates::suspend/$1');
    // V6.6.001 — School → Affiliate Terms & Conditions, INDIVIDUAL per affiliate:
    // pick an affiliate, manage its versions, publish for it, view a version.
    $routes->get('affiliate-terms',                                 'Admin\AffiliateTerms::index');
    $routes->get('affiliate-terms/affiliate/(:num)',                'Admin\AffiliateTerms::affiliate/$1');
    $routes->post('affiliate-terms/affiliate/(:num)/publish',       'Admin\AffiliateTerms::publish/$1');
    $routes->get('affiliate-terms/version/(:num)',                  'Admin\AffiliateTerms::version/$1');

    // ── Affiliate Reports (Step 22) ──
    $routes->get('affiliate-reports',             'Admin\AffiliateReports::index');
    $routes->get('affiliate-reports/(:num)',       'Admin\AffiliateReports::show/$1');

    // ── Rental Schedules (Step 24) ──
    $routes->get('rental-schedules',                       'Admin\RentalSchedules::index');
    $routes->get('rental-schedules/availability',          'Admin\RentalSchedules::availability');
    $routes->get('rental-schedules/create',                'Admin\RentalSchedules::create');
    $routes->post('rental-schedules/store',                'Admin\RentalSchedules::store');
    $routes->get('rental-schedules/edit/(:num)',            'Admin\RentalSchedules::edit/$1');
    $routes->post('rental-schedules/update/(:num)',         'Admin\RentalSchedules::update/$1');
    $routes->post('rental-schedules/approve/(:num)',        'Admin\RentalSchedules::approve/$1');
    $routes->post('rental-schedules/delete/(:num)',         'Admin\RentalSchedules::delete/$1');
    $routes->get('rental-schedules/locations/(:num)',       'Admin\RentalSchedules::locationsForSchool/$1');

    // ── Additional Hours Requests (Step 25) ──
    $routes->get('additional-hours',                        'Admin\AdditionalHours::index');
    $routes->get('additional-hours/create',                 'Admin\AdditionalHours::create');
    $routes->get('additional-hours/slots',                  'Admin\AdditionalHours::slots');
    $routes->post('additional-hours/store',                 'Admin\AdditionalHours::store');
    $routes->get('additional-hours/view/(:num)',             'Admin\AdditionalHours::view/$1');
    $routes->get('additional-hours/edit/(:num)',             'Admin\AdditionalHours::edit/$1');
    $routes->post('additional-hours/update/(:num)',          'Admin\AdditionalHours::update/$1');
    $routes->post('additional-hours/approve/(:num)',         'Admin\AdditionalHours::approve/$1');
    $routes->post('additional-hours/reject/(:num)',          'Admin\AdditionalHours::reject/$1');
    $routes->post('additional-hours/delete/(:num)',          'Admin\AdditionalHours::delete/$1');

    // ── Rental Billing (Step 26) ──
    $routes->get('rental-billing',                          'Admin\RentalBilling::index');
    $routes->get('rental-billing/create',                   'Admin\RentalBilling::create');
    $routes->post('rental-billing/store',                   'Admin\RentalBilling::store');
    $routes->post('rental-billing/generate',                'Admin\RentalBilling::generate');
    $routes->get('rental-billing/view/(:num)',               'Admin\RentalBilling::view/$1');
    $routes->post('rental-billing/paid/(:num)',              'Admin\RentalBilling::markPaid/$1');
    $routes->post('rental-billing/dispute/(:num)',           'Admin\RentalBilling::markDisputed/$1');
    $routes->post('rental-billing/delete/(:num)',            'Admin\RentalBilling::delete/$1');
    // Rental Billing Extension — submission workflow + portal + reports
    $routes->get('rental-billing/portal',                    'Admin\RentalBilling::portalIndex');
    $routes->get('rental-billing/portal/(:num)',             'Admin\RentalBilling::portalInvoice/$1');
    $routes->post('rental-billing/submit-payment/(:num)',    'Admin\RentalBilling::submitPayment/$1');
    $routes->post('rental-billing/approve-submission/(:num)','Admin\RentalBilling::approveSubmission/$1');
    $routes->post('rental-billing/reject-submission/(:num)', 'Admin\RentalBilling::rejectSubmission/$1');
    // Payment proofs are never web-served: this authorised endpoint is the only way to read one.
    $routes->get('rental-billing/proof/(:num)',              'Admin\RentalBilling::proof/$1');
    $routes->get('rental-billing/reports',                   'Admin\RentalBilling::reports');
    $routes->get('rental-billing/export/(:alpha)',           'Admin\RentalBilling::export/$1');

    // ── Rental Affiliates (Step 23) — super_admin only ──
    $routes->get('rental-affiliates',                  'Admin\RentalAffiliates::index');
    $routes->get('rental-affiliates/create',           'Admin\RentalAffiliates::create');
    $routes->post('rental-affiliates/store',           'Admin\RentalAffiliates::store');
    $routes->get('rental-affiliates/view/(:num)',       'Admin\RentalAffiliates::view/$1');
    $routes->get('rental-affiliates/edit/(:num)',       'Admin\RentalAffiliates::edit/$1');
    $routes->post('rental-affiliates/update/(:num)',    'Admin\RentalAffiliates::update/$1');
    $routes->post('rental-affiliates/suspend/(:num)',   'Admin\RentalAffiliates::suspend/$1');

    // ── Rental Agreements (Phase 7A, Step 23C) ──
    $routes->get('rental-agreements',                'Admin\RentalAgreements::index');
    $routes->post('rental-agreements/store',         'Admin\RentalAgreements::store');
    $routes->post('rental-agreements/update/(:num)', 'Admin\RentalAgreements::update/$1');
    $routes->post('rental-agreements/renew/(:num)',  'Admin\RentalAgreements::renew/$1');
    $routes->post('rental-agreements/status/(:num)', 'Admin\RentalAgreements::setStatus/$1');
    $routes->get('rental-agreements/pdf/(:num)',     'Admin\RentalAgreements::pdf/$1');
    // V7.1.000 — agreement detail (schedule + billing history) and on-demand invoice generation
    $routes->get('rental-agreements/view/(:num)',     'Admin\RentalAgreements::view/$1');
    $routes->post('rental-agreements/generate/(:num)', 'Admin\RentalAgreements::generate/$1');
    // Business Case 6 — Month-End Reconciliation (V-RECON-001). School-side
    // only; the rental affiliate's read-only view is on the existing portal
    // invoice page (admin/rental-billing/portal/(:num)), not a new route.
    $routes->get('rental-agreements/reconciliation/view/(:num)',              'Admin\RentalAgreements::reconciliationView/$1');
    $routes->get('rental-agreements/(:num)/reconciliation/(:segment)',        'Admin\RentalAgreements::reconciliationPreview/$1/$2');
    $routes->post('rental-agreements/(:num)/reconciliation/(:segment)/finalize', 'Admin\RentalAgreements::reconciliationFinalize/$1/$2');

    // ── Schedule Change Requests (Phase 7A, Step 23E) ──
    $routes->get('schedule-changes',                 'Admin\ScheduleChanges::index');
    $routes->post('schedule-changes/submit',         'Admin\ScheduleChanges::submit');
    $routes->post('schedule-changes/approve/(:num)', 'Admin\ScheduleChanges::approve/$1');
    $routes->post('schedule-changes/reject/(:num)',  'Admin\ScheduleChanges::reject/$1');

    // ── Rental Calendar (Phase 7A — FullCalendar) ──
    $routes->get('calendar',       'Admin\Calendar::index');
    $routes->get('calendar/feed',  'Admin\Calendar::feed');
    $routes->post('calendar/move', 'Admin\Calendar::move');
    $routes->post('calendar/book', 'Admin\Calendar::book');
    $routes->get('calendar/booking/(:num)', 'Admin\Calendar::bookingDetail/$1');
    $routes->post('calendar/booking-cancel', 'Admin\Calendar::bookingCancel');
    $routes->post('calendar/change-approve', 'Admin\Calendar::changeApprove');
    $routes->post('calendar/change-reject', 'Admin\Calendar::changeReject');
    $routes->post('calendar/session-reschedule', 'Admin\Calendar::sessionReschedule');
    $routes->post('calendar/session-cancel', 'Admin\Calendar::sessionCancel');

    // ── Class Calendar drawer (mini Class-360 panel; school/affiliate only) ──
    $routes->get('calendar/class-detail/(:num)',        'Admin\Calendar::classDetail/$1');
    $routes->post('calendar/class-session-reschedule',  'Admin\Calendar::classSessionReschedule');
    $routes->post('calendar/class-session-makeup',      'Admin\Calendar::classSessionMakeup');
    $routes->post('calendar/class-session-cancel',      'Admin\Calendar::classSessionCancel');

    // ── Calendar Operational Actions (Prompt 5 — inline drawer actions) ──
    $routes->get('calendar/attendance/(:num)',           'Admin\Calendar::attendanceForSession/$1');
    $routes->post('calendar/save-attendance',            'Admin\Calendar::saveAttendance');
    $routes->get('calendar/tenant-products',             'Admin\Calendar::tenantProducts');
    $routes->post('calendar/assign-product',             'Admin\Calendar::assignProductFromCalendar');
    $routes->get('calendar/tenant-events',               'Admin\Calendar::tenantEvents');
    $routes->post('calendar/assign-event',               'Admin\Calendar::assignEventFromCalendar');
    $routes->get('calendar/session-notes/(:num)',        'Admin\Calendar::sessionNotes/$1');
    $routes->post('calendar/save-note',                  'Admin\Calendar::saveNote');

    // ── M006 — Advanced Session Management ──
    $routes->post('calendar/class-session-change-teacher', 'Admin\Calendar::classSessionChangeTeacher');
    $routes->post('calendar/class-session-change-room',    'Admin\Calendar::classSessionChangeRoom');
    $routes->get('calendar/session-timeline/(:num)',        'Admin\Calendar::sessionTimeline/$1');
    $routes->get('calendar/tenant-teachers',               'Admin\Calendar::tenantTeachers');

    // ── Subscriptions ──
    $routes->get('subscriptions',                        'Admin\Subscriptions::index');
    $routes->post('subscriptions/renew/(:num)',          'Admin\Subscriptions::renew/$1');
    $routes->post('subscriptions/expire/(:num)',         'Admin\Subscriptions::expire/$1');
    $routes->post('subscriptions/cancel/(:num)',         'Admin\Subscriptions::cancel/$1');
    $routes->post('subscriptions/upgrade/(:num)',        'Admin\Subscriptions::upgrade/$1');
    $routes->post('subscriptions/downgrade/(:num)',      'Admin\Subscriptions::downgrade/$1');
    $routes->get('subscriptions/invoice/(:num)',         'Admin\Subscriptions::invoice/$1');

    // ── Super Affiliates (super_admin platform view) ──
    $routes->get('super-affiliates',                          'Admin\SuperAffiliates::index');
    $routes->get('super-affiliates/view/(:num)',              'Admin\SuperAffiliates::view/$1');
    $routes->post('super-affiliates/assign-plan/(:num)',      'Admin\SuperAffiliates::assignPlan/$1');
    $routes->post('super-affiliates/suspend/(:num)',          'Admin\SuperAffiliates::suspend/$1');

    // ── Super Rental Affiliates (super_admin platform view) ──
    $routes->get('super-rental-affiliates',                   'Admin\SuperAffiliates::rentalIndex');
    $routes->get('super-rental-affiliates/view/(:num)',       'Admin\SuperAffiliates::rentalView/$1');

    // ── Tenant Analytics ──
    $routes->get('tenant-analytics',                          'Admin\TenantAnalytics::index');

    // ── Super Reports ──
    $routes->get('super-reports',                             'Admin\SuperReports::index');
    $routes->post('super-reports/export',                     'Admin\SuperReports::export');

    // ── Global System Settings ──
    $routes->get('system-settings',                           'Admin\SystemSettings::index');
    $routes->post('system-settings/update',                   'Admin\SystemSettings::update');

    // ── Support Tools ──
    $routes->get('support',                                   'Admin\Support::index');
    $routes->post('support/login-as/(:num)',                  'Admin\Support::loginAs/$1');
    $routes->get('support/return',                            'Admin\Support::returnToSuperAdmin');
    $routes->get('support/system-logs',                       'Admin\Support::systemLogs');
    $routes->get('support/notification-logs',                 'Admin\Support::notificationLogs');

    // ── Locations (school_admin) ──
    $routes->get('locations',               'Admin\Locations::index');
    $routes->post('locations/store',        'Admin\Locations::store');
    $routes->post('locations/update/(:num)','Admin\Locations::update/$1');
    $routes->post('locations/toggle/(:num)','Admin\Locations::toggle/$1');
    $routes->post('locations/delete/(:num)','Admin\Locations::delete/$1');

    // ── Semesters (school_admin) ──
    $routes->get('semesters',                    'Admin\Semesters::index');
    $routes->get('semesters/setup/(:num)',       'Admin\Semesters::setup/$1');
    $routes->post('semesters/setup/(:num)/delete-class/(:num)', 'Admin\Semesters::deleteSetupClass/$1/$2');   // V5.9.618
    $routes->post('semesters/restart-setup/(:num)', 'Admin\Semesters::restartSetup/$1');
    $routes->post('semesters/notify-parents/(:num)', 'Admin\Semesters::notifyParents/$1');
    $routes->post('semesters/store',             'Admin\Semesters::store');
    $routes->post('semesters/update/(:num)',     'Admin\Semesters::update/$1');
    $routes->post('semesters/set-active/(:num)', 'Admin\Semesters::setActive/$1');
    $routes->post('semesters/archive/(:num)',    'Admin\Semesters::archive/$1');
    $routes->post('semesters/delete/(:num)',     'Admin\Semesters::delete/$1');
    $routes->post('semesters/reorder',           'Admin\Semesters::reorder');
    $routes->post('semesters/set-priority/(:num)', 'Admin\Semesters::setPriority/$1');
    $routes->post('semesters/duplicate/(:num)',  'Admin\Semesters::duplicate/$1');
    $routes->post('semesters/switch',            'Admin\Semesters::switchContext');

    // ── Product Management (purchase + rental lifecycle) ──
    $routes->get('products',                   'Admin\Products::index');
    $routes->get('products/reports',           'Admin\Products::reports');
    $routes->get('products/inventory',         'Admin\Products::inventory');
    // V5.2.001 — rental management screen (target of the rental notifications).
    $routes->get('products/rentals',           'Admin\Products::rentals');
    $routes->post('products/store',            'Admin\Products::store');
    $routes->post('products/update/(:num)',    'Admin\Products::update/$1');
    $routes->post('products/delete/(:num)',    'Admin\Products::delete/$1');
    $routes->post('products/issue',            'Admin\Products::issue');
    $routes->post('products/return/(:num)',    'Admin\Products::returnItem/$1');
    // V5.2.000 — admin accepts a student's return request (only path to 'returned').
    $routes->post('products/accept-return/(:num)', 'Admin\Products::acceptReturn/$1');
    $routes->post('products/extend/(:num)',    'Admin\Products::extend/$1');
    $routes->post('products/damaged/(:num)',   'Admin\Products::damaged/$1');
    $routes->post('products/lost/(:num)',      'Admin\Products::lost/$1');
    $routes->post('products/collect-fee/(:num)', 'Admin\Products::collectFee/$1');
    $routes->get('products/file/(:num)',       'Admin\Products::file/$1');
    $routes->get('products/media/(:num)',      'Admin\Products::media/$1');

    // ── Academic Year — clone semesters/classes + bulk promotion ──
    $routes->get('academic',                 'Admin\AcademicYear::index');
    $routes->post('academic/clone-semester', 'Admin\AcademicYear::cloneSemester');
    $routes->post('academic/clone-class',    'Admin\AcademicYear::cloneClass');
    $routes->get('academic/promote',         'Admin\AcademicYear::promote');
    $routes->post('academic/promote',        'Admin\AcademicYear::promoteStore');

    // ── Student Promotion & Batch Transition (V1.4.007) ──
    $routes->get('promotions',            'Admin\Promotions::index');
    $routes->get('promotions/students',   'Admin\Promotions::students');
    $routes->post('promotions/preview',   'Admin\Promotions::preview');
    $routes->post('promotions/execute',   'Admin\Promotions::execute');
    $routes->get('promotions/history',    'Admin\Promotions::history');

    // ── Classes (school_admin) ──
    $routes->get('classes',                  'Admin\Classes::index');
    $routes->get('classes/create',           'Admin\Classes::create');
    $routes->post('classes/store',           'Admin\Classes::store');
    $routes->get('classes/view/(:num)',      'Admin\Classes::view/$1');
    $routes->get('classes/edit/(:num)',      'Admin\Classes::edit/$1');
    $routes->post('classes/update/(:num)',   'Admin\Classes::update/$1');
    $routes->post('classes/status/(:num)',   'Admin\Classes::setStatus/$1');
    $routes->post('classes/delete/(:num)',   'Admin\Classes::delete/$1');   // V5.9.617 — empty classes only
    $routes->post('classes/duplicate/(:num)','Admin\Classes::duplicate/$1');
    $routes->post('classes/set-priority/(:num)', 'Admin\Classes::setPriority/$1');
    $routes->post('classes/reorder',         'Admin\Classes::reorder');
    // Class View — bulk management actions
    $routes->post('classes/assign-product/(:num)', 'Admin\Classes::assignProduct/$1');
    $routes->post('classes/assign-event/(:num)',   'Admin\Classes::assignEvent/$1');
    $routes->post('classes/notify/(:num)',         'Admin\Classes::notifyStudents/$1');
    $routes->post('classes/remind-fees/(:num)',    'Admin\Classes::remindFees/$1');
    $routes->post('classes/remove-student/(:num)', 'Admin\Classes::removeStudent/$1');
    $routes->post('classes/remove-student-all/(:num)', 'Admin\Classes::removeStudentAll/$1'); // V2.3.000 all classes + deactivate
    $routes->post('classes/send-notification/(:num)', 'Admin\Classes::sendClassNotification/$1');
    $routes->post('classes/reset-student-fee/(:num)', 'Admin\Classes::resetStudentFee/$1');
    $routes->post('classes/set-discount/(:num)',      'Admin\Classes::setDiscount/$1');   // V5.5.003
    $routes->post('classes/set-teachers/(:num)',      'Admin\Classes::setTeachers/$1');   // V5.7.000
    $routes->get('classes/export/(:num)',          'Admin\Classes::exportStudents/$1');
    $routes->post('classes/material/add/(:num)',           'Admin\Classes::addMaterial/$1');
    $routes->post('classes/material/delete/(:num)/(:num)', 'Admin\Classes::deleteMaterial/$1/$2');

    // ── Teachers (school_admin manages) ──
    $routes->get('teachers',                'Admin\Teachers::index');
    $routes->get('teachers/create',         'Admin\Teachers::create');
    $routes->post('teachers/store',         'Admin\Teachers::store');
    $routes->get('teachers/view/(:num)',    'Admin\Teachers::view/$1');
    $routes->get('teachers/edit/(:num)',    'Admin\Teachers::edit/$1');
    $routes->post('teachers/update/(:num)', 'Admin\Teachers::update/$1');
    $routes->post('teachers/toggle/(:num)', 'Admin\Teachers::toggle/$1');
    $routes->get('teachers/delete-impact/(:num)', 'Admin\Teachers::deleteImpact/$1'); // V5.7.007
    $routes->post('teachers/delete/(:num)',       'Admin\Teachers::delete/$1');       // V5.7.007
    $routes->post('teachers/assign-class/(:num)', 'Admin\Teachers::assignClass/$1');  // V5.7.016
    $routes->post('teachers/remove-class/(:num)', 'Admin\Teachers::removeClass/$1');  // V5.7.016
    $routes->post('teachers/send-credentials/(:num)', 'Admin\Teachers::sendCredentials/$1'); // V4.1.000

    // ── Students (Step 15) ──
    $routes->get('students',                        'Admin\Students::index');
    $routes->get('students/create',                 'Admin\Students::create');
    $routes->post('students/store',                 'Admin\Students::store');
    $routes->get('students/view/(:num)',             'Admin\Students::view/$1');
    $routes->get('students/export/excel/(:num)',     'Admin\Students::exportExcel/$1');
    $routes->get('students/export/pdf/(:num)',       'Admin\Students::exportPdf/$1');
    $routes->get('students/edit/(:num)',             'Admin\Students::edit/$1');
    $routes->post('students/update/(:num)',          'Admin\Students::update/$1');
    $routes->post('students/toggle/(:num)',          'Admin\Students::toggle/$1');
    $routes->post('students/delete/(:num)',          'Admin\Students::delete/$1');
    $routes->post('students/remind/(:num)',          'Admin\Students::remind/$1');
    $routes->post('students/note/(:num)',            'Admin\Students::addProgressNote/$1');
    $routes->post('students/review/(:num)',          'Admin\Students::addReview/$1');
    $routes->get('students/report-card/(:num)',      'Admin\Students::reportCard/$1');

    // Certificates
    $routes->get('certificates',                    'Admin\Certificates::index');
    $routes->post('certificates/store',             'Admin\Certificates::store');
    $routes->post('certificates/revoke/(:num)',     'Admin\Certificates::revoke/$1');
    $routes->post('certificates/delete/(:num)',     'Admin\Certificates::delete/$1');
    $routes->get('certificates/print/(:num)',       'Admin\Certificates::print/$1');

    // Affiliate Billing (school_admin side)
    $routes->get('affiliate-billing',                           'Admin\AffiliateBilling::index');
    $routes->get('affiliate-billing/settings',                  'Admin\AffiliateBilling::settings');
    $routes->post('affiliate-billing/save-setting',             'Admin\AffiliateBilling::saveSetting');
    $routes->post('affiliate-billing/generate',                 'Admin\AffiliateBilling::generate');
    $routes->post('affiliate-billing/generate-missing',         'Admin\AffiliateBilling::generateMissing');
    // V4.8.000 — Additional (manual) School → Affiliate invoices.
    $routes->get('affiliate-billing/manual',                    'Admin\AffiliateBilling::manualForm');
    $routes->post('affiliate-billing/manual/store',             'Admin\AffiliateBilling::createManualInvoice');
    $routes->get('affiliate-billing/invoice/(:num)',            'Admin\AffiliateBilling::invoice/$1');
    $routes->post('affiliate-billing/approve-payment/(:num)',   'Admin\AffiliateBilling::approvePayment/$1');
    $routes->post('affiliate-billing/reject-payment/(:num)',    'Admin\AffiliateBilling::rejectPayment/$1');
    $routes->get('affiliate-billing/reports',                   'Admin\AffiliateBilling::reports');
    $routes->get('affiliate-billing/export/(:alpha)',           'Admin\AffiliateBilling::export/$1');
    // V6.4.000 — hard-delete an invoice that has NO payment history (school_admin only).
    $routes->post('affiliate-billing/delete/(:num)',            'Admin\AffiliateBilling::delete/$1');

    // School Payments (affiliate_admin side)
    $routes->get('school-payments',                    'Admin\SchoolPayments::index');
    $routes->get('school-payments/(:num)',              'Admin\SchoolPayments::invoice/$1');
    $routes->post('school-payments/pay/(:num)',         'Admin\SchoolPayments::pay/$1');

    // School Settings (branding / logo → emails + portal)
    $routes->get('school-settings',                  'Admin\SchoolSettings::index');
    $routes->post('school-settings/save',            'Admin\SchoolSettings::save');

    // Payment Gateways (per-tenant gateway to collect student fees → tenant's own account)
    $routes->get('payment-gateways',                 'Admin\PaymentGatewaySettings::index');
    $routes->post('payment-gateways/save',           'Admin\PaymentGatewaySettings::save');
    $routes->post('payment-gateways/activate',       'Admin\PaymentGatewaySettings::activate');
    $routes->post('payment-gateways/deactivate',     'Admin\PaymentGatewaySettings::deactivate');
    $routes->post('payment-gateways/test',           'Admin\PaymentGatewaySettings::test');

    // Finance Dashboard
    $routes->get('finance',                          'Admin\Finance::index');

    // Business Intelligence Center
    $routes->get('bi',                               'Admin\BI::index');

    // E011 Global Command Center
    $routes->get('command-search',                   'Admin\CommandSearch::search');

    // ── E013.3 Task Center & Productivity Dashboard ──
    $routes->get('task-center',                      'Admin\TaskCenter::index');

    // Advanced Reports (filters + 6 categories + Excel/CSV/PDF export)
    $routes->get('reports-advanced',                 'Admin\AdvancedReports::index');
    $routes->get('reports-advanced/export/(:alpha)', 'Admin\AdvancedReports::export/$1');
    // School Consolidated Report — read-only; tenant-bound in ConsolidatedReportService.
    $routes->get('reports/consolidated',                'Admin\ConsolidatedReport::index');
    $routes->get('reports/consolidated/options',        'Admin\ConsolidatedReport::options');
    $routes->get('reports/consolidated/data',           'Admin\ConsolidatedReport::data');
    $routes->get('reports/consolidated/export/(:alpha)', 'Admin\ConsolidatedReport::export/$1');
    // Event Report — events, performers, team, checklist, budget, resources (+ downloads)
    // Event Report lives under Events now; keep old links working.
    $routes->addRedirect('reports/events', 'admin/school-events');

    // QR Attendance (scan check-in)
    $routes->get('qr-attendance',                    'Admin\QrAttendance::index');
    $routes->post('qr-attendance/checkin',           'Admin\QrAttendance::checkin');
    $routes->post('students/attendance-note/(:num)', 'Admin\Students::attendanceNote/$1');
    // Registration links (self-registration)
    $routes->get('students/reg-links',              'Admin\Students::regLinks');
    $routes->post('students/reg-links/generate',    'Admin\Students::generateLink');
    $routes->post('students/reg-links/revoke/(:num)', 'Admin\Students::revokeLink/$1');

    // ── Enrollments (Step 17) ──
    $routes->get('enrollments/create',                   'Admin\Enrollments::create');
    $routes->post('enrollments/store',                   'Admin\Enrollments::store');
    $routes->post('enrollments/store-class',             'Admin\Enrollments::storeForClass');
    $routes->post('enrollments/update-status/(:num)',    'Admin\Enrollments::updateStatus/$1');
    $routes->post('enrollments/transfer/(:num)',         'Admin\Enrollments::transfer/$1');
    $routes->post('enrollments/update-discount/(:num)',  'Admin\Enrollments::updateDiscount/$1');
    $routes->post('enrollments/remove/(:num)',           'Admin\Enrollments::remove/$1');

    // ── Absence Tracker (Step 20) ──
    $routes->get('absence-tracker',                  'Admin\AbsenceTracker::index');
    $routes->get('absence-tracker/student/(:num)',   'Admin\AbsenceTracker::student/$1');
    $routes->post('absence-tracker/notify',          'Admin\AbsenceTracker::notify');

    // ── Fee Structure (Step 27) ──
    $routes->get('fees',                          'Admin\Fees::index');
    $routes->post('fees/items/store',             'Admin\Fees::storeItem');
    $routes->post('fees/items/update/(:num)',     'Admin\Fees::updateItem/$1');
    $routes->post('fees/items/toggle/(:num)',     'Admin\Fees::toggleItem/$1');
    $routes->post('fees/items/delete/(:num)',     'Admin\Fees::deleteItem/$1');
    $routes->post('fees/discounts/store',         'Admin\Fees::storeDiscount');
    $routes->post('fees/discounts/update/(:num)', 'Admin\Fees::updateDiscount/$1');
    $routes->post('fees/discounts/toggle/(:num)', 'Admin\Fees::toggleDiscount/$1');
    $routes->post('fees/discounts/delete/(:num)', 'Admin\Fees::deleteDiscount/$1');

    // ── Invoices (Step 28) ──
    $routes->get('invoices',                   'Admin\Invoices::index');
    $routes->get('invoices/create',            'Admin\Invoices::create');
    $routes->post('invoices/store',            'Admin\Invoices::store');
    $routes->post('invoices/generate',         'Admin\Invoices::generate');
    $routes->get('invoices/view/(:num)',        'Admin\Invoices::view/$1');
    $routes->get('invoices/preview/(:num)',     'Admin\Invoices::preview/$1');
    $routes->get('invoices/timeline/(:num)',    'Admin\Invoices::timeline/$1'); // V3.0.001 read-only
    $routes->get('invoices/enrollments/(:num)', 'Admin\Invoices::enrollments/$1');
    $routes->post('invoices/cancel/(:num)',     'Admin\Invoices::cancel/$1');
    $routes->post('invoices/discount/(:num)',   'Admin\Invoices::discount/$1');   // V5.7.011
    $routes->post('invoices/delete/(:num)',     'Admin\Invoices::delete/$1');
    $routes->post('invoices/remind',            'Admin\Invoices::remind');     // V3.4.000 semester-scoped bulk reminders

    // ── Payments + Gateways (Steps 29 & 30) ──
    $routes->get('payments',                   'Admin\Payments::index');
    $routes->get('payments/gateways',          'Admin\Payments::gateways');
    $routes->get('payments/record/(:num)',      'Admin\Payments::record/$1');
    $routes->post('payments/store',            'Admin\Payments::store');
    $routes->post('payments/refund/(:num)',     'Admin\Payments::refund/$1');

    // ── Bulk payment reminders ──
    $routes->get('reminders',       'Admin\Reminders::index');
    $routes->post('reminders/send', 'Admin\Reminders::send');

    // ── Finance Verification Center (manual payment approvals) ──
    $routes->get('payment-approvals',                     'Admin\PaymentApprovals::index');
    $routes->get('payment-approvals/proof/(:num)',         'Admin\PaymentApprovals::proof/$1');
    $routes->post('payment-approvals/approve/(:num)',      'Admin\PaymentApprovals::approve/$1');
    $routes->post('payment-approvals/reject/(:num)',       'Admin\PaymentApprovals::reject/$1');
    $routes->post('payment-approvals/request-info/(:num)', 'Admin\PaymentApprovals::requestInfo/$1');

    // ── Reports & Analytics (Phase 10, Steps 33–35) ──
    $routes->get('analytics', 'Admin\SchoolReports::index');
    // V6.1.000 — affiliate analytics drill-down.
    $routes->get('analytics/affiliate/(:num)', 'Admin\SchoolReports::affiliate/$1');

    // ── Production Readiness (Phase 13, Steps 39–41) ──
    $routes->get('audit-logs',            'Admin\AuditLogs::index');
    $routes->get('security',              'Admin\Security::index');
    $routes->get('plan-usage',            'Admin\PlanUsage::index');
    $routes->get('plan-usage/plans',      'Admin\PlanUsage::plans');
    $routes->post('plan-usage/checkout',  'Admin\PlanUsage::checkout');
    $routes->get('plan-usage/paypal-return', 'Admin\PlanUsage::paypalReturn');
    $routes->get('plan-usage/paypal-cancel', 'Admin\PlanUsage::paypalCancel');
    $routes->post('plan-usage/toggle',    'Admin\PlanUsage::toggleFeature');

    // ── Communication System (Phase 11, Steps 36–38) ──
    // Step 36 Announcements
    $routes->get('announcements',                 'Admin\Announcements::index');
    $routes->post('announcements/store',          'Admin\Announcements::store');
    $routes->post('announcements/update/(:num)',  'Admin\Announcements::update/$1');
    $routes->post('announcements/pin/(:num)',     'Admin\Announcements::togglePin/$1');
    $routes->post('announcements/delete/(:num)',  'Admin\Announcements::delete/$1');
    // Step 37 Notifications center
    $routes->get('inbox',                         'Admin\Inbox::index');
    $routes->get('inbox/count',                   'Admin\Inbox::count');
    $routes->post('inbox/read/(:num)',            'Admin\Inbox::markRead/$1');
    $routes->post('inbox/read-all',               'Admin\Inbox::markAllRead');
    $routes->post('inbox/clear',                  'Admin\Inbox::clearRead');
    $routes->post('inbox/event-reminders',        'Admin\Inbox::eventReminders');

    // ── Communication Center (Phase 14 — Step 39) ──
    // Admin / Staff messaging
    $routes->get('messages',                          'Admin\Communication::index');
    $routes->get('messages/view/(:num)',              'Admin\Communication::view/$1');
    $routes->get('messages/poll/(:num)',              'Admin\Communication::poll/$1');
    $routes->post('messages/start',                   'Admin\Communication::start');
    $routes->post('messages/send/(:num)',             'Admin\Communication::send/$1');
    $routes->post('messages/edit/(:num)',             'Admin\Communication::edit/$1');
    $routes->post('messages/delete/(:num)',           'Admin\Communication::delete/$1');
    $routes->post('messages/star/(:num)',             'Admin\Communication::star/$1');
    $routes->post('messages/pin/(:num)',              'Admin\Communication::pin/$1');
    $routes->post('messages/read/(:num)',             'Admin\Communication::markRead/$1');
    $routes->post('messages/archive/(:num)',          'Admin\Communication::archive/$1');
    $routes->post('messages/delete-conversation/(:num)', 'Admin\Communication::deleteConversation/$1');   // V5.9.632
    $routes->get('messages/people',                   'Admin\Communication::people');
    $routes->get('messages/unread-count',             'Admin\Communication::unreadCount');
    $routes->get('messages/load-more/(:num)',         'Admin\Communication::loadMore/$1');
    $routes->get('messages/broadcast',                'Admin\Communication::broadcasts');
    $routes->post('messages/broadcast/send',          'Admin\Communication::sendBroadcast');
    // Communication settings
    $routes->get('communication-settings',            'Admin\CommunicationSettings::index');
    $routes->post('communication-settings/update',    'Admin\CommunicationSettings::update');

    // Step 38 Email templates
    $routes->get('email-templates',               'Admin\EmailTemplates::index');
    $routes->post('email-templates/seed',         'Admin\EmailTemplates::seed');
    $routes->post('email-templates/store',        'Admin\EmailTemplates::store');
    $routes->post('email-templates/update/(:num)','Admin\EmailTemplates::update/$1');
    $routes->post('email-templates/delete/(:num)','Admin\EmailTemplates::delete/$1');
    $routes->post('email-templates/preview',      'Admin\EmailTemplates::preview');

    // ── Events Module (Steps 31 & 32) ──
    $routes->get('school-events',                       'Admin\SchoolEvents::index');
    $routes->get('school-events/calendar',              'Admin\SchoolEvents::calendar');
    $routes->get('school-events/report/(:num)',                 'Admin\EventReport::index/$1');
    $routes->get('school-events/report/(:num)/export/(:alpha)', 'Admin\EventReport::export/$1/$2');
    $routes->addRedirect('school-events/report', 'admin/school-events');
    $routes->get('school-events/create',                'Admin\SchoolEvents::create');
    $routes->post('school-events/store',                'Admin\SchoolEvents::store');
    $routes->get('school-events/view/(:num)',            'Admin\SchoolEvents::view/$1');
    $routes->get('school-events/edit/(:num)',            'Admin\SchoolEvents::edit/$1');
    $routes->post('school-events/update/(:num)',         'Admin\SchoolEvents::update/$1');
    $routes->post('school-events/status/(:num)',         'Admin\SchoolEvents::setStatus/$1');
    $routes->post('school-events/delete/(:num)',         'Admin\SchoolEvents::delete/$1');
    // Performers
    $routes->post('school-events/performers/add/(:num)',          'Admin\SchoolEvents::addPerformer/$1');
    $routes->post('school-events/remind-participants/(:num)',     'Admin\SchoolEvents::remindParticipants/$1');
    $routes->post('school-events/remind-event/(:num)',           'Admin\SchoolEvents::remindEvent/$1');
    $routes->post('school-events/performers/update/(:num)/(:num)', 'Admin\SchoolEvents::updatePerformer/$1/$2');
    $routes->post('school-events/performers/delete/(:num)/(:num)', 'Admin\SchoolEvents::deletePerformer/$1/$2');

    // V2.5.000 — Event Costumes (same auth/CSRF/tenant filter group as above).
    $routes->post('school-events/costumes/assign/(:num)',          'Admin\SchoolEvents::assignCostume/$1');
    $routes->post('school-events/costumes/remove/(:num)/(:num)',    'Admin\SchoolEvents::removeCostume/$1/$2');
    // Team assignment
    $routes->post('school-events/team/add/(:num)',                'Admin\SchoolEvents::addTeam/$1');
    $routes->post('school-events/team/update/(:num)/(:num)',       'Admin\SchoolEvents::updateTeam/$1/$2');
    $routes->post('school-events/team/delete/(:num)/(:num)',       'Admin\SchoolEvents::deleteTeam/$1/$2');
    // Checklist
    $routes->post('school-events/checklist/add/(:num)',           'Admin\SchoolEvents::addTask/$1');
    $routes->post('school-events/checklist/toggle/(:num)/(:num)',  'Admin\SchoolEvents::toggleTask/$1/$2');
    $routes->post('school-events/checklist/update/(:num)/(:num)',  'Admin\SchoolEvents::updateTask/$1/$2');
    $routes->post('school-events/checklist/delete/(:num)/(:num)',  'Admin\SchoolEvents::deleteTask/$1/$2');
    // Budget
    $routes->post('school-events/budget/add/(:num)',              'Admin\SchoolEvents::addBudget/$1');
    $routes->post('school-events/budget/update/(:num)/(:num)',     'Admin\SchoolEvents::updateBudget/$1/$2');
    $routes->post('school-events/budget/delete/(:num)/(:num)',     'Admin\SchoolEvents::deleteBudget/$1/$2');
    // V2.7.000 — expense responsibility: student charges (split) + vendor payments (school).
    $routes->post('school-events/budget/issue/(:num)/(:num)',      'Admin\SchoolEvents::issueExpenseCharges/$1/$2');
    $routes->post('school-events/budget/adjust/(:num)/(:num)',     'Admin\SchoolEvents::adjustExpenseCharges/$1/$2');
    $routes->post('school-events/budget/pay/(:num)/(:num)',        'Admin\SchoolEvents::recordExpensePayment/$1/$2');
    $routes->post('school-events/budget/pay-delete/(:num)/(:num)/(:num)', 'Admin\SchoolEvents::deleteExpensePayment/$1/$2/$3');

    // ── E012.2: legacy HR routes removed ──────────────────────────────────
    // Employees / Projects / Teams / Tasks / Work Pool / Kanban / Holidays /
    // Reports / Attendance / Events / Client Links / System Users all depend on
    // App\Models\Database (a singleton deleted in the nato_ refactor) or on other
    // deleted models, so every one of them fatalled with a 500 rather than
    // serving a page. Their controllers, models and views are left in place but
    // are now unreachable; nothing in the NATOPERA UI links to them.
    //   - NATOPERA events      → admin/school-events   (Admin\SchoolEvents)
    //   - NATOPERA attendance  → admin/school-attendance
    //   - NATOPERA reports     → admin/reports-advanced, admin/analytics
    //   - NATOPERA user admin  → admin/schools (school admins are provisioned there)

    // ── School Attendance (Step 19) ──
    $routes->get('school-attendance',                    'Admin\SchoolAttendance::index');
    $routes->get('school-attendance/summary',             'Admin\SchoolAttendance::summary');   // V5.8.400
    $routes->get('school-attendance/class/(:num)',        'Admin\SchoolAttendance::forClass/$1');
    $routes->get('school-attendance/roster/(:num)',       'Admin\SchoolAttendance::roster/$1');
    $routes->post('school-attendance/save',               'Admin\SchoolAttendance::save');
    $routes->post('school-attendance/delete/(:num)',      'Admin\SchoolAttendance::delete/$1');

    // Phase 12: Payslips / Payroll removed (legacy Administrative Management Tool)
    // E012.2: Reports / Holidays / Kanban / Tasks / Work Pool routes removed —
    // see the legacy-HR note above.

    // Phase 12: legacy HR notification feed removed (App\Controllers\Employee no
    // longer exists). The in-app feed lives at admin/inbox (Admin\Inbox); the
    // cross-portal bell/centre lives at /notify (NotificationCenter).

    // Profile
    $routes->get('profile', 'Admin\Profile::index');
    $routes->post('profile/update', 'Admin\Profile::update');

    // E012.2: System Users (RBAC) routes removed — Admin\SystemUsers depends on
    // the deleted App\Models\User. School/affiliate admins are provisioned via
    // admin/schools; staff via admin/teachers.

    // Phase 12: Overtime removed (legacy Administrative Management Tool)
    // E012.2: Work Types routes removed — App\Models\WorkType reads
    // `epms_work_types`, a legacy EPMS table that does not exist in the natopera
    // schema, so the page fatalled with a DatabaseException.

    // E012.2: legacy Event Management routes removed (Admin\Events + the `events`
    // table). NATOPERA events are admin/school-events (Admin\SchoolEvents,
    // nato_events).
});

// E012.2: Admin Client Links routes removed — Admin\ClientLinks depends on the
// deleted App\Models\ClientTaskLink / Project / WorkPool / Notification.

// ── Product Inventory v2 — asset register UI (V1.2-005) ──────────────────────
// Presentation for the tracked-asset backend built in V1.2-004. Every write
// delegates to ProductUnitService; nothing here changes inventory logic.
$routes->group('admin/product-inventory', ['filter' => 'adminAuth'], static function ($routes) {
    $routes->get('/', 'Admin\ProductInventory::index');
    $routes->get('view/(:num)', 'Admin\ProductInventory::view/$1');
    $routes->post('add-unit', 'Admin\ProductInventory::addUnit');
    $routes->post('maintenance/(:num)', 'Admin\ProductInventory::sendToMaintenance/$1');
    $routes->post('retire/(:num)', 'Admin\ProductInventory::retire/$1');
    $routes->post('lost/(:num)', 'Admin\ProductInventory::markLost/$1');

    $routes->get('maintenance', 'Admin\ProductInventory::maintenance');
    $routes->post('maintenance/complete/(:num)', 'Admin\ProductInventory::completeMaintenance/$1');

    $routes->get('reports', 'Admin\ProductInventory::reports');
    $routes->get('labels', 'Admin\ProductInventory::labels');
    $routes->get('export-labels', 'Admin\ProductInventory::exportLabels');
});

// ── Student Product Rentals — Domain A (V1.2-003) ────────────────────────────
// Renting items (costumes, instruments, props) to students. Distinct from the
// Domain B studio-leasing routes (admin/rental-*), which serve rental affiliates
// and are untouched by this module.
$routes->group('admin/product-rentals', ['filter' => 'adminAuth'], static function ($routes) {
    $routes->get('/', 'Admin\ProductRentals::index');
    $routes->get('reservations', 'Admin\ProductRentals::reservations');
    $routes->post('reserve', 'Admin\ProductRentals::reserve');
    $routes->post('approve/(:num)', 'Admin\ProductRentals::approve/$1');
    $routes->post('reject/(:num)', 'Admin\ProductRentals::reject/$1');
    $routes->post('cancel/(:num)', 'Admin\ProductRentals::cancel/$1');
    $routes->post('issue/(:num)', 'Admin\ProductRentals::issue/$1');
    $routes->post('remind',       'Admin\ProductRentals::remind');   // V3.4.001 bulk payment reminders
    // V7.0.000 — rental-affiliate resource rentals, school side (status-aware).
    $routes->get('affiliate/(:num)',                 'Admin\AffiliateRentals::view/$1');
    $routes->post('affiliate/(:num)/approve',        'Admin\AffiliateRentals::approve/$1');
    $routes->post('affiliate/(:num)/reject',         'Admin\AffiliateRentals::reject/$1');
    $routes->post('affiliate/(:num)/record-payment', 'Admin\AffiliateRentals::recordPayment/$1');
    $routes->post('affiliate/(:num)/issue',          'Admin\AffiliateRentals::issue/$1');
    $routes->post('affiliate/(:num)/request-return', 'Admin\AffiliateRentals::requestReturn/$1');
    $routes->post('affiliate/(:num)/accept-return',  'Admin\AffiliateRentals::acceptReturn/$1');

    $routes->get('outstanding', 'Admin\ProductRentals::outstanding');
    $routes->post('return/(:num)', 'Admin\ProductRentals::returnItem/$1');

    $routes->get('agreement/(:num)', 'Admin\ProductRentals::agreement/$1');
    $routes->post('sign/(:num)', 'Admin\ProductRentals::sign/$1');

    $routes->get('reports', 'Admin\ProductRentals::reports');
    $routes->post('late-fee', 'Admin\ProductRentals::saveLateFee');
});

// ── Help Content Management (V1.1 Phase 5) — Super Admin only ────────────────
// Access is asserted in Admin\Documentation::__construct(), which 404s any role
// other than super_admin (matching Admin\Subscriptions). These sit inside the
// existing admin filter stack via the 'admin' prefix.
$routes->group('admin/documentation', ['filter' => 'adminAuth'], static function ($routes) {
    $routes->get('/', 'Admin\Documentation::index');

    $routes->get('categories', 'Admin\Documentation::categories');
    $routes->post('categories/save', 'Admin\Documentation::categorySave');
    $routes->get('categories/delete/(:num)', 'Admin\Documentation::categoryDelete/$1');

    $routes->get('articles', 'Admin\Documentation::articles');
    $routes->get('articles/new', 'Admin\Documentation::articleForm');
    $routes->get('articles/edit/(:num)', 'Admin\Documentation::articleForm/$1');
    $routes->post('articles/save', 'Admin\Documentation::articleSave');
    $routes->get('articles/status/(:num)/(:segment)', 'Admin\Documentation::articleStatus/$1/$2');
    $routes->get('articles/delete/(:num)', 'Admin\Documentation::articleDelete/$1');
    $routes->get('articles/preview/(:num)', 'Admin\Documentation::preview/$1');

    $routes->post('steps/save', 'Admin\Documentation::stepSave');
    $routes->get('steps/delete/(:num)', 'Admin\Documentation::stepDelete/$1');

    $routes->get('faq', 'Admin\Documentation::faqs');
    $routes->post('faq/save', 'Admin\Documentation::faqSave');
    $routes->get('faq/delete/(:num)', 'Admin\Documentation::faqDelete/$1');

    $routes->get('screenshots', 'Admin\Documentation::screenshots');
    $routes->post('screenshots/save', 'Admin\Documentation::screenshotSave');
    $routes->get('screenshots/delete/(:num)', 'Admin\Documentation::screenshotDelete/$1');

    $routes->get('revisions/(:num)', 'Admin\Documentation::revisions/$1');
    $routes->get('revisions/restore/(:num)', 'Admin\Documentation::revisionRestore/$1');

    $routes->get('search-preview', 'Admin\Documentation::searchPreview');

    $routes->get('export/(:segment)', 'Admin\Documentation::export/$1');
    $routes->get('export-csv/(:segment)', 'Admin\Documentation::exportCsv/$1');
    $routes->get('import', 'Admin\Documentation::importForm');
    $routes->post('import', 'Admin\Documentation::import');
});

// ── Help Center (V1.1 Phase 3) ───────────────────────────────────────────────
// Cross-portal: every role reaches the same endpoints and HelpService filters
// what comes back. Access is gated inside App\Controllers\Help::guard() rather
// than by a filter, because no existing filter covers all six portals — `auth`
// allows only student/teacher/staff and `adminAuth` only the admin portal.
// Most actions return HTML fragments; the Help Center is a drawer rendered into
// whatever page the user is already on.
$routes->group('help', static function ($routes) {
    $routes->get('/', 'Help::index');
    $routes->get('search', 'Help::search');
    $routes->get('faq', 'Help::faq');
    $routes->get('category/(:segment)', 'Help::category/$1');
    $routes->get('article/(:segment)', 'Help::article/$1');
    $routes->get('page/(:segment)', 'Help::page/$1');
    $routes->get('tour/status', 'Help::tourStatus');
    $routes->post('tour/complete', 'Help::tourComplete');
    $routes->post('tour/restart', 'Help::tourRestart');
});

// 🧠 Disable Auto Routing
$routes->setAutoRoute(false);
