
<?php
session_start();
include "../koneksi.php";

/** @var mysqli $koneksi */

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage($message, $type = 'success')
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;

    header("Location: publish_fasilitasi.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGE
|--------------------------------------------------------------------------
*/
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';

unset($_SESSION['flash_message'], $_SESSION['flash_type']);


/*
|--------------------------------------------------------------------------
| PROSES PUBLIKASI
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publikasikan'])) {

    $jenis = $_POST['jenis'] ?? '';
    $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
    $tahun = (int)($_POST['tahun'] ?? date('Y'));
    $penjelasan = trim($_POST['text'] ?? '');
    $linkAkses = trim($_POST['link_akses'] ?? '');

    if ($idPengajuan <= 0 || !in_array($jenis, ['buku', 'video'], true)) {
        redirectWithMessage('Data pengajuan tidak valid.', 'danger');
    }

    if ($tahun < 2000 || $tahun > 2100) {
        redirectWithMessage('Tahun publikasi tidak valid.', 'danger');
    }

    if ($penjelasan === '' || $linkAkses === '') {
        redirectWithMessage('Penjelasan dan link akses wajib diisi.', 'danger');
    }

    if (!filter_var($linkAkses, FILTER_VALIDATE_URL)) {
        redirectWithMessage('Link akses harus berupa URL yang valid.', 'danger');
    }

    mysqli_begin_transaction($koneksi);

    $pathFile = null;

    try {

        /*
        |--------------------------------------------------------------------------
        | PUBLIKASI BUKU ISBN
        |--------------------------------------------------------------------------
        */
        if ($jenis === 'buku') {

            // 1. Pastikan pengajuan sudah diterima admin.
            $stmt = mysqli_prepare($koneksi, "
                SELECT
                    p.id_pengajuan,
                    p.nama_pengusul,
                    p.judul_naskah
                FROM pengajuan_buku_isbn p
                WHERE p.id_pengajuan = ?
                  AND p.status_publikasi = 'belum'
                  AND EXISTS (
                      SELECT 1
                      FROM verifikasi_buku_isbn v
                      WHERE v.id_pengajuan = p.id_pengajuan
                        AND v.status_verifikasi = 'diterima'
                  )
                LIMIT 1
            ");

            mysqli_stmt_bind_param($stmt, "i", $idPengajuan);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $pengajuan = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$pengajuan) {
                throw new Exception(
                    'Pengajuan buku tidak ditemukan, belum diterima admin, atau sudah dipublikasikan.'
                );
            }

            // 2. Untuk alur testing satu reviewer:
            // cukup satu penilaian Reviewer 1 dengan status dikirim dan keputusan Layak.
            $stmt = mysqli_prepare($koneksi, "
                SELECT id_penilaian
                FROM penilaian_buku
                WHERE id_pengajuan = ?
                  AND tahap_reviewer = 1
                  AND keputusan = 'Layak'
                  AND status_penilaian = 'dikirim'
                ORDER BY id_penilaian DESC
                LIMIT 1
            ");

            if (!$stmt) {
                throw new Exception('Gagal memeriksa penilaian reviewer: ' . mysqli_error($koneksi));
            }

            mysqli_stmt_bind_param($stmt, "i", $idPengajuan);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $penilaian = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$penilaian) {
                throw new Exception(
                    'Buku belum bisa dipublikasikan. Pastikan Reviewer 1 sudah mengirim penilaian dengan keputusan Layak.'
                );
            }

            // 3. Validasi cover buku.
            if (
                !isset($_FILES['cover_buku']) ||
                $_FILES['cover_buku']['error'] !== UPLOAD_ERR_OK
            ) {
                throw new Exception('Silakan unggah cover buku terlebih dahulu.');
            }

            $file = $_FILES['cover_buku'];

            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception('Ukuran cover maksimal 5 MB.');
            }

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $mime = mime_content_type($file['tmp_name']);

            if (!isset($allowedTypes[$mime])) {
                throw new Exception('Format cover harus JPG, PNG, atau WEBP.');
            }

            // 4. Buat folder upload jika belum tersedia.
            $folder = __DIR__ . '/uploads/publikasi/buku/';

            if (!is_dir($folder)) {
                if (!mkdir($folder, 0775, true)) {
                    throw new Exception('Folder upload cover tidak dapat dibuat.');
                }
            }

            $namaFile = 'cover_' . $idPengajuan . '_' .
                bin2hex(random_bytes(5)) . '.' .
                $allowedTypes[$mime];

            $pathFile = $folder . $namaFile;

            $pathDatabase = 'uploads/publikasi/buku/' . $namaFile;

            if (!move_uploaded_file($file['tmp_name'], $pathFile)) {
                throw new Exception('Gagal mengunggah cover buku.');
            }

            // 5. Simpan ke tabel program_isbn.
            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO program_isbn
                    (
                        nama_penerima,
                        judul,
                        text,
                        cover_buku,
                        link_akses,
                        tahun
                    )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "sssssi",
                $pengajuan['nama_pengusul'],
                $pengajuan['judul_naskah'],
                $penjelasan,
                $pathDatabase,
                $linkAkses,
                $tahun
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Gagal menyimpan publikasi buku.');
            }

            mysqli_stmt_close($stmt);

            // 6. Update status pengajuan.
            $stmt = mysqli_prepare($koneksi, "
                UPDATE pengajuan_buku_isbn
                SET
                    status_publikasi = 'terpublikasi',
                    tanggal_publikasi = NOW()
                WHERE id_pengajuan = ?
                  AND status_publikasi = 'belum'
            ");

            mysqli_stmt_bind_param($stmt, "i", $idPengajuan);

            if (
                !mysqli_stmt_execute($stmt) ||
                mysqli_stmt_affected_rows($stmt) !== 1
            ) {
                throw new Exception('Gagal memperbarui status publikasi buku.');
            }

            mysqli_stmt_close($stmt);
        }


        /*
        |--------------------------------------------------------------------------
        | PUBLIKASI VIDEO DIGITAL
        |--------------------------------------------------------------------------
        */
        elseif ($jenis === 'video') {

            // 1. Pastikan pengajuan sudah diterima admin.
            $stmt = mysqli_prepare($koneksi, "
                SELECT
                    p.id_pengajuan,
                    p.nama_pengusul,
                    p.mata_kuliah
                FROM pengajuan_video_digital p
                WHERE p.id_pengajuan = ?
                  AND p.status_publikasi = 'belum'
                  AND EXISTS (
                      SELECT 1
                      FROM verifikasi_video_digital v
                      WHERE v.id_pengajuan = p.id_pengajuan
                        AND v.status_verifikasi = 'diterima'
                  )
                LIMIT 1
            ");

            mysqli_stmt_bind_param($stmt, "i", $idPengajuan);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $pengajuan = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$pengajuan) {
                throw new Exception(
                    'Pengajuan video tidak ditemukan, belum diterima admin, atau sudah dipublikasikan.'
                );
            }

            // 2. Pastikan reviewer memberikan keputusan Layak.
            $stmt = mysqli_prepare($koneksi, "
                SELECT COUNT(*) AS total_layak
                FROM penilaian_video_digital
                WHERE id_pengajuan = ?
                  AND status_penilaian = 'Layak'
            ");

            mysqli_stmt_bind_param($stmt, "i", $idPengajuan);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $penilaian = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if ((int)($penilaian['total_layak'] ?? 0) < 1) {
                throw new Exception(
                    'Video belum bisa dipublikasikan karena belum memiliki penilaian Layak.'
                );
            }

            // 3. Simpan ke tabel program_video.
            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO program_video
                    (
                        nama_penerima,
                        mata_kuliah,
                        tahun,
                        text,
                        link_akses
                    )
                VALUES (?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "ssiss",
                $pengajuan['nama_pengusul'],
                $pengajuan['mata_kuliah'],
                $tahun,
                $penjelasan,
                $linkAkses
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Gagal menyimpan publikasi video.');
            }

            mysqli_stmt_close($stmt);

            // 4. Update status pengajuan.
            $stmt = mysqli_prepare($koneksi, "
                UPDATE pengajuan_video_digital
                SET
                    status_publikasi = 'terpublikasi',
                    tanggal_publikasi = NOW()
                WHERE id_pengajuan = ?
                  AND status_publikasi = 'belum'
            ");

            mysqli_stmt_bind_param($stmt, "i", $idPengajuan);

            if (
                !mysqli_stmt_execute($stmt) ||
                mysqli_stmt_affected_rows($stmt) !== 1
            ) {
                throw new Exception('Gagal memperbarui status publikasi video.');
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_commit($koneksi);

        redirectWithMessage(
            'Publikasi berhasil disimpan dan sekarang dapat ditampilkan di halaman Program Fasilitasi.',
            'success'
        );

    } catch (Throwable $e) {

        mysqli_rollback($koneksi);

        // Hapus file cover jika proses publikasi gagal.
        if ($pathFile && file_exists($pathFile)) {
            unlink($pathFile);
        }

        redirectWithMessage($e->getMessage(), 'danger');
    }
}


/*
|--------------------------------------------------------------------------
| AMBIL DATA BUKU SIAP PUBLIKASI
|--------------------------------------------------------------------------
*/
$queryBuku = mysqli_query($koneksi, "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.nidn_pengusul,
        p.judul_naskah,
        p.tanggal_pengajuan,
        p.status_publikasi,
        pb.nilai_reviewer,
        pb.keputusan AS keputusan_reviewer,
        pb.catatan_reviewer
    FROM pengajuan_buku_isbn p
    INNER JOIN penilaian_buku pb
        ON pb.id_pengajuan = p.id_pengajuan
       AND pb.tahap_reviewer = 1
       AND pb.status_penilaian = 'dikirim'
       AND pb.keputusan = 'Layak'
    WHERE p.status_publikasi = 'belum'
      AND (
          SELECT v.status_verifikasi
          FROM verifikasi_buku_isbn v
          WHERE v.id_pengajuan = p.id_pengajuan
          ORDER BY v.id_verifikasi DESC
          LIMIT 1
      ) = 'diterima'
    ORDER BY p.tanggal_pengajuan DESC
");

if (!$queryBuku) {
    die('Gagal mengambil data buku: ' . e(mysqli_error($koneksi)));
}

$dataBuku = mysqli_fetch_all($queryBuku, MYSQLI_ASSOC);


/*
|--------------------------------------------------------------------------
| AMBIL DATA VIDEO SIAP PUBLIKASI
|--------------------------------------------------------------------------
*/
$queryVideo = mysqli_query($koneksi, "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.nidn_pengusul,
        p.mata_kuliah,
        p.tanggal_pengajuan,
        p.status_publikasi
    FROM pengajuan_video_digital p

    WHERE p.status_publikasi = 'belum'

      AND EXISTS (
          SELECT 1
          FROM verifikasi_video_digital v
          WHERE v.id_pengajuan = p.id_pengajuan
            AND v.status_verifikasi = 'diterima'
      )

      AND EXISTS (
          SELECT 1
          FROM penilaian_video_digital pv
          WHERE pv.id_pengajuan = p.id_pengajuan
            AND pv.status_penilaian = 'Layak'
      )

    ORDER BY p.tanggal_pengajuan DESC
");

if (!$queryVideo) {
    die('Gagal mengambil data video: ' . e(mysqli_error($koneksi)));
}

$dataVideo = mysqli_fetch_all($queryVideo, MYSQLI_ASSOC);


/*
|--------------------------------------------------------------------------
| HEADER ADMIN
|--------------------------------------------------------------------------
| header.php sudah digunakan sebagai layout utama admin.
| Tidak perlu memanggil sidebar.php secara terpisah.
|--------------------------------------------------------------------------
*/
include __DIR__ . '/header.php';

?>

<style>
    .publish-page {
        padding-bottom: 35px;
    }

    .publish-page .page-heading {
        margin-bottom: 25px;
    }

    .publish-page .page-heading h2 {
        font-weight: 700;
        color: #263238;
    }

    .publish-page .page-heading p {
        color: #6c757d;
    }

    .publish-page .card {
        border: none;
        border-radius: 10px;
        overflow: hidden;
    }

    .publish-page .card-header {
        padding: 15px 20px;
    }

    .publish-page .card-body {
        padding: 20px;
    }

    .publish-page .table th,
    .publish-page .table td {
        vertical-align: middle;
    }

    .publish-page .table th {
        white-space: nowrap;
    }

    .publish-page .modal-content {
        border: none;
        border-radius: 12px;
        overflow: hidden;
    }

    .publish-page .modal-header {
        background: #f8f9fa;
    }

    .publish-page .empty-state {
        padding: 30px 15px !important;
        color: #6c757d;
    }

    .publish-page .empty-state i {
        font-size: 30px;
        display: block;
        margin-bottom: 10px;
    }
</style>


<!-- =====================================================
     KONTEN PUBLIKASI
====================================================== -->

<div class="publish-page">

    <!-- HEADER HALAMAN -->

    <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div>
            <h2>Publikasi Program Fasilitasi</h2>

            <p class="mb-0">
                Kelola pengajuan yang sudah dinyatakan Layak
                oleh reviewer dan telah diterima admin.
            </p>
        </div>

        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Kembali
        </a>

    </div>


    <!-- FLASH MESSAGE -->

    <?php if ($flashMessage): ?>

        <div class="alert alert-<?= e($flashType) ?> alert-dismissible fade show">

            <?= e($flashMessage) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>


    <!-- =================================================
         PUBLIKASI BUKU ISBN
    ================================================== -->

    <div class="card shadow-sm mb-5">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">
                <i class="bi bi-book"></i>
                Pengajuan Buku ISBN Siap Publikasi
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>No</th>
                            <th>Nama Pengusul</th>
                            <th>NIDN</th>
                            <th>Judul Naskah</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Nilai Reviewer 1</th>
                            <th>Keputusan</th>
                            <th>Catatan Reviewer</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($dataBuku) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($dataBuku as $buku): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td><?= e($buku['nama_pengusul']) ?></td>

                                <td><?= e($buku['nidn_pengusul']) ?></td>

                                <td><?= e($buku['judul_naskah']) ?></td>

                                <td><?= e($buku['tanggal_pengajuan']) ?></td>

                                <td class="text-center">
                                    <strong><?= e($buku['nilai_reviewer']) ?></strong>
                                </td>

                                <td>
                                    <span class="badge bg-success">
                                        <?= e($buku['keputusan_reviewer']) ?>
                                    </span>
                                </td>

                                <td style="min-width: 220px; white-space: normal;">
                                    <?= e($buku['catatan_reviewer']) ?>
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalBuku<?= (int)$buku['id_pengajuan'] ?>">

                                        <i class="bi bi-upload"></i>
                                        Publikasikan

                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="text-center empty-state">

                                <i class="bi bi-inbox"></i>

                                Belum ada pengajuan buku yang memenuhi
                                syarat publikasi.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- =================================================
         PUBLIKASI VIDEO DIGITAL
    ================================================== -->

    <div class="card shadow-sm mb-5">

        <div class="card-header bg-success text-white">

            <h5 class="mb-0">
                <i class="bi bi-camera-video"></i>
                Pengajuan Video Digital Siap Publikasi
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>No</th>
                            <th>Nama Pengusul</th>
                            <th>NIDN</th>
                            <th>Mata Kuliah</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($dataVideo) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($dataVideo as $video): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td><?= e($video['nama_pengusul']) ?></td>

                                <td><?= e($video['nidn_pengusul']) ?></td>

                                <td><?= e($video['mata_kuliah']) ?></td>

                                <td><?= e($video['tanggal_pengajuan']) ?></td>

                                <td>

                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalVideo<?= (int)$video['id_pengajuan'] ?>">

                                        <i class="bi bi-upload"></i>
                                        Publikasikan

                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="text-center empty-state">

                                <i class="bi bi-inbox"></i>

                                Belum ada pengajuan video yang memenuhi
                                syarat publikasi.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- =====================================================
     MODAL PUBLIKASI BUKU
====================================================== -->

<?php foreach ($dataBuku as $buku): ?>

    <div
        class="modal fade"
        id="modalBuku<?= (int)$buku['id_pengajuan'] ?>"
        tabindex="-1"
        aria-hidden="true">

        <div class="modal-dialog modal-lg">

            <div class="modal-content">

                <form method="POST" enctype="multipart/form-data">

                    <div class="modal-header">

                        <h5 class="modal-title">
                            <i class="bi bi-book"></i>
                            Publikasikan Buku ISBN
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="jenis" value="buku">

                        <input
                            type="hidden"
                            name="id_pengajuan"
                            value="<?= (int)$buku['id_pengajuan'] ?>">

                        <div class="mb-3">

                            <label class="form-label">
                                Nama Penerima
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= e($buku['nama_pengusul']) ?>"
                                readonly>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Judul Buku
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= e($buku['judul_naskah']) ?>"
                                readonly>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Tahun Program
                            </label>

                            <input
                                type="number"
                                name="tahun"
                                class="form-control"
                                value="<?= date('Y') ?>"
                                min="2000"
                                max="2100"
                                required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Penjelasan Buku
                            </label>

                            <textarea
                                name="text"
                                class="form-control"
                                rows="4"
                                placeholder="Masukkan penjelasan buku yang akan ditampilkan di halaman publik."
                                required></textarea>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Cover Buku
                            </label>

                            <input
                                type="file"
                                name="cover_buku"
                                class="form-control"
                                accept=".jpg,.jpeg,.png,.webp"
                                required>

                            <small class="text-muted">
                                Format JPG, PNG, WEBP. Maksimal 5 MB.
                            </small>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Link Akses Buku
                            </label>

                            <input
                                type="url"
                                name="link_akses"
                                class="form-control"
                                placeholder="https://..."
                                required>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Batal

                        </button>

                        <button
                            type="submit"
                            name="publikasikan"
                            class="btn btn-primary">

                            <i class="bi bi-check-circle"></i>
                            Publikasikan Buku

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endforeach; ?>


<!-- =====================================================
     MODAL PUBLIKASI VIDEO DIGITAL
====================================================== -->

<?php foreach ($dataVideo as $video): ?>

    <div
        class="modal fade"
        id="modalVideo<?= (int)$video['id_pengajuan'] ?>"
        tabindex="-1"
        aria-hidden="true">

        <div class="modal-dialog modal-lg">

            <div class="modal-content">

                <form method="POST">

                    <div class="modal-header">

                        <h5 class="modal-title">
                            <i class="bi bi-camera-video"></i>
                            Publikasikan Video Digital
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="jenis" value="video">

                        <input
                            type="hidden"
                            name="id_pengajuan"
                            value="<?= (int)$video['id_pengajuan'] ?>">

                        <div class="mb-3">

                            <label class="form-label">
                                Nama Penerima
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= e($video['nama_pengusul']) ?>"
                                readonly>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Mata Kuliah
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= e($video['mata_kuliah']) ?>"
                                readonly>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Tahun Program
                            </label>

                            <input
                                type="number"
                                name="tahun"
                                class="form-control"
                                value="<?= date('Y') ?>"
                                min="2000"
                                max="2100"
                                required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Penjelasan Video
                            </label>

                            <textarea
                                name="text"
                                class="form-control"
                                rows="4"
                                placeholder="Masukkan penjelasan video yang akan ditampilkan di halaman publik."
                                required></textarea>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Link Akses Video
                            </label>

                            <input
                                type="url"
                                name="link_akses"
                                class="form-control"
                                placeholder="https://..."
                                required>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Batal

                        </button>

                        <button
                            type="submit"
                            name="publikasikan"
                            class="btn btn-success">

                            <i class="bi bi-check-circle"></i>
                            Publikasikan Video

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endforeach; ?>


<?php
/*
|--------------------------------------------------------------------------
| FOOTER ADMIN
|--------------------------------------------------------------------------
*/
include __DIR__ . '/footer.php';
?>
