<?php

declare(strict_types=1);

namespace App\Controllers;

use InvalidArgumentException;

final class Penarikan extends BaseController
{
    public function index(): string
    {
        $rows = db_connect()->query(
            'SELECT p.id, p.tanggal, p.jumlah, n.kode_nasabah, n.nama AS nama_nasabah, u.nama AS petugas
             FROM penarikan p
             JOIN nasabah n ON n.id = p.nasabah_id
             JOIN users u ON u.id = p.user_id
             ORDER BY p.id DESC
             LIMIT 100',
        )->getResultArray();

        return view('penarikan/index', ['penarikan' => $rows]);
    }

    public function create(): string
    {
        return view('penarikan/form', $this->formData(null, date('Y-m-d'), null, null));
    }

    public function store()
    {
        $nasabahId = $this->postInt('nasabah_id');
        $jumlah    = (int) $this->request->getPost('jumlah');
        $tanggal   = (string) $this->request->getPost('tanggal');

        if ($nasabahId === null || $tanggal === '') {
            return view('penarikan/form', $this->formData($nasabahId, $tanggal, $jumlah, 'Nasabah dan tanggal wajib dipilih.'));
        }

        try {
            $this->sibas->createPenarikan($nasabahId, $this->userId(), $tanggal, $jumlah);
        } catch (InvalidArgumentException $e) {
            return view('penarikan/form', $this->formData($nasabahId, $tanggal, $jumlah, $e->getMessage()));
        }

        return redirect()->to('/penarikan')->with('msg', 'Penarikan berhasil dicatat.');
    }

    /**
     * @return array{nasabah: list<array<string, mixed>>, tanggalLama: string, jumlahLama: int|null, error: string|null}
     */
    private function formData(?int $nasabahLama, string $tanggalLama, ?int $jumlahLama, ?string $error): array
    {
        $nasabah = db_connect()->query(
            'SELECT n.id, n.kode_nasabah, n.nama,
                    (SELECT IFNULL(SUM(s.total_nilai), 0) FROM setoran s WHERE s.nasabah_id = n.id)
                    - (SELECT IFNULL(SUM(p.jumlah), 0) FROM penarikan p WHERE p.nasabah_id = n.id) AS saldo
             FROM nasabah n
             ORDER BY n.kode_nasabah',
        )->getResultArray();

        return [
            'nasabah'     => $nasabah,
            'tanggalLama' => $tanggalLama,
            'jumlahLama'  => $jumlahLama,
            'error'       => $error,
            'nasabahLama' => $nasabahLama,
        ];
    }

    private function postInt(string $key): ?int
    {
        $value = $this->request->getPost($key);

        return $value === null || $value === '' ? null : (int) $value;
    }
}