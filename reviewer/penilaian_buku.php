<?php
/*
 * reviewer/penilaian_buku.php
 *
 * Tahap ini:
 * - Membaca pengajuan buku asli dari pengajuan_buku_isbn.
 * - Hanya menampilkan pengajuan dengan verifikasi terbaru berstatus "diterima".
 * - Form penilaian menggunakan kriteria dan bobot dari file awal.
 * - Hasil penilaian disimpan ke tabel penilaian_buku dan detail_penilaian_buku.
 * - Setiap reviewer hanya melihat pengajuan yang ditugaskan kepadanya.
 * - Setiap penilaian disimpan terpisah berdasarkan id_reviewer.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../koneksi.php';

/* =========================================================
   AUTENTIKASI REVIEWER
   id_reviewer diambil dari session yang diisi oleh login.php.
   ========================================================= */
$idReviewer = (int)($_SESSION['id_reviewer'] ?? 0);
if (empty($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'reviewer' || $idReviewer <= 0) {
    header('Location: ../login.php');
    exit;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia. Periksa file ../koneksi.php dan variabel $koneksi.');
}

mysqli_set_charset($koneksi, 'utf8mb4');

/* =========================================================
   INSTRUMEN PENILAIAN BUKU 2026
   Bobot dan label dipertahankan dari file awal.
   ========================================================= */
$kriteria_buku = [
    'kelengkapan_naskah' => [
        'label' => 'KATEGORI KELENGKAPAN NASKAH',
        'items' => [
            ['id' => 'k0', 'label' => 'Berkas Administrasi', 'bobot' => 5],
            ['id' => 'k1', 'label' => 'Naskah buku menjadi sumber pembelajaran di Polibatam atau naskah buku yang didasarkan pada data dan informasi hasil penelitian yang dilakukan oleh pengusul', 'bobot' => 10],
            ['id' => 'k2', 'label' => 'Judul buku yang diajukan belum pernah memperoleh insentif sejenis', 'bobot' => 5],
            ['id' => 'k3', 'label' => 'Jika naskah buku berupa revisi buku yang sudah terbit, maka harus memiliki persentase perbedaan minimal 50% dari buku sebelumnya dan judul buku harus berbeda juga dari sebelumnya', 'bobot' => 3],
            ['id' => 'k4', 'label' => 'Naskah bukan merupakan hasil terjemahan atau saduran', 'bobot' => 1],
            ['id' => 'k5', 'label' => 'Naskah bebas dari plagiarisme (maksimal 20% kemiripan)', 'bobot' => 10],
            ['id' => 'k6', 'label' => 'Jumlah halaman naskah minimal 50 dan maksimal 200', 'bobot' => 1],
        ],
    ],
    'naskah_lengkap' => [
        'label' => 'NASKAH LENGKAP',
        'items' => [
            ['id' => 'n1', 'label' => 'Sampul buku (Judul dan Pengarang)', 'bobot' => 1],
            ['id' => 'n2', 'label' => 'Prakata', 'bobot' => 1],
            ['id' => 'n3', 'label' => 'Daftar Isi', 'bobot' => 1],
            ['id' => 'n4', 'label' => 'Daftar Gambar (jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'n5', 'label' => 'Daftar Tabel (jika ada)', 'bobot' => 1, 'optional' => true],
        ],
    ],
    'isi_buku' => [
        'label' => 'ISI BUKU SEBAGAI BAHAN AJAR',
        'items' => [
            ['id' => 'i1', 'label' => 'Sesuai dengan kebutuhan Program Studi/Jurusan (cakupan sesuai dengan kepakaran)', 'bobot' => 25],
            ['id' => 'i2', 'label' => 'Sesuai dengan keilmuan (75%) dan kekinian (5 tahun terakhir)', 'bobot' => 20],
            ['id' => 'i3', 'label' => 'Kesesuaian dengan RPS/Silabus (untuk bahan ajar mata kuliah tertentu)', 'bobot' => 5],
        ],
    ],
    'pedoman_panduan' => [
        'label' => 'ISI BUKU SEBAGAI PEDOMAN/PANDUAN',
        'items' => [
            ['id' => 'p1', 'label' => 'Sesuai dengan kegiatan yang menggunakan pedoman/panduan yang dihasilkan (Contoh: Buku Panduan PBL, Buku Panduan Kurikulum, Buku Panduan Magang, dll.)', 'bobot' => 35],
            ['id' => 'p2', 'label' => 'Sesuai dengan regulasi dan kebijakan (5 tahun terakhir)', 'bobot' => 15],
        ],
    ],
    'pelengkap' => [
        'label' => 'BAGIAN PELENGKAP',
        'items' => [
            ['id' => 'pl1', 'label' => 'Daftar Pustaka (minimal 10 referensi khusus bahan ajar)', 'bobot' => 5],
            ['id' => 'pl2', 'label' => 'Glosarium (jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'pl3', 'label' => 'Indeks (jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'pl4', 'label' => 'Lampiran (jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'pl5', 'label' => 'Biodata narasi + foto penulis (wajib)', 'bobot' => 1],
            ['id' => 'pl6', 'label' => 'Sinopsis (wajib, maksimal 120 kata)', 'bobot' => 1],
        ],
    ],
];

/* =========================================================
   FUNGSI BANTU
   ========================================================= */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tglIndo($value): string
{
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime((string)$value);
    if (!$timestamp) {
        return e($value);
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    return date('d', $timestamp) . ' ' .
        $bulan[(int)date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
}

function kelompokAktif(array $kriteria, string $jenisIsi): array
{
    $hasil = [];

    foreach ($kriteria as $groupKey => $group) {
        if (in_array($groupKey, ['isi_buku', 'pedoman_panduan'], true)
            && $groupKey !== $jenisIsi) {
            continue;
        }

        $hasil[$groupKey] = $group;
    }

    return $hasil;
}

/* =========================================================
   AMBIL PENGAJUAN DARI DATABASE YANG SUDAH DIVERIFIKASI
   Hanya mengambil status verifikasi TERBARU untuk tiap pengajuan.
   ========================================================= */
$sqlDaftar = "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.nidn_pengusul,
        p.judul_naskah,
        p.file_naskah,
        p.tanggal_pengajuan,
        v.id_verifikasi,
        v.status_verifikasi,
        v.catatan_admin,
        v.tanggal_verifikasi
    FROM pengajuan_buku_isbn AS p
    INNER JOIN penugasan_reviewer_buku AS pr
        ON pr.id_pengajuan = p.id_pengajuan
       AND pr.id_reviewer = ?
       AND pr.status_penugasan <> 'Dibatalkan'
    INNER JOIN (
        SELECT id_pengajuan, MAX(id_verifikasi) AS id_verifikasi_terbaru
        FROM verifikasi_buku_isbn
        GROUP BY id_pengajuan
    ) AS verifikasi_terbaru
        ON verifikasi_terbaru.id_pengajuan = p.id_pengajuan
    INNER JOIN verifikasi_buku_isbn AS v
        ON v.id_verifikasi = verifikasi_terbaru.id_verifikasi_terbaru
    WHERE v.status_verifikasi = 'diterima'
    ORDER BY p.tanggal_pengajuan DESC, p.id_pengajuan DESC
";

$stmtDaftar = $koneksi->prepare($sqlDaftar);
if (!$stmtDaftar) {
    die('Gagal menyiapkan daftar pengajuan buku: ' . e($koneksi->error));
}
$stmtDaftar->bind_param('i', $idReviewer);
if (!$stmtDaftar->execute()) {
    die('Gagal mengambil data pengajuan buku: ' . e($stmtDaftar->error));
}
$resultDaftar = $stmtDaftar->get_result();

$daftar_karya = [];
while ($row = $resultDaftar->fetch_assoc()) {
    $id = (int)$row['id_pengajuan'];

    $daftar_karya[$id] = [
        'id' => $id,
        'judul' => $row['judul_naskah'],
        'pengusul' => $row['nama_pengusul'],
        'nidn' => $row['nidn_pengusul'],
        'tanggal' => $row['tanggal_pengajuan'],
        'file_naskah' => $row['file_naskah'],
        'status_verifikasi' => $row['status_verifikasi'],
        'catatan_admin' => $row['catatan_admin'],
    ];
}
$resultDaftar->free();
$stmtDaftar->close();

/* =========================================================
   AMBIL HASIL PENILAIAN MILIK REVIEWER YANG SEDANG LOGIN
   tahap_reviewer tetap bernilai 1 sebagai tahap, bukan identitas.
   ========================================================= */
$TAHAP_REVIEWER = 1;
$penilaianDb = [];

$sqlHasil = "
    SELECT id_penilaian, id_pengajuan, jenis_isi, nilai_reviewer,
           catatan_reviewer, keputusan, status_penilaian, tanggal_penilaian
    FROM penilaian_buku
    WHERE tahap_reviewer = ? AND id_reviewer = ?
    ORDER BY id_penilaian DESC
";
$stmtHasil = $koneksi->prepare($sqlHasil);
if (!$stmtHasil) {
    die('Gagal menyiapkan query penilaian: ' . e($koneksi->error));
}
$stmtHasil->bind_param('ii', $TAHAP_REVIEWER, $idReviewer);
if (!$stmtHasil->execute()) {
    die('Gagal mengambil hasil penilaian: ' . e($stmtHasil->error));
}
$resultHasil = $stmtHasil->get_result();
while ($row = $resultHasil->fetch_assoc()) {
    $idPengajuan = (int)$row['id_pengajuan'];
    if (isset($penilaianDb[$idPengajuan])) continue;
    $penilaianDb[$idPengajuan] = [
        'id_penilaian' => (int)$row['id_penilaian'],
        'jenis' => 'buku',
        'jenis_isi' => $row['jenis_isi'],
        'skor_detail' => [],
        'nilai1' => (float)$row['nilai_reviewer'],
        'nilai2' => null,
        'rata' => null,
        'status_kelulusan' => 'TERKIRIM',
        'catatan' => $row['catatan_reviewer'],
        'keputusan' => $row['keputusan'],
        'waktu' => $row['tanggal_penilaian'],
        'status_penilaian' => $row['status_penilaian'],
    ];
}
$stmtHasil->close();

$sqlDetail = "
    SELECT p.id_pengajuan, d.kode_kriteria, d.hasil_penilaian
    FROM penilaian_buku p
    INNER JOIN detail_penilaian_buku d ON d.id_penilaian = p.id_penilaian
    WHERE p.tahap_reviewer = ? AND p.id_reviewer = ?
";
$stmtDetail = $koneksi->prepare($sqlDetail);
if (!$stmtDetail) {
    die('Gagal menyiapkan query detail: ' . e($koneksi->error));
}
$stmtDetail->bind_param('ii', $TAHAP_REVIEWER, $idReviewer);
if (!$stmtDetail->execute()) {
    die('Gagal mengambil detail penilaian: ' . e($stmtDetail->error));
}
$resultDetail = $stmtDetail->get_result();
while ($row = $resultDetail->fetch_assoc()) {
    $idPengajuan = (int)$row['id_pengajuan'];
    if (isset($penilaianDb[$idPengajuan])) {
        $penilaianDb[$idPengajuan]['skor_detail'][$row['kode_kriteria']] = $row['hasil_penilaian'];
    }
}
$stmtDetail->close();

$errors = [];
$showAlert = isset($_GET['sukses']) && $_GET['sukses'] === '1';
$alertMessage = 'Hasil penilaian berhasil disimpan dan diteruskan ke Admin P4M.';

/* =========================================================
   PROSES SUBMIT FORM PENILAIAN KE MYSQL
   Header disimpan ke penilaian_buku dan kriteria ke detail_penilaian_buku.
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_penilaian'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    $jenisIsi = $_POST['jenis_isi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $keputusan = $_POST['keputusan'] ?? '';
    $kategoriValid = ['isi_buku', 'pedoman_panduan'];

    if (!$id || !isset($daftar_karya[$id])) {
        $errors[] = 'Pengajuan tidak ditemukan atau belum lolos verifikasi.';
    }
    if (!in_array($jenisIsi, $kategoriValid, true)) {
        $errors[] = 'Silakan pilih jenis isi buku.';
    }
    if ($catatan === '') {
        $errors[] = 'Catatan untuk dosen wajib diisi.';
    }
    if (!in_array($keputusan, ['Layak', 'Revisi'], true)) {
        $errors[] = 'Keputusan akhir wajib dipilih.';
    }

    $skorDetail = [];
    $nilaiReviewer = 0;
    $detailUntukSimpan = [];

    if ($id && isset($daftar_karya[$id]) && in_array($jenisIsi, $kategoriValid, true)) {
        $kelompok = kelompokAktif($kriteria_buku, $jenisIsi);
        foreach ($kelompok as $group) {
            foreach ($group['items'] as $item) {
                $field = 'buku_' . $item['id'];
                $status = $_POST[$field] ?? '';

                // Kriteria bertanda "(jika ada)" boleh tidak diterapkan.
                // Jika reviewer membiarkan kosong, simpan sebagai Tidak Berlaku.
                if (!in_array($status, ['Memenuhi', 'Tidak Memenuhi', 'Tidak Berlaku'], true)) {
                    if (!empty($item['optional'])) {
                        $status = 'Tidak Berlaku';
                    } else {
                        $errors[] = "Kriteria '{$item['label']}' wajib dipilih.";
                        continue;
                    }
                }

                // Kriteria yang memang tidak berlaku tidak mengurangi nilai.
                $skor = in_array($status, ['Memenuhi', 'Tidak Berlaku'], true)
                    ? (int)$item['bobot']
                    : 0;
                $skorDetail[$item['id']] = $status;
                $nilaiReviewer += $skor;
                $detailUntukSimpan[] = [
                    'kode' => $item['id'],
                    'nama' => $item['label'],
                    'bobot' => (int)$item['bobot'],
                    'hasil' => $status,
                    'skor' => $skor,
                ];
            }
        }
    }

    if (empty($errors)) {
        try {
            $koneksi->begin_transaction();

            /* Cari penilaian milik reviewer ini saja. Reviewer lain tidak tersentuh. */
            $stmtCari = $koneksi->prepare(
                "SELECT id_penilaian FROM penilaian_buku
                 WHERE id_pengajuan = ? AND id_reviewer = ?
                   AND tahap_reviewer = ? AND jenis_isi = ? LIMIT 1"
            );
            if (!$stmtCari) throw new Exception('Gagal memeriksa penilaian sebelumnya: ' . $koneksi->error);
            $stmtCari->bind_param('iiis', $id, $idReviewer, $TAHAP_REVIEWER, $jenisIsi);
            if (!$stmtCari->execute()) throw new Exception('Gagal memeriksa penilaian sebelumnya: ' . $stmtCari->error);
            $existing = $stmtCari->get_result()->fetch_assoc();
            $stmtCari->close();

            if ($existing) {
                $idPenilaian = (int)$existing['id_penilaian'];
                $stmtSimpan = $koneksi->prepare(
                    "UPDATE penilaian_buku SET nilai_reviewer = ?, catatan_reviewer = ?,
                     keputusan = ?, status_penilaian = 'dikirim', tanggal_penilaian = NOW()
                     WHERE id_penilaian = ? AND id_reviewer = ?"
                );
                if (!$stmtSimpan) throw new Exception('Gagal menyiapkan pembaruan penilaian: ' . $koneksi->error);
                $stmtSimpan->bind_param('dssii', $nilaiReviewer, $catatan, $keputusan, $idPenilaian, $idReviewer);
            } else {
                $stmtSimpan = $koneksi->prepare(
                    "INSERT INTO penilaian_buku
                     (id_pengajuan, id_reviewer, tahap_reviewer, jenis_isi, nilai_reviewer,
                      catatan_reviewer, keputusan, status_penilaian, tanggal_penilaian)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'dikirim', NOW())"
                );
                if (!$stmtSimpan) throw new Exception('Gagal menyiapkan penyimpanan penilaian: ' . $koneksi->error);
                $stmtSimpan->bind_param('iiisdss', $id, $idReviewer, $TAHAP_REVIEWER, $jenisIsi,
                    $nilaiReviewer, $catatan, $keputusan);
            }
            if (!$stmtSimpan->execute()) throw new Exception('Gagal menyimpan penilaian: ' . $stmtSimpan->error);
            if (!$existing) $idPenilaian = (int)$koneksi->insert_id;
            $stmtSimpan->close();

            /* Ganti rincian lama agar hasil edit tidak menggandakan detail kriteria. */
            $stmtHapus = $koneksi->prepare('DELETE FROM detail_penilaian_buku WHERE id_penilaian = ?');
            if (!$stmtHapus) {
                throw new Exception('Gagal menyiapkan pembaruan detail: ' . $koneksi->error);
            }
            $stmtHapus->bind_param('i', $idPenilaian);
            if (!$stmtHapus->execute()) {
                throw new Exception('Gagal memperbarui detail lama: ' . $stmtHapus->error);
            }
            $stmtHapus->close();

            $sqlDetailSimpan = "
                INSERT INTO detail_penilaian_buku
                    (id_penilaian, kode_kriteria, nama_kriteria, bobot, hasil_penilaian, skor)
                VALUES (?, ?, ?, ?, ?, ?)
            ";
            $stmtDetailSimpan = $koneksi->prepare($sqlDetailSimpan);
            if (!$stmtDetailSimpan) {
                throw new Exception('Gagal menyiapkan detail penilaian: ' . $koneksi->error);
            }

            foreach ($detailUntukSimpan as $detail) {
                $kode = $detail['kode'];
                $nama = $detail['nama'];
                $bobot = $detail['bobot'];
                $hasil = $detail['hasil'];
                $skor = $detail['skor'];
                $stmtDetailSimpan->bind_param(
                    'issisd',
                    $idPenilaian,
                    $kode,
                    $nama,
                    $bobot,
                    $hasil,
                    $skor
                );
                if (!$stmtDetailSimpan->execute()) {
                    throw new Exception('Gagal menyimpan detail kriteria: ' . $stmtDetailSimpan->error);
                }
            }
            $stmtDetailSimpan->close();

            /* Penugasan ini selesai untuk reviewer yang sedang login. */
            $stmtTugas = $koneksi->prepare(
                "UPDATE penugasan_reviewer_buku SET status_penugasan = 'Selesai'
                 WHERE id_pengajuan = ? AND id_reviewer = ? AND status_penugasan <> 'Dibatalkan'"
            );
            if (!$stmtTugas) throw new Exception('Gagal memperbarui status penugasan: ' . $koneksi->error);
            $stmtTugas->bind_param('ii', $id, $idReviewer);
            if (!$stmtTugas->execute()) throw new Exception('Gagal memperbarui status penugasan: ' . $stmtTugas->error);
            $stmtTugas->close();

            $koneksi->commit();
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?id=' . $id . '&sukses=1');
            exit;
        } catch (Throwable $e) {
            $koneksi->rollback();
            $errors[] = 'Penilaian belum berhasil disimpan. ' . $e->getMessage();
        }
    }
}

/* Muat ulang data penilaian dari database setelah proses POST / untuk tampilan. */
/* =========================================================
   MODE HALAMAN: DAFTAR ATAU FORM/DETAIL
   ========================================================= */
$mode = isset($_GET['id']) ? 'form' : 'daftar';
$idAktif = $mode === 'form' ? (int)$_GET['id'] : 0;
$karyaAktif = $mode === 'form' ? ($daftar_karya[$idAktif] ?? null) : null;

if ($mode === 'form' && !$karyaAktif) {
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

$filterStatus = $_GET['filter'] ?? 'semua';
if (!in_array($filterStatus, ['semua', 'belum', 'sudah'], true)) {
    $filterStatus = 'semua';
}

$total = count($daftar_karya);
$sudah = 0;

foreach ($daftar_karya as $karya) {
    if (isset($penilaianDb[$karya['id']])) {
        $sudah++;
    }
}

$belum = $total - $sudah;
$sudahDinilaiAktif = $mode === 'form' && isset($penilaianDb[$idAktif]);
$hasilAktif = $sudahDinilaiAktif ? $penilaianDb[$idAktif] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'form' ? 'Form Penilaian Buku' : 'Daftar Karya Buku' ?> — P4M Politeknik Negeri Batam</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink:#0f172a; --ink-soft:#475569; --line:#e2e8f0;
            --brand:#0b3b6f; --brand-tint:#eef4fb;
            --teal:#0f766e; --teal-tint:#ecfdf5;
            --amber:#b45309; --amber-tint:#fffbeb;
            --danger:#b91c1c; --danger-tint:#fef2f2;
        }
        * { box-sizing:border-box; }
        body { background:#f8fafc; font-family:'Plus Jakarta Sans',system-ui,sans-serif; color:var(--ink); overflow-x:hidden; }
        h1,h2,h3,h4,h5,.serif { font-family:'Source Serif 4',Georgia,serif; letter-spacing:-.01em; }
        .main-content { margin-left:250px; min-height:100vh; }
        .content-area { padding:32px; }
        .page-head { margin-bottom:24px; }
        .eyebrow { font-size:.72rem; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--ink-soft); margin-bottom:6px; }
        .page-head h3 { font-weight:700; font-size:1.75rem; margin:0; }
        .breadcrumb { font-size:.8rem; margin:0; }
        .breadcrumb-item.active { color:var(--ink-soft); }
        .btn-back { display:inline-flex; align-items:center; gap:.4rem; font-size:.82rem; font-weight:600; padding:.5rem 1rem; border-radius:8px; border:1px solid var(--line); background:#fff; color:var(--ink-soft); text-decoration:none; }
        .btn-back:hover { background:#f1f5f9; color:var(--ink); }
        .stat-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:18px 20px; display:flex; align-items:center; gap:14px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
        .stat-card .icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0; }
        .icon.brand { background:var(--brand-tint); color:var(--brand); }
        .icon.amber { background:var(--amber-tint); color:var(--amber); }
        .icon.teal { background:var(--teal-tint); color:var(--teal); }
        .stat-card .num { font-family:'Source Serif 4',Georgia,serif; font-size:1.5rem; font-weight:700; line-height:1; margin:0; }
        .stat-card .label { font-size:.78rem; color:var(--ink-soft); margin:2px 0 0; }
        .filter-tabs { display:flex; gap:6px; border-bottom:1px solid var(--line); margin-bottom:20px; flex-wrap:wrap; }
        .filter-tabs a { padding:10px 16px; font-size:.85rem; font-weight:600; color:var(--ink-soft); text-decoration:none; border-bottom:2px solid transparent; margin-bottom:-1px; }
        .filter-tabs a.active { color:var(--brand); border-bottom-color:var(--brand); }
        .filter-tabs .count { font-size:.7rem; background:#f1f5f9; color:var(--ink-soft); padding:1px 7px; border-radius:999px; margin-left:4px; }
        .karya-card { background:#fff; border:1px solid var(--line); border-left:4px solid var(--teal); border-radius:12px; padding:20px 22px; margin-bottom:12px; }
        .karya-card:hover { border-color:#cbd5e1; box-shadow:0 8px 24px -16px rgba(15,23,42,.25); }
        .judul { font-family:'Source Serif 4',Georgia,serif; font-size:1.1rem; font-weight:700; margin:8px 0 6px; }
        .meta { font-size:.82rem; color:var(--ink-soft); margin:0; line-height:1.7; }
        .meta strong { color:var(--ink); }
        .badge-jenis,.badge-status { display:inline-flex; align-items:center; gap:.35rem; font-size:.7rem; font-weight:700; padding:.3rem .65rem; border-radius:999px; white-space:nowrap; }
        .badge-jenis { background:var(--teal); color:#fff; text-transform:uppercase; }
        .badge-status { font-size:.72rem; padding:.35rem .7rem; }
        .badge-status.belum { background:var(--amber-tint); color:var(--amber); border:1px solid #fde68a; }
        .badge-status.sudah { background:var(--teal-tint); color:var(--teal); border:1px solid #a7f3d0; }
        .btn-buka { display:inline-flex; align-items:center; gap:.4rem; font-size:.82rem; font-weight:600; padding:.55rem 1.1rem; border-radius:8px; background:var(--teal); color:#fff; border:1px solid var(--teal); text-decoration:none; }
        .btn-buka:hover { background:#0d6b63; color:#fff; }
        .form-card { background:#fff; border:1px solid var(--line); border-radius:14px; padding:32px; box-shadow:0 1px 2px rgba(15,23,42,.04),0 12px 32px -18px rgba(15,23,42,.2); }
        .karya-info { border-radius:10px; padding:20px 22px; margin-bottom:28px; border-left:4px solid var(--teal); background:var(--teal-tint); }
        .karya-title { font-family:'Source Serif 4',Georgia,serif; font-size:1.2rem; font-weight:700; margin:0 0 6px; display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
        .karya-meta { font-size:.85rem; color:var(--ink-soft); margin:0; line-height:1.7; }
        .karya-meta strong { color:var(--ink); }
        .detail-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; margin-top:14px; }
        .detail-item { background:#fff; border:1px solid var(--line); border-radius:8px; padding:10px 12px; }
        .detail-item .lbl { font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.06em; color:var(--ink-soft); margin-bottom:2px; }
        .detail-item .val { font-size:.88rem; font-weight:700; overflow-wrap:anywhere; }
        .btn-lihat-karya { display:inline-flex; align-items:center; gap:.4rem; font-size:.8rem; font-weight:600; padding:.45rem .9rem; border-radius:8px; border:1px solid var(--teal); color:var(--teal); background:#fff; text-decoration:none; margin-top:12px; }
        .btn-lihat-karya:hover { background:var(--teal); color:#fff; }
        .form-section { margin-bottom:28px; }
        .form-section-title { font-family:'Plus Jakarta Sans',sans-serif; font-size:.78rem; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--teal); margin:0 0 14px; display:flex; align-items:center; gap:.5rem; }
        .form-section-title .num { display:inline-flex; align-items:center; justify-content:center; width:22px; height:22px; background:var(--teal); color:#fff; border-radius:50%; font-size:.7rem; }
        .form-label { font-size:.82rem; font-weight:600; margin-bottom:6px; }
        .form-control,.form-select { border:1px solid var(--line); border-radius:8px; padding:.65rem .9rem; font-size:.9rem; }
        .jenis-isi-group,.keputusan-group { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .jenis-isi-item,.keputusan-item { position:relative; border:1px solid var(--line); border-radius:10px; padding:16px; cursor:pointer; background:#fff; }
        .jenis-isi-item:has(input:checked),.keputusan-item:has(input:checked) { border-color:var(--teal); background:var(--teal-tint); box-shadow:0 0 0 3px rgba(15,118,110,.08); }
        .jenis-isi-item input { margin-right:8px; accent-color:var(--teal); }
        .jenis-isi-item strong { font-size:.88rem; display:block; margin-bottom:4px; }
        .jenis-isi-item small { font-size:.76rem; color:var(--ink-soft); }
        .keputusan-item { display:flex; align-items:flex-start; gap:12px; }
        .keputusan-item input { margin-top:5px; accent-color:var(--teal); }
        .keputusan-item .title { font-weight:700; font-size:.9rem; margin:0 0 2px; }
        .keputusan-item .desc { font-size:.78rem; color:var(--ink-soft); margin:0; }
        .table-excel { width:100%; border-collapse:collapse; font-size:.85rem; margin-bottom:20px; }
        .table-excel th { background:#f1f5f9; padding:10px; border:1px solid var(--line); text-align:center; font-weight:700; }
        .table-excel td { padding:10px; border:1px solid var(--line); vertical-align:middle; }
        .table-excel .bg-group { background:#e2e8f0; font-weight:700; text-transform:uppercase; font-size:.8rem; }
        .table-excel .bobot,.table-excel .nilai { text-align:center; font-weight:700; width:75px; }
        .table-excel .nilai { background:#f8fafc; }
        .radio-group { display:flex; justify-content:center; gap:10px; }
        .radio-group label { display:flex; align-items:center; gap:5px; cursor:pointer; font-size:.8rem; }
        .radio-group input { accent-color:var(--teal); width:16px; height:16px; }
        .category-row { background:#f8fafc; }
        .category-row.selected-category { background:#ecfdf5; }
        .category-row.unselected-category { background:#f8fafc; color:#94a3b8; }
        .hasil-card { background:var(--teal-tint); border:1px solid #a7f3d0; border-radius:12px; padding:20px 22px; margin-bottom:20px; }
        .hasil-card h6 { font-family:'Plus Jakarta Sans',sans-serif; font-size:.85rem; font-weight:700; color:var(--teal); margin:0 0 12px; }
        .hasil-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; }
        .hasil-item { background:#fff; border-radius:8px; padding:10px 12px; text-align:center; border:1px solid #d1fae5; }
        .hasil-item .val { font-family:'Source Serif 4',Georgia,serif; font-size:1.25rem; font-weight:700; color:var(--teal); }
        .hasil-item .lbl { font-size:.7rem; color:var(--ink-soft); margin-top:4px; }
        .alert-custom { border:0; border-radius:12px; padding:16px 20px; font-size:.88rem; display:flex; align-items:flex-start; gap:.7rem; }
        .alert-custom.success { background:var(--teal-tint); color:var(--teal); }
        .alert-custom.danger { background:var(--danger-tint); color:var(--danger); }
        .alert-custom i { font-size:1.1rem; flex-shrink:0; }
        .empty-state { text-align:center; padding:60px 20px; color:var(--ink-soft); background:#fff; border:1px dashed var(--line); border-radius:12px; }
        .empty-state i { font-size:3rem; color:#cbd5e1; display:block; margin-bottom:12px; }
        .btn-submit { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; width:100%; background:var(--teal); color:#fff; border:1px solid var(--teal); border-radius:8px; padding:.8rem 1.5rem; font-size:.9rem; font-weight:600; }
        .btn-submit:hover { background:#0d6b63; color:#fff; }
        @media(max-width:768px) {
            .main-content { margin-left:0; }
            .content-area { padding:20px; }
            .form-card { padding:22px; }
            .jenis-isi-group,.keputusan-group { grid-template-columns:1fr; }
            .hasil-grid { grid-template-columns:repeat(2,1fr); }
            .detail-grid { grid-template-columns:1fr; }
            .table-excel { font-size:.75rem; }
            .radio-group { flex-direction:column; gap:5px; }
        }
    </style>
</head>
<body>

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="main-content">
        <!-- PERBAIKAN: Membungkus header agar sejajar di kanan -->
        <div class="main-header w-100 d-flex justify-content-end align-items-center px-4 border-bottom bg-white" style="height: 68px; margin-bottom: 24px;">
            <?php include __DIR__ . '/header.php'; ?>
        </div>

        <div class="content-area">

            <?php if ($mode === 'daftar'): ?>

                <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                    <div>
                        <div class="eyebrow">Reviewer Panel</div>
                        <h3>Daftar Karya Buku</h3>
                    </div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                            <li class="breadcrumb-item"><a href="<?= e($_SERVER['PHP_SELF']) ?>" class="text-decoration-none">Tugas Review</a></li>
                            <li class="breadcrumb-item active">Buku</li>
                        </ol>
                    </nav>
                </div>

                <?php if ($showAlert): ?>
                    <div class="alert-custom success mb-4" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <div><strong>Penilaian berhasil diproses.</strong> <?= e($alertMessage) ?></div>
                    </div>
                <?php endif; ?>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="icon teal"><i class="bi bi-inbox"></i></div>
                            <div><p class="num"><?= $total ?></p><p class="label">Total Buku Diterima</p></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="icon amber"><i class="bi bi-hourglass-split"></i></div>
                            <div><p class="num"><?= $belum ?></p><p class="label">Belum Dinilai</p></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="icon teal"><i class="bi bi-check2-circle"></i></div>
                            <div><p class="num"><?= $sudah ?></p><p class="label">Sudah Dinilai</p></div>
                        </div>
                    </div>
                </div>

                <div class="filter-tabs">
                    <a href="?filter=semua" class="<?= $filterStatus === 'semua' ? 'active' : '' ?>">Semua <span class="count"><?= $total ?></span></a>
                    <a href="?filter=belum" class="<?= $filterStatus === 'belum' ? 'active' : '' ?>">Belum Dinilai <span class="count"><?= $belum ?></span></a>
                    <a href="?filter=sudah" class="<?= $filterStatus === 'sudah' ? 'active' : '' ?>">Sudah Dinilai <span class="count"><?= $sudah ?></span></a>
                </div>

                <?php
                $ada = false;
                foreach ($daftar_karya as $k):
                    $sudahDinilai = isset($penilaianDb[$k['id']]);

                    if ($filterStatus === 'belum' && $sudahDinilai) continue;
                    if ($filterStatus === 'sudah' && !$sudahDinilai) continue;

                    $ada = true;
                    $hasil = $penilaianDb[$k['id']] ?? null;
                ?>
                    <div class="karya-card">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div style="flex:1;min-width:240px;">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge-jenis"><i class="bi bi-book"></i> Buku</span>
                                    <?php if ($sudahDinilai): ?>
                                        <span class="badge-status sudah"><i class="bi bi-check-circle-fill"></i> Sudah Dinilai</span>
                                    <?php else: ?>
                                        <span class="badge-status belum"><i class="bi bi-clock-fill"></i> Belum Dinilai</span>
                                    <?php endif; ?>
                                </div>

                                <div class="judul"><?= e($k['judul']) ?></div>
                                <p class="meta">
                                    Diajukan oleh: <strong><?= e($k['pengusul']) ?></strong>
                                    &nbsp;·&nbsp; NIDN: <strong><?= e($k['nidn']) ?></strong><br>
                                    Tanggal Diajukan: <strong><?= e(tglIndo($k['tanggal'])) ?></strong>
                                    <?php if ($hasil): ?>
                                        <br>Keputusan reviewer: <strong><?= e($hasil['keputusan']) ?></strong>
                                        &nbsp;·&nbsp; Nilai: <strong><?= e($hasil['nilai1']) ?></strong>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <a href="?id=<?= (int)$k['id'] ?>" class="btn-buka">
                                <i class="bi <?= $sudahDinilai ? 'bi-eye' : 'bi-box-arrow-in-right' ?>"></i>
                                <?= $sudahDinilai ? 'Lihat Hasil Sementara' : 'Buka & Nilai' ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!$ada): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p><?= $total === 0 ? 'Belum ada pengajuan buku yang berstatus diterima oleh admin.' : 'Tidak ada karya buku pada filter ini.' ?></p>
                    </div>
                <?php endif; ?>

            <?php else: ?>

                <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                    <div>
                        <div class="eyebrow">Reviewer Panel · Buku</div>
                        <h3><?= $sudahDinilaiAktif ? 'Detail Penilaian Buku' : 'Form Penilaian Buku' ?></h3>
                    </div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                            <li class="breadcrumb-item"><a href="<?= e($_SERVER['PHP_SELF']) ?>" class="text-decoration-none">Daftar Buku</a></li>
                            <li class="breadcrumb-item active"><?= $sudahDinilaiAktif ? 'Hasil' : 'Beri Penilaian' ?></li>
                        </ol>
                    </nav>
                </div>

                <div class="mb-4">
                    <a href="<?= e($_SERVER['PHP_SELF']) ?>" class="btn-back"><i class="bi bi-arrow-left"></i> Kembali ke Daftar Buku</a>
                </div>

                <?php if ($showAlert): ?>
                    <div class="alert-custom success mb-4" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <div><strong>Penilaian berhasil disimpan.</strong> Hasil penilaian dan rincian kriterianya sudah tersimpan. Status: dikirim ke Admin P4M.</div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert-custom danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div>
                            <strong>Periksa kembali input Anda:</strong>
                            <ul class="mt-1 mb-0">
                                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <div class="karya-info">
                        <h5 class="karya-title">
                            <span class="badge-jenis"><i class="bi bi-book"></i> Buku</span>
                            <?= e($karyaAktif['judul']) ?>
                        </h5>
                        <p class="karya-meta">
                            Diajukan oleh: <strong><?= e($karyaAktif['pengusul']) ?></strong>
                            &nbsp;·&nbsp; NIDN: <strong><?= e($karyaAktif['nidn']) ?></strong><br>
                            Tanggal Diajukan: <strong><?= e(tglIndo($karyaAktif['tanggal'])) ?></strong>
                        </p>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <div class="lbl">Status Verifikasi</div>
                                <div class="val"><i class="bi bi-check-circle text-success"></i> Diterima</div>
                            </div>
                            <div class="detail-item">
                                <div class="lbl">ID Pengajuan</div>
                                <div class="val">#<?= (int)$karyaAktif['id'] ?></div>
                            </div>
                        </div>
                        <?php if (!empty($karyaAktif['file_naskah'])): ?>
                            <!-- PERBAIKAN: Menambahkan ../dosen/ agar masuk ke folder dosen -->
                            <a href="../dosen/<?= e(ltrim($karyaAktif['file_naskah'], '/')) ?>" class="btn-lihat-karya" target="_blank" rel="noopener">
                                <i class="bi bi-box-arrow-up-right"></i> Lihat Naskah Buku
                            </a>
                        <?php else: ?>
                            <p class="small text-muted mt-3 mb-0">File naskah belum tersedia pada data pengajuan.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($sudahDinilaiAktif): ?>
                        <div class="hasil-card">
                            <h6><i class="bi bi-check-circle-fill"></i> Penilaian diproses pada <?= e($hasilAktif['waktu']) ?></h6>
                            <div class="hasil-grid">
                                <div class="hasil-item"><div class="val"><?= e($hasilAktif['nilai1']) ?></div><div class="lbl">Nilai Anda</div></div>
                                <div class="hasil-item"><div class="val">-</div><div class="lbl">Reviewer lain</div></div>
                                <div class="hasil-item"><div class="val">-</div><div class="lbl">Nilai Anda</div></div>
                                <div class="hasil-item"><div class="val" style="font-size:.85rem;"><?= e($hasilAktif['status_kelulusan']) ?></div><div class="lbl">Status Pengiriman</div></div>
                            </div>
                            <small class="d-block mt-3 text-muted">Penilaian ini merupakan hasil milik akun reviewer yang sedang login.</small>
                        </div>

                        <div class="form-section">
                            <h6 class="form-section-title"><span class="num">1</span> Jenis Isi Buku</h6>
                            <div class="form-control bg-light">
                                <?= $hasilAktif['jenis_isi'] === 'isi_buku' ? 'Buku sebagai Bahan Ajar' : 'Buku sebagai Pedoman/Panduan' ?>
                            </div>
                        </div>

                        <div class="form-section">
                            <h6 class="form-section-title"><span class="num">2</span> Catatan untuk Dosen</h6>
                            <div class="form-control bg-light" style="min-height:90px;"><?= nl2br(e($hasilAktif['catatan'])) ?></div>
                        </div>

                        <div class="form-section">
                            <h6 class="form-section-title"><span class="num">3</span> Keputusan Akhir Reviewer</h6>
                            <?php if ($hasilAktif['keputusan'] === 'Layak'): ?>
                                <span class="badge-status sudah"><i class="bi bi-check-circle-fill"></i> Layak — diteruskan ke P4M</span>
                            <?php else: ?>
                                <span class="badge-status belum"><i class="bi bi-arrow-counterclockwise"></i> Revisi — dikembalikan ke dosen</span>
                            <?php endif; ?>
                        </div>

                        <div class="form-section">
                            <h6 class="form-section-title"><span class="num">4</span> Rincian Penilaian</h6>
                            <div class="table-responsive">
                                <table class="table-excel">
                                    <thead><tr><th style="text-align:left;">Kriteria</th><th>Bobot</th><th>Hasil</th><th>Nilai</th></tr></thead>
                                    <tbody>
                                    <?php foreach (kelompokAktif($kriteria_buku, $hasilAktif['jenis_isi']) as $group): ?>
                                        <tr class="bg-group"><td colspan="4"><?= e($group['label']) ?></td></tr>
                                        <?php foreach ($group['items'] as $item):
                                            $statusItem = $hasilAktif['skor_detail'][$item['id']] ?? '-';
                                            $nilaiItem = in_array($statusItem, ['Memenuhi', 'Tidak Berlaku'], true) ? (int)$item['bobot'] : 0;
                                        ?>
                                            <tr>
                                                <td><?= e($item['label']) ?></td>
                                                <td class="bobot"><?= (int)$item['bobot'] ?></td>
                                                <td class="text-center"><?= e($statusItem) ?></td>
                                                <td class="nilai"><?= $nilaiItem ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php else: ?>

                        <form action="<?= e($_SERVER['PHP_SELF']) ?>?id=<?= (int)$idAktif ?>" method="POST">
                            <input type="hidden" name="id" value="<?= (int)$idAktif ?>">

                            <div class="form-section">
                                <h6 class="form-section-title"><span class="num">1</span> Jenis Isi Buku</h6>
                                <p class="text-muted small mb-3">
                                    Pilih salah satu jenis buku yang direview. Penilaian hanya menghitung bagian yang sesuai dengan jenis buku.
                                </p>

                                <?php $jenisPost = $_POST['jenis_isi'] ?? ''; ?>
                                <div class="jenis-isi-group">
                                    <label class="jenis-isi-item">
                                        <strong>
                                            <input type="radio" name="jenis_isi" value="isi_buku" <?= $jenisPost === 'isi_buku' ? 'checked' : '' ?> required>
                                            Bahan Ajar
                                        </strong>
                                        <small>Untuk buku ajar atau materi pembelajaran.</small>
                                    </label>
                                    <label class="jenis-isi-item">
                                        <strong>
                                            <input type="radio" name="jenis_isi" value="pedoman_panduan" <?= $jenisPost === 'pedoman_panduan' ? 'checked' : '' ?> required>
                                            Pedoman/Panduan
                                        </strong>
                                        <small>Untuk buku pedoman atau panduan kegiatan.</small>
                                    </label>
                                </div>
                            </div>

                            <div class="form-section">
                                <h6 class="form-section-title"><span class="num">2</span> Instrumen Penilaian Buku</h6>
                                <div class="table-responsive">
                                    <table class="table-excel" id="tabelPenilaian">
                                        <thead>
                                            <tr>
                                                <th style="text-align:left;">Kategori Kelengkapan Naskah</th>
                                                <th>Bobot</th>
                                                <th colspan="3">Pilihan Reviewer</th>
                                                <th>Nilai</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($kriteria_buku as $groupKey => $group):
                                            $isPilihan = in_array($groupKey, ['isi_buku', 'pedoman_panduan'], true);
                                        ?>
                                            <tr class="bg-group <?= $isPilihan ? 'category-row' : '' ?>" <?= $isPilihan ? 'data-category="' . e($groupKey) . '"' : '' ?>>
                                                <td colspan="5">
                                                    <?= e($group['label']) ?>
                                                    <?php if ($groupKey === 'isi_buku'): ?><span class="text-muted fw-normal text-lowercase">(pilihan bahan ajar)</span><?php endif; ?>
                                                    <?php if ($groupKey === 'pedoman_panduan'): ?><span class="text-muted fw-normal text-lowercase">(pilihan pedoman/panduan)</span><?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php foreach ($group['items'] as $item): ?>
                                                <tr class="<?= $isPilihan ? 'category-row' : '' ?>"
                                                    <?= $isPilihan ? 'data-category="' . e($groupKey) . '"' : '' ?>
                                                    data-optional="<?= !empty($item['optional']) ? '1' : '0' ?>">
                                                    <td><?= e($item['label']) ?></td>
                                                    <td class="bobot"><?= (int)$item['bobot'] ?></td>
                                                    <td class="pilihan" colspan="3">
                                                        <div class="radio-group">
                                                            <label>
                                                                <input type="radio" name="buku_<?= e($item['id']) ?>" value="Memenuhi"
                                                                    <?= ($_POST['buku_' . $item['id']] ?? '') === 'Memenuhi' ? 'checked' : '' ?>>
                                                                Memenuhi
                                                            </label>
                                                            <label>
                                                                <input type="radio" name="buku_<?= e($item['id']) ?>" value="Tidak Memenuhi"
                                                                    <?= ($_POST['buku_' . $item['id']] ?? '') === 'Tidak Memenuhi' ? 'checked' : '' ?>>
                                                                Tidak Memenuhi
                                                            </label>
                                                            <?php if (!empty($item['optional'])): ?>
                                                                <label>
                                                                    <input type="radio" name="buku_<?= e($item['id']) ?>" value="Tidak Berlaku"
                                                                        <?= ($_POST['buku_' . $item['id']] ?? '') === 'Tidak Berlaku' ? 'checked' : '' ?>>
                                                                    Tidak Berlaku
                                                                </label>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td class="nilai">
                                                        <?= in_array(($_POST['buku_' . $item['id']] ?? ''), ['Memenuhi', 'Tidak Berlaku'], true) ? (int)$item['bobot'] : 0 ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>

                                            <tr class="total-row" style="background:#e2e8f0;font-weight:bold;">
                                                <td colspan="4" style="text-align:right;">TOTAL NILAI REVIEWER</td>
                                                <td class="nilai" id="totalNilai" style="background:#cbd5e1;font-size:1.1rem;">0</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <small class="text-muted d-block mt-2">
                                    <i class="bi bi-info-circle"></i>
                                    Nilai dihitung otomatis berdasarkan bobot kriteria. Untuk kriteria bertanda "(jika ada)", pilih "Tidak Berlaku" atau biarkan kosong jika memang tidak tersedia pada naskah. Bagian isi buku hanya menghitung kategori yang dipilih.
                                </small>
                                <div class="alert alert-light border mt-3 mb-0 small">
                                    <strong>Informasi instrumen:</strong> Total bobot penilaian maksimal adalah 100. Kategori Bahan Ajar dan Pedoman/Panduan tidak dijumlahkan bersamaan.
                                </div>
                            </div>

                            <div class="form-section">
                                <h6 class="form-section-title"><span class="num">3</span> Catatan untuk Dosen</h6>
                                <textarea class="form-control" name="catatan" rows="4" required
                                    placeholder="Tulis masukan, saran perbaikan, atau catatan untuk dosen..."><?= e($_POST['catatan'] ?? '') ?></textarea>
                            </div>

                            <div class="form-section">
                                <h6 class="form-section-title"><span class="num">4</span> Keputusan Akhir</h6>
                                <div class="keputusan-group">
                                    <label class="keputusan-item">
                                        <input type="radio" name="keputusan" value="Layak" <?= ($_POST['keputusan'] ?? '') === 'Layak' ? 'checked' : '' ?> required>
                                        <div>
                                            <p class="title">Layak</p>
                                            <p class="desc">Diteruskan ke P4M untuk proses selanjutnya.</p>
                                        </div>
                                    </label>
                                    <label class="keputusan-item">
                                        <input type="radio" name="keputusan" value="Revisi" <?= ($_POST['keputusan'] ?? '') === 'Revisi' ? 'checked' : '' ?> required>
                                        <div>
                                            <p class="title">Revisi</p>
                                            <p class="desc">Kembalikan ke dosen untuk diperbaiki.</p>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <button type="submit" name="submit_penilaian" class="btn-submit">
                                <i class="bi bi-send-check"></i> Kirim Penilaian
                            </button>
                        </form>

                    <?php endif; ?>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const table = document.getElementById('tabelPenilaian');
        const totalCell = document.getElementById('totalNilai');

        function updateTotal() {
            if (!table || !totalCell) return;

            let total = 0;

            table.querySelectorAll('tbody tr').forEach(row => {
                if (row.classList.contains('bg-group') || row.classList.contains('total-row')) return;

                const firstRadio = row.querySelector('input[type="radio"]');
                if (!firstRadio || firstRadio.disabled) return;

                const selected = row.querySelector('input[type="radio"]:checked');
                const bobot = parseInt(row.cells[1]?.innerText, 10) || 0;
                const nilaiCell = row.cells[row.cells.length - 1];
                const nilai = !selected && row.dataset.optional === '1' ? bobot : (selected && ['Memenuhi', 'Tidak Berlaku'].includes(selected.value) ? bobot : 0);

                if (nilaiCell) nilaiCell.innerText = nilai;
                total += nilai;
            });

            totalCell.innerText = total;
        }

        function updateJenisIsi() {
            if (!table) return;

            const selected = document.querySelector('input[name="jenis_isi"]:checked');
            const selectedCategory = selected ? selected.value : '';

            table.querySelectorAll('[data-category]').forEach(row => {
                const active = row.dataset.category === selectedCategory;
                row.classList.toggle('selected-category', active);
                row.classList.toggle('unselected-category', !active);

                row.querySelectorAll('input[type="radio"]').forEach(input => {
                    input.disabled = !active;
                    input.required = active;
                });
            });

            updateTotal();
        }

        document.querySelectorAll('input[name="jenis_isi"]').forEach(input => {
            input.addEventListener('change', updateJenisIsi);
        });

        document.querySelectorAll('#tabelPenilaian input[type="radio"]').forEach(input => {
            input.addEventListener('change', updateTotal);
        });

        updateJenisIsi();
    </script>
</body>
</html>