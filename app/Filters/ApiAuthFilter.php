<?php

declare(strict_types=1);

namespace App\Filters;

use App\Libraries\ApiAuth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Autentikasi API Bearer token (lihat POST /api/login).
 */
final class ApiAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $header = $request->getHeaderLine('Authorization');

        if (! str_starts_with($header, 'Bearer ')) {
            return $this->unauthorized();
        }

        $token = substr($header, 7);
        $hash = hash('sha256', $token);
        $row = db_connect()->query(
            'SELECT u.id, u.nama, u.username, u.role
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.expires_at > ?',
            [$hash, date('Y-m-d H:i:s')],
        )->getRowArray();

        if ($row === null) {
            return $this->unauthorized();
        }

        ApiAuth::$user = $row;

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ?ResponseInterface
    {
        ApiAuth::$user = null;

        return null;
    }

    private function unauthorized(): ResponseInterface
    {
        return service('response')
            ->setStatusCode(401)
            ->setJSON(['error' => 'Token tidak valid atau kedaluwarsa.']);
    }
}