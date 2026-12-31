
<?php
session_start();

if (
    !isset($_SESSION['username']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$upload_dir = __DIR__ . '/../uploads/persyaratan_fasilitasi/';
$upload_url = 'uploads/persyaratan_fasilitasi/';

$show_alert = false;
$alert_message = '';
$alert_type = 'success';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function tanggalIndonesia($tanggal) {
    if (!$tanggal) return '-';

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $time = strtotime($tanggal);

    return date('j', $time) . ' ' .
        $bulan[(int)date('n', $time)] . ' ' .
        date('Y', $time);
}

function redirectAlert($message, $type = 'success') {
    $_SESSION['pengumuman_alert'] = [
        'message' => $message,
        'type' => $type
    ];

    header("Location: pengumuman.php");
    exit;
}

function validTanggal($tanggal) {
    $date = DateTime::createFromFormat('Y-m-d', $tanggal);

    return $date && $date->format('Y-m-d') === $tanggal;
}

function ambilPengumuman($koneksi, $id) {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM pengumuman_fasilitasi WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $data;
}

function hapusFilePersyaratan($relativePath) {
    if (!$relativePath) return;

    $baseDir = realpath(__DIR__ . '/../uploads/persyaratan_fasilitasi');

    if (!$baseDir) return;

    $filePath = __DIR__ . '/../' . $relativePath;
    $realFile = realpath($filePath);

    if (
        $realFile &&
        strpos($realFile, $baseDir . DIRECTORY_SEPARATOR) === 0 &&
        is_file($realFile)
    ) {
        unlink($realFile);
    }
}

function uploadPersyaratan($file, $uploadDir, $uploadUrl) {
    if (
        !isset($file) ||
        !isset($file['error']) ||
        $file['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload file gagal. Silakan coba kembali.");
    }

    if ($file['size'] > 10 * 1024 * 1024) {
        throw new Exception("Ukuran file maksimal 10 MB.");
    }

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if ($extension !== 'pdf') {
        throw new Exception("Format file persyaratan harus PDF.");
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception("File upload tidak valid.");
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if ($mime !== 'application/pdf') {
        throw new Exception("File yang diunggah bukan dokumen PDF yang valid.");
    }

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception("Folder penyimpanan file gagal dibuat.");
        }
    }

    if (!is_writable($uploadDir)) {
        throw new Exception("Folder upload tidak memiliki izin tulis.");
    }

    $namaFile = 'persyaratan_' .
        date('YmdHis') . '_' .
        bin2hex(random_bytes(8)) . '.pdf';

    $destination = $uploadDir . $namaFile;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("File gagal disimpan.");
    }

    return $uploadUrl . $namaFile;
}

// ALERT DARI REDIRECT
if (isset($_SESSION['pengumuman_alert'])) {
    $show_alert = true;
    $alert_message = $_SESSION['pengumuman_alert']['message'];
    $alert_type = $_SESSION['pengumuman_alert']['type'];

    unset($_SESSION['pengumuman_alert']);
}

// PROSES FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $uploadedFile = null;

    try {

        // ==========================================
        // PENGATURAN PROGRAM FASILITASI
        // ==========================================

        if (isset($_POST['submit_pengaturan_program'])) {

            $program = $_POST['program'] ?? '';
            $aktif = (int)($_POST['aktif'] ?? 0);

            if (!in_array($program, ['buku_isbn', 'video_digital'], true)) {
                throw new Exception("Program tidak valid.");
            }

            if (!in_array($aktif, [0, 1], true)) {
                throw new Exception("Status program tidak valid.");
            }

            $kolom = $program === 'buku_isbn'
                ? 'buku_isbn_aktif'
                : 'video_digital_aktif';

            $sql = "UPDATE pengaturan_fasilitasi
                    SET {$kolom} = ?
                    WHERE id = 1";

            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "i", $aktif);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) === 0) {
                $cek = mysqli_query(
                    $koneksi,
                    "SELECT id FROM pengaturan_fasilitasi WHERE id = 1"
                );

                if (mysqli_num_rows($cek) === 0) {
                    mysqli_query(
                        $koneksi,
                        "INSERT INTO pengaturan_fasilitasi
                        (id, buku_isbn_aktif, video_digital_aktif)
                        VALUES (1, 1, 1)"
                    );

                    $stmt2 = mysqli_prepare(
                        $koneksi,
                        "UPDATE pengaturan_fasilitasi
                         SET {$kolom} = ?
                         WHERE id = 1"
                    );

                    mysqli_stmt_bind_param($stmt2, "i", $aktif);
                    mysqli_stmt_execute($stmt2);
                    mysqli_stmt_close($stmt2);
                }
            }

            mysqli_stmt_close($stmt);

            redirectAlert(
                $program === 'buku_isbn'
                    ? 'Pengaturan program Buku ISBN berhasil diperbarui!'
                    : 'Pengaturan program Video Digital berhasil diperbarui!'
            );
        }

        // ==========================================
        // TAMBAH PENGUMUMAN
        // ==========================================

        if (isset($_POST['submit_pengumuman'])) {

            $judul = trim($_POST['judul'] ?? '');
            $kategori = $_POST['kategori'] ?? '';
            $deskripsi = trim($_POST['isi'] ?? '');
            $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
            $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
            $status = $_POST['status'] ?? 'draft';

            $kategori_valid = [
                'Buku ISBN',
                'Video Digital',
                'Semua'
            ];

            $status_valid = [
                'draft',
                'terjadwal',
                'dipublikasikan'
            ];

            if (
                $judul === '' ||
                $deskripsi === '' ||
                !in_array($kategori, $kategori_valid, true) ||
                !in_array($status, $status_valid, true) ||
                !validTanggal($tanggal_mulai) ||
                !validTanggal($tanggal_selesai)
            ) {
                throw new Exception("Mohon lengkapi seluruh data dengan benar.");
            }

            if ($tanggal_selesai < $tanggal_mulai) {
                throw new Exception("Tanggal selesai tidak boleh sebelum tanggal mulai.");
            }

            $uploadedFile = uploadPersyaratan(
                $_FILES['persyaratan_file'] ?? null,
                $upload_dir,
                $upload_url
            );

            $dibuat_oleh = $_SESSION['username'];

            $tanggal_publikasi = $status === 'dipublikasikan'
                ? date('Y-m-d H:i:s')
                : null;

            $persyaratan_lama = '';

            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO pengumuman_fasilitasi
                (
                    judul,
                    kategori,
                    deskripsi,
                    persyaratan,
                    persyaratan_file,
                    tanggal_mulai,
                    tanggal_selesai,
                    tanggal_publikasi,
                    status,
                    dibuat_oleh
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssssss",
                $judul,
                $kategori,
                $deskripsi,
                $persyaratan_lama,
                $uploadedFile,
                $tanggal_mulai,
                $tanggal_selesai,
                $tanggal_publikasi,
                $status,
                $dibuat_oleh
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            redirectAlert(
                $status === 'dipublikasikan'
                    ? 'Pengumuman berhasil diterbitkan!'
                    : 'Pengumuman berhasil disimpan!'
            );
        }

        // ==========================================
        // EDIT PENGUMUMAN
        // ==========================================

        if (isset($_POST['submit_edit_pengumuman'])) {

            $id = (int)($_POST['id'] ?? 0);
            $judul = trim($_POST['judul'] ?? '');
            $kategori = $_POST['kategori'] ?? '';
            $deskripsi = trim($_POST['isi'] ?? '');
            $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
            $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';

            $data_lama = ambilPengumuman($koneksi, $id);

            if (!$data_lama) {
                throw new Exception("Pengumuman tidak ditemukan.");
            }

            if (
                $judul === '' ||
                $deskripsi === '' ||
                !in_array($kategori, ['Buku ISBN', 'Video Digital', 'Semua'], true) ||
                !validTanggal($tanggal_mulai) ||
                !validTanggal($tanggal_selesai)
            ) {
                throw new Exception("Data pengumuman tidak valid.");
            }

            if ($tanggal_selesai < $tanggal_mulai) {
                throw new Exception("Tanggal selesai tidak boleh sebelum tanggal mulai.");
            }

            $uploadedFile = uploadPersyaratan(
                $_FILES['persyaratan_file'] ?? null,
                $upload_dir,
                $upload_url
            );

            $fileFinal = $uploadedFile ?: $data_lama['persyaratan_file'];

            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE pengumuman_fasilitasi
                 SET judul = ?,
                     kategori = ?,
                     deskripsi = ?,
                     persyaratan_file = ?,
                     tanggal_mulai = ?,
                     tanggal_selesai = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssi",
                $judul,
                $kategori,
                $deskripsi,
                $fileFinal,
                $tanggal_mulai,
                $tanggal_selesai,
                $id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($uploadedFile && !empty($data_lama['persyaratan_file'])) {
                hapusFilePersyaratan($data_lama['persyaratan_file']);
            }

            redirectAlert("Pengumuman berhasil diperbarui!");
        }

        // ==========================================
        // UBAH STATUS PENGUMUMAN
        // ==========================================

        if (isset($_POST['submit_status'])) {

            $id = (int)($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';

            $status_valid = [
                'draft',
                'terjadwal',
                'dipublikasikan',
                'ditutup',
                'diarsipkan'
            ];

            if (!in_array($status, $status_valid, true)) {
                throw new Exception("Status tidak valid.");
            }

            $data = ambilPengumuman($koneksi, $id);

            if (!$data) {
                throw new Exception("Pengumuman tidak ditemukan.");
            }

            $tanggal_publikasi = $data['tanggal_publikasi'];

            if ($status === 'dipublikasikan' && !$tanggal_publikasi) {
                $tanggal_publikasi = date('Y-m-d H:i:s');
            }

            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE pengumuman_fasilitasi
                 SET status = ?, tanggal_publikasi = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $status,
                $tanggal_publikasi,
                $id
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            redirectAlert("Status pengumuman berhasil diperbarui!");
        }

        // ==========================================
        // HAPUS PENGUMUMAN
        // ==========================================

        if (isset($_POST['submit_hapus_pengumuman'])) {

            $id = (int)($_POST['id'] ?? 0);

            $data = ambilPengumuman($koneksi, $id);

            if (!$data) {
                throw new Exception("Pengumuman tidak ditemukan.");
            }

            $stmt = mysqli_prepare(
                $koneksi,
                "DELETE FROM pengumuman_fasilitasi WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            hapusFilePersyaratan($data['persyaratan_file']);

            redirectAlert("Pengumuman berhasil dihapus!");
        }

    } catch (Throwable $error) {

        if ($uploadedFile) {
            hapusFilePersyaratan($uploadedFile);
        }

        error_log($error->getMessage());

        redirectAlert($error->getMessage(), 'danger');
    }
}

// ==========================================
// AMBIL PENGATURAN PROGRAM
// ==========================================

mysqli_query(
    $koneksi,
    "INSERT IGNORE INTO pengaturan_fasilitasi
    (id, buku_isbn_aktif, video_digital_aktif)
    VALUES (1, 1, 1)"
);

$resultPengaturan = mysqli_query(
    $koneksi,
    "SELECT * FROM pengaturan_fasilitasi WHERE id = 1 LIMIT 1"
);

$pengaturan = mysqli_fetch_assoc($resultPengaturan);

// ==========================================
// AMBIL DATA PENGUMUMAN
// ==========================================

$result = mysqli_query(
    $koneksi,
    "SELECT * FROM pengumuman_fasilitasi
     ORDER BY created_at DESC, id DESC"
);

$pengumuman = mysqli_fetch_all($result, MYSQLI_ASSOC);

include 'header.php';
?>

<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12">
            <div class="bg-light rounded h-100 p-4 shadow-sm">

                <!-- HEADER -->
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h4 class="mb-0 text-dark fw-bold">
                        <i class="fa fa-bullhorn me-2 text-primary"></i>
                        Kelola Pengumuman
                    </h4>

                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="dashboard.php">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active">Pengumuman</li>
                        </ol>
                    </nav>
                </div>

                <!-- ALERT -->
                <?php if ($show_alert): ?>
                    <div class="alert alert-<?php echo e($alert_type); ?> alert-dismissible fade show">
                        <i class="fa fa-info-circle me-2"></i>
                        <?php echo e($alert_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- PENGATURAN PROGRAM -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">

                        <div class="mb-3">
                            <h5 class="fw-bold text-dark mb-1">
                                <i class="fa fa-sliders me-2 text-primary"></i>
                                Pengaturan Program Fasilitasi
                            </h5>
                            <p class="text-muted small mb-0">
                                Atur program fasilitasi yang dapat diakses oleh pengunjung.
                            </p>
                        </div>

                        <div class="row g-3">

                            <!-- BUKU ISBN -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 bg-white">
                                    <div class="d-flex justify-content-between align-items-center">

                                        <div>
                                            <h6 class="fw-bold mb-1">
                                                <i class="fa fa-book text-primary me-2"></i>
                                                Buku ISBN
                                            </h6>

                                            <span class="badge bg-<?php echo $pengaturan['buku_isbn_aktif'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $pengaturan['buku_isbn_aktif'] ? 'Aktif' : 'Nonaktif'; ?>
                                            </span>

                                            <p class="small text-muted mt-2 mb-0">
                                                <?php echo $pengaturan['buku_isbn_aktif']
                                                    ? 'Program dapat diakses pengunjung.'
                                                    : 'Program sedang dikunci.'; ?>
                                            </p>
                                        </div>

                                        <form method="POST">
                                            <input type="hidden" name="program" value="buku_isbn">

                                            <input type="hidden" name="aktif"
                                                   value="<?php echo $pengaturan['buku_isbn_aktif'] ? 0 : 1; ?>">

                                            <button type="submit"
                                                    name="submit_pengaturan_program"
                                                    class="btn btn-<?php echo $pengaturan['buku_isbn_aktif'] ? 'success' : 'outline-secondary'; ?> rounded-pill px-3">
                                                <i class="fa fa-power-off me-1"></i>
                                                <?php echo $pengaturan['buku_isbn_aktif'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>

                                    </div>
                                </div>
                            </div>

                            <!-- VIDEO DIGITAL -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100 bg-white">
                                    <div class="d-flex justify-content-between align-items-center">

                                        <div>
                                            <h6 class="fw-bold mb-1">
                                                <i class="fa fa-video text-primary me-2"></i>
                                                Video Digital
                                            </h6>

                                            <span class="badge bg-<?php echo $pengaturan['video_digital_aktif'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $pengaturan['video_digital_aktif'] ? 'Aktif' : 'Nonaktif'; ?>
                                            </span>

                                            <p class="small text-muted mt-2 mb-0">
                                                <?php echo $pengaturan['video_digital_aktif']
                                                    ? 'Program dapat diakses pengunjung.'
                                                    : 'Program sedang dikunci.'; ?>
                                            </p>
                                        </div>

                                        <form method="POST">
                                            <input type="hidden" name="program" value="video_digital">

                                            <input type="hidden" name="aktif"
                                                   value="<?php echo $pengaturan['video_digital_aktif'] ? 0 : 1; ?>">

                                            <button type="submit"
                                                    name="submit_pengaturan_program"
                                                    class="btn btn-<?php echo $pengaturan['video_digital_aktif'] ? 'success' : 'outline-secondary'; ?> rounded-pill px-3">
                                                <i class="fa fa-power-off me-1"></i>
                                                <?php echo $pengaturan['video_digital_aktif'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>

                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="alert alert-info mt-3 mb-0 small">
                            <i class="fa fa-info-circle me-2"></i>
                            Pengaturan ini mengontrol status program di halaman publik.
                            Pengunjung tidak dapat mengakses program yang dinonaktifkan.
                        </div>

                    </div>
                </div>

                <!-- TOMBOL TAMBAH -->
                <div class="mb-4">
                    <button class="btn btn-primary rounded-pill px-4"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTambahPengumuman">
                        <i class="fa fa-plus-circle me-1"></i>
                        Buat Pengumuman Baru
                    </button>
                </div>

                <!-- TABEL PENGUMUMAN -->
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">

                        <thead class="table-primary text-center">
                            <tr>
                                <th>No</th>
                                <th>Judul Pengumuman</th>
                                <th>Kategori</th>
                                <th>Tanggal Dibuat</th>
                                <th>Periode Pendaftaran</th>
                                <th>Persyaratan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($pengumuman)): ?>

                            <?php foreach ($pengumuman as $index => $item): ?>

                                <?php
                                $warna = [
                                    'draft' => 'secondary',
                                    'terjadwal' => 'info',
                                    'dipublikasikan' => 'success',
                                    'ditutup' => 'warning',
                                    'diarsipkan' => 'dark'
                                ][$item['status']] ?? 'secondary';
                                ?>

                                <tr>
                                    <td class="text-center">
                                        <?php echo $index + 1; ?>
                                    </td>

                                    <td>
                                        <strong><?php echo e($item['judul']); ?></strong>
                                    </td>

                                    <td class="text-center">
                                        <span class="badge bg-primary">
                                            <?php echo e($item['kategori']); ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <?php echo tanggalIndonesia($item['created_at']); ?>
                                    </td>

                                    <td class="text-center">
                                        <?php echo tanggalIndonesia($item['tanggal_mulai']); ?>
                                        -
                                        <?php echo tanggalIndonesia($item['tanggal_selesai']); ?>
                                    </td>

                                    <td class="text-center">

                                        <?php if (!empty($item['persyaratan_file'])): ?>

                                            <a href="../<?php echo e($item['persyaratan_file']); ?>"
                                               target="_blank"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-file-pdf me-1"></i>
                                                Lihat PDF
                                            </a>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Belum ada file
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $warna; ?>">
                                            <?php echo e(ucfirst($item['status'])); ?>
                                        </span>
                                    </td>

                                    <td class="text-center">

                                        <button class="btn btn-sm btn-outline-primary mb-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#edit<?php echo $item['id']; ?>">
                                            <i class="fa fa-edit"></i> Edit
                                        </button>

                                        <button class="btn btn-sm btn-outline-danger mb-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#hapus<?php echo $item['id']; ?>">
                                            <i class="fa fa-trash"></i> Hapus
                                        </button>

                                        <button class="btn btn-sm btn-outline-secondary mb-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#status<?php echo $item['id']; ?>">
                                            <i class="fa fa-sync"></i> Status
                                        </button>

                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fa fa-inbox fa-2x mb-2"></i>
                                    <br>
                                    Belum ada pengumuman.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL TAMBAH PENGUMUMAN
========================================== -->

<div class="modal fade" id="modalTambahPengumuman" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fa fa-bullhorn me-2"></i>
                    Buat Pengumuman Baru
                </h5>

                <button class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" enctype="multipart/form-data">

                <div class="modal-body p-4">

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Judul Pengumuman
                        </label>

                        <input type="text"
                               name="judul"
                               class="form-control"
                               placeholder="Contoh: Pendaftaran Fasilitasi Buku ISBN"
                               maxlength="255"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Kategori Fasilitasi
                        </label>

                        <select name="kategori" class="form-select" required>
                            <option value="Video Digital">Video Digital</option>
                            <option value="Buku ISBN">Buku ISBN</option>
                            <option value="Semua">Semua (Video & Buku)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Deskripsi Pengumuman
                        </label>

                        <textarea name="isi"
                                  class="form-control"
                                  rows="4"
                                  placeholder="Tulis informasi program fasilitasi..."
                                  required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            File Persyaratan (PDF)
                        </label>

                        <input type="file"
                               name="persyaratan_file"
                               class="form-control"
                               accept=".pdf,application/pdf">

                        <small class="text-muted">
                            Format PDF, maksimal 10 MB.
                        </small>
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">
                                Tanggal Mulai Pendaftaran
                            </label>

                            <input type="date"
                                   name="tanggal_mulai"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">
                                Tanggal Selesai Pendaftaran
                            </label>

                            <input type="date"
                                   name="tanggal_selesai"
                                   class="form-control"
                                   required>
                        </div>

                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Status Awal
                        </label>

                        <select name="status" class="form-select" required>
                            <option value="draft">Simpan sebagai Draft</option>
                            <option value="terjadwal">Terjadwal</option>
                            <option value="dipublikasikan">Terbitkan Sekarang</option>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                            name="submit_pengumuman"
                            class="btn btn-primary">
                        <i class="fa fa-save me-1"></i>
                        Simpan Pengumuman
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT, STATUS, DAN HAPUS
========================================== -->

<?php foreach ($pengumuman as $item): ?>

    <!-- MODAL EDIT -->
    <div class="modal fade"
         id="edit<?php echo $item['id']; ?>"
         tabindex="-1">

        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fa fa-edit me-2"></i>
                        Edit Pengumuman
                    </h5>

                    <button class="btn-close btn-close-white"
                            data-bs-dismiss="modal"></button>
                </div>

                <form method="POST" enctype="multipart/form-data">

                    <div class="modal-body p-4">

                        <input type="hidden"
                               name="id"
                               value="<?php echo $item['id']; ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Judul Pengumuman
                            </label>

                            <input type="text"
                                   name="judul"
                                   class="form-control"
                                   value="<?php echo e($item['judul']); ?>"
                                   maxlength="255"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Kategori
                            </label>

                            <select name="kategori"
                                    class="form-select"
                                    required>

                                <?php foreach (['Buku ISBN', 'Video Digital', 'Semua'] as $kategori): ?>

                                    <option value="<?php echo e($kategori); ?>"
                                        <?php echo $item['kategori'] === $kategori ? 'selected' : ''; ?>>

                                        <?php echo e($kategori); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Deskripsi
                            </label>

                            <textarea name="isi"
                                      class="form-control"
                                      rows="4"
                                      required><?php echo e($item['deskripsi']); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                File Persyaratan (PDF)
                            </label>

                            <?php if (!empty($item['persyaratan_file'])): ?>

                                <div class="alert alert-info py-2">

                                    <i class="fa fa-file-pdf me-2"></i>

                                    File saat ini tersedia.

                                    <a href="../<?php echo e($item['persyaratan_file']); ?>"
                                       target="_blank"
                                       class="fw-bold ms-1">
                                        Lihat PDF
                                    </a>

                                </div>

                            <?php else: ?>

                                <div class="text-muted small mb-2">
                                    Belum ada file persyaratan.
                                </div>

                            <?php endif; ?>

                            <input type="file"
                                   name="persyaratan_file"
                                   class="form-control"
                                   accept=".pdf,application/pdf">

                            <small class="text-muted">
                                Kosongkan jika tidak ingin mengganti file.
                                Format PDF, maksimal 10 MB.
                            </small>
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">
                                    Tanggal Mulai
                                </label>

                                <input type="date"
                                       name="tanggal_mulai"
                                       class="form-control"
                                       value="<?php echo e($item['tanggal_mulai']); ?>"
                                       required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">
                                    Tanggal Selesai
                                </label>

                                <input type="date"
                                       name="tanggal_selesai"
                                       class="form-control"
                                       value="<?php echo e($item['tanggal_selesai']); ?>"
                                       required>
                            </div>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit"
                                name="submit_edit_pengumuman"
                                class="btn btn-primary">
                            <i class="fa fa-save me-1"></i>
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </div>
        </div>
    </div>

    <!-- MODAL STATUS -->
    <div class="modal fade"
         id="status<?php echo $item['id']; ?>"
         tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header bg-primary text-white">

                    <h5 class="modal-title">
                        <i class="fa fa-sync me-2"></i>
                        Ubah Status Pengumuman
                    </h5>

                    <button class="btn-close btn-close-white"
                            data-bs-dismiss="modal"></button>

                </div>

                <form method="POST">

                    <div class="modal-body">

                        <input type="hidden"
                               name="id"
                               value="<?php echo $item['id']; ?>">

                        <label class="form-label fw-bold">
                            Status
                        </label>

                        <select name="status"
                                class="form-select"
                                required>

                            <?php
                            $statuses = [
                                'draft' => 'Draft',
                                'terjadwal' => 'Terjadwal',
                                'dipublikasikan' => 'Dipublikasikan',
                                'ditutup' => 'Ditutup',
                                'diarsipkan' => 'Diarsipkan'
                            ];
                            ?>

                            <?php foreach ($statuses as $value => $label): ?>

                                <option value="<?php echo $value; ?>"
                                    <?php echo $item['status'] === $value ? 'selected' : ''; ?>>

                                    <?php echo $label; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit"
                                name="submit_status"
                                class="btn btn-primary">
                            Simpan Status
                        </button>

                    </div>

                </form>

            </div>
        </div>
    </div>

    <!-- MODAL HAPUS -->
    <div class="modal fade"
         id="hapus<?php echo $item['id']; ?>"
         tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header bg-danger text-white">

                    <h5 class="modal-title">
                        <i class="fa fa-trash me-2"></i>
                        Hapus Pengumuman
                    </h5>

                    <button class="btn-close btn-close-white"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    Yakin ingin menghapus pengumuman

                    <strong><?php echo e($item['judul']); ?></strong>?

                    <p class="text-danger small mt-2 mb-0">
                        Data dan file persyaratan terkait akan dihapus permanen.
                    </p>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <form method="POST">

                        <input type="hidden"
                               name="id"
                               value="<?php echo $item['id']; ?>">

                        <button type="submit"
                                name="submit_hapus_pengumuman"
                                class="btn btn-danger">
                            Ya, Hapus
                        </button>

                    </form>

                </div>

            </div>
        </div>
    </div>

<?php endforeach; ?>

<?php include 'footer.php'; ?>
