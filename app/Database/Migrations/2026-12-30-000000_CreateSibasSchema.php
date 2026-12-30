<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat seluruh skema SIBAS dari app/Database/sql/schema.sql.
 * File tunggal itu jadi sumber kebenaran skema; test juga memakainya,
 * sehingga migration dan test tidak bisa berbeda tanpa sengaja.
 */
final class CreateSibasSchema extends Migration
{
    private const SQL_FILE = APPPATH . 'Database/sql/schema.sql';

    public function up(): void
    {
        $sql = (string) file_get_contents(self::SQL_FILE);

        // Buang baris komentar: SQLite3::exec() gagal bila statement
        // diawali komentar (deteksi tipe statement CI4 tidak mengenali --).
        $lines = [];
        foreach (explode("\n", $sql) as $line) {
            if (str_starts_with(ltrim($line), '--')) {
                continue;
            }
            $lines[] = $line;
        }

        $statements = array_values(array_filter(array_map('trim', explode(';', implode("\n", $lines))), static fn (string $s): bool => $s !== ''));

        foreach ($statements as $statement) {
            $this->db->query($statement);
        }
    }

    public function down(): void
    {
        foreach (['api_tokens', 'detail_setoran', 'penarikan', 'setoran', 'riwayat_harga', 'jenis_sampah', 'nasabah', 'users'] as $table) {
            $this->db->query('DROP TABLE IF EXISTS ' . $table);
        }
    }
}