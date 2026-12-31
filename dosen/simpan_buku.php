<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Redirect jika pengajuan gagal.
 */
function kembaliGagal(string $pesan = 'error'): void
{
    header('Location: buku-isbn.php?status=' . urlencode($pesan));
    exit;
}

/**
 * Hapus file yang sudah berhasil diunggah jika proses database gagal.
 */
function hapusFileUnggahan(array $daftarFile): void
{
    foreach ($daftarFile as $filePath) {
        if (is_string($filePath) && is_file($filePath)) {
            @unlink($filePath);
        }
    }
}

/**
 * Simpan satu file PDF dan kembalikan path relatif untuk database.
 */
function simpanPdf(
    string $field,
    string $uploadDir,
    finfo $finfo,
    array $allowedMime
): string {
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        throw new RuntimeException('Berkas ' . $field . ' tidak ditemukan.');
    }

    $file = $_FILES[$field];
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Berkas ' . $field . ' gagal diunggah.');
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    $size = (int)($file['size'] ?? 0);

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Berkas ' . $field . ' tidak valid.');
    }

    if ($size <= 0 || $size > 10 * 1024 * 1024) {
        throw new RuntimeException('Ukuran setiap berkas maksimal 10 MB.');
    }

    $mime = $finfo->file($tmpName);
    if (!in_array($mime, $allowedMime, true)) {
        throw new RuntimeException('Format semua berkas wajib PDF.');
    }

    // Pemeriksaan signature PDF untuk menghindari file non-PDF yang hanya diganti ekstensi.
    $handle = fopen($tmpName, 'rb');
    $signature = $handle ? fread($handle, 5) : false;
    if ($handle) {
        fclose($handle);
    }

    if ($signature !== '%PDF-') {
        throw new RuntimeException('Isi berkas ' . $field . ' bukan dokumen PDF yang valid.');
    }

    $safeName = bin2hex(random_bytes(16)) . '.pdf';
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $safeName;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('Gagal menyimpan berkas ' . $field . '.');
    }

    return 'uploads/pengajuan_buku/' . $safeName;
}

/**
 * Pastikan request hanya menerima POST.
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
    !is_string($_POST['csrf_token']) ||
    !hash_equals((string)$_SESSION['csrf_buku_isbn'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan muat ulang halaman dan coba kembali.');
}

/**
 * CEK STATUS AKTIF PROGRAM DARI PENGATURAN ADMIN.
 * Jika tabel/pengaturan tidak dapat dibaca, proses ditolak (fail closed).
 */
try {
    $stmtPengaturan = mysqli_prepare(
        $koneksi,
        "SELECT buku_isbn_aktif FROM pengaturan_fasilitasi WHERE id = 1 LIMIT 1"
    );
    mysqli_stmt_execute($stmtPengaturan);
    $resultPengaturan = mysqli_stmt_get_result($stmtPengaturan);
    $pengaturan = mysqli_fetch_assoc($resultPengaturan);
    mysqli_stmt_close($stmtPengaturan);

    if (!$pengaturan || (int)($pengaturan['buku_isbn_aktif'] ?? 0) !== 1) {
        kembaliGagal('ditutup');
    }
} catch (Throwable $e) {
    error_log('Gagal memeriksa status aktif Buku ISBN: ' . $e->getMessage());
    kembaliGagal('ditutup');
}

/**
 * CEK PERIODE PENDAFTARAN BERDASARKAN PENGUMUMAN TERBARU.
 * Pengumuman dengan kategori Buku ISBN/Buku Ber-ISBN/Semua menjadi acuan.
 */
try {
    $sqlPengumuman = "
        SELECT id, status, kategori, tanggal_mulai, tanggal_selesai
        FROM pengumuman_fasilitasi
        WHERE kategori IN ('Buku ISBN', 'Buku Ber-ISBN', 'Semua')
          AND status IN ('dipublikasikan', 'ditutup')
          AND tanggal_publikasi IS NOT NULL
          AND tanggal_publikasi <= NOW()
        ORDER BY tanggal_publikasi DESC, id DESC
        LIMIT 1
    ";

    $resultPengumuman = mysqli_query($koneksi, $sqlPengumuman);
    $pengumumanBuku = mysqli_fetch_assoc($resultPengumuman);

    $bolehMengajukan = false;

    if ($pengumumanBuku) {
        $statusPengumuman = strtolower(trim((string)($pengumumanBuku['status'] ?? '')));
        $tanggalMulai = trim((string)($pengumumanBuku['tanggal_mulai'] ?? ''));
        $tanggalSelesai = trim((string)($pengumumanBuku['tanggal_selesai'] ?? ''));
        $hariIni = date('Y-m-d');

        $tanggalMulaiValid = $tanggalMulai !== '' && $tanggalMulai !== '0000-00-00';
        $tanggalSelesaiValid = $tanggalSelesai !== '' && $tanggalSelesai !== '0000-00-00';

        $bolehMengajukan =
            $statusPengumuman === 'dipublikasikan' &&
            $tanggalMulaiValid &&
            $tanggalSelesaiValid &&
            $hariIni >= substr($tanggalMulai, 0, 10) &&
            $hariIni <= substr($tanggalSelesai, 0, 10);
    }

    if (!$bolehMengajukan) {
        kembaliGagal('ditutup');
    }
} catch (Throwable $e) {
    error_log('Gagal memeriksa periode pendaftaran Buku ISBN: ' . $e->getMessage());
    kembaliGagal();
}

/**
 * Ambil dan validasi payload JSON dari formulir.
 */
$lampiranA = json_decode((string)($_POST['lampiran_a_json'] ?? ''), true);
$biodata = json_decode((string)($_POST['biodata_penulis_json'] ?? ''), true);
$riwayat = json_decode((string)($_POST['riwayat_json'] ?? ''), true);
$tte = json_decode((string)($_POST['tte_json'] ?? ''), true);

if (
    !is_array($lampiranA) ||
    !is_array($biodata) ||
    !is_array($riwayat) ||
    !is_array($tte)
) {
    kembaliGagal();
}

/**
 * Validasi identitas pengusul dan data inti Lampiran A/B.
 */
$nama = trim((string)($_POST['nama_pengusul'] ?? ''));
$jurusan = trim((string)($_POST['jurusan_pengusul'] ?? ''));
$nidn = trim((string)($lampiranA['nidn_nidk_nip_nik'] ?? ''));
$judul = trim((string)($lampiranA['judul_naskah'] ?? ''));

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
    count($biodata) < 1 ||
    !isset($biodata[0]) ||
    !is_array($biodata[0])
) {
    kembaliGagal();
}

// Kartu pertama adalah ketua/pengusul utama. Kartu anggota hanya membutuhkan tiga data.
$ketua = $biodata[0];
if (trim((string)($ketua['nama'] ?? '')) === '') {
    kembaliGagal();
}

// Bersihkan dan validasi anggota tambahan: Nama, NIK, dan Bidang Keilmuan.
$biodataBersih = [];
foreach ($biodata as $index => $penulis) {
    if (!is_array($penulis)) {
        continue;
    }

    $namaPenulis = trim((string)($penulis['nama'] ?? ''));
    if ($namaPenulis === '') {
        if ($index === 0) {
            kembaliGagal();
        }
        continue;
    }

    if ($index === 0) {
        $penulis['peran'] = 'Ketua/Penulis Utama';
        $penulis['nama'] = $namaPenulis;
        $penulis['nidn'] = trim((string)($penulis['nidn'] ?? ''));
        $penulis['bidang_keilmuan'] = trim((string)($penulis['bidang_keilmuan'] ?? ''));
        $biodataBersih[] = $penulis;
        continue;
    }

    $biodataBersih[] = [
        'peran' => 'Anggota',
        'nama' => $namaPenulis,
        'nidn' => trim((string)($penulis['nidn'] ?? '')),
        'bidang_keilmuan' => trim((string)($penulis['bidang_keilmuan'] ?? ''))
    ];
}

if (count($biodataBersih) < 1) {
    kembaliGagal();
}

// Pastikan Lampiran A tetap memiliki jenis buku dan sumber pembelajaran yang dikirim form.
$lampiranA['nama_lengkap'] = trim((string)($lampiranA['nama_lengkap'] ?? $nama));
$lampiranA['nidn_nidk_nip_nik'] = $nidn;
$lampiranA['judul_naskah'] = $judul;
$lampiranA['jurusan_pengusul'] = $jurusan;

/**
 * Riwayat penelitian, publikasi, dan penerbitan buku bersifat opsional.
 * Array kosong maupun baris yang seluruh nilainya kosong tetap diperbolehkan.
 */
$jenisRiwayat = ['penelitian', 'publikasi', 'penerbitan_buku'];
foreach ($jenisRiwayat as $jenis) {
    if (!isset($riwayat[$jenis]) || !is_array($riwayat[$jenis])) {
        $riwayat[$jenis] = [];
    }

    $riwayat[$jenis] = array_values(array_filter(
        $riwayat[$jenis],
        static function ($baris): bool {
            if (!is_array($baris)) {
                return false;
            }
            foreach ($baris as $nilai) {
                if (trim((string)$nilai) !== '') {
                    return true;
                }
            }
            return false;
        }
    ));
}

/**
 * Validasi empat berkas wajib.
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
        (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        (int)($_FILES[$field]['size'] ?? 0) <= 0 ||
        (int)($_FILES[$field]['size'] ?? 0) > 10 * 1024 * 1024
    ) {
        kembaliGagal();
    }
}

/**
 * Siapkan direktori upload.
 */
$uploadDir = __DIR__ . '/uploads/pengajuan_buku';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    kembaliGagal();
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$allowedMime = ['application/pdf'];
$savedFiles = [];

try {
    // Upload semua dokumen wajib.
    $pathA = simpanPdf('pdf_bagian_a', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathA;

    $pathB = simpanPdf('pdf_bagian_b', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathB;

    $pathBuku = simpanPdf('file_buku', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathBuku;

    $pathRps = simpanPdf('rps_bahan_ajar', $uploadDir, $finfo, $allowedMime);
    $savedFiles[] = __DIR__ . '/' . $pathRps;

    // Encode payload yang sudah dibersihkan.
    $lampiranAJson = json_encode(
        $lampiranA,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    $biodataJson = json_encode(
        $biodataBersih,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    $riwayatJson = json_encode(
        $riwayat,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    $tteJson = json_encode(
        $tte,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );

    // Simpan pengajuan secara transaksional.
    mysqli_begin_transaction($koneksi);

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
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_verifikasi', NOW())
    ";

    $stmt = mysqli_prepare($koneksi, $sql);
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

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    mysqli_commit($koneksi);

    // Rotasi token untuk mengurangi risiko submit ulang dengan token yang sama.
    $_SESSION['csrf_buku_isbn'] = bin2hex(random_bytes(32));

    header('Location: buku-isbn.php?status=success');
    exit;

} catch (Throwable $e) {
    try {
        mysqli_rollback($koneksi);
    } catch (Throwable $rollbackError) {
        error_log('Rollback pengajuan Buku ISBN gagal: ' . $rollbackError->getMessage());
    }

    hapusFileUnggahan($savedFiles);
    error_log('Simpan pengajuan Buku ISBN: ' . $e->getMessage());
    kembaliGagal();
}
