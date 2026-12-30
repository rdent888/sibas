<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Wajib login untuk halaman web. Untuk path /api/ mengembalikan JSON 401.
 */
final class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $user = service('session')->get('user');

        if (is_array($user) && isset($user['id'])) {
            return null;
        }

        if ($this->isApi($request)) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Authentication required.']);
        }

        return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ?ResponseInterface
    {
        return null;
    }

    private function isApi(RequestInterface $request): bool
    {
        return str_starts_with($request->getUri()->getPath(), '/api/');
    }
}