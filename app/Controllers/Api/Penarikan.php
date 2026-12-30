<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\ApiAuth;
use InvalidArgumentException;

final class Penarikan extends \App\Controllers\BaseController
{
    public function store()
    {
        $user = ApiAuth::user();
        if ($user === null) {
            return $this->json(401, ['error' => 'Authentication required.']);
        }

        $data      = $this->inputArray();
        $nasabahId = (int) ($data['nasabah_id'] ?? 0);
        $tanggal   = (string) ($data['tanggal'] ?? '');
        $jumlah    = (int) ($data['jumlah'] ?? 0);

        try {
            $id = $this->sibas->createPenarikan($nasabahId, (int) $user['id'], $tanggal, $jumlah);
        } catch (InvalidArgumentException $e) {
            return $this->json(422, ['error' => $e->getMessage()]);
        }

        $penarikan = db_connect()->table('penarikan')->where('id', $id)->get()->getRowArray();

        return $this->json(201, ['status' => 'ok', 'data' => $penarikan]);
    }
}