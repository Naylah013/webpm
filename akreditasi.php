<?php
include "koneksi.php";

// ==========================================
// 1. SETUP ANGKA SESUAI PERMINTAAN PEMBIMBING
// ==========================================
// Angka ini dikunci mati biar ga berantakan
$total_prodi_nas_kotak  = 26;
$total_prodi_int_kotak  = 6;
$total_prodi_cert_kotak = 1;

// ==========================================
// 2. QUERY UNTUK PERGURUAN TINGGI & UNIT KERJA
// ==========================================
$q_pt = mysqli_query($koneksi, "SELECT COUNT(DISTINCT id_lembaga) AS total FROM akreditasi_perguruan");
$total_pt = mysqli_fetch_assoc($q_pt)['total'] ?? 0;

$q_unit = mysqli_query($koneksi, "SELECT COUNT(DISTINCT id_unit) AS total FROM akreditasi WHERE akreditasi = 'unit kerja'");
$total_unit = mysqli_fetch_assoc($q_unit)['total'] ?? 0;

// ==========================================
// 3. LOGIKA GRAFIK DONAT (HANYA NASIONAL & INTERNASIONAL)
// ==========================================
$total_prodi_int_grafik = 6;
$total_prodi_nas_grafik = 26 - 6; // Hasilnya 20
$total_grafik_prodi = $total_prodi_nas_grafik + $total_prodi_int_grafik; // 20 + 6 = 26
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Akreditasi — P4M Politeknik Negeri Batam</title>

  <link href="assets/img/logo/polibatam.svg" rel="icon">
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&display=swap" rel="stylesheet">

  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    /* =====================================================
       DESIGN TOKENS — Editorial Academic Premium
       ===================================================== */
    :root {
      --ink: #0b1524;
      --ink-soft: #4a5568;
      --ink-mute: #718096;
      --line: #e6e8ec;
      --line-soft: #f0f2f5;
      --paper: #ffffff;
      --paper-alt: #fafbfc;

      --brand: #0b2c4d;          /* navy institutional */
      --brand-600: #113a63;
      --brand-tint: #eef3f8;

      --teal: #0f5f5c;           /* deep teal, restrained */
      --teal-tint: #e9f2f1;

      --gold: #a67c2e;           /* muted gold accent */
      --gold-tint: #f7f1e3;

      --info: #0b6e7a;
      --warn: #a67c2e;

      --radius-sm: 6px;
      --radius: 10px;
      --radius-lg: 16px;

      --shadow-xs: 0 1px 2px rgba(11,21,36,.04);
      --shadow-sm: 0 1px 3px rgba(11,21,36,.06), 0 1px 2px rgba(11,21,36,.04);
      --shadow-md: 0 12px 32px -16px rgba(11,21,36,.18);
      --shadow-lg: 0 24px 48px -24px rgba(11,21,36,.22);
    }

    * { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }

    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      color: var(--ink);
      background:
        radial-gradient(1200px 600px at 50% -200px, #eef3f8 0%, transparent 60%),
        linear-gradient(180deg, #ffffff 0%, #fafbfc 100%);
      background-attachment: fixed;
    }

    h1, h2, h3, h4, .serif {
      font-family: 'Source Serif 4', Georgia, 'Times New Roman', serif;
      letter-spacing: -0.015em;
      color: var(--ink);
    }

    /* =====================================================
       PAGE HEADER — ganti tampilan hero, konten sama
       ===================================================== */
    .page-header {
      padding: 150px 0 56px 0;
      text-align: center;
      position: relative;
    }
    .page-header .eyebrow {
      display: inline-block;
      font-size: .72rem;
      font-weight: 700;
      letter-spacing: .22em;
      text-transform: uppercase;
      color: var(--ink-mute);
      margin-bottom: 18px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--line);
    }
    .page-header h2 {
      font-family: 'Source Serif 4', Georgia, serif;
      font-weight: 600;
      font-size: clamp(2rem, 4vw, 3rem);
      line-height: 1.1;
      color: var(--brand);
      margin-bottom: 16px;
      letter-spacing: -0.02em;
    }
    .page-header p {
      color: var(--ink-soft);
      font-size: 1.02rem;
      max-width: 620px;
      margin: 0 auto;
      line-height: 1.65;
    }

    /* =====================================================
       DASHBOARD WRAPPER — panel utama
       ===================================================== */
    .dashboard-wrapper {
      background: var(--paper);
      border: 1px solid var(--line);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
      padding: 2.75rem 2.5rem;
      margin-bottom: 3rem;
      position: relative;
    }
    .dashboard-wrapper::before {
      /* aksen garis emas tipis di atas panel */
      content: '';
      position: absolute;
      top: 0; left: 2.5rem; right: 2.5rem;
      height: 2px;
      background: linear-gradient(90deg, transparent, var(--gold) 20%, var(--gold) 80%, transparent);
      border-radius: 2px;
    }

    .panel-label {
      font-size: .68rem;
      font-weight: 700;
      letter-spacing: .2em;
      text-transform: uppercase;
      color: var(--ink-mute);
      display: block;
      margin-bottom: 14px;
    }

    /* Diagram wrapper — bentuk & ukuran tetap */
    .chart-wrapper {
      position: relative;
      width: 160px;
      height: 160px;
      margin: 0 auto;
    }
    .chart-wrapper canvas {
      position: relative;
      z-index: 2;
    }
    .chart-caption {
      margin-top: 18px;
      font-size: .74rem;
      color: var(--ink-mute);
      letter-spacing: .02em;
      line-height: 1.5;
    }

    /* =====================================================
       STAT CARD — 5 kotak kecil, tampilan premium
       ===================================================== */
    .stat-card-small {
      background: var(--paper);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      padding: 1.15rem 1.15rem 1rem;
      transition: border-color .25s ease, transform .25s ease, box-shadow .25s ease;
      position: relative;
      overflow: hidden;
    }
    .stat-card-small::after {
      content: '';
      position: absolute;
      left: 0; right: 0; bottom: 0;
      height: 2px;
      background: var(--brand);
      transform: scaleX(0);
      transform-origin: left;
      transition: transform .3s ease;
    }
    .stat-card-small:hover {
      border-color: #cbd5e1;
      transform: translateY(-3px);
      box-shadow: var(--shadow-md);
    }
    .stat-card-small:hover::after {
      transform: scaleX(1);
    }

    .stat-card-small .icon-badge {
      width: 40px;
      height: 40px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.1rem;
      background: var(--brand-tint);
      color: var(--brand);
      margin-bottom: 16px;
    }
    .stat-card-small.is-teal .icon-badge { background: var(--teal-tint); color: var(--teal); }
    .stat-card-small.is-info .icon-badge { background: #e6f1f3; color: var(--info); }
    .stat-card-small.is-gold .icon-badge { background: var(--gold-tint); color: var(--gold); }
    .stat-card-small.is-violet .icon-badge { background: #efeafa; color: #5b3fa8; }

    .stat-card-small h3 {
      font-family: 'Source Serif 4', Georgia, serif;
      font-weight: 600;
      font-size: 1.85rem;
      line-height: 1;
      color: var(--ink);
      margin: 0 0 6px;
      letter-spacing: -0.02em;
    }
    .stat-card-small small {
      font-size: .64rem;
      font-weight: 700;
      letter-spacing: .14em;
      text-transform: uppercase;
      color: var(--ink-mute);
    }

    /* =====================================================
       NAV CARD — 3 kartu kategori
       ===================================================== */
    .card-nav {
      background: var(--paper);
      border: 1px solid var(--line);
      border-radius: var(--radius-lg);
      overflow: hidden;
      position: relative;
      transition: border-color .25s ease, transform .25s ease, box-shadow .25s ease;
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .card-nav:hover {
      border-color: #cbd5e1;
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
    }
    .card-nav .accent {
      height: 3px;
      width: 100%;
    }
    .card-nav.pt-card .accent    { background: var(--brand); }
    .card-nav.unit-card .accent  { background: var(--teal); }
    .card-nav.prodi-card .accent { background: var(--gold); }

    .card-nav .card-body {
      padding: 2.25rem 2rem 2rem;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      text-align: left;
      flex: 1;
    }

    .card-nav .icon-box {
      width: 56px;
      height: 56px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      margin-bottom: 22px;
      transition: transform .3s ease;
    }
    .card-nav:hover .icon-box { transform: translateY(-2px); }
    .card-nav.pt-card .icon-box    { background: var(--brand-tint); color: var(--brand); }
    .card-nav.unit-card .icon-box  { background: var(--teal-tint);  color: var(--teal); }
    .card-nav.prodi-card .icon-box { background: var(--gold-tint);  color: var(--gold); }

    .card-nav h4 {
      font-family: 'Source Serif 4', Georgia, serif;
      font-weight: 600;
      font-size: 1.35rem;
      color: var(--ink);
      margin: 0 0 10px;
      letter-spacing: -0.015em;
    }
    .card-nav p {
      color: var(--ink-soft);
      font-size: .9rem;
      line-height: 1.65;
      margin: 0 0 22px;
    }

    .card-nav .btn-link-arrow {
      margin-top: auto;
      display: inline-flex;
      align-items: center;
      gap: .45rem;
      font-size: .8rem;
      font-weight: 700;
      letter-spacing: .08em;
      text-transform: uppercase;
      color: var(--brand);
      text-decoration: none;
      padding-bottom: 4px;
      border-bottom: 1px solid transparent;
      transition: border-color .2s ease, gap .2s ease;
    }
    .card-nav.unit-card .btn-link-arrow  { color: var(--teal); }
    .card-nav.prodi-card .btn-link-arrow { color: var(--gold); }
    .card-nav:hover .btn-link-arrow {
      border-bottom-color: currentColor;
      gap: .65rem;
    }

    .section-divider {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin: 0 0 2rem;
    }
    .section-divider .label {
      font-size: .7rem;
      font-weight: 700;
      letter-spacing: .22em;
      text-transform: uppercase;
      color: var(--ink-mute);
      white-space: nowrap;
    }
    .section-divider .line {
      flex: 1;
      height: 1px;
      background: var(--line);
    }

    @media (min-width: 992px) {
      .border-end-lg { border-right: 1px solid var(--line); }
    }
    @media (max-width: 991.98px) {
      .dashboard-wrapper { padding: 2rem 1.5rem; }
      .dashboard-wrapper::before { left: 1.5rem; right: 1.5rem; }
    }
  </style>
</head>

<body class="index-page">

  <header id="header" class="header d-flex align-items-center fixed-top">
    <div class="header-container container-fluid container-xl position-relative d-flex align-items-center justify-content-between">
      <a href="index.php" class="logo d-flex align-items-center me-auto me-xl-0">
        <img src="assets/img/logo/polibatam.svg" alt="Logo"><h1 class="sitename">P4M Polibatam</h1>
      </a>
      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="index.php#features">Aplikasi</a></li>
          <li class="dropdown">
            <a href=""><span>Layanan</span><i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
                <li><a href="https://e-kuesioner.polibatam.ac.id/polibatam">Kuesioner Kepuasan Layanan</a></li>
                <li><a href="standar_layanan.php">Standar Layanan Polibatam</a></li>
                <li><a href="layanan_pedadogik.php">Layanan Pedadogik</a></li>
            </ul>
          </li>
          <li><a href="akreditasi.php" class="active">Akreditasi</a></li>

          <li><a href="program_fasilitasi.php">Program Fasilitasi P4M</a></li>

          <li><a href="berita.php">Berita</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
      <a class="btn-getstarted" href="login.php">Login</a>
    </div>
  </header>

  <main class="main">
    <div class="page-header">
      <div class="container">
        <h2 data-aos="fade-up" data-aos-delay="80">Akreditasi Polibatam</h2>
        <p data-aos="fade-up" data-aos-delay="160">Ringkasan data dan navigasi daftar akreditasi Politeknik Negeri Batam.</p>
      </div>
    </div>

    <section class="section pt-0" data-aos="fade-up">
      <div class="container">
        <div class="dashboard-wrapper">
          <div class="row align-items-center">

            <!-- KIRI: Diagram Donat (bentuk & data TIDAK diubah) -->
            <div class="col-lg-3 text-center mb-4 mb-lg-0 border-end-lg">
              <span class="panel-label">Akreditasi Program Studi</span>
              <div class="chart-wrapper">
                <canvas id="donutChartAkreditasi"></canvas>
              </div>
              <div class="chart-caption">Distribusi prodi nasional &amp; internasional</div>
            </div>

            <!-- KANAN: 5 Kotak Kecil (Angka tetap 26, 6, 1) -->
            <div class="col-lg-9 ps-lg-5">
              <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">

                <div class="col">
                  <div class="stat-card-small h-100 d-flex flex-column justify-content-between">
                    <div class="icon-badge"><i class="bi bi-building"></i></div>
                    <div>
                      <h3><?= $total_pt ?></h3>
                      <small>Perguruan Tinggi</small>
                    </div>
                  </div>
                </div>

                <div class="col">
                  <div class="stat-card-small is-teal h-100 d-flex flex-column justify-content-between">
                    <div class="icon-badge"><i class="bi bi-diagram-3"></i></div>
                    <div>
                      <h3><?= $total_unit ?></h3>
                      <small>Unit Kerja</small>
                    </div>
                  </div>
                </div>

                <div class="col">
                  <div class="stat-card-small is-info h-100 d-flex flex-column justify-content-between">
                    <div class="icon-badge"><i class="bi bi-mortarboard"></i></div>
                    <div>
                      <h3><?= $total_prodi_nas_kotak ?></h3>
                      <small>Prodi Nasional</small>
                    </div>
                  </div>
                </div>

                <div class="col">
                  <div class="stat-card-small is-gold h-100 d-flex flex-column justify-content-between">
                    <div class="icon-badge"><i class="bi bi-globe"></i></div>
                    <div>
                      <h3><?= $total_prodi_int_kotak ?></h3>
                      <small>Prodi Internasional</small>
                    </div>
                  </div>
                </div>

                <div class="col">
                  <div class="stat-card-small is-violet h-100 d-flex flex-column justify-content-between">
                    <div class="icon-badge"><i class="bi bi-patch-check"></i></div>
                    <div>
                      <h3><?= $total_prodi_cert_kotak ?></h3>
                      <small>Prodi Tersertifikasi</small>
                    </div>
                  </div>
                </div>

              </div>
            </div>

          </div>
        </div>
      </div>
    </section>

    <section class="section pt-0 pb-5">
      <div class="container">
        <div class="section-divider" data-aos="fade-up">
          <span class="label">Jelajahi Data Akreditasi</span>
          <span class="line"></span>
        </div>

        <div class="row g-4 justify-content-center">

          <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
            <a href="akre_perguruan.php" class="text-decoration-none d-block h-100">
              <div class="card card-nav pt-card">
                <div class="accent"></div>
                <div class="card-body">
                  <div class="icon-box"><i class="bi bi-building"></i></div>
                  <h4>Perguruan Tinggi</h4>
                  <p>Lihat informasi dan sertifikat akreditasi tingkat Perguruan Tinggi.</p>
                  <span class="btn-link-arrow">Lihat Data <i class="bi bi-arrow-right"></i></span>
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
            <a href="akre_unit.php" class="text-decoration-none d-block h-100">
              <div class="card card-nav unit-card">
                <div class="accent"></div>
                <div class="card-body">
                  <div class="icon-box"><i class="bi bi-diagram-3"></i></div>
                  <h4>Unit Kerja</h4>
                  <p>Lihat informasi dan sertifikat akreditasi tingkat Unit Kerja.</p>
                  <span class="btn-link-arrow">Lihat Data <i class="bi bi-arrow-right"></i></span>
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
            <a href="akre_prodi.php" class="text-decoration-none d-block h-100">
              <div class="card card-nav prodi-card">
                <div class="accent"></div>
                <div class="card-body">
                  <div class="icon-box"><i class="bi bi-mortarboard"></i></div>
                  <h4>Program Studi</h4>
                  <p>Lihat daftar akreditasi Program Studi Nasional dan Internasional.</p>
                  <span class="btn-link-arrow">Lihat Data <i class="bi bi-arrow-right"></i></span>
                </div>
              </div>
            </a>
          </div>

        </div>
      </div>
    </section>
  </main>

  <footer id="footer" class="footer">
    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.php" class="logo d-flex align-items-center">
            <span class="sitename">P4M Polibatam</span>
          </a>
          <div class="footer-contact pt-3">
            <p>Lantai 3 Gedung Utama jalan Ahmad Yani, Tlk. Tering Kec. Batam Kota 29461</p>
            <p class="mt-3"><strong>Nomor:</strong> <span>+62 778 469856 469860 ext. 1036</span></p>
            <p><strong>Email:</strong> <span>p4m@polibatam.ac.id</span></p>
          </div>
          <div class="social-links d-flex mt-4">
            <a href="https://www.youtube.com/@penjaminanmutupoliteknikne6754"><i class="bi bi-youtube"></i></a>
            <a href="https://www.polibatam.ac.id/"><i class="bi bi-globe"></i></a>
          </div>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Tautan</h4>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="index.php#features">Aplikasi</a></li>
            <li><a href="https://e-kuesioner.polibatam.ac.id/polibatam">Layanan</a></li>
            <li><a href="akreditasi.php">Akreditasi</a></li>

            <li><a href="program_fasilitasi.php">Program Fasilitasi P4M</a></li>

            <li><a href="berita.php">Berita</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Layanan</h4>
          <ul>
            <li><a href="https://e-kuesioner.polibatam.ac.id/polibatam">Kuesioner Kepuasan Layanan</a></li>
            <li><a href="standar_layanan.php">Standar Layanan Polibatam</a></li>
            <li><a href="layanan_pedadogik.php">Layanan Pedadogik</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Akreditasi</h4>
          <ul>
            <li><a href="akre_perguruan.php">Perguruan Tinggi</a></li>
            <li><a href="akre_unit.php">Unit Kerja</a></li>
            <li><a href="akre_prodi.php">Program Studi</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Program Fasilitasi P4M</h4>
          <ul>
            <li><a href="program_fasilitasi.php">Program Fasilitasi P4M</a></li>
          </ul>
        </div>

      </div>
    </div>

    <div class="container copyright text-center mt-4">
      <p><strong class="px-1 sitename">Made By Pusat Penjaminan Mutu dan Pengembangan Pembelajaran</strong></p>
    </div>
  </footer>

  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/js/main.js"></script>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      AOS.init({ duration: 600, once: true, easing: 'ease-out-cubic' });

      // Data GRAFIK: Nasional (20) dan Internasional (6). Total PAS 26.
      const dataStatistik = [
        <?= $total_prodi_nas_grafik ?>,
        <?= $total_prodi_int_grafik ?>
      ];

      const ctx = document.getElementById('donutChartAkreditasi').getContext('2d');

      const angkaTengah = {
        id: 'angkaTengah',
        afterDatasetsDraw(c) {
          const { ctx, chartArea } = c;
          const cx = (chartArea.left + chartArea.right) / 2;
          const cy = (chartArea.top + chartArea.bottom) / 2;
          ctx.save();
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillStyle = '#fff';
          ctx.shadowColor = 'rgba(0,0,0,0.55)';
          ctx.shadowBlur = 6;
          ctx.font = '700 32px "Source Serif 4", Georgia, serif';
          ctx.fillText('<?= $total_grafik_prodi ?>', cx, cy - 8);
          ctx.font = '700 11px "Plus Jakarta Sans", sans-serif';
          ctx.fillText('TOTAL PRODI', cx, cy + 16);
          ctx.restore();
        }
      };

      new Chart(ctx, {
        type: 'doughnut',
        plugins: [angkaTengah],
        data: {
          labels: ['Prodi Nasional', 'Prodi Internasional'],
          datasets: [{
            data: dataStatistik,
            backgroundColor: [
              '#0dcaf0', // Info (Nasional)
              '#ffc107'  // Warning (Internasional)
            ],
            borderWidth: 0,
            hoverOffset: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '0%',
          layout: { padding: 10 },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: 'rgba(0,0,0,0.92)',
              padding: 12,
              titleFont: { size: 14, weight: 'bold' },
              bodyFont: { size: 13 },
              callbacks: {
                label: function(context) {
                  let total = context.dataset.data.reduce((a, b) => a + b, 0);
                  let percentage = total ? Math.round((context.parsed / total) * 100) + '%' : '0%';
                  return ' ' + context.parsed + ' (' + percentage + ')';
                }
              }
            }
          }
        }
      });
    });
  </script>
</body>
</html>