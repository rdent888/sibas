<?php

declare(strict_types=1);

namespace App\Controllers;

final class Dashboard extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        $bulanIni = date('Y-m');

        $jumlahNasabah = (int) $db->table('nasabah')->countAllResults();
        $jumlahSetoran = (int) $db->table('setoran')->countAllResults();
        $jumlahPenarikan = (int) $db->table('penarikan')->countAllResults();

        $bulan = $db->query(
            'SELECT
                (SELECT IFNULL(SUM(total_nilai), 0) FROM setoran WHERE substr(tanggal, 1, 7) = ?) AS setoran,
                (SELECT IFNULL(SUM(jumlah), 0) FROM penarikan WHERE substr(tanggal, 1, 7) = ?) AS penarikan,
                (SELECT IFNULL(SUM(d.berat_kg), 0) FROM detail_setoran d
                   JOIN setoran s ON s.id = d.setoran_id
                  WHERE substr(s.tanggal, 1, 7) = ?) AS berat',
            [$bulanIni, $bulanIni, $bulanIni],
        )->getRowArray();

        $saldo = (int) $db->query(
            'SELECT (SELECT IFNULL(SUM(total_nilai), 0) FROM setoran)
             - (SELECT IFNULL(SUM(jumlah), 0) FROM penarikan) AS saldo',
        )->getRowArray()['saldo'];

        $terbaru = $db->query(
            'SELECT s.id, s.tanggal, s.total_nilai, n.kode_nasabah, n.nama
             FROM setoran s
             JOIN nasabah n ON n.id = s.nasabah_id
             ORDER BY s.id DESC
             LIMIT 5',
        )->getResultArray();

        return view('dashboard/index', [
            'jumlahNasabah'      => $jumlahNasabah,
            'jumlahSetoran'      => $jumlahSetoran,
            'jumlahPenarikan'    => $jumlahPenarikan,
            'setoranBulanIni'    => (int) ($bulan['setoran'] ?? 0),
            'penarikanBulanIni'  => (int) ($bulan['penarikan'] ?? 0),
            'beratBulanIni'      => (float) ($bulan['berat'] ?? 0),
            'saldo'              => $saldo,
            'terbaru'            => $terbaru,
        ]);
    }
}