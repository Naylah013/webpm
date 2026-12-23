<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
/** @var mysqli $koneksi */

if (empty($_SESSION['login']) || empty($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'dosen') {
    header('Location: ../login.php');
    exit;
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tanggalID($tanggal): string
{
    if (!$tanggal) return '-';
    try {
        return (new DateTime($tanggal))->format('d/m/Y H:i');
    } catch (Throwable $e) {
        return '-';
    }
}

$username = trim((string)$_SESSION['username']);
$akunDummy = [
    'kafka' => [
        'buku'  => '33333333333',
        'video' => '333333'
    ]
];
$nidnVideo = trim((string)($akunDummy[$username]['video'] ?? ($_SESSION['nidn'] ?? '')));

if (empty($_SESSION['csrf_publish_fasilitasi'])) {
    $_SESSION['csrf_publish_fasilitasi'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenisPesan = 'success';
/* =========================================================
   PROSES PUBLIKASI VIDEO DIGITAL OLEH DOSEN
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'publish_video') {
    $idPengajuanVideo = filter_input(INPUT_POST, 'id_pengajuan', FILTER_VALIDATE_INT);
    $tokenVideo = (string)($_POST['csrf_token'] ?? '');
    $tahunVideo = trim((string)($_POST['tahun'] ?? date('Y')));
    $deskripsiVideo = trim((string)($_POST['penjelasan'] ?? ''));
    $linkVideo = trim((string)($_POST['link_akses'] ?? ''));

    try {
        if (!$idPengajuanVideo || !hash_equals($_SESSION['csrf_publish_fasilitasi'], $tokenVideo)) {
            throw new Exception('Permintaan publikasi Video Digital tidak valid. Silakan muat ulang halaman.');
        }
        if ($nidnVideo === '') {
            throw new Exception('NIDN Video Digital pada akun dosen belum terhubung. Hubungi Admin P4M.');
        }
        if (!preg_match('/^[0-9]{4}$/', $tahunVideo)) {
            throw new Exception('Tahun program Video Digital harus terdiri dari 4 angka.');
        }
        if ($deskripsiVideo === '') {
            throw new Exception('Deskripsi Video Digital wajib diisi.');
        }
        if ($linkVideo === '' || !filter_var($linkVideo, FILTER_VALIDATE_URL)) {
            throw new Exception('Link akses Video Digital wajib diisi dengan URL yang valid.');
        }

        $cekVideo = $koneksi->prepare("SELECT p.id_pengajuan, p.nama_pengusul, p.mata_kuliah, p.status_publikasi,
                    v.status_verifikasi
                FROM pengajuan_video_digital p
                LEFT JOIN verifikasi_video_digital v ON v.id_pengajuan = p.id_pengajuan
                WHERE p.id_pengajuan = ? AND TRIM(p.nidn_pengusul) = ?
                LIMIT 1");
        if (!$cekVideo) throw new Exception('Gagal memeriksa pengajuan Video Digital: ' . $koneksi->error);
        $cekVideo->bind_param('is', $idPengajuanVideo, $nidnVideo);
        $cekVideo->execute();
        $dataVideo = $cekVideo->get_result()->fetch_assoc();
        $cekVideo->close();

        if (!$dataVideo) throw new Exception('Pengajuan Video Digital tidak ditemukan pada akun dosen ini.');
        if (strtolower((string)$dataVideo['status_publikasi']) === 'terpublikasi') {
            throw new Exception('Video Digital ini sudah dipublikasikan.');
        }
        if (strtolower((string)$dataVideo['status_verifikasi']) !== 'diterima') {
            throw new Exception('Publikasi Video Digital terkunci karena belum lolos verifikasi Admin P4M.');
        }

        $nilaiVideo = $koneksi->prepare("SELECT keputusan, status_penilaian FROM penilaian_video_digital WHERE id_pengajuan = ?");
        if (!$nilaiVideo) throw new Exception('Gagal memeriksa hasil reviewer Video Digital: ' . $koneksi->error);
        $nilaiVideo->bind_param('i', $idPengajuanVideo);
        $nilaiVideo->execute();
        $hasilNilaiVideo = $nilaiVideo->get_result();
        $jumlahNilaiVideo = 0;
        $semuaLayakVideo = true;
        while ($rowNilaiVideo = $hasilNilaiVideo->fetch_assoc()) {
            $jumlahNilaiVideo++;
            $keputusanVideo = strtolower(trim((string)$rowNilaiVideo['keputusan']));
            $statusNilaiVideo = strtolower(trim((string)$rowNilaiVideo['status_penilaian']));
            if ($keputusanVideo !== 'layak' || ($statusNilaiVideo !== '' && !in_array($statusNilaiVideo, ['selesai', 'sudah dinilai', 'dinilai'], true))) {
                $semuaLayakVideo = false;
            }
        }
        $nilaiVideo->close();
        if ($jumlahNilaiVideo === 0 || !$semuaLayakVideo) {
            throw new Exception('Publikasi terkunci. Video Digital hanya dapat dipublikasikan jika seluruh reviewer menyatakan Layak dan penilaian telah selesai.');
        }

        $koneksi->begin_transaction();
        try {
            $insertVideo = $koneksi->prepare("INSERT INTO program_video (nama_penerima, mata_kuliah, tahun, text, link_akses) VALUES (?, ?, ?, ?, ?)");
            if (!$insertVideo) throw new Exception('Gagal menyiapkan data katalog Video Digital: ' . $koneksi->error);
            $namaPenerimaVideo = (string)$dataVideo['nama_pengusul'];
            $mataKuliahVideo = (string)$dataVideo['mata_kuliah'];
            $insertVideo->bind_param('sssss', $namaPenerimaVideo, $mataKuliahVideo, $tahunVideo, $deskripsiVideo, $linkVideo);
            if (!$insertVideo->execute()) throw new Exception('Data katalog Video Digital gagal disimpan: ' . $insertVideo->error);
            $insertVideo->close();

            $updateVideo = $koneksi->prepare("UPDATE pengajuan_video_digital SET status_publikasi = 'terpublikasi', tanggal_publikasi = NOW() WHERE id_pengajuan = ? AND TRIM(nidn_pengusul) = ? AND (status_publikasi IS NULL OR status_publikasi <> 'terpublikasi')");
            if (!$updateVideo) throw new Exception('Gagal memperbarui status publikasi Video Digital: ' . $koneksi->error);
            $updateVideo->bind_param('is', $idPengajuanVideo, $nidnVideo);
            if (!$updateVideo->execute() || $updateVideo->affected_rows < 1) throw new Exception('Status publikasi Video Digital tidak berhasil diperbarui.');
            $updateVideo->close();
            $koneksi->commit();
        } catch (Throwable $innerVideo) {
            $koneksi->rollback();
            throw $innerVideo;
        }

        $_SESSION['csrf_publish_fasilitasi'] = bin2hex(random_bytes(32));
        header('Location: publish-video.php?status=berhasil');
        exit;
    } catch (Throwable $exVideo) {
        $pesan = $exVideo->getMessage();
        $jenisPesan = 'danger';
    }
}

if (($_GET['status'] ?? '') === 'berhasil') {
    $pesan = 'Video Digital berhasil dipublikasikan dan telah ditambahkan ke katalog Program Video Digital.';
    $jenisPesan = 'success';
}
/* =========================================================
   AMBIL PENGAJUAN VIDEO DIGITAL MILIK DOSEN
========================================================= */
$daftarVideo = [];
$gagalQueryVideo = '';
if ($nidnVideo !== '') {
    $sqlVideo = "SELECT p.id_pengajuan, p.nama_pengusul, p.mata_kuliah,
                    p.status_pengajuan, p.status_publikasi, p.tanggal_pengajuan, p.tanggal_publikasi,
                    v.status_verifikasi
                FROM pengajuan_video_digital p
                LEFT JOIN verifikasi_video_digital v ON v.id_pengajuan = p.id_pengajuan
                WHERE TRIM(p.nidn_pengusul) = ?
                ORDER BY p.tanggal_pengajuan DESC";
    $stmtVideo = $koneksi->prepare($sqlVideo);
    if ($stmtVideo) {
        $stmtVideo->bind_param('s', $nidnVideo);
        $stmtVideo->execute();
        $resultVideo = $stmtVideo->get_result();
        while ($rowVideo = $resultVideo->fetch_assoc()) {
            $idVideo = (int)$rowVideo['id_pengajuan'];
            $jumlahReviewVideo = 0;
            $semuaLayakVideo = true;
            $keputusanVideoList = [];
            $qReviewVideo = $koneksi->prepare("SELECT keputusan, status_penilaian FROM penilaian_video_digital WHERE id_pengajuan = ?");
            if ($qReviewVideo) {
                $qReviewVideo->bind_param('i', $idVideo);
                $qReviewVideo->execute();
                $rReviewVideo = $qReviewVideo->get_result();
                while ($reviewVideo = $rReviewVideo->fetch_assoc()) {
                    $jumlahReviewVideo++;
                    $keputusanReview = trim((string)$reviewVideo['keputusan']);
                    $statusReview = strtolower(trim((string)$reviewVideo['status_penilaian']));
                    $keputusanVideoList[] = $keputusanReview;
                    if (strtolower($keputusanReview) !== 'layak' || ($statusReview !== '' && !in_array($statusReview, ['selesai', 'sudah dinilai', 'dinilai'], true))) {
                        $semuaLayakVideo = false;
                    }
                }
                $qReviewVideo->close();
            } else {
                $semuaLayakVideo = false;
            }

            $lolosVerifikasiVideo = strtolower((string)$rowVideo['status_verifikasi']) === 'diterima';
            $sudahPublishVideo = strtolower((string)$rowVideo['status_publikasi']) === 'terpublikasi';
            $bolehPublishVideo = $lolosVerifikasiVideo && $jumlahReviewVideo > 0 && $semuaLayakVideo && !$sudahPublishVideo;
            $daftarVideo[] = [
                'data' => $rowVideo,
                'keputusan' => $keputusanVideoList,
                'boleh_publish' => $bolehPublishVideo,
                'sudah_publish' => $sudahPublishVideo
            ];
        }
        $stmtVideo->close();
    } else {
        $gagalQueryVideo = 'Gagal mengambil data pengajuan Video Digital: ' . $koneksi->error;
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Publish Video Digital — P4M Polibatam</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
<style>
:root{--ink:#172b43;--muted:#718096;--line:#e5ebf2;--brand:#174a7e;--brand-soft:#eef4fb}
*{box-sizing:border-box}body{margin:0;background:#f7f9fc;color:var(--ink);font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;-webkit-font-smoothing:antialiased;overflow-x:hidden}
h1,h2,h3,h4,h5,h6{font-family:'Source Serif 4',Georgia,serif}.main-content{margin-left:250px;min-height:100vh}.content-area{padding:30px 34px 42px}.publish-wrap{width:100%;max-width:1180px;margin:0 auto}
.publish-heading{color:#173b63;font-weight:700;font-size:1.65rem;margin:0}.publish-subtitle{color:var(--muted);font-size:.9rem;line-height:1.7;margin-top:7px}
.publish-card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 5px 20px rgba(15,35,60,.045);overflow:hidden}.publish-card-head{padding:20px 24px;border-bottom:1px solid #edf1f5;display:flex;align-items:center;justify-content:space-between;gap:18px}.publish-card-body{padding:24px}
.book-icon,.video-icon{width:46px;height:46px;flex:0 0 46px;border-radius:13px;display:grid;place-items:center;background:#eff6ff;color:#2563a6;font-size:1.25rem}.video-icon{background:#ecfdf5;color:#15803d}
.item-title{font-weight:700;color:#1e293b;font-size:1rem;margin:0;line-height:1.5}.item-meta{color:#718096;font-size:.78rem;line-height:1.7}.status-pill{display:inline-flex;align-items:center;gap:7px;border-radius:30px;padding:8px 12px;font-size:.75rem;font-weight:700;white-space:nowrap}.status-ready{color:#166534;background:#dcfce7}.status-locked{color:#991b1b;background:#fee2e2}.status-done{color:#1d4ed8;background:#dbeafe}
.publish-intro{color:#526276;font-size:.9rem;line-height:1.75;margin:0 0 18px}.publish-form{background:#f8fafc;border:1px solid #e5ebf2;border-radius:13px;padding:22px}.publish-form label{display:block;width:100%;color:#34465c;font-weight:700;font-size:.82rem;margin-bottom:8px}.publish-form .form-control{display:block;width:100%;min-height:44px;border:1px solid #d7e0ea;border-radius:9px;background:#fff;padding:10px 12px;color:#26384d;font-family:'Plus Jakarta Sans',sans-serif;font-size:.86rem;line-height:1.5}.publish-form textarea.form-control{min-height:104px;resize:vertical}.publish-form input[type=file].form-control{padding:7px 9px}.publish-form .form-control:focus{border-color:#82add5;box-shadow:0 0 0 .2rem rgba(37,99,166,.10)}.publish-form .form-text{color:#8290a2;font-size:.74rem;margin-top:6px}
.btn-publish{display:inline-flex;align-items:center;justify-content:center;background:#174a7e;border:1px solid #174a7e;color:#fff;border-radius:9px;padding:11px 19px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.85rem;font-weight:700}.btn-publish:hover,.btn-publish:focus{background:#123b65;border-color:#123b65;color:#fff}
.lock-note,.done-note{border-radius:11px;padding:15px 17px;font-size:.85rem;line-height:1.7}.lock-note{display:flex;gap:11px;align-items:flex-start;color:#991b1b;background:#fff7f7;border:1px solid #fee2e2}.done-note{color:#1e40af;background:#eff6ff;border:1px solid #dbeafe}.empty-state{text-align:center;padding:56px 20px;color:#718096}.empty-state i{font-size:2.4rem;color:#94a3b8}.empty-state h6{color:#26384d;font-weight:700}.alert{border-radius:11px;font-size:.86rem}.back-link{display:inline-flex;align-items:center;gap:7px;color:#45617e;text-decoration:none;font-weight:700;font-size:.82rem;margin-bottom:18px}.back-link:hover{color:#174a7e}
@media(max-width:991.98px){.main-content{margin-left:0}.content-area{padding:24px 20px 36px}}@media(max-width:767.98px){.publish-card-head{align-items:flex-start;flex-direction:column;padding:17px}.publish-card-body{padding:17px}.publish-form{padding:16px}.publish-heading{font-size:1.4rem}.content-area{padding:20px 14px 30px}}
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
<?php include 'header.php'; ?>
<div class="content-area"><div class="container-fluid pt-4 px-4"><div class="publish-wrap">
<a class="back-link" href="publish-fasilitasi.php"><i class="bi bi-arrow-left"></i> Kembali ke pilihan program</a>
<div class="mb-4"><h4 class="publish-heading mb-1">Publish Video Digital</h4><p class="publish-subtitle mb-0">Kelola publikasi Video Digital yang telah lolos verifikasi Admin P4M dan penilaian reviewer.</p></div>

<?php if ($pesan !== ''): ?><div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show" role="alert"><?= e($pesan) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div><?php endif; ?>
<?php if ($gagalQueryVideo !== ''): ?><div class="alert alert-danger"><?= e($gagalQueryVideo) ?></div>
<?php elseif ($nidnVideo === ''): ?><div class="alert alert-warning">NIDN akun dosen untuk program Video Digital belum terhubung. Hubungi Admin P4M.</div>
<?php elseif (empty($daftarVideo)): ?><section class="publish-card"><div class="empty-state"><i class="bi bi-camera-video"></i><h6 class="mt-3 mb-1">Belum Ada Pengajuan Video Digital</h6><p class="mb-0">Pengajuan Video Digital yang kamu kirim akan muncul di halaman ini.</p></div></section>
<?php else: foreach ($daftarVideo as $itemVideo): $v = $itemVideo['data']; ?>
<section class="publish-card mb-4"><div class="publish-card-head"><div class="d-flex align-items-center gap-3"><div class="video-icon"><i class="bi bi-camera-video"></i></div><div><h6 class="item-title mb-1"><?= e($v['mata_kuliah'] ?: 'Video Digital') ?></h6><div class="item-meta">Pengajuan #<?= (int)$v['id_pengajuan'] ?> · Dikirim <?= e(tanggalID($v['tanggal_pengajuan'])) ?></div></div></div>
<?php if ($itemVideo['sudah_publish']): ?><span class="status-pill status-done"><i class="bi bi-check-circle"></i> Sudah Dipublikasikan</span><?php elseif ($itemVideo['boleh_publish']): ?><span class="status-pill status-ready"><i class="bi bi-unlock"></i> Siap Dipublikasikan</span><?php else: ?><span class="status-pill status-locked"><i class="bi bi-lock"></i> Menunggu Persyaratan</span><?php endif; ?></div>
<div class="publish-card-body">
<?php if ($itemVideo['sudah_publish']): ?><div class="done-note"><strong>Video Digital sudah dipublikasikan.</strong><br>Tanggal publikasi: <?= e(tanggalID($v['tanggal_publikasi'])) ?></div>
<?php elseif (!$itemVideo['boleh_publish']): ?><div class="lock-note"><i class="bi bi-lock-fill mt-1"></i><div><strong>Belum dapat dipublikasikan.</strong><br>Publikasi akan terbuka setelah verifikasi Admin P4M diterima dan seluruh reviewer menyatakan Layak dengan penilaian selesai.</div></div><?php if (!empty($itemVideo['keputusan'])): ?><div class="mt-3 item-meta"><strong>Keputusan reviewer:</strong> <?= e(implode(' · ', $itemVideo['keputusan'])) ?></div><?php endif; ?>
<?php else: ?><p class="publish-intro">Pengajuan Video Digital telah lolos verifikasi dan seluruh reviewer menyatakan Layak. Lengkapi informasi berikut untuk menambahkan video ke katalog Program Video Digital.</p>
<form class="publish-form" method="post"><input type="hidden" name="aksi" value="publish_video"><input type="hidden" name="id_pengajuan" value="<?= (int)$v['id_pengajuan'] ?>"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_publish_fasilitasi']) ?>">
<div class="row g-3"><div class="col-md-6"><label>Nama Penerima</label><input type="text" class="form-control" value="<?= e($v['nama_pengusul']) ?>" readonly></div><div class="col-md-6"><label>Mata Kuliah</label><input type="text" class="form-control" value="<?= e($v['mata_kuliah']) ?>" readonly></div><div class="col-md-6"><label for="tahun-video-<?= (int)$v['id_pengajuan'] ?>">Tahun Program</label><input type="number" class="form-control" id="tahun-video-<?= (int)$v['id_pengajuan'] ?>" name="tahun" min="2000" max="2100" value="<?= date('Y') ?>" required></div>
<div class="col-md-6"><label for="link-video-<?= (int)$v['id_pengajuan'] ?>">Link Akses Video</label><input type="url" class="form-control" id="link-video-<?= (int)$v['id_pengajuan'] ?>" name="link_akses" placeholder="https://..." maxlength="255" required><div class="form-text">Masukkan tautan video yang dapat diakses.</div></div><div class="col-12"><label for="deskripsi-video-<?= (int)$v['id_pengajuan'] ?>">Deskripsi Video Digital</label><textarea class="form-control" id="deskripsi-video-<?= (int)$v['id_pengajuan'] ?>" name="penjelasan" rows="3" placeholder="Tuliskan deskripsi singkat mengenai video..." required></textarea></div></div>
<div class="d-flex justify-content-end mt-4"><button type="submit" class="btn btn-publish" onclick="return confirm('Pastikan informasi publikasi Video Digital sudah benar. Lanjutkan?')"><i class="bi bi-cloud-upload me-2"></i>Publikasikan Video</button></div></form>
<?php endif; ?></div></section>
<?php endforeach; endif; ?>

</div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
