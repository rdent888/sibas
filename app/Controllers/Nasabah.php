<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

final class Nasabah extends BaseController
{
    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('nasabah');

        if ($q !== '') {
            $builder->like('kode_nasabah', $q)->orLike('nama', $q);
        }

        $rows = $builder->orderBy('kode_nasabah')->limit(300)->get()->getResultArray();

        return view('nasabah/index', ['nasabah' => $rows, 'q' => $q]);
    }

    public function create(): string
    {
        return view('nasabah/form', ['nasabah' => null, 'errors' => session('errors') ?? []]);
    }

    public function store(): RedirectResponse
    {
        return $this->simpan(null);
    }

    public function edit(int $id): string
    {
        $row = db_connect()->table('nasabah')->where('id', $id)->getRowArray();

        if ($row === null) {
            return redirect()->to('/nasabah')->with('error', 'Nasabah tidak ditemukan.');
        }

        return view('nasabah/form', ['nasabah' => $row, 'errors' => session('errors') ?? []]);
    }

    public function update(int $id): RedirectResponse
    {
        return $this->simpan($id);
    }

    public function delete(int $id): RedirectResponse
    {
        $db = db_connect();
        $dipakai = $db->table('setoran')->where('nasabah_id', $id)->countAllResults()
            + $db->table('penarikan')->where('nasabah_id', $id)->countAllResults();

        if ($dipakai > 0) {
            return redirect()->to('/nasabah')->with('error', 'Nasabah tidak bisa dihapus karena memiliki setoran atau penarikan.');
        }

        $db->table('nasabah')->where('id', $id)->delete();

        return redirect()->to('/nasabah')->with('msg', 'Nasabah dihapus.');
    }

    private function simpan(?int $id): RedirectResponse
    {
        $kode   = trim((string) $this->request->getPost('kode_nasabah'));
        $nama   = trim((string) $this->request->getPost('nama'));
        $alamat = trim((string) $this->request->getPost('alamat'));
        $noHp   = trim((string) $this->request->getPost('no_hp'));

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
        if (mb_strlen($alamat) > 255) {
            $errors['alamat'] = 'Alamat maksimal 255 karakter.';
        }

        $db = db_connect();
        $query = $db->table('nasabah')->where('kode_nasabah', $kode);
        if ($id !== null) {
            $query->where('id !=', $id);
        }
        if ($query->countAllResults() > 0) {
            $errors['kode_nasabah'] = 'Kode nasabah sudah dipakai.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data = [
            'kode_nasabah' => $kode,
            'nama'         => $nama,
            'alamat'       => $alamat,
            'no_hp'        => $noHp,
        ];

        if ($id === null) {
            $db->table('nasabah')->insert($data);
            $pesan = 'Nasabah berhasil ditambahkan.';
        } else {
            $db->table('nasabah')->where('id', $id)->update($data);
            $pesan = 'Nasabah berhasil diperbarui.';
        }

        return redirect()->to('/nasabah')->with('msg', $pesan);
    }
}