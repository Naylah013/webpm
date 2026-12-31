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
 * Menentukan tampilan keputusan reviewer.
 * Keputusan tetap berasal dari reviewer, bukan admin.
 */
function getDecisionStyle(?string $decision): array
{
    $decision = trim((string)$decision);

    switch ($decision) {
        case 'Direkomendasikan':
            return [
                'class' => 'recommended',
                'badge' => 'success',
                'label' => 'Direkomendasikan'
            ];

        case 'Direkomendasikan dengan Revisi':
            return [
                'class' => 'revision',
                'badge' => 'warning',
                'label' => 'Direkomendasikan dengan Revisi'
            ];

        case 'Tidak Direkomendasikan':
            return [
                'class' => 'not-recommended',
                'badge' => 'danger',
                'label' => 'Tidak Direkomendasikan'
            ];

        default:
            return [
                'class' => 'pending',
                'badge' => 'secondary',
                'label' => $decision !== '' ? $decision : 'Belum ada keputusan'
            ];
    }
}

/* =========================================================
   EXPORT EXCEL BUKU ISBN
   - Diterima: status verifikasi terakhir = 'diterima'
   - Ditolak : status verifikasi terakhir != 'diterima' (mis. 'ditolak')
========================================================= */
if (isset($_GET['export']) && $_GET['export'] === 'excel_buku') {

    $sqlExport = "
        SELECT
            p.id_pengajuan,
            p.nama_pengusul,
            p.nidn_pengusul,
            p.judul_naskah,
            p.tanggal_pengajuan,
            v.status_verifikasi,
            v.catatan_admin,
            v.tanggal_verifikasi,
            ka.catatan_admin AS catatan_admin_akhir
        FROM pengajuan_buku_isbn p
        LEFT JOIN (
            SELECT v1.*
            FROM verifikasi_buku_isbn v1
            INNER JOIN (
                SELECT id_pengajuan, MAX(id_verifikasi) AS id_terbaru
                FROM verifikasi_buku_isbn
                GROUP BY id_pengajuan
            ) vt ON vt.id_terbaru = v1.id_verifikasi
        ) v ON v.id_pengajuan = p.id_pengajuan
        LEFT JOIN (
            SELECT k1.*
            FROM keputusan_admin_buku k1
            INNER JOIN (
                SELECT id_pengajuan, MAX(tanggal_keputusan) AS tgl_terbaru
                FROM keputusan_admin_buku
                GROUP BY id_pengajuan
            ) kt ON kt.id_pengajuan = k1.id_pengajuan
                 AND kt.tgl_terbaru = k1.tanggal_keputusan
        ) ka ON ka.id_pengajuan = p.id_pengajuan
        ORDER BY p.tanggal_pengajuan DESC, p.id_pengajuan DESC
    ";

    $queryExport = mysqli_query($koneksi, $sqlExport);

    if (!$queryExport) {
        die('Gagal mengambil data export: ' . e(mysqli_error($koneksi)));
    }

    $dataExport = mysqli_fetch_all($queryExport, MYSQLI_ASSOC);

    $diterima = [];
    $ditolak = [];

    foreach ($dataExport as $row) {
        $status = strtolower(trim((string)($row['status_verifikasi'] ?? '')));

        if ($status === 'diterima') {
            $diterima[] = $row;
        } else {
            $ditolak[] = $row;
        }
    }

    $filename = 'rekap_buku_isbn_' . date('Ymd_His') . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF"; // BOM UTF-8 agar Excel membaca karakter dengan benar.

    echo '<html><head><meta charset="utf-8"></head><body>';

    echo '<h2>Rekap Pengajuan Buku ISBN</h2>';
    echo '<p>Dicetak: ' . date('d-m-Y H:i:s') . '</p>';

    echo '<h3>DITERIMA (' . count($diterima) . ')</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<thead><tr>';
    echo '<th>No</th>';
    echo '<th>Nama Pengusul</th>';
    echo '<th>NIDN</th>';
    echo '<th>Judul Naskah</th>';
    echo '<th>Tanggal Pengajuan</th>';
    echo '<th>Status Verifikasi</th>';
    echo '<th>Catatan Admin</th>';
    echo '<th>Tanggal Verifikasi</th>';
    echo '</tr></thead><tbody>';

    if ($diterima) {
        foreach ($diterima as $i => $r) {
            echo '<tr>';
            echo '<td>' . ($i + 1) . '</td>';
            echo '<td>' . e($r['nama_pengusul']) . '</td>';
            echo '<td>' . e($r['nidn_pengusul']) . '</td>';
            echo '<td>' . e($r['judul_naskah']) . '</td>';
            echo '<td>' . e($r['tanggal_pengajuan']) . '</td>';
            echo '<td>' . e($r['status_verifikasi']) . '</td>';
            echo '<td>' . e($r['catatan_admin_akhir'] ?? $r['catatan_admin']) . '</td>';
            echo '<td>' . e($r['tanggal_verifikasi']) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="8">Tidak ada data diterima.</td></tr>';
    }

    echo '</tbody></table>';

    echo '<br><br>';

    echo '<h3>DITOLAK (' . count($ditolak) . ')</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<thead><tr>';
    echo '<th>No</th>';
    echo '<th>Nama Pengusul</th>';
    echo '<th>NIDN</th>';
    echo '<th>Judul Naskah</th>';
    echo '<th>Tanggal Pengajuan</th>';
    echo '<th>Status Verifikasi</th>';
    echo '<th>Catatan Admin</th>';
    echo '<th>Tanggal Verifikasi</th>';
    echo '</tr></thead><tbody>';

    if ($ditolak) {
        foreach ($ditolak as $i => $r) {
            echo '<tr>';
            echo '<td>' . ($i + 1) . '</td>';
            echo '<td>' . e($r['nama_pengusul']) . '</td>';
            echo '<td>' . e($r['nidn_pengusul']) . '</td>';
            echo '<td>' . e($r['judul_naskah']) . '</td>';
            echo '<td>' . e($r['tanggal_pengajuan']) . '</td>';
            echo '<td>' . e($r['status_verifikasi']) . '</td>';
            echo '<td>' . e($r['catatan_admin_akhir'] ?? $r['catatan_admin']) . '</td>';
            echo '<td>' . e($r['tanggal_verifikasi']) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="8">Tidak ada data ditolak.</td></tr>';
    }

    echo '</tbody></table>';

    echo '</body></html>';
    exit;
}

/* =========================================================
   FLASH MESSAGE
========================================================= */
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';

unset($_SESSION['flash_message'], $_SESSION['flash_type']);

/* =========================================================
   SIMPAN CATATAN ADMIN - BUKU ISBN

   Admin:
   - Tidak menentukan keputusan reviewer.
   - Tidak mengubah keputusan reviewer.
   - Wajib mengisi catatan.
   - Catatan disimpan berdasarkan id_pengajuan.
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_catatan_admin'])) {

    $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
    $catatan = trim($_POST['catatan_admin'] ?? '');

    if ($idPengajuan <= 0) {
        redirectWithMessage('Data pengajuan tidak valid.', 'danger');
    }

    if ($catatan === '') {
        redirectWithMessage('Catatan Admin wajib diisi.', 'danger');
    }

    mysqli_begin_transaction($koneksi);

    try {
        // Pastikan pengajuan diterima dan belum dipublikasikan.
        $stmt = dbPrepare(
            $koneksi,
            "SELECT
                p.id_pengajuan,
                p.nama_pengusul,
                p.nidn_pengusul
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
             LIMIT 1
             FOR UPDATE",
            'i',
            [$idPengajuan]
        );

        $pengajuan = getOne($stmt);
        mysqli_stmt_close($stmt);

        if (!$pengajuan) {
            throw new Exception(
                'Pengajuan tidak ditemukan, belum diterima, atau sudah dipublikasikan.'
            );
        }

        // Pastikan pengajuan memiliki reviewer yang ditugaskan.
        $stmt = dbPrepare(
            $koneksi,
            "SELECT COUNT(*) AS total
             FROM penugasan_reviewer_buku
             WHERE id_pengajuan = ?
               AND status_penugasan <> 'Dibatalkan'",
            'i',
            [$idPengajuan]
        );

        $assignment = getOne($stmt);
        mysqli_stmt_close($stmt);

        if ((int)($assignment['total'] ?? 0) < 1) {
            throw new Exception(
                'Pengajuan ini belum memiliki reviewer yang ditugaskan.'
            );
        }

        // Pastikan seluruh reviewer sudah mengirim penilaian Isi Buku.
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
            throw new Exception(
                'Catatan Admin belum dapat disimpan karena masih ada reviewer yang belum menyelesaikan penilaian Isi Buku.'
            );
        }

        // Simpan atau perbarui catatan admin.
        $stmt = dbPrepare(
            $koneksi,
            "SELECT COUNT(*) AS total
             FROM keputusan_admin_buku
             WHERE id_pengajuan = ?
             FOR UPDATE",
            'i',
            [$idPengajuan]
        );

        $dataKeputusan = getOne($stmt);
        mysqli_stmt_close($stmt);

        $usernameAdmin = (string)$_SESSION['username'];

        if ((int)($dataKeputusan['total'] ?? 0) > 0) {

            $stmt = dbPrepare(
                $koneksi,
                "UPDATE keputusan_admin_buku
                 SET keputusan_admin = NULL,
                     catatan_admin = ?,
                     tenggat_revisi = NULL,
                     admin_username = ?,
                     tanggal_keputusan = CURRENT_TIMESTAMP
                 WHERE id_pengajuan = ?",
                'ssi',
                [
                    $catatan,
                    $usernameAdmin,
                    $idPengajuan
                ]
            );

            mysqli_stmt_close($stmt);

        } else {

            $stmt = dbPrepare(
                $koneksi,
                "INSERT INTO keputusan_admin_buku
                    (
                        id_pengajuan,
                        keputusan_admin,
                        catatan_admin,
                        tenggat_revisi,
                        admin_username
                    )
                 VALUES (?, NULL, ?, NULL, ?)",
                'iss',
                [
                    $idPengajuan,
                    $catatan,
                    $usernameAdmin
                ]
            );

            mysqli_stmt_close($stmt);
        }

        mysqli_commit($koneksi);

        redirectWithMessage(
            'Catatan Admin berhasil disimpan untuk pengusul ' .
            $pengajuan['nama_pengusul'] .
            ' (NIDN: ' . $pengajuan['nidn_pengusul'] . ').',
            'success'
        );

    } catch (Throwable $error) {
        mysqli_rollback($koneksi);
        redirectWithMessage($error->getMessage(), 'danger');
    }
}

/* =========================================================
   PROSES PUBLIKASI VIDEO DIGITAL
   Alur Video Digital tetap dipertahankan.
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publikasikan'])) {

    $jenis = $_POST['jenis'] ?? '';
    $idPengajuan = (int)($_POST['id_pengajuan'] ?? 0);
    $tahun = (int)($_POST['tahun'] ?? date('Y'));
    $penjelasan = trim($_POST['text'] ?? '');
    $linkAkses = trim($_POST['link_akses'] ?? '');

    if ($jenis === 'buku') {
        redirectWithMessage(
            'Persetujuan Buku ISBN dilakukan melalui pemeriksaan hasil reviewer dan catatan Admin.',
            'warning'
        );
    }

    if ($idPengajuan <= 0 || $jenis !== 'video') {
        redirectWithMessage('Data pengajuan tidak valid.', 'danger');
    }

    if ($tahun < 2000 || $tahun > 2100) {
        redirectWithMessage('Tahun publikasi tidak valid.', 'danger');
    }

    if ($penjelasan === '') {
        redirectWithMessage('Penjelasan wajib diisi.', 'danger');
    }

    if ($linkAkses === '') {
        redirectWithMessage('Link akses video wajib diisi.', 'danger');
    }

    if (!filter_var($linkAkses, FILTER_VALIDATE_URL)) {
        redirectWithMessage('Link akses harus berupa URL yang valid.', 'danger');
    }

    mysqli_begin_transaction($koneksi);

    try {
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
            throw new Exception(
                'Pengajuan video tidak ditemukan, belum diterima admin, atau sudah dipublikasikan.'
            );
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
            throw new Exception('Video belum memiliki penilaian yang memenuhi syarat publikasi.');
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

        mysqli_commit($koneksi);

        redirectWithMessage('Video Digital berhasil dipublikasikan.', 'success');

    } catch (Throwable $error) {
        mysqli_rollback($koneksi);
        redirectWithMessage($error->getMessage(), 'danger');
    }
}

/* =========================================================
   AMBIL DATA BUKU ISBN

   Tidak ada lagi perhitungan Layak/Revisi.
   Keputusan reviewer ditampilkan sesuai nilai kolom keputusan.
========================================================= */
$sqlBuku = "
SELECT
    p.id_pengajuan,
    p.nama_pengusul,
    p.nidn_pengusul,
    p.judul_naskah,
    p.tanggal_pengajuan,

    COUNT(a.id_reviewer) AS total_reviewer,

    SUM(
        CASE
            WHEN COALESCE(x.sudah_menilai, 0) = 1 THEN 1
            ELSE 0
        END
    ) AS reviewer_selesai,

    SUM(
        CASE
            WHEN COALESCE(x.sudah_menilai, 0) = 0 THEN 1
            ELSE 0
        END
    ) AS reviewer_belum,

    AVG(
        CASE
            WHEN COALESCE(x.sudah_menilai, 0) = 1
            THEN x.nilai_reviewer
            ELSE NULL
        END
    ) AS rata_rata_nilai

FROM pengajuan_buku_isbn p

INNER JOIN penugasan_reviewer_buku a
    ON a.id_pengajuan = p.id_pengajuan
   AND a.status_penugasan <> 'Dibatalkan'

LEFT JOIN (
    SELECT
        id_pengajuan,
        id_reviewer,

        MAX(
            CASE
                WHEN status_penilaian IN ('dikirim', 'selesai')
                THEN 1
                ELSE 0
            END
        ) AS sudah_menilai,

        MAX(
            CASE
                WHEN status_penilaian IN ('dikirim', 'selesai')
                THEN nilai_reviewer
                ELSE NULL
            END
        ) AS nilai_reviewer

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
   AMBIL DATA VIDEO DIGITAL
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
    border: 0;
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
    border: 0;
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
    display: block;
    font-size: 30px;
    margin-bottom: 10px;
}

.publish-page .reviewer-summary {
    min-width: 155px;
    line-height: 1.8;
}

.publish-page .note-cell {
    min-width: 190px;
    white-space: normal;
}

.publish-page .section-title {
    font-weight: 700;
    margin: 20px 0 10px;
}

.publish-page .summary-box {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 9px;
    padding: 14px;
    height: 100%;
}

.publish-page .summary-box .summary-value {
    font-size: 1.45rem;
    font-weight: 700;
    margin-top: 4px;
}

.publish-page .reviewer-decision-box {
    height: 100%;
    padding: 15px;
    border: 1px solid #dee2e6;
    border-radius: 9px;
    background: #fff;
}

.publish-page .reviewer-decision-box.recommended {
    border-left: 4px solid #198754;
}

.publish-page .reviewer-decision-box.revision {
    border-left: 4px solid #ffc107;
}

.publish-page .reviewer-decision-box.not-recommended {
    border-left: 4px solid #dc3545;
}

.publish-page .reviewer-decision-box.pending {
    border-left: 4px solid #6c757d;
}

.publish-page .reviewer-decision-box strong {
    display: block;
    margin-bottom: 6px;
}

.publish-page .reviewer-decision-box p {
    margin-bottom: 0;
    color: #6c757d;
    font-size: .9rem;
}

.publish-page .admin-note-box {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 9px;
    padding: 15px;
}

.publish-page .recipient-box {
    background: #eef6ff;
    border: 1px solid #cfe2ff;
    border-radius: 9px;
    padding: 15px;
}

.publish-page .recipient-box .recipient-name {
    font-weight: 700;
    color: #084298;
    font-size: 1.05rem;
}

.publish-page .recipient-box .recipient-detail {
    color: #495057;
    font-size: .9rem;
}

.publish-page .decision-label {
    display: inline-block;
    white-space: normal;
    text-align: left;
    line-height: 1.5;
}

.publish-page textarea {
    resize: vertical;
}
</style>

<div class="publish-page">

    <!-- HEADER HALAMAN -->
    <div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2>Persetujuan Akhir Penerima Program Fasilitasi</h2>
            <p class="mb-0">
                Periksa hasil penilaian reviewer dan berikan catatan kepada pengusul sebelum proses selanjutnya.
            </p>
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

    <!-- =====================================================
         BUKU ISBN
    ====================================================== -->
    <div class="card shadow-sm mb-5">

        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">
                <i class="bi bi-book"></i>
                Persetujuan Akhir Buku ISBN
            </h5>

            <a
                href="publish_fasilitasi.php?export=excel_buku"
                class="btn btn-light btn-sm"
                title="Export daftar pengajuan Buku ISBN yang diterima dan ditolak ke Excel">
                <i class="bi bi-file-earmark-excel"></i>
                Export Excel
            </a>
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
                            ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td><?= e($buku['nama_pengusul']) ?></td>

                                <td><?= e($buku['nidn_pengusul']) ?></td>

                                <td><?= e($buku['judul_naskah']) ?></td>

                                <td><?= e($buku['tanggal_pengajuan']) ?></td>

                                <td>
                                    <div class="reviewer-summary">
                                        <div class="small text-muted">
                                            Selesai menilai:
                                            <strong>
                                                <?= $selesai ?>/<?= $total ?> reviewer
                                            </strong>

                                            <br>

                                            Rata-rata nilai:
                                            <strong>
                                                <?= $buku['rata_rata_nilai'] !== null
                                                    ? number_format((float)$buku['rata_rata_nilai'], 2)
                                                    : '-' ?>
                                            </strong>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="btn btn-info btn-sm text-white"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailBuku<?= $id ?>">

                                        <i class="bi bi-eye"></i>
                                        Detail Penilaian

                                    </button>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center empty-state">
                                <i class="bi bi-inbox"></i>
                                Belum ada pengajuan Buku ISBN yang perlu diperiksa.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <!-- =====================================================
         VIDEO DIGITAL
    ====================================================== -->
    <div class="card shadow-sm mb-5">

        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="bi bi-camera-video"></i>
                Persetujuan Akhir Konten Digital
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

                    <?php if ($dataVideo): ?>

                        <?php foreach ($dataVideo as $i => $video): ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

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

<!-- =========================================================
     MODAL DETAIL REVIEWER DAN CATATAN ADMIN BUKU ISBN
========================================================= -->
<?php foreach ($dataBuku as $buku): ?>

    <?php
    $id = (int)$buku['id_pengajuan'];

    // Ambil penilaian terbaru setiap reviewer.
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
                SELECT
                    id_pengajuan,
                    id_reviewer,
                    MAX(id_penilaian) AS id_terbaru

                FROM penilaian_buku

                WHERE tahap_reviewer = 1
                  AND jenis_isi = 'isi_buku'

                GROUP BY id_pengajuan, id_reviewer
            ) terbaru
                ON terbaru.id_terbaru = pb1.id_penilaian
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

    $detailReviewer = $resultDetail
        ? mysqli_fetch_all($resultDetail, MYSQLI_ASSOC)
        : [];

    mysqli_stmt_close($stmtDetail);

    // Hitung rata-rata nilai reviewer.
    $nilaiReviewer = [];

    foreach ($detailReviewer as $rowNilai) {
        if (
            in_array(
                $rowNilai['status_penilaian'],
                ['dikirim', 'selesai'],
                true
            ) &&
            $rowNilai['nilai_reviewer'] !== null &&
            $rowNilai['nilai_reviewer'] !== ''
        ) {
            $nilaiReviewer[] = (float)$rowNilai['nilai_reviewer'];
        }
    }

    $rataRataNilai = count($nilaiReviewer) > 0
        ? array_sum($nilaiReviewer) / count($nilaiReviewer)
        : null;

    $totalBelum = (int)$buku['reviewer_belum'];

    // Ambil catatan Admin.
    $stmtCatatan = dbPrepare(
        $koneksi,
        "SELECT
            catatan_admin,
            admin_username,
            tanggal_keputusan
         FROM keputusan_admin_buku
         WHERE id_pengajuan = ?
         ORDER BY tanggal_keputusan DESC
         LIMIT 1",
        'i',
        [$id]
    );

    $catatanAdminData = getOne($stmtCatatan);
    mysqli_stmt_close($stmtCatatan);

    $catatanAdmin = $catatanAdminData['catatan_admin'] ?? '';
    ?>

    <div
        class="modal fade"
        id="detailBuku<?= $id ?>"
        tabindex="-1"
        aria-hidden="true">

        <div class="modal-dialog modal-xl modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        <i class="bi bi-clipboard-check"></i>
                        Detail Persetujuan Buku ISBN
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <!-- INFORMASI PENGAJUAN -->
                    <h6 class="section-title">
                        Informasi Pengajuan
                    </h6>

                    <table class="table table-sm table-bordered">

                        <tr>
                            <th style="width:180px">Nama Pengusul</th>
                            <td><?= e($buku['nama_pengusul']) ?></td>
                        </tr>

                        <tr>
                            <th>NIDN</th>
                            <td><?= e($buku['nidn_pengusul']) ?></td>
                        </tr>

                        <tr>
                            <th>Judul Naskah</th>
                            <td><?= e($buku['judul_naskah']) ?></td>
                        </tr>

                    </table>

                    <!-- PENERIMA CATATAN -->
                    <div class="recipient-box mb-3">

                        <div class="small text-muted mb-1">
                            <i class="bi bi-person-check"></i>
                            Catatan Admin ditujukan kepada
                        </div>

                        <div class="recipient-name">
                            <?= e($buku['nama_pengusul']) ?>
                        </div>

                        <div class="recipient-detail">
                            NIDN: <?= e($buku['nidn_pengusul']) ?>
                        </div>

                        <div class="recipient-detail mt-1">
                            Catatan akan dikaitkan dengan pengajuan Buku ISBN ini.
                        </div>

                    </div>

                    <!-- RINCIAN REVIEWER -->
                    <h6 class="section-title">
                        Rincian Penilaian Reviewer
                    </h6>

                    <div class="alert alert-info py-2">
                        Hasil penilaian berikut merupakan hasil yang dikirimkan
                        langsung oleh reviewer. Admin dapat memeriksa nilai,
                        keputusan, dan catatan reviewer tanpa mengubah hasilnya.
                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover detail-table">

                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Reviewer</th>
                                    <th>Jurusan</th>
                                    <th>Nilai</th>
                                    <th>Keputusan Reviewer</th>
                                    <th>Catatan Reviewer</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($detailReviewer): ?>

                                <?php foreach ($detailReviewer as $index => $detail): ?>

                                    <?php
                                    $statusTerkirim = in_array(
                                        $detail['status_penilaian'],
                                        ['dikirim', 'selesai'],
                                        true
                                    );

                                    $decisionStyle = getDecisionStyle(
                                        $statusTerkirim
                                            ? $detail['keputusan']
                                            : ''
                                    );
                                    ?>

                                    <tr>

                                        <td><?= $index + 1 ?></td>

                                        <td><?= e($detail['nama']) ?></td>

                                        <td><?= e($detail['jurusan']) ?></td>

                                        <td>
                                            <?= $statusTerkirim && $detail['nilai_reviewer'] !== null
                                                ? number_format((float)$detail['nilai_reviewer'], 2)
                                                : '-' ?>
                                        </td>

                                        <td>
                                            <?php if (!$statusTerkirim): ?>

                                                <span class="badge bg-warning text-dark">
                                                    Belum dinilai
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-<?= e($decisionStyle['badge']) ?> decision-label">
                                                    <?= e($decisionStyle['label']) ?>
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                        <td class="note-cell">
                                            <?= $statusTerkirim && trim((string)$detail['catatan_reviewer']) !== ''
                                                ? nl2br(e($detail['catatan_reviewer']))
                                                : '-' ?>
                                        </td>

                                        <td>
                                            <?php if ($statusTerkirim): ?>

                                                <span class="badge bg-success">
                                                    Terkirim
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-warning text-dark">
                                                    Belum dinilai
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="text-center">
                                        Belum ada reviewer yang ditugaskan.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>
                        </table>

                    </div>

                    <!-- KEPUTUSAN REVIEWER -->
                    <h6 class="section-title">
                        Hasil Keputusan Reviewer
                    </h6>

                    <div class="row g-3 mb-3">

                        <?php if ($detailReviewer): ?>

                            <?php foreach ($detailReviewer as $detail): ?>

                                <?php
                                $statusTerkirim = in_array(
                                    $detail['status_penilaian'],
                                    ['dikirim', 'selesai'],
                                    true
                                );

                                $keputusanReviewer = $statusTerkirim
                                    ? trim((string)$detail['keputusan'])
                                    : '';

                                $decisionStyle = getDecisionStyle(
                                    $keputusanReviewer
                                );

                                if (!$statusTerkirim) {
                                    $keteranganKeputusan =
                                        'Reviewer belum mengirimkan hasil penilaian.';
                                } elseif ($keputusanReviewer === 'Direkomendasikan') {
                                    $keteranganKeputusan =
                                        'Reviewer merekomendasikan pengajuan Buku ISBN.';
                                } elseif ($keputusanReviewer === 'Direkomendasikan dengan Revisi') {
                                    $keteranganKeputusan =
                                        'Reviewer merekomendasikan pengajuan dengan perbaikan sesuai catatan penilaian.';
                                } elseif ($keputusanReviewer === 'Tidak Direkomendasikan') {
                                    $keteranganKeputusan =
                                        'Reviewer menyatakan pengajuan tidak direkomendasikan berdasarkan hasil penilaian.';
                                } else {
                                    $keteranganKeputusan =
                                        'Keputusan ditampilkan sesuai hasil yang dikirimkan reviewer.';
                                }
                                ?>

                                <div class="col-md-6">

                                    <div class="reviewer-decision-box <?= e($decisionStyle['class']) ?>">

                                        <div class="small text-muted mb-2">
                                            <?= e($detail['nama']) ?>
                                        </div>

                                        <strong>
                                            <?= e(
                                                $statusTerkirim
                                                    ? $decisionStyle['label']
                                                    : 'Belum dinilai'
                                            ) ?>
                                        </strong>

                                        <p>
                                            <?= e($keteranganKeputusan) ?>
                                        </p>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="col-12">
                                <div class="alert alert-secondary mb-0">
                                    Belum ada hasil keputusan reviewer.
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- RINGKASAN PENILAIAN -->
                    <div class="row g-3 mb-3">

                        <div class="col-md-6">

                            <div class="summary-box">

                                <div class="text-muted small">
                                    Reviewer yang sudah mengirim penilaian
                                </div>

                                <div class="summary-value">
                                    <?= count($nilaiReviewer) ?>
                                    /
                                    <?= (int)$buku['total_reviewer'] ?>
                                </div>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="summary-box">

                                <div class="text-muted small">
                                    Rata-rata nilai reviewer
                                </div>

                                <div class="summary-value text-primary">
                                    <?= $rataRataNilai !== null
                                        ? number_format($rataRataNilai, 2)
                                        : '-' ?>
                                </div>

                                <small class="text-muted">
                                    Dari <?= count($nilaiReviewer) ?>
                                    reviewer yang sudah mengirim nilai.
                                </small>

                            </div>

                        </div>

                    </div>

                    <!-- STATUS PENILAIAN -->
                    <?php if ($totalBelum > 0): ?>

                        <div class="alert alert-warning">

                            <strong>Penilaian belum lengkap.</strong>

                            Masih ada <?= $totalBelum ?> dari
                            <?= (int)$buku['total_reviewer'] ?>
                            reviewer yang belum mengirim penilaian Isi Buku.

                            Catatan Admin dapat diberikan setelah seluruh
                            reviewer menyelesaikan penilaian.

                        </div>

                    <?php else: ?>

                        <div class="alert alert-success">

                            <strong>Seluruh reviewer telah mengirimkan penilaian.</strong>

                            Admin dapat memeriksa hasil keputusan reviewer
                            dan memberikan catatan kepada pengusul.

                        </div>

                        <hr>

                        <!-- FORM CATATAN ADMIN -->
                        <h6 class="section-title">
                            Catatan Admin untuk Pengusul
                        </h6>

                        <?php if ($catatanAdminData): ?>

                            <div class="alert alert-info">

                                <strong>Catatan Admin sebelumnya telah disimpan.</strong>

                                <br>

                                <small>

                                    Ditujukan kepada
                                    <strong>
                                        <?= e($buku['nama_pengusul']) ?>
                                    </strong>
                                    (NIDN: <?= e($buku['nidn_pengusul']) ?>).

                                    <br>

                                    Disimpan oleh
                                    <?= e($catatanAdminData['admin_username']) ?>
                                    pada
                                    <?= e($catatanAdminData['tanggal_keputusan']) ?>.

                                    Catatan dapat diperbarui melalui formulir berikut.

                                </small>

                            </div>

                        <?php endif; ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="id_pengajuan"
                                value="<?= $id ?>">

                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Penerima Catatan
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?= e($buku['nama_pengusul']) ?> (NIDN: <?= e($buku['nidn_pengusul']) ?>)"
                                    readonly>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Judul Buku
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?= e($buku['judul_naskah']) ?>"
                                    readonly>

                            </div>

                            <div class="mb-4">

                                <label class="form-label fw-semibold">
                                    Catatan Admin
                                    <span class="text-danger">*</span>
                                </label>

                                <textarea
                                    name="catatan_admin"
                                    class="form-control"
                                    rows="4"
                                    placeholder="Tuliskan catatan atau informasi kepada pengusul berdasarkan hasil penilaian reviewer..."
                                    required><?= e($catatanAdmin) ?></textarea>

                                <small class="text-muted">
                                    Catatan wajib diisi sebelum disimpan.
                                </small>

                            </div>

                            <div class="alert alert-light border">

                                <i class="bi bi-info-circle"></i>

                                Keputusan reviewer ditampilkan sebagaimana
                                hasil yang dikirimkan reviewer. Admin hanya
                                memberikan catatan dan tidak mengubah keputusan
                                tersebut melalui halaman ini.

                            </div>

                            <div class="d-flex justify-content-end gap-2">

                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    data-bs-dismiss="modal">

                                    Tutup

                                </button>

                                <button
                                    type="submit"
                                    name="simpan_catatan_admin"
                                    value="1"
                                    class="btn btn-primary">

                                    <i class="bi bi-save"></i>

                                    <?= $catatanAdminData
                                        ? 'Perbarui Catatan Admin'
                                        : 'Simpan Catatan Admin' ?>

                                </button>

                            </div>

                        </form>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

<?php endforeach; ?>

<!-- =========================================================
     MODAL PUBLIKASI VIDEO DIGITAL
========================================================= -->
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

                        <input
                            type="hidden"
                            name="jenis"
                            value="video">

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

<?php include __DIR__ . '/footer.php'; ?>