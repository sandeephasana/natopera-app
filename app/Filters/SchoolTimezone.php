<?php

namespace App\Filters;

use App\Libraries\SchoolClock;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * V5.9.624 — put the request on the school's clock BEFORE the controller is built.
 *
 * Controllers create their services in __construct() (ClassService and
 * SemesterService read "today" right there), and CodeIgniter runs __construct()
 * before BaseController::initController(). The timezone used to be applied only
 * in initController, so those services worked out Active / Upcoming / Completed
 * on the server's default zone instead of the school's. Global "before" filters
 * run earlier than both, which is why this lives here.
 */
class SchoolTimezone implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        SchoolClock::applyFromSession();
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
