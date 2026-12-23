
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

// =========================================================
// LOGOUT
// =========================================================
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    session_unset();
    session_destroy();

    header("Location: ../login.php?status=logout");
    exit;
}

// =========================================================
// HALAMAN AKTIF
// =========================================================
$currentPage = basename($_SERVER['PHP_SELF']);

// Daftar halaman dalam Kelola Program
$programPages = [
    'panduan.php',
    'pengumuman.php',
    'kelola_form_pendaftaran.php',
    'kelola_form_penilaian.php',
    'verifikasi_buku.php',
    'verifikasi_video.php',
    'buku_isbn.php',
    'video_digital.php',
    'publish_fasilitasi.php',
    'manajemen_reviewer.php'
];

$isProgramOpen = in_array($currentPage, $programPages, true);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">

    <title>Dashboard - P4M Polibatam</title>

    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet">

    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>

        /* =====================================================
           LOGO
        ===================================================== */

        .logo-image {
            height: 40px;
            width: auto;
            object-fit: contain;
        }


        /* =====================================================
           LOGOUT
        ===================================================== */

        .logout-btn {
            text-decoration: none;
            color: #333;
            font-size: 14px;
            font-weight: 500;

            display: flex;
            align-items: center;

            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            color: #dc3545;
        }

        .logout-btn i {
            font-size: 16px;
            margin-right: 6px;
        }


        /* =====================================================
           DROPDOWN NAVLINK
           Mempertahankan layout bawaan template
        ===================================================== */

        .sidebar .nav-link.dropdown-toggle {
            display: flex;
            align-items: center;
            white-space: nowrap;
            gap: 6px;
            padding-right: 12px !important;
        }

        .sidebar .nav-link.dropdown-toggle i {
            margin-right: 4px;
        }

        /* Panah dropdown */
        .sidebar .nav-link.dropdown-toggle::after {
            content: "" !important;
            display: inline-block !important;
            position: static !important;

            width: 0 !important;
            height: 0 !important;

            margin-left: auto !important;
            margin-top: 3px !important;

            border-top: 6px solid currentColor !important;
            border-right: 5px solid transparent !important;
            border-bottom: 0 !important;
            border-left: 5px solid transparent !important;

            transform: none !important;
            vertical-align: middle !important;
            font-family: initial !important;
            opacity: 1 !important;
        }


        /* =====================================================
           KELOLA PROGRAM
        ===================================================== */

        .program-dropdown {
            padding: 8px 0 !important;
            min-width: 230px;
        }

        .program-dropdown .dropdown-item {
            padding: 8px 18px;
            font-size: 14px;
            color: #333;

            display: flex;
            align-items: center;

            transition: all 0.2s ease;
        }

        .program-dropdown .dropdown-item i {
            width: 22px;
            font-size: 14px;
            margin-right: 8px;
            text-align: center;
        }

        .program-dropdown .dropdown-item:hover {
            background-color: #eaf7fc;
            color: #4AC4F3;
            padding-left: 22px;
        }

        .program-dropdown .dropdown-item.active {
            background-color: #eaf7fc;
            color: #4AC4F3;
            font-weight: 600;
        }


        /* =====================================================
           JUDUL KELOMPOK
        ===================================================== */

        .program-section-title {
            padding: 12px 24px 5px;
            margin: 0;

            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.8px;

            color: #9299a1;
            text-transform: uppercase;
        }


        /* =====================================================
           GARIS PEMISAH
        ===================================================== */

        .program-divider {
            height: 1px;
            background-color: #d9dee3;
            margin: 8px 12px;
        }


        /* =====================================================
           DROPDOWN AKTIF
        ===================================================== */

        .sidebar .nav-item.dropdown.show > .dropdown-menu {
            display: block;
        }

        .sidebar .dropdown-menu {
            z-index: 1050;
        }


        /* =====================================================
           SWEETALERT2
        ===================================================== */

        .swal2-popup {
            border-radius: 15px !important;
            font-family: 'Heebo', sans-serif !important;
            padding: 25px !important;
        }

        .swal2-title {
            color: #343a40 !important;
            font-size: 21px !important;
            font-weight: 700 !important;
        }

        .swal2-html-container {
            color: #6c757d !important;
            font-size: 14px !important;
        }

        .swal2-confirm,
        .swal2-cancel {
            border-radius: 8px !important;
            padding: 10px 20px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
        }

    </style>

</head>


<body>

<div class="container-xxl position-relative bg-white d-flex p-0">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <div class="sidebar pe-4 pb-3 bg-light">

        <nav class="navbar bg-light navbar-light">


            <!-- LOGO -->

            <a href="dashboard.php" class="navbar-brand mx-4 mb-3">

                <span style="font-size: 24px; font-weight: bold; color: #4AC4F3;">

                    <img
                        src="../assets/img/logo/polibatam.svg"
                        alt="Logo Polibatam"
                        class="logo-image"
                    >

                    Polibatam

                </span>

            </a>


            <div class="navbar-nav w-100">


                <!-- =================================================
                     DASHBOARD
                ================================================== -->

                <a
                    href="dashboard.php"
                    class="nav-item nav-link <?= $currentPage === 'dashboard.php' ? 'active' : ''; ?>"
                >

                    <i class="fa fa-home me-2"></i>
                    Dashboard

                </a>


                <!-- =================================================
                     KELOLA LAYANAN
                ================================================== -->

                <div class="nav-item dropdown">

                    <a
                        href="#"
                        class="nav-link dropdown-toggle"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >

                        <i class="fa fa-cogs me-2"></i>
                        Kelola Layanan P4M

                    </a>


                    <div class="dropdown-menu bg-transparent border-0">

                        <a href="layanan.php" class="dropdown-item">
                            Menu Layanan
                        </a>

                        <a href="isi_layanan.php" class="dropdown-item">
                            Isi Layanan
                        </a>

                        <a href="pedadogik.php" class="dropdown-item">
                            Pedadogik
                        </a>

                        <a href="isi_pedadogik.php" class="dropdown-item">
                            Isi Pedadogik
                        </a>

                    </div>

                </div>


                <!-- =================================================
                     KELOLA DATA AKREDITASI
                ================================================== -->

                <div class="nav-item dropdown">

                    <a
                        href="#"
                        class="nav-link dropdown-toggle"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >

                        <i class="fa fa-user me-2"></i>
                        Kelola Data Akreditasi

                    </a>


                    <div class="dropdown-menu bg-transparent border-0">

                        <a href="unit.php" class="dropdown-item">
                            Unit Kerja
                        </a>

                        <a href="prodi.php" class="dropdown-item">
                            Program Studi
                        </a>

                        <a href="lembaga.php" class="dropdown-item">
                            Lembaga
                        </a>

                        <a href="jenis_akre.php" class="dropdown-item">
                            Jenis Akreditasi
                        </a>

                    </div>

                </div>


                <!-- =================================================
                     KELOLA STATUS AKREDITASI
                ================================================== -->

                <div class="nav-item dropdown">

                    <a
                        href="#"
                        class="nav-link dropdown-toggle"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >

                        <i class="fa fa-graduation-cap me-2"></i>
                        Kelola Status Akreditasi

                    </a>


                    <div class="dropdown-menu bg-transparent border-0">

                        <a href="akreditasi.php" class="dropdown-item">
                            Akreditasi
                        </a>

                        <a href="akre_perguruan.php" class="dropdown-item">
                            Perguruan Tinggi
                        </a>

                        <a href="akre_unit.php" class="dropdown-item">
                            Unit Kerja
                        </a>

                        <a href="akre_prodi.php" class="dropdown-item">
                            Program Studi
                        </a>

                    </div>

                </div>


                <!-- =================================================
                     KELOLA PROGRAM FASILITASI
                ================================================== -->

                <div class="nav-item dropdown <?= $isProgramOpen ? 'show' : ''; ?>">

                    <a
                        href="#"
                        class="nav-link dropdown-toggle <?= $isProgramOpen ? 'active' : ''; ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="<?= $isProgramOpen ? 'true' : 'false'; ?>"
                    >

                        <i class="fa fa-concierge-bell me-2"></i>
                        Kelola Program Fasilitasi

                    </a>


                    <div class="dropdown-menu bg-transparent border-0 program-dropdown <?= $isProgramOpen ? 'show' : ''; ?>">


                        <!-- PANDUAN PROGRAM -->

                        <a
                            href="panduan.php"
                            class="dropdown-item <?= $currentPage === 'panduan.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-book"></i>
                            Panduan Program

                        </a>


                        <!-- PENGUMUMAN -->

                        <a
                            href="pengumuman.php"
                            class="dropdown-item <?= $currentPage === 'pengumuman.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-bullhorn"></i>
                            Pengumuman

                        </a>


                        <!-- FORM PENDAFTARAN -->

                        <a
                            href="kelola_form_pendaftaran.php"
                            class="dropdown-item <?= $currentPage === 'kelola_form_pendaftaran.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-clipboard-list"></i>
                            Kelola Form Pendaftaran

                        </a>


                        <!-- FORM PENILAIAN -->

                        <a
                            href="kelola_form_penilaian.php"
                            class="dropdown-item <?= $currentPage === 'kelola_form_penilaian.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-file-signature"></i>
                            Kelola Form Penilaian

                        </a>


                        <!-- VERIFIKASI BUKU -->

                        <a
                            href="verifikasi_buku.php"
                            class="dropdown-item <?= $currentPage === 'verifikasi_buku.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-file-alt"></i>
                            Verifikasi Buku ISBN

                        </a>


                        <!-- VERIFIKASI VIDEO -->

                        <a
                            href="verifikasi_video.php"
                            class="dropdown-item <?= $currentPage === 'verifikasi_video.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-file-video"></i>
                            Verifikasi Video Digital

                        </a>


                        <!-- PEMISAH -->

                        <div class="program-divider"></div>


                        <!-- DATA KARYA -->

                        <p class="program-section-title">
                            Data Karya
                        </p>


                        <a
                            href="buku_isbn.php"
                            class="dropdown-item <?= $currentPage === 'buku_isbn.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-book"></i>
                            Buku ISBN

                        </a>


                        <a
                            href="video_digital.php"
                            class="dropdown-item <?= $currentPage === 'video_digital.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-video"></i>
                            Video Digital

                        </a>


                        <!-- PEMISAH -->

                        <div class="program-divider"></div>


                        <!-- PUBLISH FASILITASI -->

                        <a
                            href="publish_fasilitasi.php"
                            class="dropdown-item <?= $currentPage === 'publish_fasilitasi.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-upload"></i>
                            Hasil Fasilitasi

                        </a>


                        <!-- MANAJEMEN REVIEWER -->

                        <a
                            href="manajemen_reviewer.php"
                            class="dropdown-item <?= $currentPage === 'manajemen_reviewer.php' ? 'active' : ''; ?>"
                        >

                            <i class="fas fa-user-plus"></i>
                            Manajemen Reviewer

                        </a>


                    </div>

                </div>


                <!-- =================================================
                     KELOLA BERITA
                ================================================== -->

                <a
                    href="berita.php"
                    class="nav-item nav-link <?= $currentPage === 'berita.php' ? 'active' : ''; ?>"
                >

                    <i class="fa fa-clipboard-list me-2"></i>
                    Kelola Berita

                </a>


            </div>

        </nav>

    </div>

    <!-- SIDEBAR END -->


    <!-- =====================================================
         CONTENT START
    ====================================================== -->

    <div class="content">


        <!-- =================================================
             NAVBAR
        ================================================== -->

        <nav class="navbar navbar-expand bg-light navbar-light sticky-top px-4 py-2 shadow-sm">


            <!-- TOGGLE SIDEBAR -->

            <a href="#" class="sidebar-toggler flex-shrink-0">

                <i class="fa fa-bars"></i>

            </a>


            <!-- LOGOUT -->

            <div class="navbar-nav align-items-center ms-auto">

                <a
                    href="?logout=true"
                    class="logout-btn"
                    id="logoutButton"
                >

                    <i class="fa fa-sign-out-alt"></i>
                    Logout

                </a>

            </div>


        </nav>

        <!-- NAVBAR END -->


        <!-- =================================================
             SWEETALERT LOGOUT
        ================================================== -->

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const logoutButton = document.getElementById('logoutButton');

                if (!logoutButton) {
                    return;
                }

                logoutButton.addEventListener('click', function (event) {

                    event.preventDefault();

                    Swal.fire({

                        title: 'Logout?',
                        text: 'Apakah kamu yakin ingin keluar dari Dashboard P4M?',

                        icon: 'question',

                        showCancelButton: true,

                        confirmButtonText: 'Ya, Logout',
                        cancelButtonText: 'Batal',

                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',

                        reverseButtons: true,
                        focusCancel: true,

                        allowOutsideClick: false,
                        allowEscapeKey: true

                    }).then((result) => {

                        if (result.isConfirmed) {

                            window.location.href = logoutButton.href;

                        }

                    });

                });

            });
        </script>
