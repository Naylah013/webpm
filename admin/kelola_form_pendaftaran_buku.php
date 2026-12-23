<?php
/*
 * admin/kelola_form_pendaftaran_buku.php
 * Pengelolaan pertanyaan Lampiran A, Lampiran B, dan Lampiran Pelengkap.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$lampiran = [
    'A' => [
        'nama' => 'Lampiran A',
        'judul' => 'Surat Pernyataan',
        'deskripsi' => 'Identitas pengusul dan pernyataan naskah.',
        'tabel' => 'form_pertanyaan_buku_a',
        'ikon' => 'fa-file-signature',
        'warna' => 'primary'
    ],
    'B' => [
        'nama' => 'Lampiran B',
        'judul' => 'Biodata Penulis',
        'deskripsi' => 'Identitas, kontak, dan riwayat penulis.',
        'tabel' => 'form_pertanyaan_buku_b',
        'ikon' => 'fa-user-edit',
        'warna' => 'purple'
    ],
    'PELENGKAP' => [
        'nama' => 'Lampiran Pelengkap',
        'judul' => 'Dokumen Pendukung',
        'deskripsi' => 'Dokumen pendukung dan keterangan tambahan.',
        'tabel' => 'form_pertanyaan_buku_pelengkap',
        'ikon' => 'fa-paperclip',
        'warna' => 'success'
    ]
];

if (empty($_SESSION['csrf_form_buku'])) {
    $_SESSION['csrf_form_buku'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_form_buku'];
$pesan = '';
$jenisPesan = 'success';

function redirectForm($query = '') {
    header('Location: kelola_form_pendaftaran_buku.php' . ($query ? '?' . $query : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf_form_buku'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Token keamanan tidak valid. Muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $kode = $_POST['lampiran'] ?? '';
    if (!isset($lampiran[$kode])) {
        $pesan = 'Lampiran tidak valid.';
        $jenisPesan = 'danger';
    } else {
        $tabel = $lampiran[$kode]['tabel']; // berasal dari allowlist, bukan input SQL bebas
        if ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) {
                $pesan = 'Pertanyaan tidak ditemukan.';
                $jenisPesan = 'danger';
            } else {
                $stmt = mysqli_prepare($koneksi, "DELETE FROM `$tabel` WHERE id = ?");
                if (!$stmt) {
                    $pesan = 'Query hapus gagal disiapkan: ' . mysqli_error($koneksi);
                    $jenisPesan = 'danger';
                } else {
                    mysqli_stmt_bind_param($stmt, 'i', $id);
                    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
                        $pesan = 'Pertanyaan berhasil dihapus.';
                    } else {
                        $pesan = 'Data tidak ditemukan atau gagal dihapus.';
                        $jenisPesan = 'danger';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($aksi === 'simpan') {
            $id = (int)($_POST['id'] ?? 0);
            $label = trim($_POST['label_pertanyaan'] ?? '');
            $tipe = $_POST['tipe_input'] ?? 'text';
            $wajib = isset($_POST['wajib']) ? 1 : 0;
            $opsi = trim($_POST['opsi'] ?? '');
            $urutan = max(1, (int)($_POST['urutan'] ?? 1));
            $aktif = isset($_POST['aktif']) ? 1 : 0;
            $tipeValid = ['heading', 'text', 'textarea', 'number', 'select'];

            if ($label === '' || !in_array($tipe, $tipeValid, true)) {
                $pesan = 'Teks pertanyaan dan jenis input wajib diperiksa kembali.';
                $jenisPesan = 'danger';
            } elseif ($tipe === 'select' && $opsi === '') {
                $pesan = 'Daftar pilihan wajib diisi untuk jenis Pilihan Jawaban.';
                $jenisPesan = 'danger';
            } else {
                if ($tipe === 'heading') {
                    $wajib = 0;
                    $opsi = '';
                }

                if ($id > 0) {
                    $sql = "UPDATE `$tabel`
                            SET label_pertanyaan=?, tipe_input=?, wajib=?, opsi=?, urutan=?, aktif=?
                            WHERE id=?";
                    $stmt = mysqli_prepare($koneksi, $sql);
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ssisiii', $label, $tipe, $wajib, $opsi, $urutan, $aktif, $id);
                    }
                } else {
                    $sql = "INSERT INTO `$tabel`
                            (label_pertanyaan, tipe_input, wajib, opsi, urutan, aktif)
                            VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($koneksi, $sql);
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ssisii', $label, $tipe, $wajib, $opsi, $urutan, $aktif);
                    }
                }

                if (empty($stmt)) {
                    $pesan = 'Query penyimpanan gagal disiapkan: ' . mysqli_error($koneksi);
                    $jenisPesan = 'danger';
                } else {
                    if (mysqli_stmt_execute($stmt)) {
                        $pesan = $id > 0 ? 'Pertanyaan berhasil diperbarui.' : 'Pertanyaan baru berhasil ditambahkan.';
                    } else {
                        $pesan = 'Gagal menyimpan pertanyaan: ' . mysqli_stmt_error($stmt);
                        $jenisPesan = 'danger';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $pesan = 'Aksi tidak dikenali.';
            $jenisPesan = 'danger';
        }
    }
}

$edit = null;
$editKode = $_GET['lampiran'] ?? 'A';
if (!isset($lampiran[$editKode])) $editKode = 'A';
if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $editKode = $_GET['lampiran'] ?? 'A';
    if ($idEdit > 0 && isset($lampiran[$editKode])) {
        $tabelEdit = $lampiran[$editKode]['tabel'];
        $stmt = mysqli_prepare($koneksi, "SELECT * FROM `$tabelEdit` WHERE id=? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $idEdit);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $edit = mysqli_fetch_assoc($res) ?: null;
            mysqli_stmt_close($stmt);
        }
    }
}

$data = [];
$total = $aktif = $nonaktif = $heading = 0;
foreach ($lampiran as $kode => $info) {
    $data[$kode] = [];
    $tabel = $info['tabel'];
    $res = mysqli_query($koneksi, "SELECT * FROM `$tabel` ORDER BY urutan ASC, id ASC");
    if (!$res) {
        die('Gagal membaca ' . h($info['nama']) . ': ' . h(mysqli_error($koneksi)));
    }
    while ($row = mysqli_fetch_assoc($res)) {
        $data[$kode][] = $row;
        $total++;
        if ((int)$row['aktif'] === 1) $aktif++; else $nonaktif++;
        if ($row['tipe_input'] === 'heading') $heading++;
    }
    mysqli_free_result($res);
}

include __DIR__ . '/header.php';
?>

<style>
.form-management{color:#263445;padding-bottom:40px}
.form-management .page-heading{font-size:25px;font-weight:750;letter-spacing:-.5px;color:#263445}
.form-management .page-subtitle,.muted-small{color:#8794a5;font-size:12px;line-height:1.6}
.form-management .stat-card,.form-management .main-card,.form-management .lampiran-card{background:#fff;border:1px solid #edf1f5;border-radius:15px}
.form-management .stat-card{padding:19px;height:100%}
.form-management .stat-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#eaf8ff;color:#269bc9}
.form-management .stat-number{font-size:26px;font-weight:750;margin-top:10px}
.form-management .stat-label{font-size:12px;color:#8794a5}
.form-management .card-heading,.form-management .lampiran-header{padding:18px 22px;border-bottom:1px solid #edf1f5}
.form-management .card-content{padding:22px}
.form-management .section-title,.form-management .lampiran-title{font-size:15px;font-weight:750;margin:0;color:#263445}
.form-management .form-label{font-size:12px;font-weight:650;color:#42536a}
.form-management .form-control,.form-management .form-select{font-size:12px;border-radius:9px;min-height:42px;border-color:#e2e8ef}
.form-management textarea.form-control{min-height:105px}
.form-management .info-note{background:#eff9ff;border:1px solid #d8effb;border-radius:11px;padding:14px 16px;color:#397d9d;font-size:12px;line-height:1.7}
.form-management .lampiran-card{overflow:hidden;margin-bottom:20px}
.form-management .lampiran-header{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.form-management .table{font-size:12px;margin:0}
.form-management .table th{background:#f8fafc;color:#8794a5;font-size:10px;text-transform:uppercase;letter-spacing:.4px;padding:13px}
.form-management .table td{padding:13px;vertical-align:middle}
.form-management .heading-row td{background:#eff8fd;color:#187da9;font-weight:750}
.form-management .badge-soft{display:inline-block;padding:6px 9px;border-radius:7px;background:#f1f5f9;color:#627187;font-size:10px;font-weight:700}
.form-management .badge-active{background:#e9f9f1;color:#15966a}
.form-management .badge-inactive{background:#f0f2f5;color:#8792a1}
.form-management .btn{font-size:12px;border-radius:8px}
.form-management .btn-primary{background:#269bc9;border-color:#269bc9}
.form-management .btn-action{width:31px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center}
@media(max-width:768px){.form-management .page-heading{font-size:21px}.form-management .card-content{padding:16px}}
</style>

<div class="container-fluid py-4 form-management">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="page-heading mb-2">Kelola Form Pendaftaran Buku ISBN</h3>
            <p class="page-subtitle mb-0">Atur pertanyaan Lampiran A, Lampiran B, dan dokumen pelengkap yang akan digunakan pada formulir dosen.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="preview_form_pendaftaran_buku.php" target="_blank" class="btn btn-outline-primary px-3 py-2">
                <i class="fas fa-eye me-1"></i> Preview Form Dosen
            </a>
            <a href="kelola_form_pendaftaran.php" class="btn btn-outline-secondary px-3 py-2">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <div class="info-note mb-4">
        <i class="fas fa-info-circle me-2"></i>
        Pertanyaan aktif akan ditampilkan pada formulir. Pertanyaan nonaktif tetap tersimpan tetapi tidak ditampilkan. Perubahan di halaman ini langsung terbaca oleh halaman preview.
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?php echo h($jenisPesan); ?> alert-dismissible fade show">
            <?php echo h($pesan); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <?php
        $stats = [
            ['Total Pertanyaan', $total, 'fa-list-ul'],
            ['Pertanyaan Aktif', $aktif, 'fa-check-circle'],
            ['Pertanyaan Nonaktif', $nonaktif, 'fa-eye-slash'],
            ['Judul / Pemisah', $heading, 'fa-heading']
        ];
        foreach ($stats as $s):
        ?>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas <?php echo h($s[2]); ?>"></i></div>
                <div class="stat-number"><?php echo (int)$s[1]; ?></div>
                <div class="stat-label"><?php echo h($s[0]); ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="main-card mb-4">
        <div class="card-heading">
            <h5 class="section-title"><i class="fas <?php echo $edit ? 'fa-edit' : 'fa-plus-circle'; ?> text-primary me-2"></i><?php echo $edit ? 'Edit Pertanyaan' : 'Tambah Pertanyaan Baru'; ?></h5>
            <div class="muted-small mt-1">Semua perubahan dikelola melalui dashboard, tanpa mengubah kode PHP.</div>
        </div>
        <div class="card-content">
            <form method="POST" action="kelola_form_pendaftaran_buku.php">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Lampiran</label>
                        <select name="lampiran" class="form-select" required>
                            <?php foreach ($lampiran as $kode => $info): ?>
                                <option value="<?php echo h($kode); ?>" <?php echo $editKode === $kode ? 'selected' : ''; ?>>
                                    <?php echo h($info['nama'] . ' — ' . $info['judul']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Teks Pertanyaan / Judul Bagian</label>
                        <input type="text" name="label_pertanyaan" class="form-control" required maxlength="1000"
                               value="<?php echo h($edit['label_pertanyaan'] ?? ''); ?>"
                               placeholder="Contoh: Nama lengkap pengusul">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jenis Input</label>
                        <select name="tipe_input" id="tipeInput" class="form-select" required>
                            <?php
                            $types = ['text'=>'Teks Singkat','textarea'=>'Paragraf','number'=>'Angka','select'=>'Pilihan Jawaban','heading'=>'Judul / Pemisah Bagian'];
                            $selectedType = $edit['tipe_input'] ?? 'text';
                            foreach ($types as $v=>$label):
                            ?>
                                <option value="<?php echo h($v); ?>" <?php echo $selectedType === $v ? 'selected' : ''; ?>><?php echo h($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" class="form-control" min="1" required value="<?php echo (int)($edit['urutan'] ?? 1); ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end gap-4 pb-2">
                        <div class="form-check" id="wajibWrap">
                            <input type="checkbox" class="form-check-input" name="wajib" id="wajib" <?php echo !isset($edit['wajib']) || (int)$edit['wajib'] === 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="wajib">Wajib diisi</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="aktif" id="aktif" <?php echo !isset($edit['aktif']) || (int)$edit['aktif'] === 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="aktif">Aktif</label>
                        </div>
                    </div>
                    <div class="col-12" id="opsiWrap">
                        <label class="form-label">Pilihan Jawaban (satu pilihan per baris)</label>
                        <textarea name="opsi" id="opsi" class="form-control" rows="4" placeholder="Ya&#10;Tidak"><?php echo h($edit['opsi'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="alert alert-info py-2 small mt-3 mb-0" id="headingInfo" style="display:none">
                    Jenis Judul / Pemisah hanya menampilkan teks bagian dan tidak membutuhkan jawaban.
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i><?php echo $edit ? 'Simpan Perubahan' : 'Tambah Pertanyaan'; ?></button>
                    <?php if ($edit): ?><a href="kelola_form_pendaftaran_buku.php" class="btn btn-light border px-3">Batal Edit</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php foreach ($lampiran as $kode => $info): ?>
        <div class="lampiran-card">
            <div class="lampiran-header">
                <div>
                    <h5 class="lampiran-title"><i class="fas <?php echo h($info['ikon']); ?> text-primary me-2"></i><?php echo h($info['nama'] . ' — ' . $info['judul']); ?></h5>
                    <div class="muted-small"><?php echo h($info['deskripsi']); ?></div>
                </div>
                <span class="badge-soft"><?php echo count($data[$kode]); ?> data</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr>
                        <th style="width:55px">No.</th><th style="width:75px">Urutan</th><th>Pertanyaan / Judul</th>
                        <th style="width:130px">Jenis</th><th style="width:85px">Wajib</th><th style="width:100px">Status</th><th style="width:100px">Aksi</th>
                    </tr></thead>
                    <tbody>
                    <?php if (!$data[$kode]): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pertanyaan pada <?php echo h($info['nama']); ?>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data[$kode] as $i=>$r): ?>
                            <tr class="<?php echo $r['tipe_input'] === 'heading' ? 'heading-row' : ''; ?>">
                                <td><?php echo $i+1; ?></td>
                                <td><?php echo (int)$r['urutan']; ?></td>
                                <td>
                                    <strong><?php echo h($r['label_pertanyaan']); ?></strong>
                                    <?php if ($r['tipe_input'] === 'select'): ?>
                                        <div class="muted-small">Opsi: <?php echo nl2br(h($r['opsi'])); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge-soft"><?php echo h($types[$r['tipe_input']] ?? $r['tipe_input']); ?></span></td>
                                <td><?php echo $r['tipe_input'] === 'heading' ? '—' : ((int)$r['wajib'] ? '<span class="text-danger fw-bold">Ya</span>' : 'Tidak'); ?></td>
                                <td><span class="badge-soft <?php echo (int)$r['aktif'] ? 'badge-active' : 'badge-inactive'; ?>"><?php echo (int)$r['aktif'] ? 'Aktif' : 'Nonaktif'; ?></span></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-outline-primary btn-action" title="Edit" href="?edit=<?php echo (int)$r['id']; ?>&lampiran=<?php echo h($kode); ?>"><i class="fas fa-edit"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pertanyaan ini?')">
                                        <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="lampiran" value="<?php echo h($kode); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                        <button class="btn btn-outline-danger btn-action" type="submit" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const type = document.getElementById('tipeInput');
    const opsiWrap = document.getElementById('opsiWrap');
    const opsi = document.getElementById('opsi');
    const wajibWrap = document.getElementById('wajibWrap');
    const wajib = document.getElementById('wajib');
    const headingInfo = document.getElementById('headingInfo');

    function updateType() {
        const isSelect = type.value === 'select';
        const isHeading = type.value === 'heading';
        opsiWrap.style.display = isSelect ? 'block' : 'none';
        opsi.required = isSelect;
        wajibWrap.style.display = isHeading ? 'none' : 'block';
        headingInfo.style.display = isHeading ? 'block' : 'none';
        if (isHeading) wajib.checked = false;
    }
    type.addEventListener('change', updateType);
    updateType();
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
