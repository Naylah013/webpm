<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Program Fasilitasi — P4M Politeknik Negeri Batam</title>
  <meta name="description" content="Program Fasilitasi P4M Politeknik Negeri Batam: fasilitasi Video Digital dan Buku ber-ISBN.">
  <link href="assets/img/logo/polibatam.svg" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root {
      --ink: #0f172a;
      --ink-soft: #475569;
      --line: #e2e8f0;
      --brand: #0b3b6f;
      --brand-600: #114f8f;
      --brand-tint: #eef4fb;
      --teal: #0f766e;
      --teal-tint: #ecfdf5;
    }

    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      color: var(--ink);
      background: #fff;
      -webkit-font-smoothing: antialiased;
    }

    h1, h2, h3, h4, .serif {
      font-family: 'Source Serif 4', Georgia, serif;
      letter-spacing: -0.01em;
    }

    /* ===== Page title ===== */
    .page-title.light-background {
      background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
      border-bottom: 1px solid var(--line);
      padding: 84px 0 56px;
      margin-top: 72px;
    }
    .page-title h2 {
      font-weight: 700;
      font-size: clamp(1.9rem, 3.2vw, 2.6rem);
      color: var(--ink);
      margin-bottom: 14px;
    }
    .breadcrumbs ol {
      font-size: .85rem;
      letter-spacing: .02em;
      text-transform: uppercase;
      color: var(--ink-soft);
      margin: 0;
      padding: 0;
      list-style: none;
      display: flex;
      gap: .55rem;
      align-items: center;
    }
    .breadcrumbs ol li { display: inline-flex; align-items: center; }
    .breadcrumbs ol li + li::before {
      content: "/";
      margin-right: .55rem;
      color: #cbd5e1;
    }
    .breadcrumbs a { color: var(--ink-soft); text-decoration: none; transition: color .2s; }
    .breadcrumbs a:hover { color: var(--brand); }
    .breadcrumbs .current { color: var(--brand); font-weight: 600; }

    /* ===== Section ===== */
    .blog-posts { padding: 56px 0 96px; }

    /* ===== Announcement ===== */
    .announce {
      display: grid;
      grid-template-columns: 1fr auto;
      align-items: center;
      gap: 28px;
      background: #fff;
      border: 1px solid var(--line);
      border-left: 4px solid var(--brand);
      border-radius: 14px;
      padding: 26px 30px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 32px -18px rgba(15, 23, 42, .25);
      margin-bottom: 56px;
    }
    .announce__icon {
      width: 46px; height: 46px;
      flex: 0 0 46px;
      display: grid; place-items: center;
      border-radius: 10px;
      background: var(--brand-tint);
      color: var(--brand);
      font-size: 1.35rem;
    }
    .announce__body { display: flex; gap: 18px; align-items: flex-start; }
    .announce__label {
      font-size: .72rem;
      font-weight: 700;
      letter-spacing: .12em;
      text-transform: uppercase;
      color: var(--brand-600);
      margin-bottom: 6px;
    }
    .announce__title {
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-weight: 700;
      font-size: 1.05rem;
      color: var(--ink);
      margin-bottom: 6px;
    }
    .announce__text { color: var(--ink-soft); font-size: .92rem; line-height: 1.65; margin: 0; }

    .btn-cta {
      display: inline-flex;
      align-items: center;
      gap: .5rem;
      background: var(--brand);
      color: #fff;
      border: 1px solid var(--brand);
      border-radius: 8px;
      padding: .7rem 1.25rem;
      font-size: .9rem;
      font-weight: 600;
      text-decoration: none;
      white-space: nowrap;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 8px 20px -12px rgba(11, 59, 111, .8);
    }
    .btn-cta:hover { background: var(--brand-600); color: #fff; transform: translateY(-1px); }

    /* ===== Cards ===== */
    .facil-card {
      height: 100%;
      display: flex;
      flex-direction: column;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 16px;
      padding: 40px 36px 36px;
      transition: border-color .25s, box-shadow .25s, transform .25s;
      box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
      position: relative;
      overflow: hidden;
    }
    .facil-card::before {
      content: "";
      position: absolute;
      inset: 0 0 auto 0;
      height: 3px;
      background: var(--accent, var(--brand));
      opacity: 0;
      transition: opacity .25s;
    }
    .facil-card:hover {
      border-color: #cbd5e1;
      box-shadow: 0 18px 48px -28px rgba(15, 23, 42, .45);
      transform: translateY(-3px);
    }
    .facil-card:hover::before { opacity: 1; }

    .facil-card__badge {
      display: inline-flex;
      align-items: center;
      gap: .45rem;
      font-size: .72rem;
      font-weight: 700;
      letter-spacing: .1em;
      text-transform: uppercase;
      color: var(--accent, var(--brand));
      background: var(--accent-tint, var(--brand-tint));
      border-radius: 6px;
      padding: .35rem .65rem;
      margin-bottom: 22px;
      align-self: flex-start;
    }

    .facil-card__icon {
      width: 56px; height: 56px;
      display: grid; place-items: center;
      border-radius: 12px;
      background: var(--accent-tint, var(--brand-tint));
      color: var(--accent, var(--brand));
      font-size: 1.55rem;
      margin-bottom: 22px;
    }

    .facil-card h3 {
      font-family: 'Source Serif 4', Georgia, serif;
      font-weight: 700;
      font-size: 1.4rem;
      color: var(--ink);
      margin-bottom: 12px;
    }
    .facil-card p {
      color: var(--ink-soft);
      font-size: .94rem;
      line-height: 1.7;
      margin-bottom: 28px;
      flex-grow: 1;
    }

    .btn-ghost {
      display: inline-flex;
      align-items: center;
      gap: .5rem;
      align-self: flex-start;
      border: 1px solid var(--line);
      border-radius: 8px;
      padding: .62rem 1.1rem;
      font-size: .875rem;
      font-weight: 600;
      color: var(--ink);
      background: #fff;
      text-decoration: none;
      transition: all .2s;
    }
    .btn-ghost i { transition: transform .2s; }
    .btn-ghost:hover {
      border-color: var(--accent, var(--brand));
      color: var(--accent, var(--brand));
      background: var(--accent-tint, var(--brand-tint));
    }
    .btn-ghost:hover i { transform: translateX(3px); }

    .facil-card--video { --accent: #b42318; --accent-tint: #fef3f2; }
    .facil-card--book  { --accent: #0f766e; --accent-tint: #ecfdf5; }

    .section-head { margin-bottom: 32px; }
    .section-head__eyebrow {
      font-size: .74rem;
      font-weight: 700;
      letter-spacing: .14em;
      text-transform: uppercase;
      color: var(--ink-soft);
      margin-bottom: 8px;
    }
    .section-head__title {
      font-family: 'Source Serif 4', Georgia, serif;
      font-weight: 700;
      font-size: 1.55rem;
      color: var(--ink);
      margin: 0;
    }

    @media (max-width: 767.98px) {
      .announce { grid-template-columns: 1fr; padding: 22px; }
      .announce__body { flex-direction: column; }
      .announce .btn-cta { width: 100%; justify-content: center; }
      .facil-card { padding: 30px 24px; }
      .page-title.light-background { padding: 64px 0 44px; }
    }
  </style>
</head>

<body class="index-page">

  <!-- ============ NAVBAR ============ -->
  <header id="header" class="header d-flex align-items-center fixed-top">
    <div class="header-container container-fluid container-xl position-relative d-flex align-items-center justify-content-between">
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
          <li><a href="program_fasilitasi.php" class="active">Program Fasilitasi P4M</a></li>
          <li><a href="berita.php">Berita</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
      <a class="btn-getstarted" href="login.php">Login</a>
    </div>
  </header>
  <!-- ============ END NAVBAR ============ -->

  <main class="main">

    <!-- Page Title -->
<div class="page-title light-background">
  <div class="container d-flex flex-column align-items-center text-center">
    <h2>Program Fasilitasi P4M</h2>
  </div>
</div>

    <section id="blog-posts" class="blog-posts section">
      <div class="container">

        <!-- PENGUMUMAN -->
        <div class="announce" data-aos="fade-up">
          <div class="announce__body">
            <div class="announce__icon" aria-hidden="true">
              <i class="bi bi-megaphone"></i>
            </div>
            <div>
              <div class="announce__label">Pengumuman Pendaftaran</div>
              <h5 class="announce__title">Pendaftaran Fasilitasi Semester Ganjil 2026/2027 Telah Dibuka</h5>
              <p class="announce__text">
                Program Fasilitasi Video Digital dan Buku ISBN dibuka untuk dosen dan tenaga kependidikan.
                Silakan pilih kategori di bawah untuk memulai pendaftaran.
              </p>
            </div>
          </div>
          <a href="login.php" class="btn-cta">
            <i class="bi bi-pencil-square"></i> Daftar Sekarang
          </a>
        </div>

        <!-- SECTION HEAD -->
        <div class="section-head" data-aos="fade-up">
          <div class="section-head__eyebrow">Kategori Fasilitasi</div>
          <h3 class="section-head__title">Pilih program yang sesuai</h3>
        </div>

        <!-- CARDS -->
        <div class="row gy-4">

          <!-- Video Digital -->
          <div class="col-lg-6" data-aos="fade-up" data-aos-delay="0">
            <article class="facil-card facil-card--video">
              <span class="facil-card__badge"><i class="bi bi-camera-video"></i> Media Pembelajaran</span>
              <div class="facil-card__icon"><i class="bi bi-camera-video-fill"></i></div>
              <h3>Video Digital</h3>
              <p>
                Fasilitasi produksi video pembelajaran, dokumenter, dan profil program studi.
                Karya dapat dipublikasikan melalui YouTube atau diserahkan dalam bentuk berkas video.
              </p>
              <a href="video_digital.php" class="btn-ghost">
                Lihat Selengkapnya <i class="bi bi-arrow-right"></i>
              </a>
            </article>
          </div>

          <!-- Buku ISBN -->
          <div class="col-lg-6" data-aos="fade-up" data-aos-delay="80">
            <article class="facil-card facil-card--book">
              <span class="facil-card__badge"><i class="bi bi-journal-bookmark"></i> Publikasi Ilmiah</span>
              <div class="facil-card__icon"><i class="bi bi-book-half"></i></div>
              <h3>Buku ISBN</h3>
              <p>
                Fasilitasi penerbitan buku ajar, monograf, dan buku referensi ber-ISBN
                bagi dosen serta tenaga kependidikan di lingkungan Politeknik Negeri Batam.
              </p>
              <a href="buku_isbn.php" class="btn-ghost">
                Lihat Selengkapnya <i class="bi bi-arrow-right"></i>
              </a>
            </article>
          </div>

        </div>

      </div>
    </section>

  </main>

  <!-- ============ FOOTER ============ -->
  <footer id="footer" class="footer">
    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.html" class="logo d-flex align-items-center">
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
            <li><a href="akreditasi.php">Perguruan Tinggi</a></li>
            <li><a href="akreditasi.php">Unit Kerja</a></li>
            <li><a href="akreditasi.php">Program Studi</a></li>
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