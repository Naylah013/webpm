<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

/* =========================================================
   AUTENTIKASI ADMIN
========================================================= */
if (
    empty($_SESSION['login']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

/* =========================================================
   HELPER
========================================================= */
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function kembali($status, $pesan)
{
    header(
        'Location: verifikasi_buku.php?status=' .
            urlencode($status) .
            '&pesan=' .
            urlencode($pesan)
    );
    exit;
}

function badgeStatus($status)
{
    switch ($status) {
        case 'diterima':
            return ['Berkas Lengkap', 'status-complete'];

        case 'ditolak':
        case 'revisi':
            return ['Ditolak', 'status-revision'];

        default:
            return ['Menunggu', 'status-waiting'];
    }
}

/* =========================================================
   CSRF
========================================================= */
if (empty($_SESSION['csrf_verifikasi_buku'])) {
    $_SESSION['csrf_verifikasi_buku'] = bin2hex(random_bytes(32));
}

/* =========================================================
   DAFTAR JURUSAN REVIEWER
========================================================= */
$daftarJurusanReviewer = [];

$sqlJurusan = "
    SELECT DISTINCT jurusan
    FROM reviewer
    WHERE status = 'Aktif'
      AND jurusan IS NOT NULL
      AND jurusan != ''
    ORDER BY jurusan ASC
";

$resultJurusan = mysqli_query($koneksi, $sqlJurusan);

if ($resultJurusan) {
    while ($row = mysqli_fetch_assoc($resultJurusan)) {
        $daftarJurusanReviewer[] = $row['jurusan'];
    }
}

/* =========================================================
   DAFTAR REVIEWER AKTIF
========================================================= */
$daftarReviewer = [];

$sqlReviewer = "
    SELECT id_reviewer, nama, email, jurusan
    FROM reviewer
    WHERE status = 'Aktif'
    ORDER BY nama ASC
";

$resultReviewer = mysqli_query($koneksi, $sqlReviewer);

if ($resultReviewer) {
    while ($row = mysqli_fetch_assoc($resultReviewer)) {
        $daftarReviewer[] = $row;
    }
}

/* =========================================================
   PROSES FORM ADMIN
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_verifikasi_buku']) ||
        !hash_equals($_SESSION['csrf_verifikasi_buku'], $token)
    ) {
        kembali('error', 'Token keamanan tidak valid.');
    }

    $idPengajuan = filter_var(
        $_POST['id_pengajuan'] ?? null,
        FILTER_VALIDATE_INT
    );

    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_admin'] ?? '');
    $jurusanReviewer = trim($_POST['jurusan_reviewer'] ?? '');

    if (!$idPengajuan || $idPengajuan <= 0) {
        kembali('error', 'ID pengajuan tidak valid.');
    }

    if (!in_array($aksi, ['lengkap', 'tolak'], true)) {
        kembali('error', 'Aksi tidak dikenali.');
    }

    if ($aksi === 'tolak' && $catatan === '') {
        kembali('error', 'Catatan penolakan wajib diisi.');
    }

    /* =====================================================
       CEK PENGAJUAN
    ===================================================== */
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_pengajuan
         FROM pengajuan_buku_isbn
         WHERE id_pengajuan = ?
         LIMIT 1"
    );

    if (!$stmt) {
        kembali('error', 'Gagal memeriksa data pengajuan.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pengajuanAda = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$pengajuanAda) {
        kembali('error', 'Data pengajuan tidak ditemukan.');
    }

    /* =====================================================
       VALIDASI MULTI REVIEWER
    ===================================================== */
    $idReviewerDipilih = [];

    if ($aksi === 'lengkap') {

        $inputReviewer = $_POST['id_reviewer'] ?? [];

        if (!is_array($inputReviewer)) {
            kembali('error', 'Format pilihan reviewer tidak valid.');
        }

        foreach ($inputReviewer as $id) {

            $id = filter_var($id, FILTER_VALIDATE_INT);

            if (!$id || $id <= 0) {
                kembali('error', 'Terdapat ID reviewer yang tidak valid.');
            }

            $idReviewerDipilih[] = (int)$id;
        }

        $idReviewerDipilih = array_values(
            array_unique($idReviewerDipilih)
        );

        if (empty($idReviewerDipilih)) {
            kembali('error', 'Pilih minimal satu reviewer.');
        }

        if ($jurusanReviewer === '') {
            kembali('error', 'Pilih jurusan reviewer terlebih dahulu.');
        }

        $placeholder = implode(
            ',',
            array_fill(0, count($idReviewerDipilih), '?')
        );

        $types = 's' . str_repeat('i', count($idReviewerDipilih));

        $sqlValidasi = "
            SELECT id_reviewer
            FROM reviewer
            WHERE status = 'Aktif'
              AND jurusan = ?
              AND id_reviewer IN ($placeholder)
        ";

        $stmt = mysqli_prepare($koneksi, $sqlValidasi);

        if (!$stmt) {
            kembali('error', 'Gagal memvalidasi reviewer.');
        }

        $params = array_merge(
            [$jurusanReviewer],
            $idReviewerDipilih
        );

        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);

        $resultValidasi = mysqli_stmt_get_result($stmt);

        $reviewerValid = [];

        while ($row = mysqli_fetch_assoc($resultValidasi)) {
            $reviewerValid[] = (int)$row['id_reviewer'];
        }

        mysqli_stmt_close($stmt);

        sort($reviewerValid);

        $idReviewerDipilihSorted = $idReviewerDipilih;
        sort($idReviewerDipilihSorted);

        if ($reviewerValid !== $idReviewerDipilihSorted) {
            kembali(
                'error',
                'Ada reviewer yang tidak aktif atau tidak sesuai dengan jurusan yang dipilih.'
            );
        }
    }

    /* =====================================================
       STATUS VERIFIKASI
    ===================================================== */
    $namaAdmin = $_SESSION['username']
        ?? $_SESSION['nama']
        ?? 'Admin P4M';

    if ($aksi === 'lengkap') {
        $statusVerifikasi = 'diterima';
        $statusPengajuan = 'sedang_diperiksa';
        $catatan = '';
    } else {
        $statusVerifikasi = 'ditolak';
        $statusPengajuan = 'ditolak';
        $jurusanReviewer = '';
    }

    /* =====================================================
       TRANSAKSI DATABASE
    ===================================================== */
    mysqli_begin_transaction($koneksi);

    try {

        if ($aksi === 'lengkap') {

            /* ---------------------------------------------
               AMBIL SEMUA PENUGASAN LAMA
            --------------------------------------------- */
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT id_reviewer, status_penugasan
                 FROM penugasan_reviewer_buku
                 WHERE id_pengajuan = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($koneksi));
            }

            mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
            mysqli_stmt_execute($stmt);

            $resultLama = mysqli_stmt_get_result($stmt);

            $reviewerLama = [];

            while ($row = mysqli_fetch_assoc($resultLama)) {
                $reviewerLama[] = (int)$row['id_reviewer'];
            }

            mysqli_stmt_close($stmt);

            /* ---------------------------------------------
               CARI REVIEWER YANG TIDAK DIPILIH LAGI
            --------------------------------------------- */
            $reviewerDihapus = array_diff(
                $reviewerLama,
                $idReviewerDipilih
            );

            /* ---------------------------------------------
               NONAKTIFKAN PENUGASAN LAMA

               Riwayat penilaian tidak dihapus.
               Status hanya diubah menjadi Dibatalkan.
            --------------------------------------------- */
            if (!empty($reviewerDihapus)) {

                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE penugasan_reviewer_buku
                     SET status_penugasan = 'Dibatalkan'
                     WHERE id_pengajuan = ?
                       AND id_reviewer = ?"
                );

                if (!$stmt) {
                    throw new Exception(mysqli_error($koneksi));
                }

                foreach ($reviewerDihapus as $idReviewerHapus) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ii',
                        $idPengajuan,
                        $idReviewerHapus
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception(mysqli_stmt_error($stmt));
                    }
                }

                mysqli_stmt_close($stmt);
            }

            /* ---------------------------------------------
               SIMPAN / AKTIFKAN REVIEWER TERPILIH

               Jika sebelumnya Dibatalkan, reviewer yang
               dipilih kembali akan diaktifkan.

               Jika sudah memiliki penilaian selesai,
               statusnya tetap Selesai.
            --------------------------------------------- */
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO penugasan_reviewer_buku
                    (id_pengajuan, id_reviewer, status_penugasan)
                 VALUES (?, ?, 'Menunggu')
                 ON DUPLICATE KEY UPDATE
                    status_penugasan = CASE
                        WHEN EXISTS (
                            SELECT 1
                            FROM penilaian_buku pb
                            WHERE pb.id_pengajuan = VALUES(id_pengajuan)
                              AND pb.id_reviewer = VALUES(id_reviewer)
                              AND pb.status_penilaian = 'selesai'
                        )
                        THEN 'Selesai'
                        ELSE 'Menunggu'
                    END"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($koneksi));
            }

            foreach ($idReviewerDipilih as $idReviewer) {

                mysqli_stmt_bind_param(
                    $stmt,
                    'ii',
                    $idPengajuan,
                    $idReviewer
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }
            }

            mysqli_stmt_close($stmt);
        } else {

            /* ---------------------------------------------
               JIKA DITOLAK, NONAKTIFKAN SEMUA PENUGASAN
               YANG MASIH AKTIF.

               Riwayat penilaian tetap disimpan.
            --------------------------------------------- */
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE penugasan_reviewer_buku
                 SET status_penugasan = 'Dibatalkan'
                 WHERE id_pengajuan = ?
                   AND status_penugasan != 'Dibatalkan'"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($koneksi));
            }

            mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);
        }

        /* ---------------------------------------------
           REVIEWER UTAMA UNTUK KOMPATIBILITAS DATA LAMA
        --------------------------------------------- */
        $idReviewerUtama = null;

        if ($aksi === 'lengkap' && !empty($idReviewerDipilih)) {
            $idReviewerUtama = $idReviewerDipilih[0];
        }

        /* ---------------------------------------------
           SIMPAN VERIFIKASI ADMIN
        --------------------------------------------- */
        $sqlVerifikasi = "
            INSERT INTO verifikasi_buku_isbn
            (
                id_pengajuan,
                status_verifikasi,
                catatan_admin,
                tanggal_verifikasi,
                diverifikasi_oleh,
                jurusan_reviewer,
                id_reviewer
            )
            VALUES (?, ?, ?, NOW(), ?, ?, ?)

            ON DUPLICATE KEY UPDATE
                status_verifikasi = VALUES(status_verifikasi),
                catatan_admin = VALUES(catatan_admin),
                tanggal_verifikasi = NOW(),
                diverifikasi_oleh = VALUES(diverifikasi_oleh),
                jurusan_reviewer = VALUES(jurusan_reviewer),
                id_reviewer = VALUES(id_reviewer)
        ";

        $stmt = mysqli_prepare($koneksi, $sqlVerifikasi);

        if (!$stmt) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param(
            $stmt,
            'issssi',
            $idPengajuan,
            $statusVerifikasi,
            $catatan,
            $namaAdmin,
            $jurusanReviewer,
            $idReviewerUtama
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        /* ---------------------------------------------
           UPDATE STATUS PENGAJUAN UTAMA
        --------------------------------------------- */
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE pengajuan_buku_isbn
             SET status_pengajuan = ?,
                 catatan_admin = ?,
                 tanggal_verifikasi = NOW(),
                 updated_at = NOW()
             WHERE id_pengajuan = ?"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param(
            $stmt,
            'ssi',
            $statusPengajuan,
            $catatan,
            $idPengajuan
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        mysqli_commit($koneksi);
    } catch (Throwable $ex) {

        mysqli_rollback($koneksi);

        error_log(
            'Verifikasi Buku ISBN: ' . $ex->getMessage()
        );

        kembali(
            'error',
            'Gagal menyimpan perubahan. Periksa kembali struktur database atau log server.'
        );
    }

    /* =====================================================
       NOTIFIKASI
    ===================================================== */
    if ($aksi === 'lengkap') {

        kembali(
            'success',
            'Penugasan berhasil diperbarui. ' .
                count($idReviewerDipilih) .
                ' reviewer sekarang tercatat dalam daftar reviewer.'
        );
    }

    kembali(
        'success',
        'Pengajuan berhasil ditolak. Penugasan reviewer yang aktif telah dibatalkan.'
    );
}

/* =========================================================
   PENCARIAN DATA PENGAJUAN
========================================================= */
$keyword = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.jurusan_pengusul,
        p.nidn_pengusul,
        p.judul_naskah,
        p.lampiran_a_json,
        p.biodata_penulis_json,
        p.riwayat_json,
        p.file_lampiran_a,
        p.file_lampiran_b,
        p.file_naskah,
        p.file_rps,
        p.status_pengajuan,
        p.tanggal_pengajuan,

        v.status_verifikasi,
        v.catatan_admin,
        v.tanggal_verifikasi,
        v.diverifikasi_oleh,
        v.jurusan_reviewer

    FROM pengajuan_buku_isbn p

    LEFT JOIN verifikasi_buku_isbn v
        ON p.id_pengajuan = v.id_pengajuan

    WHERE 1=1
";

$params = [];
$types = '';

if ($keyword !== '') {

    $sql .= "
        AND (
            p.nama_pengusul LIKE ?
            OR p.jurusan_pengusul LIKE ?
            OR p.nidn_pengusul LIKE ?
            OR p.judul_naskah LIKE ?
        )
    ";

    $cari = '%' . $keyword . '%';

    $params = [$cari, $cari, $cari, $cari];
    $types = 'ssss';
}

$sql .= " ORDER BY p.tanggal_pengajuan DESC";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die('Gagal mengambil data pengajuan Buku ISBN.');
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    $row['status_verifikasi'] =
        $row['status_verifikasi'] ?? 'menunggu';

    $data[] = $row;
}

mysqli_stmt_close($stmt);

/* =========================================================
   AMBIL PENUGASAN REVIEWER AKTIF DAN PROGRES
========================================================= */
$daftarPenugasan = [];

$sqlPenugasan = "
    SELECT
        pr.id_pengajuan,
        pr.id_reviewer,
        pr.status_penugasan,
        pr.tanggal_penugasan,
        r.nama,
        r.email,
        r.jurusan,

        COUNT(DISTINCT pb.id_penilaian) AS jumlah_penilaian,

        COUNT(DISTINCT CASE
            WHEN pb.status_penilaian = 'selesai' THEN pb.id_penilaian
            ELSE NULL
        END) AS jumlah_selesai

    FROM penugasan_reviewer_buku pr

    INNER JOIN reviewer r
        ON pr.id_reviewer = r.id_reviewer

    LEFT JOIN penilaian_buku pb
        ON pb.id_pengajuan = pr.id_pengajuan
       AND pb.id_reviewer = pr.id_reviewer

    WHERE pr.status_penugasan != 'Dibatalkan'

    GROUP BY
        pr.id_pengajuan,
        pr.id_reviewer,
        pr.status_penugasan,
        pr.tanggal_penugasan,
        r.nama,
        r.email,
        r.jurusan

    ORDER BY r.nama ASC
";

$resultPenugasan = mysqli_query($koneksi, $sqlPenugasan);

if ($resultPenugasan) {

    while ($row = mysqli_fetch_assoc($resultPenugasan)) {

        $id = (int)$row['id_pengajuan'];

        if (!isset($daftarPenugasan[$id])) {
            $daftarPenugasan[$id] = [];
        }

        $daftarPenugasan[$id][] = $row;
    }
}

/* =========================================================
   STATISTIK
========================================================= */
$total = count($data);
$menunggu = 0;
$lengkap = 0;
$ditolak = 0;

foreach ($data as $item) {

    if ($item['status_verifikasi'] === 'menunggu') {
        $menunggu++;
    } elseif ($item['status_verifikasi'] === 'diterima') {
        $lengkap++;
    } elseif (
        in_array(
            $item['status_verifikasi'],
            ['ditolak', 'revisi'],
            true
        )
    ) {
        $ditolak++;
    }
}

/* =========================================================
   HEADER
========================================================= */
include 'header.php';
?>

<style>
    .verification-card {
        border: 1px solid #e8edf4;
        border-radius: 14px;
        box-shadow: 0 5px 22px rgba(16, 24, 40, .045);
    }

    .stat-number {
        font-size: 27px;
        font-weight: 700;
        line-height: 1.2;
        margin: 5px 0;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-waiting {
        background: #fff3cd;
        color: #856404;
    }

    .status-complete {
        background: #d1e7dd;
        color: #0f5132;
    }

    .status-revision {
        background: #f8d7da;
        color: #842029;
    }

    .file-item {
        background: #f8f9fa;
        padding: 13px;
        border-radius: 8px;
        margin-bottom: 9px;
    }

    .file-item a {
        text-decoration: none;
    }

    .file-item a:hover {
        text-decoration: underline;
    }

    .verification-card .card-body {
        padding: 22px;
    }

    .table td {
        vertical-align: middle;
    }

    .book-title {
        font-weight: 600;
        color: #344054;
    }

    .modal-content {
        border: none;
        border-radius: 12px;
    }

    .modal-header {
        border-bottom: 1px solid #eee;
    }

    .reviewer-assignment {
        padding: 16px;
        background: #f3f8ff;
        border: 1px solid #dceaff;
        border-radius: 10px;
    }

    .reviewer-box {
        border: 1px solid #dce3ed;
        border-radius: 9px;
        background: #fff;
        padding: 12px;
        max-height: 240px;
        overflow-y: auto;
    }

    .reviewer-option {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 9px;
        border-bottom: 1px solid #f0f2f5;
        cursor: pointer;
    }

    .reviewer-option:last-child {
        border-bottom: none;
    }

    .reviewer-option:hover {
        background: #f5f8fc;
    }

    .reviewer-option input {
        margin-top: 4px;
    }

    .reviewer-option small {
        display: block;
        color: #667085;
    }

    .reviewer-summary {
        font-size: 13px;
        color: #475467;
    }

    .reviewer-pill {
        display: inline-block;
        padding: 5px 9px;
        background: #eaf2ff;
        color: #2458a6;
        border-radius: 20px;
        font-size: 12px;
        margin: 3px 3px 3px 0;
    }

    .table thead th {
        color: #475467;
        font-size: .78rem;
        text-transform: uppercase;
        letter-spacing: .035em;
        white-space: nowrap;
    }

    .editor-reviewer {
        display: none;
    }

    .editor-reviewer.show {
        display: block;
    }

    @media (max-width: 768px) {
        .container-fluid {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }

        .verification-card .card-body {
            padding: 16px;
        }
    }
</style>

<div class="container-fluid pt-4 px-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Verifikasi Berkas Buku ISBN</h4>
            <p class="text-muted mb-0">
                Pemeriksaan kelengkapan dokumen pengajuan fasilitasi Buku ISBN.
            </p>
        </div>

        <span class="badge bg-primary p-2">
            <i class="fa fa-book me-1"></i>
            Buku ISBN
        </span>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['status'], $_GET['pesan'])): ?>
        <div class="alert alert-<?= $_GET['status'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <?= e($_GET['pesan']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Total Pengajuan</div>
                <div class="stat-number"><?= $total ?></div>
                <small class="text-muted">Seluruh pengajuan</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Menunggu Pemeriksaan</div>
                <div class="stat-number text-warning"><?= $menunggu ?></div>
                <small class="text-muted">Belum diperiksa</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Berkas Lengkap</div>
                <div class="stat-number text-success"><?= $lengkap ?></div>
                <small class="text-muted">Ditugaskan ke reviewer</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Ditolak</div>
                <div class="stat-number text-danger"><?= $ditolak ?></div>
                <small class="text-muted">Dengan catatan penolakan</small>
            </div>
        </div>

    </div>

    <!-- TABEL -->
    <div class="card verification-card">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="mb-1">Daftar Pengajuan Buku ISBN</h5>
                    <small class="text-muted">
                        Periksa dokumen dan tentukan reviewer yang menerima pengajuan.
                    </small>
                </div>

                <form method="GET" class="d-flex gap-2 mt-2">
                    <input
                        type="text"
                        name="cari"
                        class="form-control"
                        style="max-width:280px"
                        placeholder="Cari judul, dosen, atau NIDN..."
                        value="<?= e($keyword) ?>">

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search"></i>
                    </button>

                    <?php if ($keyword !== ''): ?>
                        <a href="verifikasi_buku.php" class="btn btn-light border">
                            Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Judul Buku</th>
                            <th>Nama Dosen</th>
                            <th>NIDN</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Reviewer Tujuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($data)): ?>

                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fa fa-folder-open fs-2 d-block mb-2"></i>
                                    Belum ada pengajuan Buku ISBN.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($data as $i => $item): ?>

                                <?php
                                $id = (int)$item['id_pengajuan'];

                                [$statusText, $statusClass] = badgeStatus(
                                    $item['status_verifikasi']
                                );

                                $reviewerPengajuan =
                                    $daftarPenugasan[$id] ?? [];
                                ?>

                                <tr>
                                    <td><?= $i + 1 ?></td>

                                    <td>
                                        <div class="book-title">
                                            <?= e($item['judul_naskah']) ?>
                                        </div>
                                    </td>

                                    <td><?= e($item['nama_pengusul']) ?></td>

                                    <td><?= e($item['nidn_pengusul']) ?></td>

                                    <td>
                                        <?= !empty($item['tanggal_pengajuan'])
                                            ? e(date('d-m-Y', strtotime($item['tanggal_pengajuan'])))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= e($statusClass) ?>">
                                            <?= e($statusText) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if (!empty($reviewerPengajuan)): ?>

                                            <div class="fw-semibold">
                                                <?= count($reviewerPengajuan) ?> reviewer
                                            </div>

                                            <small class="text-muted">
                                                <?php
                                                $nama = [];

                                                foreach ($reviewerPengajuan as $r) {
                                                    $nama[] = $r['nama'];
                                                }

                                                echo e(implode(', ', $nama));
                                                ?>
                                            </small>

                                        <?php else: ?>

                                            <span class="text-muted small">
                                                Belum ditentukan
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#detailBuku<?= $id ?>">
                                            <i class="fa fa-eye me-1"></i>
                                            Periksa
                                        </button>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 mt-3">
                <small class="text-muted">
                    Menampilkan <?= count($data) ?> pengajuan.
                </small>

                <small class="text-muted">
                    P4M Politeknik Negeri Batam
                </small>
            </div>

        </div>
    </div>
</div>

<!-- =====================================================
     MODAL DETAIL PENGAJUAN
===================================================== -->
<?php foreach ($data as $item): ?>

    <?php
    $id = (int)$item['id_pengajuan'];

    $lampiranA = json_decode(
        $item['lampiran_a_json'] ?? '',
        true
    );

    if (!is_array($lampiranA)) {
        $lampiranA = [];
    }

    $status = $item['status_verifikasi'];

    $reviewerPengajuan = $daftarPenugasan[$id] ?? [];

    $bolehVerifikasi = in_array(
        $status,
        ['menunggu', 'revisi', 'ditolak'],
        true
    );

    $bolehKelolaReviewer = $status === 'diterima';

    $reviewerTerpilih = [];

    foreach ($reviewerPengajuan as $r) {
        $reviewerTerpilih[] = (int)$r['id_reviewer'];
    }

    $jurusanTerpilih = $item['jurusan_reviewer'] ?? '';

    if ($jurusanTerpilih === '' && !empty($reviewerPengajuan)) {
        $jurusanTerpilih = $reviewerPengajuan[0]['jurusan'];
    }

    $editorAwalTerbuka = $bolehVerifikasi || !$bolehKelolaReviewer;
    ?>

    <div
        class="modal fade"
        id="detailBuku<?= $id ?>"
        tabindex="-1"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold">
                            Pemeriksaan Berkas Buku ISBN
                        </h5>

                        <small class="text-muted">
                            ID Pengajuan #<?= $id ?>
                        </small>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <!-- INFORMASI DOSEN -->
                    <h6 class="fw-bold mb-3">Informasi Pengajuan</h6>

                    <div class="row mb-3">

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">Nama Dosen</small>
                            <div class="fw-bold">
                                <?= e($item['nama_pengusul']) ?>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">Jurusan</small>
                            <div class="fw-bold">
                                <?= e($item['jurusan_pengusul'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">NIDN/NIDK/NIP/NIK</small>
                            <div class="fw-bold">
                                <?= e($item['nidn_pengusul']) ?>
                            </div>
                        </div>

                        <div class="col-md-12 mb-3">
                            <small class="text-muted">Judul Naskah</small>
                            <div class="fw-bold">
                                <?= e($item['judul_naskah']) ?>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">Tanggal Pengajuan</small>
                            <div><?= e($item['tanggal_pengajuan']) ?></div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">Status Pengajuan Dosen</small>
                            <div><?= e($item['status_pengajuan']) ?></div>
                        </div>

                    </div>

                    <hr>

                    <!-- LAMPIRAN A -->
                    <h6 class="fw-bold mb-3">Data Lampiran A</h6>

                    <?php
                    $fieldLampiran = [
                        'nama_lengkap' => 'Nama Lengkap',
                        'gelar_akademik' => 'Gelar Akademik',
                        'nidn_nidk_nip_nik' => 'NIDN/NIDK/NIP/NIK',
                        'judul_naskah' => 'Judul Naskah',
                        'nama_penulis' => 'Nama Penulis'
                    ];
                    ?>

                    <div class="row mb-3">

                        <?php foreach ($fieldLampiran as $key => $label): ?>

                            <?php if (!empty($lampiranA[$key])): ?>

                                <div class="col-md-6 mb-2">
                                    <small class="text-muted">
                                        <?= e($label) ?>
                                    </small>

                                    <div><?= e($lampiranA[$key]) ?></div>
                                </div>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                    <hr>

                    <!-- BERKAS -->
                    <h6 class="fw-bold mb-3">Daftar Berkas Pengajuan</h6>

                    <?php
                    $berkas = [
                        [
                            'label' => 'Surat Pernyataan (Lampiran A)',
                            'path' => $item['file_lampiran_a']
                        ],
                        [
                            'label' => 'Biodata Penulis (Lampiran B)',
                            'path' => $item['file_lampiran_b']
                        ],
                        [
                            'label' => 'Berkas Buku Lengkap (PDF)',
                            'path' => $item['file_naskah']
                        ],
                        [
                            'label' => 'RPS Bahan Ajar (PDF)',
                            'path' => $item['file_rps'] ?? ''
                        ]
                    ];
                    ?>

                    <?php foreach ($berkas as $file): ?>

                        <?php
                        $path = trim($file['path'] ?? '');

                        $validPath = (
                            $path !== '' &&
                            !str_contains($path, '..') &&
                            !str_starts_with($path, '/') &&
                            !str_contains($path, '\\')
                        );
                        ?>

                        <div class="file-item d-flex justify-content-between align-items-center flex-wrap gap-2">

                            <div>
                                <i class="fa fa-file-pdf text-danger me-2"></i>
                                <strong><?= e($file['label']) ?></strong>
                            </div>

                            <?php if ($validPath): ?>

                                <a
                                    href="../dosen/<?= e($path) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-primary">
                                    <i class="fa fa-eye me-1"></i>
                                    Buka PDF
                                </a>

                            <?php else: ?>

                                <span class="badge bg-danger">
                                    Berkas tidak tersedia
                                </span>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                    <hr>

                    <!-- CATATAN ADMIN -->
                    <?php if (!empty($item['catatan_admin'])): ?>

                        <div class="alert alert-warning">
                            <strong>Catatan verifikasi sebelumnya:</strong>

                            <div class="mt-1">
                                <?= nl2br(e($item['catatan_admin'])) ?>
                            </div>
                        </div>

                    <?php endif; ?>

                    <!-- STATUS -->
                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Status Verifikasi Admin
                        </label>

                        <div>
                            <span class="status-badge <?= e(badgeStatus($status)[1]) ?>">
                                <?= e(badgeStatus($status)[0]) ?>
                            </span>
                        </div>

                    </div>

                    <?php if (!empty($item['tanggal_verifikasi'])): ?>

                        <div class="mb-3">
                            <small class="text-muted">
                                Terakhir diperiksa:
                                <?= e($item['tanggal_verifikasi']) ?>
                            </small>
                        </div>

                    <?php endif; ?>

                    <hr>

                    <!-- DAFTAR REVIEWER -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                        <h6 class="fw-bold mb-0">
                            <i class="fa fa-users me-1"></i>
                            Daftar Reviewer
                        </h6>

                        <?php if ($bolehKelolaReviewer): ?>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                onclick="toggleEditorReviewer(<?= $id ?>)"
                                id="tombolEditReviewer<?= $id ?>">
                                <i class="fa fa-edit me-1"></i>
                                Edit Reviewer
                            </button>

                        <?php endif; ?>

                    </div>

                    <?php if (!empty($reviewerPengajuan)): ?>

                        <div class="table-responsive mb-3">

                            <table class="table table-sm table-bordered">

                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Reviewer</th>
                                        <th>Jurusan</th>
                                        <th>Progres</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($reviewerPengajuan as $r): ?>

                                        <tr>

                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e($r['nama']) ?>
                                                </div>

                                                <small class="text-muted">
                                                    <?= e($r['email']) ?>
                                                </small>
                                            </td>

                                            <td><?= e($r['jurusan']) ?></td>

                                            <td>

                                                <?php if ((int)$r['jumlah_selesai'] > 0 || $r['status_penugasan'] === 'Selesai'): ?>

                                                    <span class="badge bg-success">
                                                        Selesai
                                                    </span>

                                                <?php else: ?>

                                                    <span class="badge bg-warning text-dark">
                                                        Menunggu
                                                    </span>

                                                <?php endif; ?>

                                                <small class="d-block text-muted mt-1">
                                                    <?= (int)$r['jumlah_selesai'] > 0
                                                        ? 'Penilaian sudah dikirim'
                                                        : ((int)$r['jumlah_penilaian'] > 0
                                                            ? 'Penilaian belum selesai'
                                                            : 'Belum ada penilaian') ?>
                                                </small>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-light border">
                            Belum ada reviewer yang ditugaskan.
                        </div>

                    <?php endif; ?>

                    <!-- FORM EDIT / PENUGASAN REVIEWER -->
                    <?php if ($bolehVerifikasi || $bolehKelolaReviewer): ?>

                        <div
                            id="editorReviewer<?= $id ?>"
                            class="editor-reviewer <?= $editorAwalTerbuka ? 'show' : '' ?>">

                            <form method="POST" action="verifikasi_buku.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION['csrf_verifikasi_buku']) ?>">

                                <input
                                    type="hidden"
                                    name="id_pengajuan"
                                    value="<?= $id ?>">

                                <div class="reviewer-assignment mb-3">

                                    <h6 class="fw-bold mb-3">
                                        <i class="fa fa-user-check me-1"></i>
                                        <?= $bolehKelolaReviewer
                                            ? 'Edit Penugasan Reviewer'
                                            : 'Penugasan Reviewer' ?>
                                    </h6>

                                    <label
                                        class="form-label fw-semibold"
                                        for="jurusanReviewer<?= $id ?>">
                                        Tentukan Jurusan Reviewer
                                    </label>

                                    <select
                                        id="jurusanReviewer<?= $id ?>"
                                        name="jurusan_reviewer"
                                        class="form-select mb-3"
                                        required>

                                        <option value="">
                                            -- Pilih jurusan reviewer --
                                        </option>

                                        <?php foreach ($daftarJurusanReviewer as $jurusan): ?>

                                            <option
                                                value="<?= e($jurusan) ?>"
                                                <?= $jurusanTerpilih === $jurusan ? 'selected' : '' ?>>
                                                <?= e($jurusan) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <label class="form-label fw-semibold">
                                        Pilih Reviewer
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control mb-2"
                                        id="cariReviewer<?= $id ?>"
                                        placeholder="Cari nama reviewer...">

                                    <div
                                        class="reviewer-box"
                                        id="daftarReviewer<?= $id ?>">

                                        <?php foreach ($daftarReviewer as $reviewer): ?>

                                            <?php
                                            $idR = (int)$reviewer['id_reviewer'];

                                            $terpilih = in_array(
                                                $idR,
                                                $reviewerTerpilih,
                                                true
                                            );
                                            ?>

                                            <label
                                                class="reviewer-option"
                                                data-jurusan="<?= e($reviewer['jurusan']) ?>"
                                                data-nama="<?= e(strtolower($reviewer['nama'])) ?>">

                                                <input
                                                    type="checkbox"
                                                    name="id_reviewer[]"
                                                    value="<?= $idR ?>"
                                                    <?= $terpilih ? 'checked' : '' ?>
                                                    <?= $terpilih ? '' : 'disabled' ?>>

                                                <span>
                                                    <strong>
                                                        <?= e($reviewer['nama']) ?>
                                                    </strong>

                                                    <small>
                                                        <?= e($reviewer['email']) ?>
                                                        ·
                                                        <?= e($reviewer['jurusan']) ?>
                                                    </small>
                                                </span>

                                            </label>

                                        <?php endforeach; ?>

                                        <?php if (empty($daftarReviewer)): ?>

                                            <div class="text-muted text-center py-3">
                                                Belum ada reviewer aktif.
                                            </div>

                                        <?php endif; ?>

                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mt-2">

                                        <div class="reviewer-summary">
                                            <span id="jumlahReviewer<?= $id ?>">0</span>
                                            reviewer dipilih
                                        </div>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            id="resetReviewer<?= $id ?>">
                                            Hapus semua pilihan
                                        </button>

                                    </div>

                                    <small class="text-muted d-block mt-2">
                                        Centang reviewer yang ingin ditugaskan.
                                        Hapus centang reviewer yang ingin dibatalkan.
                                        Kamu dapat memilih beberapa reviewer sekaligus.
                                    </small>

                                    <div class="alert alert-info mt-3 mb-0">
                                        <small>
                                            Perubahan penugasan tidak menghapus riwayat
                                            penilaian yang sudah pernah dikirim reviewer.
                                            Reviewer yang dibatalkan tidak lagi menerima
                                            tugas aktif pada pengajuan ini.
                                        </small>
                                    </div>

                                </div>

                                <?php if ($bolehVerifikasi): ?>

                                    <label class="form-label fw-bold">
                                        Catatan untuk Dosen
                                    </label>

                                    <textarea
                                        name="catatan_admin"
                                        class="form-control mb-3"
                                        rows="3"
                                        placeholder="Tuliskan alasan penolakan jika pengajuan ditolak..."></textarea>

                                <?php endif; ?>

                                <div class="d-flex flex-wrap justify-content-end gap-2">

                                    <?php if ($bolehKelolaReviewer): ?>

                                        <button
                                            type="button"
                                            class="btn btn-light border"
                                            onclick="toggleEditorReviewer(<?= $id ?>)">
                                            Batal
                                        </button>

                                    <?php endif; ?>

                                    <?php if ($bolehVerifikasi): ?>

                                        <button
                                            type="submit"
                                            name="aksi"
                                            value="tolak"
                                            class="btn btn-danger"
                                            onclick="return confirm('Tolak pengajuan ini? Catatan wajib diisi.')">
                                            <i class="fa fa-times me-1"></i>
                                            Tolak Pengajuan
                                        </button>

                                    <?php endif; ?>

                                    <button
                                        type="submit"
                                        name="aksi"
                                        value="lengkap"
                                        class="btn btn-success"
                                        onclick="return konfirmasiPenugasan(<?= $id ?>)"
                                        <?= empty($daftarReviewer) ? 'disabled' : '' ?>>
                                        <i class="fa fa-save me-1"></i>

                                        <?= $bolehKelolaReviewer
                                            ? 'Simpan Perubahan'
                                            : 'Berkas Lengkap & Tugaskan' ?>
                                    </button>

                                </div>

                            </form>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-danger mb-0">
                            Pengajuan ini telah ditolak.
                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

<?php endforeach; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        document.querySelectorAll('[id^="jurusanReviewer"]').forEach(function(jurusanSelect) {

            const id = jurusanSelect.id.replace('jurusanReviewer', '');

            const daftar = document.getElementById('daftarReviewer' + id);
            const pencarian = document.getElementById('cariReviewer' + id);
            const jumlah = document.getElementById('jumlahReviewer' + id);
            const tombolReset = document.getElementById('resetReviewer' + id);

            if (!daftar || !pencarian || !jumlah) {
                return;
            }

            const opsi = Array.from(
                daftar.querySelectorAll('.reviewer-option')
            );

            function updateReviewer() {

                const jurusan = jurusanSelect.value;
                const kataKunci = pencarian.value.toLowerCase();

                opsi.forEach(function(label) {

                    const jurusanReviewer = label.dataset.jurusan;
                    const namaReviewer = label.dataset.nama || '';

                    const checkbox = label.querySelector('input[type="checkbox"]');

                    const cocokJurusan =
                        jurusan !== '' &&
                        jurusanReviewer === jurusan;

                    const cocokNama =
                        namaReviewer.includes(kataKunci);

                    label.style.display =
                        cocokJurusan && cocokNama ? 'flex' : 'none';

                    if (!cocokJurusan) {
                        checkbox.checked = false;
                        checkbox.disabled = true;
                    } else {
                        checkbox.disabled = false;
                    }
                });

                hitungPilihan();
            }

            function hitungPilihan() {

                const terpilih = daftar.querySelectorAll(
                    'input[type="checkbox"]:checked'
                );
                jumlah.textContent = terpilih.length;
            }
            jurusanSelect.addEventListener('change', updateReviewer);
            pencarian.addEventListener('input', updateReviewer);
            daftar.addEventListener('change', hitungPilihan);
            if (tombolReset) {

                tombolReset.addEventListener('click', function() {
                    daftar.querySelectorAll(
                        'input[type="checkbox"]'
                    ).forEach(function(checkbox) {
                        checkbox.checked = false;
                    });
                    hitungPilihan();
                });
            }
            updateReviewer();
        });

    });

    /* =========================================================
       TAMPILKAN / SEMBUNYIKAN EDITOR REVIEWER
    ========================================================= */
    function toggleEditorReviewer(id) {
        const editor = document.getElementById(
            'editorReviewer' + id
        );
        const tombol = document.getElementById(
            'tombolEditReviewer' + id
        );
        if (!editor) {
            return;
        }
        editor.classList.toggle('show');
        if (tombol) {
            if (editor.classList.contains('show')) {
                tombol.innerHTML = '<i class="fa fa-times me-1"></i> Tutup Edit';
            } else {
                tombol.innerHTML = '<i class="fa fa-edit me-1"></i> Edit Reviewer';
            }
        }
    }

    /* =========================================================
       KONFIRMASI PENUGASAN
    ========================================================= */
    function konfirmasiPenugasan(id) {

        const jurusan = document.getElementById(
            'jurusanReviewer' + id
        );

        const daftar = document.getElementById(
            'daftarReviewer' + id
        );

        if (!jurusan || jurusan.value === '') {
            alert('Pilih jurusan reviewer terlebih dahulu.');
            return false;
        }

        const jumlah = daftar.querySelectorAll(
            'input[type="checkbox"]:checked'
        ).length;

        if (jumlah === 0) {
            alert('Pilih minimal satu reviewer.');
            return false;
        }

        return confirm(
            'Simpan perubahan penugasan untuk ' +
            jumlah +
            ' reviewer dari jurusan ' +
            jurusan.value +
            '?'
        );
    }
</script>
<?php include 'footer.php'; ?>