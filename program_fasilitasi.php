
<?php
require_once __DIR__ . '/koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function tanggalIndonesia($tanggal) {
    if (!$tanggal) return '-';

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    $time = strtotime($tanggal);

    return date('j', $time) . ' ' .
        $bulan[(int)date('n', $time)] . ' ' .
        date('Y', $time);
}

// Ambil pengumuman yang sudah diterbitkan dan belum diarsipkan
$sql = "
    SELECT *
    FROM pengumuman_fasilitasi
    WHERE status IN ('dipublikasikan', 'ditutup')
      AND tanggal_publikasi IS NOT NULL
      AND tanggal_publikasi <= NOW()
    ORDER BY tanggal_publikasi DESC, id DESC
";

$result = mysqli_query($koneksi, $sql);
$pengumuman = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Pisahkan berdasarkan kategori
$pengumuman_video = [];
$pengumuman_buku = [];

foreach ($pengumuman as $item) {

    if ($item['kategori'] === 'Video Digital' ||
        $item['kategori'] === 'Semua') {
        $pengumuman_video[] = $item;
    }

    if ($item['kategori'] === 'Buku ISBN' ||
        $item['kategori'] === 'Semua') {
        $pengumuman_buku[] = $item;
    }
}

// Fungsi menentukan status periode
function statusPendaftaran($item) {
    $today = date('Y-m-d');

    if ($item['status'] === 'ditutup' ||
        $today > $item['tanggal_selesai']) {
        return 'ditutup';
    }

    if ($today < $item['tanggal_mulai']) {
        return 'belum_dibuka';
    }

    return 'dibuka';
}

// Tentukan pengumuman terbaru untuk banner
$pengumuman_utama = null;

foreach ($pengumuman as $item) {
    if (statusPendaftaran($item) !== 'ditutup') {
        $pengumuman_utama = $item;
        break;
    }
}

// Jika tidak ada pengumuman aktif, gunakan pengumuman terbaru
if (!$pengumuman_utama && !empty($pengumuman)) {
    $pengumuman_utama = $pengumuman[0];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Program Fasilitasi — P4M Politeknik Negeri Batam</title>

    <meta name="description"
          content="Program Fasilitasi P4M Politeknik Negeri Batam: fasilitasi Video Digital dan Buku ISBN.">

    <link href="assets/img/logo/polibatam.svg" rel="icon">
    <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap"
          rel="stylesheet">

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
            --brand-tint: #eef4fb;
            --teal: #0f766e;
            --teal-tint: #ecfdf5;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            background: #fff;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, .serif {
            font-family: 'Source Serif 4', Georgia, serif;
        }

        .page-title.light-background {
            background: linear-gradient(180deg, #f8fafc, #fff);
            border-bottom: 1px solid var(--line);
            padding: 84px 0 56px;
            margin-top: 72px;
        }

        .page-title h2 {
            font-weight: 700;
            font-size: clamp(1.9rem, 3.2vw, 2.6rem);
            color: var(--ink);
        }

        .blog-posts {
            padding: 56px 0 96px;
        }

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
            box-shadow: 0 12px 32px -18px rgba(15,23,42,.25);
            margin-bottom: 56px;
        }

        .announce__body {
            display: flex;
            gap: 18px;
            align-items: flex-start;
        }

        .announce__icon {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: var(--brand-tint);
            color: var(--brand);
            font-size: 1.35rem;
        }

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
        }

        .announce__text {
            color: var(--ink-soft);
            font-size: .92rem;
            line-height: 1.65;
            margin: 0;
        }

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
        }

        .btn-cta:hover {
            background: var(--brand-600);
            color: #fff;
        }

        .section-head {
            margin-bottom: 32px;
        }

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
        }

        .facil-card {
            height: 100%;
            display: flex;
            flex-direction: column;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 40px 36px 36px;
            transition: .25s;
            box-shadow: 0 1px 2px rgba(15,23,42,.03);
        }

        .facil-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 18px 48px -28px rgba(15,23,42,.45);
            transform: translateY(-3px);
        }

        .facil-card__badge {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--accent);
            background: var(--accent-tint);
            border-radius: 6px;
            padding: .35rem .65rem;
            margin-bottom: 22px;
            align-self: flex-start;
        }

        .facil-card__icon {
            width: 56px;
            height: 56px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: var(--accent-tint);
            color: var(--accent);
            font-size: 1.55rem;
            margin-bottom: 22px;
        }

        .facil-card h3 {
            font-weight: 700;
            font-size: 1.4rem;
            color: var(--ink);
            margin-bottom: 12px;
        }

        .facil-card p {
            color: var(--ink-soft);
            font-size: .94rem;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .facil-card--video {
            --accent: #b42318;
            --accent-tint: #fef3f2;
        }

        .facil-card--book {
            --accent: #0f766e;
            --accent-tint: #ecfdf5;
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
        }

        .btn-ghost:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: var(--accent-tint);
        }

        .announcement-item {
            padding: 15px 0;
            border-bottom: 1px solid var(--line);
        }

        .announcement-item:last-child {
            border-bottom: 0;
        }

        .announcement-item h5 {
            font-size: .98rem;
            font-weight: 700;
        }

        .status-label {
            display: inline-block;
            font-size: .75rem;
            font-weight: 700;
            border-radius: 20px;
            padding: 5px 10px;
        }

        .status-open {
            background: #dcfce7;
            color: #166534;
        }

        .status-closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-wait {
            background: #fef3c7;
            color: #92400e;
        }

        @media(max-width:767.98px) {
            .announce {
                grid-template-columns: 1fr;
                padding: 22px;
            }

            .announce__body {
                flex-direction: column;
            }

            .announce .btn-cta {
                width: 100%;
                justify-content: center;
            }

            .facil-card {
                padding: 30px 24px;
            }
        }
    </style>
</head>

<body class="index-page">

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
                    <a href="#">
                        <span>Layanan</span>
                        <i class="bi bi-chevron-down toggle-dropdown"></i>
                    </a>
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

<main class="main">

    <div class="page-title light-background">
        <div class="container d-flex flex-column align-items-center text-center">
            <h2>Program Fasilitasi P4M</h2>
        </div>
    </div>

    <section class="blog-posts section">
        <div class="container">

            <!-- PENGUMUMAN UTAMA DARI DATABASE -->
            <div class="announce" data-aos="fade-up">

                <div class="announce__body">
                    <div class="announce__icon">
                        <i class="bi bi-megaphone"></i>
                    </div>

                    <div>
                        <div class="announce__label">Pengumuman Pendaftaran</div>

                        <?php if ($pengumuman_utama): ?>

                            <h5 class="announce__title">
                                <?php echo e($pengumuman_utama['judul']); ?>
                            </h5>

                            <p class="announce__text">
                                <?php echo nl2br(e($pengumuman_utama['deskripsi'])); ?>
                            </p>

                            <small class="text-muted d-block mt-2">
                                Periode:
                                <?php echo tanggalIndonesia($pengumuman_utama['tanggal_mulai']); ?>
                                -
                                <?php echo tanggalIndonesia($pengumuman_utama['tanggal_selesai']); ?>
                            </small>

                        <?php else: ?>

                            <h5 class="announce__title">
                                Belum Ada Pengumuman Pendaftaran
                            </h5>

                            <p class="announce__text">
                                Informasi program fasilitasi akan ditampilkan
                                setelah P4M menerbitkan pengumuman.
                            </p>

                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($pengumuman_utama): ?>
                    <?php $status_utama = statusPendaftaran($pengumuman_utama); ?>

                    <?php if ($status_utama === 'dibuka'): ?>
                        <span class="status-label status-open">
                            Pendaftaran Dibuka
                        </span>
                    <?php elseif ($status_utama === 'belum_dibuka'): ?>
                        <span class="status-label status-wait">
                            Segera Dibuka
                        </span>
                    <?php else: ?>
                        <span class="status-label status-closed">
                            Pendaftaran Ditutup
                        </span>
                    <?php endif; ?>
                <?php endif; ?>

            </div>

            <!-- DAFTAR PENGUMUMAN -->
            <div class="section-head" data-aos="fade-up">
                <div class="section-head__eyebrow">Informasi Program</div>
                <h3 class="section-head__title">Pengumuman Fasilitasi Terbaru</h3>
            </div>

            <div class="row mb-5" data-aos="fade-up">
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">

                            <?php if (!empty($pengumuman)): ?>

                                <?php foreach ($pengumuman as $item): ?>
                                    <?php $status = statusPendaftaran($item); ?>

                                    <div class="announcement-item">

                                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                                            <div>
                                                <h5><?php echo e($item['judul']); ?></h5>

                                                <span class="badge bg-primary mb-2">
                                                    <?php echo e($item['kategori']); ?>
                                                </span>

                                                <p class="text-muted mb-1">
                                                    <?php echo nl2br(e($item['deskripsi'])); ?>
                                                </p>

                                                <small class="text-muted">
                                                    Periode pendaftaran:
                                                    <?php echo tanggalIndonesia($item['tanggal_mulai']); ?>
                                                    -
                                                    <?php echo tanggalIndonesia($item['tanggal_selesai']); ?>
                                                </small>

                                                <?php if (!empty($item['persyaratan'])): ?>
                                                    <details class="mt-2">
                                                        <summary class="text-primary" style="cursor:pointer">
                                                            Lihat persyaratan
                                                        </summary>

                                                        <p class="mt-2 text-muted">
                                                            <?php echo nl2br(e($item['persyaratan'])); ?>
                                                        </p>
                                                    </details>
                                                <?php endif; ?>
                                            </div>

                                            <div>
                                                <?php if ($status === 'dibuka'): ?>
                                                    <span class="status-label status-open">
                                                        Dibuka
                                                    </span>
                                                <?php elseif ($status === 'belum_dibuka'): ?>
                                                    <span class="status-label status-wait">
                                                        Belum Dibuka
                                                    </span>
                                                <?php else: ?>
                                                    <span class="status-label status-closed">
                                                        Ditutup
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <div class="text-center py-5">
                                    <i class="bi bi-megaphone fs-1 text-muted"></i>
                                    <h5 class="mt-3">Belum Ada Pengumuman</h5>
                                    <p class="text-muted mb-0">
                                        Silakan kunjungi kembali halaman ini
                                        untuk mendapatkan informasi program fasilitasi terbaru.
                                    </p>
                                </div>

                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>

            <!-- KATEGORI FASILITASI -->
            <div class="section-head" data-aos="fade-up">
                <div class="section-head__eyebrow">Kategori Fasilitasi</div>
                <h3 class="section-head__title">Pilih Program yang Sesuai</h3>
            </div>

            <div class="row gy-4">

                <!-- VIDEO DIGITAL -->
                <div class="col-lg-6" data-aos="fade-up">
                    <article class="facil-card facil-card--video">

                        <span class="facil-card__badge">
                            <i class="bi bi-camera-video"></i>
                            Media Pembelajaran
                        </span>

                        <div class="facil-card__icon">
                            <i class="bi bi-camera-video-fill"></i>
                        </div>

                        <h3>Video Digital</h3>

                        <p>
                            Fasilitasi produksi video pembelajaran, dokumenter,
                            dan profil program studi. Karya dapat dipublikasikan
                            melalui YouTube atau diserahkan dalam bentuk berkas video.
                        </p>

                        <a href="video_digital.php" class="btn-ghost">
                            Lihat Selengkapnya
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    </article>
                </div>

                <!-- BUKU ISBN -->
                <div class="col-lg-6" data-aos="fade-up" data-aos-delay="80">
                    <article class="facil-card facil-card--book">

                        <span class="facil-card__badge">
                            <i class="bi bi-journal-bookmark"></i>
                            Publikasi Ilmiah
                        </span>

                        <div class="facil-card__icon">
                            <i class="bi bi-book-half"></i>
                        </div>

                        <h3>Buku ISBN</h3>

                        <p>
                            Fasilitasi penerbitan buku ajar, monograf,
                            dan buku referensi ber-ISBN bagi dosen serta
                            tenaga kependidikan di lingkungan Politeknik Negeri Batam.
                        </p>

                        <a href="buku_isbn.php" class="btn-ghost">
                            Lihat Selengkapnya
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    </article>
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
                    <p>Lantai 3 Gedung Utama Jalan Ahmad Yani, Tlk. Tering Kec. Batam Kota 29461</p>
                    <p class="mt-3"><strong>Nomor:</strong> +62 778 469856 469860 ext. 1036</p>
                    <p><strong>Email:</strong> p4m@polibatam.ac.id</p>
                </div>

                <div class="social-links d-flex mt-4">
                    <a href="https://www.youtube.com/@penjaminanmutupoliteknikne6754">
                        <i class="bi bi-youtube"></i>
                    </a>
                    <a href="https://www.polibatam.ac.id/">
                        <i class="bi bi-globe"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 footer-links">
                <h4>Tautan</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="index.php#features">Aplikasi</a></li>
                    <li><a href="akreditasi.php">Akreditasi</a></li>
                    <li><a href="program_fasilitasi.php">Program Fasilitasi P4M</a></li>
                    <li><a href="berita.php">Berita</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-3 footer-links">
                <h4>Layanan</h4>
                <ul>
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
        <p>
            <strong class="px-1 sitename">
                Made By Pusat Penjaminan Mutu dan Pengembangan Pembelajaran
            </strong>
        </p>
    </div>

</footer>

<a href="#" id="scroll-top"
   class="scroll-top d-flex align-items-center justify-content-center">
    <i class="bi bi-arrow-up-short"></i>
</a>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/aos/aos.js"></script>
<script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>
