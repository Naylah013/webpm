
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
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function kembali($status, $pesan)
{
    header(
        'Location: verifikasi_video.php?status=' .
        urlencode($status) .
        '&pesan=' .
        urlencode($pesan)
    );
    exit;
}

function decodeJson($json)
{
    if (empty($json)) {
        return [];
    }

    $data = json_decode($json, true);

    return is_array($data) ? $data : [];
}

/*
|--------------------------------------------------------------------------
| VALIDASI PATH FILE
|--------------------------------------------------------------------------
*/
function pathVideoValid($path)
{
    $path = trim((string) $path);

    if ($path === '') {
        return false;
    }

    // Normalisasi pemisah folder.
    $path = str_replace('\\', '/', $path);

    // Tolak path absolut, URL, dan karakter null.
    if (
        str_starts_with($path, '/') ||
        str_contains($path, "\0") ||
        preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $path)
    ) {
        return false;
    }

    // Tolak traversal folder.
    $segments = explode('/', $path);

    foreach ($segments as $segment) {
        if ($segment === '..' || $segment === '.') {
            return false;
        }
    }

    return true;
}

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['csrf_verifikasi_video'])) {
    $_SESSION['csrf_verifikasi_video'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| PROSES VERIFIKASI ADMIN
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_verifikasi_video']) ||
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_verifikasi_video'], $token)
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
    | PASTIKAN DATA PENGAJUAN ADA
    |--------------------------------------------------------------------------
    */
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_pengajuan
         FROM pengajuan_video_digital
         WHERE id_pengajuan = ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log('Prepare cek pengajuan video: ' . mysqli_error($koneksi));
        kembali('error', 'Gagal memeriksa data pengajuan.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $idPengajuan);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pengajuanAda = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$pengajuanAda) {
        kembali('error', 'Data pengajuan Video Digital tidak ditemukan.');
    }

    /*
    |--------------------------------------------------------------------------
    | PEMETAAN STATUS DATABASE
    |--------------------------------------------------------------------------
    | Database hanya menerima:
    | menunggu, diterima, revisi
    |
    | Aksi lengkap    -> diterima
    | Aksi perbaikan  -> revisi
    |--------------------------------------------------------------------------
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
    | SIMPAN VERIFIKASI
    |--------------------------------------------------------------------------
    | id_pengajuan sudah memiliki UNIQUE KEY.
    | Karena itu ON DUPLICATE KEY UPDATE dapat digunakan.
    |--------------------------------------------------------------------------
    */
    $sql = "
        INSERT INTO verifikasi_video_digital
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
        error_log(
            'Prepare verifikasi video: ' . mysqli_error($koneksi)
        );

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

        error_log(
            'Eksekusi verifikasi video gagal: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        kembali(
            'error',
            'Gagal menyimpan hasil verifikasi. Periksa log server.'
        );
    }

    mysqli_stmt_close($stmt);

    if ($aksi === 'lengkap') {
        kembali(
            'success',
            'Berkas Video Digital berhasil ditandai lengkap.'
        );
    }

    kembali(
        'success',
        'Pengajuan berhasil dikembalikan untuk perbaikan.'
    );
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
        p.mata_kuliah,

        p.lampiran_c_json,
        p.proposal_d_json,
        p.anggota_json,
        p.produk_json,
        p.tte_json,

        p.file_lampiran_c,
        p.file_lampiran_d,

        p.status_pengajuan,
        p.catatan_admin AS catatan_pengajuan,
        p.tanggal_pengajuan,

        v.status_verifikasi,
        v.catatan_admin,
        v.tanggal_verifikasi,
        v.diverifikasi_oleh

    FROM pengajuan_video_digital p

    LEFT JOIN verifikasi_video_digital v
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
            OR p.mata_kuliah LIKE ?
            OR p.proposal_d_json LIKE ?
            OR p.lampiran_c_json LIKE ?
        )
    ";

    $cari = '%' . $keyword . '%';

    $params = [
        $cari,
        $cari,
        $cari,
        $cari,
        $cari
    ];

    $types = 'sssss';
}

$sql .= " ORDER BY p.tanggal_pengajuan DESC";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    error_log(
        'Query daftar video gagal: ' . mysqli_error($koneksi)
    );

    die('Gagal mengambil data pengajuan Video Digital.');
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log(
        'Eksekusi daftar video gagal: ' .
        mysqli_stmt_error($stmt)
    );

    mysqli_stmt_close($stmt);

    die('Gagal menampilkan data pengajuan Video Digital.');
}

$result = mysqli_stmt_get_result($stmt);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    $row['status_verifikasi'] =
        $row['status_verifikasi'] ?? 'menunggu';

    $row['lampiran_c'] = decodeJson(
        $row['lampiran_c_json']
    );

    $row['proposal_d'] = decodeJson(
        $row['proposal_d_json']
    );

    $row['anggota'] = decodeJson(
        $row['anggota_json']
    );

    $row['produk'] = decodeJson(
        $row['produk_json']
    );

    $row['tte'] = decodeJson(
        $row['tte_json']
    );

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
function badgeStatusVideo($status)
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

    .video-title {
        font-weight: 600;
        color: #344054;
    }

    .modal-content {
        border: none;
        border-radius: 12px;
    }

    .video-preview {
        width: 100%;
        max-height: 360px;
        background: #111;
        border-radius: 10px;
    }

    .detail-box {
        background: #f8f9fa;
        padding: 12px;
        border-radius: 8px;
        height: 100%;
    }

    .detail-label {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 4px;
    }
</style>

<div class="container-fluid pt-4 px-4">

    <!-- JUDUL -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Verifikasi Berkas Video Digital</h4>

            <p class="text-muted mb-0">
                Pemeriksaan kelengkapan dokumen dan file pengajuan Video Digital.
            </p>
        </div>

        <span class="badge bg-info text-dark p-2">
            <i class="fa fa-video me-1"></i>
            Video Digital
        </span>

    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['status'], $_GET['pesan'])): ?>

        <?php
        $jenisAlert = $_GET['status'] === 'success'
            ? 'success'
            : 'danger';
        ?>

        <div class="alert alert-<?= $jenisAlert ?> alert-dismissible fade show">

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
                <small class="text-muted">Siap diteruskan</small>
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
                    <h5 class="mb-1">Daftar Pengajuan Video Digital</h5>

                    <small class="text-muted">
                        Periksa dokumen dan file video yang dikirimkan dosen.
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

                        <a
                            href="verifikasi_video.php"
                            class="btn btn-light border"
                        >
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
                            <th>Judul Video / Topik</th>
                            <th>Nama Dosen</th>
                            <th>Mata Kuliah</th>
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

                                Belum ada pengajuan Video Digital.

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($data as $i => $item): ?>

                            <?php
                            $proposal = $item['proposal_d'];

                            $judul = $proposal['d_topik']
                                ?? $proposal['d_judul']
                                ?? $proposal['d_nama_video']
                                ?? 'Belum diisi';

                            [$statusText, $statusClass] =
                                badgeStatusVideo($item['status_verifikasi']);
                            ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    #<?= e($item['id_pengajuan']) ?>
                                </td>

                                <td>
                                    <div class="video-title">
                                        <?= e($judul) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e($item['nama_pengusul']) ?>
                                </td>

                                <td>
                                    <?= e($item['mata_kuliah']) ?>
                                </td>

                                <td>
                                    <?= !empty($item['tanggal_pengajuan'])
                                        ? e(date('d-m-Y', strtotime($item['tanggal_pengajuan'])))
                                        : '-' ?>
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
                                        data-bs-target="#detailVideo<?= (int)$item['id_pengajuan'] ?>"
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

<!-- MODAL DETAIL VIDEO -->
<?php foreach ($data as $item): ?>

<?php
$id = (int)$item['id_pengajuan'];

$lampiranC = $item['lampiran_c'];
$proposalD = $item['proposal_d'];
$anggota = $item['anggota'];
$produk = $item['produk'];
$tte = $item['tte'];

$judul = $proposalD['d_topik']
    ?? $proposalD['d_judul']
    ?? $proposalD['d_nama_video']
    ?? 'Belum diisi';

$bolehVerifikasi = in_array(
    $item['status_verifikasi'],
    ['menunggu', 'revisi'],
    true
);

$catatanTampil = $item['catatan_admin']
    ?? $item['catatan_pengajuan']
    ?? '';
?>

<div
    class="modal fade"
    id="detailVideo<?= $id ?>"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <div>
                    <h5 class="modal-title fw-bold">
                        Pemeriksaan Berkas Video Digital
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

                <!-- INFORMASI PENGUSUL -->
                <h6 class="fw-bold mb-3">
                    Informasi Pengusul
                </h6>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <div class="detail-box">
                            <div class="detail-label">Nama Dosen</div>
                            <strong><?= e($item['nama_pengusul']) ?></strong>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="detail-box">
                            <div class="detail-label">NIDN/NIDK/NIP/NIK</div>
                            <strong><?= e($item['nidn_pengusul']) ?></strong>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="detail-box">
                            <div class="detail-label">Mata Kuliah</div>
                            <strong><?= e($item['mata_kuliah']) ?></strong>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="detail-box">
                            <div class="detail-label">Tanggal Pengajuan</div>
                            <strong><?= e($item['tanggal_pengajuan']) ?></strong>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="detail-box">
                            <div class="detail-label">Topik / Judul Video</div>
                            <strong><?= e($judul) ?></strong>
                        </div>
                    </div>

                </div>

                <hr>

                <!-- DATA LAMPIRAN C -->
                <h6 class="fw-bold mb-3">Data Lampiran C</h6>

                <?php
                $fieldC = [
                    'c_nama' => 'Nama Lengkap',
                    'c_gelar' => 'Gelar Akademik',
                    'c_nidn' => 'NIDN',
                    'c_matkul' => 'Mata Kuliah',
                    'c_bidang' => 'Bidang Keahlian',
                    'c_jurusan' => 'Jurusan'
                ];
                ?>

                <div class="row g-3 mb-4">

                    <?php foreach ($fieldC as $key => $label): ?>

                        <?php if (!empty($lampiranC[$key])): ?>

                            <div class="col-md-6">
                                <div class="detail-box">
                                    <div class="detail-label"><?= e($label) ?></div>
                                    <strong><?= e($lampiranC[$key]) ?></strong>
                                </div>
                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

                <hr>

                <!-- DATA PROPOSAL D -->
                <h6 class="fw-bold mb-3">Data Proposal Lampiran D</h6>

                <?php
                $fieldD = [
                    'd_nama' => 'Nama Pengusul',
                    'd_gelar' => 'Gelar Akademik',
                    'd_nidn' => 'NIDN',
                    'd_alamat' => 'Alamat',
                    'd_email' => 'Email',
                    'd_prodi' => 'Program Studi',
                    'd_matkul' => 'Mata Kuliah',
                    'd_topik' => 'Topik Video',
                    'd_pendahuluan' => 'Pendahuluan',
                    'd_tujuan' => 'Tujuan',
                    'd_konsep' => 'Konsep Video',
                    'd_mekanisme' => 'Mekanisme Produksi',
                    'd_lain' => 'Keterangan Lain',
                    'd_penutup' => 'Penutup',
                    'd_link_rps' => 'Link RPS'
                ];
                ?>

                <div class="row g-3 mb-4">

                    <?php foreach ($fieldD as $key => $label): ?>

                        <?php if (!empty($proposalD[$key])): ?>

                            <div class="col-md-6">
                                <div class="detail-box">
                                    <div class="detail-label"><?= e($label) ?></div>

                                    <div style="white-space:pre-wrap; overflow-wrap:anywhere;">
                                        <?= e($proposalD[$key]) ?>
                                    </div>
                                </div>
                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

                <hr>

                <!-- ANGGOTA -->
                <h6 class="fw-bold mb-3">Data Anggota</h6>

                <?php if (!empty($anggota)): ?>

                    <div class="table-responsive mb-4">

                        <table class="table table-bordered align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Anggota</th>
                                    <th>NIDN</th>
                                    <th>Jurusan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($anggota as $index => $anggotaItem): ?>

                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= e($anggotaItem['nama'] ?? '-') ?></td>
                                        <td><?= e($anggotaItem['nidn'] ?? '-') ?></td>
                                        <td><?= e($anggotaItem['jurusan'] ?? '-') ?></td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p class="text-muted">Tidak ada data anggota.</p>

                <?php endif; ?>

                <hr>

                <!-- PRODUK -->
                <h6 class="fw-bold mb-3">Data Produk Video</h6>

                <?php if (!empty($produk)): ?>

                    <div class="table-responsive mb-4">

                        <table class="table table-bordered align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Judul Produk</th>
                                    <th>Jumlah</th>
                                    <th>Tipe</th>
                                    <th>Semester</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($produk as $index => $produkItem): ?>

                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= e($produkItem['judul'] ?? '-') ?></td>
                                        <td><?= e($produkItem['jumlah'] ?? '-') ?></td>
                                        <td><?= e($produkItem['tipe'] ?? '-') ?></td>
                                        <td><?= e($produkItem['semester'] ?? '-') ?></td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p class="text-muted">Tidak ada data produk.</p>

                <?php endif; ?>

                <hr>

                <!-- TTE -->
                <h6 class="fw-bold mb-3">Informasi TTE</h6>

                <?php if (!empty($tte)): ?>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Nama</div>
                                <?= e($tte['nama'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box">
                                <div class="detail-label">Perihal</div>
                                <?= e($tte['perihal'] ?? '-') ?>
                            </div>
                        </div>

                    </div>

                <?php else: ?>

                    <p class="text-muted">Tidak ada data TTE.</p>

                <?php endif; ?>

                <hr>

                <!-- FILE PDF -->
                <h6 class="fw-bold mb-3">Dokumen Pengajuan</h6>

                <?php
                $fileVideo = [
                    [
                        'label' => 'Surat Pernyataan (Lampiran C)',
                        'path' => $item['file_lampiran_c']
                    ],
                    [
                        'label' => 'Proposal Video (Lampiran D)',
                        'path' => $item['file_lampiran_d']
                    ]
                ];
                ?>

                <?php foreach ($fileVideo as $file): ?>

                    <div class="file-item d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <div>
                            <i class="fa fa-file-pdf text-danger me-2"></i>
                            <strong><?= e($file['label']) ?></strong>
                        </div>

                        <?php if (pathVideoValid($file['path'])): ?>

                            <a
                                href="../dosen/<?= e(str_replace('\\', '/', $file['path'])) ?>"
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

                <!-- STATUS VERIFIKASI -->
                <?php
                [$statusText, $statusClass] =
                    badgeStatusVideo($item['status_verifikasi']);
                ?>

                <div class="mb-3">

                    <label class="form-label fw-bold">
                        Status Verifikasi Admin
                    </label>

                    <div>
                        <span class="status-badge <?= e($statusClass) ?>">
                            <?= e($statusText) ?>
                        </span>
                    </div>

                </div>

                <?php if ($catatanTampil !== ''): ?>

                    <div class="alert alert-warning">

                        <strong>Catatan pemeriksaan sebelumnya:</strong>

                        <div class="mt-1">
                            <?= nl2br(e($catatanTampil)) ?>
                        </div>

                    </div>

                <?php endif; ?>

                <?php if (!empty($item['tanggal_verifikasi'])): ?>

                    <small class="text-muted">
                        Terakhir diperiksa:
                        <?= e($item['tanggal_verifikasi']) ?>

                        <?php if (!empty($item['diverifikasi_oleh'])): ?>
                            oleh <?= e($item['diverifikasi_oleh']) ?>
                        <?php endif; ?>
                    </small>

                <?php endif; ?>

                <hr>

                <!-- FORM AKSI ADMIN -->
                <?php if ($bolehVerifikasi): ?>

                    <form
                        method="POST"
                        action="verifikasi_video.php"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION['csrf_verifikasi_video']) ?>"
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
                                onclick="return confirm('Tandai berkas ini sudah lengkap?')"
                            >
                                <i class="fa fa-check me-1"></i>
                                Berkas Lengkap
                            </button>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="alert alert-success mb-0">
                        Pengajuan sudah diperiksa dan dinyatakan lengkap.
                        Tidak ada tindakan verifikasi yang tersedia saat ini.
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
