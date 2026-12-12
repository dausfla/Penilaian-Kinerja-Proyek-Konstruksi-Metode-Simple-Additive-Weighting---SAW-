<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Wajib login (termasuk batas waktu sesi) dan berperan admin.
 */
class AdminFilter extends AuthFilter
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $hasil = parent::before($request, $arguments);
        if ($hasil !== null) {
            return $hasil;
        }

        if (session()->get('user_role') !== 'admin') {
            return redirect()->to(site_url('dashboard'))->with('error', 'Akses ditolak: Hanya peran Admin yang dapat melakukan perubahan data.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        parent::after($request, $response, $arguments);
    }
}
