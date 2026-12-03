<?php
session_start();

// KUNCI DARURAT (DEV ONLY)
// Hapus bagian ini ketika sistem sudah menggunakan autentikasi asli.
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'bintang';
    $_SESSION['role'] = 'reviewer';
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'reviewer') {
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   URL HALAMAN
   ========================================================= */
$self = htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8');

/* =========================================================
   SIMULASI DATA KARYA VIDEO MASUK (DUMMY)
   ========================================================= */
$daftar_karya = [
    1 => [
        'id' => 1,
        'jenis' => 'video',
        'judul' => 'Video Pembelajaran: Dasar Pemrograman Web',
        'pengusul' => 'Budi Santoso',
        'jurusan' => 'Teknik Informatika',
        'tanggal' => '2026-11-20',
        'link_karya' => '#',
        'jumlah_video' => 3,
        'durasi_total' => '15 Menit'
    ],
    3 => [
        'id' => 3,
        'jenis' => 'video',
        'judul' => 'Modul Praktikum Jaringan Komputer (Video)',
        'pengusul' => 'Rina',
        'jurusan' => 'Teknik Elektro',
        'tanggal' => '2026-11-18',
        'link_karya' => '#',
        'jumlah_video' => 5,
        'durasi_total' => '30 Menit'
    ],
];

/* =========================================================
   KRITERIA PENILAIAN VIDEO (SESUAI EXCEL)
   ========================================================= */
$kriteria_video = [
    'adm_rps' => [
        'label' => 'Berkas Administrasi & RPS',
        'items' => [
            [
                'id' => 'v1',
                'label' => 'Berkas Administrasi (Kelengkapan)',
                'bobot' => 2.5
            ],
            [
                'id' => 'v2',
                'label' => 'Kesesuaian dengan RPS/Silabus mata kuliah yang diajarkan di Polibatam',
                'bobot' => 2.5
            ],
        ]
    ],

    'jumlah_video' => [
        'label' => 'Jumlah Video',
        'items' => [
            [
                'id' => 'v3',
                'label' => 'Jumlah Video (Minimal 5 Video)',
                'bobot' => 40
            ],
        ]
    ],

    'aspek_video' => [
        'label' => 'Aspek Pembelajaran & Media',
        'items' => [
            [
                'id' => 'v4',
                'label' => 'Video diawali pernyataan tujuan pembelajaran atau keterkaitan dengan pembelajaran sebelumnya',
                'bobot' => 2.5
            ],
            [
                'id' => 'v5',
                'label' => 'Penyajian materi bersifat interaktif sehingga memotivasi mahasiswa untuk belajar mandiri',
                'bobot' => 2.5
            ],
            [
                'id' => 'v6',
                'label' => 'Susunan aktivitas dalam video mengarahkan mahasiswa untuk belajar secara runtut berdasarkan tahapan 5M (Mengamati, menanya, mengumpulkan informasi, mengasosiasi/mengolah, mengomunikasikan)',
                'bobot' => 2.5
            ],
            [
                'id' => 'v7',
                'label' => 'Secara umum media pembelajaran mempunyai kualitas visual (penampilan) dan suara (audio) baik',
                'bobot' => 30
            ],
            [
                'id' => 'v8',
                'label' => 'Jumlah variasi video yang digunakan (animasi, tutorial, presentasi dan Talk Show)',
                'bobot' => 2.5
            ],
        ]
    ],

    'durasi_video' => [
        'label' => 'Durasi Video (Pilih salah satu)',
        'items' => [
            [
                'id' => 'v9a',
                'label' => 'Durasi Video Pembelajaran',
                'bobot' => 15
            ],
            [
                'id' => 'v9b',
                'label' => 'Durasi Simulasi / Tutorial modul praktikum',
                'bobot' => 15
            ],
        ]
    ]
];

/* =========================================================
   SESSION PENILAIAN VIDEO
   Dipisahkan dari penilaian jenis karya lainnya.
   ========================================================= */
if (!isset($_SESSION['penilaian_video'])) {
    $_SESSION['penilaian_video'] = [];
}

$penilaian_video = $_SESSION['penilaian_video'];

/* =========================================================
   FORMAT TANGGAL INDONESIA
   ========================================================= */
function tglIndo(string $iso): string
{
    $bulan = [
        1 => 'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des'
    ];

    $ts = strtotime($iso);

    if ($ts === false) {
        return $iso;
    }

    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/* =========================================================
   HANDLE SUBMIT PENILAIAN
   ========================================================= */
$errors = [];
$show_alert = false;

if (isset($_POST['submit_penilaian'])) {

    $id = (int)($_POST['id'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $keputusan = $_POST['keputusan'] ?? '';

    // Pastikan karya tersedia
    if (!isset($daftar_karya[$id])) {
        $errors[] = 'Karya tidak ditemukan.';
    } else {

        /*
         * VALIDASI KRITERIA SELAIN DURASI
         * Setiap kriteria wajib memiliki skor 1 sampai 4.
         */
        foreach ($kriteria_video as $group) {
            foreach ($group['items'] as $item) {

                // Durasi diperiksa secara terpisah.
                if (in_array($item['id'], ['v9a', 'v9b'], true)) {
                    continue;
                }

                $field = 'skor_' . $item['id'];
                $val = $_POST[$field] ?? '';

                if (!in_array($val, ['1', '2', '3', '4'], true)) {
                    $errors[] = "Kriteria '{$item['label']}' wajib diberi skor 1-4.";
                }
            }
        }

        /*
         * VALIDASI DURASI VIDEO
         * Harus memilih tepat satu:
         * - v9a untuk video pembelajaran
         * - v9b untuk simulasi/tutorial praktikum
         *
         * Tidak boleh kosong dan tidak boleh memilih keduanya.
         */
        $v9a = $_POST['skor_v9a'] ?? '';
        $v9b = $_POST['skor_v9b'] ?? '';

        $valid_v9a = in_array($v9a, ['1', '2', '3', '4'], true);
        $valid_v9b = in_array($v9b, ['1', '2', '3', '4'], true);

        if ($valid_v9a === $valid_v9b) {
            $errors[] = 'Kriteria Durasi Video wajib memilih tepat satu jenis durasi.';
        }
    }

    // Validasi catatan
    if ($catatan === '') {
        $errors[] = 'Catatan untuk dosen wajib diisi.';
    }

    // Validasi keputusan akhir
    if (!in_array($keputusan, ['Layak', 'Revisi'], true)) {
        $errors[] = 'Keputusan akhir wajib dipilih.';
    }

    /* =====================================================
       PROSES PERHITUNGAN NILAI
       ===================================================== */
    if (empty($errors) && isset($daftar_karya[$id])) {

        $skor_detail = [];
        $nilai_reviewer1 = 0;

        // Ambil skor durasi yang dipilih
        $s_a = (int)($_POST['skor_v9a'] ?? 0);
        $s_b = (int)($_POST['skor_v9b'] ?? 0);

        foreach ($kriteria_video as $group) {
            foreach ($group['items'] as $item) {

                // Durasi dihitung satu kali saja.
                if (in_array($item['id'], ['v9a', 'v9b'], true)) {
                    continue;
                }

                $skor = (int)($_POST['skor_' . $item['id']] ?? 0);

                $skor_detail[$item['id']] = $skor;

                // Rumus: (Skor / 4) x Bobot
                $nilai_item = ($skor / 4) * $item['bobot'];

                $nilai_reviewer1 += $nilai_item;
            }
        }

        // Simpan kedua field durasi.
        // Salah satu akan bernilai 0 karena pilihan eksklusif.
        $skor_detail['v9a'] = $s_a;
        $skor_detail['v9b'] = $s_b;

        // Ambil satu skor durasi yang dipilih.
        $skor_durasi = ($s_a > 0) ? $s_a : $s_b;

        // Bobot durasi maksimal 15.
        $nilai_durasi = ($skor_durasi / 4) * 15;

        $nilai_reviewer1 += $nilai_durasi;

        // Bulatkan nilai reviewer 1.
        $nilai_reviewer1 = round($nilai_reviewer1, 2);

        /*
         * SIMULASI REVIEWER 2
         * Untuk sementara nilai reviewer 2 mengikuti reviewer 1.
         * Nanti dapat disesuaikan dengan data reviewer sebenarnya.
         */
        $nilai_reviewer2 = $nilai_reviewer1;

        // Hitung rata-rata
        $rata_rata = round(($nilai_reviewer1 + $nilai_reviewer2) / 2, 2);

        // Tentukan status kelulusan
        $status_kelulusan = 'TIDAK LULUS';

        if ($rata_rata >= 100) {
            $status_kelulusan = 'LULUS';
        } elseif ($rata_rata >= 75) {
            $status_kelulusan = 'LULUS DENGAN SYARAT';
        }

        // Simpan hasil penilaian ke session khusus video.
        $_SESSION['penilaian_video'][$id] = [
            'jenis' => 'video',
            'skor_detail' => $skor_detail,
            'nilai1' => $nilai_reviewer1,
            'nilai2' => $nilai_reviewer2,
            'rata' => $rata_rata,
            'status_kelulusan' => $status_kelulusan,
            'catatan' => $catatan,
            'keputusan' => $keputusan,
            'waktu' => date('Y-m-d H:i'),
        ];

        // Redirect setelah berhasil menyimpan.
        header("Location: " . $_SERVER['PHP_SELF'] . "?sukses=1");
        exit;
    }
}

// Alert sukses
if (isset($_GET['sukses'])) {
    $show_alert = true;
}

/* =========================================================
   ROUTING MODE
   ========================================================= */
$mode = 'daftar';

if (isset($_GET['id'])) {
    $mode = 'form';
}

$id_aktif = ($mode === 'form') ? (int)$_GET['id'] : 0;

$karya_aktif = (
    $mode === 'form' &&
    isset($daftar_karya[$id_aktif])
) ? $daftar_karya[$id_aktif] : null;

// Jika ID tidak ditemukan, kembali ke daftar.
if ($mode === 'form' && !$karya_aktif) {
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* =========================================================
   STATISTIK
   ========================================================= */
$total = count($daftar_karya);
$sudah = 0;

foreach ($daftar_karya as $k) {
    if (isset($_SESSION['penilaian_video'][$k['id']])) {
        $sudah++;
    }
}

$belum = $total - $sudah;

// Filter status
$filter_status = $_GET['filter'] ?? 'semua';

if (!in_array($filter_status, ['semua', 'belum', 'sudah'], true)) {
    $filter_status = 'semua';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $mode === 'form' ? 'Form Penilaian Video' : 'Daftar Karya Video'; ?>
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

            --blue: #1d4ed8;
            --blue-tint: #eff6ff;
        }

        body {
            background: #f8fafc;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            color: var(--ink);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        .serif {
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

        .sidebar-menu li {
            margin-bottom: 2px;
        }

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

        .content-area {
            padding: 32px;
        }

        /* PAGE HEAD */
        .page-head {
            margin-bottom: 24px;
        }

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

        .page-head .breadcrumb-item.active {
            color: var(--ink-soft);
        }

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
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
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

        .stat-card .icon.blue {
            background: var(--blue-tint);
            color: var(--blue);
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

        .filter-tabs a:hover {
            color: var(--ink);
        }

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
            box-shadow: 0 8px 24px -16px rgba(15, 23, 42, .25);
        }

        .karya-card.video {
            border-left-color: var(--blue);
        }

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

        .karya-card .meta strong {
            color: var(--ink);
        }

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

        .badge-jenis.video {
            background: var(--blue);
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
            background: var(--blue);
            color: #fff;
            border: 1px solid var(--blue);
            text-decoration: none;
            transition: background .2s, transform .15s;
            box-shadow: 0 8px 20px -12px rgba(29, 78, 216, .8);
        }

        .btn-buka:hover {
            background: #1e40af;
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
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 32px -18px rgba(15, 23, 42, .2);
        }

        /* INFO KARYA */
        .karya-info {
            border-radius: 10px;
            padding: 20px 22px;
            margin-bottom: 28px;
            border-left: 4px solid var(--blue);
            background: var(--blue-tint);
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

        .karya-info .karya-meta strong {
            color: var(--ink);
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
            border: 1px solid var(--blue);
            color: var(--blue);
            background: #fff;
            text-decoration: none;
            margin-top: 12px;
            transition: background .2s, color .2s;
        }

        .btn-lihat-karya:hover {
            background: var(--blue);
            color: #fff;
        }

        /* FORM SECTION */
        .form-section {
            margin-bottom: 28px;
        }

        .form-section:last-of-type {
            margin-bottom: 20px;
        }

        .form-section-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--blue);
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
            background: var(--blue);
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

        .form-control,
        .form-select {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: .65rem .9rem;
            font-size: .9rem;
            background-color: #fff;
            box-shadow: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(11, 59, 111, .1);
            background-color: #fff;
        }

        .form-control::placeholder {
            color: #94a3b8;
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

        .keputusan-item:hover {
            border-color: #cbd5e1;
        }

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
            box-shadow: 0 0 0 3px rgba(11, 59, 111, .08);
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

        .table-excel .bg-yellow {
            background: #fef08a;
            font-weight: 700;
            font-size: .8rem;
            text-align: center;
        }

        .table-excel .bobot {
            text-align: center;
            font-weight: 700;
            width: 60px;
        }

        .table-excel .pilihan {
            text-align: center;
            width: 250px;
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
            gap: 8px;
        }

        .radio-group label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2px;
            cursor: pointer;
            font-size: .8rem;
            border: 1px solid var(--line);
            padding: 6px 10px;
            border-radius: 6px;
            width: 40px;
            transition: all .2s;
        }

        .radio-group input[type="radio"] {
            display: none;
        }

        .radio-group label:has(input:checked) {
            background: var(--blue);
            color: #fff;
            border-color: var(--blue);
        }

        .radio-group label:hover {
            background: #f1f5f9;
        }

        .radio-group label:has(input:checked):hover {
            background: #1e40af;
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
            grid-template-columns: repeat(4, 1fr);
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
            line-height: 1;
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
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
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

        .alert-custom ul li {
            margin-bottom: 2px;
        }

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
            background: var(--blue);
            color: #fff;
            border: 1px solid var(--blue);
            border-radius: 8px;
            padding: .8rem 1.5rem;
            font-size: .9rem;
            font-weight: 600;
            transition: background .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 8px 20px -12px rgba(29, 78, 216, .8);
        }

        .btn-submit:hover {
            background: #1e40af;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 12px 24px -12px rgba(29, 78, 216, .9);
        }

        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
            }

            .sidebar.show {
                left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .content-area {
                padding: 20px;
            }

            .form-card {
                padding: 22px;
            }

            .keputusan-group {
                grid-template-columns: 1fr;
            }

            .hasil-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .table-excel {
                font-size: .75rem;
            }

            .radio-group {
                flex-wrap: wrap;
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

                <!-- =========================================
                     DAFTAR KARYA VIDEO
                     ========================================= -->

                <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                    <div>
                        <div class="eyebrow">Reviewer Panel</div>
                        <h3>Daftar Karya Video</h3>
                    </div>

                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="index.php" class="text-decoration-none" style="color:var(--ink-soft);">
                                    Home
                                </a>
                            </li>

                            <li class="breadcrumb-item">
                                <a href="<?php echo $self; ?>" class="text-decoration-none" style="color:var(--ink-soft);">
                                    Tugas Review
                                </a>
                            </li>

                            <li class="breadcrumb-item active" aria-current="page">
                                Video
                            </li>
                        </ol>
                    </nav>
                </div>

                <?php if ($show_alert): ?>
                    <div class="alert-custom success mb-4" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>
                            <strong>Penilaian berhasil dikirim!</strong>
                            Status karya telah diperbarui.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- STATISTIK -->
                <div class="row g-3 mb-4">

                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="icon blue">
                                <i class="bi bi-camera-video"></i>
                            </div>

                            <div>
                                <p class="num"><?php echo $total; ?></p>
                                <p class="label">Total Video</p>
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

                <!-- FILTER STATUS -->
                <div class="filter-tabs">

                    <a href="?filter=semua"
                       class="<?php echo $filter_status === 'semua' ? 'active' : ''; ?>">
                        Semua
                        <span class="count"><?php echo $total; ?></span>
                    </a>

                    <a href="?filter=belum"
                       class="<?php echo $filter_status === 'belum' ? 'active' : ''; ?>">
                        Belum Dinilai
                        <span class="count"><?php echo $belum; ?></span>
                    </a>

                    <a href="?filter=sudah"
                       class="<?php echo $filter_status === 'sudah' ? 'active' : ''; ?>">
                        Sudah Dinilai
                        <span class="count"><?php echo $sudah; ?></span>
                    </a>

                </div>

                <!-- LIST KARYA -->
                <?php
                $ada = false;

                foreach ($daftar_karya as $k):

                    $sudah_dinilai = isset($_SESSION['penilaian_video'][$k['id']]);

                    if ($filter_status === 'belum' && $sudah_dinilai) {
                        continue;
                    }

                    if ($filter_status === 'sudah' && !$sudah_dinilai) {
                        continue;
                    }

                    $ada = true;

                    $hasil = $_SESSION['penilaian_video'][$k['id']] ?? null;
                ?>

                    <div class="karya-card video">

                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                            <div style="flex:1;min-width:240px;">

                                <div class="d-flex align-items-center gap-2 flex-wrap">

                                    <span class="badge-jenis video">
                                        <i class="bi bi-camera-video"></i>
                                        Video
                                    </span>

                                    <?php if ($sudah_dinilai): ?>

                                        <span class="badge-status sudah">
                                            <i class="bi bi-check-circle-fill"></i>
                                            Sudah Dinilai
                                        </span>

                                    <?php else: ?>

                                        <span class="badge-status belum">
                                            <i class="bi bi-clock-fill"></i>
                                            Belum Dinilai
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <div class="judul">
                                    <?php echo htmlspecialchars($k['judul']); ?>
                                </div>

                                <p class="meta">

                                    Diajukan oleh:
                                    <strong><?php echo htmlspecialchars($k['pengusul']); ?></strong>

                                    &nbsp;·&nbsp;

                                    Jurusan:
                                    <strong><?php echo htmlspecialchars($k['jurusan']); ?></strong>

                                    <br>

                                    Tanggal Diajukan:
                                    <strong><?php echo tglIndo($k['tanggal']); ?></strong>

                                    &nbsp;·&nbsp;

                                    Jumlah Video:
                                    <strong><?php echo htmlspecialchars((string)$k['jumlah_video']); ?></strong>
                                    Video

                                    <?php if ($sudah_dinilai && $hasil): ?>

                                        <br>

                                        Status:
                                        <strong><?php echo htmlspecialchars($hasil['status_kelulusan']); ?></strong>

                                        &nbsp;·&nbsp;

                                        Rata-rata:
                                        <strong><?php echo htmlspecialchars((string)$hasil['rata']); ?></strong>

                                    <?php endif; ?>

                                </p>

                            </div>

                            <div class="d-flex gap-2 flex-wrap">

                                <?php if ($sudah_dinilai): ?>

                                    <a href="?id=<?php echo $k['id']; ?>" class="btn-buka success">
                                        <i class="bi bi-eye"></i>
                                        Lihat Hasil
                                    </a>

                                <?php else: ?>

                                    <a href="?id=<?php echo $k['id']; ?>" class="btn-buka">
                                        <i class="bi bi-box-arrow-in-right"></i>
                                        Buka & Nilai
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if (!$ada): ?>

                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <p>Tidak ada karya Video pada filter ini.</p>
                    </div>

                <?php endif; ?>

            <?php else: ?>

                <!-- =========================================
                     FORM / DETAIL VIDEO
                     ========================================= -->

                <?php
                $sudah_nilai = isset($_SESSION['penilaian_video'][$id_aktif]);
                ?>

                <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">

                    <div>
                        <div class="eyebrow">Reviewer Panel · Video</div>

                        <h3>
                            <?php echo $sudah_nilai ? 'Detail Penilaian Video' : 'Form Penilaian Video'; ?>
                        </h3>
                    </div>

                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">

                            <li class="breadcrumb-item">
                                <a href="index.php" class="text-decoration-none" style="color:var(--ink-soft);">
                                    Home
                                </a>
                            </li>

                            <li class="breadcrumb-item">
                                <a href="<?php echo $self; ?>" class="text-decoration-none" style="color:var(--ink-soft);">
                                    Daftar Video
                                </a>
                            </li>

                            <li class="breadcrumb-item active" aria-current="page">
                                <?php echo $sudah_nilai ? 'Hasil' : 'Beri Penilaian'; ?>
                            </li>

                        </ol>
                    </nav>

                </div>

                <div class="mb-4">
                    <a href="<?php echo $self; ?>" class="btn-back">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Daftar Video
                    </a>
                </div>

                <!-- ALERT VALIDASI -->
                <?php if (!empty($errors)): ?>

                    <div class="alert-custom danger mb-4" role="alert">

                        <i class="bi bi-exclamation-triangle-fill"></i>

                        <div>

                            <strong>Periksa kembali input Anda:</strong>

                            <ul class="mt-1">
                                <?php foreach ($errors as $e): ?>
                                    <li><?php echo htmlspecialchars($e); ?></li>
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

                                    <span class="badge-jenis video">
                                        <i class="bi bi-camera-video"></i>
                                        Video
                                    </span>

                                    <?php echo htmlspecialchars($karya_aktif['judul']); ?>

                                </h5>

                                <p class="karya-meta">

                                    Diajukan oleh:
                                    <strong><?php echo htmlspecialchars($karya_aktif['pengusul']); ?></strong>

                                    &nbsp;·&nbsp;

                                    Jurusan:
                                    <strong><?php echo htmlspecialchars($karya_aktif['jurusan']); ?></strong>

                                    <br>

                                    Tanggal Diajukan:
                                    <strong><?php echo tglIndo($karya_aktif['tanggal']); ?></strong>

                                </p>

                                <div class="detail-grid">

                                    <div class="detail-item">
                                        <div class="lbl">Jumlah Video</div>
                                        <div class="val">
                                            <i class="bi bi-collection-play"></i>
                                            <?php echo htmlspecialchars((string)$karya_aktif['jumlah_video']); ?>
                                            Video
                                        </div>
                                    </div>

                                    <div class="detail-item">
                                        <div class="lbl">Durasi Total</div>
                                        <div class="val">
                                            <i class="bi bi-clock"></i>
                                            <?php echo htmlspecialchars($karya_aktif['durasi_total']); ?>
                                        </div>
                                    </div>

                                    <div class="detail-item">
                                        <div class="lbl">Jenis Karya</div>
                                        <div class="val">
                                            <i class="bi bi-tag"></i>
                                            Video Pembelajaran
                                        </div>
                                    </div>

                                </div>

                                <a href="<?php echo htmlspecialchars($karya_aktif['link_karya']); ?>"
                                   class="btn-lihat-karya"
                                   target="_blank"
                                   rel="noopener">

                                    <i class="bi bi-box-arrow-up-right"></i>
                                    Tonton Video

                                </a>

                            </div>

                            <?php if ($sudah_nilai):

                                $h = $_SESSION['penilaian_video'][$id_aktif];

                            ?>

                                <!-- =================================
                                     HASIL PENILAIAN
                                     ================================= -->

                                <div class="hasil-card">

                                    <h6>
                                        <i class="bi bi-check-circle-fill"></i>
                                        Penilaian sudah dikirim pada
                                        <?php echo htmlspecialchars($h['waktu']); ?>
                                    </h6>

                                    <div class="hasil-grid">

                                        <div class="hasil-item">
                                            <div class="val">
                                                <?php echo htmlspecialchars((string)$h['nilai1']); ?>
                                            </div>
                                            <div class="lbl">Nilai Reviewer 1</div>
                                        </div>

                                        <div class="hasil-item">
                                            <div class="val">
                                                <?php echo htmlspecialchars((string)$h['nilai2']); ?>
                                            </div>
                                            <div class="lbl">Nilai Reviewer 2</div>
                                        </div>

                                        <div class="hasil-item">
                                            <div class="val">
                                                <?php echo htmlspecialchars((string)$h['rata']); ?>
                                            </div>
                                            <div class="lbl">Rata-rata</div>
                                        </div>

                                        <div class="hasil-item" style="background:#f0fdf4;border-color:#86efac;">

                                            <div class="val" style="color:#166534;">
                                                <?php echo htmlspecialchars($h['status_kelulusan']); ?>
                                            </div>

                                            <div class="lbl">Status Kelulusan</div>

                                        </div>

                                    </div>

                                </div>

                                <!-- CATATAN -->
                                <div class="form-section mt-4">

                                    <h6 class="form-section-title">
                                        <span class="num">2</span>
                                        Catatan untuk Dosen
                                    </h6>

                                    <div class="form-control"
                                         style="background:#f8fafc;min-height:100px;">

                                        <?php echo nl2br(htmlspecialchars($h['catatan'])); ?>

                                    </div>

                                </div>

                                <!-- KEPUTUSAN -->
                                <div class="form-section">

                                    <h6 class="form-section-title">
                                        <span class="num">3</span>
                                        Keputusan Akhir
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

                            <?php else: ?>

                                <!-- =================================
                                     FORM INPUT PENILAIAN
                                     ================================= -->

                                <form
                                    action="<?php echo $self; ?>?id=<?php echo $id_aktif; ?>"
                                    method="POST"
                                    novalidate
                                >

                                    <input type="hidden" name="id" value="<?php echo $id_aktif; ?>">

                                    <!-- INSTRUMEN -->
                                    <div class="form-section">

                                        <h6 class="form-section-title">
                                            <span class="num">1</span>
                                            Instrumen Penilaian Video (Skala 1-4)
                                        </h6>

                                        <div class="table-responsive">

                                            <table class="table-excel">

                                                <thead>
                                                    <tr>
                                                        <th style="text-align:left;width:40%;">
                                                            Kriteria Penilaian
                                                        </th>

                                                        <th style="width:10%;">
                                                            Bobot
                                                        </th>

                                                        <th style="width:40%;" colspan="4">
                                                            Pilihan Skor
                                                            (1=Kurang, 2=Cukup, 3=Baik, 4=Sangat Baik)
                                                        </th>

                                                        <th style="width:10%;">
                                                            Nilai
                                                        </th>
                                                    </tr>
                                                </thead>

                                                <tbody>

                                                    <!-- GROUP 1: ADMINISTRASI DAN RPS -->
                                                    <tr class="bg-group">
                                                        <td colspan="7">
                                                            Berkas Administrasi & Kesesuaian RPS
                                                        </td>
                                                    </tr>

                                                    <?php foreach ($kriteria_video['adm_rps']['items'] as $item): ?>

                                                        <?php
                                                        $field = 'skor_' . $item['id'];
                                                        $selected = $_POST[$field] ?? '';
                                                        $nilai_awal = in_array($selected, ['1', '2', '3', '4'], true)
                                                            ? round(((int)$selected / 4) * $item['bobot'], 2)
                                                            : 0;
                                                        ?>

                                                        <tr>

                                                            <td>
                                                                <?php echo htmlspecialchars($item['label']); ?>
                                                            </td>

                                                            <td class="bobot">
                                                                <?php echo $item['bobot']; ?>
                                                            </td>

                                                            <td class="pilihan" colspan="4">

                                                                <div class="radio-group">

                                                                    <?php for ($i = 1; $i <= 4; $i++): ?>

                                                                        <label>
                                                                            <input
                                                                                type="radio"
                                                                                name="<?php echo $field; ?>"
                                                                                value="<?php echo $i; ?>"
                                                                                <?php echo ((string)$selected === (string)$i) ? 'checked' : ''; ?>
                                                                                required
                                                                            >
                                                                            <?php echo $i; ?>
                                                                        </label>

                                                                    <?php endfor; ?>

                                                                </div>

                                                            </td>

                                                            <td class="nilai">
                                                                <?php echo $nilai_awal; ?>
                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>


                                                    <!-- GROUP 2: JUMLAH VIDEO -->
                                                    <tr class="bg-group">
                                                        <td colspan="7">
                                                            Jumlah Video
                                                        </td>
                                                    </tr>

                                                    <?php foreach ($kriteria_video['jumlah_video']['items'] as $item): ?>

                                                        <?php
                                                        $field = 'skor_' . $item['id'];
                                                        $selected = $_POST[$field] ?? '';
                                                        $nilai_awal = in_array($selected, ['1', '2', '3', '4'], true)
                                                            ? round(((int)$selected / 4) * $item['bobot'], 2)
                                                            : 0;
                                                        ?>

                                                        <tr>

                                                            <td>
                                                                <?php echo htmlspecialchars($item['label']); ?>
                                                            </td>

                                                            <td class="bobot">
                                                                <?php echo $item['bobot']; ?>
                                                            </td>

                                                            <td class="pilihan" colspan="4">

                                                                <div class="radio-group">

                                                                    <?php for ($i = 1; $i <= 4; $i++): ?>

                                                                        <label>
                                                                            <input
                                                                                type="radio"
                                                                                name="<?php echo $field; ?>"
                                                                                value="<?php echo $i; ?>"
                                                                                <?php echo ((string)$selected === (string)$i) ? 'checked' : ''; ?>
                                                                                required
                                                                            >
                                                                            <?php echo $i; ?>
                                                                        </label>

                                                                    <?php endfor; ?>

                                                                </div>

                                                            </td>

                                                            <td class="nilai">
                                                                <?php echo $nilai_awal; ?>
                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>


                                                    <!-- GROUP 3: ASPEK PEMBELAJARAN DAN MEDIA -->
                                                    <tr class="bg-group">
                                                        <td colspan="7">
                                                            Aspek Pembelajaran & Media
                                                        </td>
                                                    </tr>

                                                    <?php foreach ($kriteria_video['aspek_video']['items'] as $item): ?>

                                                        <?php
                                                        $field = 'skor_' . $item['id'];
                                                        $selected = $_POST[$field] ?? '';
                                                        $nilai_awal = in_array($selected, ['1', '2', '3', '4'], true)
                                                            ? round(((int)$selected / 4) * $item['bobot'], 2)
                                                            : 0;
                                                        ?>

                                                        <tr>

                                                            <td>
                                                                <?php echo htmlspecialchars($item['label']); ?>
                                                            </td>

                                                            <td class="bobot">
                                                                <?php echo $item['bobot']; ?>
                                                            </td>

                                                            <td class="pilihan" colspan="4">

                                                                <div class="radio-group">

                                                                    <?php for ($i = 1; $i <= 4; $i++): ?>

                                                                        <label>
                                                                            <input
                                                                                type="radio"
                                                                                name="<?php echo $field; ?>"
                                                                                value="<?php echo $i; ?>"
                                                                                <?php echo ((string)$selected === (string)$i) ? 'checked' : ''; ?>
                                                                                required
                                                                            >
                                                                            <?php echo $i; ?>
                                                                        </label>

                                                                    <?php endfor; ?>

                                                                </div>

                                                            </td>

                                                            <td class="nilai">
                                                                <?php echo $nilai_awal; ?>
                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>


                                                    <!-- GROUP 4: DURASI VIDEO -->
                                                    <tr class="bg-yellow">
                                                        <td colspan="7">
                                                            <i class="bi bi-info-circle"></i>
                                                            Pilih salah satu sesuai dengan jenis video
                                                        </td>
                                                    </tr>

                                                    <!-- DURASI V9A -->
                                                    <?php
                                                    $selected_v9a = $_POST['skor_v9a'] ?? '';

                                                    $nilai_v9a = in_array(
                                                        $selected_v9a,
                                                        ['1', '2', '3', '4'],
                                                        true
                                                    )
                                                        ? round(((int)$selected_v9a / 4) * 15, 2)
                                                        : 0;
                                                    ?>

                                                    <tr>

                                                        <td>
                                                            <?php echo htmlspecialchars($kriteria_video['durasi_video']['items'][0]['label']); ?>
                                                        </td>

                                                        <td class="bobot">
                                                            <?php echo $kriteria_video['durasi_video']['items'][0]['bobot']; ?>
                                                        </td>

                                                        <td class="pilihan" colspan="4">

                                                            <div class="radio-group">

                                                                <?php for ($i = 1; $i <= 4; $i++): ?>

                                                                    <label>
                                                                        <input
                                                                            type="radio"
                                                                            name="skor_v9a"
                                                                            value="<?php echo $i; ?>"
                                                                            class="radio-durasi"
                                                                            <?php echo ((string)$selected_v9a === (string)$i) ? 'checked' : ''; ?>
                                                                        >
                                                                        <?php echo $i; ?>
                                                                    </label>

                                                                <?php endfor; ?>

                                                            </div>

                                                        </td>

                                                        <td class="nilai">
                                                            <?php echo $nilai_v9a; ?>
                                                        </td>

                                                    </tr>


                                                    <!-- DURASI V9B -->
                                                    <?php
                                                    $selected_v9b = $_POST['skor_v9b'] ?? '';

                                                    $nilai_v9b = in_array(
                                                        $selected_v9b,
                                                        ['1', '2', '3', '4'],
                                                        true
                                                    )
                                                        ? round(((int)$selected_v9b / 4) * 15, 2)
                                                        : 0;
                                                    ?>

                                                    <tr>

                                                        <td>
                                                            <?php echo htmlspecialchars($kriteria_video['durasi_video']['items'][1]['label']); ?>
                                                        </td>

                                                        <td class="bobot">
                                                            <?php echo $kriteria_video['durasi_video']['items'][1]['bobot']; ?>
                                                        </td>

                                                        <td class="pilihan" colspan="4">

                                                            <div class="radio-group">

                                                                <?php for ($i = 1; $i <= 4; $i++): ?>

                                                                    <label>
                                                                        <input
                                                                            type="radio"
                                                                            name="skor_v9b"
                                                                            value="<?php echo $i; ?>"
                                                                            class="radio-durasi"
                                                                            <?php echo ((string)$selected_v9b === (string)$i) ? 'checked' : ''; ?>
                                                                        >
                                                                        <?php echo $i; ?>
                                                                    </label>

                                                                <?php endfor; ?>

                                                            </div>

                                                        </td>

                                                        <td class="nilai">
                                                            <?php echo $nilai_v9b; ?>
                                                        </td>

                                                    </tr>


                                                    <!-- TOTAL NILAI -->
                                                    <tr style="background:#e2e8f0;font-weight:bold;">

                                                        <td colspan="6" style="text-align:right;">
                                                            TOTAL NILAI (REVIEWER 1)
                                                        </td>

                                                        <td class="nilai"
                                                            id="totalNilai"
                                                            style="background:#cbd5e1;font-size:1.1rem;">

                                                            <?php
                                                            $total_nilai = 0;

                                                            foreach ($kriteria_video as $group) {
                                                                foreach ($group['items'] as $item) {

                                                                    if (in_array($item['id'], ['v9a', 'v9b'], true)) {
                                                                        continue;
                                                                    }

                                                                    $skor = $_POST['skor_' . $item['id']] ?? '';

                                                                    if (in_array($skor, ['1', '2', '3', '4'], true)) {
                                                                        $total_nilai += ((int)$skor / 4) * $item['bobot'];
                                                                    }
                                                                }
                                                            }

                                                            // Tambahkan hanya satu nilai durasi.
                                                            if (in_array($selected_v9a, ['1', '2', '3', '4'], true)) {
                                                                $total_nilai += $nilai_v9a;
                                                            } elseif (in_array($selected_v9b, ['1', '2', '3', '4'], true)) {
                                                                $total_nilai += $nilai_v9b;
                                                            }

                                                            echo round($total_nilai, 2);
                                                            ?>

                                                        </td>

                                                    </tr>

                                                </tbody>

                                            </table>

                                        </div>

                                        <small class="text-muted d-block mt-2">
                                            <i class="bi bi-info-circle"></i>
                                            Nilai dihitung otomatis berdasarkan Skor x Bobot.
                                            Skala penilaian 1-4.
                                        </small>

                                    </div>


                                    <!-- CATATAN UNTUK DOSEN -->
                                    <div class="form-section">

                                        <h6 class="form-section-title">
                                            <span class="num">2</span>
                                            Catatan untuk Dosen
                                        </h6>

                                        <textarea
                                            class="form-control"
                                            name="catatan"
                                            rows="4"
                                            required
                                            placeholder="Tulis masukan, saran perbaikan, atau pujian..."
                                        ><?php echo htmlspecialchars($_POST['catatan'] ?? ''); ?></textarea>

                                    </div>


                                    <!-- KEPUTUSAN AKHIR -->
                                    <div class="form-section">

                                        <h6 class="form-section-title">
                                            <span class="num">3</span>
                                            Keputusan Akhir
                                        </h6>

                                        <div class="keputusan-group">

                                            <label class="keputusan-item is-layak">

                                                <input
                                                    type="radio"
                                                    name="keputusan"
                                                    value="Layak"
                                                    <?php echo (($_POST['keputusan'] ?? '') === 'Layak') ? 'checked' : ''; ?>
                                                    required
                                                >

                                                <div class="icon">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </div>

                                                <div>
                                                    <p class="title">Layak</p>
                                                    <p class="desc">
                                                        Diteruskan ke P4M untuk dipublikasikan.
                                                    </p>
                                                </div>

                                            </label>


                                            <label class="keputusan-item is-revisi">

                                                <input
                                                    type="radio"
                                                    name="keputusan"
                                                    value="Revisi"
                                                    <?php echo (($_POST['keputusan'] ?? '') === 'Revisi') ? 'checked' : ''; ?>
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


                                    <!-- TOMBOL SUBMIT -->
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


    <!-- BOOTSTRAP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle Sidebar
        document.getElementById('toggleSidebar')?.addEventListener('click', function () {
            document.getElementById('sidebar')?.classList.toggle('show');
        });


        // ==========================================
        // KALKULASI OTOMATIS NILAI
        // ==========================================

        const tabelPenilaian = document.querySelector('.table-excel');

        if (tabelPenilaian) {

            const radios = tabelPenilaian.querySelectorAll('input[type="radio"]');

            radios.forEach(radio => {

                radio.addEventListener('change', function () {

                    const tr = this.closest('tr');

                    if (!tr) {
                        return;
                    }

                    // Jika yang dipilih adalah kriteria durasi,
                    // kosongkan pilihan durasi lainnya.
                    if (
                        this.name === 'skor_v9a' ||
                        this.name === 'skor_v9b'
                    ) {

                        const otherName = this.name === 'skor_v9a'
                            ? 'skor_v9b'
                            : 'skor_v9a';

                        document.querySelectorAll(
                            `input[name="${otherName}"]`
                        ).forEach(el => {

                            el.checked = false;

                            const otherRow = el.closest('tr');

                            if (otherRow) {
                                const otherNilai = otherRow.querySelector('.nilai');

                                if (otherNilai) {
                                    otherNilai.innerText = '0';
                                }
                            }

                        });

                    }


                    // Ambil bobot dari baris yang dipilih.
                    const bobotText = tr.cells[1].innerText;
                    const bobot = parseFloat(bobotText) || 0;
                    const skor = parseInt(this.value) || 0;

                    // Hitung nilai kriteria.
                    const nilai = (skor / 4) * bobot;

                    const nilaiCell = tr.querySelector('.nilai');

                    if (nilaiCell) {
                        nilaiCell.innerText = Math.round(nilai * 100) / 100;
                    }


                    // Hitung ulang total seluruh kriteria.
                    let total = 0;

                    tabelPenilaian.querySelectorAll('tbody tr').forEach(row => {

                        // Abaikan baris judul kelompok dan informasi durasi.
                        if (
                            row.classList.contains('bg-group') ||
                            row.classList.contains('bg-yellow')
                        ) {
                            return;
                        }

                        // Abaikan baris total.
                        if (row.id === 'barisTotal') {
                            return;
                        }

                        const nilaiRow = row.querySelector('.nilai');

                        if (!nilaiRow) {
                            return;
                        }

                        const nilaiBaris = parseFloat(nilaiRow.innerText) || 0;

                        total += nilaiBaris;

                    });


                    // Perbarui total nilai.
                    const totalCell = document.getElementById('totalNilai');

                    if (totalCell) {
                        totalCell.innerText = Math.round(total * 100) / 100;
                    }

                });

            });

        }
    </script>

</body>
</html>