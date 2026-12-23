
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
   FUNGSI BANTU
========================================================= */
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function kembali($status, $pesan)
{
    header(
        'Location: verifikasi_video.php?status=' .
        urlencode($status) .
        '&pesan=' .
        urlencode($pesan)
    );
    exit;
}

function decodeJson($json)
{
    if (empty($json)) {
        return [];
    }

    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function badgeStatusVideo($status)
{
    switch ($status) {
        case 'diterima':
            return ['Berkas Lengkap', 'status-complete'];

        case 'revisi':
            return ['Ditolak / Perlu Perbaikan', 'status-revision'];

        default:
            return ['Menunggu Pemeriksaan', 'status-waiting'];
    }
}

function pathVideoValid($path)
{
    $path = trim((string)$path);

    if ($path === '') {
        return false;
    }

    $path = str_replace('\\', '/', $path);

    if (
        str_starts_with($path, '/') ||
        str_contains($path, "\0") ||
        preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $path)
    ) {
        return false;
    }

    foreach (explode('/', $path) as $segment) {
        if ($segment === '..' || $segment === '.') {
            return false;
        }
    }

    return true;
}

function cariLinkVideo($proposal, $produk)
{
    $kemungkinanKey = [
        'd_link_video',
        'd_url_video',
        'd_link_youtube',
        'd_youtube',
        'link_video',
        'url_video',
        'youtube',
        'link_youtube',
        'url_youtube',
        'tautan_video',
        'video_link'
    ];

    foreach ($kemungkinanKey as $key) {
        if (
            !empty($proposal[$key]) &&
            filter_var($proposal[$key], FILTER_VALIDATE_URL)
        ) {
            $scheme = strtolower(
                parse_url($proposal[$key], PHP_URL_SCHEME) ?? ''
            );

            if (in_array($scheme, ['http', 'https'], true)) {
                return trim($proposal[$key]);
            }
        }
    }

    foreach ($produk as $item) {
        if (!is_array($item)) {
            continue;
        }

        foreach ($kemungkinanKey as $key) {
            if (
                !empty($item[$key]) &&
                filter_var($item[$key], FILTER_VALIDATE_URL)
            ) {
                $scheme = strtolower(
                    parse_url($item[$key], PHP_URL_SCHEME) ?? ''
                );

                if (in_array($scheme, ['http', 'https'], true)) {
                    return trim($item[$key]);
                }
            }
        }
    }

    return '';
}

/* =========================================================
   CSRF TOKEN
========================================================= */
if (empty($_SESSION['csrf_verifikasi_video'])) {
    $_SESSION['csrf_verifikasi_video'] = bin2hex(random_bytes(32));
}

/* =========================================================
   AMBIL REVIEWER AKTIF
========================================================= */
$daftarReviewer = [];

$queryReviewer = "
    SELECT id_reviewer, nama, email, jurusan
    FROM reviewer
    WHERE status = 'Aktif'
    ORDER BY jurusan ASC, nama ASC
";

$resultReviewer = mysqli_query($koneksi, $queryReviewer);

if (!$resultReviewer) {
    error_log('Gagal mengambil reviewer video: ' . mysqli_error($koneksi));
    die('Gagal mengambil daftar reviewer.');
}

while ($row = mysqli_fetch_assoc($resultReviewer)) {
    $daftarReviewer[] = $row;
}

/* =========================================================
   DAFTAR JURUSAN REVIEWER
========================================================= */
$daftarJurusanReviewer = [];

foreach ($daftarReviewer as $reviewer) {
    $jurusan = trim($reviewer['jurusan'] ?? '');

    if ($jurusan !== '') {
        $daftarJurusanReviewer[$jurusan] = $jurusan;
    }
}

$daftarJurusanReviewer = array_values($daftarJurusanReviewer);

sort($daftarJurusanReviewer, SORT_NATURAL | SORT_FLAG_CASE);

/* =========================================================
   PROSES VERIFIKASI ADMIN
   PENTING:
   Hanya status menunggu yang boleh diproses.
   Status revisi dan diterima dikunci permanen di halaman ini.
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_verifikasi_video'], $token)
    ) {
        kembali('error', 'Token keamanan tidak valid.');
    }

    $idPengajuan = filter_var(
        $_POST['id_pengajuan'] ?? null,
        FILTER_VALIDATE_INT
    );

    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_admin'] ?? '');

    if (!$idPengajuan || $idPengajuan <= 0) {
        kembali('error', 'Data pengajuan tidak valid.');
    }

    if (!in_array($aksi, ['lengkap', 'perbaikan'], true)) {
        kembali('error', 'Silakan pilih keputusan verifikasi.');
    }

    if ($catatan === '') {
        kembali('error', 'Catatan pemeriksaan wajib diisi.');
    }

    $idReviewer = null;
    $namaReviewer = '';
    $jurusanReviewer = '';
    $statusBaru = '';

    /*
     * Validasi reviewer jika berkas dinyatakan lengkap.
     */
    if ($aksi === 'lengkap') {

        $jurusanReviewer = trim($_POST['jurusan_reviewer'] ?? '');

        $idReviewer = filter_var(
            $_POST['id_reviewer'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($jurusanReviewer === '') {
            kembali('error', 'Pilih jurusan reviewer terlebih dahulu.');
        }

        if (!$idReviewer || $idReviewer <= 0) {
            kembali('error', 'Pilih akun reviewer terlebih dahulu.');
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_reviewer, nama, jurusan
             FROM reviewer
             WHERE id_reviewer = ?
               AND jurusan = ?
               AND status = 'Aktif'
             LIMIT 1"
        );

        if (!$stmt) {
            kembali('error', 'Gagal memeriksa akun reviewer.');
        }

        mysqli_stmt_bind_param(
            $stmt,
            'is',
            $idReviewer,
            $jurusanReviewer
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $reviewer = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$reviewer) {
            kembali(
                'error',
                'Reviewer tidak ditemukan, tidak aktif, atau jurusannya tidak sesuai.'
            );
        }

        $namaReviewer = $reviewer['nama'];
        $statusBaru = 'diterima';

    } else {
        $idReviewer = null;
        $statusBaru = 'revisi';
    }

    $namaAdmin = $_SESSION['username']
        ?? $_SESSION['nama']
        ?? 'Admin P4M';

    /*
     * Transaksi dan penguncian data pengajuan.
     * Pemeriksaan ulang status dilakukan di server.
     */
    mysqli_begin_transaction($koneksi);

    try {

        /*
         * Kunci baris pengajuan agar dua proses verifikasi
         * tidak berjalan bersamaan.
         */
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_pengajuan
             FROM pengajuan_video_digital
             WHERE id_pengajuan = ?
             LIMIT 1
             FOR UPDATE"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $pengajuanAda = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$pengajuanAda) {
            throw new Exception('Data pengajuan Video Digital tidak ditemukan.');
        }

        /*
         * CEK STATUS VERIFIKASI TERAKHIR.
         * Jika sudah revisi atau diterima, proses dihentikan.
         */
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT status_verifikasi
             FROM verifikasi_video_digital
             WHERE id_pengajuan = ?
             LIMIT 1
             FOR UPDATE"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $verifikasiLama = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (
            $verifikasiLama &&
            in_array(
                $verifikasiLama['status_verifikasi'],
                ['revisi', 'diterima'],
                true
            )
        ) {
            mysqli_rollback($koneksi);

            kembali(
                'error',
                'Pengajuan ini sudah memiliki keputusan verifikasi dan tidak dapat diubah lagi.'
            );
        }

        /*
         * SIMPAN HASIL VERIFIKASI
         */
        $sql = "
            INSERT INTO verifikasi_video_digital
            (
                id_pengajuan,
                status_verifikasi,
                catatan_admin,
                tanggal_verifikasi,
                diverifikasi_oleh,
                id_reviewer
            )
            VALUES (?, ?, ?, NOW(), ?, ?)

            ON DUPLICATE KEY UPDATE
                status_verifikasi = VALUES(status_verifikasi),
                catatan_admin = VALUES(catatan_admin),
                tanggal_verifikasi = NOW(),
                diverifikasi_oleh = VALUES(diverifikasi_oleh),
                id_reviewer = VALUES(id_reviewer)
        ";

        $stmt = mysqli_prepare($koneksi, $sql);

        if (!$stmt) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param(
            $stmt,
            'isssi',
            $idPengajuan,
            $statusBaru,
            $catatan,
            $namaAdmin,
            $idReviewer
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        mysqli_commit($koneksi);

        if ($aksi === 'lengkap') {
            kembali(
                'success',
                'Berkas berhasil dinyatakan lengkap dan ditugaskan kepada ' .
                $namaReviewer . ' dari jurusan ' . $jurusanReviewer . '.'
            );
        }

        kembali(
            'success',
            'Pengajuan berhasil ditolak. Catatan perbaikan telah disimpan.'
        );

    } catch (Throwable $ex) {

        mysqli_rollback($koneksi);

        error_log('Verifikasi Video Digital: ' . $ex->getMessage());

        if (str_contains($ex->getMessage(), 'tidak ditemukan')) {
            kembali('error', $ex->getMessage());
        }

        kembali('error', 'Gagal menyimpan hasil verifikasi.');
    }
}

/* =========================================================
   PENCARIAN DAN DATA PENGAJUAN
========================================================= */
$keyword = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.nidn_pengusul,
        p.mata_kuliah,
        p.lampiran_c_json,
        p.proposal_d_json,
        p.produk_json,
        p.file_lampiran_c,
        p.file_lampiran_d,
        p.status_pengajuan,
        p.catatan_admin AS catatan_pengajuan,
        p.tanggal_pengajuan,

        v.status_verifikasi,
        v.catatan_admin,
        v.tanggal_verifikasi,
        v.diverifikasi_oleh,
        v.id_reviewer,

        r.nama AS nama_reviewer,
        r.jurusan AS jurusan_reviewer

    FROM pengajuan_video_digital p

    LEFT JOIN verifikasi_video_digital v
        ON p.id_pengajuan = v.id_pengajuan

    LEFT JOIN reviewer r
        ON v.id_reviewer = r.id_reviewer

    WHERE 1=1
";

$params = [];
$types = '';

if ($keyword !== '') {

    $sql .= "
        AND (
            p.nama_pengusul LIKE ?
            OR p.nidn_pengusul LIKE ?
            OR p.mata_kuliah LIKE ?
            OR p.proposal_d_json LIKE ?
            OR p.lampiran_c_json LIKE ?
        )
    ";

    $cari = '%' . $keyword . '%';

    $params = [$cari, $cari, $cari, $cari, $cari];
    $types = 'sssss';
}

$sql .= " ORDER BY p.tanggal_pengajuan DESC";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    error_log('Query daftar video: ' . mysqli_error($koneksi));
    die('Gagal mengambil data pengajuan Video Digital.');
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log('Eksekusi daftar video: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die('Gagal menampilkan data pengajuan Video Digital.');
}

$result = mysqli_stmt_get_result($stmt);
$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    $row['status_verifikasi'] = $row['status_verifikasi'] ?? 'menunggu';

    $row['proposal_d'] = decodeJson($row['proposal_d_json']);
    $row['produk'] = decodeJson($row['produk_json']);

    $row['link_video'] = cariLinkVideo(
        $row['proposal_d'],
        $row['produk']
    );

    $data[] = $row;
}

mysqli_stmt_close($stmt);

/* =========================================================
   STATISTIK
========================================================= */
$total = count($data);
$menunggu = 0;
$lengkap = 0;
$perbaikan = 0;

foreach ($data as $item) {
    if ($item['status_verifikasi'] === 'menunggu') {
        $menunggu++;
    } elseif ($item['status_verifikasi'] === 'diterima') {
        $lengkap++;
    } elseif ($item['status_verifikasi'] === 'revisi') {
        $perbaikan++;
    }
}

include 'header.php';
?>

<style>
.video-page {
    color: #344054;
}

.video-page .page-heading h4 {
    color: #1d2939;
    font-weight: 700;
    letter-spacing: -.3px;
}

.video-page .page-heading p {
    color: #98a2b3;
    font-size: 13px;
}

.video-page .page-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 14px;
    background: #eff8ff;
    color: #175cd3;
    border: 1px solid #d1e9ff;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
}

.video-page .verification-card {
    background: #fff;
    border: 1px solid #eaecf0;
    border-radius: 13px;
    box-shadow: 0 2px 8px rgba(16,24,40,.035);
}

.video-page .stat-card {
    min-height: 125px;
    padding: 19px;
    transition: .2s;
}

.video-page .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 7px 18px rgba(16,24,40,.07);
}

.video-page .stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.video-page .stat-label {
    color: #667085;
    font-size: 12px;
}

.video-page .stat-number {
    margin-top: 10px;
    font-size: 29px;
    font-weight: 750;
    line-height: 1;
}

.video-page .stat-caption {
    display: block;
    margin-top: 9px;
    color: #98a2b3;
    font-size: 11px;
}

.video-page .stat-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 39px;
    height: 39px;
    border-radius: 11px;
}

.video-page .icon-blue { color:#175cd3;background:#eff8ff; }
.video-page .icon-yellow { color:#b54708;background:#fffaeb; }
.video-page .icon-green { color:#027a48;background:#ecfdf3; }
.video-page .icon-red { color:#b42318;background:#fef3f2; }

.video-page .blue { color:#175cd3; }
.video-page .yellow { color:#b54708; }
.video-page .green { color:#027a48; }
.video-page .red { color:#b42318; }

.video-page .table-card {
    overflow: hidden;
}

.video-page .table-card .card-body {
    padding: 22px;
}

.video-page .table-heading h5 {
    color: #1d2939;
    font-size: 16px;
    font-weight: 700;
}

.video-page .table-heading p {
    color: #98a2b3;
    font-size: 12px;
}

.video-page .search-form {
    min-width: 280px;
}

.video-page .search-form .form-control {
    min-height: 40px;
    border-radius: 8px;
    font-size: 13px;
    box-shadow: none;
}

.video-page .table thead th {
    padding: 13px 12px;
    background: #f9fafb;
    color: #667085;
    border-bottom: 1px solid #eaecf0;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .4px;
    text-transform: uppercase;
    white-space: nowrap;
}

.video-page .table tbody td {
    padding: 15px 12px;
    color: #475467;
    border-color: #f0f1f3;
    font-size: 12px;
    vertical-align: middle;
}

.video-page .table tbody tr:hover {
    background: #f9fafb;
}

.video-page .video-title {
    max-width: 220px;
    color: #344054;
    font-weight: 600;
}

.video-page .status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.video-page .status-badge::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.video-page .status-waiting { color:#b54708;background:#fffaeb; }
.video-page .status-complete { color:#027a48;background:#ecfdf3; }
.video-page .status-revision { color:#b42318;background:#fef3f2; }

.video-page .reviewer-name {
    color: #344054;
    font-size: 11px;
    font-weight: 600;
}

.video-page .reviewer-major {
    display: block;
    margin-top: 3px;
    color: #98a2b3;
    font-size: 10px;
}

.video-page .btn-check-detail {
    padding: 7px 11px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
}

.video-page .table-footer {
    padding-top: 15px;
    color: #98a2b3;
    font-size: 11px;
}

.video-page .empty-state {
    padding: 45px 15px !important;
    text-align: center;
    color: #98a2b3 !important;
}

.video-page .empty-state i {
    display: block;
    margin-bottom: 12px;
    color: #d0d5dd;
    font-size: 32px;
}

/* MODAL */
.video-page .modal-content {
    overflow: hidden;
    border: 0;
    border-radius: 15px;
    box-shadow: 0 20px 60px rgba(16,24,40,.18);
}

.video-page .modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eaecf0;
}

.video-page .modal-title {
    color: #101828;
    font-size: 16px;
    font-weight: 700;
}

.video-page .modal-subtitle {
    display: block;
    margin-top: 4px;
    color: #98a2b3;
    font-size: 11px;
}

.video-page .modal-body {
    padding: 24px;
}

.video-page .detail-section {
    margin-bottom: 22px;
}

.video-page .section-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: #344054;
    font-size: 13px;
    font-weight: 700;
}

.video-page .section-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    color: #175cd3;
    background: #eff8ff;
    border-radius: 9px;
}

.video-page .detail-box {
    height: 100%;
    padding: 14px 15px;
    background: #f9fafb;
    border: 1px solid #f0f1f3;
    border-radius: 9px;
    overflow-wrap: anywhere;
}

.video-page .detail-label {
    margin-bottom: 6px;
    color: #98a2b3;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .35px;
}

.video-page .detail-value {
    color: #344054;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.6;
}

.video-page .section-divider {
    margin: 22px 0;
    border-color: #eaecf0;
    opacity: 1;
}

.video-page .file-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    margin-bottom: 9px;
    background: #fff;
    border: 1px solid #eaecf0;
    border-radius: 9px;
}

.video-page .file-info {
    display: flex;
    align-items: center;
    gap: 11px;
}

.video-page .file-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    color: #d92d20;
    background: #fef3f2;
    border-radius: 9px;
}

.video-page .file-name {
    color: #344054;
    font-size: 12px;
    font-weight: 600;
}

.video-page .file-description {
    display: block;
    margin-top: 3px;
    color: #98a2b3;
    font-size: 10px;
}

.video-page .video-link-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 15px;
    background: #f0f9ff;
    border: 1px solid #d1e9ff;
    border-radius: 10px;
}

.video-page .video-link-box a.video-url {
    color: #175cd3;
    font-size: 12px;
    font-weight: 600;
    overflow-wrap: anywhere;
    text-decoration: none;
}

.video-page .video-link-box a.video-url:hover {
    text-decoration: underline;
}

/* FORM VERIFIKASI */
.video-page .verification-form-box {
    padding: 20px;
    background: #fff;
    border: 1px solid #eaecf0;
    border-radius: 12px;
}

.video-page .decision-title {
    margin-bottom: 12px;
    color: #344054;
    font-size: 12px;
    font-weight: 700;
}

/* Kotak pilihan seperti screenshot */
.video-page .decision-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 9px;
    margin-bottom: 20px;
}

.video-page .decision-option {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    min-height: 82px;
    padding: 15px;
    margin: 0;
    background: #fff;
    border: 1px solid #d0d5dd;
    border-radius: 11px;
    cursor: pointer;
    transition: .18s ease;
}

.video-page .decision-option:hover {
    background: #fcfcfd;
    border-color: #98a2b3;
}

.video-page .decision-option input[type="radio"] {
    flex: 0 0 auto;
    width: 14px;
    height: 14px;
    margin: 4px 0 0;
    accent-color: #667085;
    cursor: pointer;
}

.video-page .decision-option .option-content {
    min-width: 0;
}

.video-page .decision-option .option-title {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 700;
}

.video-page .decision-option .option-description {
    display: block;
    color: #667085;
    font-size: 11px;
    line-height: 1.5;
    font-weight: 400;
}

.video-page .decision-option.option-complete .option-title {
    color: #27845e;
}

.video-page .decision-option.option-reject .option-title {
    color: #d04455;
}

.video-page .decision-option.option-complete:has(input:checked) {
    background: #f6fef9;
    border-color: #75d6a5;
    box-shadow: 0 0 0 2px rgba(39,132,94,.07);
}

.video-page .decision-option.option-reject:has(input:checked) {
    background: #fff8f7;
    border-color: #fda29b;
    box-shadow: 0 0 0 2px rgba(208,68,85,.06);
}

.video-page .note-textarea {
    min-height: 105px;
    border-color: #d0d5dd;
    border-radius: 8px;
    font-size: 12px;
    box-shadow: none;
    resize: vertical;
}

.video-page .note-textarea:focus,
.video-page .reviewer-assignment .form-select:focus {
    border-color: #84caff;
    box-shadow: 0 0 0 3px rgba(46,144,250,.1);
}

.video-page .reviewer-assignment {
    display: none;
    margin-top: 20px;
    padding: 18px;
    background: #f8fbff;
    border: 1px solid #dbeafe;
    border-radius: 10px;
}

.video-page .reviewer-assignment .form-label {
    color: #344054;
    font-size: 12px;
    font-weight: 600;
}

.video-page .reviewer-assignment .form-select {
    min-height: 43px;
    border-color: #d0d5dd;
    border-radius: 8px;
    font-size: 12px;
    box-shadow: none;
}

.video-page .reviewer-help {
    display: block;
    margin-top: 7px;
    color: #98a2b3;
    font-size: 10px;
}

.video-page .btn-simpan-verifikasi {
    min-height: 41px;
    padding: 9px 17px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

.video-page .btn-simpan-verifikasi:disabled {
    opacity: .55;
    cursor: not-allowed;
}

/* HASIL VERIFIKASI YANG SUDAH TERKUNCI */
.video-page .locked-result {
    padding: 19px;
    border-radius: 11px;
}

.video-page .locked-result.locked-complete {
    background: #f6fef9;
    border: 1px solid #abefc6;
}

.video-page .locked-result.locked-revision {
    background: #fff8f7;
    border: 1px solid #fecdca;
}

.video-page .locked-result .locked-title {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
}

.video-page .locked-complete .locked-title {
    color: #027a48;
}

.video-page .locked-revision .locked-title {
    color: #b42318;
}

.video-page .locked-result p {
    margin-bottom: 0;
    color: #667085;
    font-size: 12px;
    line-height: 1.6;
}

.video-page .locked-note {
    margin-top: 13px;
    padding: 12px;
    background: rgba(255,255,255,.75);
    border: 1px solid rgba(208,213,221,.7);
    border-radius: 8px;
    color: #475467;
    font-size: 12px;
    line-height: 1.6;
    white-space: pre-wrap;
}

.video-page .modal-footer {
    padding: 14px 24px;
    background: #f9fafb;
    border-top: 1px solid #eaecf0;
}

@media(max-width:768px) {
    .video-page .table-card .card-body {
        padding: 15px;
    }

    .video-page .modal-body {
        padding: 17px;
    }

    .video-page .search-form {
        width: 100%;
        min-width: 0;
    }

    .video-page .file-item,
    .video-page .video-link-box {
        align-items: flex-start;
        flex-direction: column;
    }

    .video-page .decision-options {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="container-fluid pt-4 px-4 video-page">

    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 page-heading">
        <div>
            <h4 class="mb-1">Verifikasi Berkas Video Digital</h4>
            <p class="mb-0">
                Pemeriksaan pengajuan dan kelengkapan dokumen Video Digital.
            </p>
        </div>

        <div class="page-tag">
            <i class="fa fa-video"></i>
            Program Video Digital
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="verification-card stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Pengajuan</span>
                    <span class="stat-icon icon-blue"><i class="fa fa-folder-open"></i></span>
                </div>
                <div class="stat-number blue"><?= $total ?></div>
                <span class="stat-caption">Seluruh pengajuan Video Digital</span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="verification-card stat-card">
                <div class="stat-top">
                    <span class="stat-label">Menunggu Pemeriksaan</span>
                    <span class="stat-icon icon-yellow"><i class="fa fa-clock"></i></span>
                </div>
                <div class="stat-number yellow"><?= $menunggu ?></div>
                <span class="stat-caption">Belum diperiksa admin</span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="verification-card stat-card">
                <div class="stat-top">
                    <span class="stat-label">Berkas Lengkap</span>
                    <span class="stat-icon icon-green"><i class="fa fa-check-circle"></i></span>
                </div>
                <div class="stat-number green"><?= $lengkap ?></div>
                <span class="stat-caption">Diteruskan kepada reviewer</span>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="verification-card stat-card">
                <div class="stat-top">
                    <span class="stat-label">Ditolak / Perbaikan</span>
                    <span class="stat-icon icon-red"><i class="fa fa-rotate-left"></i></span>
                </div>
                <div class="stat-number red"><?= $perbaikan ?></div>
                <span class="stat-caption">Memerlukan perbaikan dosen</span>
            </div>
        </div>

    </div>

    <!-- TABEL -->
    <div class="verification-card table-card">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

                <div class="table-heading">
                    <h5 class="mb-1">Daftar Pengajuan Video Digital</h5>
                    <p class="mb-0">
                        Pilih pengajuan untuk melihat detail dan hasil verifikasi.
                    </p>
                </div>

                <form method="GET" class="search-form d-flex gap-2">
                    <input
                        type="text"
                        name="cari"
                        class="form-control"
                        placeholder="Cari dosen, NIDN, atau topik..."
                        value="<?= e($keyword) ?>"
                    >

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search"></i>
                    </button>

                    <?php if ($keyword !== ''): ?>
                        <a href="verifikasi_video.php" class="btn btn-light border">
                            <i class="fa fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>

            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Judul Video / Topik</th>
                            <th>Nama Dosen</th>
                            <th>Mata Kuliah</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Reviewer</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($data)): ?>

                        <tr>
                            <td colspan="8" class="empty-state">
                                <i class="fa fa-folder-open"></i>
                                <strong class="d-block text-secondary mb-1">
                                    Belum ada pengajuan
                                </strong>
                                <span>
                                    Data pengajuan Video Digital akan ditampilkan di sini.
                                </span>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($data as $i => $item): ?>

                            <?php
                            $proposal = $item['proposal_d'];

                            $judul = $proposal['d_topik']
                                ?? $proposal['d_judul']
                                ?? $proposal['d_nama_video']
                                ?? 'Belum diisi';

                            [$statusText, $statusClass] =
                                badgeStatusVideo($item['status_verifikasi']);
                            ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <div class="video-title"><?= e($judul) ?></div>
                                </td>

                                <td>
                                    <strong><?= e($item['nama_pengusul']) ?></strong>
                                    <small class="d-block text-muted mt-1">
                                        <?= e($item['nidn_pengusul']) ?>
                                    </small>
                                </td>

                                <td><?= e($item['mata_kuliah']) ?></td>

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
                                    <?php if (!empty($item['nama_reviewer'])): ?>
                                        <span class="reviewer-name">
                                            <?= e($item['nama_reviewer']) ?>
                                        </span>
                                        <span class="reviewer-major">
                                            <?= e($item['jurusan_reviewer']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Belum ditentukan</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-check-detail"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailVideo<?= (int)$item['id_pengajuan'] ?>"
                                    >
                                        <i class="fa fa-eye me-1"></i>
                                        Detail
                                    </button>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 table-footer">
                <span>Menampilkan <?= count($data) ?> pengajuan.</span>
                <span>P4M Politeknik Negeri Batam</span>
            </div>

        </div>
    </div>
</div>

<!-- ==================================================
     MODAL DETAIL PENGAJUAN
================================================== -->
<?php foreach ($data as $item): ?>

<?php
$id = (int)$item['id_pengajuan'];

$proposalD = $item['proposal_d'];

$judul = $proposalD['d_topik']
    ?? $proposalD['d_judul']
    ?? $proposalD['d_nama_video']
    ?? 'Belum diisi';

$linkVideo = $item['link_video'];

$statusVerifikasi = $item['status_verifikasi'];

/*
 * HANYA MENUNGGU YANG BISA DIVERIFIKASI.
 * Revisi dan diterima dianggap keputusan final.
 */
$bolehVerifikasi = ($statusVerifikasi === 'menunggu');

$jurusanReviewerTerpilih = trim($item['jurusan_reviewer'] ?? '');

$hasilSudahDitetapkan = in_array(
    $statusVerifikasi,
    ['revisi', 'diterima'],
    true
);
?>

<div
    class="modal fade"
    id="detailVideo<?= $id ?>"
    tabindex="-1"
    aria-hidden="true"
>
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">
                        <i class="fa fa-file-video text-primary me-2"></i>
                        Detail Pengajuan Video Digital
                    </h5>

                    <span class="modal-subtitle">
                        Periksa informasi dan berkas yang dikirimkan dosen.
                    </span>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>
            </div>

            <div class="modal-body">

                <!-- INFORMASI PENGAJUAN -->
                <div class="detail-section">

                    <div class="section-heading">
                        <span class="section-icon">
                            <i class="fa fa-file-alt"></i>
                        </span>
                        Informasi Pengajuan
                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Nama Dosen Pengusul</div>
                                <div class="detail-value">
                                    <?= e($item['nama_pengusul']) ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">NIDN/NIDK/NIP/NIK</div>
                                <div class="detail-value">
                                    <?= e($item['nidn_pengusul']) ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Mata Kuliah</div>
                                <div class="detail-value">
                                    <?= e($item['mata_kuliah']) ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Tanggal Pengajuan</div>
                                <div class="detail-value">
                                    <?= !empty($item['tanggal_pengajuan'])
                                        ? e(date('d-m-Y H:i', strtotime($item['tanggal_pengajuan'])))
                                        : '-' ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="detail-box">
                                <div class="detail-label">Judul / Topik Video</div>
                                <div class="detail-value">
                                    <?= e($judul) ?>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <hr class="section-divider">

                <!-- LINK VIDEO -->
                <div class="detail-section">

                    <div class="section-heading">
                        <span class="section-icon">
                            <i class="fa fa-play-circle"></i>
                        </span>
                        Link Video
                    </div>

                    <?php if ($linkVideo !== ''): ?>

                        <div class="video-link-box">
                            <div class="flex-grow-1">
                                <div class="detail-label">Tautan Video Pengajuan</div>
                                <a
                                    href="<?= e($linkVideo) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="video-url"
                                >
                                    <?= e($linkVideo) ?>
                                </a>
                            </div>

                            <a
                                href="<?= e($linkVideo) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-primary btn-sm"
                            >
                                <i class="fa fa-external-link-alt me-1"></i>
                                Buka Video
                            </a>
                        </div>

                    <?php else: ?>

                        <div class="detail-box">
                            <span class="text-muted small">
                                <i class="fa fa-info-circle me-1"></i>
                                Link video belum ditemukan pada data pengajuan.
                            </span>
                        </div>

                    <?php endif; ?>

                </div>

                <hr class="section-divider">

                <!-- DAFTAR BERKAS -->
                <div class="detail-section">

                    <div class="section-heading">
                        <span class="section-icon">
                            <i class="fa fa-folder-open"></i>
                        </span>
                        Daftar Berkas Pengajuan
                    </div>

                    <?php
                    $fileVideo = [
                        [
                            'label' => 'Surat Pernyataan (Lampiran C)',
                            'path' => $item['file_lampiran_c'],
                            'description' => 'Dokumen surat pernyataan pengusul'
                        ],
                        [
                            'label' => 'Proposal Video (Lampiran D)',
                            'path' => $item['file_lampiran_d'],
                            'description' => 'Dokumen proposal pengajuan Video Digital'
                        ]
                    ];
                    ?>

                    <?php foreach ($fileVideo as $file): ?>

                        <div class="file-item">

                            <div class="file-info">
                                <span class="file-icon">
                                    <i class="fa fa-file-pdf"></i>
                                </span>

                                <div>
                                    <div class="file-name">
                                        <?= e($file['label']) ?>
                                    </div>

                                    <span class="file-description">
                                        <?= e($file['description']) ?>
                                    </span>
                                </div>
                            </div>

                            <?php if (pathVideoValid($file['path'])): ?>

                                <a
                                    href="../dosen/<?= e(str_replace('\\', '/', $file['path'])) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    <i class="fa fa-eye me-1"></i>
                                    Lihat Berkas
                                </a>

                            <?php else: ?>

                                <span class="badge bg-danger">
                                    Tidak tersedia
                                </span>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

                <hr class="section-divider">

                <!-- FORM JIKA BELUM DIVERIFIKASI -->
                <?php if ($bolehVerifikasi): ?>

                    <form
                        method="POST"
                        action="verifikasi_video.php"
                        class="form-verifikasi-video"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION['csrf_verifikasi_video']) ?>"
                        >

                        <input
                            type="hidden"
                            name="id_pengajuan"
                            value="<?= $id ?>"
                        >

                        <div class="verification-form-box">

                            <div class="section-heading mb-2">
                                <span class="section-icon">
                                    <i class="fa fa-clipboard-check"></i>
                                </span>
                                Verifikasi Admin
                            </div>

                            <p class="text-muted small mb-3">
                                Pilih keputusan berdasarkan hasil pemeriksaan berkas.
                            </p>

                            <div class="decision-title">
                                Status Verifikasi Admin
                            </div>

                            <!-- PILIHAN RADIO SEPERTI SCREENSHOT -->
                            <div class="decision-options">

                                <label class="decision-option option-complete">

                                    <input
                                        type="radio"
                                        name="aksi"
                                        value="lengkap"
                                        class="radio-keputusan"
                                    >

                                    <span class="option-content">
                                        <span class="option-title">
                                            Berkas Lengkap
                                        </span>

                                        <span class="option-description">
                                            Berkas dapat diteruskan ke reviewer.
                                        </span>
                                    </span>

                                </label>

                                <label class="decision-option option-reject">

                                    <input
                                        type="radio"
                                        name="aksi"
                                        value="perbaikan"
                                        class="radio-keputusan"
                                    >

                                    <span class="option-content">
                                        <span class="option-title">
                                            Tolak Pengajuan
                                        </span>

                                        <span class="option-description">
                                            Pengajuan dikembalikan kepada dosen.
                                        </span>
                                    </span>

                                </label>

                            </div>

                            <!-- CATATAN ADMIN -->
                            <div class="mb-3">

                                <label class="form-label fw-bold small">
                                    Catatan Admin
                                    <span class="text-danger">*</span>
                                </label>

                                <textarea
                                    name="catatan_admin"
                                    class="form-control note-textarea"
                                    rows="3"
                                    placeholder="Pilih keputusan terlebih dahulu, lalu tuliskan catatan pemeriksaan..."
                                    required
                                ></textarea>

                                <small class="text-muted">
                                    Catatan wajib diisi untuk kedua keputusan.
                                </small>

                            </div>

                            <!-- PENUGASAN REVIEWER -->
                            <div class="reviewer-assignment">

                                <div class="section-heading mb-3">
                                    <span class="section-icon">
                                        <i class="fa fa-user-check"></i>
                                    </span>
                                    Penugasan Reviewer
                                </div>

                                <div class="mb-3">

                                    <label
                                        class="form-label"
                                        for="jurusanVideo<?= $id ?>"
                                    >
                                        Jurusan Reviewer
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="jurusan_reviewer"
                                        id="jurusanVideo<?= $id ?>"
                                        class="form-select jurusan-reviewer"
                                        disabled
                                    >

                                        <option value="">
                                            -- Pilih jurusan reviewer --
                                        </option>

                                        <?php foreach ($daftarJurusanReviewer as $jurusan): ?>

                                            <option
                                                value="<?= e($jurusan) ?>"
                                                <?= $jurusanReviewerTerpilih === $jurusan ? 'selected' : '' ?>
                                            >
                                                <?= e($jurusan) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <small class="reviewer-help">
                                        Pilih jurusan reviewer yang sesuai.
                                    </small>

                                </div>

                                <div class="mb-2">

                                    <label
                                        class="form-label"
                                        for="reviewerVideo<?= $id ?>"
                                    >
                                        Akun Reviewer
                                        <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="id_reviewer"
                                        id="reviewerVideo<?= $id ?>"
                                        class="form-select akun-reviewer"
                                        disabled
                                    >

                                        <option value="">
                                            -- Pilih akun reviewer --
                                        </option>

                                        <?php foreach ($daftarReviewer as $reviewer): ?>

                                            <option
                                                value="<?= (int)$reviewer['id_reviewer'] ?>"
                                                data-jurusan="<?= e($reviewer['jurusan']) ?>"
                                            >
                                                <?= e($reviewer['nama']) ?>
                                                (<?= e($reviewer['jurusan']) ?>)
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <?php if (empty($daftarReviewer)): ?>

                                        <small class="text-danger d-block mt-2">
                                            Belum ada reviewer aktif. Tambahkan akun reviewer melalui Manajemen Reviewer.
                                        </small>

                                    <?php else: ?>

                                        <small class="reviewer-help">
                                            Pilihan reviewer akan menyesuaikan jurusan yang dipilih.
                                        </small>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <div class="d-flex justify-content-end mt-4">

                                <button
                                    type="submit"
                                    class="btn btn-primary btn-simpan-verifikasi"
                                    disabled
                                >
                                    <i class="fa fa-save me-1"></i>
                                    Simpan Hasil Verifikasi
                                </button>

                            </div>

                        </div>

                    </form>

                <?php elseif ($hasilSudahDitetapkan): ?>

                    <!-- HASIL FINAL: TIDAK BISA DIUBAH -->
                    <?php if ($statusVerifikasi === 'diterima'): ?>

                        <div class="locked-result locked-complete">

                            <div class="locked-title">
                                <i class="fa fa-check-circle"></i>
                                Berkas Lengkap
                            </div>

                            <p>
                                Pengajuan ini sudah dinyatakan lengkap dan keputusan verifikasi telah ditetapkan.
                                Pengajuan tidak dapat diverifikasi ulang melalui halaman ini.
                            </p>

                            <?php if (!empty($item['nama_reviewer'])): ?>
                                <p class="mt-2">
                                    <strong>Reviewer:</strong>
                                    <?= e($item['nama_reviewer']) ?>
                                    (<?= e($item['jurusan_reviewer']) ?>)
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($item['tanggal_verifikasi'])): ?>
                                <p class="mt-2">
                                    <strong>Tanggal verifikasi:</strong>
                                    <?= e(date('d-m-Y H:i', strtotime($item['tanggal_verifikasi']))) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($item['catatan_admin'])): ?>
                                <div class="locked-note">
                                    <strong>Catatan Admin:</strong>
                                    <?= e($item['catatan_admin']) ?>
                                </div>
                            <?php endif; ?>

                        </div>

                    <?php else: ?>

                        <div class="locked-result locked-revision">

                            <div class="locked-title">
                                <i class="fa fa-times-circle"></i>
                                Pengajuan Ditolak / Perlu Perbaikan
                            </div>

                            <p>
                                Pengajuan ini sudah ditolak dan dikembalikan kepada dosen.
                                Keputusan verifikasi telah dikunci dan tidak dapat dipilih ulang.
                            </p>

                            <?php if (!empty($item['tanggal_verifikasi'])): ?>
                                <p class="mt-2">
                                    <strong>Tanggal verifikasi:</strong>
                                    <?= e(date('d-m-Y H:i', strtotime($item['tanggal_verifikasi']))) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($item['catatan_admin'])): ?>
                                <div class="locked-note">
                                    <strong>Catatan Perbaikan:</strong>
                                    <?= e($item['catatan_admin']) ?>
                                </div>
                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="alert alert-light border mb-0">
                        <i class="fa fa-info-circle text-primary me-1"></i>
                        Pengajuan ini tidak dapat diverifikasi melalui halaman ini.
                    </div>

                <?php endif; ?>

            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-light border btn-sm px-3"
                    data-bs-dismiss="modal"
                >
                    Tutup
                </button>
            </div>

        </div>
    </div>
</div>

<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    /* =====================================================
       NOTIFIKASI
    ===================================================== */
    const params = new URLSearchParams(window.location.search);
    const status = params.get('status');
    const pesan = params.get('pesan');

    if (status && pesan) {

        Swal.fire({
            icon: status === 'success' ? 'success' : 'error',
            title: status === 'success' ? 'Berhasil!' : 'Terjadi Kesalahan',
            text: pesan,
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#2563eb',
            customClass: {
                popup: 'rounded-4',
                confirmButton: 'rounded-3 px-4'
            }
        }).then(function () {

            const url = new URL(window.location.href);
            url.searchParams.delete('status');
            url.searchParams.delete('pesan');

            window.history.replaceState(
                {},
                document.title,
                url.pathname + url.search
            );
        });
    }

    /* =====================================================
       FORM VERIFIKASI
    ===================================================== */
    document.querySelectorAll('.form-verifikasi-video').forEach(function (form) {

        const radioKeputusan = form.querySelectorAll('.radio-keputusan');

        const panelReviewer = form.querySelector('.reviewer-assignment');

        const jurusanSelect = form.querySelector('.jurusan-reviewer');
        const reviewerSelect = form.querySelector('.akun-reviewer');

        const catatan = form.querySelector('[name="catatan_admin"]');
        const tombolSimpan = form.querySelector('.btn-simpan-verifikasi');

        function getAksi() {
            const terpilih = form.querySelector('.radio-keputusan:checked');
            return terpilih ? terpilih.value : '';
        }

        function filterReviewer() {

            const jurusan = jurusanSelect.value;
            let reviewerValid = false;

            Array.from(reviewerSelect.options).forEach(function (option) {

                if (option.value === '') {
                    option.hidden = false;
                    option.disabled = false;
                    return;
                }

                const cocok = (
                    jurusan !== '' &&
                    option.dataset.jurusan === jurusan
                );

                option.hidden = !cocok;
                option.disabled = !cocok;

                if (cocok && option.selected) {
                    reviewerValid = true;
                }
            });

            if (!reviewerValid) {
                reviewerSelect.value = '';
            }
        }

        function updateForm() {

            const aksi = getAksi();

            if (aksi === 'lengkap') {

                panelReviewer.style.display = 'block';

                jurusanSelect.disabled = false;
                reviewerSelect.disabled = false;

                jurusanSelect.required = true;
                reviewerSelect.required = true;

                catatan.placeholder =
                    'Tuliskan catatan pemeriksaan berkas yang telah dinyatakan lengkap...';

                filterReviewer();

            } else {

                panelReviewer.style.display = 'none';

                jurusanSelect.disabled = true;
                reviewerSelect.disabled = true;

                jurusanSelect.required = false;
                reviewerSelect.required = false;

                jurusanSelect.value = '';
                reviewerSelect.value = '';

                if (aksi === 'perbaikan') {
                    catatan.placeholder =
                        'Tuliskan alasan penolakan atau bagian yang perlu diperbaiki dosen...';
                } else {
                    catatan.placeholder =
                        'Pilih keputusan terlebih dahulu, lalu tuliskan catatan pemeriksaan...';
                }
            }

            let valid = (
                aksi !== '' &&
                catatan.value.trim() !== ''
            );

            if (aksi === 'lengkap') {
                valid = (
                    valid &&
                    jurusanSelect.value !== '' &&
                    reviewerSelect.value !== ''
                );
            }

            tombolSimpan.disabled = !valid;
        }

        radioKeputusan.forEach(function (radio) {
            radio.addEventListener('change', updateForm);
        });

        catatan.addEventListener('input', updateForm);

        jurusanSelect.addEventListener('change', function () {
            filterReviewer();
            updateForm();
        });

        reviewerSelect.addEventListener('change', updateForm);

        /* =================================================
           KONFIRMASI SEBELUM SIMPAN
        ================================================= */
        form.addEventListener('submit', function (event) {

            event.preventDefault();

            const aksi = getAksi();

            if (!aksi) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih Keputusan',
                    text: 'Silakan pilih Berkas Lengkap atau Tolak Pengajuan.'
                });
                return;
            }

            if (catatan.value.trim() === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Catatan Wajib Diisi',
                    text: 'Tuliskan catatan pemeriksaan terlebih dahulu.'
                });
                catatan.focus();
                return;
            }

            if (aksi === 'lengkap') {

                if (!jurusanSelect.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Jurusan Belum Dipilih',
                        text: 'Pilih jurusan reviewer terlebih dahulu.'
                    });
                    return;
                }

                if (!reviewerSelect.value) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Reviewer Belum Dipilih',
                        text: 'Pilih akun reviewer terlebih dahulu.'
                    });
                    return;
                }

                Swal.fire({
                    icon: 'question',
                    title: 'Berkas Sudah Lengkap?',
                    text: 'Pengajuan akan dinyatakan lengkap dan diteruskan kepada reviewer yang dipilih.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Berkas Lengkap',
                    cancelButtonText: 'Periksa Kembali',
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#98a2b3',
                    reverseButtons: true
                }).then(function (result) {

                    if (result.isConfirmed) {
                        form.submit();
                    }

                });

            } else {

                Swal.fire({
                    icon: 'warning',
                    title: 'Tolak Pengajuan?',
                    text: 'Pengajuan akan dikembalikan kepada dosen beserta catatan perbaikan.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Tolak Pengajuan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#98a2b3',
                    reverseButtons: true
                }).then(function (result) {

                    if (result.isConfirmed) {
                        form.submit();
                    }

                });
            }
        });

        updateForm();
    });
});
</script>

<?php include 'footer.php'; ?>
