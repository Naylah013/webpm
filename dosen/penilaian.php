
<?php
session_start();

// KUNCI DARURAT (DEV ONLY)
// Hapus bagian ini ketika sistem sudah menggunakan autentikasi sebenarnya.
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'kafka';
    $_SESSION['role'] = 'dosen';
}

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| DATA DUMMY PENGAJUAN
|--------------------------------------------------------------------------
| Nantinya data ini diganti dengan hasil query database.
*/

$pengajuan = [
    [
        'id' => 1,
        'jenis' => 'Video Digital',
        'judul' => 'Video Edukasi Polibatam',
        'jurusan' => 'Teknik Informatika',
        'nilai' => 85,
        'status' => 'diteruskan',
        'reviewer' => 'Bintang',
        'tanggal' => '12 Juni 2026',
        'catatan' => 'Video sudah sangat bagus dan informatif. Kualitas suara jernih dan materi telah disampaikan dengan baik. Pengajuan diteruskan ke Admin P4M untuk proses selanjutnya.',
        'kriteria' => [
            ['nama' => 'Kelengkapan Administrasi', 'nilai' => 90],
            ['nama' => 'Isi dan Materi', 'nilai' => 85],
            ['nama' => 'Kualitas Visual dan Audio', 'nilai' => 80]
        ],
        'riwayat' => [
            ['tanggal' => '05 Juni 2026', 'status' => 'Pengajuan Dikirim', 'keterangan' => 'Dosen mengirimkan proposal konten digital.'],
            ['tanggal' => '08 Juni 2026', 'status' => 'Sedang Direview', 'keterangan' => 'Pengajuan diteruskan kepada reviewer.'],
            ['tanggal' => '12 Juni 2026', 'status' => 'Penilaian Selesai', 'keterangan' => 'Hasil penilaian diteruskan ke Admin P4M.']
        ]
    ],
    [
        'id' => 2,
        'jenis' => 'Buku ISBN',
        'judul' => 'Buku Ajar Pemrograman Web',
        'jurusan' => 'Teknik Informatika',
        'nilai' => 65,
        'status' => 'revisi',
        'reviewer' => 'Bintang',
        'tanggal' => '10 Juni 2026',
        'catatan' => 'Sampul buku terlalu polos dan daftar pustaka belum sesuai standar. Mohon lakukan perbaikan pada bagian sampul dan lengkapi daftar pustaka sesuai ketentuan sebelum mengirimkan kembali berkas revisi.',
        'kriteria' => [
            ['nama' => 'Tata Letak dan Sampul', 'nilai' => 60],
            ['nama' => 'Isi dan Materi Buku', 'nilai' => 70],
            ['nama' => 'Referensi dan Daftar Pustaka', 'nilai' => 65]
        ],
        'riwayat' => [
            ['tanggal' => '02 Juni 2026', 'status' => 'Pengajuan Dikirim', 'keterangan' => 'Dosen mengirimkan berkas pengajuan buku ISBN.'],
            ['tanggal' => '06 Juni 2026', 'status' => 'Sedang Direview', 'keterangan' => 'Pengajuan diteruskan kepada reviewer.'],
            ['tanggal' => '10 Juni 2026', 'status' => 'Perlu Revisi', 'keterangan' => 'Reviewer memberikan catatan perbaikan.']
        ]
    ],
    [
        'id' => 3,
        'jenis' => 'Video Digital',
        'judul' => 'Tutorial Laboratorium',
        'jurusan' => 'Teknik Mesin',
        'nilai' => null,
        'status' => 'menunggu',
        'reviewer' => null,
        'tanggal' => null,
        'catatan' => null,
        'kriteria' => [],
        'riwayat' => [
            ['tanggal' => '28 Juni 2026', 'status' => 'Pengajuan Dikirim', 'keterangan' => 'Dosen berhasil mengirimkan pengajuan.'],
            ['tanggal' => 'Saat ini', 'status' => 'Menunggu Review', 'keterangan' => 'Pengajuan menunggu proses pemeriksaan dan penilaian.']
        ]
    ]
];

/*
|--------------------------------------------------------------------------
| HELPER STATUS
|--------------------------------------------------------------------------
*/

function statusLabel($status) {
    $labels = [
        'diteruskan' => 'Diteruskan ke Admin P4M',
        'revisi' => 'Perlu Revisi',
        'menunggu' => 'Menunggu Review',
        'review' => 'Sedang Direview',
        'revisi_dikirim' => 'Revisi Dikirim',
        'lulus' => 'Lulus Penilaian',
        'publikasi' => 'Dipublikasikan'
    ];

    return $labels[$status] ?? 'Status Tidak Diketahui';
}

function statusClass($status) {
    $classes = [
        'diteruskan' => 'status-forward',
        'revisi' => 'status-revisi',
        'menunggu' => 'status-wait',
        'review' => 'status-review',
        'revisi_dikirim' => 'status-wait',
        'lulus' => 'status-success',
        'publikasi' => 'status-success'
    ];

    return $classes[$status] ?? 'status-wait';
}

function scoreClass($nilai) {
    if ($nilai === null) return 'score-empty';
    if ($nilai >= 85) return 'score-a';
    if ($nilai >= 75) return 'score-b';
    if ($nilai >= 60) return 'score-c';
    return 'score-d';
}

function revisionLink($jenis, $id) {
    if ($jenis === 'Buku ISBN') {
        return 'buku-isbn.php?revisi=' . $id;
    }

    return 'video-digital.php?revisi=' . $id;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Penilaian — P4M Politeknik Negeri Batam</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #0f172a;
            --ink-soft: #475569;
            --line: #e2e8f0;
            --brand: #0b3b6f;
            --brand-tint: #eef4fb;
            --teal: #0f766e;
            --teal-tint: #ecfdf5;
            --amber: #b45309;
            --amber-tint: #fffbeb;
            --red: #b42318;
            --red-tint: #fef3f2;
        }

        body {
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, h5, .serif {
            font-family: 'Source Serif 4', Georgia, serif;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .content-area {
            padding: 32px;
        }

        .page-head {
            margin-bottom: 24px;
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
            margin: 0;
        }

        .page-head .breadcrumb {
            font-size: .8rem;
            margin: 0;
        }

        .page-head .breadcrumb a {
            color: var(--ink-soft);
            text-decoration: none;
        }

        .page-head .breadcrumb-item.active {
            color: var(--ink-soft);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: .6rem 1.1rem;
            font-size: .875rem;
            font-weight: 600;
            color: var(--ink);
            background: #fff;
            text-decoration: none;
            transition: .2s;
        }

        .btn-back:hover {
            border-color: var(--brand);
            color: var(--brand);
            background: var(--brand-tint);
        }

        .table-wrap {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
        }

        .table-clean {
            width: 100%;
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
            font-size: .9rem;
        }

        .table-clean thead th {
            background: #f8fafc;
            color: var(--ink-soft);
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            white-space: nowrap;
        }

        .table-clean tbody td {
            padding: 18px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            line-height: 1.55;
        }

        .table-clean tbody tr:last-child td {
            border-bottom: none;
        }

        .table-clean tbody tr:hover {
            background: #fafbfc;
        }

        .col-no {
            width: 48px;
            color: var(--ink-soft);
        }

        .col-title {
            font-weight: 600;
            min-width: 200px;
        }

        .col-major {
            color: var(--ink-soft);
            min-width: 130px;
        }

        .col-score {
            width: 130px;
        }

        .col-status {
            width: 180px;
        }

        .col-action {
            width: 170px;
            text-align: right;
        }

        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .78rem;
            font-weight: 600;
            padding: .35rem .7rem;
            border-radius: 6px;
            white-space: nowrap;
        }

        .type-badge.is-video {
            background: var(--red-tint);
            color: var(--red);
        }

        .type-badge.is-book {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .score-badge {
            display: inline-flex;
            align-items: baseline;
            gap: .25rem;
            font-family: 'Source Serif 4', serif;
            font-weight: 700;
            font-size: 1.15rem;
            padding: .3rem .7rem;
            border-radius: 6px;
        }

        .score-badge small {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: .72rem;
            font-weight: 500;
            opacity: .7;
        }

        .score-a {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .score-b {
            background: var(--brand-tint);
            color: var(--brand);
        }

        .score-c {
            background: var(--amber-tint);
            color: var(--amber);
        }

        .score-d {
            background: var(--red-tint);
            color: var(--red);
        }

        .score-empty {
            color: #94a3b8;
            font-style: italic;
            font-size: .85rem;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .78rem;
            font-weight: 600;
            padding: .38rem .75rem;
            border-radius: 999px;
            white-space: nowrap;
        }

        .status-badge i {
            font-size: .55rem;
        }

        .status-forward {
            background: var(--brand-tint);
            color: var(--brand);
        }

        .status-revisi {
            background: var(--red-tint);
            color: var(--red);
        }

        .status-wait {
            background: var(--amber-tint);
            color: var(--amber);
        }

        .status-review {
            background: #f1f5f9;
            color: #475569;
        }

        .status-success {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .btn-xs {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 7px;
            padding: .42rem .8rem;
            font-size: .8rem;
            font-weight: 600;
            text-decoration: none;
            transition: .2s;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            white-space: nowrap;
        }

        .btn-xs:hover {
            border-color: var(--brand);
            color: var(--brand);
            background: var(--brand-tint);
        }

        .btn-xs.is-revisi {
            border-color: transparent;
            background: var(--amber);
            color: #fff;
        }

        .btn-xs.is-revisi:hover {
            background: #92400e;
            color: #fff;
        }

        .btn-xs.is-disabled {
            opacity: .55;
            cursor: not-allowed;
            background: #f8fafc;
            color: var(--ink-soft);
        }

        .action-cell {
            display: flex;
            gap: .4rem;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        /* MODAL */

        .modal-content {
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
        }

        .modal-header {
            background: #fff;
            border-bottom: 1px solid var(--line);
            padding: 22px 26px;
        }

        .modal-header .modal-title {
            font-family: 'Source Serif 4', serif;
            font-size: 1.15rem;
            font-weight: 700;
        }

        .modal-body {
            padding: 26px;
        }

        .modal-footer {
            border-top: 1px solid var(--line);
            padding: 16px 26px;
            background: #fafbfc;
        }

        .review-meta {
            font-size: .82rem;
            color: var(--ink-soft);
            margin-bottom: 22px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--line);
        }

        .review-meta strong {
            color: var(--ink);
        }

        .detail-section-title {
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .09em;
            text-transform: uppercase;
            color: var(--ink-soft);
            margin-bottom: 15px;
        }

        .score-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: .5rem;
            font-size: .88rem;
            gap: 12px;
        }

        .score-row .label {
            color: var(--ink-soft);
        }

        .score-row .value {
            font-family: 'Source Serif 4', serif;
            font-weight: 700;
            font-size: 1rem;
        }

        .score-bar {
            height: 6px;
            background: #f1f5f9;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 18px;
        }

        .score-bar__fill {
            height: 100%;
            border-radius: 999px;
            background: var(--brand);
        }

        .score-bar__fill.is-a {
            background: var(--teal);
        }

        .score-bar__fill.is-b {
            background: var(--brand);
        }

        .score-bar__fill.is-c {
            background: var(--amber);
        }

        .score-bar__fill.is-d {
            background: var(--red);
        }

        .total-score {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 17px;
            background: var(--brand-tint);
            border-radius: 10px;
            margin-top: 8px;
        }

        .total-score span {
            color: var(--brand);
            font-weight: 600;
            font-size: .9rem;
        }

        .total-score strong {
            color: var(--brand);
            font-family: 'Source Serif 4', serif;
            font-size: 1.5rem;
        }

        .note-box {
            border-radius: 10px;
            padding: 16px 18px;
            font-size: .88rem;
            line-height: 1.65;
            margin-top: 18px;
        }

        .note-box strong {
            display: block;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            margin-bottom: .45rem;
        }

        .note-box.is-forward {
            background: var(--brand-tint);
            color: #0b3b6f;
            border-left: 3px solid var(--brand);
        }

        .note-box.is-revisi {
            background: var(--red-tint);
            color: #7a1e14;
            border-left: 3px solid var(--red);
        }

        /* RIWAYAT */

        .history-list {
            position: relative;
            padding-left: 22px;
            border-left: 2px solid var(--line);
            margin-left: 7px;
        }

        .history-item {
            position: relative;
            padding-bottom: 20px;
        }

        .history-item:last-child {
            padding-bottom: 0;
        }

        .history-item::before {
            content: '';
            position: absolute;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--brand);
            border: 2px solid #fff;
            left: -29px;
            top: 3px;
            box-shadow: 0 0 0 1px var(--brand);
        }

        .history-item strong {
            display: block;
            font-size: .85rem;
            margin-bottom: 3px;
        }

        .history-item small {
            color: var(--ink-soft);
            font-size: .75rem;
        }

        .history-item p {
            color: var(--ink-soft);
            font-size: .82rem;
            margin: 5px 0 0;
            line-height: 1.5;
        }

        @media (max-width: 991.98px) {
            .table-clean thead {
                display: none;
            }

            .table-clean tbody td {
                display: block;
                padding: 10px 16px;
                border-bottom: none;
            }

            .table-clean tbody tr {
                display: block;
                border-bottom: 1px solid var(--line);
                padding: 10px 0;
            }

            .table-clean tbody td::before {
                content: attr(data-label);
                display: block;
                font-size: .7rem;
                font-weight: 700;
                letter-spacing: .08em;
                text-transform: uppercase;
                color: var(--ink-soft);
                margin-bottom: 4px;
            }

            .action-cell {
                justify-content: flex-start;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }

            .content-area {
                padding: 20px;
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
                <div class="eyebrow">Penilaian</div>
                <h3>Status &amp; Hasil Penilaian</h3>
            </div>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>
                    <li class="breadcrumb-item active">
                        Penilaian
                    </li>
                </ol>
            </nav>
        </div>

        <!-- BACK BUTTON -->

        <div class="mb-4">
            <a href="index.php" class="btn-back">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Dashboard
            </a>
        </div>

        <!-- TABLE -->

        <div class="table-wrap">
            <div class="table-responsive">

                <table class="table-clean">

                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th>Jenis Fasilitasi</th>
                            <th>Judul Karya</th>
                            <th>Jurusan</th>
                            <th class="col-score">Skor Akhir</th>
                            <th class="col-status">Status</th>
                            <th class="col-action">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($pengajuan as $index => $item): ?>

                        <?php
                            $isVideo = $item['jenis'] === 'Video Digital';
                            $typeClass = $isVideo ? 'is-video' : 'is-book';
                            $typeIcon = $isVideo ? 'bi-camera-video' : 'bi-book';
                            $modalId = 'modalNilai' . $item['id'];
                        ?>

                        <tr>

                            <td class="col-no" data-label="No">
                                <?= $index + 1 ?>
                            </td>

                            <td data-label="Jenis">
                                <span class="type-badge <?= $typeClass ?>">
                                    <i class="bi <?= $typeIcon ?>"></i>
                                    <?= htmlspecialchars($item['jenis']) ?>
                                </span>
                            </td>

                            <td class="col-title" data-label="Judul">
                                <?= htmlspecialchars($item['judul']) ?>
                            </td>

                            <td class="col-major" data-label="Jurusan">
                                <?= htmlspecialchars($item['jurusan']) ?>
                            </td>

                            <td class="col-score" data-label="Skor Akhir">

                                <?php if ($item['nilai'] !== null): ?>

                                    <span class="score-badge <?= scoreClass($item['nilai']) ?>">
                                        <?= $item['nilai'] ?>
                                        <small>/100</small>
                                    </span>

                                <?php else: ?>

                                    <span class="score-empty">
                                        Belum ada nilai
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td class="col-status" data-label="Status">
                                <span class="status-badge <?= statusClass($item['status']) ?>">
                                    <i class="bi bi-circle-fill"></i>
                                    <?= statusLabel($item['status']) ?>
                                </span>
                            </td>

                            <td class="col-action" data-label="Aksi">

                                <div class="action-cell">

                                    <?php if ($item['nilai'] !== null): ?>

                                        <button
                                            class="btn-xs"
                                            data-bs-toggle="modal"
                                            data-bs-target="#<?= $modalId ?>"
                                        >
                                            <i class="bi bi-eye"></i>
                                            Detail
                                        </button>

                                    <?php else: ?>

                                        <span class="btn-xs is-disabled">
                                            <i class="bi bi-hourglass-split"></i>
                                            Menunggu
                                        </span>

                                    <?php endif; ?>

                                    <?php if ($item['status'] === 'revisi'): ?>

                                        <a
                                            href="<?= htmlspecialchars(revisionLink($item['jenis'], $item['id'])) ?>"
                                            class="btn-xs is-revisi"
                                        >
                                            <i class="bi bi-arrow-repeat"></i>
                                            Revisi
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>

            </div>
        </div>

        <!-- MODAL DETAIL PENILAIAN -->

        <?php foreach ($pengajuan as $item): ?>

            <?php if ($item['nilai'] !== null): ?>

                <?php
                    $modalId = 'modalNilai' . $item['id'];
                    $isRevisi = $item['status'] === 'revisi';
                ?>

                <div
                    class="modal fade"
                    id="<?= $modalId ?>"
                    tabindex="-1"
                    aria-hidden="true"
                >

                    <div class="modal-dialog modal-dialog-centered modal-lg">

                        <div class="modal-content">

                            <div class="modal-header">

                                <div>
                                    <h5 class="modal-title">
                                        <i class="bi <?= $isRevisi ? 'bi-exclamation-triangle text-danger' : 'bi-clipboard-check text-primary' ?> me-2"></i>

                                        <?= $isRevisi ? 'Detail Revisi' : 'Detail Penilaian' ?>
                                    </h5>

                                    <small class="text-muted">
                                        Hasil evaluasi pengajuan dosen
                                    </small>
                                </div>

                                <button
                                    type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal"
                                    aria-label="Close"
                                ></button>

                            </div>

                            <div class="modal-body">

                                <!-- IDENTITAS KARYA -->

                                <h5 class="fw-bold mb-1">
                                    <?= htmlspecialchars($item['judul']) ?>
                                </h5>

                                <div class="review-meta mt-2">

                                    Jenis:
                                    <strong><?= htmlspecialchars($item['jenis']) ?></strong>

                                    <br>

                                    Dinilai oleh:
                                    <strong>Reviewer (<?= htmlspecialchars($item['reviewer']) ?>)</strong>

                                    <br>

                                    Tanggal penilaian:
                                    <strong><?= htmlspecialchars($item['tanggal']) ?></strong>

                                </div>

                                <!-- RINCIAN NILAI -->

                                <div class="detail-section-title">
                                    Rincian Hasil Penilaian
                                </div>

                                <?php foreach ($item['kriteria'] as $kriteria): ?>

                                    <?php
                                        $nilai = $kriteria['nilai'];

                                        if ($nilai >= 85) {
                                            $barClass = 'is-a';
                                        } elseif ($nilai >= 75) {
                                            $barClass = 'is-b';
                                        } elseif ($nilai >= 60) {
                                            $barClass = 'is-c';
                                        } else {
                                            $barClass = 'is-d';
                                        }
                                    ?>

                                    <div class="score-row">

                                        <span class="label">
                                            <?= htmlspecialchars($kriteria['nama']) ?>
                                        </span>

                                        <span class="value">
                                            <?= $nilai ?>
                                        </span>

                                    </div>

                                    <div class="score-bar">
                                        <div
                                            class="score-bar__fill <?= $barClass ?>"
                                            style="width: <?= $nilai ?>%"
                                        ></div>
                                    </div>

                                <?php endforeach; ?>

                                <!-- TOTAL NILAI -->

                                <div class="total-score">

                                    <span>Nilai Akhir</span>

                                    <strong>
                                        <?= $item['nilai'] ?>
                                        <small style="font-size:.85rem;">/100</small>
                                    </strong>

                                </div>

                                <!-- CATATAN REVIEWER -->

                                <div class="note-box <?= $isRevisi ? 'is-revisi' : 'is-forward' ?>">

                                    <strong>
                                        <i class="bi bi-chat-left-text me-1"></i>
                                        Catatan Reviewer
                                    </strong>

                                    <?= htmlspecialchars($item['catatan']) ?>

                                </div>

                                <!-- RIWAYAT PENGAJUAN -->

                                <div class="mt-4">

                                    <div class="detail-section-title">
                                        <i class="bi bi-clock-history me-1"></i>
                                        Riwayat Pengajuan
                                    </div>

                                    <div class="history-list">

                                        <?php foreach ($item['riwayat'] as $history): ?>

                                            <div class="history-item">

                                                <strong>
                                                    <?= htmlspecialchars($history['status']) ?>
                                                </strong>

                                                <small>
                                                    <?= htmlspecialchars($history['tanggal']) ?>
                                                </small>

                                                <p>
                                                    <?= htmlspecialchars($history['keterangan']) ?>
                                                </p>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                </div>

                            </div>

                            <div class="modal-footer">

                                <button
                                    type="button"
                                    class="btn-xs"
                                    data-bs-dismiss="modal"
                                >
                                    Tutup
                                </button>

                                <?php if ($isRevisi): ?>

                                    <a
                                        href="<?= htmlspecialchars(revisionLink($item['jenis'], $item['id'])) ?>"
                                        class="btn-xs is-revisi"
                                    >
                                        <i class="bi bi-arrow-repeat"></i>
                                        Revisi Sekarang
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endif; ?>

        <?php endforeach; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Toggle sidebar untuk tampilan mobile
    document.getElementById('toggleSidebar')?.addEventListener('click', function() {
        document.getElementById('sidebar')?.classList.toggle('show');
    });
</script>

</body>
</html>
