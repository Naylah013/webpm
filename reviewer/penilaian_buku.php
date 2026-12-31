<?php
/*
 * reviewer/penilaian_buku.php
 * Instrumen Penilaian Buku 2026.
 *
 * Perhitungan:
 * - Admin menilai KATEGORI KELENGKAPAN NASKAH (bobot maks 35) via admin/verifikasi_buku.php.
 * - Reviewer menilai kategori berikutnya (bobot maks 65).
 * - Nilai Akhir = (Total Skor Admin + Total Skor Reviewer) /
 *                 (Total Bobot Admin + Total Bobot Reviewer yang Dinilai) × 100
 * - Memenuhi = reviewer memilih nilai dropdown 0..bobot.
 * - Tidak memenuhi = 0, bobot tetap di penyebut.
 * - Tidak masuk kategori penilaian = bobot dikeluarkan.
 * - Belum ada pilihan = nilai 0.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../koneksi.php';

$idReviewer = (int)($_SESSION['id_reviewer'] ?? 0);

if (
    empty($_SESSION['login']) ||
    ($_SESSION['role'] ?? '') !== 'reviewer' ||
    $idReviewer <= 0
) {
    header('Location: ../login.php');
    exit;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia.');
}

mysqli_set_charset($koneksi, 'utf8mb4');

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function tglIndo($v): string
{
    if (!$v) return '-';

    $ts = strtotime((string)$v);
    if (!$ts) return e($v);

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    return date('d', $ts) . ' ' .
        $bulan[(int)date('n', $ts)] . ' ' .
        date('Y', $ts);
}

function normalisasiJenisBuku($jenis): string
{
    $s = strtolower(trim((string)$jenis));
    $s = str_replace(['_', '-', '/'], ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);

    if (in_array($s, ['isi buku', 'bahan ajar', 'buku ajar', 'ajar'], true)) {
        return 'isi_buku';
    }

    if (in_array($s, [
        'pedoman panduan',
        'pedoman',
        'panduan',
        'buku pedoman',
        'buku panduan'
    ], true)) {
        return 'pedoman_panduan';
    }

    return '';
}

function labelJenisBuku($jenis): string
{
    return $jenis === 'isi_buku'
        ? 'Bahan Ajar'
        : ($jenis === 'pedoman_panduan'
            ? 'Pedoman/Panduan'
            : 'Jenis buku belum ditentukan');
}

function kategoriKelulusan(float $nilai): string
{
    if ($nilai >= 100) return 'LULUS';
    if ($nilai >= 75) return 'LULUS DENGAN SYARAT';
    return 'TIDAK LULUS';
}

function kelompokAktif(array $kriteria, string $jenis): array
{
    $out = [];

    foreach ($kriteria as $key => $group) {
        if (
            in_array($key, ['isi_buku', 'pedoman_panduan'], true) &&
            $key !== $jenis
        ) {
            continue;
        }

        $out[$key] = $group;
    }

    return $out;
}

/**
 * Hitung nilai akhir gabungan Admin + Reviewer.
 *
 * @param array $detailReviewer  detail kriteria reviewer (status, bobot, skor)
 * @param float $skorAdmin       total skor admin dari verifikasi_detail_admin_buku
 * @param float $bobotAdmin      total bobot admin (35)
 * @return float
 */
function hitungNilaiAkhir(array $detailReviewer, float $skorAdmin = 0.0, float $bobotAdmin = 0.0): float
{
    $totalSkor = $skorAdmin;
    $totalBobotDinilai = $bobotAdmin;

    foreach ($detailReviewer as $item) {
        $status = $item['status'];
        $bobot = (float)$item['bobot'];
        $skor = (float)$item['skor'];

        if ($status === 'Tidak masuk kategori penilaian') {
            continue;
        }

        if ($status === '' || $status === null) {
            continue;
        }

        $totalBobotDinilai += $bobot;

        if ($status === 'Memenuhi') {
            $totalSkor += $skor;
        }
        /* Tidak memenuhi -> skor 0, bobot tetap dihitung di penyebut. */
    }

    if ($totalBobotDinilai <= 0) {
        return 0;
    }

    return round(($totalSkor / $totalBobotDinilai) * 100, 2);
}

/* Instrumen Penilaian Buku 2026 */
$kriteria_buku = [
    'kelengkapan_naskah' => [
        'label' => 'KATEGORI KELENGKAPAN NASKAH',
        'items' => [
            ['id' => 'k0', 'label' => 'Berkas Administrasi', 'bobot' => 5],
            ['id' => 'k1', 'label' => 'Naskah buku menjadi sumber pembelajaran di Polibatam atau naskah buku yang didasarkan pada data dan informasi hasil penelitian yang dilakukan oleh pengusul', 'bobot' => 10],
            ['id' => 'k2', 'label' => 'Judul buku yang diajukan belum pernah memperoleh insentif sejenis', 'bobot' => 5],
            ['id' => 'k3', 'label' => 'Jika naskah buku berupa revisi buku yang sudah terbit, maka harus memiliki persentase perbedaan minimal 50% dari buku sebelumnya, dan judul buku harus berbeda juga dari sebelumnya', 'bobot' => 3],
            ['id' => 'k4', 'label' => 'Naskah bukan merupakan hasil terjemahan atau saduran', 'bobot' => 1],
            ['id' => 'k5', 'label' => 'Naskah bebas dari plagiarisme (maksimal 20% kemiripan)', 'bobot' => 10],
            ['id' => 'k6', 'label' => 'Jumlah halaman naskah minimal 50 dan maksimal 200', 'bobot' => 1],
        ]
    ],

    'naskah_lengkap' => [
        'label' => 'NASKAH LENGKAP',
        'items' => [
            ['id' => 'n2', 'label' => 'Prakata', 'bobot' => 1],
            ['id' => 'n3', 'label' => 'Daftar isi', 'bobot' => 1],
            ['id' => 'n4', 'label' => 'Daftar Gambar (Jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'n5', 'label' => 'Daftar Tabel (Jika ada)', 'bobot' => 1, 'optional' => true],
        ]
    ],

    'isi_buku' => [
        'label' => 'ISI BUKU SEBAGAI BAHAN AJAR',
        'items' => [
            ['id' => 'i1', 'label' => 'Sesuai dengan keilmuan Program Studi/Jurusan (judul/topik sesuai dengan kepakaran)', 'bobot' => 25],
            ['id' => 'i2', 'label' => 'Sitasi sesuai dengan keilmuan (>75%) dan kekinian (5 tahun terakhir)', 'bobot' => 20],
            ['id' => 'i3', 'label' => 'Kesesuaian dengan RPS/Silabus (untuk bahan ajar mata kuliah tertentu)', 'bobot' => 5],
        ]
    ],

    'pedoman_panduan' => [
        'label' => 'ISI BUKU SEBAGAI PEDOMAN/PANDUAN',
        'items' => [
            ['id' => 'p1', 'label' => 'Sesuai dengan kegiatan yang menggunakan pedoman/panduan yang dihasilkan (contoh: Buku Panduan PBL, Buku Panduan Kurikulum, Buku Panduan Magang, dll.)', 'bobot' => 35],
            ['id' => 'p2', 'label' => 'Sitasi sesuai dengan regulasi dan kekinian (5 tahun terakhir)', 'bobot' => 15],
        ]
    ],

    'pelengkap' => [
        'label' => 'BAGIAN PELENGKAP',
        'items' => [
            ['id' => 'pl1', 'label' => 'Daftar Pustaka (minimal 10 referensi khusus bahan ajar)', 'bobot' => 5],
            ['id' => 'pl2', 'label' => 'Glosarium (Jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'pl3', 'label' => 'Indeks (Jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'pl4', 'label' => 'Lampiran (Jika ada)', 'bobot' => 1, 'optional' => true],
            ['id' => 'pl5', 'label' => 'Biodata narasi + foto penulis (Wajib)', 'bobot' => 1],
            ['id' => 'pl6', 'label' => 'Sinopsis (Wajib, maksimal 120 kata)', 'bobot' => 1],
        ]
    ],
];

/* Daftar pengajuan yang ditugaskan kepada reviewer. */
$sqlDaftar = "
    SELECT
        p.id_pengajuan,
        p.nama_pengusul,
        p.nidn_pengusul,
        p.judul_naskah,
        p.file_naskah,
        p.tanggal_pengajuan,
        p.lampiran_a_json,
        v.id_verifikasi,
        v.status_verifikasi,
        v.catatan_admin,
        v.tanggal_verifikasi
    FROM pengajuan_buku_isbn p
    INNER JOIN penugasan_reviewer_buku pr
        ON pr.id_pengajuan = p.id_pengajuan
        AND pr.id_reviewer = ?
        AND pr.status_penugasan <> 'Dibatalkan'
    INNER JOIN (
        SELECT id_pengajuan, MAX(id_verifikasi) AS id_verifikasi_terbaru
        FROM verifikasi_buku_isbn
        GROUP BY id_pengajuan
    ) vt ON vt.id_pengajuan = p.id_pengajuan
    INNER JOIN verifikasi_buku_isbn v
        ON v.id_verifikasi = vt.id_verifikasi_terbaru
    WHERE v.status_verifikasi = 'diterima'
    ORDER BY p.tanggal_pengajuan DESC, p.id_pengajuan DESC
";

$stmtDaftar = $koneksi->prepare($sqlDaftar);

if (!$stmtDaftar) {
    die('Gagal menyiapkan daftar pengajuan: ' . e($koneksi->error));
}

$stmtDaftar->bind_param('i', $idReviewer);
$stmtDaftar->execute();

$resultDaftar = $stmtDaftar->get_result();
$daftar_karya = [];

while ($row = $resultDaftar->fetch_assoc()) {
    $lampiran = json_decode((string)($row['lampiran_a_json'] ?? ''), true);
    $jenisRaw = is_array($lampiran) ? ($lampiran['jenis_buku'] ?? '') : '';
    $jenis = normalisasiJenisBuku($jenisRaw);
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
        'jenis_isi' => $jenis,
        'jenis_raw' => $jenisRaw,
        'jenis_label' => labelJenisBuku($jenis)
    ];
}

$stmtDaftar->close();

$TAHAP_REVIEWER = 1;
$penilaianDb = [];

/* Mengambil hasil penilaian utama. */
$sqlHasil = "
    SELECT
        id_penilaian,
        id_pengajuan,
        jenis_isi,
        nilai_reviewer,
        catatan_reviewer,
        keputusan,
        status_penilaian,
        tanggal_penilaian
    FROM penilaian_buku
    WHERE tahap_reviewer = ?
        AND id_reviewer = ?
    ORDER BY id_penilaian DESC
";

$stmtHasil = $koneksi->prepare($sqlHasil);

if (!$stmtHasil) {
    die('Gagal menyiapkan query penilaian: ' . e($koneksi->error));
}

$stmtHasil->bind_param('ii', $TAHAP_REVIEWER, $idReviewer);
$stmtHasil->execute();

$res = $stmtHasil->get_result();

while ($r = $res->fetch_assoc()) {
    $pid = (int)$r['id_pengajuan'];

    if (isset($penilaianDb[$pid])) continue;

    $penilaianDb[$pid] = [
        'id_penilaian' => (int)$r['id_penilaian'],
        'jenis_isi' => $daftar_karya[$pid]['jenis_isi'] ?? $r['jenis_isi'],
        'skor_detail' => [],
        'nilai1' => (float)$r['nilai_reviewer'],
        'catatan' => $r['catatan_reviewer'],
        'keputusan' => $r['keputusan'],
        'waktu' => $r['tanggal_penilaian'],
        'status_penilaian' => $r['status_penilaian']
    ];
}

$stmtHasil->close();

/* Mengambil detail penilaian tanpa kolom nilai_reviewer. */
$sqlDetail = "
    SELECT
        p.id_pengajuan,
        d.kode_kriteria,
        d.hasil_penilaian,
        d.skor
    FROM penilaian_buku p
    INNER JOIN detail_penilaian_buku d
        ON d.id_penilaian = p.id_penilaian
    WHERE p.tahap_reviewer = ?
        AND p.id_reviewer = ?
";

$stmtDetail = $koneksi->prepare($sqlDetail);

if (!$stmtDetail) {
    die('Gagal menyiapkan detail penilaian: ' . e($koneksi->error));
}

$stmtDetail->bind_param('ii', $TAHAP_REVIEWER, $idReviewer);
$stmtDetail->execute();

$rd = $stmtDetail->get_result();

while ($r = $rd->fetch_assoc()) {
    $pid = (int)$r['id_pengajuan'];

    if (isset($penilaianDb[$pid])) {
        $penilaianDb[$pid]['skor_detail'][$r['kode_kriteria']] = [
            'status' => $r['hasil_penilaian'],
            'skor' => (float)$r['skor']
        ];
    }
}

$stmtDetail->close();

/**
 * Ambil ringkasan penilaian Admin untuk satu id_pengajuan.
 * Mengembalikan: total_skor, total_bobot, jumlah_kriteria, lengkap (bool)
 *
 * Catatan: tabel verifikasi_detail_admin_buku tidak memiliki kolom `id`,
 * sehingga ORDER BY memakai `kode_kriteria` (aman) dan query dibungkus try/catch.
 */
function ambilRingkasanAdmin(mysqli $koneksi, int $idPengajuan): array
{
    $hasil = [
        'total_skor' => 0.0,
        'total_bobot' => 0.0,
        'jumlah_kriteria' => 0,
        'lengkap' => false,
        'detail' => []
    ];

    if ($idPengajuan <= 0) {
        return $hasil;
    }

    $sql = "
        SELECT
            kode_kriteria,
            nama_kriteria,
            bobot,
            hasil_penilaian,
            skor
        FROM verifikasi_detail_admin_buku
        WHERE id_pengajuan = ?
        ORDER BY kode_kriteria ASC
    ";

    try {
        $stmt = $koneksi->prepare($sql);

        if (!$stmt) {
            return $hasil;
        }

        $stmt->bind_param('i', $idPengajuan);

        if (!$stmt->execute()) {
            $stmt->close();
            return $hasil;
        }

        $res = $stmt->get_result();

        while ($r = $res->fetch_assoc()) {
            $bobot = (float)$r['bobot'];
            $skor = (float)$r['skor'];

            $hasil['total_bobot'] += $bobot;
            $hasil['total_skor'] += $skor;
            $hasil['jumlah_kriteria']++;
            $hasil['detail'][] = [
                'kode' => $r['kode_kriteria'],
                'nama' => $r['nama_kriteria'],
                'bobot' => $bobot,
                'status' => $r['hasil_penilaian'],
                'skor' => $skor
            ];
        }

        $stmt->close();

        /* Admin dinilai lengkap jika 7 kriteria sudah ada. */
        $hasil['lengkap'] = ($hasil['jumlah_kriteria'] >= 7);
    } catch (Throwable $ex) {
        /* Jika query gagal, kembalikan ringkasan kosong (tidak fatal). */
        return $hasil;
    }

    return $hasil;
}

$errors = [];
$showAlert = ($_GET['sukses'] ?? '') === '1';

/* Proses penyimpanan penilaian. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_penilaian'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    $catatan = trim($_POST['catatan'] ?? '');
    $keputusan = $_POST['keputusan'] ?? '';
    $jenisIsi = $daftar_karya[$id]['jenis_isi'] ?? '';

    if (!$id || !isset($daftar_karya[$id])) {
        $errors[] = 'Pengajuan tidak ditemukan atau belum lolos verifikasi.';
    }

    if (!in_array($jenisIsi, ['isi_buku', 'pedoman_panduan'], true)) {
        $errors[] = 'Jenis buku pada data pengajuan dosen belum terbaca.';
    }

    if ($catatan === '') {
        $errors[] = 'Catatan untuk dosen wajib diisi.';
    }

    $pilihanKeputusan = [
        'Direkomendasikan',
        'Direkomendasikan dengan revisi',
        'Tidak direkomendasikan'
    ];

    if (!in_array($keputusan, $pilihanKeputusan, true)) {
        $errors[] = 'Keputusan akhir reviewer wajib dipilih.';
    }

    $pilihanStatus = [
        'Memenuhi',
        'Tidak memenuhi',
        'Tidak masuk kategori penilaian'
    ];

    $detailUntukSimpan = [];

    if (
        $id &&
        isset($daftar_karya[$id]) &&
        in_array($jenisIsi, ['isi_buku', 'pedoman_panduan'], true)
    ) {
        /* Kategori kelengkapan_naskah TIDAK diisi reviewer (sudah dinilai Admin). */
        $kriteriaReviewer = $kriteria_buku;
        unset($kriteriaReviewer['kelengkapan_naskah']);

        foreach (kelompokAktif($kriteriaReviewer, $jenisIsi) as $group) {
            foreach ($group['items'] as $item) {
                $field = 'status_' . $item['id'];
                $status = trim($_POST[$field] ?? '');
                $bobot = (int)$item['bobot'];

                if (!in_array($status, $pilihanStatus, true)) {
                    $errors[] = "Status untuk kriteria '{$item['label']}' wajib dipilih.";
                    continue;
                }

                $skor = 0;

                if ($status === 'Memenuhi') {
                    $fieldSkor = 'skor_' . $item['id'];
                    $rawSkor = $_POST[$fieldSkor] ?? '';

                    if ($rawSkor === '' || !is_numeric($rawSkor)) {
                        $errors[] = "Nilai berbobot untuk kriteria '{$item['label']}' wajib dipilih (0 sampai {$bobot}).";
                    } else {
                        $nilai = (float)$rawSkor;

                        if ($nilai < 0 || $nilai > $bobot) {
                            $errors[] = "Nilai berbobot untuk kriteria '{$item['label']}' harus di antara 0 dan {$bobot}.";
                        } else {
                            $skor = $nilai;
                        }
                    }
                }

                $detailUntukSimpan[] = [
                    'kode' => $item['id'],
                    'nama' => $item['label'],
                    'bobot' => $bobot,
                    'status' => $status,
                    'skor' => $skor
                ];
            }
        }
    }

    /* Ambil nilai Admin dari database untuk perhitungan akhir. */
    $ringkasanAdmin = $id ? ambilRingkasanAdmin($koneksi, $id) : [
        'total_skor' => 0.0,
        'total_bobot' => 0.0,
        'jumlah_kriteria' => 0,
        'lengkap' => false,
        'detail' => []
    ];

    if ($id && !$ringkasanAdmin['lengkap']) {
        $errors[] = 'Data penilaian Admin untuk pengajuan ini belum lengkap. Nilai akhir belum dapat dihitung.';
    }

    $nilaiReviewer = hitungNilaiAkhir(
        $detailUntukSimpan,
        $ringkasanAdmin['total_skor'],
        $ringkasanAdmin['total_bobot']
    );

    if (empty($errors)) {
        try {
            $koneksi->begin_transaction();

            $stmtCari = $koneksi->prepare("
                SELECT id_penilaian
                FROM penilaian_buku
                WHERE id_pengajuan = ?
                    AND id_reviewer = ?
                    AND tahap_reviewer = ?
                LIMIT 1
            ");

            if (!$stmtCari) {
                throw new Exception('Gagal memeriksa penilaian sebelumnya: ' . $koneksi->error);
            }

            $stmtCari->bind_param('iii', $id, $idReviewer, $TAHAP_REVIEWER);
            $stmtCari->execute();

            $existing = $stmtCari->get_result()->fetch_assoc();
            $stmtCari->close();

            if ($existing) {
                $idPenilaian = (int)$existing['id_penilaian'];

                $stmtSimpan = $koneksi->prepare("
                    UPDATE penilaian_buku
                    SET
                        jenis_isi = ?,
                        nilai_reviewer = ?,
                        catatan_reviewer = ?,
                        keputusan = ?,
                        status_penilaian = 'dikirim',
                        tanggal_penilaian = NOW()
                    WHERE id_penilaian = ?
                        AND id_reviewer = ?
                ");

                if (!$stmtSimpan) {
                    throw new Exception('Gagal menyiapkan pembaruan: ' . $koneksi->error);
                }

                $stmtSimpan->bind_param(
                    'sdssii',
                    $jenisIsi,
                    $nilaiReviewer,
                    $catatan,
                    $keputusan,
                    $idPenilaian,
                    $idReviewer
                );
            } else {
                $stmtSimpan = $koneksi->prepare("
                    INSERT INTO penilaian_buku (
                        id_pengajuan,
                        id_reviewer,
                        tahap_reviewer,
                        jenis_isi,
                        nilai_reviewer,
                        catatan_reviewer,
                        keputusan,
                        status_penilaian,
                        tanggal_penilaian
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'dikirim', NOW())
                ");

                if (!$stmtSimpan) {
                    throw new Exception('Gagal menyiapkan penyimpanan: ' . $koneksi->error);
                }

                $stmtSimpan->bind_param(
                    'iiisdss',
                    $id,
                    $idReviewer,
                    $TAHAP_REVIEWER,
                    $jenisIsi,
                    $nilaiReviewer,
                    $catatan,
                    $keputusan
                );
            }

            if (!$stmtSimpan->execute()) {
                throw new Exception('Gagal menyimpan penilaian: ' . $stmtSimpan->error);
            }

            if (!$existing) {
                $idPenilaian = (int)$koneksi->insert_id;
            }

            $stmtSimpan->close();

            $stmtHapus = $koneksi->prepare("
                DELETE FROM detail_penilaian_buku
                WHERE id_penilaian = ?
            ");

            if (!$stmtHapus) {
                throw new Exception('Gagal menyiapkan penghapusan detail: ' . $koneksi->error);
            }

            $stmtHapus->bind_param('i', $idPenilaian);

            if (!$stmtHapus->execute()) {
                throw new Exception('Gagal menghapus detail lama: ' . $stmtHapus->error);
            }

            $stmtHapus->close();

            $stmtDS = $koneksi->prepare("
                INSERT INTO detail_penilaian_buku (
                    id_penilaian,
                    kode_kriteria,
                    nama_kriteria,
                    bobot,
                    hasil_penilaian,
                    skor
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            if (!$stmtDS) {
                throw new Exception('Gagal menyiapkan detail: ' . $koneksi->error);
            }

            foreach ($detailUntukSimpan as $d) {
                $kode = $d['kode'];
                $nama = $d['nama'];
                $bobot = $d['bobot'];
                $status = $d['status'];
                $skor = $d['skor'];

                $stmtDS->bind_param(
                    'issisd',
                    $idPenilaian,
                    $kode,
                    $nama,
                    $bobot,
                    $status,
                    $skor
                );

                if (!$stmtDS->execute()) {
                    throw new Exception('Gagal menyimpan detail kriteria: ' . $stmtDS->error);
                }
            }

            $stmtDS->close();

            $stmtTugas = $koneksi->prepare("
                UPDATE penugasan_reviewer_buku
                SET status_penugasan = 'Selesai'
                WHERE id_pengajuan = ?
                    AND id_reviewer = ?
                    AND status_penugasan <> 'Dibatalkan'
            ");

            if (!$stmtTugas) {
                throw new Exception('Gagal menyiapkan status penugasan: ' . $koneksi->error);
            }

            $stmtTugas->bind_param('ii', $id, $idReviewer);

            if (!$stmtTugas->execute()) {
                throw new Exception('Gagal memperbarui status penugasan: ' . $stmtTugas->error);
            }

            $stmtTugas->close();

            $koneksi->commit();

            /* Redirect relatif, tidak membuat alamat localhost di dalam pesan. */
            header('Location: penilaian_buku.php?id=' . $id . '&sukses=1');
            exit;

        } catch (Throwable $ex) {
            $koneksi->rollback();
            $errors[] = 'Penilaian belum berhasil disimpan. ' . $ex->getMessage();
        }
    }
}

/* Mode halaman dan data aktif. */
$mode = isset($_GET['id']) ? 'form' : 'daftar';
$idAktif = $mode === 'form' ? (int)$_GET['id'] : 0;

$karyaAktif = $mode === 'form'
    ? ($daftar_karya[$idAktif] ?? null)
    : null;

if ($mode === 'form' && !$karyaAktif) {
    header('Location: penilaian_buku.php');
    exit;
}

$filterStatus = $_GET['filter'] ?? 'semua';

if (!in_array($filterStatus, ['semua', 'belum', 'sudah'], true)) {
    $filterStatus = 'semua';
}

$total = count($daftar_karya);
$sudah = 0;

foreach ($daftar_karya as $k) {
    if (isset($penilaianDb[$k['id']])) $sudah++;
}

$belum = $total - $sudah;

$sudahDinilaiAktif = $mode === 'form' && isset($penilaianDb[$idAktif]);
$hasilAktif = $sudahDinilaiAktif ? $penilaianDb[$idAktif] : null;

/* Ringkasan Admin untuk pengajuan aktif (mode form). */
$ringkasanAdminAktif = ($mode === 'form' && $idAktif > 0)
    ? ambilRingkasanAdmin($koneksi, $idAktif)
    : [
        'total_skor' => 0.0,
        'total_bobot' => 0.0,
        'jumlah_kriteria' => 0,
        'lengkap' => false,
        'detail' => []
    ];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= $mode === 'form' ? 'Form Penilaian Buku' : 'Daftar Karya Buku' ?>
        — P4M Polibatam
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #0f172a;
            --soft: #475569;
            --line: #e2e8f0;
            --brand: #0b3b6f;
            --teal: #0f766e;
            --tint: #ecfdf5;
            --amber: #b45309;
        }

        * { box-sizing: border-box; }

        body {
            background: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            overflow-x: hidden;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .content-area { padding: 30px; }
        .main-header { height: 68px; margin-bottom: 24px; }
        .page-head { margin-bottom: 24px; }

        .eyebrow {
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--soft);
        }

        h3, h5, .judul { font-family: 'Source Serif 4', serif; }
        .page-head h3 { font-weight: 700; }

        .stat-card, .karya-card, .form-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 18px 20px;
        }

        .stat-card {
            display: flex;
            gap: 14px;
            align-items: center;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--tint);
            color: var(--teal);
            display: grid;
            place-items: center;
            font-size: 1.2rem;
        }

        .stat-num {
            font: 700 1.5rem 'Source Serif 4';
            margin: 0;
        }

        .stat-label {
            font-size: .78rem;
            color: var(--soft);
            margin: 0;
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            border-bottom: 1px solid var(--line);
            margin: 22px 0;
            flex-wrap: wrap;
        }

        .filter-tabs a {
            padding: 10px 14px;
            text-decoration: none;
            color: var(--soft);
            font-weight: 600;
            border-bottom: 2px solid transparent;
        }

        .filter-tabs a.active {
            color: var(--brand);
            border-color: var(--brand);
        }

        .karya-card {
            margin-bottom: 12px;
            border-left: 4px solid var(--teal);
        }

        .judul {
            font-size: 1.12rem;
            font-weight: 700;
            margin: 9px 0 5px;
        }

        .meta, .karya-meta {
            font-size: .84rem;
            color: var(--soft);
            line-height: 1.7;
        }

        .badge-jenis {
            background: var(--teal);
            color: white;
            border-radius: 30px;
            padding: 5px 10px;
            font-size: .7rem;
            font-weight: 700;
        }

        .badge-status {
            border-radius: 30px;
            padding: 5px 10px;
            font-size: .72rem;
            font-weight: 700;
        }

        .belum { background: #fffbeb; color: var(--amber); }
        .sudah { background: var(--tint); color: var(--teal); }

        .btn-buka, .btn-submit {
            background: var(--teal);
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 10px 16px;
            text-decoration: none;
            font-weight: 600;
            font-size: .84rem;
        }

        .btn-buka:hover, .btn-submit:hover {
            background: #0d625c;
            color: #fff;
        }

        .btn-back {
            display: inline-block;
            padding: 8px 13px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: white;
            text-decoration: none;
            color: var(--soft);
            font-size: .84rem;
        }

        .form-card { padding: 28px; }

        .karya-info {
            background: var(--tint);
            border-left: 4px solid var(--teal);
            padding: 18px 20px;
            border-radius: 10px;
            margin-bottom: 26px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .detail-item {
            background: white;
            border: 1px solid var(--line);
            padding: 10px 12px;
            border-radius: 8px;
        }

        .detail-item .lbl {
            font-size: .68rem;
            color: var(--soft);
            font-weight: 700;
            text-transform: uppercase;
        }

        .detail-item .val { font-weight: 700; font-size: .88rem; }

        .form-section { margin-bottom: 26px; }

        .form-section-title {
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--teal);
            margin-bottom: 12px;
        }

        .table-excel {
            width: 100%;
            border-collapse: collapse;
            font-size: .83rem;
        }

        .table-excel th {
            background: #f1f5f9;
            text-align: center;
            padding: 10px;
            border: 1px solid var(--line);
        }

        .table-excel td {
            padding: 10px;
            border: 1px solid var(--line);
            vertical-align: middle;
        }

        .table-excel .bg-group {
            background: #e2e8f0;
            font-weight: 800;
            text-transform: uppercase;
        }

        .table-excel .bobot,
        .table-excel .nilai {
            text-align: center;
            font-weight: 700;
            white-space: nowrap;
        }

        .form-control, .form-select {
            border-color: var(--line);
            border-radius: 8px;
            padding: 10px;
        }

        .keputusan-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .keputusan-item {
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 14px;
            display: flex;
            gap: 10px;
        }

        .empty-state {
            text-align: center;
            background: white;
            border: 1px dashed var(--line);
            border-radius: 12px;
            padding: 50px 20px;
            color: var(--soft);
        }

        .score-panel {
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 18px;
        }

        .score-panel strong { color: var(--teal); }

        .status-keterangan {
            font-size: .75rem;
            color: var(--soft);
            margin-top: 5px;
        }

        /* Radio status penilaian */
        .status-options {
            display: grid;
            grid-template-columns: repeat(3, minmax(125px, 1fr));
            gap: 7px;
            min-width: 390px;
        }

        .status-option {
            min-height: 76px;
            border: 1px solid #dbe3ec;
            border-radius: 8px;
            background: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 8px 5px;
            text-align: center;
            cursor: pointer;
            transition: .15s ease;
        }

        .status-option span {
            font-size: .72rem;
            line-height: 1.35;
            font-weight: 700;
            color: #334155;
        }

        .status-option input[type="radio"] {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: var(--teal);
            cursor: pointer;
        }

        .status-option:has(input:checked) {
            border-color: var(--teal);
            background: #f0fdfa;
            box-shadow: 0 0 0 1px var(--teal);
        }

        .status-option:has(input:checked) span {
            color: var(--teal);
        }

        .status-option:hover {
            border-color: var(--teal);
        }

        .disabled-group td {
            background: #f1f5f9 !important;
            color: #94a3b8;
        }

        .disabled-group .bg-group td {
            background: #e2e8f0 !important;
            color: #64748b;
        }

        .disabled-group .status-option {
            background: #e9edf2;
            border-color: #d7dee7;
            cursor: not-allowed;
            opacity: .65;
        }

        .disabled-group .status-option span {
            color: #94a3b8;
        }

        .disabled-group .status-option input {
            cursor: not-allowed;
        }

        .disabled-note {
            display: inline-block;
            margin-top: 4px;
            font-size: .72rem;
            color: #64748b;
            font-weight: 600;
        }

        /* Dropdown nilai berbobot */
        .skor-select {
            width: 82px;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            font-size: .82rem;
            font-weight: 700;
            color: #0f172a;
            text-align: center;
            cursor: pointer;
        }

        .skor-select:focus {
            outline: none;
            border-color: var(--teal);
            box-shadow: 0 0 0 2px rgba(15, 118, 110, .15);
        }

        .skor-select:disabled {
            background: #f1f5f9;
            border-color: #dbe3ec;
            color: #94a3b8;
            cursor: not-allowed;
            opacity: .8;
        }

        .skor-select.aktif {
            border-color: #6ee7b7;
            background: #ecfdf5;
            color: #065f46;
        }

        .disabled-group .skor-select {
            background: #e9edf2;
            border-color: #d7dee7;
            color: #94a3b8;
        }

        /* Alert sukses penilaian */
        .success-card {
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 22px 24px;
            border: 1px solid #bbf7d0;
            border-radius: 14px;
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%);
            margin-bottom: 24px;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(22, 163, 74, .06);
        }

        .success-card::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 5px;
            background: #16a34a;
        }

        .success-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #dcfce7;
            color: #15803d;
            font-size: 1.45rem;
            border: 1px solid #bbf7d0;
        }

        .success-content {
            flex: 1;
            min-width: 0;
            padding-top: 2px;
        }

        .success-heading {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 7px;
        }

        .success-card h5 {
            color: #166534;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1rem;
            font-weight: 800;
            margin: 0;
        }

        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 30px;
            background: #dcfce7;
            color: #15803d;
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .02em;
        }

        .success-card p {
            color: #166534;
            font-size: .83rem;
            margin: 0;
            line-height: 1.7;
        }

        .result-score {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            padding: 18px;
            background: #f8fafc;
            border: 1px solid var(--line);
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .result-score .number {
            font-size: 2rem;
            line-height: 1;
            font-weight: 800;
            color: var(--teal);
        }

        .result-score .caption {
            color: var(--soft);
            font-size: .76rem;
            margin-top: 5px;
        }

        .result-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #d1fae5;
            color: #047857;
            font-size: .72rem;
            font-weight: 800;
        }

        .nilai-box {
            display: inline-block;
            width: 64px;
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
            font-size: .82rem;
            font-weight: 700;
            color: #0f172a;
            text-align: center;
            line-height: 1.3;
        }

        .nilai-box.nilai-terisi {
            background: #ecfdf5;
            border-color: #6ee7b7;
            color: #065f46;
        }

        .nilai-box.nilai-nol {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #64748b;
        }

        .disabled-group .nilai-box {
            background: #e9edf2;
            border-color: #d7dee7;
            color: #94a3b8;
        }

        /* Admin summary row */
        .admin-summary-row td {
            background: #f0fdfa;
        }

        .admin-summary-note {
            display: block;
            font-size: .72rem;
            color: #0f766e;
            font-weight: 600;
            margin-top: 3px;
        }

        @media (max-width: 768px) {
            .main-content { margin-left: 0; }
            .content-area { padding: 18px; }
            .form-card { padding: 18px; }
            .detail-grid, .keputusan-group { grid-template-columns: 1fr; }
            .table-excel { font-size: .72rem; }
            .status-options { min-width: 350px; }
        }

        @media (max-width: 576px) {
            .success-card {
                padding: 18px;
                gap: 12px;
            }

            .success-icon {
                width: 42px;
                height: 42px;
                flex-basis: 42px;
                font-size: 1.2rem;
            }

            .success-card h5 {
                font-size: .9rem;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-content">

    <div class="main-header w-100 d-flex justify-content-end align-items-center px-4 border-bottom bg-white">
        <?php include __DIR__ . '/header.php'; ?>
    </div>

    <div class="content-area">

        <?php if ($mode === 'daftar'): ?>

            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                <div>
                    <div class="eyebrow">Reviewer Panel</div>
                    <h3>Daftar Karya Buku</h3>
                </div>

                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Buku</li>
                    </ol>
                </nav>
            </div>

            <div class="row g-3 mb-4">
                <?php
                foreach ([
                    ['Total Buku Diterima', $total],
                    ['Belum Dinilai', $belum],
                    ['Sudah Dinilai', $sudah]
                ] as $s):
                ?>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-journal-text"></i></div>
                            <div>
                                <p class="stat-num"><?= (int)$s[1] ?></p>
                                <p class="stat-label"><?= e($s[0]) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="filter-tabs">
                <a class="<?= $filterStatus === 'semua' ? 'active' : '' ?>" href="?filter=semua">
                    Semua (<?= $total ?>)
                </a>
                <a class="<?= $filterStatus === 'belum' ? 'active' : '' ?>" href="?filter=belum">
                    Belum Dinilai (<?= $belum ?>)
                </a>
                <a class="<?= $filterStatus === 'sudah' ? 'active' : '' ?>" href="?filter=sudah">
                    Sudah Dinilai (<?= $sudah ?>)
                </a>
            </div>

            <?php
            $ada = false;

            foreach ($daftar_karya as $k):
                $isDone = isset($penilaianDb[$k['id']]);

                if (
                    ($filterStatus === 'belum' && $isDone) ||
                    ($filterStatus === 'sudah' && !$isDone)
                ) continue;

                $ada = true;
                $h = $penilaianDb[$k['id']] ?? null;
            ?>

                <div class="karya-card">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div style="flex:1;min-width:230px">
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge-jenis">Buku</span>
                                <span class="badge-status <?= $isDone ? 'sudah' : 'belum' ?>">
                                    <?= $isDone ? 'Sudah Dinilai' : 'Belum Dinilai' ?>
                                </span>
                            </div>

                            <div class="judul"><?= e($k['judul']) ?></div>

                            <p class="meta mb-0">
                                Jenis: <strong><?= e($k['jenis_label']) ?></strong><br>
                                Diajukan oleh: <strong><?= e($k['pengusul']) ?></strong>
                                · NIDN: <strong><?= e($k['nidn']) ?></strong><br>
                                Tanggal: <strong><?= e(tglIndo($k['tanggal'])) ?></strong>

                                <?php if ($h): ?>
                                    <br>
                                    Nilai: <strong><?= e($h['nilai1']) ?>/100</strong>
                                    · Kategori:
                                    <strong><?= e(kategoriKelulusan((float)$h['nilai1'])) ?></strong>
                                <?php endif; ?>
                            </p>
                        </div>

                        <a class="btn-buka" href="?id=<?= (int)$k['id'] ?>">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <?= $isDone ? 'Lihat Hasil' : 'Buka & Nilai' ?>
                        </a>
                    </div>
                </div>

            <?php endforeach; ?>

            <?php if (!$ada): ?>
                <div class="empty-state">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    <?= $total === 0
                        ? 'Belum ada pengajuan buku yang berstatus diterima.'
                        : 'Tidak ada karya pada filter ini.' ?>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
                <div>
                    <div class="eyebrow">Reviewer Panel · Buku</div>
                    <h3><?= $sudahDinilaiAktif ? 'Detail Penilaian Buku' : 'Form Penilaian Buku' ?></h3>
                </div>

                <a class="btn-back" href="penilaian_buku.php">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar
                </a>
            </div>

            <?php if ($showAlert && $sudahDinilaiAktif): ?>
                <div class="success-card" role="status" aria-live="polite">
                    <div class="success-icon">
                        <i class="bi bi-check-lg"></i>
                    </div>

                    <div class="success-content">
                        <div class="success-heading">
                            <h5>Penilaian berhasil dikirim!</h5>

                            <span class="success-badge">
                                <i class="bi bi-check-circle-fill"></i>
                                Berhasil
                            </span>
                        </div>

                        <p>
                            Hasil penilaian buku telah berhasil disimpan dan diteruskan
                            kepada Admin P4M. Rincian penilaian dapat dilihat pada halaman ini.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <strong>Periksa kembali:</strong>
                    <ul class="mb-0">
                        <?php foreach ($errors as $er): ?>
                            <li><?= e($er) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!$ringkasanAdminAktif['lengkap']): ?>
                <div class="alert alert-warning">
                    <strong>Perhatian:</strong>
                    Data penilaian Admin pada kategori Kelengkapan Naskah belum lengkap
                    (<?= (int)$ringkasanAdminAktif['jumlah_kriteria'] ?> dari 7 kriteria).
                    Nilai akhir belum dapat dihitung sampai Admin melengkapi penilaian.
                </div>
            <?php endif; ?>

            <div class="form-card">

                <div class="karya-info">
                    <h5 class="mb-2"><?= e($karyaAktif['judul']) ?></h5>

                    <p class="karya-meta mb-0">
                        Diajukan oleh: <strong><?= e($karyaAktif['pengusul']) ?></strong>
                        · NIDN: <strong><?= e($karyaAktif['nidn']) ?></strong><br>
                        Tanggal pengajuan: <strong><?= e(tglIndo($karyaAktif['tanggal'])) ?></strong>
                    </p>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="lbl">Status Verifikasi</div>
                            <div class="val text-success">Diterima</div>
                        </div>

                        <div class="detail-item">
                            <div class="lbl">Jenis Buku dari Dosen</div>
                            <div class="val"><?= e($karyaAktif['jenis_label']) ?></div>
                        </div>
                    </div>

                    <?php if ($karyaAktif['file_naskah']): ?>
                        <a
                            class="btn btn-outline-success btn-sm mt-3"
                            target="_blank"
                            rel="noopener"
                            href="../dosen/<?= e(ltrim($karyaAktif['file_naskah'], '/')) ?>"
                        >
                            <i class="bi bi-file-earmark-pdf"></i> Lihat Naskah Buku
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($sudahDinilaiAktif): ?>

                    <div class="result-score">
                        <div>
                            <div class="number">
                                <?= e(number_format((float)$hasilAktif['nilai1'], 2)) ?>
                                <span style="font-size:1rem;color:#64748b">/ 100</span>
                            </div>
                            <div class="caption">Nilai akhir (gabungan Admin + Reviewer)</div>
                        </div>

                        <div>
                            <span class="result-badge">
                                <?= e(kategoriKelulusan((float)$hasilAktif['nilai1'])) ?>
                            </span>
                            <div class="caption mt-2">
                                Kategori kelulusan
                            </div>
                        </div>

                        <div>
                            <strong><?= e($hasilAktif['keputusan']) ?></strong>
                            <div class="caption">Keputusan reviewer</div>
                        </div>
                    </div>

                    <div class="small text-muted mb-4">
                        <i class="bi bi-clock"></i>
                        Dikirim pada <?= e($hasilAktif['waktu']) ?>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Jenis Buku</div>
                        <div class="form-control bg-light">
                            <strong><?= e(labelJenisBuku($hasilAktif['jenis_isi'])) ?></strong>
                            <small class="text-muted">(pilihan dosen)</small>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Catatan untuk Dosen</div>
                        <div class="form-control bg-light" style="min-height:80px">
                            <?= nl2br(e($hasilAktif['catatan'])) ?>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">Rincian Penilaian</div>

                        <div class="table-responsive">
                            <table class="table-excel">
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Kriteria</th>
                                        <th>Bobot</th>
                                        <th>Status Penilaian</th>
                                        <th>Nilai Berbobot</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($kriteria_buku as $groupKey => $g): ?>
                                        <?php
                                        if ($groupKey === 'kelengkapan_naskah') {
                                            /* Satu baris ringkasan nilai Admin. */
                                            ?>
                                            <tr class="bg-group">
                                                <td colspan="4"><?= e($g['label']) ?></td>
                                            </tr>
                                            <tr class="admin-summary-row">
                                                <td>
                                                    Total Skor Admin
                                                    <span class="admin-summary-note">
                                                        Dinilai oleh Admin melalui halaman Verifikasi Buku
                                                        (<?= (int)$ringkasanAdminAktif['jumlah_kriteria'] ?> kriteria)
                                                    </span>
                                                </td>
                                                <td class="bobot">
                                                    <?= e(number_format($ringkasanAdminAktif['total_bobot'], 0)) ?>
                                                </td>
                                                <td>
                                                    <?= $ringkasanAdminAktif['lengkap']
                                                        ? 'Lengkap'
                                                        : 'Belum lengkap' ?>
                                                </td>
                                                <td class="nilai">
                                                    <span class="nilai-box <?= $ringkasanAdminAktif['total_skor'] > 0 ? 'nilai-terisi' : 'nilai-nol' ?>">
                                                        <?= e(number_format($ringkasanAdminAktif['total_skor'], 2)) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php
                                            continue;
                                        }

                                        $isDisabled = in_array(
                                            $groupKey,
                                            ['isi_buku', 'pedoman_panduan'],
                                            true
                                        ) && $groupKey !== $hasilAktif['jenis_isi'];
                                        ?>

                                        <tr class="bg-group <?= $isDisabled ? 'disabled-group' : '' ?>">
                                            <td colspan="4">
                                                <?= e($g['label']) ?>
                                                <?php if ($isDisabled): ?>
                                                    <span class="disabled-note">
                                                        (Tidak dinilai karena jenis buku berbeda)
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>

                                        <?php foreach ($g['items'] as $it): ?>
                                            <?php
                                            $detail = $hasilAktif['skor_detail'][$it['id']] ?? null;

                                            $status = $isDisabled
                                                ? 'Tidak dinilai'
                                                : (is_array($detail) ? $detail['status'] : '-');

                                            $sc = $isDisabled
                                                ? 0
                                                : (is_array($detail) ? $detail['skor'] : 0);

                                            $kelasBox = '';
                                            if (!$isDisabled) {
                                                if ($sc > 0) $kelasBox = 'nilai-terisi';
                                                else $kelasBox = 'nilai-nol';
                                            }
                                            ?>

                                            <tr class="<?= $isDisabled ? 'disabled-group' : '' ?>">
                                                <td><?= e($it['label']) ?></td>
                                                <td class="bobot"><?= (int)$it['bobot'] ?></td>
                                                <td><?= e($status) ?></td>
                                                <td class="nilai">
                                                    <span class="nilai-box <?= $kelasBox ?>">
                                                        <?= $isDisabled ? '-' : e(number_format((float)$sc, 2)) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php else: ?>

                    <?php if (!in_array(
                        $karyaAktif['jenis_isi'],
                        ['isi_buku', 'pedoman_panduan'],
                        true
                    )): ?>

                        <div class="alert alert-warning">
                            Jenis buku belum terbaca dari pilihan dosen.
                            Penilaian tidak dapat dilakukan sampai nilai
                            <code>jenis_buku</code> pada <code>lampiran_a_json</code>
                            dipastikan.
                        </div>

                    <?php else: ?>

                        <form
                            method="post"
                            action="penilaian_buku.php?id=<?= (int)$idAktif ?>"
                        >
                            <input type="hidden" name="id" value="<?= (int)$idAktif ?>">

                            <div class="form-section">
                                <div class="form-section-title">1. Jenis Buku</div>
                                <div class="form-control bg-light">
                                    <strong><?= e(labelJenisBuku($karyaAktif['jenis_isi'])) ?></strong>
                                    <small class="text-muted">(otomatis dari pilihan dosen)</small>
                                </div>
                            </div>

                            <div class="form-section">
                                <div class="form-section-title">
                                    2. Instrumen Penilaian Buku 2026
                                </div>

                                <div class="table-responsive">
                                    <table class="table-excel" id="tabelPenilaian">
                                        <thead>
                                            <tr>
                                                <th style="text-align:left">Kriteria</th>
                                                <th>Bobot</th>
                                                <th colspan="3">Status Penilaian</th>
                                                <th>Nilai Berbobot</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            <?php foreach ($kriteria_buku as $groupKey => $g): ?>
                                                <?php
                                                if ($groupKey === 'kelengkapan_naskah') {
                                                    /* Satu baris ringkasan nilai Admin. */
                                                    ?>
                                                    <tr class="bg-group">
                                                        <td colspan="6"><?= e($g['label']) ?></td>
                                                    </tr>
                                                    <tr class="admin-summary-row">
                                                        <td>
                                                            Total Skor Admin
                                                            <span class="admin-summary-note">
                                                                Dinilai oleh Admin melalui halaman Verifikasi Buku
                                                                (<?= (int)$ringkasanAdminAktif['jumlah_kriteria'] ?> kriteria)
                                                            </span>
                                                        </td>
                                                        <td class="bobot">
                                                            <?= e(number_format($ringkasanAdminAktif['total_bobot'], 0)) ?>
                                                        </td>
                                                        <td colspan="3">
                                                            <?= $ringkasanAdminAktif['lengkap']
                                                                ? 'Lengkap'
                                                                : 'Belum lengkap' ?>
                                                        </td>
                                                        <td class="nilai">
                                                            <span class="nilai-box <?= $ringkasanAdminAktif['total_skor'] > 0 ? 'nilai-terisi' : 'nilai-nol' ?>">
                                                                <?= e(number_format($ringkasanAdminAktif['total_skor'], 2)) ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php
                                                    continue;
                                                }

                                                $isDisabled = in_array(
                                                    $groupKey,
                                                    ['isi_buku', 'pedoman_panduan'],
                                                    true
                                                ) && $groupKey !== $karyaAktif['jenis_isi'];
                                                ?>

                                                <tr class="bg-group <?= $isDisabled ? 'disabled-group' : '' ?>">
                                                    <td colspan="6">
                                                        <?= e($g['label']) ?>

                                                        <?php if ($isDisabled): ?>
                                                            <span class="disabled-note">
                                                                (Tidak aktif karena jenis buku yang dipilih dosen berbeda)
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>

                                                <?php foreach ($g['items'] as $it): ?>
                                                    <?php
                                                    $oldStatus = $_POST['status_' . $it['id']] ?? '';
                                                    $oldSkor = $_POST['skor_' . $it['id']] ?? '';
                                                    $statusPilihan = [
                                                        'Memenuhi',
                                                        'Tidak memenuhi',
                                                        'Tidak masuk kategori penilaian'
                                                    ];
                                                    ?>

                                                    <tr
                                                        class="<?= $isDisabled ? 'disabled-group' : '' ?>"
                                                        data-active="<?= $isDisabled ? '0' : '1' ?>"
                                                        data-bobot="<?= (int)$it['bobot'] ?>"
                                                        data-kode="<?= e($it['id']) ?>"
                                                    >
                                                        <td>
                                                            <?= e($it['label']) ?>

                                                            <?php if (!empty($it['optional'])): ?>
                                                                <div class="status-keterangan">
                                                                    Kriteria opsional.
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>

                                                        <td class="bobot">
                                                            <?= (int)$it['bobot'] ?>
                                                        </td>

                                                        <td colspan="3">
                                                            <div class="status-options">
                                                                <?php foreach ($statusPilihan as $st): ?>
                                                                    <label class="status-option">
                                                                        <span><?= e($st) ?></span>
                                                                        <input
                                                                            type="radio"
                                                                            name="status_<?= e($it['id']) ?>"
                                                                            value="<?= e($st) ?>"
                                                                            <?= $oldStatus === $st ? 'checked' : '' ?>
                                                                            <?= $isDisabled ? 'disabled' : 'required' ?>
                                                                        >
                                                                    </label>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </td>

                                                        <td class="nilai-cell">
                                                            <select
                                                                class="skor-select"
                                                                name="skor_<?= e($it['id']) ?>"
                                                                data-role="skor-select"
                                                                <?= $isDisabled ? 'disabled' : '' ?>
                                                            >
                                                                <?php
                                                                $bobotItem = (int)$it['bobot'];
                                                                for ($n = 0; $n <= $bobotItem; $n++):
                                                                    $sel = ($oldSkor !== '' && (string)$n === (string)$oldSkor) ? 'selected' : '';
                                                                ?>
                                                                    <option value="<?= $n ?>" <?= $sel ?>><?= $n ?></option>
                                                                <?php endfor; ?>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endforeach; ?>

                                            <tr style="background:#e2e8f0;font-weight:bold">
                                                <td colspan="5" class="text-end">
                                                    TOTAL NILAI AKHIR
                                                </td>
                                                <td class="nilai">
                                                    <span id="totalNilai" class="nilai-box">0</span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="small text-muted mt-2">
                                    Pilih satu status pada setiap kriteria yang aktif.
                                    Jika memilih <strong>Memenuhi</strong>, pilih nilai
                                    berbobot pada dropdown (0 sampai bobot kriteria).
                                    Jika memilih <strong>Tidak memenuhi</strong> atau
                                    <strong>Tidak masuk kategori penilaian</strong>, nilai
                                    otomatis 0 dan dropdown tidak aktif.
                                </div>

                                <div class="alert alert-light border mt-3 mb-0 small">
                                    <strong>Kategori kelulusan:</strong>
                                    Lulus = 100; Lulus dengan Syarat = minimal 75;
                                    Tidak Lulus = di bawah 75.
                                </div>
                            </div>

                            <div class="form-section">
                                <div class="form-section-title">3. Catatan untuk Dosen</div>

                                <textarea
                                    class="form-control"
                                    name="catatan"
                                    rows="4"
                                    required
                                    placeholder="Tulis masukan, saran perbaikan, atau catatan untuk dosen..."
                                ><?= e($_POST['catatan'] ?? '') ?></textarea>

                                <small class="text-muted">
                                    Gunakan bagian ini untuk menjelaskan kriteria
                                    yang tidak memenuhi atau tidak masuk kategori penilaian.
                                </small>
                            </div>

                            <div class="form-section">
                                <div class="form-section-title">4. Keputusan Akhir Reviewer</div>

                                <div class="keputusan-group">
                                    <?php
                                    $pilihanKeputusanForm = [
                                        'Direkomendasikan',
                                        'Direkomendasikan dengan revisi',
                                        'Tidak direkomendasikan'
                                    ];
                                    ?>

                                    <?php foreach ($pilihanKeputusanForm as $pilihan): ?>
                                        <label class="keputusan-item">
                                            <input
                                                type="radio"
                                                name="keputusan"
                                                value="<?= e($pilihan) ?>"
                                                <?= ($_POST['keputusan'] ?? '') === $pilihan ? 'checked' : '' ?>
                                                required
                                            >
                                            <span><strong><?= e($pilihan) ?></strong></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <button
                                type="submit"
                                name="submit_penilaian"
                                class="btn-submit w-100"
                            >
                                <i class="bi bi-send-check"></i>
                                Kirim Penilaian
                            </button>
                        </form>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>
</div>

<script>
(function () {
    const table = document.getElementById('tabelPenilaian');
    const totalCell = document.getElementById('totalNilai');

    if (!table || !totalCell) return;

    /* Nilai Admin dari server (total skor & total bobot). */
    const ADMIN_SKOR = <?= json_encode((float)$ringkasanAdminAktif['total_skor']) ?>;
    const ADMIN_BOBOT = <?= json_encode((float)$ringkasanAdminAktif['total_bobot']) ?>;

    /* Atur state dropdown sesuai status yang dipilih pada satu baris. */
    function aturBaris(row) {
        const select = row.querySelector('[data-role="skor-select"]');
        const checked = row.querySelector('input[type="radio"]:checked');
        const isAktif = row.dataset.active === '1';

        if (!select || !isAktif) return;

        if (!checked) {
            /* Belum ada status -> dropdown disabled, nilai 0 */
            select.value = '0';
            select.disabled = true;
            select.classList.remove('aktif');
            return;
        }

        if (checked.value === 'Memenuhi') {
            select.disabled = false;
            select.classList.add('aktif');
        } else {
            /* Tidak memenuhi / Tidak masuk kategori -> otomatis 0 */
            select.value = '0';
            select.disabled = true;
            select.classList.remove('aktif');
        }
    }

    function hitungTotal() {
        /* Mulai dari nilai Admin. */
        let totalSkor = ADMIN_SKOR;
        let totalBobotDinilai = ADMIN_BOBOT;

        table.querySelectorAll('tbody tr[data-active="1"]').forEach(row => {
            const bobot = Number(row.dataset.bobot || 0);
            const select = row.querySelector('[data-role="skor-select"]');
            const checked = row.querySelector('input[type="radio"]:checked');

            aturBaris(row);

            if (!checked) return;

            if (checked.value === 'Memenuhi') {
                const skor = select ? Number(select.value || 0) : 0;
                totalSkor += skor;
                totalBobotDinilai += bobot;
            } else if (checked.value === 'Tidak memenuhi') {
                totalBobotDinilai += bobot;
            } else if (checked.value === 'Tidak masuk kategori penilaian') {
                /* bobot dikeluarkan dari penyebut */
            }
        });

        let nilaiAkhir = 0;
        if (totalBobotDinilai > 0) {
            nilaiAkhir = (totalSkor / totalBobotDinilai) * 100;
        }

        totalCell.textContent = nilaiAkhir.toFixed(2).replace(/\.00$/, '');
        totalCell.classList.remove('nilai-terisi', 'nilai-nol');
        totalCell.classList.add(nilaiAkhir > 0 ? 'nilai-terisi' : 'nilai-nol');
    }

    /* Event radio berubah */
    table.querySelectorAll('input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', hitungTotal);
    });

    /* Event dropdown berubah */
    table.querySelectorAll('[data-role="skor-select"]').forEach(select => {
        select.addEventListener('change', hitungTotal);
    });

    /* Inisialisasi saat halaman dimuat */
    hitungTotal();
})();
</script>

</body>
</html>