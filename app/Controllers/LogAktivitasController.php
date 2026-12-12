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
        ]);
    }
}
