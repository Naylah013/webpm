
<div class="main-header">
    <button class="btn btn-light d-md-none" id="toggleSidebar" type="button">
        <i class="bi bi-list"></i>
    </button>

    <div class="header-user">
        <span class="header-greeting">
            Halo, <b><?= htmlspecialchars($_SESSION['username'] ?? 'Dosen', ENT_QUOTES, 'UTF-8'); ?></b>
        </span>

        <img
            src="../assets/img/logo/polibatam.svg"
            alt="Logo Polibatam"
            class="header-avatar"
        >
    </div>
</div>

<style>
.main-header {
    width: 100%;
    min-height: 64px;
    padding: 12px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    box-sizing: border-box;
    position: relative;
    z-index: 100;
}

.header-user {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-greeting {
    color: #334155;
    font-size: 0.875rem;
}

.header-greeting b {
    color: #0f172a;
    font-weight: 700;
}

.header-avatar {
    width: 34px;
    height: 34px;
    object-fit: contain;
    border-radius: 50%;
}

@media (max-width: 768px) {
    .main-header {
        padding: 12px 18px;
    }
}
</style>
