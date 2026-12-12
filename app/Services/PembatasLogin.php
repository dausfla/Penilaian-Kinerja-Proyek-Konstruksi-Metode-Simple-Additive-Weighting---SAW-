<?php

namespace App\Services;

use CodeIgniter\Cache\CacheInterface;
use Config\Keamanan;

/**
 * Membatasi percobaan login yang gagal per alamat IP (anti brute-force).
 *
 * Setiap jenis percobaan (pin, password, otp) dihitung terpisah. Setelah
 * $maksPercobaanGagal kali gagal dalam $jendelaPercobaan detik, alamat IP
 * tersebut dikunci selama $lamaPenguncian detik.
 */
class PembatasLogin
{
    protected CacheInterface $cache;
    protected Keamanan $config;

    /** @var callable(): int */
    protected $waktu;

    public function __construct(?CacheInterface $cache = null, ?Keamanan $config = null, ?callable $waktu = null)
    {
        $this->cache  = $cache ?? service('cache');
        $this->config = $config ?? config(Keamanan::class);
        $this->waktu  = $waktu ?? static fn (): int => time();
    }

    /** Sisa detik penguncian; 0 berarti tidak terkunci. */
    public function sisaPenguncian(string $jenis, string $ip): int
    {
        $data = $this->baca($jenis, $ip);

        return max(0, (int)($data['kunci_sampai'] ?? 0) - ($this->waktu)());
    }

    /**
     * Catat satu percobaan gagal.
     *
     * @return int Sisa percobaan sebelum dikunci (0 = sekarang terkunci).
     */
    public function catatGagal(string $jenis, string $ip): int
    {
        $sekarang = ($this->waktu)();
        $data     = $this->baca($jenis, $ip);

        // Jendela waktu sudah lewat: mulai hitung dari awal
        if (empty($data) || ($sekarang - (int)$data['mulai']) > $this->config->jendelaPercobaan) {
            $data = ['gagal' => 0, 'mulai' => $sekarang, 'kunci_sampai' => 0];
        }

        $data['gagal']++;

        if ($data['gagal'] >= $this->config->maksPercobaanGagal) {
            $data['kunci_sampai'] = $sekarang + $this->config->lamaPenguncian;
        }

        $ttl = max($this->config->jendelaPercobaan, $this->config->lamaPenguncian);
        $this->cache->save($this->kunci($jenis, $ip), $data, $ttl);

        return max(0, $this->config->maksPercobaanGagal - $data['gagal']);
    }

    /** Hapus catatan percobaan (dipanggil setelah login berhasil). */
    public function bersihkan(string $jenis, string $ip): void
    {
        $this->cache->delete($this->kunci($jenis, $ip));
    }

    /** Format sisa waktu penguncian, mis. "14 menit 5 detik". */
    public static function formatSisa(int $detik): string
    {
        $menit = intdiv($detik, 60);
        $sisa  = $detik % 60;

        if ($menit === 0) {
            return $sisa . ' detik';
        }

        return $menit . ' menit' . ($sisa > 0 ? ' ' . $sisa . ' detik' : '');
    }

    protected function baca(string $jenis, string $ip): array
    {
        $data = $this->cache->get($this->kunci($jenis, $ip));

        return is_array($data) ? $data : [];
    }

    protected function kunci(string $jenis, string $ip): string
    {
        // Karakter ':' pada IPv6 tidak boleh dipakai sebagai kunci cache
        return 'login_gagal_' . $jenis . '_' . md5($ip);
    }
}
