```php
<?php
require_once 'header.php';
?>

<style>
    .page-header {
        margin-bottom: 25px;
    }

    .page-header h3 {
        font-weight: 700;
        color: #343a40;
        margin-bottom: 8px;
    }

    .page-header p {
        color: #858b93;
        margin-bottom: 0;
    }

    .form-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 28px;
        height: 100%;
        border: 1px solid #e9ecef;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
        transition: all 0.25s ease;
    }

    .form-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 22px rgba(0, 0, 0, 0.09);
        border-color: #4AC4F3;
    }

    .form-icon {
        width: 65px;
        height: 65px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 20px;
    }

    .book-icon {
        background: #eaf7fc;
        color: #4AC4F3;
    }

    .video-icon {
        background: #fff3e8;
        color: #f39c45;
    }

    .form-card h5 {
        font-weight: 700;
        color: #343a40;
        margin-bottom: 12px;
    }

    .form-card p {
        color: #858b93;
        font-size: 14px;
        line-height: 1.7;
        min-height: 48px;
    }

    .form-card .btn {
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        padding: 10px 18px;
    }

    .btn-form {
        background: #4AC4F3;
        color: white;
        border: none;
    }

    .btn-form:hover {
        background: #27b2e7;
        color: white;
    }

    .info-box {
        background: #eaf7fc;
        border-left: 4px solid #4AC4F3;
        padding: 16px 20px;
        border-radius: 6px;
        margin-bottom: 28px;
    }

    .info-box p {
        margin: 0;
        font-size: 14px;
        color: #495057;
    }
</style>

<div class="container-fluid pt-4 px-4">

    <!-- JUDUL HALAMAN -->
    <div class="page-header">
        <h3>
            <i class="fas fa-clipboard-check me-2"
               style="color: #4AC4F3;"></i>
            Kelola Form Penilaian
        </h3>

        <p>
            Kelola kriteria dan formulir penilaian Program Fasilitasi P4M.
        </p>
    </div>

    <!-- INFORMASI -->
    <div class="info-box">
        <p>
            <i class="fas fa-info-circle me-2"
               style="color: #4AC4F3;"></i>

            Silakan pilih jenis program fasilitasi yang ingin dikelola
            untuk mengatur formulir dan kriteria penilaiannya.
        </p>
    </div>

    <!-- PILIHAN FORM -->
    <div class="row g-4">

        <!-- BUKU ISBN -->
        <div class="col-md-6">

            <div class="form-card">

                <div class="form-icon book-icon">
                    <i class="fas fa-book"></i>
                </div>

                <h5>Form Penilaian Buku ISBN</h5>

                <p>
                    Kelola formulir penilaian program fasilitasi
                    Buku ISBN, termasuk kriteria, indikator,
                    dan aspek penilaian yang digunakan reviewer.
                </p>

                <a href="kelola_form_penilaian_buku.php"
                   class="btn btn-form">

                    <i class="fas fa-cog me-2"></i>
                    Kelola Penilaian Buku ISBN

                </a>

            </div>

        </div>

        <!-- VIDEO DIGITAL -->
        <div class="col-md-6">

            <div class="form-card">

                <div class="form-icon video-icon">
                    <i class="fas fa-file-video"></i>
                </div>

                <h5>Form Penilaian Video Digital</h5>

                <p>
                    Kelola formulir penilaian program fasilitasi
                    Video Digital, termasuk kriteria, indikator,
                    dan aspek penilaian yang digunakan reviewer.
                </p>

                <a href="kelola_form_penilaian_video.php"
                   class="btn btn-form">

                    <i class="fas fa-cog me-2"></i>
                    Kelola Penilaian Video Digital

                </a>

            </div>

        </div>

    </div>

</div>

<?php
require_once 'footer.php';
?>
```