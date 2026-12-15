<?php

namespace App\Filters;

use App\Models\UserModel;
use App\Services\LogAktivitas;
use App\Services\SesiService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Wajib login + batas waktu sesi (tidak aktif 30 menit, maksimal 8 jam)
 * + akun masih aktif (akun yang dinonaktifkan langsung kehilangan akses).
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('is_logged_in')) {
            // Pertahankan alasan sesi berakhir bila sudah dicatat oleh permintaan sebelumnya
            $pesan = $session->getFlashdata('error') ?: 'Silakan masuk terlebih dahulu untuk mengakses sistem.';

            return $this->tolak($request, $pesan);
        }

        $sekarang = time();

        // Sesi yang dibuat sebelum fitur batas waktu: mulai hitung dari sekarang
        if (! $session->get('login_pada')) {
            $session->set(['login_pada' => $sekarang, 'aktivitas_terakhir' => $sekarang]);
        }

        $alasan = SesiService::statusBatasWaktu(
            $sekarang,
            (int)$session->get('login_pada'),
            (int)$session->get('aktivitas_terakhir')
        );

        if ($alasan !== null) {
            LogAktivitas::catat('sesi_berakhir', $alasan === SesiService::BERAKHIR_MAKSIMAL
                ? 'Batas sesi maksimal 8 jam tercapai'
                : 'Tidak ada aktivitas selama 30 menit');
            SesiService::akhiri();

            return $this->tolak($request, SesiService::pesanBerakhir($alasan));
        }

        if (! $this->akunMasihAktif((int)$session->get('user_id'))) {
            LogAktivitas::catat('sesi_berakhir', 'Akun dinonaktifkan saat sesi masih berjalan');
            SesiService::akhiri();

            return $this->tolak($request, 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.');
        }

        $session->set('aktivitas_terakhir', $sekarang);
    }

    protected function akunMasihAktif(int $userId): bool
    {
        $user = (new UserModel())->find($userId);

        return $user !== null && $user['aktif'];
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Cegah browser menyimpan halaman internal di cache (tombol Back setelah logout)
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
        $response->setHeader('Pragma', 'no-cache');
        $response->setHeader('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    protected function tolak(RequestInterface $request, string $pesan)
    {
        if ($request->isAJAX()) {
            // Simpan juga untuk halaman login berikutnya (saat skrip mengalihkan pengguna)
            session()->setFlashdata('error', $pesan);

            return service('response')->setStatusCode(401)->setJSON(['aktif' => false, 'pesan' => $pesan]);
        }

        return redirect()->to(site_url('login'))->with('error', $pesan);
    }
}
