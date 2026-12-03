<?php
session_start();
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

        /* Highlight field wajib yang masih kosong */
        .required-field.is-invalid-custom {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.15) !important;
        }

        #print-area-C,
        #print-area-D {
            display: none;
        }

        @media print {
            @page {
                size: A4;
                margin: 2cm;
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

            #print-area-C.print-active,
            #print-area-D.print-active {
                font-size: 12pt;
                line-height: 1.5;
            }

            #print-area-C p,
            #print-area-D p {
                margin-top: 5px;
                margin-bottom: 5px;
            }

            #print-area-C ol {
                margin-top: 5px;
                margin-bottom: 5px;
                padding-left: 20px;
                text-align: justify;
            }

            .print-title {
                font-weight: bold;
                text-align: center;
                margin-bottom: 20px;
                text-transform: uppercase;
            }

            .print-row {
                display: flex;
                margin-bottom: 5px;
                align-items: flex-start;
            }

            .print-label {
                width: 180px;
                flex-shrink: 0;
            }

            .print-colon {
                width: 15px;
                flex-shrink: 0;
            }

            .print-value {
                flex: 1;
                border-bottom: 1px dotted #000;
                min-height: 20px;
                padding-left: 5px;
                overflow-wrap: anywhere;
            }

            .ttd-area {
                width: 250px;
                float: right;
                text-align: center;
                margin-top: 30px;
                font-size: 12pt;
                line-height: 1.5;
            }

            .ttd-img {
                max-height: 60px;
                margin: 5px 0;
            }

            .ttd-nama {
                border-top: 1px solid #000;
                display: inline-block;
                padding: 0 10px;
                margin-top: 5px;
                font-weight: bold;
            }

            .page-break {
                page-break-before: always;
                break-before: page;
            }

            .print-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 15px;
                font-size: 11pt;
            }

            .print-table th,
            .print-table td {
                border: 1px solid #000;
                padding: 6px;
                text-align: left;
                vertical-align: top;
            }

            .print-table th {
                font-weight: normal;
                text-align: center;
                vertical-align: middle;
            }

            .teks-bebas {
                text-align: justify;
                margin-bottom: 15px;
                white-space: pre-wrap;
                overflow-wrap: anywhere;
            }

            .italic-desc {
                font-style: italic;
                font-size: 10pt;
                margin-left: 20px;
                display: block;
                margin-top: 3px;
            }

            #print-area-D .print-label {
                width: 150px;
            }

            #print-area-D .print-row {
                list-style: none;
            }

            #print-area-D .member-print {
                margin-bottom: 15px;
            }
        }
    </style>
</head>

<body>

<div class="main-content">

    <!-- JUDUL -->
    <div class="mb-4 no-print">
        <p class="text-uppercase text-muted fw-bold mb-1"
           style="letter-spacing: 1px; font-size: 0.8rem;">
            Program Fasilitasi
        </p>

        <h2 class="fw-bold"
            style="color: #0f172a; font-family: 'Source Serif 4', serif;">
            Pembuatan Konten Digital
        </h2>
    </div>

    <!-- PERSYARATAN -->
    <div class="card card-syarat mb-5 no-print">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3 text-primary border-bottom pb-2">
                <i class="bi bi-info-circle me-2"></i>
                Persyaratan & Ketentuan
            </h5>

            <ul class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                <li>Terbuka untuk semua dosen aktif Polibatam (NIDN/NIDK/NUPTK).</li>
                <li>Maksimal 1 proposal per tahun sebagai ketua, dan maksimal 2 sebagai anggota.</li>
                <li>Konten yang diusulkan belum pernah memperoleh insentif sejenis.</li>
                <li>Berkas administrasi wajib: Surat Pernyataan bermaterai Rp10.000 (Lampiran C) dan Proposal (Lampiran D) maksimal 5 halaman.</li>
            </ul>
        </div>
    </div>

    <div class="mb-3 no-print">
        <h4 class="fw-bold">Formulir Pengajuan</h4>
        <p class="text-muted">Silakan lengkapi data pengajuan konten digital Anda.</p>
    </div>

    <div class="card card-form no-print">
        <div class="card-body p-4">

            <!-- LAMPIRAN C -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="section-title mb-0 border-0">
                    Lampiran C: Surat Pernyataan
                </div>

                <button type="button"
                        class="btn btn-outline-danger btn-sm btn-export"
                        id="btnExportC"
                        onclick="printSection('C')"
                        disabled
                        title="Lengkapi semua field wajib terlebih dahulu">
                    <i class="bi bi-file-pdf me-1"></i>
                    Ekspor PDF Bagian C
                </button>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                <div class="col-md-8">
                    <input type="text" id="c_nama" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                <div class="col-md-8">
                    <input type="text" id="c_gelar" class="form-control required-field"
                           placeholder="Contoh: S.Kom., M.T."
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                <div class="col-md-8">
                    <input type="text" id="c_nidn" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Nama Mata Kuliah</div>
                <div class="col-md-8">
                    <input type="text" id="c_matkul" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                <div class="col-md-8">
                    <input type="text" id="c_bidang" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 fw-semibold">Jurusan</div>
                <div class="col-md-8">
                    <input type="text" id="c_jurusan" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <!-- TTE GENERATE -->
            <div class="row mb-4 border-top pt-3">
                <div class="col-12">
                    <label class="form-label text-primary">
                        <i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE)
                    </label>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="tte_nama" class="form-label">Nama penandatangan</label>
                            <input type="text" id="tte_nama" class="form-control required-field"
                                   placeholder="Masukkan nama penandatangan"
                                   oninput="syncData()">
                        </div>
                        <div class="col-md-6">
                            <label for="tte_perihal" class="form-label">Perihal</label>
                            <input type="text" id="tte_perihal" class="form-control required-field"
                                   placeholder="Contoh: Persetujuan Surat Pernyataan"
                                   oninput="syncData()">
                        </div>
                    </div>
                    <button type="button" class="btn btn-primary mt-3" onclick="generateTTE()">
                        <i class="bi bi-qr-code me-1"></i> Generate TTE & QR Code
                    </button>
                    <div id="tte_qr_preview" class="mt-3" style="display:none;">
                        <div class="alert alert-info py-2 mb-2">
                            QR Code berhasil dibuat. Pindai QR untuk melihat informasi TTE dalam bentuk gambar JPG.
                        </div>
                        <div id="tte_qrcode" class="d-inline-block bg-white p-2 border rounded"></div>
                        <div id="tte_preview_text" class="small text-muted mt-2"></div>
                    </div>
                    <small class="text-muted d-block mt-2">
                        QR Code akan otomatis masuk ke area tanda tangan Lampiran C saat diekspor ke PDF.
                    </small>
                </div>
            </div>

            <hr class="my-4">

            <!-- LAMPIRAN D -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="section-title mb-0 border-0">
                    Lampiran D: Proposal
                </div>

                <button type="button"
                        class="btn btn-outline-danger btn-sm btn-export"
                        id="btnExportD"
                        onclick="printSection('D')"
                        disabled
                        title="Lengkapi semua field wajib terlebih dahulu">
                    <i class="bi bi-file-pdf me-1"></i>
                    Ekspor PDF Bagian D
                </button>
            </div>

            <!-- IDENTITAS PENGUSUL -->
            <h6 class="fw-bold text-success mb-3">
                I. Identitas Diri & Mata Kuliah
            </h6>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                <div class="col-md-8">
                    <input type="text" id="d_nama" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                <div class="col-md-8">
                    <input type="text" id="d_gelar" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                <div class="col-md-8">
                    <input type="text" id="d_nidn" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Alamat</div>
                <div class="col-md-8">
                    <input type="text" id="d_alamat" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">E-Mail</div>
                <div class="col-md-8">
                    <input type="email" id="d_email" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Jurusan/Program Studi</div>
                <div class="col-md-8">
                    <input type="text" id="d_prodi" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-4 fw-semibold">Mata Kuliah</div>
                <div class="col-md-8">
                    <input type="text" id="d_matkul" class="form-control required-field"
                           oninput="syncData()">
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 fw-semibold">Topik (Pisahkan dengan koma)</div>
                <div class="col-md-8">
                    <input type="text" id="d_topik" class="form-control required-field"
                           placeholder="Topik 1, Topik 2, dst"
                           oninput="syncData()">
                </div>
            </div>

            <!-- IDENTITAS ANGGOTA -->
            <hr class="my-4">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-success mb-0">
                    II. Identitas Anggota Tim Teaching
                </h6>

                <button type="button" class="btn btn-sm btn-outline-primary"
                        onclick="addMember()">
                    <i class="bi bi-plus-circle me-1"></i>
                    Tambah Anggota
                </button>
            </div>

            <p class="text-muted small">
                Isi bagian ini apabila konten dikerjakan bersama tim. Jika pengajuan dilakukan secara individu, bagian ini boleh dikosongkan.
            </p>

            <div id="member-container"></div>

            <!-- ISI PROPOSAL -->
            <hr class="my-4">

            <h6 class="fw-bold text-success mb-3">
                III. Isi Proposal
            </h6>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    1. Pendahuluan / Latar Belakang
                </label>

                <textarea id="d_pendahuluan" class="form-control required-field auto-grow"
                          rows="6" oninput="autoGrow(this); syncData();"
                          placeholder="Ketik latar belakang di sini..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">2. Tujuan</label>

                <textarea id="d_tujuan" class="form-control required-field auto-grow"
                          rows="5" oninput="autoGrow(this); syncData();"
                          placeholder="Ketik tujuan di sini..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    3. Konsep dan Skenario Produk
                </label>

                <textarea id="d_konsep" class="form-control required-field auto-grow"
                          rows="5" oninput="autoGrow(this); syncData();"
                          placeholder="Ketik konsep di sini..."></textarea>
            </div>

            <!-- RINCIAN PRODUK -->
            <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
                <label class="form-label fw-semibold mb-0">
                    4. Rincian Produk
                </label>

                <button type="button" class="btn btn-sm btn-outline-primary"
                        onclick="addProduct()">
                    <i class="bi bi-plus-circle me-1"></i>
                    Tambah Produk
                </button>
            </div>

            <div id="product-container"></div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    5. Mekanisme Pembuatan Konten Digital
                </label>

                <textarea id="d_mekanisme" class="form-control required-field auto-grow"
                          rows="5" oninput="autoGrow(this); syncData();"
                          placeholder="Ketik mekanisme di sini..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">6. Lain-lain</label>

                <textarea id="d_lain" class="form-control auto-grow"
                          rows="4" oninput="autoGrow(this); syncData();"
                          placeholder="Ketik lain-lain di sini..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">7. Penutup</label>

                <textarea id="d_penutup" class="form-control required-field auto-grow"
                          rows="5" oninput="autoGrow(this); syncData();"
                          placeholder="Ketik penutup di sini..."></textarea>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">
                    8. Lampiran (Link RPS/Silabus)
                </label>

                <input type="url" id="d_link_rps" class="form-control required-field"
                       placeholder="https://..."
                       oninput="syncData()">
            </div>

        </div>
    </div>

    <!-- UPLOAD BERKAS -->
    <div class="card card-form no-print">
        <div class="card-body p-4">

            <div class="section-title">
                <i class="bi bi-cloud-upload me-2"></i>
                Unggah Berkas Final & Kirim
            </div>

            <form action="simpan_video.php"
                  method="POST"
                  enctype="multipart/form-data">

                <div class="alert alert-warning mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Klik tombol <b>Ekspor PDF</b> di atas. Simpan file PDF tersebut, lalu unggah kembali di sini.
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">
                        1. Upload Surat Pernyataan (PDF Bagian C)
                    </label>

                    <input type="file"
                           name="pdf_bagian_c"
                           class="form-control"
                           accept=".pdf,application/pdf"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">
                        2. Upload Proposal (PDF Bagian D)
                    </label>

                    <input type="file"
                           name="pdf_bagian_d"
                           class="form-control"
                           accept=".pdf,application/pdf"
                           required>
                </div>

                <hr>

                <div class="d-flex justify-content-end">
                    <button type="submit"
                            class="btn btn-lg"
                            style="background-color: #0b3b6f; color: white;">
                        <i class="bi bi-send me-2"></i>
                        Kirim ke Admin
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>

<!-- ====================================== -->
<!-- PRINT LAMPIRAN C -->
<!-- ====================================== -->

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

    <p style="margin-top: 15px;">Dengan ini menyatakan bahwa:</p>

    <ol type="a">
        <li>Konten digital yang saya ajukan merupakan milik saya pribadi/tim*, dan bebas dari plagiarism;</li>
        <li>Konten Digital yang diajukan belum pernah mendapatkan Program Fasilitasi atau insentif sejenis.</li>
        <li>Konten Digital yang dihasilkan dapat dipublikasikan melalui YouTube Polibatam (P4M) dan dapat digunakan oleh pihak eksternal untuk kebutuhan pembelajaran seperti merdeka belajar dan lainnya.</li>
        <li>Saya berkomitmen untuk menyelesaikan program kegiatan sampai selesai (mengirimkan produk ke P4M) sesuai dengan waktu yang ditetapkan.</li>
    </ol>

    <p style="text-align: justify;">
        Demikian Surat Pernyataan ini saya buat dengan sesungguhnya. Apabila di kemudian hari ditemukan ketidaksesuaian dengan pernyataan ini dan atau ada tuntutan dari pihak lain terhadap konten digital (produk) yang saya kirim, saya bersedia bertanggung jawab, menerima sanksi sesuai dengan ketentuan yang berlaku, dan bersedia mengembalikan seluruh biaya program Program Fasilitasi yang saya terima.
    </p>

    <div class="ttd-area">
        <p>Batam, ..................................<br>Pengusul,</p>

        <p style="margin-top: 15px;">
            Meterai<br>Rp10.000
        </p>

        <div id="out_C_ttd_img" style="height: 60px; margin: 5px 0;"></div>

        <p>ttd</p>

        <p class="ttd-nama">
            ( <span id="out_C_ttd_nama"></span> )
        </p>
    </div>

    <div style="clear: both;"></div>

    <div style="font-size: 10pt; margin-top: 20px;">
        * Coret yang tidak perlu
    </div>

</div>

<!-- ====================================== -->
<!-- PRINT LAMPIRAN D -->
<!-- ====================================== -->

<div id="print-area-D">

    <!-- HALAMAN 1: SAMPUL -->
    <div style="text-align: center; margin-top: 50px;">

        <h3 style="font-weight: bold; margin-bottom: 50px;">
            LAMPIRAN D
        </h3>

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
            <img src="../assets/img/logo/polibatam.svg"
                 alt="Logo Polibatam"
                 style="height: 100px;">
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

    <!-- HALAMAN 2: IDENTITAS -->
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

    <p style="font-weight: bold; margin-top: 30px;">
        II. IDENTITAS ANGGOTA (Apabila Konten dikerjakan oleh Tim Teaching)
    </p>

    <div id="out_D_members"></div>

    <p style="font-style: italic; font-size: 10pt; margin-left: 20px;">
        * Identitas anggota disesuaikan dengan jumlah anggota tim
    </p>

    <p style="font-weight: bold; margin-top: 30px;">
        III. IDENTITAS MATA KULIAH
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
            <div class="print-value" id="out_D_mk_topik"
                 style="white-space: pre-wrap;"></div>
        </li>
    </ul>

    <div class="page-break"></div>

    <!-- HALAMAN 3: ISI PROPOSAL -->
    <ol style="font-weight: bold; padding-left: 20px; font-size: 12pt;">

        <li style="margin-bottom: 15px;">
            PENDAHULUAN

            <span class="italic-desc">
                Berisi Latar Belakang atau konsep pembelajaran yang saat ini dan yang akan datang untuk mata kuliah yang diajukan serta lainnya dianggap perlu untuk disampaikan.
            </span>

            <div class="teks-bebas" id="out_D_pendahuluan"
                 style="font-weight: normal;"></div>
        </li>

        <li style="margin-bottom: 15px;">
            TUJUAN

            <span class="italic-desc">
                Berisi Tujuan pembuatan produk atau lainnya yang dianggap perlu.
            </span>

            <div class="teks-bebas" id="out_D_tujuan"
                 style="font-weight: normal;"></div>
        </li>

        <li style="margin-bottom: 15px;">
            KONSEP DAN SKENARIO PRODUK

            <span class="italic-desc">
                Berisi konsep dan skenario produk yang diusulkan atau lainnya yang dianggap perlu.
            </span>

            <div class="teks-bebas" id="out_D_konsep"
                 style="font-weight: normal;"></div>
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

            <span class="italic-desc">
                Berisi mekanisme pembuatan konten digital, alat yang dibutuhkan, dan aplikasi yang digunakan.
            </span>

            <div class="teks-bebas" id="out_D_mekanisme"
                 style="font-weight: normal;"></div>
        </li>

        <li style="margin-bottom: 15px;">
            LAIN-LAIN

            <span class="italic-desc">
                Tuliskan lain-lain yang dianggap perlu.
            </span>

            <div class="teks-bebas" id="out_D_lain"
                 style="font-weight: normal;"></div>
        </li>

        <li style="margin-bottom: 15px;">
            PENUTUP

            <div class="teks-bebas" id="out_D_penutup"
                 style="font-weight: normal;"></div>
        </li>

        <li style="margin-bottom: 15px;">
            LAMPIRAN

            <span class="italic-desc">
                RPS dan Silabus (dalam bentuk link dan dapat diakses oleh tim penilai/reviewer).
            </span>

            <div class="teks-bebas" id="out_D_link_rps"
                 style="font-weight: normal;"></div>
        </li>

    </ol>

    <div class="ttd-area" style="margin-top: 30px;">
        <p>Batam, ..................................<br>Pengusul,</p>

        <br><br><br>

        <p>ttd</p>

        <p style="border-top: 1px solid #000; display: inline-block; padding: 0 20px;">
            ( <span id="out_D_ttd_nama"></span> )
        </p>
    </div>

    <div style="clear: both;"></div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
    let memberCount = 0;
    let productCount = 0;

    // =====================================
    // AUTO-GROW TEXTAREA
    // =====================================
    function autoGrow(element) {
        element.style.height = 'auto';
        element.style.height = (element.scrollHeight + 2) + 'px';
    }

    // =====================================
    // TAMBAH ANGGOTA TIM
    // =====================================

    function addMember() {
        memberCount++;

        const container = document.getElementById('member-container');

        const card = document.createElement('div');
        card.className = 'member-card';
        card.id = 'member-' + memberCount;

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>Anggota ${memberCount}</strong>

                <button type="button"
                        class="btn btn-sm btn-outline-danger"
                        onclick="removeMember(${memberCount})">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </div>

            <div class="mb-2">
                <label class="form-label">Nama Lengkap</label>
                <input type="text"
                       class="form-control member-nama"
                       oninput="syncData()">
            </div>

            <div class="mb-2">
                <label class="form-label">NIDN/NIDK/NIP/NIK</label>
                <input type="text"
                       class="form-control member-nidn"
                       oninput="syncData()">
            </div>

            <div class="mb-2">
                <label class="form-label">Jurusan/Program Studi</label>
                <input type="text"
                       class="form-control member-jurusan"
                       oninput="syncData()">
            </div>
        `;

        container.appendChild(card);
        syncData();
    }

    function removeMember(id) {
        const member = document.getElementById('member-' + id);

        if (member) {
            member.remove();
            syncData();
        }
    }

    // =====================================
    // TAMBAH RINCIAN PRODUK
    // =====================================

    function addProduct() {
        productCount++;

        const container = document.getElementById('product-container');

        const card = document.createElement('div');
        card.className = 'product-card';
        card.id = 'product-' + productCount;

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>Produk ${productCount}</strong>

                <button type="button"
                        class="btn btn-sm btn-outline-danger"
                        onclick="removeProduct(${productCount})">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </div>

            <div class="row g-2">
                <div class="col-md-4">
                    <input type="text"
                           class="form-control product-judul required-field"
                           placeholder="Judul Topik"
                           oninput="syncData()">
                </div>

                <div class="col-md-2">
                    <input type="number"
                           min="1"
                           class="form-control product-jumlah required-field"
                           placeholder="Jml Produk"
                           oninput="syncData()">
                </div>

                <div class="col-md-3">
                    <input type="text"
                           class="form-control product-tipe required-field"
                           placeholder="Tipe Konten"
                           oninput="syncData()">
                </div>

                <div class="col-md-3">
                    <input type="text"
                           class="form-control product-semester required-field"
                           placeholder="Semester"
                           oninput="syncData()">
                </div>
            </div>
        `;

        container.appendChild(card);
        syncData();
    }

    function removeProduct(id) {
        const product = document.getElementById('product-' + id);

        if (product) {
            product.remove();
            syncData();
        }
    }

    // =====================================
    // HELPER
    // =====================================

    function getValue(id) {
        const element = document.getElementById(id);
        return element ? element.value.trim() : '';
    }

    function setText(id, value) {
        const element = document.getElementById(id);

        if (element) {
            element.textContent = value || '';
        }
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

    // =====================================
    // LABEL UNTUK FIELD WAJIB (untuk pesan error)
    // =====================================
    function getFieldLabel(el) {
        if (el.id) {
            const label = document.querySelector(`label[for="${el.id}"]`);
            if (label) return label.textContent.trim();
        }

        if (el.placeholder) {
            return el.placeholder.replace('...', '').trim();
        }

        return el.id || 'Field';
    }

    // =====================================
    // SINKRONISASI DATA
    // =====================================

    function syncData() {

        // LAMPIRAN C
        setText('out_C_nama', getValue('c_nama'));
        setText('out_C_gelar', getValue('c_gelar'));
        setText('out_C_nidn', getValue('c_nidn'));
        setText('out_C_matkul', getValue('c_matkul'));
        setText('out_C_bidang', getValue('c_bidang'));
        setText('out_C_jurusan', getValue('c_jurusan'));
        setText('out_C_ttd_nama', getValue('tte_nama') || getValue('c_nama'));

        // LAMPIRAN D - IDENTITAS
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

        setText('out_D_ttd_nama', nama);

        // TOPIK
        const topikRaw = getValue('d_topik');
        const topikOutput = document.getElementById('out_D_mk_topik');

        if (topikRaw) {
            const topics = topikRaw
                .split(',')
                .map(item => item.trim())
                .filter(item => item !== '');

            topikOutput.textContent = topics
                .map((item, index) => `${index + 1}. ${item}`)
                .join('\n');
        } else {
            topikOutput.textContent = '';
        }

        // TEKS PROPOSAL
        setText('out_D_pendahuluan', getValue('d_pendahuluan'));
        setText('out_D_tujuan', getValue('d_tujuan'));
        setText('out_D_konsep', getValue('d_konsep'));
        setText('out_D_mekanisme', getValue('d_mekanisme'));
        setText('out_D_lain', getValue('d_lain'));
        setText('out_D_penutup', getValue('d_penutup'));
        setText('out_D_link_rps', getValue('d_link_rps'));

        // ANGGOTA TIM
        const memberOutput = document.getElementById('out_D_members');
        memberOutput.innerHTML = '';

        const members = document.querySelectorAll('#member-container .member-card');

        if (members.length === 0) {
            const empty = document.createElement('p');
            empty.textContent = 'Tidak ada anggota tambahan.';
            empty.style.marginLeft = '20px';
            memberOutput.appendChild(empty);
        } else {
            members.forEach((member, index) => {
                const title = document.createElement('p');
                title.style.fontWeight = 'bold';
                title.textContent = `Anggota ${index + 1}`;
                memberOutput.appendChild(title);

                memberOutput.appendChild(
                    createPrintRow(
                        'Nama Lengkap',
                        member.querySelector('.member-nama').value.trim()
                    )
                );

                memberOutput.appendChild(
                    createPrintRow(
                        'NIDN/NIDK/NIP/NIK',
                        member.querySelector('.member-nidn').value.trim()
                    )
                );

                memberOutput.appendChild(
                    createPrintRow(
                        'Jurusan/Program Studi',
                        member.querySelector('.member-jurusan').value.trim()
                    )
                );
            });
        }

        // TABEL RINCIAN PRODUK
        const productOutput = document.getElementById('out_D_products');
        productOutput.innerHTML = '';

        const products = document.querySelectorAll('#product-container .product-card');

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

                const values = [
                    index + 1,
                    product.querySelector('.product-judul').value.trim(),
                    product.querySelector('.product-jumlah').value.trim(),
                    product.querySelector('.product-tipe').value.trim(),
                    product.querySelector('.product-semester').value.trim()
                ];

                values.forEach((value, cellIndex) => {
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

        // Update status tombol ekspor (TANPA membuat border merah otomatis)
        updateExportButtons();
    }

    // =====================================
    // UPDATE STATUS TOMBOL EKSPOR
    // =====================================

    function updateExportButtons() {
        const allRequired = document.querySelectorAll('.required-field');
        const btnC = document.getElementById('btnExportC');
        const btnD = document.getElementById('btnExportD');

        const missing = [];

        allRequired.forEach(el => {
            const val = (el.value || '').trim();
            if (val === '') {
                missing.push(getFieldLabel(el));
            }
        });

        if (missing.length === 0 && allRequired.length > 0) {
            btnC.disabled = false;
            btnD.disabled = false;
            btnC.title = 'Data lengkap, siap ekspor';
            btnD.title = 'Data lengkap, siap ekspor';
        } else {
            btnC.disabled = true;
            btnD.disabled = true;
            const preview = missing.slice(0, 5).join(', ');
            const more = missing.length > 5 ? `, +${missing.length - 5} lainnya` : '';
            btnC.title = `Field belum diisi: ${preview}${more}`;
            btnD.title = `Field belum diisi: ${preview}${more}`;
        }

        return missing;
    }

    // =====================================
    // VALIDASI (dipanggil hanya saat perlu mark merah)
    // =====================================

    function validateAll(markInvalid) {
        const allRequired = document.querySelectorAll('.required-field');
        const missing = [];

        allRequired.forEach(el => {
            const val = (el.value || '').trim();
            const empty = val === '';

            if (empty) {
                missing.push(getFieldLabel(el));
                if (markInvalid === true) {
                    el.classList.add('is-invalid-custom');
                }
            } else {
                el.classList.remove('is-invalid-custom');
            }
        });

        return missing;
    }

    // =====================================
    // GENERATE TTE & QR CODE
    // =====================================

    function generateTTE() {
        const nama = document.getElementById('tte_nama').value.trim();
        const perihal = document.getElementById('tte_perihal').value.trim();

        if (!nama || !perihal) {
            alert('Nama penandatangan dan perihal wajib diisi.');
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

        const qrContainer = document.getElementById('tte_qrcode');
        qrContainer.innerHTML = '';

        new QRCode(qrContainer, {
            text: url.toString(),
            width: 180,
            height: 180,
            correctLevel: QRCode.CorrectLevel.H
        });

        document.getElementById('tte_qr_preview').style.display = 'block';
        document.getElementById('tte_preview_text').textContent = nama + ' — ' + perihal;

        // Masukkan QR ke area tanda tangan Lampiran C
        const printArea = document.getElementById('out_C_ttd_img');
        printArea.innerHTML = '<div id="tte_qr_print_source"></div>';
        const qrPrint = document.getElementById('tte_qr_print_source');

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

            document.getElementById('out_C_ttd_nama').textContent = nama;
        }, 100);
    }

    // =====================================
    // CETAK PDF
    // =====================================

    function printSection(section) {
        syncData();

        // Saat user klik ekspor, BARU tandai field yang masih kosong dengan merah
        const missing = validateAll(true);

        if (missing.length > 0) {
            const preview = missing.slice(0, 8).join(', ');
            const more = missing.length > 8 ? `, +${missing.length - 8} lainnya` : '';
            alert(
                'Masih ada field wajib yang kosong:\n\n' +
                preview + more +
                '\n\nField yang kosong ditandai merah. Lengkapi terlebih dahulu.'
            );
            return;
        }

        const areaC = document.getElementById('print-area-C');
        const areaD = document.getElementById('print-area-D');

        areaC.classList.remove('print-active');
        areaD.classList.remove('print-active');

        if (section === 'C') {
            areaC.classList.add('print-active');
        } else {
            areaD.classList.add('print-active');
        }

        window.print();

        window.onafterprint = function () {
            areaC.classList.remove('print-active');
            areaD.classList.remove('print-active');
        };

        setTimeout(function () {
            areaC.classList.remove('print-active');
            areaD.classList.remove('print-active');
        }, 1500);
    }

    // =====================================
    // INISIALISASI
    // =====================================

    // Sediakan satu baris produk secara default
    addProduct();

    // Set tinggi awal textarea auto-grow
    document.querySelectorAll('textarea.auto-grow').forEach(autoGrow);

    // Sync data pertama kali — jangan tandai merah apa pun
    syncData();

    // Track field yang sudah "disentuh" oleh user
    document.addEventListener('focusin', function(e) {
        if (e.target.classList && e.target.classList.contains('required-field')) {
            e.target.dataset.touched = 'true';
        }
    });

    // Saat field wajib kehilangan fokus, beri tanda merah HANYA jika
    // 1. Field itu pernah disentuh, DAN
    // 2. Field itu masih kosong
    document.addEventListener('focusout', function(e) {
        if (e.target.classList && e.target.classList.contains('required-field')) {
            if (e.target.dataset.touched === 'true') {
                const val = (e.target.value || '').trim();
                if (val === '') {
                    e.target.classList.add('is-invalid-custom');
                } else {
                    e.target.classList.remove('is-invalid-custom');
                }
            }
        }
    });

    // Saat user mulai mengetik di field wajib, hapus border merahnya
    document.addEventListener('input', function(e) {
        if (e.target.classList && e.target.classList.contains('required-field')) {
            const val = (e.target.value || '').trim();
            if (val !== '') {
                e.target.classList.remove('is-invalid-custom');
            }
        }
    });
</script>

</body>
</html>