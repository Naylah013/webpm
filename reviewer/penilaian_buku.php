
<?php
session_start();

// KUNCI DARURAT (dev only)
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'bintang';
    $_SESSION['role'] = 'reviewer';
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'reviewer') {
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   SIMULASI DATA KARYA BUKU MASUK (DUMMY, TANPA DATABASE)
   ========================================================= */
$daftar_karya = [
    2 => [
        'id' => 2,
        'jenis' => 'buku',
        'judul' => 'Modul Praktikum Jaringan Komputer',
        'pengusul' => 'Rina',
        'jurusan' => 'Teknik Elektro',
        'tanggal' => '2026-11-17',
        'link_karya' => '#',
        'halaman' => 124,
        'isbn' => '978-602-1234-56-7',
        'penerbit' => 'Polibatam Press',
    ],
    4 => [
        'id' => 4,
        'jenis' => 'buku',
        'judul' => 'Buku Ajar Pemrograman Web Dasar',
        'pengusul' => 'Sari',
        'jurusan' => 'Teknik Informatika',
        'tanggal' => '2026-11-14',
        'link_karya' => '#',
        'halaman' => 210,
        'isbn' => '978-602-9876-54-3',
        'penerbit' => 'Andi Offset',
    ],
];

/* =========================================================
   KRITERIA PENILAIAN BUKU
   Disesuaikan dengan Instrumen Penilaian Buku 2026
   ========================================================= */
$kriteria_buku = [
    'kelengkapan_naskah' => [
        'label' => 'KATEGORI KELENGKAPAN NASKAH',
        'items' => [
            [
                'id' => 'k0',
                'label' => 'Berkas Administrasi',
                'bobot' => 5
            ],
            [
                'id' => 'k1',
                'label' => 'Naskah buku menjadi sumber pembelajaran di Polibatam atau naskah buku yang didasarkan pada data dan informasi hasil penelitian yang dilakukan oleh pengusul',
                'bobot' => 10
            ],
            [
                'id' => 'k2',
                'label' => 'Judul buku yang diajukan belum pernah memperoleh insentif sejenis',
                'bobot' => 5
            ],
            [
                'id' => 'k3',
                'label' => 'Jika naskah buku berupa revisi buku yang sudah terbit, maka harus memiliki persentase perbedaan minimal 50% dari buku sebelumnya dan judul buku harus berbeda juga dari sebelumnya',
                'bobot' => 3
            ],
            [
                'id' => 'k4',
                'label' => 'Naskah bukan merupakan hasil terjemahan atau saduran',
                'bobot' => 1
            ],
            [
                'id' => 'k5',
                'label' => 'Naskah bebas dari plagiarisme (maksimal 20% kemiripan)',
                'bobot' => 10
            ],
            [
                'id' => 'k6',
                'label' => 'Jumlah halaman naskah minimal 50 dan maksimal 200',
                'bobot' => 1
            ],
        ]
    ],

    'naskah_lengkap' => [
        'label' => 'NASKAH LENGKAP',
        'items' => [
            [
                'id' => 'n1',
                'label' => 'Sampul buku (Judul dan Pengarang)',
                'bobot' => 1
            ],
            [
                'id' => 'n2',
                'label' => 'Prakata',
                'bobot' => 1
            ],
            [
                'id' => 'n3',
                'label' => 'Daftar Isi',
                'bobot' => 1
            ],
            [
                'id' => 'n4',
                'label' => 'Daftar Gambar (jika ada)',
                'bobot' => 1
            ],
            [
                'id' => 'n5',
                'label' => 'Daftar Tabel (jika ada)',
                'bobot' => 1
            ],
        ]
    ],

    // Pilihan pertama: Bahan Ajar
    'isi_buku' => [
        'label' => 'ISI BUKU SEBAGAI BAHAN AJAR',
        'items' => [
            [
                'id' => 'i1',
                'label' => 'Sesuai dengan kebutuhan Program Studi/Jurusan (cakupan sesuai dengan kepakaran)',
                'bobot' => 25
            ],
            [
                'id' => 'i2',
                'label' => 'Sesuai dengan keilmuan (75%) dan kekinian (5 tahun terakhir)',
                'bobot' => 20
            ],
            [
                'id' => 'i3',
                'label' => 'Kesesuaian dengan RPS/Silabus (untuk bahan ajar mata kuliah tertentu)',
                'bobot' => 5
            ],
        ]
    ],

    // Pilihan kedua: Pedoman/Panduan
    'pedoman_panduan' => [
        'label' => 'ISI BUKU SEBAGAI PEDOMAN/PANDUAN',
        'items' => [
            [
                'id' => 'p1',
                'label' => 'Sesuai dengan kegiatan yang menggunakan pedoman/panduan yang dihasilkan (Contoh: Buku Panduan PBL, Buku Panduan Kurikulum, Buku Panduan Magang, dll.)',
                'bobot' => 35
            ],
            [
                'id' => 'p2',
                'label' => 'Sesuai dengan regulasi dan kebijakan (5 tahun terakhir)',
                'bobot' => 15
            ],
        ]
    ],

    'pelengkap' => [
        'label' => 'BAGIAN PELENGKAP',
        'items' => [
            [
                'id' => 'pl1',
                'label' => 'Daftar Pustaka (minimal 10 referensi khusus bahan ajar)',
                'bobot' => 5
            ],
            [
                'id' => 'pl2',
                'label' => 'Glosarium (jika ada)',
                'bobot' => 1
            ],
            [
                'id' => 'pl3',
                'label' => 'Indeks (jika ada)',
                'bobot' => 1
            ],
            [
                'id' => 'pl4',
                'label' => 'Lampiran (jika ada)',
                'bobot' => 1
            ],
            [
                'id' => 'pl5',
                'label' => 'Biodata narasi + foto penulis (wajib)',
                'bobot' => 1
            ],
            [
                'id' => 'pl6',
                'label' => 'Sinopsis (wajib, maksimal 120 kata)',
                'bobot' => 1
            ],
        ]
    ],
];

$penilaian = $_SESSION['penilaian'] ?? [];

/* =========================================================
   FUNGSI BANTU
   ========================================================= */
function tglIndo(string $iso): string
{
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $ts = strtotime($iso);

    if (!$ts) {
        return $iso;
    }

    return date('d', $ts) . ' ' .
        $bulan[(int) date('n', $ts)] . ' ' .
        date('Y', $ts);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* =========================================================
   HANDLE SUBMIT PENILAIAN
   ========================================================= */
$errors = [];
$show_alert = false;

if (isset($_POST['submit_penilaian'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $keputusan = $_POST['keputusan'] ?? '';
    $jenis_isi = $_POST['jenis_isi'] ?? '';

    $kategori_valid = ['isi_buku', 'pedoman_panduan'];

    if (!isset($daftar_karya[$id])) {
        $errors[] = 'Karya tidak ditemukan.';
    }

    if (!in_array($jenis_isi, $kategori_valid, true)) {
        $errors[] = 'Silakan pilih jenis isi buku yang akan dinilai.';
    }

    // Validasi seluruh kriteria umum dan pelengkap.
    // Untuk bagian isi buku, hanya kategori yang dipilih yang divalidasi.
    if (isset($daftar_karya[$id]) && in_array($jenis_isi, $kategori_valid, true)) {
        foreach ($kriteria_buku as $group_key => $group) {
            if (
                $group_key === 'isi_buku' ||
                $group_key === 'pedoman_panduan'
            ) {
                if ($group_key !== $jenis_isi) {
                    continue;
                }
            }

            foreach ($group['items'] as $item) {
                $field = 'buku_' . $item['id'];
                $value = $_POST[$field] ?? '';

                if (!in_array($value, ['Memenuhi', 'Tidak Memenuhi'], true)) {
                    $errors[] = "Kriteria '{$item['label']}' wajib dipilih.";
                }
            }
        }
    }

    if ($catatan === '') {
        $errors[] = 'Catatan untuk dosen wajib diisi.';
    }

    if (!in_array($keputusan, ['Layak', 'Revisi'], true)) {
        $errors[] = 'Keputusan akhir wajib dipilih.';
    }

    if (empty($errors) && isset($daftar_karya[$id])) {
        $skor_detail = [];
        $nilai_reviewer1 = 0;

        // Hitung kriteria umum, kategori isi buku terpilih,
        // dan bagian pelengkap.
        foreach ($kriteria_buku as $group_key => $group) {
            if (
                ($group_key === 'isi_buku' || $group_key === 'pedoman_panduan')
                && $group_key !== $jenis_isi
            ) {
                continue;
            }

            foreach ($group['items'] as $item) {
                $field = 'buku_' . $item['id'];
                $status = $_POST[$field];

                $skor_detail[$item['id']] = $status;

                if ($status === 'Memenuhi') {
                    $nilai_reviewer1 += (int) $item['bobot'];
                }
            }
        }

        /*
         * Reviewer 2 belum mengisi penilaian.
         * Jangan menyalin nilai Reviewer 1 ke Reviewer 2.
         */
        $nilai_reviewer2 = null;
        $rata_rata = null;
        $status_kelulusan = 'MENUNGGU REVIEWER 2';

        // Simpan hasil penilaian sementara.
        $_SESSION['penilaian'][$id] = [
            'jenis' => 'buku',
            'jenis_isi' => $jenis_isi,
            'skor_detail' => $skor_detail,
            'nilai1' => $nilai_reviewer1,
            'nilai2' => $nilai_reviewer2,
            'rata' => $rata_rata,
            'status_kelulusan' => $status_kelulusan,
            'catatan' => $catatan,
            'keputusan' => $keputusan,
            'waktu' => date('Y-m-d H:i'),
        ];

        header("Location: " . e($_SERVER['PHP_SELF']) . "?sukses=1");
        exit;
    }
}

if (isset($_GET['sukses'])) {
    $show_alert = true;
}

/* =========================================================
   ROUTING MODE
   ========================================================= */
$mode = isset($_GET['id']) ? 'form' : 'daftar';

$id_aktif = $mode === 'form' ? (int) $_GET['id'] : 0;

$karya_aktif = (
    $mode === 'form' && isset($daftar_karya[$id_aktif])
) ? $daftar_karya[$id_aktif] : null;

if ($mode === 'form' && !$karya_aktif) {
    header("Location: " . e($_SERVER['PHP_SELF']));
    exit;
}

/* =========================================================
   STATISTIK
   ========================================================= */
$total = count($daftar_karya);
$sudah = 0;

foreach ($daftar_karya as $k) {
    if (isset($_SESSION['penilaian'][$k['id']])) {
        $sudah++;
    }
}

$belum = $total - $sudah;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $mode === 'form' ? 'Form Penilaian Buku' : 'Daftar Karya Buku'; ?>
        — P4M Politeknik Negeri Batam
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #0f172a;
            --ink-soft: #475569;
            --line: #e2e8f0;
            --brand: #0b3b6f;
            --brand-600: #114f8f;
            --brand-tint: #eef4fb;
            --teal: #0f766e;
            --teal-tint: #ecfdf5;
            --amber: #b45309;
            --amber-tint: #fffbeb;
            --danger: #b91c1c;
            --danger-tint: #fef2f2;
        }

        body {
            background: #f8fafc;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            color: var(--ink);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        h1,h2,h3,h4,h5,.serif {
            font-family: 'Source Serif 4', Georgia, serif;
            letter-spacing: -.01em;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #fff;
            border-right: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: all .3s ease;
        }

        .sidebar-header {
            padding: 22px 20px;
            border-bottom: 1px solid var(--line);
        }

        .sidebar-header h4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            margin: 8px 0 0;
            letter-spacing: 0;
        }

        .sidebar-menu {
            list-style: none;
            padding: 16px 12px;
            margin: 0;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .sidebar-menu li { margin-bottom: 2px; }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            color: var(--ink-soft);
            text-decoration: none;
            border-radius: 8px;
            font-size: .9rem;
            font-weight: 500;
            transition: background .2s, color .2s;
        }

        .sidebar-menu a:hover {
            background: #f1f5f9;
            color: var(--ink);
        }

        .sidebar-menu a.active {
            background: var(--brand-tint);
            color: var(--brand);
            font-weight: 600;
        }

        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.05rem;
        }

        /* MAIN */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            transition: all .3s ease;
        }

        .main-header {
            background: #fff;
            height: 68px;
            display: flex;
            align-items: center;
            padding: 0 32px;
            border-bottom: 1px solid var(--line);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .content-area { padding: 32px; }

        /* PAGE HEAD */
        .page-head { margin-bottom: 24px; }

        .page-head .eyebrow {
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--ink-soft);
            margin-bottom: 6px;
        }

        .page-head h3 {
            font-family: 'Source Serif 4', Georgia, serif;
            font-weight: 700;
            font-size: 1.75rem;
            color: var(--ink);
            margin: 0;
        }

        .page-head .breadcrumb {
            font-size: .8rem;
            margin: 0;
        }

        .page-head .breadcrumb-item.active { color: var(--ink-soft); }

        /* BACK BUTTON */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .82rem;
            font-weight: 600;
            padding: .5rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink-soft);
            text-decoration: none;
            transition: background .2s, border-color .2s, color .2s;
        }

        .btn-back:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: var(--ink);
        }

        /* STAT CARDS */
        .stat-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 1px 2px rgba(15,23,42,.04);
        }

        .stat-card .icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-card .icon.brand {
            background: var(--brand-tint);
            color: var(--brand);
        }

        .stat-card .icon.amber {
            background: var(--amber-tint);
            color: var(--amber);
        }

        .stat-card .icon.teal {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .stat-card .num {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1;
            margin: 0;
            color: var(--ink);
        }

        .stat-card .label {
            font-size: .78rem;
            color: var(--ink-soft);
            margin: 2px 0 0;
            font-weight: 500;
        }

        /* FILTER TABS */
        .filter-tabs {
            display: flex;
            gap: 6px;
            border-bottom: 1px solid var(--line);
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-tabs a {
            padding: 10px 16px;
            font-size: .85rem;
            font-weight: 600;
            color: var(--ink-soft);
            text-decoration: none;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            transition: color .2s, border-color .2s;
        }

        .filter-tabs a:hover { color: var(--ink); }

        .filter-tabs a.active {
            color: var(--brand);
            border-bottom-color: var(--brand);
        }

        .filter-tabs .count {
            font-size: .7rem;
            background: #f1f5f9;
            color: var(--ink-soft);
            padding: 1px 7px;
            border-radius: 999px;
            margin-left: 4px;
        }

        /* LIST KARYA */
        .karya-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px 22px;
            margin-bottom: 12px;
            transition: border-color .2s, box-shadow .2s;
            border-left: 4px solid var(--line);
        }

        .karya-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 24px -16px rgba(15,23,42,.25);
        }

        .karya-card.buku { border-left-color: var(--teal); }

        .karya-card .judul {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 1.1rem;
            font-weight: 700;
            margin: 8px 0 6px;
            color: var(--ink);
        }

        .karya-card .meta {
            font-size: .82rem;
            color: var(--ink-soft);
            margin: 0;
            line-height: 1.7;
        }

        .karya-card .meta strong { color: var(--ink); }

        /* BADGE */
        .badge-jenis {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            padding: .3rem .65rem;
            border-radius: 999px;
            white-space: nowrap;
        }

        .badge-jenis.buku {
            background: var(--teal);
            color: #fff;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            font-size: .72rem;
            font-weight: 700;
            padding: .35rem .7rem;
            border-radius: 999px;
            white-space: nowrap;
        }

        .badge-status.belum {
            background: var(--amber-tint);
            color: var(--amber);
            border: 1px solid #fde68a;
        }

        .badge-status.sudah {
            background: var(--teal-tint);
            color: var(--teal);
            border: 1px solid #a7f3d0;
        }

        /* TOMBOL AKSI */
        .btn-buka {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .82rem;
            font-weight: 600;
            padding: .55rem 1.1rem;
            border-radius: 8px;
            background: var(--teal);
            color: #fff;
            border: 1px solid var(--teal);
            text-decoration: none;
            transition: background .2s, transform .15s;
            box-shadow: 0 8px 20px -12px rgba(15,118,110,.8);
        }

        .btn-buka:hover {
            background: #0d6b63;
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-buka.success {
            background: var(--teal);
            border-color: var(--teal);
        }

        .btn-buka.success:hover {
            background: #0d6b63;
            color: #fff;
        }

        /* FORM CARD */
        .form-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 32px;
            box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 12px 32px -18px rgba(15,23,42,.2);
        }

        /* INFO KARYA */
        .karya-info {
            border-radius: 10px;
            padding: 20px 22px;
            margin-bottom: 28px;
            border-left: 4px solid var(--teal);
            background: var(--teal-tint);
        }

        .karya-info .karya-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0 0 6px;
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
        }

        .karya-info .karya-meta {
            font-size: .85rem;
            color: var(--ink-soft);
            margin: 0;
            line-height: 1.7;
        }

        .karya-info .karya-meta strong { color: var(--ink); }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 10px;
            margin-top: 14px;
        }

        .detail-item {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 10px 12px;
        }

        .detail-item .lbl {
            font-size: .68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--ink-soft);
            margin-bottom: 2px;
        }

        .detail-item .val {
            font-size: .88rem;
            font-weight: 700;
            color: var(--ink);
        }

        .btn-lihat-karya {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .8rem;
            font-weight: 600;
            padding: .45rem .9rem;
            border-radius: 8px;
            border: 1px solid var(--teal);
            color: var(--teal);
            background: #fff;
            text-decoration: none;
            margin-top: 12px;
            transition: background .2s, color .2s;
        }

        .btn-lihat-karya:hover {
            background: var(--teal);
            color: #fff;
        }

        /* FORM SECTION */
        .form-section { margin-bottom: 28px; }
        .form-section:last-of-type { margin-bottom: 20px; }

        .form-section-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--teal);
            margin: 0 0 14px;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .form-section-title .num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            background: var(--teal);
            color: #fff;
            border-radius: 50%;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: 0;
        }

        .form-label {
            font-size: .82rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 6px;
        }

        .form-control,.form-select {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: .65rem .9rem;
            font-size: .9rem;
            background-color: #fff;
            box-shadow: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-control:focus,.form-select:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(11,59,111,.1);
            background-color: #fff;
        }

        .form-control::placeholder { color: #94a3b8; }

        /* PILIHAN JENIS ISI BUKU */
        .jenis-isi-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .jenis-isi-item {
            position: relative;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 16px;
            cursor: pointer;
            background: #fff;
            transition: .2s;
        }

        .jenis-isi-item:hover { border-color: #94a3b8; }

        .jenis-isi-item:has(input:checked) {
            border-color: var(--teal);
            background: var(--teal-tint);
            box-shadow: 0 0 0 3px rgba(15,118,110,.08);
        }

        .jenis-isi-item input {
            margin-right: 8px;
            accent-color: var(--teal);
        }

        .jenis-isi-item strong {
            font-size: .88rem;
            display: block;
            margin-bottom: 4px;
        }

        .jenis-isi-item small {
            font-size: .76rem;
            color: var(--ink-soft);
        }

        /* KEPUTUSAN */
        .keputusan-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .keputusan-item {
            position: relative;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 16px;
            cursor: pointer;
            transition: border-color .2s, background .2s, box-shadow .2s;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            background: #fff;
        }

        .keputusan-item:hover { border-color: #cbd5e1; }

        .keputusan-item input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .keputusan-item .icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .keputusan-item .title {
            font-weight: 700;
            font-size: .9rem;
            margin: 0 0 2px;
            color: var(--ink);
        }

        .keputusan-item .desc {
            font-size: .78rem;
            color: var(--ink-soft);
            margin: 0;
            line-height: 1.5;
        }

        .keputusan-item.is-layak .icon {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .keputusan-item.is-revisi .icon {
            background: var(--amber-tint);
            color: var(--amber);
        }

        .keputusan-item:has(input:checked) {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(11,59,111,.08);
        }

        .keputusan-item.is-layak:has(input:checked) {
            border-color: var(--teal);
            background: var(--teal-tint);
        }

        .keputusan-item.is-revisi:has(input:checked) {
            border-color: var(--amber);
            background: var(--amber-tint);
        }

        /* TABEL PENILAIAN */
        .table-excel {
            width: 100%;
            border-collapse: collapse;
            font-size: .85rem;
            margin-bottom: 20px;
        }

        .table-excel th {
            background: #f1f5f9;
            padding: 10px;
            border: 1px solid var(--line);
            text-align: center;
            font-weight: 700;
        }

        .table-excel td {
            padding: 10px;
            border: 1px solid var(--line);
            vertical-align: middle;
        }

        .table-excel .bg-group {
            background: #e2e8f0;
            font-weight: 700;
            text-transform: uppercase;
            font-size: .8rem;
        }

        .table-excel .bobot {
            text-align: center;
            font-weight: 700;
            width: 60px;
        }

        .table-excel .pilihan {
            text-align: center;
            width: 150px;
        }

        .table-excel .nilai {
            text-align: center;
            font-weight: 700;
            width: 100px;
            background: #f8fafc;
        }

        .radio-group {
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .radio-group label {
            display: flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            font-size: .8rem;
        }

        .radio-group input[type="radio"] {
            accent-color: var(--teal);
            width: 16px;
            height: 16px;
        }

        .category-row {
            background: #f8fafc;
        }

        .category-row.selected-category {
            background: #ecfdf5;
        }

        .category-row.unselected-category {
            background: #f8fafc;
            color: #94a3b8;
        }

        /* HASIL */
        .hasil-card {
            background: var(--teal-tint);
            border: 1px solid #a7f3d0;
            border-radius: 12px;
            padding: 20px 22px;
            margin-bottom: 20px;
        }

        .hasil-card h6 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: .85rem;
            font-weight: 700;
            color: var(--teal);
            margin: 0 0 12px;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .hasil-grid {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 10px;
        }

        .hasil-item {
            background: #fff;
            border-radius: 8px;
            padding: 10px 12px;
            text-align: center;
            border: 1px solid #d1fae5;
        }

        .hasil-item .val {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--teal);
            line-height: 1.2;
        }

        .hasil-item .lbl {
            font-size: .7rem;
            color: var(--ink-soft);
            margin-top: 4px;
        }

        /* ALERT */
        .alert-custom {
            border: none;
            border-radius: 12px;
            padding: 16px 20px;
            font-size: .88rem;
            display: flex;
            align-items: flex-start;
            gap: .7rem;
            box-shadow: 0 1px 2px rgba(15,23,42,.04);
        }

        .alert-custom.success {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .alert-custom.danger {
            background: var(--danger-tint);
            color: var(--danger);
        }

        .alert-custom i {
            font-size: 1.1rem;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .alert-custom ul {
            margin: 0;
            padding-left: 18px;
        }

        .alert-custom ul li { margin-bottom: 2px; }

        /* EMPTY */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--ink-soft);
        }

        .empty-state i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 12px;
            display: block;
        }

        .empty-state p {
            margin: 0;
            font-size: .9rem;
        }

        /* SUBMIT BUTTON */
        .btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            width: 100%;
            background: var(--teal);
            color: #fff;
            border: 1px solid var(--teal);
            border-radius: 8px;
            padding: .8rem 1.5rem;
            font-size: .9rem;
            font-weight: 600;
            transition: background .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 8px 20px -12px rgba(15,118,110,.8);
        }

        .btn-submit:hover {
            background: #0d6b63;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 12px 24px -12px rgba(15,118,110,.9);
        }

        @media (max-width: 768px) {
            .sidebar { left: -250px; }
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; }
            .content-area { padding: 20px; }
            .form-card { padding: 22px; }
            .keputusan-group,
            .jenis-isi-group { grid-template-columns: 1fr; }
            .hasil-grid { grid-template-columns: repeat(2,1fr); }
            .detail-grid { grid-template-columns: 1fr; }
            .table-excel { font-size: .75rem; }
            .radio-group {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>

<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <?php include 'header.php'; ?>

        <div class="content-area">

        <?php if ($mode === 'daftar'): ?>

            <!-- ================= DAFTAR KARYA BUKU ================= -->

            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                <div>
                    <div class="eyebrow">Reviewer Panel</div>
                    <h3>Daftar Karya Buku</h3>
                </div>

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="index.php" class="text-decoration-none" style="color:var(--ink-soft);">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="<?php echo e($_SERVER['PHP_SELF']); ?>" class="text-decoration-none" style="color:var(--ink-soft);">Tugas Review</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">Buku</li>
                    </ol>
                </nav>
            </div>

            <?php if ($show_alert): ?>
                <div class="alert-custom success mb-4" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>
                        <strong>Penilaian berhasil dikirim!</strong>
                        Penilaian Reviewer 1 telah tersimpan.
                    </div>
                </div>
            <?php endif; ?>

            <!-- STATISTIK -->
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="icon teal">
                            <i class="bi bi-inbox"></i>
                        </div>
                        <div>
                            <p class="num"><?php echo $total; ?></p>
                            <p class="label">Total Buku</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="icon amber">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div>
                            <p class="num"><?php echo $belum; ?></p>
                            <p class="label">Belum Dinilai</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="icon teal">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                        <div>
                            <p class="num"><?php echo $sudah; ?></p>
                            <p class="label">Sudah Dinilai</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- FILTER -->
            <?php $filter_status = $_GET['filter'] ?? 'semua'; ?>

            <div class="filter-tabs">
                <a href="?filter=semua" class="<?php echo $filter_status === 'semua' ? 'active' : ''; ?>">
                    Semua <span class="count"><?php echo $total; ?></span>
                </a>

                <a href="?filter=belum" class="<?php echo $filter_status === 'belum' ? 'active' : ''; ?>">
                    Belum Dinilai <span class="count"><?php echo $belum; ?></span>
                </a>

                <a href="?filter=sudah" class="<?php echo $filter_status === 'sudah' ? 'active' : ''; ?>">
                    Sudah Dinilai <span class="count"><?php echo $sudah; ?></span>
                </a>
            </div>

            <!-- DAFTAR BUKU -->
            <?php
            $ada = false;

            foreach ($daftar_karya as $k):
                $sudah_dinilai = isset($_SESSION['penilaian'][$k['id']]);

                if ($filter_status === 'belum' && $sudah_dinilai) {
                    continue;
                }

                if ($filter_status === 'sudah' && !$sudah_dinilai) {
                    continue;
                }

                $ada = true;
                $hasil = $_SESSION['penilaian'][$k['id']] ?? null;
            ?>

                <div class="karya-card buku">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                        <div style="flex:1;min-width:240px;">

                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge-jenis buku">
                                    <i class="bi bi-book"></i> Buku
                                </span>

                                <?php if ($sudah_dinilai): ?>
                                    <span class="badge-status sudah">
                                        <i class="bi bi-check-circle-fill"></i> Sudah Dinilai
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status belum">
                                        <i class="bi bi-clock-fill"></i> Belum Dinilai
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="judul"><?php echo e($k['judul']); ?></div>

                            <p class="meta">
                                Diajukan oleh:
                                <strong><?php echo e($k['pengusul']); ?></strong>

                                &nbsp;·&nbsp; Jurusan:
                                <strong><?php echo e($k['jurusan']); ?></strong>

                                <br>

                                Tanggal Diajukan:
                                <strong><?php echo tglIndo($k['tanggal']); ?></strong>

                                &nbsp;·&nbsp; Halaman:
                                <strong><?php echo e($k['halaman']); ?></strong> hlm

                                <?php if ($sudah_dinilai && $hasil): ?>
                                    <br>
                                    Status:
                                    <strong><?php echo e($hasil['status_kelulusan']); ?></strong>
                                    &nbsp;·&nbsp;
                                    Nilai Reviewer 1:
                                    <strong><?php echo e($hasil['nilai1']); ?></strong>
                                <?php endif; ?>
                            </p>

                        </div>

                        <div class="d-flex gap-2 flex-wrap">
                            <?php if ($sudah_dinilai): ?>
                                <a href="?id=<?php echo $k['id']; ?>" class="btn-buka success">
                                    <i class="bi bi-eye"></i> Lihat Hasil
                                </a>
                            <?php else: ?>
                                <a href="?id=<?php echo $k['id']; ?>" class="btn-buka">
                                    <i class="bi bi-box-arrow-in-right"></i> Buka & Nilai
                                </a>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

            <?php endforeach; ?>

            <?php if (!$ada): ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <p>Tidak ada karya Buku pada filter ini.</p>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <!-- ================= FORM / DETAIL BUKU ================= -->

            <?php
            $sudah_nilai = isset($_SESSION['penilaian'][$id_aktif]);
            ?>

            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                <div>
                    <div class="eyebrow">Reviewer Panel · Buku</div>
                    <h3>
                        <?php echo $sudah_nilai ? 'Detail Penilaian Buku' : 'Form Penilaian Buku'; ?>
                    </h3>
                </div>

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="index.php" class="text-decoration-none" style="color:var(--ink-soft);">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="<?php echo e($_SERVER['PHP_SELF']); ?>" class="text-decoration-none" style="color:var(--ink-soft);">Daftar Buku</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            <?php echo $sudah_nilai ? 'Hasil' : 'Beri Penilaian'; ?>
                        </li>
                    </ol>
                </nav>
            </div>

            <div class="mb-4">
                <a href="<?php echo e($_SERVER['PHP_SELF']); ?>" class="btn-back">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Buku
                </a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert-custom danger mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>

                    <div>
                        <strong>Periksa kembali input Anda:</strong>
                        <ul class="mt-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-12">

                    <div class="form-card">

                        <!-- INFO KARYA -->
                        <div class="karya-info">

                            <h5 class="karya-title">
                                <span class="badge-jenis buku">
                                    <i class="bi bi-book"></i> Buku
                                </span>

                                <?php echo e($karya_aktif['judul']); ?>
                            </h5>

                            <p class="karya-meta">
                                Diajukan oleh:
                                <strong><?php echo e($karya_aktif['pengusul']); ?></strong>

                                &nbsp;·&nbsp; Jurusan:
                                <strong><?php echo e($karya_aktif['jurusan']); ?></strong>

                                <br>

                                Tanggal Diajukan:
                                <strong><?php echo tglIndo($karya_aktif['tanggal']); ?></strong>
                            </p>

                            <div class="detail-grid">

                                <div class="detail-item">
                                    <div class="lbl">Jumlah Halaman</div>
                                    <div class="val">
                                        <i class="bi bi-file-text"></i>
                                        <?php echo e($karya_aktif['halaman']); ?> hlm
                                    </div>
                                </div>

                                <div class="detail-item">
                                    <div class="lbl">ISBN</div>
                                    <div class="val">
                                        <i class="bi bi-upc-scan"></i>
                                        <?php echo e($karya_aktif['isbn']); ?>
                                    </div>
                                </div>

                                <div class="detail-item">
                                    <div class="lbl">Penerbit</div>
                                    <div class="val">
                                        <i class="bi bi-building"></i>
                                        <?php echo e($karya_aktif['penerbit']); ?>
                                    </div>
                                </div>

                            </div>

                            <a
                                href="<?php echo e($karya_aktif['link_karya']); ?>"
                                class="btn-lihat-karya"
                                target="_blank"
                                rel="noopener"
                            >
                                <i class="bi bi-box-arrow-up-right"></i>
                                Lihat Naskah Buku
                            </a>

                        </div>

                        <?php if ($sudah_nilai): ?>

                            <!-- ================= HASIL PENILAIAN ================= -->

                            <?php $h = $_SESSION['penilaian'][$id_aktif]; ?>

                            <div class="hasil-card">

                                <h6>
                                    <i class="bi bi-check-circle-fill"></i>
                                    Penilaian Reviewer 1 dikirim pada
                                    <?php echo e($h['waktu']); ?>
                                </h6>

                                <div class="hasil-grid">

                                    <div class="hasil-item">
                                        <div class="val"><?php echo e($h['nilai1']); ?></div>
                                        <div class="lbl">Nilai Reviewer 1</div>
                                    </div>

                                    <div class="hasil-item">
                                        <div class="val">
                                            <?php echo $h['nilai2'] === null ? '-' : e($h['nilai2']); ?>
                                        </div>
                                        <div class="lbl">Nilai Reviewer 2</div>
                                    </div>

                                    <div class="hasil-item">
                                        <div class="val">
                                            <?php echo $h['rata'] === null ? '-' : e($h['rata']); ?>
                                        </div>
                                        <div class="lbl">Rata-rata</div>
                                    </div>

                                    <div class="hasil-item">
                                        <div class="val" style="font-size:.85rem;">
                                            <?php echo e($h['status_kelulusan']); ?>
                                        </div>
                                        <div class="lbl">Status Kelulusan</div>
                                    </div>

                                </div>

                                <small class="d-block mt-3 text-muted">
                                    <i class="bi bi-info-circle"></i>
                                    Rata-rata dan status kelulusan akhir menunggu penilaian Reviewer 2.
                                </small>

                            </div>

                            <div class="form-section mt-4">
                                <h6 class="form-section-title">
                                    <span class="num">1</span> Jenis Isi Buku
                                </h6>

                                <div class="form-control" style="background:#f8fafc;">
                                    <?php
                                    echo $h['jenis_isi'] === 'isi_buku'
                                        ? 'Buku sebagai Bahan Ajar'
                                        : 'Buku sebagai Pedoman/Panduan';
                                    ?>
                                </div>
                            </div>

                            <div class="form-section">
                                <h6 class="form-section-title">
                                    <span class="num">2</span> Catatan untuk Dosen
                                </h6>

                                <div class="form-control" style="background:#f8fafc;min-height:100px;">
                                    <?php echo nl2br(e($h['catatan'])); ?>
                                </div>
                            </div>

                            <div class="form-section">
                                <h6 class="form-section-title">
                                    <span class="num">3</span> Keputusan Akhir Reviewer 1
                                </h6>

                                <?php if ($h['keputusan'] === 'Layak'): ?>
                                    <span class="badge-status sudah">
                                        <i class="bi bi-check-circle-fill"></i>
                                        Layak — diteruskan ke P4M
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status belum">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                        Revisi — dikembalikan ke dosen
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- DETAIL KRITERIA -->
                            <div class="form-section">
                                <h6 class="form-section-title">
                                    <span class="num">4</span> Rincian Penilaian
                                </h6>

                                <div class="table-responsive">
                                    <table class="table-excel">

                                        <thead>
                                            <tr>
                                                <th style="text-align:left;">Kriteria</th>
                                                <th>Bobot</th>
                                                <th>Hasil</th>
                                                <th>Nilai</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($kriteria_buku as $group_key => $group): ?>

                                                <?php
                                                if (
                                                    ($group_key === 'isi_buku' || $group_key === 'pedoman_panduan')
                                                    && $group_key !== $h['jenis_isi']
                                                ) {
                                                    continue;
                                                }
                                                ?>

                                                <tr class="bg-group">
                                                    <td colspan="4">
                                                        <?php echo e($group['label']); ?>
                                                    </td>
                                                </tr>

                                                <?php foreach ($group['items'] as $item): ?>

                                                    <?php
                                                    $status_item = $h['skor_detail'][$item['id']] ?? '-';
                                                    $nilai_item = $status_item === 'Memenuhi'
                                                        ? $item['bobot']
                                                        : 0;
                                                    ?>

                                                    <tr>
                                                        <td><?php echo e($item['label']); ?></td>
                                                        <td class="bobot"><?php echo $item['bobot']; ?></td>
                                                        <td class="text-center"><?php echo e($status_item); ?></td>
                                                        <td class="nilai"><?php echo $nilai_item; ?></td>
                                                    </tr>

                                                <?php endforeach; ?>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>
                                </div>
                            </div>

                        <?php else: ?>

                            <!-- ================= FORM PENILAIAN ================= -->

                            <form
                                action="<?php echo e($_SERVER['PHP_SELF']); ?>?id=<?php echo $id_aktif; ?>"
                                method="POST"
                            >

                                <input type="hidden" name="id" value="<?php echo $id_aktif; ?>">

                                <!-- PILIH JENIS ISI BUKU -->
                                <div class="form-section">

                                    <h6 class="form-section-title">
                                        <span class="num">1</span>
                                        Jenis Isi Buku
                                    </h6>

                                    <p class="text-muted small mb-3">
                                        Sesuai petunjuk pada instrumen Excel, pilih salah satu jenis buku yang direview.
                                        Penilaian hanya dilakukan pada bagian yang sesuai dengan jenis buku.
                                    </p>

                                    <?php $jenis_post = $_POST['jenis_isi'] ?? ''; ?>

                                    <div class="jenis-isi-group">

                                        <label class="jenis-isi-item">
                                            <strong>
                                                <input
                                                    type="radio"
                                                    name="jenis_isi"
                                                    value="isi_buku"
                                                    <?php echo $jenis_post === 'isi_buku' ? 'checked' : ''; ?>
                                                    required
                                                >
                                                Bahan Ajar
                                            </strong>
                                            <small>
                                                Untuk buku ajar atau materi pembelajaran.
                                            </small>
                                        </label>

                                        <label class="jenis-isi-item">
                                            <strong>
                                                <input
                                                    type="radio"
                                                    name="jenis_isi"
                                                    value="pedoman_panduan"
                                                    <?php echo $jenis_post === 'pedoman_panduan' ? 'checked' : ''; ?>
                                                    required
                                                >
                                                Pedoman/Panduan
                                            </strong>
                                            <small>
                                                Untuk buku pedoman atau panduan kegiatan.
                                            </small>
                                        </label>

                                    </div>

                                </div>

                                <!-- TABEL KRITERIA -->
                                <div class="form-section">

                                    <h6 class="form-section-title">
                                        <span class="num">2</span>
                                        Instrumen Penilaian Buku
                                    </h6>

                                    <div class="table-responsive">

                                        <table class="table-excel" id="tabelPenilaian">

                                            <thead>
                                                <tr>
                                                    <th style="text-align:left;">Kategori Kelengkapan Naskah</th>
                                                    <th>Bobot</th>
                                                    <th colspan="2">Pilihan Reviewer 1</th>
                                                    <th>Nilai 1</th>
                                                </tr>
                                            </thead>

                                            <tbody>

                                                <?php foreach ($kriteria_buku as $group_key => $group): ?>

                                                    <?php
                                                    $is_pilihan = in_array(
                                                        $group_key,
                                                        ['isi_buku', 'pedoman_panduan'],
                                                        true
                                                    );
                                                    ?>

                                                    <tr
                                                        class="bg-group <?php echo $is_pilihan ? 'category-row' : ''; ?>"
                                                        <?php if ($is_pilihan): ?>
                                                            data-category="<?php echo e($group_key); ?>"
                                                        <?php endif; ?>
                                                    >
                                                        <td colspan="5">
                                                            <?php echo e($group['label']); ?>

                                                            <?php if ($group_key === 'isi_buku'): ?>
                                                                <span class="text-muted fw-normal text-lowercase">
                                                                    (pilihan bahan ajar)
                                                                </span>
                                                            <?php elseif ($group_key === 'pedoman_panduan'): ?>
                                                                <span class="text-muted fw-normal text-lowercase">
                                                                    (pilihan pedoman/panduan)
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>

                                                    <?php foreach ($group['items'] as $item): ?>

                                                        <tr
                                                            class="<?php echo $is_pilihan ? 'category-row' : ''; ?>"
                                                            <?php if ($is_pilihan): ?>
                                                                data-category="<?php echo e($group_key); ?>"
                                                            <?php endif; ?>
                                                        >

                                                            <td><?php echo e($item['label']); ?></td>

                                                            <td class="bobot">
                                                                <?php echo $item['bobot']; ?>
                                                            </td>

                                                            <td class="pilihan" colspan="2">

                                                                <div class="radio-group">

                                                                    <label>
                                                                        <input
                                                                            type="radio"
                                                                            name="buku_<?php echo e($item['id']); ?>"
                                                                            value="Memenuhi"
                                                                            <?php
                                                                            echo (
                                                                                ($_POST['buku_' . $item['id']] ?? '') === 'Memenuhi'
                                                                            ) ? 'checked' : '';
                                                                            ?>
                                                                        >
                                                                        Memenuhi
                                                                    </label>

                                                                    <label>
                                                                        <input
                                                                            type="radio"
                                                                            name="buku_<?php echo e($item['id']); ?>"
                                                                            value="Tidak Memenuhi"
                                                                            <?php
                                                                            echo (
                                                                                ($_POST['buku_' . $item['id']] ?? '') === 'Tidak Memenuhi'
                                                                            ) ? 'checked' : '';
                                                                            ?>
                                                                        >
                                                                        Tidak Memenuhi
                                                                    </label>

                                                                </div>

                                                            </td>

                                                            <td class="nilai">
                                                                <?php
                                                                $selected = $_POST['buku_' . $item['id']] ?? '';
                                                                echo $selected === 'Memenuhi' ? $item['bobot'] : '0';
                                                                ?>
                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>

                                                <?php endforeach; ?>

                                                <tr class="total-row" style="background:#e2e8f0;font-weight:bold;">
                                                    <td colspan="4" style="text-align:right;">
                                                        TOTAL NILAI (REVIEWER 1)
                                                    </td>

                                                    <td
                                                        class="nilai"
                                                        id="totalNilai"
                                                        style="background:#cbd5e1;font-size:1.1rem;"
                                                    >
                                                        0
                                                    </td>
                                                </tr>

                                            </tbody>

                                        </table>

                                    </div>

                                    <small class="text-muted d-block mt-2">
                                        <i class="bi bi-info-circle"></i>
                                        Nilai dihitung otomatis berdasarkan bobot kriteria yang dipenuhi.
                                        Bagian isi buku hanya menghitung kategori yang dipilih.
                                    </small>

                                    <div class="alert alert-light border mt-3 mb-0 small">
                                        <strong>Informasi instrumen:</strong>
                                        Total bobot penilaian maksimal adalah 100.
                                        Kategori Bahan Ajar dan Pedoman/Panduan tidak dijumlahkan bersamaan.
                                    </div>

                                </div>

                                <!-- CATATAN -->
                                <div class="form-section">

                                    <h6 class="form-section-title">
                                        <span class="num">3</span>
                                        Catatan untuk Dosen
                                    </h6>

                                    <textarea
                                        class="form-control"
                                        name="catatan"
                                        rows="4"
                                        required
                                        placeholder="Tulis masukan, saran perbaikan, atau catatan untuk dosen..."
                                    ><?php echo e($_POST['catatan'] ?? ''); ?></textarea>

                                </div>

                                <!-- KEPUTUSAN -->
                                <div class="form-section">

                                    <h6 class="form-section-title">
                                        <span class="num">4</span>
                                        Keputusan Akhir
                                    </h6>

                                    <div class="keputusan-group">

                                        <label class="keputusan-item is-layak">

                                            <input
                                                type="radio"
                                                name="keputusan"
                                                value="Layak"
                                                <?php echo ($_POST['keputusan'] ?? '') === 'Layak' ? 'checked' : ''; ?>
                                                required
                                            >

                                            <div class="icon">
                                                <i class="bi bi-check-circle-fill"></i>
                                            </div>

                                            <div>
                                                <p class="title">Layak</p>
                                                <p class="desc">
                                                    Diteruskan ke P4M untuk proses selanjutnya.
                                                </p>
                                            </div>

                                        </label>

                                        <label class="keputusan-item is-revisi">

                                            <input
                                                type="radio"
                                                name="keputusan"
                                                value="Revisi"
                                                <?php echo ($_POST['keputusan'] ?? '') === 'Revisi' ? 'checked' : ''; ?>
                                                required
                                            >

                                            <div class="icon">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </div>

                                            <div>
                                                <p class="title">Revisi</p>
                                                <p class="desc">
                                                    Kembalikan ke dosen untuk diperbaiki.
                                                </p>
                                            </div>

                                        </label>

                                    </div>

                                </div>

                                <button
                                    type="submit"
                                    name="submit_penilaian"
                                    class="btn-submit"
                                >
                                    <i class="bi bi-send-check"></i>
                                    Kirim Penilaian
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>
            </div>

        <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle sidebar
        document.getElementById('toggleSidebar')?.addEventListener('click', function () {
            document.getElementById('sidebar')?.classList.toggle('show');
        });

        const table = document.getElementById('tabelPenilaian');
        const totalCell = document.getElementById('totalNilai');

        // Mengatur pilihan jenis isi buku.
        function updateJenisIsi() {
            if (!table) return;

            const selected = document.querySelector('input[name="jenis_isi"]:checked');
            const selectedCategory = selected ? selected.value : '';

            table.querySelectorAll('[data-category]').forEach(row => {
                const category = row.dataset.category;
                const isActive = category === selectedCategory;

                row.classList.toggle('selected-category', isActive);
                row.classList.toggle('unselected-category', !isActive);

                // Kriteria pada kategori yang tidak dipilih tidak wajib diisi.
                row.querySelectorAll('input[type="radio"]').forEach(input => {
                    input.disabled = !isActive;
                    input.required = isActive;
                });
            });

            updateTotal();
        }

        // Hitung nilai berdasarkan pilihan yang aktif.
        function updateTotal() {
            if (!table || !totalCell) return;

            let total = 0;

            table.querySelectorAll('tbody tr').forEach(row => {
                if (row.classList.contains('bg-group')) return;
                if (row.classList.contains('total-row')) return;

                const firstRadio = row.querySelector('input[type="radio"]');

                if (!firstRadio) return;

                // Abaikan kriteria dari kategori yang tidak dipilih.
                if (firstRadio.disabled) return;

                const selected = row.querySelector('input[type="radio"]:checked');
                const bobot = parseInt(row.cells[1]?.innerText) || 0;
                const nilaiCell = row.cells[row.cells.length - 1];

                let nilai = 0;

                if (selected && selected.value === 'Memenuhi') {
                    nilai = bobot;
                }

                if (nilaiCell) {
                    nilaiCell.innerText = nilai;
                }

                total += nilai;
            });

            totalCell.innerText = total;
        }

        // Event perubahan pilihan jenis isi buku.
        document.querySelectorAll('input[name="jenis_isi"]').forEach(input => {
            input.addEventListener('change', updateJenisIsi);
        });

        // Event perubahan jawaban penilaian.
        document.querySelectorAll('#tabelPenilaian input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', updateTotal);
        });

        // Jalankan saat halaman pertama kali dibuka.
        updateJenisIsi();
    </script>

</body>
</html>
