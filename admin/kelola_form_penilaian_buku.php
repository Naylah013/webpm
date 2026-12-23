
<?php
/*
 * admin/kelola_form_penilaian_buku.php
 * Kelola instrumen penilaian Buku ISBN.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../koneksi.php';

if (empty($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia.');
}

mysqli_set_charset($koneksi, 'utf8mb4');

if (empty($_SESSION['csrf_penilaian_buku'])) {
    $_SESSION['csrf_penilaian_buku'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_penilaian_buku'];

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function kembali($status, $jenis = 'success')
{
    header(
        'Location: kelola_form_penilaian_buku.php?status=' .
        urlencode($status) . '&jenis=' . urlencode($jenis)
    );
    exit;
}

/* ==========================================
   PROSES DATA
========================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        kembali('Token keamanan tidak valid. Silakan coba lagi.', 'danger');
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        /* TAMBAH KELOMPOK */
        if ($aksi === 'tambah_kelompok') {

            $kode = trim($_POST['kode_kelompok'] ?? '');
            $nama = trim($_POST['nama_kelompok'] ?? '');
            $urutan = max(1, (int)($_POST['urutan'] ?? 1));

            if ($kode === '' || $nama === '') {
                kembali('Kode dan nama kelompok wajib diisi.', 'danger');
            }

            $stmt = $koneksi->prepare("
                INSERT INTO form_penilaian_buku_kelompok
                    (kode_kelompok, nama_kelompok, urutan, aktif)
                VALUES (?, ?, ?, 1)
            ");

            $stmt->bind_param('ssi', $kode, $nama, $urutan);
            $stmt->execute();
            $stmt->close();

            kembali('Kelompok penilaian berhasil ditambahkan.');
        }

        /* EDIT KELOMPOK */
        elseif ($aksi === 'edit_kelompok') {

            $id = (int)($_POST['id_kelompok'] ?? 0);
            $kode = trim($_POST['kode_kelompok'] ?? '');
            $nama = trim($_POST['nama_kelompok'] ?? '');
            $urutan = max(1, (int)($_POST['urutan'] ?? 1));
            $aktif = isset($_POST['aktif']) ? 1 : 0;

            if (!$id || $kode === '' || $nama === '') {
                kembali('Data kelompok belum lengkap.', 'danger');
            }

            $stmt = $koneksi->prepare("
                UPDATE form_penilaian_buku_kelompok
                SET kode_kelompok = ?,
                    nama_kelompok = ?,
                    urutan = ?,
                    aktif = ?
                WHERE id_kelompok = ?
            ");

            $stmt->bind_param('ssiii', $kode, $nama, $urutan, $aktif, $id);
            $stmt->execute();
            $stmt->close();

            kembali('Kelompok penilaian berhasil diperbarui.');
        }

        /* HAPUS KELOMPOK */
        elseif ($aksi === 'hapus_kelompok') {

            $id = (int)($_POST['id_kelompok'] ?? 0);

            if (!$id) {
                kembali('ID kelompok tidak valid.', 'danger');
            }

            $stmt = $koneksi->prepare("
                SELECT COUNT(*) AS total
                FROM form_penilaian_buku_kriteria
                WHERE id_kelompok = ?
            ");

            $stmt->bind_param('i', $id);
            $stmt->execute();
            $jumlah = (int)$stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();

            if ($jumlah > 0) {
                kembali(
                    'Kelompok tidak dapat dihapus karena masih memiliki kriteria.',
                    'warning'
                );
            }

            $stmt = $koneksi->prepare("
                DELETE FROM form_penilaian_buku_kelompok
                WHERE id_kelompok = ?
            ");

            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            kembali('Kelompok berhasil dihapus.');
        }

        /* TAMBAH KRITERIA */
        elseif ($aksi === 'tambah_kriteria') {

            $idKelompok = (int)($_POST['id_kelompok'] ?? 0);
            $kode = trim($_POST['kode_kriteria'] ?? '');
            $nama = trim($_POST['nama_kriteria'] ?? '');
            $bobot = (float)($_POST['bobot'] ?? 0);
            $jenis = $_POST['jenis_buku'] ?? 'semua';
            $keterangan = trim($_POST['keterangan'] ?? '');
            $opsional = isset($_POST['opsional']) ? 1 : 0;
            $urutan = max(1, (int)($_POST['urutan'] ?? 1));

            if (!$idKelompok || $kode === '' || $nama === '') {
                kembali('Kelompok, kode, dan nama kriteria wajib diisi.', 'danger');
            }

            if ($bobot < 0) {
                kembali('Bobot tidak boleh negatif.', 'danger');
            }

            if (!in_array($jenis, ['semua', 'isi_buku', 'pedoman_panduan'], true)) {
                kembali('Jenis buku tidak valid.', 'danger');
            }

            $stmt = $koneksi->prepare("
                INSERT INTO form_penilaian_buku_kriteria (
                    id_kelompok,
                    kode_kriteria,
                    nama_kriteria,
                    bobot,
                    jenis_buku,
                    keterangan,
                    opsional,
                    urutan,
                    aktif
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");

            $stmt->bind_param(
                'issdssii',
                $idKelompok,
                $kode,
                $nama,
                $bobot,
                $jenis,
                $keterangan,
                $opsional,
                $urutan
            );

            $stmt->execute();
            $stmt->close();

            kembali('Kriteria penilaian berhasil ditambahkan.');
        }

        /* EDIT KRITERIA */
        elseif ($aksi === 'edit_kriteria') {

            $id = (int)($_POST['id_kriteria'] ?? 0);
            $idKelompok = (int)($_POST['id_kelompok'] ?? 0);
            $kode = trim($_POST['kode_kriteria'] ?? '');
            $nama = trim($_POST['nama_kriteria'] ?? '');
            $bobot = (float)($_POST['bobot'] ?? 0);
            $jenis = $_POST['jenis_buku'] ?? 'semua';
            $keterangan = trim($_POST['keterangan'] ?? '');
            $opsional = isset($_POST['opsional']) ? 1 : 0;
            $urutan = max(1, (int)($_POST['urutan'] ?? 1));
            $aktif = isset($_POST['aktif']) ? 1 : 0;

            if (!$id || !$idKelompok || $kode === '' || $nama === '') {
                kembali('Data kriteria belum lengkap.', 'danger');
            }

            if ($bobot < 0) {
                kembali('Bobot tidak boleh negatif.', 'danger');
            }

            if (!in_array($jenis, ['semua', 'isi_buku', 'pedoman_panduan'], true)) {
                kembali('Jenis buku tidak valid.', 'danger');
            }

            $stmt = $koneksi->prepare("
                UPDATE form_penilaian_buku_kriteria
                SET
                    id_kelompok = ?,
                    kode_kriteria = ?,
                    nama_kriteria = ?,
                    bobot = ?,
                    jenis_buku = ?,
                    keterangan = ?,
                    opsional = ?,
                    urutan = ?,
                    aktif = ?
                WHERE id_kriteria = ?
            ");

            $stmt->bind_param(
                'issdssiiii',
                $idKelompok,
                $kode,
                $nama,
                $bobot,
                $jenis,
                $keterangan,
                $opsional,
                $urutan,
                $aktif,
                $id
            );

            $stmt->execute();
            $stmt->close();

            kembali('Kriteria penilaian berhasil diperbarui.');
        }

        /* HAPUS KRITERIA */
        elseif ($aksi === 'hapus_kriteria') {

            $id = (int)($_POST['id_kriteria'] ?? 0);

            if (!$id) {
                kembali('ID kriteria tidak valid.', 'danger');
            }

            $stmt = $koneksi->prepare("
                DELETE FROM form_penilaian_buku_kriteria
                WHERE id_kriteria = ?
            ");

            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            kembali('Kriteria berhasil dihapus.');
        }

        else {
            kembali('Aksi tidak dikenali.', 'danger');
        }

    } catch (Throwable $ex) {

        $pesanError = $ex->getMessage();

        if (str_contains($pesanError, 'Duplicate entry')) {
            $pesanError = 'Kode kelompok atau kode kriteria sudah digunakan.';
        }

        kembali('Gagal memproses data: ' . $pesanError, 'danger');
    }
}

/* ==========================================
   AMBIL DATA
========================================== */

$resultKelompok = $koneksi->query("
    SELECT *
    FROM form_penilaian_buku_kelompok
    ORDER BY urutan ASC, id_kelompok ASC
");

$kelompok = [];

while ($row = $resultKelompok->fetch_assoc()) {
    $kelompok[] = $row;
}

$resultKriteria = $koneksi->query("
    SELECT
        k.*,
        g.nama_kelompok,
        g.kode_kelompok
    FROM form_penilaian_buku_kriteria k
    INNER JOIN form_penilaian_buku_kelompok g
        ON g.id_kelompok = k.id_kelompok
    ORDER BY g.urutan ASC, k.urutan ASC, k.id_kriteria ASC
");

$kriteria = [];

while ($row = $resultKriteria->fetch_assoc()) {
    $kriteria[] = $row;
}

$totalKriteria = count($kriteria);
$totalAktif = 0;

foreach ($kriteria as $item) {
    if ((int)$item['aktif'] === 1) {
        $totalAktif++;
    }
}

$status = $_GET['status'] ?? '';
$jenisPesan = $_GET['jenis'] ?? 'success';

require_once 'header.php';
?>

<style>
.page-header {
    margin-bottom: 25px;
}

.page-header h3 {
    font-weight: 700;
    color: #343a40;
    margin-bottom: 8px;
}

.page-header p {
    color: #858b93;
    margin-bottom: 0;
}

.info-box {
    background: #eaf7fc;
    border-left: 4px solid #4AC4F3;
    padding: 16px 20px;
    border-radius: 6px;
    margin-bottom: 25px;
}

.info-box p {
    margin: 0;
    font-size: 14px;
    color: #495057;
}

.stat-card {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    height: 100%;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    background: #eaf7fc;
    color: #4AC4F3;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.stat-card h4 {
    font-weight: 700;
    margin: 0;
    color: #343a40;
}

.stat-card p {
    margin: 0;
    font-size: 13px;
    color: #858b93;
}

.panel-card {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,.03);
}

.panel-title {
    font-weight: 700;
    color: #343a40;
    margin-bottom: 5px;
}

.panel-description {
    font-size: 13px;
    color: #858b93;
    margin-bottom: 20px;
}

/* PREVIEW FORM REVIEWER */
.preview-card {
    border: 1px solid #cceefa;
    background: linear-gradient(135deg, #ffffff 0%, #f3fbff 100%);
}

.preview-icon {
    width: 50px;
    height: 50px;
    min-width: 50px;
    border-radius: 12px;
    background: #e2f6fd;
    color: #25afe0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.btn-preview {
    background: #4AC4F3;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 10px 17px;
    font-size: 13px;
    font-weight: 600;
    transition: .2s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.btn-preview:hover {
    background: #27b2e7;
    color: #fff;
    transform: translateY(-1px);
}

.group-heading {
    background: #eaf7fc;
    border-left: 4px solid #4AC4F3;
    border-radius: 7px;
    padding: 12px 15px;
    margin: 22px 0 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.group-heading h6 {
    font-weight: 700;
    margin: 0;
    color: #343a40;
}

.table thead th {
    background: #f8f9fa;
    color: #495057;
    font-size: 12px;
    white-space: nowrap;
    vertical-align: middle;
}

.table td {
    font-size: 13px;
    vertical-align: middle;
}

.btn-add {
    background: #4AC4F3;
    color: white;
    border: none;
    border-radius: 7px;
    padding: 9px 15px;
    font-size: 13px;
    font-weight: 600;
}

.btn-add:hover {
    background: #27b2e7;
    color: white;
}

.btn-edit {
    background: #eaf7fc;
    color: #159acb;
    border: 1px solid #c8edf9;
}

.btn-delete {
    background: #fff0f0;
    color: #dc3545;
    border: 1px solid #f5cccc;
}

.btn-edit,
.btn-delete {
    border-radius: 6px;
    padding: 6px 9px;
    font-size: 12px;
}

.badge-active {
    background: #e7f8ee;
    color: #198754;
}

.badge-inactive {
    background: #f1f1f1;
    color: #777;
}

.badge-active,
.badge-inactive {
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.modal-content {
    border: none;
    border-radius: 13px;
}

.modal-header {
    background: #eaf7fc;
    border-radius: 13px 13px 0 0;
}

.form-label {
    font-size: 13px;
    font-weight: 600;
    color: #495057;
}

.form-control,
.form-select {
    border-radius: 7px;
    font-size: 13px;
    padding: 10px 12px;
}

@media(max-width: 768px) {
    .panel-card {
        padding: 15px;
    }

    .btn-preview {
        width: 100%;
        justify-content: center;
    }
}
</style>

<div class="container-fluid pt-4 px-4">

    <!-- HEADER HALAMAN -->
    <div class="page-header">
        <h3>
            <i class="fas fa-clipboard-check me-2" style="color:#4AC4F3;"></i>
            Kelola Form Penilaian Buku ISBN
        </h3>
        <p>Atur kelompok, kriteria, bobot, dan pengaturan instrumen penilaian Buku ISBN.</p>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($status !== ''): ?>
        <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
            <?= e($status) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- INFORMASI -->
    <div class="info-box">
        <p>
            <i class="fas fa-info-circle me-2" style="color:#4AC4F3;"></i>
            Seluruh kelompok dan kriteria dapat dikelola oleh admin. Perubahan digunakan untuk penilaian berikutnya.
        </p>
    </div>

    <!-- PREVIEW FORM REVIEWER -->
    <div class="panel-card preview-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div class="d-flex align-items-center gap-3">
                <div class="preview-icon">
                    <i class="fas fa-eye"></i>
                </div>

                <div>
                    <h5 class="panel-title mb-1">Preview Form Reviewer</h5>
                    <p class="panel-description mb-0">
                        Lihat tampilan instrumen penilaian Buku ISBN sebagaimana yang akan digunakan reviewer.
                    </p>
                </div>
            </div>

            <a href="preview_form_penilaian_buku.php" class="btn btn-preview">
                <i class="fas fa-external-link-alt me-2"></i>
                Lihat Preview Form
            </a>

        </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <h4><?= count($kelompok) ?></h4>
                    <p>Kelompok Penilaian</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-list-check"></i>
                </div>
                <div>
                    <h4><?= $totalKriteria ?></h4>
                    <p>Total Kriteria</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <h4><?= $totalAktif ?></h4>
                    <p>Kriteria Aktif</p>
                </div>
            </div>
        </div>

    </div>

    <!-- KELOMPOK -->
    <div class="panel-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="panel-title">Kelompok Penilaian</h5>
                <p class="panel-description">
                    Tambah, ubah, atau atur kelompok instrumen penilaian.
                </p>
            </div>

            <button type="button" class="btn btn-add"
                data-bs-toggle="modal" data-bs-target="#modalTambahKelompok">
                <i class="fas fa-plus me-1"></i> Tambah Kelompok
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0">
                <thead>
                    <tr>
                        <th width="50">No.</th>
                        <th>Kode Kelompok</th>
                        <th>Nama Kelompok</th>
                        <th width="90">Urutan</th>
                        <th width="100">Status</th>
                        <th width="125">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (!$kelompok): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            Belum ada kelompok penilaian.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($kelompok as $i => $g): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><code><?= e($g['kode_kelompok']) ?></code></td>
                        <td><?= e($g['nama_kelompok']) ?></td>
                        <td class="text-center"><?= (int)$g['urutan'] ?></td>
                        <td>
                            <span class="<?= $g['aktif'] ? 'badge-active' : 'badge-inactive' ?>">
                                <?= $g['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-edit"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditKelompok"
                                data-id="<?= (int)$g['id_kelompok'] ?>"
                                data-kode="<?= e($g['kode_kelompok']) ?>"
                                data-nama="<?= e($g['nama_kelompok']) ?>"
                                data-urutan="<?= (int)$g['urutan'] ?>"
                                data-aktif="<?= (int)$g['aktif'] ?>"
                                title="Edit kelompok">
                                <i class="fas fa-edit"></i>
                            </button>

                            <form method="post" class="d-inline"
                                onsubmit="return confirm('Hapus kelompok ini? Kelompok hanya dapat dihapus jika tidak memiliki kriteria.');">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="aksi" value="hapus_kelompok">
                                <input type="hidden" name="id_kelompok" value="<?= (int)$g['id_kelompok'] ?>">
                                <button type="submit" class="btn btn-delete" title="Hapus kelompok">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KRITERIA -->
    <div class="panel-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="panel-title">Daftar Kriteria Penilaian</h5>
                <p class="panel-description">
                    Kelola pertanyaan, bobot, jenis buku, dan status setiap kriteria.
                </p>
            </div>

            <button type="button" class="btn btn-add"
                data-bs-toggle="modal" data-bs-target="#modalTambahKriteria">
                <i class="fas fa-plus me-1"></i> Tambah Kriteria
            </button>
        </div>

        <?php foreach ($kelompok as $g): ?>

            <div class="group-heading">
                <h6>
                    <?= e($g['nama_kelompok']) ?>
                    <?php if (!(int)$g['aktif']): ?>
                        <span class="badge bg-secondary">Kelompok nonaktif</span>
                    <?php endif; ?>
                </h6>
                <small class="text-muted">Urutan <?= (int)$g['urutan'] ?></small>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th width="45">No.</th>
                            <th>Kriteria Penilaian</th>
                            <th width="75">Bobot</th>
                            <th width="145">Jenis Buku</th>
                            <th width="100">Opsional</th>
                            <th width="100">Status</th>
                            <th width="125">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $nomor = 1;
                    $adaKriteria = false;

                    foreach ($kriteria as $k):
                        if ((int)$k['id_kelompok'] !== (int)$g['id_kelompok']) {
                            continue;
                        }

                        $adaKriteria = true;

                        $jenisLabel = [
                            'semua' => 'Semua Jenis',
                            'isi_buku' => 'Bahan Ajar',
                            'pedoman_panduan' => 'Pedoman/Panduan'
                        ];
                    ?>

                        <tr>
                            <td><?= $nomor++ ?></td>

                            <td>
                                <strong><?= e($k['nama_kriteria']) ?></strong>

                                <div class="small text-muted mt-1">
                                    Kode: <?= e($k['kode_kriteria']) ?>
                                </div>

                                <?php if (!empty($k['keterangan'])): ?>
                                    <div class="small text-muted">
                                        <?= e($k['keterangan']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td class="text-center fw-bold">
                                <?= e(number_format((float)$k['bobot'], 2)) ?>
                            </td>

                            <td>
                                <?= e($jenisLabel[$k['jenis_buku']] ?? '-') ?>
                            </td>

                            <td class="text-center">
                                <?= $k['opsional']
                                    ? '<span class="badge bg-warning text-dark">Ya</span>'
                                    : '<span class="badge bg-light text-dark">Tidak</span>' ?>
                            </td>

                            <td>
                                <span class="<?= $k['aktif'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $k['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>

                            <td>
                                <button type="button" class="btn btn-edit"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditKriteria"
                                    data-id="<?= (int)$k['id_kriteria'] ?>"
                                    data-idkelompok="<?= (int)$k['id_kelompok'] ?>"
                                    data-kode="<?= e($k['kode_kriteria']) ?>"
                                    data-nama="<?= e($k['nama_kriteria']) ?>"
                                    data-bobot="<?= e($k['bobot']) ?>"
                                    data-jenis="<?= e($k['jenis_buku']) ?>"
                                    data-keterangan="<?= e($k['keterangan']) ?>"
                                    data-opsional="<?= (int)$k['opsional'] ?>"
                                    data-urutan="<?= (int)$k['urutan'] ?>"
                                    data-aktif="<?= (int)$k['aktif'] ?>"
                                    title="Edit kriteria">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <form method="post" class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menghapus kriteria ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="aksi" value="hapus_kriteria">
                                    <input type="hidden" name="id_kriteria" value="<?= (int)$k['id_kriteria'] ?>">
                                    <button type="submit" class="btn btn-delete" title="Hapus kriteria">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$adaKriteria): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">
                                Belum ada kriteria pada kelompok ini.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        <?php endforeach; ?>

    </div>
</div>

<!-- ==========================================
     MODAL TAMBAH KELOMPOK
========================================== -->

<div class="modal fade" id="modalTambahKelompok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Tambah Kelompok Penilaian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="tambah_kelompok">

                <div class="mb-3">
                    <label class="form-label">Kode Kelompok</label>
                    <input type="text" name="kode_kelompok" class="form-control"
                        placeholder="Contoh: aspek_kualitas" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Kelompok</label>
                    <input type="text" name="nama_kelompok" class="form-control"
                        placeholder="Nama kelompok penilaian" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" name="urutan" class="form-control"
                        min="1" value="<?= count($kelompok) + 1 ?>" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="submit" class="btn btn-add">
                    Simpan Kelompok
                </button>
            </div>

        </form>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT KELOMPOK
========================================== -->

<div class="modal fade" id="modalEditKelompok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Edit Kelompok Penilaian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="edit_kelompok">
                <input type="hidden" name="id_kelompok" id="editKelompokId">

                <div class="mb-3">
                    <label class="form-label">Kode Kelompok</label>
                    <input type="text" name="kode_kelompok" id="editKelompokKode"
                        class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Kelompok</label>
                    <input type="text" name="nama_kelompok" id="editKelompokNama"
                        class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" name="urutan" id="editKelompokUrutan"
                        class="form-control" min="1" required>
                </div>

                <div class="form-check">
                    <input type="checkbox" class="form-check-input"
                        name="aktif" value="1" id="editKelompokAktif">
                    <label class="form-check-label" for="editKelompokAktif">
                        Kelompok aktif
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="submit" class="btn btn-add">
                    <i class="fas fa-save me-1"></i> Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>

<!-- ==========================================
     MODAL TAMBAH KRITERIA
========================================== -->

<div class="modal fade" id="modalTambahKriteria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Tambah Kriteria Penilaian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="tambah_kriteria">

                <div class="mb-3">
                    <label class="form-label">Kelompok Penilaian</label>
                    <select name="id_kelompok" class="form-select" required>
                        <option value="">-- Pilih Kelompok --</option>
                        <?php foreach ($kelompok as $g): ?>
                            <option value="<?= (int)$g['id_kelompok'] ?>">
                                <?= e($g['nama_kelompok']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kode Kriteria</label>
                    <input type="text" name="kode_kriteria" class="form-control"
                        placeholder="Contoh: k7" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Kriteria</label>
                    <textarea name="nama_kriteria" class="form-control"
                        rows="3" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Bobot</label>
                        <input type="number" name="bobot" class="form-control"
                            min="0" step="0.01" value="1" required>
                    </div>

                    <div class="col-md-8 mb-3">
                        <label class="form-label">Berlaku untuk Jenis Buku</label>
                        <select name="jenis_buku" class="form-select" required>
                            <option value="semua">Semua Jenis Buku</option>
                            <option value="isi_buku">Bahan Ajar</option>
                            <option value="pedoman_panduan">Pedoman/Panduan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Urutan</label>
                        <input type="number" name="urutan" class="form-control"
                            min="1" value="1" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">Pengaturan</label>
                        <div class="form-check">
                            <input type="checkbox" name="opsional" value="1"
                                class="form-check-input" id="tambahOpsional">
                            <label class="form-check-label" for="tambahOpsional">
                                Kriteria opsional
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="submit" class="btn btn-add">
                    <i class="fas fa-save me-1"></i> Simpan Kriteria
                </button>
            </div>

        </form>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT KRITERIA
========================================== -->

<div class="modal fade" id="modalEditKriteria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Edit Kriteria Penilaian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="edit_kriteria">
                <input type="hidden" name="id_kriteria" id="editKriteriaId">

                <div class="mb-3">
                    <label class="form-label">Kelompok Penilaian</label>
                    <select name="id_kelompok" id="editKriteriaKelompok"
                        class="form-select" required>
                        <?php foreach ($kelompok as $g): ?>
                            <option value="<?= (int)$g['id_kelompok'] ?>">
                                <?= e($g['nama_kelompok']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kode Kriteria</label>
                    <input type="text" name="kode_kriteria" id="editKriteriaKode"
                        class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Kriteria</label>
                    <textarea name="nama_kriteria" id="editKriteriaNama"
                        class="form-control" rows="3" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Bobot</label>
                        <input type="number" name="bobot" id="editKriteriaBobot"
                            class="form-control" min="0" step="0.01" required>
                    </div>

                    <div class="col-md-8 mb-3">
                        <label class="form-label">Berlaku untuk Jenis Buku</label>
                        <select name="jenis_buku" id="editKriteriaJenis"
                            class="form-select" required>
                            <option value="semua">Semua Jenis Buku</option>
                            <option value="isi_buku">Bahan Ajar</option>
                            <option value="pedoman_panduan">Pedoman/Panduan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="editKriteriaKeterangan"
                        class="form-control" rows="2"></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Urutan</label>
                        <input type="number" name="urutan" id="editKriteriaUrutan"
                            class="form-control" min="1" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label d-block">Pengaturan</label>

                        <div class="form-check">
                            <input type="checkbox" name="opsional" value="1"
                                class="form-check-input" id="editKriteriaOpsional">
                            <label class="form-check-label" for="editKriteriaOpsional">
                                Kriteria opsional
                            </label>
                        </div>

                        <div class="form-check mt-2">
                            <input type="checkbox" name="aktif" value="1"
                                class="form-check-input" id="editKriteriaAktif">
                            <label class="form-check-label" for="editKriteriaAktif">
                                Kriteria aktif
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="submit" class="btn btn-add">
                    <i class="fas fa-save me-1"></i> Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    /* ISI MODAL EDIT KELOMPOK */
    const modalKelompok = document.getElementById('modalEditKelompok');

    if (modalKelompok) {
        modalKelompok.addEventListener('show.bs.modal', function (event) {
            const tombol = event.relatedTarget;

            document.getElementById('editKelompokId').value = tombol.dataset.id || '';
            document.getElementById('editKelompokKode').value = tombol.dataset.kode || '';
            document.getElementById('editKelompokNama').value = tombol.dataset.nama || '';
            document.getElementById('editKelompokUrutan').value = tombol.dataset.urutan || 1;
            document.getElementById('editKelompokAktif').checked =
                tombol.dataset.aktif === '1';
        });
    }

    /* ISI MODAL EDIT KRITERIA */
    const modalKriteria = document.getElementById('modalEditKriteria');

    if (modalKriteria) {
        modalKriteria.addEventListener('show.bs.modal', function (event) {
            const tombol = event.relatedTarget;

            document.getElementById('editKriteriaId').value = tombol.dataset.id || '';
            document.getElementById('editKriteriaKelompok').value =
                tombol.dataset.idkelompok || '';
            document.getElementById('editKriteriaKode').value = tombol.dataset.kode || '';
            document.getElementById('editKriteriaNama').value = tombol.dataset.nama || '';
            document.getElementById('editKriteriaBobot').value = tombol.dataset.bobot || '0';
            document.getElementById('editKriteriaJenis').value =
                tombol.dataset.jenis || 'semua';
            document.getElementById('editKriteriaKeterangan').value =
                tombol.dataset.keterangan || '';
            document.getElementById('editKriteriaUrutan').value =
                tombol.dataset.urutan || 1;

            document.getElementById('editKriteriaOpsional').checked =
                tombol.dataset.opsional === '1';

            document.getElementById('editKriteriaAktif').checked =
                tombol.dataset.aktif === '1';
        });
    }

});
</script>

<?php require_once 'footer.php'; ?>
