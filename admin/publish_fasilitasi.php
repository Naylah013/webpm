<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

/** @var mysqli $koneksi */

if (empty($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

/* =========================================================
   HELPER
========================================================= */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage(string $message, string $type = 'success'): void
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header('Location: publish_fasilitasi.php');
    exit;
}

function dbPrepare(mysqli $db, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = mysqli_prepare($db, $sql);

    if (!$stmt) {
        throw new Exception('Query gagal disiapkan: ' . mysqli_error($db));
    }

    if ($types !== '') {
        $bind = [$stmt, $types];

        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }

        if (!call_user_func_array('mysqli_stmt_bind_param', $bind)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new Exception('Gagal mengikat parameter: ' . $error);
        }
    }

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Query gagal dijalankan: ' . $error);
    }

    return $stmt;
}

function getOne(mysqli_stmt $stmt): ?array
{
    $result = mysqli_stmt_get_result($stmt);
    return $result ? (mysqli_fetch_assoc($result) ?: null) : null;
}

/**
 * Upload file cover buku.
 * Mendukung gambar JPG/JPEG, PNG, WEBP, dan dokumen PDF.
 * Mengembalikan path relatif untuk disimpan ke database.
 */
function uploadCoverBuku(array $file, int $idPengajuan): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // Cover memang boleh tidak diunggah.
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Upload file cover gagal. Silakan coba kembali.');
    }

    // Maksimal 10 MB agar PDF beberapa halaman tetap dapat diunggah.
    $maksimalUkuran = 10 * 1024 * 1024;

    if ((int)$file['size'] > $maksimalUkuran) {
        throw new Exception('Ukuran file cover maksimal 10 MB.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception('File upload tidak valid.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/x-pdf' => 'pdf'
    ];

    if (!isset($allowedTypes[$mime])) {
        throw new Exception('Format file harus JPG, JPEG, PNG, WEBP, atau PDF.');
    }

    $folder = __DIR__ . '/uploads/publikasi/buku/';

    if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
        throw new Exception('Folder upload cover tidak dapat dibuat.');
    }

    $ekstensi = $allowedTypes[$mime];
    $namaFile = 'cover_' . $idPengajuan . '_' . bin2hex(random_bytes(5)) . '.' . $ekstensi;
    $tujuan = $folder . $namaFile;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        throw new Exception('Gagal menyimpan file cover buku.');
    }

    return 'uploads/publikasi/buku/' . $namaFile;
}

/* =========================================================
   FLASH MESSAGE
========================================================= */
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

/* =========================================================
   PROSES PUBLIKASI
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publikasikan'])) {
    $jenis = $_POST['jenis'] ?? '';
    $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
    $tahun = (int)($_POST['tahun'] ?? date('Y'));
    $penjelasan = trim($_POST['text'] ?? '');
    $linkAkses = trim($_POST['link_akses'] ?? '');
    $pathFile = null;

    if ($idPengajuan <= 0 || !in_array($jenis, ['buku', 'video'], true)) {
        redirectWithMessage('Data pengajuan tidak valid.', 'danger');
    }

    if ($tahun < 2000 || $tahun > 2100) {
        redirectWithMessage('Tahun publikasi tidak valid.', 'danger');
    }

    if ($penjelasan === '') {
        redirectWithMessage('Penjelasan wajib diisi.', 'danger');
    }

    // Link akses Buku ISBN opsional, sedangkan link Video Digital
    // tetap wajib seperti alur sebelumnya.
    if ($jenis === 'video' && $linkAkses === '') {
        redirectWithMessage('Link akses video wajib diisi.', 'danger');
    }

    if ($linkAkses !== '' && !filter_var($linkAkses, FILTER_VALIDATE_URL)) {
        redirectWithMessage('Link akses harus berupa URL yang valid.', 'danger');
    }

    mysqli_begin_transaction($koneksi);

    try {
        /* -------------------------------------------------
           PUBLIKASI BUKU ISBN
        ------------------------------------------------- */
        if ($jenis === 'buku') {
            $stmt = dbPrepare(
                $koneksi,
                "SELECT p.id_pengajuan, p.nama_pengusul, p.judul_naskah
                 FROM pengajuan_buku_isbn p
                 WHERE p.id_pengajuan = ?
                   AND p.status_publikasi = 'belum'
                   AND (
                       SELECT v.status_verifikasi
                       FROM verifikasi_buku_isbn v
                       WHERE v.id_pengajuan = p.id_pengajuan
                       ORDER BY v.id_verifikasi DESC
                       LIMIT 1
                   ) = 'diterima'
                 LIMIT 1",
                'i',
                [$idPengajuan]
            );
            $pengajuan = getOne($stmt);
            mysqli_stmt_close($stmt);

            if (!$pengajuan) {
                throw new Exception('Pengajuan buku tidak ditemukan, belum diterima admin, atau sudah dipublikasikan.');
            }

            // Pastikan memang ada reviewer yang ditugaskan.
            $stmt = dbPrepare(
                $koneksi,
                "SELECT COUNT(DISTINCT id_reviewer) AS total
                 FROM penugasan_reviewer_buku
                 WHERE id_pengajuan = ?
                   AND status_penugasan <> 'Dibatalkan'",
                'i',
                [$idPengajuan]
            );
            $assignment = getOne($stmt);
            mysqli_stmt_close($stmt);

            if ((int)($assignment['total'] ?? 0) < 1) {
                throw new Exception('Pengajuan ini belum memiliki reviewer yang ditugaskan.');
            }

            // Setiap reviewer hanya wajib mengirim satu penilaian Isi Buku.
            // Pedoman/Panduan tidak dihitung sebagai komponen penilaian reviewer.
            $stmt = dbPrepare(
                $koneksi,
                "SELECT COUNT(*) AS belum_lengkap
                 FROM penugasan_reviewer_buku a
                 WHERE a.id_pengajuan = ?
                   AND a.status_penugasan <> 'Dibatalkan'
                   AND NOT EXISTS (
                       SELECT 1
                       FROM penilaian_buku pb
                       WHERE pb.id_pengajuan = a.id_pengajuan
                         AND pb.id_reviewer = a.id_reviewer
                         AND pb.tahap_reviewer = 1
                         AND pb.jenis_isi = 'isi_buku'
                         AND pb.status_penilaian IN ('dikirim', 'selesai')
                   )",
                'i',
                [$idPengajuan]
            );
            $cekLengkap = getOne($stmt);
            mysqli_stmt_close($stmt);

            if ((int)($cekLengkap['belum_lengkap'] ?? 0) > 0) {
                throw new Exception('Belum dapat dipublikasikan. Masih ada reviewer yang belum mengirim penilaian Isi Buku.');
            }

            // Jika reviewer merekomendasikan revisi, admin harus mengonfirmasi
            // bahwa hasil dan catatan sudah diperiksa sebelum tetap memublikasikan.
            $stmt = dbPrepare(
                $koneksi,
                "SELECT COUNT(*) AS total_revisi
                 FROM penilaian_buku pb
                 INNER JOIN penugasan_reviewer_buku a
                   ON a.id_pengajuan = pb.id_pengajuan
                  AND a.id_reviewer = pb.id_reviewer
                 WHERE pb.id_pengajuan = ?
                   AND pb.tahap_reviewer = 1
                   AND pb.jenis_isi = 'isi_buku'
                   AND pb.status_penilaian IN ('dikirim', 'selesai')
                   AND pb.keputusan = 'Revisi'
                   AND a.status_penugasan <> 'Dibatalkan'",
                'i',
                [$idPengajuan]
            );
            $cekRevisi = getOne($stmt);
            mysqli_stmt_close($stmt);

            if (
                (int)($cekRevisi['total_revisi'] ?? 0) > 0 &&
                ($_POST['konfirmasi_reviewer'] ?? '') !== '1'
            ) {
                throw new Exception('Ada reviewer yang merekomendasikan Revisi. Periksa catatannya terlebih dahulu. Jika admin tetap menyatakan buku layak dipublikasikan, centang konfirmasi keputusan admin.');
            }

            // Cover tidak wajib. Jika diunggah, bisa berupa gambar atau PDF.
            $pathFile = uploadCoverBuku($_FILES['cover_buku'] ?? [], $idPengajuan);
            $pathDatabase = $pathFile ?? '';

            // Link akses juga opsional. Simpan string kosong jika tidak diisi.
            $linkDatabase = $linkAkses;

            $stmt = dbPrepare(
                $koneksi,
                "INSERT INTO program_isbn
                    (nama_penerima, judul, text, cover_buku, link_akses, tahun)
                 VALUES (?, ?, ?, ?, ?, ?)",
                'sssssi',
                [
                    $pengajuan['nama_pengusul'],
                    $pengajuan['judul_naskah'],
                    $penjelasan,
                    $pathDatabase,
                    $linkDatabase,
                    $tahun
                ]
            );
            mysqli_stmt_close($stmt);

            $stmt = dbPrepare(
                $koneksi,
                "UPDATE pengajuan_buku_isbn
                 SET status_publikasi = 'terpublikasi',
                     tanggal_publikasi = NOW()
                 WHERE id_pengajuan = ?
                   AND status_publikasi = 'belum'",
                'i',
                [$idPengajuan]
            );

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                mysqli_stmt_close($stmt);
                throw new Exception('Status publikasi buku gagal diperbarui.');
            }
            mysqli_stmt_close($stmt);
        }

        /* -------------------------------------------------
           PUBLIKASI VIDEO DIGITAL
        ------------------------------------------------- */
        if ($jenis === 'video') {
            $stmt = dbPrepare(
                $koneksi,
                "SELECT p.id_pengajuan, p.nama_pengusul, p.mata_kuliah
                 FROM pengajuan_video_digital p
                 WHERE p.id_pengajuan = ?
                   AND p.status_publikasi = 'belum'
                   AND (
                       SELECT v.status_verifikasi
                       FROM verifikasi_video_digital v
                       WHERE v.id_pengajuan = p.id_pengajuan
                       ORDER BY v.id_verifikasi DESC
                       LIMIT 1
                   ) = 'diterima'
                 LIMIT 1",
                'i',
                [$idPengajuan]
            );
            $pengajuan = getOne($stmt);
            mysqli_stmt_close($stmt);

            if (!$pengajuan) {
                throw new Exception('Pengajuan video tidak ditemukan, belum diterima admin, atau sudah dipublikasikan.');
            }

            $stmt = dbPrepare(
                $koneksi,
                "SELECT COUNT(*) AS total_layak
                 FROM penilaian_video_digital
                 WHERE id_pengajuan = ?
                   AND status_penilaian = 'Layak'",
                'i',
                [$idPengajuan]
            );
            $penilaianVideo = getOne($stmt);
            mysqli_stmt_close($stmt);

            if ((int)($penilaianVideo['total_layak'] ?? 0) < 1) {
                throw new Exception('Video belum memiliki penilaian Layak.');
            }

            $stmt = dbPrepare(
                $koneksi,
                "INSERT INTO program_video
                    (nama_penerima, mata_kuliah, tahun, text, link_akses)
                 VALUES (?, ?, ?, ?, ?)",
                'ssiss',
                [
                    $pengajuan['nama_pengusul'],
                    $pengajuan['mata_kuliah'],
                    $tahun,
                    $penjelasan,
                    $linkAkses
                ]
            );
            mysqli_stmt_close($stmt);

            $stmt = dbPrepare(
                $koneksi,
                "UPDATE pengajuan_video_digital
                 SET status_publikasi = 'terpublikasi',
                     tanggal_publikasi = NOW()
                 WHERE id_pengajuan = ?
                   AND status_publikasi = 'belum'",
                'i',
                [$idPengajuan]
            );

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                mysqli_stmt_close($stmt);
                throw new Exception('Status publikasi video gagal diperbarui.');
            }
            mysqli_stmt_close($stmt);
        }

        mysqli_commit($koneksi);
        redirectWithMessage('Publikasi berhasil disimpan dan pengajuan telah dipublikasikan.', 'success');

    } catch (Throwable $e) {
        mysqli_rollback($koneksi);

        if ($pathFile && is_file(__DIR__ . '/' . $pathFile)) {
            @unlink(__DIR__ . '/' . $pathFile);
        }

        redirectWithMessage($e->getMessage(), 'danger');
    }
}

/* =========================================================
   AMBIL DATA BUKU
   Satu pengajuan = satu baris.
   Setiap reviewer dihitung satu kali.
========================================================= */
$sqlBuku = "
SELECT
    p.id_pengajuan,
    p.nama_pengusul,
    p.nidn_pengusul,
    p.judul_naskah,
    p.tanggal_pengajuan,
    COUNT(a.id_reviewer) AS total_reviewer,
    SUM(CASE WHEN COALESCE(x.sudah_menilai, 0) = 1 THEN 1 ELSE 0 END) AS reviewer_selesai,
    SUM(CASE WHEN COALESCE(x.sudah_menilai, 0) = 1 AND x.keputusan = 'Layak' THEN 1 ELSE 0 END) AS reviewer_layak,
    SUM(CASE WHEN COALESCE(x.sudah_menilai, 0) = 1 AND x.keputusan = 'Revisi' THEN 1 ELSE 0 END) AS reviewer_revisi,
    SUM(CASE WHEN COALESCE(x.sudah_menilai, 0) = 0 THEN 1 ELSE 0 END) AS reviewer_belum,
    AVG(CASE WHEN COALESCE(x.sudah_menilai, 0) = 1 THEN x.nilai_reviewer ELSE NULL END) AS rata_rata_nilai
FROM pengajuan_buku_isbn p
INNER JOIN penugasan_reviewer_buku a
    ON a.id_pengajuan = p.id_pengajuan
   AND a.status_penugasan <> 'Dibatalkan'
LEFT JOIN (
    SELECT
        id_pengajuan,
        id_reviewer,
        MAX(CASE WHEN status_penilaian IN ('dikirim', 'selesai') THEN 1 ELSE 0 END) AS sudah_menilai,
        MAX(CASE WHEN status_penilaian IN ('dikirim', 'selesai') THEN keputusan ELSE NULL END) AS keputusan,
        MAX(CASE WHEN status_penilaian IN ('dikirim', 'selesai') THEN nilai_reviewer ELSE NULL END) AS nilai_reviewer
    FROM penilaian_buku
    WHERE tahap_reviewer = 1
      AND jenis_isi = 'isi_buku'
    GROUP BY id_pengajuan, id_reviewer
) x
    ON x.id_pengajuan = a.id_pengajuan
   AND x.id_reviewer = a.id_reviewer
WHERE p.status_publikasi = 'belum'
  AND (
      SELECT v.status_verifikasi
      FROM verifikasi_buku_isbn v
      WHERE v.id_pengajuan = p.id_pengajuan
      ORDER BY v.id_verifikasi DESC
      LIMIT 1
  ) = 'diterima'
GROUP BY
    p.id_pengajuan,
    p.nama_pengusul,
    p.nidn_pengusul,
    p.judul_naskah,
    p.tanggal_pengajuan
ORDER BY p.tanggal_pengajuan DESC
";

$queryBuku = mysqli_query($koneksi, $sqlBuku);
if (!$queryBuku) {
    die('Gagal mengambil data buku: ' . e(mysqli_error($koneksi)));
}
$dataBuku = mysqli_fetch_all($queryBuku, MYSQLI_ASSOC);

/* =========================================================
   AMBIL DATA VIDEO
========================================================= */
$sqlVideo = "
SELECT
    p.id_pengajuan,
    p.nama_pengusul,
    p.nidn_pengusul,
    p.mata_kuliah,
    p.tanggal_pengajuan
FROM pengajuan_video_digital p
WHERE p.status_publikasi = 'belum'
  AND (
      SELECT v.status_verifikasi
      FROM verifikasi_video_digital v
      WHERE v.id_pengajuan = p.id_pengajuan
      ORDER BY v.id_verifikasi DESC
      LIMIT 1
  ) = 'diterima'
  AND EXISTS (
      SELECT 1
      FROM penilaian_video_digital pv
      WHERE pv.id_pengajuan = p.id_pengajuan
        AND pv.status_penilaian = 'Layak'
  )
ORDER BY p.tanggal_pengajuan DESC
";

$queryVideo = mysqli_query($koneksi, $sqlVideo);
if (!$queryVideo) {
    die('Gagal mengambil data video: ' . e(mysqli_error($koneksi)));
}
$dataVideo = mysqli_fetch_all($queryVideo, MYSQLI_ASSOC);

/* =========================================================
   HEADER ADMIN
========================================================= */
include __DIR__ . '/header.php';
?>

<style>
.publish-page { padding-bottom: 35px; }
.publish-page .page-heading { margin-bottom: 25px; }
.publish-page .page-heading h2 { font-weight: 700; color: #263238; }
.publish-page .page-heading p { color: #6c757d; }
.publish-page .card { border: 0; border-radius: 10px; overflow: hidden; }
.publish-page .card-header { padding: 15px 20px; }
.publish-page .card-body { padding: 20px; }
.publish-page .table th, .publish-page .table td { vertical-align: middle; }
.publish-page .table th { white-space: nowrap; }
.publish-page .modal-content { border: 0; border-radius: 12px; overflow: hidden; }
.publish-page .modal-header { background: #f8f9fa; }
.publish-page .empty-state { padding: 30px 15px !important; color: #6c757d; }
.publish-page .empty-state i { display: block; font-size: 30px; margin-bottom: 10px; }
.publish-page .reviewer-summary { min-width: 155px; line-height: 2; }
.publish-page .note-cell { min-width: 190px; white-space: normal; }
.publish-page .section-title { font-weight: 700; margin: 20px 0 10px; }
.publish-page .summary-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 9px; padding: 14px; height: 100%; }
.publish-page .summary-box .summary-value { font-size: 1.45rem; font-weight: 700; margin-top: 4px; }
.publish-page .optional-label { color: #6c757d; font-size: .85rem; font-weight: 400; }
</style>

<div class="publish-page">

    <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2>Publikasi Program Fasilitasi</h2>
            <p class="mb-0">Periksa rekap penilaian reviewer, lalu tentukan keputusan akhir publikasi.</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <?php if ($flashMessage): ?>
        <div class="alert alert-<?= e($flashType) ?> alert-dismissible fade show" role="alert">
            <?= e($flashMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- ======================= BUKU ISBN ======================= -->
    <div class="card shadow-sm mb-5">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-book"></i> Pengajuan Buku ISBN Siap Ditinjau</h5>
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
                            <th>Rekap Reviewer</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($dataBuku): ?>
                        <?php foreach ($dataBuku as $i => $buku): ?>
                            <?php
                            $id = (int)$buku['id_pengajuan'];
                            $total = (int)$buku['total_reviewer'];
                            $selesai = (int)$buku['reviewer_selesai'];
                            $layak = (int)$buku['reviewer_layak'];
                            $revisi = (int)$buku['reviewer_revisi'];
                            $belum = (int)$buku['reviewer_belum'];
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($buku['nama_pengusul']) ?></td>
                                <td><?= e($buku['nidn_pengusul']) ?></td>
                                <td><?= e($buku['judul_naskah']) ?></td>
                                <td><?= e($buku['tanggal_pengajuan']) ?></td>
                                <td>
                                    <div class="reviewer-summary">
                                        <span class="badge bg-secondary">Jumlah reviewer: <?= $total ?></span><br>
                                        <span class="badge bg-success"><?= $layak ?> Layak</span>
                                        <span class="badge bg-danger"><?= $revisi ?> Revisi</span>
                                        <span class="badge bg-warning text-dark"><?= $belum ?> Belum lengkap</span>
                                        <div class="small text-muted mt-1">
                                            Selesai menilai: <?= $selesai ?>/<?= $total ?> reviewer
                                            <br>Rata-rata nilai: <?= $buku['rata_rata_nilai'] !== null ? number_format((float)$buku['rata_rata_nilai'], 2) : '-' ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <button type="button"
                                        class="btn btn-info btn-sm text-white"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailBuku<?= $id ?>">
                                        <i class="bi bi-eye"></i> Detail Penilaian
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center empty-state">
                                <i class="bi bi-inbox"></i>
                                Belum ada pengajuan buku yang sudah diterima admin dan menunggu keputusan publikasi.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================== VIDEO DIGITAL ===================== -->
    <div class="card shadow-sm mb-5">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-camera-video"></i> Pengajuan Video Digital Siap Publikasi</h5>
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
                    <?php if ($dataVideo): ?>
                        <?php foreach ($dataVideo as $i => $video): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($video['nama_pengusul']) ?></td>
                                <td><?= e($video['nidn_pengusul']) ?></td>
                                <td><?= e($video['mata_kuliah']) ?></td>
                                <td><?= e($video['tanggal_pengajuan']) ?></td>
                                <td>
                                    <button type="button"
                                        class="btn btn-success btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalVideo<?= (int)$video['id_pengajuan'] ?>">
                                        <i class="bi bi-upload"></i> Publikasikan
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center empty-state">
                                <i class="bi bi-inbox"></i>
                                Belum ada pengajuan video yang memenuhi syarat publikasi.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ================= DETAIL REVIEWER & FORM PUBLIKASI BUKU ================= -->
<?php foreach ($dataBuku as $buku): ?>
    <?php
    $id = (int)$buku['id_pengajuan'];

    // Satu baris untuk setiap reviewer. Hanya ambil penilaian Isi Buku.
    $sqlDetail = "
        SELECT
            r.id_reviewer,
            r.nama,
            r.jurusan,
            pb.nilai_reviewer,
            pb.keputusan,
            pb.catatan_reviewer,
            pb.status_penilaian
        FROM penugasan_reviewer_buku a
        INNER JOIN reviewer r
            ON r.id_reviewer = a.id_reviewer
        LEFT JOIN (
            SELECT pb1.*
            FROM penilaian_buku pb1
            INNER JOIN (
                SELECT id_pengajuan, id_reviewer, MAX(id_penilaian) AS id_terbaru
                FROM penilaian_buku
                WHERE tahap_reviewer = 1
                  AND jenis_isi = 'isi_buku'
                GROUP BY id_pengajuan, id_reviewer
            ) terbaru ON terbaru.id_terbaru = pb1.id_penilaian
        ) pb
            ON pb.id_pengajuan = a.id_pengajuan
           AND pb.id_reviewer = a.id_reviewer
           AND pb.tahap_reviewer = 1
           AND pb.jenis_isi = 'isi_buku'
        WHERE a.id_pengajuan = ?
          AND a.status_penugasan <> 'Dibatalkan'
        ORDER BY r.nama
    ";

    $stmtDetail = dbPrepare($koneksi, $sqlDetail, 'i', [$id]);
    $resultDetail = mysqli_stmt_get_result($stmtDetail);
    $detailReviewer = $resultDetail ? mysqli_fetch_all($resultDetail, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmtDetail);

    $nilaiReviewer = [];
    foreach ($detailReviewer as $rowNilai) {
        if (
            in_array($rowNilai['status_penilaian'], ['dikirim', 'selesai'], true) &&
            $rowNilai['nilai_reviewer'] !== null &&
            $rowNilai['nilai_reviewer'] !== ''
        ) {
            $nilaiReviewer[] = (float)$rowNilai['nilai_reviewer'];
        }
    }

    $rataRataNilai = count($nilaiReviewer) > 0
        ? array_sum($nilaiReviewer) / count($nilaiReviewer)
        : null;

    $totalRevisi = (int)$buku['reviewer_revisi'];
    $totalBelum = (int)$buku['reviewer_belum'];
    ?>
    <div class="modal fade" id="detailBuku<?= $id ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-clipboard-check"></i> Detail Penilaian Buku ISBN</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <h6 class="section-title">Informasi Pengajuan</h6>
                    <table class="table table-sm table-bordered">
                        <tr><th style="width:180px">Nama Pengusul</th><td><?= e($buku['nama_pengusul']) ?></td></tr>
                        <tr><th>NIDN</th><td><?= e($buku['nidn_pengusul']) ?></td></tr>
                        <tr><th>Judul Naskah</th><td><?= e($buku['judul_naskah']) ?></td></tr>
                    </table>

                    <h6 class="section-title">Rincian Penilaian Reviewer</h6>
                    <div class="alert alert-info py-2">
                        Setiap reviewer hanya memiliki satu tugas penilaian, yaitu menilai Isi Buku.
                        Nilai rata-rata dihitung dari reviewer yang sudah mengirimkan penilaian.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover detail-table">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Reviewer</th>
                                    <th>Jurusan</th>
                                    <th>Nilai</th>
                                    <th>Keputusan</th>
                                    <th>Catatan Reviewer</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($detailReviewer): ?>
                                <?php foreach ($detailReviewer as $index => $detail): ?>
                                    <?php $statusTerkirim = in_array($detail['status_penilaian'], ['dikirim', 'selesai'], true); ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= e($detail['nama']) ?></td>
                                        <td><?= e($detail['jurusan']) ?></td>
                                        <td><?= $statusTerkirim && $detail['nilai_reviewer'] !== null ? number_format((float)$detail['nilai_reviewer'], 2) : '-' ?></td>
                                        <td>
                                            <?php if (!$statusTerkirim): ?>
                                                <span class="badge bg-warning text-dark">Belum dinilai</span>
                                            <?php elseif ($detail['keputusan'] === 'Layak'): ?>
                                                <span class="badge bg-success">Layak</span>
                                            <?php elseif ($detail['keputusan'] === 'Revisi'): ?>
                                                <span class="badge bg-danger">Revisi</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Belum ada keputusan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="note-cell"><?= $statusTerkirim ? nl2br(e($detail['catatan_reviewer'])) : '-' ?></td>
                                        <td>
                                            <?php if ($statusTerkirim): ?>
                                                <span class="badge bg-success">Terkirim</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Belum dinilai</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center">Belum ada reviewer yang ditugaskan.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="summary-box">
                                <div class="text-muted small">Reviewer yang sudah menilai</div>
                                <div class="summary-value"><?= count($nilaiReviewer) ?> / <?= (int)$buku['total_reviewer'] ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="summary-box">
                                <div class="text-muted small">Rata-rata nilai reviewer</div>
                                <div class="summary-value text-primary"><?= $rataRataNilai !== null ? number_format($rataRataNilai, 2) : '-' ?></div>
                                <small class="text-muted">Dari <?= count($nilaiReviewer) ?> reviewer yang sudah mengirim nilai</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="summary-box">
                                <div class="text-muted small">Rekap keputusan</div>
                                <div class="summary-value">
                                    <span class="text-success"><?= (int)$buku['reviewer_layak'] ?> Layak</span>
                                    <span class="text-danger"><?= (int)$buku['reviewer_revisi'] ?> Revisi</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-secondary">
                        <strong>Keputusan akhir:</strong> hasil reviewer merupakan bahan pertimbangan.
                        Admin P4M memeriksa nilai dan catatan reviewer, kemudian menentukan apakah pengajuan
                        sudah dapat dipublikasikan.
                    </div>

                    <?php if ($totalBelum > 0): ?>
                        <div class="alert alert-warning">
                            <strong>Penilaian belum lengkap.</strong>
                            Masih ada <?= $totalBelum ?> dari <?= (int)$buku['total_reviewer'] ?>
                            reviewer yang belum mengirim penilaian Isi Buku. Form publikasi tersedia
                            setelah semua reviewer mengirimkan penilaian.
                        </div>
                    <?php else: ?>
                        <?php if ($totalRevisi > 0): ?>
                            <div class="alert alert-warning">
                                <strong>Perlu pemeriksaan admin.</strong>
                                Ada <?= $totalRevisi ?> reviewer yang memberikan rekomendasi Revisi.
                                Periksa catatan mereka. Jika setelah pemeriksaan admin buku sudah layak,
                                admin dapat melanjutkan publikasi dengan konfirmasi.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                Seluruh reviewer telah menyelesaikan penilaian. Silakan periksa hasilnya
                                sebelum menentukan keputusan akhir.
                            </div>
                        <?php endif; ?>

                        <hr>
                        <h6 class="section-title">Keputusan Akhir Admin: Setujui Publikasi</h6>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="jenis" value="buku">
                            <input type="hidden" name="id_pengajuan" value="<?= $id ?>">

                            <?php if ($totalRevisi > 0): ?>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox"
                                        name="konfirmasi_reviewer" value="1"
                                        id="konfirmasi<?= $id ?>" required>
                                    <label class="form-check-label" for="konfirmasi<?= $id ?>">
                                        Saya telah memeriksa seluruh hasil dan catatan reviewer.
                                        Saya menyatakan bahwa pengajuan ini sudah layak dipublikasikan
                                        meskipun terdapat rekomendasi Revisi.
                                    </label>
                                </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label class="form-label">Nama Penerima</label>
                                <input type="text" class="form-control" value="<?= e($buku['nama_pengusul']) ?>" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Judul Buku</label>
                                <input type="text" class="form-control" value="<?= e($buku['judul_naskah']) ?>" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tahun Program</label>
                                <input type="number" name="tahun" class="form-control"
                                    value="<?= date('Y') ?>" min="2000" max="2100" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Penjelasan Buku</label>
                                <textarea name="text" class="form-control" rows="4"
                                    placeholder="Masukkan penjelasan buku yang akan ditampilkan pada halaman publik."
                                    required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    File Cover / Dokumen Buku
                                    <span class="optional-label">(Opsional)</span>
                                </label>
                                <input type="file" name="cover_buku" class="form-control"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf,application/pdf,image/jpeg,image/png,image/webp">
                                <small class="text-muted">
                                    Format JPG, JPEG, PNG, WEBP, atau PDF. Maksimal 10 MB.
                                    PDF dapat berisi lebih dari satu halaman.
                                </small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Link Akses Buku
                                    <span class="optional-label">(Opsional)</span>
                                </label>
                                <input type="url" name="link_akses" class="form-control"
                                    placeholder="https://... (boleh dikosongkan)">
                                <small class="text-muted">
                                    Isi jika buku memiliki tautan akses online. Jika tidak ada, bagian ini boleh dikosongkan.
                                </small>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                <button type="submit" name="publikasikan" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Setujui dan Publikasikan
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- =========================== MODAL VIDEO =========================== -->
<?php foreach ($dataVideo as $video): ?>
    <div class="modal fade" id="modalVideo<?= (int)$video['id_pengajuan'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-camera-video"></i> Publikasikan Video Digital</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="jenis" value="video">
                        <input type="hidden" name="id_pengajuan" value="<?= (int)$video['id_pengajuan'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Nama Penerima</label>
                            <input type="text" class="form-control" value="<?= e($video['nama_pengusul']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mata Kuliah</label>
                            <input type="text" class="form-control" value="<?= e($video['mata_kuliah']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tahun Program</label>
                            <input type="number" name="tahun" class="form-control"
                                value="<?= date('Y') ?>" min="2000" max="2100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Penjelasan Video</label>
                            <textarea name="text" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Link Akses Video</label>
                            <input type="url" name="link_akses" class="form-control"
                                placeholder="https://...">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="publikasikan" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Publikasikan Video
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include __DIR__ . '/footer.php'; ?>
