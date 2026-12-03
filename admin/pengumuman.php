
<?php
// Mulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validasi login admin (jangan gunakan kunci darurat admin)
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// DATA SIMULASI DISIMPAN DALAM SESSION
if (!isset($_SESSION['pengumuman'])) {
    $_SESSION['pengumuman'] = [
        [
            'id' => 1,
            'judul' => 'Pendaftaran Fasilitasi Buku ISBN Ganjil 2026/2027',
            'kategori' => 'Buku ISBN',
            'tanggal' => '2026-11-18',
            'isi' => 'Pendaftaran fasilitasi Buku ISBN.',
            'status' => 'Aktif'
        ],
        [
            'id' => 2,
            'judul' => 'Pendaftaran Fasilitasi Video Digital Ganjil 2026/2027',
            'kategori' => 'Video Digital',
            'tanggal' => '2026-11-18',
            'isi' => 'Pendaftaran fasilitasi Video Digital.',
            'status' => 'Aktif'
        ]
    ];
}

$show_alert = false;
$alert_message = '';
$alert_type = 'success';

// PROSES TAMBAH
if (isset($_POST['submit_pengumuman'])) {
    $new_id = 1;

    foreach ($_SESSION['pengumuman'] as $item) {
        if ($item['id'] >= $new_id) {
            $new_id = $item['id'] + 1;
        }
    }

    $_SESSION['pengumuman'][] = [
        'id' => $new_id,
        'judul' => trim($_POST['judul']),
        'kategori' => $_POST['kategori'],
        'tanggal' => date('Y-m-d'),
        'isi' => trim($_POST['isi']),
        'status' => 'Aktif'
    ];

    $show_alert = true;
    $alert_message = 'Pengumuman berhasil diterbitkan!';
}

// PROSES EDIT
if (isset($_POST['submit_edit_pengumuman'])) {
    $id = (int) $_POST['id'];

    foreach ($_SESSION['pengumuman'] as &$item) {
        if ($item['id'] === $id) {
            $item['judul'] = trim($_POST['judul']);
            $item['kategori'] = $_POST['kategori'];
            $item['isi'] = trim($_POST['isi']);
            $item['status'] = $_POST['status'];
            break;
        }
    }
    unset($item);

    $show_alert = true;
    $alert_message = 'Pengumuman berhasil diperbarui!';
}

// PROSES HAPUS
if (isset($_POST['submit_hapus_pengumuman'])) {
    $id = (int) $_POST['id'];

    $_SESSION['pengumuman'] = array_values(
        array_filter($_SESSION['pengumuman'], function ($item) use ($id) {
            return $item['id'] !== $id;
        })
    );

    $show_alert = true;
    $alert_message = 'Pengumuman berhasil dihapus!';
}

// Ambil data pengumuman
$pengumuman = $_SESSION['pengumuman'];

// Fungsi format tanggal
function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $tanggal_array = explode('-', $tanggal);

    return (int)$tanggal_array[2] . ' ' .
        $bulan[(int)$tanggal_array[1]] . ' ' .
        $tanggal_array[0];
}
?>

<?php include 'header.php'; ?>

<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12">
            <div class="bg-light rounded h-100 p-4 shadow-sm">

                <!-- JUDUL -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0 text-dark fw-bold">
                        <i class="fa fa-bullhorn me-2 text-primary"></i>
                        Kelola Pengumuman
                    </h4>

                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="dashboard.php">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Pengumuman
                            </li>
                        </ol>
                    </nav>
                </div>

                <!-- ALERT -->
                <?php if ($show_alert): ?>
                    <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show mb-4" role="alert">
                        <i class="fa fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($alert_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- TOMBOL TAMBAH -->
                <div class="mb-4">
                    <button class="btn btn-primary rounded-pill px-4"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTambahPengumuman">
                        <i class="fa fa-plus-circle me-1"></i>
                        Buat Pengumuman Baru
                    </button>
                </div>

                <!-- TABEL -->
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="table-primary text-center">
                            <tr>
                                <th>No</th>
                                <th>Judul Pengumuman</th>
                                <th>Kategori Fasilitasi</th>
                                <th>Tanggal Dibuat</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (!empty($pengumuman)): ?>
                            <?php foreach ($pengumuman as $index => $item): ?>
                                <tr>
                                    <td class="text-center">
                                        <?php echo $index + 1; ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($item['judul']); ?>
                                        </strong>
                                    </td>

                                    <td class="text-center">
                                        <?php if ($item['kategori'] == 'Buku ISBN'): ?>
                                            <span class="badge bg-success px-3 py-2">
                                                Buku ISBN
                                            </span>
                                        <?php elseif ($item['kategori'] == 'Video Digital'): ?>
                                            <span class="badge bg-danger px-3 py-2">
                                                Video Digital
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-primary px-3 py-2">
                                                Semua
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">
                                        <?php echo formatTanggal($item['tanggal']); ?>
                                    </td>

                                    <td class="text-center">
                                        <?php if ($item['status'] == 'Aktif'): ?>
                                            <span class="badge bg-success">
                                                Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                Nonaktif
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">
                                        <!-- TOMBOL EDIT -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary mb-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditPengumuman<?php echo $item['id']; ?>">
                                            <i class="fa fa-edit"></i> Edit
                                        </button>

                                        <!-- TOMBOL HAPUS -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger mb-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalHapusPengumuman<?php echo $item['id']; ?>">
                                            <i class="fa fa-trash"></i> Hapus
                                        </button>
                                    </td>
                                </tr>

                                <!-- MODAL EDIT -->
                                <div class="modal fade"
                                     id="modalEditPengumuman<?php echo $item['id']; ?>"
                                     tabindex="-1"
                                     aria-hidden="true">

                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content border-0 shadow">

                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">
                                                    <i class="fa fa-edit me-2"></i>
                                                    Edit Pengumuman
                                                </h5>

                                                <button type="button"
                                                        class="btn-close btn-close-white"
                                                        data-bs-dismiss="modal">
                                                </button>
                                            </div>

                                            <form method="POST">
                                                <div class="modal-body p-4">

                                                    <input type="hidden"
                                                           name="id"
                                                           value="<?php echo $item['id']; ?>">

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">
                                                            Judul Pengumuman
                                                        </label>

                                                        <input type="text"
                                                               class="form-control"
                                                               name="judul"
                                                               value="<?php echo htmlspecialchars($item['judul']); ?>"
                                                               required>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">
                                                            Kategori Fasilitasi
                                                        </label>

                                                        <select class="form-select"
                                                                name="kategori"
                                                                required>

                                                            <option value="Video Digital"
                                                                <?php if ($item['kategori'] == 'Video Digital') echo 'selected'; ?>>
                                                                Video Digital
                                                            </option>

                                                            <option value="Buku ISBN"
                                                                <?php if ($item['kategori'] == 'Buku ISBN') echo 'selected'; ?>>
                                                                Buku ISBN
                                                            </option>

                                                            <option value="Semua"
                                                                <?php if ($item['kategori'] == 'Semua') echo 'selected'; ?>>
                                                                Semua (Video & Buku)
                                                            </option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">
                                                            Isi Pengumuman
                                                        </label>

                                                        <textarea class="form-control"
                                                                  name="isi"
                                                                  rows="4"
                                                                  required><?php echo htmlspecialchars($item['isi']); ?></textarea>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">
                                                            Status
                                                        </label>

                                                        <select class="form-select"
                                                                name="status"
                                                                required>

                                                            <option value="Aktif"
                                                                <?php if ($item['status'] == 'Aktif') echo 'selected'; ?>>
                                                                Aktif
                                                            </option>

                                                            <option value="Nonaktif"
                                                                <?php if ($item['status'] == 'Nonaktif') echo 'selected'; ?>>
                                                                Nonaktif
                                                            </option>
                                                        </select>
                                                    </div>

                                                </div>

                                                <div class="modal-footer border-0">
                                                    <button type="button"
                                                            class="btn btn-secondary"
                                                            data-bs-dismiss="modal">
                                                        Batal
                                                    </button>

                                                    <button type="submit"
                                                            name="submit_edit_pengumuman"
                                                            class="btn btn-primary">
                                                        <i class="fa fa-save me-1"></i>
                                                        Simpan Perubahan
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- MODAL HAPUS -->
                                <div class="modal fade"
                                     id="modalHapusPengumuman<?php echo $item['id']; ?>"
                                     tabindex="-1"
                                     aria-hidden="true">

                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">

                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title">
                                                    <i class="fa fa-trash me-2"></i>
                                                    Hapus Pengumuman
                                                </h5>

                                                <button type="button"
                                                        class="btn-close btn-close-white"
                                                        data-bs-dismiss="modal">
                                                </button>
                                            </div>

                                            <div class="modal-body p-4">
                                                <p>
                                                    Apakah Anda yakin ingin menghapus pengumuman berikut?
                                                </p>

                                                <strong>
                                                    <?php echo htmlspecialchars($item['judul']); ?>
                                                </strong>

                                                <p class="text-danger small mt-3 mb-0">
                                                    Data pengumuman akan dihapus dari daftar.
                                                </p>
                                            </div>

                                            <div class="modal-footer border-0">
                                                <button type="button"
                                                        class="btn btn-secondary"
                                                        data-bs-dismiss="modal">
                                                    Batal
                                                </button>

                                                <form method="POST">
                                                    <input type="hidden"
                                                           name="id"
                                                           value="<?php echo $item['id']; ?>">

                                                    <button type="submit"
                                                            name="submit_hapus_pengumuman"
                                                            class="btn btn-danger">
                                                        <i class="fa fa-trash me-1"></i>
                                                        Ya, Hapus
                                                    </button>
                                                </form>
                                            </div>

                                        </div>
                                    </div>
                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="fa fa-inbox fa-2x mb-2"></i>
                                    <br>
                                    Belum ada pengumuman.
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

<!-- MODAL TAMBAH PENGUMUMAN -->
<div class="modal fade"
     id="modalTambahPengumuman"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fa fa-bullhorn me-2"></i>
                    Buat Pengumuman Baru
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                </button>
            </div>

            <form method="POST">
                <div class="modal-body p-4">

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Judul Pengumuman
                        </label>

                        <input type="text"
                               class="form-control"
                               name="judul"
                               placeholder="Contoh: Pendaftaran Fasilitasi Video Digital Ganjil 2026/2027"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Kategori Fasilitasi
                        </label>

                        <select class="form-select"
                                name="kategori"
                                required>

                            <option value="Video Digital">
                                Video Digital
                            </option>

                            <option value="Buku ISBN">
                                Buku ISBN
                            </option>

                            <option value="Semua">
                                Semua (Video & Buku)
                            </option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Isi Pengumuman / Deskripsi
                        </label>

                        <textarea class="form-control"
                                  name="isi"
                                  rows="4"
                                  placeholder="Tulis detail informasi pendaftaran, batas waktu, syarat, dll..."
                                  required></textarea>
                    </div>

                </div>

                <div class="modal-footer border-0">
                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit"
                            name="submit_pengumuman"
                            class="btn btn-primary">
                        <i class="fa fa-paper-plane me-1"></i>
                        Terbitkan Pengumuman
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
