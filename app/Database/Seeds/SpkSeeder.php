<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SpkSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        // 1. Users
        $userCheck = $db->table('users')->countAllResults();
        if ($userCheck === 0) {
            // Password awal dibuat acak dan hanya ditampilkan sekali di terminal
            $passwordAwal = bin2hex(random_bytes(6));
            $users = [
                [
                    'nama'          => 'Muhamad Firdaus',
                    'username'      => 'admin',
                    'password_hash' => password_hash($passwordAwal, PASSWORD_BCRYPT),
                    'role'          => 'admin',
                    'aktif'         => true,
                ],
            ];
            $db->table('users')->insertBatch($users);
            \CodeIgniter\CLI\CLI::write('Akun awal: admin / ' . $passwordAwal . ' (segera ganti, lalu buat PIN di menu Pengguna)', 'yellow');
        }

        // 2. Kriteria (7 kriteria, total bobot 1,00) — diisi per kode agar aman
        //    dijalankan setelah migrasi yang sudah menambahkan sebagian kriteria.
        $kriteria = [
            ['kode' => 'C1', 'nama' => 'Mutu & Kualitas Hasil Fisik',      'atribut' => 'benefit', 'bobot' => 0.20],
            ['kode' => 'C2', 'nama' => 'Biaya terhadap RAB',               'atribut' => 'cost',    'bobot' => 0.20],
            ['kode' => 'C3', 'nama' => 'Dokumentasi Foto Progres Lapangan', 'atribut' => 'benefit', 'bobot' => 0.15],
            ['kode' => 'C4', 'nama' => 'Ketepatan & Kualitas BAST',        'atribut' => 'benefit', 'bobot' => 0.15],
            ['kode' => 'C5', 'nama' => 'Waktu Penyelesaian Proyek',        'atribut' => 'cost',    'bobot' => 0.10],
            ['kode' => 'C6', 'nama' => 'Tingkat Kepuasan Klien',           'atribut' => 'benefit', 'bobot' => 0.10],
            ['kode' => 'C7', 'nama' => 'Penerapan K3 & Keselamatan Kerja', 'atribut' => 'benefit', 'bobot' => 0.10],
        ];
        foreach ($kriteria as $k) {
            $exists = $db->table('kriteria')->where('kode', $k['kode'])->countAllResults();
            if ($exists === 0) {
                $db->table('kriteria')->insert($k);
            }
        }

        // 3. Pengaturan
        $pengaturanCheck = $db->table('pengaturan')->countAllResults();
        if ($pengaturanCheck === 0) {
            $pengaturan = [
                ['kunci' => 'batas_baik', 'nilai' => '0.80'],
                ['kunci' => 'batas_perhatian', 'nilai' => '0.60'],
                ['kunci' => 'nama_perusahaan', 'nilai' => 'PT Rancang Bangun Sedaya'],
                ['kunci' => 'keterangan_aplikasi', 'nilai' => 'Sistem Pendukung Keputusan Penilaian Kinerja Proyek Konstruksi (Metode SAW)'],
            ];
            $db->table('pengaturan')->insertBatch($pengaturan);
        }

        // 4. Data Proyek Awal
        $proyekCheck = $db->table('proyek')->countAllResults();
        if ($proyekCheck === 0) {
            $proyekData = [
                [
                    'kode'                    => 'PRJ-RUMAH-01',
                    'nama'                    => 'A. Rumah',
                    'jenis'                   => 'rumah',
                    'klien'                   => 'Bpk. Hendra Gunawan',
                    'lokasi'                  => 'Kebayoran Baru, Jakarta Selatan',
                    'tanggal_mulai'           => '2026-01-01',
                    'tanggal_selesai_rencana' => '2026-06-30',
                    'nilai_rab'               => 500000000.00,
                ],
                [
                    'kode'                    => 'PRJ-KOST-01',
                    'nama'                    => 'B. Kost',
                    'jenis'                   => 'kost',
                    'klien'                   => 'Ibu Ratna Sari',
                    'lokasi'                  => 'Margonda, Depok',
                    'tanggal_mulai'           => '2026-01-01',
                    'tanggal_selesai_rencana' => '2026-06-30',
                    'nilai_rab'               => 300000000.00,
                ],
                [
                    'kode'                    => 'PRJ-KANTOR-01',
                    'nama'                    => 'C. Kantor',
                    'jenis'                   => 'kantor',
                    'klien'                   => 'PT Dinamika Prima',
                    'lokasi'                  => 'BSD City, Tangerang',
                    'tanggal_mulai'           => '2026-01-01',
                    'tanggal_selesai_rencana' => '2026-06-30',
                    'nilai_rab'               => 1000000000.00,
                ],
                [
                    'kode'                    => 'PRJ-RENOV-01',
                    'nama'                    => 'D. Renovasi',
                    'jenis'                   => 'renovasi',
                    'klien'                   => 'Bpk. Bambang Wijaya',
                    'lokasi'                  => 'Sentul, Bogor',
                    'tanggal_mulai'           => '2026-01-01',
                    'tanggal_selesai_rencana' => '2026-06-30',
                    'nilai_rab'               => 200000000.00,
                ],
            ];
            $db->table('proyek')->insertBatch($proyekData);

            // Fetch admin user ID
            $admin = $db->table('users')->where('username', 'admin')->get()->getRowArray();
            $adminId = $admin ? $admin['id'] : null;

            // 5. Sesi Evaluasi Awal
            $db->table('periode_penilaian')->insert([
                'nama'              => 'Evaluasi Kinerja Proyek Semester I 2026',
                'tanggal_penilaian' => '2026-07-31',
                'status'            => 'draft',
                'created_by'        => $adminId,
            ]);
            $periodeId = $db->insertID();

            // Map project codes to IDs
            $proyeks = $db->table('proyek')->get()->getResultArray();
            $projMap = [];
            foreach ($proyeks as $p) {
                $projMap[$p['kode']] = $p['id'];
            }

            // 6. Nilai Lapangan Awal
            //    C1 (skor_mutu_fisik), C3, C4, C6, C7 memakai skala rubrik 1–3.
            $penilaianData = [
                [
                    'periode_id'             => $periodeId,
                    'proyek_id'              => $projMap['PRJ-RUMAH-01'],
                    'skor_mutu_fisik'        => 3,
                    'biaya_realisasi'        => 490000000.00,
                    'skor_foto_progres'      => 3,
                    'skor_bast'              => 3,
                    'skor_kepuasan_klien'    => 3,
                    'skor_k3'                => 3,
                    'tanggal_selesai_aktual' => '2026-07-05',
                ],
                [
                    'periode_id'             => $periodeId,
                    'proyek_id'              => $projMap['PRJ-KOST-01'],
                    'skor_mutu_fisik'        => 2,
                    'biaya_realisasi'        => 330000000.00,
                    'skor_foto_progres'      => 2,
                    'skor_bast'              => 2,
                    'skor_kepuasan_klien'    => 2,
                    'skor_k3'                => 3,
                    'tanggal_selesai_aktual' => '2026-07-20',
                ],
                [
                    'periode_id'             => $periodeId,
                    'proyek_id'              => $projMap['PRJ-KANTOR-01'],
                    'skor_mutu_fisik'        => 3,
                    'biaya_realisasi'        => 1000000000.00,
                    'skor_foto_progres'      => 2,
                    'skor_bast'              => 3,
                    'skor_kepuasan_klien'    => 3,
                    'skor_k3'                => 2,
                    'tanggal_selesai_aktual' => '2026-07-10',
                ],
                [
                    'periode_id'             => $periodeId,
                    'proyek_id'              => $projMap['PRJ-RENOV-01'],
                    'skor_mutu_fisik'        => 1,
                    'biaya_realisasi'        => 210000000.00,
                    'skor_foto_progres'      => 1,
                    'skor_bast'              => 1,
                    'skor_kepuasan_klien'    => 1,
                    'skor_k3'                => 2,
                    'tanggal_selesai_aktual' => '2026-07-30',
                ],
            ];
            $db->table('penilaian')->insertBatch($penilaianData);
        }
    }
}
