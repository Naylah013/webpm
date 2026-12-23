
<?php
$page = basename($_SERVER['PHP_SELF']);
?>
<style>
    /* === SIDEBAR === */
    .sidebar {
        width: 260px;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        background: #ffffff;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        z-index: 1000;
        transition: all 0.3s ease;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }

    .sidebar-header {
        padding: 22px 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 12px;
    }

    .sidebar-header img {
        height: 40px;
        width: auto;
        flex-shrink: 0;
    }

    .sidebar-brand {
        display: flex;
        flex-direction: column;
        line-height: 1.1;
    }

    .sidebar-brand .brand-top {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #475569;
        margin-bottom: 2px;
    }

    .sidebar-brand .brand-main {
        font-family: 'Source Serif 4', Georgia, serif;
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.01em;
    }

    .sidebar-menu {
        list-style: none;
        padding: 16px 12px;
        margin: 0;
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow-y: auto;
    }

    .sidebar-menu .menu-label {
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: #94a3b8;
        padding: 8px 14px 6px;
        margin-bottom: 2px;
    }

    .sidebar-menu li {
        margin-bottom: 2px;
    }

    .sidebar-menu a {
        display: flex;
        align-items: center;
        padding: 10px 14px;
        color: #475569;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 500;
        font-size: .9rem;
        transition: background 0.2s, color 0.2s;
    }

    .sidebar-menu a:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .sidebar-menu a.active {
        background: #eef4fb;
        color: #0b3b6f;
        font-weight: 600;
        box-shadow: inset 3px 0 0 #0b3b6f;
    }

    .sidebar-menu a i {
        margin-right: 12px;
        font-size: 1.05rem;
        width: 20px;
        text-align: center;
        flex-shrink: 0;
    }

    .sidebar-menu a.sidebar-logout {
        color: #b42318;
    }

    .sidebar-menu a.sidebar-logout:hover {
        background: #fef3f2;
        color: #912018;
    }

    /* Footer kecil di bawah menu */
    .sidebar-footer {
        margin-top: auto;
        padding: 16px 20px 20px;
        border-top: 1px solid #e2e8f0;
        font-size: .72rem;
        color: #94a3b8;
        letter-spacing: .02em;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .sidebar {
            left: -260px;
        }

        .sidebar.show {
            left: 0;
        }
    }
</style>

<div class="sidebar" id="sidebar">

    <div class="sidebar-header">
        <img src="../assets/img/logo/polibatam.svg" alt="Logo Polibatam">

        <div class="sidebar-brand">
            <span class="brand-top">Polibatam</span>
            <span class="brand-main">Dosen</span>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="menu-label">Menu Utama</li>

        <li>
            <a href="index.php" class="<?= ($page == 'index.php') ? 'active' : ''; ?>">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
        </li>

        <!-- Menu Buku ISBN -->
        <li>
            <a href="buku-isbn.php" class="<?= ($page == 'buku-isbn.php') ? 'active' : ''; ?>">
                <i class="bi bi-book"></i> Buku ISBN
            </a>
        </li>

        <!-- Menu Konten Digital -->
        <li>
            <a href="video-digital.php" class="<?= ($page == 'video-digital.php') ? 'active' : ''; ?>">
                <i class="bi bi-camera-video"></i> Konten Digital
            </a>
        </li>

        <!-- Menu Riwayat -->
        <li>
            <a href="riwayat.php" class="<?= ($page == 'riwayat.php') ? 'active' : ''; ?>">
                <i class="bi bi-star"></i> Riwayat
            </a>
        </li>

        <!-- Menu Publish Fasilitasi -->
        <li>
            <a href="publish-fasilitasi.php" class="<?= ($page == 'publish-fasilitasi.php') ? 'active' : ''; ?>">
                <i class="bi bi-cloud-upload"></i> Publish Fasilitasi
            </a>
        </li>

        <!-- Logout -->
        <li style="margin-top: auto;">
            <a href="../logout.php" class="sidebar-logout">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        &copy; <?= date('Y'); ?> P4M Polibatam
    </div>
</div>
