<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Rental-affiliate portal — affiliate_admin whose tenant IS a rental affiliate. */
class RentalAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')
            || session()->get('user_role') !== 'affiliate_admin'
            || (int) session()->get('is_rental') !== 1) {
            return redirect()->to(base_url('rental-affiliate/login'))->with('error', 'Please sign in to the Rental Affiliate portal.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
