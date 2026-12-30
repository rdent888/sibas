<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

final class Setoran extends Model
{
    protected $table            = 'setoran';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['nasabah_id', 'user_id', 'tanggal', 'total_nilai'];
}