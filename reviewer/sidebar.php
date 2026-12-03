<?php
$page = basename($_SERVER['PHP_SELF']);
?>
<style>
    /* === SIDEBAR REVIEWER — selaras tema P4M === */
    :root {
        --ink: #0f172a;
        --ink-soft: #475569;
        --line: #e2e8f0;
        --brand: #0b3b6f;
        --brand-600: #114f8f;
        --brand-tint: #eef4fb;
        --danger: #b91c1c;
    }

    .sidebar {
        width: 250px;
        height: 100vh;
        position: fixed;
        top: 0; left: 0;
        background: #fff;
        border-right: 1px solid var(--line);
        display: flex;
        flex-direction: column;
        z-index: 1000;
        transition: all 0.3s ease;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }

    /* ===== HEADER ===== */
    .sidebar-header {
        padding: 22px 20px;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .sidebar-header img {
        height: 42px;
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
        font-weight: 600;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--ink-soft);
        margin-bottom: 2px;
    }
    .sidebar-brand .brand-main {
        font-family: 'Source Serif 4', Georgia, serif;
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--ink);
        letter-spacing: -0.01em;
    }

    /* ===== MENU ===== */
    .sidebar-menu {
        list-style: none;
        padding: 16px 12px;
        margin: 0;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .sidebar-menu li { margin-bottom: 2px; }

    .sidebar-menu a {
        display: flex;
        align-items: center;
        padding: 10px 14px;
        color: var(--ink-soft);
        text-decoration: none;
        border-radius: 8px;
        font-size: .9rem;
        font-weight: 500;
        transition: background .2s, color .2s;
    }
    .sidebar-menu a:hover {
        background: #f1f5f9;
        color: var(--ink);
    }
    .sidebar-menu a.active {
        background: var(--brand-tint);
        color: var(--brand);
        font-weight: 600;
    }
    .sidebar-menu a i {
        margin-right: 10px;
        font-size: 1.05rem;
    }

    /* ===== SUBMENU (Group "Beri Penilaian") ===== */
    .sidebar-group-label {
        display: flex;
        align-items: center;
        padding: 10px 14px;
        color: var(--ink-soft);
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        margin-top: 6px;
        margin-bottom: 2px;
    }
    .sidebar-group-label i {
        margin-right: 10px;
        font-size: 1rem;
    }

    .sidebar-submenu {
        list-style: none;
        padding: 0;
        margin: 0 0 4px 0;
    }
    .sidebar-submenu li { margin-bottom: 1px; }

    .sidebar-submenu a {
        padding: 9px 14px 9px 40px;   /* indentasi */
        font-size: .86rem;
    }
    .sidebar-submenu a i {
        margin-right: 8px;
        font-size: .95rem;
    }

    /* Logout khusus */
    .sidebar-menu a.logout {
        color: var(--ink-soft);
    }
    .sidebar-menu a.logout:hover {
        background: #fef2f2;
        color: var(--danger);
    }

    /* Divider tipis sebelum logout */
    .sidebar-menu .menu-divider {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid var(--line);
    }
</style>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="../assets/img/logo/polibatam.svg" alt="Logo Polibatam">
        <div class="sidebar-brand">
            <span class="brand-top">Polibatam</span>
            <span class="brand-main">Reviewer</span>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li>
            <a href="index.php" class="<?= ($page == 'index.php') ? 'active' : ''; ?>">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
        </li>

        <!-- Grup Penilaian -->
        <li class="sidebar-group-label">
            <i class="bi bi-clipboard-check-fill"></i> Beri Penilaian
        </li>
        <ul class="sidebar-submenu">
            <li>
                <a href="penilaian_buku.php" class="<?= ($page == 'penilaian_buku.php') ? 'active' : ''; ?>">
                    <i class="bi bi-book-fill"></i> Buku
                </a>
            </li>
            <li>
                <a href="penilaian_video.php" class="<?= ($page == 'penilaian_video.php') ? 'active' : ''; ?>">
                    <i class="bi bi-camera-video-fill"></i> Video
                </a>
            </li>
        </ul>

        <li class="menu-divider">
            <a href="../logout.php" class="logout">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </li>
    </ul>
</div>