<?php

declare(strict_types=1);

namespace App\Controllers\Api;

final class JenisSampah extends \App\Controllers\BaseController
{
    public function index()
    {
        $rows = db_connect()
            ->query('SELECT id, nama_jenis, satuan, harga_per_kg FROM jenis_sampah ORDER BY nama_jenis')
            ->getResultArray();

        return $this->json(200, ['status' => 'ok', 'count' => count($rows), 'data' => $rows]);
    }
}