<?php
session_start();
require_once "../koneksi.php";
/** @var mysqli $koneksi */
/* =========================================================
   AUTENTIKASI REVIEWER
========================================================= */

if (
    empty($_SESSION['login']) ||
    empty($_SESSION['id_user']) ||
    ($_SESSION['role'] ?? '') !== 'reviewer'
) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

/* =========================================================
   AMBIL DATA REVIEWER
========================================================= */

$stmt = $koneksi->prepare("
    SELECT id_reviewer, nama, jurusan
    FROM reviewer
    WHERE id_user = ?
      AND status = 'Aktif'
    LIMIT 1
");

$stmt->bind_param("i", $id_user);
$stmt->execute();

$reviewer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$reviewer) {
    die("Data reviewer tidak ditemukan atau akun tidak aktif.");
}

$id_reviewer = (int) $reviewer['id_reviewer'];

/* =========================================================
   HELPER
========================================================= */

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tglIndo(string $iso): string
{
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $ts = strtotime($iso);

    if (!$ts) {
        return '-';
    }

    return date('d', $ts) . ' ' .
        $bulan[(int)date('n', $ts)] . ' ' .
        date('Y', $ts);
}

/* =========================================================
   DATA TUGAS
========================================================= */

$tugas = [];

/* =========================================================
   TUGAS BUKU ISBN
========================================================= */

$sqlBuku = "
    SELECT
        p.id_pengajuan,
        p.judul_naskah,
        p.nama_pengusul,
        p.jurusan_pengusul,
        COALESCE(
            NULLIF(v.jurusan_reviewer, ''),
            p.jurusan_pengusul
        ) AS jurusan_tugas,
        p.tanggal_pengajuan,
        COALESCE(pb.jumlah_selesai, 0) AS jumlah_selesai

    FROM verifikasi_buku_isbn v

    INNER JOIN pengajuan_buku_isbn p
        ON p.id_pengajuan = v.id_pengajuan

    LEFT JOIN (
        SELECT
            id_pengajuan,
            COUNT(DISTINCT jenis_isi) AS jumlah_selesai
        FROM penilaian_buku
        WHERE tahap_reviewer = 1
          AND keputusan IS NOT NULL
          AND status_penilaian IN ('dikirim', 'selesai')
        GROUP BY id_pengajuan
    ) pb
        ON pb.id_pengajuan = p.id_pengajuan

    WHERE v.id_reviewer = ?
      AND v.status_verifikasi = 'diterima'

    ORDER BY p.tanggal_pengajuan DESC
";

$stmtBuku = $koneksi->prepare($sqlBuku);

if (!$stmtBuku) {
    die("Query tugas buku gagal: " . e($koneksi->error));
}

$stmtBuku->bind_param("i", $id_reviewer);
$stmtBuku->execute();

$resultBuku = $stmtBuku->get_result();

while ($row = $resultBuku->fetch_assoc()) {

    $selesai = (int)$row['jumlah_selesai'] >= 2;

    $tugas[] = [
        'id'       => (int)$row['id_pengajuan'],
        'jenis'    => 'buku',
        'judul'    => $row['judul_naskah'],
        'pengusul' => $row['nama_pengusul'],
        'jurusan'  => $row['jurusan_tugas'] ?: '-',
        'tanggal'  => $row['tanggal_pengajuan'],
        'status'   => $selesai ? 'selesai' : 'menunggu'
    ];
}

$stmtBuku->close();

/* =========================================================
   TUGAS VIDEO DIGITAL
========================================================= */

$sqlVideo = "
    SELECT
        p.id_pengajuan,
        p.mata_kuliah,
        p.nama_pengusul,
        p.jurusan_pengusul,
        p.tanggal_pengajuan,
        CASE
            WHEN pv.keputusan IS NOT NULL
             AND pv.keputusan <> ''
            THEN 1
            ELSE 0
        END AS sudah_selesai

    FROM verifikasi_video_digital v

    INNER JOIN pengajuan_video_digital p
        ON p.id_pengajuan = v.id_pengajuan

    LEFT JOIN penilaian_video_digital pv
        ON pv.id_pengajuan = p.id_pengajuan

    WHERE v.id_reviewer = ?
      AND v.status_verifikasi = 'diterima'

    ORDER BY p.tanggal_pengajuan DESC
";

$stmtVideo = $koneksi->prepare($sqlVideo);

if (!$stmtVideo) {
    die("Query tugas video gagal: " . e($koneksi->error));
}

$stmtVideo->bind_param("i", $id_reviewer);
$stmtVideo->execute();

$resultVideo = $stmtVideo->get_result();

while ($row = $resultVideo->fetch_assoc()) {

    $selesai = (int)$row['sudah_selesai'] === 1;

    $tugas[] = [
        'id'       => (int)$row['id_pengajuan'],
        'jenis'    => 'video',
        'judul'    => $row['mata_kuliah'],
        'pengusul' => $row['nama_pengusul'],
        'jurusan'  => $row['jurusan_pengusul'] ?: '-',
        'tanggal'  => $row['tanggal_pengajuan'],
        'status'   => $selesai ? 'selesai' : 'menunggu'
    ];
}

$stmtVideo->close();

/* =========================================================
   URUTKAN TUGAS
========================================================= */

usort($tugas, function ($a, $b) {
    return strtotime($b['tanggal'] ?? '') <=> strtotime($a['tanggal'] ?? '');
});

/* =========================================================
   STATISTIK
========================================================= */

$tugasMenunggu = array_values(array_filter($tugas, function ($t) {
    return $t['status'] === 'menunggu';
}));

$tugasSelesai = array_values(array_filter($tugas, function ($t) {
    return $t['status'] === 'selesai';
}));

$totalMenunggu = count($tugasMenunggu);
$totalSelesai = count($tugasSelesai);

/* =========================================================
   FILTER JURUSAN
========================================================= */

$jurusanList = array_values(array_unique(
    array_filter(array_column($tugasMenunggu, 'jurusan'))
));

sort($jurusanList);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Reviewer — P4M Politeknik Negeri Batam</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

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
            --amber: #b45309;
            --amber-tint: #fffbeb;
            --purple: #6d28d9;
            --purple-tint: #f5f3ff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            color: var(--ink);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, h5, .serif {
            font-family: 'Source Serif 4', Georgia, serif;
            letter-spacing: -0.01em;
        }

        /* SIDEBAR */

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #fff;
            border-right: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 22px 20px;
            border-bottom: 1px solid var(--line);
        }

        .sidebar-header h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            margin: 8px 0 0;
            letter-spacing: 0;
        }

        .sidebar-menu {
            list-style: none;
            padding: 16px 12px;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .sidebar-menu li {
            margin-bottom: 2px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            color: var(--ink-soft);
            text-decoration: none;
            border-radius: 8px;
            font-size: .9rem;
            font-weight: 500;
            transition: background .2s, color .2s;
        }

        .sidebar-menu a:hover {
            background: #f1f5f9;
            color: var(--ink);
        }

        .sidebar-menu a.active {
            background: var(--brand-tint);
            color: var(--brand);
            font-weight: 600;
        }

        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.05rem;
        }

        /* MAIN */

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .main-header {
            background: #fff;
            height: 68px;
            display: flex;
            align-items: center;
            padding: 0 32px;
            border-bottom: 1px solid var(--line);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .content-area {
            padding: 32px;
        }

        /* PAGE HEAD */

        .page-head {
            margin-bottom: 28px;
        }

        .page-head .eyebrow {
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--ink-soft);
            margin-bottom: 6px;
        }

        .page-head h3 {
            font-family: 'Source Serif 4', Georgia, serif;
            font-weight: 700;
            font-size: 1.75rem;
            color: var(--ink);
            margin: 0;
        }

        .page-head .breadcrumb {
            font-size: .8rem;
            margin: 0;
        }

        .page-head .breadcrumb-item.active {
            color: var(--ink-soft);
        }

        /* STAT BOXES */

        .stat-box {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            height: 100%;
            transition: border-color .2s, box-shadow .2s;
        }

        .stat-box:hover {
            border-color: #cbd5e1;
            box-shadow: 0 12px 32px -22px rgba(15,23,42,.45);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .stat-box .label {
            font-size: .78rem;
            font-weight: 600;
            color: var(--ink-soft);
            margin-bottom: 4px;
            letter-spacing: .02em;
        }

        .stat-box .value {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
            margin: 0;
        }

        .stat-box.is-warning .stat-icon {
            background: var(--amber-tint);
            color: var(--amber);
        }

        .stat-box.is-success .stat-icon {
            background: var(--teal-tint);
            color: var(--teal);
        }

        /* SECTION HEAD */

        .section-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 8px;
        }

        .section-head h5 {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .section-head .meta {
            font-size: .78rem;
            color: var(--ink-soft);
        }

        /* TOOLBAR */

        .toolbar {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            box-shadow: 0 4px 12px -8px rgba(15,23,42,.08);
        }

        .toolbar .filter-label {
            font-size: .82rem;
            font-weight: 600;
            color: var(--ink-soft);
            display: flex;
            align-items: center;
            gap: .4rem;
            white-space: nowrap;
        }

        .toolbar .form-select,
        .toolbar .form-control {
            border: 1px solid var(--line);
            border-radius: 8px;
            font-size: .875rem;
            padding: .5rem .85rem;
            box-shadow: none;
            transition: border-color .2s, box-shadow .2s;
            background-color: #fafbfc;
        }

        .toolbar .form-select:focus,
        .toolbar .form-control:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(11,59,111,.1);
            background-color: #fff;
        }

        .toolbar .form-select {
            min-width: 200px;
        }

        .toolbar .search-wrap {
            position: relative;
            flex: 1 1 220px;
            min-width: 200px;
        }

        .toolbar .search-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ink-soft);
            font-size: .9rem;
            pointer-events: none;
        }

        .toolbar .search-wrap .form-control {
            padding-left: 36px;
        }

        /* TABLE */

        .table-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 20px -12px rgba(15,23,42,.1);
        }

        .table-custom {
            margin: 0;
        }

        .table-custom thead {
            background: #f8fafc;
            border-bottom: 1px solid var(--line);
        }

        .table-custom th {
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--ink-soft);
            padding: 16px 18px;
            border: none;
            white-space: nowrap;
        }

        .table-custom td {
            padding: 16px 18px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: .9rem;
            color: var(--ink);
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        .table-custom tbody tr {
            transition: background .2s;
        }

        .table-custom tbody tr:hover {
            background: #f8fafc;
        }

        .table-custom td .judul {
            font-weight: 600;
            color: var(--ink);
            display: block;
            margin-bottom: 2px;
        }

        .table-custom td .sub {
            font-size: .78rem;
            color: var(--ink-soft);
        }

        /* BADGE JENIS */

        .badge-jenis {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            font-size: .75rem;
            font-weight: 600;
            padding: .35rem .7rem;
            border-radius: 999px;
            white-space: nowrap;
        }

        .badge-jenis.video {
            background: var(--purple-tint);
            color: var(--purple);
        }

        .badge-jenis.buku {
            background: var(--teal-tint);
            color: var(--teal);
        }

        /* TOMBOL NILAI */

        .btn-nilai {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .8rem;
            font-weight: 600;
            padding: .45rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--brand);
            color: var(--brand);
            background: #fff;
            text-decoration: none;
            white-space: nowrap;
            transition: all .2s ease;
            box-shadow: 0 2px 4px rgba(11,59,111,.05);
        }

        .btn-nilai:hover {
            background: var(--brand);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(11,59,111,.2);
        }

        /* EMPTY STATE */

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--ink-soft);
        }

        .empty-state i {
            font-size: 2.5rem;
            color: #cbd5e1;
            margin-bottom: 12px;
            display: block;
        }

        .empty-state p {
            margin: 0;
            font-size: .9rem;
        }

        /* COUNTER */

        .result-count {
            font-size: .8rem;
            color: var(--ink-soft);
            padding: 12px 20px;
            border-top: 1px solid var(--line);
            background: #fafbfc;
        }

        /* RESPONSIVE */

        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .content-area {
                padding: 20px;
            }

            .toolbar {
                padding: 14px;
            }

            .toolbar .form-select,
            .toolbar .search-wrap {
                flex: 1 1 100%;
                width: 100%;
            }

            .table-custom thead {
                display: none;
            }

            .table-custom,
            .table-custom tbody,
            .table-custom tr,
            .table-custom td {
                display: block;
                width: 100%;
            }

            .table-custom tr {
                border-bottom: 8px solid #f8fafc;
                padding: 8px 0;
            }

            .table-custom td {
                border: none;
                padding: 8px 18px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
            }

            .table-custom td::before {
                content: attr(data-label);
                font-size: .72rem;
                font-weight: 700;
                letter-spacing: .08em;
                text-transform: uppercase;
                color: var(--ink-soft);
                flex-shrink: 0;
            }

            .table-custom td[data-label="No"] {
                display: none;
            }

            .table-custom td .btn-nilai {
                width: 100%;
                justify-content: center;
                margin-top: 8px;
            }
        }
    </style>
</head>

<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <?php include 'header.php'; ?>

        <div class="content-area">

            <!-- PAGE HEAD -->

            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">

                <div>
                    <div class="eyebrow">Dashboard Reviewer</div>
                    <h3>Daftar Tugas Review</h3>
                    <div class="text-secondary small mt-1">
                        Selamat datang, <?= e($reviewer['nama']); ?>
                    </div>
                </div>

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="index.php"
                               class="text-decoration-none"
                               style="color:var(--ink-soft);">
                                Home
                            </a>
                        </li>

                        <li class="breadcrumb-item active" aria-current="page">
                            Tugas Review
                        </li>
                    </ol>
                </nav>

            </div>

            <!-- STAT BOXES -->

            <div class="row g-3 mb-4">

                <div class="col-md-6">
                    <div class="stat-box is-warning">

                        <div class="stat-icon">
                            <i class="bi bi-hourglass-split"></i>
                        </div>

                        <div>
                            <div class="label">Menunggu Direview</div>
                            <p class="value"><?= $totalMenunggu; ?></p>
                        </div>

                    </div>
                </div>

                <div class="col-md-6">
                    <div class="stat-box is-success">

                        <div class="stat-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>

                        <div>
                            <div class="label">Selesai Direview</div>
                            <p class="value"><?= $totalSelesai; ?></p>
                        </div>

                    </div>
                </div>

            </div>

            <!-- SECTION HEAD -->

            <div class="section-head">

                <h5>Tugas Menunggu Penilaian</h5>

                <span class="meta">
                    Klik "Nilai" untuk membuka form penilaian
                </span>

            </div>

            <!-- TOOLBAR -->

            <div class="toolbar">

                <span class="filter-label">
                    <i class="bi bi-funnel"></i>
                    Filter Jurusan:
                </span>

                <select id="filterJurusan" class="form-select">

                    <option value="">Semua Jurusan</option>

                    <?php foreach ($jurusanList as $j): ?>
                        <option value="<?= e($j); ?>">
                            <?= e($j); ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control"
                        placeholder="Cari judul atau dosen pengusul..."
                    >

                </div>

            </div>

            <!-- TABLE -->

            <div class="table-card">

                <div class="table-responsive">

                    <table class="table table-borderless table-custom" id="tabelTugas">

                        <thead>
                            <tr>
                                <th style="width:60px;">No</th>
                                <th>Jenis</th>
                                <th>Judul Karya</th>
                                <th>Dosen Pengusul</th>
                                <th>Jurusan</th>
                                <th>Tanggal Diajukan</th>
                                <th style="width:130px;">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($tugasMenunggu) > 0): ?>

                                <?php foreach ($tugasMenunggu as $i => $t): ?>

                                    <?php
                                    $target_file = (
                                        $t['jenis'] === 'video'
                                    ) ? 'penilaian_video.php' : 'penilaian_buku.php';
                                    ?>

                                    <tr data-jurusan="<?= e($t['jurusan']); ?>">

                                        <td data-label="No">
                                            <?= $i + 1; ?>
                                        </td>

                                        <td data-label="Jenis">

                                            <?php if ($t['jenis'] === 'video'): ?>

                                                <span class="badge-jenis video">
                                                    <i class="bi bi-camera-video"></i>
                                                    Video
                                                </span>

                                            <?php else: ?>

                                                <span class="badge-jenis buku">
                                                    <i class="bi bi-book"></i>
                                                    Buku
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td data-label="Judul">

                                            <span class="judul">
                                                <?= e($t['judul']); ?>
                                            </span>

                                        </td>

                                        <td data-label="Dosen">
                                            <?= e($t['pengusul']); ?>
                                        </td>

                                        <td data-label="Jurusan">
                                            <?= e($t['jurusan']); ?>
                                        </td>

                                        <td data-label="Tanggal">
                                            <span class="sub">
                                                <?= tglIndo((string)$t['tanggal']); ?>
                                            </span>
                                        </td>

                                        <td data-label="Aksi">

                                            <a
                                                href="<?= e($target_file); ?>?id=<?= (int)$t['id']; ?>"
                                                class="btn-nilai"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                                Nilai
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                            <!-- EMPTY STATE -->

                            <tr id="emptyRow"
                                style="<?= count($tugasMenunggu) === 0 ? '' : 'display:none;'; ?>">

                                <td colspan="7">

                                    <div class="empty-state">

                                        <i class="bi bi-inbox"></i>

                                        <p>
                                            <?php if (count($tugasMenunggu) === 0): ?>
                                                Belum ada karya yang diteruskan Admin untuk direview.
                                            <?php else: ?>
                                                Tidak ada tugas yang cocok dengan filter atau pencarian.
                                            <?php endif; ?>
                                        </p>

                                    </div>

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

                <!-- RESULT COUNT -->

                <div class="result-count">

                    Menampilkan
                    <strong id="countVisible">
                        <?= count($tugasMenunggu); ?>
                    </strong>

                    dari

                    <strong id="countTotal">
                        <?= count($tugasMenunggu); ?>
                    </strong>

                    tugas

                </div>

            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        /* =====================================
           TOGGLE SIDEBAR MOBILE
        ===================================== */

        document.getElementById('toggleSidebar')?.addEventListener('click', function () {
            document.getElementById('sidebar')?.classList.toggle('show');
        });

        /* =====================================
           FILTER DAN SEARCH
        ===================================== */

        (function () {

            const filter = document.getElementById('filterJurusan');
            const search = document.getElementById('searchInput');

            const rows = Array.from(
                document.querySelectorAll('#tabelTugas tbody tr')
            ).filter(row => row.id !== 'emptyRow');

            const emptyRow = document.getElementById('emptyRow');
            const countEl = document.getElementById('countVisible');

            function applyFilter() {

                const jurusan = filter.value.trim().toLowerCase();
                const keyword = search.value.trim().toLowerCase();

                let visible = 0;

                rows.forEach(row => {

                    const rowJurusan = (
                        row.dataset.jurusan || ''
                    ).toLowerCase();

                    const rowText = row.innerText.toLowerCase();

                    const matchJurusan =
                        !jurusan || rowJurusan === jurusan;

                    const matchSearch =
                        !keyword || rowText.includes(keyword);

                    const show = matchJurusan && matchSearch;

                    row.style.display = show ? '' : 'none';

                    if (show) {
                        visible++;
                    }

                });

                emptyRow.style.display = visible === 0 ? '' : 'none';

                countEl.textContent = visible;

            }

            filter.addEventListener('change', applyFilter);
            search.addEventListener('input', applyFilter);

        })();
    </script>

</body>
</html>
