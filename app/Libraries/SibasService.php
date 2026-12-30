<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

/**
 * Logika inti SIBAS.
 *
 * Aturan inti:
 * - Uang disimpan sebagai INTEGER rupiah (tidak ada float untuk uang).
 * - Setoran menulis setoran + detail_setoran dalam satu transaksi (atomik).
 * - Harga disimpan per baris (harga_saat_transaksi); perubahan harga jenis
 *   sampah tidak mengubah nilai setoran yang sudah ada.
 * - Penarikan dibatasi saldo nasabah = total setoran - total penarikan.
 */
final class SibasService
{
    public function __construct(private BaseConnection $db)
    {
    }

    /**
     * Subtotal satu baris setoran, dibulatkan ke rupiah terdekat.
     */
    public function subtotal(float $beratKg, int $hargaPerKg): int
    {
        if ($beratKg <= 0) {
            throw new InvalidArgumentException('Berat sampah harus lebih dari 0.');
        }

        return (int) round($beratKg * $hargaPerKg);
    }

    /**
     * Simpan satu setoran berisi beberapa baris.
     *
     * @param list<array{jenis_sampah_id: int|string, berat_kg: float|string}> $baris
     *
     * @throws InvalidArgumentException bila validasi gagal (tidak ada apa pun yang tersimpan)
     */
    public function createSetoran(int $nasabahId, int $userId, string $tanggal, array $baris): int
    {
        $baris = $this->normalisasiBaris($baris);

        if ($baris === []) {
            throw new InvalidArgumentException('Minimal ada satu jenis sampah.');
        }

        foreach ($baris as $barisSatuan) {
            if ((int) $barisSatuan['jenis_sampah_id'] <= 0) {
                throw new InvalidArgumentException('Jenis sampah wajib dipilih pada setiap baris.');
            }
            if ((float) $barisSatuan['berat_kg'] <= 0) {
                throw new InvalidArgumentException('Berat sampah harus lebih dari 0.');
            }
        }

        if (! $this->nasabahAda($nasabahId)) {
            throw new InvalidArgumentException('Nasabah tidak ditemukan.');
        }
        if (! $this->tanggalValid($tanggal)) {
            throw new InvalidArgumentException('Tanggal harus format YYYY-MM-DD dan bukan tanggal tidak valid.');
        }

        $harga = $this->hargaMap($baris);
        $detail = [];
        $total = 0;

        foreach ($baris as $barisSatuan) {
            $jenisId = (int) $barisSatuan['jenis_sampah_id'];
            if (! isset($harga[$jenisId])) {
                throw new InvalidArgumentException('Jenis sampah tidak terdaftar.');
            }
            $berat = (float) $barisSatuan['berat_kg'];
            if ($berat <= 0) {
                throw new InvalidArgumentException('Berat sampah harus lebih dari 0.');
            }

            $subtotal = $this->subtotal($berat, $harga[$jenisId]);
            $detail[] = [
                'jenis_sampah_id'        => $jenisId,
                'berat_kg'               => $berat,
                'harga_saat_transaksi'   => $harga[$jenisId],
                'subtotal'               => $subtotal,
            ];
            $total += $subtotal;
        }

        $this->db->transBegin();

        try {
            $this->db->table('setoran')->insert([
                'nasabah_id'  => $nasabahId,
                'user_id'     => $userId,
                'tanggal'     => $tanggal,
                'total_nilai' => $total,
            ]);
            $setoranId = (int) $this->db->insertID();

            foreach ($detail as $baris) {
                $this->db->table('detail_setoran')->insert([
                    'setoran_id'             => $setoranId,
                    'jenis_sampah_id'        => $baris['jenis_sampah_id'],
                    'berat_kg'               => $baris['berat_kg'],
                    'harga_saat_transaksi'   => $baris['harga_saat_transaksi'],
                    'subtotal'               => $baris['subtotal'],
                ]);
            }

            $this->db->transCommit();

            return (int) $setoranId;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Catat penarikan; tolak bila melebihi saldo.
     *
     * @throws InvalidArgumentException bila saldo tidak cukup / input tidak valid
     */
    public function createPenarikan(int $nasabahId, int $userId, string $tanggal, int $jumlah): int
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah penarikan harus lebih dari 0.');
        }
        if (! $this->nasabahAda($nasabahId)) {
            throw new InvalidArgumentException('Nasabah tidak ditemukan.');
        }
        if (! $this->tanggalValid($tanggal)) {
            throw new InvalidArgumentException('Tanggal harus format YYYY-MM-DD dan bukan tanggal tidak valid.');
        }

        $this->db->transBegin();

        try {
            $saldo = $this->saldoNasabah($nasabahId);
            if ($jumlah > $saldo) {
                throw new InvalidArgumentException('Saldo tidak mencukupi. Saldo nasabah: Rp ' . number_format($saldo, 0, ',', '.'));
            }

            $this->db->table('penarikan')->insert([
                'nasabah_id' => $nasabahId,
                'user_id'    => $userId,
                'tanggal'    => $tanggal,
                'jumlah'     => $jumlah,
            ]);
            $id = (int) $this->db->insertID();

            $this->db->transCommit();

            return (int) $id;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Saldo = total setoran - total penarikan, dihitung dari data.
     */
    public function saldoNasabah(int $nasabahId): int
    {
        $row = $this->db->query(
            'SELECT (SELECT IFNULL(SUM(total_nilai), 0) FROM setoran WHERE nasabah_id = ?)
             - (SELECT IFNULL(SUM(jumlah), 0) FROM penarikan WHERE nasabah_id = ?) AS saldo',
            [$nasabahId, $nasabahId],
        )->getRowArray();

        return (int) ($row['saldo'] ?? 0);
    }

    /**
     * @param list<array{jenis_sampah_id: int|string, berat_kg: float|string}> $baris
     *
     * @return array<int, int> id jenis sampah => harga per kg
     */
    private function hargaMap(array $baris): array
    {
        $ids = array_values(array_unique(array_map(static fn (array $b): int => (int) $b['jenis_sampah_id'], $baris)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $rows = $this->db->query(
            "SELECT id, harga_per_kg FROM jenis_sampah WHERE id IN ({$placeholders})",
            $ids,
        )->getResultArray();

        $harga = [];
        foreach ($rows as $row) {
            $harga[(int) $row['id']] = (int) $row['harga_per_kg'];
        }

        return $harga;
    }

    /**
     * @param list<array{jenis_sampah_id: int|string, berat_kg: float|string}> $baris
     *
     * @return list<array{jenis_sampah_id: int, berat_kg: float}>
     */
    private function normalisasiBaris(array $baris): array
    {
        $hasil = [];

        foreach ($baris as $barisSatuan) {
            if (! is_array($barisSatuan)) {
                continue;
            }
            $hasil[] = [
                'jenis_sampah_id' => (int) ($barisSatuan['jenis_sampah_id'] ?? 0),
                'berat_kg'        => (float) ($barisSatuan['berat_kg'] ?? 0),
            ];
        }

        return $hasil;
    }

    private function nasabahAda(int $nasabahId): bool
    {
        return $this->db->table('nasabah')->where('id', $nasabahId)->countAllResults() > 0;
    }

    private function tanggalValid(string $tanggal): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            return false;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $tanggal);

        return $date !== false && $date->format('Y-m-d') === $tanggal;
    }
}