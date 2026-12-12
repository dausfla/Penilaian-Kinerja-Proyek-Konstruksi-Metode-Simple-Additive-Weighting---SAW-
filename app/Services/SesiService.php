<?php

namespace App\Services;

use Config\Keamanan;

/**
 * Mengelola sesi login: memulai, memeriksa batas waktu, dan mengakhiri sesi.
 */
class SesiService
{
    /** Kunci sesi milik login (dihapus saat sesi berakhir). */
    public const KUNCI_LOGIN = [
        'is_logged_in', 'user_id', 'user_nama', 'user_username', 'user_role',
        'login_pada', 'aktivitas_terakhir',
    ];

    public const BERAKHIR_TIDAK_AKTIF = 'tidak_aktif';
    public const BERAKHIR_MAKSIMAL    = 'maksimal';

    /**
     * Periksa apakah sesi sudah melewati batas waktu.
     *
     * @return string|null BERAKHIR_TIDAK_AKTIF, BERAKHIR_MAKSIMAL, atau null jika masih berlaku.
     */
    public static function statusBatasWaktu(int $sekarang, int $loginPada, int $aktivitasTerakhir, ?Keamanan $config = null): ?string
    {
        $config ??= config(Keamanan::class);

        if ($sekarang - $loginPada >= $config->batasSesiMaksimal) {
            return self::BERAKHIR_MAKSIMAL;
        }
        if ($sekarang - $aktivitasTerakhir >= $config->batasTidakAktif) {
            return self::BERAKHIR_TIDAK_AKTIF;
        }

        return null;
    }

    /** Sisa detik sesi: yang lebih dulu tercapai antara batas tidak aktif dan batas maksimal. */
    public static function sisaDetik(int $sekarang, int $loginPada, int $aktivitasTerakhir, ?Keamanan $config = null): int
    {
        $config ??= config(Keamanan::class);

        $sisaTidakAktif = $config->batasTidakAktif - ($sekarang - $aktivitasTerakhir);
        $sisaMaksimal   = $config->batasSesiMaksimal - ($sekarang - $loginPada);

        return max(0, min($sisaTidakAktif, $sisaMaksimal));
    }

    /** Pesan untuk pengguna saat sesi berakhir. */
    public static function pesanBerakhir(string $alasan): string
    {
        return $alasan === self::BERAKHIR_MAKSIMAL
            ? 'Sesi Anda telah mencapai batas waktu maksimal 8 jam. Silakan masuk kembali.'
            : 'Sesi Anda berakhir karena tidak ada aktivitas selama 30 menit. Silakan masuk kembali.';
    }

    /**
     * Mulai sesi login baru. ID sesi diganti untuk mencegah session fixation.
     */
    public static function mulai(array $user): void
    {
        $session = session();
        $session->regenerate(true);

        $sekarang = time();
        $session->set([
            'is_logged_in'       => true,
            'user_id'            => $user['id'],
            'user_nama'          => $user['nama'],
            'user_username'      => $user['username'],
            'user_role'          => $user['role'],
            'login_pada'         => $sekarang,
            'aktivitas_terakhir' => $sekarang,
        ]);
    }

    /** Akhiri sesi login: hapus data login dan ganti ID sesi. */
    public static function akhiri(): void
    {
        $session = session();
        $session->remove(self::KUNCI_LOGIN);
        $session->regenerate(true);
    }
}
