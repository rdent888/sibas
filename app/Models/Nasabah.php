<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model sederhana untuk tabel nasabah.
 * Perhitungan/saldo bukan tanggung jawab model — lihat App\Libraries\SibasService.
 */
final class Nasabah extends Model
{
    protected $table            = 'nasabah';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['kode_nasabah', 'nama', 'alamat', 'no_hp'];
}