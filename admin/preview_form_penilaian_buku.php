
<?php
/*
 * admin/preview_form_penilaian_buku.php
 * Preview instrumen penilaian Buku ISBN dari sisi admin.
 *
 * Fitur:
 * - Menggunakan autentikasi admin yang sama dengan halaman kelola form.
 * - Pilihan jenis buku: Bahan Ajar atau Pedoman/Panduan.
 * - Kriteria "semua" ditampilkan pada kedua jenis buku.
 * - Kriteria khusus hanya ditampilkan sesuai jenis buku.
 * - Bobot dinormalisasi agar total setiap jenis menjadi 100 poin.
 * - Hanya menampilkan preview, tidak menyimpan penilaian reviewer.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../koneksi.php';

/* AUTENTIKASI: SAMA DENGAN HALAMAN KELOLA ADMIN */
if (empty($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia.');
}

mysqli_set_charset($koneksi, 'utf8mb4');

/* ==========================================
   HELPER
========================================== */

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

function formatBobotPreview($nilai): string
{
    return number_format((float)$nilai, 2, ',', '.');
}

/* ==========================================
   PILIH JENIS BUKU
========================================== */

$jenisBuku = $_GET['jenis'] ?? 'isi_buku';

if (!in_array($jenisBuku, ['isi_buku', 'pedoman_panduan'], true)) {
    $jenisBuku = 'isi_buku';
}

$judulJenis = $jenisBuku === 'isi_buku'
    ? 'Bahan Ajar'
    : 'Pedoman/Panduan';

$deskripsiJenis = $jenisBuku === 'isi_buku'
    ? 'Instrumen penilaian untuk naskah yang diajukan sebagai bahan ajar.'
    : 'Instrumen penilaian untuk naskah yang diajukan sebagai pedoman atau panduan.';

/* ==========================================
   AMBIL KELOMPOK DAN KRITERIA AKTIF
========================================== */

$kelompok = [];
$kriteriaPerKelompok = [];
$totalBobotAsli = 0;
$totalKriteria = 0;

$stmt = $koneksi->prepare("
    SELECT
        g.id_kelompok,
        g.kode_kelompok,
        g.nama_kelompok,
        g.urutan AS urutan_kelompok,

        k.id_kriteria,
        k.kode_kriteria,
        k.nama_kriteria,
        k.bobot,
        k.jenis_buku,
        k.keterangan,
        k.opsional,
        k.urutan AS urutan_kriteria

    FROM form_penilaian_buku_kelompok g

    LEFT JOIN form_penilaian_buku_kriteria k
        ON k.id_kelompok = g.id_kelompok
        AND k.aktif = 1
        AND (
            k.jenis_buku = 'semua'
            OR k.jenis_buku = ?
        )

    WHERE g.aktif = 1

    ORDER BY
        g.urutan ASC,
        g.id_kelompok ASC,
        k.urutan ASC,
        k.id_kriteria ASC
");

$stmt->bind_param('s', $jenisBuku);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {

    $idKelompok = (int)$row['id_kelompok'];

    if (!isset($kelompok[$idKelompok])) {
        $kelompok[$idKelompok] = [
            'id_kelompok' => $idKelompok,
            'kode_kelompok' => $row['kode_kelompok'],
            'nama_kelompok' => $row['nama_kelompok'],
            'urutan' => $row['urutan_kelompok']
        ];

        $kriteriaPerKelompok[$idKelompok] = [];
    }

    /*
     * LEFT JOIN memungkinkan kelompok tetap terbaca
     * meskipun belum memiliki kriteria aktif.
     */
    if ($row['id_kriteria'] !== null) {

        $bobot = max(0, (float)$row['bobot']);

        $kriteriaPerKelompok[$idKelompok][] = [
            'id_kriteria' => (int)$row['id_kriteria'],
            'kode_kriteria' => $row['kode_kriteria'],
            'nama_kriteria' => $row['nama_kriteria'],
            'bobot_asli' => $bobot,
            'jenis_buku' => $row['jenis_buku'],
            'keterangan' => $row['keterangan'],
            'opsional' => (int)$row['opsional'],
            'urutan' => (int)$row['urutan_kriteria'],
            'bobot_tampil' => 0
        ];

        $totalBobotAsli += $bobot;
        $totalKriteria++;
    }
}

$stmt->close();

/* ==========================================
   NORMALISASI BOBOT MENJADI 100 POIN
========================================== */

/*
 * Bobot dari database digunakan sebagai proporsi.
 * Contoh:
 * - Total bobot aktif = 150
 * - Bobot kriteria = 30
 * - Bobot tampil = 30 / 150 x 100 = 20 poin.
 *
 * Penyesuaian item terakhir mencegah total pembulatan
 * menjadi 99,99 atau 100,01.
 */

$daftarKriteria = [];

foreach ($kriteriaPerKelompok as $idKelompok => $daftar) {
    foreach ($daftar as $index => $item) {
        $daftarKriteria[] = [
            'id_kelompok' => $idKelompok,
            'index' => $index,
            'bobot_asli' => $item['bobot_asli']
        ];
    }
}

$totalBobotTampil = 0;
$jumlahItem = count($daftarKriteria);
$jumlahBobotPositif = 0;

foreach ($daftarKriteria as $item) {
    if ($item['bobot_asli'] > 0) {
        $jumlahBobotPositif++;
    }
}

$urutanBobotPositif = 0;

foreach ($daftarKriteria as $item) {

    $idKelompok = $item['id_kelompok'];
    $index = $item['index'];
    $bobotAsli = $item['bobot_asli'];

    if ($totalBobotAsli <= 0 || $bobotAsli <= 0) {
        $bobotTampil = 0;
    } else {

        $urutanBobotPositif++;

        if ($urutanBobotPositif === $jumlahBobotPositif) {
            $bobotTampil = max(0, 100 - $totalBobotTampil);
        } else {
            $bobotTampil = round(
                ($bobotAsli / $totalBobotAsli) * 100,
                2
            );
        }
    }

    $kriteriaPerKelompok[$idKelompok][$index]['bobot_tampil'] = $bobotTampil;

    $totalBobotTampil += $bobotTampil;
}

/* ==========================================
   HITUNG ULANG TOTAL TAMPIL
========================================== */

$totalBobotTampil = 0;

foreach ($kriteriaPerKelompok as $daftar) {
    foreach ($daftar as $item) {
        $totalBobotTampil += (float)$item['bobot_tampil'];
    }
}

$totalBobotTampil = round($totalBobotTampil, 2);

/* ==========================================
   HEADER ADMIN
========================================== */

require_once __DIR__ . '/header.php';
?>

<style>
:root {
    --ink: #0f172a;
    --soft: #64748b;
    --line: #e2e8f0;
    --brand: #0b3b6f;
    --teal: #0f766e;
    --tint: #ecfdf5;
    --blue: #4ac4f3;
}

.preview-wrapper {
    padding: 28px 24px 45px;
}

.preview-heading {
    margin-bottom: 24px;
}

.preview-heading h3 {
    color: var(--ink);
    font-weight: 800;
    font-size: 23px;
    margin-bottom: 7px;
}

.preview-heading p {
    color: var(--soft);
    font-size: 13px;
    margin: 0;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    color: var(--brand);
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 18px;
}

.back-link:hover {
    color: #155e9c;
}

.preview-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 13px;
    padding: 23px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(15, 23, 42, .035);
}

.document-header {
    border-bottom: 1px solid var(--line);
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.document-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--teal);
    background: var(--tint);
    border-radius: 30px;
    padding: 6px 11px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .3px;
    margin-bottom: 12px;
}

.document-header h4 {
    font-family: Georgia, serif;
    font-weight: 700;
    font-size: 23px;
    color: var(--ink);
    margin-bottom: 8px;
}

.document-header p {
    color: var(--soft);
    font-size: 13px;
    margin: 0;
    line-height: 1.7;
}

.type-selector {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 20px;
}

.type-option {
    display: flex;
    align-items: center;
    gap: 13px;
    text-decoration: none;
    border: 1px solid var(--line);
    border-radius: 11px;
    padding: 17px;
    color: var(--ink);
    background: #fff;
    transition: .2s ease;
}

.type-option:hover {
    border-color: #8bd9f4;
    background: #f8fdff;
    color: var(--ink);
    transform: translateY(-1px);
}

.type-option.active {
    border: 2px solid var(--blue);
    background: #f0faff;
    padding: 16px;
}

.type-icon {
    width: 43px;
    height: 43px;
    min-width: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: #e8f7fd;
    color: #159acb;
    font-size: 19px;
}

.type-option strong {
    display: block;
    font-size: 14px;
    margin-bottom: 4px;
}

.type-option small {
    display: block;
    color: var(--soft);
    font-size: 11px;
    line-height: 1.5;
}

.type-check {
    margin-left: auto;
    color: #159acb;
    font-size: 18px;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 20px;
}

.summary-item {
    background: #f8fafc;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 15px;
}

.summary-item span {
    display: block;
    color: var(--soft);
    font-size: 11px;
    margin-bottom: 6px;
}

.summary-item strong {
    display: block;
    color: var(--ink);
    font-size: 20px;
    font-weight: 800;
}

.summary-item small {
    color: var(--soft);
    font-size: 10px;
}

.score-total {
    background: linear-gradient(135deg, #0b3b6f, #155e75);
    border-radius: 12px;
    padding: 18px 20px;
    color: #fff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.score-total span {
    font-size: 12px;
    opacity: .85;
}

.score-total strong {
    font-size: 28px;
    font-weight: 800;
}

.score-total small {
    font-size: 11px;
    opacity: .8;
}

.group-card {
    border: 1px solid var(--line);
    border-radius: 11px;
    overflow: hidden;
    margin-bottom: 18px;
    background: #fff;
}

.group-title {
    background: #f1f7fc;
    border-bottom: 1px solid var(--line);
    padding: 14px 17px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.group-title h6 {
    font-size: 13px;
    font-weight: 800;
    color: var(--brand);
    margin: 0;
}

.group-title span {
    color: var(--soft);
    font-size: 11px;
}

.table-preview {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.table-preview th {
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 800;
    padding: 12px 13px;
    border-bottom: 1px solid var(--line);
    text-align: left;
}

.table-preview td {
    padding: 14px 13px;
    border-bottom: 1px solid #edf1f5;
    color: #334155;
    font-size: 12px;
    vertical-align: top;
    line-height: 1.6;
}

.table-preview tr:last-child td {
    border-bottom: none;
}

.number-cell {
    width: 45px;
    text-align: center;
    color: var(--soft) !important;
}

.weight-cell {
    width: 100px;
    text-align: center;
    white-space: nowrap;
}

.weight-badge {
    display: inline-block;
    background: #e8f7fd;
    color: #087da8;
    border-radius: 7px;
    padding: 5px 9px;
    font-weight: 800;
    font-size: 12px;
}

.optional-badge {
    display: inline-block;
    color: #9a6700;
    background: #fff7df;
    border-radius: 20px;
    padding: 3px 8px;
    font-size: 10px;
    font-weight: 700;
}

.required-badge {
    display: inline-block;
    color: #0f766e;
    background: #e8f8f2;
    border-radius: 20px;
    padding: 3px 8px;
    font-size: 10px;
    font-weight: 700;
}

.criteria-name {
    font-weight: 700;
    color: var(--ink);
    margin-bottom: 3px;
}

.criteria-code {
    color: #94a3b8;
    font-size: 10px;
}

.criteria-description {
    color: var(--soft);
    font-size: 11px;
    margin-top: 5px;
}

.empty-state {
    padding: 35px 20px;
    text-align: center;
    color: var(--soft);
    font-size: 13px;
}

.empty-state i {
    display: block;
    font-size: 27px;
    margin-bottom: 10px;
    color: #94a3b8;
}

.info-note {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 15px;
    background: #eff8ff;
    border: 1px solid #d7ebfa;
    border-radius: 10px;
    color: #315b7c;
    font-size: 12px;
    line-height: 1.7;
    margin-top: 20px;
}

.info-note i {
    margin-top: 2px;
    font-size: 16px;
}

.footer-note {
    text-align: center;
    color: #94a3b8;
    font-size: 11px;
    margin-top: 25px;
}

@media(max-width: 768px) {
    .preview-wrapper {
        padding: 18px 12px 30px;
    }

    .preview-card {
        padding: 16px;
    }

    .type-selector {
        grid-template-columns: 1fr;
    }

    .summary-grid {
        grid-template-columns: 1fr;
    }

    .document-header h4 {
        font-size: 19px;
    }

    .score-total strong {
        font-size: 23px;
    }

    .table-preview {
        min-width: 650px;
    }
}
</style>

<div class="container-fluid preview-wrapper">

    <a href="kelola_form_penilaian_buku.php" class="back-link">
        <i class="fas fa-arrow-left"></i>
        Kembali ke Kelola Form Penilaian
    </a>

    <div class="preview-heading">
        <h3>
            <i class="fas fa-clipboard-check me-2" style="color:#4ac4f3;"></i>
            Preview Form Penilaian Buku ISBN
        </h3>
        <p>
            Pratinjau instrumen penilaian berdasarkan kelompok dan kriteria
            yang telah diatur oleh admin.
        </p>
    </div>

    <div class="preview-card">

        <div class="document-header">
            <div class="document-label">
                <i class="fas fa-eye"></i>
                PREVIEW INSTRUMEN PENILAIAN
            </div>

            <h4>Instrumen Penilaian Buku ISBN</h4>

            <p>
                Pilih jenis buku untuk melihat kriteria dan pembobotan
                penilaian yang berlaku. Bobot akan disesuaikan secara
                proporsional sehingga total penilaian setiap jenis buku
                adalah 100 poin.
            </p>
        </div>

        <!-- PILIHAN JENIS BUKU -->
        <h6 class="fw-bold mb-3" style="color:#334155;font-size:13px;">
            Pilih Jenis Buku
        </h6>

        <div class="type-selector">

            <a href="?jenis=isi_buku"
               class="type-option <?= $jenisBuku === 'isi_buku' ? 'active' : '' ?>">

                <div class="type-icon">
                    <i class="fas fa-book-open"></i>
                </div>

                <div>
                    <strong>Bahan Ajar</strong>
                    <small>
                        Instrumen penilaian untuk buku sebagai bahan ajar.
                    </small>
                </div>

                <?php if ($jenisBuku === 'isi_buku'): ?>
                    <div class="type-check">
                        <i class="fas fa-check-circle"></i>
                    </div>
                <?php endif; ?>

            </a>

            <a href="?jenis=pedoman_panduan"
               class="type-option <?= $jenisBuku === 'pedoman_panduan' ? 'active' : '' ?>">

                <div class="type-icon">
                    <i class="fas fa-book-reader"></i>
                </div>

                <div>
                    <strong>Pedoman/Panduan</strong>
                    <small>
                        Instrumen penilaian untuk buku sebagai pedoman atau panduan.
                    </small>
                </div>

                <?php if ($jenisBuku === 'pedoman_panduan'): ?>
                    <div class="type-check">
                        <i class="fas fa-check-circle"></i>
                    </div>
                <?php endif; ?>

            </a>

        </div>

        <!-- INFORMASI JENIS TERPILIH -->
        <div class="alert alert-info py-3 mb-4" style="font-size:12px;">
            <i class="fas fa-info-circle me-2"></i>
            Saat ini menampilkan instrumen untuk
            <strong><?= e($judulJenis) ?></strong>.
            <?= e($deskripsiJenis) ?>
        </div>

        <!-- RINGKASAN -->
        <div class="summary-grid">

            <div class="summary-item">
                <span>Jenis Buku</span>
                <strong style="font-size:16px;">
                    <?= e($judulJenis) ?>
                </strong>
                <small>Jenis instrumen aktif</small>
            </div>

            <div class="summary-item">
                <span>Kelompok Penilaian</span>
                <strong>
                    <?= count($kelompok) ?>
                </strong>
                <small>Kelompok aktif</small>
            </div>

            <div class="summary-item">
                <span>Total Kriteria</span>
                <strong>
                    <?= $totalKriteria ?>
                </strong>
                <small>Kriteria aktif sesuai jenis buku</small>
            </div>

        </div>

        <!-- TOTAL NILAI -->
        <div class="score-total">
            <div>
                <strong style="display:block;">Total Bobot Penilaian</strong>
                <span>
                    Akumulasi bobot kriteria setelah normalisasi
                </span>
            </div>

            <div class="text-end">
                <strong><?= formatBobotPreview($totalBobotTampil) ?></strong>
                <small class="d-block">/ 100 poin</small>
            </div>
        </div>

        <!-- DAFTAR KELOMPOK DAN KRITERIA -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1" style="font-size:16px;color:#0f172a;">
                    Rincian Instrumen Penilaian
                </h5>
                <p class="text-muted mb-0" style="font-size:11px;">
                    Daftar kriteria yang digunakan untuk <?= e($judulJenis) ?>.
                </p>
            </div>

            <span class="badge rounded-pill text-bg-light border px-3 py-2">
                <?= e($judulJenis) ?>
            </span>
        </div>

        <?php if ($totalKriteria === 0): ?>

            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                Belum ada kriteria aktif untuk jenis buku ini.
                <div class="mt-2">
                    Silakan periksa pengaturan kriteria pada halaman kelola form.
                </div>
            </div>

        <?php else: ?>

            <?php
            $nomorGlobal = 1;
            $nomorKelompok = 0;
            ?>

            <?php foreach ($kelompok as $idKelompok => $g): ?>

                <?php
                $daftar = $kriteriaPerKelompok[$idKelompok] ?? [];

                if (count($daftar) === 0) {
                    continue;
                }

                $nomorKelompok++;
                $subtotalKelompok = 0;

                foreach ($daftar as $item) {
                    $subtotalKelompok += (float)$item['bobot_tampil'];
                }
                ?>

                <div class="group-card">

                    <div class="group-title">
                        <h6>
                            <?= $nomorKelompok ?>.
                            <?= e($g['nama_kelompok']) ?>
                        </h6>

                        <span>
                            <?= count($daftar) ?> kriteria
                            · <?= formatBobotPreview($subtotalKelompok) ?> poin
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table-preview">

                            <thead>
                                <tr>
                                    <th class="number-cell">No.</th>
                                    <th>Kriteria Penilaian</th>
                                    <th style="width:115px;">Ketentuan</th>
                                    <th class="weight-cell">Bobot Poin</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($daftar as $item): ?>

                                <tr>
                                    <td class="number-cell">
                                        <?= $nomorGlobal++ ?>
                                    </td>

                                    <td>
                                        <div class="criteria-name">
                                            <?= e($item['nama_kriteria']) ?>
                                        </div>

                                        <div class="criteria-code">
                                            Kode: <?= e($item['kode_kriteria']) ?>
                                        </div>

                                        <?php if (trim((string)$item['keterangan']) !== ''): ?>
                                            <div class="criteria-description">
                                                <?= nl2br(e($item['keterangan'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($item['opsional']): ?>
                                            <span class="optional-badge">
                                                Opsional
                                            </span>
                                        <?php else: ?>
                                            <span class="required-badge">
                                                Wajib
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="weight-cell">
                                        <span class="weight-badge">
                                            <?= formatBobotPreview($item['bobot_tampil']) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

        <div class="info-note">
            <i class="fas fa-info-circle"></i>
            <div>
                <strong>Informasi pembobotan</strong><br>
                Bobot pada preview ini dihitung berdasarkan perbandingan
                bobot setiap kriteria terhadap total bobot kriteria aktif
                untuk jenis buku yang dipilih. Kriteria dengan jenis
                <strong>Semua Jenis Buku</strong> tetap disertakan pada
                kedua pilihan. Kriteria khusus Bahan Ajar atau
                Pedoman/Panduan hanya disertakan pada jenis yang sesuai.
                Total bobot ditampilkan dalam skala 100 poin.
            </div>
        </div>

        <div class="footer-note">
            Preview instrumen penilaian Buku ISBN · Tampilan khusus admin
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
