<?php

namespace App\Controllers;

use App\Models\LogAktivitasModel;
use App\Services\LogAktivitas;

class LogAktivitasController extends BaseController
{
    public function index()
    {
        $aksi  = (string)$this->request->getGet('aksi');
        $model = new LogAktivitasModel();

        if ($aksi !== '' && isset(LogAktivitas::AKSI[$aksi])) {
            $model->where('aksi', $aksi);
        } else {
            $aksi = '';
        }

        $logs = $model->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->paginate(25);

        return view('log_aktivitas/index', [
            'title'      => 'Log Aktivitas',
            'page_title' => 'Log Aktivitas Pengguna',
            'logs'       => $logs,
            'pager'      => $model->pager,
            'aksiDipilih'=> $aksi,
            'daftarAksi' => LogAktivitas::AKSI,
            'jumlahBisaDihapus' => (new LogAktivitasModel())->where('aksi !=', 'log_dibersihkan')->countAllResults(),
        ]);
    }

    /**
     * Kosongkan log. Catatan "Log dibersihkan" selalu disimpan, sehingga tetap
     * terlihat siapa yang menghapus, kapan, dan berapa banyak.
     */
    public function bersihkan()
    {
        $db = \Config\Database::connect();
        $db->table('log_aktivitas')->where('aksi !=', 'log_dibersihkan')->delete();
        $jumlah = $db->affectedRows();

        if ($jumlah < 1) {
            return redirect()->to(site_url('log-aktivitas'))->with('error', 'Tidak ada catatan yang perlu dibersihkan.');
        }

        LogAktivitas::catat('log_dibersihkan', $jumlah . ' catatan aktivitas dihapus');

        return redirect()->to(site_url('log-aktivitas'))->with('success', $jumlah . ' catatan aktivitas berhasil dibersihkan.');
    }
}
