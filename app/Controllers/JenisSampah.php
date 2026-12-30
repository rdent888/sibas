<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

final class JenisSampah extends BaseController
{
    public function index(): string
    {
        $rows = db_connect()->query(
            'SELECT j.id, j.nama_jenis, j.satuan, j.harga_per_kg,
                    COALESCE(SUM(d.berat_kg), 0) AS total_berat,
                    COALESCE(SUM(d.subtotal), 0) AS total_nilai,
                    COUNT(DISTINCT d.setoran_id) AS jumlah_setoran
             FROM jenis_sampah j
             LEFT JOIN detail_setoran d ON d.jenis_sampah_id = j.id
             GROUP BY j.id, j.nama_jenis, j.satuan, j.harga_per_kg
             ORDER BY j.nama_jenis',
        )->getResultArray();

        return view('jenis/index', ['jenis' => $rows]);
    }

    public function create(): string
    {
        return view('jenis/form', ['jenis' => null, 'errors' => session('errors') ?? [], 'riwayat' => []]);
    }

    public function store(): RedirectResponse
    {
        return $this->simpan(null);
    }

    public function edit(int $id): string
    {
        $jenis = db_connect()->table('jenis_sampah')->where('id', $id)->getRowArray();

        if ($jenis === null) {
            return redirect()->to('/jenis-sampah')->with('error', 'Jenis sampah tidak ditemukan.');
        }

        $riwayat = db_connect()->query(
            'SELECT r.harga_per_kg, r.dibuat_at, u.nama AS oleh
             FROM riwayat_harga r
             LEFT JOIN users u ON u.id = r.dibuat_oleh
             WHERE r.jenis_sampah_id = ?
             ORDER BY r.id DESC',
            [$id],
        )->getResultArray();

        return view('jenis/form', ['jenis' => $jenis, 'errors' => session('errors') ?? [], 'riwayat' => $riwayat]);
    }

    public function update(int $id): RedirectResponse
    {
        return $this->simpan($id);
    }

    public function delete(int $id): RedirectResponse
    {
        $db = db_connect();

        $dipakai = $db->table('detail_setoran')->where('jenis_sampah_id', $id)->countAllResults();
        if ($dipakai > 0) {
            return redirect()->to('/jenis-sampah')->with('error', 'Jenis sampah tidak bisa dihapus karena sudah dipakai dalam setoran.');
        }

        $db->table('riwayat_harga')->where('jenis_sampah_id', $id)->delete();
        $db->table('jenis_sampah')->where('id', $id)->delete();

        return redirect()->to('/jenis-sampah')->with('msg', 'Jenis sampah dihapus.');
    }

    private function simpan(?int $id): RedirectResponse
    {
        $nama  = trim((string) $this->request->getPost('nama_jenis'));
        $satuan = trim((string) $this->request->getPost('satuan'));
        $harga = (int) $this->request->getPost('harga_per_kg');

        $errors = [];

        if ($nama === '' || mb_strlen($nama) > 80) {
            $errors['nama_jenis'] = 'Nama jenis wajib diisi, maksimal 80 karakter.';
        }
        if ($satuan === '' || mb_strlen($satuan) > 20) {
            $errors['satuan'] = 'Satuan wajib diisi, maksimal 20 karakter.';
        }
        if ($harga < 0) {
            $errors['harga_per_kg'] = 'Harga per kg tidak boleh negatif.';
        }

        $db = db_connect();
        $query = $db->table('jenis_sampah')->where('nama_jenis', $nama);
        if ($id !== null) {
            $query->where('id !=', $id);
        }
        if ($query->countAllResults() > 0) {
            $errors['nama_jenis'] = 'Nama jenis sampah sudah dipakai.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data = [
            'nama_jenis'   => $nama,
            'satuan'       => $satuan,
            'harga_per_kg' => $harga,
        ];

        if ($id === null) {
            $db->table('jenis_sampah')->insert($data);
            $jenisId = (int) $db->insertID();
            $db->table('riwayat_harga')->insert([
                'jenis_sampah_id' => $jenisId,
                'harga_per_kg'    => $harga,
                'dibuat_oleh'     => $this->userId(),
                'dibuat_at'       => date('Y-m-d H:i:s'),
            ]);
            $pesan = 'Jenis sampah berhasil ditambahkan.';
        } else {
            $lama = $db->table('jenis_sampah')->where('id', $id)->getRowArray();
            $db->table('jenis_sampah')->where('id', $id)->update($data);

            if ((int) $lama['harga_per_kg'] !== $harga) {
                // Harga baru hanya berlaku untuk transaksi baru; setoran lama
                // tetap memakai harga_saat_transaksi di detail_setoran.
                $db->table('riwayat_harga')->insert([
                    'jenis_sampah_id' => $id,
                    'harga_per_kg'    => $harga,
                    'dibuat_oleh'     => $this->userId(),
                    'dibuat_at'       => date('Y-m-d H:i:s'),
                ]);
            }

            $pesan = 'Jenis sampah berhasil diperbarui.';
        }

        return redirect()->to('/jenis-sampah')->with('msg', $pesan);
    }
}