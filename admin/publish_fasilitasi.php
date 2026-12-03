
<?php
// Memastikan session aktif tanpa menjalankan session_start() dua kali.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validasi login dan role admin.
// Tidak ada lagi kunci darurat yang membuat pengunjung otomatis menjadi admin.
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// ==========================================
// DATA DUMMY KARYA YANG SUDAH DINILAI REVIEWER
// ==========================================

if (!isset($_SESSION['data_publish'])) {
    $_SESSION['data_publish'] = [
        [
            'id' => 'VID001',
            'jenis' => 'Video Digital',
            'judul' => 'Video Edukasi Polibatam',
            'dosen' => 'Kafka',
            'jurusan' => 'Teknik Informatika',
            'skor' => 85,
            'status' => 'diterima_reviewer'
        ],
        [
            'id' => 'ISBN001',
            'jenis' => 'Buku ISBN',
            'judul' => 'Buku Ajar Pemrograman Web',
            'dosen' => 'Budi',
            'jurusan' => 'Manajemen Bisnis',
            'skor' => 90,
            'status' => 'diterima_reviewer'
        ]
    ];
}

// ==========================================
// PROSES PUBLISH KARYA
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_karya'])) {

    $id_karya = $_POST['id_karya'] ?? '';
    $karya_ditemukan = false;

    foreach ($_SESSION['data_publish'] as &$karya) {

        if ($karya['id'] === $id_karya) {
            $karya_ditemukan = true;

            // Hanya karya yang diterima reviewer yang dapat dipublish.
            if ($karya['status'] === 'diterima_reviewer') {
                $karya['status'] = 'dipublikasikan';

                $_SESSION['flash_publish'] = [
                    'type' => 'success',
                    'message' => 'Karya "' . $karya['judul'] . '" berhasil dipublikasikan.'
                ];
            } elseif ($karya['status'] === 'dipublikasikan') {
                $_SESSION['flash_publish'] = [
                    'type' => 'warning',
                    'message' => 'Karya tersebut sudah dipublikasikan sebelumnya.'
                ];
            } else {
                $_SESSION['flash_publish'] = [
                    'type' => 'danger',
                    'message' => 'Karya belum dinyatakan layak oleh Reviewer.'
                ];
            }

            break;
        }
    }

    unset($karya);

    if (!$karya_ditemukan) {
        $_SESSION['flash_publish'] = [
            'type' => 'danger',
            'message' => 'Data karya tidak ditemukan.'
        ];
    }

    header("Location: publish_fasilitasi.php");
    exit;
}

// ==========================================
// AMBIL DATA KARYA
// ==========================================

$data_karya = $_SESSION['data_publish'];

$jumlah_layak = 0;
$jumlah_publish = 0;

foreach ($data_karya as $karya) {
    if ($karya['status'] === 'diterima_reviewer') {
        $jumlah_layak++;
    }

    if ($karya['status'] === 'dipublikasikan') {
        $jumlah_publish++;
    }
}

// Pisahkan karya yang layak dan yang sudah dipublikasikan.
$karya_layak = array_filter($data_karya, function ($karya) {
    return $karya['status'] === 'diterima_reviewer';
});

$karya_published = array_filter($data_karya, function ($karya) {
    return $karya['status'] === 'dipublikasikan';
});

// Ambil notifikasi.
$flash = $_SESSION['flash_publish'] ?? null;
unset($_SESSION['flash_publish']);

?>

<?php include 'header.php'; ?>

<!-- Main Content -->
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12">

            <div class="bg-light rounded h-100 p-4 shadow-sm">

                <!-- Judul Halaman -->
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1 text-dark fw-bold">Publish Karya Fasilitasi</h4>
                        <p class="text-muted mb-0">
                            Kelola publikasi karya yang telah dinyatakan layak oleh Reviewer.
                        </p>
                    </div>

                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="dashboard.php">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Publish Fasilitasi
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- Notifikasi -->
                <?php if ($flash): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-dismissible fade show rounded-3"
                         role="alert">
                        <i class="fa fa-info-circle me-2"></i>
                        <?php echo htmlspecialchars($flash['message']); ?>

                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Informasi -->
                <div class="alert alert-primary border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
                    <i class="fa fa-info-circle fs-3 me-3"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Daftar Karya Layak Publish</h6>
                        <p class="mb-0 text-secondary" style="font-size: 14px;">
                            Halaman ini digunakan Admin untuk mempublikasikan karya
                            Buku ISBN dan Video Digital yang telah dinyatakan
                            <b>LAYAK</b> oleh Reviewer.
                        </p>
                    </div>
                </div>

                <!-- Ringkasan -->
                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <div class="bg-white rounded-3 shadow-sm p-3 border-start border-warning border-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Menunggu Publish</p>
                                    <h3 class="fw-bold text-dark mb-0">
                                        <?php echo $jumlah_layak; ?>
                                    </h3>
                                </div>
                                <i class="fa fa-clock fs-2 text-warning"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-white rounded-3 shadow-sm p-3 border-start border-success border-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Sudah Dipublikasikan</p>
                                    <h3 class="fw-bold text-dark mb-0">
                                        <?php echo $jumlah_publish; ?>
                                    </h3>
                                </div>
                                <i class="fa fa-check-circle fs-2 text-success"></i>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Tabel Karya Layak Publish -->
                <div class="bg-white rounded-3 shadow-sm p-3 mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0">
                            <i class="fa fa-list-check me-2 text-primary"></i>
                            Karya Menunggu Publish
                        </h5>

                        <span class="badge bg-warning text-dark px-3 py-2">
                            <?php echo $jumlah_layak; ?> Karya
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">
                            <thead class="table-primary text-center">
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Karya</th>
                                    <th>Judul Karya</th>
                                    <th>Dosen & Jurusan</th>
                                    <th>Skor Reviewer</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (count($karya_layak) > 0): ?>

                                    <?php $no = 1; ?>
                                    <?php foreach ($karya_layak as $karya): ?>

                                        <tr>
                                            <td class="text-center">
                                                <?php echo $no++; ?>
                                            </td>

                                            <td class="text-center">
                                                <?php if ($karya['jenis'] === 'Video Digital'): ?>
                                                    <span class="badge bg-danger px-3 py-2">
                                                        <i class="fa fa-video me-1"></i>
                                                        Video Digital
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success px-3 py-2">
                                                        <i class="fa fa-book me-1"></i>
                                                        Buku ISBN
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <strong>
                                                    <?php echo htmlspecialchars($karya['judul']); ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($karya['dosen']); ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($karya['jurusan']); ?>
                                                </small>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-success px-3 py-2">
                                                    <?php echo (int)$karya['skor']; ?> / 100
                                                </span>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-success">
                                                    Layak Publish
                                                </span>
                                            </td>

                                            <td class="text-center">
                                                <form method="POST"
                                                      action="publish_fasilitasi.php"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin mempublikasikan karya ini?');">

                                                    <input type="hidden"
                                                           name="id_karya"
                                                           value="<?php echo htmlspecialchars($karya['id']); ?>">

                                                    <button type="submit"
                                                            name="publish_karya"
                                                            value="1"
                                                            class="btn btn-sm btn-success">
                                                        <i class="fa fa-cloud-upload-alt me-1"></i>
                                                        Publish Sekarang
                                                    </button>

                                                </form>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            <i class="fa fa-inbox fs-2 d-block mb-2"></i>
                                            Belum ada karya yang dinyatakan layak oleh Reviewer.
                                        </td>
                                    </tr>

                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tabel Karya yang Sudah Dipublikasikan -->
                <div class="bg-white rounded-3 shadow-sm p-3">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0">
                            <i class="fa fa-check-circle me-2 text-success"></i>
                            Karya Sudah Dipublikasikan
                        </h5>

                        <span class="badge bg-success px-3 py-2">
                            <?php echo $jumlah_publish; ?> Karya
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">

                            <thead class="table-success text-center">
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Karya</th>
                                    <th>Judul Karya</th>
                                    <th>Dosen & Jurusan</th>
                                    <th>Skor Reviewer</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($karya_published) > 0): ?>

                                    <?php $no = 1; ?>
                                    <?php foreach ($karya_published as $karya): ?>

                                        <tr>
                                            <td class="text-center">
                                                <?php echo $no++; ?>
                                            </td>

                                            <td class="text-center">
                                                <?php if ($karya['jenis'] === 'Video Digital'): ?>
                                                    <span class="badge bg-danger px-3 py-2">
                                                        <i class="fa fa-video me-1"></i>
                                                        Video Digital
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success px-3 py-2">
                                                        <i class="fa fa-book me-1"></i>
                                                        Buku ISBN
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <strong>
                                                    <?php echo htmlspecialchars($karya['judul']); ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($karya['dosen']); ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($karya['jurusan']); ?>
                                                </small>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-success px-3 py-2">
                                                    <?php echo (int)$karya['skor']; ?> / 100
                                                </span>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-success">
                                                    <i class="fa fa-check me-1"></i>
                                                    Dipublikasikan
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fa fa-folder-open fs-2 d-block mb-2"></i>
                                            Belum ada karya yang dipublikasikan.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Footer Admin -->
<?php include 'footer.php'; ?>
