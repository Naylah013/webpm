<?php
include "koneksi.php";

// Ambil data urut terbaru & grup per lembaga
$query_baru = "
    SELECT ap.*, l.nama_lembaga 
    FROM akreditasi_perguruan ap 
    JOIN lembaga l ON ap.id_lembaga = l.id_lembaga
    ORDER BY ap.tanggal_berakhir DESC
";
$result_baru = mysqli_query($koneksi, $query_baru);

$data_per_lembaga = [];
while ($row = mysqli_fetch_assoc($result_baru)) {
    $id_lembaga = $row['id_lembaga'];
    if (!isset($data_per_lembaga[$id_lembaga])) {
        $data_per_lembaga[$id_lembaga] = [
            'id_lembaga'       => $id_lembaga,
            'peringkat'        => $row['peringkat'],
            'nama_lembaga'     => $row['nama_lembaga'],
            'tanggal_mulai'    => $row['tanggal_mulai'],
            'tanggal_berakhir' => $row['tanggal_berakhir'],
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Akreditasi Perguruan Tinggi - P4M Polibatam</title>
  <link href="assets/img/logo/polibatam.svg" rel="icon">
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Inter:wght@100;200;300;400;500;600;700;800;900&family=Nunito:ital,wght@0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">

  <style>
    body { background-color: #f8f9fa; }
    .modern-card {
      background: #fff;
      border-radius: 16px;
      border: 1px solid #e9ecef;
      box-shadow: 0 8px 25px rgba(0,0,0,0.04);
      overflow: hidden;
    }
    .modern-card .card-header {
      background: #fff;
      border-bottom: 1px solid #e9ecef;
      padding: 20px 25px;
    }
    .table-custom {
      vertical-align: middle;
      margin-bottom: 0;
      border-color: #edf2f7;
    }
    .table-custom thead th {
      background-color: #f8fafc;
      color: #475569;
      font-weight: 600;
      border-bottom: 1px solid #e2e8f0;
      padding: 16px 20px;
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: center;
    }
    .table-custom tbody td {
      padding: 16px 20px;
      border-bottom: 1px solid #edf2f7;
      color: #334155;
      vertical-align: middle;
      font-size: 14px;
    }
    .table-custom tbody tr:hover { background-color: #f8fbff; }
    .predikat-text { font-weight: 600; color: #1e293b; }
  </style>
</head>

<body class="service-details-page">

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
          <li class="dropdown">
            <a href=""><span>Program Fasilitasi P4M</span><i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
                <li><a href="buku_isbn.php">Buku ISBN</a></li>
                <li><a href="video_digital.php">Video Digital</a></li>
            </ul>
          </li>
          <li><a href="berita.php">Berita</a></li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
      <a class="btn-getstarted" href="login.php">Login</a>
    </div>
  </header>

  <main class="main">
    <div class="page-title light-background" style="margin-top: 65px; padding-top: 80px; padding-bottom: 5px;">
      <div class="container">
        <div class="container section-title" data-aos="fade-up">
          <h2>Akreditasi Perguruan Tinggi</h2>
          <p>Halaman ini menyediakan data Akreditasi Politeknik Negeri Batam.</p>
        </div>
      </div>
    </div>

    <section id="service-details" class="service-details section">
      <div class="container" data-aos="fade-up">

        <div class="mb-4">
          <a href="akreditasi.php" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Menu Akreditasi
          </a>
        </div>

        <div class="modern-card">
          <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
              <h6 class="fw-bold mb-1">Daftar Perguruan Tinggi</h6>
              <p class="text-muted small mb-0">Hanya menampilkan data akreditasi terbaru yang masih aktif</p>
            </div>
            <input type="text" id="search-input" class="form-control form-control-sm"
                   placeholder="Cari lembaga..." style="width: 250px; border-radius: 20px;"
                   onkeyup="searchTable()">
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-custom table-hover" id="tabelPerguruan">
                <thead>
                  <tr>
                    <th width="5%">No</th>
                    <th width="20%">Peringkat</th>
                    <th width="25%">Lembaga</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Berakhir</th>
                    <th width="15%">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($data_per_lembaga)): ?>
                    <?php $id = 1; foreach ($data_per_lembaga as $lembaga): ?>
                      <tr class="perguruan-row">
                        <td class="text-center"><?= $id++ ?></td>
                        <td class="text-center">
                          <span class="predikat-text"><?= htmlspecialchars($lembaga['peringkat']) ?></span>
                        </td>
                        <td>
                          <div class="fw-bold text-dark"><?= htmlspecialchars($lembaga['nama_lembaga']) ?></div>
                        </td>
                        <td class="text-center"><?= date('d M Y', strtotime($lembaga['tanggal_mulai'])) ?></td>
                        <td class="text-center"><?= date('d M Y', strtotime($lembaga['tanggal_berakhir'])) ?></td>
                        <td class="text-center">
                          <a href="akre_perguruan_detail.php?id=<?= $lembaga['id_lembaga'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            Detail
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="6" class="text-center py-5">
                        <div class="text-muted mb-2"><i class="bi bi-folder-x fs-1"></i></div>
                        <h6 class="fw-bold text-dark">Belum Ada Data</h6>
                        <p class="small text-muted mb-0">Data akreditasi perguruan tinggi belum diisi.</p>
                      </td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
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
            <li><a href="buku_isbn.php">Program Fasilitasi P4M</a></li>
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
            <li><a href="buku_isbn.php">Buku ISBN</a></li>
            <li><a href="video_digital.php">Video Digital</a></li>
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
    function searchTable() {
      const q = document.getElementById('search-input').value.toLowerCase();
      document.querySelectorAll('.perguruan-row').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
      });
    }
  </script>
</body>
</html>