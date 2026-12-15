<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPinAndOtpToUsers extends Migration
{
    public function up()
    {
        $this->db->query("
            ALTER TABLE users 
            ADD COLUMN IF NOT EXISTS email VARCHAR(150) DEFAULT 'admin@rancangbangunsedaya.com',
            ADD COLUMN IF NOT EXISTS pin_hash VARCHAR(255) NULL,
            ADD COLUMN IF NOT EXISTS otp_code VARCHAR(10) NULL,
            ADD COLUMN IF NOT EXISTS otp_expires_at TIMESTAMP WITH TIME ZONE NULL
        ");

        // Tidak ada PIN bawaan: PIN dibuat admin lewat menu Pengguna setelah login
        // dengan username dan password.
    }

    public function down()
    {
        $this->db->query("
            ALTER TABLE users 
            DROP COLUMN IF EXISTS email,
            DROP COLUMN IF EXISTS pin_hash,
            DROP COLUMN IF EXISTS otp_code,
            DROP COLUMN IF EXISTS otp_expires_at
        ");
    }
}
