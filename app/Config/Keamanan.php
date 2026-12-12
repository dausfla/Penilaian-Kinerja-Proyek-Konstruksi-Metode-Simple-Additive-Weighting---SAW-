<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Pengaturan keamanan sesi dan login SIPEKO.
 *
 * Nilai dalam detik. Dipetakan ke karakteristik Security ISO/IEC 25010:
 * - batasTidakAktif / batasSesiMaksimal  -> Confidentiality
 * - maksPercobaanGagal / lamaPenguncian  -> Authenticity, Resistance
 */
class Keamanan extends BaseConfig
{
    /** Sesi berakhir jika tidak ada aktivitas selama 30 menit. */
    public int $batasTidakAktif = 1800;

    /** Sesi berakhir paling lama 8 jam sejak login, walaupun aktif. */
    public int $batasSesiMaksimal = 28800;

    /** Peringatan ditampilkan 60 detik sebelum sesi berakhir. */
    public int $peringatanSebelum = 60;

    /** Maksimal percobaan gagal (PIN, password, OTP) per alamat IP ... */
    public int $maksPercobaanGagal = 5;

    /** ... dalam rentang waktu 15 menit. */
    public int $jendelaPercobaan = 900;

    /** Lama penguncian setelah batas percobaan terlampaui (15 menit). */
    public int $lamaPenguncian = 900;
}
