<?php
/** @var mysqli $koneksi */
session_start();

require_once '../koneksi.php';

/* =========================================================
   AUTENTIKASI REVIEWER
   ========================================================= */

if (!isset($_SESSION['username']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'reviewer') {
    header("Location: ../login.php");
    exit;
}

$nama_reviewer = $_SESSION['username'];

$self = htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8');

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tglIndo($tanggal): string
{
    if (!$tanggal) return '-';

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $timestamp = strtotime($tanggal);

    if (!$timestamp) return '-';

    return date('d', $timestamp) . ' ' .
        $bulan[(int)date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
}

/* =========================================================
   KRITERIA PENILAIAN VIDEO
   TOTAL BOBOT = 100
   ========================================================= */

$kriteria_video = [
    'adm_rps' => [
        'label' => 'Berkas Administrasi & RPS',
        'items' => [
            [
                'id' => 'v1',
                'label' => 'Berkas Administrasi (Kelengkapan)',
                'bobot' => 2.5
            ],
            [
                'id' => 'v2',
                'label' => 'Kesesuaian dengan RPS/Silabus mata kuliah yang diajarkan di Polibatam',
                'bobot' => 2.5
            ]
        ]
    ],

    'jumlah_video' => [
        'label' => 'Jumlah Video',
        'items' => [
            [
                'id' => 'v3',
                'label' => 'Jumlah Video (Minimal 5 Video)',
                'bobot' => 40
            ]
        ]
    ],

    'aspek_video' => [
        'label' => 'Aspek Pembelajaran & Media',
        'items' => [
            [
                'id' => 'v4',
                'label' => 'Video diawali pernyataan tujuan pembelajaran atau keterkaitan dengan pembelajaran sebelumnya',
                'bobot' => 2.5
            ],
            [
                'id' => 'v5',
                'label' => 'Penyajian materi bersifat interaktif sehingga memotivasi mahasiswa untuk belajar mandiri',
                'bobot' => 2.5
            ],
            [
                'id' => 'v6',
                'label' => 'Susunan aktivitas dalam video mengarahkan mahasiswa untuk belajar secara runtut berdasarkan tahapan 5M',
                'bobot' => 2.5
            ],
            [
                'id' => 'v7',
                'label' => 'Secara umum media pembelajaran mempunyai kualitas visual dan suara (audio) baik',
                'bobot' => 30
            ],
            [
                'id' => 'v8',
                'label' => 'Jumlah variasi video yang digunakan (animasi, tutorial, presentasi dan Talk Show)',
                'bobot' => 2.5
            ]
        ]
    ],

    'durasi_video' => [
        'label' => 'Durasi Video',
        'items' => [
            [
                'id' => 'v9a',
                'label' => 'Durasi Video Pembelajaran',
                'bobot' => 15
            ],
            [
                'id' => 'v9b',
                'label' => 'Durasi Simulasi / Tutorial modul praktikum',
                'bobot' => 15
            ]
        ]
    ]
];

/* =========================================================
   AMBIL PENGAJUAN VIDEO DARI DATABASE

   Hanya pengajuan yang sudah diterima pada tahap
   verifikasi administrasi yang ditampilkan.
   ========================================================= */

$daftar_karya = [];

$sql_karya = "
    SELECT p.*
    FROM pengajuan_video_digital p
    WHERE EXISTS (
        SELECT 1
        FROM verifikasi_video_digital v
        WHERE v.id_pengajuan = p.id_pengajuan
        AND v.status_verifikasi = 'diterima'
    )
    ORDER BY p.tanggal_pengajuan DESC
";

$result_karya = $koneksi->query($sql_karya);

if (!$result_karya) {
    die("Gagal mengambil data pengajuan: " . e($koneksi->error));
}

while ($row = $result_karya->fetch_assoc()) {

    $proposal = json_decode($row['proposal_d_json'] ?? '', true);
    $produk = json_decode($row['produk_json'] ?? '', true);
    $anggota = json_decode($row['anggota_json'] ?? '', true);

    if (!is_array($proposal)) $proposal = [];
    if (!is_array($produk)) $produk = [];
    if (!is_array($anggota)) $anggota = [];

    // Ambil judul karya.
    $judul = $proposal['d_topik'] ?? '';

    if ($judul === '' && !empty($produk[0]['judul'])) {
        $judul = $produk[0]['judul'];
    }

    if ($judul === '') {
        $judul = 'Karya Video Digital';
    }

    // Hitung jumlah video berdasarkan produk yang diajukan.
    $jumlah_video = 0;

    foreach ($produk as $item) {
        $jumlah_video += (int)($item['jumlah'] ?? 0);
    }

    $daftar_karya[(int)$row['id_pengajuan']] = [
        'id' => (int)$row['id_pengajuan'],
        'judul' => $judul,
        'pengusul' => $row['nama_pengusul'] ?? '-',
        'nidn' => $row['nidn_pengusul'] ?? '-',
        'jurusan' => $proposal['d_prodi'] ?? '-',
        'mata_kuliah' => $row['mata_kuliah'] ?? '-',
        'tanggal' => $row['tanggal_pengajuan'] ?? '',
        'jumlah_video' => $jumlah_video,
        'produk' => $produk,
        'anggota' => $anggota,
        'proposal' => $proposal,
        'link_rps' => $proposal['d_link_rps'] ?? ''
    ];
}

/* =========================================================
   AMBIL PENILAIAN DARI DATABASE
   Hanya penilaian reviewer yang sedang login.
   ========================================================= */

$penilaian_video = [];

$sql_penilaian = "
    SELECT *
    FROM penilaian_video_digital
    WHERE nama_reviewer = ?
";

$stmt = $koneksi->prepare($sql_penilaian);
$stmt->bind_param("s", $nama_reviewer);
$stmt->execute();

$result_penilaian = $stmt->get_result();

while ($row = $result_penilaian->fetch_assoc()) {
    $penilaian_video[(int)$row['id_pengajuan']] = $row;
}

$stmt->close();

/* =========================================================
   PROSES SUBMIT PENILAIAN
   ========================================================= */

$errors = [];
$show_alert = isset($_GET['sukses']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_penilaian'])) {

    $id = (int)($_POST['id'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $keputusan = $_POST['keputusan'] ?? '';

    if (!isset($daftar_karya[$id])) {
        $errors[] = 'Pengajuan video tidak ditemukan atau belum lolos verifikasi.';
    }

    // Validasi semua kriteria kecuali durasi.
    foreach ($kriteria_video as $group) {
        foreach ($group['items'] as $item) {

            if (in_array($item['id'], ['v9a', 'v9b'], true)) {
                continue;
            }

            $field = 'skor_' . $item['id'];
            $value = $_POST[$field] ?? '';

            if (!in_array($value, ['1', '2', '3', '4'], true)) {
                $errors[] = $item['label'] . ' wajib diberi skor 1-4.';
            }
        }
    }

    // Validasi pilihan durasi.
    $v9a = $_POST['skor_v9a'] ?? '';
    $v9b = $_POST['skor_v9b'] ?? '';

    $valid_v9a = in_array($v9a, ['1', '2', '3', '4'], true);
    $valid_v9b = in_array($v9b, ['1', '2', '3', '4'], true);

    if ($valid_v9a === $valid_v9b) {
        $errors[] = 'Durasi video wajib memilih tepat satu jenis.';
    }

    if ($catatan === '') {
        $errors[] = 'Catatan untuk dosen wajib diisi.';
    }

    if (!in_array($keputusan, ['Layak', 'Revisi'], true)) {
        $errors[] = 'Keputusan akhir wajib dipilih.';
    }

    /* =====================================================
       HITUNG NILAI
       ===================================================== */

    if (empty($errors)) {

        $skor_detail = [];
        $nilai_akhir = 0;

        foreach ($kriteria_video as $group) {

            foreach ($group['items'] as $item) {

                $item_id = $item['id'];

                if (in_array($item_id, ['v9a', 'v9b'], true)) {
                    continue;
                }

                $skor = (int)$_POST['skor_' . $item_id];

                $skor_detail[$item_id] = [
                    'skor' => $skor,
                    'bobot' => $item['bobot'],
                    'nilai' => round(($skor / 4) * $item['bobot'], 2)
                ];

                $nilai_akhir += $skor_detail[$item_id]['nilai'];
            }
        }

        // Simpan kedua pilihan durasi.
        $skor_durasi = $valid_v9a ? (int)$v9a : (int)$v9b;
        $id_durasi = $valid_v9a ? 'v9a' : 'v9b';

        $skor_detail['v9a'] = [
            'skor' => $valid_v9a ? (int)$v9a : 0,
            'bobot' => 15,
            'nilai' => $valid_v9a ? round(((int)$v9a / 4) * 15, 2) : 0
        ];

        $skor_detail['v9b'] = [
            'skor' => $valid_v9b ? (int)$v9b : 0,
            'bobot' => 15,
            'nilai' => $valid_v9b ? round(((int)$v9b / 4) * 15, 2) : 0
        ];

        $nilai_akhir += round(($skor_durasi / 4) * 15, 2);
        $nilai_akhir = round($nilai_akhir, 2);

        $skor_json = json_encode(
            $skor_detail,
            JSON_UNESCAPED_UNICODE
        );

        $status_penilaian = strtolower($keputusan);
        $tanggal_penilaian = date('Y-m-d H:i:s');

        /* =================================================
           CEK PENILAIAN SEBELUMNYA

           Jika reviewer sudah pernah menilai karya ini,
           UPDATE. Jika belum, INSERT.
           ================================================= */

        $sql_cek = "
            SELECT id_penilaian
            FROM penilaian_video_digital
            WHERE id_pengajuan = ?
            AND nama_reviewer = ?
            LIMIT 1
        ";

        $stmt = $koneksi->prepare($sql_cek);
        $stmt->bind_param("is", $id, $nama_reviewer);
        $stmt->execute();

        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {

            $sql_update = "
                UPDATE penilaian_video_digital
                SET nilai_akhir = ?,
                    skor_detail_json = ?,
                    catatan_reviewer = ?,
                    status_penilaian = ?,
                    tanggal_penilaian = ?
                WHERE id_penilaian = ?
                AND nama_reviewer = ?
            ";

            $stmt = $koneksi->prepare($sql_update);

            $stmt->bind_param(
                "dssssis",
                $nilai_akhir,
                $skor_json,
                $catatan,
                $status_penilaian,
                $tanggal_penilaian,
                $existing['id_penilaian'],
                $nama_reviewer
            );

        } else {

            $sql_insert = "
                INSERT INTO penilaian_video_digital (
                    id_pengajuan,
                    nama_reviewer,
                    nilai_akhir,
                    skor_detail_json,
                    catatan_reviewer,
                    status_penilaian,
                    tanggal_penilaian
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $koneksi->prepare($sql_insert);

            $stmt->bind_param(
                "isdssss",
                $id,
                $nama_reviewer,
                $nilai_akhir,
                $skor_json,
                $catatan,
                $status_penilaian,
                $tanggal_penilaian
            );
        }

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: " . $_SERVER['PHP_SELF'] . "?sukses=1");
            exit;

        } else {

            $errors[] = 'Gagal menyimpan penilaian: ' . $stmt->error;
            $stmt->close();
        }
    }
}

/* =========================================================
   MODE HALAMAN
   ========================================================= */

$mode = isset($_GET['id']) ? 'form' : 'daftar';

$id_aktif = ($mode === 'form') ? (int)$_GET['id'] : 0;

$karya_aktif = $daftar_karya[$id_aktif] ?? null;

if ($mode === 'form' && !$karya_aktif) {
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

$hasil_aktif = $penilaian_video[$id_aktif] ?? null;

/* =========================================================
   STATISTIK
   ========================================================= */

$total = count($daftar_karya);
$sudah = 0;

foreach ($daftar_karya as $id => $karya) {
    if (isset($penilaian_video[$id])) {
        $sudah++;
    }
}

$belum = $total - $sudah;

$filter_status = $_GET['filter'] ?? 'semua';

if (!in_array($filter_status, ['semua', 'belum', 'sudah'], true)) {
    $filter_status = 'semua';
}

/* =========================================================
   DATA FORM
   ========================================================= */

function nilaiDariPost($field): string
{
    return $_POST[$field] ?? '';
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
<?= $mode === 'form' ? 'Penilaian Video' : 'Daftar Karya Video' ?>
— P4M Politeknik Negeri Batam
</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

<style>
:root {
    --ink:#0f172a;
    --ink-soft:#475569;
    --line:#e2e8f0;
    --brand:#0b3b6f;
    --brand-tint:#eef4fb;
    --teal:#0f766e;
    --teal-tint:#ecfdf5;
    --amber:#b45309;
    --amber-tint:#fffbeb;
    --danger:#b91c1c;
    --danger-tint:#fef2f2;
    --blue:#1d4ed8;
    --blue-tint:#eff6ff;
}

* { box-sizing:border-box; }

body {
    background:#f8fafc;
    font-family:'Plus Jakarta Sans',sans-serif;
    color:var(--ink);
    overflow-x:hidden;
}

h1,h2,h3,h4,h5,.serif {
    font-family:'Source Serif 4',Georgia,serif;
}

.sidebar {
    width:250px;
    height:100vh;
    position:fixed;
    top:0;
    left:0;
    background:#fff;
    border-right:1px solid var(--line);
    display:flex;
    flex-direction:column;
    z-index:1000;
}

.main-content {
    margin-left:250px;
    min-height:100vh;
}

.main-header {
    background:#fff;
    height:68px;
    display:flex;
    align-items:center;
    padding:0 32px;
    border-bottom:1px solid var(--line);
    position:sticky;
    top:0;
    z-index:999;
}

.content-area { padding:32px; }

.page-head { margin-bottom:24px; }

.page-head .eyebrow {
    font-size:.72rem;
    font-weight:700;
    letter-spacing:.12em;
    text-transform:uppercase;
    color:var(--ink-soft);
    margin-bottom:6px;
}

.page-head h3 {
    font-size:1.75rem;
    font-weight:700;
    margin:0;
}

.stat-card,.karya-card,.form-card {
    background:#fff;
    border:1px solid var(--line);
    border-radius:12px;
    padding:20px;
    box-shadow:0 1px 2px rgba(15,23,42,.04);
}

.stat-card {
    display:flex;
    align-items:center;
    gap:14px;
}

.stat-card .icon {
    width:44px;
    height:44px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:10px;
    font-size:1.2rem;
}

.icon.blue { background:var(--blue-tint);color:var(--blue); }
.icon.amber { background:var(--amber-tint);color:var(--amber); }
.icon.teal { background:var(--teal-tint);color:var(--teal); }

.stat-card .num {
    font-size:1.5rem;
    font-weight:800;
    margin:0;
}

.stat-card .label {
    font-size:.78rem;
    color:var(--ink-soft);
    margin:0;
}

.filter-tabs {
    display:flex;
    gap:6px;
    border-bottom:1px solid var(--line);
    margin-bottom:20px;
}

.filter-tabs a {
    padding:10px 16px;
    font-size:.85rem;
    font-weight:600;
    color:var(--ink-soft);
    text-decoration:none;
    border-bottom:2px solid transparent;
}

.filter-tabs a.active {
    color:var(--brand);
    border-bottom-color:var(--brand);
}

.filter-tabs .count {
    background:#f1f5f9;
    padding:2px 7px;
    border-radius:20px;
    font-size:.7rem;
}

.karya-card {
    margin-bottom:12px;
    border-left:4px solid var(--blue);
}

.karya-card .judul {
    font-family:'Source Serif 4',serif;
    font-size:1.1rem;
    font-weight:700;
    margin:10px 0 6px;
}

.meta {
    color:var(--ink-soft);
    font-size:.82rem;
    line-height:1.8;
    margin:0;
}

.meta strong { color:var(--ink); }

.badge-jenis,.badge-status {
    display:inline-flex;
    align-items:center;
    gap:5px;
    border-radius:30px;
    padding:5px 10px;
    font-size:.7rem;
    font-weight:700;
}

.badge-jenis {
    background:var(--blue);
    color:#fff;
}

.badge-status.belum {
    background:var(--amber-tint);
    color:var(--amber);
}

.badge-status.sudah {
    background:var(--teal-tint);
    color:var(--teal);
}

.btn-buka,.btn-back,.btn-lihat-karya {
    display:inline-flex;
    align-items:center;
    gap:7px;
    text-decoration:none;
    padding:9px 15px;
    border-radius:8px;
    font-size:.82rem;
    font-weight:600;
}

.btn-buka {
    background:var(--blue);
    color:#fff;
}

.btn-buka.success {
    background:var(--teal);
}

.btn-back,.btn-lihat-karya {
    border:1px solid var(--line);
    background:#fff;
    color:var(--ink-soft);
}

.form-card { padding:30px; }

.karya-info {
    background:var(--blue-tint);
    border-left:4px solid var(--blue);
    border-radius:10px;
    padding:20px;
    margin-bottom:28px;
}

.karya-info h5 {
    font-size:1.2rem;
    font-weight:700;
}

.detail-grid {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:10px;
    margin-top:15px;
}

.detail-item {
    background:#fff;
    border:1px solid var(--line);
    border-radius:8px;
    padding:12px;
}

.detail-item .lbl {
    font-size:.68rem;
    color:var(--ink-soft);
    text-transform:uppercase;
    font-weight:700;
}

.detail-item .val {
    font-size:.88rem;
    font-weight:700;
    margin-top:4px;
    overflow-wrap:anywhere;
}

.form-section { margin-bottom:28px; }

.form-section-title {
    font-family:'Plus Jakarta Sans',sans-serif;
    font-size:.82rem;
    font-weight:800;
    color:var(--blue);
    text-transform:uppercase;
    letter-spacing:.06em;
    margin-bottom:15px;
}

.form-section-title .num {
    display:inline-flex;
    justify-content:center;
    align-items:center;
    width:23px;
    height:23px;
    background:var(--blue);
    color:white;
    border-radius:50%;
    margin-right:7px;
    font-size:.7rem;
}

.table-excel {
    width:100%;
    border-collapse:collapse;
    font-size:.82rem;
    margin-bottom:15px;
}

.table-excel th {
    background:#f1f5f9;
    padding:11px;
    border:1px solid var(--line);
    text-align:center;
}

.table-excel td {
    padding:11px;
    border:1px solid var(--line);
    vertical-align:middle;
}

.table-excel .bg-group {
    background:#e2e8f0;
    font-weight:800;
    text-transform:uppercase;
}

.table-excel .bg-yellow {
    background:#fef08a;
    font-weight:700;
    text-align:center;
}

.table-excel .bobot,.table-excel .nilai {
    text-align:center;
    font-weight:700;
    width:80px;
}

.table-excel .nilai { background:#f8fafc; }

.table-excel .pilihan { width:250px; }

.radio-group {
    display:flex;
    justify-content:center;
    gap:7px;
}

.radio-group label {
    display:flex;
    align-items:center;
    justify-content:center;
    width:38px;
    height:35px;
    border:1px solid var(--line);
    border-radius:6px;
    cursor:pointer;
    font-size:.8rem;
}

.radio-group input { display:none; }

.radio-group label:has(input:checked) {
    background:var(--blue);
    color:#fff;
    border-color:var(--blue);
}

.form-control,.form-select {
    border:1px solid var(--line);
    border-radius:8px;
    padding:11px 13px;
    font-size:.88rem;
}

.keputusan-group {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
}

.keputusan-item {
    display:flex;
    align-items:center;
    gap:12px;
    border:1px solid var(--line);
    padding:16px;
    border-radius:10px;
    cursor:pointer;
}

.keputusan-item input {
    accent-color:var(--blue);
}

.keputusan-item:has(input:checked) {
    border-color:var(--blue);
    background:var(--blue-tint);
}

.keputusan-item .title {
    font-size:.9rem;
    font-weight:700;
    margin:0;
}

.keputusan-item .desc {
    font-size:.76rem;
    color:var(--ink-soft);
    margin:3px 0 0;
}

.btn-submit {
    width:100%;
    padding:13px;
    background:var(--blue);
    color:#fff;
    border:0;
    border-radius:8px;
    font-weight:700;
}

.btn-submit:hover { background:#1e40af; }

.hasil-card {
    background:var(--teal-tint);
    border:1px solid #a7f3d0;
    border-radius:12px;
    padding:20px;
    margin-bottom:22px;
}

.hasil-grid {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:10px;
    margin-top:15px;
}

.hasil-item {
    background:#fff;
    border:1px solid #d1fae5;
    border-radius:8px;
    padding:13px;
    text-align:center;
}

.hasil-item .val {
    font-size:1.2rem;
    font-weight:800;
    color:var(--teal);
}

.hasil-item .lbl {
    font-size:.72rem;
    color:var(--ink-soft);
}

.alert-custom {
    padding:15px 18px;
    border-radius:10px;
    margin-bottom:20px;
}

.alert-custom.success {
    background:var(--teal-tint);
    color:var(--teal);
}

.alert-custom.danger {
    background:var(--danger-tint);
    color:var(--danger);
}

.empty-state {
    text-align:center;
    padding:60px 20px;
    color:var(--ink-soft);
}

.empty-state i {
    font-size:3rem;
    display:block;
    margin-bottom:12px;
}

@media(max-width:768px) {
    .sidebar { left:-250px; }
    .main-content { margin-left:0; }
    .content-area { padding:18px; }
    .form-card { padding:18px; }
    .detail-grid,.hasil-grid { grid-template-columns:1fr; }
    .keputusan-group { grid-template-columns:1fr; }
    .table-excel { font-size:.72rem; }
}
</style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

<?php include 'header.php'; ?>

<div class="content-area">

<?php if ($mode === 'daftar'): ?>

    <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <div class="eyebrow">Reviewer Panel</div>
            <h3>Daftar Karya Video</h3>
        </div>

        <span class="text-muted small">
            Reviewer: <?= e($nama_reviewer) ?>
        </span>
    </div>

    <?php if ($show_alert): ?>
        <div class="alert-custom success">
            <i class="bi bi-check-circle-fill"></i>
            Penilaian berhasil disimpan ke database.
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon blue">
                    <i class="bi bi-camera-video"></i>
                </div>
                <div>
                    <p class="num"><?= $total ?></p>
                    <p class="label">Total Video</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon amber">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <p class="num"><?= $belum ?></p>
                    <p class="label">Belum Dinilai</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="icon teal">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <p class="num"><?= $sudah ?></p>
                    <p class="label">Sudah Dinilai</p>
                </div>
            </div>
        </div>

    </div>

    <div class="filter-tabs">

        <a href="?filter=semua"
           class="<?= $filter_status === 'semua' ? 'active' : '' ?>">
            Semua <span class="count"><?= $total ?></span>
        </a>

        <a href="?filter=belum"
           class="<?= $filter_status === 'belum' ? 'active' : '' ?>">
            Belum Dinilai <span class="count"><?= $belum ?></span>
        </a>

        <a href="?filter=sudah"
           class="<?= $filter_status === 'sudah' ? 'active' : '' ?>">
            Sudah Dinilai <span class="count"><?= $sudah ?></span>
        </a>

    </div>

    <?php
    $ada = false;

    foreach ($daftar_karya as $id => $k):

        $sudah_dinilai = isset($penilaian_video[$id]);

        if ($filter_status === 'belum' && $sudah_dinilai) continue;
        if ($filter_status === 'sudah' && !$sudah_dinilai) continue;

        $ada = true;
        $hasil = $penilaian_video[$id] ?? null;
    ?>

        <div class="karya-card">

            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                <div style="flex:1;min-width:230px;">

                    <div class="d-flex gap-2 flex-wrap">

                        <span class="badge-jenis">
                            <i class="bi bi-camera-video"></i>
                            Video
                        </span>

                        <?php if ($sudah_dinilai): ?>
                            <span class="badge-status sudah">
                                <i class="bi bi-check-circle"></i>
                                Sudah Dinilai
                            </span>
                        <?php else: ?>
                            <span class="badge-status belum">
                                <i class="bi bi-clock"></i>
                                Belum Dinilai
                            </span>
                        <?php endif; ?>

                    </div>

                    <div class="judul"><?= e($k['judul']) ?></div>

                    <p class="meta">
                        Diajukan oleh: <strong><?= e($k['pengusul']) ?></strong>
                        <br>
                        NIDN: <strong><?= e($k['nidn']) ?></strong>
                        <br>
                        Program Studi: <strong><?= e($k['jurusan']) ?></strong>
                        <br>
                        Mata Kuliah: <strong><?= e($k['mata_kuliah']) ?></strong>
                        <br>
                        Tanggal Pengajuan:
                        <strong><?= e(tglIndo($k['tanggal'])) ?></strong>
                        <br>
                        Jumlah Video:
                        <strong><?= (int)$k['jumlah_video'] ?></strong>
                    </p>

                    <?php if ($hasil): ?>
                        <p class="meta mt-2">
                            Nilai Reviewer:
                            <strong><?= e($hasil['nilai_akhir']) ?></strong>
                            &nbsp;·&nbsp;
                            Keputusan:
                            <strong><?= e(ucfirst($hasil['status_penilaian'])) ?></strong>
                        </p>
                    <?php endif; ?>

                </div>

                <div>
                    <?php if ($sudah_dinilai): ?>
                        <a href="?id=<?= $id ?>" class="btn-buka success">
                            <i class="bi bi-eye"></i>
                            Lihat Hasil
                        </a>
                    <?php else: ?>
                        <a href="?id=<?= $id ?>" class="btn-buka">
                            <i class="bi bi-pencil-square"></i>
                            Buka & Nilai
                        </a>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    <?php endforeach; ?>

    <?php if (!$ada): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>Tidak ada pengajuan video pada filter ini.</p>
        </div>
    <?php endif; ?>


<?php else: ?>

    <div class="page-head">
        <div class="eyebrow">Reviewer Panel · Video</div>
        <h3><?= $hasil_aktif ? 'Detail Penilaian Video' : 'Form Penilaian Video' ?></h3>
    </div>

    <div class="mb-4">
        <a href="<?= $self ?>" class="btn-back">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Daftar Video
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert-custom danger">
            <strong>Periksa kembali:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="form-card">

        <!-- INFORMASI KARYA -->

        <div class="karya-info">

            <h5>
                <span class="badge-jenis">Video</span>
                <?= e($karya_aktif['judul']) ?>
            </h5>

            <p class="meta">
                Diajukan oleh:
                <strong><?= e($karya_aktif['pengusul']) ?></strong>
                <br>
                NIDN: <strong><?= e($karya_aktif['nidn']) ?></strong>
                <br>
                Program Studi: <strong><?= e($karya_aktif['jurusan']) ?></strong>
                <br>
                Mata Kuliah: <strong><?= e($karya_aktif['mata_kuliah']) ?></strong>
                <br>
                Tanggal Pengajuan:
                <strong><?= e(tglIndo($karya_aktif['tanggal'])) ?></strong>
            </p>

            <div class="detail-grid">

                <div class="detail-item">
                    <div class="lbl">Jumlah Video</div>
                    <div class="val">
                        <?= (int)$karya_aktif['jumlah_video'] ?> Video
                    </div>
                </div>

                <div class="detail-item">
                    <div class="lbl">Jenis Karya</div>
                    <div class="val">Video Digital</div>
                </div>

                <div class="detail-item">
                    <div class="lbl">ID Pengajuan</div>
                    <div class="val">#<?= $id_aktif ?></div>
                </div>

            </div>

            <?php if (!empty($karya_aktif['link_rps'])): ?>
                <a href="<?= e($karya_aktif['link_rps']) ?>"
                   target="_blank"
                   rel="noopener"
                   class="btn-lihat-karya mt-3">
                    <i class="bi bi-box-arrow-up-right"></i>
                    Lihat Link RPS
                </a>
            <?php endif; ?>

            <?php if (!empty($karya_aktif['produk'])): ?>
                <div class="mt-3">
                    <strong class="small">Daftar Produk Video:</strong>
                    <ul class="small mt-2 mb-0">
                        <?php foreach ($karya_aktif['produk'] as $produk): ?>
                            <li>
                                <?= e($produk['judul'] ?? '-') ?>
                                — <?= e($produk['jumlah'] ?? 0) ?> produk
                                — <?= e($produk['tipe'] ?? '-') ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        </div>


        <?php if ($hasil_aktif): ?>

            <!-- HASIL PENILAIAN -->

            <?php
            $detail_hasil = json_decode(
                $hasil_aktif['skor_detail_json'] ?? '',
                true
            );

            if (!is_array($detail_hasil)) $detail_hasil = [];
            ?>

            <div class="hasil-card">

                <h6 class="fw-bold">
                    <i class="bi bi-check-circle-fill"></i>
                    Penilaian berhasil disimpan
                </h6>

                <p class="small mb-2">
                    Reviewer: <strong><?= e($hasil_aktif['nama_reviewer']) ?></strong>
                    <br>
                    Tanggal:
                    <strong><?= e($hasil_aktif['tanggal_penilaian']) ?></strong>
                </p>

                <div class="hasil-grid">

                    <div class="hasil-item">
                        <div class="val">
                            <?= e($hasil_aktif['nilai_akhir']) ?>
                        </div>
                        <div class="lbl">Nilai Reviewer</div>
                    </div>

                    <div class="hasil-item">
                        <div class="val">
                            <?= e(ucfirst($hasil_aktif['status_penilaian'])) ?>
                        </div>
                        <div class="lbl">Keputusan</div>
                    </div>

                    <div class="hasil-item">
                        <div class="val">
                            <?= count($detail_hasil) ?>
                        </div>
                        <div class="lbl">Kriteria Tersimpan</div>
                    </div>

                </div>

            </div>

            <h6 class="form-section-title">Rincian Skor Penilaian</h6>

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Kriteria</th>
                            <th>Skor</th>
                            <th>Bobot</th>
                            <th>Nilai</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($kriteria_video as $group): ?>

                        <tr class="table-secondary">
                            <td colspan="4">
                                <strong><?= e($group['label']) ?></strong>
                            </td>
                        </tr>

                        <?php foreach ($group['items'] as $item):

                            $d = $detail_hasil[$item['id']] ?? null;

                        ?>

                            <tr>
                                <td><?= e($item['label']) ?></td>
                                <td class="text-center">
                                    <?= e($d['skor'] ?? '-') ?>
                                </td>
                                <td class="text-center">
                                    <?= e($d['bobot'] ?? $item['bobot']) ?>
                                </td>
                                <td class="text-center fw-bold">
                                    <?= e($d['nilai'] ?? '-') ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endforeach; ?>

                    </tbody>

                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="3" class="text-end">
                                TOTAL NILAI
                            </td>
                            <td class="text-center">
                                <?= e($hasil_aktif['nilai_akhir']) ?>
                            </td>
                        </tr>
                    </tfoot>

                </table>

            </div>

            <div class="form-section">
                <h6 class="form-section-title">Catatan untuk Dosen</h6>
                <div class="form-control" style="min-height:100px;background:#f8fafc;">
                    <?= nl2br(e($hasil_aktif['catatan_reviewer'])) ?>
                </div>
            </div>

            <div class="form-section">
                <h6 class="form-section-title">Keputusan Akhir</h6>

                <?php if ($hasil_aktif['status_penilaian'] === 'layak'): ?>
                    <span class="badge-status sudah">
                        <i class="bi bi-check-circle-fill"></i>
                        Layak
                    </span>
                <?php else: ?>
                    <span class="badge-status belum">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Revisi
                    </span>
                <?php endif; ?>
            </div>

            <p class="text-muted small">
                Penilaian ini tersimpan pada database untuk reviewer
                <?= e($nama_reviewer) ?>.
            </p>


        <?php else: ?>

            <!-- FORM INPUT PENILAIAN -->

            <form
                action="<?= $self ?>?id=<?= $id_aktif ?>"
                method="POST"
            >

                <input type="hidden" name="id" value="<?= $id_aktif ?>">

                <div class="form-section">

                    <h6 class="form-section-title">
                        <span class="num">1</span>
                        Instrumen Penilaian Video (Skala 1-4)
                    </h6>

                    <div class="table-responsive">

                        <table class="table-excel">

                            <thead>
                                <tr>
                                    <th style="text-align:left;width:40%">
                                        Kriteria Penilaian
                                    </th>
                                    <th>Bobot</th>
                                    <th colspan="4">
                                        Pilihan Skor
                                        (1=Kurang, 2=Cukup, 3=Baik, 4=Sangat Baik)
                                    </th>
                                    <th>Nilai</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php
                            $nomor_group = 0;

                            foreach ($kriteria_video as $key => $group):

                                $nomor_group++;
                            ?>

                                <tr class="<?= $key === 'durasi_video' ? 'bg-yellow' : 'bg-group' ?>">
                                    <td colspan="7">
                                        <?= e($group['label']) ?>

                                        <?php if ($key === 'durasi_video'): ?>
                                            — Pilih tepat satu jenis durasi
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <?php foreach ($group['items'] as $item):

                                    $field = 'skor_' . $item['id'];
                                    $selected = nilaiDariPost($field);

                                    $bobot = $item['bobot'];

                                    $nilai_awal = in_array(
                                        $selected,
                                        ['1','2','3','4'],
                                        true
                                    )
                                        ? round(((int)$selected / 4) * $bobot, 2)
                                        : 0;

                                ?>

                                    <tr>

                                        <td><?= e($item['label']) ?></td>

                                        <td class="bobot">
                                            <?= e($bobot) ?>
                                        </td>

                                        <td class="pilihan" colspan="4">

                                            <div class="radio-group">

                                                <?php for ($i = 1; $i <= 4; $i++): ?>

                                                    <label>
                                                        <input
                                                            type="radio"
                                                            name="<?= e($field) ?>"
                                                            value="<?= $i ?>"
                                                            <?= ((string)$selected === (string)$i) ? 'checked' : '' ?>
                                                            <?= !in_array($item['id'], ['v9a','v9b'], true) ? 'required' : '' ?>
                                                        >
                                                        <?= $i ?>
                                                    </label>

                                                <?php endfor; ?>

                                            </div>

                                        </td>

                                        <td class="nilai">
                                            <?= $nilai_awal ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endforeach; ?>

                                <tr style="background:#e2e8f0;font-weight:bold;">
                                    <td colspan="6" class="text-end">
                                        TOTAL NILAI
                                    </td>
                                    <td class="nilai" id="totalNilai">
                                        0
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i>
                        Nilai dihitung otomatis menggunakan rumus
                        (Skor / 4) × Bobot.
                    </small>

                </div>


                <!-- CATATAN -->

                <div class="form-section">

                    <h6 class="form-section-title">
                        <span class="num">2</span>
                        Catatan untuk Dosen
                    </h6>

                    <textarea
                        class="form-control"
                        name="catatan"
                        rows="4"
                        required
                        placeholder="Tulis masukan, saran perbaikan, atau catatan untuk dosen..."
                    ><?= e($_POST['catatan'] ?? '') ?></textarea>

                </div>


                <!-- KEPUTUSAN -->

                <div class="form-section">

                    <h6 class="form-section-title">
                        <span class="num">3</span>
                        Keputusan Akhir
                    </h6>

                    <div class="keputusan-group">

                        <label class="keputusan-item">

                            <input
                                type="radio"
                                name="keputusan"
                                value="Layak"
                                <?= ($_POST['keputusan'] ?? '') === 'Layak' ? 'checked' : '' ?>
                                required
                            >

                            <div>
                                <p class="title">Layak</p>
                                <p class="desc">
                                    Diteruskan ke P4M untuk proses selanjutnya.
                                </p>
                            </div>

                        </label>

                        <label class="keputusan-item">

                            <input
                                type="radio"
                                name="keputusan"
                                value="Revisi"
                                <?= ($_POST['keputusan'] ?? '') === 'Revisi' ? 'checked' : '' ?>
                                required
                            >

                            <div>
                                <p class="title">Revisi</p>
                                <p class="desc">
                                    Dikembalikan kepada dosen untuk diperbaiki.
                                </p>
                            </div>

                        </label>

                    </div>

                </div>


                <button
                    type="submit"
                    name="submit_penilaian"
                    class="btn-submit"
                >
                    <i class="bi bi-send-check"></i>
                    Kirim Penilaian
                </button>

            </form>

        <?php endif; ?>

    </div>

<?php endif; ?>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Toggle sidebar
document.getElementById('toggleSidebar')?.addEventListener('click', function() {
    document.getElementById('sidebar')?.classList.toggle('show');
});

// Kalkulasi nilai otomatis
const tabel = document.querySelector('.table-excel');

if (tabel) {

    const radios = tabel.querySelectorAll('input[type="radio"]');

    function hitungTotal() {

        let total = 0;

        tabel.querySelectorAll('tbody tr').forEach(row => {

            const nilaiCell = row.querySelector('.nilai');

            if (!nilaiCell) return;

            if (
                row.classList.contains('bg-group') ||
                row.classList.contains('bg-yellow')
            ) return;

            total += parseFloat(nilaiCell.innerText) || 0;
        });

        const totalCell = document.getElementById('totalNilai');

        if (totalCell) {
            totalCell.innerText = total.toFixed(2);
        }
    }

    radios.forEach(radio => {

        radio.addEventListener('change', function() {

            // Durasi harus memilih tepat satu.
            if (
                this.name === 'skor_v9a' ||
                this.name === 'skor_v9b'
            ) {

                const otherName =
                    this.name === 'skor_v9a'
                    ? 'skor_v9b'
                    : 'skor_v9a';

                document.querySelectorAll(
                    `input[name="${otherName}"]`
                ).forEach(input => {
                    input.checked = false;

                    const row = input.closest('tr');
                    const cell = row?.querySelector('.nilai');

                    if (cell) cell.innerText = '0';
                });
            }

            const row = this.closest('tr');

            if (!row) return;

            const bobot = parseFloat(row.cells[1].innerText) || 0;
            const skor = parseInt(this.value) || 0;

            const nilai = (skor / 4) * bobot;

            const nilaiCell = row.querySelector('.nilai');

            if (nilaiCell) {
                nilaiCell.innerText = nilai.toFixed(2);
            }

            hitungTotal();
        });

    });

    // Hitung nilai awal jika form dikembalikan setelah validasi gagal.
    hitungTotal();
}
</script>

</body>
</html>
