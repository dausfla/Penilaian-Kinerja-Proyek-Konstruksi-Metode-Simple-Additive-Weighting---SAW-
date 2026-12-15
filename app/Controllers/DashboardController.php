<?php

namespace App\Controllers;

use App\Models\HasilSawModel;
use App\Models\KriteriaModel;
use App\Models\PengaturanModel;
use App\Models\PenilaianModel;
use App\Models\PeriodePenilaianModel;
use App\Models\ProyekModel;
use App\Models\UserModel;
use App\Services\EvaluasiService;
use App\Services\LogAktivitas;
use App\Services\SawService;
use Dompdf\Dompdf;
use Dompdf\Options;

class DashboardController extends BaseController
{
    protected ProyekModel $proyekModel;
    protected PeriodePenilaianModel $periodeModel;
    protected PenilaianModel $penilaianModel;
    protected HasilSawModel $hasilSawModel;
    protected KriteriaModel $kriteriaModel;
    protected PengaturanModel $pengaturanModel;
    protected SawService $sawService;
    protected EvaluasiService $evaluasiService;

    public function __construct()
    {
        $this->proyekModel     = new ProyekModel();
        $this->periodeModel    = new PeriodePenilaianModel();
        $this->penilaianModel  = new PenilaianModel();
        $this->hasilSawModel   = new HasilSawModel();
        $this->kriteriaModel   = new KriteriaModel();
        $this->pengaturanModel = new PengaturanModel();
        $this->sawService      = new SawService();
        $this->evaluasiService = new EvaluasiService();
    }

    public function index(?int $periodeId = null)
    {
        $allPeriodes = $this->periodeModel->orderBy('tanggal_penilaian', 'DESC')->findAll();

        if ($periodeId === null) {
            $activePeriode = $this->getOrCreateActivePeriode();
        } else {
            $activePeriode = $this->periodeModel->find($periodeId);
            if (! $activePeriode) {
                return redirect()->to(site_url('dashboard'))->with('error', 'Sesi evaluasi tidak ditemukan.');
            }
        }

        // Fetch or auto-calculate results
        $hasilList = $this->hasilSawModel->getHasilWithProyek($activePeriode['id']);
        $penilaians = $this->penilaianModel->getPenilaianWithProyek($activePeriode['id']);

        if (! empty($penilaians) && (empty($hasilList) || ! isset($hasilList[0]['c6']) || empty($hasilList[0]['c6']))) {
            $this->executeSawCalculation($activePeriode['id']);
            $hasilList = $this->hasilSawModel->getHasilWithProyek($activePeriode['id']);
        }

        // Map raw penilaian data to project ID
        $penMap = [];
        foreach ($penilaians as $pen) {
            $penMap[$pen['proyek_id']] = $pen;
        }

        foreach ($hasilList as &$h) {
            $h['raw'] = $penMap[$h['proyek_id']] ?? null;
        }
        unset($h);

        // Peringkat hanya bermakna jika ada pembanding (minimal 2 proyek)
        $dapatDibandingkan = count($hasilList) >= EvaluasiService::MIN_PROYEK_PEMBANDING;

        // Category counters
        $kategoriCount = ['Baik' => 0, 'Perlu Perhatian' => 0, 'Berisiko/Terlambat' => 0];
        if ($dapatDibandingkan) {
            foreach ($hasilList as $h) {
                $kat = $h['kategori'];
                if (isset($kategoriCount[$kat])) {
                    $kategoriCount[$kat]++;
                }
            }
        }

        $allProyeks = $this->proyekModel->orderBy('nama', 'ASC')->findAll();
        $settings   = $this->pengaturanModel->getAllAsMap();

        return view('dashboard/index', [
            'title'          => 'Evaluasi & Peringkat Proyek',
            'page_title'     => 'Evaluasi & Peringkat Proyek',
            'allPeriodes'    => $allPeriodes,
            'activePeriode'  => $activePeriode,
            'hasilList'      => $hasilList,
            'kategoriCount'  => $kategoriCount,
            'dapatDibandingkan' => $dapatDibandingkan,
            'minProyek'      => EvaluasiService::MIN_PROYEK_PEMBANDING,
            'allProyeks'     => $allProyeks,
            'settings'       => $settings,
            'batasBaik'      => (float)($settings['batas_baik'] ?? 0.80),
            'batasPerhatian' => (float)($settings['batas_perhatian'] ?? 0.60),
            'jenisList'      => EvaluasiService::JENIS_PROYEK,
            'isianLama'      => $this->isianLama(),
        ]);
    }

    public function simpanProyekDanNilai()
    {
        $isian = (array)$this->request->getPost();
        $galat = EvaluasiService::validasiIsian($isian);
        if ($galat !== []) {
            return redirect()->back()->withInput()->with('errors', $galat);
        }

        $db = \Config\Database::connect();

        try {
            $proyekId = (int)($isian['proyek_id'] ?? 0);
            $proyekBaru = $proyekId <= 0;
            $nama  = trim($isian['nama']);
            $kode  = trim((string)($isian['kode'] ?? ''));
            $jenis = trim($isian['jenis']);

            if (! $proyekBaru && ! $this->proyekModel->find($proyekId)) {
                return redirect()->to(site_url('dashboard'))->with('error', 'Proyek yang akan diubah tidak ditemukan.');
            }

            $periode = $this->periodeDariForm();
            if (! $periode) {
                return redirect()->to(site_url('dashboard'))->with('error', 'Sesi evaluasi tidak ditemukan.');
            }
            $periodeId = (int)$periode['id'];

            if ($kode === '') {
                $kode = $this->proyekModel->kodeBerikutnya($jenis);
            }

            // Kode yang sudah dipakai ditolak agar data proyek lain tidak tertimpa
            $pemilikKode = $this->proyekModel->where('kode', $kode)->first();
            if ($pemilikKode && (int)$pemilikKode['id'] !== $proyekId) {
                return redirect()->back()->withInput()->with('error', 'Kode proyek "' . esc($kode) . '" sudah dipakai oleh proyek "'
                    . esc($pemilikKode['nama']) . '". Gunakan kode lain atau kosongkan agar dibuat otomatis.');
            }

            $proyekData = [
                'nama'                    => $nama,
                'kode'                    => $kode,
                'jenis'                   => $jenis,
                'klien'                   => trim($isian['klien']),
                'lokasi'                  => trim($isian['lokasi']),
                'nilai_rab'               => trim($isian['nilai_rab']),
                'tanggal_mulai'           => trim($isian['tanggal_mulai']),
                'tanggal_selesai_rencana' => trim($isian['tanggal_selesai_rencana']),
            ];

            // Data proyek dan nilainya disimpan bersama: berhasil semua atau batal semua
            $db->transBegin();

            if ($proyekBaru) {
                $proyekId = (int)$this->proyekModel->insert($proyekData);
            } else {
                $this->proyekModel->update($proyekId, $proyekData);
            }

            $penilaianData = [
                'periode_id'             => $periodeId,
                'proyek_id'              => $proyekId,
                'biaya_realisasi'        => trim($isian['biaya_realisasi']),
                'tanggal_selesai_aktual' => trim($isian['tanggal_selesai_aktual']),
            ];
            foreach (array_keys(EvaluasiService::KOLOM_SKOR) as $kolom) {
                $penilaianData[$kolom] = (int)$isian[$kolom];
            }

            $existing = $this->penilaianModel
                ->where('periode_id', $periodeId)
                ->where('proyek_id', $proyekId)
                ->first();

            if ($existing) {
                $this->penilaianModel->update($existing['id'], $penilaianData);
            } else {
                $this->penilaianModel->insert($penilaianData);
            }

            $this->executeSawCalculation($periodeId);
            $db->transCommit();

            LogAktivitas::catat('proyek_disimpan', 'Proyek ' . $kode . ' "' . $nama . '" ' . ($proyekBaru ? 'ditambahkan' : 'diubah'));

            return redirect()->to(site_url('dashboard/' . $periodeId))
                ->with('success', 'Data proyek "' . esc($nama) . '" dan nilai evaluasi berhasil disimpan! Peringkat telah otomatis diperbarui.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal Simpan Proyek: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Proyek gagal disimpan karena gangguan pada sistem. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    public function hitungUlang()
    {
        $periode = $this->periodeDariForm();
        if (! $periode) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Sesi evaluasi tidak ditemukan.');
        }

        $this->executeSawCalculation((int)$periode['id']);

        return redirect()->to(site_url('dashboard/' . $periode['id']))
            ->with('success', 'Kalkulasi SAW berhasil diselesaikan! Peringkat kinerja proyek telah diperbarui.');
    }

    public function hapusProyek(int $proyekId)
    {
        $periode = $this->periodeDariForm();
        $proyek  = $this->proyekModel->find($proyekId);
        if (! $periode || ! $proyek) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Proyek atau sesi evaluasi tidak ditemukan.');
        }

        $periodeId = (int)$periode['id'];
        $db        = \Config\Database::connect();

        try {
            $db->transBegin();

            $this->penilaianModel->where('periode_id', $periodeId)->where('proyek_id', $proyekId)->delete();
            $this->hasilSawModel->where('periode_id', $periodeId)->where('proyek_id', $proyekId)->delete();

            // Bersihkan juga master proyek jika tidak ada penilaian lain agar kode proyek bisa digunakan kembali secara bersih
            $remainingPenilaian = $this->penilaianModel->where('proyek_id', $proyekId)->countAllResults();
            if ($remainingPenilaian === 0) {
                $this->proyekModel->delete($proyekId);
            }

            $this->executeSawCalculation($periodeId);
            $db->transCommit();

            LogAktivitas::catat('proyek_dihapus', 'Proyek ' . $proyek['kode'] . ' "' . $proyek['nama'] . '" dihapus');

            return redirect()->to(site_url('dashboard/' . $periodeId))
                ->with('success', 'Proyek berhasil dihapus dari evaluasi dan peringkat telah diperbarui.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal Hapus Proyek: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Proyek gagal dihapus karena gangguan pada sistem. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    public function pdf(?int $periodeId = null)
    {
        if ($periodeId === null) {
            $periode = $this->getOrCreateActivePeriode();
            $periodeId = $periode['id'];
        } else {
            $periode = $this->periodeModel->find($periodeId);
            if (! $periode) {
                return redirect()->to(site_url('dashboard'))->with('error', 'Sesi evaluasi tidak ditemukan.');
            }
        }

        $hasilList = $this->hasilSawModel->getHasilWithProyek($periodeId);
        if (empty($hasilList)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Belum ada data proyek yang dinilai.');
        }

        $kriterias = $this->kriteriaModel->orderBy('kode', 'ASC')->findAll();
        $settings  = $this->pengaturanModel->getAllAsMap();

        try {
            $rincian = $this->evaluasiService->hitung($periodeId);
        } catch (\Throwable $e) {
            $rincian = [];
        }

        $html = view('hasil/pdf', [
            'periode'        => $periode,
            'hasilList'      => $hasilList,
            'rincian'        => $rincian,
            'dapatDibandingkan' => count($hasilList) >= EvaluasiService::MIN_PROYEK_PEMBANDING,
            'minProyek'      => EvaluasiService::MIN_PROYEK_PEMBANDING,
            'kriterias'      => $kriterias,
            'settings'       => $settings,
            'batasBaik'      => (float)($settings['batas_baik'] ?? 0.80),
            'batasPerhatian' => (float)($settings['batas_perhatian'] ?? 0.60),
            'printedBy'      => session()->get('user_nama') ?: 'Muhamad Firdaus',
            'printDate'      => date('d F Y H:i'),
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'Laporan_Penilaian_Kinerja_Proyek_PT_Rancang_Bangun_Sedaya.pdf';
        $dompdf->stream($filename, ['Attachment' => false]);
        exit;
    }

    /**
     * Rincian perhitungan skor kinerja: nilai kriteria, penyetaraan (normalisasi),
     * kontribusi terbobot, hingga skor akhir tiap proyek.
     */
    public function rincian(?int $periodeId = null)
    {
        if ($periodeId === null) {
            $periode = $this->getOrCreateActivePeriode();
        } else {
            $periode = $this->periodeModel->find($periodeId);
            if (! $periode) {
                return redirect()->to(site_url('dashboard'))->with('error', 'Sesi evaluasi tidak ditemukan.');
            }
        }

        try {
            $rincian = $this->evaluasiService->hitung((int)$periode['id']);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal menampilkan rincian: ' . $e->getMessage());

            return redirect()->to(site_url('dashboard'))->with('error', 'Rincian perhitungan tidak dapat ditampilkan. Periksa total bobot kriteria di menu Pengaturan.');
        }

        $jumlahProyek = count($rincian['results'] ?? []);

        return view('dashboard/rincian', [
            'title'             => 'Rincian Perhitungan Skor Kinerja',
            'page_title'        => 'Rincian Perhitungan Skor Kinerja',
            'periode'           => $periode,
            'rincian'           => $rincian,
            'jumlahProyek'      => $jumlahProyek,
            'dapatDibandingkan' => $jumlahProyek >= EvaluasiService::MIN_PROYEK_PEMBANDING,
            'minProyek'         => EvaluasiService::MIN_PROYEK_PEMBANDING,
        ]);
    }

    protected function executeSawCalculation(int $periodeId): array
    {
        return $this->evaluasiService->hitungDanSimpan($periodeId);
    }

    /** Sesi evaluasi yang dikirim form; memakai sesi aktif jika tidak disebutkan. */
    protected function periodeDariForm(): ?array
    {
        $periodeId = (int)$this->request->getPost('periode_id');

        return $periodeId > 0 ? $this->periodeModel->find($periodeId) : $this->getOrCreateActivePeriode();
    }

    /** Isian form yang ditolak, untuk ditampilkan lagi agar pengguna tidak mengetik ulang. */
    protected function isianLama(): ?array
    {
        $lama = session()->getFlashdata('_ci_old_input')['post'] ?? null;
        if (! is_array($lama) || ! isset($lama['nilai_rab'])) {
            return null;
        }

        $kolom = array_merge(
            ['proyek_id', 'nama', 'kode', 'jenis', 'klien', 'lokasi', 'nilai_rab', 'biaya_realisasi',
                'tanggal_mulai', 'tanggal_selesai_rencana', 'tanggal_selesai_aktual'],
            array_keys(EvaluasiService::KOLOM_SKOR)
        );

        return array_filter(array_intersect_key($lama, array_flip($kolom)), 'is_scalar');
    }

    protected function getOrCreateActivePeriode(): array
    {
        $periode = $this->periodeModel
            ->orderBy('id', 'DESC')
            ->first();

        if (! $periode) {
            $admin   = (new UserModel())->where('username', 'admin')->first();
            $adminId = $admin['id'] ?? 1;

            $this->periodeModel->insert([
                'nama'              => 'Evaluasi Kinerja Proyek ' . date('Y'),
                'tanggal_penilaian' => date('Y-m-d'),
                'status'            => 'draft',
                'created_by'        => $adminId,
            ]);
            $periodeId = $this->periodeModel->getInsertID();
            $periode   = $this->periodeModel->find($periodeId);
        }

        return $periode;
    }
}
