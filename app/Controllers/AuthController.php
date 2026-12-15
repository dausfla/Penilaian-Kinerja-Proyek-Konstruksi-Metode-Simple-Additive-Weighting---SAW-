<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\LogAktivitas;
use App\Services\PembatasLogin;
use App\Services\SesiService;

class AuthController extends BaseController
{
    protected UserModel $userModel;
    protected PembatasLogin $pembatas;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->pembatas  = new PembatasLogin();
    }

    /**
     * Pesan jika alamat IP sedang dikunci karena terlalu banyak percobaan gagal, atau null.
     */
    private function pesanTerkunci(string $jenis): ?string
    {
        $sisa = $this->pembatas->sisaPenguncian($jenis, $this->request->getIPAddress());
        if ($sisa <= 0) {
            return null;
        }

        return 'Terlalu banyak percobaan gagal. Demi keamanan, akses dikunci sementara. Silakan coba lagi dalam ' . PembatasLogin::formatSisa($sisa) . '.';
    }

    /**
     * Catat percobaan gagal; kembalikan pesan untuk pengguna.
     */
    private function catatGagal(string $jenis, string $pesanDasar, string $keteranganLog): string
    {
        $sisaPercobaan = $this->pembatas->catatGagal($jenis, $this->request->getIPAddress());
        LogAktivitas::catat('login_gagal', $keteranganLog, null, 'Tamu');

        if ($sisaPercobaan === 0) {
            LogAktivitas::catat('login_terkunci', 'Batas percobaan ' . strtoupper($jenis) . ' terlampaui', null, 'Tamu');

            return $this->pesanTerkunci($jenis) ?? $pesanDasar;
        }

        return $pesanDasar . ' Sisa percobaan: ' . $sisaPercobaan . ' kali.';
    }

    /**
     * Tampilan Halaman Login (PIN Keypad & Password Alternatif)
     */
    public function login()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(site_url('dashboard'));
        }

        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
        $this->response->setHeader('Pragma', 'no-cache');
        $this->response->setHeader('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        return view('auth/login');
    }

    /**
     * Proses Login Menggunakan 6-Digit PIN Passkey
     */
    public function processPin()
    {
        $pin = trim((string)$this->request->getPost('pin'));

        if ($terkunci = $this->pesanTerkunci('pin')) {
            return redirect()->back()->with('error', $terkunci);
        }

        if (strlen($pin) !== 6 || ! ctype_digit($pin)) {
            return redirect()->back()->with('error', 'PIN harus berupa 6 digit angka.');
        }

        // Cari pengguna aktif yang PIN-nya cocok
        $users = $this->userModel->where('aktif', true)->findAll();
        $authenticatedUser = UserModel::cariPemilikPin($users, $pin);

        if (! $authenticatedUser) {
            return redirect()->back()->with('error', $this->catatGagal(
                'pin',
                'Kode PIN yang Anda masukkan tidak sesuai. Silakan coba lagi atau pilih "Lupa PIN".',
                'PIN salah'
            ));
        }

        $this->pembatas->bersihkan('pin', $this->request->getIPAddress());
        SesiService::mulai($authenticatedUser);
        LogAktivitas::catat('login_berhasil', 'Masuk menggunakan PIN');

        return redirect()->to(site_url('dashboard'))->with('success', 'Akses PIN berhasil diverifikasi! Selamat datang kembali, ' . esc($authenticatedUser['nama']) . '.');
    }

    /**
     * Proses Login Menggunakan Username & Password (Metode Alternatif/Cadangan)
     */
    public function process()
    {
        $rules = [
            'username' => 'required|min_length[3]|max_length[50]',
            'password' => 'required|min_length[4]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($terkunci = $this->pesanTerkunci('password')) {
            return redirect()->back()->withInput()->with('error', $terkunci);
        }

        $username = trim((string)$this->request->getPost('username'));
        $password = (string)$this->request->getPost('password');

        $user = $this->userModel->where('username', $username)->first();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', $this->catatGagal(
                'password',
                'Username atau password tidak sesuai.',
                'Password salah untuk username "' . $username . '"'
            ));
        }

        if (! $user['aktif']) {
            LogAktivitas::catat('login_gagal', 'Akun nonaktif mencoba masuk', (int)$user['id'], $user['nama']);

            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.');
        }

        $this->pembatas->bersihkan('password', $this->request->getIPAddress());
        SesiService::mulai($user);
        LogAktivitas::catat('login_berhasil', 'Masuk menggunakan username dan password');

        return redirect()->to(site_url('dashboard'))->with('success', 'Selamat datang kembali, ' . esc($user['nama']) . '!');
    }

    /**
     * Halaman Input Email Lupa PIN
     */
    public function forgotPin()
    {
        if (session()->get('is_logged_in')) {
            return redirect()->to(site_url('dashboard'));
        }

        // Ambil email administrator utama sebagai isian awal form pemulihan PIN
        $defaultUser = $this->userModel->where('aktif', true)->orderBy('id', 'ASC')->first();
        $defaultEmail = $defaultUser['email'] ?? 'admin@rancangbangunsedaya.com';

        return view('auth/forgot_pin', [
            'defaultEmail' => $defaultEmail,
        ]);
    }

    /**
     * Kirim Kode OTP ke Email
     */
    public function sendOtp()
    {
        $email = trim((string)$this->request->getPost('email'));

        if (empty($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Silakan masukkan alamat email yang valid.');
        }

        $user = $this->userModel->where('email', $email)->where('aktif', true)->first();

        if (! $user) {
            return redirect()->back()->withInput()->with('error', 'Alamat email tidak terdaftar dalam sistem PT Rancang Bangun Sedaya.');
        }

        // Generate 6-digit OTP
        $otp = (string)random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + 300); // 5 menit kedepan

        // Simpan hash OTP (bukan kode aslinya) agar tidak terbaca walau database bocor
        $this->userModel->update($user['id'], [
            'otp_code'       => password_hash($otp, PASSWORD_DEFAULT),
            'otp_expires_at' => $expiresAt,
        ]);
        LogAktivitas::catat('otp_diminta', 'OTP lupa PIN dikirim ke email terdaftar', (int)$user['id'], $user['nama']);

        // Simpan sesi reset
        session()->set([
            'reset_user_id' => $user['id'],
            'reset_email'   => $user['email'],
        ]);

        // Kirim email via Gmail SMTP
        $emailConfig = config('Email');
        $emailService = \Config\Services::email();
        $emailService->setFrom($emailConfig->fromEmail, $emailConfig->fromName);
        $emailService->setTo($user['email']);
        $emailService->setSubject('Kode OTP Reset PIN - SPK PT Rancang Bangun Sedaya');

        $htmlMessage = view('auth/email_otp', [
            'user'      => $user,
            'otp'       => $otp,
            'expiresAt' => $expiresAt,
        ]);
        $emailService->setMessage($htmlMessage);

        $sent = false;
        try {
            $sent = $emailService->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Pengiriman SMTP OTP Gagal: ' . $e->getMessage());
        }

        if (! $sent) {
            return redirect()->back()->withInput()->with('error', 'Gagal mengirim email OTP ke ' . esc($user['email']) . '. Silakan periksa koneksi internet server atau hubungi Administrator.');
        }

        return redirect()->to(site_url('verifikasi-otp'))->with('success', 'Kode OTP 6-digit telah berhasil dikirimkan ke kotak masuk Gmail ' . esc($user['email']) . '. Silakan periksa pesan masuk atau folder spam Anda.');
    }

    /**
     * Halaman Input Verifikasi OTP
     */
    public function verifyOtpPage()
    {
        $userId = session()->get('reset_user_id');
        if (! $userId) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Sesi verifikasi telah berakhir. Silakan masukkan email kembali.');
        }

        $user = $this->userModel->find($userId);
        if (! $user) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Pengguna tidak ditemukan.');
        }

        return view('auth/verify_otp', [
            'user'       => $user,
            'email'      => session()->get('reset_email'),
            'expiresAt'  => $user['otp_expires_at'],
        ]);
    }

    /**
     * Proses Validasi Kode OTP
     */
    public function processVerifyOtp()
    {
        $userId = session()->get('reset_user_id');
        if (! $userId) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Sesi telah habis. Silakan ulangi proses.');
        }

        $user = $this->userModel->find($userId);
        if (! $user) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Pengguna tidak valid.');
        }

        if ($terkunci = $this->pesanTerkunci('otp')) {
            $this->userModel->update($user['id'], ['otp_code' => null, 'otp_expires_at' => null]);

            return redirect()->to(site_url('lupa-pin'))->with('error', $terkunci . ' Kode OTP sebelumnya sudah tidak berlaku.');
        }

        $inputOtp = trim((string)$this->request->getPost('otp'));

        if (empty($inputOtp) || strlen($inputOtp) !== 6 || ! ctype_digit($inputOtp)) {
            return redirect()->back()->with('error', 'Masukkan 6 digit kode OTP angka secara lengkap.');
        }

        if (empty($user['otp_code'])) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Tidak ada permintaan OTP aktif. Silakan kirim ulang kode.');
        }

        if (strtotime($user['otp_expires_at']) < time()) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Kode OTP telah kadaluarsa (melewati batas 5 menit). Silakan minta kode baru.');
        }

        if (! password_verify($inputOtp, (string)$user['otp_code'])) {
            $sisaPercobaan = $this->pembatas->catatGagal('otp', $this->request->getIPAddress());
            LogAktivitas::catat('otp_gagal', 'Kode OTP salah', (int)$user['id'], $user['nama']);

            if ($sisaPercobaan === 0) {
                // Batas percobaan habis: OTP dibatalkan
                $this->userModel->update($user['id'], ['otp_code' => null, 'otp_expires_at' => null]);
                LogAktivitas::catat('login_terkunci', 'Batas percobaan OTP terlampaui, OTP dibatalkan', (int)$user['id'], $user['nama']);

                return redirect()->to(site_url('lupa-pin'))->with('error', $this->pesanTerkunci('otp') . ' Kode OTP sebelumnya sudah tidak berlaku.');
            }

            return redirect()->back()->with('error', 'Kode OTP yang Anda masukkan salah. Sisa percobaan: ' . $sisaPercobaan . ' kali.');
        }

        // OTP valid: OTP langsung dihapus (sekali pakai) dan ID sesi diganti
        $this->pembatas->bersihkan('otp', $this->request->getIPAddress());
        $this->userModel->update($user['id'], ['otp_code' => null]);
        session()->regenerate(true);
        session()->set('otp_verified', true);

        return redirect()->to(site_url('buat-pin-baru'))->with('success', 'Kode OTP berhasil diverifikasi! Silakan buat 6 digit PIN baru.');
    }

    /**
     * Halaman Buat PIN Baru
     */
    public function resetPinPage()
    {
        $userId = session()->get('reset_user_id');
        $isVerified = session()->get('otp_verified');

        if (! $userId || ! $isVerified) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Akses ditolak. Anda harus memverifikasi kode OTP terlebih dahulu.');
        }

        return view('auth/reset_pin');
    }

    /**
     * Simpan PIN Baru ke Database
     */
    public function processResetPin()
    {
        $userId = session()->get('reset_user_id');
        $isVerified = session()->get('otp_verified');

        if (! $userId || ! $isVerified) {
            return redirect()->to(site_url('lupa-pin'))->with('error', 'Sesi tidak valid.');
        }

        $pin = trim((string)$this->request->getPost('pin'));
        $pinConfirm = trim((string)$this->request->getPost('pin_confirmation'));

        if (strlen($pin) !== 6 || ! ctype_digit($pin)) {
            return redirect()->back()->with('error', 'PIN harus tepat 6 digit angka.');
        }

        if ($pin !== $pinConfirm) {
            return redirect()->back()->with('error', 'Konfirmasi PIN tidak cocok dengan PIN baru.');
        }

        // PIN harus unik. Pesan sengaja tidak menyebut bahwa PIN itu milik akun lain.
        if ($this->userModel->pinSudahDipakai($pin, (int)$userId)) {
            return redirect()->back()->with('error', 'PIN tersebut tidak dapat digunakan. Silakan pilih kombinasi lain.');
        }

        // Update PIN hash dan bersihkan data OTP
        $this->userModel->update($userId, [
            'pin_hash'       => password_hash($pin, PASSWORD_BCRYPT),
            'otp_code'       => null,
            'otp_expires_at' => null,
        ]);

        $user = $this->userModel->find($userId);
        LogAktivitas::catat('pin_diatur_ulang', 'PIN baru dibuat melalui verifikasi OTP email', (int)$userId, $user['nama'] ?? null);

        // Bersihkan sesi pemulihan
        session()->remove(['reset_user_id', 'reset_email', 'otp_verified']);
        session()->regenerate(true);

        return redirect()->to(site_url('login'))->with('success', 'PIN baru berhasil diperbarui! Silakan masuk menggunakan PIN 6-digit Anda yang baru.');
    }

    /**
     * Keluar dari Sistem
     */
    public function logout()
    {
        if (session()->get('is_logged_in')) {
            LogAktivitas::catat('logout', 'Keluar dari sistem');
        }
        SesiService::akhiri();
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
        $this->response->setHeader('Pragma', 'no-cache');
        $this->response->setHeader('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        return redirect()->to(site_url('login'))->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
