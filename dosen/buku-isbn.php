<?php
session_start();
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
        
        /* SEMBUNYIKAN AREA PRINT DI LAYAR */
        #print-area-A, #print-area-B { display: none; }

        /* Style untuk baris dinamis */
        .dynamic-row { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
        .member-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px; position: relative; }
        .member-card .btn-remove-member { position: absolute; top: 10px; right: 10px; }
        .badge-utama { background: #0b3b6f; color: white; font-size: 0.7rem; padding: 3px 8px; border-radius: 4px; }

        /* ========================================= */
        /* CSS KHUSUS UNTUK PRINT */
        /* ========================================= */
        @media print {
            @page { size: A4; margin: 1.5cm; }
            
            body { margin-left: 0 !important; background: white; }
            .sidebar, .no-print, .main-content { display: none !important; }
            
            /* Tampilkan HANYA area yang dipilih */
            .print-active { display: block !important; font-family: 'Times New Roman', Times, serif; color: #000; }
            
            /* KHUSUS LAMPIRAN A: Dibuat Padat agar 1 Halaman */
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

            /* KHUSUS LAMPIRAN B: Layout Normal & Ada Page Break */
            #print-area-B.print-active { font-size: 11pt; line-height: 1.3; }
            #print-area-B p { margin-bottom: 5px; margin-top: 5px; }
            #print-area-B .print-title { font-weight: bold; text-align: center; margin-bottom: 20px; text-transform: uppercase; font-size: 12pt; }
            #print-area-B .print-row { display: flex; margin-bottom: 5px; align-items: flex-start; }
            #print-area-B .print-label { width: 200px; }
            #print-area-B .print-colon { width: 15px; }
            #print-area-B .print-value { flex: 1; border-bottom: 1px dotted #000; min-height: 18px; padding-left: 5px; }
            
            /* Tabel Print */
            .print-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 10pt; }
            .print-table th, .print-table td { border: 1px solid #000; padding: 6px; text-align: left; }
            .print-table th { font-weight: normal; text-align: center; vertical-align: middle; }
            
            /* Memaksa pindah halaman baru */
            .page-break { page-break-before: always; }
        }
    </style>
</head>
<body>

    <div class="main-content">
        <!-- BAGIAN SYARAT -->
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

        <!-- FORM ISIAN -->
        <div class="card card-form no-print" id="formContainer">
            <div class="card-body p-4">
                
                <!-- ============================================== -->
                <!-- BAGIAN A (TIDAK DIUBAH - TETAP SEPERTI ASLINYA) -->
                <!-- ============================================== -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran A: Surat Pernyataan</div>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-export" id="btnExportA" onclick="printSection('A')" disabled>
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian A
                    </button>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" id="in_nama" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" id="in_gelar" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" id="in_nidn" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama penulis lengkap</div>
                    <div class="col-md-8"><input type="text" id="in_penulis" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 fw-semibold">Judul Naskah</div>
                    <div class="col-md-8"><input type="text" id="in_judul" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                    <div class="col-md-8"><input type="text" id="in_bidang" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-4 fw-semibold">Sumber pembelajaran mata kuliah</div>
                    <div class="col-md-8"><input type="text" id="in_sumber" class="form-control required-field" onkeyup="syncData()" data-group="A"></div>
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
                        <label class="form-label text-primary"><i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik (TTE)</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tte_nama" class="form-label">Nama penandatangan</label>
                                <input type="text" id="tte_nama" class="form-control required-field" placeholder="Masukkan nama penandatangan" data-group="A">
                            </div>
                            <div class="col-md-6">
                                <label for="tte_perihal" class="form-label">Perihal</label>
                                <input type="text" id="tte_perihal" class="form-control required-field" placeholder="Contoh: Persetujuan Surat Pernyataan" data-group="A">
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
                
                <!-- ============================================== -->
                <!-- BAGIAN B: BIODATA PENULIS (BISA TAMBAH ANGGOTA) -->
                <!-- ============================================== -->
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

                <!-- PENGALAMAN PENELITIAN (DINAMIS) -->
                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Penelitian 5 Tahun Terakhir</label>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('penelitian')">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div id="penelitianList"></div>

                <!-- PENGALAMAN PUBLIKASI (DINAMIS) -->
                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Publikasi 5 Tahun Terakhir</label>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('publikasi')">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div id="publikasiList"></div>

                <!-- PENGALAMAN PENERBITAN BUKU (DINAMIS) -->
                <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                    <label class="fw-bold mb-0">Pengalaman Penerbitan Buku 10 Tahun Terakhir</label>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow('buku')">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div id="bukuList"></div>

            </div>
        </div>

        <!-- BAGIAN UPLOAD -->
        <div class="card card-form no-print">
            <div class="card-body p-4">
                <div class="section-title"><i class="bi bi-cloud-upload me-2"></i>Unggah Berkas Final & Kirim</div>
                <form action="simpan_buku.php" method="POST" enctype="multipart/form-data">
                    <div class="alert alert-warning mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Klik tombol <b>"Ekspor PDF"</b> di atas. Simpan file PDF tersebut, lalu unggah kembali di sini.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">1. Upload Surat Pernyataan (PDF Bagian A)</label>
                        <input type="file" name="pdf_bagian_a" class="form-control" accept=".pdf" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">2. Upload Biodata Penulis (PDF Bagian B)</label>
                        <input type="file" name="pdf_bagian_b" class="form-control" accept=".pdf" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">3. Upload Naskah Buku Lengkap (PDF)</label>
                        <input type="file" name="file_buku" class="form-control" accept=".pdf" required>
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

    <!-- ============================================== -->
    <!-- LAYOUT CETAK BAGIAN A (1 HALAMAN - TIDAK DIUBAH) -->
    <!-- ============================================== -->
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
            <p>Batam, ..................................<br>Pengusul,</p>
            <p>Meterai<br>Rp10.000</p>
            <div id="out_A_ttd_img" style="height: 50px; margin: 3px 0;"></div>
            <p class="ttd-nama">( <span id="out_A_ttd_nama"></span> )</p>
        </div>
        <div style="clear: both;"></div>
        
        <div style="font-size: 8pt; margin-top: 10px;">
            * Coret yang tidak perlu<br>
            **) Tidak perlu diisi bagi pengusul program fasilitasi buku panduan
        </div>
    </div>

    <!-- ============================================== -->
    <!-- LAYOUT CETAK BAGIAN B (DINAMIS PER PENULIS) -->
    <!-- ============================================== -->
    <div id="print-area-B"></div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <!-- SCRIPT -->
    <script>
        /* ================================
           STATE
        ================================ */
        let penulisBCounter = 0;
        let penelitianCounter = 0;
        let publikasiCounter = 0;
        let bukuCounter = 0;

        /* ================================
           PENULIS B (KETUA + ANGGOTA)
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
                    <div class="col-md-8"><input type="text" class="form-control p-nama required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" class="form-control p-gelar required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" class="form-control p-nidn required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat Rumah</div>
                    <div class="col-md-8"><input type="text" class="form-control p-alamat required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">No HP</div>
                    <div class="col-md-8"><input type="text" class="form-control p-hp required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Email</div>
                    <div class="col-md-8"><input type="text" class="form-control p-email required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat Kantor</div>
                    <div class="col-md-8"><input type="text" class="form-control p-kantor required-field" data-group="B" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 fw-semibold">Telepon Kantor</div>
                    <div class="col-md-8"><input type="text" class="form-control p-telp" onkeyup="syncData()"></div>
                </div>

                <label class="fw-bold mb-2">Riwayat Pendidikan</label>
                <table class="table table-bordered mb-3">
                    <tr><th>Jenjang</th><th>Tahun Lulus</th><th>Perguruan Tinggi</th><th>Bidang Spesialisasi</th></tr>
                    <tr><td>S-1</td><td><input type="text" class="form-control p-s1t required-field" data-group="B" onkeyup="syncData()"></td><td><input type="text" class="form-control p-s1p required-field" data-group="B" onkeyup="syncData()"></td><td><input type="text" class="form-control p-s1b required-field" data-group="B" onkeyup="syncData()"></td></tr>
                    <tr><td>S-2</td><td><input type="text" class="form-control p-s2t" onkeyup="syncData()"></td><td><input type="text" class="form-control p-s2p" onkeyup="syncData()"></td><td><input type="text" class="form-control p-s2b" onkeyup="syncData()"></td></tr>
                    <tr><td>S-3</td><td><input type="text" class="form-control p-s3t" onkeyup="syncData()"></td><td><input type="text" class="form-control p-s3p" onkeyup="syncData()"></td><td><input type="text" class="form-control p-s3b" onkeyup="syncData()"></td></tr>
                </table>

                <label class="fw-bold mb-2">Mata Kuliah yang Diampu 3 Tahun Terakhir</label>
                <table class="table table-bordered mb-2">
                    <tr><th>No</th><th>Nama Mata Kuliah</th><th>Strata</th></tr>
                    <tr><td>1</td><td><input type="text" class="form-control p-mk1" onkeyup="syncData()"></td><td><input type="text" class="form-control p-mk1s" onkeyup="syncData()"></td></tr>
                    <tr><td>2</td><td><input type="text" class="form-control p-mk2" onkeyup="syncData()"></td><td><input type="text" class="form-control p-mk2s" onkeyup="syncData()"></td></tr>
                    <tr><td>3</td><td><input type="text" class="form-control p-mk3" onkeyup="syncData()"></td><td><input type="text" class="form-control p-mk3s" onkeyup="syncData()"></td></tr>
                    <tr><td>4</td><td><input type="text" class="form-control p-mk4" onkeyup="syncData()"></td><td><input type="text" class="form-control p-mk4s" onkeyup="syncData()"></td></tr>
                </table>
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
           BARIS DINAMIS (PENELITIAN / PUBLIKASI / BUKU)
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
                        <div class="col-md-2"><label class="form-label small">Tahun</label><input type="text" class="form-control r-pen-t required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-6"><label class="form-label small">Topik/Judul</label><input type="text" class="form-control r-pen-j required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-4"><label class="form-label small">Sumber Dana</label><input type="text" class="form-control r-pen-d required-field" data-group="B" onkeyup="syncData()"></div>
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
                        <div class="col-md-3"><label class="form-label small">Nama Penulis</label><input type="text" class="form-control r-pub-p required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-1"><label class="form-label small">Tahun</label><input type="text" class="form-control r-pub-t required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-3"><label class="form-label small">Judul Artikel</label><input type="text" class="form-control r-pub-j required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-2"><label class="form-label small">Nama Berkala</label><input type="text" class="form-control r-pub-b required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-1"><label class="form-label small">Vol/Hal</label><input type="text" class="form-control r-pub-v required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-2"><label class="form-label small">Akreditasi</label><input type="text" class="form-control r-pub-a required-field" data-group="B" onkeyup="syncData()"></div>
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
                        <div class="col-md-3"><label class="form-label small">Nama Penulis</label><input type="text" class="form-control r-buk-p required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-3"><label class="form-label small">Judul Buku</label><input type="text" class="form-control r-buk-j required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-1"><label class="form-label small">Tahun</label><input type="text" class="form-control r-buk-t required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-2"><label class="form-label small">Penerbit</label><input type="text" class="form-control r-buk-pt required-field" data-group="B" onkeyup="syncData()"></div>
                        <div class="col-md-3"><label class="form-label small">ISBN</label><input type="text" class="form-control r-buk-i required-field" data-group="B" onkeyup="syncData()"></div>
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
           SINKRONISASI & VALIDASI
        ================================ */
        function syncData() {
            // A: Tetap seperti aslinya
            document.getElementById('out_A_nama').innerText = document.getElementById('in_nama').value;
            document.getElementById('out_A_gelar').innerText = document.getElementById('in_gelar').value;
            document.getElementById('out_A_nidn').innerText = document.getElementById('in_nidn').value;
            document.getElementById('out_A_penulis').innerText = document.getElementById('in_penulis').value;
            document.getElementById('out_A_judul').innerText = document.getElementById('in_judul').value;
            document.getElementById('out_A_bidang').innerText = document.getElementById('in_bidang').value;
            document.getElementById('out_A_sumber').innerText = document.getElementById('in_sumber').value;
            document.getElementById('out_A_ttd_nama').innerText = document.getElementById('tte_nama').value.trim() || document.getElementById('in_nama').value;
            
            // Ceklis
            let valTerjemahan = document.querySelector('input[name="is_terjemahan"]:checked').value;
            document.getElementById('box_A_terjemahan_ya').innerHTML = (valTerjemahan === 'Ya') ? '[ <b>X</b> ]' : '[ &nbsp; ]';
            document.getElementById('box_A_terjemahan_tidak').innerHTML = (valTerjemahan === 'Tidak') ? '[ <b>X</b> ]' : '[ &nbsp; ]';

            let valRevisi = document.querySelector('input[name="is_revisi"]:checked').value;
            document.getElementById('box_A_revisi_ya').innerHTML = (valRevisi === 'Ya') ? '[ <b>X</b> ]' : '[ &nbsp; ]';
            document.getElementById('box_A_revisi_tidak').innerHTML = (valRevisi === 'Tidak') ? '[ <b>X</b> ]' : '[ &nbsp; ]';

            let valPenelitian = document.querySelector('input[name="is_penelitian"]:checked').value;
            document.getElementById('box_A_penelitian_ya').innerHTML = (valPenelitian === 'Ya') ? '[ <b>X</b> ]' : '[ &nbsp; ]';
            document.getElementById('box_A_penelitian_tidak').innerHTML = (valPenelitian === 'Tidak') ? '[ <b>X</b> ]' : '[ &nbsp; ]';

            // B: Generate konten print dinamis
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

                // Ambil data dinamis global
                let penRows = '';
                document.querySelectorAll('#penelitianList .dynamic-row').forEach((r) => {
                    penRows += `<tr><td>${r.querySelector('.r-pen-t').value}</td><td>${r.querySelector('.r-pen-j').value}</td><td>${r.querySelector('.r-pen-d').value}</td></tr>`;
                });
                if (!penRows) penRows = '<tr><td>&nbsp;</td><td></td><td></td></tr>';

                let pubRows = '';
                document.querySelectorAll('#publikasiList .dynamic-row').forEach((r) => {
                    pubRows += `<tr><td>${r.querySelector('.r-pub-p').value}</td><td>${r.querySelector('.r-pub-t').value}</td><td>${r.querySelector('.r-pub-j').value}</td><td>${r.querySelector('.r-pub-b').value}</td><td>${r.querySelector('.r-pub-v').value}</td><td>${r.querySelector('.r-pub-a').value}</td></tr>`;
                });
                if (!pubRows) pubRows = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>';

                let bukRows = '';
                document.querySelectorAll('#bukuList .dynamic-row').forEach((r) => {
                    bukRows += `<tr><td>${r.querySelector('.r-buk-p').value}</td><td>${r.querySelector('.r-buk-j').value}</td><td>${r.querySelector('.r-buk-t').value}</td><td>${r.querySelector('.r-buk-pt').value}</td><td>${r.querySelector('.r-buk-i').value}</td></tr>`;
                });
                if (!bukRows) bukRows = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>';

                const label = idx === 0 ? 'PENULIS UTAMA' : `ANGGOTA ${idx}`;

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
                        <p>Batam, ..................................<br>Pengusul,</p>
                        <br><br><br>
                        <p>ttd</p>
                        <p style="border-top: 1px solid #000; display: inline-block; padding: 0 20px;">( ${get('p-nama')} )</p>
                    </div>
                    <div style="clear: both;"></div>
                `;
                container.appendChild(block);
            });
        }

        /* ================================
           VALIDASI TOMBOL EKSPOR
        ================================ */
        function validateAll() {
            const allRequired = document.querySelectorAll('.required-field');
            let allFilled = allRequired.length > 0;
            allRequired.forEach(el => {
                if (!el.value || el.value.trim() === '') allFilled = false;
            });

            const btnA = document.getElementById('btnExportA');
            const btnB = document.getElementById('btnExportB');

            if (allFilled) {
                btnA.disabled = false;
                btnB.disabled = false;
                btnA.title = 'Data lengkap, siap ekspor';
                btnB.title = 'Data lengkap, siap ekspor';
            } else {
                btnA.disabled = true;
                btnB.disabled = true;
                btnA.title = 'Lengkapi semua field wajib terlebih dahulu';
                btnB.title = 'Lengkapi semua field wajib terlebih dahulu';
            }
        }

        /* ================================
           TTE & QR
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

            if (document.getElementById('btnExport' + section).disabled) {
                alert('Lengkapi semua field wajib terlebih dahulu sebelum mengekspor PDF.');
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
           INISIALISASI
        ================================ */
        document.addEventListener('DOMContentLoaded', function() {
            // Tambah penulis B pertama otomatis
            addPenulisB();

            // Tambah 1 baris default untuk masing-masing riwayat
            addRow('penelitian');
            addRow('publikasi');
            addRow('buku');

            syncData();
        });
    </script>
</body>
</html>