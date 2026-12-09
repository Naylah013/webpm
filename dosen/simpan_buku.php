<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

function kembaliGagal($pesan = 'error')
{
    header('Location: buku-isbn.php?status=' . urlencode($pesan));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: buku-isbn.php');
    exit;
}

if (
    empty($_SESSION['csrf_buku_isbn']) ||
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_buku_isbn'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan muat ulang halaman dan coba kembali.');
}

$lampiranA = json_decode($_POST['lampiran_a_json'] ?? '', true);
$biodata = json_decode($_POST['biodata_penulis_json'] ?? '', true);
$riwayat = json_decode($_POST['riwayat_json'] ?? '', true);
$tte = json_decode($_POST['tte_json'] ?? '', true);

if (!is_array($lampiranA) || !is_array($biodata) || !is_array($riwayat) || !is_array($tte)) {
    kembaliGagal();
}

$nama = trim($lampiranA['nama_lengkap'] ?? '');
$nidn = trim($lampiranA['nidn_nidk_nip_nik'] ?? '');
$judul = trim($lampiranA['judul_naskah'] ?? '');

if ($nama === '' || $nidn === '' || $judul === '' || count($biodata) < 1) {
    kembaliGagal();
}

$requiredFiles = ['pdf_bagian_a', 'pdf_bagian_b', 'file_buku'];
foreach ($requiredFiles as $field) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        kembaliGagal();
    }
    if ($_FILES[$field]['size'] <= 0 || $_FILES[$field]['size'] > 10 * 1024 * 1024) {
        kembaliGagal();
    }
}

$uploadDir = __DIR__ . '/uploads/pengajuan_buku';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    kembaliGagal();
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$allowedMime = ['application/pdf'];

function simpanPdf($field, $uploadDir, $finfo, $allowedMime)
{
    $file = $_FILES[$field];
    $mime = $finfo->file($file['tmp_name']);

    if (!in_array($mime, $allowedMime, true)) {
        throw new RuntimeException('Format berkas harus PDF.');
    }

    $safeName = bin2hex(random_bytes(16)) . '.pdf';
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal menyimpan berkas.');
    }

    return 'uploads/pengajuan_buku/' . $safeName;
}

$savedFiles = [];

try {
    $pathA = simpanPdf('pdf_bagian_a', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathA;

    $pathB = simpanPdf('pdf_bagian_b', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathB;

    $pathBuku = simpanPdf('file_buku', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathBuku;

    $lampiranAJson = json_encode($lampiranA, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $biodataJson = json_encode($biodata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $riwayatJson = json_encode($riwayat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tteJson = json_encode($tte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($lampiranAJson === false || $biodataJson === false || $riwayatJson === false || $tteJson === false) {
        throw new RuntimeException('Data formulir tidak dapat diproses.');
    }

    $sql = "INSERT INTO pengajuan_buku_isbn
        (nama_pengusul, nidn_pengusul, judul_naskah, lampiran_a_json, biodata_penulis_json,
         riwayat_json, tte_json, file_lampiran_a, file_lampiran_b, file_naskah,
         status_pengajuan, tanggal_pengajuan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_verifikasi', NOW())";

    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan penyimpanan data.');
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ssssssssss',
        $nama,
        $nidn,
        $judul,
        $lampiranAJson,
        $biodataJson,
        $riwayatJson,
        $tteJson,
        $pathA,
        $pathB,
        $pathBuku
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException('Gagal menyimpan pengajuan.');
    }

    mysqli_stmt_close($stmt);

    header('Location: buku-isbn.php?status=success');
    exit;

} catch (Throwable $e) {
    error_log('Simpan pengajuan buku ISBN: ' . $e->getMessage());

    foreach ($savedFiles as $filePath) {
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    kembaliGagal();
}
?>
