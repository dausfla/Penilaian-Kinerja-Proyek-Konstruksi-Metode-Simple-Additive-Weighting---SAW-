<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyelaraskan skala penilaian kualitatif (C1, C3, C4, C6, C7) menjadi 1–3
 * sesuai rubrik pada form input, serta menyesuaikan nama kriteria lama.
 *
 * - Nilai lama di atas 3 (skala 1–5) disesuaikan menjadi 3, nilai di bawah 1 menjadi 1.
 * - Batasan (CHECK) kolom skor diubah dari 1–5 menjadi 1–3.
 * - Hasil peringkat tersimpan dikosongkan agar dihitung ulang dari data yang sudah selaras.
 */
class SelaraskanSkalaPenilaian extends Migration
{
    /** Kolom skor kualitatif di tabel penilaian => nama constraint. */
    private array $kolomSkor = [
        'skor_foto_progres'   => 'penilaian_skor_foto_progres_check',
        'skor_bast'           => 'penilaian_skor_bast_check',
        'skor_kepuasan_klien' => 'penilaian_skor_kepuasan_klien_check',
        'skor_k3'             => 'penilaian_skor_k3_check',
    ];

    /** Nama kriteria lama => nama kriteria terkini (hanya diganti jika belum diubah pengguna). */
    private array $namaKriteria = [
        'C1' => ['Capaian progres', 'Mutu & Kualitas Hasil Fisik'],
        'C4' => ['Ketepatan serah terima', 'Ketepatan & Kualitas BAST'],
        'C5' => ['Keterlambatan', 'Waktu Penyelesaian Proyek'],
    ];

    public function up()
    {
        // 1. Selaraskan data lama ke rentang 1–3
        foreach (array_keys($this->kolomSkor) as $kolom) {
            $this->db->query("UPDATE penilaian SET {$kolom} = LEAST(GREATEST({$kolom}, 1), 3) WHERE {$kolom} > 3 OR {$kolom} < 1");
        }
        // C1 (Mutu Fisik) disimpan pada kolom progres_aktual
        $this->db->query('UPDATE penilaian SET progres_aktual = LEAST(GREATEST(progres_aktual, 1), 3) WHERE progres_aktual > 3 OR progres_aktual < 1');

        // 2. Ganti batasan skala 1–5 menjadi 1–3
        foreach ($this->kolomSkor as $kolom => $constraint) {
            $this->db->query("ALTER TABLE penilaian DROP CONSTRAINT IF EXISTS {$constraint}");
            $this->db->query("ALTER TABLE penilaian ADD CONSTRAINT {$constraint} CHECK ({$kolom} BETWEEN 1 AND 3)");
        }
        $this->db->query('ALTER TABLE penilaian DROP CONSTRAINT IF EXISTS penilaian_skor_mutu_check');
        $this->db->query('ALTER TABLE penilaian ADD CONSTRAINT penilaian_skor_mutu_check CHECK (progres_aktual BETWEEN 1 AND 3)');

        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_kepuasan_klien SET DEFAULT 3');
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_k3 SET DEFAULT 3');
        $this->db->query('ALTER TABLE hasil_saw ALTER COLUMN c6 SET DEFAULT 3');
        $this->db->query('ALTER TABLE hasil_saw ALTER COLUMN c7 SET DEFAULT 3');

        // 3. Perbarui nama kriteria lama
        foreach ($this->namaKriteria as $kode => [$lama, $baru]) {
            $this->db->table('kriteria')->where('kode', $kode)->where('nama', $lama)->update(['nama' => $baru]);
        }

        // 4. Kosongkan hasil tersimpan; sistem menghitung ulang otomatis saat dashboard dibuka
        $this->db->query('DELETE FROM hasil_saw');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE penilaian DROP CONSTRAINT IF EXISTS penilaian_skor_mutu_check');

        foreach ($this->kolomSkor as $kolom => $constraint) {
            $this->db->query("ALTER TABLE penilaian DROP CONSTRAINT IF EXISTS {$constraint}");
            $this->db->query("ALTER TABLE penilaian ADD CONSTRAINT {$constraint} CHECK ({$kolom} BETWEEN 1 AND 5)");
        }

        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_kepuasan_klien SET DEFAULT 5');
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_k3 SET DEFAULT 5');
        $this->db->query('ALTER TABLE hasil_saw ALTER COLUMN c6 SET DEFAULT 5');
        $this->db->query('ALTER TABLE hasil_saw ALTER COLUMN c7 SET DEFAULT 5');

        foreach ($this->namaKriteria as $kode => [$lama, $baru]) {
            $this->db->table('kriteria')->where('kode', $kode)->where('nama', $baru)->update(['nama' => $lama]);
        }
    }
}
