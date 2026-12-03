<?php
session_start();

// ==========================================
// 1. PROTEKSI HALAMAN (HAPUS ATAU COMMENT KUNCI DARURAT SEBELUM KULIAH/MAGANG SELESAI)
// ==========================================
// Jika kamu masih mau ngoding tanpa ribet login, biarkan 3 baris di bawah ini.
// TAPI JANGAN LUPA DI-HAPUS kalau web ini sudah mau di-hosting/dinilai pembimbing!
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'kafka';
    $_SESSION['role'] = 'dosen';
}

// Cek role: Kalau bukan dosen, tendang ke halaman login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen — P4M Politeknik Negeri Batam</title>

    <!-- CDN Bootstrap, Icons, & Fonts -->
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
            --amber: #b45309;
        }

        /* ===== GLOBAL ===== */
        body {
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: var(--ink);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, h5, .serif {
            font-family: 'Source Serif 4', Georgia, serif;
            letter-spacing: -0.01em;
        }

        /* ===== MAIN LAYOUT ===== */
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

        .content-area { padding: 32px; }

        /* ===== PAGE HEAD ===== */
        .page-head { margin-bottom: 28px; }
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
        .page-head .breadcrumb { font-size: .8rem; margin: 0; }
        .page-head .breadcrumb-item.active { color: var(--ink-soft); }

        /* ===== BANNER PENGUMUMAN ===== */
        .banner-pengumuman {
            background: #fff;
            border: 1px solid var(--line);
            border-left: 4px solid var(--brand);
            border-radius: 14px;
            padding: 26px 30px;
            box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 12px 32px -18px rgba(15,23,42,.25);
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
        .banner-pengumuman h4 i { color: var(--brand); font-size: 1.15rem; }
        .banner-pengumuman p { color: var(--ink-soft); font-size: .92rem; line-height: 1.65; margin: 0; }
        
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
        .btn-cta:hover { background: var(--brand-600); color: #fff; transform: translateY(-1px); }

        /* ===== SECTION HEAD ===== */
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
        .section-head .meta { font-size: .78rem; color: var(--ink-soft); }

        /* ===== STAT BOXES ===== */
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
        .stat-box.is-primary .stat-icon { background: var(--brand-tint); color: var(--brand); }
        .stat-box.is-success .stat-icon { background: #ecfdf5; color: var(--teal); }
        .stat-box.is-warning .stat-icon { background: #fffbeb; color: var(--amber); }

        /* ===== CHART CARDS ===== */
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
        .chart-card .subtitle { font-size: .82rem; color: var(--ink-soft); margin-bottom: 22px; }
        .chart-canvas-wrap { position: relative; height: 250px; width: 100%; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .main-content { margin-left: 0; }
            .content-area { padding: 20px; }
            .banner-pengumuman { padding: 22px; }
            .banner-pengumuman .btn-cta { width: 100%; justify-content: center; margin-top: 14px; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR BAWAAN KAMU -->
    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <!-- TOPBAR (Ganti include header.php jika isinya HTML lengkap) -->
        <?php include 'header.php'; ?>

        <div class="content-area">

            <!-- 1. PAGE HEAD -->
            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                <div>
                    <div class="eyebrow">Dashboard</div>
                    <h3>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?></h3>
                </div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none" style="color:var(--ink-soft);">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Dashboard Dosen</li>
                    </ol>
                </nav>
            </div>

            <!-- 2. PENGUMUMAN -->
            <div class="banner-pengumuman">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h4><i class="bi bi-megaphone"></i> Pendaftaran Fasilitasi Telah Dibuka</h4>
                        <p>
                            Program fasilitasi <strong>Video Digital</strong> dan <strong>Buku ber-ISBN</strong> untuk semester ini
                            telah dibuka. Mohon lengkapi berkas pendaftaran sebelum batas waktu berakhir.
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="upload.php" class="btn-cta">
                            Daftar Sekarang <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 3. STATUS KARYA -->
            <div class="section-head">
                <h5>Status Karya Saya</h5>
                <span class="meta">Ringkasan pengajuan Anda</span>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-box is-primary">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                        <div>
                            <div class="label">Sedang Direview</div>
                            <!-- TODO: Nanti ganti angka ini pakai data dari database -->
                            <p class="value">2</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box is-success">
                        <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                        <div>
                            <div class="label">Diterbitkan</div>
                            <p class="value">3</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box is-warning">
                        <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                        <div>
                            <div class="label">Perlu Revisi</div>
                            <p class="value">1</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. STATISTIK (CHART) -->
            <div class="section-head">
                <h5>Statistik Karya</h5>
                <span class="meta">Periode berjalan</span>
            </div>
            <div class="row g-3">

                <!-- Doughnut Chart -->
                <div class="col-lg-5">
                    <div class="chart-card">
                        <h5>Distribusi Karya</h5>
                        <div class="subtitle">Berdasarkan kategori fasilitasi</div>
                        <div class="chart-canvas-wrap">
                            <canvas id="doughnutChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Line Chart -->
                <div class="col-lg-7">
                    <div class="chart-card">
                        <h5>Tren Pengajuan</h5>
                        <div class="subtitle">Jumlah pengajuan per bulan</div>
                        <div class="chart-canvas-wrap">
                            <canvas id="lineChart"></canvas>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // ===== INIT CHART.JS =====
        const BRAND = '#0b3b6f';
        const TEAL  = '#0f766e';
        const GRID  = '#e2e8f0';
        const INK   = '#475569';

        Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = INK;

        // Doughnut
        const ctxDoughnut = document.getElementById('doughnutChart').getContext('2d');
        new Chart(ctxDoughnut, {
            type: 'doughnut',
            data: {
                labels: ['Video Digital', 'Buku ISBN'],
                datasets: [{
                    data: [3, 2], // TODO: Ambil data dari database
                    backgroundColor: [BRAND, TEAL],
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
                        labels: { usePointStyle: true, pointStyle: 'circle', padding: 18, boxWidth: 8, boxHeight: 8 }
                    },
                    tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 6, displayColors: false }
                },
                cutout: '72%'
            }
        });

        // Line Chart
        const ctxLine = document.getElementById('lineChart').getContext('2d');
        new Chart(ctxLine, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'],
                datasets: [{
                    label: 'Jumlah Pengajuan',
                    data: [1, 0, 2, 1, 3, 1], // TODO: Ambil data dari database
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
                    legend: { display: false },
                    tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 6, displayColors: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: GRID, drawBorder: false },
                        ticks: { stepSize: 1, padding: 8 }
                    },
                    x: { grid: { display: false }, ticks: { padding: 8 } }
                }
            }
        });
    </script>
</body>
</html>