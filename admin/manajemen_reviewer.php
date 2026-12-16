<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../koneksi.php';
/** @var mysqli $koneksi */
if (
    empty($_SESSION['login']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

// ======================================================
// HELPER
// ======================================================

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirectReviewer($status)
{
    header('Location: manajemen_reviewer.php?status=' . urlencode($status));
    exit;
}

function cekPrepare($stmt, $koneksi, $pesan)
{
    if (!$stmt) {
        throw new Exception($pesan . ': ' . $koneksi->error);
    }

    return $stmt;
}

// ======================================================
// CSRF
// ======================================================

if (empty($_SESSION['csrf_reviewer'])) {
    $_SESSION['csrf_reviewer'] = bin2hex(random_bytes(32));
}

// ======================================================
// FLASH MESSAGE
// ======================================================

$daftarPesan = [
    'berhasil' => ['Akun reviewer berhasil ditambahkan.', 'success'],
    'edit' => ['Data reviewer berhasil diperbarui.', 'success'],
    'hapus' => ['Akun reviewer berhasil dihapus.', 'success'],
    'gagal' => ['Proses gagal. Periksa error log.', 'danger'],
    'username' => ['Username sudah digunakan.', 'warning'],
    'email' => ['Email sudah terdaftar.', 'warning'],
    'password' => ['Konfirmasi password tidak sesuai.', 'warning'],
    'jurusan' => ['Jurusan tidak ditemukan.', 'warning'],
    'validasi' => ['Mohon lengkapi seluruh data dengan benar.', 'warning'],
    'terpakai' => ['Reviewer masih memiliki riwayat penugasan sehingga tidak dapat dihapus. Nonaktifkan akun jika tidak lagi digunakan.', 'warning'],
    'tidakada' => ['Data reviewer tidak ditemukan.', 'warning']
];

$pesan = '';
$jenisPesan = '';

$statusFlash = $_GET['status'] ?? '';

if (isset($daftarPesan[$statusFlash])) {
    [$pesan, $jenisPesan] = $daftarPesan[$statusFlash];
}

// ======================================================
// PROSES POST
// ======================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf) ||
        !hash_equals($_SESSION['csrf_reviewer'], $csrf)
    ) {
        die('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';

    // ==================================================
    // TAMBAH REVIEWER
    // ==================================================

    if ($aksi === 'tambah') {

        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $jurusan = trim($_POST['jurusan'] ?? '');
        $password = $_POST['password'] ?? '';
        $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

        if (
            $nama === '' ||
            $email === '' ||
            $username === '' ||
            $jurusan === '' ||
            $password === '' ||
            $konfirmasiPassword === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($password) < 8 ||
            strlen($username) > 100 ||
            strlen($nama) > 150
        ) {
            redirectReviewer('validasi');
        }

        if ($password !== $konfirmasiPassword) {
            redirectReviewer('password');
        }

        try {

            // Cek username
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_user FROM login WHERE username = ? LIMIT 1"
                ),
                $koneksi,
                'Cek username'
            );

            $stmt->bind_param('s', $username);
            $stmt->execute();
            $stmt->store_result();

            $usernameAda = $stmt->num_rows > 0;
            $stmt->close();

            if ($usernameAda) {
                redirectReviewer('username');
            }

            // Cek email
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_reviewer FROM reviewer WHERE email = ? LIMIT 1"
                ),
                $koneksi,
                'Cek email'
            );

            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            $emailAda = $stmt->num_rows > 0;
            $stmt->close();

            if ($emailAda) {
                redirectReviewer('email');
            }

            // Cek jurusan
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_prodi
                     FROM program_studi
                     WHERE nama_jurusan = ?
                     LIMIT 1"
                ),
                $koneksi,
                'Cek jurusan'
            );

            $stmt->bind_param('s', $jurusan);
            $stmt->execute();
            $stmt->store_result();

            $jurusanAda = $stmt->num_rows > 0;
            $stmt->close();

            if (!$jurusanAda) {
                redirectReviewer('jurusan');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'reviewer';
            $status = 'Aktif';

            $koneksi->begin_transaction();

            try {

                // Buat akun login
                $stmt = cekPrepare(
                    $koneksi->prepare(
                        "INSERT INTO login (username, password, role)
                         VALUES (?, ?, ?)"
                    ),
                    $koneksi,
                    'Insert login'
                );

                $stmt->bind_param(
                    'sss',
                    $username,
                    $passwordHash,
                    $role
                );

                $stmt->execute();
                $idUser = $koneksi->insert_id;
                $stmt->close();

                // Buat profil reviewer
                $stmt = cekPrepare(
                    $koneksi->prepare(
                        "INSERT INTO reviewer
                            (id_user, nama, email, jurusan, status)
                         VALUES (?, ?, ?, ?, ?)"
                    ),
                    $koneksi,
                    'Insert reviewer'
                );

                $stmt->bind_param(
                    'issss',
                    $idUser,
                    $nama,
                    $email,
                    $jurusan,
                    $status
                );

                $stmt->execute();
                $stmt->close();

                $koneksi->commit();

                $_SESSION['csrf_reviewer'] = bin2hex(random_bytes(32));

                redirectReviewer('berhasil');

            } catch (Throwable $ex) {
                $koneksi->rollback();
                throw $ex;
            }

        } catch (Throwable $ex) {
            error_log('Tambah reviewer: ' . $ex->getMessage());
            redirectReviewer('gagal');
        }
    }

    // ==================================================
    // EDIT REVIEWER
    // ==================================================

    if ($aksi === 'edit') {

        $idReviewer = (int)($_POST['id_reviewer'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $jurusan = trim($_POST['jurusan'] ?? '');
        $status = trim($_POST['status'] ?? '');
        $password = $_POST['password'] ?? '';
        $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

        if (
            $idReviewer <= 0 ||
            $nama === '' ||
            $email === '' ||
            $username === '' ||
            $jurusan === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($username) > 100 ||
            strlen($nama) > 150 ||
            !in_array($status, ['Aktif', 'Nonaktif'], true)
        ) {
            redirectReviewer('validasi');
        }

        if ($password !== '' && strlen($password) < 8) {
            redirectReviewer('validasi');
        }

        if ($password !== $konfirmasiPassword) {
            redirectReviewer('password');
        }

        try {

            // Ambil id_user
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_user
                     FROM reviewer
                     WHERE id_reviewer = ?
                     LIMIT 1"
                ),
                $koneksi,
                'Ambil reviewer'
            );

            $stmt->bind_param('i', $idReviewer);
            $stmt->execute();

            $dataAkun = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$dataAkun) {
                redirectReviewer('tidakada');
            }

            $idUser = (int)$dataAkun['id_user'];

            // Cek username selain akun yang sedang diedit
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_user
                     FROM login
                     WHERE username = ?
                       AND id_user != ?
                     LIMIT 1"
                ),
                $koneksi,
                'Cek username'
            );

            $stmt->bind_param('si', $username, $idUser);
            $stmt->execute();
            $stmt->store_result();

            $usernameAda = $stmt->num_rows > 0;
            $stmt->close();

            if ($usernameAda) {
                redirectReviewer('username');
            }

            // Cek email selain reviewer yang sedang diedit
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_reviewer
                     FROM reviewer
                     WHERE email = ?
                       AND id_reviewer != ?
                     LIMIT 1"
                ),
                $koneksi,
                'Cek email'
            );

            $stmt->bind_param('si', $email, $idReviewer);
            $stmt->execute();
            $stmt->store_result();

            $emailAda = $stmt->num_rows > 0;
            $stmt->close();

            if ($emailAda) {
                redirectReviewer('email');
            }

            // Cek jurusan
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_prodi
                     FROM program_studi
                     WHERE nama_jurusan = ?
                     LIMIT 1"
                ),
                $koneksi,
                'Cek jurusan'
            );

            $stmt->bind_param('s', $jurusan);
            $stmt->execute();
            $stmt->store_result();

            $jurusanAda = $stmt->num_rows > 0;
            $stmt->close();

            if (!$jurusanAda) {
                redirectReviewer('jurusan');
            }

            $koneksi->begin_transaction();

            try {

                // Update profil reviewer
                $stmt = cekPrepare(
                    $koneksi->prepare(
                        "UPDATE reviewer
                         SET nama = ?, email = ?, jurusan = ?, status = ?
                         WHERE id_reviewer = ?"
                    ),
                    $koneksi,
                    'Update reviewer'
                );

                $stmt->bind_param(
                    'ssssi',
                    $nama,
                    $email,
                    $jurusan,
                    $status,
                    $idReviewer
                );

                $stmt->execute();
                $stmt->close();

                // Update username
                $stmt = cekPrepare(
                    $koneksi->prepare(
                        "UPDATE login
                         SET username = ?
                         WHERE id_user = ?"
                    ),
                    $koneksi,
                    'Update username'
                );

                $stmt->bind_param('si', $username, $idUser);
                $stmt->execute();
                $stmt->close();

                // Password hanya diubah jika diisi
                if ($password !== '') {

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = cekPrepare(
                        $koneksi->prepare(
                            "UPDATE login
                             SET password = ?
                             WHERE id_user = ?"
                        ),
                        $koneksi,
                        'Update password'
                    );

                    $stmt->bind_param('si', $passwordHash, $idUser);
                    $stmt->execute();
                    $stmt->close();
                }

                $koneksi->commit();

                $_SESSION['csrf_reviewer'] = bin2hex(random_bytes(32));

                redirectReviewer('edit');

            } catch (Throwable $ex) {
                $koneksi->rollback();
                throw $ex;
            }

        } catch (Throwable $ex) {
            error_log('Edit reviewer: ' . $ex->getMessage());
            redirectReviewer('gagal');
        }
    }

    // ==================================================
    // HAPUS REVIEWER
    // ==================================================

    if ($aksi === 'hapus') {

        $idReviewer = (int)($_POST['id_reviewer'] ?? 0);

        if ($idReviewer <= 0) {
            redirectReviewer('validasi');
        }

        try {

            // Ambil akun login reviewer
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT id_user
                     FROM reviewer
                     WHERE id_reviewer = ?
                     LIMIT 1"
                ),
                $koneksi,
                'Ambil reviewer'
            );

            $stmt->bind_param('i', $idReviewer);
            $stmt->execute();

            $dataAkun = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$dataAkun) {
                redirectReviewer('tidakada');
            }

            $idUser = (int)$dataAkun['id_user'];

            // Cek apakah reviewer masih digunakan pada verifikasi Buku ISBN
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT COUNT(*) AS total
                     FROM verifikasi_buku_isbn
                     WHERE id_reviewer = ?"
                ),
                $koneksi,
                'Cek penugasan Buku ISBN'
            );

            $stmt->bind_param('i', $idReviewer);
            $stmt->execute();

            $jumlahBuku = (int)$stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();

            // Cek apakah reviewer masih digunakan pada verifikasi Video Digital
            $stmt = cekPrepare(
                $koneksi->prepare(
                    "SELECT COUNT(*) AS total
                     FROM verifikasi_video_digital
                     WHERE id_reviewer = ?"
                ),
                $koneksi,
                'Cek penugasan Video Digital'
            );

            $stmt->bind_param('i', $idReviewer);
            $stmt->execute();

            $jumlahVideo = (int)$stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();

            if (($jumlahBuku + $jumlahVideo) > 0) {
                redirectReviewer('terpakai');
            }

            $koneksi->begin_transaction();

            try {

                // Hapus profil terlebih dahulu
                $stmt = cekPrepare(
                    $koneksi->prepare(
                        "DELETE FROM reviewer
                         WHERE id_reviewer = ?"
                    ),
                    $koneksi,
                    'Hapus reviewer'
                );

                $stmt->bind_param('i', $idReviewer);
                $stmt->execute();
                $stmt->close();

                // Hapus akun login
                $stmt = cekPrepare(
                    $koneksi->prepare(
                        "DELETE FROM login
                         WHERE id_user = ?
                           AND role = 'reviewer'"
                    ),
                    $koneksi,
                    'Hapus akun login'
                );

                $stmt->bind_param('i', $idUser);
                $stmt->execute();
                $stmt->close();

                $koneksi->commit();

                $_SESSION['csrf_reviewer'] = bin2hex(random_bytes(32));

                redirectReviewer('hapus');

            } catch (Throwable $ex) {
                $koneksi->rollback();
                throw $ex;
            }

        } catch (Throwable $ex) {
            error_log('Hapus reviewer: ' . $ex->getMessage());
            redirectReviewer('gagal');
        }
    }

    redirectReviewer('validasi');
}

// ======================================================
// AMBIL DAFTAR JURUSAN
// ======================================================

$daftarJurusan = [];

try {

    $queryJurusan = "
        SELECT DISTINCT nama_jurusan
        FROM program_studi
        WHERE nama_jurusan IS NOT NULL
          AND nama_jurusan != ''
        ORDER BY nama_jurusan ASC
    ";

    $resultJurusan = $koneksi->query($queryJurusan);

    while ($row = $resultJurusan->fetch_assoc()) {
        $daftarJurusan[] = $row['nama_jurusan'];
    }

} catch (Throwable $ex) {
    error_log('Gagal mengambil jurusan: ' . $ex->getMessage());
}

// ======================================================
// FILTER JURUSAN
// ======================================================

$filterJurusan = trim($_GET['jurusan'] ?? '');

if (
    $filterJurusan !== '' &&
    !in_array($filterJurusan, $daftarJurusan, true)
) {
    $filterJurusan = '';
}

// ======================================================
// AMBIL DATA REVIEWER
// ======================================================

$dataReviewer = [];

try {

    if ($filterJurusan !== '') {

        $stmt = cekPrepare(
            $koneksi->prepare(
                "SELECT
                    r.id_reviewer,
                    r.id_user,
                    r.nama,
                    r.email,
                    r.jurusan,
                    r.status,
                    l.username
                 FROM reviewer r
                 INNER JOIN login l ON r.id_user = l.id_user
                 WHERE r.jurusan = ?
                 ORDER BY r.id_reviewer DESC"
            ),
            $koneksi,
            'Ambil data reviewer'
        );

        $stmt->bind_param('s', $filterJurusan);
        $stmt->execute();
        $result = $stmt->get_result();

    } else {

        $result = $koneksi->query(
            "SELECT
                r.id_reviewer,
                r.id_user,
                r.nama,
                r.email,
                r.jurusan,
                r.status,
                l.username
             FROM reviewer r
             INNER JOIN login l ON r.id_user = l.id_user
             ORDER BY r.id_reviewer DESC"
        );
    }

    while ($row = $result->fetch_assoc()) {
        $dataReviewer[] = $row;
    }

} catch (Throwable $ex) {
    error_log('Gagal mengambil data reviewer: ' . $ex->getMessage());
}

// ======================================================
// HEADER
// ======================================================

include 'header.php';
?>

<style>
.reviewer-page {
    padding: 25px;
}

.page-title {
    color: #1599e8;
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 5px;
}

.page-description {
    color: #777;
    font-size: 14px;
    margin-bottom: 25px;
}

.reviewer-card {
    background: #fff;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

.reviewer-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}

.reviewer-card-header h5 {
    font-size: 17px;
    font-weight: 700;
    color: #333;
    margin-bottom: 5px;
}

.btn-tambah,
.btn-simpan {
    background: #1599e8;
    color: white;
    border: none;
    border-radius: 6px;
    padding: 9px 16px;
    font-size: 13px;
}

.btn-tambah:hover,
.btn-simpan:hover {
    background: #087fc5;
    color: white;
}

.table-reviewer {
    font-size: 13px;
    vertical-align: middle;
}

.table-reviewer thead th {
    background: #f3f7fa;
    color: #555;
    padding: 14px;
    white-space: nowrap;
}

.table-reviewer tbody td {
    padding: 14px;
    color: #555;
}

.badge-jurusan {
    display: inline-block;
    background: #eaf7fc;
    color: #1599e8;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
}

.badge-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
}

.status-aktif {
    background: #e8f8ef;
    color: #198754;
}

.status-nonaktif {
    background: #fff0f0;
    color: #dc3545;
}

.empty-state {
    text-align: center;
    padding: 45px 15px !important;
}

.empty-state i {
    font-size: 38px;
    color: #b8cbd8;
    margin-bottom: 12px;
}

.empty-state h6 {
    color: #555;
    font-weight: 600;
}

.empty-state p {
    color: #999;
    font-size: 13px;
    margin: 0;
}

.modal-header {
    border-bottom: 1px solid #eee;
    padding: 20px 24px;
}

.modal-title {
    font-weight: 700;
    font-size: 18px;
}

.modal-body {
    padding: 24px;
}

.modal-footer {
    padding: 15px 24px;
    border-top: 1px solid #eee;
}

.form-label {
    font-size: 13px;
    font-weight: 600;
    color: #444;
    margin-bottom: 7px;
}

.form-control,
.form-select {
    font-size: 13px;
    padding: 10px 12px;
    border-radius: 6px;
}

.form-control:focus,
.form-select:focus {
    border-color: #1599e8;
    box-shadow: 0 0 0 .15rem rgba(21,153,232,.12);
}

.form-text {
    font-size: 11px;
    color: #999;
}

.jurusan-info {
    background: #f0f8fd;
    border-left: 3px solid #1599e8;
    padding: 12px;
    border-radius: 5px;
    font-size: 12px;
    color: #567080;
    margin-top: 15px;
}

.btn-batal {
    background: #f0f0f0;
    color: #555;
    border: none;
    padding: 9px 20px;
    border-radius: 6px;
}

.btn-edit {
    background: #eaf7fc;
    color: #087fc5;
    border: 1px solid #d5edf9;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 12px;
}

.btn-edit:hover {
    background: #d8effb;
    color: #075f91;
}

.btn-hapus {
    background: #fff0f0;
    color: #dc3545;
    border: 1px solid #f8d7da;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 12px;
}

.btn-hapus:hover {
    background: #dc3545;
    color: #fff;
}

.filter-box {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.filter-box label {
    font-size: 13px;
    font-weight: 600;
    color: #555;
}

.filter-box select {
    max-width: 280px;
    min-width: 220px;
}

@media(max-width:576px) {
    .reviewer-page {
        padding: 15px;
    }

    .reviewer-card {
        padding: 15px;
    }
}
</style>

<div class="container-fluid pt-4 px-4 reviewer-page">

    <div class="mb-4">
        <h4 class="page-title">Manajemen Reviewer</h4>
        <p class="page-description">
            Kelola akun reviewer berdasarkan jurusan untuk proses penilaian Program Fasilitasi.
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="reviewer-card">

        <div class="reviewer-card-header">
            <div>
                <h5>Daftar Reviewer</h5>
                <small class="text-muted">
                    Kelola akun dan jurusan penugasan reviewer.
                </small>
            </div>

            <button type="button"
                class="btn btn-tambah"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahReviewer">

                <i class="fas fa-plus me-2"></i>
                Tambah Reviewer
            </button>
        </div>

        <!-- FILTER JURUSAN -->

        <form method="GET" class="filter-box">

            <label for="filterJurusan">
                <i class="fas fa-filter me-1"></i>
                Filter Jurusan
            </label>

            <select
                name="jurusan"
                id="filterJurusan"
                class="form-select"
                onchange="this.form.submit()"
            >
                <option value="">Semua Jurusan</option>

                <?php foreach ($daftarJurusan as $jurusan): ?>
                    <option
                        value="<?= e($jurusan) ?>"
                        <?= $filterJurusan === $jurusan ? 'selected' : '' ?>
                    >
                        <?= e($jurusan) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <?php if ($filterJurusan !== ''): ?>
                <a href="manajemen_reviewer.php" class="btn btn-sm btn-outline-secondary">
                    Reset Filter
                </a>
            <?php endif; ?>

        </form>

        <div class="table-responsive">

            <table class="table table-hover table-reviewer">

                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Nama Reviewer</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Jurusan</th>
                        <th>Status</th>
                        <th width="140">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($dataReviewer)): ?>

                    <?php foreach ($dataReviewer as $index => $reviewer): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong><?= e($reviewer['nama']) ?></strong>
                            </td>

                            <td><?= e($reviewer['email']) ?></td>

                            <td><?= e($reviewer['username']) ?></td>

                            <td>
                                <span class="badge-jurusan">
                                    <?= e($reviewer['jurusan']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($reviewer['status'] === 'Aktif'): ?>
                                    <span class="badge-status status-aktif">
                                        Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status status-nonaktif">
                                        Nonaktif
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="d-flex gap-2">

                                    <button
                                        type="button"
                                        class="btn-edit"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditReviewer"
                                        data-id="<?= (int)$reviewer['id_reviewer'] ?>"
                                        data-nama="<?= e($reviewer['nama']) ?>"
                                        data-email="<?= e($reviewer['email']) ?>"
                                        data-username="<?= e($reviewer['username']) ?>"
                                        data-jurusan="<?= e($reviewer['jurusan']) ?>"
                                        data-status="<?= e($reviewer['status']) ?>"
                                    >
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-hapus"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalHapusReviewer"
                                        data-id="<?= (int)$reviewer['id_reviewer'] ?>"
                                        data-nama="<?= e($reviewer['nama']) ?>"
                                    >
                                        <i class="fas fa-trash"></i>
                                        Hapus
                                    </button>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            <i class="fas fa-users d-block"></i>
                            <h6>Belum Ada Data Reviewer</h6>
                            <p>
                                Belum ada reviewer pada jurusan yang dipilih.
                            </p>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>
</div>

<!-- ======================================================
     MODAL TAMBAH REVIEWER
====================================================== -->

<div class="modal fade" id="modalTambahReviewer" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2 text-primary"></i>
                        Tambah Reviewer
                    </h5>
                    <small class="text-muted">
                        Lengkapi informasi akun dan jurusan reviewer.
                    </small>
                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="manajemen_reviewer.php">

                <input type="hidden" name="aksi" value="tambah">

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                        value="<?= e($_SESSION['csrf_reviewer']) ?>">

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control"
                            maxlength="150" required
                            placeholder="Masukkan nama lengkap reviewer">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                            maxlength="255" required
                            placeholder="contoh@email.com">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control"
                            maxlength="100" required
                            placeholder="Masukkan username">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jurusan Penugasan</label>

                        <select name="jurusan" class="form-select" required>
                            <option value="">-- Pilih Jurusan --</option>

                            <?php foreach ($daftarJurusan as $jurusan): ?>
                                <option value="<?= e($jurusan) ?>">
                                    <?= e($jurusan) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password"
                            class="form-control" minlength="8" required
                            placeholder="Minimal 8 karakter">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="konfirmasi_password"
                            class="form-control" required
                            placeholder="Masukkan ulang password">
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Role Akun</label>
                        <input type="text" class="form-control"
                            value="Reviewer" readonly>
                        <small class="form-text">
                            Role akun ditetapkan otomatis sebagai reviewer.
                        </small>
                    </div>

                    <div class="jurusan-info">
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Informasi Penugasan</strong>
                        <p class="mb-0 mt-1">
                            Setiap akun reviewer memiliki satu jurusan penugasan.
                            Reviewer akan menangani pengajuan dari jurusan yang dipilih.
                        </p>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-batal" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-simpan">
                        <i class="fas fa-save me-2"></i>
                        Simpan Reviewer
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<!-- ======================================================
     MODAL EDIT REVIEWER
====================================================== -->

<div class="modal fade" id="modalEditReviewer" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">
                        <i class="fas fa-user-edit me-2 text-primary"></i>
                        Edit Reviewer
                    </h5>
                    <small class="text-muted">
                        Perbarui informasi akun reviewer.
                    </small>
                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="manajemen_reviewer.php" id="formEditReviewer">

                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_reviewer" id="editIdReviewer">

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                        value="<?= e($_SESSION['csrf_reviewer']) ?>">

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" id="editNama"
                            class="form-control" maxlength="150" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editEmail"
                            class="form-control" maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" id="editUsername"
                            class="form-control" maxlength="100" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jurusan Penugasan</label>

                        <select name="jurusan" id="editJurusan"
                            class="form-select" required>

                            <option value="">-- Pilih Jurusan --</option>

                            <?php foreach ($daftarJurusan as $jurusan): ?>
                                <option value="<?= e($jurusan) ?>">
                                    <?= e($jurusan) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status Akun</label>

                        <select name="status" id="editStatus" class="form-select" required>
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password"
                            id="editPassword" class="form-control"
                            minlength="8"
                            placeholder="Kosongkan jika tidak ingin mengubah password">

                        <small class="form-text">
                            Minimal 8 karakter jika ingin mengganti password.
                        </small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_password"
                            id="editKonfirmasiPassword" class="form-control"
                            placeholder="Ulangi password baru">
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-batal" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-simpan">
                        <i class="fas fa-save me-2"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<!-- ======================================================
     MODAL HAPUS REVIEWER
====================================================== -->

<div class="modal fade" id="modalHapusReviewer" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Hapus Reviewer
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="manajemen_reviewer.php">

                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id_reviewer" id="hapusIdReviewer">

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                        value="<?= e($_SESSION['csrf_reviewer']) ?>">

                    <p>
                        Apakah kamu yakin ingin menghapus akun reviewer
                        <strong id="hapusNamaReviewer"></strong>?
                    </p>

                    <div class="alert alert-warning small mb-0">
                        Akun login dan profil reviewer akan dihapus.
                        Penghapusan tidak dapat dilakukan jika reviewer masih
                        tercatat dalam penugasan verifikasi.
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-batal" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>
                        Ya, Hapus
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Isi data ke modal edit
    const modalEdit = document.getElementById('modalEditReviewer');

    modalEdit.addEventListener('show.bs.modal', function (event) {

        const tombol = event.relatedTarget;

        document.getElementById('editIdReviewer').value =
            tombol.getAttribute('data-id') || '';

        document.getElementById('editNama').value =
            tombol.getAttribute('data-nama') || '';

        document.getElementById('editEmail').value =
            tombol.getAttribute('data-email') || '';

        document.getElementById('editUsername').value =
            tombol.getAttribute('data-username') || '';

        document.getElementById('editJurusan').value =
            tombol.getAttribute('data-jurusan') || '';

        document.getElementById('editStatus').value =
            tombol.getAttribute('data-status') || 'Aktif';

        document.getElementById('editPassword').value = '';
        document.getElementById('editKonfirmasiPassword').value = '';
    });

    // Isi data ke modal hapus
    const modalHapus = document.getElementById('modalHapusReviewer');

    modalHapus.addEventListener('show.bs.modal', function (event) {

        const tombol = event.relatedTarget;

        document.getElementById('hapusIdReviewer').value =
            tombol.getAttribute('data-id') || '';

        document.getElementById('hapusNamaReviewer').textContent =
            tombol.getAttribute('data-nama') || '';
    });

    // Validasi form edit
    const formEdit = document.getElementById('formEditReviewer');

    formEdit.addEventListener('submit', function (event) {

        const password = document.getElementById('editPassword').value;
        const konfirmasi = document.getElementById('editKonfirmasiPassword').value;

        if (password !== '' && password.length < 8) {
            event.preventDefault();
            alert('Password baru minimal 8 karakter.');
            return;
        }

        if (password !== konfirmasi) {
            event.preventDefault();
            alert('Konfirmasi password baru tidak sesuai.');
        }
    });

});
</script>

<?php include 'footer.php'; ?>
