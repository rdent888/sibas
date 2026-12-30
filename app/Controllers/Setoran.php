<?php

declare(strict_types=1);

namespace App\Controllers;

use InvalidArgumentException;

final class Setoran extends BaseController
{
    public function index(): string
    {
        $rows = db_connect()->query(
            'SELECT s.id, s.tanggal, s.total_nilai, n.kode_nasabah, n.nama AS nama_nasabah, u.nama AS petugas
             FROM setoran s
             JOIN nasabah n ON n.id = s.nasabah_id
             JOIN users u ON u.id = s.user_id
             ORDER BY s.id DESC
             LIMIT 100',
        )->getResultArray();

        return view('setoran/index', ['setoran' => $rows]);
    }

    public function create(): string
    {
        return view('setoran/form', $this->formData([], null, date('Y-m-d'), null));
    }

    public function store()
    {
        $payload = $this->request->getPost('baris');
        $ids = is_array($payload) ? ($payload['jenis_sampah_id'] ?? []) : [];
        $berat = is_array($payload) ? ($payload['berat_kg'] ?? []) : [];

        $rows = [];
        foreach ($ids as $i => $jenisId) {
            $beratKg = isset($berat[$i]) ? (string) $berat[$i] : '';

            if (trim((string) $jenisId) === '' && trim($beratKg) === '') {
                continue;
            }

            $rows[] = ['jenis_sampah_id' => $jenisId, 'berat_kg' => $beratKg];
        }

        if ($rows === []) {
            return view('setoran/form', $this->formData([], $this->postInt('nasabah_id'), (string) $this->request->getPost('tanggal'), 'Tambahkan minimal satu jenis sampah dengan berat lebih dari 0.'));
        }

        foreach ($rows as $row) {
            if ((int) $row['jenis_sampah_id'] > 0 && (float) $row['berat_kg'] <= 0) {
                return view('setoran/form', $this->formData($rows, $this->postInt('nasabah_id'), (string) $this->request->getPost('tanggal'), 'Berat sampah harus lebih dari 0.'));
            }
        }

        $nasabahId = $this->postInt('nasabah_id');
        $tanggal   = (string) $this->request->getPost('tanggal');

        if ($nasabahId === null || $tanggal === '') {
            return view('setoran/form', $this->formData($rows, $nasabahId, $tanggal, 'Nasabah dan tanggal wajib dipilih.'));
        }

        try {
            $setoranId = $this->sibas->createSetoran($nasabahId, $this->userId(), $tanggal, $rows);
        } catch (InvalidArgumentException $e) {
            return view('setoran/form', $this->formData($rows, $nasabahId, $tanggal, $e->getMessage()));
        }

        return redirect()->to('/setoran/' . $setoranId)->with('msg', 'Setoran berhasil dicatat.');
    }

    public function show(int $id): string
    {
        $setoran = db_connect()->query(
            'SELECT s.id, s.tanggal, s.total_nilai, n.kode_nasabah, n.nama AS nama_nasabah, u.nama AS petugas
             FROM setoran s
             JOIN nasabah n ON n.id = s.nasabah_id
             JOIN users u ON u.id = s.user_id
             WHERE s.id = ?',
            [$id],
        )->getRowArray();

        if ($setoran === null) {
            return redirect()->to('/setoran')->with('error', 'Setoran tidak ditemukan.');
        }

        $detail = db_connect()->query(
            'SELECT d.berat_kg, d.harga_saat_transaksi, d.subtotal, j.nama_jenis, j.satuan
             FROM detail_setoran d
             JOIN jenis_sampah j ON j.id = d.jenis_sampah_id
             WHERE d.setoran_id = ?
             ORDER BY d.id',
            [$id],
        )->getResultArray();

        return view('setoran/show', ['setoran' => $setoran, 'detail' => $detail]);
    }

    /**
     * @param list<array{jenis_sampah_id: int|string, berat_kg: string}> $baris
     *
     * @return array{nasabah: list<array<string, mixed>>, jenis: list<array<string, mixed>>, baris: list<array<string, mixed>>, nasabahLama: int|null, tanggalLama: string, error: string|null}
     */
    private function formData(array $baris, ?int $nasabahLama, string $tanggalLama, ?string $error): array
    {
        return [
            'nasabah'      => db_connect()->table('nasabah')->orderBy('kode_nasabah')->get()->getResultArray(),
            'jenis'        => db_connect()->table('jenis_sampah')->orderBy('nama_jenis')->get()->getResultArray(),
            'baris'        => $baris,
            'nasabahLama'  => $nasabahLama,
            'tanggalLama'  => $tanggalLama,
            'error'        => $error,
        ];
    }

    private function postInt(string $key): ?int
    {
        $value = $this->request->getPost($key);

        return $value === null || $value === '' ? null : (int) $value;
    }
}