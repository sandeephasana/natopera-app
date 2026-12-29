<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    protected $helpers = ['form', 'url', 'time', 'help'];

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // 'help' provides help_button()/help_field() to every view (V1.1 Phase 4).
        $this->helpers = ['form', 'url', 'permission', 'time', 'help'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // V1.2.000 — background (AJAX) requests must never age flash messages that are meant for the next
        // page view. CodeIgniter flips flashdata new → old → gone on EVERY request, so a poll (celebrations,
        // bell count, help-tour status…) that lands between an action's redirect and its landing page used to
        // silently eat "Payment approved…" / "Student added…" messages (race seen in the readiness audit).
        // Applies only when the browser already carries a session cookie (routes without an auth filter, such
        // as /help/*, have no session running at this point and would otherwise start one later and age the
        // flash). Cookie-less clients never get a session created here. Page requests are unaffected.
        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest && $request->isAJAX()) {
            $cookieName = (string) (config('Session')->cookieName ?? 'ci_session');
            if ($request->getCookie($cookieName) !== null) {
                $keep = array_values(array_filter(['success', 'error', 'errors', 'info', 'warning', 'message', 'celebrate_public'],
                    static fn ($k) => session()->has($k)));
                if ($keep) {
                    session()->keepFlashdata($keep);
                }
            }
        }

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
        
        // V5.7.018 — run each signed-in request in the school's own timezone (nato_tenants.timezone),
        // e.g. America/Chicago for Texas schools, instead of the global America/New_York default.
        // Only reads an already-running session (auth filters start it); never starts one here.
        $this->applyTenantTimezone();

        // Keep MySQL's session timezone aligned with PHP's timezone (DST-aware:
        // the current UTC offset of the zone), also for requests with no school.
        \App\Libraries\SchoolClock::syncDatabase();
    }

    /**
     * Switch PHP + MySQL to the signed-in school's configured zone.
     * V5.9.624 — the work is in SchoolClock and normally already done by the
     * global SchoolTimezone filter (before the controller was constructed); this
     * call covers a session that only became available afterwards. Falls back
     * silently to Config\App::$appTimezone when there is no tenant or the value is invalid.
     */
    protected function applyTenantTimezone(): void
    {
        \App\Libraries\SchoolClock::applyFromSession();
    }
}
