<?php

namespace App\Controllers;

use App\Services\SesiService;

/**
 * Endpoint kecil untuk pengatur waktu sesi di browser.
 */
class SesiController extends BaseController
{
    /** Cek sisa waktu sesi tanpa memperpanjangnya (tidak melewati AuthFilter). */
    public function status()
    {
        $session = session();
        if (! $session->get('is_logged_in') || ! $session->get('login_pada')) {
            return $this->response->setJSON(['aktif' => false, 'sisa' => 0]);
        }

        $sisa = SesiService::sisaDetik(time(), (int)$session->get('login_pada'), (int)$session->get('aktivitas_terakhir'));

        return $this->response->setJSON(['aktif' => $sisa > 0, 'sisa' => $sisa]);
    }

    /** Perpanjang sesi (aktivitas sudah diperbarui oleh AuthFilter). */
    public function perpanjang()
    {
        $session = session();
        $sisa    = SesiService::sisaDetik(time(), (int)$session->get('login_pada'), (int)$session->get('aktivitas_terakhir'));

        return $this->response->setJSON(['aktif' => true, 'sisa' => $sisa]);
    }
}
