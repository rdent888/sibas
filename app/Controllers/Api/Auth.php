<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\ApiAuth;

final class Auth extends \App\Controllers\BaseController
{
    public function login()
    {
        $data    = $this->inputArray();
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($username === '' || $password === '') {
            return $this->json(422, ['error' => 'Username dan password wajib diisi.']);
        }

        $user = db_connect()->table('users')->where('username', $username)->get()->getRowArray();

        if ($user === null || ! password_verify($password, $user['password'])) {
            return $this->json(401, ['error' => 'Kredensial tidak valid.']);
        }

        $token = bin2hex(random_bytes(32));

        db_connect()->table('api_tokens')->insert([
            'user_id'    => (int) $user['id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ]);

        return $this->json(200, [
            'status'     => 'ok',
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => 86400,
            'user'       => [
                'id'       => (int) $user['id'],
                'nama'     => (string) $user['nama'],
                'username' => (string) $user['username'],
                'role'     => (string) $user['role'],
            ],
        ]);
    }
}