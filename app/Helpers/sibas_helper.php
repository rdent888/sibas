<?php

if (! function_exists('rp')) {
    /**
     * Format rupiah: Rp 1.250.000
     */
    function rp(int $nilai): string
    {
        return 'Rp ' . number_format($nilai, 0, ',', '.');
    }
}

if (! function_exists('berat')) {
    /**
     * Format berat: 12,5 kg
     */
    function berat(float $kg): string
    {
        return number_format($kg, 1, ',', '.') . ' kg';
    }
}

if (! function_exists('tanggal_indo')) {
    function tanggal_indo(string $Ymd): string
    {
        $date = DateTime::createFromFormat('!Y-m-d', $Ymd);

        return $date === false ? $Ymd : $date->format('j F Y');
    }
}

if (! function_exists('bulan_label')) {
    function bulan_label(?string $Ym): string
    {
        if ($Ym === null || $Ym === '') {
            return 'Semua periode';
        }
        $date = DateTime::createFromFormat('!Y-m', $Ym);

        return $date === false ? $Ym : $date->format('F Y');
    }
}

if (! function_exists('daftar_bulan')) {
    /**
     * Daftar bulan terakhir 13 bulan (format Y-m) untuk filter rekap.
     *
     * @return list<string>
     */
    function daftar_bulan(int $jumlahBulan = 13): array
    {
        $hasil = [];
        $awal = new DateTimeImmutable('first day of this month');

        for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
            $hasil[] = $awal->modify("-{$i} month")->format('Y-m');
        }

        return $hasil;
    }
}