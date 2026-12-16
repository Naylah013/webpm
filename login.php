<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';

$error = "";
$usernameInput = "";

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak tersedia.");
}

mysqli_set_charset($koneksi, "utf8mb4");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usernameInput = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usernameInput === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {

        /*
        =========================================================
        1. AMBIL DATA AKUN
        =========================================================
        */

        $stmt = $koneksi->prepare("
            SELECT id_user, username, password, role
            FROM login
            WHERE username = ?
            LIMIT 1
        ");

        if (!$stmt) {
            error_log("Login prepare error: " . $koneksi->error);
            $error = "Terjadi kesalahan pada sistem. Silakan coba lagi.";
        } else {

            $stmt->bind_param("s", $usernameInput);

            if (!$stmt->execute()) {
                error_log("Login execute error: " . $stmt->error);
                $error = "Terjadi kesalahan pada sistem. Silakan coba lagi.";
                $stmt->close();

            } else {

                $result = $stmt->get_result();
                $user = $result ? $result->fetch_assoc() : null;

                $stmt->close();

                if (!$user) {
                    $error = "Username tidak ditemukan.";

                } elseif (!password_verify($password, $user['password'])) {
                    $error = "Password yang kamu masukkan salah.";

                } else {

                    $id_user = (int) $user['id_user'];
                    $db_username = $user['username'];
                    $role = strtolower(trim($user['role']));

                    $allowed_roles = [
                        'admin',
                        'dosen',
                        'reviewer'
                    ];

                    if (!in_array($role, $allowed_roles, true)) {
                        $error = "Role akun tidak dikenali. Hubungi administrator.";
                    }

                    /*
                    =========================================================
                    2. VALIDASI IDENTITAS REVIEWER
                    =========================================================
                    */

                    $id_reviewer = null;

                    if ($error === '' && $role === 'reviewer') {

                        $check = $koneksi->prepare("
                            SELECT id_reviewer
                            FROM reviewer
                            WHERE id_user = ?
                              AND status = 'Aktif'
                            LIMIT 1
                        ");

                        if (!$check) {
                            error_log("Reviewer prepare error: " . $koneksi->error);
                            $error = "Terjadi kesalahan saat memeriksa akun reviewer.";

                        } else {

                            $check->bind_param("i", $id_user);

                            if (!$check->execute()) {
                                error_log("Reviewer execute error: " . $check->error);
                                $error = "Gagal memeriksa data reviewer.";

                            } else {

                                $check->bind_result($id_reviewer_db);

                                if ($check->fetch()) {
                                    $id_reviewer = (int) $id_reviewer_db;
                                } else {
                                    $error = "Akun reviewer belum terdaftar atau sedang nonaktif.";
                                }
                            }

                            $check->close();
                        }
                    }

                    /*
                    =========================================================
                    3. SIMPAN SESSION LOGIN
                    =========================================================
                    */

                    if ($error === '') {

                        session_regenerate_id(true);

                        // Bersihkan session autentikasi sebelumnya.
                        unset(
                            $_SESSION['id_user'],
                            $_SESSION['id_reviewer'],
                            $_SESSION['username'],
                            $_SESSION['role'],
                            $_SESSION['login']
                        );

                        $_SESSION['id_user'] = $id_user;
                        $_SESSION['username'] = $db_username;
                        $_SESSION['login'] = true;
                        $_SESSION['role'] = $role;

                        // Simpan identitas reviewer secara khusus.
                        if ($role === 'reviewer') {
                            $_SESSION['id_reviewer'] = $id_reviewer;
                        }

                        /*
                        =========================================================
                        4. REDIRECT BERDASARKAN ROLE
                        =========================================================
                        */

                        switch ($role) {

                            case 'admin':
                                header("Location: admin/dashboard.php");
                                exit;

                            case 'dosen':
                                header("Location: dosen/index.php");
                                exit;

                            case 'reviewer':
                                header("Location: reviewer/index.php");
                                exit;
                        }
                    }
                }
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Login — P4M Politeknik Negeri Batam</title>
  <meta name="description" content="Halaman login admin, dosen, dan reviewer P4M Politeknik Negeri Batam.">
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

  <style>
    :root {
      --ink: #0f172a;
      --ink-soft: #475569;
      --line: #e2e8f0;
      --brand: #0b3b6f;
      --brand-600: #114f8f;
      --brand-tint: #eef4fb;
    }

    body.login-page {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      color: var(--ink);
      background: #f8fafc;
      -webkit-font-smoothing: antialiased;
    }

    h1,
    h2,
    h3,
    .serif {
      font-family: 'Source Serif 4', Georgia, serif;
      letter-spacing: -0.01em;
    }

    /* ===== LOGIN SECTION ===== */
    .login-section {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 120px 20px 80px;
      background:
        radial-gradient(circle at 20% 10%, #eef4fb 0%, transparent 45%),
        radial-gradient(circle at 80% 90%, #ecfdf5 0%, transparent 45%),
        #f8fafc;
    }

    .login-card {
      width: 100%;
      max-width: 440px;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 18px;
      padding: 44px 40px 36px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 24px 60px -32px rgba(15, 23, 42, .35);
    }

    .login-card__head {
      text-align: center;
      margin-bottom: 32px;
    }

    .login-card__logo {
      width: 72px;
      height: auto;
      margin: 0 auto 20px;
      display: block;
    }

    .login-card__eyebrow {
      font-size: .72rem;
      font-weight: 700;
      letter-spacing: .14em;
      text-transform: uppercase;
      color: var(--ink-soft);
      margin-bottom: 8px;
    }

    .login-card__title {
      font-family: 'Source Serif 4', Georgia, serif;
      font-size: 1.6rem;
      font-weight: 700;
      color: var(--ink);
      margin: 0 0 8px;
      letter-spacing: -0.01em;
    }

    .login-card__subtitle {
      font-size: .875rem;
      color: var(--ink-soft);
      margin: 0;
      line-height: 1.6;
    }

    /* ===== FORM ===== */
    .form-group {
      margin-bottom: 18px;
      text-align: left;
    }

    .form-group label {
      display: block;
      font-size: .82rem;
      font-weight: 600;
      color: var(--ink);
      margin-bottom: .45rem;
    }

    .input-wrapper {
      position: relative;
      display: flex;
      align-items: center;
    }

    .input-wrapper .input-icon {
      position: absolute;
      left: 14px;
      color: #94a3b8;
      font-size: 1rem;
      pointer-events: none;
      transition: color .2s;
    }

    .input-wrapper .form-control {
      width: 100%;
      padding: .72rem .95rem .72rem 2.6rem;
      border: 1px solid var(--line);
      border-radius: 8px;
      font-size: .9rem;
      color: var(--ink);
      background: #fff;
      transition: border-color .2s, box-shadow .2s;
    }

    .input-wrapper .form-control:focus {
      outline: none;
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(11, 59, 111, .1);
    }

    .input-wrapper .form-control:focus~.input-icon,
    .input-wrapper:focus-within .input-icon {
      color: var(--brand);
    }

    .input-wrapper .form-control::placeholder {
      color: #94a3b8;
    }

    /* Password toggle */
    .input-wrapper.has-toggle .form-control {
      padding-right: 3rem;
    }

    .toggle-password {
      position: absolute;
      right: 6px;
      top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      width: 36px;
      height: 36px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 6px;
      color: #94a3b8;
      cursor: pointer;
      transition: background .2s, color .2s;
    }

    .toggle-password:hover {
      background: #f1f5f9;
      color: var(--brand);
    }

    .toggle-password:focus-visible {
      outline: 2px solid var(--brand);
      outline-offset: 2px;
    }

    /* ===== SUBMIT ===== */
    .btn-login {
      width: 100%;
      padding: .85rem 1rem;
      margin-top: 8px;
      border: 1px solid var(--brand);
      border-radius: 8px;
      background: var(--brand);
      color: #fff;
      font-size: .92rem;
      font-weight: 600;
      letter-spacing: .01em;
      cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 10px 24px -14px rgba(11, 59, 111, .9);
    }

    .btn-login:hover {
      background: var(--brand-600);
      transform: translateY(-1px);
      box-shadow: 0 14px 28px -14px rgba(11, 59, 111, .9);
    }

    .btn-login:active {
      transform: translateY(0);
    }

    /* ===== FOOT NOTE ===== */
    .login-card__foot {
      text-align: center;
      font-size: .78rem;
      color: #94a3b8;
      margin-top: 24px;
      padding-top: 20px;
      border-top: 1px solid var(--line);
      line-height: 1.6;
    }

    .login-card__foot a {
      color: var(--brand);
      text-decoration: none;
      font-weight: 600;
    }

    .login-card__foot a:hover {
      text-decoration: underline;
    }

    @media (max-width: 480px) {
      .login-card {
        padding: 32px 24px 28px;
        border-radius: 14px;
      }

      .login-section {
        padding: 100px 16px 60px;
      }
    }
  </style>
</head>

<body class="login-page">

  <!-- NAVBAR (sama seperti sebelumnya) -->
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
            <a href=""><span>Layanan</span><i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="https://e-kuesioner.polibatam.ac.id/polibatam">Kuesioner Kepuasan Layanan</a></li>
              <li><a href="standar_layanan.php">Standar Layanan Polibatam</a></li>
              <li><a href="layanan_pedadogik.php">Layanan Pedadogik</a></li>
            </ul>
          </li>
          <li><a href="akreditasi.php">Akreditasi</a></li>
          <li><a href="program_fasilitasi.php">Program Fasilitasi P4M</a></li>
          <li><a href="berita.php">Berita</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
      <a class="btn-getstarted" href="login.php">Login</a>

    </div>
  </header>

  <main class="main">

    <section class="login-section">
      <div class="login-card" data-aos="fade-up">

        <div class="login-card__head">
          <img src="assets/img/logo/polibatam.svg" alt="Logo Polibatam" class="login-card__logo">
          <h2 class="login-card__title">Masuk ke Akun Anda</h2>
          <p class="login-card__subtitle">Khusus admin, dosen, dan reviewer<br></p>
        </div>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert" style="font-size:.88rem; border-radius:8px;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <form method="post" novalidate>

          <div class="form-group">
            <label for="username">Username</label>
            <div class="input-wrapper">
              <i class="bi bi-person input-icon"></i>
              <input type="text" class="form-control" name="username" id="username"
                placeholder="Masukkan username" required autocomplete="username">
            </div>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper has-toggle">
              <i class="bi bi-lock input-icon"></i>
              <input type="password" class="form-control" name="password" id="password"
                placeholder="Masukkan password" required autocomplete="current-password">
              <button type="button" class="toggle-password" id="togglePassword"
                aria-label="Tampilkan password" aria-controls="password" aria-pressed="false">
                <i class="bi bi-eye" id="toggleIcon"></i>
              </button>
            </div>
          </div>

          <button type="submit" name="submit" class="btn-login">
            Masuk
          </button>
        </form>

      </div>
    </section>

  </main>

  <!-- FOOTER (sama seperti sebelumnya) -->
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
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/js/main.js"></script>

  <script>
    // Show / Hide password
    (function() {
      const toggleBtn = document.getElementById('togglePassword');
      const toggleIcon = document.getElementById('toggleIcon');
      const passwordInput = document.getElementById('password');

      if (!toggleBtn || !passwordInput) return;

      toggleBtn.addEventListener('click', function() {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';

        // Ganti ikon
        toggleIcon.classList.toggle('bi-eye', !isPassword);
        toggleIcon.classList.toggle('bi-eye-slash', isPassword);

        // Accessibility
        toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
        toggleBtn.setAttribute('aria-pressed', String(isPassword));

        // Fokus balik ke input biar user bisa langsung lanjut ngetik
        passwordInput.focus();
      });
    })();
  </script>

</body>

</html>