<?php
session_start();

require_once __DIR__ . '/../koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// ============================================================
// PENGUNCIAN FORMULIR BERDASARKAN PENGUMUMAN ADMIN
// ============================================================

$pendaftaranDibuka = false;
$alasanKunci = 'Belum ada pengumuman pendaftaran Video Digital yang berlaku.';
$infoPeriode = '';

try {
    /*
     * Mengambil pengumuman Video Digital atau Semua.
     * Status draft dan terjadwal tidak boleh digunakan.
     *
     * Nilai tanggal_publikasi 0000-00-00 00:00:00
     * tidak dibandingkan secara langsung dengan string tanggal nol.
     * Nilai tersebut akan dianggap tanggal lama oleh perbandingan <= NOW().
     */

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

        // Periksa tanggal mulai
        if (
            $tanggalMulai !== '' &&
            $tanggalMulai !== '0000-00-00' &&
            $tanggalMulai !== '0000-00-00 00:00:00'
        ) {
            $mulai = new DateTime($tanggalMulai, $zona);
        }

        // Periksa tanggal selesai
        if (
            $tanggalSelesai !== '' &&
            $tanggalSelesai !== '0000-00-00' &&
            $tanggalSelesai !== '0000-00-00 00:00:00'
        ) {
            $selesai = new DateTime($tanggalSelesai, $zona);
            $selesai->setTime(23, 59, 59);
        }

        // Informasi periode pendaftaran
        if ($mulai && $selesai) {
            $infoPeriode = 'Periode pendaftaran: ' .
                $mulai->format('d-m-Y') . ' s.d. ' .
                $selesai->format('d-m-Y') . ' WIB.';
        }

        // Periksa status pengumuman
        if ($statusVal === 'ditutup') {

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

        .main-content { padding: 30px; }

        .card-syarat, .card-form {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            background: white;
        }

        .card-form { margin-bottom: 30px; }

        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0b3b6f;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .form-label { font-weight: 600; font-size: 0.9rem; color: #334155; }

        .member-card, .product-card {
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

        #print-area-C, #print-area-D { display: none; }

        @media print {
            @page { size: A4; margin: 1.5cm; }
            body { margin-left: 0 !important; background: white; }
            .sidebar, .no-print, .main-content { display: none !important; }
            .print-active { display: block !important; font-family: 'Times New Roman', Times, serif; color: #000; }

            #print-area-C.print-active {
                font-size: 11pt;
                line-height: 1.4;
            }

            #print-area-C .print-title {
                font-weight: bold;
                text-align: center;
                margin-bottom: 20px;
                text-transform: uppercase;
                font-size: 12.5pt;
                line-height: 1.3;
            }

            #print-area-C p {
                margin-top: 10px;
                margin-bottom: 10px;
            }

            #print-area-C ol {
                margin-top: 5px;
                margin-bottom: 15px;
                padding-left: 20px;
                text-align: justify;
            }

            #print-area-C ol li {
                margin-bottom: 5px;
            }

            #print-area-C .print-row {
                display: flex;
                margin-bottom: 4px;
                align-items: flex-start;
            }
            #print-area-C .print-label { width: 180px; }
            #print-area-C .print-colon { width: 10px; }
            #print-area-C .print-value { flex: 1; border-bottom: 1px solid #000; min-height: 18px; padding-left: 5px; }

            #print-area-C .ttd-area {
                width: 250px;
                float: right;
                text-align: center;
                margin-top: 20px;
                font-size: 11pt;
                line-height: 1.4;
            }
            #print-area-C .ttd-nama { border-top: 1px solid #000; display: inline-block; padding: 0 15px; margin-top: 10px; font-weight: bold; }

            #print-area-C .catatan-kaki {
                font-size: 9pt;
                margin-top: 40px;
                clear: both;
            }

            #print-area-D.print-active { font-size: 11pt; line-height: 1.3; }
            #print-area-D p { margin-top: 5px; margin-bottom: 5px; }

            .print-title { font-weight: bold; text-align: center; margin-bottom: 20px; text-transform: uppercase; }
            .print-row { display: flex; margin-bottom: 5px; align-items: flex-start; }
            .print-label { width: 180px; flex-shrink: 0; }
            .print-colon { width: 15px; flex-shrink: 0; }
            .print-value { flex: 1; border-bottom: 1px solid #000; min-height: 18px; padding-left: 5px; overflow-wrap: anywhere; }

            .ttd-area { width: 250px; float: right; text-align: center; margin-top: 30px; font-size: 11pt; line-height: 1.5; }
            .ttd-img { max-height: 60px; margin: 5px 0; }
            .ttd-nama { border-top: 1px solid #000; display: inline-block; padding: 0 10px; margin-top: 5px; font-weight: bold; }

            .page-break { page-break-before: always; break-before: page; }

            .print-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 10pt; }
            .print-table th, .print-table td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
            .print-table th { font-weight: normal; text-align: center; vertical-align: middle; }

            .teks-bebas { text-align: justify; margin-bottom: 10px; white-space: pre-wrap; overflow-wrap: anywhere; }
            .italic-desc { font-style: italic; font-size: 10pt; margin-left: 20px; display: block; margin-top: 3px; color: #555; }
            #print-area-D .print-label { width: 150px; }
            #print-area-D .print-row { list-style: none; }
            #print-area-D .member-print { margin-bottom: 10px; }
        }
    </style>
</head>

<body>

<div class="main-content">
    <div class="mb-4 no-print">
        <p class="text-uppercase text-muted fw-bold mb-1" style="letter-spacing: 1px; font-size: 0.8rem;">Program Fasilitasi</p>
        <h2 class="fw-bold" style="color: #0f172a; font-family: 'Source Serif 4', serif;">Pembuatan Konten Digital</h2>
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
        <!-- TAMPILAN JIKA TERKUNCI -->
        <div class="alert alert-warning no-print" role="alert">
            <h5 class="alert-heading fw-bold"><i class="bi bi-lock-fill me-2"></i>Formulir Pengajuan Terkunci</h5>
            <p class="mb-1"><?= htmlspecialchars($alasanKunci, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php if (!empty($infoPeriode)): ?>
                <p class="mb-0"><small><?= htmlspecialchars($infoPeriode, ENT_QUOTES, 'UTF-8'); ?></small></p>
            <?php endif; ?>
            <hr>
            <p class="mb-0 text-muted">Anda tetap dapat membaca persyaratan & ketentuan di atas. Silakan hubungi Admin P4M untuk informasi lebih lanjut.</p>
        </div>
    <?php else: ?>
        <!-- TAMPILAN JIKA DIBUKA -->
        <div class="mb-3 no-print">
            <h4 class="fw-bold">Formulir Pengajuan</h4>
            <p class="text-muted">Silakan lengkapi data pengajuan konten digital Anda.</p>
            <?php if (!empty($infoPeriode)): ?>
                <p class="text-success small"><i class="bi bi-calendar-check me-1"></i><?= htmlspecialchars($infoPeriode, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>

        <!-- FORM DATA -->
        <div class="card card-form no-print">
            <div class="card-body p-4">
                <!-- LAMPIRAN C -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran C: Surat Pernyataan</div>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-export" id="btnExportC" onclick="printSection('C')" disabled>
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian C
                    </button>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" id="c_nama" class="form-control required-field required-c" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" id="c_gelar" class="form-control required-field required-c" placeholder="Contoh: S.Kom., M.T." oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" id="c_nidn" class="form-control required-field required-c" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Mata Kuliah</div>
                    <div class="col-md-8"><input type="text" id="c_matkul" class="form-control required-field required-c" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                    <div class="col-md-8"><input type="text" id="c_bidang" class="form-control required-field required-c" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Jurusan</div>
                    <div class="col-md-8"><input type="text" id="c_jurusan" class="form-control required-field required-c" oninput="syncData()"></div>
                </div>

                <div class="row mb-4 mt-2">
                    <div class="col-md-4 fw-semibold">Jenis Pengajuan (Untuk Coretan PDF)</div>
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
                        <label class="form-label text-primary"><i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE) - C</label>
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
                            <i class="bi bi-qr-code me-1"></i> Generate TTE & QR Code
                        </button>
                        <div id="tte_qr_preview_C" class="mt-3" style="display:none;">
                            <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat.</div>
                            <div id="tte_qrcode_C" class="d-inline-block bg-white p-2 border rounded"></div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- LAMPIRAN D -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran D: Proposal</div>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-export" id="btnExportD" onclick="printSection('D')" disabled>
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian D
                    </button>
                </div>

                <h6 class="fw-bold text-success mb-3">I. Identitas Diri & Mata Kuliah</h6>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" id="d_nama" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" id="d_gelar" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" id="d_nidn" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat</div>
                    <div class="col-md-8"><input type="text" id="d_alamat" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">E-Mail</div>
                    <div class="col-md-8"><input type="email" id="d_email" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Jurusan/Program Studi</div>
                    <div class="col-md-8"><input type="text" id="d_prodi" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Mata Kuliah</div>
                    <div class="col-md-8"><input type="text" id="d_matkul" class="form-control required-field required-d" oninput="syncData()"></div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-4 fw-semibold">Topik (Pisahkan dengan koma)</div>
                    <div class="col-md-8"><input type="text" id="d_topik" class="form-control required-field required-d" placeholder="Topik 1, Topik 2, dst" oninput="syncData()"></div>
                </div>

                <hr class="my-4">

                <!-- ANGGOTA -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-success mb-0">II. Identitas Anggota</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addMember()">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Anggota
                    </button>
                </div>
                <p class="text-muted small">Isi bagian ini apabila konten dikerjakan bersama tim. Jika individu, kosongkan saja.</p>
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
                        <label class="form-label text-primary"><i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE) - D</label>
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
                            <i class="bi bi-qr-code me-1"></i> Generate TTE & QR Code
                        </button>
                        <div id="tte_qr_preview_D" class="mt-3" style="display:none;">
                            <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat.</div>
                            <div id="tte_qrcode_D" class="d-inline-block bg-white p-2 border rounded"></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- UPLOAD DAN KIRIM -->
        <div class="card card-form no-print">
            <div class="card-body p-4">
                <div class="section-title"><i class="bi bi-cloud-upload me-2"></i> Unggah Berkas Final & Kirim</div>
                <form id="formPengajuan" action="simpan_video.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="lampiran_c_json" id="lampiran_c_json">
                    <input type="hidden" name="proposal_d_json" id="proposal_d_json">
                    <input type="hidden" name="anggota_json" id="anggota_json">
                    <input type="hidden" name="produk_json" id="produk_json">
                    <input type="hidden" name="tte_json" id="tte_json">

                    <div class="alert alert-warning mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Klik tombol Ekspor PDF pada masing-masing bagian. Simpan file PDF tersebut, lalu unggah kembali di sini.
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-bold">Nama</label>
                            <input type="text" name="nama_pengusul" id="nama_pengusul" class="form-control required-field" placeholder="Masukkan nama dosen pengusul" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-bold">Jurusan</label>
                            <select name="jurusan_pengusul" id="jurusan_pengusul" class="form-select required-field" required>
                                <option value="" disabled selected>-- Pilih Jurusan --</option>
                                <option value="Manajemen Bisnis">Manajemen Bisnis</option>
                                <option value="Teknik Elektro">Teknik Elektro</option>
                                <option value="Teknik Informatika">Teknik Informatika</option>
                                <option value="Teknik Mesin">Teknik Mesin</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">1. Upload Surat Pernyataan (PDF Bagian C)</label>
                        <input type="file" name="pdf_bagian_c" id="pdf_bagian_c" class="form-control" accept=".pdf,application/pdf" required>
                        <small class="text-muted">Format PDF, maksimal 10 MB.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">2. Upload Proposal (PDF Bagian D)</label>
                        <input type="file" name="pdf_bagian_d" id="pdf_bagian_d" class="form-control" accept=".pdf,application/pdf" required>
                        <small class="text-muted">Format PDF, maksimal 10 MB.</small>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-end">
                        <button type="submit" id="btnKirim" class="btn btn-lg" style="background-color: #0b3b6f; color: white;">
                            <i class="bi bi-send me-2"></i> Kirim ke Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- PRINT LAMPIRAN C -->
        <div id="print-area-C">
            <div class="print-title">
                LAMPIRAN C<br><br>
                SURAT PERNYATAAN<br>
                PESERTA PROGRAM FASILITASI PEMBUATAN KONTEN DIGITAL UNTUK PEMBELAJARAN
            </div>

            <p>Yang bertanda tangan di bawah ini:</p>

            <div class="print-row"><div class="print-label">Nama Lengkap</div><div class="print-colon">:</div><div class="print-value" id="out_C_nama"></div></div>
            <div class="print-row"><div class="print-label">Gelar Akademik</div><div class="print-colon">:</div><div class="print-value" id="out_C_gelar"></div></div>
            <div class="print-row"><div class="print-label">NIDN/NIDK/NIP/NIK</div><div class="print-colon">:</div><div class="print-value" id="out_C_nidn"></div></div>
            <div class="print-row"><div class="print-label">Nama Matakuliah</div><div class="print-colon">:</div><div class="print-value" id="out_C_matkul"></div></div>
            <div class="print-row"><div class="print-label">Bidang Ilmu</div><div class="print-colon">:</div><div class="print-value" id="out_C_bidang"></div></div>
            <div class="print-row"><div class="print-label">Jurusan</div><div class="print-colon">:</div><div class="print-value" id="out_C_jurusan"></div></div>

            <p>Dengan ini menyatakan bahwa:</p>
            <ol type="a">
                <li>Konten digital yang saya ajukan merupakan milik <span id="out_C_kepemilikan">saya pribadi/tim*</span>, dan bebas dari plagiarism;</li>
                <li>Konten Digital yang diajukan belum pernah mendapatkan Program Fasilitasi atau insentif sejenis.</li>
                <li>Konten Digital yang dihasilkan dapat dipublikasikan melalui YouTube Polibatam (P4M) dan dapat digunakan oleh pihak eksternal untuk kebutuhan pembelajaran seperti merdeka belajar dan lainnya.</li>
                <li>Saya berkomitmen untuk menyelesaikan program kegiatan sampai selesai (mengirimkan produk ke P4M) sesuai dengan waktu yang ditetapkan.</li>
            </ol>

            <p style="text-align: justify;">
                Demikian Surat Pernyataan ini saya buat dengan sesungguhnya. Apabila di kemudian hari ditemukan ketidaksesuaian dengan pernyataan ini dan atau ada tuntutan dari pihak lain terhadap konten digital (produk) yang saya kirim, saya bersedia bertanggung jawab, menerima sanksi sesuai dengan ketentuan yang berlaku, dan bersedia mengembalikan seluruh biaya program Program Fasilitasi yang saya terima.
            </p>

            <div class="ttd-area">
                <p id="tanggal_ttd_C">Batam, ..................................<br>Pengusul,</p>
                <div id="out_C_ttd_img" style="height: 60px; margin: 10px 0;"></div>
                <p class="ttd-nama">( <span id="out_C_ttd_nama"></span> )</p>
            </div>

            <div style="clear: both;"></div>

            <div class="catatan-kaki">* Coret yang tidak perlu</div>
        </div>

        <!-- PRINT LAMPIRAN D -->
        <div id="print-area-D">
            <!-- SAMPUL -->
            <div style="text-align: center; margin-top: 50px;">
                <h3 style="font-weight: bold; margin-bottom: 50px;">LAMPIRAN D</h3>
                <h4 style="font-weight: bold; margin-bottom: 10px;">PROPOSAL PROGRAM FASILITASI</h4>
                <h4 style="font-weight: bold; margin-bottom: 80px;">PEMBUATAN KONTEN DIGITAL DALAM PEMBELAJARAN</h4>
                <p style="margin-bottom: 5px;">Diajukan Oleh:</p>
                <p style="font-weight: bold; margin-top: 0;"><span id="out_D_sampul_nama"></span></p>
                <p style="margin-top: 0;"><span id="out_D_sampul_prodi"></span></p>
                <div style="margin: 80px 0;">
                    <img src="../assets/img/logo/polibatam.svg" alt="Logo Polibatam" style="height: 100px;">
                </div>
                <h4 style="font-weight: bold; margin-bottom: 5px;">Pusat Pengembangan Pembelajaran dan Penjaminan Mutu</h4>
                <h4 style="font-weight: bold; margin-bottom: 5px;">Politeknik Negeri Batam</h4>
                <h4 style="font-weight: bold;">2026</h4>
            </div>

            <div class="page-break"></div>

            <!-- IDENTITAS -->
            <h3 style="font-weight: bold; text-align: center; margin-bottom: 30px;">IDENTITAS PENGUSUL</h3>
            <p style="font-weight: bold;">I. IDENTITAS DIRI</p>
            <ul style="list-style-type: disc; margin-left: 20px;">
                <li class="print-row"><div class="print-label">Nama Lengkap</div><div class="print-colon">:</div><div class="print-value" id="out_D_id_nama"></div></li>
                <li class="print-row"><div class="print-label">Gelar Akademik</div><div class="print-colon">:</div><div class="print-value" id="out_D_id_gelar"></div></li>
                <li class="print-row"><div class="print-label">NIDN/NIDK/NIP/NIK</div><div class="print-colon">:</div><div class="print-value" id="out_D_id_nidn"></div></li>
                <li class="print-row"><div class="print-label">Alamat</div><div class="print-colon">:</div><div class="print-value" id="out_D_id_alamat"></div></li>
                <li class="print-row"><div class="print-label">E-Mail</div><div class="print-colon">:</div><div class="print-value" id="out_D_id_email"></div></li>
            </ul>

            <!-- BAGIAN ANGGOTA -->
            <div id="section_anggota_d">
                <p style="font-weight: bold; margin-top: 30px;" id="title_anggota_d">II. IDENTITAS ANGGOTA</p>
                <div id="out_D_members"></div>
            </div>

            <!-- BAGIAN MATA KULIAH -->
            <p style="font-weight: bold; margin-top: 30px;">
                <span id="roman_mk">III</span>. IDENTITAS MATA KULIAH
            </p>
            <ul style="list-style-type: disc; margin-left: 20px;">
                <li class="print-row"><div class="print-label">Jurusan/Program Studi</div><div class="print-colon">:</div><div class="print-value" id="out_D_mk_prodi"></div></li>
                <li class="print-row"><div class="print-label">Mata Kuliah</div><div class="print-colon">:</div><div class="print-value" id="out_D_mk_matkul"></div></li>
                <li class="print-row"><div class="print-label">Topik</div><div class="print-colon">:</div><div class="print-value" id="out_D_mk_topik" style="white-space: pre-wrap;"></div></li>
            </ul>

            <div class="page-break"></div>

            <!-- ISI PROPOSAL -->
            <ol style="font-weight: bold; padding-left: 20px; font-size: 12pt;">
                <li style="margin-bottom: 15px;">
                    PENDAHULUAN
                    <span class="italic-desc" id="desc_pendahuluan">Berisi Latar Belakang atau konsep pembelajaran yang saat ini dan yang akan datang untuk mata kuliah yang diajukan serta lainnya dianggap perlu untuk disampaikan.</span>
                    <div class="teks-bebas" id="out_D_pendahuluan" style="font-weight: normal;"></div>
                </li>
                <li style="margin-bottom: 15px;">
                    TUJUAN
                    <span class="italic-desc" id="desc_tujuan">Berisi Tujuan pembuatan produk atau lainnya yang dianggap perlu.</span>
                    <div class="teks-bebas" id="out_D_tujuan" style="font-weight: normal;"></div>
                </li>
                <li style="margin-bottom: 15px;">
                    KONSEP DAN SKENARIO PRODUK
                    <span class="italic-desc" id="desc_konsep">Berisi konsep dan skenario produk yang diusulkan atau lainnya yang dianggap perlu.</span>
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
                    <span class="italic-desc" id="desc_mekanisme">Berisi mekanisme pembuatan konten digital, alat yang dibutuhkan, dan aplikasi yang digunakan.</span>
                    <div class="teks-bebas" id="out_D_mekanisme" style="font-weight: normal;"></div>
                </li>
                <li style="margin-bottom: 15px;">
                    LAIN-LAIN
                    <span class="italic-desc" id="desc_lain">Tuliskan lain-lain yang dianggap perlu.</span>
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
                <p id="tanggal_ttd_D">Batam, ..................................<br>Pengusul,</p>
                <div id="out_D_ttd_img" style="height: 50px; margin: 5px 0;"></div>
                <p class="ttd-nama">( <span id="out_D_ttd_nama"></span> )</p>
            </div>
            <div style="clear: both;"></div>
        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

        <script>
        let memberCount = 0;
        let productCount = 0;
        let tteDataC = null;
        let tteDataD = null;

        const PENDAFTARAN_DIBUKA = <?= $pendaftaranDibuka ? 'true' : 'false'; ?>;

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
            if (el.type === 'radio') {
                const label = document.querySelector(`label[for="${el.id}"]`);
                return label ? label.textContent.trim() : 'Pilihan';
            }
            const label = document.querySelector(`label[for="${el.id}"]`);
            if (label) return label.textContent.trim();
            return el.placeholder || el.id || 'Field';
        }

        function getTanggalHariIni() {
            const bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const d = new Date();
            return d.getDate() + ' ' + bulanIndo[d.getMonth()] + ' ' + d.getFullYear();
        }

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
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeMember(${memberCount})"><i class="bi bi-trash"></i> Hapus</button>
                </div>
                <div class="mb-2"><label class="form-label">Nama Lengkap</label><input type="text" class="form-control member-nama" oninput="syncData()"></div>
                <div class="mb-2"><label class="form-label">NIDN/NIDK/NIP/NIK</label><input type="text" class="form-control member-nidn" oninput="syncData()"></div>
                <div class="mb-2"><label class="form-label">Jurusan/Program Studi</label><input type="text" class="form-control member-jurusan" oninput="syncData()"></div>
            `;
            container.appendChild(card);
            syncData();
        }

        function removeMember(id) {
            if (!PENDAFTARAN_DIBUKA) return;
            const member = document.getElementById('member-' + id);
            if (member) { member.remove(); syncData(); }
        }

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
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeProduct(${productCount})"><i class="bi bi-trash"></i> Hapus</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-4"><input type="text" class="form-control product-judul required-field required-d" placeholder="Judul Topik" oninput="syncData()"></div>
                    <div class="col-md-2"><input type="number" min="1" class="form-control product-jumlah required-field required-d" placeholder="Jml Produk" oninput="syncData()"></div>
                    <div class="col-md-3"><input type="text" class="form-control product-tipe required-field required-d" placeholder="Tipe Konten" oninput="syncData()"></div>
                    <div class="col-md-3"><input type="text" class="form-control product-semester required-field required-d" placeholder="Semester" oninput="syncData()"></div>
                </div>
            `;
            container.appendChild(card);
            syncData();
        }

        function removeProduct(id) {
            if (!PENDAFTARAN_DIBUKA) return;
            const product = document.getElementById('product-' + id);
            if (product) { product.remove(); syncData(); }
        }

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
                c_nama: getValue('c_nama'), c_gelar: getValue('c_gelar'), c_nidn: getValue('c_nidn'),
                c_matkul: getValue('c_matkul'), c_bidang: getValue('c_bidang'), c_jurusan: getValue('c_jurusan'),
                jenis_pengajuan: getRadioValue('jenis_pengajuan')
            };
            const proposalD = {
                d_nama: getValue('d_nama'), d_gelar: getValue('d_gelar'), d_nidn: getValue('d_nidn'),
                d_alamat: getValue('d_alamat'), d_email: getValue('d_email'), d_prodi: getValue('d_prodi'),
                d_matkul: getValue('d_matkul'), d_topik: getValue('d_topik'), d_pendahuluan: getValue('d_pendahuluan'),
                d_tujuan: getValue('d_tujuan'), d_konsep: getValue('d_konsep'), d_mekanisme: getValue('d_mekanisme'),
                d_lain: getValue('d_lain'), d_penutup: getValue('d_penutup'), d_link_rps: getValue('d_link_rps')
            };
            return {
                lampiranC, proposalD, anggota: collectMembers(), produk: collectProducts(),
                tteC: tteDataC, tteD: tteDataD
            };
        }

        function syncData() {
            const tglC = document.getElementById('tanggal_ttd_C');
            if (tglC) tglC.innerHTML = `Batam, ${getTanggalHariIni()}<br>Pengusul,`;
            const tglD = document.getElementById('tanggal_ttd_D');
            if (tglD) tglD.innerHTML = `Batam, ${getTanggalHariIni()}<br>Pengusul,`;

            setText('out_C_nama', getValue('c_nama'));
            setText('out_C_gelar', getValue('c_gelar'));
            setText('out_C_nidn', getValue('c_nidn'));
            setText('out_C_matkul', getValue('c_matkul'));
            setText('out_C_bidang', getValue('c_bidang'));
            setText('out_C_jurusan', getValue('c_jurusan'));
            setText('out_C_ttd_nama', getValue('tte_nama') || getValue('c_nama'));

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
            setText('out_D_ttd_nama', getValue('tte_d_nama') || nama);

            const topikOutput = document.getElementById('out_D_mk_topik');
            const topikRaw = getValue('d_topik');
            if (topikOutput) {
                if (topikRaw) {
                    topikOutput.textContent = topikRaw.split(',').map(item => item.trim()).filter(item => item !== '').map((item, index) => `${index + 1}. ${item}`).join('\n');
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
                        descEl.style.display = (val !== '') ? 'none' : 'block';
                    }
                }
            });

            const memberOutput = document.getElementById('out_D_members');
            if (memberOutput) {
                memberOutput.innerHTML = '';
                const members = collectMembers();

                const sectionAnggota = document.getElementById('section_anggota_d');
                const romanMk = document.getElementById('roman_mk');

                if (members.length === 0) {
                    if(sectionAnggota) sectionAnggota.style.display = 'none';
                    if(romanMk) romanMk.textContent = 'II';
                } else {
                    if(sectionAnggota) sectionAnggota.style.display = 'block';
                    if(romanMk) romanMk.textContent = 'III';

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
                        [index + 1, product.judul, product.jumlah, product.tipe, product.semester].forEach((value, cellIndex) => {
                            const cell = document.createElement('td');
                            cell.textContent = value || '-';
                            if (cellIndex === 0) cell.style.textAlign = 'center';
                            row.appendChild(cell);
                        });
                        productOutput.appendChild(row);
                    });
                }
            }

            updateExportButtons();
        }

        function validateSection(section, markInvalid = false) {
            const selector = section === 'C' ? '.required-c' : '.required-d';
            const fields = document.querySelectorAll(selector);
            const missing = [];

            const checkedRadios = {};

            fields.forEach(el => {
                if (el.type === 'radio') {
                    if (el.required && !checkedRadios[el.name]) {
                        const anyChecked = document.querySelector(`input[name="${el.name}"]:checked`);
                        if (!anyChecked) {
                            if (!missing.includes(el.name)) missing.push('Pilihan Jenis Pengajuan');
                        } else {
                            checkedRadios[el.name] = true;
                        }
                    }
                } else {
                    const empty = (el.value || '').trim() === '';
                    if (empty) {
                        missing.push(getFieldLabel(el));
                        if (markInvalid) el.classList.add('is-invalid-custom');
                    } else {
                        el.classList.remove('is-invalid-custom');
                    }
                }
            });

            return missing;
        }

        function updateExportButtons() {
            const btnC = document.getElementById('btnExportC');
            const btnD = document.getElementById('btnExportD');
            
            if (!btnC || !btnD) return;

            if (!PENDAFTARAN_DIBUKA) {
                btnC.disabled = true;
                btnD.disabled = true;
                return;
            }
            const missingC = validateSection('C');
            const missingD = validateSection('D');

            btnC.disabled = missingC.length > 0;
            btnD.disabled = missingD.length > 0;

            btnC.title = missingC.length ? 'Lengkapi data Lampiran C terlebih dahulu' : 'Data Lampiran C lengkap, siap ekspor';
            btnD.title = missingD.length ? 'Lengkapi data Lampiran D terlebih dahulu' : 'Data Lampiran D lengkap, siap ekspor';
        }

        function generateTTE(type) {
            if (!PENDAFTARAN_DIBUKA) {
                alert('Pendaftaran sedang tidak dibuka. TTE tidak dapat dibuat.');
                return;
            }
            const isC = type === 'C';
            const nama = getValue(isC ? 'tte_nama' : 'tte_d_nama');
            const perihal = getValue(isC ? 'tte_perihal' : 'tte_d_perihal');

            if (!nama || !perihal) {
                alert('Nama penandatangan dan perihal wajib diisi untuk TTE Bagian ' + type);
                return;
            }

            if (typeof QRCode === 'undefined') {
                alert('Library QR Code belum berhasil dimuat. Periksa koneksi internet.');
                return;
            }

            const tanggal = new Date().toISOString();
            const url = new URL('verify_tte.php', window.location.href);
            url.searchParams.set('nama', nama);
            url.searchParams.set('perihal', perihal);
            url.searchParams.set('tanggal', tanggal);

            const tteObj = { nama, perihal, tanggal, url: url.toString() };
            if (isC) tteDataC = tteObj; else tteDataD = tteObj;

            const qrContainer = document.getElementById('tte_qrcode_' + type);
            if(!qrContainer) return;
            qrContainer.innerHTML = '';

            new QRCode(qrContainer, {
                text: url.toString(),
                width: 150,
                height: 150,
                correctLevel: QRCode.CorrectLevel.H
            });

            const preview = document.getElementById('tte_qr_preview_' + type);
            if(preview) preview.style.display = 'block';

            const printArea = document.getElementById(isC ? 'out_C_ttd_img' : 'out_D_ttd_img');
            if(!printArea) return;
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
                const outTtd = document.getElementById(isC ? 'out_C_ttd_nama' : 'out_D_ttd_nama');
                if(outTtd) outTtd.textContent = nama;
            }, 100);

            syncData();
        }

        function printSection(section) {
            if (!PENDAFTARAN_DIBUKA) {
                alert('Pendaftaran sedang tidak dibuka. Ekspor PDF tidak dapat dilakukan.');
                return;
            }
            syncData();
            const missing = validateSection(section, true);
            if (missing.length > 0) {
                alert('Masih ada field wajib yang kosong:\n\n' + missing.slice(0, 8).join(', ') + (missing.length > 8 ? `, dan ${missing.length - 8} lainnya` : '') + '\n\nSilakan lengkapi terlebih dahulu.');
                return;
            }

            const areaC = document.getElementById('print-area-C');
            const areaD = document.getElementById('print-area-D');

            if(!areaC || !areaD) return;

            areaC.classList.remove('print-active');
            areaD.classList.remove('print-active');

            if (section === 'C') areaC.classList.add('print-active');
            else areaD.classList.add('print-active');

            window.print();

            window.onafterprint = function() {
                areaC.classList.remove('print-active');
                areaD.classList.remove('print-active');
            };

            setTimeout(() => {
                areaC.classList.remove('print-active');
                areaD.classList.remove('print-active');
            }, 1500);
        }

        function prepareSubmission() {
            syncData();
            const data = collectFormData();

            document.getElementById('lampiran_c_json').value = JSON.stringify(data.lampiranC);
            document.getElementById('proposal_d_json').value = JSON.stringify(data.proposalD);
            document.getElementById('anggota_json').value = JSON.stringify(data.anggota);
            document.getElementById('produk_json').value = JSON.stringify(data.produk);
            document.getElementById('tte_json').value = JSON.stringify({ c: data.tteC, d: data.tteD });

            return true;
        }

        const formEl = document.getElementById('formPengajuan');
        if (formEl) {
            formEl.addEventListener('submit', function(e) {
                if (!PENDAFTARAN_DIBUKA) {
                    e.preventDefault();
                    alert('Pendaftaran sedang tidak dibuka. Pengajuan tidak dapat dikirim.');
                    return;
                }
                const missingC = validateSection('C', true);
                const missingD = validateSection('D', true);

                if (missingC.length > 0 || missingD.length > 0) {
                    e.preventDefault();
                    let message = 'Masih ada data formulir yang belum lengkap.\n\n';
                    if (missingC.length > 0) message += 'Lampiran C:\n- ' + missingC.join('\n- ') + '\n\n';
                    if (missingD.length > 0) message += 'Lampiran D:\n- ' + missingD.join('\n- ') + '\n\n';
                    alert(message);
                    return;
                }

                const namaPengusul = document.getElementById('nama_pengusul');
                const jurusanPengusul = document.getElementById('jurusan_pengusul');

                if (!namaPengusul.value.trim()) {
                    e.preventDefault();
                    namaPengusul.classList.add('is-invalid-custom');
                    alert('Nama Pengusul wajib diisi pada bagian Unggah Berkas Final.');
                    return;
                } else {
                    namaPengusul.classList.remove('is-invalid-custom');
                }

                if (!jurusanPengusul.value) {
                    e.preventDefault();
                    jurusanPengusul.classList.add('is-invalid-custom');
                    alert('Jurusan wajib dipilih pada bagian Unggah Berkas Final.');
                    return;
                } else {
                    jurusanPengusul.classList.remove('is-invalid-custom');
                }

                const fileC = document.getElementById('pdf_bagian_c');
                const fileD = document.getElementById('pdf_bagian_d');
                if (!fileC.files.length || !fileD.files.length) {
                    e.preventDefault();
                    alert('Silakan unggah PDF Lampiran C dan Lampiran D terlebih dahulu.');
                    return;
                }

                const maxSize = 10 * 1024 * 1024;
                if (fileC.files[0].size > maxSize || fileD.files[0].size > maxSize) {
                    e.preventDefault();
                    alert('Ukuran masing-masing file PDF maksimal 10 MB.');
                    return;
                }

                const isPdf = file => file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                if (!isPdf(fileC.files[0]) || !isPdf(fileD.files[0])) {
                    e.preventDefault();
                    alert('File yang diunggah harus berformat PDF.');
                    return;
                }

                prepareSubmission();
                const button = document.getElementById('btnKirim');
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim Pengajuan...';
            });
        }

        const params = new URLSearchParams(window.location.search);
        const status = params.get('status');
        const pesan = params.get('pesan');
        if (status === 'success') {
            alert('Pengajuan konten digital berhasil dikirim dan tersimpan.');
            window.history.replaceState({}, document.title, window.location.pathname);
        }
        if (status === 'error') {
            alert(pesan || 'Pengajuan gagal dikirim. Silakan periksa kembali formulir.');
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        if (PENDAFTARAN_DIBUKA) {
            addProduct();
            document.querySelectorAll('textarea.auto-grow').forEach(autoGrow);
        }
        
        if (document.getElementById('member-container') || document.getElementById('out_D_members')) {
            syncData();
        }

        document.addEventListener('focusin', function(e) {
            if (e.target.classList && e.target.classList.contains('required-field')) e.target.dataset.touched = 'true';
        });

        document.addEventListener('focusout', function(e) {
            if (e.target.classList && e.target.classList.contains('required-field') && e.target.dataset.touched === 'true') {
                if ((e.target.value || '').trim() === '' && e.target.type !== 'radio') e.target.classList.add('is-invalid-custom');
                else e.target.classList.remove('is-invalid-custom');
            }
        });

        document.addEventListener('input', function(e) {
            if (e.target.classList && e.target.classList.contains('required-field')) {
                if ((e.target.value || '').trim() !== '') e.target.classList.remove('is-invalid-custom');
            }
        });
        </script>
    <?php endif; ?>
</body>
</html>