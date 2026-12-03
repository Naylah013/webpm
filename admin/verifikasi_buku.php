
<?php
include 'header.php';

/*
|--------------------------------------------------------------------------
| DATA DEMO
| Nantinya ganti dengan data dari database pengajuan dosen.
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['verifikasi_buku_demo'])) {
    $_SESSION['verifikasi_buku_demo'] = [
        [
            'id' => 'ISBN-001',
            'judul' => 'Dasar-Dasar Pemrograman Web',
            'dosen' => 'Budi Santoso',
            'prodi' => 'Teknik Informatika',
            'tanggal' => '2026-12-01',
            'status' => 'Menunggu',
            'catatan' => '',
            'berkas' => [
                'Naskah Buku.pdf',
                'Surat Pernyataan Penulis.pdf',
                'Biodata Penulis.pdf'
            ]
        ],
        [
            'id' => 'ISBN-002',
            'judul' => 'Manajemen Sistem Informasi',
            'dosen' => 'Siti Aminah',
            'prodi' => 'Manajemen Bisnis',
            'tanggal' => '2026-12-02',
            'status' => 'Perlu Perbaikan',
            'catatan' => 'Mohon lengkapi surat pernyataan penulis.',
            'berkas' => [
                'Naskah Buku.pdf',
                'Biodata Penulis.pdf'
            ]
        ],
        [
            'id' => 'ISBN-003',
            'judul' => 'Algoritma dan Struktur Data',
            'dosen' => 'Andi Pratama',
            'prodi' => 'Teknik Informatika',
            'tanggal' => '2026-12-02',
            'status' => 'Lengkap',
            'catatan' => '',
            'berkas' => [
                'Naskah Buku.pdf',
                'Surat Pernyataan Penulis.pdf',
                'Biodata Penulis.pdf'
            ]
        ]
    ];
}

/*
|--------------------------------------------------------------------------
| PROSES VERIFIKASI DEMO
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_verifikasi'])) {
    $id = $_POST['id'] ?? '';
    $aksi = $_POST['aksi_verifikasi'];

    foreach ($_SESSION['verifikasi_buku_demo'] as &$item) {
        if ($item['id'] === $id) {
            if ($aksi === 'lengkap') {
                $item['status'] = 'Lengkap';
                $item['catatan'] = '';
            } elseif ($aksi === 'perbaikan') {
                $catatan = trim($_POST['catatan'] ?? '');

                if ($catatan !== '') {
                    $item['status'] = 'Perlu Perbaikan';
                    $item['catatan'] = $catatan;
                }
            }

            break;
        }
    }
    unset($item);

    header('Location: verifikasi_buku.php');
    exit;
}

$data = $_SESSION['verifikasi_buku_demo'];

$total = count($data);
$menunggu = 0;
$lengkap = 0;
$perbaikan = 0;

foreach ($data as $item) {
    if ($item['status'] === 'Menunggu') $menunggu++;
    if ($item['status'] === 'Lengkap') $lengkap++;
    if ($item['status'] === 'Perlu Perbaikan') $perbaikan++;
}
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
        padding: 11px 13px;
        border-radius: 8px;
        margin-bottom: 8px;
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
            <i class="fa fa-book me-1"></i> Buku ISBN
        </span>
    </div>

    <!-- RINGKASAN -->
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
                <small class="text-muted">Menunggu kelengkapan</small>
            </div>
        </div>

    </div>

    <!-- TABEL -->
    <div class="card verification-card">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="mb-1">Daftar Pengajuan Buku ISBN</h5>
                    <small class="text-muted">Periksa dokumen yang dikirimkan dosen.</small>
                </div>

                <input type="text"
                       id="searchBuku"
                       class="form-control mt-2"
                       style="max-width:280px"
                       placeholder="Cari judul atau nama dosen...">
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle" id="tableBuku">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>ID Pengajuan</th>
                            <th>Judul Buku</th>
                            <th>Nama Dosen</th>
                            <th>Program Studi</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Belum ada pengajuan Buku ISBN.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($data as $i => $item): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($item['id']) ?></td>
                            <td><?= htmlspecialchars($item['judul']) ?></td>
                            <td><?= htmlspecialchars($item['dosen']) ?></td>
                            <td><?= htmlspecialchars($item['prodi']) ?></td>
                            <td><?= htmlspecialchars($item['tanggal']) ?></td>

                            <td>
                                <?php if ($item['status'] === 'Menunggu'): ?>
                                    <span class="status-badge status-waiting">Menunggu</span>
                                <?php elseif ($item['status'] === 'Lengkap'): ?>
                                    <span class="status-badge status-complete">Lengkap</span>
                                <?php else: ?>
                                    <span class="status-badge status-revision">Perlu Perbaikan</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <button type="button"
                                        class="btn btn-sm btn-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailBuku<?= $i ?>">
                                    <i class="fa fa-eye me-1"></i> Periksa
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>

</div>

<!-- MODAL DILETAKKAN DI LUAR TABEL -->
<?php foreach ($data as $i => $item): ?>
<div class="modal fade" id="detailBuku<?= $i ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Pemeriksaan Berkas Buku ISBN</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <small class="text-muted">ID Pengajuan</small>
                        <div class="fw-bold"><?= htmlspecialchars($item['id']) ?></div>
                    </div>

                    <div class="col-md-6 mb-2">
                        <small class="text-muted">Nama Dosen</small>
                        <div class="fw-bold"><?= htmlspecialchars($item['dosen']) ?></div>
                    </div>

                    <div class="col-md-6 mb-2">
                        <small class="text-muted">Judul Buku</small>
                        <div class="fw-bold"><?= htmlspecialchars($item['judul']) ?></div>
                    </div>

                    <div class="col-md-6 mb-2">
                        <small class="text-muted">Program Studi</small>
                        <div><?= htmlspecialchars($item['prodi']) ?></div>
                    </div>
                </div>

                <hr>

                <h6 class="mb-3">Daftar Berkas Pengajuan</h6>

                <?php foreach ($item['berkas'] as $berkas): ?>
                    <div class="file-item d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fa fa-file-pdf text-danger me-2"></i>
                            <?= htmlspecialchars($berkas) ?>
                        </span>
                        <span class="badge bg-secondary">Data demo</span>
                    </div>
                <?php endforeach; ?>

                <div class="alert alert-info mt-3">
                    <i class="fa fa-info-circle me-1"></i>
                    Daftar berkas masih berupa contoh. File asli dan tombol unduh akan dihubungkan saat integrasi.
                </div>

                <?php if ($item['catatan'] !== ''): ?>
                    <div class="alert alert-warning">
                        <strong>Catatan pemeriksaan:</strong><br>
                        <?= htmlspecialchars($item['catatan']) ?>
                    </div>
                <?php endif; ?>

                <hr>

                <form method="POST" action="verifikasi_buku.php">
                    <input type="hidden" name="id"
                           value="<?= htmlspecialchars($item['id']) ?>">

                    <label class="form-label fw-bold">Catatan untuk Dosen</label>

                    <textarea name="catatan"
                              class="form-control mb-3"
                              rows="3"
                              placeholder="Tuliskan dokumen yang perlu diperbaiki..."><?= htmlspecialchars($item['catatan']) ?></textarea>

                    <div class="d-flex flex-wrap justify-content-end gap-2">

                        <button type="submit"
                                name="aksi_verifikasi"
                                value="perbaikan"
                                class="btn btn-danger">
                            <i class="fa fa-undo me-1"></i>
                            Kembalikan untuk Perbaikan
                        </button>

                        <button type="submit"
                                name="aksi_verifikasi"
                                value="lengkap"
                                class="btn btn-success"
                                onclick="return confirm('Tandai berkas ini sudah lengkap?')">
                            <i class="fa fa-check me-1"></i>
                            Berkas Lengkap
                        </button>

                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('searchBuku');
    const rows = document.querySelectorAll('#tableBuku tbody tr');

    if (search) {
        search.addEventListener('input', function () {
            const keyword = this.value.toLowerCase();

            rows.forEach(function (row) {
                row.style.display = row.innerText.toLowerCase().includes(keyword)
                    ? ''
                    : 'none';
            });
        });
    }
});
</script>

<?php include 'footer.php'; ?>
