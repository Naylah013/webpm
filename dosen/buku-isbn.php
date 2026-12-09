<?php
session_start();

if (empty($_SESSION['csrf_buku_isbn'])) {
    $_SESSION['csrf_buku_isbn'] = bin2hex(random_bytes(32));
}

include 'sidebar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Ber-ISBN - P4M Polibatam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { margin-left: 260px; background-color: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; }
        .main-content { padding: 30px; }
        .card-syarat { border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); background: white; }
        .card-form { border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 30px; background: white; }
        .section-title { font-size: 1.2rem; font-weight: 700; color: #0b3b6f; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px; }
        .form-label { font-weight: 600; font-size: 0.9rem; color: #334155; }

        #print-area-A, #print-area-B { display: none; }

        .dynamic-row { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
        .member-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px; position: relative; }
        .member-card .btn-remove-member { position: absolute; top: 10px; right: 10px; }
        .badge-utama { background: #0b3b6f; color: white; font-size: 0.7rem; padding: 3px 8px; border-radius: 4px; }

        @media print {
            @page { size: A4; margin: 1.5cm; margin-top: 1.5cm; margin-bottom: 1.5cm; }
            body { margin-left: 0 !important; background: white; }
            .sidebar, .no-print, .main-content { display: none !important; }
            .print-active { display: block !important; font-family: 'Times New Roman', Times, serif; color: #000; }
            
            #print-area-A.print-active { font-size: 10.5pt; line-height: 1.15; }
            #print-area-A p { margin-bottom: 3px; margin-top: 3px; }
            #print-area-A ol { margin-top: 3px; margin-bottom: 3px; padding-left: 20px; }
            #print-area-A .print-title { font-weight: bold; text-align: center; margin-bottom: 10px; text-transform: uppercase; font-size: 11pt; }
            #print-area-A .print-row { display: flex; margin-bottom: 3px; align-items: flex-start; }
            #print-area-A .print-label { width: 220px; }
            #print-area-A .print-colon { width: 10px; }
            #print-area-A .print-value { flex: 1; border-bottom: 1px dotted #000; min-height: 14px; padding-left: 5px; }
            #print-area-A .ttd-area { width: 250px; float: right; text-align: center; margin-top: 10px; font-size: 10.5pt; line-height: 1.2; }
            #print-area-A .ttd-img { max-height: 60px; margin: 5px 0; }
            #print-area-A .ttd-nama { border-top: 1px solid #000; display: inline-block; padding: 0 10px; margin-top: 5px; font-weight: bold; }

            #print-area-B.print-active { font-size: 11pt; line-height: 1.3; }
            #print-area-B p { margin-bottom: 5px; margin-top: 5px; }
            #print-area-B .print-title { font-weight: bold; text-align: center; margin-bottom: 20px; text-transform: uppercase; font-size: 12pt; }
            #print-area-B .print-row { display: flex; margin-bottom: 5px; align-items: flex-start; }
            #print-area-B .print-label { width: 200px; }
            #print-area-B .print-colon { width: 15px; }
            #print-area-B .print-value { flex: 1; border-bottom: 1px dotted #000; min-height: 18px; padding-left: 5px; }
            
            .print-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 10pt; }
            .print-table th, .print-table td { border: 1px solid #000; padding: 6px; text-align: left; }
            .print-table th { font-weight: normal; text-align: center; vertical-align: middle; }
            .page-break { page-break-before: always; }
        }
    </style>
</head>
<body>

    <div class="main-content">
        <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
            <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                <strong>Pengajuan berhasil dikirim.</strong> Data dan berkas sudah tersimpan dan menunggu verifikasi admin.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'error'): ?>
            <div class="alert alert-danger no-print" role="alert">
                Pengajuan belum berhasil dikirim. Periksa kembali data dan berkas, lalu coba lagi.
            </div>
        <?php endif; ?>

        <div class="mb-4 no-print">
            <p class="text-uppercase text-muted fw-bold mb-1" style="letter-spacing: 1px; font-size: 0.8rem;">Program Fasilitasi</p>
            <h2 class="fw-bold" style="color: #0f172a; font-family: 'Source Serif 4', serif;">Penerbitan Buku Ber-ISBN</h2>
        </div>

        <div class="card card-syarat mb-5 no-print">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3 text-primary border-bottom pb-2"><i class="bi bi-info-circle me-2"></i>Persyaratan & Ketentuan Singkat</h5>
                <ul class="text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                    <li>Naskah minimal <b>69 halaman</b> (Kertas 15x23, Calibri 12pt, spasi 1.15).</li>
                    <li>Bebas plagiarisme (kemiripan < 20%).</li>
                    <li>Wajib melampirkan Surat Pernyataan (Lampiran A) dan Biodata Penulis (Lampiran B).</li>
                </ul>
            </div>
        </div>

        <div class="mb-3 no-print">
            <h4 class="fw-bold">Formulir Pengajuan</h4>
            <p class="text-muted">Lengkapi data di bawah ini. Hasil ekspor PDF akan otomatis rapi dan sesuai format.</p>
        </div>

        <div class="card card-form no-print" id="formContainer">
            <div class="card-body p-4">

                <!-- BAGIAN A -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran A: Surat Pernyataan</div>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-export" id="btnExportA" onclick="printSection('A')" disabled>
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian A
                    </button>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" id="in_nama" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" id="in_gelar" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" id="in_nidn" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama penulis lengkap</div>
                    <div class="col-md-8"><input type="text" id="in_penulis" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 fw-semibold">Judul Naskah</div>
                    <div class="col-md-8"><input type="text" id="in_judul" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                    <div class="col-md-8"><input type="text" id="in_bidang" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-4 fw-semibold">Sumber pembelajaran mata kuliah</div>
                    <div class="col-md-8"><input type="text" id="in_sumber" class="form-control required-field" onkeyup="syncData()" oninput="syncData()" data-group="A"></div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-5 fw-semibold">Hasil terjemahan atau saduran?</div>
                    <div class="col-md-7">
                        <input type="radio" name="is_terjemahan" value="Ya" onchange="syncData()"> Ya &nbsp;&nbsp;
                        <input type="radio" name="is_terjemahan" value="Tidak" checked onchange="syncData()"> Tidak
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-5 fw-semibold">Revisi buku yang sudah terbit sebelumnya?</div>
                    <div class="col-md-7">
                        <input type="radio" name="is_revisi" value="Ya" onchange="syncData()"> Ya &nbsp;&nbsp;
                        <input type="radio" name="is_revisi" value="Tidak" checked onchange="syncData()"> Tidak
                    </div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-5 fw-semibold">Kumpulan hasil penelitian?</div>
                    <div class="col-md-7">
                        <input type="radio" name="is_penelitian" value="Ya" onchange="syncData()"> Ya &nbsp;&nbsp;
                        <input type="radio" name="is_penelitian" value="Tidak" checked onchange="syncData()"> Tidak
                    </div>
                </div>

                <div class="row mb-4 mt-4 border-top pt-3">
                    <div class="col-12">
                        <label class="form-label text-primary"><i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE) - Bagian A</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tte_nama" class="form-label">Nama penandatangan</label>
                                <input type="text" id="tte_nama" class="form-control required-field" placeholder="Masukkan nama penandatangan" data-group="A" onkeyup="syncData()" oninput="syncData()">
                            </div>
                            <div class="col-md-6">
                                <label for="tte_perihal" class="form-label">Perihal</label>
                                <input type="text" id="tte_perihal" class="form-control required-field" placeholder="Contoh: Persetujuan Surat Pernyataan" data-group="A" onkeyup="syncData()" oninput="syncData()">
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary mt-3" onclick="generateTTE()">
                            <i class="bi bi-qr-code me-1"></i> Generate TTE & QR Code
                        </button>
                        <div id="tte_qr_preview" class="mt-3" style="display:none;">
                            <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat. Pindai QR untuk melihat informasi TTE dalam bentuk gambar JPG.</div>
                            <div id="tte_qrcode" class="d-inline-block bg-white p-2 border rounded"></div>
                            <div id="tte_preview_text" class="small text-muted mt-2"></div>
                        </div>
                        <small class="text-muted d-block mt-2">QR Code akan otomatis masuk ke area tanda tangan Lampiran A saat diekspor ke PDF.</small>
                    </div>
                </div>

                <hr class="my-4">

                <!-- BAGIAN B -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran B: Biodata Penulis</div>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-export" id="btnExportB" onclick="printSection('B')" disabled>
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian B
                    </button>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-bold mb-0"><i class="bi bi-people me-1"></i> Daftar Penulis (Ketua & Anggota)</label>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addPenulisB()">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Anggota Penulis
                    </button>
                </div>
                <div id="penulisBList"></div>

                <hr class="my-4">

                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Penelitian 5 Tahun Terakhir</label>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('penelitian')">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div id="penelitianList"></div>

                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Publikasi 5 Tahun Terakhir</label>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('publikasi')">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div id="publikasiList"></div>

                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Penerbitan Buku 10 Tahun Terakhir</label>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('buku')">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div id="bukuList"></div>

            </div>
        </div>

        <!-- UPLOAD -->
        <div class="card card-form no-print">
            <div class="card-body p-4">
                <div class="section-title"><i class="bi bi-cloud-upload me-2"></i>Unggah Berkas Final & Kirim</div>
                <form id="formPengajuanBuku" action="simpan_buku.php" method="POST" enctype="multipart/form-data" onsubmit="return prepareSubmission()">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_buku_isbn'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="lampiran_a_json" id="lampiran_a_json">
                    <input type="hidden" name="biodata_penulis_json" id="biodata_penulis_json">
                    <input type="hidden" name="riwayat_json" id="riwayat_json">
                    <input type="hidden" name="tte_json" id="tte_json">
                    <div class="alert alert-warning mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Klik tombol <b>"Ekspor PDF"</b> di atas. Simpan file PDF tersebut, lalu unggah kembali di sini.
                    </div>

                    <div class="mb-3">
                        <label for="nama_pengusul" class="form-label fw-bold">Nama</label>
                        <input type="text" id="nama_pengusul" name="nama_pengusul" class="form-control" placeholder="Masukkan nama dosen pengusul" required>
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
                        <label class="form-label fw-bold">1. Upload Surat Pernyataan (PDF Bagian A)</label>
                        <input type="file" name="pdf_bagian_a" class="form-control" accept=".pdf,application/pdf" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">2. Upload Biodata Penulis (PDF Bagian B)</label>
                        <input type="file" name="pdf_bagian_b" class="form-control" accept=".pdf,application/pdf" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">3. Upload Berkas Buku Lengkap (PDF)</label>
                        <input type="file" name="file_buku" class="form-control" accept=".pdf,application/pdf" required>
                        <div class="form-text">Format nama file: <b>Nama - Berkas Buku.pdf</b></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">4. RPS Bahan Ajar yang Diajukan untuk Program Fasilitasi Buku-ISBN (PDF)</label>
                        <input type="file" name="rps_bahan_ajar" class="form-control" accept=".pdf,application/pdf" required>
                        <div class="form-text">Unggah RPS bahan ajar dalam format PDF.</div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-lg" style="background-color: #0b3b6f; color: white;">
                            <i class="bi bi-send me-2"></i> Kirim ke Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PRINT A -->
    <div id="print-area-A">
        <div class="print-title">
            LAMPIRAN A<br><br>
            SURAT PERNYATAAN<br>
            PESERTA PROGRAM FASILITASI PENERBITAN BUKU Ber-ISBN
        </div>

        <p style="margin-top: 10px;">Yang bertanda tangan di bawah ini:</p>

        <div class="print-row"><div class="print-label">Nama Lengkap</div><div class="print-colon">:</div><div class="print-value" id="out_A_nama"></div></div>
        <div class="print-row"><div class="print-label">Gelar Akademik</div><div class="print-colon">:</div><div class="print-value" id="out_A_gelar"></div></div>
        <div class="print-row"><div class="print-label">NIDN/NIDK/NIP/NIK</div><div class="print-colon">:</div><div class="print-value" id="out_A_nidn"></div></div>
        <div class="print-row"><div class="print-label">Nama penulis lengkap</div><div class="print-colon">:</div><div class="print-value" id="out_A_penulis"></div></div>
        <br>
        <div class="print-row"><div class="print-label">Judul Naskah</div><div class="print-colon">:</div><div class="print-value" id="out_A_judul"></div></div>
        <br>
        <div class="print-row"><div class="print-label">Bidang Ilmu**)</div><div class="print-colon">:</div><div class="print-value" id="out_A_bidang"></div></div>
        <br>
        <div class="print-row"><div class="print-label">Sumber pembelajaran mata kuliah**)</div><div class="print-colon">:</div><div class="print-value" id="out_A_sumber"></div></div>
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
            <li>naskah yang saya ajukan merupakan milik saya pribadi/tim*, dan bebas dari plagiarism;</li>
            <li>Saya belum pernah mendapatkan program fasilitasi buku atau insentif buku sejenis untuk judul naskah yang sama pada tahun-tahun sebelumnya.</li>
            <li>apabila naskah buku digunakan sebagai Bahan Ajar maka lampirkan RPS bersama dengan surat pernyataan ini</li>
        </ol>
        <p style="text-align: justify;">Demikian Surat Pernyataan ini saya buat dengan sesungguhnya. Apabila di kemudian hari ditemukan ketidaksesuaian dengan pernyataan ini dan atau ada tuntutan dari pihak lain terhadap naskah yang saya kirim, saya bersedia bertanggung jawab, menerima sanksi sesuai dengan ketentuan yang berlaku, dan bersedia mengembalikan seluruh biaya program program fasilitasi yang saya terima.</p>

        <div class="ttd-area">
            <p id="tanggal_ttd_A">Batam, ..................................<br>Pengusul,</p>
            <div id="out_A_ttd_img" style="height: 50px; margin: 10px 0;"></div>
            <p class="ttd-nama">( <span id="out_A_ttd_nama"></span> )</p>
        </div>
        <div style="clear: both;"></div>

        <div style="font-size: 8pt; margin-top: 10px;">
            * Coret yang tidak perlu<br>
            **) Tidak perlu diisi bagi pengusul program fasilitasi buku panduan
        </div>
    </div>

    <div id="print-area-B"></div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        /* ================================
           STATE
        ================================ */
        let penulisBCounter = 0;
        let penelitianCounter = 0;
        let publikasiCounter = 0;
        let bukuCounter = 0;

        /* ================================
           TANGGAL OTOMATIS
        ================================ */
        function getTanggalHariIni() {
            const bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const d = new Date();
            return d.getDate() + ' ' + bulanIndo[d.getMonth()] + ' ' + d.getFullYear();
        }

        /* ================================
           PENULIS B
        ================================ */
        function addPenulisB() {
            penulisBCounter++;
            const id = penulisBCounter;
            const isKetua = document.querySelectorAll('.penulis-b-card').length === 0;

            const card = document.createElement('div');
            card.className = 'member-card penulis-b-card';
            card.dataset.id = id;
            card.innerHTML = `
                ${!isKetua ? `<button type="button" class="btn btn-sm btn-outline-danger btn-remove-member" onclick="removePenulisB(${id})"><i class="bi bi-x-lg"></i></button>` : ''}
                <div class="d-flex align-items-center mb-2">
                    <span class="badge-utama me-2">${isKetua ? 'KETUA / PENULIS UTAMA' : 'ANGGOTA'}</span>
                    <span class="text-muted small">Penulis B #${id}</span>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" class="form-control p-nama required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" class="form-control p-gelar required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" class="form-control p-nidn required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat Rumah</div>
                    <div class="col-md-8"><input type="text" class="form-control p-alamat required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">No HP</div>
                    <div class="col-md-8"><input type="text" class="form-control p-hp required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Email</div>
                    <div class="col-md-8"><input type="text" class="form-control p-email required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat Kantor</div>
                    <div class="col-md-8"><input type="text" class="form-control p-kantor required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 fw-semibold">Telepon Kantor</div>
                    <div class="col-md-8"><input type="text" class="form-control p-telp" onkeyup="syncData()" oninput="syncData()"></div>
                </div>

                <label class="fw-bold mb-2">Riwayat Pendidikan</label>
                <table class="table table-bordered mb-3">
                    <tr><th>Jenjang</th><th>Tahun Lulus</th><th>Perguruan Tinggi</th><th>Bidang Spesialisasi</th></tr>
                    <tr><td>S-1</td><td><input type="text" class="form-control p-s1t required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-s1p required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-s1b required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></td></tr>
                    <tr><td>S-2</td><td><input type="text" class="form-control p-s2t" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-s2p" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-s2b" onkeyup="syncData()" oninput="syncData()"></td></tr>
                    <tr><td>S-3</td><td><input type="text" class="form-control p-s3t" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-s3p" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-s3b" onkeyup="syncData()" oninput="syncData()"></td></tr>
                </table>

                <label class="fw-bold mb-2">Mata Kuliah yang Diampu 3 Tahun Terakhir</label>
                <table class="table table-bordered mb-2">
                    <tr><th>No</th><th>Nama Mata Kuliah</th><th>Strata</th></tr>
                    <tr><td>1</td><td><input type="text" class="form-control p-mk1 required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-mk1s required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></td></tr>
                    <tr><td>2</td><td><input type="text" class="form-control p-mk2" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-mk2s" onkeyup="syncData()" oninput="syncData()"></td></tr>
                    <tr><td>3</td><td><input type="text" class="form-control p-mk3" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-mk3s" onkeyup="syncData()" oninput="syncData()"></td></tr>
                    <tr><td>4</td><td><input type="text" class="form-control p-mk4" onkeyup="syncData()" oninput="syncData()"></td><td><input type="text" class="form-control p-mk4s" onkeyup="syncData()" oninput="syncData()"></td></tr>
                </table>

                <!-- TTE BAGIAN B -->
                <div class="row mt-4 border-top pt-3">
                    <div class="col-12">
                        <label class="form-label text-primary"><i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE) - Bagian B</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama penandatangan</label>
                                <input type="text" class="form-control p-tte-nama" placeholder="Nama penandatangan" onkeyup="syncData()" oninput="syncData()">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Perihal</label>
                                <input type="text" class="form-control p-tte-perihal" placeholder="Contoh: Pengesahan Biodata Penulis" onkeyup="syncData()" oninput="syncData()">
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm mt-2" onclick="generateTTE_B(${id})">
                            <i class="bi bi-qr-code me-1"></i> Generate TTE & QR Code
                        </button>
                        <div id="tte_qr_preview_${id}" class="mt-2" style="display:none;">
                            <div class="alert alert-info py-2 mb-2">QR Code berhasil dibuat.</div>
                            <div id="tte_qrcode_${id}" class="d-inline-block bg-white p-2 border rounded"></div>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('penulisBList').appendChild(card);
            syncData();
        }

        function removePenulisB(id) {
            if (!confirm('Hapus penulis ini?')) return;
            const card = document.querySelector(`.penulis-b-card[data-id="${id}"]`);
            if (card) card.remove();
            syncData();
        }

        /* ================================
           ROW DINAMIS
        ================================ */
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
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-2"><label class="form-label small">Tahun</label><input type="text" class="form-control r-pen-t required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-6"><label class="form-label small">Topik/Judul</label><input type="text" class="form-control r-pen-j required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-4"><label class="form-label small">Sumber Dana</label><input type="text" class="form-control r-pen-d required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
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
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3"><label class="form-label small">Nama Penulis</label><input type="text" class="form-control r-pub-p required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-1"><label class="form-label small">Tahun</label><input type="text" class="form-control r-pub-t required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-3"><label class="form-label small">Judul Artikel</label><input type="text" class="form-control r-pub-j required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-2"><label class="form-label small">Nama Berkala</label><input type="text" class="form-control r-pub-b required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-1"><label class="form-label small">Vol/Hal</label><input type="text" class="form-control r-pub-v required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-2"><label class="form-label small">Akreditasi</label><input type="text" class="form-control r-pub-a required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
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
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(this)"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3"><label class="form-label small">Nama Penulis</label><input type="text" class="form-control r-buk-p required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-3"><label class="form-label small">Judul Buku</label><input type="text" class="form-control r-buk-j required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-1"><label class="form-label small">Tahun</label><input type="text" class="form-control r-buk-t required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-2"><label class="form-label small">Penerbit</label><input type="text" class="form-control r-buk-pt required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                        <div class="col-md-3"><label class="form-label small">ISBN</label><input type="text" class="form-control r-buk-i required-field" data-group="B" onkeyup="syncData()" oninput="syncData()"></div>
                    </div>
                `;
                document.getElementById('bukuList').appendChild(row);
            }
            syncData();
        }

        function removeRow(btn) {
            if (!confirm('Hapus baris ini?')) return;
            btn.closest('.dynamic-row').remove();
            syncData();
        }

        /* ================================
           TTE BAGIAN B
        ================================ */
        function generateTTE_B(id) {
            const card = document.querySelector(`.penulis-b-card[data-id="${id}"]`);
            if (!card) return;
            
            const nama = card.querySelector('.p-tte-nama').value.trim();
            const perihal = card.querySelector('.p-tte-perihal').value.trim();

            if (!nama || !perihal) {
                alert('Nama penandatangan dan perihal wajib diisi untuk TTE Bagian B.');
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

            const qrContainer = document.getElementById('tte_qrcode_' + id);
            qrContainer.innerHTML = '';

            new QRCode(qrContainer, {
                text: url.toString(),
                width: 120, // Ukuran lebih kecil untuk list anggota
                height: 120,
                correctLevel: QRCode.CorrectLevel.H
            });

            document.getElementById('tte_qr_preview_' + id).style.display = 'block';
            
            // Simpan status di data-attribute
            card.dataset.qrGenerated = "true";
        }

        /* ================================
           SINKRONISASI
        ================================ */
        function syncData() {
            document.getElementById('tanggal_ttd_A').innerHTML = `Batam, ${getTanggalHariIni()}<br>Pengusul,`;

            document.getElementById('out_A_nama').innerText = document.getElementById('in_nama').value;
            document.getElementById('out_A_gelar').innerText = document.getElementById('in_gelar').value;
            document.getElementById('out_A_nidn').innerText = document.getElementById('in_nidn').value;
            document.getElementById('out_A_penulis').innerText = document.getElementById('in_penulis').value;
            document.getElementById('out_A_judul').innerText = document.getElementById('in_judul').value;
            document.getElementById('out_A_bidang').innerText = document.getElementById('in_bidang').value;
            document.getElementById('out_A_sumber').innerText = document.getElementById('in_sumber').value;
            document.getElementById('out_A_ttd_nama').innerText = document.getElementById('tte_nama').value.trim() || document.getElementById('in_nama').value;

            let valTerjemahan = document.querySelector('input[name="is_terjemahan"]:checked').value;
            document.getElementById('box_A_terjemahan_ya').innerHTML = (valTerjemahan === 'Ya') ? '[ <b>X</b> ]' : '[ &nbsp; ]';
            document.getElementById('box_A_terjemahan_tidak').innerHTML = (valTerjemahan === 'Tidak') ? '[ <b>X</b> ]' : '[ &nbsp; ]';

            let valRevisi = document.querySelector('input[name="is_revisi"]:checked').value;
            document.getElementById('box_A_revisi_ya').innerHTML = (valRevisi === 'Ya') ? '[ <b>X</b> ]' : '[ &nbsp; ]';
            document.getElementById('box_A_revisi_tidak').innerHTML = (valRevisi === 'Tidak') ? '[ <b>X</b> ]' : '[ &nbsp; ]';

            let valPenelitian = document.querySelector('input[name="is_penelitian"]:checked').value;
            document.getElementById('box_A_penelitian_ya').innerHTML = (valPenelitian === 'Ya') ? '[ <b>X</b> ]' : '[ &nbsp; ]';
            document.getElementById('box_A_penelitian_tidak').innerHTML = (valPenelitian === 'Tidak') ? '[ <b>X</b> ]' : '[ &nbsp; ]';

            generatePrintB();
            validateAll();
        }

        function generatePrintB() {
            const container = document.getElementById('print-area-B');
            container.innerHTML = '';
            const penulisCards = document.querySelectorAll('.penulis-b-card');

            if (penulisCards.length === 0) {
                container.innerHTML = '<p>Belum ada data penulis.</p>';
                return;
            }

            penulisCards.forEach((card, idx) => {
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

                let penRows = '';
                document.querySelectorAll('#penelitianList .dynamic-row').forEach((r) => {
                    if (r.querySelector('.r-pen-t').value || r.querySelector('.r-pen-j').value || r.querySelector('.r-pen-d').value) {
                        penRows += `<tr><td>${r.querySelector('.r-pen-t').value}</td><td>${r.querySelector('.r-pen-j').value}</td><td>${r.querySelector('.r-pen-d').value}</td></tr>`;
                    }
                });
                if (!penRows) penRows = '<tr><td>&nbsp;</td><td></td><td></td></tr>';

                let pubRows = '';
                document.querySelectorAll('#publikasiList .dynamic-row').forEach((r) => {
                    if (r.querySelector('.r-pub-p').value || r.querySelector('.r-pub-j').value) {
                        pubRows += `<tr><td>${r.querySelector('.r-pub-p').value}</td><td>${r.querySelector('.r-pub-t').value}</td><td>${r.querySelector('.r-pub-j').value}</td><td>${r.querySelector('.r-pub-b').value}</td><td>${r.querySelector('.r-pub-v').value}</td><td>${r.querySelector('.r-pub-a').value}</td></tr>`;
                    }
                });
                if (!pubRows) pubRows = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>';

                let bukRows = '';
                document.querySelectorAll('#bukuList .dynamic-row').forEach((r) => {
                    if (r.querySelector('.r-buk-p').value || r.querySelector('.r-buk-j').value) {
                        bukRows += `<tr><td>${r.querySelector('.r-buk-p').value}</td><td>${r.querySelector('.r-buk-j').value}</td><td>${r.querySelector('.r-buk-t').value}</td><td>${r.querySelector('.r-buk-pt').value}</td><td>${r.querySelector('.r-buk-i').value}</td></tr>`;
                    }
                });
                if (!bukRows) bukRows = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>';

                const label = idx === 0 ? 'PENULIS UTAMA' : `ANGGOTA ${idx}`;

                // Ambil QR Code image jika sudah digenerate
                let qrImgHtml = '';
                const qrContainer = card.querySelector(`#tte_qrcode_${card.dataset.id}`);
                if (qrContainer) {
                    const img = qrContainer.querySelector('img');
                    const canvas = qrContainer.querySelector('canvas');
                    if (img && img.src) {
                        qrImgHtml = `<img src="${img.src}" style="max-height: 60px; margin: 5px 0;">`;
                    } else if (canvas) {
                        qrImgHtml = `<img src="${canvas.toDataURL('image/png')}" style="max-height: 60px; margin: 5px 0;">`;
                    }
                }

                block.innerHTML = `
                    <div class="print-title" style="text-align:center; margin-bottom:15px;">
                        LAMPIRAN B<br><br>
                        BIODATA PENULIS *<br>
                        PROGRAM FASILITASI PENERBITAN BUKU Ber-ISBN<br>
                        <small style="font-size:9pt;">(${label})</small>
                    </div>

                    <div class="print-row"><div class="print-label">Nama Lengkap</div><div class="print-colon">:</div><div class="print-value">${get('p-nama')}</div></div>
                    <div class="print-row"><div class="print-label">Gelar Akademik</div><div class="print-colon">:</div><div class="print-value">${get('p-gelar')}</div></div>
                    <div class="print-row"><div class="print-label">NIDN/NIDK/NIP/NIK</div><div class="print-colon">:</div><div class="print-value">${get('p-nidn')}</div></div>
                    <div class="print-row"><div class="print-label">Alamat Rumah</div><div class="print-colon">:</div><div class="print-value">${get('p-alamat')}</div></div>
                    <br>
                    <div class="print-row"><div class="print-label">Nomor telepon/hp</div><div class="print-colon">:</div><div class="print-value">${get('p-hp')}</div></div>
                    <div class="print-row"><div class="print-label"><i>email</i></div><div class="print-colon">:</div><div class="print-value">${get('p-email')}</div></div>
                    <div class="print-row"><div class="print-label">Alamat Kantor</div><div class="print-colon">:</div><div class="print-value">${get('p-kantor')}</div></div>
                    <br>
                    <div class="print-row"><div class="print-label">Telepon Kantor</div><div class="print-colon">:</div><div class="print-value">${get('p-telp')}</div></div>

                    <br>
                    <p style="font-weight: bold; margin-bottom: 5px;">Riwayat Pendidikan</p>
                    <table class="print-table">
                        <tr><th width="20%">Jenjang</th><th width="20%">Tahun Lulus</th><th>Perguruan Tinggi</th><th>Bidang Spesialisasi</th></tr>
                        <tr><td>S-1</td><td>${get('p-s1t')}</td><td>${get('p-s1p')}</td><td>${get('p-s1b')}</td></tr>
                        <tr><td>S-2</td><td>${get('p-s2t')}</td><td>${get('p-s2p')}</td><td>${get('p-s2b')}</td></tr>
                        <tr><td>S-3</td><td>${get('p-s3t')}</td><td>${get('p-s3p')}</td><td>${get('p-s3b')}</td></tr>
                    </table>

                    <p style="font-weight: bold; margin-bottom: 5px;">Nama Mata Kuliah yang Diampu 3 tahun terakhir</p>
                    <table class="print-table">
                        <tr><th width="5%">No</th><th>Nama Mata Kuliah</th><th width="20%">Strata</th></tr>
                        <tr><td style="text-align:center;">1</td><td>${get('p-mk1')}</td><td>${get('p-mk1s')}</td></tr>
                        <tr><td style="text-align:center;">2</td><td>${get('p-mk2')}</td><td>${get('p-mk2s')}</td></tr>
                        <tr><td style="text-align:center;">3</td><td>${get('p-mk3')}</td><td>${get('p-mk3s')}</td></tr>
                        <tr><td style="text-align:center;">4</td><td>${get('p-mk4')}</td><td>${get('p-mk4s')}</td></tr>
                    </table>

                    <p style="font-weight: bold; margin-bottom: 5px;">Pengalaman Penelitian 5 Tahun Terakhir</p>
                    <table class="print-table">
                        <tr><th width="15%">Tahun</th><th>Topik/Judul Penelitian</th><th width="25%">Sumber Dana</th></tr>
                        ${penRows}
                    </table>

                    <div class="page-break"></div>

                    <p style="font-weight: bold; margin-bottom: 5px;">Pengalaman Publikasi di Berkala Ilmiah 5 Tahun Terakhir (tidak termasuk prosiding seminar)</p>
                    <table class="print-table">
                        <tr>
                            <th>Nama(-nama)<br>penulis</th><th>Tahun<br>terbit</th><th>Judul<br>artikel</th><th>Nama<br>berkala</th><th>Volume<br>dan<br>halaman</th><th>Status<br>akreditasi</th>
                        </tr>
                        ${pubRows}
                    </table>

                    <p style="font-weight: bold; margin-bottom: 5px;">Pengalaman Penerbitan Buku 10 Tahun Terakhir</p>
                    <table class="print-table">
                        <tr><th>Nama(-nama)<br>penulis</th><th>Judul Buku</th><th width="10%">Tahun</th><th>Penerbit</th><th>ISBN</th></tr>
                        ${bukRows}
                    </table>

                    <p style="font-size: 9pt; margin-top: 10px;">Catatan:<br>*Biodata wajib diisi dengan lengkap dan benar</p>

                    <div class="ttd-area" style="margin-top: 15px; float: right; width: 250px; text-align: center;">
                        <p>Batam, ${getTanggalHariIni()}<br>Pengusul,</p>
                        ${qrImgHtml ? `<div style="height: 60px; margin: 5px 0;">${qrImgHtml}</div>` : '<br><br><br>'}
                        <p style="border-top: 1px solid #000; display: inline-block; padding: 0 20px;">( ${get('p-nama')} )</p>
                    </div>
                    <div style="clear: both;"></div>
                `;
                container.appendChild(block);
            });
        }

        function validateAll() {
            const fieldsA = document.querySelectorAll('.required-field[data-group="A"]');
            let validA = fieldsA.length > 0;
            fieldsA.forEach(el => {
                if (!el.value || el.value.trim() === '') validA = false;
            });

            const fieldsB = document.querySelectorAll('.required-field[data-group="B"]');
            let validB = fieldsB.length > 0;
            fieldsB.forEach(el => {
                if (!el.value || el.value.trim() === '') validB = false;
            });

            const btnA = document.getElementById('btnExportA');
            const btnB = document.getElementById('btnExportB');

            btnA.disabled = !validA;
            btnA.title = validA ? 'Data lengkap, siap ekspor' : 'Lengkapi semua field wajib Bagian A terlebih dahulu';

            btnB.disabled = !validB;
            btnB.title = validB ? 'Data lengkap, siap ekspor' : 'Lengkapi semua field wajib Bagian B terlebih dahulu';
        }

        /* ================================
           TTE BAGIAN A
        ================================ */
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

            const printArea = document.getElementById('out_A_ttd_img');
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
                document.getElementById('out_A_ttd_nama').textContent = nama;
            }, 100);
        }

        /* ================================
           PRINT
        ================================ */
        function printSection(section) {
            syncData();

            const btn = document.getElementById('btnExport' + section);
            if (btn.disabled) {
                alert('Lengkapi semua field wajib Bagian ' + section + ' terlebih dahulu sebelum mengekspor PDF.');
                return;
            }

            document.getElementById('print-area-A').classList.remove('print-active');
            document.getElementById('print-area-B').classList.remove('print-active');

            if (section === 'A') {
                document.getElementById('print-area-A').classList.add('print-active');
            } else {
                document.getElementById('print-area-B').classList.add('print-active');
            }

            window.print();

            setTimeout(() => {
                document.getElementById('print-area-A').classList.remove('print-active');
                document.getElementById('print-area-B').classList.remove('print-active');
            }, 1000);
        }

        /* ================================
           SUBMIT
        ================================ */
        function getValue(id) {
            const el = document.getElementById(id);
            return el ? el.value.trim() : '';
        }

        function getRadio(name) {
            const el = document.querySelector('input[name="' + name + '"]:checked');
            return el ? el.value : '';
        }

        function prepareSubmission() {
            syncData();

            const requiredFields = document.querySelectorAll('.required-field');
            for (const field of requiredFields) {
                if (!field.value || field.value.trim() === '') {
                    alert('Masih ada data wajib yang belum diisi. Lengkapi seluruh formulir terlebih dahulu.');
                    field.focus();
                    return false;
                }
            }

            const namaPengusul = document.getElementById('nama_pengusul');
            const jurusanPengusul = document.getElementById('jurusan_pengusul');

            if (!namaPengusul.value.trim()) {
                alert('Nama pengusul wajib diisi.');
                namaPengusul.focus();
                return false;
            }

            if (!jurusanPengusul.value) {
                alert('Jurusan wajib dipilih.');
                jurusanPengusul.focus();
                return false;
            }

            const fileInputs = ['pdf_bagian_a', 'pdf_bagian_b', 'file_buku', 'rps_bahan_ajar'];
            for (const name of fileInputs) {
                const input = document.querySelector('input[name="' + name + '"]');
                if (!input || !input.files || input.files.length === 0) {
                    alert('Empat berkas PDF wajib diunggah sebelum pengajuan dikirim.');
                    return false;
                }
                if (input.files[0].size > 10 * 1024 * 1024) {
                    alert('Ukuran setiap berkas maksimal 10 MB.');
                    input.focus();
                    return false;
                }
            }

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
                kumpulan_hasil_penelitian: getRadio('is_penelitian')
            };

            const penulis = [];
            document.querySelectorAll('.penulis-b-card').forEach((card, index) => {
                const value = (selector) => {
                    const el = card.querySelector(selector);
                    return el ? el.value.trim() : '';
                };

                penulis.push({
                    peran: index === 0 ? 'Ketua/Penulis Utama' : 'Anggota',
                    nama: value('.p-nama'),
                    gelar: value('.p-gelar'),
                    nidn: value('.p-nidn'),
                    alamat_rumah: value('.p-alamat'),
                    no_hp: value('.p-hp'),
                    email: value('.p-email'),
                    alamat_kantor: value('.p-kantor'),
                    telepon_kantor: value('.p-telp'),
                    pendidikan: {
                        s1: { tahun: value('.p-s1t'), perguruan_tinggi: value('.p-s1p'), bidang: value('.p-s1b') },
                        s2: { tahun: value('.p-s2t'), perguruan_tinggi: value('.p-s2p'), bidang: value('.p-s2b') },
                        s3: { tahun: value('.p-s3t'), perguruan_tinggi: value('.p-s3p'), bidang: value('.p-s3b') }
                    },
                    mata_kuliah: [
                        { nama: value('.p-mk1'), strata: value('.p-mk1s') },
                        { nama: value('.p-mk2'), strata: value('.p-mk2s') },
                        { nama: value('.p-mk3'), strata: value('.p-mk3s') },
                        { nama: value('.p-mk4'), strata: value('.p-mk4s') }
                    ],
                    tte_nama: value('.p-tte-nama'),
                    tte_perihal: value('.p-tte-perihal'),
                    tte_generated: card.dataset.qrGenerated === 'true'
                });
            });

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
                penelitian: readRows('#penelitianList .dynamic-row', [
                    ['tahun', '.r-pen-t'], ['judul_topik', '.r-pen-j'], ['sumber_dana', '.r-pen-d']
                ]),
                publikasi: readRows('#publikasiList .dynamic-row', [
                    ['nama_penulis', '.r-pub-p'], ['tahun', '.r-pub-t'], ['judul_artikel', '.r-pub-j'],
                    ['nama_berkala', '.r-pub-b'], ['volume_halaman', '.r-pub-v'], ['akreditasi', '.r-pub-a']
                ]),
                penerbitan_buku: readRows('#bukuList .dynamic-row', [
                    ['nama_penulis', '.r-buk-p'], ['judul_buku', '.r-buk-j'], ['tahun', '.r-buk-t'],
                    ['penerbit', '.r-buk-pt'], ['isbn', '.r-buk-i']
                ])
            };

            const tte = {
                nama_penandatangan: getValue('tte_nama'),
                perihal: getValue('tte_perihal'),
                qr_generated: document.getElementById('tte_qr_preview').style.display !== 'none'
            };

            document.getElementById('lampiran_a_json').value = JSON.stringify(lampiranA);
            document.getElementById('biodata_penulis_json').value = JSON.stringify(penulis);
            document.getElementById('riwayat_json').value = JSON.stringify(riwayat);
            document.getElementById('tte_json').value = JSON.stringify(tte);

            const submitButton = document.querySelector('#formPengajuanBuku button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';
            }
            return true;
        }

        /* ================================
           INIT
        ================================ */
        document.addEventListener('DOMContentLoaded', function() {
            addPenulisB();
            addRow('penelitian');
            addRow('publikasi');
            addRow('buku');
            syncData();
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>