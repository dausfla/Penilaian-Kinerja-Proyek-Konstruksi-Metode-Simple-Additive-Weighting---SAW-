<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Merapikan tabel penilaian agar nama kolom sesuai isinya:
 * - progres_aktual (sisa versi awal, kini berisi skor C1 Mutu Fisik 1–3)
 *   diganti nama menjadi skor_mutu_fisik bertipe INT.
 * - progres_rencana (selalu 100 dan tidak dipakai perhitungan) dihapus.
 * - Default skor_foto_progres disesuaikan menjadi 3 (skala 1–3).
 */
class RapikanKolomPenilaian extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE penilaian DROP CONSTRAINT IF EXISTS penilaian_skor_mutu_check');
        $this->db->query('ALTER TABLE penilaian RENAME COLUMN progres_aktual TO skor_mutu_fisik');
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_mutu_fisik TYPE INT USING LEAST(GREATEST(ROUND(skor_mutu_fisik), 1), 3)::INT');
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_mutu_fisik SET DEFAULT 3');
        $this->db->query('ALTER TABLE penilaian ADD CONSTRAINT penilaian_skor_mutu_fisik_check CHECK (skor_mutu_fisik BETWEEN 1 AND 3)');

        $this->db->query('ALTER TABLE penilaian DROP COLUMN IF EXISTS progres_rencana');

        // Default lama (5) melanggar batasan skala 1–3
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_foto_progres SET DEFAULT 3');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_foto_progres SET DEFAULT 5');
        $this->db->query('ALTER TABLE penilaian ADD COLUMN IF NOT EXISTS progres_rencana NUMERIC(5, 2) NOT NULL DEFAULT 100.00');

        $this->db->query('ALTER TABLE penilaian DROP CONSTRAINT IF EXISTS penilaian_skor_mutu_fisik_check');
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_mutu_fisik DROP DEFAULT');
        $this->db->query('ALTER TABLE penilaian ALTER COLUMN skor_mutu_fisik TYPE NUMERIC(5, 2)');
        $this->db->query('ALTER TABLE penilaian RENAME COLUMN skor_mutu_fisik TO progres_aktual');
        $this->db->query('ALTER TABLE penilaian ADD CONSTRAINT penilaian_skor_mutu_check CHECK (progres_aktual BETWEEN 1 AND 3)');
    }
}
