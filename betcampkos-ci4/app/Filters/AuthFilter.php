<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('isLoggedIn')) {
            return redirect()->to('/login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        if (! empty($arguments)) {
            $requiredRole = $arguments[0];
            $userRole = $session->get('role');
            if ($userRole !== $requiredRole) {
                $target = $userRole === 'admin' ? '/pengelola' : '/penghuni';
                return redirect()->to($target)->with('error', 'Akses tidak sesuai dengan peran akun Anda.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No action required
    }
}
