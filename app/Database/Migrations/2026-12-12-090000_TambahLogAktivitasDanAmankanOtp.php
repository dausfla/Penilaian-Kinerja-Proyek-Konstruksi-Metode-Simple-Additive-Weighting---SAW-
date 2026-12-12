<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Keamanan:
 * - Tabel log_aktivitas untuk jejak audit (akuntabilitas).
 * - Kolom otp_code diperbesar agar dapat menyimpan hash OTP (bukan kode asli).
 */
class TambahLogAktivitasDanAmankanOtp extends Migration
{
    public function up()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS log_aktivitas (
                id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
                nama_pengguna VARCHAR(100) NOT NULL DEFAULT 'Tamu',
                aksi VARCHAR(50) NOT NULL,
                keterangan VARCHAR(500) NULL,
                alamat_ip VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_log_aktivitas_created_at ON log_aktivitas(created_at DESC)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_log_aktivitas_aksi ON log_aktivitas(aksi)');

        // OTP lama (kode asli) dibuang; pengguna cukup meminta OTP baru
        $this->db->query('UPDATE users SET otp_code = NULL, otp_expires_at = NULL');
        $this->db->query('ALTER TABLE users ALTER COLUMN otp_code TYPE VARCHAR(255)');
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS log_aktivitas');
        $this->db->query('UPDATE users SET otp_code = NULL, otp_expires_at = NULL');
        $this->db->query('ALTER TABLE users ALTER COLUMN otp_code TYPE VARCHAR(10)');
    }
}
