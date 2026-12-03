<?php
include "koneksi.php"; 
$berita = query("SELECT * FROM berita ORDER BY tanggal DESC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Berita — P4M Politeknik Negeri Batam</title>
  <meta name="description" content="Informasi terkini dan berita tentang kegiatan Tata Kelola Penjaminan Mutu dan Pengembangan Pembelajaran di Polibatam.">
  <meta name="keywords" content="Polibatam, P4M, Berita, Penjaminan Mutu, Pengembangan Pembelajaran">
  
  <link href="assets/img/logo/polibatam.svg" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
  
  <!-- Google Fonts: Plus Jakarta Sans & Source Serif 4 -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">
  
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">

  <style>
    :root {
      --ink: #0f172a;
      --ink-soft: #475569;
      --line: #e2e8f0;
      --brand: #0b3b6f;
      --brand-600: #114f8f;
      --brand-tint: #f0f7ff;
      --sky-hint: #f0f9ff;
    }

    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      color: var(--ink);
      background: #ffffff; /* Latar utama putih soft */
      -webkit-font-smoothing: antialiased;
    }

    h1, h2, h3, h4, .serif {
      font-family: 'Source Serif 4', Georgia, serif;
      letter-spacing: -0.01em;
    }

    /* ===== Banner / Header Berita (Putih + Hint Biru Langit) ===== */
    .news-header {
      position: relative;
      background: #ffffff;
      padding: 140px 0 70px;
      margin-top: 72px;
      overflow: hidden;
      border-bottom: 1px solid var(--line);
    }
    
    /* Efek glow biru langit di belakang teks */
    .news-header::before {
      content: "";
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 100%;
      max-width: 800px;
      height: 400px;
      background: radial-gradient(ellipse at center, rgba(125, 211, 252, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
      pointer-events: none;
      z-index: 0;
    }

    /* Pola titik-titik halus */
    .news-header::after {
      content: "";
      position: absolute;
      inset: 0;
      background-image: radial-gradient(rgba(186, 230, 253, 0.4) 1px, transparent 1px);
      background-size: 24px 24px;
      opacity: 0.6;
      mask-image: linear-gradient(to bottom, black 0%, transparent 100%);
      -webkit-mask-image: linear-gradient(to bottom, black 0%, transparent 100%);
      z-index: 0;
    }

    .news-header .container {
      position: relative;
      z-index: 1;
    }

    .news-header h1 {
      font-weight: 700;
      font-size: clamp(2.2rem, 4vw, 3.2rem);
      color: var(--ink);
      margin-bottom: 16px;
    }

    .news-header p {
      color: var(--ink-soft);
      font-size: 1.05rem;
      max-width: 650px;
      margin: 0 auto;
      line-height: 1.7;
    }

    /* ===== Section ===== */
    .news-section {
      padding: 64px 0 96px;
      background: #ffffff;
    }

    /* ===== News Card (Gaya Bersih Tanpa Foto) ===== */
    .news-card {
      height: 100%;
      background: #ffffff;
      border: 1px solid #e0f2fe; /* Hint biru langit */
      border-radius: 16px;
      padding: 32px 36px;
      transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
      display: flex;
      flex-direction: column;
      position: relative;
      overflow: hidden;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.01), 0 2px 4px -2px rgba(0, 0, 0, 0.01);
    }

    /* Garis aksen biru di atas saat di-hover */
    .news-card::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 3px;
      background: #7dd3fc;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .news-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 12px 30px -10px rgba(14, 165, 233, 0.15); /* Shadow hint biru */
      border-color: #bae6fd;
    }

    .news-card:hover::before {
      opacity: 1;
    }

    .news-card__meta {
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #0284c7; /* Biru langit agak gelap agar terbaca */
      margin-bottom: 20px;
    }

    .news-card h3 {
      font-family: 'Source Serif 4', Georgia, serif;
      font-weight: 700;
      font-size: 1.45rem;
      line-height: 1.4;
      color: var(--ink);
      margin-bottom: 16px;
      transition: color 0.2s ease;
    }

    .news-card:hover h3 {
      color: var(--brand);
    }

    .news-card p {
      color: var(--ink-soft);
      font-size: 0.95rem;
      line-height: 1.75;
      margin-bottom: 28px;
      flex-grow: 1;
    }

    .btn-read {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--brand);
      text-decoration: none;
      margin-top: auto;
      align-self: flex-start;
      transition: color 0.2s;
    }

    .btn-read i {
      transition: transform 0.2s;
    }

    .btn-read:hover {
      color: #0284c7;
    }

    .btn-read:hover i {
      transform: translateX(4px);
    }
  </style>
</head>

<body class="index-page">

  <header id="header" class="header d-flex align-items-center fixed-top">
    <div class="header-container container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <!-- Navbar -->
      <a href="index.php" class="logo d-flex align-items-center me-auto me-xl-0">
        <img src="assets/img/logo/polibatam.svg" alt="Polibatam">
        <h1 class="sitename">P4M Polibatam</h1>
      </a>
      
      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="index.php#features">Aplikasi</a></li>
          <li class="dropdown">
            <a href="#"><span>Layanan</span><i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="https://e-kuesioner.polibatam.ac.id/polibatam">Kuesioner Kepuasan Layanan</a></li>
              <li><a href="standar_layanan.php">Standar Layanan Polibatam</a></li>
              <li><a href="layanan_pedadogik.php">Layanan Pedadogik</a></li>
            </ul>
          </li>
          <li><a href="akreditasi.php">Akreditasi</a></li>
          <li><a href="program_fasilitasi.php">Program Fasilitasi P4M</a></li>
          <li><a href="berita.php" class="active">Berita</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
      
      <a class="btn-getstarted" href="login.php">Login</a>
    </div>
  </header>

  <main class="main">
    
    <!-- Header Banner (Putih + Hint Biru Langit) -->
    <section class="news-header">
      <div class="container text-center" data-aos="fade-up">
        <h1>Berita P4M</h1>
        <p>Informasi terkini dan berita tentang kegiatan Tata Kelola Penjaminan Mutu dan Pengembangan Pembelajaran di Polibatam.</p>
      </div>
    </section>

    <!-- Berita Section -->
    <section class="news-section">
      <div class="container">
        
        <div class="row g-4">
          
          <?php if (empty($berita)): ?>
            <div class="col-12 text-center py-5">
              <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
              <h4 class="mt-3 text-muted">Belum ada berita</h4>
              <p class="text-muted">Silakan kembali lagi nanti untuk informasi terbaru.</p>
            </div>
          <?php else: ?>
            
            <?php foreach($berita as $index => $row): ?>
              <div class="col-lg-6" data-aos="fade-up" data-aos-delay="<?= 100 + ($index * 100) ?>">
                <article class="news-card">
                  
                  <!-- Meta (Tanggal) -->
                  <div class="news-card__meta">
                    <span><i class="bi bi-calendar3 me-1"></i> <?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                  </div>

                  <!-- Judul Berita -->
                  <h3><?= htmlspecialchars($row['judul']) ?></h3>
                  
                  <!-- Cuplikan Teks -->
                  <p><?= nl2br(htmlspecialchars(substr($row['text'], 0, 150))) ?>...</p>
                  
                  <!-- Tombol Baca -->
                  <a href="isi_berita.php?id_berita=<?= $row['id_berita'] ?>" class="btn-read">
                    Baca Selengkapnya <i class="bi bi-arrow-right"></i>
                  </a>
                  
                </article>
              </div>
            <?php endforeach; ?>
            
          <?php endif; ?>

        </div>
      </div>
    </section>

  </main>

  <!-- ============ FOOTER ============ -->
  <footer id="footer" class="footer">
    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.php" class="logo d-flex align-items-center">
            <span class="sitename">P4M Polibatam</span>
          </a>
          <div class="footer-contact pt-3">
            <p>Lantai 3 Gedung Utama Jalan Ahmad Yani, Tlk. Tering Kec. Batam Kota 29461</p>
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
  <!-- ============ END FOOTER ============ -->

  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/js/main.js"></script>

</body>
</html>