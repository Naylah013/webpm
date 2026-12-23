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

/**
 * Memeriksa apakah keputusan reviewer menyatakan buku direkomendasikan.
 * Frasa 'tidak direkomendasikan' harus ditolak lebih dahulu agar tidak
 * dianggap lolos hanya karena mengandung kata 'direkomendasikan'.
 */
function keputusanDirekomendasikan($keputusan): bool
{
    $keputusan = strtolower(trim((string) $keputusan));

    if (
        $keputusan === '' ||
        str_contains($keputusan, 'tidak direkomendasikan') ||
        str_contains($keputusan, 'tidak direkomendasi')
    ) {
        return false;
    }

    return str_contains($keputusan, 'direkomendasikan') ||
        str_contains($keputusan, 'direkomendasi');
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
$nidnBuku = trim((string)($akunDummy[$username]['buku'] ?? ($_SESSION['nidn'] ?? '')));

if (empty($_SESSION['csrf_publish_fasilitasi'])) {
    $_SESSION['csrf_publish_fasilitasi'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenisPesan = 'success';
/* =========================================================
   PROSES PUBLIKASI BUKU OLEH DOSEN
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'publish_buku') {
    $idPengajuan = filter_input(INPUT_POST, 'id_pengajuan', FILTER_VALIDATE_INT);
    $token = (string)($_POST['csrf_token'] ?? '');
    $tahun = trim((string)($_POST['tahun'] ?? date('Y')));
    $penjelasan = trim((string)($_POST['penjelasan'] ?? ''));
    $linkAkses = trim((string)($_POST['link_akses'] ?? ''));
    $nomorIsbn = trim((string)($_POST['nomor_isbn'] ?? ''));

    try {
        if (!$idPengajuan || !hash_equals($_SESSION['csrf_publish_fasilitasi'], $token)) {
            throw new Exception('Permintaan tidak valid. Silakan muat ulang halaman.');
        }
        if ($nidnBuku === '') {
            throw new Exception('NIDN akun dosen belum terhubung. Hubungi Admin P4M.');
        }
        if (!preg_match('/^[0-9]{4}$/', $tahun)) {
            throw new Exception('Tahun program harus terdiri dari 4 angka.');
        }
        if ($penjelasan === '') {
            throw new Exception('Penjelasan buku wajib diisi.');
        }
        if (
            $nomorIsbn === '' ||
            !preg_match('/^[A-Za-z0-9_\- ]{8,50}$/', $nomorIsbn)
        ) {
            throw new Exception('Masukkan nomor ISBN yang valid.');
        }
        if ($linkAkses !== '' && !filter_var($linkAkses, FILTER_VALIDATE_URL)) {
            throw new Exception('Link akses harus berupa URL yang valid.');
        }

        /* Pastikan pengajuan milik dosen dan belum pernah dipublikasikan. */
        $cek = $koneksi->prepare("SELECT id_pengajuan, nama_pengusul, judul_naskah, status_publikasi, status_verifikasi, catatan_admin
            FROM (
                SELECT p.id_pengajuan, p.nama_pengusul, p.judul_naskah, p.status_publikasi,
                    v.status_verifikasi,
                    (SELECT kab.catatan_admin FROM keputusan_admin_buku kab WHERE kab.id_pengajuan=p.id_pengajuan ORDER BY kab.tanggal_keputusan DESC LIMIT 1) AS catatan_admin
                FROM pengajuan_buku_isbn p
                LEFT JOIN verifikasi_buku_isbn v ON v.id_pengajuan=p.id_pengajuan
                WHERE p.id_pengajuan=? AND TRIM(p.nidn_pengusul)=?
                LIMIT 1
            ) AS data_pengajuan");
        if (!$cek) throw new Exception('Gagal memeriksa pengajuan: ' . $koneksi->error);
        $cek->bind_param('is', $idPengajuan, $nidnBuku);
        $cek->execute();
        $data = $cek->get_result()->fetch_assoc();
        $cek->close();

        if (!$data) throw new Exception('Pengajuan tidak ditemukan pada akun dosen ini.');
        if (strtolower((string)$data['status_publikasi']) === 'terpublikasi') throw new Exception('Buku ini sudah dipublikasikan.');
        if (strtolower((string)$data['status_verifikasi']) !== 'diterima' || trim((string)$data['catatan_admin']) === '') {
            throw new Exception('Fitur publish masih terkunci karena pengajuan belum lolos verifikasi Admin P4M.');
        }

        $nilai = $koneksi->prepare("SELECT keputusan FROM penilaian_buku WHERE id_pengajuan=?");
        if (!$nilai) throw new Exception('Gagal memeriksa hasil reviewer: ' . $koneksi->error);
        $nilai->bind_param('i', $idPengajuan);
        $nilai->execute();
        $resNilai = $nilai->get_result();
        $jumlahNilai = 0;
        $semuaLolos = true;
        while ($rowNilai = $resNilai->fetch_assoc()) {
            $jumlahNilai++;
            if (!keputusanDirekomendasikan($rowNilai['keputusan'])) {
                $semuaLolos = false;
            }
        }
        $nilai->close();
        if ($jumlahNilai === 0 || !$semuaLolos) {
            throw new Exception('Fitur publish terkunci. Buku hanya dapat dipublikasikan jika seluruh keputusan reviewer merekomendasikan.');
        }

        /* Cover PDF untuk data katalog program_isbn. */
        if (empty($_FILES['cover_buku'])) {
            throw new Exception('Silakan unggah file cover buku dalam format PDF.');
        }
        $file = $_FILES['cover_buku'];
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new Exception('Ukuran file melebihi batas upload server. Maksimal file yang diizinkan adalah 50 MB.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File cover gagal diunggah. Silakan coba kembali.');
        }
        if ($file['size'] > 50 * 1024 * 1024) throw new Exception('Ukuran file cover maksimal 50 MB.');
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($ext !== 'pdf' || $mime !== 'application/pdf') throw new Exception('Cover buku hanya boleh berupa file PDF.');

        $uploadDir = __DIR__ . '/../admin/uploads/cover_buku/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) throw new Exception('Folder penyimpanan cover tidak dapat dibuat.');
        $namaFile = 'cover-' . $idPengajuan . '-' . bin2hex(random_bytes(8)) . '.pdf';
        $pathAbsolut = $uploadDir . $namaFile;
        if (!move_uploaded_file($file['tmp_name'], $pathAbsolut)) throw new Exception('Gagal menyimpan file cover buku.');
        $coverRelatif = 'uploads/cover_buku/' . $namaFile;

        $koneksi->begin_transaction();
        try {
            /* Format kolom mengikuti tabel program_isbn pada halaman admin yang diberikan. */
            $insert = $koneksi->prepare("INSERT INTO program_isbn (nama_penerima, judul, tahun, text, cover_buku, link_akses) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$insert) throw new Exception('Gagal menyiapkan data katalog: ' . $koneksi->error);
            $namaPenerima = (string)$data['nama_pengusul'];
            $judul = (string)$data['judul_naskah'];
            $insert->bind_param('ssssss', $namaPenerima, $judul, $tahun, $penjelasan, $coverRelatif, $linkAkses);
            if (!$insert->execute()) throw new Exception('Data katalog gagal disimpan: ' . $insert->error);
            $insert->close();

            $update = $koneksi->prepare("UPDATE pengajuan_buku_isbn SET nomor_isbn=?, status_publikasi='terpublikasi', tanggal_publikasi=NOW() WHERE id_pengajuan=? AND TRIM(nidn_pengusul)=? AND (status_publikasi IS NULL OR status_publikasi <> 'terpublikasi')");
            if (!$update) throw new Exception('Gagal memperbarui status publikasi: ' . $koneksi->error);
            $update->bind_param('sis', $nomorIsbn, $idPengajuan, $nidnBuku);
            if (!$update->execute() || $update->affected_rows < 1) throw new Exception('Status publikasi tidak berhasil diperbarui.');
            $update->close();
            $koneksi->commit();
        } catch (Throwable $inner) {
            $koneksi->rollback();
            if (is_file($pathAbsolut)) @unlink($pathAbsolut);
            throw $inner;
        }

        $_SESSION['csrf_publish_fasilitasi'] = bin2hex(random_bytes(32));
        header('Location: publish-buku.php?status=berhasil');
        exit;
    } catch (Throwable $ex) {
        $pesan = $ex->getMessage();
        $jenisPesan = 'danger';
    }
}

if (($_GET['status'] ?? '') === 'berhasil') {
    $pesan = 'Buku berhasil dipublikasikan dan telah ditambahkan ke katalog Program Buku ISBN.';
    $jenisPesan = 'success';
} elseif (($_GET['status'] ?? '') === 'video_berhasil') {
    $pesan = 'Video Digital berhasil dipublikasikan dan telah ditambahkan ke katalog Program Video Digital.';
    $jenisPesan = 'success';
}

/* =========================================================
   AMBIL PENGAJUAN MILIK DOSEN
========================================================= */
$daftarBuku = [];
$gagalQuery = '';
if ($nidnBuku !== '') {
    $sql = "SELECT p.id_pengajuan, p.nama_pengusul, p.judul_naskah, p.jurusan_pengusul,
                p.status_pengajuan, p.status_publikasi, p.nomor_isbn, p.tanggal_publikasi,
                p.tanggal_pengajuan, v.status_verifikasi,
                (SELECT kab.catatan_admin FROM keputusan_admin_buku kab WHERE kab.id_pengajuan=p.id_pengajuan ORDER BY kab.tanggal_keputusan DESC LIMIT 1) AS catatan_admin_terbaru
            FROM pengajuan_buku_isbn p
            LEFT JOIN verifikasi_buku_isbn v ON v.id_pengajuan=p.id_pengajuan
            WHERE TRIM(p.nidn_pengusul)=?
            ORDER BY p.tanggal_pengajuan DESC";
    $stmt = $koneksi->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('s', $nidnBuku);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $id = (int)$row['id_pengajuan'];
            $jumlah = 0;
            $semuaLolos = true;
            $keputusanList = [];
            $qNilai = $koneksi->prepare("SELECT keputusan FROM penilaian_buku WHERE id_pengajuan=?");
            if ($qNilai) {
                $qNilai->bind_param('i', $id);
                $qNilai->execute();
                $rNilai = $qNilai->get_result();
                while ($n = $rNilai->fetch_assoc()) {
                    $jumlah++;
                    $keputusanList[] = trim((string)$n['keputusan']);
                    if (!keputusanDirekomendasikan($n['keputusan'])) $semuaLolos = false;
               }
                $qNilai->close();
            } else {
                $semuaLolos = false;
           }
            $lolosVerifikasi = strtolower((string)$row['status_verifikasi']) === 'diterima' && trim((string)$row['catatan_admin_terbaru']) !== '';
            $sudahPublish = strtolower((string)$row['status_publikasi']) === 'terpublikasi';
            $bolehPublish = $lolosVerifikasi && $jumlah > 0 && $semuaLolos && !$sudahPublish;
            $daftarBuku[] = [
                'data' => $row,
                'keputusan' => $keputusanList,
                'boleh_publish' => $bolehPublish,
                'sudah_publish' => $sudahPublish,
                'terkunci' => !$bolehPublish && !$sudahPublish
            ];
       }
        $stmt->close();
    } else {
        $gagalQuery = 'Gagal mengambil data pengajuan: ' . $koneksi->error;
   }
}


?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Publish Buku ISBN — P4M Polibatam</title>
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
<div class="mb-4"><h4 class="publish-heading mb-1">Publish Buku ISBN</h4><p class="publish-subtitle mb-0">Kelola publikasi Buku ISBN yang telah lolos verifikasi Admin P4M dan penilaian reviewer.</p></div>

<?php if ($pesan !== ''): ?>
<div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show" role="alert"><?= e($pesan) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
<?php endif; ?>
<?php if ($gagalQuery !== ''): ?>
<div class="alert alert-danger"><?= e($gagalQuery) ?></div>
<?php elseif ($nidnBuku === ''): ?>
<div class="alert alert-warning">NIDN akun dosen untuk program Buku ISBN belum terhubung. Hubungi Admin P4M.</div>
<?php elseif (empty($daftarBuku)): ?>
<section class="publish-card"><div class="empty-state"><i class="bi bi-journal-x"></i><h6 class="mt-3 mb-1">Belum Ada Pengajuan Buku ISBN</h6><p class="mb-0">Pengajuan Buku ISBN yang kamu kirim akan muncul di halaman ini.</p></div></section>
<?php else: foreach ($daftarBuku as $item): $b = $item['data']; ?>
<section class="publish-card mb-4">
<div class="publish-card-head"><div class="d-flex align-items-center gap-3"><div class="book-icon"><i class="bi bi-book"></i></div><div><h6 class="item-title"><?= e($b['judul_naskah']) ?></h6><div class="item-meta mt-1">Pengajuan #<?= (int)$b['id_pengajuan'] ?> · <?= e($b['jurusan_pengusul'] ?: '-') ?> · Dikirim <?= e(tanggalID($b['tanggal_pengajuan'])) ?></div></div></div>
<?php if ($item['sudah_publish']): ?><span class="status-pill status-done"><i class="bi bi-check-circle"></i> Sudah Dipublikasikan</span><?php elseif ($item['boleh_publish']): ?><span class="status-pill status-ready"><i class="bi bi-unlock"></i> Siap Dipublikasikan</span><?php else: ?><span class="status-pill status-locked"><i class="bi bi-lock"></i> Menunggu Persyaratan</span><?php endif; ?></div>
<div class="publish-card-body">
<?php if ($item['sudah_publish']): ?><div class="done-note"><strong>Buku sudah dipublikasikan.</strong><br>Nomor ISBN: <?= e($b['nomor_isbn'] ?: '-') ?><br>Tanggal publikasi: <?= e(tanggalID($b['tanggal_publikasi'])) ?></div>
<?php elseif (!$item['boleh_publish']): ?><div class="lock-note"><i class="bi bi-lock-fill mt-1"></i><div><strong>Belum dapat dipublikasikan.</strong><br>Publikasi akan terbuka setelah verifikasi Admin P4M diterima dan seluruh reviewer memberikan keputusan direkomendasikan.</div></div><?php if (!empty($item['keputusan'])): ?><div class="mt-3 item-meta"><strong>Keputusan reviewer:</strong> <?= e(implode(' · ', $item['keputusan'])) ?></div><?php endif; ?>
<?php else: ?>
<p class="publish-intro">Pengajuan buku telah lolos verifikasi dan direkomendasikan oleh reviewer. Lengkapi informasi publikasi berikut untuk menambahkan buku ke katalog Program Buku ISBN.</p>
<form class="publish-form" method="post" enctype="multipart/form-data"><input type="hidden" name="aksi" value="publish_buku"><input type="hidden" name="id_pengajuan" value="<?= (int)$b['id_pengajuan'] ?>"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_publish_fasilitasi']) ?>">
<div class="row g-3"><div class="col-md-6"><label>Nama Penerima</label><input type="text" class="form-control" value="<?= e($b['nama_pengusul']) ?>" readonly></div><div class="col-md-6"><label>Judul Buku</label><input type="text" class="form-control" value="<?= e($b['judul_naskah']) ?>" readonly></div>
<div class="col-md-6"><label for="isbn-<?= (int)$b['id_pengajuan'] ?>">Nomor ISBN Terbit</label><input type="text" class="form-control" id="isbn-<?= (int)$b['id_pengajuan'] ?>" name="nomor_isbn" placeholder="Masukkan nomor ISBN" maxlength="50" pattern="[A-Za-z0-9_ -]{8,50}" required></div><div class="col-md-6"><label for="tahun-<?= (int)$b['id_pengajuan'] ?>">Tahun Program</label><input type="number" class="form-control" id="tahun-<?= (int)$b['id_pengajuan'] ?>" name="tahun" min="2000" max="2100" value="<?= date('Y') ?>" required></div>
<div class="col-12"><label for="penjelasan-<?= (int)$b['id_pengajuan'] ?>">Penjelasan Buku</label><textarea class="form-control" id="penjelasan-<?= (int)$b['id_pengajuan'] ?>" name="penjelasan" rows="3" placeholder="Tuliskan penjelasan singkat mengenai buku..." required></textarea></div>
<div class="col-md-6"><label for="cover-<?= (int)$b['id_pengajuan'] ?>">Cover Buku (PDF, maksimal 50 MB)</label><input type="file" class="form-control" id="cover-<?= (int)$b['id_pengajuan'] ?>" name="cover_buku" accept="application/pdf,.pdf" required></div><div class="col-md-6"><label for="link-<?= (int)$b['id_pengajuan'] ?>">Link Akses Buku (opsional)</label><input type="url" class="form-control" id="link-<?= (int)$b['id_pengajuan'] ?>" name="link_akses" placeholder="https://..."></div></div>
<div class="d-flex justify-content-end mt-4"><button type="submit" class="btn btn-publish" onclick="return confirm('Pastikan data publikasi sudah benar. Lanjutkan publish buku?')"><i class="bi bi-cloud-upload me-2"></i>Publikasikan Buku</button></div></form>
<?php endif; ?></div></section>
<?php endforeach; endif; ?>

</div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
