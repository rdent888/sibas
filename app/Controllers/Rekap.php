<?php

declare(strict_types=1);

namespace App\Controllers;

final class Rekap extends BaseController
{
    public function index(): string
    {
        $bulan = $this->request->getGet('bulan');
        $bulan = is_string($bulan) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1 ? $bulan : null;

        $nasabahId = $this->request->getGet('nasabah_id');
        $nasabahId = $nasabahId !== null && $nasabahId !== '' ? (int) $nasabahId : null;

        $jenisId = $this->request->getGet('jenis_sampah_id');
        $jenisId = $jenisId !== null && $jenisId !== '' ? (int) $jenisId : null;

        if ($nasabahId !== null && ! $this->exists('nasabah', $nasabahId)) {
            $nasabahId = null;
        }
        if ($jenisId !== null && ! $this->exists('jenis_sampah', $jenisId)) {
            $jenisId = null;
        }

        $data = $this->rekap->get($bulan, $nasabahId, $jenisId);

        $db = db_connect();
        $data['pilihanNasabah'] = $db->table('nasabah')->orderBy('kode_nasabah')->get()->getResultArray();
        $data['pilihanJenis']   = $db->table('jenis_sampah')->orderBy('nama_jenis')->get()->getResultArray();
        $data['bulanPilihan']   = daftar_bulan(13);

        return view('rekap/index', $data);
    }

    private function exists(string $table, int $id): bool
    {
        return db_connect()->table($table)->where('id', $id)->countAllResults() > 0;
    }
}