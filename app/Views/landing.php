<?php
  /**
   * Halaman depan SIPEKO.
   * Bobot, atribut, dan ambang kategori dibaca dari database (lihat LandingController),
   * dengan cadangan nilai standar bila database tidak bisa dibaca.
   */
  $caraUkur = [
    'C1' => 'Kerapian finishing dan kekuatan struktur, skor 1⁠–⁠3',
    'C2' => 'Persentase biaya realisasi terhadap RAB',
    'C3' => 'Kelengkapan arsip foto progres, skor 1⁠–⁠3',
    'C4' => 'Ketepatan dan kelengkapan berita acara serah terima, skor 1⁠–⁠3',
    'C5' => 'Persentase waktu realisasi terhadap jadwal',
    'C6' => 'Tingkat kepuasan klien atau owner, skor 1⁠–⁠3',
    'C7' => 'Kepatuhan K3 dan catatan kecelakaan kerja, skor 1⁠–⁠3',
  ];

  $kriteria = !empty($kriteria) ? $kriteria : [
    ['kode' => 'C1', 'nama' => 'Mutu & Kualitas Hasil Fisik',       'atribut' => 'benefit', 'bobot' => 0.20],
    ['kode' => 'C2', 'nama' => 'Biaya terhadap RAB',                'atribut' => 'cost',    'bobot' => 0.20],
    ['kode' => 'C3', 'nama' => 'Dokumentasi Foto Progres Lapangan', 'atribut' => 'benefit', 'bobot' => 0.15],
    ['kode' => 'C4', 'nama' => 'Ketepatan & Kualitas BAST',         'atribut' => 'benefit', 'bobot' => 0.15],
    ['kode' => 'C5', 'nama' => 'Waktu Penyelesaian Proyek',         'atribut' => 'cost',    'bobot' => 0.10],
    ['kode' => 'C6', 'nama' => 'Tingkat Kepuasan Klien',            'atribut' => 'benefit', 'bobot' => 0.10],
    ['kode' => 'C7', 'nama' => 'Penerapan K3 & Keselamatan Kerja',  'atribut' => 'benefit', 'bobot' => 0.10],
  ];

  $batasBaik      = $batasBaik      ?? 0.80;
  $batasPerhatian = $batasPerhatian ?? 0.60;
  $fmt = static fn (float $v): string => number_format($v, 2, ',', '.');
  $pct = static fn (float $v): string => rtrim(rtrim(number_format($v * 100, 1, ',', ''), '0'), ',') . '%';

  $ctaUrl   = $isLoggedIn ? site_url('dashboard') : site_url('login');
  $ctaLabel = $isLoggedIn ? 'Buka dashboard' : 'Masuk ke sistem';

  /*
   * Ilustrasi hero: kerangka gedung isometrik yang "dibangun" lantai demi lantai.
   * Digambar sebagai SVG dari koordinat 3D (x, y, z) yang diproyeksikan isometrik.
   */
  $gW = 5; $gD = 3; $gN = 8; $gHf = 1.15;          // lebar, kedalaman, jumlah lantai, tinggi lantai
  $gTop = $gN * $gHf;
  $gPts = [];
  $iso = static function (float $x, float $y, float $z): array {
      $s = 24;
      return [($x - $y) * 0.866 * $s, ($x + $y) * 0.5 * $s - $z * $s];
  };
  $path = static function (array $titik, bool $tutup = false) use ($iso, &$gPts): string {
      $d = '';
      foreach ($titik as $i => $t) {
          [$X, $Y] = $iso($t[0], $t[1], $t[2]);
          $gPts[] = [$X, $Y];
          $d .= ($i ? 'L' : 'M') . round($X, 1) . ' ' . round($Y, 1) . ' ';
      }
      return trim($d) . ($tutup ? ' Z' : '');
  };
  $gEl = [];   // [kelas, d, delay]
  $tambah = static function (string $kelas, string $d, float $delay) use (&$gEl): void { $gEl[] = [$kelas, $d, $delay]; };

  // Grid lokasi & garis fondasi
  for ($gx = -2; $gx <= $gW + 2; $gx++) { $tambah('g-grid g-fade', $path([[$gx, -2, 0], [$gx, $gD + 2, 0]]), 0.05); }
  for ($gy = -2; $gy <= $gD + 2; $gy++) { $tambah('g-grid g-fade', $path([[-2, $gy, 0], [$gW + 2, $gy, 0]]), 0.05); }

  // Tower crane (di belakang gedung, digambar lebih dulu agar tertutup bangunan)
  $tB = 0.4 + $gN * 0.16 + 0.3;                  // mulai setelah atap
  $mx = -1.0; $my = -1.8; $mTop = $gTop + 2.6;
  $tambah('g-crane g-draw', $path([[$mx, $my, 0], [$mx, $my, $mTop]]), $tB);
  $tambah('g-crane g-draw', $path([[$mx + 0.5, $my, 0], [$mx + 0.5, $my, $mTop]]), $tB);
  $zig = [];
  for ($z = 0, $i = 0; $z <= $mTop; $z += 0.8, $i++) { $zig[] = [$mx + ($i % 2 ? 0.5 : 0), $my, $z]; }
  $tambah('g-crane-tipis g-draw', $path($zig), $tB + 0.2);
  $tambah('g-crane g-draw', $path([[$mx - 2.4, $my, $mTop], [$gW + 0.8, $my, $mTop]]), $tB + 0.45);
  $tambah('g-crane g-draw', $path([[$mx - 2.4, $my, $mTop], [$mx + 0.25, $my, $mTop + 1.2], [$gW + 0.8, $my, $mTop]]), $tB + 0.6);
  $tambah('g-crane-isi g-fade', $path([[$mx - 2.4, $my, $mTop], [$mx - 1.4, $my, $mTop], [$mx - 1.4, $my, $mTop - 0.6], [$mx - 2.4, $my, $mTop - 0.6]], true), $tB + 0.7);
  $kaitX = $gW - 0.6;
  $kait = $path([[$kaitX, $my, $mTop], [$kaitX, $my, $gTop + 0.9]]) . ' ' . $path([[$kaitX - 0.2, $my, $gTop + 0.9], [$kaitX + 0.2, $my, $gTop + 0.9], [$kaitX + 0.2, $my, $gTop + 0.6], [$kaitX - 0.2, $my, $gTop + 0.6]], true);

  // Fondasi
  $tambah('g-tepi g-draw', $path([[0, 0, 0], [$gW, 0, 0], [$gW, $gD, 0], [0, $gD, 0]], true), 0.3);

  // Lantai demi lantai
  $jendela = [];
  for ($k = 1; $k <= $gN; $k++) {
      $z0 = ($k - 1) * $gHf; $z1 = $k * $gHf; $t = 0.4 + ($k - 1) * 0.16;
      $tambah('g-sisi-kiri g-fade', $path([[0, $gD, $z0], [$gW, $gD, $z0], [$gW, $gD, $z1], [0, $gD, $z1]], true), $t);
      $tambah('g-sisi-kanan g-fade', $path([[$gW, $gD, $z0], [$gW, 0, $z0], [$gW, 0, $z1], [$gW, $gD, $z1]], true), $t);
      for ($i = 1; $i < $gW; $i++) { $tambah('g-mulion g-draw', $path([[$i, $gD, $z0], [$i, $gD, $z1]]), $t + 0.05); }
      for ($j = 1; $j < $gD; $j++) { $tambah('g-mulion g-draw', $path([[$gW, $j, $z0], [$gW, $j, $z1]]), $t + 0.05); }
      $tambah('g-tepi g-draw', $path([[0, $gD, $z0], [0, $gD, $z1]]), $t);
      $tambah('g-tepi g-draw', $path([[$gW, $gD, $z0], [$gW, $gD, $z1]]), $t);
      $tambah('g-tepi g-draw', $path([[$gW, 0, $z0], [$gW, 0, $z1]]), $t);
      $tambah('g-tepi g-draw', $path([[0, $gD, $z1], [$gW, $gD, $z1], [$gW, 0, $z1]]), $t + 0.1);
      // beberapa jendela menyala (pola tetap, bukan acak)
      for ($i = 0; $i < $gW; $i++) {
          if ((($i * 7) + ($k * 3)) % 5 === 0) {
              $jendela[] = $path([[$i + 0.22, $gD, $z0 + 0.25], [$i + 0.78, $gD, $z0 + 0.25], [$i + 0.78, $gD, $z1 - 0.25], [$i + 0.22, $gD, $z1 - 0.25]], true);
          }
      }
      for ($j = 0; $j < $gD; $j++) {
          if ((($j * 5) + ($k * 4)) % 6 === 1) {
              $jendela[] = $path([[$gW, $j + 0.22, $z0 + 0.25], [$gW, $j + 0.78, $z0 + 0.25], [$gW, $j + 0.78, $z1 - 0.25], [$gW, $j + 0.22, $z1 - 0.25]], true);
          }
      }
  }

  // Atap
  $tAtap = 0.4 + $gN * 0.16;
  $tambah('g-atap g-fade', $path([[0, 0, $gTop], [$gW, 0, $gTop], [$gW, $gD, $gTop], [0, $gD, $gTop]], true), $tAtap);
  $tambah('g-tepi g-draw', $path([[0, $gD, $gTop], [0, 0, $gTop], [$gW, 0, $gTop]]), $tAtap);
  $tambah('g-mulion g-draw', $path([[1, 0.6, $gTop], [2.4, 0.6, $gTop], [2.4, 1.6, $gTop], [1, 1.6, $gTop]], true), $tAtap + 0.15);

  // Jendela menyala
  $tJendela = $tB + 0.9;
  foreach ($jendela as $n => $d) { $tambah('g-jendela g-fade', $d, $tJendela + ($n % 6) * 0.12); }

  // Garis ukur tinggi
  $tUkur = $tJendela + 0.5;
  $ux = $gW + 1.3;
  $tambah('g-ukur g-draw', $path([[$ux, 0, 0], [$ux, 0, $gTop]]), $tUkur);
  $tambah('g-ukur g-draw', $path([[$ux - 0.3, 0, 0], [$ux + 0.3, 0, 0]]), $tUkur);
  $tambah('g-ukur g-draw', $path([[$ux - 0.3, 0, $gTop], [$ux + 0.3, 0, $gTop]]), $tUkur);
  [$lblX, $lblY] = $iso($ux + 0.5, 0, $gTop / 2);

  $gMinX = min(array_column($gPts, 0)) - 16; $gMaxX = max(array_column($gPts, 0)) + 70;
  $gMinY = min(array_column($gPts, 1)) - 16; $gMaxY = max(array_column($gPts, 1)) + 16;
  $gViewBox = round($gMinX) . ' ' . round($gMinY) . ' ' . round($gMaxX - $gMinX) . ' ' . round($gMaxY - $gMinY);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPEKO – Penilaian Kinerja Proyek | PT Rancang Bangun Sedaya</title>
  <meta name="description" content="SIPEKO adalah sistem penilaian kinerja proyek konstruksi PT Rancang Bangun Sedaya. Mutu, biaya, waktu, dan keselamatan kerja setiap proyek diukur dengan standar yang sama.">
  <meta name="theme-color" content="#0f1b2d">
  <script>document.documentElement.classList.add('js');</script>

  <link rel="icon" type="image/png" href="<?= base_url('images/logo-rbs-thumb.png') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <style>
    /* ================= Token ================= */
    :root {
      --ink: #0f1b2d;          /* navy utama */
      --ink-2: #172840;
      --ink-3: #22385a;
      --gold: #c9962a;         /* emas logo */
      --gold-light: #e9bb5c;   /* emas di atas latar gelap */
      --gold-text: #8a6410;    /* emas untuk teks di atas terang (kontras AA) */
      --paper: #f5f4ef;        /* latar hangat ala kertas gambar */
      --line: #dddbd3;
      --line-dark: rgba(255, 255, 255, 0.1);
      --text: #18212f;
      --muted: #59626f;
      --good: #1f7a4d;
      --warn: #b7791f;
      --risk: #b3261e;
      --mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
      --ease: cubic-bezier(0.22, 1, 0.36, 1);
      --nav-h: 72px;
    }

    html { scroll-behavior: smooth; }
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      color: var(--text);
      background: #ffffff;
      font-size: 1rem;
      line-height: 1.65;
      -webkit-font-smoothing: antialiased;
    }
    a { color: inherit; }
    :focus-visible { outline: 3px solid var(--gold); outline-offset: 3px; border-radius: 4px; }
    ::selection { background: var(--gold-light); color: var(--ink); }
    section[id] { scroll-margin-top: var(--nav-h); }
    img { max-width: 100%; }

    .label-mono {
      font-family: var(--mono);
      font-size: 0.76rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--gold-text);
      display: inline-flex;
      align-items: center;
      gap: 0.6rem;
    }
    .label-mono::before { content: ""; width: 22px; height: 2px; background: currentColor; }
    .on-dark .label-mono { color: var(--gold-light); }

    .bagian { padding: clamp(4rem, 8vw, 6.5rem) 0; }
    .bagian-paper { background: var(--paper); }
    .judul {
      font-size: clamp(1.75rem, 3.4vw, 2.6rem);
      font-weight: 800;
      line-height: 1.15;
      letter-spacing: -0.03em;
      color: var(--ink);
      margin: 0.9rem 0 1rem;
      text-wrap: balance;
    }
    .pengantar { color: var(--muted); font-size: 1.06rem; max-width: 58ch; margin: 0; }

    /* ================= Tombol ================= */
    .btn-s {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.55rem;
      font-weight: 700;
      font-size: 0.95rem;
      padding: 0.85rem 1.4rem;
      border-radius: 6px;
      text-decoration: none;
      border: 1.5px solid transparent;
      transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s var(--ease);
      white-space: nowrap;
    }
    .btn-s i { transition: transform 0.25s var(--ease); }
    .btn-s:hover i.bi-arrow-right { transform: translateX(4px); }
    .btn-s:active { transform: translateY(1px); }
    .btn-gold { background: var(--gold-light); color: var(--ink); border-color: var(--gold-light); }
    .btn-gold:hover { background: #ddaa45; border-color: #ddaa45; color: var(--ink); }
    .btn-ink { background: var(--ink); color: #fff; border-color: var(--ink); }
    .btn-ink:hover { background: var(--ink-3); border-color: var(--ink-3); color: #fff; }
    .btn-line { background: transparent; color: var(--ink); border-color: #c9c7be; }
    .btn-line:hover { border-color: var(--ink); color: var(--ink); }
    .on-dark .btn-line { color: #fff; border-color: rgba(255, 255, 255, 0.3); }
    .on-dark .btn-line:hover { border-color: #fff; color: #fff; }

    /* ================= Navbar ================= */
    .nav-s {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1030;
      padding: 0.9rem 0;
      background: transparent;
      border-bottom: 1px solid transparent;
      transition: background-color 0.35s ease, padding 0.35s var(--ease), border-color 0.35s ease, box-shadow 0.35s ease;
    }
    .nav-s.is-scrolled {
      padding: 0.45rem 0;
      background: rgba(12, 22, 37, 0.92);
      border-color: rgba(255, 255, 255, 0.07);
      box-shadow: 0 12px 30px -20px rgba(0, 0, 0, 0.8);
    }
    @supports (backdrop-filter: blur(10px)) {
      .nav-s.is-scrolled { background: rgba(12, 22, 37, 0.78); backdrop-filter: saturate(1.3) blur(14px); -webkit-backdrop-filter: saturate(1.3) blur(14px); }
    }
    /* garis progres baca */
    .nav-progress {
      position: absolute;
      left: 0;
      right: 0;
      bottom: -1px;
      height: 2px;
      background: linear-gradient(90deg, var(--gold), var(--gold-light));
      transform-origin: left;
      transform: scaleX(var(--p, 0));
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .nav-s.is-scrolled .nav-progress { opacity: 1; }

    .merek { display: flex; align-items: center; gap: 0.85rem; text-decoration: none; }
    .merek img { height: 40px; width: 40px; object-fit: contain; transition: height 0.35s var(--ease), width 0.35s var(--ease); }
    .nav-s.is-scrolled .merek img { height: 34px; width: 34px; }
    .merek-pemisah { width: 1px; height: 30px; background: rgba(255, 255, 255, 0.16); }
    .merek-nama { display: block; color: #ffffff; font-weight: 800; font-size: 1.12rem; line-height: 1.05; letter-spacing: 0.01em; }
    .merek-org { display: block; font-family: var(--mono); color: var(--gold-light); font-size: 0.64rem; font-weight: 600; letter-spacing: 0.1em; text-transform: uppercase; line-height: 1.5; margin-top: 0.15rem; }

    /* menu dengan indikator geser */
    .menu-pil {
      position: relative;
      display: flex;
      align-items: center;
      gap: 0.15rem;
      padding: 0.3rem;
      border: 1px solid rgba(255, 255, 255, 0.09);
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.03);
    }
    .menu-pil .nav-link {
      position: relative;
      z-index: 1;
      color: #aeb9c9;
      font-weight: 600;
      font-size: 0.9rem;
      padding: 0.5rem 1.05rem !important;
      border-radius: 999px;
      transition: color 0.25s ease;
    }
    .menu-pil .nav-link:hover, .menu-pil .nav-link.active, .menu-pil .nav-link.is-target { color: #ffffff; }
    .menu-indikator {
      position: absolute;
      top: 0.3rem;
      bottom: 0.3rem;
      left: 0;
      width: 0;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.08);
      box-shadow: inset 0 -2px 0 var(--gold-light);
      opacity: 0;
      transition: transform 0.45s var(--ease), width 0.45s var(--ease), opacity 0.25s ease;
      pointer-events: none;
    }
    .menu-indikator.is-on { opacity: 1; }

    .nav-cta {
      padding: 0.62rem 1.15rem;
      font-size: 0.88rem;
      border-radius: 999px;
    }
    .nav-toggle {
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 999px;
      padding: 0.45rem 0.7rem;
      background: transparent;
      color: #ffffff;
      font-size: 1.15rem;
      line-height: 1;
    }
    .nav-toggle:focus { box-shadow: none; }

    @media (max-width: 991.98px) {
      .nav-s.is-open { background: rgba(12, 22, 37, 0.98); }
      .nav-s .navbar-collapse { margin-top: 0.8rem; }
      .menu-pil { flex-direction: column; align-items: stretch; border-radius: 12px; padding: 0.4rem; gap: 0; }
      .menu-pil .nav-link { border-radius: 8px; padding: 0.8rem 0.9rem !important; }
      .menu-pil .nav-link.active { background: rgba(255, 255, 255, 0.07); box-shadow: inset 3px 0 0 var(--gold-light); }
      .menu-indikator { display: none; }
    }
    @media (max-width: 575.98px) {
      .merek-pemisah, .merek-org { display: none; }
      .merek img { height: 34px; width: 34px; }
      .nav-cta span { display: none; }
      .nav-cta { padding: 0.6rem 0.8rem; }
    }

    /* ================= Hero ================= */
    .hero {
      position: relative;
      overflow: hidden;
      background: var(--ink);
      color: #dfe5ee;
      padding: calc(var(--nav-h) + clamp(3rem, 8vw, 6rem)) 0 clamp(4.5rem, 10vw, 7.5rem);
      isolation: isolate;
      --mx: 72%;
      --my: 42%;
    }
    /* grid ala blueprint */
    .hero::before {
      content: "";
      position: absolute;
      inset: 0;
      z-index: -1;
      background-image:
        linear-gradient(rgba(255, 255, 255, 0.045) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.045) 1px, transparent 1px),
        linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
      background-size: 96px 96px, 96px 96px, 24px 24px, 24px 24px;
      mask-image: linear-gradient(115deg, #000 30%, transparent 85%);
      -webkit-mask-image: linear-gradient(115deg, #000 30%, transparent 85%);
    }
    .hero::after {
      content: "";
      position: absolute;
      right: -12%;
      top: -30%;
      width: 60%;
      aspect-ratio: 1;
      z-index: -1;
      border: 1px solid rgba(233, 187, 92, 0.12);
      border-radius: 50%;
      outline: 1px dashed rgba(233, 187, 92, 0.07);
      outline-offset: 90px;
    }
    .hero h1 {
      color: #ffffff;
      font-size: clamp(2.3rem, 5.4vw, 4rem);
      font-weight: 800;
      line-height: 1.06;
      letter-spacing: -0.035em;
      margin: 1.15rem 0 1.25rem;
      text-wrap: balance;
    }
    .hero h1 em { font-style: normal; color: var(--gold-light); }
    .hero-lead { font-size: clamp(1.02rem, 1.4vw, 1.14rem); color: #b9c3d2; max-width: 50ch; margin-bottom: 2rem; }
    .hero-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem 1.6rem;
      margin-top: 2.4rem;
      padding-top: 1.4rem;
      border-top: 1px solid var(--line-dark);
      font-size: 0.88rem;
      color: #9eabbe;
    }
    .hero-meta span { display: inline-flex; align-items: center; gap: 0.5rem; }
    .hero-meta i { color: var(--gold-light); }

    /* Efek pointer: sorotan grid + garis bidik ala gambar kerja */
    .hero-sorot {
      position: absolute;
      inset: 0;
      z-index: -1;
      pointer-events: none;
      background-image:
        linear-gradient(rgba(233, 187, 92, 0.22) 1px, transparent 1px),
        linear-gradient(90deg, rgba(233, 187, 92, 0.22) 1px, transparent 1px),
        linear-gradient(rgba(233, 187, 92, 0.09) 1px, transparent 1px),
        linear-gradient(90deg, rgba(233, 187, 92, 0.09) 1px, transparent 1px);
      background-size: 96px 96px, 96px 96px, 24px 24px, 24px 24px;
      -webkit-mask-image: radial-gradient(260px circle at var(--mx) var(--my), #000 0%, rgba(0, 0, 0, 0.35) 45%, transparent 75%);
      mask-image: radial-gradient(260px circle at var(--mx) var(--my), #000 0%, rgba(0, 0, 0, 0.35) 45%, transparent 75%);
    }
    .hero-pendar {
      position: absolute;
      inset: 0;
      z-index: -1;
      pointer-events: none;
      background: radial-gradient(420px circle at var(--mx, 70%) var(--my, 40%), rgba(233, 187, 92, 0.08), transparent 70%);
    }
    .bidik { position: absolute; inset: 0; z-index: -1; pointer-events: none; opacity: 0; transition: opacity 0.4s ease; }
    .hero.is-pointer .bidik { opacity: 1; }
    .bidik-h, .bidik-v { position: absolute; background: rgba(233, 187, 92, 0.35); will-change: transform; }
    .bidik-h { left: 0; right: 0; top: 0; height: 1px; }
    .bidik-v { top: 0; bottom: 0; left: 0; width: 1px; }
    .bidik-titik {
      position: absolute;
      top: 0;
      left: 0;
      width: 11px;
      height: 11px;
      margin: -5px 0 0 -5px;
      border: 1.5px solid var(--gold-light);
      transform: rotate(45deg);
      will-change: transform;
    }
    .bidik-label {
      position: absolute;
      top: 0;
      left: 0;
      font-family: var(--mono);
      font-size: 0.68rem;
      font-weight: 600;
      letter-spacing: 0.06em;
      color: var(--gold-light);
      background: rgba(15, 27, 45, 0.85);
      border: 1px solid rgba(233, 187, 92, 0.3);
      padding: 0.15rem 0.45rem;
      border-radius: 3px;
      white-space: nowrap;
      will-change: transform;
    }
    .hero-teks .hero-lead { max-width: 54ch; }

    /* Kerangka gedung isometrik */
    .gedung-wrap { perspective: 1100px; }
    .gedung {
      display: block;
      width: 100%;
      height: auto;
      max-height: 680px;
      overflow: visible;
      transform-style: preserve-3d;
      will-change: transform;
    }
    .gedung path { fill: none; stroke-linecap: round; stroke-linejoin: round; }
    .g-grid { stroke: rgba(255, 255, 255, 0.07); stroke-width: 1; }
    .g-tepi { stroke: var(--gold-light); stroke-width: 1.4; }
    .g-mulion { stroke: rgba(233, 187, 92, 0.32); stroke-width: 1; }
    .gedung .g-sisi-kiri { fill: #16283f; }
    .gedung .g-sisi-kanan { fill: #0f1e33; }
    .gedung .g-atap { fill: #1c3150; }
    .g-crane { stroke: rgba(196, 207, 222, 0.6); stroke-width: 1.2; }
    .g-crane-tipis { stroke: rgba(196, 207, 222, 0.4); stroke-width: 0.9; }
    .gedung .g-crane-isi { fill: rgba(196, 207, 222, 0.25); }
    .gedung .g-jendela { fill: rgba(233, 187, 92, 0.5); }
    .g-ukur { stroke: rgba(233, 187, 92, 0.6); stroke-width: 1; }
    .g-label { font-family: var(--mono); font-size: 11px; font-weight: 600; letter-spacing: 0.08em; fill: var(--gold-light); }
    .g-kait { animation-name: muncul, ayun !important; animation-duration: 0.8s, 4s !important; animation-iteration-count: 1, infinite !important; animation-timing-function: ease, ease-in-out !important; }

    .js .g-draw { stroke-dasharray: 1; stroke-dashoffset: 1; animation: gambar 0.9s var(--ease) forwards; animation-delay: var(--d, 0s); }
    .js .g-fade { opacity: 0; animation: muncul 0.8s ease forwards; animation-delay: var(--d, 0s); }
    .js .g-kait { animation-delay: var(--d, 0s), calc(var(--d, 0s) + 0.8s); }
    @keyframes gambar { to { stroke-dashoffset: 0; } }
    @keyframes muncul { to { opacity: 1; } }
    @keyframes ayun { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(4px); } }

    /* ================= Angka kunci ================= */
    .fakta { border-bottom: 1px solid var(--line); }
    .fakta-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .fakta-item { padding: 2.1rem 1.5rem 2.1rem 0; }
    .fakta-item + .fakta-item { padding-left: 1.5rem; border-left: 1px solid var(--line); }
    .fakta-angka { font-family: var(--mono); font-weight: 600; font-size: clamp(1.9rem, 3.4vw, 2.5rem); color: var(--ink); line-height: 1; letter-spacing: -0.02em; }
    .fakta-angka small { font-size: 0.55em; color: var(--gold-text); margin-left: 0.1em; }
    .fakta-teks { color: var(--muted); font-size: 0.92rem; margin-top: 0.55rem; line-height: 1.45; }
    @media (max-width: 767.98px) {
      .fakta-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .fakta-item, .fakta-item + .fakta-item { padding: 1.5rem 1rem; border-left: 0; }
      .fakta-item:nth-child(even) { border-left: 1px solid var(--line); }
      .fakta-item:nth-child(n + 3) { border-top: 1px solid var(--line); }
    }

    /* ================= Manfaat ================= */
    .foto-bingkai { position: relative; border-radius: 10px; overflow: hidden; background: var(--ink); }
    .foto-bingkai { margin-top: 2.75rem; }
    .foto-bingkai img { display: block; width: 100%; height: auto; aspect-ratio: 1024 / 455; transform: scale(1.05); transition: transform 1.6s var(--ease); }
    .foto-bingkai.is-visible img { transform: scale(1); }
    .foto-caption {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 2.5rem 1.25rem 1.1rem;
      background: linear-gradient(transparent, rgba(15, 27, 45, 0.88));
      color: #e8edf4;
      font-size: 0.88rem;
      font-weight: 600;
    }
    .foto-sudut { position: absolute; width: 26px; height: 26px; border-color: var(--gold-light); border-style: solid; }
    .foto-sudut.tl { top: 14px; left: 14px; border-width: 2px 0 0 2px; }
    .foto-sudut.br { right: 14px; bottom: 14px; border-width: 0 2px 2px 0; }
    .manfaat-list { list-style: none; padding: 0; margin: 2.75rem 0 0; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 2rem; }
    .manfaat { padding-top: 1.25rem; border-top: 2px solid var(--ink); }
    .manfaat-no { display: block; font-family: var(--mono); font-weight: 600; font-size: 0.85rem; color: var(--gold-text); margin-bottom: 0.7rem; }
    @media (max-width: 991.98px) { .manfaat-list { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2rem 1.5rem; } }
    @media (max-width: 575.98px) {
      .manfaat-list { grid-template-columns: 1fr; gap: 1.5rem; }
      .foto-caption { position: static; background: var(--ink); padding: 0.75rem 1rem; font-size: 0.8rem; }
      .foto-sudut { display: none; }
    }
    .manfaat h3 { font-size: 1.08rem; font-weight: 800; color: var(--ink); margin: 0 0 0.3rem; letter-spacing: -0.01em; }
    .manfaat p { color: var(--muted); margin: 0; font-size: 0.97rem; }

    /* ================= Kriteria: meteran bobot ================= */
    .meteran { margin-top: 2.75rem; }
    .meteran-bar {
      display: flex;
      gap: 3px;
      height: 84px;
      border-radius: 8px;
      overflow: hidden;
    }
    .ruas {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 0.65rem 0.7rem;
      min-width: 0;
      color: #ffffff;
      background: var(--ink);
      text-decoration: none;
      transition: filter 0.2s ease, transform 0.3s var(--ease);
    }
    .ruas:hover, .ruas.is-hover { filter: brightness(1.25); color: #fff; }
    .ruas-cost {
      color: var(--ink);
      background: repeating-linear-gradient(135deg, rgba(15, 27, 45, 0.15) 0 2px, transparent 2px 9px), var(--gold-light);
    }
    .ruas-cost:hover, .ruas-cost.is-hover { color: var(--ink); filter: brightness(1.06); }
    .ruas-kode { font-family: var(--mono); font-weight: 600; font-size: 0.9rem; line-height: 1; }
    .ruas-bobot { font-weight: 700; font-size: 0.82rem; line-height: 1; opacity: 0.9; }
    .skala-meteran {
      position: relative;
      height: 26px;
      margin-top: 6px;
      background-image:
        repeating-linear-gradient(90deg, var(--muted) 0 1px, transparent 1px 100%),
        repeating-linear-gradient(90deg, #c9c7be 0 1px, transparent 1px 100%);
      background-size: 25% 10px, 5% 6px;
      background-repeat: repeat-x;
      border-left: 1px solid var(--muted);
    }
    .skala-meteran span { position: absolute; top: 10px; font-family: var(--mono); font-size: 0.72rem; color: var(--muted); transform: translateX(-50%); }
    .skala-meteran span:first-child { transform: none; }
    .skala-meteran span:last-child { transform: translateX(-100%); }
    .legenda { display: flex; flex-wrap: wrap; gap: 0.5rem 1.75rem; margin-top: 1rem; font-size: 0.9rem; color: var(--muted); }
    .legenda-item { display: inline-flex; align-items: center; gap: 0.5rem; }
    .swatch { width: 14px; height: 14px; border-radius: 3px; flex-shrink: 0; }
    .swatch-b { background: var(--ink); }
    .swatch-c { background: repeating-linear-gradient(135deg, rgba(15, 27, 45, 0.25) 0 2px, transparent 2px 5px), var(--gold-light); }
    @media (max-width: 575.98px) {
      .meteran-bar { height: 68px; gap: 2px; }
      .ruas { padding: 0.45rem 0.3rem; }
      .ruas-kode { font-size: 0.74rem; }
      .ruas-bobot { font-size: 0.66rem; }
    }

    .kriteria-list { list-style: none; padding: 0; margin: 2.5rem 0 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 2.5rem; }
    .kriteria-item {
      display: grid;
      grid-template-columns: 2.8rem minmax(0, 1fr) auto;
      gap: 0.15rem 0.9rem;
      padding: 1.15rem 0.6rem;
      margin: 0 -0.6rem;
      border-top: 1px solid var(--line);
      border-radius: 4px;
      transition: background-color 0.2s ease;
    }
    .kriteria-item.is-hover, .kriteria-item:target { background: #ffffff; }
    .ki-kode { font-family: var(--mono); font-weight: 600; color: var(--ink); grid-row: span 2; padding-top: 0.1rem; }
    .ki-nama { font-weight: 700; color: var(--ink); line-height: 1.35; }
    .ki-bobot { font-family: var(--mono); font-weight: 600; color: var(--ink); text-align: right; }
    .ki-ukur { grid-column: 2 / 4; color: var(--muted); font-size: 0.9rem; display: flex; align-items: baseline; gap: 0.55rem; }
    .ki-ukur .swatch { width: 10px; height: 10px; position: relative; top: 1px; }
    @media (max-width: 767.98px) {
      .kriteria-list { grid-template-columns: 1fr; }
    }

    /* ================= Skor & kategori ================= */
    .skala { margin-top: 3rem; position: relative; padding-top: 2.6rem; }
    .skala-bar { display: flex; height: 12px; border-radius: 6px; overflow: hidden; }
    .zona-risiko { background: var(--risk); }
    .zona-perhatian { background: var(--warn); }
    .zona-baik { background: var(--good); }
    .skala-angka { position: relative; height: 1.6rem; margin-top: 0.5rem; font-family: var(--mono); font-size: 0.76rem; color: var(--muted); }
    .skala-angka span { position: absolute; top: 0; transform: translateX(-50%); }
    .skala-angka span:first-child { transform: none; }
    .skala-angka span:last-child { transform: translateX(-100%); }
    .penanda {
      position: absolute;
      top: 0;
      left: 0;
      transform: translateX(-50%);
      display: flex;
      flex-direction: column;
      align-items: center;
      transition: left 1.6s var(--ease);
    }
    .penanda-nilai { font-family: var(--mono); font-weight: 600; font-size: 0.78rem; background: var(--ink); color: #fff; padding: 0.15rem 0.45rem; border-radius: 4px; }
    .penanda-garis { width: 2px; height: 22px; background: var(--ink); }
    .kategori-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.5rem; margin-top: 2rem; }
    .kategori { background: #ffffff; border: 1px solid var(--line); border-top: 3px solid var(--c); border-radius: 8px; padding: 1.4rem 1.35rem 1.5rem; }
    .kategori-rentang { font-family: var(--mono); font-size: 0.8rem; font-weight: 600; color: var(--c); }
    .kategori h3 { font-size: 1.12rem; font-weight: 800; color: var(--ink); margin: 0.35rem 0 0.5rem; }
    .kategori p { color: var(--muted); font-size: 0.94rem; margin: 0 0 1rem; }
    .kategori-aksi { font-size: 0.88rem; font-weight: 700; color: var(--ink); display: flex; gap: 0.5rem; padding-top: 0.9rem; border-top: 1px dashed var(--line); margin: 0; }
    .kategori-aksi i { color: var(--c); }
    .kat-baik { --c: var(--good); }
    .kat-perhatian { --c: var(--warn); }
    .kat-risiko { --c: var(--risk); }
    .catatan {
      margin-top: 2rem;
      display: flex;
      gap: 0.9rem;
      padding: 1.1rem 1.25rem;
      border-left: 3px solid var(--gold);
      background: #ffffff;
      color: var(--text);
      font-size: 0.95rem;
      max-width: 78ch;
      border-radius: 0 6px 6px 0;
    }
    .catatan i { color: var(--gold-text); font-size: 1.1rem; }
    @media (max-width: 767.98px) {
      .kategori-grid { grid-template-columns: 1fr; gap: 1rem; }
    }

    /* ================= Alur kerja ================= */
    .alur { list-style: none; padding: 0; margin: 3rem 0 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 2.5rem; position: relative; }
    .alur::before {
      content: "";
      position: absolute;
      top: 1.35rem;
      left: 1.35rem;
      right: 1.35rem;
      height: 2px;
      background: var(--line);
    }
    .alur::after {
      content: "";
      position: absolute;
      top: 1.35rem;
      left: 1.35rem;
      right: 1.35rem;
      height: 2px;
      background: var(--gold);
      transform: scaleX(var(--progress, 1));
      transform-origin: left;
      transition: transform 1.6s var(--ease) 0.2s;
    }
    .langkah { position: relative; z-index: 1; }
    .langkah-no {
      width: 2.7rem;
      height: 2.7rem;
      border-radius: 50%;
      background: var(--ink);
      color: var(--gold-light);
      font-family: var(--mono);
      font-weight: 600;
      display: grid;
      place-items: center;
      margin-bottom: 1.35rem;
      box-shadow: 0 0 0 6px var(--paper);
    }
    .langkah h3 { font-size: 1.12rem; font-weight: 800; color: var(--ink); margin-bottom: 0.4rem; }
    .langkah p { color: var(--muted); margin: 0; font-size: 0.97rem; }
    @media (max-width: 767.98px) {
      .alur { grid-template-columns: 1fr; gap: 2rem; }
      .alur::before, .alur::after { top: 1.35rem; bottom: 1.35rem; left: 1.3rem; right: auto; width: 2px; height: auto; transform: scaleY(var(--progress, 1)); transform-origin: top; }
      .langkah { display: grid; grid-template-columns: 2.7rem minmax(0, 1fr); gap: 0 1.2rem; }
      .langkah-no { margin-bottom: 0; }
    }

    /* ================= Ajakan ================= */
    .ajakan { position: relative; overflow: hidden; background: var(--ink); color: #c4cdda; isolation: isolate; }
    .ajakan::before {
      content: "";
      position: absolute;
      inset: 0;
      z-index: -1;
      background-image:
        linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
      background-size: 48px 48px;
      mask-image: radial-gradient(ellipse at 80% 50%, #000 10%, transparent 70%);
      -webkit-mask-image: radial-gradient(ellipse at 80% 50%, #000 10%, transparent 70%);
    }
    .ajakan .judul { color: #ffffff; }
    .ajakan p { max-width: 52ch; }

    /* ================= Footer ================= */
    .footer-s { background: #0a1422; color: #9ba8ba; font-size: 0.92rem; }
    .footer-utama { padding: 3.5rem 0 2.5rem; }
    .footer-s h2 { font-family: var(--mono); color: #ffffff; font-size: 0.74rem; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 1rem; }
    .footer-s a { color: #d3dae5; text-decoration: none; transition: color 0.2s ease; }
    .footer-s a:hover { color: var(--gold-light); }
    .footer-list { list-style: none; padding: 0; margin: 0; }
    .footer-list li { margin-bottom: 0.6rem; }
    .footer-kontak li { display: flex; gap: 0.65rem; line-height: 1.55; }
    .footer-kontak i { color: var(--gold-light); margin-top: 0.1rem; }
    .footer-merek img { height: 50px; width: 50px; object-fit: contain; }
    .footer-merek-nama { color: #ffffff; font-weight: 800; font-size: 1.15rem; line-height: 1.15; }
    .footer-merek-org { color: var(--gold-light); font-size: 0.8rem; font-weight: 600; }
    .footer-bawah { border-top: 1px solid rgba(255, 255, 255, 0.08); padding: 1.15rem 0; font-size: 0.84rem; }

    /* ================= Animasi muncul saat scroll ================= */
    .js [data-reveal] {
      opacity: 0;
      transform: translateY(22px);
      transition: opacity 0.8s var(--ease), transform 0.8s var(--ease);
      transition-delay: var(--d, 0s);
    }
    .js [data-reveal="fade"] { transform: none; }
    .js [data-reveal="left"] { transform: translateX(-24px); }
    .js [data-reveal].is-visible { opacity: 1; transform: none; }

    .js .meteran-bar { clip-path: inset(0 100% 0 0 round 8px); transition: clip-path 1.5s var(--ease) 0.15s; }
    .js .meteran.is-visible .meteran-bar { clip-path: inset(0 0 0 0 round 8px); }


    .js .alur { --progress: 0; }
    .js .alur.is-visible { --progress: 1; }

    /* Hero: muncul berurutan saat halaman dibuka */
    .js .hero [data-hero] { opacity: 0; transform: translateY(18px); animation: naik 0.9s var(--ease) forwards; animation-delay: var(--d, 0s); }
    @keyframes naik { to { opacity: 1; transform: none; } }

    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; animation-delay: 0s !important; transition-duration: 0.01ms !important; transition-delay: 0s !important; }
      .js [data-reveal], .js .hero [data-hero] { opacity: 1; transform: none; }
    }
  </style>
</head>
<body data-bs-spy="scroll" data-bs-target="#menuUtama" data-bs-root-margin="0px 0px -55%">

  <!-- ================= Navbar ================= -->
  <nav class="navbar navbar-expand-lg nav-s" id="navUtama" aria-label="Menu utama">
    <div class="container">
      <a href="<?= site_url('/') ?>" class="merek me-lg-4">
        <img src="<?= base_url('images/logo-rbs-thumb.png') ?>" alt="Logo PT Rancang Bangun Sedaya" width="40" height="40">
        <span class="merek-pemisah" aria-hidden="true"></span>
        <span>
          <span class="merek-nama">SIPEKO</span>
          <span class="merek-org">Rancang Bangun Sedaya</span>
        </span>
      </a>

      <div class="order-1 order-lg-2 ms-auto me-2 me-lg-0 ms-lg-3">
        <a href="<?= $ctaUrl ?>" class="btn-s btn-gold nav-cta" aria-label="<?= $isLoggedIn ? 'Buka dashboard' : 'Masuk ke sistem' ?>">
          <span><?= $isLoggedIn ? 'Dashboard' : 'Masuk' ?></span>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>

      <button class="navbar-toggler nav-toggle order-2" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu navigasi">
        <i class="bi bi-list" aria-hidden="true"></i>
      </button>

      <div class="collapse navbar-collapse order-3 order-lg-1 justify-content-lg-center" id="menuUtama">
        <ul class="navbar-nav menu-pil" id="menuPil">
          <li class="menu-indikator" id="menuIndikator" aria-hidden="true" role="presentation"></li>
          <li class="nav-item"><a class="nav-link" href="#manfaat">Manfaat</a></li>
          <li class="nav-item"><a class="nav-link" href="#kriteria">Kriteria</a></li>
          <li class="nav-item"><a class="nav-link" href="#skor">Membaca skor</a></li>
          <li class="nav-item"><a class="nav-link" href="#alur">Alur kerja</a></li>
        </ul>
      </div>
    </div>
    <span class="nav-progress" id="navProgress" aria-hidden="true"></span>
  </nav>

  <main>
    <!-- ================= Hero ================= -->
    <section class="hero on-dark" id="beranda">
      <div class="hero-pendar" aria-hidden="true"></div>
      <div class="hero-sorot" aria-hidden="true"></div>
      <div class="bidik" aria-hidden="true">
        <span class="bidik-h"></span><span class="bidik-v"></span><span class="bidik-titik"></span><span class="bidik-label">X 000 · Y 000</span>
      </div>
      <div class="container">
        <div class="row align-items-center g-4">
        <div class="col-lg-7 hero-teks">
            <span class="label-mono" data-hero style="--d: 0.05s;">Penilaian kinerja proyek</span>
            <h1 data-hero style="--d: 0.15s;">Satu standar untuk menilai <em>setiap proyek.</em></h1>
            <p class="hero-lead" data-hero style="--d: 0.28s;">
              SIPEKO membantu manajemen PT Rancang Bangun Sedaya mengukur mutu, biaya, waktu, dan keselamatan kerja
              setiap proyek, lalu menyusunnya dalam satu peringkat yang mudah dibaca.
            </p>
            <div class="d-flex flex-wrap gap-2" data-hero style="--d: 0.4s;">
              <a href="<?= $ctaUrl ?>" class="btn-s btn-gold"><?= $ctaLabel ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
              <a href="#kriteria" class="btn-s btn-line">Lihat kriteria penilaian</a>
            </div>
            <div class="hero-meta" data-hero style="--d: 0.52s;">
              <span><i class="bi bi-check2" aria-hidden="true"></i>Peringkat diperbarui otomatis</span>
              <span><i class="bi bi-check2" aria-hidden="true"></i>Perhitungan dapat ditelusuri</span>
              <span><i class="bi bi-check2" aria-hidden="true"></i>Laporan PDF siap rapat</span>
            </div>
        </div>

        <div class="col-lg-5 d-none d-lg-block">
          <div class="gedung-wrap" aria-hidden="true">
            <svg class="gedung" id="gedung" viewBox="<?= $gViewBox ?>" xmlns="http://www.w3.org/2000/svg" focusable="false">
              <?php foreach ($gEl as [$kelas, $d, $delay]): ?>
                <path class="<?= $kelas ?>" d="<?= $d ?>" pathLength="1" style="--d: <?= round($delay, 2) ?>s;"></path>
              <?php endforeach; ?>
              <g class="g-kait g-fade" style="--d: <?= round($tB + 0.75, 2) ?>s;">
                <path class="g-crane-tipis" d="<?= $kait ?>"></path>
              </g>
              <text class="g-label g-fade" x="<?= round($lblX, 1) ?>" y="<?= round($lblY, 1) ?>" style="--d: <?= round($tUkur + 0.3, 2) ?>s;"><?= $gN ?> LANTAI</text>
            </svg>
          </div>
        </div>
        </div>
      </div>
    </section>

    <!-- ================= Angka kunci ================= -->
    <section class="fakta" aria-label="Ringkasan sistem">
      <div class="container">
        <div class="fakta-grid">
          <div class="fakta-item" data-reveal style="--d: 0s;">
            <div class="fakta-angka"><span data-count="<?= count($kriteria) ?>"><?= count($kriteria) ?></span></div>
            <div class="fakta-teks">Kriteria penilaian, dari mutu fisik hingga K3</div>
          </div>
          <div class="fakta-item" data-reveal style="--d: 0.08s;">
            <div class="fakta-angka"><span data-count="100">100</span><small>%</small></div>
            <div class="fakta-teks">Bobot terbuka dan dapat diatur manajemen</div>
          </div>
          <div class="fakta-item" data-reveal style="--d: 0.16s;">
            <div class="fakta-angka"><span data-count="3">3</span></div>
            <div class="fakta-teks">Kategori kinerja untuk tindak lanjut</div>
          </div>
          <div class="fakta-item" data-reveal style="--d: 0.24s;">
            <div class="fakta-angka">0–1</div>
            <div class="fakta-teks">Skala skor akhir yang seragam</div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= Manfaat ================= -->
    <section class="bagian" id="manfaat">
      <div class="container">
        <div class="row g-4 align-items-end">
          <div class="col-lg-7">
            <span class="label-mono" data-reveal>Manfaat</span>
            <h2 class="judul" data-reveal style="--d: 0.05s;">Keputusan proyek berdasarkan data, bukan perkiraan.</h2>
          </div>
          <div class="col-lg-5">
            <p class="pengantar" data-reveal style="--d: 0.1s;">
              Penilaian yang selama ini tersebar di laporan lapangan kini terkumpul di satu tempat, dengan ukuran yang sama untuk semua proyek.
            </p>
          </div>
        </div>

        <figure class="foto-bingkai mb-0" data-reveal="fade">
          <img src="<?= base_url('images/banner-tim-rbk.jpg') ?>" alt="Tim lapangan dan kantor PT Rancang Bangun Sedaya" width="1024" height="455" loading="lazy">
          <span class="foto-sudut tl" aria-hidden="true"></span>
          <span class="foto-sudut br" aria-hidden="true"></span>
          <figcaption class="foto-caption">Tim lapangan dan kantor PT Rancang Bangun Sedaya</figcaption>
        </figure>

        <ol class="manfaat-list">
          <li class="manfaat" data-reveal style="--d: 0s;">
            <span class="manfaat-no">01</span>
            <h3>Peringkat langsung terbarui</h3>
            <p>Begitu nilai lapangan disimpan, posisi setiap proyek dihitung ulang tanpa langkah tambahan.</p>
          </li>
          <li class="manfaat" data-reveal style="--d: 0.08s;">
            <span class="manfaat-no">02</span>
            <h3>Setiap skor dapat ditelusuri</h3>
            <p>Rincian perhitungan menunjukkan asal setiap angka, dari nilai lapangan hingga skor akhir.</p>
          </li>
          <li class="manfaat" data-reveal style="--d: 0.16s;">
            <span class="manfaat-no">03</span>
            <h3>Bobot mengikuti prioritas</h3>
            <p>Manajemen menentukan kriteria yang paling penting. Peringkat menyesuaikan saat bobot diubah.</p>
          </li>
          <li class="manfaat" data-reveal style="--d: 0.24s;">
            <span class="manfaat-no">04</span>
            <h3>Laporan siap dibawa ke rapat</h3>
            <p>Ringkasan, rincian per proyek, dan lembar pengesahan tersusun dalam satu dokumen PDF.</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- ================= Kriteria ================= -->
    <section class="bagian bagian-paper" id="kriteria">
      <div class="container">
        <div class="row g-4 align-items-end">
          <div class="col-lg-7">
            <span class="label-mono" data-reveal>Kriteria penilaian</span>
            <h2 class="judul" data-reveal style="--d: 0.05s;">Tujuh aspek yang menentukan kinerja proyek.</h2>
          </div>
          <div class="col-lg-5">
            <p class="pengantar" data-reveal style="--d: 0.1s;">
              Setiap kriteria memiliki bobot. Semakin besar bobotnya, semakin besar pengaruhnya terhadap skor akhir. Total bobot selalu 100%.
            </p>
          </div>
        </div>

        <figure class="meteran mb-0" data-reveal="fade" aria-label="Pembagian bobot kriteria">
          <div class="meteran-bar">
            <?php foreach ($kriteria as $k): $isCost = strtolower($k['atribut']) === 'cost'; ?>
              <a href="#k-<?= esc($k['kode']) ?>" class="ruas <?= $isCost ? 'ruas-cost' : '' ?>" data-kode="<?= esc($k['kode']) ?>"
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
            <span class="legenda-item"><span class="swatch swatch-b"></span>Semakin tinggi semakin baik</span>
            <span class="legenda-item"><span class="swatch swatch-c"></span>Semakin rendah semakin baik</span>
          </figcaption>
        </figure>

        <ul class="kriteria-list">
          <?php foreach ($kriteria as $i => $k): $isCost = strtolower($k['atribut']) === 'cost'; ?>
            <li class="kriteria-item" id="k-<?= esc($k['kode']) ?>" data-kode="<?= esc($k['kode']) ?>" data-reveal style="--d: <?= ($i % 2) * 0.06 ?>s;">
              <span class="ki-kode"><?= esc($k['kode']) ?></span>
              <span class="ki-nama"><?= esc($k['nama']) ?></span>
              <span class="ki-bobot"><?= $pct((float) $k['bobot']) ?></span>
              <span class="ki-ukur"><span class="swatch <?= $isCost ? 'swatch-c' : 'swatch-b' ?>" aria-hidden="true"></span><?= esc($caraUkur[$k['kode']] ?? '') ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <!-- ================= Membaca skor ================= -->
    <section class="bagian" id="skor">
      <div class="container">
        <div class="row g-4 align-items-end">
          <div class="col-lg-7">
            <span class="label-mono" data-reveal>Membaca skor</span>
            <h2 class="judul" data-reveal style="--d: 0.05s;">Skor 0 sampai 1, dibagi tiga kategori.</h2>
          </div>
          <div class="col-lg-5">
            <p class="pengantar" data-reveal style="--d: 0.1s;">
              Semakin mendekati 1, semakin baik kinerja proyek dibanding proyek lain pada periode yang sama.
            </p>
          </div>
        </div>

        <div class="skala" id="skala" data-reveal="fade" data-target="<?= $batasBaik + (1 - $batasBaik) / 2 ?>" aria-hidden="true">
          <div class="penanda" id="penanda"><span class="penanda-nilai">0,00</span><span class="penanda-garis"></span></div>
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

        <div class="kategori-grid">
          <article class="kategori kat-baik" data-reveal style="--d: 0s;">
            <div class="kategori-rentang"><?= $fmt($batasBaik) ?> ke atas</div>
            <h3>Baik</h3>
            <p>Mutu rapi, biaya sesuai RAB, dan pekerjaan selesai tepat waktu.</p>
            <p class="kategori-aksi"><i class="bi bi-arrow-right-short" aria-hidden="true"></i>Pertahankan standar kerja tim.</p>
          </article>
          <article class="kategori kat-perhatian" data-reveal style="--d: 0.08s;">
            <div class="kategori-rentang"><?= $fmt($batasPerhatian) ?> – di bawah <?= $fmt($batasBaik) ?></div>
            <h3>Perlu perhatian</h3>
            <p>Ada catatan mutu, biaya mendekati batas RAB, atau jadwal sedikit mundur.</p>
            <p class="kategori-aksi"><i class="bi bi-arrow-right-short" aria-hidden="true"></i>Lakukan pengecekan ke lapangan.</p>
          </article>
          <article class="kategori kat-risiko" data-reveal style="--d: 0.16s;">
            <div class="kategori-rentang">Di bawah <?= $fmt($batasPerhatian) ?></div>
            <h3>Berisiko</h3>
            <p>Terjadi keterlambatan, biaya melebihi RAB, atau mutu di bawah standar.</p>
            <p class="kategori-aksi"><i class="bi bi-arrow-right-short" aria-hidden="true"></i>Tangani segera bersama tim proyek.</p>
          </article>
        </div>

        <div class="catatan" data-reveal>
          <i class="bi bi-info-circle" aria-hidden="true"></i>
          <span><strong>Skor bersifat perbandingan.</strong> Setiap proyek diukur terhadap proyek lain dalam periode yang sama,
          sehingga peringkat baru dapat ditetapkan bila ada minimal dua proyek.</span>
        </div>
      </div>
    </section>

    <!-- ================= Alur kerja ================= -->
    <section class="bagian bagian-paper" id="alur">
      <div class="container">
        <span class="label-mono" data-reveal>Alur kerja</span>
        <h2 class="judul" data-reveal style="--d: 0.05s;">Dari data lapangan ke laporan, dalam tiga langkah.</h2>

        <ol class="alur" id="alurList">
          <li class="langkah" data-reveal style="--d: 0.1s;">
            <span class="langkah-no">01</span>
            <div>
              <h3>Isi data proyek</h3>
              <p>Anggaran, jadwal, dan nilai lapangan setiap proyek dimasukkan dalam satu formulir.</p>
            </div>
          </li>
          <li class="langkah" data-reveal style="--d: 0.3s;">
            <span class="langkah-no">02</span>
            <div>
              <h3>Skor dihitung otomatis</h3>
              <p>Nilai setiap kriteria disetarakan, dikalikan bobotnya, lalu dijumlahkan menjadi skor akhir.</p>
            </div>
          </li>
          <li class="langkah" data-reveal style="--d: 0.5s;">
            <span class="langkah-no">03</span>
            <div>
              <h3>Tinjau dan cetak laporan</h3>
              <p>Proyek tersusun dari skor tertinggi dan hasilnya siap diunduh sebagai laporan PDF.</p>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <!-- ================= Ajakan ================= -->
    <section class="ajakan on-dark bagian">
      <div class="container">
        <div class="row g-4 align-items-center">
          <div class="col-lg-8">
            <span class="label-mono" data-reveal>Akses sistem</span>
            <h2 class="judul" data-reveal style="--d: 0.05s;">Mulai penilaian proyek periode ini.</h2>
            <p class="mb-0" data-reveal style="--d: 0.1s;">Masuk dengan akun yang diberikan administrator untuk mengelola data proyek dan melihat peringkat terbaru.</p>
          </div>
          <div class="col-lg-4 text-lg-end" data-reveal style="--d: 0.15s;">
            <a href="<?= $ctaUrl ?>" class="btn-s btn-gold"><?= $ctaLabel ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- ================= Footer ================= -->
  <footer class="footer-s">
    <div class="footer-utama">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-5">
            <div class="footer-merek d-flex align-items-center gap-3 mb-3">
              <img src="<?= base_url('images/logo-rbs-thumb.png') ?>" alt="Logo PT Rancang Bangun Sedaya" width="50" height="50" loading="lazy">
              <div>
                <div class="footer-merek-nama">SIPEKO</div>
                <div class="footer-merek-org">PT Rancang Bangun Sedaya</div>
              </div>
            </div>
            <p class="mb-0 pe-lg-5">Sistem penilaian kinerja proyek konstruksi untuk manajemen PT Rancang Bangun Sedaya.</p>
          </div>

          <div class="col-6 col-lg-2">
            <h2>Halaman</h2>
            <ul class="footer-list">
              <li><a href="#manfaat">Manfaat</a></li>
              <li><a href="#kriteria">Kriteria</a></li>
              <li><a href="#skor">Membaca skor</a></li>
              <li><a href="#alur">Alur kerja</a></li>
            </ul>
          </div>

          <div class="col-6 col-lg-2">
            <h2>Akses</h2>
            <ul class="footer-list">
              <li><a href="<?= site_url('login') ?>">Masuk</a></li>
              <li><a href="<?= site_url('lupa-pin') ?>">Lupa PIN</a></li>
            </ul>
          </div>

          <div class="col-lg-3">
            <h2>Kantor pusat</h2>
            <ul class="footer-list footer-kontak">
              <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span>Pasirmulya, Kecamatan Bogor Barat, Kota Bogor, Jawa Barat 16118</span></li>
              <li><i class="bi bi-globe2" aria-hidden="true"></i><a href="https://rancangbangunkreasi.id/" target="_blank" rel="noopener noreferrer">rancangbangunkreasi.id</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="footer-bawah">
      <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; <?= date('Y') ?> PT Rancang Bangun Sedaya</span>
        <span>Penilaian kinerja proyek berbasis metode Simple Additive Weighting</span>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      // Navbar mengecil saat halaman digulir
      var nav = document.getElementById('navUtama');
      var progres = document.getElementById('navProgress');
      function onScroll() {
        nav.classList.toggle('is-scrolled', window.scrollY > 12);
        var maks = document.documentElement.scrollHeight - window.innerHeight;
        progres.style.setProperty('--p', maks > 0 ? Math.min(window.scrollY / maks, 1).toFixed(4) : 0);
      }
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });

      // Indikator menu: meluncur ke menu yang disorot, kembali ke bagian yang sedang dibaca
      var pil = document.getElementById('menuPil'), indikator = document.getElementById('menuIndikator');
      function geserIndikator(link) {
        if (!link || window.innerWidth < 992) { indikator.classList.remove('is-on'); return; }
        indikator.style.width = link.offsetWidth + 'px';
        indikator.style.transform = 'translateX(' + link.offsetLeft + 'px)';
        indikator.classList.add('is-on');
      }
      function linkAktif() { return pil.querySelector('.nav-link.active'); }
      pil.querySelectorAll('.nav-link').forEach(function (a) {
        a.addEventListener('mouseenter', function () { geserIndikator(a); });
      });
      pil.addEventListener('mouseleave', function () { geserIndikator(linkAktif()); });
      window.addEventListener('activate.bs.scrollspy', function () { geserIndikator(linkAktif()); });
      window.addEventListener('resize', function () { geserIndikator(linkAktif()); });
      window.addEventListener('scroll', function () { if (window.scrollY < 40) geserIndikator(null); }, { passive: true });

      // Latar navbar solid saat menu HP dibuka
      var menuEl = document.getElementById('menuUtama');
      menuEl.addEventListener('show.bs.collapse', function () { nav.classList.add('is-open'); });
      menuEl.addEventListener('hidden.bs.collapse', function () { nav.classList.remove('is-open'); });

      // Tutup menu di HP setelah tautan dipilih
      document.querySelectorAll('#menuUtama .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
          var menu = document.getElementById('menuUtama');
          if (menu.classList.contains('show')) bootstrap.Collapse.getOrCreateInstance(menu).hide();
        });
      });

      // Angka menghitung naik
      function hitung(el) {
        var target = parseFloat(el.getAttribute('data-count'));
        var desimal = parseInt(el.getAttribute('data-decimals') || '0', 10);
        var format = function (v) { return v.toFixed(desimal).replace('.', ','); };
        if (reduceMotion) { el.textContent = format(target); return; }
        var mulai = null, durasi = 1400;
        function langkah(t) {
          if (!mulai) mulai = t;
          var p = Math.min((t - mulai) / durasi, 1);
          var e = 1 - Math.pow(1 - p, 3);
          el.textContent = format(target * e);
          if (p < 1) requestAnimationFrame(langkah);
        }
        el.textContent = format(0);
        requestAnimationFrame(langkah);
      }

      // Penanda skala bergeser ke contoh skor
      function geserPenanda(skala) {
        var penanda = document.getElementById('penanda');
        var target = parseFloat(skala.getAttribute('data-target'));
        var label = penanda.querySelector('.penanda-nilai');
        penanda.style.left = (target * 100) + '%';
        if (reduceMotion) { label.textContent = target.toFixed(2).replace('.', ','); return; }
        var mulai = null;
        function langkah(t) {
          if (!mulai) mulai = t;
          var p = Math.min((t - mulai) / 1600, 1);
          var e = 1 - Math.pow(1 - p, 3);
          label.textContent = (target * e).toFixed(2).replace('.', ',');
          if (p < 1) requestAnimationFrame(langkah);
        }
        requestAnimationFrame(langkah);
      }

      // Efek pointer di hero: sorotan grid dan garis bidik mengikuti kursor
      (function () {
        var hero = document.getElementById('beranda');
        if (!hero || reduceMotion) return;
        var h = hero.querySelector('.bidik-h'), v = hero.querySelector('.bidik-v');
        var titik = hero.querySelector('.bidik-titik'), label = hero.querySelector('.bidik-label');
        var gedung = document.getElementById('gedung');
        var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
        var tx = hero.clientWidth * 0.72, ty = hero.clientHeight * 0.42, cx = tx, cy = ty;
        var berjalan = false, terlihat = true, mulaiDrift = performance.now();
        function pad(n) { n = Math.max(0, Math.round(n)); return ('0000' + n).slice(-4); }
        function gambar() {
          hero.style.setProperty('--mx', cx + 'px');
          hero.style.setProperty('--my', cy + 'px');
          if (gedung) {
            // Gedung sedikit miring mengikuti posisi kursor (efek 3D ringan)
            var nx = cx / hero.clientWidth - 0.5, ny = cy / hero.clientHeight - 0.5;
            gedung.style.transform = 'rotateX(' + (-ny * 10).toFixed(2) + 'deg) rotateY(' + (nx * 16).toFixed(2) + 'deg)';
          }
          if (finePointer) {
            h.style.transform = 'translateY(' + cy + 'px)';
            v.style.transform = 'translateX(' + cx + 'px)';
            titik.style.transform = 'translate(' + cx + 'px,' + cy + 'px) rotate(45deg)';
            var lx = Math.min(cx + 14, hero.clientWidth - 130);
            label.style.transform = 'translate(' + lx + 'px,' + (cy + 14) + 'px)';
            label.textContent = 'X ' + pad(cx) + ' · Y ' + pad(cy);
          }
        }
        function loop(t) {
          if (!finePointer) {
            // Tanpa kursor (HP/tablet): sorotan bergerak pelan dengan sendirinya
            var w = hero.clientWidth, hh = hero.clientHeight, d = (t - mulaiDrift) / 1000;
            tx = w * (0.62 + 0.25 * Math.sin(d * 0.35));
            ty = hh * (0.45 + 0.28 * Math.sin(d * 0.5 + 1.2));
          }
          cx += (tx - cx) * 0.12;
          cy += (ty - cy) * 0.12;
          gambar();
          var diam = Math.abs(tx - cx) < 0.3 && Math.abs(ty - cy) < 0.3;
          if (terlihat && (!finePointer || !diam)) { requestAnimationFrame(loop); } else { berjalan = false; }
        }
        function jalankan() { if (!berjalan && terlihat) { berjalan = true; requestAnimationFrame(loop); } }
        if (finePointer) {
          hero.addEventListener('pointermove', function (e) {
            var r = hero.getBoundingClientRect();
            tx = e.clientX - r.left; ty = e.clientY - r.top;
            hero.classList.add('is-pointer');
            jalankan();
          });
          hero.addEventListener('pointerleave', function () { hero.classList.remove('is-pointer'); });
        }
        if ('IntersectionObserver' in window) {
          new IntersectionObserver(function (en) { terlihat = en[0].isIntersecting; jalankan(); }).observe(hero);
        }
        gambar();
        jalankan();
      })();

      // Muncul saat masuk layar
      var targets = document.querySelectorAll('[data-reveal], .meteran, #alurList, #skala');
      if (!('IntersectionObserver' in window)) {
        targets.forEach(function (el) { el.classList.add('is-visible'); });
        document.querySelectorAll('[data-count]').forEach(hitung);
        geserPenanda(document.getElementById('skala'));
        return;
      }
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var el = entry.target;
          el.classList.add('is-visible');
          el.querySelectorAll('[data-count]').forEach(hitung);
          if (el.hasAttribute('data-count')) hitung(el);
          if (el.id === 'skala') geserPenanda(el);
          io.unobserve(el);
        });
      }, { threshold: 0.18, rootMargin: '0px 0px -40px 0px' });
      targets.forEach(function (el) { io.observe(el); });

      // Sorot pasangan ruas meteran dan baris kriteria
      function sorot(kode, aktif) {
        document.querySelectorAll('[data-kode="' + kode + '"]').forEach(function (el) { el.classList.toggle('is-hover', aktif); });
      }
      document.querySelectorAll('.ruas, .kriteria-item').forEach(function (el) {
        var kode = el.getAttribute('data-kode');
        el.addEventListener('mouseenter', function () { sorot(kode, true); });
        el.addEventListener('mouseleave', function () { sorot(kode, false); });
      });
    })();
  </script>
</body>
</html>
