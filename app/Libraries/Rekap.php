<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Enam Rekap/laporan: semua angka dihitung dari tabel setoran/detail_setoran/
 * penarikan, bukan diinput manual.
 *
 * Semantik filter:
 * - bulan (YYYY-MM) memfilter setoran dan penarikan pada periode tersebut.
 * - nasabah_id memfilter baik setoran maupun penarikan.
 * - jenis_sampah_id hanya memfilter rincian per jenis (satu setoran bisa
 *   memuat beberapa jenis), sehingga total periode tetap valid.
 */
final class Rekap
{
    public function __construct(private BaseConnection $db)
    {
    }

    /**
     * @return array{
     *   filter: array{bulan: ?string, nasabah_id: ?int, jenis_sampah_id: ?int},
     *   periode: array{total_setoran: int, total_penarikan: int, selisih: int, jumlah_setoran: int, jumlah_penarikan: int},
     *   saldo_terkini: int,
     *   per_jenis: list<array{id: int, nama_jenis: string, satuan: string, berat_kg: float, nilai: int}>,
     *   per_nasabah: list<array{id: int, kode_nasabah: string, nama: string, total_setoran: int, jumlah_setoran: int, total_penarikan: int, jumlah_penarikan: int, saldo_terkini: int}>
     * }
     */
    public function get(?string $bulan, ?int $nasabahId, ?int $jenisSampahId): array
    {
        $bulan = $this->normalisasiBulan($bulan);

        $whereSetoran = 'WHERE 1 = 1';
        $params = [];
        if ($bulan !== null) {
            $whereSetoran .= ' AND substr(tanggal, 1, 7) = ?';
            $params[] = $bulan;
        }
        if ($nasabahId !== null) {
            $whereSetoran .= ' AND nasabah_id = ?';
            $params[] = $nasabahId;
        }

        $wherePenarikan = 'WHERE 1 = 1';
        $paramsPenarikan = [];
        if ($bulan !== null) {
            $wherePenarikan .= ' AND substr(tanggal, 1, 7) = ?';
            $paramsPenarikan[] = $bulan;
        }
        if ($nasabahId !== null) {
            $wherePenarikan .= ' AND nasabah_id = ?';
            $paramsPenarikan[] = $nasabahId;
        }

        $setoran = $this->db->query(
            "SELECT COALESCE(SUM(total_nilai), 0) AS total, COUNT(*) AS jumlah FROM setoran {$whereSetoran}",
            $params,
        )->getRowArray();

        $penarikan = $this->db->query(
            "SELECT COALESCE(SUM(jumlah), 0) AS total, COUNT(*) AS jumlah FROM penarikan {$wherePenarikan}",
            $paramsPenarikan,
        )->getRowArray();

        $totalSetoran = (int) ($setoran['total'] ?? 0);
        $totalPenarikan = (int) ($penarikan['total'] ?? 0);

        $saldoTerkini = (int) $this->db->query(
            'SELECT (SELECT IFNULL(SUM(total_nilai), 0) FROM setoran) - (SELECT IFNULL(SUM(jumlah), 0) FROM penarikan) AS saldo',
        )->getRowArray()['saldo'];

        $perJenis = $this->perJenis($bulan, $nasabahId, $jenisSampahId);

        return [
            'filter' => [
                'bulan'              => $bulan,
                'nasabah_id'         => $nasabahId,
                'jenis_sampah_id'    => $jenisSampahId,
            ],
            'periode' => [
                'total_setoran'     => $totalSetoran,
                'total_penarikan'   => $totalPenarikan,
                'selisih'           => $totalSetoran - $totalPenarikan,
                'jumlah_setoran'    => (int) ($setoran['jumlah'] ?? 0),
                'jumlah_penarikan'  => (int) ($penarikan['jumlah'] ?? 0),
            ],
            'saldo_terkini' => $saldoTerkini,
            'per_jenis'    => $perJenis,
            'per_nasabah'  => $this->perNasabah($bulan, $nasabahId),
        ];
    }

    /**
     * @return list<array{id: int, nama_jenis: string, satuan: string, berat_kg: float, nilai: int}>
     */
    private function perJenis(?string $bulan, ?int $nasabahId, ?int $jenisSampahId): array
    {
        $sql = 'SELECT j.id, j.nama_jenis, j.satuan,
                       SUM(d.berat_kg) AS berat_kg, SUM(d.subtotal) AS nilai
                FROM detail_setoran d
                JOIN setoran s ON s.id = d.setoran_id
                JOIN jenis_sampah j ON j.id = d.jenis_sampah_id
                WHERE 1 = 1';
        $params = [];

        if ($bulan !== null) {
            $sql .= ' AND substr(s.tanggal, 1, 7) = ?';
            $params[] = $bulan;
        }
        if ($nasabahId !== null) {
            $sql .= ' AND s.nasabah_id = ?';
            $params[] = $nasabahId;
        }
        if ($jenisSampahId !== null) {
            $sql .= ' AND d.jenis_sampah_id = ?';
            $params[] = $jenisSampahId;
        }

        $sql .= ' GROUP BY j.id, j.nama_jenis, j.satuan ORDER BY nilai DESC';

        $rows = $this->db->query($sql, $params)->getResultArray();

        return array_map(static fn (array $r): array => [
            'id'          => (int) $r['id'],
            'nama_jenis'  => (string) $r['nama_jenis'],
            'satuan'      => (string) $r['satuan'],
            'berat_kg'    => (float) $r['berat_kg'],
            'nilai'       => (int) $r['nilai'],
        ], $rows);
    }

    /**
     * @return list<array{id: int, kode_nasabah: string, nama: string, total_setoran: int, jumlah_setoran: int, total_penarikan: int, jumlah_penarikan: int, saldo_terkini: int}>
     */
    private function perNasabah(?string $bulan, ?int $nasabahId): array
    {
        $daftar = $this->db->query(
            $nasabahId !== null ? 'SELECT id, kode_nasabah, nama FROM nasabah WHERE id = ? ORDER BY kode_nasabah' : 'SELECT id, kode_nasabah, nama FROM nasabah ORDER BY kode_nasabah',
            $nasabahId !== null ? [$nasabahId] : [],
        )->getResultArray();

        $params = [];
        $whereBulan = '';
        if ($bulan !== null) {
            $whereBulan = ' AND substr(tanggal, 1, 7) = ?';
            $params[] = $bulan;
        }

        $setoran = $this->db->query(
            "SELECT nasabah_id, SUM(total_nilai) AS total, COUNT(*) AS jumlah FROM setoran WHERE 1 = 1{$whereBulan} GROUP BY nasabah_id",
            $params,
        )->getResultArray();

        $paramsPenarikan = [];
        $whereBulanPenarikan = '';
        if ($bulan !== null) {
            $whereBulanPenarikan = ' AND substr(tanggal, 1, 7) = ?';
            $paramsPenarikan[] = $bulan;
        }

        $penarikan = $this->db->query(
            "SELECT nasabah_id, SUM(jumlah) AS total, COUNT(*) AS jumlah FROM penarikan WHERE 1 = 1{$whereBulanPenarikan} GROUP BY nasabah_id",
            $paramsPenarikan,
        )->getResultArray();

        $setoranSemua = $this->db->query('SELECT nasabah_id, SUM(total_nilai) AS total FROM setoran GROUP BY nasabah_id')->getResultArray();
        $penarikanSemua = $this->db->query('SELECT nasabah_id, SUM(jumlah) AS total FROM penarikan GROUP BY nasabah_id')->getResultArray();

        $totalSetoran = [];
        foreach ($setoran as $r) {
            $totalSetoran[(int) $r['nasabah_id']] = [(int) $r['total'], (int) $r['jumlah']];
        }
        $totalPenarikan = [];
        foreach ($penarikan as $r) {
            $totalPenarikan[(int) $r['nasabah_id']] = [(int) $r['total'], (int) $r['jumlah']];
        }

        $saldoTerkini = [];
        foreach ($setoranSemua as $r) {
            $saldoTerkini[(int) $r['nasabah_id']] = (int) $r['total'];
        }
        foreach ($penarikanSemua as $r) {
            $id = (int) $r['nasabah_id'];
            $saldoTerkini[$id] = ($saldoTerkini[$id] ?? 0) - (int) $r['total'];
        }

        $hasil = [];
        foreach ($daftar as $n) {
            $id = (int) $n['id'];
            $hasil[] = [
                'id'                 => $id,
                'kode_nasabah'       => (string) $n['kode_nasabah'],
                'nama'               => (string) $n['nama'],
                'total_setoran'      => $totalSetoran[$id][0] ?? 0,
                'jumlah_setoran'     => $totalSetoran[$id][1] ?? 0,
                'total_penarikan'    => $totalPenarikan[$id][0] ?? 0,
                'jumlah_penarikan'   => $totalPenarikan[$id][1] ?? 0,
                'saldo_terkini'      => $saldoTerkini[$id] ?? 0,
            ];
        }

        return $hasil;
    }

    private function normalisasiBulan(?string $bulan): ?string
    {
        if ($bulan === null || $bulan === '') {
            return null;
        }

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            return null;
        }

        return $bulan;
    }
}