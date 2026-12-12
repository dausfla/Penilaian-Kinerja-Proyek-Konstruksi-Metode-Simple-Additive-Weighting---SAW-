<?php

namespace App\Models;

use CodeIgniter\Model;

class LogAktivitasModel extends Model
{
    protected $table         = 'log_aktivitas';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'nama_pengguna', 'aksi', 'keterangan', 'alamat_ip', 'user_agent'];
    protected $useTimestamps = false;
}
