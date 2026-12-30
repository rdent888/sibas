<?php

declare(strict_types=1);

namespace App\Controllers\Api;

final class Rekap extends \App\Controllers\BaseController
{
    public function index()
    {
        $bulan = $this->request->getGet('bulan');
        $bulan = is_string($bulan) && $bulan !== '' ? $bulan : null;

        $nasabahId = $this->request->getGet('nasabah_id');
        $nasabahId = $nasabahId !== null && $nasabahId !== '' ? (int) $nasabahId : null;

        $jenisId = $this->request->getGet('jenis_sampah_id');
        $jenisId = $jenisId !== null && $jenisId !== '' ? (int) $jenisId : null;

        return $this->json(200, [
            'status' => 'ok',
            'data'   => $this->rekap->get($bulan, $nasabahId, $jenisId),
        ]);
    }
}