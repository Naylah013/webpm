<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// ============================================================
// PENGUNCIAN FORMULIR BERDASARKAN PENGATURAN ADMIN
// (Mengikuti mekanisme Buku ISBN: tabel pengaturan_fasilitasi)
// ============================================================

$pendaftaranDibuka = false;
$alasanKunci = 'Belum ada pengumuman pendaftaran Video Digital yang berlaku.';
$infoPeriode = '';
$programVideoAktif = false;

try {
    // Pastikan baris pengaturan ada (sama seperti admin/pengumuman.php)
    mysqli_query(
        $koneksi,
        "INSERT IGNORE INTO pengaturan_fasilitasi
        (id, buku_isbn_aktif, video_digital_aktif)
        VALUES (1, 1, 1)"
    );

    $resPengaturan = mysqli_query(
        $koneksi,
        "SELECT video_digital_aktif
         FROM pengaturan_fasilitasi
         WHERE id = 1
         LIMIT 1"
    );

    if ($resPengaturan && mysqli_num_rows($resPengaturan) > 0) {
        $rowPengaturan = mysqli_fetch_assoc($resPengaturan);
        $programVideoAktif = (int)($rowPengaturan['video_digital_aktif'] ?? 0) === 1;
    }
} catch (Throwable $e) {
    error_log('Error membaca pengaturan Video Digital: ' . $e->getMessage());
    $programVideoAktif = false;
}

try {
    $sqlPengumuman = "
        SELECT *
        FROM pengumuman_fasilitasi
        WHERE kategori IN ('Video Digital', 'Semua')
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

        if (!$programVideoAktif) {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Layanan Video Digital sedang DINONAKTIFKAN oleh Admin.';
        } elseif ($statusVal === 'ditutup') {
            $pendaftaranDibuka = false;
            $alasanKunci = 'Pendaftaran Video Digital sedang DITUTUP oleh Admin.';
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
            $alasanKunci = 'Pendaftaran Video Digital sudah berakhir.';
        } else {
            $pendaftaranDibuka = true;
            $alasanKunci = '';
        }
    } else {
        if (!$programVideoAktif) {
            $alasanKunci = 'Layanan Video Digital sedang DINONAKTIFKAN oleh Admin.';
        }
    }
} catch (Throwable $e) {
    error_log('Error penguncian Video Digital: ' . $e->getMessage());

    $pendaftaranDibuka = false;
    $alasanKunci = 'Sistem tidak dapat memverifikasi status pendaftaran. Silakan hubungi Admin P4M.';
}

// ============================================================
// CSRF TOKEN
// ============================================================

if (empty($_SESSION['csrf_video_digital'])) {
    $_SESSION['csrf_video_digital'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_video_digital'];

include 'sidebar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konten Digital - P4M Polibatam</title>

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

        .card-syarat,
        .card-form {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            background: white;
        }

        .card-form {
            margin-bottom: 30px;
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

        .member-card,
        .product-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 12px;
            background: #f8fafc;
        }

        textarea.auto-grow {
            resize: vertical;
            min-height: 100px;
            overflow: hidden;
            line-height: 1.6;
        }

        .required-field.is-invalid-custom {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.15) !important;
        }

        /* WIZARD */

        .wizard-progress {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 25px 0 30px;
            gap: 10px;
        }

        .wizard-step {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #94a3b8;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .wizard-step .step-number {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .wizard-step.active {
            color: #0b3b6f;
        }

        .wizard-step.active .step-number {
            background: #0b3b6f;
            color: white;
        }

        .wizard-step.completed {
            color: #198754;
        }

        .wizard-step.completed .step-number {
            background: #198754;
            color: white;
        }

        .wizard-line {
            height: 2px;
            width: 55px;
            background: #e2e8f0;
        }

        .wizard-panel {
            display: none;
        }

        .wizard-panel.active {
            display: block;
        }

        .wizard-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .pdf-status {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            border-radius: 8px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            margin-top: 15px;
        }

        .pdf-status.pending {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
        }

        #print-area-C,
        #print-area-D {
            display: none;
        }

        /* CSS KHUSUS PDF */

        .pdf-render-area {
            background: white;
            color: #000;
            font-family: 'Times New Roman', Times, serif;
            width: 794px;
            padding: 56px;
            font-size: 11pt;
            line-height: 1.4;
        }

        .pdf-render-area .print-title {
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px;
            text-transform: uppercase;
            font-size: 12.5pt;
            line-height: 1.3;
        }

        .pdf-render-area p {
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .pdf-render-area ol {
            margin-top: 5px;
            margin-bottom: 15px;
            padding-left: 20px;
            text-align: justify;
        }

        .pdf-render-area ol li {
            margin-bottom: 5px;
        }

        .pdf-render-area .print-row {
            display: flex;
            margin-bottom: 5px;
            align-items: flex-start;
        }

        .pdf-render-area .print-label {
            width: 180px;
            flex-shrink: 0;
        }

        .pdf-render-area .print-colon {
            width: 15px;
            flex-shrink: 0;
        }

        .pdf-render-area .print-value {
            flex: 1;
            border-bottom: 1px solid #000;
            min-height: 18px;
            padding-left: 5px;
            overflow-wrap: anywhere;
        }

        .pdf-render-area .ttd-area {
            width: 250px;
            float: right;
            text-align: center;
            margin-top: 30px;
            font-size: 11pt;
            line-height: 1.5;
        }

        .pdf-render-area .ttd-img {
            max-height: 60px;
            margin: 5px 0;
        }

        .pdf-render-area .ttd-nama {
            border-top: 1px solid #000;
            display: inline-block;
            padding: 0 10px;
            margin-top: 5px;
            font-weight: bold;
        }

        .pdf-render-area .page-break {
            page-break-before: always;
            break-before: page;
        }

        .pdf-render-area .print-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10pt;
        }

        .pdf-render-area .print-table th,
        .pdf-render-area .print-table td {
            border: 1px solid #000;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }

        .pdf-render-area .print-table th {
            font-weight: normal;
            text-align: center;
            vertical-align: middle;
        }

        .pdf-render-area .teks-bebas {
            text-align: justify;
            margin-bottom: 10px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .pdf-render-area .italic-desc {
            font-style: italic;
            font-size: 10pt;
            margin-left: 20px;
            display: block;
            margin-top: 3px;
            color: #555;
        }

        .pdf-render-area #print-area-D .print-label {
            width: 150px;
        }

        .pdf-render-area #print-area-D .member-print {
            margin-bottom: 10px;
        }

        @media print {
            @page {
                size: A4;
                margin: 1.5cm;
            }

            body {
                margin-left: 0 !important;
                background: white;
            }

            .sidebar,
            .no-print,
            .main-content {
                display: none !important;
            }

            .print-active {
                display: block !important;
                font-family: 'Times New Roman', Times, serif;
                color: #000;
            }
        }

        @media (max-width: 768px) {
            body {
                margin-left: 0;
            }

            .main-content {
                padding: 15px;
            }

            .wizard-step span.step-text {
                display: none;
            }

            .wizard-line {
                width: 25px;
            }
        }
    </style>
</head>

<body>

<div class="main-content">

    <div class="mb-4 no-print">
        <p class="text-uppercase text-muted fw-bold mb-1" style="letter-spacing: 1px; font-size: 0.8rem;">
            Program Fasilitasi
        </p>
        <h2 class="fw-bold" style="color: #0f172a; font-family: 'Source Serif 4', serif;">
            Pembuatan Konten Digital
        </h2>
    </div>

    <!-- PERSYARATAN -->

    <div class="card card-syarat mb-5 no-print">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">
                <i class="bi bi-info-circle me-2"></i> Persyaratan & Ketentuan
            </h5>

            <ul class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                <li>Terbuka untuk semua dosen aktif Polibatam (NIDN/NIDK/NUPTK).</li>
                <li>Maksimal 1 proposal per tahun sebagai ketua, dan maksimal 2 sebagai anggota.</li>
                <li>Konten yang diusulkan belum pernah memperoleh insentif sejenis.</li>
                <li>Berkas administrasi wajib: Surat Pernyataan (Lampiran C) dan Proposal (Lampiran D) maksimal 5 halaman.</li>
            </ul>
        </div>
    </div>

    <?php if (!$pendaftaranDibuka): ?>

        <div class="alert alert-warning no-print" role="alert">
            <h5 class="alert-heading fw-bold">
                <i class="bi bi-lock-fill me-2"></i>Formulir Pengajuan Terkunci
            </h5>

            <p class="mb-1">
                <?= htmlspecialchars($alasanKunci, ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <?php if (!empty($infoPeriode)): ?>
                <p class="mb-0">
                    <small><?= htmlspecialchars($infoPeriode, ENT_QUOTES, 'UTF-8'); ?></small>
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
            <p class="text-muted">Silakan lengkapi data pengajuan konten digital Anda.</p>

            <?php if (!empty($infoPeriode)): ?>
                <p class="text-success small">
                    <i class="bi bi-calendar-check me-1"></i>
                    <?= htmlspecialchars($infoPeriode, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- PROGRESS WIZARD -->

        <div class="wizard-progress no-print" id="wizardProgress">
            <div class="wizard-step active" id="progress1">
                <div class="step-number">1</div>
                <span class="step-text">Lampiran C</span>
            </div>

            <div class="wizard-line"></div>

            <div class="wizard-step" id="progress2">
                <div class="step-number">2</div>
                <span class="step-text">Lampiran D</span>
            </div>

            <div class="wizard-line"></div>

            <div class="wizard-step" id="progress3">
                <div class="step-number">3</div>
                <span class="step-text">Pengiriman</span>
            </div>
        </div>

        <!-- FORM WIZARD -->

        <div class="card card-form no-print">
            <div class="card-body p-4">

                <!-- ==========================================
                     STEP 1: LAMPIRAN C
                =========================================== -->

                <div class="wizard-panel active" id="stepC">

                    <div class="section-title">
                        <i class="bi bi-file-earmark-text me-2"></i>
                        Lampiran C: Surat Pernyataan
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Lengkapi seluruh data Surat Pernyataan.
                        Setelah selesai, klik Selanjutnya untuk membuat PDF secara otomatis.
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                        <div class="col-md-8">
                            <input type="text" id="c_nama" class="form-control required-field required-c" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                        <div class="col-md-8">
                            <input type="text" id="c_gelar" class="form-control required-field required-c" placeholder="Contoh: S.Kom., M.T." oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                        <div class="col-md-8">
                            <input type="text" id="c_nidn" class="form-control required-field required-c" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Nama Mata Kuliah</div>
                        <div class="col-md-8">
                            <input type="text" id="c_matkul" class="form-control required-field required-c" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                        <div class="col-md-8">
                            <input type="text" id="c_bidang" class="form-control required-field required-c" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Jurusan</div>
                        <div class="col-md-8">
                            <input type="text" id="c_jurusan" class="form-control required-field required-c" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-4 mt-2">
                        <div class="col-md-4 fw-semibold">Jenis Pengajuan</div>
                        <div class="col-md-8">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input required-field required-c" type="radio" name="jenis_pengajuan" id="jenis_pribadi" value="Pribadi" onchange="syncData()">
                                <label class="form-check-label" for="jenis_pribadi">Pribadi</label>
                            </div>

                            <div class="form-check form-check-inline">
                                <input class="form-check-input required-field required-c" type="radio" name="jenis_pengajuan" id="jenis_tim" value="Tim" onchange="syncData()">
                                <label class="form-check-label" for="jenis_tim">Tim</label>
                            </div>
                        </div>
                    </div>

                    <!-- TTE C -->

                    <div class="row mb-4 border-top pt-3">
                        <div class="col-12">
                            <label class="form-label text-primary">
                                <i class="bi bi-qr-code me-1"></i>
                                Tanda Tangan Elektronik (TTE) - C
                            </label>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="tte_nama" class="form-label">Nama penandatangan</label>
                                    <input type="text" id="tte_nama" class="form-control required-field required-c" placeholder="Masukkan nama penandatangan" oninput="syncData()">
                                </div>

                                <div class="col-md-6">
                                    <label for="tte_perihal" class="form-label">Perihal</label>
                                    <input type="text" id="tte_perihal" class="form-control required-field required-c" placeholder="Contoh: Persetujuan Surat Pernyataan" oninput="syncData()">
                                </div>
                            </div>

                            <button type="button" class="btn btn-primary mt-3" onclick="generateTTE('C')">
                                <i class="bi bi-qr-code me-1"></i>
                                Generate TTE & QR Code
                            </button>

                            <div id="tte_qr_preview_C" class="mt-3" style="display:none;">
                                <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat.</div>
                                <div id="tte_qrcode_C" class="d-inline-block bg-white p-2 border rounded"></div>
                            </div>
                        </div>
                    </div>

                    <div id="statusPdfC" class="pdf-status pending">
                        <i class="bi bi-file-earmark-pdf fs-4"></i>
                        <div>
                            <strong>PDF Lampiran C belum dibuat</strong>
                            <div class="small">PDF akan dibuat otomatis setelah Anda melanjutkan.</div>
                        </div>
                    </div>

                    <div class="wizard-navigation">
                        <span class="text-muted small">Tahap 1 dari 3</span>

                        <button type="button" class="btn btn-primary" id="btnNextC" onclick="nextWizard('C')">
                            Selanjutnya
                            <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                    </div>

                </div>

                <!-- ==========================================
                     STEP 2: LAMPIRAN D
                =========================================== -->

                <div class="wizard-panel" id="stepD">

                    <div class="section-title">
                        <i class="bi bi-file-earmark-richtext me-2"></i>
                        Lampiran D: Proposal
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Lengkapi seluruh isi proposal. PDF Lampiran D akan dibuat otomatis setelah Anda melanjutkan ke tahap pengiriman.
                    </div>

                    <h6 class="fw-bold text-success mb-3">I. Identitas Diri & Mata Kuliah</h6>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                        <div class="col-md-8">
                            <input type="text" id="d_nama" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                        <div class="col-md-8">
                            <input type="text" id="d_gelar" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                        <div class="col-md-8">
                            <input type="text" id="d_nidn" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Alamat</div>
                        <div class="col-md-8">
                            <input type="text" id="d_alamat" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">E-Mail</div>
                        <div class="col-md-8">
                            <input type="email" id="d_email" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Jurusan/Program Studi</div>
                        <div class="col-md-8">
                            <input type="text" id="d_prodi" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 fw-semibold">Mata Kuliah</div>
                        <div class="col-md-8">
                            <input type="text" id="d_matkul" class="form-control required-field required-d" oninput="syncData()">
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-4 fw-semibold">Topik (Pisahkan dengan koma)</div>
                        <div class="col-md-8">
                            <input type="text" id="d_topik" class="form-control required-field required-d" placeholder="Topik 1, Topik 2, dst" oninput="syncData()">
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- ANGGOTA -->

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-success mb-0">II. Identitas Anggota</h6>

                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addMember()">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Anggota
                        </button>
                    </div>

                    <p class="text-muted small">
                        Isi bagian ini apabila konten dikerjakan bersama tim. Jika individu, kosongkan saja.
                    </p>

                    <div id="member-container"></div>

                    <hr class="my-4">

                    <!-- ISI PROPOSAL -->

                    <h6 class="fw-bold text-success mb-3">III. Isi Proposal</h6>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">1. Pendahuluan / Latar Belakang</label>
                        <textarea id="d_pendahuluan" class="form-control required-field required-d auto-grow" rows="6" oninput="autoGrow(this); syncData();" placeholder="Ketik latar belakang di sini..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">2. Tujuan</label>
                        <textarea id="d_tujuan" class="form-control required-field required-d auto-grow" rows="5" oninput="autoGrow(this); syncData();" placeholder="Ketik tujuan di sini..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">3. Konsep dan Skenario Produk</label>
                        <textarea id="d_konsep" class="form-control required-field required-d auto-grow" rows="5" oninput="autoGrow(this); syncData();" placeholder="Ketik konsep di sini..."></textarea>
                    </div>

                    <!-- PRODUK -->

                    <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
                        <label class="form-label fw-semibold mb-0">4. Rincian Produk</label>

                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addProduct()">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Produk
                        </button>
                    </div>

                    <div id="product-container"></div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">5. Mekanisme Pembuatan Konten Digital</label>
                        <textarea id="d_mekanisme" class="form-control required-field required-d auto-grow" rows="5" oninput="autoGrow(this); syncData();" placeholder="Ketik mekanisme di sini..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">6. Lain-lain</label>
                        <textarea id="d_lain" class="form-control auto-grow" rows="4" oninput="autoGrow(this); syncData();" placeholder="Ketik lain-lain di sini..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">7. Penutup</label>
                        <textarea id="d_penutup" class="form-control required-field required-d auto-grow" rows="5" oninput="autoGrow(this); syncData();" placeholder="Ketik penutup di sini..."></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">8. Lampiran (Link RPS/Silabus)</label>
                        <input type="url" id="d_link_rps" class="form-control required-field required-d" placeholder="https://..." oninput="syncData()">
                    </div>

                    <!-- TTE D -->

                    <div class="row mb-4 border-top pt-3">
                        <div class="col-12">
                            <label class="form-label text-primary">
                                <i class="bi bi-qr-code me-1"></i>
                                Tanda Tangan Elektronik (TTE) - D
                            </label>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="tte_d_nama" class="form-label">Nama penandatangan</label>
                                    <input type="text" id="tte_d_nama" class="form-control" placeholder="Nama penandatangan" oninput="syncData()">
                                </div>

                                <div class="col-md-6">
                                    <label for="tte_d_perihal" class="form-label">Perihal</label>
                                    <input type="text" id="tte_d_perihal" class="form-control" placeholder="Contoh: Pengesahan Proposal" oninput="syncData()">
                                </div>
                            </div>

                            <button type="button" class="btn btn-primary mt-3" onclick="generateTTE('D')">
                                <i class="bi bi-qr-code me-1"></i>
                                Generate TTE & QR Code
                            </button>

                            <div id="tte_qr_preview_D" class="mt-3" style="display:none;">
                                <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat.</div>
                                <div id="tte_qrcode_D" class="d-inline-block bg-white p-2 border rounded"></div>
                            </div>
                        </div>
                    </div>

                    <div id="statusPdfD" class="pdf-status pending">
                        <i class="bi bi-file-earmark-pdf fs-4"></i>
                        <div>
                            <strong>PDF Lampiran D belum dibuat</strong>
                            <div class="small">PDF akan dibuat otomatis setelah Anda melanjutkan.</div>
                        </div>
                    </div>

                    <div class="wizard-navigation">
                        <button type="button" class="btn btn-outline-secondary" onclick="showWizardStep(1)">
                            <i class="bi bi-arrow-left me-2"></i>
                            Sebelumnya
                        </button>

                        <button type="button" class="btn btn-primary" id="btnNextD" onclick="nextWizard('D')">
                            Selanjutnya
                            <i class="bi bi-arrow-right ms-2"></i>
                        </button>
                    </div>

                </div>

                <!-- ==========================================
                     STEP 3: PENGIRIMAN
                =========================================== -->

                <div class="wizard-panel" id="stepUpload">

                    <div class="section-title">
                        <i class="bi bi-cloud-upload me-2"></i>
                        Konfirmasi & Pengiriman Pengajuan
                    </div>

                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Lampiran C dan Lampiran D berhasil dibuat secara otomatis.
                        Silakan periksa nama pengusul dan pilih jurusan untuk mengirim pengajuan.
                    </div>

                    <form id="formPengajuan" action="simpan_video.php" method="POST" enctype="multipart/form-data">

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                        <input type="hidden" name="lampiran_c_json" id="lampiran_c_json">
                        <input type="hidden" name="proposal_d_json" id="proposal_d_json">
                        <input type="hidden" name="anggota_json" id="anggota_json">
                        <input type="hidden" name="produk_json" id="produk_json">
                        <input type="hidden" name="tte_json" id="tte_json">

                        <!-- FILE PDF OTOMATIS -->
                        <input type="file" name="pdf_bagian_c" id="pdf_bagian_c" accept=".pdf,application/pdf" hidden>
                        <input type="file" name="pdf_bagian_d" id="pdf_bagian_d" accept=".pdf,application/pdf" hidden>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Pengusul</label>
                            <input
                                type="text"
                                name="nama_pengusul"
                                id="nama_pengusul"
                                class="form-control"
                                readonly
                            >
                            <small class="text-muted">
                                Nama diambil otomatis dari Lampiran C.
                            </small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Jurusan</label>

                            <select name="jurusan_pengusul" id="jurusan_pengusul" class="form-select" required>
                                <option value="" disabled selected>-- Pilih Jurusan --</option>
                                <option value="Manajemen Bisnis">Manajemen Bisnis</option>
                                <option value="Teknik Elektro">Teknik Elektro</option>
                                <option value="Teknik Informatika">Teknik Informatika</option>
                                <option value="Teknik Mesin">Teknik Mesin</option>
                            </select>
                        </div>

                        <div class="border rounded p-3 mb-4">
                            <h6 class="fw-bold mb-3">Berkas yang akan dikirim</h6>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                                    <strong>Surat Pernyataan - Lampiran C</strong>
                                    <div class="small text-muted" id="infoFileC">PDF belum tersedia</div>
                                </div>
                                <span class="badge bg-secondary" id="badgeFileC">Belum dibuat</span>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                                    <strong>Proposal - Lampiran D</strong>
                                    <div class="small text-muted" id="infoFileD">PDF belum tersedia</div>
                                </div>
                                <span class="badge bg-secondary" id="badgeFileD">Belum dibuat</span>
                            </div>
                        </div>

                        <div class="wizard-navigation">
                            <button type="button" class="btn btn-outline-secondary" onclick="showWizardStep(2)">
                                <i class="bi bi-arrow-left me-2"></i>
                                Sebelumnya
                            </button>

                            <button type="submit" id="btnKirim" class="btn btn-lg" style="background-color: #0b3b6f; color: white;">
                                <i class="bi bi-send me-2"></i>
                                Kirim ke Admin
                            </button>
                        </div>

                    </form>

                </div>

            </div>
        </div>

        <!-- ==========================================
             PRINT LAMPIRAN C
        =========================================== -->

        <div id="print-area-C">

            <div class="print-title">
                LAMPIRAN C<br><br>
                SURAT PERNYATAAN<br>
                PESERTA PROGRAM FASILITASI PEMBUATAN KONTEN DIGITAL UNTUK PEMBELAJARAN
            </div>

            <p>Yang bertanda tangan di bawah ini:</p>

            <div class="print-row">
                <div class="print-label">Nama Lengkap</div>
                <div class="print-colon">:</div>
                <div class="print-value" id="out_C_nama"></div>
            </div>

            <div class="print-row">
                <div class="print-label">Gelar Akademik</div>
                <div class="print-colon">:</div>
                <div class="print-value" id="out_C_gelar"></div>
            </div>

            <div class="print-row">
                <div class="print-label">NIDN/NIDK/NIP/NIK</div>
                <div class="print-colon">:</div>
                <div class="print-value" id="out_C_nidn"></div>
            </div>

            <div class="print-row">
                <div class="print-label">Nama Matakuliah</div>
                <div class="print-colon">:</div>
                <div class="print-value" id="out_C_matkul"></div>
            </div>

            <div class="print-row">
                <div class="print-label">Bidang Ilmu</div>
                <div class="print-colon">:</div>
                <div class="print-value" id="out_C_bidang"></div>
            </div>

            <div class="print-row">
                <div class="print-label">Jurusan</div>
                <div class="print-colon">:</div>
                <div class="print-value" id="out_C_jurusan"></div>
            </div>

            <p>Dengan ini menyatakan bahwa:</p>

            <ol type="a">
                <li>
                    Konten digital yang saya ajukan merupakan milik
                    <span id="out_C_kepemilikan">saya pribadi/tim*</span>,
                    dan bebas dari plagiarism;
                </li>

                <li>
                    Konten Digital yang diajukan belum pernah mendapatkan Program Fasilitasi atau insentif sejenis.
                </li>

                <li>
                    Konten Digital yang dihasilkan dapat dipublikasikan melalui YouTube Polibatam (P4M)
                    dan dapat digunakan oleh pihak eksternal untuk kebutuhan pembelajaran seperti merdeka belajar dan lainnya.
                </li>

                <li>
                    Saya berkomitmen untuk menyelesaikan program kegiatan sampai selesai
                    (mengirimkan produk ke P4M) sesuai dengan waktu yang ditetapkan.
                </li>
            </ol>

            <p style="text-align: justify;">
                Demikian Surat Pernyataan ini saya buat dengan sesungguhnya.
                Apabila di kemudian hari ditemukan ketidaksesuaian dengan pernyataan ini
                dan atau ada tuntutan dari pihak lain terhadap konten digital (produk) yang saya kirim,
                saya bersedia bertanggung jawab, menerima sanksi sesuai dengan ketentuan yang berlaku,
                dan bersedia mengembalikan seluruh biaya program Program Fasilitasi yang saya terima.
            </p>

            <div class="ttd-area">
                <p id="tanggal_ttd_C">
                    Batam, ..................................<br>Pengusul,
                </p>

                <div id="out_C_ttd_img" style="height: 60px; margin: 10px 0;"></div>

                <p class="ttd-nama">
                    ( <span id="out_C_ttd_nama"></span> )
                </p>
            </div>

            <div style="clear: both;"></div>

            <div class="catatan-kaki" style="font-size: 9pt; margin-top: 40px;">
                * Coret yang tidak perlu
            </div>

        </div>

        <!-- ==========================================
             PRINT LAMPIRAN D
        =========================================== -->

        <div id="print-area-D">

            <!-- SAMPUL -->

            <div style="text-align: center; margin-top: 50px;">
                <h3 style="font-weight: bold; margin-bottom: 50px;">LAMPIRAN D</h3>

                <h4 style="font-weight: bold; margin-bottom: 10px;">
                    PROPOSAL PROGRAM FASILITASI
                </h4>

                <h4 style="font-weight: bold; margin-bottom: 80px;">
                    PEMBUATAN KONTEN DIGITAL DALAM PEMBELAJARAN
                </h4>

                <p style="margin-bottom: 5px;">Diajukan Oleh:</p>

                <p style="font-weight: bold; margin-top: 0;">
                    <span id="out_D_sampul_nama"></span>
                </p>

                <p style="margin-top: 0;">
                    <span id="out_D_sampul_prodi"></span>
                </p>

                <div style="margin: 80px 0;">
                    <img src="../assets/img/logo/polibatam.svg" alt="Logo Polibatam" style="height: 100px;">
                </div>

                <h4 style="font-weight: bold; margin-bottom: 5px;">
                    Pusat Pengembangan Pembelajaran dan Penjaminan Mutu
                </h4>

                <h4 style="font-weight: bold; margin-bottom: 5px;">
                    Politeknik Negeri Batam
                </h4>

                <h4 style="font-weight: bold;">2026</h4>
            </div>

            <div class="page-break"></div>

            <!-- IDENTITAS -->

            <h3 style="font-weight: bold; text-align: center; margin-bottom: 30px;">
                IDENTITAS PENGUSUL
            </h3>

            <p style="font-weight: bold;">I. IDENTITAS DIRI</p>

            <ul style="list-style-type: disc; margin-left: 20px;">
                <li class="print-row">
                    <div class="print-label">Nama Lengkap</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_id_nama"></div>
                </li>

                <li class="print-row">
                    <div class="print-label">Gelar Akademik</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_id_gelar"></div>
                </li>

                <li class="print-row">
                    <div class="print-label">NIDN/NIDK/NIP/NIK</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_id_nidn"></div>
                </li>

                <li class="print-row">
                    <div class="print-label">Alamat</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_id_alamat"></div>
                </li>

                <li class="print-row">
                    <div class="print-label">E-Mail</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_id_email"></div>
                </li>
            </ul>

            <!-- ANGGOTA -->

            <div id="section_anggota_d">
                <p style="font-weight: bold; margin-top: 30px;" id="title_anggota_d">
                    II. IDENTITAS ANGGOTA
                </p>

                <div id="out_D_members"></div>
            </div>

            <!-- MATA KULIAH -->

            <p style="font-weight: bold; margin-top: 30px;">
                <span id="roman_mk">III</span>. IDENTITAS MATA KULIAH
            </p>

            <ul style="list-style-type: disc; margin-left: 20px;">
                <li class="print-row">
                    <div class="print-label">Jurusan/Program Studi</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_mk_prodi"></div>
                </li>

                <li class="print-row">
                    <div class="print-label">Mata Kuliah</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_mk_matkul"></div>
                </li>

                <li class="print-row">
                    <div class="print-label">Topik</div>
                    <div class="print-colon">:</div>
                    <div class="print-value" id="out_D_mk_topik" style="white-space: pre-wrap;"></div>
                </li>
            </ul>

            <div class="page-break"></div>

            <!-- ISI PROPOSAL -->

            <ol style="font-weight: bold; padding-left: 20px; font-size: 12pt;">

                <li style="margin-bottom: 15px;">
                    PENDAHULUAN

                    <span class="italic-desc" id="desc_pendahuluan">
                        Berisi Latar Belakang atau konsep pembelajaran yang saat ini dan yang akan datang
                        untuk mata kuliah yang diajukan serta lainnya dianggap perlu untuk disampaikan.
                    </span>

                    <div class="teks-bebas" id="out_D_pendahuluan" style="font-weight: normal;"></div>
                </li>

                <li style="margin-bottom: 15px;">
                    TUJUAN

                    <span class="italic-desc" id="desc_tujuan">
                        Berisi Tujuan pembuatan produk atau lainnya yang dianggap perlu.
                    </span>

                    <div class="teks-bebas" id="out_D_tujuan" style="font-weight: normal;"></div>
                </li>

                <li style="margin-bottom: 15px;">
                    KONSEP DAN SKENARIO PRODUK

                    <span class="italic-desc" id="desc_konsep">
                        Berisi konsep dan skenario produk yang diusulkan atau lainnya yang dianggap perlu.
                    </span>

                    <div class="teks-bebas" id="out_D_konsep" style="font-weight: normal;"></div>
                </li>

                <li style="margin-bottom: 15px;">
                    RINCIAN PRODUK

                    <table class="print-table" style="margin-top: 10px; font-weight: normal;">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Judul Topik</th>
                                <th>Jumlah Produk</th>
                                <th>Tipe Konten (Video/Aplikasi/VR/AR)</th>
                                <th>Digunakan pada Semester</th>
                            </tr>
                        </thead>

                        <tbody id="out_D_products"></tbody>
                    </table>
                </li>

                <li style="margin-bottom: 15px;">
                    MEKANISME PEMBUATAN KONTEN DIGITAL

                    <span class="italic-desc" id="desc_mekanisme">
                        Berisi mekanisme pembuatan konten digital, alat yang dibutuhkan,
                        dan aplikasi yang digunakan.
                    </span>

                    <div class="teks-bebas" id="out_D_mekanisme" style="font-weight: normal;"></div>
                </li>

                <li style="margin-bottom: 15px;">
                    LAIN-LAIN

                    <span class="italic-desc" id="desc_lain">
                        Tuliskan lain-lain yang dianggap perlu.
                    </span>

                    <div class="teks-bebas" id="out_D_lain" style="font-weight: normal;"></div>
                </li>

                <li style="margin-bottom: 15px;">
                    PENUTUP

                    <div class="teks-bebas" id="out_D_penutup" style="font-weight: normal;"></div>
                </li>

                <li style="margin-bottom: 15px;">
                    LAMPIRAN

                    <div class="teks-bebas" id="out_D_link_rps" style="font-weight: normal;"></div>
                </li>

            </ol>

            <!-- TTE D -->

            <div class="ttd-area" style="margin-top: 30px;">
                <p id="tanggal_ttd_D">
                    Batam, ..................................<br>Pengusul,
                </p>

                <div id="out_D_ttd_img" style="height: 50px; margin: 5px 0;"></div>

                <p class="ttd-nama">
                    ( <span id="out_D_ttd_nama"></span> )
                </p>
            </div>

            <div style="clear: both;"></div>

        </div>

        <!-- LIBRARY -->

        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script>
        let memberCount = 0;
        let productCount = 0;

        let tteDataC = null;
        let tteDataD = null;

        let pdfBlobC = null;
        let pdfBlobD = null;

        let pdfUrlC = null;
        let pdfUrlD = null;

        const PENDAFTARAN_DIBUKA = <?= $pendaftaranDibuka ? 'true' : 'false'; ?>;

        // =====================================================
        // SWEETALERT HELPER
        // =====================================================

        const SwalToast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        function swalSuccess(title, text = '') {
            return Swal.fire({
                icon: 'success',
                title: title,
                text: text,
                confirmButtonColor: '#0b3b6f',
                confirmButtonText: 'OK'
            });
        }

        function swalError(title, text = '') {
            return Swal.fire({
                icon: 'error',
                title: title,
                text: text,
                confirmButtonColor: '#0b3b6f',
                confirmButtonText: 'OK'
            });
        }

        function swalWarning(title, text = '') {
            return Swal.fire({
                icon: 'warning',
                title: title,
                text: text,
                confirmButtonColor: '#0b3b6f',
                confirmButtonText: 'OK'
            });
        }

        function swalInfo(title, text = '') {
            return Swal.fire({
                icon: 'info',
                title: title,
                text: text,
                confirmButtonColor: '#0b3b6f',
                confirmButtonText: 'OK'
            });
        }

        function swalLoading(title, text = '') {
            Swal.fire({
                title: title,
                text: text,
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        // =====================================================
        // HELPER
        // =====================================================

        function getValue(id) {
            const element = document.getElementById(id);
            return element ? element.value.trim() : '';
        }

        function getRadioValue(name) {
            const el = document.querySelector(`input[name="${name}"]:checked`);
            return el ? el.value : '';
        }

        function setText(id, value) {
            const element = document.getElementById(id);
            if (element) element.textContent = value || '';
        }

        function autoGrow(element) {
            element.style.height = 'auto';
            element.style.height = (element.scrollHeight + 2) + 'px';
        }

        function createPrintRow(label, value) {
            const row = document.createElement('div');
            row.className = 'print-row member-print';

            const labelDiv = document.createElement('div');
            labelDiv.className = 'print-label';
            labelDiv.textContent = label;

            const colonDiv = document.createElement('div');
            colonDiv.className = 'print-colon';
            colonDiv.textContent = ':';

            const valueDiv = document.createElement('div');
            valueDiv.className = 'print-value';
            valueDiv.textContent = value || '-';

            row.append(labelDiv, colonDiv, valueDiv);

            return row;
        }

        function getFieldLabel(el) {
            const label = document.querySelector(`label[for="${el.id}"]`);

            if (label) return label.textContent.trim();

            return el.placeholder || el.id || 'Field';
        }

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

        // =====================================================
        // ANGGOTA
        // =====================================================

        function addMember() {
            if (!PENDAFTARAN_DIBUKA) return;

            memberCount++;

            const container = document.getElementById('member-container');

            const card = document.createElement('div');
            card.className = 'member-card';
            card.id = 'member-' + memberCount;

            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong>Anggota ${memberCount}</strong>

                    <button type="button" class="btn btn-sm btn-outline-danger"
                        onclick="removeMember(${memberCount})">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </div>

                <div class="mb-2">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control member-nama" oninput="syncData()">
                </div>

                <div class="mb-2">
                    <label class="form-label">NIDN/NIDK/NIP/NIK</label>
                    <input type="text" class="form-control member-nidn" oninput="syncData()">
                </div>

                <div class="mb-2">
                    <label class="form-label">Jurusan/Program Studi</label>
                    <input type="text" class="form-control member-jurusan" oninput="syncData()">
                </div>
            `;

            container.appendChild(card);
            syncData();
        }

        function removeMember(id) {
            if (!PENDAFTARAN_DIBUKA) return;

            const member = document.getElementById('member-' + id);

            if (member) {
                member.remove();
                syncData();
            }
        }

        // =====================================================
        // PRODUK
        // =====================================================

        function addProduct() {
            if (!PENDAFTARAN_DIBUKA) return;

            productCount++;

            const container = document.getElementById('product-container');

            const card = document.createElement('div');
            card.className = 'product-card';
            card.id = 'product-' + productCount;

            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong>Produk ${productCount}</strong>

                    <button type="button" class="btn btn-sm btn-outline-danger"
                        onclick="removeProduct(${productCount})">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </div>

                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text"
                            class="form-control product-judul required-field required-d"
                            placeholder="Judul Topik"
                            oninput="syncData()">
                    </div>

                    <div class="col-md-2">
                        <input type="number" min="1"
                            class="form-control product-jumlah required-field required-d"
                            placeholder="Jml Produk"
                            oninput="syncData()">
                    </div>

                    <div class="col-md-3">
                        <input type="text"
                            class="form-control product-tipe required-field required-d"
                            placeholder="Tipe Konten"
                            oninput="syncData()">
                    </div>

                    <div class="col-md-3">
                        <input type="text"
                            class="form-control product-semester required-field required-d"
                            placeholder="Semester"
                            oninput="syncData()">
                    </div>
                </div>
            `;

            container.appendChild(card);
            syncData();
        }

        function removeProduct(id) {
            if (!PENDAFTARAN_DIBUKA) return;

            const product = document.getElementById('product-' + id);

            if (product) {
                product.remove();
                syncData();
            }
        }

        // =====================================================
        // KUMPULKAN DATA
        // =====================================================

        function collectMembers() {
            const members = [];

            document.querySelectorAll('#member-container .member-card').forEach(member => {
                members.push({
                    nama: member.querySelector('.member-nama').value.trim(),
                    nidn: member.querySelector('.member-nidn').value.trim(),
                    jurusan: member.querySelector('.member-jurusan').value.trim()
                });
            });

            return members;
        }

        function collectProducts() {
            const products = [];

            document.querySelectorAll('#product-container .product-card').forEach(product => {
                products.push({
                    judul: product.querySelector('.product-judul').value.trim(),
                    jumlah: product.querySelector('.product-jumlah').value.trim(),
                    tipe: product.querySelector('.product-tipe').value.trim(),
                    semester: product.querySelector('.product-semester').value.trim()
                });
            });

            return products;
        }

        function collectFormData() {
            const lampiranC = {
                c_nama: getValue('c_nama'),
                c_gelar: getValue('c_gelar'),
                c_nidn: getValue('c_nidn'),
                c_matkul: getValue('c_matkul'),
                c_bidang: getValue('c_bidang'),
                c_jurusan: getValue('c_jurusan'),
                jenis_pengajuan: getRadioValue('jenis_pengajuan')
            };

            const proposalD = {
                d_nama: getValue('d_nama'),
                d_gelar: getValue('d_gelar'),
                d_nidn: getValue('d_nidn'),
                d_alamat: getValue('d_alamat'),
                d_email: getValue('d_email'),
                d_prodi: getValue('d_prodi'),
                d_matkul: getValue('d_matkul'),
                d_topik: getValue('d_topik'),
                d_pendahuluan: getValue('d_pendahuluan'),
                d_tujuan: getValue('d_tujuan'),
                d_konsep: getValue('d_konsep'),
                d_mekanisme: getValue('d_mekanisme'),
                d_lain: getValue('d_lain'),
                d_penutup: getValue('d_penutup'),
                d_link_rps: getValue('d_link_rps')
            };

            return {
                lampiranC,
                proposalD,
                anggota: collectMembers(),
                produk: collectProducts(),
                tteC: tteDataC,
                tteD: tteDataD
            };
        }

        // =====================================================
        // SINKRONISASI FORM KE TEMPLATE CETAK
        // =====================================================

        function syncData() {
            const tglC = document.getElementById('tanggal_ttd_C');

            if (tglC) {
                tglC.innerHTML = `Batam, ${getTanggalHariIni()}<br>Pengusul,`;
            }

            const tglD = document.getElementById('tanggal_ttd_D');

            if (tglD) {
                tglD.innerHTML = `Batam, ${getTanggalHariIni()}<br>Pengusul,`;
            }

            // LAMPIRAN C

            setText('out_C_nama', getValue('c_nama'));
            setText('out_C_gelar', getValue('c_gelar'));
            setText('out_C_nidn', getValue('c_nidn'));
            setText('out_C_matkul', getValue('c_matkul'));
            setText('out_C_bidang', getValue('c_bidang'));
            setText('out_C_jurusan', getValue('c_jurusan'));

            setText(
                'out_C_ttd_nama',
                getValue('tte_nama') || getValue('c_nama')
            );

            const jenis = getRadioValue('jenis_pengajuan');
            const outKepemilikan = document.getElementById('out_C_kepemilikan');

            if (outKepemilikan) {
                if (jenis === 'Pribadi') {
                    outKepemilikan.innerHTML = 'saya pribadi/<s>tim*</s>';
                } else if (jenis === 'Tim') {
                    outKepemilikan.innerHTML = 'saya <s>pribadi/</s>tim*';
                } else {
                    outKepemilikan.innerHTML = 'saya pribadi/tim*';
                }
            }

            // LAMPIRAN D

            const nama = getValue('d_nama');
            const gelar = getValue('d_gelar');
            const namaLengkap = gelar ? nama + ', ' + gelar : nama;

            setText('out_D_sampul_nama', namaLengkap);
            setText('out_D_sampul_prodi', getValue('d_prodi'));

            setText('out_D_id_nama', nama);
            setText('out_D_id_gelar', gelar);
            setText('out_D_id_nidn', getValue('d_nidn'));
            setText('out_D_id_alamat', getValue('d_alamat'));
            setText('out_D_id_email', getValue('d_email'));

            setText('out_D_mk_prodi', getValue('d_prodi'));
            setText('out_D_mk_matkul', getValue('d_matkul'));

            setText(
                'out_D_ttd_nama',
                getValue('tte_d_nama') || nama
            );

            const topikOutput = document.getElementById('out_D_mk_topik');
            const topikRaw = getValue('d_topik');

            if (topikOutput) {
                if (topikRaw) {
                    topikOutput.textContent = topikRaw
                        .split(',')
                        .map(item => item.trim())
                        .filter(item => item !== '')
                        .map((item, index) => `${index + 1}. ${item}`)
                        .join('\n');
                } else {
                    topikOutput.textContent = '';
                }
            }

            const textFields = [
                { id: 'd_pendahuluan', descId: 'desc_pendahuluan', outId: 'out_D_pendahuluan' },
                { id: 'd_tujuan', descId: 'desc_tujuan', outId: 'out_D_tujuan' },
                { id: 'd_konsep', descId: 'desc_konsep', outId: 'out_D_konsep' },
                { id: 'd_mekanisme', descId: 'desc_mekanisme', outId: 'out_D_mekanisme' },
                { id: 'd_lain', descId: 'desc_lain', outId: 'out_D_lain' },
                { id: 'd_penutup', descId: '', outId: 'out_D_penutup' },
                { id: 'd_link_rps', descId: '', outId: 'out_D_link_rps' }
            ];

            textFields.forEach(field => {
                const val = getValue(field.id);

                setText(field.outId, val);

                if (field.descId) {
                    const descEl = document.getElementById(field.descId);

                    if (descEl) {
                        descEl.style.display = val !== '' ? 'none' : 'block';
                    }
                }
            });

            // ANGGOTA

            const memberOutput = document.getElementById('out_D_members');

            if (memberOutput) {
                memberOutput.innerHTML = '';

                const members = collectMembers();

                const sectionAnggota = document.getElementById('section_anggota_d');
                const romanMk = document.getElementById('roman_mk');

                if (members.length === 0) {
                    if (sectionAnggota) sectionAnggota.style.display = 'none';
                    if (romanMk) romanMk.textContent = 'II';
                } else {
                    if (sectionAnggota) sectionAnggota.style.display = 'block';
                    if (romanMk) romanMk.textContent = 'III';

                    members.forEach((member, index) => {
                        const title = document.createElement('p');
                        title.style.fontWeight = 'bold';
                        title.textContent = `Anggota ${index + 1}`;

                        memberOutput.appendChild(title);
                        memberOutput.appendChild(createPrintRow('Nama Lengkap', member.nama));
                        memberOutput.appendChild(createPrintRow('NIDN/NIDK/NIP/NIK', member.nidn));
                        memberOutput.appendChild(createPrintRow('Jurusan/Program Studi', member.jurusan));
                    });
                }
            }

            // PRODUK

            const productOutput = document.getElementById('out_D_products');

            if (productOutput) {
                productOutput.innerHTML = '';

                const products = collectProducts();

                if (products.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');

                    cell.colSpan = 5;
                    cell.textContent = 'Belum ada rincian produk.';
                    cell.style.textAlign = 'center';

                    row.appendChild(cell);
                    productOutput.appendChild(row);
                } else {
                    products.forEach((product, index) => {
                        const row = document.createElement('tr');

                        [
                            index + 1,
                            product.judul,
                            product.jumlah,
                            product.tipe,
                            product.semester
                        ].forEach((value, cellIndex) => {
                            const cell = document.createElement('td');

                            cell.textContent = value || '-';

                            if (cellIndex === 0) {
                                cell.style.textAlign = 'center';
                            }

                            row.appendChild(cell);
                        });

                        productOutput.appendChild(row);
                    });
                }
            }

            // OTOMATIS MENGISI NAMA PENGUSUL

            const namaPengusul = document.getElementById('nama_pengusul');

            if (namaPengusul) {
                namaPengusul.value = getValue('c_nama');
            }
        }

        // =====================================================
        // VALIDASI
        // =====================================================

        function validateSection(section, markInvalid = false) {
            const selector = section === 'C' ? '.required-c' : '.required-d';
            const fields = document.querySelectorAll(selector);

            const missing = [];
            const radioGroups = {};

            fields.forEach(el => {
                if (el.type === 'radio') {
                    radioGroups[el.name] = true;
                    return;
                }

                const empty = (el.value || '').trim() === '';

                if (empty) {
                    missing.push(getFieldLabel(el));

                    if (markInvalid) {
                        el.classList.add('is-invalid-custom');
                    }
                } else {
                    el.classList.remove('is-invalid-custom');
                }
            });

            Object.keys(radioGroups).forEach(name => {
                const checked = document.querySelector(
                    `input[name="${name}"]:checked`
                );

                if (!checked) {
                    missing.push('Pilihan Jenis Pengajuan');

                    if (markInvalid) {
                        document.querySelectorAll(`input[name="${name}"]`).forEach(radio => {
                            radio.classList.add('is-invalid-custom');
                        });
                    }
                } else {
                    document.querySelectorAll(`input[name="${name}"]`).forEach(radio => {
                        radio.classList.remove('is-invalid-custom');
                    });
                }
            });

            return missing;
        }

        // =====================================================
        // TTE
        // =====================================================

        function generateTTE(type) {
            if (!PENDAFTARAN_DIBUKA) {
                swalWarning('Pendaftaran Tidak Dibuka', 'Pendaftaran sedang tidak dibuka. TTE tidak dapat dibuat.');
                return;
            }

            const isC = type === 'C';

            const nama = getValue(isC ? 'tte_nama' : 'tte_d_nama');
            const perihal = getValue(isC ? 'tte_perihal' : 'tte_d_perihal');

            if (!nama || !perihal) {
                swalWarning(
                    'Data TTE Belum Lengkap',
                    'Nama penandatangan dan perihal wajib diisi untuk TTE Bagian ' + type
                );
                return;
            }

            if (typeof QRCode === 'undefined') {
                swalError(
                    'Library QR Code Gagal Dimuat',
                    'Periksa koneksi internet Anda, lalu muat ulang halaman.'
                );
                return;
            }

            const tanggal = new Date().toISOString();

            const url = new URL('verify_tte.php', window.location.href);

            url.searchParams.set('nama', nama);
            url.searchParams.set('perihal', perihal);
            url.searchParams.set('tanggal', tanggal);

            const tteObj = {
                nama,
                perihal,
                tanggal,
                url: url.toString()
            };

            if (isC) {
                tteDataC = tteObj;
            } else {
                tteDataD = tteObj;
            }

            const qrContainer = document.getElementById('tte_qrcode_' + type);

            if (!qrContainer) return;

            qrContainer.innerHTML = '';

            new QRCode(qrContainer, {
                text: url.toString(),
                width: 150,
                height: 150,
                correctLevel: QRCode.CorrectLevel.H
            });

            const preview = document.getElementById('tte_qr_preview_' + type);

            if (preview) {
                preview.style.display = 'block';
            }

            const printArea = document.getElementById(
                isC ? 'out_C_ttd_img' : 'out_D_ttd_img'
            );

            if (!printArea) return;

            printArea.innerHTML = '';

            setTimeout(() => {
                const qrImage = qrContainer.querySelector('img');
                const qrCanvas = qrContainer.querySelector('canvas');

                const img = document.createElement('img');

                img.alt = 'QR Code TTE';
                img.style.maxHeight = '60px';
                img.style.maxWidth = '100%';

                if (qrImage && qrImage.src) {
                    img.src = qrImage.src;
                    printArea.appendChild(img);
                } else if (qrCanvas) {
                    img.src = qrCanvas.toDataURL('image/png');
                    printArea.appendChild(img);
                }

                const outTtd = document.getElementById(
                    isC ? 'out_C_ttd_nama' : 'out_D_ttd_nama'
                );

                if (outTtd) {
                    outTtd.textContent = nama;
                }
            }, 100);

            syncData();

            SwalToast.fire({
                icon: 'success',
                title: 'TTE Bagian ' + type + ' berhasil dibuat'
            });
        }

        // =====================================================
        // GENERATE PDF OTOMATIS
        // =====================================================

        async function createPdfFromArea(section) {
            if (typeof html2pdf === 'undefined') {
                throw new Error('Library PDF belum berhasil dimuat. Periksa koneksi internet.');
            }

            syncData();

            const source = document.getElementById('print-area-' + section);

            if (!source) {
                throw new Error('Template Lampiran ' + section + ' tidak ditemukan.');
            }

            const staging = document.createElement('div');

            staging.style.position = 'fixed';
            staging.style.left = '-10000px';
            staging.style.top = '0';
            staging.style.width = '794px';
            staging.style.background = '#ffffff';
            staging.style.zIndex = '-9999';

            const clone = source.cloneNode(true);

            clone.style.display = 'block';
            clone.style.width = '794px';
            clone.style.background = '#ffffff';
            clone.style.color = '#000000';
            clone.style.fontFamily = '"Times New Roman", Times, serif';
            clone.style.fontSize = '11pt';
            clone.style.lineHeight = '1.4';
            clone.style.padding = '56px';
            clone.style.boxSizing = 'border-box';

            clone.classList.add('pdf-render-area');

            staging.appendChild(clone);
            document.body.appendChild(staging);

            try {
                if (document.fonts && document.fonts.ready) {
                    await document.fonts.ready;
                }

                const images = Array.from(clone.querySelectorAll('img'));

                await Promise.all(images.map(img => {
                    if (img.complete) {
                        return Promise.resolve();
                    }

                    return new Promise(resolve => {
                        img.onload = resolve;
                        img.onerror = resolve;
                    });
                }));

                const options = {
                    margin: 0,
                    filename: 'Lampiran_' + section + '.pdf',
                    image: {
                        type: 'jpeg',
                        quality: 0.98
                    },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        allowTaint: false,
                        backgroundColor: '#ffffff',
                        logging: false,
                        scrollX: 0,
                        scrollY: 0
                    },
                    jsPDF: {
                        unit: 'mm',
                        format: 'a4',
                        orientation: 'portrait'
                    },
                    pagebreak: {
                        mode: ['css', 'legacy'],
                        before: '.page-break'
                    }
                };

                const blob = await html2pdf()
                    .set(options)
                    .from(clone)
                    .outputPdf('blob');

                if (!blob || blob.size === 0) {
                    throw new Error('PDF gagal dibuat atau hasilnya kosong.');
                }

                return blob;

            } finally {
                staging.remove();
            }
        }

        function setGeneratedPdf(inputId, blob, fileName) {
            const input = document.getElementById(inputId);

            if (!input) {
                throw new Error('Input PDF ' + inputId + ' tidak ditemukan.');
            }

            const file = new File(
                [blob],
                fileName,
                {
                    type: 'application/pdf',
                    lastModified: Date.now()
                }
            );

            const dataTransfer = new DataTransfer();

            dataTransfer.items.add(file);

            input.files = dataTransfer.files;

            return file;
        }

        async function generatePdfAndAttach(section) {
            const statusElement = document.getElementById('statusPdf' + section);

            if (statusElement) {
                statusElement.classList.add('pending');
                statusElement.innerHTML = `
                    <span class="spinner-border spinner-border-sm"></span>
                    <div>
                        <strong>Sedang membuat PDF Lampiran ${section}...</strong>
                        <div class="small">Mohon tunggu sebentar.</div>
                    </div>
                `;
            }

            try {
                const blob = await createPdfFromArea(section);

                const inputId = section === 'C'
                    ? 'pdf_bagian_c'
                    : 'pdf_bagian_d';

                const fileName = section === 'C'
                    ? 'Surat_Pernyataan_Lampiran_C.pdf'
                    : 'Proposal_Lampiran_D.pdf';

                const file = setGeneratedPdf(inputId, blob, fileName);

                if (section === 'C') {
                    pdfBlobC = blob;

                    if (pdfUrlC) {
                        URL.revokeObjectURL(pdfUrlC);
                    }

                    pdfUrlC = URL.createObjectURL(blob);

                } else {
                    pdfBlobD = blob;

                    if (pdfUrlD) {
                        URL.revokeObjectURL(pdfUrlD);
                    }

                    pdfUrlD = URL.createObjectURL(blob);
                }

                if (statusElement) {
                    statusElement.classList.remove('pending');

                    statusElement.innerHTML = `
                        <i class="bi bi-check-circle-fill fs-4"></i>
                        <div>
                            <strong>PDF Lampiran ${section} berhasil dibuat</strong>
                            <div class="small">${file.name} - ${(file.size / 1024 / 1024).toFixed(2)} MB</div>
                        </div>
                    `;
                }

                updateFileInformation();

                return true;

            } catch (error) {
                console.error('Generate PDF error:', error);

                if (statusElement) {
                    statusElement.classList.add('pending');

                    statusElement.innerHTML = `
                        <i class="bi bi-exclamation-circle fs-4"></i>
                        <div>
                            <strong>PDF Lampiran ${section} gagal dibuat</strong>
                            <div class="small">${error.message}</div>
                        </div>
                    `;
                }

                await swalError(
                    'PDF Lampiran ' + section + ' Gagal Dibuat',
                    error.message + '\n\nSilakan coba kembali.'
                );

                return false;
            }
        }

        function updateFileInformation() {
            const fileC = document.getElementById('pdf_bagian_c').files[0];
            const fileD = document.getElementById('pdf_bagian_d').files[0];

            if (fileC) {
                document.getElementById('infoFileC').textContent =
                    fileC.name + ' (' + (fileC.size / 1024 / 1024).toFixed(2) + ' MB)';

                document.getElementById('badgeFileC').className = 'badge bg-success';
                document.getElementById('badgeFileC').textContent = 'Siap dikirim';
            }

            if (fileD) {
                document.getElementById('infoFileD').textContent =
                    fileD.name + ' (' + (fileD.size / 1024 / 1024).toFixed(2) + ' MB)';

                document.getElementById('badgeFileD').className = 'badge bg-success';
                document.getElementById('badgeFileD').textContent = 'Siap dikirim';
            }
        }

        // =====================================================
        // NAVIGASI WIZARD
        // =====================================================

        function showWizardStep(step) {
            document.querySelectorAll('.wizard-panel').forEach(panel => {
                panel.classList.remove('active');
            });

            document.querySelectorAll('.wizard-step').forEach(item => {
                item.classList.remove('active', 'completed');
            });

            if (step === 1) {
                document.getElementById('stepC').classList.add('active');
                document.getElementById('progress1').classList.add('active');
            }

            if (step === 2) {
                document.getElementById('stepD').classList.add('active');

                document.getElementById('progress1').classList.add('completed');
                document.getElementById('progress2').classList.add('active');
            }

            if (step === 3) {
                document.getElementById('stepUpload').classList.add('active');

                document.getElementById('progress1').classList.add('completed');
                document.getElementById('progress2').classList.add('completed');
                document.getElementById('progress3').classList.add('active');

                syncData();
                updateFileInformation();
            }

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        async function nextWizard(section) {
            if (!PENDAFTARAN_DIBUKA) {
                swalWarning('Pendaftaran Tidak Dibuka', 'Pendaftaran sedang tidak dibuka.');
                return;
            }

            syncData();

            const missing = validateSection(section, true);

            if (missing.length > 0) {
                const daftar = missing.slice(0, 10).map(m => '• ' + m).join('<br>');
                const lebih = missing.length > 10
                    ? '<br><em>Dan ' + (missing.length - 10) + ' field lainnya.</em>'
                    : '';

                await Swal.fire({
                    icon: 'warning',
                    title: 'Field Wajib Belum Lengkap',
                    html: 'Masih ada field wajib yang kosong pada Lampiran ' + section + ':<br><br>' +
                          '<div style="text-align:left; display:inline-block;">' + daftar + lebih + '</div>',
                    confirmButtonColor: '#0b3b6f',
                    confirmButtonText: 'Lengkapi'
                });

                const firstInvalid = document.querySelector(
                    section === 'C'
                        ? '.required-c.is-invalid-custom'
                        : '.required-d.is-invalid-custom'
                );

                if (firstInvalid) {
                    firstInvalid.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                    firstInvalid.focus();
                }

                return;
            }

            const button = document.getElementById(
                section === 'C' ? 'btnNextC' : 'btnNextD'
            );

            const originalText = button.innerHTML;

            button.disabled = true;
            button.innerHTML = `
                <span class="spinner-border spinner-border-sm me-2"></span>
                Membuat PDF...
            `;

            try {
                const success = await generatePdfAndAttach(section);

                if (!success) return;

                if (section === 'C') {
                    showWizardStep(2);
                } else {
                    showWizardStep(3);
                }

            } finally {
                button.disabled = false;
                button.innerHTML = originalText;
            }
        }

        // =====================================================
        // SIAPKAN DATA UNTUK BACKEND
        // =====================================================

        function prepareSubmission() {
            syncData();

            const data = collectFormData();

            document.getElementById('lampiran_c_json').value =
                JSON.stringify(data.lampiranC);

            document.getElementById('proposal_d_json').value =
                JSON.stringify(data.proposalD);

            document.getElementById('anggota_json').value =
                JSON.stringify(data.anggota);

            document.getElementById('produk_json').value =
                JSON.stringify(data.produk);

            document.getElementById('tte_json').value =
                JSON.stringify({
                    c: data.tteC,
                    d: data.tteD
                });

            return true;
        }

        // =====================================================
        // SUBMIT FORM
        // =====================================================

        const formEl = document.getElementById('formPengajuan');

        if (formEl) {
            formEl.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!PENDAFTARAN_DIBUKA) {
                    swalWarning('Pendaftaran Tidak Dibuka', 'Pendaftaran sedang tidak dibuka. Pengajuan tidak dapat dikirim.');
                    return;
                }

                syncData();

                const namaPengusul = document.getElementById('nama_pengusul');
                const jurusanPengusul = document.getElementById('jurusan_pengusul');

                if (!namaPengusul.value.trim()) {
                    swalWarning('Nama Pengusul Kosong', 'Nama pengusul belum tersedia. Periksa kembali Lampiran C.');
                    showWizardStep(1);
                    return;
                }

                if (!jurusanPengusul.value) {
                    jurusanPengusul.classList.add('is-invalid-custom');
                    swalWarning('Jurusan Belum Dipilih', 'Silakan pilih jurusan terlebih dahulu.');
                    jurusanPengusul.focus();
                    return;
                }

                jurusanPengusul.classList.remove('is-invalid-custom');

                const fileC = document.getElementById('pdf_bagian_c');
                const fileD = document.getElementById('pdf_bagian_d');

                if (!fileC.files.length || !fileD.files.length) {
                    swalWarning(
                        'PDF Belum Tersedia',
                        'PDF Lampiran C atau Lampiran D belum tersedia. Silakan kembali ke tahap sebelumnya dan buat PDF kembali.'
                    );

                    if (!fileC.files.length) {
                        showWizardStep(1);
                    } else {
                        showWizardStep(2);
                    }

                    return;
                }

                const maxSize = 10 * 1024 * 1024;

                if (fileC.files[0].size > maxSize || fileD.files[0].size > maxSize) {
                    swalWarning('Ukuran File Terlalu Besar', 'Ukuran masing-masing file PDF maksimal 10 MB.');
                    return;
                }

                const isPdf = file => {
                    return file.type === 'application/pdf' ||
                        file.name.toLowerCase().endsWith('.pdf');
                };

                if (!isPdf(fileC.files[0]) || !isPdf(fileD.files[0])) {
                    swalWarning('Format File Salah', 'File yang dibuat harus berformat PDF.');
                    return;
                }

                prepareSubmission();

                const button = document.getElementById('btnKirim');

                button.disabled = true;
                button.innerHTML = `
                    <span class="spinner-border spinner-border-sm me-2"></span>
                    Mengirim Pengajuan...
                `;

                swalLoading('Mengirim Pengajuan...', 'Mohon tunggu, jangan tutup halaman ini.');

                // Lanjutkan submit setelah seluruh validasi selesai.
                formEl.submit();
            });
        }

        // =====================================================
        // NOTIFIKASI HASIL PENGAJUAN (SweetAlert2)
        // =====================================================

        const params = new URLSearchParams(window.location.search);

        const status = params.get('status');
        const pesan = params.get('pesan');

        if (status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Pengajuan Berhasil Dikirim',
                text: 'Pengajuan konten digital berhasil dikirim dan tersimpan.',
                confirmButtonColor: '#0b3b6f',
                confirmButtonText: 'Selesai'
            }).then(() => {
                window.history.replaceState(
                    {},
                    document.title,
                    window.location.pathname
                );
            });
        }

        if (status === 'error') {
            Swal.fire({
                icon: 'error',
                title: 'Pengajuan Gagal Dikirim',
                text: pesan || 'Pengajuan gagal dikirim. Silakan periksa kembali formulir.',
                confirmButtonColor: '#0b3b6f',
                confirmButtonText: 'Coba Lagi'
            }).then(() => {
                window.history.replaceState(
                    {},
                    document.title,
                    window.location.pathname
                );
            });
        }

        // =====================================================
        // INISIALISASI
        // =====================================================

        if (PENDAFTARAN_DIBUKA) {
            addProduct();

            document.querySelectorAll('textarea.auto-grow').forEach(autoGrow);
        }

        syncData();

        // =====================================================
        // VALIDASI VISUAL INPUT
        // =====================================================

        document.addEventListener('focusin', function(e) {
            if (
                e.target.classList &&
                e.target.classList.contains('required-field')
            ) {
                e.target.dataset.touched = 'true';
            }
        });

        document.addEventListener('focusout', function(e) {
            if (
                e.target.classList &&
                e.target.classList.contains('required-field') &&
                e.target.dataset.touched === 'true'
            ) {
                if (
                    (e.target.value || '').trim() === '' &&
                    e.target.type !== 'radio'
                ) {
                    e.target.classList.add('is-invalid-custom');
                } else {
                    e.target.classList.remove('is-invalid-custom');
                }
            }
        });

        document.addEventListener('input', function(e) {
            if (
                e.target.classList &&
                e.target.classList.contains('required-field')
            ) {
                if ((e.target.value || '').trim() !== '') {
                    e.target.classList.remove('is-invalid-custom');
                }
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target.type === 'radio') {
                document.querySelectorAll(
                    `input[name="${e.target.name}"]`
                ).forEach(radio => {
                    radio.classList.remove('is-invalid-custom');
                });
            }
        });
        </script>

    <?php endif; ?>

</div>

</body>
</html>