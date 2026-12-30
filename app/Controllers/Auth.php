<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

final class Auth extends BaseController
{
    public function login(): string
    {
        return view('auth/login', ['error' => session('error')]);
    }

    public function attempt(): RedirectResponse
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->to('/login')->with('error', 'Username dan password wajib diisi.');
        }

        $user = db_connect()->table('users')->where('username', $username)->get()->getRowArray();

        if ($user === null || ! password_verify($password, $user['password'])) {
            return redirect()->to('/login')->with('error', 'Username atau password salah.');
        }

        session()->regenerate();
        session()->set([
            'user_id' => (int) $user['id'],
            'user'    => [
                'id'       => (int) $user['id'],
                'nama'     => (string) $user['nama'],
                'username' => (string) $user['username'],
                'role'     => (string) $user['role'],
            ],
        ]);

        return redirect()->to('/dashboard');
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to('/login')->with('msg', 'Anda telah logout.');
    }
}