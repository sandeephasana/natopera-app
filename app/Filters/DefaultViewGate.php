<?php

namespace App\Filters;

use App\Services\SavedViewService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Default Saved View — E013.4 §1.
 *
 * "Set default" is only a feature if opening the module actually lands on that
 * view. Rather than teach six controllers the same trick, this runs before them
 * and redirects a BARE visit to the module's own filtered URL. The module keeps
 * owning its filtering; this only chooses the starting URL.
 *
 * It fires only when the request has NO query string at all, which is what makes
 * it loop-safe: the redirect target always carries the view's filters, so the
 * second request is never bare. Every "clear filters" control in the app links
 * with explicit params, and the views bar's own "Show all" passes ?views=off —
 * a key no module reads and the whitelist never stores, so it means exactly
 * "give me this list unfiltered" and nothing else.
 */
class DefaultViewGate implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Only ever redirect a plain top-level GET of the list itself.
        if ($request->getMethod() !== 'GET' || $request->getGet() !== []) {
            return;
        }
        if (!$request instanceof \CodeIgniter\HTTP\IncomingRequest) {
            return;
        }

        $tenantId = (int) session()->get('tenant_id');
        $userId   = (int) session()->get('user_id');
        if ($tenantId <= 0 || $userId <= 0) {
            return;
        }

        // Match the path against the module map, so a module is opted in purely
        // by being declared in SavedViewService::MODULES.
        $path   = trim($request->getUri()->getPath(), '/');
        $module = null;
        foreach (SavedViewService::MODULES as $key => $cfg) {
            if ($path === trim($cfg['route'], '/')) {
                $module = $key;
                break;
            }
        }
        if ($module === null) {
            return;
        }

        $default = (new SavedViewService($tenantId, $userId))->defaultFor($module);
        if (!$default) {
            return;
        }

        return redirect()->to($default['url']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
