<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class Penarikan extends Model
{
    protected $table            = 'penarikan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['nasabah_id', 'user_id', 'tanggal', 'jumlah'];
}