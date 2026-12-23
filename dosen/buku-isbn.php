<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

if (empty($_SESSION['csrf_buku_isbn'])) {
    $_SESSION['csrf_buku_isbn'] = bin2hex(random_bytes(32));
}

date_default_timezone_set('Asia/Jakarta');

// ============================================================
// PENGUNCIAN FORMULIR BERDASARKAN PENGUMUMAN ADMIN
// ============================================================

$pendaftaranDibuka = false;
$alasanKunci = 'Belum ada pengumuman pendaftaran Buku Ber-ISBN yang berlaku.';
$infoPeriode = '';

try {
    $sqlPengumuman = "
        SELECT *
        FROM pengumuman_fasilitasi
        WHERE kategori IN ('Buku ISBN', 'Buku Ber-ISBN', 'Semua')
          AND status IN ('dipublikasikan', 'ditutup')
          AND (
              tanggal_publikasi IS NULL
              OR tanggal_publikasi <= NOW()
          )
        ORDER BY tanggal_publikasi DESC, id DESC
        LIMIT 1
    ";

    $resPengumuman = mysqli_query($koneksi, $sqlPengumuman);

    if ($resPengumuman && mysqli_num_rows($resPengumuman) > 0) {
        $rowPengumuman = mysqli_fetch_assoc($resPengumuman);

        $statusVal = strtolower(trim((string)($rowPengumuman['status'] ?? '')));

        $tanggalMulai = trim((string)($rowPengumuman['tanggal_mulai'] ?? ''));
        $tanggalSelesai = trim((string)($rowPengumuman['tanggal_selesai'] ?? ''));

        $zona = new DateTimeZone('Asia/Jakarta');
        $now = new DateTime('now', $zona);

        $mulai = null;
        $selesai = null;

        if (
            $tanggalMulai !== '' &&
            $tanggalMulai !== '0000-00-00' &&
            $tanggalMulai !== '0000-00-00 00:00:00'
        ) {
            $mulai = new DateTime($tanggalMulai, $zona);
        }

        if (
            $tanggalSelesai !== '' &&
            $tanggalSelesai !== '0000-00-00' &&
            $tanggalSelesai !== '0000-00-00 00:00:00'
        ) {
            $selesai = new DateTime($tanggalSelesai, $zona);
            $selesai->setTime(23, 59, 59);
        }

        if ($mulai && $selesai) {
            $infoPeriode = 'Periode pendaftaran: ' .
                $mulai->format('d-m-Y') . ' s.d. ' .
                $selesai->format('d-m-Y') . ' WIB.';
        }

        if ($statusVal === 'ditutup') {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Pendaftaran Buku Ber-ISBN sedang DITUTUP oleh Admin.';
        } elseif ($statusVal !== 'dipublikasikan') {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Pengumuman belum dipublikasikan.';
        } elseif (!$mulai || !$selesai) {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Periode pendaftaran belum diatur dengan lengkap oleh Admin.';
        } elseif ($now < $mulai) {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Pendaftaran belum dibuka. Tanggal mulai belum tiba.';
        } elseif ($now > $selesai) {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Pendaftaran Buku Ber-ISBN sudah berakhir.';
        } else {
            $pendaftaranDibuka = true;
            $alasanKunci = '';
        }
    }
} catch (Throwable $e) {
    error_log('Error penguncian Buku ISBN: ' . $e->getMessage());
    $pendaftaranDibuka = false;
    $alasanKunci = 'Sistem tidak dapat memverifikasi status pendaftaran. Silakan hubungi Admin P4M.';
}

include 'sidebar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buku Ber-ISBN - P4M Polibatam</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <style>
        body {
            margin-left: 260px;
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .main-content {
            padding: 30px;
        }

        /* Wizard: hanya satu tahap formulir yang ditampilkan */
        .wizard-step {
            display: none;
        }

        .wizard-step.active {
            display: block;
        }

        .jenis-buku-options { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        .pdf-preview-wrap { width:100%; }
        .pdf-preview-wrap iframe { background:#fff; }
        #print-area-B .page-break { display:block; break-before:page; page-break-before:always; height:0; }
        #print-area-B .print-table { width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt; }
        #print-area-B .print-table tr { break-inside:avoid; page-break-inside:avoid; }
        #print-area-B .ttd-area { break-inside:avoid; page-break-inside:avoid; }
        .jenis-buku-card { display:block; border:1px solid #dee2e6; border-radius:12px; padding:14px 16px; cursor:pointer; min-height:82px; background:#fff; }
        .jenis-buku-card:has(input:checked) { border:1.5px solid #198754; background:#f6fbf8; }
        .jenis-buku-card input { margin-right:8px; }
        @media(max-width:700px){ .jenis-buku-options{grid-template-columns:1fr;} }

        #stepUpload {
            display: none;
        }

        #stepUpload.active {
            display: block;
        }

        .card-syarat {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            background: white;
        }

        .card-form {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            background: white;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0b3b6f;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #334155;
        }

        /* AREA PDF TIDAK DITAMPILKAN PADA HALAMAN NORMAL */
        #print-area-A,
        #print-area-B {
            display: none;
        }

        .dynamic-row {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
        }

        .member-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
            position: relative;
        }

        .member-card .btn-remove-member {
            position: absolute;
            top: 10px;
            right: 10px;
        }

        .badge-utama {
            background: #0b3b6f;
            color: white;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 4px;
        }

        /* =====================================================
           PERBAIKAN CETAK PDF
           Area PDF harus berada di luar .main-content.
        ===================================================== */

        @media print {
            @page {
                size: A4;
                margin: 1.5cm;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                min-height: 0 !important;
                background: #fff !important;
            }

            .sidebar,
            .no-print,
            .main-content {
                display: none !important;
            }

            #print-area-A.print-active,
            #print-area-B.print-active {
                display: block !important;
                visibility: visible !important;
                position: static !important;
                width: 100% !important;
                height: auto !important;
                min-height: 0 !important;
                overflow: visible !important;
                opacity: 1 !important;
                color: #000 !important;
                background: #fff !important;
                font-family: "Times New Roman", Times, serif !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            #print-area-A.print-active {
                font-size: 10.5pt;
                line-height: 1.15;
            }

            #print-area-A p {
                margin-top: 3px;
                margin-bottom: 3px;
            }

            #print-area-A ol {
                margin-top: 3px;
                margin-bottom: 3px;
                padding-left: 20px;
            }

            #print-area-A .print-title {
                font-weight: bold;
                text-align: center;
                margin-bottom: 10px;
                text-transform: uppercase;
                font-size: 11pt;
            }

            #print-area-A .print-row {
                display: flex;
                margin-bottom: 3px;
                align-items: flex-start;
                width: 100%;
            }

            #print-area-A .print-label {
                width: 220px;
                flex-shrink: 0;
            }

            #print-area-A .print-colon {
                width: 10px;
                flex-shrink: 0;
            }

            #print-area-A .print-value {
                flex: 1;
                border-bottom: 1px dotted #000;
                min-height: 14px;
                padding-left: 5px;
                overflow-wrap: anywhere;
            }

            #print-area-A .ttd-area {
                width: 250px;
                float: right;
                text-align: center;
                margin-top: 10px;
                font-size: 10.5pt;
                line-height: 1.2;
            }

            #print-area-A .ttd-img {
                max-height: 60px;
                margin: 5px 0;
            }

            #print-area-A .ttd-nama {
                border-top: 1px solid #000;
                display: inline-block;
                padding: 0 10px;
                margin-top: 5px;
                font-weight: bold;
            }

            #print-area-B.print-active {
                font-size: 11pt;
                line-height: 1.3;
            }

            #print-area-B p {
                margin-top: 5px;
                margin-bottom: 5px;
            }

            #print-area-B .print-title {
                font-weight: bold;
                text-align: center;
                margin-bottom: 20px;
                text-transform: uppercase;
                font-size: 12pt;
            }

            #print-area-B .print-row {
                display: flex;
                margin-bottom: 5px;
                align-items: flex-start;
                width: 100%;
            }

            #print-area-B .print-label {
                width: 200px;
                flex-shrink: 0;
            }

            #print-area-B .print-colon {
                width: 15px;
                flex-shrink: 0;
            }

            #print-area-B .print-value {
                flex: 1;
                border-bottom: 1px dotted #000;
                min-height: 18px;
                padding-left: 5px;
                overflow-wrap: anywhere;
            }

            .print-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 15px;
                font-size: 10pt;
                page-break-inside: auto;
            }

            .print-table tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            .print-table th,
            .print-table td {
                border: 1px solid #000;
                padding: 6px;
                text-align: left;
            }

            .print-table th {
                font-weight: normal;
                text-align: center;
                vertical-align: middle;
            }

            #print-area-A img,
            #print-area-B img {
                max-width: 100%;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

<div class="main-content">

    <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>

        <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
            <strong>Pengajuan berhasil dikirim.</strong>
            Data dan berkas sudah tersimpan dan menunggu verifikasi admin.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>

    <?php elseif (isset($_GET['status']) && $_GET['status'] === 'error'): ?>

        <div class="alert alert-danger no-print" role="alert">
            Pengajuan belum berhasil dikirim. Periksa kembali data dan berkas, lalu coba lagi.
        </div>

    <?php endif; ?>

    <div class="mb-4 no-print">
        <p class="text-uppercase text-muted fw-bold mb-1" style="letter-spacing: 1px; font-size: 0.8rem;">
            Program Fasilitasi
        </p>

        <h2 class="fw-bold" style="color: #0f172a; font-family: 'Source Serif 4', serif;">
            Penerbitan Buku Ber-ISBN
        </h2>
    </div>

    <div class="card card-syarat mb-5 no-print">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">
                <i class="bi bi-info-circle me-2"></i>
                Persyaratan & Ketentuan Singkat
            </h5>

            <ul class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                <li>Naskah minimal <b>69 halaman</b> (Kertas 15x23, Calibri 12pt, spasi 1.15).</li>
                <li>Bebas plagiarisme (kemiripan kurang dari 20%).</li>
                <li>Wajib melampirkan Surat Pernyataan (Lampiran A) dan Biodata Penulis (Lampiran B).</li>
            </ul>

        </div>
    </div>

    <?php if (!$pendaftaranDibuka): ?>

        <div class="alert alert-warning no-print" role="alert">
            <h5 class="alert-heading fw-bold">
                <i class="bi bi-lock-fill me-2"></i>
                Formulir Pengajuan Terkunci
            </h5>

            <p class="mb-1">
                <?php echo htmlspecialchars($alasanKunci, ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <?php if (!empty($infoPeriode)): ?>
                <p class="mb-0">
                    <small><?php echo htmlspecialchars($infoPeriode, ENT_QUOTES, 'UTF-8'); ?></small>
                </p>
            <?php endif; ?>

            <hr>

            <p class="mb-0 text-muted">
                Anda tetap dapat membaca persyaratan & ketentuan di atas.
                Silakan hubungi Admin P4M untuk informasi lebih lanjut.
            </p>
        </div>

    <?php else: ?>

        <div class="mb-3 no-print">
            <h4 class="fw-bold">Formulir Pengajuan</h4>

            <p class="text-muted">
                Lengkapi data di bawah ini. Lengkapi Lampiran A dan B. Sistem akan membuat PDF keduanya secara otomatis sebelum pengajuan dikirim.
            </p>

            <?php if (!empty($infoPeriode)): ?>
                <p class="text-success small">
                    <i class="bi bi-calendar-check me-1"></i>
                    <?php echo htmlspecialchars($infoPeriode, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="card card-form no-print" id="formContainer">
            <div class="card-body p-4">

                <div id="stepA" class="wizard-step active">
                <!-- BAGIAN A -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">
                        Lampiran A: Surat Pernyataan
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8">
                        <input type="text" id="in_nama" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8">
                        <input type="text" id="in_gelar" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8">
                        <input type="text" id="in_nidn" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama penulis lengkap</div>
                    <div class="col-md-8">
                        <input type="text" id="in_penulis" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 fw-semibold">Judul Naskah</div>
                    <div class="col-md-8">
                        <input type="text" id="in_judul" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                    <div class="col-md-8">
                        <input type="text" id="in_bidang" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4 fw-semibold">Sumber pembelajaran mata kuliah</div>
                    <div class="col-md-8">
                        <input type="text" id="in_sumber" class="form-control required-field"
                            onkeyup="syncData()" oninput="syncData()" data-group="A">
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-5 fw-semibold">Hasil terjemahan atau saduran?</div>
                    <div class="col-md-7">
                        <input type="radio" name="is_terjemahan" value="Ya" onchange="syncData()"> Ya
                        &nbsp;&nbsp;
                        <input type="radio" name="is_terjemahan" value="Tidak" checked onchange="syncData()"> Tidak
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-5 fw-semibold">Revisi buku yang sudah terbit sebelumnya?</div>
                    <div class="col-md-7">
                        <input type="radio" name="is_revisi" value="Ya" onchange="syncData()"> Ya
                        &nbsp;&nbsp;
                        <input type="radio" name="is_revisi" value="Tidak" checked onchange="syncData()"> Tidak
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-5 fw-semibold">Kumpulan hasil penelitian?</div>
                    <div class="col-md-7">
                        <input type="radio" name="is_penelitian" value="Ya" onchange="syncData()"> Ya
                        &nbsp;&nbsp;
                        <input type="radio" name="is_penelitian" value="Tidak" checked onchange="syncData()"> Tidak
                    </div>
                </div>

                <div class="border rounded p-3 mb-4 bg-light">
                    <label class="form-label fw-bold">Pernyataan Kepemilikan Naskah</label>
                    <div class="mb-3">
                        <div class="fw-semibold mb-1">Naskah yang saya ajukan merupakan milik:</div>
                        <label class="me-3">
                            <input type="radio" name="jenis_kepemilikan" value="Pribadi" checked onchange="syncData()">
                            Pribadi
                        </label>
                        <label>
                            <input type="radio" name="jenis_kepemilikan" value="Tim" onchange="syncData()">
                            Tim
                        </label>
                    </div>
                    <div>
                        <div class="fw-semibold mb-1">Naskah bebas dari plagiarisme:</div>
                        <label class="me-3">
                            <input type="radio" name="bebas_plagiarisme" value="Ya" checked onchange="syncData()">
                            Ya
                        </label>
                        <label>
                            <input type="radio" name="bebas_plagiarisme" value="Tidak" onchange="syncData()">
                            Tidak
                        </label>
                    </div>
                </div>

                <!-- TTE BAGIAN A -->
                <div class="row mb-4 mt-4 border-top pt-3">
                    <div class="col-12">

                        <label class="form-label text-primary">
                            <i class="bi bi-qr-code me-1"></i>
                            Tanda Tangan Elektronik (TTE) - Bagian A
                        </label>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tte_nama" class="form-label">Nama penandatangan</label>
                                <input
                                    type="text"
                                    id="tte_nama"
                                    class="form-control"
                                    placeholder="Terisi otomatis dari Nama Lengkap"
                                    data-group="A"
                                    readonly
                                >
                            </div>

                            <div class="col-md-6">
                                <label for="tte_perihal" class="form-label">Perihal</label>
                                <input
                                    type="text"
                                    id="tte_perihal"
                                    class="form-control"
                                    value="Pengajuan Program Fasilitasi Buku Ber-ISBN"
                                    readonly
                                >
                            </div>
                        </div>

                        <button type="button" class="btn btn-primary mt-3" onclick="generateTTE()">
                            <i class="bi bi-qr-code me-1"></i>
                            Generate TTE & QR Code
                        </button>

                        <div id="tte_qr_preview" class="mt-3" style="display:none;">
                            <div class="alert alert-info py-2 mb-2">
                                QR Code berhasil dibuat. Pindai QR untuk melihat informasi TTE dalam bentuk gambar JPG.
                            </div>

                            <div id="tte_qrcode" class="d-inline-block bg-white p-2 border rounded"></div>
                            <div id="tte_preview_text" class="small text-muted mt-2"></div>
                        </div>

                        <small class="text-muted d-block mt-2">
                            QR Code akan otomatis masuk ke area tanda tangan Lampiran A saat diekspor ke PDF.
                        </small>

                    </div>
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-primary" onclick="nextWizard('A')">
                        Selanjutnya ke Lampiran B <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
                </div><!-- /stepA -->

                <hr class="my-4">

                <div id="stepB" class="wizard-step">
                <!-- BAGIAN B -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">
                        Lampiran B: Biodata Penulis
                    </div>
                </div>

                <div class="d-flex align-items-center mb-2">
                    <label class="form-label fw-bold mb-0">
                        <i class="bi bi-people me-1"></i> Daftar Penulis (Ketua & Anggota)
                    </label>
                </div>

                <div id="penulisBList"></div>

                <hr class="my-4">

                <div class="d-flex justify-content-end mb-2 mt-3">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addPenulisB(true)">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Anggota Penulis
                    </button>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Penelitian 5 Tahun Terakhir</label>

                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('penelitian')">
                        <i class="bi bi-plus-circle me-1"></i>
                        Tambah Baris
                    </button>
                </div>

                <div id="penelitianList"></div>

                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Publikasi 5 Tahun Terakhir</label>

                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('publikasi')">
                        <i class="bi bi-plus-circle me-1"></i>
                        Tambah Baris
                    </button>
                </div>

                <div id="publikasiList"></div>

                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Penerbitan Buku 10 Tahun Terakhir</label>

                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('buku')">
                        <i class="bi bi-plus-circle me-1"></i>
                        Tambah Baris
                    </button>
                </div>

                <div id="bukuList"></div>

                <div class="row mt-4 border-top pt-3">
                    <div class="col-12">
                        <label class="form-label text-primary fw-bold">
                            <i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE) - Bagian B
                        </label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama penandatangan</label>
                                <input type="text" id="tte_nama_B" class="form-control" placeholder="Terisi otomatis dari penulis utama" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Perihal</label>
                                <input type="text" id="tte_perihal_B" class="form-control" value="Pengajuan Program Fasilitasi Buku Ber-ISBN" readonly>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm mt-2" onclick="generateTTE_B()">
                            <i class="bi bi-qr-code me-1"></i> Generate TTE & QR Code
                        </button>
                        <div id="tte_qr_preview_B" class="mt-2" style="display:none;">
                            <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat.</div>
                            <div id="tte_qrcode_B" class="d-inline-block bg-white p-2 border rounded"></div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-outline-secondary" onclick="showWizardStep('A')">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Lampiran A
                    </button>
                    <button type="button" class="btn btn-primary" onclick="nextWizard('B')">
                        Selanjutnya ke Unggah Berkas <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>

                </div><!-- /stepB -->
            </div>
        </div>

        <!-- UPLOAD -->
        <div class="card card-form no-print" id="stepUpload">
            <div class="card-body p-4">

                <div class="section-title">
                    <i class="bi bi-cloud-upload me-2"></i>
                    Unggah Berkas Final & Kirim
                </div>

                <div class="alert alert-info">
                    Lampiran A dan Lampiran B dibuat otomatis dari data formulir. Periksa pratinjau PDF sebelum mengirim pengajuan.
                </div>
                    <form
                    id="formPengajuanBuku"
                    action="simpan_buku.php"
                    method="POST"
                    enctype="multipart/form-data"
                    onsubmit="return prepareSubmission()"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_buku_isbn'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <input type="hidden" name="lampiran_a_json" id="lampiran_a_json">
                    <input type="hidden" name="biodata_penulis_json" id="biodata_penulis_json">
                    <input type="hidden" name="riwayat_json" id="riwayat_json">
                    <input type="hidden" name="tte_json" id="tte_json">

                    <input type="file" name="pdf_bagian_a" id="pdf_bagian_a" accept=".pdf,application/pdf" hidden>
                    <input type="file" name="pdf_bagian_b" id="pdf_bagian_b" accept=".pdf,application/pdf" hidden>


                    <div class="mb-3">
                        <label for="nama_pengusul" class="form-label fw-bold">Nama</label>

                        <input
                            type="text"
                            id="nama_pengusul"
                            name="nama_pengusul"
                            class="form-control"
                            placeholder="Terisi otomatis dari Lampiran A"
                            readonly
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="jurusan_pengusul" class="form-label fw-bold">Jurusan</label>

                        <select id="jurusan_pengusul" name="jurusan_pengusul" class="form-select" required>
                            <option value="">-- Pilih Jurusan --</option>
                            <option value="Manajemen dan Bisnis">Manajemen dan Bisnis</option>
                            <option value="Teknik Elektro">Teknik Elektro</option>
                            <option value="Teknik Informatika">Teknik Informatika</option>
                            <option value="Teknik Mesin">Teknik Mesin</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge rounded-circle text-bg-success">1</span>
                            <label class="form-label fw-bold mb-0" for="jenis_buku_bahan">JENIS ISI BUKU</label>
                        </div>
                        <p class="text-muted small mb-3">Pilih salah satu jenis buku yang direview. Penilaian hanya menghitung bagian yang sesuai dengan jenis buku.</p>
                        <div class="jenis-buku-options">
                            <label class="jenis-buku-card" for="jenis_buku_bahan">
                                <input type="radio" id="jenis_buku_bahan" name="jenis_buku" value="Bahan Ajar" required>
                                <strong>Bahan Ajar</strong>
                                <div class="small text-muted mt-2">Untuk buku ajar atau materi pembelajaran.</div>
                            </label>
                            <label class="jenis-buku-card" for="jenis_buku_pedoman">
                                <input type="radio" id="jenis_buku_pedoman" name="jenis_buku" value="Pedoman/Panduan" required>
                                <strong>Pedoman/Panduan</strong>
                                <div class="small text-muted mt-2">Untuk buku pedoman atau panduan kegiatan.</div>
                            </label>
                        </div>
                    </div>

                    <div class="border rounded p-3 mb-4">
                        <div class="fw-bold mb-3">Berkas otomatis dari formulir</div>

                        <div class="mb-4">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-file-earmark-pdf text-danger fs-5"></i>
                                <div class="fw-semibold">1. Surat Pernyataan (PDF Bagian A)</div>
                            </div>
                            <div id="statusPdfA" class="small text-muted mb-2">PDF Bagian A akan dibuat otomatis setelah Lampiran A diselesaikan.</div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnPreviewA" disabled onclick="togglePdfPreview('A')">
                                <i class="bi bi-eye me-1"></i> Lihat PDF A
                            </button>
                            <div id="previewWrapA" class="pdf-preview-wrap mt-2 border rounded-3 p-2 bg-light" style="display:none;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <strong class="small">Pratinjau Surat Pernyataan - Lampiran A</strong>
                                    <button type="button" class="btn-close" aria-label="Tutup pratinjau PDF A" title="Tutup pratinjau" onclick="closePdfPreview('A')"></button>
                                </div>
                                <iframe id="previewPdfA" title="Pratinjau Surat Pernyataan Lampiran A" style="display:block;width:100%;height:650px;border:1px solid #dee2e6;border-radius:8px;background:#fff;"></iframe>
                            </div>
                        </div>

                        <hr>

                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-file-earmark-pdf text-danger fs-5"></i>
                                <div class="fw-semibold">2. Biodata Penulis (PDF Bagian B)</div>
                            </div>
                            <div id="statusPdfB" class="small text-muted mb-2">PDF Bagian B akan dibuat otomatis setelah Lampiran B diselesaikan.</div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnPreviewB" disabled onclick="togglePdfPreview('B')">
                                <i class="bi bi-eye me-1"></i> Lihat PDF B
                            </button>
                            <div id="previewWrapB" class="pdf-preview-wrap mt-2 border rounded-3 p-2 bg-light" style="display:none;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <strong class="small">Pratinjau Biodata Penulis - Lampiran B</strong>
                                    <button type="button" class="btn-close" aria-label="Tutup pratinjau PDF B" title="Tutup pratinjau" onclick="closePdfPreview('B')"></button>
                                </div>
                                <iframe id="previewPdfB" title="Pratinjau Biodata Penulis Lampiran B" style="display:block;width:100%;height:750px;border:1px solid #dee2e6;border-radius:8px;background:#fff;"></iframe>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">3. Upload Berkas Buku Lengkap (PDF)</label>
                        <input type="file" name="file_buku" class="form-control" accept=".pdf,application/pdf" required>
                        <div class="form-text">Format nama file: <b>Nama - Berkas Buku.pdf</b></div>
                    </div>

                    <div class="mb-3" id="rpsField">
                        <label class="form-label fw-bold">
                            4. RPS Bahan Ajar yang Diajukan untuk Program Fasilitasi Buku-ISBN (PDF)
                        </label>

                        <input type="file" name="rps_bahan_ajar" class="form-control" accept=".pdf,application/pdf" required>

                        <div class="form-text">Wajib diunggah untuk semua jenis buku, baik Bahan Ajar maupun Pedoman/Panduan.</div>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-outline-secondary" onclick="showWizardStep('B')">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Lampiran B
                        </button>
                        <button type="submit" class="btn btn-lg" style="background-color: #0b3b6f; color: white;">
                            <i class="bi bi-send me-2"></i>
                            Kirim ke Admin
                        </button>
                    </div>

                </form>
            </div>
        </div>

    <?php endif; ?>

</div>
<!-- AKHIR MAIN CONTENT -->

<?php if ($pendaftaranDibuka): ?>

<!-- =========================================================
     PRINT AREA A
     POSISI WAJIB DI LUAR MAIN-CONTENT
========================================================= -->

<div id="print-area-A">

    <div class="print-title">
        LAMPIRAN A<br><br>
        SURAT PERNYATAAN<br>
        PESERTA PROGRAM FASILITASI PENERBITAN BUKU Ber-ISBN
    </div>

    <p style="margin-top: 10px;">Yang bertanda tangan di bawah ini:</p>

    <div class="print-row">
        <div class="print-label">Nama Lengkap</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_nama"></div>
    </div>

    <div class="print-row">
        <div class="print-label">Gelar Akademik</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_gelar"></div>
    </div>

    <div class="print-row">
        <div class="print-label">NIDN/NIDK/NIP/NIK</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_nidn"></div>
    </div>

    <div class="print-row">
        <div class="print-label">Nama penulis lengkap</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_penulis"></div>
    </div>

    <br>

    <div class="print-row">
        <div class="print-label">Judul Naskah</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_judul"></div>
    </div>

    <br>

    <div class="print-row">
        <div class="print-label">Bidang Ilmu**)</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_bidang"></div>
    </div>

    <br>

    <div class="print-row">
        <div class="print-label">Sumber pembelajaran mata kuliah**)</div>
        <div class="print-colon">:</div>
        <div class="print-value" id="out_A_sumber"></div>
    </div>

    <br>

    <div class="print-row">
        <div class="print-label">Naskah merupakan hasil terjemahan atau saduran**)</div>
        <div class="print-colon">:</div>
        <div class="print-value" style="border:none;">
            <span id="box_A_terjemahan_ya">[ &nbsp; ]</span> Ya &nbsp;&nbsp;&nbsp;
            <span id="box_A_terjemahan_tidak">[ &nbsp; ]</span> Tidak
        </div>
    </div>

    <div class="print-row">
        <div class="print-label">Naskah merupakan revisi buku yang sudah terbit sebelumnya</div>
        <div class="print-colon">:</div>
        <div class="print-value" style="border:none;">
            <span id="box_A_revisi_ya">[ &nbsp; ]</span> Ya &nbsp;&nbsp;&nbsp;
            <span id="box_A_revisi_tidak">[ &nbsp; ]</span> Tidak
        </div>
    </div>

    <div class="print-row">
        <div class="print-label">Naskah merupakan kumpulan hasil penelitian**)</div>
        <div class="print-colon">:</div>
        <div class="print-value" style="border:none;">
            <span id="box_A_penelitian_ya">[ &nbsp; ]</span> Ya &nbsp;&nbsp;&nbsp;
            <span id="box_A_penelitian_tidak">[ &nbsp; ]</span> Tidak
        </div>
    </div>

    <p style="margin-top: 8px;">dengan ini menyatakan bahwa:</p>

    <ol style="margin-top: 3px; padding-left: 20px;">
        <li>
            naskah yang saya ajukan merupakan milik saya
            <span id="out_A_milik_pribadi">pribadi</span>/<span id="out_A_milik_tim">tim*</span>,
            dan <span id="out_A_plagiarisme">bebas dari plagiarisme</span>;
        </li>
        <li>Saya belum pernah mendapatkan program fasilitasi buku atau insentif buku sejenis untuk judul naskah yang sama pada tahun-tahun sebelumnya.</li>
        <li>apabila naskah buku digunakan sebagai Bahan Ajar maka lampirkan RPS bersama dengan surat pernyataan ini</li>
    </ol>

    <p style="text-align: justify;">
        Demikian Surat Pernyataan ini saya buat dengan sesungguhnya.
        Apabila di kemudian hari ditemukan ketidaksesuaian dengan pernyataan ini
        dan atau ada tuntutan dari pihak lain terhadap naskah yang saya kirim,
        saya bersedia bertanggung jawab, menerima sanksi sesuai dengan ketentuan
        yang berlaku, dan bersedia mengembalikan seluruh biaya program program
        fasilitasi yang saya terima.
    </p>

    <div class="ttd-area">
        <p id="tanggal_ttd_A">
            Batam, ..................................<br>
            Pengusul,
        </p>

        <div id="out_A_ttd_img" style="height: 50px; margin: 10px 0;"></div>

        <p class="ttd-nama">
            ( <span id="out_A_ttd_nama"></span> )
        </p>
    </div>

    <div style="clear: both;"></div>

    <div style="font-size: 8pt; margin-top: 10px;">
        * Coret yang tidak perlu<br>
        **) Tidak perlu diisi bagi pengusul program fasilitasi buku panduan
    </div>

</div>

<!-- =========================================================
     PRINT AREA B
========================================================= -->

<div id="print-area-B"></div>

<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if ($pendaftaranDibuka): ?>

<script>
/* ============================================================
   SWEETALERT HELPER
============================================================ */

function swalSuccess(title, text = '') {
    return Swal.fire({
        icon: 'success',
        title: title,
        text: text,
        confirmButtonColor: '#0b3b6f',
        confirmButtonText: 'OK',
        allowOutsideClick: false
    });
}

function swalError(title, text = '') {
    return Swal.fire({
        icon: 'error',
        title: title,
        text: text,
        confirmButtonColor: '#0b3b6f',
        confirmButtonText: 'OK',
        allowOutsideClick: false
    });
}

function swalWarning(title, text = '') {
    return Swal.fire({
        icon: 'warning',
        title: title,
        text: text,
        confirmButtonColor: '#0b3b6f',
        confirmButtonText: 'OK',
        allowOutsideClick: false
    });
}

function swalInfo(title, text = '') {
    return Swal.fire({
        icon: 'info',
        title: title,
        text: text,
        confirmButtonColor: '#0b3b6f',
        confirmButtonText: 'OK',
        allowOutsideClick: false
    });
}

/* ============================================================
   STATE
============================================================ */

let penulisBCounter = 0;
let penelitianCounter = 0;
let publikasiCounter = 0;
let bukuCounter = 0;

const PERIHAL_TTE = 'Pengajuan Program Fasilitasi Buku Ber-ISBN';


/* ============================================================
   TANGGAL OTOMATIS
============================================================ */

function getTanggalHariIni() {
    const bulanIndo = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    const d = new Date();

    return d.getDate() + ' ' +
        bulanIndo[d.getMonth()] + ' ' +
        d.getFullYear();
}


/* ============================================================
   PENULIS BAGIAN B
============================================================ */

function addPenulisB() {
    penulisBCounter++;

    const id = penulisBCounter;

    const isKetua = document.querySelectorAll('.penulis-b-card').length === 0;
    const optionalMember = !isKetua;

    const card = document.createElement('div');

    card.className = 'member-card penulis-b-card';
    card.dataset.id = id;

    card.innerHTML = `
        ${!isKetua ? `
            <button type="button"
                class="btn btn-sm btn-outline-danger btn-remove-member"
                onclick="removePenulisB(${id})">
                <i class="bi bi-x-lg"></i>
            </button>
        ` : ''}

        <div class="d-flex align-items-center mb-2">
            <span class="badge-utama me-2">
                ${isKetua ? 'KETUA / PENULIS UTAMA' : 'ANGGOTA'}
            </span>
            <span class="text-muted small">Penulis B #${id}</span>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">Nama Lengkap</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-nama ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">Gelar Akademik</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-gelar ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-nidn ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">Alamat Rumah</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-alamat ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">No HP</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-hp ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">Email</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-email ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-md-4 fw-semibold">Alamat Kantor</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-kantor ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 fw-semibold">Telepon Kantor</div>
            <div class="col-md-8">
                <input type="text" class="form-control p-telp"
                    onkeyup="syncData()" oninput="syncData()">
            </div>
        </div>

        <label class="fw-bold mb-2">Riwayat Pendidikan</label>

        <table class="table table-bordered mb-3">
            <tr>
                <th>Jenjang</th>
                <th>Tahun Lulus</th>
                <th>Perguruan Tinggi</th>
                <th>Bidang Spesialisasi</th>
            </tr>

            <tr>
                <td>S-1</td>
                <td><input type="text" class="form-control p-s1t ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-s1p ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-s1b ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()"></td>
            </tr>

            <tr>
                <td>S-2</td>
                <td><input type="text" class="form-control p-s2t"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-s2p"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-s2b"
                    onkeyup="syncData()" oninput="syncData()"></td>
            </tr>

            <tr>
                <td>S-3</td>
                <td><input type="text" class="form-control p-s3t"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-s3p"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-s3b"
                    onkeyup="syncData()" oninput="syncData()"></td>
            </tr>
        </table>

        <label class="fw-bold mb-2">Mata Kuliah yang Diampu 3 Tahun Terakhir</label>

        <table class="table table-bordered mb-2">
            <tr>
                <th>No</th>
                <th>Nama Mata Kuliah</th>
                <th>Strata</th>
            </tr>

            <tr>
                <td>1</td>
                <td><input type="text" class="form-control p-mk1 ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-mk1s ${optionalMember ? '' : 'required-field'}"
                    data-group="B" onkeyup="syncData()" oninput="syncData()"></td>
            </tr>

            <tr>
                <td>2</td>
                <td><input type="text" class="form-control p-mk2"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-mk2s"
                    onkeyup="syncData()" oninput="syncData()"></td>
            </tr>

            <tr>
                <td>3</td>
                <td><input type="text" class="form-control p-mk3"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-mk3s"
                    onkeyup="syncData()" oninput="syncData()"></td>
            </tr>

            <tr>
                <td>4</td>
                <td><input type="text" class="form-control p-mk4"
                    onkeyup="syncData()" oninput="syncData()"></td>
                <td><input type="text" class="form-control p-mk4s"
                    onkeyup="syncData()" oninput="syncData()"></td>
            </tr>
        </table>


    `;

    document.getElementById('penulisBList').appendChild(card);

    syncData();
}


function removePenulisB(id) {
    Swal.fire({
        icon: 'question',
        title: 'Hapus Penulis?',
        text: 'Data penulis ini akan dihapus dari daftar.',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        allowOutsideClick: false
    }).then((result) => {
        if (!result.isConfirmed) return;

        const card = document.querySelector(
            `.penulis-b-card[data-id="${id}"]`
        );

        if (card) {
            card.remove();
        }

        syncData();

        swalSuccess('Penulis Dihapus', 'Data penulis berhasil dihapus dari daftar.');
    });
}


/* ============================================================
   ROW DINAMIS
============================================================ */

function addRow(type) {

    if (type === 'penelitian') {
        penelitianCounter++;

        const id = penelitianCounter;
        const row = document.createElement('div');

        row.className = 'dynamic-row';
        row.dataset.id = id;

        row.innerHTML = `
            <div class="d-flex justify-content-between mb-2">
                <strong class="small text-muted">Penelitian #${id}</strong>
                <button type="button" class="btn btn-sm btn-outline-danger"
                    onclick="removeRow(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>

            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label small">Tahun</label>
                    <input type="text" class="form-control r-pen-t required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-6">
                    <label class="form-label small">Topik/Judul</label>
                    <input type="text" class="form-control r-pen-j required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-4">
                    <label class="form-label small">Sumber Dana</label>
                    <input type="text" class="form-control r-pen-d required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>
            </div>
        `;

        document.getElementById('penelitianList').appendChild(row);

    } else if (type === 'publikasi') {

        publikasiCounter++;

        const id = publikasiCounter;
        const row = document.createElement('div');

        row.className = 'dynamic-row';
        row.dataset.id = id;

        row.innerHTML = `
            <div class="d-flex justify-content-between mb-2">
                <strong class="small text-muted">Publikasi #${id}</strong>
                <button type="button" class="btn btn-sm btn-outline-danger"
                    onclick="removeRow(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>

            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label small">Nama Penulis</label>
                    <input type="text" class="form-control r-pub-p required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-1">
                    <label class="form-label small">Tahun</label>
                    <input type="text" class="form-control r-pub-t required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-3">
                    <label class="form-label small">Judul Artikel</label>
                    <input type="text" class="form-control r-pub-j required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-2">
                    <label class="form-label small">Nama Berkala</label>
                    <input type="text" class="form-control r-pub-b required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-1">
                    <label class="form-label small">Vol/Hal</label>
                    <input type="text" class="form-control r-pub-v required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-2">
                    <label class="form-label small">Akreditasi</label>
                    <input type="text" class="form-control r-pub-a required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>
            </div>
        `;

        document.getElementById('publikasiList').appendChild(row);

    } else {

        bukuCounter++;

        const id = bukuCounter;
        const row = document.createElement('div');

        row.className = 'dynamic-row';
        row.dataset.id = id;

        row.innerHTML = `
            <div class="d-flex justify-content-between mb-2">
                <strong class="small text-muted">Buku #${id}</strong>
                <button type="button" class="btn btn-sm btn-outline-danger"
                    onclick="removeRow(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>

            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label small">Nama Penulis</label>
                    <input type="text" class="form-control r-buk-p required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-3">
                    <label class="form-label small">Judul Buku</label>
                    <input type="text" class="form-control r-buk-j required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-1">
                    <label class="form-label small">Tahun</label>
                    <input type="text" class="form-control r-buk-t required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-2">
                    <label class="form-label small">Penerbit</label>
                    <input type="text" class="form-control r-buk-pt required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>

                <div class="col-md-3">
                    <label class="form-label small">ISBN</label>
                    <input type="text" class="form-control r-buk-i required-field"
                        data-group="B" onkeyup="syncData()" oninput="syncData()">
                </div>
            </div>
        `;

        document.getElementById('bukuList').appendChild(row);
    }

    syncData();
}


function removeRow(btn) {
    Swal.fire({
        icon: 'question',
        title: 'Hapus Baris?',
        text: 'Baris ini akan dihapus dari daftar.',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        allowOutsideClick: false
    }).then((result) => {
        if (!result.isConfirmed) return;

        const row = btn.closest('.dynamic-row');

        if (row) {
            row.remove();
        }

        syncData();

        swalSuccess('Baris Dihapus', 'Baris berhasil dihapus dari daftar.');
    });
}


/* ============================================================
   TTE BAGIAN B
============================================================ */

function generateTTE_B() {
    const nama = document.getElementById('tte_nama_B')?.value.trim() || '';
    const perihal = PERIHAL_TTE;
    const perihalInput = document.getElementById('tte_perihal_B');
    if (perihalInput) perihalInput.value = perihal;
    if (!nama) {
        swalWarning('Nama Penandatangan Kosong', 'Nama penandatangan wajib diisi untuk TTE Bagian B.');
        return;
    }
    if (typeof QRCode === 'undefined') {
        swalError('Library QR Code Gagal Dimuat', 'Periksa koneksi internet Anda, lalu muat ulang halaman.');
        return;
    }
    const tanggal = new Date().toISOString();
    const url = new URL('verify_tte.php', window.location.href);
    url.searchParams.set('nama', nama);
    url.searchParams.set('perihal', perihal);
    url.searchParams.set('tanggal', tanggal);
    const qrContainer = document.getElementById('tte_qrcode_B');
    qrContainer.innerHTML = '';
    new QRCode(qrContainer, { text: url.toString(), width: 120, height: 120, correctLevel: QRCode.CorrectLevel.H });
    document.getElementById('tte_qr_preview_B').style.display = 'block';
    document.getElementById('formContainer').dataset.tteBGenerated = 'true';

    swalSuccess('TTE Bagian B Berhasil Dibuat', 'QR Code TTE Bagian B sudah siap digunakan.');
}


/* ============================================================
   SINKRONISASI DATA
============================================================ */

function syncData() {

    document.getElementById('tanggal_ttd_A').innerHTML =
        `Batam, ${getTanggalHariIni()}<br>Pengusul,`;

    document.getElementById('out_A_nama').innerText =
        document.getElementById('in_nama').value;

    document.getElementById('out_A_gelar').innerText =
        document.getElementById('in_gelar').value;

    document.getElementById('out_A_nidn').innerText =
        document.getElementById('in_nidn').value;

    document.getElementById('out_A_penulis').innerText =
        document.getElementById('in_penulis').value;

    document.getElementById('out_A_judul').innerText =
        document.getElementById('in_judul').value;

    document.getElementById('out_A_bidang').innerText =
        document.getElementById('in_bidang').value;

    document.getElementById('out_A_sumber').innerText =
        document.getElementById('in_sumber').value;

    document.getElementById('out_A_ttd_nama').innerText =
        document.getElementById('in_nama').value;

    /* TTE Bagian A: nama otomatis dari Nama Lengkap, perihal tetap. */
    const tteNamaA = document.getElementById('tte_nama');
    if (tteNamaA) tteNamaA.value = document.getElementById('in_nama').value;

    const ttePerihalA = document.getElementById('tte_perihal');
    if (ttePerihalA) ttePerihalA.value = PERIHAL_TTE;

    /* TTE Bagian B: nama otomatis dari penulis utama (kartu pertama). */
    const firstAuthorForTte = document.querySelector('.penulis-b-card');
    const tteNamaB = document.getElementById('tte_nama_B');
    if (tteNamaB) {
        const namaUtama = firstAuthorForTte?.querySelector('.p-nama')?.value || '';
        tteNamaB.value = namaUtama;
    }

    const ttePerihalB = document.getElementById('tte_perihal_B');
    if (ttePerihalB) ttePerihalB.value = PERIHAL_TTE;

    const valTerjemahan =
        document.querySelector('input[name="is_terjemahan"]:checked')?.value || 'Tidak';

    document.getElementById('box_A_terjemahan_ya').innerHTML =
        valTerjemahan === 'Ya' ? '[ <b>X</b> ]' : '[ &nbsp; ]';

    document.getElementById('box_A_terjemahan_tidak').innerHTML =
        valTerjemahan === 'Tidak' ? '[ <b>X</b> ]' : '[ &nbsp; ]';

    const valRevisi =
        document.querySelector('input[name="is_revisi"]:checked')?.value || 'Tidak';

    document.getElementById('box_A_revisi_ya').innerHTML =
        valRevisi === 'Ya' ? '[ <b>X</b> ]' : '[ &nbsp; ]';

    document.getElementById('box_A_revisi_tidak').innerHTML =
        valRevisi === 'Tidak' ? '[ <b>X</b> ]' : '[ &nbsp; ]';

    const valPenelitian =
        document.querySelector('input[name="is_penelitian"]:checked')?.value || 'Tidak';

    document.getElementById('box_A_penelitian_ya').innerHTML =
        valPenelitian === 'Ya' ? '[ <b>X</b> ]' : '[ &nbsp; ]';

    document.getElementById('box_A_penelitian_tidak').innerHTML =
        valPenelitian === 'Tidak' ? '[ <b>X</b> ]' : '[ &nbsp; ]';

    const kepemilikan = document.querySelector('input[name="jenis_kepemilikan"]:checked')?.value || 'Pribadi';
    const bebasPlagiarisme = document.querySelector('input[name="bebas_plagiarisme"]:checked')?.value || 'Ya';

    const milikPribadi = document.getElementById('out_A_milik_pribadi');
    const milikTim = document.getElementById('out_A_milik_tim');
    const plagiarisme = document.getElementById('out_A_plagiarisme');

    if (milikPribadi && milikTim) {
        milikPribadi.innerHTML = kepemilikan === 'Pribadi' ? '<b>pribadi</b>' : '<s>pribadi</s>';
        milikTim.innerHTML = kepemilikan === 'Tim' ? '<b>tim</b>' : '<s>tim*</s>';
    }
    if (plagiarisme) {
        plagiarisme.innerHTML = bebasPlagiarisme === 'Ya'
            ? '<b>bebas dari plagiarisme</b>'
            : '<s>bebas dari plagiarisme</s> (tidak dinyatakan)';
    }

    // Nama, gelar, dan nomor identitas pengusul disalin ke penulis utama di Lampiran B.
    const firstAuthor = document.querySelector('.penulis-b-card');
    if (firstAuthor) {
        const syncAuthorField = (selector, sourceId) => {
            const target = firstAuthor.querySelector(selector);
            const source = document.getElementById(sourceId);
            if (!target || !source) return;

            const previousAutoValue = target.dataset.autoValue ?? '';
            if (target.value === '' || target.value === previousAutoValue) {
                target.value = source.value;
                target.dataset.autoValue = source.value;
            }
        };

        syncAuthorField('.p-nama', 'in_nama');
        syncAuthorField('.p-gelar', 'in_gelar');
        syncAuthorField('.p-nidn', 'in_nidn');
    }

    const namaPengusul = document.getElementById('nama_pengusul');
    if (namaPengusul) namaPengusul.value = document.getElementById('in_nama').value;

    generatePrintB();
    validateAll();
}


/* ============================================================
   GENERATE PRINT BAGIAN B
============================================================ */

function generatePrintB() {

    const container = document.getElementById('print-area-B');

    container.innerHTML = '';

    const penulisCards = document.querySelectorAll('.penulis-b-card');

    if (penulisCards.length === 0) {
        container.innerHTML = '<p>Belum ada data penulis.</p>';
        return;
    }

    penulisCards.forEach((card, idx) => {

        if (idx > 0 && !card.querySelector('.p-nama')?.value.trim()) return;

        const block = document.createElement('div');

        if (idx > 0) {
            const pageBreak = document.createElement('div');
            pageBreak.className = 'page-break';
            block.appendChild(pageBreak);
        }

        const get = (cls) => {
            const el = card.querySelector('.' + cls);
            return el ? el.value : '';
        };

        // RIWAYAT PENELITIAN
        let penRows = '';

        document.querySelectorAll('#penelitianList .dynamic-row').forEach((r) => {

            const tahun = r.querySelector('.r-pen-t')?.value || '';
            const judul = r.querySelector('.r-pen-j')?.value || '';
            const dana = r.querySelector('.r-pen-d')?.value || '';

            if (tahun || judul || dana) {
                penRows += `
                    <tr>
                        <td>${escapeHtml(tahun)}</td>
                        <td>${escapeHtml(judul)}</td>
                        <td>${escapeHtml(dana)}</td>
                    </tr>
                `;
            }
        });

        if (!penRows) {
            penRows = '<tr><td>&nbsp;</td><td></td><td></td></tr>';
        }

        // RIWAYAT PUBLIKASI
        let pubRows = '';

        document.querySelectorAll('#publikasiList .dynamic-row').forEach((r) => {

            const penulis = r.querySelector('.r-pub-p')?.value || '';
            const tahun = r.querySelector('.r-pub-t')?.value || '';
            const judul = r.querySelector('.r-pub-j')?.value || '';
            const berkala = r.querySelector('.r-pub-b')?.value || '';
            const volume = r.querySelector('.r-pub-v')?.value || '';
            const akreditasi = r.querySelector('.r-pub-a')?.value || '';

            if (penulis || judul) {
                pubRows += `
                    <tr>
                        <td>${escapeHtml(penulis)}</td>
                        <td>${escapeHtml(tahun)}</td>
                        <td>${escapeHtml(judul)}</td>
                        <td>${escapeHtml(berkala)}</td>
                        <td>${escapeHtml(volume)}</td>
                        <td>${escapeHtml(akreditasi)}</td>
                    </tr>
                `;
            }
        });

        if (!pubRows) {
            pubRows = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>';
        }

        // RIWAYAT BUKU
        let bukRows = '';

        document.querySelectorAll('#bukuList .dynamic-row').forEach((r) => {

            const penulis = r.querySelector('.r-buk-p')?.value || '';
            const judul = r.querySelector('.r-buk-j')?.value || '';
            const tahun = r.querySelector('.r-buk-t')?.value || '';
            const penerbit = r.querySelector('.r-buk-pt')?.value || '';
            const isbn = r.querySelector('.r-buk-i')?.value || '';

            if (penulis || judul) {
                bukRows += `
                    <tr>
                        <td>${escapeHtml(penulis)}</td>
                        <td>${escapeHtml(judul)}</td>
                        <td>${escapeHtml(tahun)}</td>
                        <td>${escapeHtml(penerbit)}</td>
                        <td>${escapeHtml(isbn)}</td>
                    </tr>
                `;
            }
        });

        if (!bukRows) {
            bukRows = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>';
        }

        const label = idx === 0 ? 'PENULIS UTAMA' : `ANGGOTA ${idx}`;

        let qrImgHtml = '';
        const qrContainer = document.getElementById('tte_qrcode_B');
        if (qrContainer) {
            const img = qrContainer.querySelector('img');
            const canvas = qrContainer.querySelector('canvas');
            if (img && img.src) {
                qrImgHtml = `<img src="${img.src}" style="width:60px;height:60px;object-fit:contain;margin:5px 0;">`;
            } else if (canvas) {
                qrImgHtml = `<img src="${canvas.toDataURL('image/png')}" style="width:60px;height:60px;object-fit:contain;margin:5px 0;">`;
            }
        }
        const namaPenandatanganB = document.getElementById('tte_nama_B')?.value.trim() || get('p-nama');

        block.innerHTML += `
            <div class="print-title" style="text-align:center; margin-bottom:15px;">
                LAMPIRAN B<br><br>
                BIODATA PENULIS *<br>
                PROGRAM FASILITASI PENERBITAN BUKU Ber-ISBN<br>
                <small style="font-size:9pt;">(${label})</small>
            </div>

            <div class="print-row">
                <div class="print-label">Nama Lengkap</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-nama'))}</div>
            </div>

            <div class="print-row">
                <div class="print-label">Gelar Akademik</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-gelar'))}</div>
            </div>

            <div class="print-row">
                <div class="print-label">NIDN/NIDK/NIP/NIK</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-nidn'))}</div>
            </div>

            <div class="print-row">
                <div class="print-label">Alamat Rumah</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-alamat'))}</div>
            </div>

            <br>

            <div class="print-row">
                <div class="print-label">Nomor telepon/hp</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-hp'))}</div>
            </div>

            <div class="print-row">
                <div class="print-label"><i>email</i></div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-email'))}</div>
            </div>

            <div class="print-row">
                <div class="print-label">Alamat Kantor</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-kantor'))}</div>
            </div>

            <br>

            <div class="print-row">
                <div class="print-label">Telepon Kantor</div>
                <div class="print-colon">:</div>
                <div class="print-value">${escapeHtml(get('p-telp'))}</div>
            </div>

            <br>

            <p style="font-weight:bold; margin-bottom:5px;">Riwayat Pendidikan</p>

            <table class="print-table">
                <tr>
                    <th width="20%">Jenjang</th>
                    <th width="20%">Tahun Lulus</th>
                    <th>Perguruan Tinggi</th>
                    <th>Bidang Spesialisasi</th>
                </tr>

                <tr>
                    <td>S-1</td>
                    <td>${escapeHtml(get('p-s1t'))}</td>
                    <td>${escapeHtml(get('p-s1p'))}</td>
                    <td>${escapeHtml(get('p-s1b'))}</td>
                </tr>

                <tr>
                    <td>S-2</td>
                    <td>${escapeHtml(get('p-s2t'))}</td>
                    <td>${escapeHtml(get('p-s2p'))}</td>
                    <td>${escapeHtml(get('p-s2b'))}</td>
                </tr>

                <tr>
                    <td>S-3</td>
                    <td>${escapeHtml(get('p-s3t'))}</td>
                    <td>${escapeHtml(get('p-s3p'))}</td>
                    <td>${escapeHtml(get('p-s3b'))}</td>
                </tr>
            </table>

            <p style="font-weight:bold; margin-bottom:5px;">
                Nama Mata Kuliah yang Diampu 3 tahun terakhir
            </p>

            <table class="print-table">
                <tr>
                    <th width="5%">No</th>
                    <th>Nama Mata Kuliah</th>
                    <th width="20%">Strata</th>
                </tr>

                <tr>
                    <td style="text-align:center;">1</td>
                    <td>${escapeHtml(get('p-mk1'))}</td>
                    <td>${escapeHtml(get('p-mk1s'))}</td>
                </tr>

                <tr>
                    <td style="text-align:center;">2</td>
                    <td>${escapeHtml(get('p-mk2'))}</td>
                    <td>${escapeHtml(get('p-mk2s'))}</td>
                </tr>

                <tr>
                    <td style="text-align:center;">3</td>
                    <td>${escapeHtml(get('p-mk3'))}</td>
                    <td>${escapeHtml(get('p-mk3s'))}</td>
                </tr>

                <tr>
                    <td style="text-align:center;">4</td>
                    <td>${escapeHtml(get('p-mk4'))}</td>
                    <td>${escapeHtml(get('p-mk4s'))}</td>
                </tr>
            </table>

            <p style="font-weight:bold; margin-bottom:5px;">
                Pengalaman Penelitian 5 Tahun Terakhir
            </p>

            <table class="print-table">
                <tr>
                    <th width="15%">Tahun</th>
                    <th>Topik/Judul Penelitian</th>
                    <th width="25%">Sumber Dana</th>
                </tr>
                ${penRows}
            </table>

            <p style="font-weight:bold; margin-bottom:5px;">
                Pengalaman Publikasi di Berkala Ilmiah 5 Tahun Terakhir
                (tidak termasuk prosiding seminar)
            </p>

            <table class="print-table">
                <tr>
                    <th>Nama(-nama)<br>penulis</th>
                    <th>Tahun<br>terbit</th>
                    <th>Judul<br>artikel</th>
                    <th>Nama<br>berkala</th>
                    <th>Volume<br>dan<br>halaman</th>
                    <th>Status<br>akreditasi</th>
                </tr>
                ${pubRows}
            </table>

            <p style="font-weight:bold; margin-bottom:5px;">
                Pengalaman Penerbitan Buku 10 Tahun Terakhir
            </p>

            <table class="print-table">
                <tr>
                    <th>Nama(-nama)<br>penulis</th>
                    <th>Judul Buku</th>
                    <th width="10%">Tahun</th>
                    <th>Penerbit</th>
                    <th>ISBN</th>
                </tr>
                ${bukRows}
            </table>

            <p style="font-size:9pt; margin-top:10px;">
                Catatan:<br>
                *Biodata wajib diisi dengan lengkap dan benar
            </p>

            <div class="ttd-area"
                style="margin-top:15px; float:right; width:250px; text-align:center;">

                <p>
                    Batam, ${getTanggalHariIni()}<br>
                    Pengusul,
                </p>

                ${qrImgHtml
                    ? `<div style="height:60px; margin:5px 0;">${qrImgHtml}</div>`
                    : '<br><br><br>'
                }

                <p style="border-top:1px solid #000; display:inline-block; padding:0 20px;">
                    ( ${escapeHtml(namaPenandatanganB)} )
                </p>
            </div>

            <div style="clear:both;"></div>
        `;

        container.appendChild(block);
    });
}


/* ============================================================
   ESCAPE HTML
============================================================ */

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, function(char) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };

        return map[char];
    });
}


/* ============================================================
   VALIDASI FORM
============================================================ */

function validateAll() {

    const fieldsA = document.querySelectorAll(
        '.required-field[data-group="A"]'
    );

    let validA = fieldsA.length > 0;

    fieldsA.forEach(el => {
        if (!el.value || el.value.trim() === '') {
            validA = false;
        }
    });

    const fieldsB = document.querySelectorAll(
        '.required-field[data-group="B"]'
    );

    let validB = fieldsB.length > 0;

    fieldsB.forEach(el => {
        if (!el.value || el.value.trim() === '') {
            validB = false;
        }
    });

    const btnA = null;
    const btnB = null;

    if (btnA) {
        btnA.disabled = !validA;
        btnA.title = validA
            ? 'Data lengkap, siap ekspor'
            : 'Lengkapi semua field wajib Bagian A terlebih dahulu';
    }

    if (btnB) {
        btnB.disabled = !validB;
        btnB.title = validB
            ? 'Data lengkap, siap ekspor'
            : 'Lengkapi semua field wajib Bagian B terlebih dahulu';
    }
}


/* ============================================================
   TTE BAGIAN A
============================================================ */

function generateTTE() {

    const nama = document.getElementById('tte_nama').value.trim();
    const perihal = PERIHAL_TTE;

    const perihalInput = document.getElementById('tte_perihal');
    if (perihalInput) perihalInput.value = perihal;

    if (!nama || !perihal) {
        swalWarning('Data TTE Belum Lengkap', 'Nama penandatangan dan perihal wajib diisi.');
        return;
    }

    if (typeof QRCode === 'undefined') {
        swalError('Library QR Code Gagal Dimuat', 'Periksa koneksi internet Anda, lalu muat ulang halaman.');
        return;
    }

    const tanggal = new Date().toISOString();

    const url = new URL('verify_tte.php', window.location.href);

    url.searchParams.set('nama', nama);
    url.searchParams.set('perihal', perihal);
    url.searchParams.set('tanggal', tanggal);

    const qrContainer = document.getElementById('tte_qrcode');

    qrContainer.innerHTML = '';

    new QRCode(qrContainer, {
        text: url.toString(),
        width: 180,
        height: 180,
        correctLevel: QRCode.CorrectLevel.H
    });

    document.getElementById('tte_qr_preview').style.display = 'block';

    document.getElementById('tte_preview_text').textContent =
        nama + ' — ' + perihal;

    const printArea = document.getElementById('out_A_ttd_img');

    printArea.innerHTML = '<div id="tte_qr_print_source"></div>';

    const qrPrint = document.getElementById('tte_qr_print_source');

    document.getElementById('out_A_ttd_nama').textContent = nama;

    setTimeout(() => {

        const qrImage = qrContainer.querySelector('img');
        const qrCanvas = qrContainer.querySelector('canvas');

        const img = document.createElement('img');

        img.alt = 'QR Code TTE';
        img.style.maxHeight = '60px';
        img.style.maxWidth = '100%';

        if (qrImage && qrImage.src) {
            img.src = qrImage.src;
            qrPrint.replaceChildren(img);

        } else if (qrCanvas) {
            img.src = qrCanvas.toDataURL('image/png');
            qrPrint.replaceChildren(img);
        }

    }, 150);

    swalSuccess('TTE Bagian A Berhasil Dibuat', 'QR Code TTE Bagian A sudah siap digunakan.');
}


/* ============================================================
   NAVIGASI WIZARD / TAHAP FORMULIR
============================================================ */

let pdfGenerationPromise = null;

function showWizardStep(step) {
    ['stepA', 'stepB', 'stepUpload'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    });
    const targetId = step === 'A' ? 'stepA' : (step === 'B' ? 'stepB' : 'stepUpload');
    document.getElementById(targetId)?.classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function getJenisBuku() {
    return document.querySelector('input[name="jenis_buku"]:checked')?.value || '';
}

function toggleRpsField() {
    const wrapper = document.getElementById('rpsField');
    const input = document.querySelector('input[name="rps_bahan_ajar"]');
    if (wrapper) wrapper.style.display = 'block';
    if (input) input.required = true;
}

async function createPdfFromArea(section) {
    if (typeof html2pdf === 'undefined') {
        throw new Error('Komponen pembuat PDF belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
    }

    const source = document.getElementById(section === 'A' ? 'print-area-A' : 'print-area-B');
    if (!source) throw new Error('Konten Lampiran ' + section + ' tidak ditemukan.');

    syncData();
    if (section === 'B') {
        generatePrintB();
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    }

    const textContent = (source.innerText || source.textContent || '').replace(/\s+/g, ' ').trim();
    if (textContent.length < 100) {
        throw new Error('Isi Lampiran ' + section + ' belum terbentuk. Periksa kembali data formulir.');
    }

    const staging = document.createElement('div');
    staging.setAttribute('aria-hidden', 'true');
    staging.style.cssText = [
        'position:absolute', 'top:0', 'left:-10000px', 'width:186mm', 'max-width:186mm',
        'padding:0', 'margin:0', 'background:#fff', 'z-index:2147483000',
        'pointer-events:none', 'overflow:visible'
    ].join(';');

    const clone = source.cloneNode(true);
    clone.style.setProperty('display', 'block', 'important');
    clone.style.setProperty('visibility', 'visible', 'important');
    clone.style.setProperty('position', 'static', 'important');
    clone.style.setProperty('width', '186mm', 'important');
    clone.style.setProperty('height', 'auto', 'important');
    clone.style.setProperty('min-height', '0', 'important');
    clone.style.setProperty('overflow', 'visible', 'important');
    clone.style.setProperty('opacity', '1', 'important');
    clone.style.setProperty('color', '#000', 'important');
    clone.style.setProperty('background', '#fff', 'important');
    clone.classList.add('print-active');

    const printStyle = document.createElement('style');
    printStyle.textContent = `
        #print-area-A.print-active, #print-area-B.print-active {
            display:block !important; visibility:visible !important; position:static !important;
            width:186mm !important; height:auto !important; min-height:0 !important;
            overflow:visible !important; opacity:1 !important; color:#000 !important;
            background:#fff !important; font-family:"Times New Roman", Times, serif !important;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        #print-area-A.print-active { font-size:10.5pt; line-height:1.15; }
        #print-area-A p { margin-top:3px; margin-bottom:3px; }
        #print-area-A ol { margin-top:3px; margin-bottom:3px; padding-left:20px; }
        #print-area-A .print-title { font-weight:bold; text-align:center; margin-bottom:10px; text-transform:uppercase; font-size:11pt; }
        #print-area-A .print-row { display:flex; margin-bottom:3px; align-items:flex-start; width:100%; }
        #print-area-A .print-label { width:220px; flex-shrink:0; }
        #print-area-A .print-colon { width:10px; flex-shrink:0; }
        #print-area-A .print-value { flex:1; border-bottom:1px dotted #000; min-height:14px; padding-left:5px; overflow-wrap:anywhere; }
        #print-area-A .ttd-area { width:250px; float:right; text-align:center; margin-top:10px; font-size:10.5pt; line-height:1.2; }
        #print-area-A .ttd-img { max-height:60px; margin:5px 0; }
        #print-area-A .ttd-nama { border-top:1px solid #000; display:inline-block; padding:0 10px; margin-top:5px; font-weight:bold; }
        #print-area-B.print-active { font-size:11pt; line-height:1.3; }
        #print-area-B p { margin-top:5px; margin-bottom:5px; }
        #print-area-B .print-title { font-weight:bold; text-align:center; margin-bottom:20px; text-transform:uppercase; font-size:12pt; }
        #print-area-B .print-row { display:flex; margin-bottom:5px; align-items:flex-start; width:100%; }
        #print-area-B .print-label { width:200px; flex-shrink:0; }
        #print-area-B .print-colon { width:15px; flex-shrink:0; }
        #print-area-B .print-value { flex:1; border-bottom:1px dotted #000; min-height:18px; padding-left:5px; overflow-wrap:anywhere; }
        .print-table { width:100%; border-collapse:collapse; margin-bottom:15px; font-size:10pt; page-break-inside:auto; }
        .print-table tr { page-break-inside:avoid; page-break-after:auto; }
        .print-table th, .print-table td { border:1px solid #000; padding:6px; text-align:left; }
        .print-table th { font-weight:normal; text-align:center; vertical-align:middle; }
        #print-area-B .print-table { width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt; }
        #print-area-B .print-table tr { break-inside:avoid; page-break-inside:avoid; }
        #print-area-B .ttd-area { break-inside:avoid; page-break-inside:avoid; }
        #print-area-A img, #print-area-B img { max-width:100%; print-color-adjust:exact; -webkit-print-color-adjust:exact; }
    `;

    staging.appendChild(printStyle);
    staging.appendChild(clone);
    document.body.appendChild(staging);

    try {
        if (document.fonts && document.fonts.ready) await document.fonts.ready;
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));

        const cloneImages = Array.from(clone.querySelectorAll('img'));
        await Promise.all(cloneImages.map(img => {
            if (img.complete && img.naturalWidth > 0) return Promise.resolve();
            if (typeof img.decode === 'function') return img.decode().catch(() => Promise.resolve());
            return new Promise(resolve => {
                img.onload = resolve;
                img.onerror = resolve;
            });
        }));

        const rect = clone.getBoundingClientRect();
        if (rect.width < 100 || rect.height < 100) {
            throw new Error('Tata letak Lampiran ' + section + ' belum siap dirender.');
        }

        const fileName = section === 'A'
            ? 'Surat Pernyataan - Lampiran A.pdf'
            : 'Biodata Penulis - Lampiran B.pdf';

        const worker = html2pdf().set({
            margin: [12, 12, 12, 12],
            filename: fileName,
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false,
                scrollX: 0,
                scrollY: 0,
                windowWidth: Math.max(document.documentElement.clientWidth, 900),
                onclone: function(clonedDocument) {
                    const clonedArea = clonedDocument.getElementById(source.id);
                    if (clonedArea) {
                        clonedArea.style.setProperty('display', 'block', 'important');
                        clonedArea.style.setProperty('visibility', 'visible', 'important');
                        clonedArea.style.setProperty('position', 'static', 'important');
                        clonedArea.style.setProperty('width', '186mm', 'important');
                    }
                }
            },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
            pagebreak: { mode: ['css', 'legacy'], avoid: ['tr', '.ttd-area', '.print-title'] }
        }).from(clone).toPdf();

        const pdf = await worker.get('pdf');
        if (!pdf || pdf.internal.getNumberOfPages() < 1) {
            throw new Error('PDF Lampiran ' + section + ' gagal dirender.');
        }
        const blob = pdf.output('blob');
        if (!blob || blob.size < 1500) {
            throw new Error('PDF Lampiran ' + section + ' terdeteksi kosong. Silakan coba buat ulang.');
        }
        return blob;
    } finally {
        staging.remove();
    }
}

const generatedPdfUrls = { A: null, B: null };

function setGeneratedPdf(inputId, blob, fileName, statusId) {
    const input = document.getElementById(inputId);
    const file = new File([blob], fileName, { type: 'application/pdf', lastModified: Date.now() });
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;

    const section = inputId === 'pdf_bagian_a' ? 'A' : 'B';
    if (generatedPdfUrls[section]) URL.revokeObjectURL(generatedPdfUrls[section]);
    generatedPdfUrls[section] = URL.createObjectURL(blob);

    const frame = document.getElementById('previewPdf' + section);
    const previewButton = document.getElementById('btnPreview' + section);
    if (frame) frame.src = generatedPdfUrls[section];
    if (previewButton) previewButton.disabled = false;

    const status = document.getElementById(statusId);
    if (status) status.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>' +
        fileName + ' berhasil dibuat otomatis dan akan dikirim bersama pengajuan.</span>';
}

function togglePdfPreview(section) {
    const wrap = document.getElementById('previewWrap' + section);
    if (!wrap || !generatedPdfUrls[section]) return;
    const isHidden = wrap.style.display === 'none' || !wrap.style.display;
    wrap.style.display = isHidden ? 'block' : 'none';
    if (isHidden) wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closePdfPreview(section) {
    const wrap = document.getElementById('previewWrap' + section);
    if (wrap) wrap.style.display = 'none';
}

async function generatePdfAndAttach(section) {
    if (pdfGenerationPromise) await pdfGenerationPromise;
    pdfGenerationPromise = (async () => {
        syncData();
        const blob = await createPdfFromArea(section);
        if (section === 'A') {
            setGeneratedPdf('pdf_bagian_a', blob, 'Surat Pernyataan - Lampiran A.pdf', 'statusPdfA');
        } else {
            setGeneratedPdf('pdf_bagian_b', blob, 'Biodata Penulis - Lampiran B.pdf', 'statusPdfB');
        }
    })();
    try { await pdfGenerationPromise; }
    finally { pdfGenerationPromise = null; }
}

async function nextWizard(section) {
    syncData();
    const fields = document.querySelectorAll(section === 'A'
        ? '.required-field[data-group="A"]'
        : '.required-field[data-group="B"]');
    for (const field of fields) {
        if (!field.value || !field.value.trim()) {
            swalWarning(
                'Data Wajib Belum Lengkap',
                'Lengkapi seluruh data wajib pada Lampiran ' + section + ' terlebih dahulu.'
            );
            field.focus();
            return;
        }
    }
    const button = section === 'A'
        ? document.querySelector('#stepA button[onclick="nextWizard(\'A\')"]')
        : document.querySelector('#stepB button[onclick="nextWizard(\'B\')"]');
    if (button) { button.disabled = true; button.dataset.oldText = button.innerHTML; button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Membuat PDF otomatis...'; }
    try {
        await generatePdfAndAttach(section);
        showWizardStep(section === 'A' ? 'B' : 'UPLOAD');
    } catch (error) {
        swalError(
            'PDF Lampiran ' + section + ' Gagal Dibuat',
            error.message || 'PDF Lampiran ' + section + ' gagal dibuat. Silakan coba lagi.'
        );
    } finally {
        if (button) { button.disabled = false; button.innerHTML = button.dataset.oldText || (section === 'A' ? 'Selanjutnya ke Lampiran B' : 'Selanjutnya ke Unggah Berkas'); }
    }
}


/* ============================================================
   SUBMIT
============================================================ */

function getValue(id) {

    const el = document.getElementById(id);

    return el ? el.value.trim() : '';
}


function getRadio(name) {

    const el = document.querySelector(
        'input[name="' + name + '"]:checked'
    );

    return el ? el.value : '';
}


function prepareSubmission() {

    syncData();

    const requiredFields = document.querySelectorAll('.required-field');

    for (const field of requiredFields) {

        if (!field.value || field.value.trim() === '') {

            swalWarning(
                'Data Wajib Belum Lengkap',
                'Masih ada data wajib yang belum diisi. Lengkapi seluruh formulir terlebih dahulu.'
            );

            field.focus();

            return false;
        }
    }

    const namaPengusul = document.getElementById('nama_pengusul');
    const jurusanPengusul = document.getElementById('jurusan_pengusul');

    if (!namaPengusul.value.trim()) {
        swalWarning('Nama Pengusul Kosong', 'Nama pengusul wajib diisi.');
        namaPengusul.focus();
        return false;
    }

    if (!jurusanPengusul.value) {
        swalWarning('Jurusan Belum Dipilih', 'Jurusan wajib dipilih.');
        jurusanPengusul.focus();
        return false;
    }

    const jenisBuku = getJenisBuku();
    if (!jenisBuku) {
        swalWarning('Jenis Buku Belum Dipilih', 'Pilih jenis isi buku terlebih dahulu.');
        return false;
    }
    if (!document.getElementById('pdf_bagian_a').files.length || !document.getElementById('pdf_bagian_b').files.length) {
        swalWarning(
            'PDF Lampiran Belum Tersedia',
            'PDF Lampiran A dan B belum berhasil dibuat otomatis. Silakan kembali dan lanjutkan dari Lampiran A hingga Lampiran B selesai.'
        );
        return false;
    }
    const fileInputs = ['pdf_bagian_a', 'pdf_bagian_b', 'file_buku', 'rps_bahan_ajar'];

    for (const name of fileInputs) {

        const input = document.querySelector(
            'input[name="' + name + '"]'
        );

        if (!input || !input.files || input.files.length === 0) {
            swalWarning(
                'Berkas PDF Belum Lengkap',
                'Lengkapi semua berkas PDF yang diwajibkan untuk jenis buku yang dipilih.'
            );
            return false;
        }

        if (input.files[0].size > 10 * 1024 * 1024) {
            swalWarning('Ukuran File Terlalu Besar', 'Ukuran setiap berkas maksimal 10 MB.');
            input.focus();
            return false;
        }

        const file = input.files[0];

        if (
            file.type !== 'application/pdf' &&
            !file.name.toLowerCase().endsWith('.pdf')
        ) {
            swalWarning('Format File Salah', 'Semua berkas wajib menggunakan format PDF.');
            input.focus();
            return false;
        }
    }

    // DATA LAMPIRAN A
    const lampiranA = {
        nama_lengkap: getValue('in_nama'),
        gelar_akademik: getValue('in_gelar'),
        nidn_nidk_nip_nik: getValue('in_nidn'),
        nama_penulis_lengkap: getValue('in_penulis'),
        judul_naskah: getValue('in_judul'),
        bidang_ilmu: getValue('in_bidang'),
        sumber_pembelajaran: getValue('in_sumber'),
        hasil_terjemahan_saduran: getRadio('is_terjemahan'),
        revisi_buku: getRadio('is_revisi'),
        kumpulan_hasil_penelitian: getRadio('is_penelitian'),
        jenis_kepemilikan_naskah: getRadio('jenis_kepemilikan'),
        bebas_plagiarisme: getRadio('bebas_plagiarisme'),
        jenis_buku: getJenisBuku(),
        jurusan_pengusul: getValue('jurusan_pengusul')
    };

    // DATA PENULIS
    const penulis = [];

    document.querySelectorAll('.penulis-b-card').forEach((card, index) => {

        if (index > 0 && !card.querySelector('.p-nama')?.value.trim()) return;

        const value = (selector) => {
            const el = card.querySelector(selector);
            return el ? el.value.trim() : '';
        };

        penulis.push({

            peran: index === 0
                ? 'Ketua/Penulis Utama'
                : 'Anggota',

            nama: value('.p-nama'),
            gelar: value('.p-gelar'),
            nidn: value('.p-nidn'),
            alamat_rumah: value('.p-alamat'),
            no_hp: value('.p-hp'),
            email: value('.p-email'),
            alamat_kantor: value('.p-kantor'),
            telepon_kantor: value('.p-telp'),

            pendidikan: {
                s1: {
                    tahun: value('.p-s1t'),
                    perguruan_tinggi: value('.p-s1p'),
                    bidang: value('.p-s1b')
                },

                s2: {
                    tahun: value('.p-s2t'),
                    perguruan_tinggi: value('.p-s2p'),
                    bidang: value('.p-s2b')
                },

                s3: {
                    tahun: value('.p-s3t'),
                    perguruan_tinggi: value('.p-s3p'),
                    bidang: value('.p-s3b')
                }
            },

            mata_kuliah: [
                {
                    nama: value('.p-mk1'),
                    strata: value('.p-mk1s')
                },
                {
                    nama: value('.p-mk2'),
                    strata: value('.p-mk2s')
                },
                {
                    nama: value('.p-mk3'),
                    strata: value('.p-mk3s')
                },
                {
                    nama: value('.p-mk4'),
                    strata: value('.p-mk4s')
                }
            ],

            tte_nama: '',
            tte_perihal: PERIHAL_TTE,
            tte_generated: false

        });
    });


    // DATA RIWAYAT
    const readRows = (selector, fields) => {

        return Array.from(document.querySelectorAll(selector)).map(row => {

            const result = {};

            fields.forEach(([key, cls]) => {

                const el = row.querySelector(cls);

                result[key] = el ? el.value.trim() : '';
            });

            return result;
        });
    };


    const riwayat = {

        penelitian: readRows(
            '#penelitianList .dynamic-row',
            [
                ['tahun', '.r-pen-t'],
                ['judul_topik', '.r-pen-j'],
                ['sumber_dana', '.r-pen-d']
            ]
        ),

        publikasi: readRows(
            '#publikasiList .dynamic-row',
            [
                ['nama_penulis', '.r-pub-p'],
                ['tahun', '.r-pub-t'],
                ['judul_artikel', '.r-pub-j'],
                ['nama_berkala', '.r-pub-b'],
                ['volume_halaman', '.r-pub-v'],
                ['akreditasi', '.r-pub-a']
            ]
        ),

        penerbitan_buku: readRows(
            '#bukuList .dynamic-row',
            [
                ['nama_penulis', '.r-buk-p'],
                ['judul_buku', '.r-buk-j'],
                ['tahun', '.r-buk-t'],
                ['penerbit', '.r-buk-pt'],
                ['isbn', '.r-buk-i']
            ]
        )
    };


    // DATA TTE
    const tte = {

        nama_penandatangan: getValue('tte_nama_B'),

        perihal: PERIHAL_TTE,

        qr_generated: document.getElementById('tte_qr_preview_B')?.style.display !== 'none'
    };


    // SIMPAN KE INPUT HIDDEN
    document.getElementById('lampiran_a_json').value =
        JSON.stringify(lampiranA);

    document.getElementById('biodata_penulis_json').value =
        JSON.stringify(penulis);

    document.getElementById('riwayat_json').value =
        JSON.stringify(riwayat);

    document.getElementById('tte_json').value =
        JSON.stringify(tte);


    const submitButton = document.querySelector(
        '#formPengajuanBuku button[type="submit"]'
    );

    if (submitButton) {

        submitButton.disabled = true;

        submitButton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';
    }

    Swal.fire({
        title: 'Mengirim Pengajuan...',
        text: 'Mohon tunggu, jangan tutup halaman ini.',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    return true;
}


/* ============================================================
   INIT
============================================================ */

document.addEventListener('DOMContentLoaded', function() {

    if (document.getElementById('formContainer')) {

        addPenulisB();

        addRow('penelitian');
        addRow('publikasi');
        addRow('buku');

        syncData();

        toggleRpsField();
        const perihalB = document.getElementById('tte_perihal_B');
        if (perihalB) perihalB.value = PERIHAL_TTE;
    }

});

</script>

<?php endif; ?>

</body>
</html>