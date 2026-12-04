<?= $this->extend('layout/main') ?>

<?php
  $results   = $rincian['results'] ?? [];
  $criteria  = $rincian['criteria'] ?? [];
  $matrixX   = $rincian['matrix_x'] ?? [];
  $matrixR   = $rincian['matrix_r'] ?? [];
  $matrixW   = $rincian['matrix_w'] ?? [];
  $extremes  = $rincian['col_extremes'] ?? [];
  $shifted   = array_keys(array_filter($rincian['cost_shift_applied'] ?? []));

  // Urutan tampil tabel nilai: berdasarkan kode proyek agar mudah dicocokkan
  $byKode = $results;
  uasort($byKode, static fn ($a, $b) => strcmp((string)($a['proyek']['kode'] ?? ''), (string)($b['proyek']['kode'] ?? '')));

  $satuan = static function (string $kode, float $nilai): string {
      if ($kode === 'C2') {
          return number_format($nilai, 2, ',', '.') . '%';
      }
      if ($kode === 'C5') {
          return number_format($nilai, 0, ',', '.') . ' hr';
      }
      return number_format($nilai, 0, ',', '.');
  };
  $angka = static fn (float $v): string => number_format($v, 4, ',', '.');
?>

<?= $this->section('content') ?>
<!-- Header -->
<div class="card card-modern mb-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #090d16 100%); border-left: 5px solid var(--amber-500);">
  <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <span class="badge bg-secondary text-light px-2 py-1 small mb-2"><?= esc($periode['nama'] ?? 'Sesi Evaluasi') ?></span>
      <h3 class="fw-bold mb-1 text-white">Rincian Perhitungan Skor Kinerja</h3>
      <p class="text-white-50 small mb-0">
        Transparansi asal-usul skor setiap proyek: dari nilai lapangan, penyetaraan skala, hingga skor akhir dan peringkat.
      </p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <a href="<?= site_url('dashboard/' . $periode['id']) ?>" class="btn btn-outline-light btn-sm fw-semibold d-flex align-items-center gap-1 py-2">
        <i class="bi bi-arrow-left"></i><span>Kembali ke Peringkat</span>
      </a>
      <?php if (!empty($results)): ?>
        <a href="<?= site_url('dashboard/pdf/' . $periode['id']) ?>" target="_blank" class="btn btn-danger btn-sm fw-semibold shadow-sm d-flex align-items-center gap-1 py-2">
          <i class="bi bi-file-earmark-pdf-fill"></i><span>Cetak Laporan PDF</span>
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (empty($results)): ?>
  <div class="card card-modern">
    <div class="card-body text-center py-5">
      <i class="bi bi-calculator text-muted" style="font-size: 3.5rem;"></i>
      <h5 class="fw-bold mt-3 text-dark">Belum Ada Data untuk Dihitung</h5>
      <p class="text-muted small mb-3">Tambahkan minimal <?= $minProyek ?> proyek beserta nilai lapangannya untuk melihat rincian perhitungan.</p>
      <a href="<?= site_url('dashboard') ?>" class="btn btn-amber fw-bold px-4">Ke Halaman Evaluasi</a>
    </div>
  </div>
<?php else: ?>

  <?php if (! $dapatDibandingkan): ?>
    <div class="alert alert-warning d-flex align-items-start gap-3 mb-4" role="alert">
      <i class="bi bi-info-circle-fill fs-4"></i>
      <div class="small">
        <div class="fw-bold mb-1">Peringkat belum dapat ditetapkan &mdash; minimal <?= $minProyek ?> proyek</div>
        Skor kinerja diperoleh dengan membandingkan setiap proyek terhadap proyek lain pada sesi yang sama.
        Dengan hanya <?= $jumlahProyek ?> proyek, tidak ada pembanding sehingga semua nilai setara otomatis bernilai 1,0000.
        Tambahkan minimal satu proyek lagi agar skor, peringkat, dan kategori dapat dibaca secara objektif.
      </div>
    </div>
  <?php endif; ?>

  <!-- Alur singkat -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="p-3 bg-white rounded border h-100">
        <div class="fw-bold text-dark mb-1"><span class="badge bg-dark me-2">1</span>Nilai Lapangan</div>
        <p class="small text-muted mb-0">Nilai asli setiap proyek pada 7 kriteria, sesuai data yang diinput (skor rubrik, persentase biaya, dan durasi hari).</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 bg-white rounded border h-100">
        <div class="fw-bold text-dark mb-1"><span class="badge bg-dark me-2">2</span>Penyetaraan Skala (0&ndash;1)</div>
        <p class="small text-muted mb-0">
          Agar satuan berbeda bisa dibandingkan, setiap nilai disetarakan terhadap nilai terbaik pada kolomnya.
          <strong>Benefit</strong> (makin tinggi makin baik): nilai &divide; nilai tertinggi.
          <strong>Cost</strong> (makin rendah makin baik): nilai terendah &divide; nilai.
        </p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 bg-white rounded border h-100">
        <div class="fw-bold text-dark mb-1"><span class="badge bg-dark me-2">3</span>Skor Akhir</div>
        <p class="small text-muted mb-0">Setiap nilai setara dikalikan bobot kriterianya, lalu dijumlahkan. Skor tertinggi menempati peringkat pertama.</p>
      </div>
    </div>
  </div>

  <!-- Tabel 0: Kriteria, bobot, dan nilai acuan -->
  <div class="card card-modern mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom">
      <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-sliders me-2 text-warning"></i>Kriteria, Bobot &amp; Nilai Acuan</h6>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-modern table-bordered align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th class="text-center" style="width:70px;">Kode</th>
              <th>Kriteria</th>
              <th class="text-center">Sifat</th>
              <th class="text-center">Bobot</th>
              <th class="text-center">Nilai Acuan</th>
              <th>Rumus Penyetaraan</th>
            </tr>
          </thead>
          <tbody>
            <?php $totalBobot = 0; foreach ($criteria as $kode => $c): $totalBobot += $c['bobot']; ?>
              <?php
                $isCost = $c['atribut'] === 'cost';
                $ex     = $extremes[$kode] ?? ['min' => 0, 'max' => 0, 'shift' => 0];
                $acuan  = $isCost ? $ex['min'] : $ex['max'];
              ?>
              <tr>
                <td class="text-center fw-bold"><?= esc($kode) ?></td>
                <td><?= esc($c['nama']) ?></td>
                <td class="text-center">
                  <?php if ($isCost): ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Cost</span>
                  <?php else: ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Benefit</span>
                  <?php endif; ?>
                </td>
                <td class="text-center mono-num"><?= number_format($c['bobot'], 2, ',', '.') ?> <span class="text-muted">(<?= number_format($c['bobot'] * 100, 0) ?>%)</span></td>
                <td class="text-center mono-num">
                  <?= $isCost ? 'Terendah' : 'Tertinggi' ?>: <strong><?= $satuan($kode, (float)$acuan) ?></strong>
                  <?php if (!empty($ex['shift'])): ?><span class="text-muted">*</span><?php endif; ?>
                </td>
                <td class="text-muted"><?= $isCost ? 'Nilai terendah &divide; nilai proyek' : 'Nilai proyek &divide; nilai tertinggi' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="table-light fw-bold">
              <td colspan="3" class="text-end">Total Bobot</td>
              <td class="text-center mono-num"><?= number_format($totalBobot, 2, ',', '.') ?></td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <?php if (!empty($shifted)): ?>
        <div class="px-4 py-2 small text-muted border-top">
          * Kriteria <?= esc(implode(', ', $shifted)) ?> memiliki nilai 0. Agar tidak terjadi pembagian dengan nol, seluruh nilai pada kolom tersebut ditambah 1 sebelum disetarakan.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Tabel 1: Nilai lapangan -->
  <div class="card card-modern mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom">
      <h6 class="fw-bold mb-0 text-dark"><span class="badge bg-dark me-2">1</span>Nilai Lapangan per Proyek</h6>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-modern table-bordered align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Proyek</th>
              <?php foreach ($criteria as $kode => $c): ?><th class="text-center"><?= esc($kode) ?></th><?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byKode as $altId => $r): ?>
              <tr>
                <td><span class="fw-bold"><?= esc($r['proyek']['nama'] ?? '-') ?></span> <span class="text-muted font-monospace">(<?= esc($r['proyek']['kode'] ?? '-') ?>)</span></td>
                <?php foreach ($criteria as $kode => $c): ?>
                  <td class="text-center mono-num"><?= $satuan($kode, (float)($matrixX[$altId][$kode] ?? 0)) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tabel 2: Nilai setara -->
  <div class="card card-modern mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom">
      <h6 class="fw-bold mb-0 text-dark"><span class="badge bg-dark me-2">2</span>Nilai Setara (Skala 0&ndash;1)</h6>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-modern table-bordered align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Proyek</th>
              <?php foreach ($criteria as $kode => $c): ?><th class="text-center"><?= esc($kode) ?></th><?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byKode as $altId => $r): ?>
              <tr>
                <td><span class="fw-bold"><?= esc($r['proyek']['nama'] ?? '-') ?></span> <span class="text-muted font-monospace">(<?= esc($r['proyek']['kode'] ?? '-') ?>)</span></td>
                <?php foreach ($criteria as $kode => $c): ?>
                  <td class="text-center mono-num"><?= $angka((float)($matrixR[$altId][$kode] ?? 0)) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tabel 3: Kontribusi terbobot & skor akhir -->
  <div class="card card-modern mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom">
      <h6 class="fw-bold mb-0 text-dark"><span class="badge bg-dark me-2">3</span>Kontribusi Terbobot, Skor Akhir &amp; Peringkat</h6>
      <div class="text-muted small mt-1">Kontribusi = nilai setara &times; bobot. Skor akhir = jumlah seluruh kontribusi.</div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-modern table-bordered align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th class="text-center" style="width:80px;">Peringkat</th>
              <th>Proyek</th>
              <?php foreach ($criteria as $kode => $c): ?><th class="text-center"><?= esc($kode) ?><div class="text-muted fw-normal" style="font-size:0.7rem;">&times; <?= number_format($c['bobot'], 2, ',', '.') ?></div></th><?php endforeach; ?>
              <th class="text-center">Skor Akhir</th>
              <th class="text-center">Kategori</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($results as $altId => $r): ?>
              <tr>
                <td class="text-center fw-bold"><?= $dapatDibandingkan ? $r['peringkat'] : '&ndash;' ?></td>
                <td><span class="fw-bold"><?= esc($r['proyek']['nama'] ?? '-') ?></span> <span class="text-muted font-monospace">(<?= esc($r['proyek']['kode'] ?? '-') ?>)</span></td>
                <?php foreach ($criteria as $kode => $c): ?>
                  <td class="text-center mono-num"><?= $angka((float)($matrixW[$altId][$kode] ?? 0)) ?></td>
                <?php endforeach; ?>
                <td class="text-center mono-num fw-bold fs-6"><?= $angka((float)$r['vi']) ?></td>
                <td class="text-center">
                  <?php if (! $dapatDibandingkan): ?>
                    <span class="badge bg-secondary-subtle text-secondary border">Belum Dapat Dibandingkan</span>
                  <?php elseif ($r['kategori'] === 'Baik'): ?>
                    <span class="badge-kategori badge-baik"><i class="bi bi-check-circle-fill"></i> Baik</span>
                  <?php elseif ($r['kategori'] === 'Perlu Perhatian'): ?>
                    <span class="badge-kategori badge-perhatian"><i class="bi bi-exclamation-triangle-fill"></i> Perlu Perhatian</span>
                  <?php else: ?>
                    <span class="badge-kategori badge-berisiko"><i class="bi bi-x-circle-fill"></i> Berisiko/Terlambat</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="px-4 py-3 small text-muted border-top">
        <i class="bi bi-info-circle me-1"></i>
        Skor bersifat <strong>relatif</strong> terhadap proyek lain pada sesi evaluasi yang sama: proyek dengan nilai terbaik pada suatu kriteria memperoleh nilai setara 1,0000.
        Nilai yang ditampilkan dibulatkan 4 desimal; skor akhir dihitung dari nilai sebelum pembulatan.
      </div>
    </div>
  </div>
<?php endif; ?>
<?= $this->endSection() ?>
