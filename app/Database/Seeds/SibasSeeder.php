<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data demo SIBAS: 2 pengguna, 120 nasabah, 10 jenis sampah, ±42 setoran
 * selama ±6 minggu terakhir, dan beberapa penarikan.
 *
 * Data deterministik (mt_srand) sehingga hasil seeder konsisten tiap dijalankan.
 * Jalankan: php spark db:seed SibasSeeder
 */
final class SibasSeeder extends Seeder
{
    private const JENIS = [
        ['Plastik PET', 'kg', 3500],
        ['Kertas & Kardus', 'kg', 1200],
        ['Aluminium', 'kg', 8000],
        ['Kaca', 'kg', 2500],
        ['Organik (sisa makan)', 'kg', 1500],
        ['Limbah elektronik', 'kg', 25000],
        ['Kain', 'kg', 5000],
        ['Karet', 'kg', 2000],
        ['Botol KRES', 'kg', 4000],
        ['Besi & Baja', 'kg', 6000],
    ];

    private const NAMA_DEPAN = [
        'Ahmad', 'Siti', 'Budi', 'Dewi', 'Eko', 'Rina', 'Joko', 'Ani', 'Dedi', 'Maya',
        'Hendra', 'Laras', 'Agus', 'Yulianti', 'Sukardi', 'Ratna', 'Fajar', 'Nurul', 'Dedi', 'Sari',
    ];

    private const NAMA_BELAKANG = ['Pratama', 'Wijaya', 'Santoso', 'Halim', 'Kurnia', 'Putra', 'Lestari', 'Subagyo', 'Ramadhani', 'Fatimah'];

    public function run(): void
    {
        $db = \Config\Database::connect();
        mt_srand(20261230);

        $db->transBegin();

        foreach (['api_tokens', 'detail_setoran', 'penarikan', 'setoran', 'riwayat_harga', 'jenis_sampah', 'nasabah', 'users'] as $table) {
            $db->table($table)->emptyTable();
        }

        $adminId = $db->table('users')->insert([
            'nama'     => 'Admin Pengurus',
            'username' => 'admin',
            'password' => password_hash('admin12345', PASSWORD_DEFAULT),
            'role'     => 'admin',
        ]);
        $petugasId = $db->table('users')->insert([
            'nama'     => 'Petugas Penimbang',
            'username' => 'petugas',
            'password' => password_hash('petugas12345', PASSWORD_DEFAULT),
            'role'     => 'petugas',
        ]);

        $now = date('Y-m-d H:i:s');
        foreach (self::JENIS as [$nama, $satuan, $harga]) {
            $db->table('jenis_sampah')->insert([
                'nama_jenis'   => $nama,
                'satuan'       => $satuan,
                'harga_per_kg' => $harga,
            ]);
            $jenisId = (int) $db->insertID();
            $db->table('riwayat_harga')->insert([
                'jenis_sampah_id' => $jenisId,
                'harga_per_kg'    => $harga,
                'dibuat_oleh'     => $adminId,
                'dibuat_at'       => $now,
            ]);
        }

        $depan = self::NAMA_DEPAN;
        $belakang = self::NAMA_BELAKANG;
        $nasabahIds = [];
        for ($i = 1; $i <= 120; $i++) {
            $kode = 'NS-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $nama = $depan[$i % 20] . ' ' . $belakang[intdiv($i, 20) % 10] . ' ' . $belakang[$i % 10];
            $rt = (int) ($i % 10) + 1;
            $nomor = (int) ($i % 40) + 1;
            $alamat = "RT {$rt} / RW 05, Kelurahan Sukamaju, Kota Semarang, No. {$nomor}";
            $noHp = '08' . str_pad((string) mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT);

            $db->table('nasabah')->insert([
                'kode_nasabah' => $kode,
                'nama'         => $nama,
                'alamat'       => $alamat,
                'no_hp'        => $noHp,
            ]);
            $nasabahIds[$i] = (int) $db->insertID();
        }

        $hargaByJenis = array_column(self::JENIS, 2);
        $jenisIds = array_map(static fn (int $id): int => $id, range(1, count(self::JENIS)));

        $jumlahSetoran = 42;
        $mulai = new \DateTimeImmutable('today');
        $akhir = $mulai->modify('-2 days');
        $mulai = $mulai->modify('-42 days');

        $saldoNasabah = [];   // nasabah_id => total setoran (untuk penarikan)
        $tanggalSetoran = []; // nasabah_id => tanggal setoran pertama

        for ($i = 0; $i < $jumlahSetoran; $i++) {
            $tanggal = $mulai->modify('+' . (int) round(($i / max(1, $jumlahSetoran - 1)) * 41) . ' days')->format('Y-m-d');
            if ($tanggal > $akhir->format('Y-m-d')) {
                $tanggal = $akhir->format('Y-m-d');
            }

            $nasabahId = $nasabahIds[1 + mt_rand(0, 119)];
            $jumlahBaris = 2 + mt_rand(0, 2); // 2–4 jenis dalam satu transaksi
            shuffle($jenisIds);

            $baris = [];
            $total = 0;
            for ($b = 0; $b < $jumlahBaris; $b++) {
                $jenisId = $jenisIds[$b];
                $berat = round(mt_rand(500, 20000) / 100, 1); // 0,5 – 20,0 kg
                $subtotal = (int) round($berat * $hargaByJenis[$jenisId - 1]);
                $baris[] = ['jenis_sampah_id' => $jenisId, 'berat_kg' => $berat, 'harga_saat_transaksi' => $hargaByJenis[$jenisId - 1], 'subtotal' => $subtotal];
                $total += $subtotal;
            }

            $db->table('setoran')->insert([
                'nasabah_id'  => $nasabahId,
                'user_id'     => mt_rand(0, 1) === 0 ? $adminId : $petugasId,
                'tanggal'     => $tanggal,
                'total_nilai' => $total,
            ]);
            $setoranId = (int) $db->insertID();

            foreach ($baris as $b) {
                $db->table('detail_setoran')->insert([
                    'setoran_id'            => $setoranId,
                    'jenis_sampah_id'       => $b['jenis_sampah_id'],
                    'berat_kg'              => $b['berat_kg'],
                    'harga_saat_transaksi'  => $b['harga_saat_transaksi'],
                    'subtotal'              => $b['subtotal'],
                ]);
            }

            $saldoNasabah[$nasabahId] = ($saldoNasabah[$nasabahId] ?? 0) + $total;
            $tanggalSetoran[$nasabahId] ??= $tanggal;
        }

        // Beberapa penarikan, maksimal 70% saldo nasabah yang punya setoran.
        $kandidat = array_keys($saldoNasabah);
        shuffle($kandidat);
        $jmlPenarikan = 0;
        foreach ($kandidat as $nasabahId) {
            if ($jmlPenarikan >= 18) {
                break;
            }
            $saldo = $saldoNasabah[$nasabahId];
            if ($saldo < 10000) {
                continue;
            }
            $jumlah = (int) round($saldo * (0.2 + mt_rand(0, 50) / 100));
            $jumlah = min($jumlah, (int) ($saldo * 0.7));
            if ($jumlah < 5000) {
                continue;
            }
            $mulaiTgl = new \DateTimeImmutable($tanggalSetoran[$nasabahId]);
            $selesaiTgl = new \DateTimeImmutable('today');
            $jarak = max(0, (int) ($mulaiTgl->diff($selesaiTgl)->days) - 1);
            $tanggal = (new \DateTimeImmutable('today'))->modify('-' . mt_rand(0, max(0, $jarak)) . ' days')->format('Y-m-d');

            $db->table('penarikan')->insert([
                'nasabah_id' => $nasabahId,
                'user_id'    => $petugasId,
                'tanggal'    => $tanggal,
                'jumlah'     => $jumlah,
            ]);
            $jmlPenarikan++;
        }

        $db->transCommit();

        echo 'Seeder SIBAS selesai: 2 user, 120 nasabah, 10 jenis sampah, '
            . $jumlahSetoran . ' setoran, ' . $jmlPenarikan . ' penarikan.' . PHP_EOL;
    }
}