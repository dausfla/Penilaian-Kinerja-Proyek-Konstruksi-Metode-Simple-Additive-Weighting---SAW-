# Sistem Pendukung Keputusan (SPK) Penilaian Kinerja Proyek Konstruksi
## Metode Simple Additive Weighting (SAW) &bull; PT Rancang Bangun Sedaya

![Banner SPK PT Rancang Bangun Sedaya](public/images/logo-rbs.png)

Aplikasi berbasis web resmi untuk mengevaluasi, membandingkan, serta merangking kinerja proyek konstruksi secara objektif, transparan, dan akurat menggunakan algoritma **Simple Additive Weighting (SAW)** dengan konsep antarmuka terpadu (*All-in-One Dashboard*).

---

## 🏢 Identitas Resmi Perusahaan
- **Nama Perusahaan**: PT Rancang Bangun Sedaya
- **Alamat Kantor (Head Quarter)**: Pasirmulya, Kecamatan Bogor Barat, Kota Bogor, Jawa Barat 16118
- **Administrator Penanggung Jawab**: Muhamad Firdaus

---

## 🌟 Fitur Utama Sistem (Versi Terbaru)

1. **Dashboard Terpadu (*All-in-One Dashboard*)**:
   - Seluruh operasional penilaian proyek dipusatkan pada satu halaman (`/dashboard`).
   - Penilaian proyek bersifat universal langsung untuk seluruh proyek aktif tanpa sistem periode yang berbelit.
2. **Form Modal Input Cepat & Scrollable**:
   - Menambah proyek baru dan menginput nilai riil 7 kriteria dalam **1 form terpadu**.
   - Input tanggal: **Tanggal Mulai**, **Tanggal Rencana Selesai** (sesuai kontrak), dan **Tanggal Selesai Aktual**. C5 dihitung otomatis: (durasi aktual ÷ durasi rencana) × 100%.
   - Dashboard adalah satu-satunya alur input; alamat modul versi awal (`/proyek`, `/periode`, `/penilaian`) dialihkan ke dashboard.
   - Kriteria kualitatif (C1, C3, C4, C6, C7) dinilai dengan **rubrik Skor 1 s.d. 3** yang dijelaskan langsung pada form.
3. **Kalkulasi Otomatis Metode SAW**:
   - Normalisasi matriks untuk kriteria Keuntungan (*Benefit*) dan Biaya/Waktu (*Cost*).
   - Pengurutan peringkat otomatis (*Live Re-ranking*) setiap kali ada data baru, perubahan nilai, **perubahan bobot kriteria, atau perubahan batas kategori**.
   - Pengelompokan status kinerja secara instan: **Baik**, **Perlu Perhatian**, atau **Berisiko / Terlambat**.
   - **Minimal 2 proyek** per sesi evaluasi. Skor SAW bersifat relatif (dibandingkan antarproyek), sehingga dengan 1 proyek sistem menampilkan keterangan *"Belum Dapat Dibandingkan"* alih-alih peringkat dan kategori.
4. **Rincian Perhitungan Transparan** (`/dashboard/rincian`):
   - Menampilkan alur skor tiap proyek: **Nilai Lapangan → Nilai Setara (0–1) → Kontribusi Terbobot → Skor Akhir & Peringkat**.
   - Nilai acuan (tertinggi untuk *Benefit*, terendah untuk *Cost*) dan bobot tiap kriteria ditampilkan agar hasil dapat diverifikasi manajemen.
   - Ikut tercetak sebagai **Lampiran** pada laporan PDF.
5. **Pengaturan Kriteria & Bobot** (`/pengaturan`):
   - Menyesuaikan nama, sifat (*Benefit/Cost*), dan bobot kriteria (total wajib 100%) serta ambang batas kategori.
   - Setiap perubahan langsung menghitung ulang peringkat seluruh proyek.
6. **Ekspor Laporan PDF Resmi Standar A4**:
   - Dokumen siap cetak terintegrasi Dompdf lengkap dengan kop surat PT Rancang Bangun Sedaya, ringkasan skor C1–C7, lampiran rincian perhitungan, dan lembar pengesahan.

---

## 📊 Struktur 7 Kriteria Penilaian

Total pembobotan seluruh kriteria wajib tepat **100% (1,00)**:

| Kode | Kriteria Penilaian | Sifat / Atribut | Bobot | Parameter Input |
| :---: | :--- | :---: | :---: | :--- |
| **C1** | **Mutu & Kualitas Hasil Fisik** | *Benefit* | **20% (0,20)** | Kerapihan Finishing & Struktur (**Skor 1 – 3**) |
| **C2** | **Realisasi Biaya terhadap RAB** | *Cost* | **20% (0,20)** | Biaya Pengeluaran Realisasi (Rp) vs RAB |
| **C3** | **Dokumentasi Foto Progres Lapangan** | *Benefit* | **15% (0,15)** | Kerapihan & Kelengkapan Arsip Foto (**Skor 1 – 3**) |
| **C4** | **Ketepatan & Kualitas BAST** | *Benefit* | **15% (0,15)** | Kualitas Berita Acara Serah Terima (**Skor 1 – 3**) |
| **C5** | **Waktu Penyelesaian Proyek** | *Cost* | **10% (0,10)** | (**Durasi Aktual / Durasi Rencana**) × 100%; 100% = tepat waktu, di atas 100% = terlambat |
| **C6** | **Tingkat Kepuasan Klien / Owner** | *Benefit* | **10% (0,10)** | Rating Kepuasan Pelanggan / Owner (**Skor 1 – 3**) |
| **C7** | **Penerapan K3 & Keselamatan Kerja** | *Benefit* | **10% (0,10)** | Kepatuhan SMKK & Zero Accident (**Skor 1 – 3**) |

### Skala Rubrik Kriteria Kualitatif (C1, C3, C4, C6, C7)
| Skor | Makna Umum |
| :---: | :--- |
| **3** | Baik / Lengkap / Sesuai standar tanpa catatan |
| **2** | Cukup / Ada catatan minor |
| **1** | Kurang / Ada catatan signifikan |

Rubrik rinci per kriteria tersedia langsung pada form penilaian.

### Ambang Batas Kategori Kinerja:
- **Baik**: Skor Akhir $\ge 0{,}80$
- **Perlu Perhatian**: Skor Akhir $0{,}60$ s/d $0{,}79$
- **Berisiko / Terlambat**: Skor Akhir $< 0{,}60$

---

## 🛠️ Kebutuhan Sistem & Teknologi

- **Bahasa Pemrograman**: PHP 8.0 / 8.1 / 8.2
- **Framework**: CodeIgniter 4.4+
- **Database**: PostgreSQL (port 5432, database: `spk_konstruksi`)
- **Frontend**: Bootstrap 5.3, Bootstrap Icons, Vanilla CSS Design System (*Navy & Gold*)
- **PDF Engine**: Dompdf 2.0+
- **Dependency Manager**: Composer

---

## 🚀 Panduan Menjalankan Aplikasi

### 1. Kloning & Dependensi
```bash
git clone https://github.com/dausfla/Penilaian-Kinerja-Proyek-Konstruksi-Metode-Simple-Additive-Weighting---SAW-.git
cd Penilaian-Kinerja-Proyek-Konstruksi-Metode-Simple-Additive-Weighting---SAW-
composer install
```

### 2. Konfigurasi Environment (`.env`)
```ini
CI_ENVIRONMENT = production
app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = spk_konstruksi
database.default.username = firdaus
database.default.password = 
database.default.DBDriver = Postgre
database.default.port = 5432
```

### 3. Migrasi Database & Data Awal
```bash
php spark migrate
php spark db:seed SpkSeeder   # opsional: akun admin, 7 kriteria, dan contoh data proyek
```

### 4. Jalankan Server Lokal
```bash
php spark serve --port 8080
```
Buka peramban pada: **[http://localhost:8080/](http://localhost:8080/)**

---

## 🔑 Akses Masuk & Otentikasi Keamanan (Passkey PIN & OTP)

Pengguna dapat masuk dengan PIN 6 digit atau username dan password, dengan pemulihan PIN melalui kode OTP email:

1. **Akses PIN Utama (6-Digit PIN)**:
   - **Halaman Login**: `/login`
   - Dilengkapi 6-box input dinamis, auto-focus, paste support, dan proteksi anti-cache riwayat browser.

2. **Akses Cadangan (Username & Password)**:
   - Akun administrator awal dibuat oleh `SpkSeeder`. Password awal dibuat acak dan hanya ditampilkan sekali di terminal. **Segera ganti password tersebut dan buat PIN** di menu Pengguna setelah instalasi pertama.

3. **Pemulihan PIN (Lupa PIN & Gmail OTP)**:
   - **Alur**: Input Email Terdaftar $\rightarrow$ Kirim 6-Digit OTP via Gmail $\rightarrow$ Validasi OTP (masa berlaku 5 menit) $\rightarrow$ Tentukan 6-Digit PIN Baru.
   - **Integrasi SMTP**: Terintegrasi langsung dengan server resmi Google Mail SMTP.

---

## 🧪 Pengujian Otomatis (Unit Testing)

Jalankan rangkaian pengujian PHPUnit:
```bash
./vendor/bin/phpunit --testdox
```
*Hasil uji: 28/28 tes lulus (132 assertions).*

---

## 📄 Lisensi & Hak Cipta

&copy; 2026 **PT Rancang Bangun Sedaya**. Hak Cipta Dilindungi Undang-Undang.
