<?php

declare(strict_types=1);

/**
 * Kosongkan data demo (bukan skema) dan reset auto-increment,
 * supaya `php spark db:seed SibasSeeder` menghasilkan data konsisten
 * dengan id jenis_sampah 1–10.
 *
 * Jalankan: php scripts/reset_demo.php && php spark db:seed SibasSeeder
 */

$db = new PDO('sqlite:' . __DIR__ . '/../writable/sibas.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tables = [
    'api_tokens',
    'detail_setoran',
    'penarikan',
    'setoran',
    'nasabah',
    'jenis_sampah',
    'riwayat_harga',
    'users',
];

foreach ($tables as $table) {
    $db->exec("DELETE FROM {$table}");
}

$db->query("DELETE FROM sqlite_sequence WHERE name IN ('" . implode("','", $tables) . "')");

echo "Data demo dibersihkan (skema tetap).\n";