
<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

/*
|--------------------------------------------------------------------------
| CEK LOGIN
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| FUNGSI BANTU
|--------------------------------------------------------------------------
*/
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function kembali($status, $pesan)
{
    header(
        'Location: verifikasi_buku.php?status=' .
        urlencode($status) .
        '&pesan=' .
        urlencode($pesan)
    );
    exit;
}

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['csrf_verifikasi_buku'])) {
    $_SESSION['csrf_verifikasi_buku'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| PROSES VERIFIKASI ADMIN
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_verifikasi_buku']) ||
        !hash_equals($_SESSION['csrf_verifikasi_buku'], $token)
    ) {
        kembali('error', 'Token keamanan tidak valid.');
    }

    $idPengajuan = filter_var(
        $_POST['id_pengajuan'] ?? null,
        FILTER_VALIDATE_INT
    );

    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan_admin'] ?? '');

    if (!$idPengajuan || $idPengajuan <= 0) {
        kembali('error', 'ID pengajuan tidak valid.');
    }

    if (!in_array($aksi, ['lengkap', 'perbaikan'], true)) {
        kembali('error', 'Aksi verifikasi tidak dikenali.');
    }

    if ($aksi === 'perbaikan' && $catatan === '') {
        kembali('error', 'Catatan perbaikan wajib diisi.');
    }

    /*
    |--------------------------------------------------------------------------
    | PASTIKAN PENGAJUAN ADA
    |--------------------------------------------------------------------------
    */
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_pengajuan
         FROM pengajuan_buku_isbn
         WHERE id_pengajuan = ?
         LIMIT 1"
    );

    if (!$stmt) {
        kembali('error', 'Gagal memeriksa data pengajuan.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pengajuanAda = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$pengajuanAda) {
        kembali('error', 'Data pengajuan tidak ditemukan.');
    }

    /*
    |--------------------------------------------------------------------------
    | MAPPING STATUS PHP KE ENUM DATABASE
    |--------------------------------------------------------------------------
    | ENUM database:
    | menunggu
    | diterima
    | revisi
    */
    if ($aksi === 'lengkap') {

        $statusBaru = 'diterima';
        $catatan = '';

    } else {

        $statusBaru = 'revisi';

    }

    $namaAdmin = $_SESSION['username']
        ?? $_SESSION['nama']
        ?? 'Admin P4M';

    /*
    |--------------------------------------------------------------------------
    | SIMPAN HASIL VERIFIKASI
    |--------------------------------------------------------------------------
    */
    $sql = "
        INSERT INTO verifikasi_buku_isbn
        (
            id_pengajuan,
            status_verifikasi,
            catatan_admin,
            tanggal_verifikasi,
            diverifikasi_oleh
        )
        VALUES (?, ?, ?, NOW(), ?)

        ON DUPLICATE KEY UPDATE
            status_verifikasi = VALUES(status_verifikasi),
            catatan_admin = VALUES(catatan_admin),
            tanggal_verifikasi = NOW(),
            diverifikasi_oleh = VALUES(diverifikasi_oleh)
    ";

    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        kembali('error', 'Gagal menyiapkan penyimpanan verifikasi.');
    }

    mysqli_stmt_bind_param(
        $stmt,
        'isss',
        $idPengajuan,
        $statusBaru,
        $catatan,
        $namaAdmin
    );

    if (!mysqli_stmt_execute($stmt)) {

        $error = mysqli_stmt_error($stmt);

        mysqli_stmt_close($stmt);

        kembali('error', 'Gagal menyimpan hasil verifikasi: ' . $error);
    }

    mysqli_stmt_close($stmt);

    if ($aksi === 'lengkap') {
        kembali('success', 'Berkas berhasil ditandai lengkap dan diterima.');
    }

    kembali('success', 'Pengajuan berhasil dikembalikan untuk perbaikan.');
}

/*
|--------------------------------------------------------------------------
| PENCARIAN DAN PENGAMBILAN DATA
|--------------------------------------------------------------------------
*/
$keyword = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.nidn_pengusul,
        p.judul_naskah,
        p.lampiran_a_json,
        p.biodata_penulis_json,
        p.riwayat_json,
        p.file_lampiran_a,
        p.file_lampiran_b,
        p.file_naskah,
        p.status_pengajuan,
        p.tanggal_pengajuan,

        v.status_verifikasi,
        v.catatan_admin,
        v.tanggal_verifikasi,
        v.diverifikasi_oleh

    FROM pengajuan_buku_isbn p

    LEFT JOIN verifikasi_buku_isbn v
        ON p.id_pengajuan = v.id_pengajuan

    WHERE 1=1
";

$params = [];
$types = '';

if ($keyword !== '') {

    $sql .= "
        AND (
            p.nama_pengusul LIKE ?
            OR p.nidn_pengusul LIKE ?
            OR p.judul_naskah LIKE ?
        )
    ";

    $cari = '%' . $keyword . '%';

    $params[] = $cari;
    $params[] = $cari;
    $params[] = $cari;

    $types .= 'sss';
}

$sql .= " ORDER BY p.tanggal_pengajuan DESC";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die('Gagal mengambil data pengajuan Buku ISBN: ' . mysqli_error($koneksi));
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    $row['status_verifikasi'] =
        $row['status_verifikasi'] ?? 'menunggu';

    $data[] = $row;
}

mysqli_stmt_close($stmt);

/*
|--------------------------------------------------------------------------
| STATISTIK
|--------------------------------------------------------------------------
*/
$total = count($data);
$menunggu = 0;
$lengkap = 0;
$perbaikan = 0;

foreach ($data as $item) {

    if ($item['status_verifikasi'] === 'menunggu') {

        $menunggu++;

    } elseif ($item['status_verifikasi'] === 'diterima') {

        $lengkap++;

    } elseif ($item['status_verifikasi'] === 'revisi') {

        $perbaikan++;

    }
}

/*
|--------------------------------------------------------------------------
| LABEL STATUS
|--------------------------------------------------------------------------
*/
function badgeStatus($status)
{
    switch ($status) {

        case 'diterima':
            return [
                'Berkas Lengkap',
                'status-complete'
            ];

        case 'revisi':
            return [
                'Perlu Perbaikan',
                'status-revision'
            ];

        default:
            return [
                'Menunggu',
                'status-waiting'
            ];
    }
}

/*
|--------------------------------------------------------------------------
| HEADER ADMIN
|--------------------------------------------------------------------------
*/
include 'header.php';
?>

<style>
    .verification-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,.05);
    }

    .stat-number {
        font-size: 27px;
        font-weight: 700;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-waiting {
        background: #fff3cd;
        color: #856404;
    }

    .status-complete {
        background: #d1e7dd;
        color: #0f5132;
    }

    .status-revision {
        background: #f8d7da;
        color: #842029;
    }

    .file-item {
        background: #f8f9fa;
        padding: 13px;
        border-radius: 8px;
        margin-bottom: 9px;
    }

    .file-item a {
        text-decoration: none;
    }

    .file-item a:hover {
        text-decoration: underline;
    }

    .verification-card .card-body {
        padding: 22px;
    }

    .table td {
        vertical-align: middle;
    }

    .book-title {
        font-weight: 600;
        color: #344054;
    }

    .modal-content {
        border: none;
        border-radius: 12px;
    }

    .modal-header {
        border-bottom: 1px solid #eee;
    }

    .modal-footer {
        border-top: 1px solid #eee;
    }
</style>

<div class="container-fluid pt-4 px-4">

    <!-- JUDUL -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Verifikasi Berkas Buku ISBN</h4>

            <p class="text-muted mb-0">
                Pemeriksaan kelengkapan dokumen pengajuan fasilitasi Buku ISBN.
            </p>
        </div>

        <span class="badge bg-primary p-2">
            <i class="fa fa-book me-1"></i>
            Buku ISBN
        </span>

    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['status'], $_GET['pesan'])): ?>

        <div class="alert alert-<?= $_GET['status'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">

            <?= e($_GET['pesan']) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Total Pengajuan</div>
                <div class="stat-number"><?= $total ?></div>
                <small class="text-muted">Seluruh pengajuan</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Menunggu Pemeriksaan</div>
                <div class="stat-number text-warning"><?= $menunggu ?></div>
                <small class="text-muted">Belum diperiksa</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Berkas Lengkap</div>
                <div class="stat-number text-success"><?= $lengkap ?></div>
                <small class="text-muted">Siap diteruskan ke reviewer</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card verification-card p-3">
                <div class="text-muted small">Perlu Perbaikan</div>
                <div class="stat-number text-danger"><?= $perbaikan ?></div>
                <small class="text-muted">Menunggu perbaikan</small>
            </div>
        </div>

    </div>

    <!-- TABEL -->
    <div class="card verification-card">

        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">

                <div>
                    <h5 class="mb-1">Daftar Pengajuan Buku ISBN</h5>

                    <small class="text-muted">
                        Periksa dokumen yang dikirimkan dosen.
                    </small>
                </div>

                <form method="GET" class="d-flex gap-2 mt-2">

                    <input
                        type="text"
                        name="cari"
                        class="form-control"
                        style="max-width:280px"
                        placeholder="Cari judul, dosen, atau NIDN..."
                        value="<?= e($keyword) ?>"
                    >

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-search"></i>
                    </button>

                    <?php if ($keyword !== ''): ?>
                        <a href="verifikasi_buku.php" class="btn btn-light border">
                            Reset
                        </a>
                    <?php endif; ?>

                </form>

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>No.</th>
                            <th>ID Pengajuan</th>
                            <th>Judul Buku</th>
                            <th>Nama Dosen</th>
                            <th>NIDN</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($data)): ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">

                                <i class="fa fa-folder-open fs-2 d-block mb-2"></i>

                                Belum ada pengajuan Buku ISBN.

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($data as $i => $item): ?>

                            <?php
                            [$statusText, $statusClass] = badgeStatus(
                                $item['status_verifikasi']
                            );
                            ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    #<?= e($item['id_pengajuan']) ?>
                                </td>

                                <td>
                                    <div class="book-title">
                                        <?= e($item['judul_naskah']) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e($item['nama_pengusul']) ?>
                                </td>

                                <td>
                                    <?= e($item['nidn_pengusul']) ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd-m-Y',
                                        strtotime($item['tanggal_pengajuan'])
                                    )) ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= e($statusClass) ?>">
                                        <?= e($statusText) ?>
                                    </span>
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailBuku<?= (int)$item['id_pengajuan'] ?>"
                                    >
                                        <i class="fa fa-eye me-1"></i>
                                        Periksa
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 mt-3">

                <small class="text-muted">
                    Menampilkan <?= count($data) ?> pengajuan.
                </small>

                <small class="text-muted">
                    P4M Politeknik Negeri Batam
                </small>

            </div>

        </div>

    </div>

</div>

<!-- MODAL DETAIL -->
<?php foreach ($data as $item): ?>

<?php
$id = (int)$item['id_pengajuan'];

$lampiranA = json_decode(
    $item['lampiran_a_json'] ?? '',
    true
);

if (!is_array($lampiranA)) {
    $lampiranA = [];
}

$biodata = json_decode(
    $item['biodata_penulis_json'] ?? '',
    true
);

if (!is_array($biodata)) {
    $biodata = [];
}

$riwayat = json_decode(
    $item['riwayat_json'] ?? '',
    true
);

if (!is_array($riwayat)) {
    $riwayat = [];
}

$status = $item['status_verifikasi'];

$bolehVerifikasi = in_array(
    $status,
    ['menunggu', 'revisi'],
    true
);

?>

<div
    class="modal fade"
    id="detailBuku<?= $id ?>"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <div>
                    <h5 class="modal-title fw-bold">
                        Pemeriksaan Berkas Buku ISBN
                    </h5>

                    <small class="text-muted">
                        ID Pengajuan #<?= $id ?>
                    </small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <div class="modal-body">

                <!-- INFORMASI DOSEN -->
                <h6 class="fw-bold mb-3">
                    Informasi Pengajuan
                </h6>

                <div class="row mb-3">

                    <div class="col-md-6 mb-3">

                        <small class="text-muted">
                            Nama Dosen
                        </small>

                        <div class="fw-bold">
                            <?= e($item['nama_pengusul']) ?>
                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <small class="text-muted">
                            NIDN/NIDK/NIP/NIK
                        </small>

                        <div class="fw-bold">
                            <?= e($item['nidn_pengusul']) ?>
                        </div>

                    </div>

                    <div class="col-md-12 mb-3">

                        <small class="text-muted">
                            Judul Naskah
                        </small>

                        <div class="fw-bold">
                            <?= e($item['judul_naskah']) ?>
                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <small class="text-muted">
                            Tanggal Pengajuan
                        </small>

                        <div>
                            <?= e($item['tanggal_pengajuan']) ?>
                        </div>

                    </div>

                    <div class="col-md-6 mb-3">

                        <small class="text-muted">
                            Status Pengajuan Dosen
                        </small>

                        <div>
                            <?= e($item['status_pengajuan']) ?>
                        </div>

                    </div>

                </div>

                <hr>

                <!-- IDENTITAS LAMPIRAN A -->
                <h6 class="fw-bold mb-3">
                    Data Lampiran A
                </h6>

                <?php
                $fieldLampiran = [
                    'nama_lengkap' => 'Nama Lengkap',
                    'gelar_akademik' => 'Gelar Akademik',
                    'nidn_nidk_nip_nik' => 'NIDN/NIDK/NIP/NIK',
                    'judul_naskah' => 'Judul Naskah',
                    'nama_penulis' => 'Nama Penulis'
                ];
                ?>

                <div class="row mb-3">

                    <?php foreach ($fieldLampiran as $key => $label): ?>

                        <?php if (!empty($lampiranA[$key])): ?>

                            <div class="col-md-6 mb-2">

                                <small class="text-muted">
                                    <?= e($label) ?>
                                </small>

                                <div>
                                    <?= e($lampiranA[$key]) ?>
                                </div>

                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

                <hr>

                <!-- BERKAS PDF -->
                <h6 class="fw-bold mb-3">
                    Daftar Berkas Pengajuan
                </h6>

                <?php
                $berkas = [
                    [
                        'label' => 'Surat Pernyataan (Lampiran A)',
                        'path' => $item['file_lampiran_a']
                    ],
                    [
                        'label' => 'Biodata Penulis (Lampiran B)',
                        'path' => $item['file_lampiran_b']
                    ],
                    [
                        'label' => 'Naskah Buku Lengkap',
                        'path' => $item['file_naskah']
                    ]
                ];
                ?>

                <?php foreach ($berkas as $file): ?>

                    <?php
                    $path = trim($file['path'] ?? '');

                    $validPath = (
                        $path !== '' &&
                        !str_contains($path, '..') &&
                        !str_starts_with($path, '/') &&
                        !str_contains($path, '\\')
                    );
                    ?>

                    <div class="file-item d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <div>
                            <i class="fa fa-file-pdf text-danger me-2"></i>
                            <strong><?= e($file['label']) ?></strong>
                        </div>

                        <?php if ($validPath): ?>

                            <a
                                href="../dosen/<?= e($path) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-sm btn-outline-primary"
                            >
                                <i class="fa fa-eye me-1"></i>
                                Buka PDF
                            </a>

                        <?php else: ?>

                            <span class="badge bg-danger">
                                Berkas tidak tersedia
                            </span>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

                <hr>

                <!-- CATATAN ADMIN -->
                <?php if (!empty($item['catatan_admin'])): ?>

                    <div class="alert alert-warning">

                        <strong>Catatan pemeriksaan sebelumnya:</strong>

                        <div class="mt-1">
                            <?= nl2br(e($item['catatan_admin'])) ?>
                        </div>

                    </div>

                <?php endif; ?>

                <!-- STATUS VERIFIKASI -->
                <div class="mb-3">

                    <label class="form-label fw-bold">
                        Status Verifikasi Admin
                    </label>

                    <div>
                        <span class="status-badge <?= e(badgeStatus($status)[1]) ?>">
                            <?= e(badgeStatus($status)[0]) ?>
                        </span>
                    </div>

                </div>

                <?php if (!empty($item['tanggal_verifikasi'])): ?>

                    <div class="mb-3">

                        <small class="text-muted">
                            Terakhir diperiksa:
                            <?= e($item['tanggal_verifikasi']) ?>
                        </small>

                    </div>

                <?php endif; ?>

                <hr>

                <!-- FORM AKSI -->
                <?php if ($bolehVerifikasi): ?>

                    <form
                        method="POST"
                        action="verifikasi_buku.php"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION['csrf_verifikasi_buku']) ?>"
                        >

                        <input
                            type="hidden"
                            name="id_pengajuan"
                            value="<?= $id ?>"
                        >

                        <label class="form-label fw-bold">
                            Catatan untuk Dosen
                        </label>

                        <textarea
                            name="catatan_admin"
                            class="form-control mb-3"
                            rows="3"
                            placeholder="Tuliskan dokumen atau bagian yang perlu diperbaiki..."
                        ></textarea>

                        <div class="d-flex flex-wrap justify-content-end gap-2">

                            <button
                                type="submit"
                                name="aksi"
                                value="perbaikan"
                                class="btn btn-danger"
                                onclick="return confirm('Kembalikan pengajuan ini untuk diperbaiki?')"
                            >
                                <i class="fa fa-undo me-1"></i>
                                Kembalikan untuk Perbaikan
                            </button>

                            <button
                                type="submit"
                                name="aksi"
                                value="lengkap"
                                class="btn btn-success"
                                onclick="return confirm('Tandai semua berkas pengajuan ini sudah lengkap?')"
                            >
                                <i class="fa fa-check me-1"></i>
                                Berkas Lengkap
                            </button>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="alert alert-success mb-0">

                        Pengajuan sudah diterima sebagai berkas lengkap.

                        <br>

                        Pengajuan siap diteruskan ke tahap reviewer.

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<?php endforeach; ?>

<!-- PENCARIAN TABEL -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const search = document.querySelector('input[name="cari"]');
    const table = document.querySelector('.table-responsive table');

    if (!search || !table) {
        return;
    }

    search.addEventListener('input', function () {

        const keyword = this.value.toLowerCase();

        table.querySelectorAll('tbody tr').forEach(function (row) {

            row.style.display = row.innerText.toLowerCase().includes(keyword)
                ? ''
                : 'none';

        });

    });

});
</script>

<?php include 'footer.php'; ?>
