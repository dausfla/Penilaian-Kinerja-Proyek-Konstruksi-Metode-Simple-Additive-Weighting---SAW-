<?php

namespace Tests\App\Services;

use App\Models\ProyekModel;
use App\Services\EvaluasiService;
use App\Services\SawService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EvaluasiServiceTest extends CIUnitTestCase
{
    public function testValidasiTanggalMenerimaJadwalYangBenar(): void
    {
        $this->assertNull(EvaluasiService::validasiTanggal('2026-01-01', '2026-04-11', '2026-05-06'));
        // Selesai lebih cepat dari rencana tetap valid
        $this->assertNull(EvaluasiService::validasiTanggal('2026-01-01', '2026-04-11', '2026-03-01'));
    }

    public function testValidasiTanggalMenolakJadwalTidakMasukAkal(): void
    {
        $this->assertNotNull(EvaluasiService::validasiTanggal('', '2026-04-11', '2026-04-11'));
        $this->assertNotNull(EvaluasiService::validasiTanggal('2026-01-01', '2026-02-30', '2026-04-11'));
        // Rencana selesai sama dengan / sebelum tanggal mulai
        $this->assertNotNull(EvaluasiService::validasiTanggal('2026-04-11', '2026-04-11', '2026-05-01'));
        // Selesai aktual sebelum tanggal mulai
        $this->assertNotNull(EvaluasiService::validasiTanggal('2026-04-11', '2026-06-01', '2026-04-01'));
    }

    public function testNilaiMentahMemakaiTanggalRencanaUntukC5(): void
    {
        // Baris penilaian seperti yang dibaca dari database (penilaian + proyek)
        $baris = [
            'skor_mutu_fisik'         => 3,
            'nilai_rab'               => 100000000,
            'biaya_realisasi'         => 95000000,
            'skor_foto_progres'       => 2,
            'skor_bast'               => 3,
            'skor_kepuasan_klien'     => 3,
            'skor_k3'                 => 2,
            'tanggal_mulai'           => '2026-01-01',
            'tanggal_selesai_rencana' => '2026-04-11', // rencana 100 hari
            'tanggal_selesai_aktual'  => '2026-05-01', // aktual 120 hari
        ];

        $nilai = (new SawService())->calculateCriteriaValues(EvaluasiService::nilaiMentah($baris));

        $this->assertEquals(3.0, $nilai['C1']);
        $this->assertEquals(95.0, $nilai['C2']);
        $this->assertEquals(120.0, $nilai['C5']);
    }

    private function isianValid(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Rumah Contoh', 'kode' => '', 'jenis' => 'rumah', 'klien' => 'Klien', 'lokasi' => 'Bogor',
            'nilai_rab' => '100000000', 'biaya_realisasi' => '95000000.50',
            'skor_mutu_fisik' => '3', 'skor_foto_progres' => '2', 'skor_bast' => '1',
            'skor_kepuasan_klien' => '3', 'skor_k3' => '2',
            'tanggal_mulai' => '2026-01-01', 'tanggal_selesai_rencana' => '2026-04-11', 'tanggal_selesai_aktual' => '2026-04-11',
        ], $ubah);
    }

    public function testIsianLengkapDiterima(): void
    {
        $this->assertSame([], EvaluasiService::validasiIsian($this->isianValid()));
    }

    /**
     * @dataProvider isianTidakValid
     */
    public function testIsianKosongAtauDiLuarKetentuanDitolak(string $kolom, $nilai): void
    {
        $this->assertCount(1, EvaluasiService::validasiIsian($this->isianValid([$kolom => $nilai])));
    }

    public static function isianTidakValid(): array
    {
        $data = [
            'nama kosong'       => ['nama', '  '],
            'nama berupa array' => ['nama', ['x']],
            'nama terlalu panjang' => ['nama', str_repeat('a', 151)],
            'jenis tidak dikenal' => ['jenis', 'kapal'],
            'RAB kosong'        => ['nilai_rab', ''],
            'RAB nol'           => ['nilai_rab', '0'],
            'RAB negatif'       => ['nilai_rab', '-5'],
            'RAB notasi ilmiah' => ['nilai_rab', '1e9'],
            'biaya kosong'      => ['biaya_realisasi', ''],
            'tanggal rencana sebelum mulai' => ['tanggal_selesai_rencana', '2025-12-31'],
        ];
        foreach (array_keys(EvaluasiService::KOLOM_SKOR) as $kolom) {
            foreach (['', '0', '4', '2.5', 'abc'] as $nilai) {
                $data[$kolom . ' = "' . $nilai . '"'] = [$kolom, $nilai];
            }
        }

        return $data;
    }

    public function testKodeOtomatisTidakMemakaiKodeYangSudahAda(): void
    {
        $this->assertSame('PRJ-RUM-01', ProyekModel::susunKode('PRJ-RUM-', []));
        $this->assertSame('PRJ-RUM-08', ProyekModel::susunKode('PRJ-RUM-', ['PRJ-RUM-02', 'PRJ-RUM-07', 'PRJ-RUM-KHUSUS', 'PRJ-VIL-50']));
        $this->assertSame('PRJ-RUM-100', ProyekModel::susunKode('PRJ-RUM-', ['PRJ-RUM-99']));
    }
}
