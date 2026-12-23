
<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

/** @var mysqli $koneksi */

date_default_timezone_set('Asia/Jakarta');

// ============================================================
// FUNGSI REDIRECT ERROR
// ============================================================

function kembaliDenganError($pesan)
{
    header(
        'Location: video-digital.php?status=error&pesan=' .
        urlencode($pesan)
    );
    exit;
}

// ============================================================
// VALIDASI METHOD REQUEST
// ============================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: video-digital.php');
    exit;
}

// ============================================================
// PENGUNCIAN BACKEND: VERIFIKASI STATUS PENDAFTARAN
// ============================================================

$pendaftaranDibuka = false;

$alasanKunci =
    'Belum ada pengumuman pendaftaran yang berlaku. Pengajuan tidak dapat diterima.';

$sqlPengumuman = "
    SELECT *
    FROM pengumuman_fasilitasi
    WHERE (kategori = 'Video Digital' OR kategori = 'Semua')
      AND (
          tanggal_publikasi IS NULL
          OR tanggal_publikasi <= NOW()
      )
    ORDER BY tanggal_publikasi DESC, id DESC
    LIMIT 1
";

$resPengumuman = mysqli_query($koneksi, $sqlPengumuman);

if (!$resPengumuman) {
    error_log(
        'Query pengumuman Video Digital gagal: ' .
        mysqli_error($koneksi)
    );

    kembaliDenganError(
        'Status pendaftaran belum dapat diperiksa. Silakan coba lagi.'
    );
}

if (mysqli_num_rows($resPengumuman) > 0) {

    $rowPengumuman = mysqli_fetch_assoc($resPengumuman);

    $statusVal = strtolower(
        trim((string)($rowPengumuman['status'] ?? ''))
    );

    $mulai = null;
    $selesai = null;

    $tanggalMulai = trim(
        (string)($rowPengumuman['tanggal_mulai'] ?? '')
    );

    $tanggalSelesai = trim(
        (string)($rowPengumuman['tanggal_selesai'] ?? '')
    );

    // Validasi tanggal mulai
    if (
        $tanggalMulai !== '' &&
        $tanggalMulai !== '0000-00-00 00:00:00' &&
        $tanggalMulai !== '0000-00-00'
    ) {
        try {
            $mulai = new DateTime(
                $tanggalMulai,
                new DateTimeZone('Asia/Jakarta')
            );
        } catch (Exception $e) {
            $mulai = null;
        }
    }

    // Validasi tanggal selesai
    if (
        $tanggalSelesai !== '' &&
        $tanggalSelesai !== '0000-00-00 00:00:00' &&
        $tanggalSelesai !== '0000-00-00'
    ) {
        try {
            $selesai = new DateTime(
                $tanggalSelesai,
                new DateTimeZone('Asia/Jakarta')
            );

            $selesai->setTime(23, 59, 59);

        } catch (Exception $e) {
            $selesai = null;
        }
    }

    $now = new DateTime(
        'now',
        new DateTimeZone('Asia/Jakarta')
    );

    if (
        in_array(
            $statusVal,
            ['ditutup', 'tutup', 'closed'],
            true
        )
    ) {

        $alasanKunci =
            'Pendaftaran sedang DITUTUP oleh Admin. Pengajuan tidak dapat diterima.';

    } elseif (!$mulai || !$selesai) {

        $alasanKunci =
            'Periode pendaftaran belum diatur dengan lengkap oleh Admin. Pengajuan tidak dapat diterima.';

    } elseif ($now < $mulai) {

        $alasanKunci =
            'Pendaftaran belum dibuka. Tanggal mulai belum tiba. Pengajuan tidak dapat diterima.';

    } elseif ($now > $selesai) {

        $alasanKunci =
            'Pendaftaran sudah berakhir. Tanggal pendaftaran telah lewat. Pengajuan tidak dapat diterima.';

    } else {

        $pendaftaranDibuka = true;

    }
}

if (!$pendaftaranDibuka) {
    kembaliDenganError($alasanKunci);
}

// ============================================================
// PROTEKSI CSRF
// ============================================================

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_video_digital']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_video_digital'], $token)
) {
    kembaliDenganError(
        'Sesi formulir tidak valid. Silakan muat ulang halaman.'
    );
}

// ============================================================
// DECODE DATA FORMULIR
// ============================================================

function decodeJsonPost($key)
{
    $raw = $_POST[$key] ?? '';

    if (!is_string($raw) || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);

    return (
        json_last_error() === JSON_ERROR_NONE &&
        is_array($decoded)
    ) ? $decoded : null;
}

$lampiranC = decodeJsonPost('lampiran_c_json');
$proposalD = decodeJsonPost('proposal_d_json');
$anggota = decodeJsonPost('anggota_json');
$produk = decodeJsonPost('produk_json');
$tte = decodeJsonPost('tte_json');

if (
    $lampiranC === null ||
    $proposalD === null ||
    $anggota === null ||
    $produk === null
) {
    kembaliDenganError(
        'Data formulir tidak terbaca. Periksa kembali lalu kirim ulang.'
    );
}

// ============================================================
// AMBIL IDENTITAS PENGUSUL
// ============================================================

$nama = trim(
    (string)($proposalD['d_nama'] ?? '')
);

$nidn = trim(
    (string)($proposalD['d_nidn'] ?? '')
);

$jurusan = trim(
    (string)($proposalD['d_prodi'] ?? '')
);

$matkul = trim(
    (string)($proposalD['d_matkul'] ?? '')
);

if (
    $nama === '' ||
    $nidn === '' ||
    $jurusan === '' ||
    $matkul === ''
) {
    kembaliDenganError(
        'Nama, NIDN/NIDK/NIP/NIK, jurusan/program studi, dan mata kuliah wajib diisi.'
    );
}

// ============================================================
// VALIDASI PDF
// ============================================================

function validasiPdf($key, $label)
{
    if (
        !isset($_FILES[$key]) ||
        !is_array($_FILES[$key])
    ) {
        kembaliDenganError(
            "File {$label} wajib diunggah."
        );
    }

    $file = $_FILES[$key];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        kembaliDenganError(
            "Terjadi kesalahan saat mengunggah {$label}."
        );
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        kembaliDenganError(
            "Unggahan {$label} tidak valid."
        );
    }

    $maxSize = 10 * 1024 * 1024;

    if (
        $file['size'] <= 0 ||
        $file['size'] > $maxSize
    ) {
        kembaliDenganError(
            "Ukuran {$label} harus lebih dari 0 dan maksimal 10 MB."
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mime = $finfo->file($file['tmp_name']);

    if ($mime !== 'application/pdf') {
        kembaliDenganError(
            "{$label} harus berupa file PDF."
        );
    }

    return $file;
}

$fileC = validasiPdf(
    'pdf_bagian_c',
    'Surat Pernyataan (Lampiran C)'
);

$fileD = validasiPdf(
    'pdf_bagian_d',
    'Proposal (Lampiran D)'
);

// ============================================================
// SIMPAN FILE
// ============================================================

$uploadDir =
    __DIR__ . '/uploads/pengajuan_video_digital/';

if (
    !is_dir($uploadDir) &&
    !mkdir($uploadDir, 0755, true)
) {
    kembaliDenganError(
        'Folder penyimpanan berkas tidak dapat dibuat.'
    );
}

$namaC =
    'lampiran_c_' . bin2hex(random_bytes(12)) . '.pdf';

$namaD =
    'lampiran_d_' . bin2hex(random_bytes(12)) . '.pdf';

$tujuanC = $uploadDir . $namaC;
$tujuanD = $uploadDir . $namaD;

if (
    !move_uploaded_file(
        $fileC['tmp_name'],
        $tujuanC
    )
) {
    kembaliDenganError(
        'Gagal menyimpan PDF Lampiran C.'
    );
}

if (
    !move_uploaded_file(
        $fileD['tmp_name'],
        $tujuanD
    )
) {
    @unlink($tujuanC);

    kembaliDenganError(
        'Gagal menyimpan PDF Lampiran D.'
    );
}

$pathC =
    'uploads/pengajuan_video_digital/' . $namaC;

$pathD =
    'uploads/pengajuan_video_digital/' . $namaD;

// ============================================================
// ENCODE JSON
// ============================================================

$lampiranCJson = json_encode(
    $lampiranC,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

$proposalDJson = json_encode(
    $proposalD,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

$anggotaJson = json_encode(
    $anggota,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

$produkJson = json_encode(
    $produk,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

$tteJson = $tte !== null
    ? json_encode(
        $tte,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    )
    : null;

// ============================================================
// INSERT PENGAJUAN VIDEO DIGITAL
// ============================================================

$sql = "
    INSERT INTO pengajuan_video_digital
    (
        nama_pengusul,
        nidn_pengusul,
        jurusan_pengusul,
        mata_kuliah,
        lampiran_c_json,
        proposal_d_json,
        anggota_json,
        produk_json,
        tte_json,
        file_lampiran_c,
        file_lampiran_d,
        status_pengajuan,
        tanggal_pengajuan
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_verifikasi', NOW())
";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {

    @unlink($tujuanC);
    @unlink($tujuanD);

    error_log(
        'Prepare pengajuan_video_digital gagal: ' .
        mysqli_error($koneksi)
    );

    kembaliDenganError(
        'Pengajuan belum dapat disimpan. Silakan coba lagi.'
    );
}

// ============================================================
// BIND PARAMETER
// ============================================================

mysqli_stmt_bind_param(
    $stmt,
    'sssssssssss',
    $nama,
    $nidn,
    $jurusan,
    $matkul,
    $lampiranCJson,
    $proposalDJson,
    $anggotaJson,
    $produkJson,
    $tteJson,
    $pathC,
    $pathD
);

// ============================================================
// EKSEKUSI INSERT
// ============================================================

if (!mysqli_stmt_execute($stmt)) {

    error_log(
        'Insert pengajuan_video_digital gagal: ' .
        mysqli_stmt_error($stmt)
    );

    mysqli_stmt_close($stmt);

    @unlink($tujuanC);
    @unlink($tujuanD);

    kembaliDenganError(
        'Pengajuan gagal disimpan ke database. Silakan coba lagi.'
    );
}

mysqli_stmt_close($stmt);

// ============================================================
// SELESAI
// ============================================================

unset($_SESSION['csrf_video_digital']);

header('Location: video-digital.php?status=success');
exit;
?>
