<?php
  /**
   * Halaman depan SIPEKO.
   * Bobot, atribut, dan ambang kategori dibaca dari database (lihat LandingController),
   * dengan cadangan nilai standar bila database tidak bisa dibaca.
   */
  $caraUkur = [
    'C1' => 'Skor 1–3: kerapian finishing dan struktur fisik',
    'C2' => 'Persentase realisasi biaya terhadap RAB',
    'C3' => 'Skor 1–3: kelengkapan arsip foto progres',
    'C4' => 'Skor 1–3: ketepatan dan kualitas berita acara serah terima',
    'C5' => 'Lama pengerjaan dalam hari, dari tanggal mulai sampai selesai',
    'C6' => 'Skor 1–3: kepuasan klien atau owner',
    'C7' => 'Skor 1–3: kepatuhan K3 dan catatan kecelakaan kerja',
  ];

  $kriteria = !empty($kriteria) ? $kriteria : [
    ['kode' => 'C1', 'nama' => 'Mutu & Kualitas Hasil Fisik',        'atribut' => 'benefit', 'bobot' => 0.20],
    ['kode' => 'C2', 'nama' => 'Realisasi Biaya terhadap RAB',       'atribut' => 'cost',    'bobot' => 0.20],
    ['kode' => 'C3', 'nama' => 'Dokumentasi Foto Progres Lapangan',  'atribut' => 'benefit', 'bobot' => 0.15],
    ['kode' => 'C4', 'nama' => 'Ketepatan & Kualitas BAST',          'atribut' => 'benefit', 'bobot' => 0.15],
    ['kode' => 'C5', 'nama' => 'Waktu / Durasi Penyelesaian Proyek', 'atribut' => 'cost',    'bobot' => 0.10],
    ['kode' => 'C6', 'nama' => 'Tingkat Kepuasan Klien / Owner',     'atribut' => 'benefit', 'bobot' => 0.10],
    ['kode' => 'C7', 'nama' => 'Penerapan K3 & Keselamatan Kerja',   'atribut' => 'benefit', 'bobot' => 0.10],
  ];

  $batasBaik      = $batasBaik      ?? 0.80;
  $batasPerhatian = $batasPerhatian ?? 0.60;
  $fmt  = static fn (float $v): string => number_format($v, 2, ',', '.');
  $pct  = static fn (float $v): string => rtrim(rtrim(number_format($v * 100, 1, ',', ''), '0'), ',') . '%';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPEKO – Sistem Penilaian Kinerja Konstruksi | PT Rancang Bangun Sedaya</title>
  <meta name="description" content="Sistem internal PT Rancang Bangun Sedaya untuk menilai dan memeringkat kinerja proyek konstruksi berdasarkan tujuh kriteria dengan metode Simple Additive Weighting (SAW).">

  <link rel="icon" type="image/png" href="<?= base_url('images/logo-rbs-thumb.png') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <style>
    /* ===== Token ===== */
    :root {
      --tinta: #172338;        /* biru tinta: navbar, footer, judul */
      --tinta-2: #22314d;
      --emas: #c9962a;         /* emas logo: isian, aksen */
      --emas-terang: #f0c060;  /* emas logo di atas latar gelap */
      --emas-teks: #8a6410;    /* emas untuk teks di atas putih (kontras AA) */
      --beton: #eef0f1;        /* latar bagian selang-seling */
      --garis: #d6dadf;
      --teks: #1c2533;
      --redup: #5a6472;
      --baik: #23794f;
      --perhatian: #b7791f;
      --risiko: #b3261e;
    }

    html { scroll-behavior: smooth; }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }

    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      color: var(--teks);
      background: #ffffff;
      font-size: 1rem;
      line-height: 1.6;
      font-variant-numeric: tabular-nums;
    }

    a { color: var(--tinta); }
    :focus-visible { outline: 3px solid var(--emas); outline-offset: 2px; border-radius: 4px; }

    section[id] { scroll-margin-top: 76px; }
    .bagian { padding: 4.5rem 0; }
    .bagian-beton { background: var(--beton); }

    .judul-bagian {
      font-size: clamp(1.55rem, 3vw, 1.95rem);
      font-weight: 800;
      color: var(--tinta);
      letter-spacing: -0.02em;
      line-height: 1.2;
      margin-bottom: 0.75rem;
    }
    .pengantar { color: var(--redup); max-width: 62ch; margin-bottom: 0; }

    /* ===== Tombol ===== */
    .tombol {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      font-weight: 700;
      font-size: 0.95rem;
      padding: 0.72rem 1.3rem;
      border-radius: 8px;
      text-decoration: none;
      border: 2px solid transparent;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .tombol-utama { background: var(--emas-terang); color: var(--tinta); border-color: var(--emas-terang); }
    .tombol-utama:hover { background: #e2ad44; border-color: #e2ad44; color: var(--tinta); }
    .tombol-garis { background: transparent; color: var(--tinta); border-color: var(--garis); }
    .tombol-garis:hover { border-color: var(--tinta); color: var(--tinta); }

    /* ===== Navbar ===== */
    .nav-sipeko {
      background: var(--tinta);
      border-bottom: 3px solid var(--emas);
      padding: 0;
    }
    .merek { display: flex; align-items: center; gap: 0.7rem; text-decoration: none; padding: 0.6rem 0; }
    .merek img { height: 40px; width: 40px; object-fit: contain; }
    .merek-nama { display: block; color: #ffffff; font-weight: 800; font-size: 1.08rem; line-height: 1.1; }
    .merek-org { display: block; color: var(--emas-terang); font-size: 0.75rem; font-weight: 600; line-height: 1.3; }
    .nav-sipeko .nav-link {
      color: #dfe4ec;
      font-weight: 600;
      font-size: 0.92rem;
      padding: 1.05rem 0.95rem !important;
      position: relative;
    }
    .nav-sipeko .nav-link:hover { color: #ffffff; }
    .nav-sipeko .nav-link.active { color: var(--emas-terang); }
    .nav-sipeko .nav-link.active::after {
      content: "";
      position: absolute;
      left: 0.95rem;
      right: 0.95rem;
      bottom: 0;
      height: 3px;
      background: var(--emas-terang);
    }
    .nav-masuk { padding: 0.5rem 1rem; font-size: 0.88rem; }
    .nav-toggle {
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 8px;
      padding: 0.4rem 0.65rem;
      background: transparent;
      font-size: 1.15rem;
      line-height: 1;
    }
    @media (max-width: 991.98px) {
      .nav-sipeko .navbar-nav { padding: 0.25rem 0 0.75rem; border-top: 1px solid rgba(255, 255, 255, 0.12); }
      .nav-sipeko .nav-link { padding: 0.7rem 0.25rem !important; }
      .nav-sipeko .nav-link.active { padding-left: 0.9rem !important; }
      .nav-sipeko .nav-link.active::after { left: 0; right: auto; top: 0.65rem; bottom: 0.65rem; width: 3px; height: auto; }
    }
    @media (max-width: 575.98px) {
      .merek img { height: 34px; width: 34px; }
      .merek-org { display: none; }
    }

    /* ===== Pembuka ===== */
    .foto-tim { display: block; width: 100%; height: auto; max-height: 460px; object-fit: cover; object-position: center 75%; }
    .pembuka { padding: 3.25rem 0 4rem; border-bottom: 1px solid var(--garis); }
    .pembuka h1 {
      font-size: clamp(1.9rem, 4.2vw, 3rem);
      font-weight: 800;
      line-height: 1.12;
      letter-spacing: -0.03em;
      color: var(--tinta);
      margin: 0;
      max-width: 15em;
      text-wrap: balance;
    }
    .pembuka p { color: var(--redup); font-size: 1.06rem; max-width: 52ch; margin-bottom: 1.6rem; }

    /* ===== Meteran bobot (elemen utama halaman) ===== */
    .meteran { margin-top: 2.5rem; }
    .meteran-bar {
      display: flex;
      gap: 3px;
      height: 76px;
      border-radius: 8px;
      overflow: hidden;
      background: var(--garis);
    }
    .ruas {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 0.55rem 0.6rem;
      min-width: 0;
      color: #ffffff;
      background: var(--tinta);
      text-decoration: none;
      transition: filter 0.15s ease;
    }
    .ruas:hover { filter: brightness(1.15); color: #ffffff; }
    .ruas-cost {
      color: var(--tinta);
      background:
        repeating-linear-gradient(135deg, rgba(23, 35, 56, 0.16) 0 2px, transparent 2px 9px),
        var(--emas-terang);
    }
    .ruas-cost:hover { color: var(--tinta); }
    .ruas-kode { font-weight: 800; font-size: 0.95rem; line-height: 1; }
    .ruas-bobot { font-weight: 600; font-size: 0.82rem; line-height: 1; opacity: 0.9; }
    .skala-meteran {
      position: relative;
      height: 26px;
      margin-top: 4px;
      background-image:
        repeating-linear-gradient(90deg, var(--redup) 0 1px, transparent 1px 100%),
        repeating-linear-gradient(90deg, var(--garis) 0 1px, transparent 1px 100%);
      background-size: 25% 10px, 5% 6px;
      background-repeat: repeat-x;
      border-left: 1px solid var(--redup);
    }
    .skala-meteran span {
      position: absolute;
      top: 10px;
      font-size: 0.75rem;
      color: var(--redup);
      transform: translateX(-50%);
    }
    .skala-meteran span:first-child { transform: none; }
    .skala-meteran span:last-child { transform: translateX(-100%); }
    .legenda { display: flex; flex-wrap: wrap; gap: 0.5rem 1.5rem; margin-top: 1rem; font-size: 0.9rem; color: var(--redup); }
    .legenda-item { display: inline-flex; align-items: center; gap: 0.5rem; }
    .contoh-warna { width: 16px; height: 16px; border-radius: 3px; flex-shrink: 0; }
    .contoh-benefit { background: var(--tinta); }
    .contoh-cost {
      background: repeating-linear-gradient(135deg, rgba(23, 35, 56, 0.25) 0 2px, transparent 2px 5px), var(--emas-terang);
    }
    @media (max-width: 575.98px) {
      .meteran-bar { height: 64px; gap: 2px; }
      .ruas { padding: 0.45rem 0.3rem; }
      .ruas-kode { font-size: 0.8rem; }
      .ruas-bobot { font-size: 0.68rem; }
    }

    /* ===== Tabel kriteria ===== */
    .tabel-kriteria { width: 100%; margin-top: 2.5rem; border-collapse: collapse; background: #ffffff; border-radius: 8px; overflow: hidden; }
    .tabel-kriteria th {
      text-align: left;
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--tinta);
      padding: 0.85rem 1rem;
      border-bottom: 2px solid var(--tinta);
      background: #ffffff;
    }
    .tabel-kriteria td { padding: 0.95rem 1rem; border-bottom: 1px solid var(--garis); vertical-align: top; }
    .tabel-kriteria tbody tr:last-child td { border-bottom: 0; }
    .tabel-kriteria .kode { font-weight: 800; color: var(--tinta); width: 4.5rem; }
    .tabel-kriteria .nama { font-weight: 600; }
    .tabel-kriteria .bobot { font-weight: 700; text-align: right; width: 6rem; white-space: nowrap; }
    .tabel-kriteria .ukur { color: var(--redup); font-size: 0.93rem; }
    .sifat { display: inline-flex; align-items: center; gap: 0.45rem; white-space: nowrap; font-size: 0.93rem; }
    .sifat .contoh-warna { width: 12px; height: 12px; }
    @media (max-width: 767.98px) {
      .tabel-kriteria thead { display: none; }
      .tabel-kriteria, .tabel-kriteria tbody { display: block; }
      .tabel-kriteria tr {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 0.2rem 0.75rem;
        padding: 1rem;
        border-bottom: 1px solid var(--garis);
      }
      .tabel-kriteria tbody tr:last-child { border-bottom: 0; }
      .tabel-kriteria td { display: block; padding: 0; border: 0; width: auto; }
      .tabel-kriteria .kode,
      .tabel-kriteria .bobot { width: auto; }
      .tabel-kriteria .kode { grid-column: 1; grid-row: 1; }
      .tabel-kriteria .nama { grid-column: 2; grid-row: 1; }
      .tabel-kriteria .bobot { grid-column: 3; grid-row: 1; }
      .tabel-kriteria .sifat-sel { grid-column: 2 / 4; grid-row: 2; }
      .tabel-kriteria .ukur { grid-column: 2 / 4; grid-row: 3; }
    }

    /* ===== Skala kategori ===== */
    .skala-kategori { margin-top: 2.25rem; }
    .skala-bar { display: flex; height: 14px; border-radius: 7px; overflow: hidden; }
    .zona-risiko { background: var(--risiko); }
    .zona-perhatian { background: var(--perhatian); }
    .zona-baik { background: var(--baik); }
    .skala-angka { position: relative; height: 1.6rem; margin-top: 0.4rem; font-size: 0.82rem; color: var(--redup); }
    .skala-angka span { position: absolute; top: 0; transform: translateX(-50%); }
    .skala-angka span:first-child { transform: none; }
    .skala-angka span:last-child { transform: translateX(-100%); }
    .kategori-list { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.5rem; margin-top: 1.5rem; }
    .kategori-item { border-top: 3px solid currentColor; padding-top: 0.85rem; }
    .kategori-item h3 { font-size: 1.05rem; font-weight: 800; margin-bottom: 0.2rem; }
    .kategori-item .rentang { font-weight: 700; font-size: 0.9rem; margin-bottom: 0.4rem; }
    .kategori-item p { color: var(--redup); font-size: 0.93rem; margin: 0; }
    .kat-risiko { color: var(--risiko); }
    .kat-perhatian { color: var(--perhatian); }
    .kat-baik { color: var(--baik); }
    .catatan-relatif {
      margin-top: 2.25rem;
      padding: 1rem 1.15rem;
      border-left: 4px solid var(--emas);
      background: #fbf6ea;
      color: var(--teks);
      font-size: 0.95rem;
      max-width: 72ch;
    }
    @media (max-width: 767.98px) {
      .kategori-list { grid-template-columns: 1fr; gap: 1.1rem; }
    }

    /* ===== Cara kerja ===== */
    .langkah-list { list-style: none; padding: 0; margin: 2.25rem 0 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 2rem; counter-reset: langkah; }
    .langkah { position: relative; counter-increment: langkah; padding-top: 3.25rem; }
    .langkah::before {
      content: counter(langkah);
      position: absolute;
      top: 0;
      left: 0;
      width: 2.4rem;
      height: 2.4rem;
      border-radius: 50%;
      background: var(--tinta);
      color: var(--emas-terang);
      font-weight: 800;
      display: grid;
      place-items: center;
    }
    .langkah:not(:last-child)::after {
      content: "";
      position: absolute;
      top: 1.2rem;
      left: 3.1rem;
      right: -1.4rem;
      height: 2px;
      background: var(--garis);
    }
    .langkah h3 { font-size: 1.08rem; font-weight: 800; color: var(--tinta); margin-bottom: 0.35rem; }
    .langkah p { color: var(--redup); margin: 0; font-size: 0.96rem; }
    @media (max-width: 767.98px) {
      .langkah-list { grid-template-columns: 1fr; gap: 0; }
      .langkah { padding: 0 0 1.75rem 3.5rem; }
      .langkah:not(:last-child)::after { top: 2.6rem; bottom: 0.3rem; left: 1.15rem; right: auto; width: 2px; height: auto; }
    }

    /* ===== Footer ===== */
    .footer-sipeko { background: var(--tinta); color: #aeb8c7; font-size: 0.92rem; border-top: 4px solid var(--emas); }
    .footer-utama { padding: 3.25rem 0 2.5rem; }
    .footer-sipeko h2 { color: #ffffff; font-size: 0.98rem; font-weight: 700; margin-bottom: 0.9rem; }
    .footer-sipeko a { color: #dfe4ec; text-decoration: none; }
    .footer-sipeko a:hover { color: var(--emas-terang); text-decoration: underline; }
    .footer-list { list-style: none; padding: 0; margin: 0; }
    .footer-list li { margin-bottom: 0.55rem; }
    .footer-kontak li { display: flex; gap: 0.65rem; line-height: 1.55; }
    .footer-kontak i { color: var(--emas-terang); margin-top: 0.1rem; }
    .footer-merek img { height: 48px; width: 48px; object-fit: contain; }
    .footer-merek-nama { color: #ffffff; font-weight: 800; font-size: 1.15rem; line-height: 1.15; }
    .footer-merek-org { color: var(--emas-terang); font-size: 0.82rem; font-weight: 600; }
    .footer-bawah { border-top: 1px solid rgba(255, 255, 255, 0.1); padding: 1.1rem 0; font-size: 0.85rem; }
  </style>
</head>
<body data-bs-spy="scroll" data-bs-target="#menuUtama" data-bs-root-margin="0px 0px -55%">

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg nav-sipeko sticky-top" aria-label="Menu utama">
    <div class="container">
      <a href="<?= site_url('/') ?>" class="merek me-lg-4">
        <img src="<?= base_url('images/logo-rbs-thumb.png') ?>" alt="Logo PT Rancang Bangun Sedaya">
        <span>
          <span class="merek-nama">SIPEKO</span>
          <span class="merek-org">PT Rancang Bangun Sedaya</span>
        </span>
      </a>

      <div class="order-1 order-lg-2 ms-auto me-2 me-lg-0 ms-lg-3">
        <?php if ($isLoggedIn): ?>
          <a href="<?= site_url('dashboard') ?>" class="tombol tombol-utama nav-masuk">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
          </a>
        <?php else: ?>
          <a href="<?= site_url('login') ?>" class="tombol tombol-utama nav-masuk">
            <i class="bi bi-box-arrow-in-right"></i><span>Masuk<span class="d-none d-sm-inline"> sistem</span></span>
          </a>
        <?php endif; ?>
      </div>

      <button class="navbar-toggler nav-toggle order-2" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu navigasi">
        <i class="bi bi-list"></i>
      </button>

      <div class="collapse navbar-collapse order-3 order-lg-1" id="menuUtama">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link active" href="#beranda">Beranda</a></li>
          <li class="nav-item"><a class="nav-link" href="#kriteria">Kriteria</a></li>
          <li class="nav-item"><a class="nav-link" href="#kategori">Kategori skor</a></li>
          <li class="nav-item"><a class="nav-link" href="#cara-kerja">Cara kerja</a></li>
          <li class="nav-item">
            <a class="nav-link" href="https://rancangbangunkreasi.id/" target="_blank" rel="noopener noreferrer">
              Profil perusahaan <i class="bi bi-box-arrow-up-right ms-1" style="font-size: 0.72rem;" aria-hidden="true"></i>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main>
    <!-- Pembuka -->
    <section id="beranda">
      <img src="<?= base_url('images/banner-tim-rbk.jpg') ?>" alt="Tim lapangan dan kantor Rancang Bangun Kreasi" class="foto-tim" width="1024" height="455">

      <div class="pembuka">
        <div class="container">
          <div class="row g-4 align-items-end">
            <div class="col-lg-6">
              <h1>Menilai setiap proyek dengan ukuran yang sama</h1>
            </div>
            <div class="col-lg-6">
              <p>
                SIPEKO adalah sistem internal PT Rancang Bangun Sedaya untuk menilai dan membandingkan proyek konstruksi
                dalam satu periode. Setiap proyek dinilai dari tujuh kriteria, lalu diperingkat dengan metode
                Simple Additive Weighting (SAW).
              </p>
              <div class="d-flex flex-wrap gap-2">
                <?php if ($isLoggedIn): ?>
                  <a href="<?= site_url('dashboard') ?>" class="tombol tombol-utama"><i class="bi bi-speedometer2"></i>Buka dashboard</a>
                <?php else: ?>
                  <a href="<?= site_url('login') ?>" class="tombol tombol-utama"><i class="bi bi-box-arrow-in-right"></i>Masuk sistem</a>
                <?php endif; ?>
                <a href="#kriteria" class="tombol tombol-garis">Lihat kriteria penilaian</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Kriteria -->
    <section id="kriteria" class="bagian bagian-beton">
      <div class="container">
        <h2 class="judul-bagian">Tujuh kriteria penilaian</h2>
        <p class="pengantar">
          Bobot menentukan seberapa besar pengaruh tiap kriteria terhadap skor akhir. Jumlah seluruh bobot selalu 100%.
        </p>

        <figure class="meteran mb-0" aria-label="Pembagian bobot kriteria">
          <div class="meteran-bar">
            <?php foreach ($kriteria as $k): $isCost = strtolower($k['atribut']) === 'cost'; ?>
              <a href="#baris-<?= esc($k['kode']) ?>" class="ruas <?= $isCost ? 'ruas-cost' : '' ?>"
                 style="flex: <?= (float) $k['bobot'] * 100 ?> 1 0;"
                 title="<?= esc($k['kode'] . ' – ' . $k['nama'] . ': ' . $pct((float) $k['bobot'])) ?>">
                <span class="ruas-kode"><?= esc($k['kode']) ?></span>
                <span class="ruas-bobot"><?= $pct((float) $k['bobot']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
          <div class="skala-meteran" aria-hidden="true">
            <span style="left: 0;">0%</span>
            <span style="left: 25%;">25%</span>
            <span style="left: 50%;">50%</span>
            <span style="left: 75%;">75%</span>
            <span style="left: 100%;">100%</span>
          </div>
          <figcaption class="legenda">
            <span class="legenda-item"><span class="contoh-warna contoh-benefit"></span>Benefit: makin tinggi nilainya, makin baik</span>
            <span class="legenda-item"><span class="contoh-warna contoh-cost"></span>Cost: makin rendah nilainya, makin baik</span>
          </figcaption>
        </figure>

        <table class="tabel-kriteria">
          <thead>
            <tr>
              <th scope="col">Kode</th>
              <th scope="col">Kriteria</th>
              <th scope="col">Sifat</th>
              <th scope="col">Cara mengukur</th>
              <th scope="col" class="text-end">Bobot</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($kriteria as $k): $isCost = strtolower($k['atribut']) === 'cost'; ?>
              <tr id="baris-<?= esc($k['kode']) ?>">
                <td class="kode"><?= esc($k['kode']) ?></td>
                <td class="nama"><?= esc($k['nama']) ?></td>
                <td class="sifat-sel">
                  <span class="sifat"><span class="contoh-warna <?= $isCost ? 'contoh-cost' : 'contoh-benefit' ?>"></span><?= $isCost ? 'Cost' : 'Benefit' ?></span>
                </td>
                <td class="ukur"><?= esc($caraUkur[$k['kode']] ?? '') ?></td>
                <td class="bobot"><?= $pct((float) $k['bobot']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Kategori skor -->
    <section id="kategori" class="bagian">
      <div class="container">
        <h2 class="judul-bagian">Membaca skor akhir</h2>
        <p class="pengantar">
          Skor akhir berada di antara 0 dan 1. Semakin mendekati 1, semakin baik kinerja proyek dibanding proyek lain
          pada periode yang sama.
        </p>

        <div class="skala-kategori" aria-hidden="true">
          <div class="skala-bar">
            <div class="zona-risiko" style="width: <?= $batasPerhatian * 100 ?>%;"></div>
            <div class="zona-perhatian" style="width: <?= ($batasBaik - $batasPerhatian) * 100 ?>%;"></div>
            <div class="zona-baik" style="width: <?= (1 - $batasBaik) * 100 ?>%;"></div>
          </div>
          <div class="skala-angka">
            <span style="left: 0;">0</span>
            <span style="left: <?= $batasPerhatian * 100 ?>%;"><?= $fmt($batasPerhatian) ?></span>
            <span style="left: <?= $batasBaik * 100 ?>%;"><?= $fmt($batasBaik) ?></span>
            <span style="left: 100%;">1</span>
          </div>
        </div>

        <div class="kategori-list">
          <div class="kategori-item kat-risiko">
            <h3>Berisiko / terlambat</h3>
            <div class="rentang">Skor di bawah <?= $fmt($batasPerhatian) ?></div>
            <p>Ada keterlambatan, pembengkakan biaya, atau mutu di bawah standar. Perlu ditangani segera.</p>
          </div>
          <div class="kategori-item kat-perhatian">
            <h3>Perlu perhatian</h3>
            <div class="rentang"><?= $fmt($batasPerhatian) ?> sampai di bawah <?= $fmt($batasBaik) ?></div>
            <p>Ada catatan pada mutu, biaya mendekati batas RAB, atau waktu sedikit mundur. Perlu dicek ke lapangan.</p>
          </div>
          <div class="kategori-item kat-baik">
            <h3>Baik</h3>
            <div class="rentang"><?= $fmt($batasBaik) ?> ke atas</div>
            <p>Mutu rapi, biaya terkendali sesuai RAB, dan proyek selesai tepat waktu.</p>
          </div>
        </div>

        <p class="catatan-relatif mb-0">
          <strong>Skor bersifat perbandingan.</strong> Metode SAW mengukur setiap proyek terhadap proyek lain dalam periode
          yang sama, sehingga penilaian baru bermakna jika ada minimal dua proyek.
        </p>
      </div>
    </section>

    <!-- Cara kerja -->
    <section id="cara-kerja" class="bagian bagian-beton">
      <div class="container">
        <h2 class="judul-bagian">Cara kerja</h2>
        <ol class="langkah-list">
          <li class="langkah">
            <h3>Isi data proyek</h3>
            <p>Admin memasukkan anggaran, tanggal pengerjaan, dan nilai lapangan setiap proyek dalam satu formulir.</p>
          </li>
          <li class="langkah">
            <h3>Sistem menghitung skor</h3>
            <p>Nilai tiap kriteria dinormalisasi, dikalikan bobotnya, lalu dijumlahkan menjadi skor 0 sampai 1.</p>
          </li>
          <li class="langkah">
            <h3>Baca peringkat dan cetak laporan</h3>
            <p>Proyek diurutkan dari skor tertinggi dan hasilnya dapat diunduh sebagai laporan PDF.</p>
          </li>
        </ol>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="footer-sipeko">
    <div class="footer-utama">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-5">
            <div class="footer-merek d-flex align-items-center gap-3 mb-3">
              <img src="<?= base_url('images/logo-rbs-thumb.png') ?>" alt="Logo PT Rancang Bangun Sedaya">
              <div>
                <div class="footer-merek-nama">SIPEKO</div>
                <div class="footer-merek-org">PT Rancang Bangun Sedaya</div>
              </div>
            </div>
            <p class="mb-0 pe-lg-5">
              Sistem internal untuk menilai dan memeringkat kinerja proyek konstruksi berdasarkan tujuh kriteria
              dengan metode Simple Additive Weighting (SAW).
            </p>
          </div>

          <div class="col-6 col-lg-2">
            <h2>Halaman ini</h2>
            <ul class="footer-list">
              <li><a href="#kriteria">Kriteria</a></li>
              <li><a href="#kategori">Kategori skor</a></li>
              <li><a href="#cara-kerja">Cara kerja</a></li>
            </ul>
          </div>

          <div class="col-6 col-lg-2">
            <h2>Akses</h2>
            <ul class="footer-list">
              <li><a href="<?= site_url('login') ?>">Masuk sistem</a></li>
              <li><a href="<?= site_url('lupa-pin') ?>">Lupa PIN</a></li>
            </ul>
          </div>

          <div class="col-lg-3">
            <h2>Kantor pusat</h2>
            <ul class="footer-list footer-kontak">
              <li><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>Pasirmulya, Kecamatan Bogor Barat, Kota Bogor, Jawa Barat 16118</span></li>
              <li><i class="bi bi-globe2" aria-hidden="true"></i><a href="https://rancangbangunkreasi.id/" target="_blank" rel="noopener noreferrer">rancangbangunkreasi.id</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="footer-bawah">
      <div class="container">
        &copy; <?= date('Y') ?> PT Rancang Bangun Sedaya
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Tutup menu di HP setelah salah satu tautan dipilih
    document.querySelectorAll('#menuUtama .nav-link').forEach(function (link) {
      link.addEventListener('click', function () {
        var menu = document.getElementById('menuUtama');
        if (menu.classList.contains('show')) bootstrap.Collapse.getOrCreateInstance(menu).hide();
      });
    });
  </script>
</body>
</html>
