<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Public Landing Page & Auth routes
$routes->get('/', 'LandingController::index');
$routes->get('login', 'AuthController::login');
$routes->post('login/process', 'AuthController::process');
$routes->post('login/pin', 'AuthController::processPin');
$routes->get('logout', 'AuthController::logout');

// Lupa PIN & OTP Recovery
$routes->get('lupa-pin', 'AuthController::forgotPin');
$routes->post('lupa-pin/kirim-otp', 'AuthController::sendOtp');
$routes->get('verifikasi-otp', 'AuthController::verifyOtpPage');
$routes->post('verifikasi-otp/proses', 'AuthController::processVerifyOtp');
$routes->get('buat-pin-baru', 'AuthController::resetPinPage');
$routes->post('buat-pin-baru/proses', 'AuthController::processResetPin');

// Status sesi untuk pengatur waktu di browser (tidak memperpanjang sesi)
$routes->get('sesi/status', 'SesiController::status');

// Protected Routes (Semua yang login sebagai Administrator)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('dashboard/(:num)', 'DashboardController::index/$1');
    $routes->post('dashboard/simpan', 'DashboardController::simpanProyekDanNilai');
    $routes->post('dashboard/hitung', 'DashboardController::hitungUlang');
    $routes->post('dashboard/hapus/(:num)', 'DashboardController::hapusProyek/$1');
    $routes->get('dashboard/pdf', 'DashboardController::pdf');
    $routes->get('dashboard/pdf/(:num)', 'DashboardController::pdf/$1');
    $routes->get('dashboard/rincian', 'DashboardController::rincian');
    $routes->get('dashboard/rincian/(:num)', 'DashboardController::rincian/$1');

    $routes->get('pengaturan', 'KriteriaController::index');
    // Alamat modul versi awal (Proyek, Periode, Penilaian) dialihkan ke dashboard,
    // yang kini menjadi satu-satunya alur input dan perhitungan.
    $routes->addRedirect('proyek', 'dashboard');
    $routes->addRedirect('proyek/(:any)', 'dashboard');
    $routes->addRedirect('periode', 'dashboard');
    $routes->addRedirect('periode/(:any)', 'dashboard');
    $routes->addRedirect('penilaian/(:any)', 'dashboard');
    $routes->get('hasil', 'DashboardController::index');
    $routes->get('hasil/(:num)', 'DashboardController::index/$1');
    $routes->get('hasil/pdf/(:num)', 'DashboardController::pdf/$1');
    $routes->get('riwayat', 'RiwayatController::index');
    $routes->get('sesi/perpanjang', 'SesiController::perpanjang');
});

// Admin Only Routes
$routes->group('', ['filter' => 'admin'], static function ($routes) {
    // Kriteria & Bobot & Pengaturan
    $routes->get('kriteria', 'KriteriaController::index');
    $routes->post('kriteria/update', 'KriteriaController::update');
    $routes->post('pengaturan/update', 'KriteriaController::updatePengaturan');

    // Jejak audit
    $routes->get('log-aktivitas', 'LogAktivitasController::index');
    $routes->post('log-aktivitas/bersihkan', 'LogAktivitasController::bersihkan');

    // Manajemen Pengguna
    $routes->get('users', 'UserController::index');
    $routes->get('users/create', 'UserController::create');
    $routes->post('users/store', 'UserController::store');
    $routes->get('users/edit/(:num)', 'UserController::edit/$1');
    $routes->post('users/update/(:num)', 'UserController::update/$1');
    $routes->post('users/toggle/(:num)', 'UserController::toggle/$1');
});
