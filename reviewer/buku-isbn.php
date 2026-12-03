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
                
                <!-- BAGIAN A -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran A: Surat Pernyataan</div>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="printSection('A')">
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian A
                    </button>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" id="in_nama" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" id="in_gelar" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" id="in_nidn" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama penulis lengkap</div>
                    <div class="col-md-8"><input type="text" id="in_penulis" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 fw-semibold">Judul Naskah</div>
                    <div class="col-md-8"><input type="text" id="in_judul" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Bidang Ilmu</div>
                    <div class="col-md-8"><input type="text" id="in_bidang" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-4 fw-semibold">Sumber pembelajaran mata kuliah</div>
                    <div class="col-md-8"><input type="text" id="in_sumber" class="form-control" onkeyup="syncData()"></div>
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
                    <div class="col-md-12">
                        <label class="form-label text-danger"><i class="bi bi-pen"></i> Upload Tanda Tangan Digital </label>
                        <input type="file" id="in_ttd_img" class="form-control" accept="image/png, image/jpeg" onchange="previewTTD(event)">
                        <small class="text-muted">Format PNG/JPG. Gambar akan muncul di atas nama pengusul pada PDF.</small>
                    </div>
                </div>

                <hr class="my-4">
                
                <!-- BAGIAN B -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="section-title mb-0 border-0">Lampiran B: Biodata Penulis</div>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="printSection('B')">
                        <i class="bi bi-file-pdf me-1"></i> Ekspor PDF Bagian B
                    </button>
                </div>

                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Nama Lengkap</div>
                    <div class="col-md-8"><input type="text" id="b_nama" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Gelar Akademik</div>
                    <div class="col-md-8"><input type="text" id="b_gelar" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">NIDN/NIDK/NIP/NIK</div>
                    <div class="col-md-8"><input type="text" id="b_nidn" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat Rumah</div>
                    <div class="col-md-8"><input type="text" id="b_alamat" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">No HP</div>
                    <div class="col-md-8"><input type="text" id="b_hp" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Email</div>
                    <div class="col-md-8"><input type="text" id="b_email" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4 fw-semibold">Alamat Kantor</div>
                    <div class="col-md-8"><input type="text" id="b_kantor" class="form-control" onkeyup="syncData()"></div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-4 fw-semibold">Telepon Kantor</div>
                    <div class="col-md-8"><input type="text" id="b_telp" class="form-control" onkeyup="syncData()"></div>
                </div>
                
                <label class="fw-bold mb-2">Riwayat Pendidikan</label>
                <table class="table table-bordered mb-3">
                    <tr><th>Jenjang</th><th>Tahun Lulus</th><th>Perguruan Tinggi</th><th>Bidang Spesialisasi</th></tr>
                    <tr><td>S-1</td><td><input type="text" id="s1_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="s1_p" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="s1_b" class="form-control" onkeyup="syncData()"></td></tr>
                    <tr><td>S-2</td><td><input type="text" id="s2_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="s2_p" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="s2_b" class="form-control" onkeyup="syncData()"></td></tr>
                    <tr><td>S-3</td><td><input type="text" id="s3_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="s3_p" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="s3_b" class="form-control" onkeyup="syncData()"></td></tr>
                </table>

                <label class="fw-bold mb-2">Mata Kuliah yang Diampu 3 Tahun Terakhir</label>
                <table class="table table-bordered mb-3">
                    <tr><th>No</th><th>Nama Mata Kuliah</th><th>Strata</th></tr>
                    <tr><td>1</td><td><input type="text" id="mk1" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="mk1_s" class="form-control" onkeyup="syncData()"></td></tr>
                    <tr><td>2</td><td><input type="text" id="mk2" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="mk2_s" class="form-control" onkeyup="syncData()"></td></tr>
                    <tr><td>3</td><td><input type="text" id="mk3" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="mk3_s" class="form-control" onkeyup="syncData()"></td></tr>
                </table>

                <label class="fw-bold mb-2">Pengalaman Penelitian 5 Tahun Terakhir</label>
                <table class="table table-bordered mb-3">
                    <tr><th>Tahun</th><th>Topik/Judul</th><th>Sumber Dana</th></tr>
                    <tr><td><input type="text" id="p1_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="p1_j" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="p1_d" class="form-control" onkeyup="syncData()"></td></tr>
                    <tr><td><input type="text" id="p2_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="p2_j" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="p2_d" class="form-control" onkeyup="syncData()"></td></tr>
                </table>

                <label class="fw-bold mb-2">Pengalaman Publikasi 5 Tahun Terakhir</label>
                <table class="table table-bordered mb-3">
                    <tr><th>Nama Penulis</th><th>Tahun</th><th>Judul Artikel</th><th>Nama Berkala</th><th>Vol/Hal</th><th>Akreditasi</th></tr>
                    <tr><td><input type="text" id="pub1_p" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="pub1_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="pub1_j" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="pub1_b" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="pub1_v" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="pub1_a" class="form-control" onkeyup="syncData()"></td></tr>
                </table>

                <label class="fw-bold mb-2">Pengalaman Penerbitan Buku 10 Tahun Terakhir</label>
                <table class="table table-bordered mb-3">
                    <tr><th>Nama Penulis</th><th>Judul Buku</th><th>Tahun</th><th>Penerbit</th><th>ISBN</th></tr>
                    <tr><td><input type="text" id="buk1_p" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="buk1_j" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="buk1_t" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="buk1_pt" class="form-control" onkeyup="syncData()"></td><td><input type="text" id="buk1_i" class="form-control" onkeyup="syncData()"></td></tr>
                </table>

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
    <!-- LAYOUT CETAK BAGIAN A (1 HALAMAN) -->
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
    <!-- LAYOUT CETAK BAGIAN B (2 HALAMAN) -->
    <!-- ============================================== -->
    <div id="print-area-B">
        <!-- HALAMAN 1 -->
        <div class="print-title">
            LAMPIRAN B<br><br>
            BIODATA PENULIS *<br>
            PROGRAM FASILITASI PENERBITAN BUKU Ber-ISBN
        </div>

        <div class="print-row"><div class="print-label">Nama Lengkap</div><div class="print-colon">:</div><div class="print-value" id="out_B_nama"></div></div>
        <div class="print-row"><div class="print-label">Gelar Akademik</div><div class="print-colon">:</div><div class="print-value" id="out_B_gelar"></div></div>
        <div class="print-row"><div class="print-label">NIDN/NIDK/NIP/NIK</div><div class="print-colon">:</div><div class="print-value" id="out_B_nidn"></div></div>
        <div class="print-row"><div class="print-label">Alamat Rumah</div><div class="print-colon">:</div><div class="print-value" id="out_B_alamat"></div></div>
        <br>
        <div class="print-row"><div class="print-label">Nomor telepon/hp</div><div class="print-colon">:</div><div class="print-value" id="out_B_hp"></div></div>
        <div class="print-row"><div class="print-label"><i>email</i></div><div class="print-colon">:</div><div class="print-value" id="out_B_email"></div></div>
        <div class="print-row"><div class="print-label">Alamat Kantor</div><div class="print-colon">:</div><div class="print-value" id="out_B_kantor"></div></div>
        <br>
        <div class="print-row"><div class="print-label">Telepon Kantor</div><div class="print-colon">:</div><div class="print-value" id="out_B_telp"></div></div>
        
        <br>
        <p style="font-weight: bold; margin-bottom: 5px;">Riwayat Pendidikan</p>
        <table class="print-table">
            <tr><th width="20%">Jenjang</th><th width="20%">Tahun Lulus</th><th>Perguruan Tinggi</th><th>Bidang Spesialisasi</th></tr>
            <tr><td>S-1</td><td id="out_s1_t"></td><td id="out_s1_p"></td><td id="out_s1_b"></td></tr>
            <tr><td>S-2</td><td id="out_s2_t"></td><td id="out_s2_p"></td><td id="out_s2_b"></td></tr>
            <tr><td>S-3</td><td id="out_s3_t"></td><td id="out_s3_p"></td><td id="out_s3_b"></td></tr>
        </table>

        <p style="font-weight: bold; margin-bottom: 5px;">Nama Mata Kuliah yang Diampu 3 tahun terakhir</p>
        <table class="print-table">
            <tr><th width="5%">No</th><th>Nama Mata Kuliah</th><th width="20%">Strata</th></tr>
            <tr><td style="text-align:center;">1</td><td id="out_mk1"></td><td id="out_mk1s"></td></tr>
            <tr><td style="text-align:center;">2</td><td id="out_mk2"></td><td id="out_mk2s"></td></tr>
            <tr><td style="text-align:center;">3</td><td id="out_mk3"></td><td id="out_mk3s"></td></tr>
            <tr><td style="text-align:center;">4</td><td id="out_mk4"></td><td id="out_mk4s"></td></tr>
        </table>

        <p style="font-weight: bold; margin-bottom: 5px;">Pengalaman Penelitian 5 Tahun Terakhir</p>
        <table class="print-table">
            <tr><th width="15%">Tahun</th><th>Topik/Judul Penelitian</th><th width="25%">Sumber Dana</th></tr>
            <tr><td id="out_p1_t"></td><td id="out_p1_j"></td><td id="out_p1_d"></td></tr>
            <tr><td id="out_p2_t"></td><td id="out_p2_j"></td><td id="out_p2_d"></td></tr>
            <tr><td id="out_p3_t"></td><td id="out_p3_j"></td><td id="out_p3_d"></td></tr>
        </table>

        <!-- PAGE BREAK: PINDAH KE HALAMAN 2 -->
        <div class="page-break"></div>

        <!-- HALAMAN 2 -->
        <p style="font-weight: bold; margin-bottom: 5px;">Pengalaman Publikasi di Berkala Ilmiah 5 Tahun Terakhir (tidak termasuk prosiding seminar)</p>
        <table class="print-table">
            <tr>
                <th>Nama(-nama)<br>penulis</th><th>Tahun<br>terbit</th><th>Judul<br>artikel</th><th>Nama<br>berkala</th><th>Volume<br>dan<br>halaman</th><th>Status<br>akreditasi</th>
            </tr>
            <tr><td id="out_pub1_p"></td><td id="out_pub1_t"></td><td id="out_pub1_j"></td><td id="out_pub1_b"></td><td id="out_pub1_v"></td><td id="out_pub1_a"></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
        </table>

        <p style="font-weight: bold; margin-bottom: 5px;">Pengalaman Penerbitan Buku 10 Tahun Terakhir</p>
        <table class="print-table">
            <tr><th>Nama(-nama)<br>penulis</th><th>Judul Buku</th><th width="10%">Tahun</th><th>Penerbit</th><th>ISBN</th></tr>
            <tr><td id="out_buk1_p"></td><td id="out_buk1_j"></td><td id="out_buk1_t"></td><td id="out_buk1_pt"></td><td id="out_buk1_i"></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>
        </table>

        <p style="font-size: 9pt; margin-top: 10px;">Catatan:<br>*Biodata wajib diisi dengan lengkap dan benar</p>

        <div class="ttd-area" style="margin-top: 15px; float: right; width: 250px; text-align: center;">
            <p>Batam, ..................................<br>Pengusul,</p>
            <br><br><br>
            <p>ttd</p>
            <p style="border-top: 1px solid #000; display: inline-block; padding: 0 20px;">( <span id="out_B_ttd_nama"></span> )</p>
        </div>
        <div style="clear: both;"></div>
    </div>

    <!-- SCRIPT SINKRONISASI DATA & PRINT -->
    <script>
        function syncData() {
            // Sinkronisasi Data A
            document.getElementById('out_A_nama').innerText = document.getElementById('in_nama').value;
            document.getElementById('out_A_gelar').innerText = document.getElementById('in_gelar').value;
            document.getElementById('out_A_nidn').innerText = document.getElementById('in_nidn').value;
            document.getElementById('out_A_penulis').innerText = document.getElementById('in_penulis').value;
            document.getElementById('out_A_judul').innerText = document.getElementById('in_judul').value;
            document.getElementById('out_A_bidang').innerText = document.getElementById('in_bidang').value;
            document.getElementById('out_A_sumber').innerText = document.getElementById('in_sumber').value;
            document.getElementById('out_A_ttd_nama').innerText = document.getElementById('in_nama').value;
            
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

            // Sinkronisasi Data B
            document.getElementById('out_B_nama').innerText = document.getElementById('b_nama').value;
            document.getElementById('out_B_gelar').innerText = document.getElementById('b_gelar').value;
            document.getElementById('out_B_nidn').innerText = document.getElementById('b_nidn').value;
            document.getElementById('out_B_alamat').innerText = document.getElementById('b_alamat').value;
            document.getElementById('out_B_hp').innerText = document.getElementById('b_hp').value;
            document.getElementById('out_B_email').innerText = document.getElementById('b_email').value;
            document.getElementById('out_B_kantor').innerText = document.getElementById('b_kantor').value;
            document.getElementById('out_B_telp').innerText = document.getElementById('b_telp').value;
            document.getElementById('out_B_ttd_nama').innerText = document.getElementById('b_nama').value;

            document.getElementById('out_s1_t').innerText = document.getElementById('s1_t').value;
            document.getElementById('out_s1_p').innerText = document.getElementById('s1_p').value;
            document.getElementById('out_s1_b').innerText = document.getElementById('s1_b').value;
            document.getElementById('out_s2_t').innerText = document.getElementById('s2_t').value;
            document.getElementById('out_s2_p').innerText = document.getElementById('s2_p').value;
            document.getElementById('out_s2_b').innerText = document.getElementById('s2_b').value;
            document.getElementById('out_s3_t').innerText = document.getElementById('s3_t').value;
            document.getElementById('out_s3_p').innerText = document.getElementById('s3_p').value;
            document.getElementById('out_s3_b').innerText = document.getElementById('s3_b').value;

            document.getElementById('out_mk1').innerText = document.getElementById('mk1').value;
            document.getElementById('out_mk1s').innerText = document.getElementById('mk1_s').value;
            document.getElementById('out_mk2').innerText = document.getElementById('mk2').value;
            document.getElementById('out_mk2s').innerText = document.getElementById('mk2_s').value;
            document.getElementById('out_mk3').innerText = document.getElementById('mk3').value;
            document.getElementById('out_mk3s').innerText = document.getElementById('mk3_s').value;

            document.getElementById('out_p1_t').innerText = document.getElementById('p1_t').value;
            document.getElementById('out_p1_j').innerText = document.getElementById('p1_j').value;
            document.getElementById('out_p1_d').innerText = document.getElementById('p1_d').value;
            document.getElementById('out_p2_t').innerText = document.getElementById('p2_t').value;
            document.getElementById('out_p2_j').innerText = document.getElementById('p2_j').value;
            document.getElementById('out_p2_d').innerText = document.getElementById('p2_d').value;

            document.getElementById('out_pub1_p').innerText = document.getElementById('pub1_p').value;
            document.getElementById('out_pub1_t').innerText = document.getElementById('pub1_t').value;
            document.getElementById('out_pub1_j').innerText = document.getElementById('pub1_j').value;
            document.getElementById('out_pub1_b').innerText = document.getElementById('pub1_b').value;
            document.getElementById('out_pub1_v').innerText = document.getElementById('pub1_v').value;
            document.getElementById('out_pub1_a').innerText = document.getElementById('pub1_a').value;

            document.getElementById('out_buk1_p').innerText = document.getElementById('buk1_p').value;
            document.getElementById('out_buk1_j').innerText = document.getElementById('buk1_j').value;
            document.getElementById('out_buk1_t').innerText = document.getElementById('buk1_t').value;
            document.getElementById('out_buk1_pt').innerText = document.getElementById('buk1_pt').value;
            document.getElementById('out_buk1_i').innerText = document.getElementById('buk1_i').value;
        }

        function previewTTD(event) {
            var reader = new FileReader();
            reader.onload = function(){
                var output = document.getElementById('out_A_ttd_img');
                output.innerHTML = '<img src="' + reader.result + '" style="max-height: 100%; max-width: 100%;">';
            };
            reader.readAsDataURL(event.target.files[0]);
        }

        function printSection(section) {
            syncData(); 
            
            // Sembunyikan semua dulu
            document.getElementById('print-area-A').classList.remove('print-active');
            document.getElementById('print-area-B').classList.remove('print-active');
            
            // Munculkan yang dipilih
            if(section === 'A') {
                document.getElementById('print-area-A').classList.add('print-active');
            } else {
                document.getElementById('print-area-B').classList.add('print-active');
            }
            
            window.print();
            
            // Reset setelah print
            setTimeout(() => {
                document.getElementById('print-area-A').classList.remove('print-active');
                document.getElementById('print-area-B').classList.remove('print-active');
            }, 1000);
        }
    </script>
</body>
</html>