<?php

namespace App\Controllers;

use App\Models\KriteriaModel;
use App\Models\PengaturanModel;
use App\Services\EvaluasiService;
use App\Services\LogAktivitas;

class KriteriaController extends BaseController
{
    protected KriteriaModel $kriteriaModel;
    protected PengaturanModel $pengaturanModel;

    public function __construct()
    {
        $this->kriteriaModel   = new KriteriaModel();
        $this->pengaturanModel = new PengaturanModel();
    }

    public function index()
    {
        $kriteria = $this->kriteriaModel->orderBy('kode', 'ASC')->findAll();
        $settings = $this->pengaturanModel->getAllAsMap();

        $totalBobot = 0.0;
        foreach ($kriteria as $k) {
            $totalBobot += (float)$k['bobot'];
        }

        return view('kriteria/index', [
            'title'          => 'Kriteria & Bobot Penilaian',
            'page_title'     => 'Kriteria, Bobot & Batas Kategori',
            'kriteria'       => $kriteria,
            'totalBobot'     => round($totalBobot, 4),
            'batasBaik'      => (float)($settings['batas_baik'] ?? 0.80),
            'batasPerhatian' => (float)($settings['batas_perhatian'] ?? 0.60),
        ]);
    }

    public function update()
    {
        $items = $this->request->getPost('kriteria');
        if (! is_array($items) || empty($items)) {
            return redirect()->back()->with('error', 'Data kriteria tidak valid.');
        }

        // Ketujuh kriteria harus dikirim lengkap, karena total bobot dihitung dari semuanya
        $idTersimpan = array_map('intval', $this->kriteriaModel->findColumn('id') ?? []);
        $idDikirim   = array_map('intval', array_keys($items));
        sort($idTersimpan);
        sort($idDikirim);
        if ($idTersimpan !== $idDikirim) {
            return redirect()->back()->with('error', 'Data kriteria tidak lengkap. Muat ulang halaman lalu coba lagi.');
        }

        // Calculate total weight
        $totalBobot = 0.0;
        foreach ($items as $item) {
            $nama    = is_scalar($item['nama'] ?? null) ? trim((string)$item['nama']) : '';
            $atribut = $item['atribut'] ?? null;
            if ($nama === '' || mb_strlen($nama) > 100 || ! in_array($atribut, ['benefit', 'cost'], true) || ! is_numeric($item['bobot'] ?? null)) {
                return redirect()->back()->withInput()->with('error', 'Nama, atribut (benefit/cost), dan bobot setiap kriteria wajib diisi dengan benar.');
            }
            $bobot = (float)($item['bobot'] ?? 0);
            if ($bobot <= 0) {
                return redirect()->back()->withInput()->with('error', 'Bobot setiap kriteria harus lebih besar dari 0.');
            }
            $totalBobot += $bobot;
        }

        // Strictly check if total weight is 1.00 (tolerance 0.0001)
        if (abs($totalBobot - 1.00) > 0.0001) {
            return redirect()->back()->withInput()->with(
                'error',
                sprintf('Total bobot harus tepat 1,00 (100%%). Total saat ini: %.4f. Perubahan tidak dapat disimpan.', $totalBobot)
            );
        }

        // Simpan bersama: berhasil semua atau batal semua
        $db = \Config\Database::connect();
        $db->transStart();
        foreach ($items as $id => $data) {
            $this->kriteriaModel->update((int)$id, [
                'nama'    => trim((string)$data['nama']),
                'atribut' => strtolower(trim((string)$data['atribut'])),
                'bobot'   => (float)$data['bobot'],
            ]);
        }
        $db->transComplete();

        // Peringkat langsung mengikuti bobot terbaru
        (new EvaluasiService())->hitungUlangSemua();

        $ringkas = [];
        foreach ($this->kriteriaModel->orderBy('kode', 'ASC')->findAll() as $k) {
            $ringkas[] = $k['kode'] . '=' . rtrim(rtrim(number_format((float)$k['bobot'], 4, '.', ''), '0'), '.') . ' (' . $k['atribut'] . ')';
        }
        LogAktivitas::catat('bobot_diubah', 'Bobot baru: ' . implode(', ', $ringkas));

        return redirect()->to(site_url('kriteria'))->with('success', 'Kriteria dan bobot berhasil diperbarui (total 1,00). Peringkat seluruh proyek telah dihitung ulang dengan bobot terbaru.');
    }

    public function updatePengaturan()
    {
        $rules = [
            'batas_baik'      => 'required|numeric|greater_than[0]|less_than[1]',
            'batas_perhatian' => 'required|numeric|greater_than[0]|less_than[1]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $batasBaik      = (float)$this->request->getPost('batas_baik');
        $batasPerhatian = (float)$this->request->getPost('batas_perhatian');

        if ($batasPerhatian >= $batasBaik) {
            return redirect()->back()->withInput()->with('error', 'Batas kategori "Perlu Perhatian" harus lebih kecil dari batas "Baik".');
        }

        $this->pengaturanModel->setSetting('batas_baik', (string)$batasBaik);
        $this->pengaturanModel->setSetting('batas_perhatian', (string)$batasPerhatian);

        // Kategori proyek langsung mengikuti batas terbaru
        (new EvaluasiService())->hitungUlangSemua();
        LogAktivitas::catat('batas_diubah', 'Batas Baik = ' . $batasBaik . ', batas Perlu Perhatian = ' . $batasPerhatian);

        return redirect()->to(site_url('kriteria'))->with('success', 'Batas kategori kinerja berhasil diperbarui. Kategori seluruh proyek telah disesuaikan.');
    }
}
