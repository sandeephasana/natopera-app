<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => \App\Filters\Auth::class,
        'adminAuth'     => \App\Filters\AdminAuth::class,
        'schoolAuth'    => \App\Filters\SchoolAuth::class,
        'affiliateAuth' => \App\Filters\AffiliateAuth::class,
        'rentalAuth'    => \App\Filters\RentalAuth::class,
        'teacherAuth'   => \App\Filters\TeacherAuth::class,
        'studentAuth'   => \App\Filters\StudentAuth::class,
        'parentAuth'    => \App\Filters\ParentAuth::class,
        'subscription'  => \App\Filters\SubscriptionGate::class,
        'featureGate'   => \App\Filters\FeatureGate::class,
        'archivedGate'  => \App\Filters\ArchivedTenantGate::class,
        'defaultView'   => \App\Filters\DefaultViewGate::class,
        // V1.1 — layered bot protection; mapped per-route to POST /register-school only.
        'botprotection' => \App\Filters\BotProtection::class,
        // V1.1-008 — first-login redirect to the setup checklist (dashboard only).
        'setupGate'     => \App\Filters\SetupGate::class,
        // V5.9.620 — remember/restore listing filters across actions (global).
        'listState'     => \App\Filters\ListState::class,
        'schoolTz'      => \App\Filters\SchoolTimezone::class,   // V5.9.624
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            // 'toolbar',  // Debug Toolbar — off (2026-12-20, owner asked: ~4.5 s main-thread freeze after every local page load; never shown in production anyway)
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            'cors',
            // 'honeypot',
            'csrf',
            // 'invalidchars',
            'schoolTz',      // V5.9.624 — school's own timezone, before any controller/service is constructed
            'listState',     // V5.9.620 — only acts on GET <list>?_restore=1
        ],
        'after' => [
            // 'honeypot',
            'secureheaders', // Phase 13 Step 40 — adds X-Frame-Options, X-Content-Type-Options, etc.
            'listState',     // V5.9.620 — remember list filters / restore them on redirects back to the list
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        // Expired School/Affiliate subscriptions are locked to the upgrade page.
        'subscription' => ['before' => ['admin/*']],
        // E012.1: archived organizations are out of service. Runs before the
        // feature gate — an archived tenant is blocked whatever its flags say.
        'archivedGate' => ['before' => ['admin/*', 'teacher/*', 'student/*', 'parent/*']],
        // E012.1: per-tenant feature flags. The filter maps route -> feature key
        // internally (App\Filters\FeatureGate::MAP) and ignores ungoverned routes,
        // so every portal is listed here and self-selects.
        'featureGate'  => ['before' => ['admin/*', 'teacher/*', 'student/*', 'parent/*']],
        // E013.4 §1: a user's DEFAULT saved view decides where a bare visit to
        // its module lands. Listed per-route rather than admin/* so it costs one
        // query on six screens instead of on every admin request; the filter
        // itself only acts on a GET with no query string, so it cannot loop.
        'defaultView'  => ['before' => [
            'admin/students', 'admin/school-attendance', 'admin/invoices',
            'admin/products', 'admin/school-events', 'admin/task-center',
        ]],
    ];
}
