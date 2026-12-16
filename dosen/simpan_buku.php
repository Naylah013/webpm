
<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

/**
 * Redirect jika pengajuan gagal.
 */
function kembaliGagal($pesan = 'error')
{
    header('Location: buku-isbn.php?status=' . urlencode($pesan));
    exit;
}

/**
 * Pastikan hanya menerima POST.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: buku-isbn.php');
    exit;
}

/**
 * Validasi CSRF.
 */
if (
    empty($_SESSION['csrf_buku_isbn']) ||
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_buku_isbn'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan muat ulang halaman dan coba kembali.');
}

/**
 * CEK STATUS PENDAFTARAN BUKU ISBN
 *
 * Pengumuman terbaru menjadi acuan.
 * Kategori: Buku ISBN atau Semua.
 */
$sqlPengumuman = "
    SELECT
        id,
        status,
        kategori,
        tanggal_mulai,
        tanggal_selesai
    FROM pengumuman_fasilitasi
    WHERE kategori IN ('Buku ISBN', 'Semua')
      AND status IN ('dipublikasikan', 'ditutup')
      AND tanggal_publikasi IS NOT NULL
      AND tanggal_publikasi <= NOW()
    ORDER BY tanggal_publikasi DESC, id DESC
    LIMIT 1
";

$resultPengumuman = mysqli_query($koneksi, $sqlPengumuman);

if (!$resultPengumuman) {
    error_log(
        'Gagal memeriksa pengumuman Buku ISBN: ' .
        mysqli_error($koneksi)
    );

    kembaliGagal();
}

$pengumumanBuku = mysqli_fetch_assoc($resultPengumuman);

$tanggalHariIni = date('Y-m-d');
$bolehMengajukan = false;

if ($pengumumanBuku) {
    $tanggalMulai = $pengumumanBuku['tanggal_mulai'];
    $tanggalSelesai = $pengumumanBuku['tanggal_selesai'];

    $bolehMengajukan =
        $pengumumanBuku['status'] === 'dipublikasikan' &&
        !empty($tanggalMulai) &&
        !empty($tanggalSelesai) &&
        $tanggalHariIni >= $tanggalMulai &&
        $tanggalHariIni <= $tanggalSelesai;
}

/**
 * Jika pendaftaran tidak tersedia, tolak pengajuan.
 */
if (!$bolehMengajukan) {
    kembaliGagal('ditutup');
}

/**
 * Ambil data formulir.
 */
$lampiranA = json_decode($_POST['lampiran_a_json'] ?? '', true);
$biodata = json_decode($_POST['biodata_penulis_json'] ?? '', true);
$riwayat = json_decode($_POST['riwayat_json'] ?? '', true);
$tte = json_decode($_POST['tte_json'] ?? '', true);

if (
    !is_array($lampiranA) ||
    !is_array($biodata) ||
    !is_array($riwayat) ||
    !is_array($tte)
) {
    kembaliGagal();
}

/**
 * Validasi identitas pengusul.
 */
$nama = trim($_POST['nama_pengusul'] ?? '');
$jurusan = trim($_POST['jurusan_pengusul'] ?? '');
$nidn = trim($lampiranA['nidn_nidk_nip_nik'] ?? '');
$judul = trim($lampiranA['judul_naskah'] ?? '');

$daftarJurusan = [
    'Manajemen dan Bisnis',
    'Teknik Elektro',
    'Teknik Informatika',
    'Teknik Mesin'
];

if (
    $nama === '' ||
    !in_array($jurusan, $daftarJurusan, true) ||
    $nidn === '' ||
    $judul === '' ||
    count($biodata) < 1
) {
    kembaliGagal();
}

/**
 * Validasi berkas wajib.
 */
$requiredFiles = [
    'pdf_bagian_a',
    'pdf_bagian_b',
    'file_buku',
    'rps_bahan_ajar'
];

foreach ($requiredFiles as $field) {
    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] !== UPLOAD_ERR_OK
    ) {
        kembaliGagal();
    }

    if (
        $_FILES[$field]['size'] <= 0 ||
        $_FILES[$field]['size'] > 10 * 1024 * 1024
    ) {
        kembaliGagal();
    }
}

/**
 * Siapkan direktori upload.
 */
$uploadDir = __DIR__ . '/uploads/pengajuan_buku';

if (
    !is_dir($uploadDir) &&
    !mkdir($uploadDir, 0755, true)
) {
    kembaliGagal();
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$allowedMime = ['application/pdf'];

/**
 * Simpan berkas PDF dengan nama acak.
 */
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

/**
 * Daftar berkas untuk rollback jika penyimpanan gagal.
 */
$savedFiles = [];

try {
    /**
     * Upload semua berkas.
     */
    $pathA = simpanPdf(
        'pdf_bagian_a',
        $uploadDir,
        $finfo,
        $allowedMime
    );
    $savedFiles[] = __DIR__ . '/' . $pathA;

    $pathB = simpanPdf(
        'pdf_bagian_b',
        $uploadDir,
        $finfo,
        $allowedMime
    );
    $savedFiles[] = __DIR__ . '/' . $pathB;

    $pathBuku = simpanPdf(
        'file_buku',
        $uploadDir,
        $finfo,
        $allowedMime
    );
    $savedFiles[] = __DIR__ . '/' . $pathBuku;

    $pathRps = simpanPdf(
        'rps_bahan_ajar',
        $uploadDir,
        $finfo,
        $allowedMime
    );
    $savedFiles[] = __DIR__ . '/' . $pathRps;

    /**
     * Encode data JSON.
     */
    $lampiranAJson = json_encode(
        $lampiranA,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    $biodataJson = json_encode(
        $biodata,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    $riwayatJson = json_encode(
        $riwayat,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    $tteJson = json_encode(
        $tte,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if (
        $lampiranAJson === false ||
        $biodataJson === false ||
        $riwayatJson === false ||
        $tteJson === false
    ) {
        throw new RuntimeException(
            'Data formulir tidak dapat diproses.'
        );
    }

    /**
     * Simpan pengajuan ke database.
     */
    $sql = "
        INSERT INTO pengajuan_buku_isbn
        (
            nama_pengusul,
            jurusan_pengusul,
            nidn_pengusul,
            judul_naskah,
            lampiran_a_json,
            biodata_penulis_json,
            riwayat_json,
            tte_json,
            file_lampiran_a,
            file_lampiran_b,
            file_naskah,
            file_rps,
            status_pengajuan,
            tanggal_pengajuan
        )
        VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            'menunggu_verifikasi',
            NOW()
        )
    ";

    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        throw new RuntimeException(
            'Gagal menyiapkan penyimpanan data: ' .
            mysqli_error($koneksi)
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ssssssssssss',
        $nama,
        $jurusan,
        $nidn,
        $judul,
        $lampiranAJson,
        $biodataJson,
        $riwayatJson,
        $tteJson,
        $pathA,
        $pathB,
        $pathBuku,
        $pathRps
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException(
            'Gagal menyimpan pengajuan: ' .
            mysqli_stmt_error($stmt)
        );
    }

    mysqli_stmt_close($stmt);

    header('Location: buku-isbn.php?status=success');
    exit;

} catch (Throwable $e) {

    error_log(
        'Simpan pengajuan buku ISBN: ' .
        $e->getMessage()
    );

    /**
     * Hapus berkas yang sudah terlanjur diunggah.
     */
    foreach ($savedFiles as $filePath) {
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    kembaliGagal();
}
?>