<?php
  $rincian           = $rincian ?? [];
  $minProyek         = $minProyek ?? 2;
  $dapatDibandingkan = $dapatDibandingkan ?? (count($hasilList ?? []) >= $minProyek);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Laporan Eksekutif Penilaian Kinerja Proyek - PT Rancang Bangun Sedaya</title>
  <style>
    @page {
      margin: 18px 22px;
    }
    body {
      font-family: 'Helvetica', Arial, sans-serif;
      font-size: 9.5px;
      color: #1e293b;
      line-height: 1.35;
      margin: 0;
      padding: 0;
    }
    .header-table {
      width: 100%;
      border-bottom: 2px solid #0f172a;
      padding-bottom: 6px;
      margin-bottom: 12px;
    }
    .company-name {
      font-size: 15px;
      font-weight: bold;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .company-sub {
      font-size: 8.5px;
      color: #475569;
      line-height: 1.25;
    }
    .doc-title {
      text-align: center;
      font-size: 12.5px;
      font-weight: bold;
      color: #0f172a;
      margin-bottom: 2px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .doc-sub {
      text-align: center;
      font-size: 9px;
      color: #64748b;
      margin-bottom: 10px;
    }
    .meta-table {
      width: 100%;
      margin-bottom: 12px;
      font-size: 8.5px;
      border: 1px solid #cbd5e1;
      background-color: #f8fafc;
      border-collapse: collapse;
    }
    .meta-table td {
      padding: 4px 6px;
      border: 1px solid #e2e8f0;
    }
    .section-title {
      font-size: 10px;
      font-weight: bold;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      border-bottom: 1.5px solid #0f172a;
      padding-bottom: 3px;
      margin-top: 14px;
      margin-bottom: 8px;
    }
    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 12px;
    }
    .data-table th {
      background-color: #0f172a;
      color: #ffffff;
      font-size: 8px;
      font-weight: bold;
      text-transform: uppercase;
      padding: 5px 4px;
      border: 1px solid #0f172a;
      text-align: center;
    }
    .data-table td {
      padding: 4px 5px;
      border: 1px solid #cbd5e1;
      font-size: 8.5px;
    }
    .data-table tr:nth-child(even) {
      background-color: #f8fafc;
    }
    .project-card {
      width: 100%;
      border: 1px solid #cbd5e1;
      margin-bottom: 10px;
      border-collapse: collapse;
      page-break-inside: avoid;
      background-color: #ffffff;
    }
    .project-card-header {
      background-color: #0f172a;
      color: #ffffff;
      padding: 5px 8px;
      font-weight: bold;
      font-size: 9px;
      border-bottom: 1px solid #0f172a;
    }
    .project-card-body-table {
      width: 100%;
      border-collapse: collapse;
    }
    .project-card-col-left {
      width: 53%;
      padding: 6px 8px;
      vertical-align: top;
      border-right: 1px solid #cbd5e1;
      background-color: #ffffff;
    }
    .project-card-col-right {
      width: 47%;
      padding: 6px 8px;
      vertical-align: top;
      background-color: #fcfdfe;
    }
    .inner-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 8.5px;
    }
    .inner-table td {
      padding: 2px 3px;
      vertical-align: top;
    }
    .inner-table td.lbl {
      color: #475569;
      width: 32%;
      font-weight: 500;
    }
    .inner-table td.val {
      color: #0f172a;
      font-weight: 600;
    }
    .score-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 8px;
    }
    .score-table th {
      background-color: #f1f5f9;
      color: #334155;
      font-weight: bold;
      text-align: left;
      padding: 2.5px 4px;
      border: 1px solid #e2e8f0;
      font-size: 7.5px;
      text-transform: uppercase;
    }
    .score-table td {
      padding: 2.5px 4px;
      border: 1px solid #e2e8f0;
    }
    .badge-baik {
      background-color: #ecfdf5;
      color: #047857;
      font-weight: bold;
      padding: 1.5px 5px;
      border: 1px solid #a7f3d0;
      border-radius: 2px;
      font-size: 8px;
      display: inline-block;
    }
    .badge-perhatian {
      background-color: #fffbeb;
      color: #b45309;
      font-weight: bold;
      padding: 1.5px 5px;
      border: 1px solid #fde68a;
      border-radius: 2px;
      font-size: 8px;
      display: inline-block;
    }
    .badge-berisiko {
      background-color: #fef2f2;
      color: #b91c1c;
      font-weight: bold;
      padding: 1.5px 5px;
      border: 1px solid #fecdd3;
      border-radius: 2px;
      font-size: 8px;
      display: inline-block;
    }
    .recommendation-box {
      border: 1px solid #cbd5e1;
      background-color: #f8fafc;
      padding: 8px;
      margin-top: 14px;
      margin-bottom: 16px;
      border-radius: 3px;
      page-break-inside: avoid;
    }
    .recommendation-title {
      font-weight: bold;
      font-size: 9.5px;
      color: #0f172a;
      margin-bottom: 5px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .sig-table {
      width: 100%;
      margin-top: 18px;
      page-break-inside: avoid;
      border-collapse: collapse;
    }
    .sig-table td {
      width: 50%;
      text-align: center;
      vertical-align: top;
      font-size: 9px;
    }
    .sig-space {
      height: 52px;
    }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .text-left { text-align: left; }
    .fw-bold { font-weight: bold; }
    .text-success { color: #047857; }
    .text-danger { color: #b91c1c; }
    .text-muted { color: #64748b; }
  </style>
</head>
<body>

  <!-- Kop Surat Resmi -->
  <table class="header-table">
    <tr>
      <td style="width: 68%;">
        <div class="company-name"><?= esc($settings['nama_perusahaan'] ?? 'PT RANCANG BANGUN SEDAYA') ?></div>
        <div class="company-sub" style="font-weight: bold; color: #1e293b;">General Contractor, Architecture & Project Management</div>
        <div class="company-sub"><?= esc($settings['alamat_perusahaan'] ?? '(Head Quarter): Pasirmulya, Kecamatan Bogor Barat, Kota Bogor, Jawa Barat 16118') ?></div>
      </td>
      <td style="width: 32%; text-align: right; vertical-align: middle;">
        <div style="font-size: 10px; font-weight: bold; color: #d97706; text-transform: uppercase;">SIPEKO</div>
        <div style="font-size: 8px; color: #475569;">Sistem Penilaian Kinerja Proyek &bull; Metode SAW</div>
        <div style="font-size: 7.5px; color: #64748b; margin-top: 2px;">Dokumen Eksekutif Resmi</div>
      </td>
    </tr>
  </table>

  <!-- Judul Dokumen -->
  <div class="doc-title">Laporan Penilaian & Perangkingan Kinerja Proyek</div>
  <div class="doc-sub">Ringkasan Evaluasi Multikriteria (C1&ndash;C7), Realisasi Biaya (RAB), Jadwal, & Skor Lapangan</div>

  <!-- Metadata Laporan -->
  <table class="meta-table">
    <tr>
      <td style="width: 18%; font-weight: bold;">Sesi Evaluasi</td>
      <td style="width: 32%;">: <?= esc($periode['nama'] ?? 'Periode Aktif') ?></td>
      <td style="width: 18%; font-weight: bold;">Tanggal Dokumen</td>
      <td style="width: 32%;">: <?= $printDate ?></td>
    </tr>
    <tr>
      <td style="font-weight: bold;">Dicetak Oleh</td>
      <td>: <?= !empty($printedBy) && $printedBy !== 'Administrator' ? esc($printedBy) : 'Muhamad Firdaus' ?> (Administrator SIPEKO)</td>
      <td style="font-weight: bold;">Status Evaluasi</td>
      <td>: Terkalkulasi Otomatis (Metode SAW)</td>
    </tr>
    <tr>
      <td style="font-weight: bold;">Jumlah Proyek</td>
      <td>: <?= count($hasilList) ?> Proyek Konstruksi</td>
      <td style="font-weight: bold;">Kriteria Standar</td>
      <td>: 7 Parameter (Mutu, Biaya, Foto, BAST, Waktu, Kepuasan, K3)</td>
    </tr>
    <tr>
      <td style="font-weight: bold;">Ambang Batas</td>
      <td colspan="3">: 
        <span class="badge-baik">Baik &ge; <?= number_format($batasBaik, 2) ?></span> &bull; 
        <span class="badge-perhatian">Perlu Perhatian <?= number_format($batasPerhatian, 2) ?> &ndash; <?= number_format($batasBaik - 0.01, 2) ?></span> &bull; 
        <span class="badge-berisiko">Berisiko/Terlambat &lt; <?= number_format($batasPerhatian, 2) ?></span>
      </td>
    </tr>
  </table>

  <?php if (! $dapatDibandingkan): ?>
  <!-- Catatan: SAW butuh pembanding -->
  <div style="border: 1px solid #f59e0b; background: #fffbeb; color: #92400e; padding: 6px 9px; margin: 8px 0 4px; font-size: 9px; line-height: 1.45;">
    <strong>Catatan:</strong> Laporan ini hanya memuat <strong>1 proyek</strong>. Metode SAW menilai proyek dengan membandingkannya
    terhadap proyek lain dalam periode yang sama, sehingga peringkat dan kategori <strong>belum dapat ditetapkan</strong>.
    Nilai minimal <?= $minProyek ?> proyek sebelum laporan digunakan sebagai dasar keputusan.
  </div>
  <?php endif; ?>

  <!-- BAGIAN 1: REKAPITULASI EKSEKUTIF -->
  <div class="section-title">I. Rekapitulasi Eksekutif Hasil Penilaian Proyek</div>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 24px;">Rank</th>
        <th style="width: 48px;">Kode</th>
        <th>Nama Proyek & Klien</th>
        <th style="width: 45px;">Jenis</th>
        <th style="width: 78px;" class="text-right">RAB (Rp)</th>
        <th style="width: 78px;" class="text-right">Realisasi (Rp)</th>
        <th style="width: 38px;">C2 (%)</th>
        <th style="width: 36px;">C5 (%)</th>
        <th style="width: 46px;">Skor Kinerja</th>
        <th style="width: 76px;">Kategori</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($hasilList as $h): ?>
        <?php 
          $rab       = (float)($h['nilai_rab'] ?? 0);
          $realisasi = !empty($h['biaya_realisasi']) 
                        ? (float)$h['biaya_realisasi'] 
                        : ($rab * ((float)($h['c2'] ?? 100) / 100));
        ?>
        <tr>
          <td class="text-center fw-bold" style="font-size: 9px;"><?= $dapatDibandingkan ? $h['peringkat'] : '&ndash;' ?></td>
          <td class="text-center fw-bold"><?= esc($h['proyek_kode']) ?></td>
          <td>
            <div class="fw-bold"><?= esc($h['proyek_nama']) ?></div>
            <div style="font-size: 7.5px; color: #64748b;"><?= esc($h['klien'] ?? '-') ?> &bull; <?= esc($h['lokasi'] ?? '-') ?></div>
          </td>
          <td class="text-center" style="text-transform: capitalize;"><?= esc($h['jenis']) ?></td>
          <td class="text-right"><?= number_format($rab, 0, ',', '.') ?></td>
          <td class="text-right"><?= number_format($realisasi, 0, ',', '.') ?></td>
          <td class="text-center"><?= number_format((float)$h['c2'], 1) ?>%</td>
          <td class="text-center"><?= number_format((float)$h['c5'], 1) ?>%</td>
          <td class="text-center fw-bold" style="font-size: 9.5px; color: #0f172a;"><?= number_format((float)$h['vi'], 4) ?></td>
          <td class="text-center">
            <?php if (! $dapatDibandingkan): ?>
              <span style="font-size: 7.5px; color: #475569;">Belum Dibandingkan</span>
            <?php elseif ($h['kategori'] === 'Baik'): ?>
              <span class="badge-baik">Baik</span>
            <?php elseif ($h['kategori'] === 'Perlu Perhatian'): ?>
              <span class="badge-perhatian">Perlu Perhatian</span>
            <?php else: ?>
              <span class="badge-berisiko">Berisiko</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- BAGIAN 2: RINGKASAN RINCI PERFORMA PROYEK LAPANGAN -->
  <div class="section-title">II. Ringkasan Rinci Performa Proyek & Realisasi Lapangan</div>

  <?php foreach ($hasilList as $h): ?>
    <?php 
      $rab       = (float)($h['nilai_rab'] ?? 0);
      $realisasi = !empty($h['biaya_realisasi']) 
                    ? (float)$h['biaya_realisasi'] 
                    : ($rab * ((float)($h['c2'] ?? 100) / 100));
      $selisih   = $rab - $realisasi;
      $rasioBiaya = (float)($h['c2'] ?? 0);

      // Tanggal & Jadwal
      $tglMulai    = !empty($h['tanggal_mulai']) ? date('d/m/Y', strtotime($h['tanggal_mulai'])) : '-';
      $tglRencana  = !empty($h['tanggal_selesai_rencana']) ? date('d/m/Y', strtotime($h['tanggal_selesai_rencana'])) : '-';
      $tglAktual   = !empty($h['tanggal_selesai_aktual']) ? date('d/m/Y', strtotime($h['tanggal_selesai_aktual'])) : '-';
      
      $statusJadwal = 'Sesuai Jadwal';
      if (!empty($h['tanggal_selesai_rencana']) && !empty($h['tanggal_selesai_aktual'])) {
        $diffDays = (int)round((strtotime($h['tanggal_selesai_aktual']) - strtotime($h['tanggal_selesai_rencana'])) / 86400);
        if ($diffDays > 0) {
          $statusJadwal = 'Terlambat ' . $diffDays . ' Hari';
        } elseif ($diffDays < 0) {
          $statusJadwal = 'Lebih Cepat ' . abs($diffDays) . ' Hari';
        } else {
          $statusJadwal = 'Tepat Waktu';
        }
      }
    ?>

    <div class="project-card">
      <!-- Header Bar Proyek -->
      <table style="width: 100%; border-collapse: collapse;">
        <tr>
          <td class="project-card-header" style="width: 65%;">
            <span style="color: #f59e0b; margin-right: 4px;">#<?= $dapatDibandingkan ? $h['peringkat'] : '&ndash;' ?></span> 
            [<?= esc($h['proyek_kode']) ?>] <?= esc($h['proyek_nama']) ?>
          </td>
          <td class="project-card-header text-right" style="width: 35%;">
            <span style="font-weight: normal; font-size: 8px; margin-right: 5px;">Skor Kinerja: <strong><?= number_format((float)$h['vi'], 4) ?></strong></span>
            <?php if (! $dapatDibandingkan): ?>
              <span style="font-size: 7.5px; color: #475569;">Belum Dibandingkan</span>
            <?php elseif ($h['kategori'] === 'Baik'): ?>
              <span class="badge-baik">Baik</span>
            <?php elseif ($h['kategori'] === 'Perlu Perhatian'): ?>
              <span class="badge-perhatian">Perlu Perhatian</span>
            <?php else: ?>
              <span class="badge-berisiko">Berisiko</span>
            <?php endif; ?>
          </td>
        </tr>
      </table>

      <!-- Body 2 Kolom -->
      <table class="project-card-body-table">
        <tr>
          <!-- Sisi Kiri: Identitas & Realisasi Finansial/Jadwal -->
          <td class="project-card-col-left">
            <div style="font-size: 8px; font-weight: bold; color: #0f172a; text-transform: uppercase; margin-bottom: 4px; border-bottom: 1px dashed #cbd5e1; padding-bottom: 2px;">
              Identitas & Realisasi Lapangan
            </div>
            <table class="inner-table">
              <tr>
                <td class="lbl">Klien / Owner</td>
                <td class="val">: <?= esc($h['klien'] ?? '-') ?></td>
              </tr>
              <tr>
                <td class="lbl">Lokasi Proyek</td>
                <td class="val">: <?= esc($h['lokasi'] ?? '-') ?></td>
              </tr>
              <tr>
                <td class="lbl">Jenis Bangunan</td>
                <td class="val">: <?= ucfirst(esc($h['jenis'] ?? '-')) ?></td>
              </tr>
              <tr>
                <td class="lbl">Anggaran (RAB)</td>
                <td class="val">: Rp <?= number_format($rab, 0, ',', '.') ?></td>
              </tr>
              <tr>
                <td class="lbl">Realisasi Biaya</td>
                <td class="val">: Rp <?= number_format($realisasi, 0, ',', '.') ?></td>
              </tr>
              <tr>
                <td class="lbl">Deviasi Anggaran</td>
                <td class="val">: 
                  <?php if ($selisih >= 0): ?>
                    <span class="text-success fw-bold">Efisien Rp <?= number_format($selisih, 0, ',', '.') ?> (<?= number_format($rasioBiaya, 1) ?>%)</span>
                  <?php else: ?>
                    <span class="text-danger fw-bold">Overbudget Rp <?= number_format(abs($selisih), 0, ',', '.') ?> (<?= number_format($rasioBiaya, 1) ?>%)</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="lbl">Jadwal Rencana</td>
                <td class="val">: <?= $tglMulai ?> s.d. <?= $tglRencana ?></td>
              </tr>
              <tr>
                <td class="lbl">Selesai Aktual</td>
                <td class="val">: <?= $tglAktual ?> (<?= $statusJadwal ?>)</td>
              </tr>
              <tr>
                <td class="lbl">Waktu Penyelesaian</td>
                <td class="val">: <?= number_format((float)$h['c5'], 2, ',', '.') ?>% dari durasi rencana</td>
              </tr>
            </table>
          </td>

          <!-- Sisi Kanan: Skor Poin 7 Kriteria (C1 - C7) -->
          <td class="project-card-col-right">
            <div style="font-size: 8px; font-weight: bold; color: #0f172a; text-transform: uppercase; margin-bottom: 4px; border-bottom: 1px dashed #cbd5e1; padding-bottom: 2px;">
              Poin & Skor Kriteria Lapangan (C1&ndash;C7)
            </div>
            <table class="score-table">
              <thead>
                <tr>
                  <th style="width: 22px;">Kode</th>
                  <th>Kriteria Penilaian</th>
                  <th style="width: 32px;" class="text-center">Sifat</th>
                  <th style="width: 48px;" class="text-right">Nilai Lapangan</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td class="text-center fw-bold">C1</td>
                  <td>Mutu & Kualitas Hasil Fisik</td>
                  <td class="text-center" style="font-size: 7px; color: #047857;">Benefit</td>
                  <td class="text-right fw-bold"><?= min(3, max(1, (int)($h['skor_mutu_fisik'] ?? $h['c1']))) ?> / 3</td>
                </tr>
                <tr>
                  <td class="text-center fw-bold">C2</td>
                  <td>Pengendalian Biaya vs RAB</td>
                  <td class="text-center" style="font-size: 7px; color: #b91c1c;">Cost</td>
                  <td class="text-right fw-bold"><?= number_format((float)$h['c2'], 1) ?>%</td>
                </tr>
                <tr>
                  <td class="text-center fw-bold">C3</td>
                  <td>Dokumentasi Foto Progres Lapangan</td>
                  <td class="text-center" style="font-size: 7px; color: #047857;">Benefit</td>
                  <td class="text-right fw-bold"><?= min(3, max(1, (int)($h['skor_foto_progres'] ?? $h['c3']))) ?> / 3</td>
                </tr>
                <tr>
                  <td class="text-center fw-bold">C4</td>
                  <td>Ketepatan Berita Acara (BAST)</td>
                  <td class="text-center" style="font-size: 7px; color: #047857;">Benefit</td>
                  <td class="text-right fw-bold"><?= min(3, max(1, (int)($h['skor_bast'] ?? $h['c4']))) ?> / 3</td>
                </tr>
                <tr>
                  <td class="text-center fw-bold">C5</td>
                  <td>Waktu Penyelesaian Proyek</td>
                  <td class="text-center" style="font-size: 7px; color: #b91c1c;">Cost</td>
                  <td class="text-right fw-bold"><?= number_format((float)$h['c5'], 2, ',', '.') ?>%</td>
                </tr>
                <tr>
                  <td class="text-center fw-bold">C6</td>
                  <td>Tingkat Kepuasan Klien / Owner</td>
                  <td class="text-center" style="font-size: 7px; color: #047857;">Benefit</td>
                  <td class="text-right fw-bold"><?= min(3, max(1, (int)($h['skor_kepuasan_klien'] ?? $h['c6'] ?? 3))) ?> / 3</td>
                </tr>
                <tr>
                  <td class="text-center fw-bold">C7</td>
                  <td>Penerapan Disiplin K3 Lapangan</td>
                  <td class="text-center" style="font-size: 7px; color: #047857;">Benefit</td>
                  <td class="text-right fw-bold"><?= min(3, max(1, (int)($h['skor_k3'] ?? $h['c7'] ?? 3))) ?> / 3</td>
                </tr>
              </tbody>
            </table>
          </td>
        </tr>
      </table>
    </div>
  <?php endforeach; ?>

  <!-- BAGIAN 3: REKOMENDASI MANAJERIAL -->
  <div class="recommendation-box">
    <div class="recommendation-title">III. Catatan & Rekomendasi Manajerial (Direksi):</div>
    <table style="width: 100%; font-size: 8.5px; border-collapse: collapse;">
      <tr>
        <td style="width: 24%; font-weight: bold; color: #047857; vertical-align: top; padding: 2px 0;">Kategori Baik:</td>
        <td style="color: #334155; vertical-align: top; padding: 2px 0;">Pekerjaan fisik rapi, biaya terkendali aman sesuai pagu RAB, dan proyek selesai tepat waktu. Pertahankan standar mutu kerja dan koordinasi tim lapangan.</td>
      </tr>
      <tr>
        <td style="font-weight: bold; color: #b45309; vertical-align: top; padding: 3px 0;">Kategori Perlu Perhatian:</td>
        <td style="color: #334155; vertical-align: top; padding: 3px 0;">Terdapat catatan pada mutu hasil kerja, pengeluaran mendekati pagu RAB, atau waktu pengerjaan sedikit molor. Segera lakukan pengecekan langsung ke lokasi proyek.</td>
      </tr>
      <tr>
        <td style="font-weight: bold; color: #b91c1c; vertical-align: top; padding: 3px 0;">Kategori Berisiko:</td>
        <td style="color: #334155; vertical-align: top; padding: 3px 0;">Perlu penanganan dan tindakan segera! Terjadi keterlambatan waktu, biaya membengkak melebihi RAB, atau mutu di bawah standar. Segera evaluasi kendala lapangan dan tambah tenaga kerja.</td>
      </tr>
    </table>
  </div>

  <!-- BAGIAN 4: PENGESAHAN DOKUMEN -->
  <table class="sig-table">
    <tr>
      <td>
        <div>Bogor, <?= $printDate ?></div>
        <div style="margin-top: 3px;">Dibuat Oleh,</div>
        <div style="font-weight: bold; color: #0f172a;">Administrator SIPEKO</div>
        <div class="sig-space"></div>
        <div style="font-weight: bold; text-decoration: underline; color: #0f172a;"><?= !empty($printedBy) && $printedBy !== 'Administrator' ? esc($printedBy) : 'Muhamad Firdaus' ?></div>
        <div style="color: #64748b; font-size: 8px;">Pengelola Sistem SIPEKO</div>
      </td>
      <td>
        <div style="visibility: hidden;">Tanggal Pengesahan</div>
        <div style="margin-top: 3px;">Mengetahui & Menyetujui,</div>
        <div style="font-weight: bold; color: #0f172a;">Direksi / Manajemen Proyek</div>
        <div class="sig-space"></div>
        <div style="font-weight: bold; text-decoration: underline; color: #0f172a;">Aditia Firdaus, S.M., M.M.</div>
        <div style="color: #64748b; font-size: 8px;">Direktur Operasional Proyek</div>
      </td>
    </tr>
  </table>

  <?php if (!empty($rincian['results'])): ?>
    <?php
      $rc       = $rincian['criteria'];
      $rx       = $rincian['matrix_x'];
      $rr       = $rincian['matrix_r'];
      $rw       = $rincian['matrix_w'];
      $rex      = $rincian['col_extremes'];
      $fmtX = static function (string $kode, float $v): string {
          if ($kode === 'C2') { return number_format($v, 2, ',', '.') . '%'; }
          return number_format($v, 0, ',', '.');
      };
      $fmt4 = static fn (float $v): string => number_format($v, 4, ',', '.');
    ?>
    <!-- LAMPIRAN: RINCIAN PERHITUNGAN -->
    <div style="page-break-before: always;"></div>
    <div class="section-title">Lampiran. Rincian Perhitungan Skor Kinerja</div>
    <div style="font-size: 8px; color: #334155; margin-bottom: 6px;">
      Skor dihitung dengan metode Simple Additive Weighting (SAW) dalam tiga tahap: (1) nilai lapangan dikumpulkan,
      (2) nilai disetarakan ke skala 0&ndash;1 &mdash; kriteria <em>Benefit</em>: nilai &divide; nilai tertinggi; kriteria <em>Cost</em>: nilai terendah &divide; nilai,
      (3) nilai setara dikalikan bobot lalu dijumlahkan menjadi skor akhir.
    </div>

    <div style="font-size: 8.5px; font-weight: bold; margin: 6px 0 3px;">A. Kriteria, Bobot &amp; Nilai Acuan</div>
    <table class="data-table">
      <thead><tr><th style="width: 30px;">Kode</th><th>Kriteria</th><th style="width: 45px;">Sifat</th><th style="width: 45px;">Bobot</th><th style="width: 90px;">Nilai Acuan</th></tr></thead>
      <tbody>
        <?php foreach ($rc as $kode => $c): $isCost = $c['atribut'] === 'cost'; ?>
          <tr>
            <td class="text-center fw-bold"><?= esc($kode) ?></td>
            <td><?= esc($c['nama']) ?></td>
            <td class="text-center"><?= $isCost ? 'Cost' : 'Benefit' ?></td>
            <td class="text-center"><?= number_format($c['bobot'], 2, ',', '.') ?></td>
            <td class="text-center"><?= $isCost ? 'Terendah' : 'Tertinggi' ?>: <?= $fmtX($kode, (float)($isCost ? $rex[$kode]['min'] : $rex[$kode]['max'])) ?><?= !empty($rex[$kode]['shift']) ? '*' : '' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php foreach ([
        ['B. Nilai Lapangan', $rx, 'x'],
        ['C. Nilai Setara (Skala 0–1)', $rr, 'r'],
        ['D. Kontribusi Terbobot (Nilai Setara × Bobot) & Skor Akhir', $rw, 'w'],
    ] as [$judul, $matrix, $jenis]): ?>
      <div style="font-size: 8.5px; font-weight: bold; margin: 8px 0 3px;"><?= esc($judul) ?></div>
      <table class="data-table">
        <thead>
          <tr>
            <?php if ($jenis === 'w'): ?><th style="width: 24px;">Rank</th><?php endif; ?>
            <th>Proyek</th>
            <?php foreach ($rc as $kode => $c): ?><th style="width: 46px;"><?= esc($kode) ?></th><?php endforeach; ?>
            <?php if ($jenis === 'w'): ?><th style="width: 50px;">Skor Akhir</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rincian['results'] as $altId => $r): ?>
            <tr>
              <?php if ($jenis === 'w'): ?><td class="text-center fw-bold"><?= $dapatDibandingkan ? $r['peringkat'] : '&ndash;' ?></td><?php endif; ?>
              <td><?= esc($r['proyek']['kode'] ?? '') ?> &ndash; <?= esc($r['proyek']['nama'] ?? '') ?></td>
              <?php foreach ($rc as $kode => $c): ?>
                <td class="text-center"><?= $jenis === 'x' ? $fmtX($kode, (float)$matrix[$altId][$kode]) : $fmt4((float)$matrix[$altId][$kode]) ?></td>
              <?php endforeach; ?>
              <?php if ($jenis === 'w'): ?><td class="text-center fw-bold"><?= $fmt4((float)$r['vi']) ?></td><?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endforeach; ?>

    <div style="font-size: 7.5px; color: #64748b; margin-top: 6px;">
      Skor bersifat relatif terhadap proyek lain dalam sesi evaluasi yang sama. Nilai ditampilkan dengan pembulatan 4 desimal.
      <?php if (in_array(true, $rincian['cost_shift_applied'] ?? [], true)): ?>
        * Kriteria Cost bernilai 0 ditambah 1 pada seluruh kolomnya sebelum disetarakan, untuk menghindari pembagian dengan nol.
      <?php endif; ?>
    </div>
  <?php endif; ?>

</body>
</html>
