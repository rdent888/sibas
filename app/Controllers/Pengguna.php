<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

final class Pengguna extends BaseController
{
    public function index(): string
    {
        $rows = db_connect()
            ->query('SELECT id, nama, username, role, created_at FROM users ORDER BY id')
            ->getResultArray();

        return view('pengguna/index', ['pengguna' => $rows]);
    }

    public function create(): string
    {
        return view('pengguna/form', ['pengguna' => null, 'errors' => session('errors') ?? []]);
    }

    public function store(): RedirectResponse
    {
        return $this->simpan(null);
    }

    public function edit(int $id): string
    {
        $pengguna = db_connect()->table('users')->where('id', $id)->getRowArray();

        if ($pengguna === null) {
            return redirect()->to('/pengguna')->with('error', 'Pengguna tidak ditemukan.');
        }

        return view('pengguna/form', ['pengguna' => $pengguna, 'errors' => session('errors') ?? []]);
    }

    public function update(int $id): RedirectResponse
    {
        return $this->simpan($id);
    }

    public function delete(int $id): RedirectResponse
    {
        if ($id === $this->userId()) {
            return redirect()->to('/pengguna')->with('error', 'Tidak boleh menghapus akun yang sedang dipakai.');
        }

        $db = db_connect();
        $dipakai = $db->table('setoran')->where('user_id', $id)->countAllResults()
            + $db->table('penarikan')->where('user_id', $id)->countAllResults();

        if ($dipakai > 0) {
            return redirect()->to('/pengguna')->with('error', 'Pengguna tidak bisa dihapus karena memiliki transaksi.');
        }

        $db->table('users')->where('id', $id)->delete();

        return redirect()->to('/pengguna')->with('msg', 'Pengguna dihapus.');
    }

    private function simpan(?int $id): RedirectResponse
    {
        $nama    = trim((string) $this->request->getPost('nama'));
        $username = trim((string) $this->request->getPost('username'));
        $role    = (string) $this->request->getPost('role');
        $password = (string) $this->request->getPost('password');

        $errors = [];

        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors['nama'] = 'Nama wajib diisi, maksimal 100 karakter.';
        }
        if (! preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors['username'] = 'Username 3–30 karakter: huruf, angka, atau garis bawah.';
        }
        if (! in_array($role, ['admin', 'petugas'], true)) {
            $errors['role'] = 'Pilih role admin atau petugas.';
        }
        if ($id === null) {
            if (strlen($password) < 8) {
                $errors['password'] = 'Password minimal 8 karakter.';
            }
        } elseif ($password !== '' && strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter (kosongkan jika tidak diubah).';
        }

        $query = db_connect()->table('users')->where('username', $username);
        if ($id !== null) {
            $query->where('id !=', $id);
        }
        if ($query->countAllResults() > 0) {
            $errors['username'] = 'Username sudah dipakai.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data = [
            'nama'     => $nama,
            'username' => $username,
            'role'     => $role,
        ];

        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($id === null) {
            if ($password === '') {
                return redirect()->back()->withInput()->with('errors', ['password' => 'Password wajib diisi untuk pengguna baru.']);
            }
            db_connect()->table('users')->insert($data);
            $pesan = 'Pengguna berhasil ditambahkan.';
        } else {
            $update = $data;
            if ($password !== '') {
                $update['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            db_connect()->table('users')->where('id', $id)->update($update);
            $pesan = 'Pengguna berhasil diperbarui.';
        }

        return redirect()->to('/pengguna')->with('msg', $pesan);
    }
}