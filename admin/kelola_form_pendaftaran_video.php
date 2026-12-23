
<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

date_default_timezone_set('Asia/Jakarta');

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectHalaman($status, $pesan)
{
    header(
        'Location: kelola_form_pendaftaran_video.php?status=' .
        urlencode($status) . '&pesan=' . urlencode($pesan)
    );
    exit;
}

if (empty($_SESSION['csrf_form_video'])) {
    $_SESSION['csrf_form_video'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_form_video'];

$tipeInput = [
    'text' => 'Teks Singkat',
    'textarea' => 'Teks Panjang',
    'number' => 'Angka',
    'email' => 'Email',
    'date' => 'Tanggal',
    'select' => 'Dropdown',
    'radio' => 'Pilihan Radio',
    'checkbox' => 'Checkbox'
];

// ======================================================
// PROSES TAMBAH DAN EDIT
// ======================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrf, $token)) {
        redirectHalaman('error', 'Sesi tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {

        $id = (int)($_POST['id'] ?? 0);
        $bagian = $_POST['bagian'] ?? 'C';
        $fieldKey = trim($_POST['field_key'] ?? '');
        $label = trim($_POST['label_pertanyaan'] ?? '');
        $tipe = $_POST['tipe_input'] ?? 'text';
        $opsi = trim($_POST['opsi'] ?? '');
        $urutan = max(1, (int)($_POST['urutan'] ?? 1));
        $wajib = isset($_POST['wajib']) ? 1 : 0;
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        if (!in_array($bagian, ['C', 'D'], true)) {
            redirectHalaman('error', 'Bagian formulir tidak valid.');
        }

        if (
            $fieldKey === '' ||
            !preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $fieldKey)
        ) {
            redirectHalaman(
                'error',
                'Nama field hanya boleh berisi huruf, angka, dan underscore.'
            );
        }

        if ($label === '') {
            redirectHalaman('error', 'Label pertanyaan wajib diisi.');
        }

        if (!array_key_exists($tipe, $tipeInput)) {
            redirectHalaman('error', 'Jenis input tidak valid.');
        }

        if (
            in_array($tipe, ['select', 'radio', 'checkbox'], true) &&
            $opsi === ''
        ) {
            redirectHalaman('error', 'Pilihan jawaban wajib diisi.');
        }

        if ($id > 0) {

            $sql = "
                UPDATE form_pertanyaan_video
                SET
                    bagian = ?,
                    field_key = ?,
                    label_pertanyaan = ?,
                    tipe_input = ?,
                    wajib = ?,
                    opsi = ?,
                    urutan = ?,
                    aktif = ?
                WHERE id = ?
            ";

            $stmt = mysqli_prepare($koneksi, $sql);

            if (!$stmt) {
                redirectHalaman('error', 'Gagal menyiapkan perubahan pertanyaan.');
            }

            mysqli_stmt_bind_param(
                $stmt,
                'ssssisiii',
                $bagian,
                $fieldKey,
                $label,
                $tipe,
                $wajib,
                $opsi,
                $urutan,
                $aktif,
                $id
            );

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);

                if (str_contains($error, 'Duplicate entry')) {
                    redirectHalaman('error', 'Nama field sudah digunakan.');
                }

                redirectHalaman('error', 'Gagal memperbarui pertanyaan.');
            }

            mysqli_stmt_close($stmt);

            redirectHalaman('success', 'Pertanyaan berhasil diperbarui.');

        } else {

            $sql = "
                INSERT INTO form_pertanyaan_video
                (
                    bagian,
                    field_key,
                    label_pertanyaan,
                    tipe_input,
                    wajib,
                    opsi,
                    urutan,
                    aktif
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = mysqli_prepare($koneksi, $sql);

            if (!$stmt) {
                redirectHalaman('error', 'Gagal menyiapkan pertanyaan baru.');
            }

            mysqli_stmt_bind_param(
                $stmt,
                'ssssisii',
                $bagian,
                $fieldKey,
                $label,
                $tipe,
                $wajib,
                $opsi,
                $urutan,
                $aktif
            );

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);

                if (str_contains($error, 'Duplicate entry')) {
                    redirectHalaman('error', 'Nama field sudah digunakan.');
                }

                redirectHalaman('error', 'Gagal menambahkan pertanyaan.');
            }

            mysqli_stmt_close($stmt);

            redirectHalaman('success', 'Pertanyaan berhasil ditambahkan.');
        }
    }

    // ==================================================
    // HAPUS PERTANYAAN
    // ==================================================

    if ($aksi === 'hapus') {

        $id = (int)($_POST['id'] ?? 0);

        $stmt = mysqli_prepare(
            $koneksi,
            "DELETE FROM form_pertanyaan_video WHERE id = ?"
        );

        if (!$stmt) {
            redirectHalaman('error', 'Gagal menyiapkan penghapusan pertanyaan.');
        }

        mysqli_stmt_bind_param($stmt, 'i', $id);

        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            redirectHalaman('error', 'Gagal menghapus pertanyaan.');
        }

        mysqli_stmt_close($stmt);

        redirectHalaman('success', 'Pertanyaan berhasil dihapus.');
    }

    // ==================================================
    // AKTIF / NONAKTIF
    // ==================================================

    if ($aksi === 'toggle') {

        $id = (int)($_POST['id'] ?? 0);

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE form_pertanyaan_video
             SET aktif = IF(aktif = 1, 0, 1)
             WHERE id = ?"
        );

        if (!$stmt) {
            redirectHalaman('error', 'Gagal mengubah status pertanyaan.');
        }

        mysqli_stmt_bind_param($stmt, 'i', $id);

        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            redirectHalaman('error', 'Gagal mengubah status pertanyaan.');
        }

        mysqli_stmt_close($stmt);

        redirectHalaman('success', 'Status pertanyaan berhasil diubah.');
    }
}

// ======================================================
// DATA EDIT
// ======================================================

$dataEdit = null;

if (isset($_GET['edit'])) {

    $idEdit = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM form_pertanyaan_video WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, 'i', $idEdit);
    mysqli_stmt_execute($stmt);

    $resultEdit = mysqli_stmt_get_result($stmt);
    $dataEdit = mysqli_fetch_assoc($resultEdit);

    mysqli_stmt_close($stmt);
}

// ======================================================
// DATA PERTANYAAN
// ======================================================

$resultC = mysqli_query(
    $koneksi,
    "SELECT * FROM form_pertanyaan_video
     WHERE bagian = 'C'
     ORDER BY urutan ASC, id ASC"
);

$resultD = mysqli_query(
    $koneksi,
    "SELECT * FROM form_pertanyaan_video
     WHERE bagian = 'D'
     ORDER BY urutan ASC, id ASC"
);

$statistik = mysqli_fetch_assoc(
    mysqli_query(
        $koneksi,
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(aktif = 1), 0) AS aktif,
            COALESCE(SUM(aktif = 0), 0) AS nonaktif
         FROM form_pertanyaan_video"
    )
);

include 'header.php';
?>

<style>
.video-management {
    color: #263445;
    padding-bottom: 35px;
}

.video-management .page-heading {
    font-size: 25px;
    font-weight: 750;
    margin-bottom: 6px;
}

.video-management .page-description {
    color: #8995a3;
    font-size: 13px;
}

.video-management .top-button {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
}

.video-management .top-button a {
    text-decoration: none;
    padding: 10px 15px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.video-management .btn-back {
    background: #e9f8ff;
    color: #1598cc;
    border: 1px solid #c9edfc;
}

/* PREVIEW FORM DOSEN */

.video-management .preview-card {
    background: linear-gradient(110deg, #f0faff 0%, #ffffff 75%);
    border: 1px solid #d9effb;
    border-radius: 14px;
    padding: 19px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 24px;
}

.video-management .preview-icon {
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #dff4ff;
    color: #159ed4;
    border-radius: 12px;
    font-size: 19px;
}

.video-management .preview-title {
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 5px;
    color: #29465b;
}

.video-management .preview-description {
    font-size: 12px;
    color: #8193a1;
    margin: 0;
    line-height: 1.6;
}

.video-management .btn-preview {
    flex-shrink: 0;
    background: #35b9eb;
    color: white;
    text-decoration: none;
    border-radius: 9px;
    padding: 11px 16px;
    font-size: 12px;
    font-weight: 650;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: .2s;
}

.video-management .btn-preview:hover {
    background: #159ed4;
    color: white;
    transform: translateY(-1px);
}

.video-management .stat-card,
.video-management .content-card {
    background: #fff;
    border: 1px solid #e9eef3;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(30, 50, 70, .025);
}

.video-management .stat-card {
    padding: 19px;
    height: 100%;
}

.video-management .stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf8ff;
    color: #36b8ec;
    margin-bottom: 14px;
}

.video-management .stat-number {
    font-size: 26px;
    font-weight: 750;
    margin-bottom: 2px;
}

.video-management .stat-label {
    font-size: 12px;
    color: #8b96a3;
}

.video-management .content-card {
    padding: 23px;
    margin-bottom: 22px;
}

.video-management .card-heading {
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 5px;
}

.video-management .card-description {
    font-size: 12px;
    color: #8995a3;
}

.video-management .form-label {
    font-size: 12px;
    font-weight: 650;
    color: #526174;
    margin-bottom: 7px;
}

.video-management .form-control,
.video-management .form-select {
    border-radius: 8px;
    border: 1px solid #dfe6ed;
    padding: 10px 12px;
    font-size: 13px;
}

.video-management .form-control:focus,
.video-management .form-select:focus {
    border-color: #4ac4f3;
    box-shadow: 0 0 0 3px rgba(74,196,243,.12);
}

.video-management .btn-save {
    background: #4ac4f3;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 10px 18px;
    font-weight: 650;
    font-size: 13px;
}

.video-management .btn-save:hover {
    background: #27b1e6;
    color: white;
}

.video-management .table th {
    background: #f8fafc;
    color: #718093;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    padding: 12px;
}

.video-management .table td {
    font-size: 12px;
    padding: 12px;
    vertical-align: middle;
}

.video-management .field-code {
    display: inline-block;
    background: #f0f5f9;
    padding: 5px 8px;
    border-radius: 6px;
    color: #47627a;
    font-family: monospace;
    font-size: 11px;
}

.video-management .status-active {
    color: #168653;
    background: #e8f8ef;
}

.video-management .status-inactive {
    color: #788594;
    background: #f0f2f4;
}

.video-management .status-active,
.video-management .status-inactive {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.video-management .action-group {
    display: flex;
    gap: 5px;
}

.video-management .action-group .btn {
    font-size: 11px;
    border-radius: 7px;
    padding: 6px 9px;
}

.video-management .section-tag {
    display: inline-block;
    background: #eaf8ff;
    color: #219ccf;
    font-size: 10px;
    font-weight: 700;
    padding: 5px 9px;
    border-radius: 6px;
    margin-bottom: 9px;
}

.video-management .help-box {
    background: #f5fbff;
    border: 1px solid #d9f0fc;
    color: #58788c;
    padding: 12px 14px;
    border-radius: 9px;
    font-size: 12px;
}

.video-management .form-check-label {
    font-size: 12px;
    color: #526174;
}

@media (max-width: 576px) {
    .video-management .preview-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .video-management .btn-preview {
        width: 100%;
        justify-content: center;
    }
}
</style>

<div class="video-management">

    <!-- HEADER HALAMAN -->

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">

        <div>
            <h3 class="page-heading">
                Kelola Form Video Digital
            </h3>

            <p class="page-description mb-0">
                Pengaturan pertanyaan formulir pendaftaran Program Fasilitasi Video Digital.
            </p>
        </div>

        <div class="top-button">

            <a href="kelola_form_pendaftaran.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Form Pendaftaran
            </a>

        </div>

    </div>

    <!-- KOTAK PREVIEW FORM DOSEN -->

    <div class="preview-card">

        <div class="d-flex align-items-center gap-3">

            <div class="preview-icon">
                <i class="fas fa-desktop"></i>
            </div>

            <div>
                <h6 class="preview-title">
                    Preview Form Dosen
                </h6>

                <p class="preview-description">
                    Lihat tampilan formulir pendaftaran Video Digital sebagaimana yang akan dilihat oleh dosen.
                </p>
            </div>

        </div>

        <a href="preview_form_pendaftaran_video.php"
           target="_blank"
           rel="noopener noreferrer"
           class="btn-preview">

            <i class="fas fa-eye"></i>
            Lihat Preview Form

            <i class="fas fa-external-link-alt"></i>

        </a>

    </div>

    <!-- NOTIFIKASI -->

    <?php if (isset($_GET['status'])): ?>

        <div class="alert alert-<?= $_GET['status'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">

            <?= h($_GET['pesan'] ?? '') ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <!-- STATISTIK -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fas fa-list-ul"></i>
                </div>

                <div class="stat-number">
                    <?= (int)($statistik['total'] ?? 0) ?>
                </div>

                <div class="stat-label">
                    Total Pertanyaan
                </div>

            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>

                <div class="stat-number">
                    <?= (int)($statistik['aktif'] ?? 0) ?>
                </div>

                <div class="stat-label">
                    Pertanyaan Aktif
                </div>

            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fas fa-eye-slash"></i>
                </div>

                <div class="stat-number">
                    <?= (int)($statistik['nonaktif'] ?? 0) ?>
                </div>

                <div class="stat-label">
                    Pertanyaan Nonaktif
                </div>

            </div>
        </div>

    </div>

    <!-- FORM TAMBAH / EDIT -->

    <div class="content-card">

        <div class="mb-4">

            <span class="section-tag">
                PENGATURAN FORMULIR
            </span>

            <h5 class="card-heading">
                <?= $dataEdit ? 'Edit Pertanyaan' : 'Tambah Pertanyaan Baru' ?>
            </h5>

            <p class="card-description mb-0">
                Tambahkan atau ubah pertanyaan yang digunakan pada formulir pendaftaran.
            </p>

        </div>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="aksi" value="simpan">

            <input type="hidden"
                   name="id"
                   value="<?= (int)($dataEdit['id'] ?? 0) ?>">

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">
                        Bagian Formulir *
                    </label>

                    <select name="bagian" class="form-select" required>

                        <option value="C"
                            <?= ($dataEdit['bagian'] ?? 'C') === 'C' ? 'selected' : '' ?>>
                            Lampiran C - Surat Pernyataan
                        </option>

                        <option value="D"
                            <?= ($dataEdit['bagian'] ?? '') === 'D' ? 'selected' : '' ?>>
                            Lampiran D - Proposal
                        </option>

                    </select>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Nama Field / Key JSON *
                    </label>

                    <input type="text"
                           name="field_key"
                           class="form-control"
                           placeholder="Contoh: c_nama"
                           value="<?= h($dataEdit['field_key'] ?? '') ?>"
                           required>

                    <small class="text-muted">
                        Gunakan nama unik tanpa spasi.
                    </small>

                </div>

                <div class="col-12">

                    <label class="form-label">
                        Label Pertanyaan *
                    </label>

                    <input type="text"
                           name="label_pertanyaan"
                           class="form-control"
                           placeholder="Masukkan label pertanyaan"
                           value="<?= h($dataEdit['label_pertanyaan'] ?? '') ?>"
                           required>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Jenis Input
                    </label>

                    <select name="tipe_input"
                            id="tipe_input"
                            class="form-select"
                            onchange="aturOpsi()">

                        <?php foreach ($tipeInput as $key => $value): ?>

                            <option value="<?= h($key) ?>"
                                <?= ($dataEdit['tipe_input'] ?? 'text') === $key ? 'selected' : '' ?>>

                                <?= h($value) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Urutan Pertanyaan
                    </label>

                    <input type="number"
                           name="urutan"
                           class="form-control"
                           min="1"
                           value="<?= (int)($dataEdit['urutan'] ?? 1) ?>"
                           required>

                </div>

                <div class="col-12" id="opsi_container">

                    <label class="form-label">
                        Pilihan Jawaban
                    </label>

                    <textarea name="opsi"
                              class="form-control"
                              rows="4"
                              placeholder="Satu pilihan untuk setiap baris"><?= h($dataEdit['opsi'] ?? '') ?></textarea>

                    <small class="text-muted">
                        Masukkan satu pilihan jawaban untuk setiap baris.
                    </small>

                </div>

                <div class="col-12">

                    <div class="help-box">
                        <i class="fas fa-info-circle me-1"></i>
                        Nama field digunakan sebagai identitas data jawaban. Pastikan setiap field memiliki nama yang berbeda.
                    </div>

                </div>

                <div class="col-12">

                    <div class="d-flex gap-4 flex-wrap">

                        <div class="form-check">

                            <input type="checkbox"
                                   class="form-check-input"
                                   id="wajib"
                                   name="wajib"
                                   value="1"
                                   <?= !empty($dataEdit['wajib']) ? 'checked' : '' ?>>

                            <label class="form-check-label" for="wajib">
                                Wajib diisi
                            </label>

                        </div>

                        <div class="form-check">

                            <input type="checkbox"
                                   class="form-check-input"
                                   id="aktif"
                                   name="aktif"
                                   value="1"
                                   <?= !isset($dataEdit) || !empty($dataEdit['aktif']) ? 'checked' : '' ?>>

                            <label class="form-check-label" for="aktif">
                                Aktifkan pertanyaan
                            </label>

                        </div>

                    </div>

                </div>

                <div class="col-12">

                    <hr>

                    <div class="d-flex gap-2 flex-wrap">

                        <button type="submit" class="btn-save">

                            <i class="fas fa-save me-1"></i>

                            <?= $dataEdit ? 'Simpan Perubahan' : 'Tambah Pertanyaan' ?>

                        </button>

                        <?php if ($dataEdit): ?>

                            <a href="kelola_form_pendaftaran_video.php"
                               class="btn btn-light border"
                               style="font-size:13px;">

                                Batal Edit

                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </form>

    </div>

    <!-- TABEL PERTANYAAN -->

    <?php
    function tampilkanTabel($result, $bagian, $tipeInput, $csrf)
    {
    ?>

        <div class="content-card">

            <div class="mb-3">

                <span class="section-tag">
                    LAMPIRAN <?= h($bagian) ?>
                </span>

                <h5 class="card-heading">
                    <?= $bagian === 'C'
                        ? 'Surat Pernyataan'
                        : 'Proposal' ?>
                </h5>

                <p class="card-description mb-0">
                    Daftar pertanyaan pada Lampiran <?= h($bagian) ?>.
                </p>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover mb-0">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Field</th>
                            <th>Label Pertanyaan</th>
                            <th>Jenis Input</th>
                            <th>Wajib</th>
                            <th>Urutan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && mysqli_num_rows($result) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <span class="field-code">
                                        <?= h($row['field_key']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= h($row['label_pertanyaan']) ?>
                                </td>

                                <td>
                                    <?= h($tipeInput[$row['tipe_input']] ?? $row['tipe_input']) ?>
                                </td>

                                <td>
                                    <?= $row['wajib']
                                        ? '<span class="text-danger fw-bold">Ya</span>'
                                        : 'Tidak' ?>
                                </td>

                                <td>
                                    <?= (int)$row['urutan'] ?>
                                </td>

                                <td>

                                    <?php if ($row['aktif']): ?>

                                        <span class="status-active">
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="status-inactive">
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="action-group">

                                        <a href="?edit=<?= (int)$row['id'] ?>"
                                           class="btn btn-warning text-white"
                                           title="Edit">

                                            <i class="fas fa-edit"></i>

                                        </a>

                                        <form method="POST">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= h($csrf) ?>">

                                            <input type="hidden"
                                                   name="aksi"
                                                   value="toggle">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= (int)$row['id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-info text-white"
                                                    title="Ubah status">

                                                <i class="fas fa-power-off"></i>

                                            </button>

                                        </form>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus pertanyaan ini?')">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= h($csrf) ?>">

                                            <input type="hidden"
                                                   name="aksi"
                                                   value="hapus">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= (int)$row['id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-danger"
                                                    title="Hapus">

                                                <i class="fas fa-trash"></i>

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">

                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>

                                Belum ada pertanyaan pada Lampiran <?= h($bagian) ?>.

                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php
    }
    ?>

    <?php tampilkanTabel($resultC, 'C', $tipeInput, $csrf); ?>

    <?php tampilkanTabel($resultD, 'D', $tipeInput, $csrf); ?>

</div>

<script>
function aturOpsi() {

    const tipe = document.getElementById('tipe_input').value;

    const container = document.getElementById('opsi_container');

    const membutuhkanOpsi = [
        'select',
        'radio',
        'checkbox'
    ];

    container.style.display =
        membutuhkanOpsi.includes(tipe) ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', aturOpsi);
</script>

<?php include 'footer.php'; ?>
