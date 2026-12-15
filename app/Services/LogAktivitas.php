<?php

namespace App\Services;

use App\Models\LogAktivitasModel;
use Throwable;

/**
 * Mencatat aktivitas penting pengguna (akuntabilitas / jejak audit).
 * Kegagalan mencatat log tidak boleh menggagalkan proses utama.
 */
class LogAktivitas
{
    /** Kode aksi => label yang ditampilkan. */
    public const AKSI = [
        'login_berhasil'    => 'Login berhasil',
        'login_gagal'       => 'Login gagal',
        'login_terkunci'    => 'Login dikunci sementara',
        'logout'            => 'Logout',
        'sesi_berakhir'     => 'Sesi berakhir otomatis',
        'otp_diminta'       => 'Permintaan OTP lupa PIN',
        'otp_gagal'         => 'Verifikasi OTP gagal',
        'pin_diatur_ulang'  => 'PIN diatur ulang',
        'proyek_disimpan'   => 'Proyek ditambah / diubah',
        'proyek_dihapus'    => 'Proyek dihapus',
        'bobot_diubah'      => 'Bobot kriteria diubah',
        'batas_diubah'      => 'Batas kategori diubah',
        'pengguna_ditambah' => 'Pengguna ditambah',
        'pengguna_diubah'   => 'Data pengguna diubah',
        'pengguna_status'   => 'Status pengguna diubah',
        'log_dibersihkan'   => 'Log dibersihkan',
    ];

    public static function catat(string $aksi, string $keterangan = '', ?int $userId = null, ?string $namaPengguna = null): void
    {
        try {
            $session = session();
            $request = service('request');

            $userId       ??= $session->get('user_id') ? (int)$session->get('user_id') : null;
            $namaPengguna ??= $session->get('user_nama') ?: 'Tamu';

            (new LogAktivitasModel())->insert([
                'user_id'       => $userId,
                'nama_pengguna' => mb_substr($namaPengguna, 0, 100),
                'aksi'          => $aksi,
                'keterangan'    => mb_substr($keterangan, 0, 500),
                'alamat_ip'     => method_exists($request, 'getIPAddress') ? $request->getIPAddress() : null,
                'user_agent'    => method_exists($request, 'getUserAgent') ? mb_substr((string)$request->getUserAgent(), 0, 255) : null,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Gagal mencatat log aktivitas: ' . $e->getMessage());
        }
    }

    public static function label(string $aksi): string
    {
        return self::AKSI[$aksi] ?? $aksi;
    }
}
