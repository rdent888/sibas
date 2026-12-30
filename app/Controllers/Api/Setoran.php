<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\ApiAuth;
use InvalidArgumentException;

final class Setoran extends \App\Controllers\BaseController
{
    public function store()
    {
        $user = ApiAuth::user();
        if ($user === null) {
            return $this->json(401, ['error' => 'Authentication required.']);
        }

        $data     = $this->inputArray();
        $nasabahId = (int) ($data['nasabah_id'] ?? 0);
        $tanggal   = (string) ($data['tanggal'] ?? '');
        $rows      = $this->normalizeBaris($data['baris'] ?? []);

        try {
            $setoranId = $this->sibas->createSetoran($nasabahId, (int) $user['id'], $tanggal, $rows);
        } catch (InvalidArgumentException $e) {
            return $this->json(422, ['error' => $e->getMessage()]);
        }

        $setoran = db_connect()->table('setoran')->where('id', $setoranId)->get()->getRowArray();
        $detail = db_connect()->query(
            'SELECT d.id, d.jenis_sampah_id, j.nama_jenis, d.berat_kg, d.harga_saat_transaksi, d.subtotal
             FROM detail_setoran d
             JOIN jenis_sampah j ON j.id = d.jenis_sampah_id
             WHERE d.setoran_id = ?
             ORDER BY d.id',
            [$setoranId],
        )->getResultArray();

        return $this->json(201, ['status' => 'ok', 'data' => ['setoran' => $setoran, 'detail' => $detail]]);
    }
}