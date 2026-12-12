<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title><?= esc($title ?? 'SIPEKO - Penilaian Kinerja Konstruksi') ?> &bull; PT Rancang Bangun Sedaya</title>
  
  <!-- Favicon / Brand Icon -->
  <link rel="icon" type="image/png" href="<?= base_url('images/logo-rbs-favicon.png') ?>">

  <!-- Bootstrap 5.3 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Custom Design System -->
  <link rel="stylesheet" href="<?= base_url('css/custom.css') ?>">
</head>
<body>

  <!-- Sidebar -->
  <aside class="app-sidebar" id="appSidebar">
    <a href="<?= site_url('dashboard') ?>" class="sidebar-brand">
      <div class="p-1 rounded-2 me-1" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(245,158,11,0.25);">
        <img src="<?= base_url('images/logo-rbs.png') ?>" alt="Logo PT Rancang Bangun Sedaya" style="max-height: 38px; width: auto; object-fit: contain;">
      </div>
      <div class="ms-1">
        <div class="brand-text-main">SIPEKO</div>
        <div class="brand-text-sub">PT Rancang Bangun Sedaya</div>
      </div>
    </a>

    <div class="sidebar-nav-container">
      <div class="nav-section-title">Menu Utama</div>
      
      <a href="<?= site_url('dashboard') ?>" class="nav-item-link <?= (url_is('dashboard') || url_is('hasil*') || url_is('')) ? 'active' : '' ?>">
        <i class="bi bi-trophy-fill text-warning"></i>
        <span>Evaluasi & Peringkat</span>
      </a>

      <a href="<?= site_url('dashboard/rincian') ?>" class="nav-item-link <?= url_is('dashboard/rincian*') ? 'active' : '' ?>">
        <i class="bi bi-calculator"></i>
        <span>Rincian Perhitungan</span>
      </a>

      <a href="<?= site_url('pengaturan') ?>" class="nav-item-link <?= (url_is('pengaturan*') || url_is('kriteria*')) ? 'active' : '' ?>">
        <i class="bi bi-sliders"></i>
        <span>Pengaturan & Bobot</span>
      </a>

      <?php if (session()->get('user_role') === 'admin'): ?>
        <div class="nav-section-title">Keamanan</div>

        <a href="<?= site_url('users') ?>" class="nav-item-link <?= url_is('users*') ? 'active' : '' ?>">
          <i class="bi bi-people"></i>
          <span>Pengguna</span>
        </a>

        <a href="<?= site_url('log-aktivitas') ?>" class="nav-item-link <?= url_is('log-aktivitas*') ? 'active' : '' ?>">
          <i class="bi bi-clock-history"></i>
          <span>Log Aktivitas</span>
        </a>
      <?php endif; ?>
    </div>

    <div class="sidebar-footer">
      <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center" style="width:34px; height:34px; font-size:0.85rem;">
            <?= strtoupper(substr(session()->get('user_nama') ?? 'A', 0, 1)) ?>
          </div>
          <div>
            <div class="text-white small fw-bold text-truncate" style="max-width: 130px;"><?= esc(session()->get('user_nama') ?? 'Admin') ?></div>
            <div class="text-warning text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Administrator</div>
          </div>
        </div>
        <a href="<?= site_url('logout') ?>" class="text-danger p-1" title="Keluar / Logout">
          <i class="bi bi-box-arrow-right fs-5"></i>
        </a>
      </div>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- App Wrapper -->
  <div class="app-wrapper">
    <!-- Topbar -->
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-3 topbar-heading">
        <button class="btn btn-sm btn-outline-secondary d-lg-none flex-shrink-0" id="sidebarToggleBtn" type="button" aria-label="Buka menu" aria-controls="appSidebar" aria-expanded="false">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div class="topbar-heading">
          <h1 class="topbar-title"><?= esc($page_title ?? 'SIPEKO') ?></h1>
          <p class="topbar-subtitle d-none d-sm-block">Metode Simple Additive Weighting (SAW) &bull; PT Rancang Bangun Sedaya</p>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 gap-md-3 flex-shrink-0">
        <span class="badge bg-light text-dark border px-3 py-2 d-none d-md-inline-flex align-items-center gap-2">
          <i class="bi bi-shield-check text-primary"></i>
          <span>Peran: <strong>Administrator</strong></span>
        </span>
        <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-outline-danger" aria-label="Keluar">
          <i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline ms-1">Keluar</span>
        </a>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="app-content">
      <!-- Alerts -->
      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm border-success-subtle" role="alert">
          <i class="bi bi-check-circle-fill fs-5 text-success"></i>
          <div><?= session()->getFlashdata('success') ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm border-danger-subtle" role="alert">
          <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
          <div><?= session()->getFlashdata('error') ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-danger-subtle" role="alert">
          <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Terjadi Kesalahan Validasi:</div>
          <ul class="mb-0 ps-3">
            <?php foreach (session()->getFlashdata('errors') as $err): ?>
              <li><?= esc($err) ?></li>
            <?php endforeach; ?>
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?= $this->renderSection('content') ?>
    </main>

    <!-- Footer -->
    <footer class="py-3 px-4 text-center text-muted border-top bg-white small">
      &copy; <?= date('Y') ?> PT Rancang Bangun Sedaya &bull; SIPEKO &bull; Sistem Penilaian Kinerja Proyek Konstruksi
    </footer>
  </div>

  <?php
    $cfgKeamanan = config(\Config\Keamanan::class);
    $sisaSesi    = \App\Services\SesiService::sisaDetik(
        time(),
        (int)(session()->get('login_pada') ?? time()),
        (int)(session()->get('aktivitas_terakhir') ?? time())
    );
  ?>
  <!-- Peringatan sesi akan berakhir -->
  <div class="modal fade" id="modalSesi" tabindex="-1" aria-labelledby="modalSesiJudul" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content border-0 shadow">
        <div class="modal-body text-center p-4">
          <i class="bi bi-hourglass-split text-warning" style="font-size: 2.2rem;"></i>
          <h2 class="h6 fw-bold mt-2 mb-1" id="modalSesiJudul">Sesi akan berakhir</h2>
          <p class="small text-muted mb-3">Demi keamanan, sesi berakhir otomatis jika tidak ada aktivitas. Sisa waktu:</p>
          <div class="fs-3 fw-bold mono-num mb-3" id="sesiHitungMundur">01:00</div>
          <div class="d-grid gap-2">
            <button type="button" class="btn btn-navy fw-bold" id="btnTetapMasuk">Tetap masuk</button>
            <a href="<?= site_url('logout') ?>" class="btn btn-outline-secondary btn-sm">Keluar sekarang</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Menu samping di HP/tablet: buka/tutup, tutup saat klik di luar, pilih menu, atau tekan Esc
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const appSidebar = document.getElementById('appSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    function setSidebar(open) {
      if (!appSidebar) return;
      appSidebar.classList.toggle('show', open);
      if (sidebarBackdrop) sidebarBackdrop.classList.toggle('show', open);
      document.body.classList.toggle('sidebar-open', open);
      if (sidebarToggleBtn) sidebarToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (sidebarToggleBtn && appSidebar) {
      sidebarToggleBtn.addEventListener('click', () => setSidebar(!appSidebar.classList.contains('show')));
      if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', () => setSidebar(false));
      appSidebar.querySelectorAll('.nav-item-link').forEach(a => a.addEventListener('click', () => setSidebar(false)));
      document.addEventListener('keydown', e => { if (e.key === 'Escape') setSidebar(false); });
      window.addEventListener('resize', () => { if (window.innerWidth >= 992) setSidebar(false); });
    }

    // Pengatur waktu sesi: peringatan 60 detik sebelum sesi berakhir, lalu kembali ke halaman login
    (function () {
      const cfg = {
        sisa: <?= (int)$sisaSesi ?>,
        peringatan: <?= (int)$cfgKeamanan->peringatanSebelum ?>,
        urlStatus: <?= json_encode(site_url('sesi/status')) ?>,
        urlPerpanjang: <?= json_encode(site_url('sesi/perpanjang')) ?>,
        urlUlang: <?= json_encode(site_url('dashboard')) ?>
      };
      const modalEl = document.getElementById('modalSesi');
      if (!modalEl || !window.bootstrap) return;
      const modal = new bootstrap.Modal(modalEl);
      const teks = document.getElementById('sesiHitungMundur');
      const header = { 'X-Requested-With': 'XMLHttpRequest' };
      let berakhirPada = Date.now() + cfg.sisa * 1000;
      let tampil = false, memeriksa = false;

      const format = d => String(Math.floor(d / 60)).padStart(2, '0') + ':' + String(d % 60).padStart(2, '0');
      // Sesi habis: muat ulang; server mengakhiri sesi dan menampilkan alasannya di halaman login
      const selesai = () => { window.location.href = cfg.urlUlang; };

      function atur(sisa) {
        berakhirPada = Date.now() + sisa * 1000;
        if (sisa > cfg.peringatan && tampil) { modal.hide(); tampil = false; }
      }

      // Tanyakan sisa waktu ke server (aktivitas di tab lain ikut terhitung)
      function periksa() {
        if (memeriksa) return;
        memeriksa = true;
        fetch(cfg.urlStatus, { headers: header, credentials: 'same-origin' })
          .then(r => r.json())
          .then(d => {
            if (!d.aktif || d.sisa <= 0) return selesai();
            atur(d.sisa);
            if (d.sisa <= cfg.peringatan && !tampil) { modal.show(); tampil = true; }
          })
          .catch(() => {})
          .finally(() => { memeriksa = false; });
      }

      document.getElementById('btnTetapMasuk').addEventListener('click', function () {
        fetch(cfg.urlPerpanjang, { headers: header, credentials: 'same-origin' })
          .then(r => r.ok ? r.json() : Promise.reject())
          .then(d => atur(d.sisa))
          .catch(selesai);
      });

      setInterval(function () {
        const sisa = Math.max(0, Math.round((berakhirPada - Date.now()) / 1000));
        if (tampil) teks.textContent = format(sisa);
        if (sisa <= 0) { periksa(); return; }
        if (sisa <= cfg.peringatan && !tampil) periksa();
      }, 1000);
    })();

    // Keamanan Sesi Enterprise: Cegah kembali ke halaman yang dicache setelah logout
    window.addEventListener('pageshow', function (event) {
      if (event.persisted || (window.performance && window.performance.getEntriesByType("navigation")[0]?.type === "back_forward")) {
        window.location.reload();
      }
    });

    // Cegah tombol back browser mengarahkan kembali ke halaman login saat sudah di dashboard
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.addEventListener('popstate', function () {
        window.history.pushState(null, document.title, window.location.href);
      });
    }
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
