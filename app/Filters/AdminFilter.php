<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hanya admin yang boleh mengakses halaman/manajemen.
 */
final class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $user = service('session')->get('user');

        if (! is_array($user) || ($user['role'] ?? '') !== 'admin') {
            if ($this->isApi($request)) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['error' => 'Akses hanya untuk admin.']);
            }

            return redirect()->to('/dashboard')->with('error', 'Akses hanya untuk admin.');
        }

        return null;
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