<?php

namespace App\Services;

use App\Models\HasilSawModel;
use App\Models\KriteriaModel;
use App\Models\PengaturanModel;
use App\Models\PenilaianModel;
use App\Models\PeriodePenilaianModel;
use Throwable;

/**
 * EvaluasiService
 *
 * Menghubungkan data penilaian di database dengan SawService:
 * menyusun nilai kriteria tiap proyek, menjalankan perhitungan,
 * dan menyimpan hasil peringkat. Dipakai bersama oleh dashboard
 * dan halaman pengaturan agar hasil selalu sinkron dengan bobot terbaru.
 */
class EvaluasiService
{
    /** Jumlah proyek minimal agar peringkat dapat dibandingkan. */
    public const MIN_PROYEK_PEMBANDING = 2;

    public const JENIS_PROYEK = ['rumah', 'villa', 'gedung', 'kantor', 'kost', 'apartemen', 'interior', 'landscape', 'renovasi'];

    /** Kolom skor kualitatif (skala 1-3) beserta labelnya. */
    public const KOLOM_SKOR = [
        'skor_mutu_fisik'     => 'C1 Mutu & Kualitas Hasil Fisik',
        'skor_foto_progres'   => 'C3 Dokumentasi Foto Progres',
        'skor_bast'           => 'C4 Ketepatan & Kualitas BAST',
        'skor_kepuasan_klien' => 'C6 Tingkat Kepuasan Klien',
        'skor_k3'             => 'C7 Penerapan K3',
    ];

    protected PenilaianModel $penilaianModel;
    protected HasilSawModel $hasilSawModel;
    protected KriteriaModel $kriteriaModel;
    protected PengaturanModel $pengaturanModel;
    protected PeriodePenilaianModel $periodeModel;
    protected SawService $sawService;

    public function __construct()
    {
        $this->penilaianModel  = new PenilaianModel();
        $this->hasilSawModel   = new HasilSawModel();
        $this->kriteriaModel   = new KriteriaModel();
        $this->pengaturanModel = new PengaturanModel();
        $this->periodeModel    = new PeriodePenilaianModel();
        $this->sawService      = new SawService();
    }

    /**
     * Hitung skor seluruh proyek pada satu sesi evaluasi tanpa menyimpan.
     * Mengembalikan output lengkap SawService (matriks X, R, W, nilai min/max)
     * ditambah daftar proyek, atau array kosong jika belum ada data.
     */
    public function hitung(int $periodeId): array
    {
        $penilaians = $this->penilaianModel->getPenilaianWithProyek($periodeId);
        if (empty($penilaians)) {
            return [];
        }

        $kriterias = $this->kriteriaModel->orderBy('kode', 'ASC')->findAll();
        $settings  = $this->pengaturanModel->getAllAsMap();

        $alternatives = [];
        foreach ($penilaians as $pen) {
            $rawValues = self::nilaiMentah($pen);

            $alternatives[] = [
                'id'       => $pen['proyek_id'],
                'nama'     => $pen['proyek_nama'],
                'kode'     => $pen['proyek_kode'],
                'criteria' => $this->sawService->calculateCriteriaValues($rawValues),
                'raw'      => $rawValues,
            ];
        }

        $output = $this->sawService->calculateSaw($alternatives, $kriterias, [
            'batas_baik'      => (float)($settings['batas_baik'] ?? 0.80),
            'batas_perhatian' => (float)($settings['batas_perhatian'] ?? 0.60),
        ]);

        $output['alternatives'] = $alternatives;

        return $output;
    }

    /**
     * Susun nilai mentah satu proyek dari baris penilaian (+ data proyek).
     * Dipakai oleh perhitungan, pratinjau, dan form agar semua halaman
     * memakai data dan rumus yang sama.
     */
    public static function nilaiMentah(array $pen): array
    {
        return [
            'skor_mutu_fisik'         => (int)($pen['skor_mutu_fisik'] ?? 3),
            'nilai_rab'               => $pen['nilai_rab'] ?? 0,
            'biaya_realisasi'         => $pen['biaya_realisasi'] ?? 0,
            'skor_foto_progres'       => (int)($pen['skor_foto_progres'] ?? 3),
            'skor_bast'               => (int)($pen['skor_bast'] ?? 3),
            'skor_kepuasan_klien'     => (int)($pen['skor_kepuasan_klien'] ?? 3),
            'skor_k3'                 => (int)($pen['skor_k3'] ?? 3),
            'tanggal_mulai'           => $pen['tanggal_mulai'] ?? null,
            'tanggal_selesai_rencana' => $pen['tanggal_selesai_rencana'] ?? null,
            'tanggal_selesai_aktual'  => $pen['tanggal_selesai_aktual'] ?? null,
        ];
    }

    /**
     * Validasi tanggal proyek untuk C5. Mengembalikan pesan galat, atau null jika valid:
     * ketiga tanggal wajib berformat Y-m-d, rencana selesai harus setelah tanggal mulai,
     * dan selesai aktual tidak boleh sebelum tanggal mulai.
     */
    public static function validasiTanggal(string $mulai, string $rencana, string $aktual): ?string
    {
        $tanggal = [];
        foreach (['Tanggal mulai' => $mulai, 'Tanggal rencana selesai' => $rencana, 'Tanggal selesai aktual' => $aktual] as $label => $nilai) {
            $dt = \DateTime::createFromFormat('!Y-m-d', $nilai);
            if ($dt === false || $dt->format('Y-m-d') !== $nilai) {
                return $label . ' wajib diisi dengan format tanggal yang benar.';
            }
            $tanggal[] = $dt;
        }

        [$dtMulai, $dtRencana, $dtAktual] = $tanggal;
        if ($dtRencana <= $dtMulai) {
            return 'Tanggal rencana selesai harus setelah tanggal mulai proyek.';
        }
        if ($dtAktual < $dtMulai) {
            return 'Tanggal selesai aktual tidak boleh sebelum tanggal mulai proyek.';
        }

        return null;
    }

    /**
     * Validasi seluruh isian form proyek. Data yang kosong atau di luar ketentuan
     * ditolak, tidak diganti nilai bawaan, agar skor selalu berasal dari data asli.
     *
     * @return string[] Daftar pesan galat; kosong jika semua isian valid.
     */
    public static function validasiIsian(array $isian): array
    {
        $galat = [];
        $teks  = static fn (string $kunci): string => is_scalar($isian[$kunci] ?? null) ? trim((string)$isian[$kunci]) : '';

        foreach (['nama' => ['Nama proyek', 150], 'klien' => ['Klien / pemilik', 150], 'lokasi' => ['Lokasi proyek', 255]] as $kunci => [$label, $maks]) {
            if ($teks($kunci) === '') {
                $galat[] = $label . ' wajib diisi.';
            } elseif (mb_strlen($teks($kunci)) > $maks) {
                $galat[] = $label . ' maksimal ' . $maks . ' karakter.';
            }
        }

        // Kode boleh kosong (dibuat otomatis)
        if (mb_strlen($teks('kode')) > 50) {
            $galat[] = 'Kode proyek maksimal 50 karakter.';
        }
        if (! in_array($teks('jenis'), self::JENIS_PROYEK, true)) {
            $galat[] = 'Jenis proyek tidak valid.';
        }

        // Maksimal 13 angka di depan koma, sesuai kolom numeric(15,2)
        foreach (['nilai_rab' => 'Nilai RAB', 'biaya_realisasi' => 'C2 Biaya realisasi'] as $kunci => $label) {
            if (! preg_match('/^\d{1,13}(\.\d{1,2})?$/D', $teks($kunci)) || (float)$teks($kunci) <= 0) {
                $galat[] = $label . ' wajib berupa angka lebih besar dari 0.';
            }
        }

        foreach (self::KOLOM_SKOR as $kunci => $label) {
            if (! in_array($teks($kunci), ['1', '2', '3'], true)) {
                $galat[] = 'Skor ' . $label . ' wajib bernilai 1, 2, atau 3.';
            }
        }

        $galatTanggal = self::validasiTanggal($teks('tanggal_mulai'), $teks('tanggal_selesai_rencana'), $teks('tanggal_selesai_aktual'));
        if ($galatTanggal !== null) {
            $galat[] = $galatTanggal;
        }

        return $galat;
    }

    /**
     * Hitung ulang dan simpan hasil peringkat untuk satu sesi evaluasi.
     */
    public function hitungDanSimpan(int $periodeId): array
    {
        $penilaians = $this->penilaianModel->where('periode_id', $periodeId)->countAllResults();
        if ($penilaians === 0) {
            $this->hasilSawModel->where('periode_id', $periodeId)->delete();
            return [];
        }

        try {
            $sawOutput = $this->hitung($periodeId);
        } catch (Throwable $e) {
            log_message('error', 'Perhitungan skor kinerja gagal: ' . $e->getMessage());
            return [];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->hasilSawModel->where('periode_id', $periodeId)->delete();

        foreach ($sawOutput['results'] as $altId => $item) {
            $this->hasilSawModel->insert([
                'periode_id' => $periodeId,
                'proyek_id'  => $altId,
                'c1'         => $item['c1'],
                'c2'         => $item['c2'],
                'c3'         => $item['c3'],
                'c4'         => $item['c4'],
                'c5'         => $item['c5'],
                'c6'         => $item['c6'],
                'c7'         => $item['c7'],
                'vi'         => $item['vi'],
                'peringkat'  => $item['peringkat'],
                'kategori'   => $item['kategori'],
            ]);
        }

        $this->periodeModel->update($periodeId, ['status' => 'terhitung']);
        $db->transComplete();

        return $sawOutput;
    }

    /**
     * Hitung ulang seluruh sesi evaluasi. Dipanggil setelah bobot kriteria
     * atau batas kategori diubah, agar peringkat langsung mengikuti.
     *
     * @return int Jumlah sesi evaluasi yang dihitung ulang.
     */
    public function hitungUlangSemua(): int
    {
        $periodes = $this->periodeModel->findAll();
        foreach ($periodes as $periode) {
            $this->hitungDanSimpan((int)$periode['id']);
        }

        return count($periodes);
    }
}
