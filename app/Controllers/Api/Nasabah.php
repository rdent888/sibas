<?php

declare(strict_types=1);

namespace App\Controllers\Api;

final class Nasabah extends \App\Controllers\BaseController
{
    public function index()
    {
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $builder = db_connect()->table('nasabah');

        if ($q !== '') {
            $builder->like('kode_nasabah', $q)->orLike('nama', $q);
        }

        $rows = $builder->orderBy('kode_nasabah')->limit(200)->get()->getResultArray();

        return $this->json(200, ['status' => 'ok', 'count' => count($rows), 'data' => $rows]);
    }

    public function store()
    {
        $data    = $this->inputArray();
        $kode    = trim((string) ($data['kode_nasabah'] ?? ''));
        $nama    = trim((string) ($data['nama'] ?? ''));
        $alamat  = trim((string) ($data['alamat'] ?? ''));
        $noHp    = trim((string) ($data['no_hp'] ?? ''));

        $errors = [];

        if (mb_strlen($kode) < 3 || mb_strlen($kode) > 20) {
            $errors['kode_nasabah'] = 'Kode nasabah 3–20 karakter.';
        }
        if ($nama === '' || mb_strlen($nama) > 120) {
            $errors['nama'] = 'Nama wajib diisi, maksimal 120 karakter.';
        }
        if ($noHp !== '' && ! preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
            $errors['no_hp'] = 'No HP: hanya angka, spasi, tanda +, panjang 8–20.';
        }

        if ($errors !== []) {
            return $this->json(422, ['error' => 'Validasi gagal', 'details' => $errors]);
        }

        if (db_connect()->table('nasabah')->where('kode_nasabah', $kode)->countAllResults() > 0) {
            return $this->json(409, ['error' => 'Kode nasabah sudah dipakai.']);
        }

        db_connect()->table('nasabah')->insert([
            'kode_nasabah' => $kode,
            'nama'         => $nama,
            'alamat'       => $alamat,
            'no_hp'        => $noHp,
        ]);
        $id = (int) db_connect()->insertID();

        return $this->json(201, ['status' => 'ok', 'data' => ['id' => (int) $id, 'kode_nasabah' => $kode, 'nama' => $nama]]);
    }
}