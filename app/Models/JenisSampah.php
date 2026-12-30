<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class JenisSampah extends Model
{
    protected $table            = 'jenis_sampah';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['nama_jenis', 'satuan', 'harga_per_kg'];
}