
<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

/* =========================================================
   AUTENTIKASI ADMIN
========================================================= */
if (empty($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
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
    header('Location: verifikasi_buku.php?status=' . urlencode($status) . '&pesan=' . urlencode($pesan));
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

function sudahFinal($status)
{
    return in_array($status, ['diterima', 'ditolak', 'revisi'], true);
}

/* =========================================================
   CSRF
========================================================= */
if (empty($_SESSION['csrf_verifikasi_buku'])) {
    $_SESSION['csrf_verifikasi_buku'] = bin2hex(random_bytes(32));
}

/* =========================================================
   DAFTAR JURUSAN DAN REVIEWER AKTIF
========================================================= */
$daftarJurusanReviewer = [];

$resultJurusan = mysqli_query(
    $koneksi,
    "SELECT DISTINCT jurusan FROM reviewer
     WHERE status = 'Aktif'
       AND jurusan IS NOT NULL
       AND jurusan != ''
     ORDER BY jurusan ASC"
);

if ($resultJurusan) {
    while ($row = mysqli_fetch_assoc($resultJurusan)) {
        $daftarJurusanReviewer[] = $row['jurusan'];
    }
}

$daftarReviewer = [];

$resultReviewer = mysqli_query(
    $koneksi,
    "SELECT id_reviewer, nama, email, jurusan
     FROM reviewer
     WHERE status = 'Aktif'
     ORDER BY nama ASC"
);

if ($resultReviewer) {
    while ($row = mysqli_fetch_assoc($resultReviewer)) {
        $daftarReviewer[] = $row;
    }
}

/* =========================================================
   PROSES VERIFIKASI
   Keputusan yang sudah final tidak dapat diubah kembali.
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_verifikasi_buku']) ||
        !hash_equals($_SESSION['csrf_verifikasi_buku'], $token)
    ) {
        kembali('error', 'Token keamanan tidak valid.');
    }

    $idPengajuan = filter_var($_POST['id_pengajuan'] ?? null, FILTER_VALIDATE_INT);
    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_admin'] ?? '');
    $jurusanReviewer = trim($_POST['jurusan_reviewer'] ?? '');

    if (!$idPengajuan || $idPengajuan <= 0) {
        kembali('error', 'ID pengajuan tidak valid.');
    }

    if (!in_array($aksi, ['lengkap', 'tolak'], true)) {
        kembali('error', 'Keputusan verifikasi tidak dikenali.');
    }

    if ($catatan === '') {
        kembali('error', 'Catatan verifikasi wajib diisi.');
    }

    mysqli_begin_transaction($koneksi);

    try {

        /* =================================================
           KUNCI DATA PENGAJUAN DAN CEK KEPUTUSAN SEBELUMNYA
        ================================================= */
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT
                p.id_pengajuan,
                v.status_verifikasi
             FROM pengajuan_buku_isbn p
             LEFT JOIN verifikasi_buku_isbn v
                ON p.id_pengajuan = v.id_pengajuan
             WHERE p.id_pengajuan = ?
             LIMIT 1
             FOR UPDATE"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
        mysqli_stmt_execute($stmt);

        $pengajuanAda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$pengajuanAda) {
            throw new Exception('Data pengajuan tidak ditemukan.');
        }

        $statusSebelumnya = $pengajuanAda['status_verifikasi'] ?? 'menunggu';

        /* KEPUTUSAN FINAL TIDAK BOLEH DIGANTI */
        if (sudahFinal($statusSebelumnya)) {
            throw new Exception(
                'Pengajuan ini sudah diverifikasi. Keputusan tidak dapat diubah kembali.'
            );
        }

        /* =================================================
           VALIDASI MULTI-REVIEWER
        ================================================= */
        $idReviewerDipilih = [];

        if ($aksi === 'lengkap') {

            $inputReviewer = $_POST['id_reviewer'] ?? [];

            if (!is_array($inputReviewer)) {
                throw new Exception('Format pilihan reviewer tidak valid.');
            }

            foreach ($inputReviewer as $id) {
                $id = filter_var($id, FILTER_VALIDATE_INT);

                if (!$id || $id <= 0) {
                    throw new Exception('Terdapat ID reviewer yang tidak valid.');
                }

                $idReviewerDipilih[] = (int)$id;
            }

            $idReviewerDipilih = array_values(array_unique($idReviewerDipilih));

            if ($jurusanReviewer === '') {
                throw new Exception('Pilih jurusan reviewer terlebih dahulu.');
            }

            if (empty($idReviewerDipilih)) {
                throw new Exception('Pilih minimal satu reviewer.');
            }

            $placeholder = implode(',', array_fill(0, count($idReviewerDipilih), '?'));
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
                throw new Exception(mysqli_error($koneksi));
            }

            $params = array_merge([$jurusanReviewer], $idReviewerDipilih);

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
                throw new Exception(
                    'Ada reviewer yang tidak aktif atau tidak sesuai dengan jurusan yang dipilih.'
                );
            }
        }

        $namaAdmin = $_SESSION['username'] ?? $_SESSION['nama'] ?? 'Admin P4M';

        if ($aksi === 'lengkap') {
            $statusVerifikasi = 'diterima';
            $statusPengajuan = 'sedang_diperiksa';
        } else {
            $statusVerifikasi = 'ditolak';
            $statusPengajuan = 'ditolak';
            $jurusanReviewer = '';
        }

        /* =================================================
           PROSES PENUGASAN REVIEWER
        ================================================= */
        if ($aksi === 'lengkap') {

            /* AMBIL PENUGASAN LAMA */
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT id_reviewer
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

            /* BATALKAN REVIEWER YANG TIDAK DIPILIH */
            $reviewerDihapus = array_diff($reviewerLama, $idReviewerDipilih);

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

            /* SIMPAN / AKTIFKAN REVIEWER TERPILIH */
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

            /* BATALKAN SELURUH PENUGASAN JIKA DITOLAK */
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

        /* REVIEWER UTAMA UNTUK KOMPATIBILITAS DATA LAMA */
        $idReviewerUtama = (
            $aksi === 'lengkap' && !empty($idReviewerDipilih)
        ) ? $idReviewerDipilih[0] : null;

        /* =================================================
           SIMPAN VERIFIKASI
        ================================================= */
        $sqlVerifikasi = "
            INSERT INTO verifikasi_buku_isbn
                (id_pengajuan, status_verifikasi, catatan_admin,
                 tanggal_verifikasi, diverifikasi_oleh,
                 jurusan_reviewer, id_reviewer)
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

        /* =================================================
           UPDATE STATUS PENGAJUAN
        ================================================= */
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

        error_log('Verifikasi Buku ISBN: ' . $ex->getMessage());

        $pesanError = $ex->getMessage();

        if (
            $pesanError === 'Data pengajuan tidak ditemukan.' ||
            str_contains($pesanError, 'sudah diverifikasi') ||
            str_contains($pesanError, 'tidak valid') ||
            str_contains($pesanError, 'wajib') ||
            str_contains($pesanError, 'Pilih') ||
            str_contains($pesanError, 'reviewer')
        ) {
            kembali('error', $pesanError);
        }

        kembali(
            'error',
            'Gagal menyimpan perubahan. Periksa struktur database atau log server.'
        );
    }

    if ($aksi === 'lengkap') {
        kembali(
            'success',
            'Berkas dinyatakan lengkap dan ' .
            count($idReviewerDipilih) .
            ' reviewer berhasil ditugaskan. Keputusan telah dikunci.'
        );
    }

    kembali(
        'success',
        'Pengajuan berhasil ditolak. Keputusan telah dikunci dan catatan dikirim kepada dosen.'
    );
}

/* =========================================================
   AMBIL DATA PENGAJUAN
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
    $row['status_verifikasi'] = $row['status_verifikasi'] ?? 'menunggu';
    $data[] = $row;
}

mysqli_stmt_close($stmt);

/* =========================================================
   PENUGASAN REVIEWER DAN PROGRES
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
            WHEN pb.status_penilaian = 'selesai'
            THEN pb.id_penilaian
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
        $daftarPenugasan[$id] ??= [];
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
    } elseif (in_array($item['status_verifikasi'], ['ditolak', 'revisi'], true)) {
        $ditolak++;
    }
}

include 'header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.verification-card{
    border:1px solid #e8edf4;
    border-radius:14px;
    box-shadow:0 5px 22px rgba(16,24,40,.045);
}

.stat-number{
    font-size:27px;
    font-weight:700;
    line-height:1.2;
    margin:5px 0;
}

.status-badge{
    display:inline-block;
    padding:6px 11px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
    white-space:nowrap;
}

.status-waiting{background:#fff3cd;color:#856404}
.status-complete{background:#d1e7dd;color:#0f5132}
.status-revision{background:#f8d7da;color:#842029}

.file-item{
    background:#f8f9fa;
    padding:13px;
    border-radius:8px;
    margin-bottom:9px;
}

.file-item a{text-decoration:none}
.file-item a:hover{text-decoration:underline}

.verification-card .card-body{padding:22px}
.table td{vertical-align:middle}
.book-title{font-weight:600;color:#344054}

.modal-content{
    border:0;
    border-radius:12px;
}

.decision-card{
    height:100%;
    display:flex;
    gap:10px;
    align-items:flex-start;
    padding:15px;
    border:1px solid #dfe4eb;
    border-radius:10px;
    cursor:pointer;
    transition:.2s;
}

.decision-card:hover{
    border-color:#86b7fe;
    background:#f8fbff;
}

.decision-card:has(input:checked){
    border-color:#0d6efd;
    background:#f0f6ff;
    box-shadow:0 0 0 2px rgba(13,110,253,.08);
}

.decision-card input{margin-top:4px}
.decision-card strong{display:block;margin-bottom:3px}
.decision-card small{color:#667085}

.reviewer-assignment{
    padding:16px;
    background:#f3f8ff;
    border:1px solid #dceaff;
    border-radius:10px;
}

.reviewer-box{
    border:1px solid #dce3ed;
    border-radius:9px;
    background:#fff;
    padding:10px;
    max-height:240px;
    overflow-y:auto;
}

.reviewer-option{
    display:flex;
    align-items:flex-start;
    gap:10px;
    padding:9px;
    border-bottom:1px solid #f0f2f5;
    cursor:pointer;
}

.reviewer-option:last-child{border-bottom:0}
.reviewer-option:hover{background:#f5f8fc}
.reviewer-option input{margin-top:4px}
.reviewer-option small{display:block;color:#667085}

.selected-reviewer{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    padding:9px 11px;
    margin-top:7px;
    background:#fff;
    border:1px solid #dce3ed;
    border-radius:8px;
}

.selected-reviewer small{color:#667085}

.table thead th{
    color:#475467;
    font-size:.78rem;
    text-transform:uppercase;
    letter-spacing:.035em;
    white-space:nowrap;
}

.decision-followup{display:none}
.decision-followup.show{display:block}

.decision-locked{
    border:1px solid #e2e8f0;
    border-radius:12px;
    padding:17px;
    background:#f8fafc;
}

.decision-locked .locked-icon{
    width:42px;
    height:42px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:50%;
    font-size:18px;
    margin-bottom:12px;
}

.decision-locked.locked-success .locked-icon{
    background:#d1e7dd;
    color:#0f5132;
}

.decision-locked.locked-danger .locked-icon{
    background:#f8d7da;
    color:#842029;
}

.locked-title{
    font-weight:700;
    margin-bottom:5px;
}

.swal2-popup{
    border-radius:16px!important;
    font-family:inherit;
}

.swal2-title{font-size:21px!important}
.swal2-html-container{font-size:14px!important}

@media(max-width:768px){
    .container-fluid{
        padding-left:12px!important;
        padding-right:12px!important;
    }

    .verification-card .card-body{padding:16px}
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
            <i class="fa fa-book me-1"></i> Buku ISBN
        </span>
    </div>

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
                        value="<?= e($keyword) ?>"
                    >

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search"></i>
                    </button>

                    <?php if ($keyword !== ''): ?>
                        <a href="verifikasi_buku.php" class="btn btn-light border">Reset</a>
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
                            [$statusText, $statusClass] = badgeStatus($item['status_verifikasi']);
                            $reviewerPengajuan = $daftarPenugasan[$id] ?? [];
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

                                        <span class="text-muted small">Belum ditentukan</span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailBuku<?= $id ?>"
                                    >
                                        <i class="fa fa-eye me-1"></i> Detail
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

                <small class="text-muted">P4M Politeknik Negeri Batam</small>
            </div>

        </div>
    </div>
</div>

<!-- ======================================================
     MODAL DETAIL PENGAJUAN
====================================================== -->
<?php foreach ($data as $item): ?>

    <?php
    $id = (int)$item['id_pengajuan'];

    $lampiranA = json_decode($item['lampiran_a_json'] ?? '', true);
    if (!is_array($lampiranA)) {
        $lampiranA = [];
    }

    $status = $item['status_verifikasi'];
    $reviewerPengajuan = $daftarPenugasan[$id] ?? [];

    $isFinal = sudahFinal($status);
    $isLengkap = $status === 'diterima';
    $isDitolak = in_array($status, ['ditolak', 'revisi'], true);

    $reviewerTerpilih = [];

    foreach ($reviewerPengajuan as $r) {
        $reviewerTerpilih[] = (int)$r['id_reviewer'];
    }

    $jurusanTerpilih = $item['jurusan_reviewer'] ?? '';

    if ($jurusanTerpilih === '' && !empty($reviewerPengajuan)) {
        $jurusanTerpilih = $reviewerPengajuan[0]['jurusan'];
    }
    ?>

    <div
        class="modal fade"
        id="detailBuku<?= $id ?>"
        tabindex="-1"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold">
                            Pemeriksaan Berkas Buku ISBN
                        </h5>

                        <small class="text-muted">
                            <?= $isFinal ? 'Keputusan verifikasi telah ditetapkan' : 'Periksa kelengkapan pengajuan dosen' ?>
                        </small>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>
                </div>

                <div class="modal-body">

                    <h6 class="fw-bold mb-3">Informasi Pengajuan</h6>

                    <div class="row mb-3">

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">Nama Dosen</small>
                            <div class="fw-bold"><?= e($item['nama_pengusul']) ?></div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">Jurusan</small>
                            <div class="fw-bold"><?= e($item['jurusan_pengusul'] ?? '-') ?></div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <small class="text-muted">NIDN/NIDK/NIP/NIK</small>
                            <div class="fw-bold"><?= e($item['nidn_pengusul']) ?></div>
                        </div>

                        <div class="col-md-12 mb-3">
                            <small class="text-muted">Judul Naskah</small>
                            <div class="fw-bold"><?= e($item['judul_naskah']) ?></div>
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
                                    <small class="text-muted"><?= e($label) ?></small>
                                    <div><?= e($lampiranA[$key]) ?></div>
                                </div>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                    <hr>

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
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    <i class="fa fa-eye me-1"></i> Buka Berkas
                                </a>

                            <?php else: ?>

                                <span class="badge bg-danger">Berkas tidak tersedia</span>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                    <?php if (!empty($item['catatan_admin'])): ?>

                        <div class="alert alert-warning mt-3">
                            <strong>Catatan verifikasi:</strong>
                            <div class="mt-1">
                                <?= nl2br(e($item['catatan_admin'])) ?>
                            </div>
                        </div>

                    <?php endif; ?>

                    <?php if (!empty($item['tanggal_verifikasi'])): ?>

                        <div class="mb-3">
                            <small class="text-muted">
                                Terakhir diperiksa:
                                <?= e($item['tanggal_verifikasi']) ?>
                                <?php if (!empty($item['diverifikasi_oleh'])): ?>
                                    · oleh <?= e($item['diverifikasi_oleh']) ?>
                                <?php endif; ?>
                            </small>
                        </div>

                    <?php endif; ?>

                    <hr>

                    <?php if ($isFinal): ?>

                        <!-- =================================
                             KEPUTUSAN SUDAH DIKUNCI
                        ================================== -->
                        <div class="decision-locked <?= $isLengkap ? 'locked-success' : 'locked-danger' ?>">

                            <div class="locked-icon">
                                <?php if ($isLengkap): ?>
                                    <i class="fa fa-check"></i>
                                <?php else: ?>
                                    <i class="fa fa-times"></i>
                                <?php endif; ?>
                            </div>

                            <div class="locked-title">
                                <?= $isLengkap ? 'Pengajuan Dinyatakan Berkas Lengkap' : 'Pengajuan Telah Ditolak' ?>
                            </div>

                            <p class="text-muted small mb-3">
                                Keputusan verifikasi admin sudah ditetapkan dan dikunci.
                                Pilihan Berkas Lengkap atau Tolak tidak dapat diubah kembali.
                            </p>

                            <span class="status-badge <?= $isLengkap ? 'status-complete' : 'status-revision' ?>">
                                <i class="fa <?= $isLengkap ? 'fa-lock' : 'fa-lock' ?> me-1"></i>
                                <?= $isLengkap ? 'Keputusan Berkas Lengkap' : 'Keputusan Ditolak' ?>
                            </span>

                        </div>

                    <?php else: ?>

                        <!-- =================================
                             FORM VERIFIKASI HANYA UNTUK PENDING
                        ================================== -->
                        <form
                            method="POST"
                            action="verifikasi_buku.php"
                            id="formVerifikasi<?= $id ?>"
                            class="form-verifikasi"
                            data-id="<?= $id ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_verifikasi_buku']) ?>"
                            >

                            <input
                                type="hidden"
                                name="id_pengajuan"
                                value="<?= $id ?>"
                            >

                            <h6 class="fw-bold mb-2">Tentukan Keputusan Verifikasi</h6>

                            <p class="text-muted small mb-3">
                                Pilih salah satu keputusan. Setelah disimpan, keputusan tidak dapat diubah kembali.
                            </p>

                            <div class="row g-2 mb-3">

                                <div class="col-md-6">
                                    <label class="decision-card">

                                        <input
                                            type="radio"
                                            name="aksi"
                                            value="lengkap"
                                            class="decision-radio"
                                            data-id="<?= $id ?>"
                                            required
                                        >

                                        <span>
                                            <strong class="text-success">Berkas Lengkap</strong>
                                            <small>Berkas dapat diteruskan ke reviewer.</small>
                                        </span>

                                    </label>
                                </div>

                                <div class="col-md-6">
                                    <label class="decision-card">

                                        <input
                                            type="radio"
                                            name="aksi"
                                            value="tolak"
                                            class="decision-radio"
                                            data-id="<?= $id ?>"
                                            required
                                        >

                                        <span>
                                            <strong class="text-danger">Tolak Pengajuan</strong>
                                            <small>Pengajuan dikembalikan kepada dosen.</small>
                                        </span>

                                    </label>
                                </div>

                            </div>

                            <label
                                class="form-label fw-bold"
                                for="catatanAdmin<?= $id ?>"
                            >
                                Catatan untuk Dosen <span class="text-danger">*</span>
                            </label>

                            <textarea
                                id="catatanAdmin<?= $id ?>"
                                name="catatan_admin"
                                class="form-control mb-1"
                                rows="3"
                                required
                                placeholder="Tuliskan catatan hasil pemeriksaan berkas..."
                            ></textarea>

                            <small class="text-muted d-block mb-3">
                                Catatan wajib diisi, baik berkas dinyatakan lengkap maupun ditolak.
                            </small>

                            <!-- AREA REVIEWER -->
                            <div
                                id="areaReviewer<?= $id ?>"
                                class="decision-followup"
                            >

                                <div class="reviewer-assignment mb-3">

                                    <h6 class="fw-bold mb-3">
                                        <i class="fa fa-user-check me-1"></i>
                                        Pemilihan Reviewer
                                    </h6>

                                    <label
                                        class="form-label fw-semibold"
                                        for="jurusanReviewer<?= $id ?>"
                                    >
                                        Tentukan Jurusan Reviewer
                                    </label>

                                    <select
                                        id="jurusanReviewer<?= $id ?>"
                                        name="jurusan_reviewer"
                                        class="form-select mb-3"
                                        disabled
                                    >

                                        <option value="">-- Pilih jurusan reviewer --</option>

                                        <?php foreach ($daftarJurusanReviewer as $jurusan): ?>

                                            <option value="<?= e($jurusan) ?>">
                                                <?= e($jurusan) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <label class="form-label fw-semibold">Pilih Reviewer</label>

                                    <input
                                        type="text"
                                        class="form-control mb-2"
                                        id="cariReviewer<?= $id ?>"
                                        placeholder="Cari nama reviewer..."
                                        disabled
                                    >

                                    <div class="reviewer-box" id="daftarReviewer<?= $id ?>">

                                        <?php foreach ($daftarReviewer as $reviewer): ?>

                                            <label
                                                class="reviewer-option"
                                                data-jurusan="<?= e($reviewer['jurusan']) ?>"
                                                data-nama="<?= e(strtolower($reviewer['nama'])) ?>"
                                                style="display:none"
                                            >

                                                <input
                                                    type="checkbox"
                                                    name="id_reviewer[]"
                                                    value="<?= (int)$reviewer['id_reviewer'] ?>"
                                                    disabled
                                                >

                                                <span>
                                                    <strong><?= e($reviewer['nama']) ?></strong>
                                                    <small>
                                                        <?= e($reviewer['email']) ?> ·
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

                                        <div class="small text-muted">
                                            <span id="jumlahReviewer<?= $id ?>">0</span>
                                            reviewer dipilih
                                        </div>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            id="resetReviewer<?= $id ?>"
                                        >
                                            Hapus semua pilihan
                                        </button>

                                    </div>

                                    <div class="mt-3" id="reviewerTerpilih<?= $id ?>">

                                        <div class="fw-semibold small mb-2">
                                            Daftar Reviewer yang Akan Ditugaskan
                                        </div>

                                        <div class="selected-reviewer-list">
                                            <div class="text-muted small">
                                                Belum ada reviewer dipilih.
                                            </div>
                                        </div>

                                    </div>

                                    <div class="alert alert-info mt-3 mb-0">
                                        <small>
                                            Admin dapat memilih lebih dari satu reviewer.
                                        </small>
                                    </div>

                                </div>

                            </div>

                            <!-- AREA TOLAK -->
                            <div id="areaTolak<?= $id ?>" class="decision-followup">
                                <div class="alert alert-danger mb-3">
                                    <i class="fa fa-info-circle me-1"></i>
                                    Pengajuan akan ditolak dan catatan pemeriksaan akan disampaikan kepada dosen.
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-3">

                                <button
                                    type="submit"
                                    class="btn btn-primary btn-simpan-keputusan"
                                    id="btnSimpan<?= $id ?>"
                                    disabled
                                >
                                    <i class="fa fa-lock me-1"></i>
                                    Tetapkan Keputusan
                                </button>

                            </div>

                        </form>

                    <?php endif; ?>

                    <!-- =================================
                         REVIEWER YANG SEDANG DITUGASKAN
                    ================================== -->
                    <?php if (!empty($reviewerPengajuan)): ?>

                        <hr>

                        <h6 class="fw-bold mb-3">
                            <i class="fa fa-users me-1"></i>
                            Reviewer yang Ditugaskan
                        </h6>

                        <div class="table-responsive">

                            <table class="table table-sm table-bordered mb-0">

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
                                            <div class="fw-semibold"><?= e($r['nama']) ?></div>
                                            <small class="text-muted"><?= e($r['email']) ?></small>
                                        </td>

                                        <td><?= e($r['jurusan']) ?></td>

                                        <td>

                                            <?php if (
                                                (int)$r['jumlah_selesai'] > 0 ||
                                                $r['status_penugasan'] === 'Selesai'
                                            ): ?>

                                                <span class="badge bg-success">Selesai</span>

                                            <?php else: ?>

                                                <span class="badge bg-warning text-dark">Menunggu</span>

                                            <?php endif; ?>

                                            <small class="d-block text-muted mt-1">

                                                <?= (int)$r['jumlah_selesai'] > 0
                                                    ? 'Penilaian sudah dikirim'
                                                    : (
                                                        (int)$r['jumlah_penilaian'] > 0
                                                        ? 'Penilaian belum selesai'
                                                        : 'Belum ada penilaian'
                                                    ) ?>

                                            </small>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    /* =====================================================
       NOTIFIKASI HASIL DARI PHP
    ===================================================== */
    const status = <?= json_encode($_GET['status'] ?? '') ?>;
    const pesan = <?= json_encode($_GET['pesan'] ?? '') ?>;

    if (status && pesan) {

        const berhasil = status === 'success';

        Swal.fire({
            icon: berhasil ? 'success' : 'error',
            title: berhasil ? 'Berhasil!' : 'Terjadi Kesalahan',
            text: pesan,
            confirmButtonText: 'Mengerti',
            confirmButtonColor: berhasil ? '#198754' : '#dc3545',
            timer: 4000,
            timerProgressBar: true
        }).then(() => {

            const url = new URL(window.location.href);
            url.searchParams.delete('status');
            url.searchParams.delete('pesan');

            window.history.replaceState({}, document.title, url.pathname + url.search);
        });
    }

    /* =====================================================
       AKTIFKAN AREA SESUAI KEPUTUSAN
    ===================================================== */
    document.querySelectorAll('.decision-radio').forEach(function (radio) {

        radio.addEventListener('change', function () {

            const id = this.dataset.id;

            const areaReviewer = document.getElementById('areaReviewer' + id);
            const areaTolak = document.getElementById('areaTolak' + id);
            const jurusan = document.getElementById('jurusanReviewer' + id);
            const cari = document.getElementById('cariReviewer' + id);
            const tombolSimpan = document.getElementById('btnSimpan' + id);

            const lengkap = this.value === 'lengkap';

            areaReviewer.classList.toggle('show', lengkap);
            areaTolak.classList.toggle('show', !lengkap);

            jurusan.disabled = !lengkap;
            jurusan.required = lengkap;

            cari.disabled = !lengkap;

            document.querySelectorAll(
                '#daftarReviewer' + id + ' input[type="checkbox"]'
            ).forEach(function (checkbox) {

                const label = checkbox.closest('.reviewer-option');

                const sesuaiJurusan =
                    lengkap &&
                    jurusan.value !== '' &&
                    label.dataset.jurusan === jurusan.value;

                checkbox.disabled = !sesuaiJurusan;

                if (!sesuaiJurusan) {
                    checkbox.checked = false;
                }

            });

            tombolSimpan.disabled = false;

            tombolSimpan.className = lengkap
                ? 'btn btn-success btn-simpan-keputusan'
                : 'btn btn-danger btn-simpan-keputusan';

            tombolSimpan.innerHTML = lengkap
                ? '<i class="fa fa-lock me-1"></i> Tetapkan Berkas Lengkap'
                : '<i class="fa fa-lock me-1"></i> Tetapkan Penolakan';

            updateReviewerUI(id);
        });

    });

    /* =====================================================
       FILTER REVIEWER BERDASARKAN JURUSAN DAN NAMA
    ===================================================== */
    document.querySelectorAll('[id^="jurusanReviewer"]').forEach(function (jurusanSelect) {

        const id = jurusanSelect.id.replace('jurusanReviewer', '');

        const daftar = document.getElementById('daftarReviewer' + id);
        const pencarian = document.getElementById('cariReviewer' + id);
        const tombolReset = document.getElementById('resetReviewer' + id);

        if (!daftar || !pencarian) return;

        function filterReviewer() {

            const jurusan = jurusanSelect.value;
            const kataKunci = pencarian.value.toLowerCase();

            daftar.querySelectorAll('.reviewer-option').forEach(function (label) {

                const checkbox = label.querySelector('input[type="checkbox"]');

                const cocokJurusan =
                    jurusan !== '' &&
                    label.dataset.jurusan === jurusan;

                const cocokNama =
                    (label.dataset.nama || '').includes(kataKunci);

                label.style.display =
                    cocokJurusan && cocokNama ? 'flex' : 'none';

                checkbox.disabled = !cocokJurusan;

                if (!cocokJurusan) {
                    checkbox.checked = false;
                }

            });

            updateReviewerUI(id);
        }

        jurusanSelect.addEventListener('change', filterReviewer);
        pencarian.addEventListener('input', filterReviewer);

        daftar.addEventListener('change', function () {
            updateReviewerUI(id);
        });

        if (tombolReset) {

            tombolReset.addEventListener('click', function () {

                daftar.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.checked = false;
                });

                updateReviewerUI(id);
            });

        }

        filterReviewer();
    });

    /* =====================================================
       VALIDASI DAN KONFIRMASI KEPUTUSAN
    ===================================================== */
    document.querySelectorAll('.form-verifikasi').forEach(function (form) {

        form.addEventListener('submit', async function (event) {

            event.preventDefault();

            const id = form.dataset.id;

            const keputusan = form.querySelector(
                'input[name="aksi"]:checked'
            );

            const catatan = document.getElementById('catatanAdmin' + id);

            if (!keputusan) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Keputusan Belum Dipilih',
                    text: 'Silakan pilih Berkas Lengkap atau Tolak Pengajuan.',
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#0d6efd'
                });
                return;
            }

            if (!catatan || catatan.value.trim() === '') {

                await Swal.fire({
                    icon: 'warning',
                    title: 'Catatan Belum Diisi',
                    text: 'Catatan verifikasi wajib diisi.',
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#0d6efd'
                });

                if (catatan) catatan.focus();
                return;
            }

            let konfigurasi = {};

            if (keputusan.value === 'lengkap') {

                const jurusan = document.getElementById('jurusanReviewer' + id);
                const daftar = document.getElementById('daftarReviewer' + id);

                if (!jurusan || jurusan.value === '') {

                    await Swal.fire({
                        icon: 'warning',
                        title: 'Jurusan Belum Dipilih',
                        text: 'Pilih jurusan reviewer terlebih dahulu.',
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#0d6efd'
                    });

                    return;
                }

                const jumlah = daftar.querySelectorAll(
                    'input[type="checkbox"]:checked'
                ).length;

                if (jumlah === 0) {

                    await Swal.fire({
                        icon: 'warning',
                        title: 'Reviewer Belum Dipilih',
                        text: 'Pilih minimal satu reviewer untuk pengajuan ini.',
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#0d6efd'
                    });

                    return;
                }

                konfigurasi = {
                    icon: 'question',
                    title: 'Tetapkan Berkas Lengkap?',
                    html:
                        'Pengajuan akan ditetapkan sebagai <strong>Berkas Lengkap</strong> dan diteruskan kepada <strong>' +
                        jumlah +
                        ' reviewer</strong> dari jurusan <strong>' +
                        escapeHTML(jurusan.value) +
                        '</strong>.<br><br>' +
                        '<span class="text-danger">Keputusan ini tidak dapat diubah kembali.</span>',
                    confirmButtonText: 'Ya, Tetapkan',
                    cancelButtonText: 'Periksa Kembali',
                    confirmButtonColor: '#198754'
                };

            } else {

                konfigurasi = {
                    icon: 'warning',
                    title: 'Tetapkan Penolakan?',
                    html:
                        'Pengajuan akan ditolak dan catatan akan dikirimkan kepada dosen.<br><br>' +
                        '<span class="text-danger">Keputusan ini tidak dapat diubah kembali.</span>',
                    confirmButtonText: 'Ya, Tolak Pengajuan',
                    cancelButtonText: 'Periksa Kembali',
                    confirmButtonColor: '#dc3545'
                };

            }

            konfigurasi.showCancelButton = true;
            konfigurasi.reverseButtons = true;
            konfigurasi.focusCancel = true;

            const hasil = await Swal.fire(konfigurasi);

            if (hasil.isConfirmed) {

                Swal.fire({
                    title: 'Menyimpan Keputusan...',
                    text: 'Mohon tunggu, keputusan sedang disimpan.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                form.submit();
            }

        });

    });

});

/* =========================================================
   UPDATE DAFTAR REVIEWER TERPILIH
========================================================= */
function updateReviewerUI(id) {

    const daftar = document.getElementById('daftarReviewer' + id);
    const jumlah = document.getElementById('jumlahReviewer' + id);

    const wadahTerpilih = document.querySelector(
        '#reviewerTerpilih' + id + ' .selected-reviewer-list'
    );

    if (!daftar || !jumlah || !wadahTerpilih) return;

    const checked = Array.from(
        daftar.querySelectorAll('input[type="checkbox"]:checked')
    );

    jumlah.textContent = checked.length;

    if (checked.length === 0) {

        wadahTerpilih.innerHTML =
            '<div class="text-muted small">Belum ada reviewer dipilih.</div>';

        return;
    }

    wadahTerpilih.innerHTML = '';

    checked.forEach(function (checkbox) {

        const label = checkbox.closest('.reviewer-option');

        const nama = label.querySelector('strong').textContent;
        const email = label.querySelector('small').textContent;

        const item = document.createElement('div');

        item.className = 'selected-reviewer';

        item.innerHTML =
            '<div>' +
                '<strong>' + escapeHTML(nama) + '</strong>' +
                '<small class="d-block">' + escapeHTML(email) + '</small>' +
            '</div>' +
            '<span class="badge bg-success">' +
                '<i class="fa fa-check me-1"></i> Dipilih' +
            '</span>';

        wadahTerpilih.appendChild(item);
    });
}

/* =========================================================
   ESCAPE HTML
========================================================= */
function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, function (char) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];

    });
}
</script>

<?php include 'footer.php'; ?>
