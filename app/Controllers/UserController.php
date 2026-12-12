<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\LogAktivitas;

class UserController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $users = $this->userModel->orderBy('id', 'ASC')->findAll();

        return view('users/index', [
            'title'      => 'Manajemen Pengguna',
            'page_title' => 'Kelola Akun Pengguna & Hak Akses',
            'users'      => $users,
        ]);
    }

    public function create()
    {
        return view('users/form', [
            'title'      => 'Tambah Pengguna',
            'page_title' => 'Tambah Akun Pengguna Baru',
            'user'       => null,
        ]);
    }

    public function store()
    {
        $rules = [
            'nama'     => 'required|min_length[3]|max_length[100]',
            'username' => 'required|min_length[3]|max_length[50]|is_unique[users.username]',
            'email'    => 'required|valid_email|max_length[150]',
            'password' => 'required|min_length[5]',
            'pin'      => 'required|exact_length[6]|numeric',
            'role'     => 'permit_empty|in_list[admin]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // PIN wajib diisi dan unik: login PIN mencocokkan PIN ke seluruh akun aktif
        $pin = trim((string)$this->request->getPost('pin'));
        if ($this->pinSudahDipakai($pin)) {
            return redirect()->back()->withInput()->with('error', 'PIN tersebut sudah dipakai akun lain. Gunakan PIN yang berbeda.');
        }

        $this->userModel->insert([
            'nama'          => trim((string)$this->request->getPost('nama')),
            'username'      => trim((string)$this->request->getPost('username')),
            'email'         => trim((string)$this->request->getPost('email')),
            'password_hash' => password_hash((string)$this->request->getPost('password'), PASSWORD_BCRYPT),
            'pin_hash'      => password_hash($pin, PASSWORD_BCRYPT),
            'role'          => 'admin',
            'aktif'         => true,
        ]);

        LogAktivitas::catat('pengguna_ditambah', 'Akun "' . trim((string)$this->request->getPost('username')) . '" ditambahkan');

        return redirect()->to(site_url('users'))->with('success', 'Akun pengguna berhasil ditambahkan dengan PIN akses aktif.');
    }

    public function edit(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to(site_url('users'))->with('error', 'Pengguna tidak ditemukan.');
        }

        return view('users/form', [
            'title'      => 'Ubah Pengguna',
            'page_title' => 'Edit Pengguna: ' . esc($user['nama']),
            'user'       => $user,
        ]);
    }

    public function update(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to(site_url('users'))->with('error', 'Pengguna tidak ditemukan.');
        }

        $rules = [
            'nama'     => 'required|min_length[3]|max_length[100]',
            'username' => "required|min_length[3]|max_length[50]|is_unique[users.username,id,{$id}]",
            'email'    => 'required|valid_email|max_length[150]',
            'pin'      => 'permit_empty|exact_length[6]|numeric',
            'role'     => 'permit_empty|in_list[admin]',
        ];

        $newPassword = (string)$this->request->getPost('password');
        if (! empty($newPassword)) {
            $rules['password'] = 'min_length[5]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $updateData = [
            'nama'     => trim((string)$this->request->getPost('nama')),
            'username' => trim((string)$this->request->getPost('username')),
            'email'    => trim((string)$this->request->getPost('email')),
            'role'     => 'admin',
        ];

        if (! empty($newPassword)) {
            $updateData['password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT);
        }

        $newPin = trim((string)$this->request->getPost('pin'));
        if (! empty($newPin)) {
            if ($this->pinSudahDipakai($newPin, $id)) {
                return redirect()->back()->withInput()->with('error', 'PIN tersebut sudah dipakai akun lain. Gunakan PIN yang berbeda.');
            }
            $updateData['pin_hash'] = password_hash($newPin, PASSWORD_BCRYPT);
        }

        $this->userModel->update($id, $updateData);
        LogAktivitas::catat('pengguna_diubah', 'Data akun "' . $updateData['username'] . '" diubah'
            . (! empty($newPassword) ? ', password diganti' : '')
            . (! empty($newPin) ? ', PIN diganti' : ''));

        return redirect()->to(site_url('users'))->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->to(site_url('users'))->with('error', 'Pengguna tidak ditemukan.');
        }

        // Prevent deactivating own account
        if ($user['id'] == session()->get('user_id')) {
            return redirect()->to(site_url('users'))->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $newStatus = ! $user['aktif'];
        $this->userModel->update($id, ['aktif' => $newStatus]);

        $statusMsg = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        LogAktivitas::catat('pengguna_status', 'Akun "' . $user['username'] . '" ' . $statusMsg);
        return redirect()->to(site_url('users'))->with('success', "Akun pengguna {$user['nama']} berhasil {$statusMsg}.");
    }

    /**
     * Apakah PIN sudah dipakai akun lain (dibandingkan dengan hash PIN setiap akun).
     */
    private function pinSudahDipakai(string $pin, ?int $kecualiId = null): bool
    {
        foreach ($this->userModel->findAll() as $u) {
            if ($kecualiId !== null && (int)$u['id'] === $kecualiId) {
                continue;
            }
            if (! empty($u['pin_hash']) && password_verify($pin, $u['pin_hash'])) {
                return true;
            }
        }

        return false;
    }
}
