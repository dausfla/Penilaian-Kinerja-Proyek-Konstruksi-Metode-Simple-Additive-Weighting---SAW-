<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['nama', 'username', 'password_hash', 'role', 'aktif', 'email', 'pin_hash', 'otp_code', 'otp_expires_at'];
    protected $useTimestamps    = false;

    // PostgreSQL mengembalikan kolom BOOLEAN sebagai teks 't' / 'f'. Teks 'f' bernilai
    // "benar" di PHP, sehingga akun nonaktif sempat dianggap aktif. Ubah ke bool asli.
    protected $afterFind = ['ubahStatusAktifKeBoolean'];

    protected function ubahStatusAktifKeBoolean(array $data): array
    {
        if (empty($data['data'])) {
            return $data;
        }

        if ($data['singleton']) {
            $data['data'] = $this->normalisasiAktif($data['data']);
        } else {
            $data['data'] = array_map([$this, 'normalisasiAktif'], $data['data']);
        }

        return $data;
    }

    private function normalisasiAktif($baris)
    {
        if (is_array($baris) && array_key_exists('aktif', $baris)) {
            $baris['aktif'] = self::keBoolean($baris['aktif']);
        }

        return $baris;
    }

    public static function keBoolean($nilai): bool
    {
        if (is_bool($nilai)) {
            return $nilai;
        }

        return in_array(strtolower(trim((string)$nilai)), ['t', 'true', '1', 'y', 'yes', 'on'], true);
    }
}
