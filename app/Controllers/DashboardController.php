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
            'jenisList'      => ['rumah', 'villa', 'gedung', 'kantor', 'kost', 'apartemen', 'interior', 'landscape', 'renovasi'],
        ]);
    }

    public function simpanProyekDanNilai()
    {
        try {
            $proyekId = (int)$this->request->getPost('proyek_id');
            $nama     = trim((string)$this->request->getPost('nama'));
            $kode     = trim((string)$this->request->getPost('kode'));
            $jenis    = trim((string)$this->request->getPost('jenis'));
            $klien    = trim((string)$this->request->getPost('klien'));
            $lokasi   = trim((string)$this->request->getPost('lokasi'));
            $nilaiRab = (float)$this->request->getPost('nilai_rab');

            $tglMulai   = (string)$this->request->getPost('tanggal_mulai');
            $tglRencana = (string)$this->request->getPost('tanggal_selesai_rencana');
            $tglAktual  = (string)$this->request->getPost('tanggal_selesai_aktual');

            // C5 membandingkan durasi aktual dengan durasi rencana, jadi ketiga tanggal wajib valid
            $galatTanggal = EvaluasiService::validasiTanggal($tglMulai, $tglRencana, $tglAktual);
            if ($galatTanggal !== null) {
                return redirect()->back()->withInput()->with('error', $galatTanggal);
            }

            if (empty($nama)) {
                return redirect()->back()->withInput()->with('error', 'Nama proyek wajib diisi.');
            }

            if (empty($kode)) {
                $kode = 'PRJ-' . strtoupper(substr($jenis ?: 'GEN', 0, 3)) . '-' . sprintf('%02d', mt_rand(1, 99));
            }

            // 1. Simpan atau Update Master Proyek (Dengan Proteksi Anti-Duplicate Key)
            $proyekData = [
                'nama'                    => $nama,
                'kode'                    => $kode,
                'jenis'                   => $jenis ?: 'rumah',
                'klien'                   => $klien ?: '-',
                'lokasi'                  => $lokasi ?: 'Bogor',
                'nilai_rab'               => $nilaiRab > 0 ? $nilaiRab : 100000000,
                'tanggal_mulai'           => $tglMulai,
                'tanggal_selesai_rencana' => $tglRencana,
            ];

            if ($proyekId > 0) {
                // Jika sedang edit, cek apakah kode bentrok dengan proyek lain
                $clash = $this->proyekModel->where('kode', $kode)->where('id !=', $proyekId)->first();
                if ($clash) {
                    $proyekData['kode'] = $kode . '-' . $proyekId;
                }
                $this->proyekModel->update($proyekId, $proyekData);
            } else {
                // Jika tambah baru: periksa apakah kode proyek ini sudah pernah ada di database
                $existingByKode = $this->proyekModel->where('kode', $kode)->first();
                if ($existingByKode) {
                    // Update master proyek yang sudah ada untuk mencegah crash "proyek_kode_key duplicate"
                    $proyekId = (int)$existingByKode['id'];
                    $this->proyekModel->update($proyekId, $proyekData);
                } else {
                    $this->proyekModel->insert($proyekData);
                    $proyekId = $this->proyekModel->getInsertID();
                }
            }

            // 2. Periode Aktif
            $periodeId = (int)$this->request->getPost('periode_id');
            if ($periodeId <= 0) {
                $activePeriode = $this->getOrCreateActivePeriode();
                $periodeId     = $activePeriode['id'];
            }

            // 3. Raw Evaluation Values (Kriteria C1 - C7)
            $skorMutu       = min(3, max(1, (int)$this->request->getPost('skor_mutu_fisik') ?: 3));
            $biayaRealisasi = (float)$this->request->getPost('biaya_realisasi');
            $skorFoto       = (int)$this->request->getPost('skor_foto_progres') ?: 3;
            $skorBast       = (int)$this->request->getPost('skor_bast') ?: 3;
            $skorKepuasan   = (int)$this->request->getPost('skor_kepuasan_klien') ?: 3;
            $skorK3         = (int)$this->request->getPost('skor_k3') ?: 3;

            $penilaianData = [
                'periode_id'             => $periodeId,
                'proyek_id'              => $proyekId,
                'skor_mutu_fisik'        => $skorMutu,
                'biaya_realisasi'        => $biayaRealisasi > 0 ? $biayaRealisasi : $nilaiRab,
                'skor_foto_progres'      => $skorFoto,
                'skor_bast'              => $skorBast,
                'skor_kepuasan_klien'    => $skorKepuasan,
                'skor_k3'                => $skorK3,
                'tanggal_selesai_aktual' => $tglAktual,
            ];

            $existing = $this->penilaianModel
                ->where('periode_id', $periodeId)
                ->where('proyek_id', $proyekId)
                ->first();

            if ($existing) {
                $this->penilaianModel->update($existing['id'], $penilaianData);
            } else {
                $this->penilaianModel->insert($penilaianData);
            }

            // 4. Hitung Ulang Peringkat SAW Secara Real-Time
            $this->executeSawCalculation($periodeId);

            LogAktivitas::catat('proyek_disimpan', 'Proyek ' . ($proyekData['kode'] ?? $kode) . ' "' . $nama . '" ' . ((int)$this->request->getPost('proyek_id') > 0 ? 'diubah' : 'ditambahkan'));

            return redirect()->to(site_url('dashboard/' . $periodeId))
                ->with('success', 'Data proyek "' . esc($nama) . '" dan nilai evaluasi berhasil disimpan! Peringkat telah otomatis diperbarui.');
        } catch (\Throwable $e) {
            log_message('error', 'Gagal Simpan Proyek: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan proyek: ' . $e->getMessage());
        }
    }

    public function hitungUlang(?int $periodeId = null)
    {
        if ($periodeId === null) {
            $activePeriode = $this->getOrCreateActivePeriode();
            $periodeId     = $activePeriode['id'];
        }

        $this->executeSawCalculation($periodeId);

        return redirect()->to(site_url('dashboard/' . $periodeId))
            ->with('success', 'Kalkulasi SAW berhasil diselesaikan! Peringkat kinerja proyek telah diperbarui.');
    }

    public function hapusProyek(int $proyekId)
    {
        try {
            $activePeriode = $this->getOrCreateActivePeriode();
            $periodeId     = $activePeriode['id'];

            $proyek = $this->proyekModel->find($proyekId);

            $this->penilaianModel->where('periode_id', $periodeId)->where('proyek_id', $proyekId)->delete();
            $this->hasilSawModel->where('periode_id', $periodeId)->where('proyek_id', $proyekId)->delete();

            // Bersihkan juga master proyek jika tidak ada penilaian lain agar kode proyek bisa digunakan kembali secara bersih
            $remainingPenilaian = $this->penilaianModel->where('proyek_id', $proyekId)->countAllResults();
            if ($remainingPenilaian === 0) {
                $this->proyekModel->delete($proyekId);
            }

            $this->executeSawCalculation($periodeId);
            LogAktivitas::catat('proyek_dihapus', 'Proyek ' . ($proyek['kode'] ?? ('#' . $proyekId)) . ' "' . ($proyek['nama'] ?? '-') . '" dihapus');

            return redirect()->to(site_url('dashboard/' . $periodeId))
                ->with('success', 'Proyek berhasil dihapus dari evaluasi dan peringkat telah diperbarui.');
        } catch (\Throwable $e) {
            log_message('error', 'Gagal Hapus Proyek: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus proyek: ' . $e->getMessage());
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
            return redirect()->to(site_url('dashboard'))->with('error', 'Rincian perhitungan tidak dapat ditampilkan: ' . $e->getMessage());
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
