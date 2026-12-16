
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

/* =========================================================
   AMBIL USERNAME DOSEN
========================================================= */
$username = trim($_SESSION['username'] ?? '');

/* =========================================================
   PEMETAAN AKUN DUMMY
========================================================= */
$akunDummy = [
    'kafka' => [
        'buku'  => '33333333333',
        'video' => '353434637547474'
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
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function tanggalID($tanggal)
{
    if (!$tanggal) {
        return '-';
    }

    try {
        return (new DateTime($tanggal))->format('d/m/Y H:i');
    } catch (Exception $ex) {
        return e($tanggal);
    }
}

function statusInfo($status, $keputusan = null)
{
    $status = strtolower(trim((string)$status));
    $keputusan = strtolower(trim((string)$keputusan));

    if (
        $keputusan === 'revisi' ||
        in_array($status, ['revisi', 'perlu_perbaikan'])
    ) {
        return ['Perlu Revisi', 'status-revisi'];
    }

    if (
        $keputusan === 'layak' ||
        in_array($status, ['diterima', 'diteruskan', 'selesai'])
    ) {
        return ['Diteruskan ke Admin P4M', 'status-forward'];
    }

    if (
        in_array(
            $status,
            ['sedang_diperiksa', 'review', 'sedang direview']
        )
    ) {
        return ['Sedang Direview', 'status-review'];
    }

    if ($status === 'ditolak') {
        return ['Ditolak', 'status-revisi'];
    }

    return ['Menunggu Proses', 'status-wait'];
}

function decodeJson($json)
{
    if (empty($json)) {
        return [];
    }

    $data = json_decode($json, true);

    return is_array($data) ? $data : [];
}

function ambilKriteriaVideo($data)
{
    $hasil = [];

    $proses = function ($item, $nama = '') use (&$proses, &$hasil) {

        if (!is_array($item)) {
            return;
        }

        if (
            isset($item['nama_kriteria']) ||
            isset($item['kriteria']) ||
            isset($item['hasil_penilaian'])
        ) {
            $namaKriteria =
                $item['nama_kriteria']
                ?? $item['kriteria']
                ?? $nama
                ?? 'Kriteria';

            $nilai =
                $item['skor']
                ?? $item['nilai']
                ?? $item['nilai_reviewer']
                ?? null;

            $hasil[] = [
                'nama' => $namaKriteria,
                'nilai' => is_numeric($nilai)
                    ? (float)$nilai
                    : null,
                'hasil' => $item['hasil_penilaian'] ?? null
            ];

            return;
        }

        foreach ($item as $key => $value) {
            if (is_array($value)) {
                $proses(
                    $value,
                    is_string($key) ? $key : ''
                );
            }
        }
    };

    $proses($data);

    return $hasil;
}

/* =========================================================
   AMBIL DATA PENGAJUAN
========================================================= */
try {

    if ($nidnBuku !== '' || $nidnVideo !== '') {

        /* =================================================
           1. RIWAYAT BUKU ISBN
        ================================================= */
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
                    p.tanggal_pengajuan,
                    v.status_verifikasi,
                    v.catatan_admin,
                    v.tanggal_verifikasi AS tanggal_verifikasi_reviewer,
                    v.jurusan_reviewer,
                    v.id_reviewer,
                    r.nama AS nama_reviewer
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
                throw new Exception(
                    "Query Buku ISBN: " . $koneksi->error
                );
            }

            $stmt->bind_param("s", $nidnBuku);
            $stmt->execute();

            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {

                $id = (int)$row['id_pengajuan'];

                $item = [
                    'id' => 'buku_' . $id,
                    'id_pengajuan' => $id,
                    'jenis' => 'Buku ISBN',
                    'judul' => $row['judul_naskah'],
                    'jurusan' => $row['jurusan_pengusul'] ?: '-',
                    'status_raw' => $row['status_verifikasi']
                        ?: $row['status_pengajuan'],
                    'reviewer' => $row['nama_reviewer'] ?: '-',
                    'tanggal' => $row['tanggal_pengajuan'],
                    'tanggal_pengajuan' => $row['tanggal_pengajuan'],
                    'nilai' => null,
                    'catatan' => [],
                    'catatan_admin' => trim(
                        (string)($row['catatan_admin'] ?? '')
                    ),
                    'kriteria' => [],
                    'riwayat' => []
                ];

                $item['riwayat'][] = [
                    'tanggal' => $row['tanggal_pengajuan'],
                    'status' => 'Pengajuan Dikirim',
                    'keterangan' => 'Pengajuan buku ISBN berhasil dikirim.'
                ];

                if (!empty($row['tanggal_verifikasi_reviewer'])) {
                    $item['riwayat'][] = [
                        'tanggal' => $row['tanggal_verifikasi_reviewer'],
                        'status' => 'Verifikasi Admin',
                        'keterangan' => 'Status verifikasi: '
                            . ($row['status_verifikasi'] ?? '-')
                    ];
                }

                /* Ambil penilaian buku */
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
                    throw new Exception(
                        "Query penilaian buku: " . $koneksi->error
                    );
                }

                $stmtNilai->bind_param("i", $id);
                $stmtNilai->execute();

                $resultNilai = $stmtNilai->get_result();

                $nilaiList = [];
                $catatanList = [];
                $keputusanTerbaru = null;

                $namaJenis = [
                    'isi_buku' => 'Isi Buku',
                    'pedoman_panduan' => 'Pedoman dan Panduan'
                ];

                while ($nilai = $resultNilai->fetch_assoc()) {

                    $idPenilaian = (int)$nilai['id_penilaian'];

                    if ($nilai['nilai_reviewer'] !== null) {
                        $nilaiList[] = (float)$nilai['nilai_reviewer'];
                    }

                    if (!empty($nilai['catatan_reviewer'])) {
                        $catatanList[] = [
                            'jenis' => $namaJenis[$nilai['jenis_isi']]
                                ?? $nilai['jenis_isi'],
                            'catatan' => $nilai['catatan_reviewer']
                        ];
                    }

                    if (!empty($nilai['keputusan'])) {
                        $keputusanTerbaru = $nilai['keputusan'];
                    }

                    $item['riwayat'][] = [
                        'tanggal' => $nilai['tanggal_penilaian'],
                        'status' => 'Penilaian '
                            . ($namaJenis[$nilai['jenis_isi']]
                                ?? $nilai['jenis_isi']),
                        'keterangan' => 'Keputusan reviewer: '
                            . ($nilai['keputusan'] ?? 'Menunggu')
                    ];

                    /* Ambil detail kriteria */
                    $stmtDetail = $koneksi->prepare("
                        SELECT
                            nama_kriteria,
                            bobot,
                            hasil_penilaian,
                            skor
                        FROM detail_penilaian_buku
                        WHERE id_penilaian = ?
                        ORDER BY id_detail ASC
                    ");

                    if (!$stmtDetail) {
                        throw new Exception(
                            "Query detail penilaian buku: "
                            . $koneksi->error
                        );
                    }

                    $stmtDetail->bind_param("i", $idPenilaian);
                    $stmtDetail->execute();

                    $resultDetail = $stmtDetail->get_result();

                    while ($detail = $resultDetail->fetch_assoc()) {

                        $item['kriteria'][] = [
                            'nama' => $detail['nama_kriteria'],
                            'nilai' => (float)$detail['skor'],
                            'hasil' => $detail['hasil_penilaian'],
                            'jenis' => $namaJenis[$nilai['jenis_isi']]
                                ?? $nilai['jenis_isi']
                        ];
                    }

                    $stmtDetail->close();

                    if (!empty($nilai['tanggal_penilaian'])) {
                        $item['tanggal'] = $nilai['tanggal_penilaian'];
                    }
                }

                $stmtNilai->close();

                if (!empty($nilaiList)) {
                    $item['nilai'] = round(
                        array_sum($nilaiList) / count($nilaiList),
                        2
                    );
                }

                $item['catatan'] = $catatanList;

                if ($keputusanTerbaru !== null) {
                    $item['status_raw'] =
                        strtolower($keputusanTerbaru) === 'revisi'
                        ? 'revisi'
                        : 'diteruskan';
                }

                $pengajuan[] = $item;
            }

            $stmt->close();
        }

        /* =================================================
           2. RIWAYAT VIDEO DIGITAL
        ================================================= */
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
                throw new Exception(
                    "Query Video Digital: " . $koneksi->error
                );
            }

            $stmt->bind_param("s", $nidnVideo);
            $stmt->execute();

            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {

                $id = (int)$row['id_pengajuan'];

                $item = [
                    'id' => 'video_' . $id,
                    'id_pengajuan' => $id,
                    'jenis' => 'Video Digital',
                    'judul' => $row['mata_kuliah'],
                    'jurusan' => $row['jurusan_pengusul'] ?: '-',
                    'status_raw' => $row['status_verifikasi']
                        ?: $row['status_pengajuan'],
                    'reviewer' => $row['nama_reviewer'] ?: '-',
                    'tanggal' => $row['tanggal_pengajuan'],
                    'tanggal_pengajuan' => $row['tanggal_pengajuan'],
                    'nilai' => null,
                    'catatan' => '',
                    'catatan_admin' => trim(
                        (string)($row['catatan_admin'] ?? '')
                    ),
                    'kriteria' => [],
                    'riwayat' => []
                ];

                $item['riwayat'][] = [
                    'tanggal' => $row['tanggal_pengajuan'],
                    'status' => 'Pengajuan Dikirim',
                    'keterangan' => 'Pengajuan video digital berhasil dikirim.'
                ];

                if (!empty($row['tanggal_verifikasi'])) {
                    $item['riwayat'][] = [
                        'tanggal' => $row['tanggal_verifikasi'],
                        'status' => 'Verifikasi Admin',
                        'keterangan' => 'Status verifikasi: '
                            . ($row['status_verifikasi'] ?? '-')
                    ];
                }

                /* Ambil penilaian video digital */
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
                    throw new Exception(
                        "Query penilaian video: " . $koneksi->error
                    );
                }

                $stmtNilai->bind_param("i", $id);
                $stmtNilai->execute();

                $resultNilai = $stmtNilai->get_result();

                $nilaiTerbaru = null;

                while ($nilai = $resultNilai->fetch_assoc()) {

                    if ($nilaiTerbaru === null) {
                        $nilaiTerbaru = $nilai;
                    }

                    $item['riwayat'][] = [
                        'tanggal' => $nilai['tanggal_penilaian'],
                        'status' => 'Penilaian Reviewer',
                        'keterangan' => 'Keputusan: '
                            . ($nilai['keputusan'] ?? 'Menunggu')
                    ];
                }

                if ($nilaiTerbaru !== null) {

                    $item['nilai'] =
                        $nilaiTerbaru['nilai_akhir'] !== null
                        ? (float)$nilaiTerbaru['nilai_akhir']
                        : null;

                    $item['reviewer'] =
                        $nilaiTerbaru['nama_reviewer']
                        ?: $item['reviewer'];

                    $item['tanggal'] =
                        $nilaiTerbaru['tanggal_penilaian']
                        ?: $item['tanggal'];

                    $item['catatan'] =
                        $nilaiTerbaru['catatan_reviewer'] ?? '';

                    $jsonKriteria =
                        $nilaiTerbaru['detail_nilai']
                        ?: $nilaiTerbaru['skor_detail_json'];

                    $item['kriteria'] = ambilKriteriaVideo(
                        decodeJson($jsonKriteria)
                    );

                    if (!empty($nilaiTerbaru['keputusan'])) {
                        $item['status_raw'] =
                            strtolower($nilaiTerbaru['keputusan']) === 'revisi'
                            ? 'revisi'
                            : 'diteruskan';
                    }
                }

                $stmtNilai->close();

                $pengajuan[] = $item;
            }

            $stmt->close();
        }

        /* =================================================
           3. URUTKAN BERDASARKAN TANGGAL PENGAJUAN
        ================================================= */
        usort($pengajuan, function ($a, $b) {

            $tanggalA = strtotime(
                $a['tanggal_pengajuan'] ?: '1970-01-01'
            );

            $tanggalB = strtotime(
                $b['tanggal_pengajuan'] ?: '1970-01-01'
            );

            return $tanggalB <=> $tanggalA;
        });
    }

} catch (Throwable $ex) {

    error_log(
        "Status penilaian dosen: " . $ex->getMessage()
    );

    $errorDatabase = true;
    $errorMessage = $ex->getMessage();
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Status & Hasil Penilaian — P4M Polibatam</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #0f172a;
            --ink-soft: #475569;
            --line: #e2e8f0;
            --brand: #0b3b6f;
            --brand-tint: #eef4fb;
            --teal: #0f766e;
            --teal-tint: #ecfdf5;
            --amber: #b45309;
            --amber-tint: #fffbeb;
            --red: #b42318;
            --red-tint: #fef3f2;
        }

        body {
            background: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, h5, .serif {
            font-family: 'Source Serif 4', Georgia, serif;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .content-area {
            padding: 32px;
        }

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
            font-weight: 700;
            font-size: 1.75rem;
            margin: 0;
        }

        .page-head .breadcrumb {
            font-size: .8rem;
            margin: 0;
        }

        .page-head .breadcrumb a {
            color: var(--ink-soft);
            text-decoration: none;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: .6rem 1.1rem;
            font-size: .875rem;
            font-weight: 600;
            color: var(--ink);
            background: #fff;
            text-decoration: none;
        }

        .btn-back:hover {
            border-color: var(--brand);
            color: var(--brand);
            background: var(--brand-tint);
        }

        .table-wrap {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
        }

        .table-clean {
            width: 100%;
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
            font-size: .9rem;
        }

        .table-clean thead th {
            background: #f8fafc;
            color: var(--ink-soft);
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            white-space: nowrap;
        }

        .table-clean tbody td {
            padding: 18px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            line-height: 1.55;
        }

        .table-clean tbody tr:last-child td {
            border-bottom: none;
        }

        .table-clean tbody tr:hover {
            background: #fafbfc;
        }

        .col-no {
            width: 48px;
            color: var(--ink-soft);
        }

        .col-title {
            font-weight: 600;
            min-width: 200px;
        }

        .col-major {
            color: var(--ink-soft);
            min-width: 130px;
        }

        .col-status {
            width: 190px;
        }

        .col-action {
            width: 110px;
            text-align: right;
        }

        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .78rem;
            font-weight: 600;
            padding: .35rem .7rem;
            border-radius: 6px;
            white-space: nowrap;
        }

        .type-badge.is-video {
            background: var(--red-tint);
            color: var(--red);
        }

        .type-badge.is-book {
            background: var(--teal-tint);
            color: var(--teal);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .78rem;
            font-weight: 600;
            padding: .38rem .75rem;
            border-radius: 999px;
            white-space: nowrap;
        }

        .status-badge i {
            font-size: .55rem;
        }

        .status-forward {
            background: var(--brand-tint);
            color: var(--brand);
        }

        .status-revisi {
            background: var(--red-tint);
            color: var(--red);
        }

        .status-wait {
            background: var(--amber-tint);
            color: var(--amber);
        }

        .status-review {
            background: #f1f5f9;
            color: #475569;
        }

        .btn-xs {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 7px;
            padding: .45rem .85rem;
            font-size: .8rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            white-space: nowrap;
            cursor: pointer;
        }

        .btn-xs:hover {
            border-color: var(--brand);
            color: var(--brand);
            background: var(--brand-tint);
        }

        .modal-content {
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
        }

        .modal-header {
            background: #fff;
            border-bottom: 1px solid var(--line);
            padding: 22px 26px;
        }

        .modal-header .modal-title {
            font-family: 'Source Serif 4', serif;
            font-size: 1.15rem;
            font-weight: 700;
        }

        .modal-body {
            padding: 26px;
        }

        .modal-footer {
            border-top: 1px solid var(--line);
            padding: 16px 26px;
            background: #fafbfc;
        }

        .review-meta {
            font-size: .82rem;
            color: var(--ink-soft);
            margin-bottom: 22px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--line);
            line-height: 1.9;
        }

        .review-meta strong {
            color: var(--ink);
        }

        .detail-section-title {
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .09em;
            text-transform: uppercase;
            color: var(--ink-soft);
            margin-bottom: 15px;
        }

        .score-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: .5rem;
            font-size: .88rem;
            gap: 12px;
        }

        .score-row .label {
            color: var(--ink-soft);
        }

        .score-row .value {
            font-family: 'Source Serif 4', serif;
            font-weight: 700;
            font-size: 1rem;
        }

        .score-bar {
            height: 6px;
            background: #f1f5f9;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 18px;
        }

        .score-bar__fill {
            height: 100%;
            border-radius: 999px;
            background: var(--brand);
        }

        .score-bar__fill.is-a {
            background: var(--teal);
        }

        .score-bar__fill.is-b {
            background: var(--brand);
        }

        .score-bar__fill.is-c {
            background: var(--amber);
        }

        .score-bar__fill.is-d {
            background: var(--red);
        }

        .total-score {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 17px;
            background: var(--brand-tint);
            border-radius: 10px;
            margin-top: 8px;
        }

        .total-score span {
            color: var(--brand);
            font-weight: 600;
            font-size: .9rem;
        }

        .total-score strong {
            color: var(--brand);
            font-family: 'Source Serif 4', serif;
            font-size: 1.5rem;
        }

        .note-box {
            border-radius: 10px;
            padding: 16px 18px;
            font-size: .88rem;
            line-height: 1.65;
            margin-top: 18px;
            white-space: pre-line;
        }

        .note-box strong {
            display: block;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            margin-bottom: .45rem;
        }

        .note-box.is-forward {
            background: var(--brand-tint);
            color: #0b3b6f;
            border-left: 3px solid var(--brand);
        }

        .note-box.is-revisi {
            background: var(--red-tint);
            color: #7a1e14;
            border-left: 3px solid var(--red);
        }

        .note-box.is-admin {
            background: var(--amber-tint);
            color: #92400e;
            border-left: 3px solid #d97706;
        }

        .history-list {
            position: relative;
            padding-left: 22px;
            border-left: 2px solid var(--line);
            margin-left: 7px;
        }

        .history-item {
            position: relative;
            padding-bottom: 20px;
        }

        .history-item:last-child {
            padding-bottom: 0;
        }

        .history-item::before {
            content: '';
            position: absolute;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--brand);
            border: 2px solid #fff;
            left: -29px;
            top: 3px;
            box-shadow: 0 0 0 1px var(--brand);
        }

        .history-item strong {
            display: block;
            font-size: .85rem;
            margin-bottom: 3px;
        }

        .history-item small {
            color: var(--ink-soft);
            font-size: .75rem;
        }

        .history-item p {
            color: var(--ink-soft);
            font-size: .82rem;
            margin: 5px 0 0;
            line-height: 1.5;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: var(--ink-soft);
        }

        .empty-state i {
            font-size: 2.5rem;
            color: #94a3b8;
            display: block;
            margin-bottom: 12px;
        }

        @media(max-width:991.98px) {
            .table-clean thead {
                display: none;
            }

            .table-clean tbody td {
                display: block;
                padding: 10px 16px;
                border-bottom: none;
            }

            .table-clean tbody tr {
                display: block;
                border-bottom: 1px solid var(--line);
                padding: 10px 0;
            }

            .table-clean tbody td::before {
                content: attr(data-label);
                display: block;
                font-size: .7rem;
                font-weight: 700;
                letter-spacing: .08em;
                text-transform: uppercase;
                color: var(--ink-soft);
                margin-bottom: 4px;
            }
        }

        @media(max-width:768px) {
            .main-content {
                margin-left: 0;
            }

            .content-area {
                padding: 20px;
            }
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
                        <li class="breadcrumb-item">
                            <a href="index.php">Home</a>
                        </li>
                        <li class="breadcrumb-item active">
                            Penilaian
                        </li>
                    </ol>
                </nav>

            </div>

            <div class="mb-4">
                <a href="index.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Dashboard
                </a>
            </div>

            <?php if ($errorDatabase): ?>

                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Terjadi kesalahan saat mengambil data pengajuan.

                    <?php if (isset($_GET['debug'])): ?>
                        <hr>
                        <?= e($errorMessage) ?>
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

                                        $typeClass = $isVideo
                                            ? 'is-video'
                                            : 'is-book';

                                        $typeIcon = $isVideo
                                            ? 'bi-camera-video'
                                            : 'bi-book';

                                        [$labelStatus, $classStatus] =
                                            statusInfo($item['status_raw']);

                                        $modalId = 'modal_' . $item['id'];
                                        ?>

                                        <tr>

                                            <td class="col-no" data-label="No">
                                                <?= $index + 1 ?>
                                            </td>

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
                                                <span class="status-badge <?= $classStatus ?>">
                                                    <i class="bi bi-circle-fill"></i>
                                                    <?= e($labelStatus) ?>
                                                </span>
                                            </td>

                                            <td class="col-action" data-label="Detail">

                                                <button
                                                    type="button"
                                                    class="btn-xs"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#<?= e($modalId) ?>">
                                                    <i class="bi bi-eye"></i>
                                                    Detail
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

                    [$labelStatus, $classStatus] =
                        statusInfo($item['status_raw']);

                    $isRevisi = $classStatus === 'status-revisi';
                    ?>

                    <div
                        class="modal fade"
                        id="<?= e($modalId) ?>"
                        tabindex="-1"
                        aria-hidden="true">

                        <div class="modal-dialog modal-dialog-centered modal-lg">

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

                                    <button
                                        type="button"
                                        class="btn-close"
                                        data-bs-dismiss="modal"></button>

                                </div>

                                <div class="modal-body">

                                    <h5 class="fw-bold mb-1">
                                        <?= e($item['judul']) ?>
                                    </h5>

                                    <div class="review-meta mt-2">

                                        Jenis:
                                        <strong><?= e($item['jenis']) ?></strong>

                                        <br>

                                        Jurusan:
                                        <strong><?= e($item['jurusan']) ?></strong>

                                        <br>

                                        Status:
                                        <strong><?= e($labelStatus) ?></strong>

                                        <br>

                                        Reviewer:
                                        <strong><?= e($item['reviewer']) ?></strong>

                                        <br>

                                        Tanggal:
                                        <strong><?= e(tanggalID($item['tanggal'])) ?></strong>

                                    </div>

                                    <!-- CATATAN ADMIN P4M -->

                                    <?php if (!empty($item['catatan_admin'])): ?>

                                        <div class="note-box is-admin">

                                            <strong>
                                                <i class="bi bi-info-circle me-1"></i>
                                                Catatan Admin P4M
                                            </strong>

                                            <?= nl2br(e($item['catatan_admin'])) ?>

                                        </div>

                                    <?php endif; ?>

                                    <!-- RINCIAN PENILAIAN -->

                                    <div class="detail-section-title mt-4">
                                        Rincian Hasil Penilaian
                                    </div>

                                    <?php if (!empty($item['kriteria'])): ?>

                                        <?php foreach ($item['kriteria'] as $kriteria): ?>

                                            <?php
                                            $nilaiKriteria = $kriteria['nilai'];

                                            if ($nilaiKriteria === null) {

                                                $barClass = 'is-b';
                                                $nilaiTampil = '-';
                                                $persen = 0;

                                            } else {

                                                $barClass =
                                                    $nilaiKriteria >= 85
                                                    ? 'is-a'
                                                    : (
                                                        $nilaiKriteria >= 75
                                                        ? 'is-b'
                                                        : (
                                                            $nilaiKriteria >= 60
                                                            ? 'is-c'
                                                            : 'is-d'
                                                        )
                                                    );

                                                $nilaiTampil = $nilaiKriteria;

                                                $persen = max(
                                                    0,
                                                    min(100, $nilaiKriteria)
                                                );
                                            }
                                            ?>

                                            <div class="score-row">

                                                <span class="label">

                                                    <?= e($kriteria['nama']) ?>

                                                    <?php if (!empty($kriteria['jenis'])): ?>
                                                        <small class="text-muted">
                                                            (<?= e($kriteria['jenis']) ?>)
                                                        </small>
                                                    <?php endif; ?>

                                                </span>

                                                <span class="value">
                                                    <?= e($nilaiTampil) ?>
                                                </span>

                                            </div>

                                            <div class="score-bar">

                                                <div
                                                    class="score-bar__fill <?= $barClass ?>"
                                                    style="width:<?= $persen ?>%">
                                                </div>

                                            </div>

                                            <?php if (!empty($kriteria['hasil'])): ?>

                                                <small class="text-muted d-block mb-3">
                                                    Hasil:
                                                    <?= e($kriteria['hasil']) ?>
                                                </small>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <p class="text-muted small">
                                            Rincian kriteria belum tersedia.
                                        </p>

                                    <?php endif; ?>

                                    <!-- NILAI AKHIR -->

                                    <?php if ($item['nilai'] !== null): ?>

                                        <div class="total-score">

                                            <span>Nilai Akhir</span>

                                            <strong>
                                                <?= e($item['nilai']) ?>
                                                <small style="font-size:.85rem">/100</small>
                                            </strong>

                                        </div>

                                    <?php endif; ?>

                                    <!-- CATATAN REVIEWER -->

                                    <?php if (
                                        is_array($item['catatan']) &&
                                        !empty($item['catatan'])
                                    ): ?>

                                        <?php foreach ($item['catatan'] as $catatan): ?>

                                            <div class="note-box <?= $isRevisi ? 'is-revisi' : 'is-forward' ?>">

                                                <strong>
                                                    <i class="bi bi-chat-left-text me-1"></i>
                                                    Catatan Reviewer —
                                                    <?= e($catatan['jenis']) ?>
                                                </strong>

                                                <?= nl2br(e($catatan['catatan'])) ?>

                                            </div>

                                        <?php endforeach; ?>

                                    <?php elseif (!empty($item['catatan'])): ?>

                                        <div class="note-box <?= $isRevisi ? 'is-revisi' : 'is-forward' ?>">

                                            <strong>
                                                <i class="bi bi-chat-left-text me-1"></i>
                                                Catatan Reviewer
                                            </strong>

                                            <?= nl2br(e($item['catatan'])) ?>

                                        </div>

                                    <?php else: ?>

                                        <div class="note-box is-forward">

                                            <strong>
                                                <i class="bi bi-chat-left-text me-1"></i>
                                                Catatan Reviewer
                                            </strong>

                                            Belum ada catatan dari reviewer.

                                        </div>

                                    <?php endif; ?>

                                    <!-- RIWAYAT PENGAJUAN -->

                                    <div class="mt-4">

                                        <div class="detail-section-title">
                                            <i class="bi bi-clock-history me-1"></i>
                                            Riwayat Pengajuan
                                        </div>

                                        <div class="history-list">

                                            <?php foreach ($item['riwayat'] as $history): ?>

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

                                        </div>

                                    </div>

                                </div>

                                <div class="modal-footer">

                                    <button
                                        type="button"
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.getElementById('toggleSidebar')?.addEventListener('click', function() {
            document.getElementById('sidebar')?.classList.toggle('show');
        });
    </script>

</body>

</html>