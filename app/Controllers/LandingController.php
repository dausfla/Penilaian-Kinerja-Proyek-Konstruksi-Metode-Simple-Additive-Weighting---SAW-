<?php

namespace App\Controllers;

use App\Models\KriteriaModel;
use App\Models\PengaturanModel;
use Throwable;

class LandingController extends BaseController
{
    public function index()
    {
        $isLoggedIn = (bool) session()->get('is_logged_in');
        $userNama   = session()->get('user_nama');

        // Bobot & ambang batas diambil langsung dari database, agar halaman depan
        // selalu sama dengan yang diatur admin di menu Pengaturan & Bobot.
        $kriteria = [];
        $settings = [];
        try {
            $kriteria = (new KriteriaModel())->orderBy('kode', 'ASC')->findAll();
            $settings = (new PengaturanModel())->getAllAsMap();
        } catch (Throwable $e) {
            log_message('error', 'Landing: gagal memuat kriteria/pengaturan: ' . $e->getMessage());
        }

        return view('landing', [
            'isLoggedIn'     => $isLoggedIn,
            'userNama'       => $userNama,
            'kriteria'       => $kriteria,
            'batasBaik'      => (float) ($settings['batas_baik'] ?? 0.80),
            'batasPerhatian' => (float) ($settings['batas_perhatian'] ?? 0.60),
        ]);
    }
}
