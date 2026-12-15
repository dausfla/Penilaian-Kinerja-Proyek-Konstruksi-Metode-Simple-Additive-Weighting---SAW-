<?php

namespace App\Models;

use CodeIgniter\Model;

class ProyekModel extends Model
{
    protected $table            = 'proyek';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'kode',
        'nama',
        'jenis',
        'klien',
        'lokasi',
        'tanggal_mulai',
        'tanggal_selesai_rencana',
        'nilai_rab',
    ];
    protected $useTimestamps    = false;

    /** Kode proyek otomatis berikutnya yang belum dipakai, mis. PRJ-RUM-03. */
    public function kodeBerikutnya(string $jenis): string
    {
        $awalan = 'PRJ-' . strtoupper(substr($jenis, 0, 3)) . '-';

        return self::susunKode($awalan, $this->like('kode', $awalan, 'after')->findColumn('kode') ?? []);
    }

    /** Awalan + nomor urut setelah nomor terbesar yang sudah ada. */
    public static function susunKode(string $awalan, array $kodeTerpakai): string
    {
        $terbesar = 0;
        foreach ($kodeTerpakai as $kode) {
            $nomor = substr((string)$kode, strlen($awalan));
            if (strpos((string)$kode, $awalan) === 0 && ctype_digit($nomor) && strlen($nomor) <= 6) {
                $terbesar = max($terbesar, (int)$nomor);
            }
        }

        return $awalan . sprintf('%02d', $terbesar + 1);
    }
}
