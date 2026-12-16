
<?php
session_start();

// ==========================================
// 1. PROTEKSI HALAMAN
// ==========================================

// KUNCI DARURAT UNTUK DEVELOPMENT
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'kafka';
    $_SESSION['role'] = 'dosen';
}

// Cek role dosen
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: ../login.php");
    exit;
}

// ==========================================
// 2. KONEKSI DATABASE
// ==========================================
require_once __DIR__ . '/../koneksi.php';

// ==========================================
// 3. IDENTITAS DOSEN
// ==========================================

$username = trim($_SESSION['username'] ?? '');

$nidnSession = trim(
    $_SESSION['nidn'] ??
    $_SESSION['nidn_pengusul'] ??
    ''
);

// Akun dummy untuk development
$akunDummy = [
    'kafka' => [
        'buku'  => '33333333333',
        'video' => '353434637547474'
    ]
];

$nidnBuku = $nidnSession !== ''
    ? $nidnSession
    : ($akunDummy[$username]['buku'] ?? '');

$nidnVideo = $nidnSession !== ''
    ? $nidnSession
    : ($akunDummy[$username]['video'] ?? '');

// ==========================================
// 4. FUNGSI FORMAT TANGGAL
// ==========================================

function tanggalIndonesia($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    $timestamp = strtotime($tanggal);

    return date('j', $timestamp) . ' ' .
        $bulan[(int) date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
}

// ==========================================
// 5. AMBIL PENGUMUMAN TERBARU
// ==========================================

$sqlPengumuman = "
    SELECT *
    FROM pengumuman_fasilitasi
    WHERE status IN ('dipublikasikan', 'ditutup')
      AND tanggal_publikasi IS NOT NULL
      AND tanggal_publikasi <= NOW()
    ORDER BY tanggal_publikasi DESC, id DESC
    LIMIT 1
";

$resultPengumuman = mysqli_query($koneksi, $sqlPengumuman);

$pengumuman = null;

if ($resultPengumuman) {
    $pengumuman = mysqli_fetch_assoc($resultPengumuman);
} else {
    error_log('Gagal mengambil pengumuman: ' . mysqli_error($koneksi));
}

// ==========================================
// 6. STATUS PENDAFTARAN
// ==========================================

$statusPendaftaran = 'tidak_ada';

if ($pengumuman) {

    $hariIni = date('Y-m-d');

    if (
        $pengumuman['status'] === 'ditutup' ||
        $hariIni > $pengumuman['tanggal_selesai']
    ) {
        $statusPendaftaran = 'ditutup';

    } elseif ($hariIni < $pengumuman['tanggal_mulai']) {

        $statusPendaftaran = 'belum_dibuka';

    } else {

        $statusPendaftaran = 'dibuka';
    }
}

// ==========================================
// 7. PERIODE TREN 12 BULAN TERAKHIR
// ==========================================

$namaBulan = [
    1 => 'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des'
];

$periodeTren = [];
$dataBulanan = [];

$awalPeriode = new DateTime('first day of this month');
$awalPeriode->modify('-11 months');

for ($i = 0; $i < 12; $i++) {

    $tanggal = clone $awalPeriode;
    $tanggal->modify("+$i months");

    $key = $tanggal->format('Y-m');

    $periodeTren[] =
        $namaBulan[(int) $tanggal->format('n')] .
        ' ' .
        $tanggal->format('Y');

    $dataBulanan[$key] = 0;
}

// ==========================================
// 8. FUNGSI AMBIL STATISTIK PENGAJUAN
// ==========================================

function ambilStatistikPengajuan(
    mysqli $koneksi,
    string $tabel,
    string $tabelVerifikasi,
    string $tabelPenilaian,
    string $nidn,
    array $periodeTren
) {

    $hasil = [
        'review' => 0,
        'terbit' => 0,
        'revisi' => 0,
        'total' => 0,
        'bulanan' => array_fill_keys(array_keys($periodeTren), 0)
    ];

    if ($nidn === '') {
        return $hasil;
    }

    // Tabel merupakan nama tetap dari kode aplikasi.
    $sql = "
        SELECT
            p.id_pengajuan,
            p.status_pengajuan,
            p.status_publikasi,
            p.tanggal_pengajuan,

            EXISTS (
                SELECT 1
                FROM `$tabelVerifikasi` v
                WHERE v.id_pengajuan = p.id_pengajuan
                  AND v.status_verifikasi = 'diterima'
            ) AS verifikasi_diterima,

            EXISTS (
                SELECT 1
                FROM `$tabelPenilaian` n
                WHERE n.id_pengajuan = p.id_pengajuan
            ) AS memiliki_penilaian,

            EXISTS (
                SELECT 1
                FROM `$tabelPenilaian` n
                WHERE n.id_pengajuan = p.id_pengajuan
                  AND n.status_penilaian <> 'selesai'
            ) AS penilaian_belum_selesai,

            EXISTS (
                SELECT 1
                FROM `$tabelPenilaian` n
                WHERE n.id_pengajuan = p.id_pengajuan
                  AND n.keputusan = 'Revisi'
            ) AS memiliki_revisi

        FROM `$tabel` p
        WHERE p.nidn_pengusul = ?
    ";

    $stmt = $koneksi->prepare($sql);

    if (!$stmt) {
        error_log(
            'Gagal menyiapkan statistik: ' . $koneksi->error
        );

        return $hasil;
    }

    $stmt->bind_param("s", $nidn);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $hasil['total']++;

        // ======================================
        // STATUS KARYA
        // ======================================

        if ($row['status_publikasi'] === 'terpublikasi') {

            $hasil['terbit']++;

        } elseif (
            $row['status_pengajuan'] === 'perlu_perbaikan' ||
            (int) $row['memiliki_revisi'] === 1
        ) {

            $hasil['revisi']++;

        } elseif (
            $row['status_pengajuan'] === 'sedang_diperiksa' ||
            (
                (int) $row['verifikasi_diterima'] === 1 &&
                (
                    (int) $row['memiliki_penilaian'] === 0 ||
                    (int) $row['penilaian_belum_selesai'] === 1
                )
            )
        ) {

            $hasil['review']++;
        }

        // ======================================
        // STATISTIK 12 BULAN TERAKHIR
        // ======================================

        if (!empty($row['tanggal_pengajuan'])) {

            $key = date(
                'Y-m',
                strtotime($row['tanggal_pengajuan'])
            );

            if (array_key_exists($key, $hasil['bulanan'])) {
                $hasil['bulanan'][$key]++;
            }
        }
    }

    $stmt->close();

    return $hasil;
}

// ==========================================
// 9. STATISTIK BUKU ISBN
// ==========================================

$statistikBuku = ambilStatistikPengajuan(
    $koneksi,
    'pengajuan_buku_isbn',
    'verifikasi_buku_isbn',
    'penilaian_buku',
    $nidnBuku,
    $dataBulanan
);

// ==========================================
// 10. STATISTIK VIDEO DIGITAL
// ==========================================

$statistikVideo = ambilStatistikPengajuan(
    $koneksi,
    'pengajuan_video_digital',
    'verifikasi_video_digital',
    'penilaian_video_digital',
    $nidnVideo,
    $dataBulanan
);

// ==========================================
// 11. GABUNGKAN STATISTIK
// ==========================================

$totalReview =
    $statistikBuku['review'] +
    $statistikVideo['review'];

$totalTerbit =
    $statistikBuku['terbit'] +
    $statistikVideo['terbit'];

$totalRevisi =
    $statistikBuku['revisi'] +
    $statistikVideo['revisi'];

$totalBuku = $statistikBuku['total'];
$totalVideo = $statistikVideo['total'];

// Gabungkan data bulanan
foreach ($dataBulanan as $key => $jumlah) {

    $dataBulanan[$key] =
        $statistikBuku['bulanan'][$key] +
        $statistikVideo['bulanan'][$key];
}

// Data untuk Chart.js
$chartBuku = $totalBuku;
$chartVideo = $totalVideo;

$chartBulanan = array_values($dataBulanan);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Dosen — P4M Politeknik Negeri Batam</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- FONT -->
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
            --amber: #b45309;
        }

        /* GLOBAL */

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

        /* MAIN LAYOUT */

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

        /* BANNER PENGUMUMAN */

        .banner-pengumuman {
            background: #fff;
            border: 1px solid var(--line);
            border-left: 4px solid var(--brand);
            border-radius: 14px;
            padding: 26px 30px;
            box-shadow: 0 1px 2px rgba(15,23,42,.04),
                        0 12px 32px -18px rgba(15,23,42,.25);
            margin-bottom: 32px;
        }

        .banner-pengumuman h4 {
            font-weight: 700;
            font-size: 1.05rem;
            color: var(--ink);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: .55rem;
        }

        .banner-pengumuman h4 i {
            color: var(--brand);
            font-size: 1.15rem;
        }

        .banner-pengumuman p {
            color: var(--ink-soft);
            font-size: .92rem;
            line-height: 1.65;
            margin: 0;
        }

        .banner-pengumuman.is-closed {
            border-left-color: #64748b;
        }

        .banner-pengumuman.is-upcoming {
            border-left-color: var(--amber);
        }

        .banner-pengumuman.is-open {
            border-left-color: var(--teal);
        }

        .btn-cta {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            background: var(--brand);
            color: #fff;
            border: 1px solid var(--brand);
            border-radius: 8px;
            padding: .68rem 1.25rem;
            font-size: .875rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background .2s, transform .15s;
            box-shadow: 0 8px 20px -12px rgba(11,59,111,.8);
        }

        .btn-cta:hover {
            background: var(--brand-600);
            color: #fff;
            transform: translateY(-1px);
        }

        /* SECTION HEAD */

        .section-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .section-head h5 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .section-head .meta {
            font-size: .78rem;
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
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
            margin: 0;
        }

        .stat-box.is-primary .stat-icon {
            background: var(--brand-tint);
            color: var(--brand);
        }

        .stat-box.is-success .stat-icon {
            background: #ecfdf5;
            color: var(--teal);
        }

        .stat-box.is-warning .stat-icon {
            background: #fffbeb;
            color: var(--amber);
        }

        /* CHART CARDS */

        .chart-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 26px;
            height: 100%;
        }

        .chart-card h5 {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 4px;
        }

        .chart-card .subtitle {
            font-size: .82rem;
            color: var(--ink-soft);
            margin-bottom: 22px;
        }

        .chart-canvas-wrap {
            position: relative;
            height: 250px;
            width: 100%;
        }

        .empty-chart {
            height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: .85rem;
            text-align: center;
        }

        /* RESPONSIVE */

        @media (max-width: 768px) {

            .main-content {
                margin-left: 0;
            }

            .content-area {
                padding: 20px;
            }

            .banner-pengumuman {
                padding: 22px;
            }

            .banner-pengumuman .btn-cta {
                width: 100%;
                justify-content: center;
                margin-top: 14px;
            }
        }

    </style>

</head>

<body>

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <!-- HEADER -->
        <?php include 'header.php'; ?>

        <div class="content-area">

            <!-- PAGE HEAD -->

            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">

                <div>

                    <div class="eyebrow">Dashboard</div>

                    <h3>
                        Selamat datang,
                        <?= htmlspecialchars($_SESSION['username']); ?>
                    </h3>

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

                        <li class="breadcrumb-item active">
                            Dashboard Dosen
                        </li>

                    </ol>

                </nav>

            </div>

            <!-- PENGUMUMAN -->

            <div class="banner-pengumuman
                <?= $statusPendaftaran === 'dibuka' ? 'is-open' : ''; ?>
                <?= $statusPendaftaran === 'belum_dibuka' ? 'is-upcoming' : ''; ?>
                <?= $statusPendaftaran === 'ditutup' ? 'is-closed' : ''; ?>
            ">

                <div class="row align-items-center">

                    <div class="col-md-8">

                        <?php if ($statusPendaftaran === 'dibuka'): ?>

                            <h4>
                                <i class="bi bi-megaphone"></i>
                                <?= htmlspecialchars($pengumuman['judul']); ?>
                            </h4>

                            <p>
                                <?= nl2br(htmlspecialchars($pengumuman['deskripsi'])); ?>
                            </p>

                            <p class="mt-2">
                                <i class="bi bi-calendar-range me-1"></i>

                                Periode pendaftaran:

                                <strong>
                                    <?= tanggalIndonesia($pengumuman['tanggal_mulai']); ?>
                                    -
                                    <?= tanggalIndonesia($pengumuman['tanggal_selesai']); ?>
                                </strong>
                            </p>

                        <?php elseif ($statusPendaftaran === 'belum_dibuka'): ?>

                            <h4>
                                <i class="bi bi-calendar-event"></i>
                                Pendaftaran Belum Dibuka
                            </h4>

                            <p>
                                <?= htmlspecialchars($pengumuman['judul']); ?>
                            </p>

                            <p class="mt-2">
                                Pendaftaran akan dimulai pada

                                <strong>
                                    <?= tanggalIndonesia($pengumuman['tanggal_mulai']); ?>
                                </strong>.
                            </p>

                        <?php elseif ($statusPendaftaran === 'ditutup'): ?>

                            <h4>
                                <i class="bi bi-calendar-x"></i>
                                Pendaftaran Fasilitasi Telah Ditutup
                            </h4>

                            <p>
                                <?= htmlspecialchars($pengumuman['judul']); ?>
                            </p>

                            <p class="mt-2">
                                Periode pendaftaran telah berakhir atau
                                pendaftaran telah ditutup oleh Admin P4M.
                                Silakan pantau pengumuman berikutnya.
                            </p>

                        <?php else: ?>

                            <h4>
                                <i class="bi bi-info-circle"></i>
                                Belum Ada Pengumuman Fasilitasi
                            </h4>

                            <p>
                                Saat ini belum ada pengumuman fasilitasi
                                yang diterbitkan oleh Admin P4M.
                                Silakan periksa kembali secara berkala.
                            </p>

                        <?php endif; ?>

                    </div>

                    <div class="col-md-4 text-md-end mt-3 mt-md-0">

                        <?php if ($statusPendaftaran === 'dibuka'): ?>

                            <a href="upload.php" class="btn-cta">
                                Daftar Sekarang
                                <i class="bi bi-arrow-right"></i>
                            </a>

                        <?php elseif ($statusPendaftaran === 'belum_dibuka'): ?>

                            <span class="badge bg-warning text-dark p-2">
                                <i class="bi bi-clock me-1"></i>
                                Belum Dibuka
                            </span>

                        <?php elseif ($statusPendaftaran === 'ditutup'): ?>

                            <span class="badge bg-secondary p-2">
                                <i class="bi bi-lock me-1"></i>
                                Pendaftaran Ditutup
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

            <!-- STATUS KARYA -->

            <div class="section-head">

                <h5>Status Karya Saya</h5>

                <span class="meta">
                    Ringkasan pengajuan Anda
                </span>

            </div>

            <div class="row g-3 mb-4">

                <div class="col-md-4">

                    <div class="stat-box is-primary">

                        <div class="stat-icon">
                            <i class="bi bi-hourglass-split"></i>
                        </div>

                        <div>
                            <div class="label">Sedang Direview</div>
                            <p class="value"><?= $totalReview; ?></p>
                        </div>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="stat-box is-success">

                        <div class="stat-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>

                        <div>
                            <div class="label">Diterbitkan</div>
                            <p class="value"><?= $totalTerbit; ?></p>
                        </div>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="stat-box is-warning">

                        <div class="stat-icon">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>

                        <div>
                            <div class="label">Perlu Revisi</div>
                            <p class="value"><?= $totalRevisi; ?></p>
                        </div>

                    </div>

                </div>

            </div>

            <!-- STATISTIK KARYA -->

            <div class="section-head">

                <h5>Statistik Karya</h5>

                <span class="meta">
                    Perkembangan 12 bulan terakhir
                </span>

            </div>

            <div class="row g-3">

                <!-- DOUGHNUT CHART -->

                <div class="col-lg-5">

                    <div class="chart-card">

                        <h5>Distribusi Karya</h5>

                        <div class="subtitle">
                            Berdasarkan kategori fasilitasi
                        </div>

                        <?php if ($totalBuku + $totalVideo > 0): ?>

                            <div class="chart-canvas-wrap">
                                <canvas id="doughnutChart"></canvas>
                            </div>

                        <?php else: ?>

                            <div class="empty-chart">
                                <div>
                                    <i class="bi bi-pie-chart fs-2 d-block mb-2"></i>
                                    Belum ada data pengajuan.
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- LINE CHART -->

                <div class="col-lg-7">

                    <div class="chart-card">

                        <h5>Tren Pengajuan</h5>

                        <div class="subtitle">
                            Jumlah pengajuan dalam 12 bulan terakhir
                        </div>

                        <?php if (array_sum($chartBulanan) > 0): ?>

                            <div class="chart-canvas-wrap">
                                <canvas id="lineChart"></canvas>
                            </div>

                        <?php else: ?>

                            <div class="empty-chart">
                                <div>
                                    <i class="bi bi-graph-up fs-2 d-block mb-2"></i>
                                    Belum ada pengajuan dalam periode ini.
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- SCRIPTS -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>

        // ======================================
        // KONFIGURASI CHART
        // ======================================

        const BRAND = '#0b3b6f';
        const TEAL  = '#0f766e';
        const GRID  = '#e2e8f0';
        const INK   = '#475569';

        Chart.defaults.font.family =
            "'Plus Jakarta Sans', system-ui, sans-serif";

        Chart.defaults.font.size = 12;
        Chart.defaults.color = INK;

        // ======================================
        // DATA DARI DATABASE
        // ======================================

        const jumlahBuku = <?= json_encode($chartBuku); ?>;

        const jumlahVideo = <?= json_encode($chartVideo); ?>;

        const dataBulanan = <?= json_encode($chartBulanan); ?>;

        const labelsBulan = <?= json_encode($periodeTren); ?>;

        // ======================================
        // DOUGHNUT CHART
        // ======================================

        const doughnutElement =
            document.getElementById('doughnutChart');

        if (doughnutElement) {

            new Chart(doughnutElement.getContext('2d'), {

                type: 'doughnut',

                data: {

                    labels: [
                        'Video Digital',
                        'Buku ISBN'
                    ],

                    datasets: [{

                        data: [
                            jumlahVideo,
                            jumlahBuku
                        ],

                        backgroundColor: [
                            BRAND,
                            TEAL
                        ],

                        borderWidth: 0,

                        hoverOffset: 4

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {

                            position: 'bottom',

                            labels: {

                                usePointStyle: true,

                                pointStyle: 'circle',

                                padding: 18,

                                boxWidth: 8,

                                boxHeight: 8

                            }

                        },

                        tooltip: {

                            backgroundColor: '#0f172a',

                            padding: 10,

                            cornerRadius: 6,

                            displayColors: false

                        }

                    },

                    cutout: '72%'

                }

            });

        }

        // ======================================
        // LINE CHART
        // ======================================

        const lineElement =
            document.getElementById('lineChart');

        if (lineElement) {

            new Chart(lineElement.getContext('2d'), {

                type: 'line',

                data: {

                    labels: labelsBulan,

                    datasets: [{

                        label: 'Jumlah Pengajuan',

                        data: dataBulanan,

                        borderColor: BRAND,

                        backgroundColor: 'rgba(11, 59, 111, 0.08)',

                        borderWidth: 2,

                        pointBackgroundColor: '#fff',

                        pointBorderColor: BRAND,

                        pointBorderWidth: 2,

                        pointRadius: 4,

                        pointHoverRadius: 6,

                        fill: true,

                        tension: 0.35

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {
                            display: false
                        },

                        tooltip: {

                            backgroundColor: '#0f172a',

                            padding: 10,

                            cornerRadius: 6,

                            displayColors: false

                        }

                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            grid: {

                                color: GRID,

                                drawBorder: false

                            },

                            ticks: {

                                stepSize: 1,

                                padding: 8,

                                precision: 0

                            }

                        },

                        x: {

                            grid: {
                                display: false
                            },

                            ticks: {
                                padding: 8
                            }

                        }

                    }

                }

            });

        }

    </script>

</body>

</html>
