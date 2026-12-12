<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
  $warna = static function (string $aksi): string {
      return match (true) {
          in_array($aksi, ['login_gagal', 'login_terkunci', 'otp_gagal'], true) => 'bg-danger-subtle text-danger border-danger-subtle',
          in_array($aksi, ['sesi_berakhir', 'logout'], true)                     => 'bg-secondary-subtle text-secondary border-secondary-subtle',
          $aksi === 'login_berhasil'                                              => 'bg-success-subtle text-success border-success-subtle',
          default                                                                 => 'bg-primary-subtle text-primary border-primary-subtle',
      };
  };
?>
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
  <div>
    <h2 class="h5 fw-bold mb-1">Jejak Aktivitas Sistem</h2>
    <p class="text-muted small mb-0">Catatan login, perubahan data proyek, bobot kriteria, dan pengguna. Diurutkan dari yang terbaru.</p>
  </div>
  <form method="get" action="<?= site_url('log-aktivitas') ?>" class="d-flex gap-2">
    <select name="aksi" class="form-select form-select-sm" style="min-width: 220px;" onchange="this.form.submit()">
      <option value="">Semua aktivitas</option>
      <?php foreach ($daftarAksi as $kode => $label): ?>
        <option value="<?= esc($kode) ?>" <?= $aksiDipilih === $kode ? 'selected' : '' ?>><?= esc($label) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="card card-modern">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light">
        <tr>
          <th style="width: 160px;">Waktu</th>
          <th style="width: 170px;">Pengguna</th>
          <th style="width: 200px;">Aktivitas</th>
          <th>Keterangan</th>
          <th style="width: 130px;">Alamat IP</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas yang tercatat.</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td class="mono-num text-nowrap"><?= esc(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></td>
            <td class="fw-semibold"><?= esc($log['nama_pengguna']) ?></td>
            <td><span class="badge border <?= $warna($log['aksi']) ?>"><?= esc(\App\Services\LogAktivitas::label($log['aksi'])) ?></span></td>
            <td class="text-muted"><?= esc($log['keterangan'] ?? '') ?></td>
            <td class="mono-num text-muted"><?= esc($log['alamat_ip'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pager->getPageCount() > 1): ?>
    <div class="card-footer bg-white d-flex justify-content-center">
      <?= $pager->links('default', 'default_full') ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
