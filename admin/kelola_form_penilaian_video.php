
<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

/* =====================================================
   CEK LOGIN ADMIN
===================================================== */

if (!isset($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

/* =====================================================
   FUNGSI BANTU
===================================================== */

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirectHalaman($status)
{
    header('Location: kelola_form_penilaian_video.php?status=' . urlencode($status));
    exit;
}

function cekCSRF()
{
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_penilaian_video']) ||
        !hash_equals($_SESSION['csrf_penilaian_video'], $_POST['csrf_token'])
    ) {
        redirectHalaman('csrf_error');
    }
}

function buatKode($kode)
{
    return preg_match('/^[a-zA-Z0-9_-]+$/', $kode);
}

if (empty($_SESSION['csrf_penilaian_video'])) {
    $_SESSION['csrf_penilaian_video'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_penilaian_video'];

/* =====================================================
   PROSES TAMBAH / EDIT / HAPUS
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cekCSRF();

    $aksi = $_POST['aksi'] ?? '';

    /* ================================================
       SIMPAN KELOMPOK
    ================================================ */

    if ($aksi === 'simpan_kelompok') {

        $id = (int) ($_POST['id_kelompok'] ?? 0);
        $kode = trim($_POST['kode_kelompok'] ?? '');
        $nama = trim($_POST['nama_kelompok'] ?? '');
        $urutan = (int) ($_POST['urutan'] ?? 0);
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        if ($kode === '' || $nama === '') {
            redirectHalaman('data_kosong');
        }

        if (!buatKode($kode)) {
            redirectHalaman('kode_invalid');
        }

        if ($urutan < 0) {
            redirectHalaman('urutan_invalid');
        }

        if ($id > 0) {

            $stmt = $koneksi->prepare("
                UPDATE form_penilaian_video_kelompok
                SET kode_kelompok = ?,
                    nama_kelompok = ?,
                    urutan = ?,
                    aktif = ?
                WHERE id_kelompok = ?
            ");

            $stmt->bind_param(
                "ssiii",
                $kode,
                $nama,
                $urutan,
                $aktif,
                $id
            );

        } else {

            $stmt = $koneksi->prepare("
                INSERT INTO form_penilaian_video_kelompok
                (kode_kelompok, nama_kelompok, urutan, aktif)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssii",
                $kode,
                $nama,
                $urutan,
                $aktif
            );
        }

        if (!$stmt->execute()) {
            $stmt->close();
            redirectHalaman('gagal_simpan_kelompok');
        }

        $stmt->close();

        redirectHalaman($id > 0 ? 'kelompok_diubah' : 'kelompok_ditambahkan');
    }

    /* ================================================
       HAPUS KELOMPOK
    ================================================ */

    if ($aksi === 'hapus_kelompok') {

        $id = (int) ($_POST['id_kelompok'] ?? 0);

        if ($id <= 0) {
            redirectHalaman('id_invalid');
        }

        $stmt = $koneksi->prepare("
            DELETE FROM form_penilaian_video_kelompok
            WHERE id_kelompok = ?
        ");

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            $stmt->close();
            redirectHalaman('gagal_hapus_kelompok');
        }

        $stmt->close();

        redirectHalaman('kelompok_dihapus');
    }

    /* ================================================
       AKTIF / NONAKTIF KELOMPOK
    ================================================ */

    if ($aksi === 'toggle_kelompok') {

        $id = (int) ($_POST['id_kelompok'] ?? 0);

        $stmt = $koneksi->prepare("
            UPDATE form_penilaian_video_kelompok
            SET aktif = IF(aktif = 1, 0, 1)
            WHERE id_kelompok = ?
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        redirectHalaman('status_kelompok_diubah');
    }

    /* ================================================
       SIMPAN KRITERIA
    ================================================ */

    if ($aksi === 'simpan_kriteria') {

        $id = (int) ($_POST['id_kriteria'] ?? 0);
        $idKelompok = (int) ($_POST['id_kelompok'] ?? 0);

        $kode = trim($_POST['kode_kriteria'] ?? '');
        $nama = trim($_POST['nama_kriteria'] ?? '');
        $bobot = (float) ($_POST['bobot'] ?? 0);
        $keterangan = trim($_POST['keterangan'] ?? '');
        $opsional = isset($_POST['opsional']) ? 1 : 0;
        $grupPilihan = trim($_POST['grup_pilihan'] ?? '');
        $urutan = (int) ($_POST['urutan'] ?? 0);
        $aktif = isset($_POST['aktif']) ? 1 : 0;

        if (
            $idKelompok <= 0 ||
            $kode === '' ||
            $nama === ''
        ) {
            redirectHalaman('data_kosong');
        }

        if (!buatKode($kode)) {
            redirectHalaman('kode_invalid');
        }

        if ($bobot < 0 || $bobot > 100) {
            redirectHalaman('bobot_invalid');
        }

        if ($urutan < 0) {
            redirectHalaman('urutan_invalid');
        }

        if ($grupPilihan === '') {
            $grupPilihan = null;
        }

        // Pastikan kelompok yang dipilih tersedia.
        $cekKelompok = $koneksi->prepare("
            SELECT id_kelompok
            FROM form_penilaian_video_kelompok
            WHERE id_kelompok = ?
        ");

        $cekKelompok->bind_param("i", $idKelompok);
        $cekKelompok->execute();
        $hasilKelompok = $cekKelompok->get_result();

        if ($hasilKelompok->num_rows === 0) {
            $cekKelompok->close();
            redirectHalaman('kelompok_tidak_ditemukan');
        }

        $cekKelompok->close();

        if ($id > 0) {

            $stmt = $koneksi->prepare("
                UPDATE form_penilaian_video_kriteria
                SET id_kelompok = ?,
                    kode_kriteria = ?,
                    nama_kriteria = ?,
                    bobot = ?,
                    keterangan = ?,
                    opsional = ?,
                    grup_pilihan = ?,
                    urutan = ?,
                    aktif = ?
                WHERE id_kriteria = ?
            ");

            $stmt->bind_param(
                "issdsisiii",
                $idKelompok,
                $kode,
                $nama,
                $bobot,
                $keterangan,
                $opsional,
                $grupPilihan,
                $urutan,
                $aktif,
                $id
            );

        } else {

            $stmt = $koneksi->prepare("
                INSERT INTO form_penilaian_video_kriteria
                (
                    id_kelompok,
                    kode_kriteria,
                    nama_kriteria,
                    bobot,
                    keterangan,
                    opsional,
                    grup_pilihan,
                    urutan,
                    aktif
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "issdsisii",
                $idKelompok,
                $kode,
                $nama,
                $bobot,
                $keterangan,
                $opsional,
                $grupPilihan,
                $urutan,
                $aktif
            );
        }

        if (!$stmt->execute()) {
            $stmt->close();
            redirectHalaman('gagal_simpan_kriteria');
        }

        $stmt->close();

        redirectHalaman($id > 0 ? 'kriteria_diubah' : 'kriteria_ditambahkan');
    }

    /* ================================================
       HAPUS KRITERIA
    ================================================ */

    if ($aksi === 'hapus_kriteria') {

        $id = (int) ($_POST['id_kriteria'] ?? 0);

        if ($id <= 0) {
            redirectHalaman('id_invalid');
        }

        $stmt = $koneksi->prepare("
            DELETE FROM form_penilaian_video_kriteria
            WHERE id_kriteria = ?
        ");

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            $stmt->close();
            redirectHalaman('gagal_hapus_kriteria');
        }

        $stmt->close();

        redirectHalaman('kriteria_dihapus');
    }

    /* ================================================
       AKTIF / NONAKTIF KRITERIA
    ================================================ */

    if ($aksi === 'toggle_kriteria') {

        $id = (int) ($_POST['id_kriteria'] ?? 0);

        $stmt = $koneksi->prepare("
            UPDATE form_penilaian_video_kriteria
            SET aktif = IF(aktif = 1, 0, 1)
            WHERE id_kriteria = ?
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        redirectHalaman('status_kriteria_diubah');
    }
}

/* =====================================================
   AMBIL DATA KELOMPOK
===================================================== */

$dataKelompok = [];

$queryKelompok = $koneksi->query("
    SELECT *
    FROM form_penilaian_video_kelompok
    ORDER BY urutan ASC, id_kelompok ASC
");

while ($row = $queryKelompok->fetch_assoc()) {
    $dataKelompok[] = $row;
}

/* =====================================================
   AMBIL DATA KRITERIA
===================================================== */

$dataKriteria = [];

$queryKriteria = $koneksi->query("
    SELECT
        k.*,
        g.nama_kelompok,
        g.kode_kelompok
    FROM form_penilaian_video_kriteria k
    INNER JOIN form_penilaian_video_kelompok g
        ON k.id_kelompok = g.id_kelompok
    ORDER BY g.urutan ASC, k.urutan ASC, k.id_kriteria ASC
");

while ($row = $queryKriteria->fetch_assoc()) {
    $dataKriteria[] = $row;
}

/* =====================================================
   DATA STATISTIK
===================================================== */

$totalKelompok = count($dataKelompok);
$totalKriteria = count($dataKriteria);

$kelompokAktif = 0;
$kriteriaAktif = 0;

foreach ($dataKelompok as $item) {
    if ((int) $item['aktif'] === 1) {
        $kelompokAktif++;
    }
}

foreach ($dataKriteria as $item) {
    if ((int) $item['aktif'] === 1) {
        $kriteriaAktif++;
    }
}

/* =====================================================
   DATA EDIT
===================================================== */

$editKelompok = null;
$editKriteria = null;

if (isset($_GET['edit_kelompok'])) {

    $idEdit = (int) $_GET['edit_kelompok'];

    foreach ($dataKelompok as $item) {
        if ((int) $item['id_kelompok'] === $idEdit) {
            $editKelompok = $item;
            break;
        }
    }
}

if (isset($_GET['edit_kriteria'])) {

    $idEdit = (int) $_GET['edit_kriteria'];

    foreach ($dataKriteria as $item) {
        if ((int) $item['id_kriteria'] === $idEdit) {
            $editKriteria = $item;
            break;
        }
    }
}

$status = $_GET['status'] ?? '';

$pesanStatus = [
    'kelompok_ditambahkan' => 'Kelompok penilaian berhasil ditambahkan.',
    'kelompok_diubah' => 'Kelompok penilaian berhasil diperbarui.',
    'kelompok_dihapus' => 'Kelompok penilaian berhasil dihapus.',
    'status_kelompok_diubah' => 'Status kelompok berhasil diperbarui.',
    'kriteria_ditambahkan' => 'Kriteria penilaian berhasil ditambahkan.',
    'kriteria_diubah' => 'Kriteria penilaian berhasil diperbarui.',
    'kriteria_dihapus' => 'Kriteria penilaian berhasil dihapus.',
    'status_kriteria_diubah' => 'Status kriteria berhasil diperbarui.',
    'data_kosong' => 'Mohon lengkapi data yang wajib diisi.',
    'kode_invalid' => 'Kode hanya boleh berisi huruf, angka, garis bawah, dan tanda hubung.',
    'bobot_invalid' => 'Bobot harus berada di antara 0 sampai 100.',
    'urutan_invalid' => 'Urutan tidak boleh kurang dari 0.',
    'id_invalid' => 'Data yang dipilih tidak valid.',
    'kelompok_tidak_ditemukan' => 'Kelompok penilaian tidak ditemukan.',
    'gagal_simpan_kelompok' => 'Gagal menyimpan kelompok. Pastikan kode belum digunakan.',
    'gagal_hapus_kelompok' => 'Gagal menghapus kelompok.',
    'gagal_simpan_kriteria' => 'Gagal menyimpan kriteria. Pastikan kode belum digunakan.',
    'gagal_hapus_kriteria' => 'Gagal menghapus kriteria.',
    'csrf_error' => 'Sesi formulir tidak valid. Silakan coba kembali.'
];

require_once __DIR__ . '/header.php';
?>

<style>
.video-page {
    padding: 24px;
    color: #1e293b;
}

.video-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}

.video-heading h1 {
    font-size: 25px;
    font-weight: 750;
    margin: 0 0 6px;
}

.video-heading p {
    color: #64748b;
    margin: 0;
    font-size: 14px;
}

.video-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 15px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
}

.video-card-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.video-card-title h2 {
    font-size: 17px;
    font-weight: 700;
    margin: 0;
}

.video-card-title p {
    color: #64748b;
    font-size: 13px;
    margin: 5px 0 0;
}

.video-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.video-stat {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 13px;
    padding: 18px;
}

.video-stat span {
    color: #64748b;
    font-size: 13px;
}

.video-stat strong {
    display: block;
    font-size: 25px;
    margin-top: 7px;
    color: #0f172a;
}

.video-btn {
    border: none;
    border-radius: 8px;
    padding: 9px 14px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.video-btn-primary {
    background: #2563eb;
    color: white;
}

.video-btn-primary:hover {
    background: #1d4ed8;
}

.video-btn-edit {
    background: #eff6ff;
    color: #1d4ed8;
}

.video-btn-delete {
    background: #fef2f2;
    color: #dc2626;
}

.video-btn-toggle {
    background: #f1f5f9;
    color: #334155;
}

.video-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.video-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.video-table th {
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    text-align: left;
    padding: 13px 12px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

.video-table td {
    padding: 13px 12px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

.video-table tr:last-child td {
    border-bottom: none;
}

.video-badge {
    display: inline-block;
    border-radius: 20px;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 700;
}

.video-badge-active {
    background: #dcfce7;
    color: #15803d;
}

.video-badge-inactive {
    background: #f1f5f9;
    color: #64748b;
}

.video-badge-option {
    background: #fef3c7;
    color: #92400e;
}

.video-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.video-form-group {
    margin-bottom: 14px;
}

.video-form-group.full {
    grid-column: 1 / -1;
}

.video-form-group label {
    display: block;
    font-size: 13px;
    font-weight: 650;
    margin-bottom: 7px;
    color: #334155;
}

.video-form-group input,
.video-form-group select,
.video-form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    box-sizing: border-box;
    background: white;
}

.video-form-group input:focus,
.video-form-group select:focus,
.video-form-group textarea:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, .1);
}

.video-form-group textarea {
    min-height: 85px;
    resize: vertical;
}

.video-check {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #475569;
    margin: 10px 0;
}

.video-check input {
    width: auto;
}

.video-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 13px;
}

.video-alert-success {
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
    color: #166534;
}

.video-alert-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.video-info {
    padding: 14px 16px;
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 18px;
}

.video-empty {
    text-align: center;
    padding: 28px;
    color: #94a3b8;
}

.video-actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.video-actions form {
    display: inline;
}

.video-form-footer {
    display: flex;
    gap: 9px;
    margin-top: 8px;
    flex-wrap: wrap;
}

.video-section-label {
    font-size: 12px;
    font-weight: 750;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .5px;
    margin-bottom: 12px;
}

@media (max-width: 900px) {
    .video-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .video-page {
        padding: 15px;
    }

    .video-stats,
    .video-form-grid {
        grid-template-columns: 1fr;
    }

    .video-card {
        padding: 16px;
    }
}
</style>

<div class="video-page">

    <!-- HEADER HALAMAN -->
    <div class="video-heading">
        <div>
            <h1>Kelola Form Penilaian Video Digital</h1>
            <p>Atur kelompok dan kriteria penilaian untuk program Video Digital.</p>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($pesanStatus[$status])): ?>

        <?php
        $statusError = in_array($status, [
            'data_kosong',
            'kode_invalid',
            'bobot_invalid',
            'urutan_invalid',
            'id_invalid',
            'kelompok_tidak_ditemukan',
            'gagal_simpan_kelompok',
            'gagal_hapus_kelompok',
            'gagal_simpan_kriteria',
            'gagal_hapus_kriteria',
            'csrf_error'
        ]);
        ?>

        <div class="video-alert <?= $statusError ? 'video-alert-error' : 'video-alert-success' ?>">
            <?= e($pesanStatus[$status]) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="video-stats">

        <div class="video-stat">
            <span>Total Kelompok</span>
            <strong><?= $totalKelompok ?></strong>
        </div>

        <div class="video-stat">
            <span>Kelompok Aktif</span>
            <strong><?= $kelompokAktif ?></strong>
        </div>

        <div class="video-stat">
            <span>Total Kriteria</span>
            <strong><?= $totalKriteria ?></strong>
        </div>

        <div class="video-stat">
            <span>Kriteria Aktif</span>
            <strong><?= $kriteriaAktif ?></strong>
        </div>

    </div>

    <!-- ==========================================
         KELOLA KELOMPOK
    =========================================== -->

    <div class="video-card">

        <div class="video-card-title">
            <div>
                <h2>Kelompok Penilaian</h2>
                <p>Kelompokkan kriteria berdasarkan aspek penilaian Video Digital.</p>
            </div>
        </div>

        <div class="video-info">
            Kelompok penilaian yang tersedia terdiri dari Berkas Administrasi & RPS,
            Jumlah Video, Aspek Pembelajaran & Media, serta Durasi Video.
        </div>

        <div class="video-section-label">
            <?= $editKelompok ? 'Edit Kelompok Penilaian' : 'Tambah Kelompok Penilaian' ?>
        </div>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="aksi" value="simpan_kelompok">

            <input
                type="hidden"
                name="id_kelompok"
                value="<?= e($editKelompok['id_kelompok'] ?? 0) ?>"
            >

            <div class="video-form-grid">

                <div class="video-form-group">
                    <label>Kode Kelompok</label>
                    <input
                        type="text"
                        name="kode_kelompok"
                        placeholder="Contoh: adm_rps"
                        value="<?= e($editKelompok['kode_kelompok'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="video-form-group">
                    <label>Nama Kelompok</label>
                    <input
                        type="text"
                        name="nama_kelompok"
                        placeholder="Masukkan nama kelompok"
                        value="<?= e($editKelompok['nama_kelompok'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="video-form-group">
                    <label>Urutan</label>
                    <input
                        type="number"
                        name="urutan"
                        min="0"
                        value="<?= e($editKelompok['urutan'] ?? 0) ?>"
                        required
                    >
                </div>

                <div class="video-form-group">
                    <label>Status Kelompok</label>
                    <label class="video-check">
                        <input
                            type="checkbox"
                            name="aktif"
                            value="1"
                            <?= !isset($editKelompok) || (int) $editKelompok['aktif'] === 1 ? 'checked' : '' ?>
                        >
                        Aktif
                    </label>
                </div>

            </div>

            <div class="video-form-footer">

                <button type="submit" class="video-btn video-btn-primary">
                    <?= $editKelompok ? 'Simpan Perubahan' : 'Tambah Kelompok' ?>
                </button>

                <?php if ($editKelompok): ?>
                    <a href="kelola_form_penilaian_video.php" class="video-btn video-btn-toggle">
                        Batal Edit
                    </a>
                <?php endif; ?>

            </div>

        </form>

        <hr style="border:none;border-top:1px solid #e2e8f0;margin:25px 0;">

        <div class="video-section-label">Daftar Kelompok Penilaian</div>

        <div class="video-table-wrap">

            <table class="video-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Nama Kelompok</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($dataKelompok)): ?>

                        <tr>
                            <td colspan="6" class="video-empty">
                                Belum ada kelompok penilaian.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($dataKelompok as $index => $kelompok): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <strong><?= e($kelompok['kode_kelompok']) ?></strong>
                                </td>

                                <td><?= e($kelompok['nama_kelompok']) ?></td>

                                <td><?= e($kelompok['urutan']) ?></td>

                                <td>
                                    <?php if ((int) $kelompok['aktif'] === 1): ?>
                                        <span class="video-badge video-badge-active">Aktif</span>
                                    <?php else: ?>
                                        <span class="video-badge video-badge-inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="video-actions">

                                        <a
                                            href="?edit_kelompok=<?= (int) $kelompok['id_kelompok'] ?>"
                                            class="video-btn video-btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="aksi" value="toggle_kelompok">
                                            <input type="hidden" name="id_kelompok" value="<?= (int) $kelompok['id_kelompok'] ?>">

                                            <button type="submit" class="video-btn video-btn-toggle">
                                                <?= (int) $kelompok['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Hapus kelompok ini beserta seluruh kriteria di dalamnya?')"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="aksi" value="hapus_kelompok">
                                            <input type="hidden" name="id_kelompok" value="<?= (int) $kelompok['id_kelompok'] ?>">

                                            <button type="submit" class="video-btn video-btn-delete">
                                                Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- ==========================================
         KELOLA KRITERIA
    =========================================== -->

    <div class="video-card">

        <div class="video-card-title">
            <div>
                <h2>Kriteria Penilaian</h2>
                <p>Atur pertanyaan atau aspek yang digunakan reviewer dalam memberikan penilaian.</p>
            </div>
        </div>

        <div class="video-info">
            <strong>Perhatian:</strong>
            Kriteria v9a dan v9b merupakan pilihan alternatif dalam kelompok durasi.
            Reviewer nantinya hanya perlu mengisi salah satu kriteria tersebut.
            Keduanya tidak boleh dihitung bersamaan.
        </div>

        <div class="video-section-label">
            <?= $editKriteria ? 'Edit Kriteria Penilaian' : 'Tambah Kriteria Penilaian' ?>
        </div>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="aksi" value="simpan_kriteria">

            <input
                type="hidden"
                name="id_kriteria"
                value="<?= e($editKriteria['id_kriteria'] ?? 0) ?>"
            >

            <div class="video-form-grid">

                <div class="video-form-group">
                    <label>Kelompok Penilaian</label>

                    <select name="id_kelompok" required>
                        <option value="">Pilih Kelompok</option>

                        <?php foreach ($dataKelompok as $kelompok): ?>

                            <option
                                value="<?= (int) $kelompok['id_kelompok'] ?>"
                                <?= isset($editKriteria) && (int) $editKriteria['id_kelompok'] === (int) $kelompok['id_kelompok'] ? 'selected' : '' ?>
                            >
                                <?= e($kelompok['nama_kelompok']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="video-form-group">
                    <label>Kode Kriteria</label>

                    <input
                        type="text"
                        name="kode_kriteria"
                        placeholder="Contoh: v1"
                        value="<?= e($editKriteria['kode_kriteria'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="video-form-group full">
                    <label>Nama Kriteria</label>

                    <input
                        type="text"
                        name="nama_kriteria"
                        placeholder="Masukkan nama kriteria penilaian"
                        value="<?= e($editKriteria['nama_kriteria'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="video-form-group">
                    <label>Bobot (%)</label>

                    <input
                        type="number"
                        name="bobot"
                        min="0"
                        max="100"
                        step="0.01"
                        placeholder="Contoh: 2.50"
                        value="<?= e($editKriteria['bobot'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="video-form-group">
                    <label>Urutan</label>

                    <input
                        type="number"
                        name="urutan"
                        min="0"
                        value="<?= e($editKriteria['urutan'] ?? 0) ?>"
                        required
                    >
                </div>

                <div class="video-form-group full">
                    <label>Keterangan Kriteria</label>

                    <textarea
                        name="keterangan"
                        placeholder="Tuliskan penjelasan atau panduan penilaian..."
                    ><?= e($editKriteria['keterangan'] ?? '') ?></textarea>
                </div>

                <div class="video-form-group">
                    <label>Grup Pilihan</label>

                    <select name="grup_pilihan">
                        <option value="">Tidak menggunakan grup pilihan</option>

                        <option
                            value="durasi"
                            <?= isset($editKriteria) && $editKriteria['grup_pilihan'] === 'durasi' ? 'selected' : '' ?>
                        >
                            Durasi Video (v9a / v9b)
                        </option>

                    </select>
                </div>

                <div class="video-form-group">
                    <label>Pengaturan</label>

                    <label class="video-check">
                        <input
                            type="checkbox"
                            name="opsional"
                            value="1"
                            <?= isset($editKriteria) && (int) $editKriteria['opsional'] === 1 ? 'checked' : '' ?>
                        >
                        Kriteria opsional
                    </label>

                    <label class="video-check">
                        <input
                            type="checkbox"
                            name="aktif"
                            value="1"
                            <?= !isset($editKriteria) || (int) $editKriteria['aktif'] === 1 ? 'checked' : '' ?>
                        >
                        Kriteria aktif
                    </label>

                </div>

            </div>

            <div class="video-form-footer">

                <button
                    type="submit"
                    class="video-btn video-btn-primary"
                    <?= empty($dataKelompok) ? 'disabled' : '' ?>
                >
                    <?= $editKriteria ? 'Simpan Perubahan' : 'Tambah Kriteria' ?>
                </button>

                <?php if ($editKriteria): ?>
                    <a href="kelola_form_penilaian_video.php" class="video-btn video-btn-toggle">
                        Batal Edit
                    </a>
                <?php endif; ?>

            </div>

            <?php if (empty($dataKelompok)): ?>
                <p style="color:#dc2626;font-size:12px;margin-top:12px;">
                    Tambahkan kelompok penilaian terlebih dahulu sebelum menambahkan kriteria.
                </p>
            <?php endif; ?>

        </form>

        <hr style="border:none;border-top:1px solid #e2e8f0;margin:25px 0;">

        <div class="video-section-label">Daftar Kriteria Penilaian</div>

        <div class="video-table-wrap">

            <table class="video-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Kelompok</th>
                        <th>Nama Kriteria</th>
                        <th>Bobot</th>
                        <th>Grup Pilihan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($dataKriteria)): ?>

                        <tr>
                            <td colspan="8" class="video-empty">
                                Belum ada kriteria penilaian.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($dataKriteria as $index => $kriteria): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <strong><?= e($kriteria['kode_kriteria']) ?></strong>
                                </td>

                                <td><?= e($kriteria['nama_kelompok']) ?></td>

                                <td>
                                    <strong><?= e($kriteria['nama_kriteria']) ?></strong>

                                    <?php if (!empty($kriteria['keterangan'])): ?>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:4px;">
                                            <?= e($kriteria['keterangan']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ((int) $kriteria['opsional'] === 1): ?>
                                        <div style="margin-top:5px;">
                                            <span class="video-badge video-badge-option">Opsional</span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong><?= number_format((float) $kriteria['bobot'], 2, ',', '.') ?>%</strong>
                                </td>

                                <td>
                                    <?php if (!empty($kriteria['grup_pilihan'])): ?>
                                        <span class="video-badge video-badge-option">
                                            <?= e($kriteria['grup_pilihan']) ?>
                                        </span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ((int) $kriteria['aktif'] === 1): ?>
                                        <span class="video-badge video-badge-active">Aktif</span>
                                    <?php else: ?>
                                        <span class="video-badge video-badge-inactive">Nonaktif</span>
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <div class="video-actions">

                                        <a
                                            href="?edit_kriteria=<?= (int) $kriteria['id_kriteria'] ?>"
                                            class="video-btn video-btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST">

                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="aksi" value="toggle_kriteria">
                                            <input type="hidden" name="id_kriteria" value="<?= (int) $kriteria['id_kriteria'] ?>">

                                            <button type="submit" class="video-btn video-btn-toggle">
                                                <?= (int) $kriteria['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>

                                        </form>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus kriteria ini?')"
                                        >

                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="aksi" value="hapus_kriteria">
                                            <input type="hidden" name="id_kriteria" value="<?= (int) $kriteria['id_kriteria'] ?>">

                                            <button type="submit" class="video-btn video-btn-delete">
                                                Hapus
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
