
<?php
session_start();
require_once "../koneksi.php";
/** @var mysqli $koneksi */

/* =========================================================
   AUTENTIKASI
========================================================= */
if (
    empty($_SESSION['login']) ||
    empty($_SESSION['username']) ||
    ($_SESSION['role'] ?? '') !== 'dosen'
) {
    header("Location: ../login.php");
    exit;
}

$username = trim($_SESSION['username'] ?? '');

$akunDummy = [
    'kafka' => [
        'buku'  => '33333333333',
        'video' => '333333'
    ]
];

$nidnBuku  = $akunDummy[$username]['buku'] ?? '';
$nidnVideo = $akunDummy[$username]['video'] ?? '';

$pengajuan = [];
$errorDatabase = false;
$errorMessage = '';

/* =========================================================
   HELPER
========================================================= */
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tanggalID($tanggal)
{
    if (!$tanggal) return '-';

    try {
        return (new DateTime($tanggal))->format('d/m/Y H:i');
    } catch (Exception $ex) {
        return e($tanggal);
    }
}

function normalisasiStatus($status)
{
    return strtolower(trim((string)$status));
}

function keputusanDirekomendasikan($keputusan)
{
    $keputusan = normalisasiStatus($keputusan);

    if (
        str_contains($keputusan, 'tidak direkomendasikan') ||
        str_contains($keputusan, 'tidak direkomendasi')
    ) {
        return false;
    }

    return (
        str_contains($keputusan, 'direkomendasikan') ||
        str_contains($keputusan, 'direkomendasi')
    );
}

function statusInfo($status, $keputusan = null, $statusPublikasi = '')
{
    $status = normalisasiStatus($status);
    $keputusan = normalisasiStatus($keputusan);
    $statusPublikasi = normalisasiStatus($statusPublikasi);

    if (
        str_contains($keputusan, 'tidak direkomendasikan') ||
        str_contains($keputusan, 'tidak direkomendasi') ||
        $status === 'ditolak'
    ) {
        return ['Ditolak', 'status-revisi'];
    }

    if (
        $statusPublikasi === 'terpublikasi'
    ) {
        return ['Terpublikasi', 'status-forward'];
    }

    if (
        $keputusan === 'revisi' ||
        str_contains($keputusan, 'perlu revisi') ||
        in_array($status, ['revisi', 'perlu_perbaikan'])
    ) {
        return ['Perlu Revisi', 'status-revisi'];
    }

    if ($status === 'diterima') {
        return ['Diterima', 'status-forward'];
    }

    if (
        in_array($status, [
            'sedang_diperiksa',
            'review',
            'sedang direview',
            'sedang_direview'
        ])
    ) {
        return ['Sedang Diverifikasi', 'status-review'];
    }

    return ['Menunggu Proses', 'status-wait'];
}

function decodeJson($json)
{
    if (empty($json)) return [];

    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function ambilKriteriaVideo($data)
{
    $hasil = [];

    $proses = function ($item, $nama = '') use (&$proses, &$hasil) {
        if (!is_array($item)) return;

        if (
            isset($item['nama_kriteria']) ||
            isset($item['kriteria']) ||
            isset($item['hasil_penilaian'])
        ) {
            $namaKriteria =
                $item['nama_kriteria'] ??
                $item['kriteria'] ??
                $nama ??
                'Kriteria';

            $nilai =
                $item['skor'] ??
                $item['nilai'] ??
                $item['nilai_reviewer'] ??
                null;

            $hasil[] = [
                'nama' => $namaKriteria,
                'nilai' => is_numeric($nilai) ? (float)$nilai : null,
                'hasil' => $item['hasil_penilaian'] ?? null
            ];

            return;
        }

        foreach ($item as $key => $value) {
            if (is_array($value)) {
                $proses($value, is_string($key) ? $key : '');
            }
        }
    };

    $proses($data);

    return $hasil;
}

function keputusanHasil($keputusanList, $statusPublikasi = '')
{
    $statusPublikasi = normalisasiStatus($statusPublikasi);

    if ($statusPublikasi === 'terpublikasi') {
        return 'success';
    }

    if (empty($keputusanList)) {
        return 'pending';
    }

    $adaRevisi = false;

    foreach ($keputusanList as $keputusan) {
        $keputusan = normalisasiStatus($keputusan);

        if (
            str_contains($keputusan, 'tidak direkomendasikan') ||
            str_contains($keputusan, 'tidak direkomendasi') ||
            $keputusan === 'ditolak'
        ) {
            return 'failed';
        }

        if (str_contains($keputusan, 'revisi')) {
            $adaRevisi = true;
        }

        if (
            !keputusanDirekomendasikan($keputusan) &&
            !str_contains($keputusan, 'revisi')
        ) {
            return 'pending';
        }
    }

    return $adaRevisi ? 'revision' : 'success';
}

/* =========================================================
   TOKEN PUBLISH ISBN
========================================================= */
if (empty($_SESSION['csrf_publish_isbn'])) {
    $_SESSION['csrf_publish_isbn'] = bin2hex(random_bytes(32));
}

$pesanPublish = '';
$jenisPesanPublish = 'success';

/* =========================================================
   PROSES PUBLISH ISBN
========================================================= */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['aksi'] ?? '') === 'publish_isbn'
) {
    $idPublish = filter_input(INPUT_POST, 'id_pengajuan', FILTER_VALIDATE_INT);
    $nomorIsbn = trim((string)($_POST['nomor_isbn'] ?? ''));
    $token = (string)($_POST['csrf_token'] ?? '');

    if (
        !$idPublish ||
        !hash_equals($_SESSION['csrf_publish_isbn'], $token)
    ) {
        $pesanPublish = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenisPesanPublish = 'danger';

    } elseif (
        $nomorIsbn === '' ||
        !preg_match('/^[0-9Xx\- ]{8,30}$/', $nomorIsbn)
    ) {
        $pesanPublish = 'Nomor ISBN tidak valid. Periksa kembali nomor yang dimasukkan.';
        $jenisPesanPublish = 'danger';

    } else {
        try {
            $cek = $koneksi->prepare("
                SELECT
                    p.id_pengajuan,
                    p.status_publikasi,
                    v.status_verifikasi,
                    (
                        SELECT kab.catatan_admin
                        FROM keputusan_admin_buku kab
                        WHERE kab.id_pengajuan = p.id_pengajuan
                        ORDER BY kab.tanggal_keputusan DESC
                        LIMIT 1
                    ) AS catatan_admin_terbaru
                FROM pengajuan_buku_isbn p
                LEFT JOIN verifikasi_buku_isbn v
                    ON v.id_pengajuan = p.id_pengajuan
                WHERE p.id_pengajuan = ?
                    AND TRIM(p.nidn_pengusul) = ?
                LIMIT 1
            ");

            if (!$cek) {
                throw new Exception('Gagal memeriksa pengajuan: ' . $koneksi->error);
            }

            $cek->bind_param('is', $idPublish, $nidnBuku);
            $cek->execute();

            $dataCek = $cek->get_result()->fetch_assoc();
            $cek->close();

            if (!$dataCek) {
                throw new Exception('Pengajuan tidak ditemukan pada akun dosen ini.');
            }

            if (normalisasiStatus($dataCek['status_publikasi']) === 'terpublikasi') {
                throw new Exception('Pengajuan ini sudah dipublikasikan.');
            }

            if (
                normalisasiStatus($dataCek['status_verifikasi']) !== 'diterima' ||
                empty(trim((string)$dataCek['catatan_admin_terbaru']))
            ) {
                throw new Exception('Pengajuan belum mendapatkan persetujuan verifikasi dan informasi Admin P4M.');
            }

            $cekNilai = $koneksi->prepare("
                SELECT keputusan
                FROM penilaian_buku
                WHERE id_pengajuan = ?
            ");

            if (!$cekNilai) {
                throw new Exception('Gagal memeriksa keputusan reviewer: ' . $koneksi->error);
            }

            $cekNilai->bind_param('i', $idPublish);
            $cekNilai->execute();

            $hasilNilai = $cekNilai->get_result();

            $adaKeputusanPublish = false;
            $semuaDirekomendasikanPublish = true;

            while ($barisNilai = $hasilNilai->fetch_assoc()) {
                if (trim((string)$barisNilai['keputusan']) !== '') {
                    $adaKeputusanPublish = true;

                    if (!keputusanDirekomendasikan($barisNilai['keputusan'])) {
                        $semuaDirekomendasikanPublish = false;
                        break;
                    }
                } else {
                    $semuaDirekomendasikanPublish = false;
                    break;
                }
            }

            $cekNilai->close();

            if (!$adaKeputusanPublish || !$semuaDirekomendasikanPublish) {
                throw new Exception('Pengajuan belum dinyatakan direkomendasikan oleh reviewer.');
            }

            $update = $koneksi->prepare("
                UPDATE pengajuan_buku_isbn
                SET
                    nomor_isbn = ?,
                    status_publikasi = 'terpublikasi',
                    tanggal_publikasi = NOW()
                WHERE id_pengajuan = ?
                    AND TRIM(nidn_pengusul) = ?
                    AND status_publikasi <> 'terpublikasi'
            ");

            if (!$update) {
                throw new Exception('Gagal menyiapkan proses publikasi: ' . $koneksi->error);
            }

            $update->bind_param('sis', $nomorIsbn, $idPublish, $nidnBuku);
            $update->execute();

            if ($update->affected_rows < 1) {
                $update->close();
                throw new Exception('Data belum berubah. Pastikan pengajuan belum dipublikasikan.');
            }

            $update->close();

            $_SESSION['csrf_publish_isbn'] = bin2hex(random_bytes(32));

            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?publish=berhasil');
            exit;

        } catch (Throwable $ex) {
            $pesanPublish = $ex->getMessage();
            $jenisPesanPublish = 'danger';
        }
    }
}

if (($_GET['publish'] ?? '') === 'berhasil') {
    $pesanPublish = 'Nomor ISBN berhasil disimpan dan pengajuan telah dipublikasikan.';
    $jenisPesanPublish = 'success';
}

/* =========================================================
   AMBIL DATA PENGAJUAN
========================================================= */
try {

    /* =====================================================
       BUKU ISBN
    ===================================================== */
    if ($nidnBuku !== '') {

        $sqlBuku = "
            SELECT
                p.id_pengajuan,
                p.nama_pengusul,
                p.jurusan_pengusul,
                p.nidn_pengusul,
                p.judul_naskah,
                p.status_pengajuan,
                p.status_publikasi,
                p.nomor_isbn,
                p.tanggal_publikasi,
                p.tanggal_pengajuan,

                v.status_verifikasi,
                v.catatan_admin AS catatan_verifikasi,
                v.tanggal_verifikasi,
                v.jurusan_reviewer,
                v.id_reviewer,
                r.nama AS nama_reviewer,

                (
                    SELECT kab.catatan_admin
                    FROM keputusan_admin_buku kab
                    WHERE kab.id_pengajuan = p.id_pengajuan
                    ORDER BY kab.tanggal_keputusan DESC
                    LIMIT 1
                ) AS catatan_admin_p4m,

                (
                    SELECT kab.admin_username
                    FROM keputusan_admin_buku kab
                    WHERE kab.id_pengajuan = p.id_pengajuan
                    ORDER BY kab.tanggal_keputusan DESC
                    LIMIT 1
                ) AS admin_username_p4m,

                (
                    SELECT kab.tanggal_keputusan
                    FROM keputusan_admin_buku kab
                    WHERE kab.id_pengajuan = p.id_pengajuan
                    ORDER BY kab.tanggal_keputusan DESC
                    LIMIT 1
                ) AS tanggal_catatan_admin

            FROM pengajuan_buku_isbn p
            LEFT JOIN verifikasi_buku_isbn v
                ON v.id_pengajuan = p.id_pengajuan
            LEFT JOIN reviewer r
                ON r.id_reviewer = v.id_reviewer
            WHERE TRIM(p.nidn_pengusul) = ?
            ORDER BY p.tanggal_pengajuan DESC
        ";

        $stmt = $koneksi->prepare($sqlBuku);

        if (!$stmt) {
            throw new Exception('Query Buku ISBN: ' . $koneksi->error);
        }

        $stmt->bind_param('s', $nidnBuku);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $id = (int)$row['id_pengajuan'];
            $statusVerifikasi = normalisasiStatus($row['status_verifikasi'] ?? '');

            $item = [
                'id' => 'buku_' . $id,
                'id_pengajuan' => $id,
                'jenis' => 'Buku ISBN',
                'judul' => $row['judul_naskah'],
                'jurusan' => $row['jurusan_pengusul'] ?: '-',

                'status_raw' => $row['status_verifikasi'] ?? '',
                'status_publikasi' => $row['status_publikasi'] ?? '',

                'reviewer' => trim((string)($row['nama_reviewer'] ?? '')),

                'tanggal' => $row['tanggal_pengajuan'],
                'tanggal_pengajuan' => $row['tanggal_pengajuan'],
                'tanggal_verifikasi' => $row['tanggal_verifikasi'] ?? null,

                'catatan_verifikasi' => trim((string)($row['catatan_verifikasi'] ?? '')),
                'catatan_admin' => trim((string)($row['catatan_admin_p4m'] ?? '')),
                'admin_username' => trim((string)($row['admin_username_p4m'] ?? '')),
                'tanggal_catatan_admin' => $row['tanggal_catatan_admin'] ?? null,

                'nomor_isbn' => $row['nomor_isbn'] ?? '',
                'tanggal_publikasi' => $row['tanggal_publikasi'] ?? null,

                'catatan' => [],
                'keputusan' => [],
                'keputusan_terakhir' => '',
                'tanggal_penilaian' => null,

                'riwayat' => [],
                'boleh_publish' => false,
                'reviewer_tersedia' => false,
                'ada_penilaian' => false
            ];

            $item['riwayat'][] = [
                'tanggal' => $row['tanggal_pengajuan'],
                'status' => 'Pengajuan Dikirim',
                'keterangan' => 'Pengajuan buku ISBN berhasil dikirim.'
            ];

            if ($statusVerifikasi !== '') {
                if (!empty($row['tanggal_verifikasi'])) {
                    $item['riwayat'][] = [
                        'tanggal' => $row['tanggal_verifikasi'],
                        'status' => 'Verifikasi Admin',
                        'keterangan' => 'Status verifikasi: ' . $row['status_verifikasi']
                    ];
                }
            }

            /*
             * Reviewer hanya diproses setelah diterima admin.
             */
            if ($statusVerifikasi === 'diterima') {

                $item['reviewer_tersedia'] = $item['reviewer'] !== '';

                $stmtNilai = $koneksi->prepare("
                    SELECT
                        id_penilaian,
                        tahap_reviewer,
                        jenis_isi,
                        nilai_reviewer,
                        catatan_reviewer,
                        keputusan,
                        status_penilaian,
                        tanggal_penilaian
                    FROM penilaian_buku
                    WHERE id_pengajuan = ?
                    ORDER BY tahap_reviewer ASC, jenis_isi ASC
                ");

                if (!$stmtNilai) {
                    throw new Exception('Query penilaian buku: ' . $koneksi->error);
                }

                $stmtNilai->bind_param('i', $id);
                $stmtNilai->execute();

                $resultNilai = $stmtNilai->get_result();

                $namaJenis = [
                    'isi_buku' => 'Isi Buku',
                    'pedoman_panduan' => 'Pedoman dan Panduan'
                ];

                while ($nilai = $resultNilai->fetch_assoc()) {

                    $item['ada_penilaian'] = true;

                    $jenis = $namaJenis[$nilai['jenis_isi']] ?? $nilai['jenis_isi'];

                    $catatanReviewer = trim((string)($nilai['catatan_reviewer'] ?? ''));

                    if ($catatanReviewer !== '') {
                        $item['catatan'][] = [
                            'jenis' => $jenis,
                            'catatan' => $catatanReviewer,
                            'tanggal' => $nilai['tanggal_penilaian'],
                            'keputusan' => $nilai['keputusan']
                        ];
                    }

                    if (trim((string)$nilai['keputusan']) !== '') {
                        $item['keputusan'][] = $nilai['keputusan'];
                        $item['keputusan_terakhir'] = $nilai['keputusan'];
                    }

                    if (!empty($nilai['tanggal_penilaian'])) {
                        $item['tanggal_penilaian'] = $nilai['tanggal_penilaian'];

                        $item['riwayat'][] = [
                            'tanggal' => $nilai['tanggal_penilaian'],
                            'status' => 'Penilaian ' . $jenis,
                            'keterangan' => trim((string)$nilai['keputusan']) !== ''
                                ? 'Keputusan reviewer: ' . $nilai['keputusan']
                                : 'Penilaian reviewer tercatat.'
                        ];
                    }
                }

                $stmtNilai->close();
            }

            $semuaDirekomendasikan = !empty($item['keputusan']);

            foreach ($item['keputusan'] as $keputusan) {
                if (!keputusanDirekomendasikan($keputusan)) {
                    $semuaDirekomendasikan = false;
                    break;
                }
            }

            $item['boleh_publish'] =
                $semuaDirekomendasikan &&
                $item['catatan_admin'] !== '' &&
                $statusVerifikasi === 'diterima' &&
                normalisasiStatus($row['status_publikasi']) !== 'terpublikasi';

            if (
                $statusVerifikasi === 'diterima' &&
                $item['catatan_admin'] !== '' &&
                !empty($item['tanggal_catatan_admin'])
            ) {
                $item['riwayat'][] = [
                    'tanggal' => $item['tanggal_catatan_admin'],
                    'status' => 'Catatan Admin P4M',
                    'keterangan' => 'Admin P4M memberikan informasi terkait pengajuan.'
                ];
            }

            if (normalisasiStatus($row['status_publikasi']) === 'terpublikasi') {
                if (!empty($row['tanggal_publikasi'])) {
                    $item['riwayat'][] = [
                        'tanggal' => $row['tanggal_publikasi'],
                        'status' => 'Publikasi Buku',
                        'keterangan' => 'Buku telah dipublikasikan dengan nomor ISBN ' . ($row['nomor_isbn'] ?: '-')
                    ];
                }
            }

            $pengajuan[] = $item;
        }

        $stmt->close();
    }

    /* =====================================================
       VIDEO DIGITAL
    ===================================================== */
    if ($nidnVideo !== '') {

        $sqlVideo = "
            SELECT
                p.id_pengajuan,
                p.nama_pengusul,
                p.nidn_pengusul,
                p.jurusan_pengusul,
                p.mata_kuliah,
                p.status_pengajuan,
                p.status_publikasi,
                p.tanggal_pengajuan,

                v.status_verifikasi,
                v.catatan_admin,
                v.tanggal_verifikasi,
                v.id_reviewer,
                r.nama AS nama_reviewer

            FROM pengajuan_video_digital p
            LEFT JOIN verifikasi_video_digital v
                ON v.id_pengajuan = p.id_pengajuan
            LEFT JOIN reviewer r
                ON r.id_reviewer = v.id_reviewer
            WHERE TRIM(p.nidn_pengusul) = ?
            ORDER BY p.tanggal_pengajuan DESC
        ";

        $stmt = $koneksi->prepare($sqlVideo);

        if (!$stmt) {
            throw new Exception('Query Video Digital: ' . $koneksi->error);
        }

        $stmt->bind_param('s', $nidnVideo);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $id = (int)$row['id_pengajuan'];
            $statusVerifikasi = normalisasiStatus($row['status_verifikasi'] ?? '');

            $item = [
                'id' => 'video_' . $id,
                'id_pengajuan' => $id,
                'jenis' => 'Video Digital',
                'judul' => $row['mata_kuliah'],
                'jurusan' => $row['jurusan_pengusul'] ?: '-',

                'status_raw' => $row['status_verifikasi'] ?? '',
                'status_publikasi' => $row['status_publikasi'] ?? '',

                'reviewer' => trim((string)($row['nama_reviewer'] ?? '')),

                'tanggal' => $row['tanggal_pengajuan'],
                'tanggal_pengajuan' => $row['tanggal_pengajuan'],
                'tanggal_verifikasi' => $row['tanggal_verifikasi'] ?? null,

                'catatan_verifikasi' => trim((string)($row['catatan_admin'] ?? '')),
                'catatan_admin' => '',

                'catatan' => '',
                'kriteria' => [],

                'keputusan' => [],
                'keputusan_terakhir' => '',
                'tanggal_penilaian' => null,

                'riwayat' => [],
                'ada_penilaian' => false,
                'reviewer_tersedia' => false
            ];

            $item['riwayat'][] = [
                'tanggal' => $row['tanggal_pengajuan'],
                'status' => 'Pengajuan Dikirim',
                'keterangan' => 'Pengajuan video digital berhasil dikirim.'
            ];

            if (
                $statusVerifikasi !== '' &&
                !empty($row['tanggal_verifikasi'])
            ) {
                $item['riwayat'][] = [
                    'tanggal' => $row['tanggal_verifikasi'],
                    'status' => 'Verifikasi Admin',
                    'keterangan' => 'Status verifikasi: ' . $row['status_verifikasi']
                ];
            }

            /*
             * Penilaian video hanya diambil setelah diterima admin.
             */
            if ($statusVerifikasi === 'diterima') {

                $stmtNilai = $koneksi->prepare("
                    SELECT
                        id_penilaian,
                        nama_reviewer,
                        nilai_akhir,
                        keputusan,
                        skor_detail_json,
                        detail_nilai,
                        catatan_reviewer,
                        status_penilaian,
                        tanggal_penilaian
                    FROM penilaian_video_digital
                    WHERE id_pengajuan = ?
                    ORDER BY tanggal_penilaian DESC, id_penilaian DESC
                ");

                if (!$stmtNilai) {
                    throw new Exception('Query penilaian video: ' . $koneksi->error);
                }

                $stmtNilai->bind_param('i', $id);
                $stmtNilai->execute();

                $resultNilai = $stmtNilai->get_result();
                $nilaiTerbaru = null;

                while ($nilai = $resultNilai->fetch_assoc()) {

                    $item['ada_penilaian'] = true;

                    if ($nilaiTerbaru === null) {
                        $nilaiTerbaru = $nilai;
                    }

                    if (!empty($nilai['tanggal_penilaian'])) {
                        $item['riwayat'][] = [
                            'tanggal' => $nilai['tanggal_penilaian'],
                            'status' => 'Penilaian Reviewer',
                            'keterangan' => trim((string)$nilai['keputusan']) !== ''
                                ? 'Keputusan: ' . $nilai['keputusan']
                                : 'Penilaian reviewer tercatat.'
                        ];
                    }
                }

                if ($nilaiTerbaru !== null) {

                    if (!empty($nilaiTerbaru['nama_reviewer'])) {
                        $item['reviewer'] = $nilaiTerbaru['nama_reviewer'];
                    }

                    $item['tanggal_penilaian'] =
                        $nilaiTerbaru['tanggal_penilaian'] ?: null;

                    $item['tanggal'] =
                        $nilaiTerbaru['tanggal_penilaian'] ?: $item['tanggal'];

                    $item['catatan'] = trim(
                        (string)($nilaiTerbaru['catatan_reviewer'] ?? '')
                    );

                    if (trim((string)$nilaiTerbaru['keputusan']) !== '') {
                        $item['keputusan'][] = $nilaiTerbaru['keputusan'];
                        $item['keputusan_terakhir'] = $nilaiTerbaru['keputusan'];
                    }

                    $jsonKriteria =
                        $nilaiTerbaru['detail_nilai'] ?:
                        $nilaiTerbaru['skor_detail_json'];

                    $item['kriteria'] = ambilKriteriaVideo(
                        decodeJson($jsonKriteria)
                    );
                }

                $stmtNilai->close();
            }

            $pengajuan[] = $item;
        }

        $stmt->close();
    }

    usort($pengajuan, function ($a, $b) {
        return strtotime($b['tanggal_pengajuan'] ?: '1970-01-01')
            <=> strtotime($a['tanggal_pengajuan'] ?: '1970-01-01');
    });

} catch (Throwable $ex) {
    error_log('Status penilaian dosen: ' . $ex->getMessage());
    $errorDatabase = true;
    $errorMessage = $ex->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Status &amp; Hasil Penilaian — P4M Polibatam</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

<style>
:root {
    --ink:#0f172a;
    --ink-soft:#5b6b82;
    --line:#e3eaf3;
    --brand:#0b3b6f;
    --brand-2:#1d6fb8;
    --brand-tint:#eaf2fc;
    --teal:#0f766e;
    --teal-tint:#e6faf3;
    --amber:#b45309;
    --amber-tint:#fff6e0;
    --red:#b42318;
    --red-tint:#fff0ee;
    --surface:#fff;
    --shadow-sm:0 1px 2px rgba(11,59,111,.05),0 4px 14px rgba(11,59,111,.05);
    --shadow-md:0 2px 4px rgba(11,59,111,.05),0 16px 40px rgba(11,59,111,.10);
}

body {
    background:
        radial-gradient(900px 420px at 100% -80px,rgba(29,111,184,.10),transparent 70%),
        radial-gradient(700px 380px at -10% 20%,rgba(15,118,110,.06),transparent 70%),
        #f4f7fc;
    background-attachment:fixed;
    font-family:'Plus Jakarta Sans',sans-serif;
    color:var(--ink);
    overflow-x:hidden;
    -webkit-font-smoothing:antialiased;
}

h1,h2,h3,h4,h5,.serif {font-family:'Source Serif 4',Georgia,serif}
.main-content {margin-left:250px;min-height:100vh}
.content-area {padding:32px}

.page-head {
    position:relative;overflow:hidden;margin-bottom:22px;padding:28px 32px;
    border-radius:22px;color:#fff;
    background:linear-gradient(120deg,#0b3b6f,#14589f 55%,#1d6fb8);
    box-shadow:var(--shadow-md)
}
.page-head::before {
    content:'';position:absolute;right:-70px;top:-90px;width:280px;height:280px;
    border-radius:50%;
    background:radial-gradient(circle at 30% 30%,rgba(255,255,255,.22),transparent 70%)
}
.page-head::after {
    content:'';position:absolute;right:120px;bottom:-110px;width:220px;height:220px;
    border-radius:50%;border:1px solid rgba(255,255,255,.18)
}
.page-head>* {position:relative;z-index:1}
.page-head .eyebrow {
    display:inline-block;font-size:.74rem;font-weight:600;letter-spacing:.04em;
    color:#dcebfb;background:rgba(255,255,255,.14);
    border:1px solid rgba(255,255,255,.22);
    padding:.28rem .75rem;border-radius:999px;margin-bottom:10px
}
.page-head h3 {font-weight:700;font-size:1.85rem;margin:0;color:#fff}
.page-head .breadcrumb {
    font-size:.82rem;margin:0;padding:.45rem .9rem;border-radius:999px;
    background:rgba(255,255,255,.12)
}
.page-head .breadcrumb a {color:#dcebfb;text-decoration:none}
.page-head .breadcrumb a:hover {color:#fff}
.page-head .breadcrumb-item.active {color:#fff;font-weight:600}
.page-head .breadcrumb-item+.breadcrumb-item::before {color:rgba(255,255,255,.55)}

.btn-back {
    display:inline-flex;align-items:center;gap:.5rem;border:1px solid var(--line);
    border-radius:12px;padding:.65rem 1.15rem;font-size:.875rem;font-weight:600;
    color:var(--ink);background:#fff;text-decoration:none;box-shadow:var(--shadow-sm);
    transition:all .18s ease
}
.btn-back:hover {border-color:var(--brand-2);color:var(--brand);background:var(--brand-tint)}
.btn-back i {transition:transform .18s ease}
.btn-back:hover i {transform:translateX(-3px)}

.alert {border:0;border-radius:14px;box-shadow:var(--shadow-sm);font-size:.9rem}
.alert-success {background:#e6faf3;color:#0b5d4f;border-left:4px solid #10b981}
.alert-danger {background:var(--red-tint);color:#8a1c12;border-left:4px solid #ef4444}
.alert-warning {background:var(--amber-tint);color:#8a4310;border-left:4px solid #f59e0b}

.table-wrap {
    background:var(--surface);border:1px solid var(--line);
    border-radius:20px;overflow:hidden;box-shadow:var(--shadow-md)
}
.table-clean {width:100%;margin:0;border-collapse:separate;border-spacing:0;font-size:.9rem}
.table-clean thead th {
    background:linear-gradient(180deg,#f7faff,#eff4fb);color:var(--ink-soft);
    font-size:.74rem;font-weight:700;letter-spacing:.06em;
    padding:16px 18px;border-bottom:1px solid var(--line);white-space:nowrap
}
.table-clean tbody td {
    padding:18px;border-bottom:1px solid #eef2f8;vertical-align:middle;
    line-height:1.55;transition:background .18s ease
}
.table-clean tbody tr:last-child td {border-bottom:none}
.table-clean tbody tr:hover td {background:#f6faff}
.table-clean tbody tr:hover td:first-child {box-shadow:inset 3px 0 0 var(--brand-2)}
.col-no {width:56px;color:var(--ink-soft);font-weight:700}
.col-title {font-weight:600;min-width:200px;color:var(--ink)}
.col-major {color:var(--ink-soft);min-width:130px}
.col-status {width:200px}
.col-action {width:120px;text-align:right}

.type-badge,.status-badge {
    display:inline-flex;align-items:center;gap:.45rem;font-size:.78rem;
    font-weight:600;padding:.4rem .85rem;border-radius:999px;white-space:nowrap
}
.type-badge {border-radius:10px;border:1px solid transparent}
.type-badge.is-video {background:var(--red-tint);color:var(--red);border-color:#fdd8d3}
.type-badge.is-book {background:var(--teal-tint);color:var(--teal);border-color:#c5efe0}
.status-badge {border:1px solid transparent;transition:all .18s ease}
.status-badge:hover {transform:translateY(-1px);box-shadow:0 6px 16px rgba(15,23,42,.10)}
.status-badge .bi-circle-fill {font-size:.5rem}
.status-forward {background:var(--brand-tint);color:var(--brand);border-color:#cfe1f6}
.status-revisi {background:var(--red-tint);color:var(--red);border-color:#fdd8d3}
.status-wait {background:var(--amber-tint);color:var(--amber);border-color:#fbe3ad}
.status-review {background:#eef2f7;color:#475569;border-color:#dde4ee}

.btn-xs {
    display:inline-flex;align-items:center;gap:.4rem;border-radius:10px;
    padding:.5rem .95rem;font-size:.8rem;font-weight:600;text-decoration:none;
    border:1px solid var(--line);background:#fff;color:var(--ink);
    white-space:nowrap;cursor:pointer;transition:all .18s ease
}
.btn-xs:hover {
    border-color:transparent;color:#fff;
    background:linear-gradient(120deg,var(--brand),var(--brand-2));
    box-shadow:0 8px 18px rgba(29,111,184,.28);transform:translateY(-1px)
}

.modal-content {border:0;border-radius:22px;overflow:hidden;box-shadow:0 30px 80px rgba(15,23,42,.30)}
.modal-header {
    background:linear-gradient(180deg,#f3f8ff,#fff);
    border-bottom:1px solid var(--line);padding:22px 28px
}
.modal-header .modal-title {font-family:'Source Serif 4',serif;font-size:1.18rem;font-weight:700}
.modal-header .modal-title i {
    display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;
    border-radius:11px;margin-right:.55rem!important;background:var(--brand-tint);
    color:var(--brand-2)!important;font-size:1.05rem
}
.modal-body {padding:28px}
.modal-footer {border-top:1px solid var(--line);padding:16px 28px;background:#fafcff}
.modal-backdrop.show {opacity:.45}

.review-meta {
    font-size:.84rem;color:var(--ink-soft);margin-bottom:24px;padding:16px 20px;
    line-height:1.95;background:linear-gradient(135deg,#f5f9ff,#f0f6fd);
    border:1px solid var(--line);border-radius:14px
}
.review-meta strong {color:var(--ink)}
.detail-section-title {font-size:.78rem;font-weight:700;letter-spacing:.05em;color:var(--ink-soft);margin-bottom:14px}

.history-list {position:relative;padding-left:24px;border-left:2px solid #dbe6f3;margin-left:8px}
.history-item {
    position:relative;padding:14px 16px;margin-bottom:14px;
    background:#f8fbff;border:1px solid var(--line);border-radius:14px
}
.history-item:last-child {margin-bottom:0}
.history-item::before {
    content:'';position:absolute;width:14px;height:14px;border-radius:50%;
    background:linear-gradient(135deg,var(--brand),var(--brand-2));
    border:3px solid #fff;left:-33px;top:18px;box-shadow:0 0 0 2px var(--brand-2)
}
.history-item strong {display:block;font-size:.86rem;margin-bottom:3px}
.history-item small {color:var(--ink-soft);font-size:.75rem}
.history-item p {color:var(--ink-soft);font-size:.82rem;margin:6px 0 0;line-height:1.55}

.empty-state {text-align:center;padding:64px 20px;color:var(--ink-soft)}
.empty-state i {
    display:inline-flex;align-items:center;justify-content:center;width:78px;height:78px;
    border-radius:24px;margin-bottom:16px;background:linear-gradient(135deg,#eaf2fc,#f6faff);
    color:var(--brand-2);font-size:2.1rem;border:1px solid var(--line)
}
.empty-state strong {display:block;color:var(--ink);font-size:1rem}

.timeline-item {position:relative;padding-left:46px;padding-bottom:30px}
.timeline-item:last-child {padding-bottom:0}
.timeline-item::before {
    content:'';position:absolute;left:14px;top:32px;bottom:-2px;width:2px;
    background:linear-gradient(180deg,var(--brand-2),#cfe0f3);border-radius:2px
}
.timeline-item:last-child::before {display:none}
.timeline-dot {
    position:absolute;left:0;top:2px;width:30px;height:30px;border-radius:50%;
    background:linear-gradient(135deg,var(--brand),var(--brand-2));
    border:3px solid #fff;box-shadow:0 0 0 2px #cfe0f3,0 6px 14px rgba(29,111,184,.30);
    display:flex;align-items:center;justify-content:center;color:#fff;font-size:.85rem
}
.timeline-content {
    padding:14px 18px 16px;background:#fff;border:1px solid var(--line);
    border-radius:16px;box-shadow:var(--shadow-sm)
}
.timeline-label {
    display:inline-block;font-size:.72rem;font-weight:700;letter-spacing:.03em;
    color:var(--brand-2);background:var(--brand-tint);
    padding:.2rem .6rem;border-radius:999px;margin-bottom:8px
}
.timeline-content strong {display:block;font-size:.95rem;margin-bottom:2px}
.timeline-content small {display:block;color:var(--ink-soft);font-size:.76rem;margin-bottom:6px}
.timeline-content p {color:var(--ink-soft);font-size:.83rem;margin:0 0 10px;line-height:1.55}
.timeline-actions {display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}

.btn-timeline {
    display:inline-flex;align-items:center;gap:.35rem;border:1px solid #cfe0f3;
    border-radius:10px;padding:.45rem .9rem;font-size:.78rem;font-weight:600;
    color:var(--brand);background:#fff;text-decoration:none;cursor:pointer;transition:all .18s ease
}
.btn-timeline:hover {
    border-color:transparent;background:linear-gradient(120deg,var(--brand),var(--brand-2));
    color:#fff;box-shadow:0 8px 18px rgba(29,111,184,.25)
}

/* NOTE MODAL */
.note-modal-icon {
    width:48px;height:48px;display:flex;align-items:center;justify-content:center;
    border-radius:14px;background:var(--brand-tint);color:var(--brand-2);font-size:1.3rem;
    flex-shrink:0
}
.note-modal-content {
    padding:20px;border:1px solid var(--line);border-radius:16px;
    background:#f8fbff;color:#334155;font-size:.9rem;line-height:1.8;
    white-space:pre-line;overflow-wrap:anywhere
}
.note-modal-meta {
    color:var(--ink-soft);font-size:.78rem;margin-bottom:14px
}

/* HASIL PENILAIAN */
.result-feedback-overlay {
    position:fixed;inset:0;z-index:3000;background:rgba(11,30,58,.55);
    backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;
    padding:20px;animation:feedbackFade .18s ease-out
}
.result-feedback-card {
    position:relative;overflow:hidden;width:min(460px,100%);border-radius:26px;
    background:#fff;padding:36px 30px 28px;text-align:center;
    box-shadow:0 30px 80px rgba(15,23,42,.35);
    animation:feedbackPop .26s cubic-bezier(.2,.9,.3,1.2)
}
.result-feedback-card::before {content:'';position:absolute;left:0;right:0;top:0;height:7px}
.result-feedback-card.success::before {background:linear-gradient(90deg,#10b981,#34d399)}
.result-feedback-card.failed::before {background:linear-gradient(90deg,#dc2626,#f87171)}
.result-feedback-card.pending::before {background:linear-gradient(90deg,#64748b,#94a3b8)}
.result-feedback-card.revision::before {background:linear-gradient(90deg,#d97706,#fbbf24)}

.result-feedback-icon {
    width:84px;height:84px;margin:0 auto 16px;border-radius:50%;
    display:flex;align-items:center;justify-content:center;font-size:2.7rem
}
.result-feedback-card.success .result-feedback-icon {color:#16a34a;background:#e6faf0;box-shadow:0 0 0 10px #f1fcf6}
.result-feedback-card.failed .result-feedback-icon {color:#dc2626;background:#feeceb;box-shadow:0 0 0 10px #fff5f4}
.result-feedback-card.pending .result-feedback-icon {color:#64748b;background:#eef2f7;box-shadow:0 0 0 10px #f6f8fb}
.result-feedback-card.revision .result-feedback-icon {color:#b45309;background:#fff6e0;box-shadow:0 0 0 10px #fffbeb}

.result-feedback-card h3 {font-weight:800;font-size:1.4rem;margin:0 0 10px}
.result-feedback-card.success h3 {color:#15803d}
.result-feedback-card.failed h3 {color:#b91c1c}
.result-feedback-card.pending h3 {color:#475569}
.result-feedback-card.revision h3 {color:#b45309}

.result-feedback-card p {color:#52627a;font-size:.94rem;line-height:1.75;margin:0 0 24px}
.result-feedback-close {
    border:0;border-radius:12px;padding:11px 32px;font-weight:700;color:#fff;
    background:#334155;min-width:120px;transition:all .18s ease
}
.result-feedback-close:hover {transform:translateY(-1px);box-shadow:0 10px 22px rgba(15,23,42,.25)}
.result-feedback-card.success .result-feedback-close {background:linear-gradient(120deg,#059669,#16a34a)}
.result-feedback-card.failed .result-feedback-close {background:linear-gradient(120deg,#dc2626,#ef4444)}
.result-feedback-card.revision .result-feedback-close {background:linear-gradient(120deg,#d97706,#f59e0b)}

@keyframes feedbackFade {from{opacity:0}to{opacity:1}}
@keyframes feedbackPop {from{opacity:0;transform:translateY(14px) scale(.94)}to{opacity:1;transform:translateY(0) scale(1)}}

.confetti-piece {
    position:fixed;top:-15px;width:9px;height:13px;z-index:4000;
    pointer-events:none;animation:fall 2.8s linear forwards
}
@keyframes fall {to{transform:translateY(110vh) rotate(720deg);opacity:0}}

.btn-xs:focus-visible,.btn-back:focus-visible,.btn-timeline:focus-visible,
.status-badge:focus-visible,.result-feedback-close:focus-visible {
    outline:3px solid rgba(29,111,184,.35);outline-offset:2px
}

@media(prefers-reduced-motion:reduce) {
    *,*::before,*::after {animation:none!important;transition:none!important}
}
@media(max-width:991.98px) {
    .table-clean thead {display:none}
    .table-clean tbody td {display:block;padding:10px 18px;border-bottom:none}
    .table-clean tbody tr {display:block;border-bottom:1px solid var(--line);padding:12px 0}
    .table-clean tbody tr:hover td:first-child {box-shadow:none}
    .table-clean tbody td::before {
        content:attr(data-label);display:block;font-size:.72rem;font-weight:700;
        letter-spacing:.04em;color:var(--ink-soft);margin-bottom:4px
    }
    .col-action {text-align:left;width:auto}
    .col-status {width:auto}
}
@media(max-width:768px) {
    .main-content {margin-left:0}
    .content-area {padding:18px}
    .page-head {padding:22px 20px;border-radius:18px}
    .page-head h3 {font-size:1.5rem}
    .modal-body {padding:20px}
}
</style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
<?php include 'header.php'; ?>

<div class="content-area">

    <div class="page-head d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <div class="eyebrow">Penilaian</div>
            <h3>Status &amp; Hasil Penilaian</h3>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Penilaian</li>
            </ol>
        </nav>
    </div>

    <div class="mb-4">
        <a href="index.php" class="btn-back">
            <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    <?php if ($pesanPublish !== ''): ?>
        <div class="alert alert-<?= e($jenisPesanPublish) ?> alert-dismissible fade show" role="alert">
            <?= e($pesanPublish) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($errorDatabase): ?>

        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            Terjadi kesalahan saat mengambil data pengajuan.
            <?php if (isset($_GET['debug'])): ?>
                <hr><?= e($errorMessage) ?>
            <?php endif; ?>
        </div>

    <?php elseif ($nidnBuku === '' && $nidnVideo === ''): ?>

        <div class="alert alert-warning">
            Akun ini belum memiliki pemetaan NIDN untuk demo.
        </div>

    <?php else: ?>

        <div class="table-wrap">
            <div class="table-responsive">
                <table class="table-clean">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th>Jenis Fasilitasi</th>
                            <th>Judul Karya</th>
                            <th>Jurusan</th>
                            <th class="col-status">Status</th>
                            <th class="col-action">Detail</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($pengajuan)): ?>

                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="bi bi-folder2-open"></i>
                                    <strong>Belum Ada Pengajuan</strong>
                                    <p class="mb-0 mt-2">
                                        Pengajuan yang kamu kirim akan tampil di halaman ini.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($pengajuan as $index => $item): ?>
                            <?php
                            $isVideo = $item['jenis'] === 'Video Digital';
                            $typeClass = $isVideo ? 'is-video' : 'is-book';
                            $typeIcon = $isVideo ? 'bi-camera-video' : 'bi-book';

                            $hasilKeputusan = $item['keputusan'] ?? [];

                            $hasilAkhir = keputusanHasil(
                                $hasilKeputusan,
                                $item['status_publikasi'] ?? ''
                            );

                            if (normalisasiStatus($item['status_raw']) === 'ditolak') {
                                $hasilAkhir = 'failed';
                            }

                            [$labelStatus, $classStatus] = statusInfo(
                                $item['status_raw'],
                                $item['keputusan_terakhir'] ?? '',
                                $item['status_publikasi'] ?? ''
                            );

                            $modalId = 'modal_' . $item['id'];
                            ?>

                            <tr>
                                <td class="col-no" data-label="No"><?= $index + 1 ?></td>

                                <td data-label="Jenis">
                                    <span class="type-badge <?= $typeClass ?>">
                                        <i class="bi <?= $typeIcon ?>"></i>
                                        <?= e($item['jenis']) ?>
                                    </span>
                                </td>

                                <td class="col-title" data-label="Judul">
                                    <?= e($item['judul']) ?>
                                </td>

                                <td class="col-major" data-label="Jurusan">
                                    <?= e($item['jurusan']) ?>
                                </td>

                                <td class="col-status" data-label="Status">
                                    <button type="button"
                                        class="status-badge <?= $classStatus ?> border-0"
                                        data-bs-toggle="modal"
                                        data-bs-target="#history_<?= e($item['id']) ?>"
                                        title="Klik untuk melihat riwayat pengajuan">

                                        <i class="bi bi-circle-fill"></i>
                                        <?= e($labelStatus) ?>
                                        <i class="bi bi-clock-history ms-1"></i>
                                    </button>
                                </td>

                                <td class="col-action" data-label="Detail">
                                    <button type="button"
                                        class="btn-xs"
                                        data-bs-toggle="modal"
                                        data-bs-target="#<?= e($modalId) ?>">

                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- =================================================
             MODAL DETAIL PENGAJUAN
        ================================================== -->
        <?php foreach ($pengajuan as $item): ?>

            <?php
            $modalId = 'modal_' . $item['id'];

            $statusVerifikasi = normalisasiStatus($item['status_raw']);
            $isDiterimaAdmin = $statusVerifikasi === 'diterima';
            $isDitolakAdmin = $statusVerifikasi === 'ditolak';

            $adaCatatanVerifikasi =
                trim((string)($item['catatan_verifikasi'] ?? '')) !== '';

            $adaCatatanAdmin =
                trim((string)($item['catatan_admin'] ?? '')) !== '';

            $adaReviewer =
                trim((string)($item['reviewer'] ?? '')) !== '';

            $adaPenilaian = !empty($item['ada_penilaian']);
            $adaKeputusan = !empty($item['keputusan']);

            $hasilAkhir = keputusanHasil(
                $item['keputusan'] ?? [],
                $item['status_publikasi'] ?? ''
            );

            if ($isDitolakAdmin) {
                $hasilAkhir = 'failed';
            }

            [$labelStatus, $classStatus] = statusInfo(
                $item['status_raw'],
                $item['keputusan_terakhir'] ?? '',
                $item['status_publikasi'] ?? ''
            );
            ?>

            <div class="modal fade"
                id="<?= e($modalId) ?>"
                tabindex="-1"
                aria-hidden="true">

                <div class="modal-dialog modal-dialog-centered modal-xl">
                    <div class="modal-content">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title">
                                    <i class="bi bi-clipboard-check text-primary me-2"></i>
                                    Detail Pengajuan
                                </h5>
                                <small class="text-muted">
                                    Informasi status dan hasil penilaian
                                </small>
                            </div>

                            <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                            </button>
                        </div>

                        <div class="modal-body">

                            <h5 class="fw-bold mb-1">
                                <?= e($item['judul']) ?>
                            </h5>

                            <div class="review-meta mt-2">
                                Jenis:
                                <strong><?= e($item['jenis']) ?></strong><br>

                                Jurusan:
                                <strong><?= e($item['jurusan']) ?></strong><br>

                                Status:
                                <strong><?= e($labelStatus) ?></strong><br>

                                <?php if ($adaReviewer && $isDiterimaAdmin): ?>
                                    Reviewer:
                                    <strong><?= e($item['reviewer']) ?></strong><br>
                                <?php endif; ?>

                                Tanggal Pengajuan:
                                <strong><?= e(tanggalID($item['tanggal_pengajuan'])) ?></strong>
                            </div>

                            <div class="timeline-wrapper">

                                <!-- TAHAP 1 -->
                                <div class="timeline-item">
                                    <div class="timeline-dot">
                                        <i class="bi bi-send-check"></i>
                                    </div>

                                    <div class="timeline-content">
                                        <div class="timeline-label">Tahap 1</div>

                                        <strong>Pengajuan Berhasil Dikirim</strong>

                                        <small>
                                            <?= e(tanggalID($item['tanggal_pengajuan'])) ?>
                                        </small>

                                        <p class="mb-0">
                                            Pengajuan <?= e(strtolower($item['jenis'])) ?>
                                            telah berhasil dikirim dan menunggu proses dari Admin P4M.
                                        </p>
                                    </div>
                                </div>

                                <!-- TAHAP 2: VERIFIKASI ADMIN -->
                                <?php if ($statusVerifikasi !== ''): ?>

                                    <div class="timeline-item">
                                        <div class="timeline-dot">
                                            <?php if ($isDitolakAdmin): ?>
                                                <i class="bi bi-x-lg"></i>
                                            <?php else: ?>
                                                <i class="bi bi-shield-check"></i>
                                            <?php endif; ?>
                                        </div>

                                        <div class="timeline-content">

                                            <div class="timeline-label">Tahap 2</div>

                                            <?php if ($isDitolakAdmin): ?>
                                                <strong>Pengajuan Tidak Dapat Dilanjutkan</strong>
                                            <?php elseif ($isDiterimaAdmin): ?>
                                                <strong>Pengajuan Diterima Admin</strong>
                                            <?php else: ?>
                                                <strong>Pengajuan Sedang Diverifikasi</strong>
                                            <?php endif; ?>

                                            <small>
                                                <?= e(tanggalID($item['tanggal_verifikasi'] ?? null)) ?>
                                            </small>

                                            <?php if ($isDitolakAdmin): ?>

                                                <p class="mb-0">
                                                    Mohon maaf, pengajuan kamu belum dapat diterima
                                                    oleh Admin P4M. Tahapan penilaian reviewer
                                                    tidak dilanjutkan.
                                                </p>

                                            <?php elseif ($isDiterimaAdmin): ?>

                                                <p class="mb-0">
                                                    Pengajuan kamu telah melewati verifikasi Admin P4M
                                                    dan dapat dilanjutkan ke tahap berikutnya.
                                                </p>

                                            <?php else: ?>

                                                <p class="mb-0">
                                                    Pengajuan kamu sedang diperiksa oleh Admin P4M.
                                                    Silakan menunggu informasi selanjutnya.
                                                </p>

                                            <?php endif; ?>

                                            <!-- CATATAN VERIFIKASI TIDAK DITAMPILKAN LANGSUNG -->
                                            <?php if ($adaCatatanVerifikasi): ?>

                                                <div class="timeline-actions">
                                                    <button type="button"
                                                        class="btn-timeline"
                                                        onclick="bukaCatatan(
                                                            'catatan_verifikasi_<?= e($item['id']) ?>',
                                                            'Catatan Verifikasi Admin',
                                                            '<?= e(tanggalID($item['tanggal_verifikasi'] ?? null)) ?>'
                                                        )">

                                                        <i class="bi bi-chat-left-text"></i>
                                                        Lihat Catatan
                                                    </button>
                                                </div>

                                                <div id="catatan_verifikasi_<?= e($item['id']) ?>"
                                                    class="d-none"><?= e($item['catatan_verifikasi']) ?></div>

                                            <?php endif; ?>

                                            <?php if ($isDitolakAdmin): ?>

                                                <div class="timeline-actions">
                                                    <button type="button"
                                                        class="btn-timeline"
                                                        onclick="tampilkanHasil(
                                                            '<?= e($modalId) ?>',
                                                            'failed',
                                                            'admin'
                                                        )">

                                                        <i class="bi bi-eye"></i>
                                                        Lihat Hasil
                                                    </button>
                                                </div>

                                            <?php endif; ?>

                                        </div>
                                    </div>

                                <?php endif; ?>

                                <!-- TAHAP 3: PENILAIAN REVIEWER -->
                                <?php if ($isDiterimaAdmin && $adaPenilaian): ?>

                                    <div class="timeline-item">

                                        <div class="timeline-dot">
                                            <i class="bi bi-star"></i>
                                        </div>

                                        <div class="timeline-content">

                                            <div class="timeline-label">Tahap 3</div>

                                            <strong>Penilaian Reviewer</strong>

                                            <small>
                                                <?= e(tanggalID($item['tanggal_penilaian'] ?? null)) ?>
                                            </small>

                                            <?php if ($adaReviewer): ?>
                                                <p>
                                                    Reviewer:
                                                    <strong><?= e($item['reviewer']) ?></strong>
                                                </p>
                                            <?php endif; ?>

                                            <?php if ($adaKeputusan): ?>

                                                <p class="mb-0">
                                                    Keputusan reviewer:
                                                    <strong>
                                                        <?= e($item['keputusan_terakhir']) ?>
                                                    </strong>
                                                </p>

                                            <?php else: ?>

                                                <p class="mb-0">
                                                    Penilaian reviewer telah tercatat.
                                                </p>

                                            <?php endif; ?>

                                            <!-- BUKU ISBN -->
                                            <?php if ($item['jenis'] === 'Buku ISBN'): ?>

                                                <?php if (
                                                    !empty($item['catatan']) &&
                                                    is_array($item['catatan'])
                                                ): ?>

                                                    <div class="timeline-actions">

                                                        <?php foreach ($item['catatan'] as $indexCatatan => $catatan): ?>

                                                            <?php
                                                            $noteId = 'catatan_buku_' . $item['id'] . '_' . $indexCatatan;
                                                            ?>

                                                            <button type="button"
                                                                class="btn-timeline"
                                                                onclick="bukaCatatan(
                                                                    '<?= e($noteId) ?>',
                                                                    'Catatan Reviewer — <?= e($catatan['jenis']) ?>',
                                                                    '<?= e(tanggalID($catatan['tanggal'] ?? null)) ?>'
                                                                )">

                                                                <i class="bi bi-chat-left-text"></i>
                                                                Lihat Catatan
                                                                — <?= e($catatan['jenis']) ?>

                                                            </button>

                                                            <div id="<?= e($noteId) ?>"
                                                                class="d-none"><?= e($catatan['catatan']) ?></div>

                                                        <?php endforeach; ?>

                                                    </div>

                                                <?php endif; ?>

                                            <!-- VIDEO DIGITAL -->
                                            <?php else: ?>

                                                <?php if (trim((string)$item['catatan']) !== ''): ?>

                                                    <div class="timeline-actions">

                                                        <button type="button"
                                                            class="btn-timeline"
                                                            onclick="bukaCatatan(
                                                                'catatan_video_<?= e($item['id']) ?>',
                                                                'Catatan Reviewer Video Digital',
                                                                '<?= e(tanggalID($item['tanggal_penilaian'] ?? null)) ?>'
                                                            )">

                                                            <i class="bi bi-chat-left-text"></i>
                                                            Lihat Catatan

                                                        </button>

                                                        <div id="catatan_video_<?= e($item['id']) ?>"
                                                            class="d-none"><?= e($item['catatan']) ?></div>

                                                    </div>

                                                <?php endif; ?>

                                                <?php if (!empty($item['kriteria'])): ?>

                                                    <div class="mt-3">
                                                        <div class="detail-section-title">
                                                            Rincian Penilaian
                                                        </div>

                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-bordered align-middle">

                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th>Kriteria</th>
                                                                        <th>Nilai</th>
                                                                        <th>Hasil</th>
                                                                    </tr>
                                                                </thead>

                                                                <tbody>
                                                                    <?php foreach ($item['kriteria'] as $kriteria): ?>

                                                                        <tr>
                                                                            <td><?= e($kriteria['nama']) ?></td>

                                                                            <td>
                                                                                <?= $kriteria['nilai'] !== null
                                                                                    ? e($kriteria['nilai'])
                                                                                    : '-' ?>
                                                                            </td>

                                                                            <td>
                                                                                <?= e($kriteria['hasil'] ?? '-') ?>
                                                                            </td>
                                                                        </tr>

                                                                    <?php endforeach; ?>
                                                                </tbody>

                                                            </table>
                                                        </div>
                                                    </div>

                                                <?php endif; ?>

                                            <?php endif; ?>

                                            <!-- LIHAT HASIL TETAP ADA -->
                                            <?php if ($adaKeputusan): ?>

                                                <div class="timeline-actions">

                                                    <button type="button"
                                                        class="btn-timeline"
                                                        onclick="tampilkanHasil(
                                                            '<?= e($modalId) ?>',
                                                            '<?= e($hasilAkhir) ?>',
                                                            'reviewer'
                                                        )">

                                                        <i class="bi bi-eye"></i>
                                                        Lihat Hasil

                                                    </button>

                                                </div>

                                            <?php endif; ?>

                                        </div>
                                    </div>

                                <?php endif; ?>

                                <!-- TAHAP 4: CATATAN ADMIN P4M -->
                                <?php if ($isDiterimaAdmin && $adaCatatanAdmin): ?>

                                    <div class="timeline-item">

                                        <div class="timeline-dot">
                                            <i class="bi bi-info-circle"></i>
                                        </div>

                                        <div class="timeline-content">

                                            <div class="timeline-label">Tahap 4</div>

                                            <strong>Informasi Admin P4M</strong>

                                            <small>
                                                <?= e(tanggalID($item['tanggal_catatan_admin'] ?? null)) ?>
                                            </small>

                                            <!-- CATATAN ADMIN JUGA HANYA MELALUI TOMBOL -->
                                            <div class="timeline-actions">

                                                <button type="button"
                                                    class="btn-timeline"
                                                    onclick="bukaCatatan(
                                                        'catatan_admin_<?= e($item['id']) ?>',
                                                        'Catatan Admin P4M',
                                                        '<?= e(tanggalID($item['tanggal_catatan_admin'] ?? null)) ?>'
                                                    )">

                                                    <i class="bi bi-chat-left-text"></i>
                                                    Lihat Catatan

                                                </button>

                                                <div id="catatan_admin_<?= e($item['id']) ?>"
                                                    class="d-none"><?= e($item['catatan_admin']) ?></div>

                                            </div>

                                        </div>
                                    </div>

                                <?php endif; ?>

                                <!-- TAHAP PUBLIKASI BUKU -->
                                <?php if (
                                    $item['jenis'] === 'Buku ISBN' &&
                                    normalisasiStatus($item['status_publikasi'] ?? '') === 'terpublikasi'
                                ): ?>

                                    <div class="timeline-item">

                                        <div class="timeline-dot">
                                            <i class="bi bi-bookmark-check"></i>
                                        </div>

                                        <div class="timeline-content">

                                            <div class="timeline-label">Tahap Publikasi</div>

                                            <strong>Buku Berhasil Dipublikasikan</strong>

                                            <small>
                                                <?= e(tanggalID($item['tanggal_publikasi'] ?? null)) ?>
                                            </small>

                                            <p class="mb-0">
                                                Nomor ISBN:
                                                <strong><?= e($item['nomor_isbn'] ?: '-') ?></strong>
                                            </p>

                                        </div>
                                    </div>

                                <?php endif; ?>

                                <!-- BUKU DIREKOMENDASIKAN -->
                                <?php if (
                                    $item['jenis'] === 'Buku ISBN' &&
                                    !empty($item['boleh_publish'])
                                ): ?>

                                    <div class="note-modal-content mt-2">
                                        <strong class="d-block mb-2">
                                            <i class="bi bi-check-circle text-success me-1"></i>
                                            Pengajuan Direkomendasikan
                                        </strong>

                                        Pengajuan buku kamu telah direkomendasikan.
                                        Silakan menunggu proses penerbitan atau informasi ISBN
                                        dari Admin P4M.
                                    </div>

                                <?php endif; ?>

                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button"
                                class="btn-xs"
                                data-bs-dismiss="modal">
                                Tutup
                            </button>
                        </div>

                    </div>
                </div>
            </div>

            <!-- =================================================
                 MODAL RIWAYAT
            ================================================== -->
            <div class="modal fade"
                id="history_<?= e($item['id']) ?>"
                tabindex="-1"
                aria-hidden="true">

                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title">
                                    <i class="bi bi-clock-history text-primary me-2"></i>
                                    Riwayat Pengajuan
                                </h5>

                                <small class="text-muted">
                                    <?= e($item['judul']) ?>
                                </small>
                            </div>

                            <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                            </button>
                        </div>

                        <div class="modal-body">

                            <div class="history-list">

                                <?php
                                $riwayatModal = $item['riwayat'] ?? [];

                                usort($riwayatModal, function ($a, $b) {
                                    return strtotime($a['tanggal'] ?: '1970-01-01')
                                        <=> strtotime($b['tanggal'] ?: '1970-01-01');
                                });
                                ?>

                                <?php if (!empty($riwayatModal)): ?>

                                    <?php foreach ($riwayatModal as $history): ?>

                                        <div class="history-item">

                                            <strong>
                                                <?= e($history['status']) ?>
                                            </strong>

                                            <small>
                                                <?= e(tanggalID($history['tanggal'])) ?>
                                            </small>

                                            <p>
                                                <?= e($history['keterangan']) ?>
                                            </p>

                                        </div>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <p class="text-muted mb-0">
                                        Belum ada riwayat pengajuan.
                                    </p>

                                <?php endif; ?>

                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button"
                                class="btn-xs"
                                data-bs-dismiss="modal">
                                Tutup
                            </button>
                        </div>

                    </div>
                </div>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
</div>

<!-- =========================================================
     MODAL LIHAT CATATAN
========================================================= -->
<div class="modal fade"
    id="modalLihatCatatan"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">

                <div class="d-flex align-items-center gap-3">

                    <div class="note-modal-icon">
                        <i class="bi bi-chat-left-text"></i>
                    </div>

                    <div>
                        <h5 class="modal-title mb-1" id="judulModalCatatan">
                            Catatan
                        </h5>

                        <small class="text-muted" id="tanggalModalCatatan">
                            Informasi catatan
                        </small>
                    </div>

                </div>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <div class="note-modal-content" id="isiModalCatatan"></div>

            </div>

            <div class="modal-footer">

                <button type="button"
                    class="btn-xs"
                    data-bs-dismiss="modal">
                    Tutup
                </button>

            </div>

        </div>
    </div>
</div>

<!-- =========================================================
     POPUP HASIL PENILAIAN
========================================================= -->
<div id="resultFeedbackOverlay"
    class="result-feedback-overlay"
    style="display:none"
    role="dialog"
    aria-modal="true"
    aria-labelledby="resultFeedbackTitle"
    onclick="if(event.target===this)tutupHasil()">

    <div id="resultFeedbackCard" class="result-feedback-card success">

        <div id="resultFeedbackIcon" class="result-feedback-icon">
            <i class="bi bi-check-circle-fill"></i>
        </div>

        <h3 id="resultFeedbackTitle">Selamat!</h3>

        <p id="resultFeedbackMessage"></p>

        <button type="button"
            class="result-feedback-close"
            onclick="tutupHasil()">
            Tutup
        </button>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById('toggleSidebar')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('show');
});

/* =========================================================
   MODAL LIHAT CATATAN
========================================================= */
function bukaCatatan(idElemen, judul, tanggal) {

    const sumber = document.getElementById(idElemen);

    const judulModal = document.getElementById('judulModalCatatan');
    const tanggalModal = document.getElementById('tanggalModalCatatan');
    const isiModal = document.getElementById('isiModalCatatan');

    if (!sumber || !judulModal || !tanggalModal || !isiModal) {
        return;
    }

    const isiCatatan = sumber.textContent.trim();

    if (isiCatatan === '') {
        return;
    }

    judulModal.textContent = judul;
    tanggalModal.textContent = tanggal || 'Tanggal tidak tersedia';

    /*
     * Menggunakan textContent agar isi catatan tidak
     * dieksekusi sebagai HTML.
     */
    isiModal.textContent = isiCatatan;

    const modalElement = document.getElementById('modalLihatCatatan');

    if (!modalElement) return;

    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    modal.show();
}

/* =========================================================
   LIHAT HASIL PENILAIAN
========================================================= */
function tampilkanHasil(modalId, hasil, sumber = 'reviewer') {

    const overlay = document.getElementById('resultFeedbackOverlay');
    const card = document.getElementById('resultFeedbackCard');
    const icon = document.getElementById('resultFeedbackIcon');
    const title = document.getElementById('resultFeedbackTitle');
    const message = document.getElementById('resultFeedbackMessage');

    if (!overlay || !card || !icon || !title || !message) return;

    card.className = 'result-feedback-card';

    if (hasil === 'success') {

        card.classList.add('success');

        icon.innerHTML = '<i class="bi bi-check-circle-fill"></i>';

        title.textContent = 'Selamat!';

        message.textContent =
            'Pengajuan kamu berhasil direkomendasikan oleh reviewer. ' +
            'Terima kasih sudah menyelesaikan proses pengajuan. ' +
            'Semangat untuk tahap berikutnya!';

        buatConfetti();

    } else if (hasil === 'revision') {

        card.classList.add('revision');

        icon.innerHTML = '<i class="bi bi-pencil-square"></i>';

        title.textContent = 'Direkomendasikan dengan Revisi';

        message.textContent =
            'Pengajuan kamu mendapatkan rekomendasi dengan revisi. ' +
            'Tetap semangat! Silakan perhatikan catatan reviewer ' +
            'sebagai panduan untuk melakukan perbaikan.';

    } else if (hasil === 'failed') {

        card.classList.add('failed');

        icon.innerHTML = '<i class="bi bi-x-circle-fill"></i>';

        title.textContent = 'Mohon Maaf';

        if (sumber === 'admin') {

            message.textContent =
                'Mohon maaf, pengajuan kamu belum dapat diterima oleh Admin P4M. ' +
                'Dengan demikian, pengajuan belum dapat dilanjutkan ke tahap ' +
                'penilaian reviewer. Jangan berkecil hati. Terima kasih telah ' +
                'mengajukan karya kamu. Semoga informasi yang diberikan dapat ' +
                'menjadi bahan evaluasi untuk pengajuan berikutnya.';

        } else {

            message.textContent =
                'Mohon maaf, pengajuan kamu belum dapat direkomendasikan oleh reviewer. ' +
                'Kami menghargai usaha dan waktu yang telah kamu berikan dalam proses ini. ' +
                'Jangan berkecil hati. Silakan jadikan catatan reviewer sebagai bahan ' +
                'evaluasi dan perbaikan untuk kesempatan berikutnya.';
        }

    } else {

        card.classList.add('pending');

        icon.innerHTML = '<i class="bi bi-hourglass-split"></i>';

        title.textContent = 'Penilaian Belum Selesai';

        message.textContent =
            'Hasil penilaian pengajuan kamu masih dalam proses. ' +
            'Silakan periksa kembali secara berkala untuk melihat ' +
            'perkembangan terbaru.';
    }

    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function tutupHasil() {

    const overlay = document.getElementById('resultFeedbackOverlay');

    if (overlay) {
        overlay.style.display = 'none';
    }

    document.body.style.overflow = '';
}

document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {
        tutupHasil();
    }

});

/* =========================================================
   CONFETTI
========================================================= */
function buatConfetti() {

    const jumlah = 65;

    for (let i = 0; i < jumlah; i++) {

        const piece = document.createElement('div');

        piece.className = 'confetti-piece';

        piece.style.left = Math.random() * 100 + 'vw';

        piece.style.backgroundColor = [
            '#0f766e',
            '#2563eb',
            '#f59e0b',
            '#ec4899',
            '#8b5cf6'
        ][Math.floor(Math.random() * 5)];

        piece.style.borderRadius =
            Math.random() > 0.5 ? '50%' : '2px';

        piece.style.animationDelay =
            Math.random() * 0.8 + 's';

        piece.style.transform =
            'rotate(' + Math.random() * 360 + 'deg)';

        document.body.appendChild(piece);

        setTimeout(function () {
            piece.remove();
        }, 3500);
    }
}
</script>

</body>
</html>
