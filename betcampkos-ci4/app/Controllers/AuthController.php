<?php

namespace App\Controllers;

use App\Models\KostSettingModel;
use App\Models\TenantModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function splash()
    {
        $settings = (new KostSettingModel())->getSettings();
        return view('auth/splash', [
            'pageTitle' => 'Selamat Datang',
            'settings'  => $settings,
            'role'      => session()->get('role'),
        ]);
    }

    public function loginForm()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to(session()->get('role') === 'admin' ? '/pengelola' : '/penghuni');
        }

        $settings = (new KostSettingModel())->getSettings();
        return view('auth/login', [
            'pageTitle' => 'Masuk Akun',
            'settings'  => $settings,
        ]);
    }

    public function attemptLogin()
    {
        $identifier = trim((string) $this->request->getPost('identifier'));
        $password   = (string) $this->request->getPost('password');

        if ($identifier === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Email / No. HP dan kata sandi wajib diisi.');
        }

        $userModel  = new UserModel();
        $lowerEmail = mb_strtolower($identifier);
        $user       = $userModel->where('email', $lowerEmail)->first();

        if (! $user) {
            $digits = preg_replace('/\D+/', '', $identifier);
            if ($digits !== '') {
                $candidates = $userModel->findAll();
                foreach ($candidates as $cand) {
                    $candDigits = preg_replace('/\D+/', '', (string) ($cand['phone'] ?? ''));
                    if ($candDigits !== '' && $candDigits === $digits) {
                        $user = $cand;
                        break;
                    }
                }
            }
        }

        if (! $user || ! password_verify($password, (string) $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Email/No. HP atau kata sandi salah.');
        }

        return $this->establishSession($user);
    }


    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari akun Betcamp Kost.');
    }

    private function establishSession(array $user)
    {
        $tenantModel = new TenantModel();
        $tenant      = null;

        if ($user['role'] === 'tenant') {
            $tenant = $tenantModel->where('user_id', $user['id'])->first()
                ?? $tenantModel->where('email', $user['email'])->first();
        }

        session()->regenerate();
        session()->set([
            'isLoggedIn'  => true,
            'userId'      => (int) $user['id'],
            'email'       => $user['email'],
            'displayName' => $user['display_name'],
            'role'        => $user['role'],
            'tenantId'    => $tenant ? (int) $tenant['id'] : null,
        ]);

        if ($user['role'] === 'admin') {
            return redirect()->to('/pengelola')->with('success', 'Selamat datang kembali, ' . $user['display_name'] . '.');
        }

        return redirect()->to('/penghuni')->with('success', 'Selamat datang, ' . $user['display_name'] . '.');
    }
}
