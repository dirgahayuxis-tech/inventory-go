<?php
$currentPage = $_GET['page'] ?? 'dashboard';
function isActive($page, $currentPage) {
    return $currentPage === $page ? 'active' : '';
}
?>
<!-- Sidebar -->
<aside class="sidebar" id="sidebarMenu">
    <div class="sidebar-brand brand-font">
        <span class="dot"></span> INVENTORY GO
    </div>

    <div class="nav-section-title">Utama</div>
    <nav class="nav flex-column">
        <a class="nav-link <?= isActive('dashboard', $currentPage) ?>" href="?page=dashboard">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
    </nav>

    <div class="nav-section-title">Master Data</div>
    <nav class="nav flex-column">
        <a class="nav-link <?= isActive('devices', $currentPage) ?>" href="?page=devices">
            <i class="bi bi-router-fill"></i> Data Perangkat
        </a>
        <a class="nav-link <?= isActive('clients', $currentPage) ?>" href="?page=clients">
            <i class="bi bi-building"></i> Data Klien
        </a>
    </nav>

    <div class="nav-section-title">Operasional & Siklus</div>
    <nav class="nav flex-column">
        <a class="nav-link <?= isActive('contracts', $currentPage) ?>" href="?page=contracts">
            <i class="bi bi-file-earmark-text-fill"></i> Kontrak & Keluar
        </a>
        <a class="nav-link <?= isActive('returns', $currentPage) ?>" href="?page=returns">
            <i class="bi bi-arrow-return-left"></i> Pengembalian
        </a>
        <a class="nav-link <?= isActive('repairs', $currentPage) ?>" href="?page=repairs">
            <i class="bi bi-tools"></i> Perbaikan
        </a>
        <a class="nav-link <?= isActive('disposals', $currentPage) ?>" href="?page=disposals">
            <i class="bi bi-trash3-fill"></i> Penghapusan Aset
        </a>
    </nav>

    <div class="nav-section-title">Audit & Sistem</div>
    <nav class="nav flex-column">
        <a class="nav-link <?= isActive('logs', $currentPage) ?>" href="?page=logs">
            <i class="bi bi-clock-history"></i> Riwayat Aktivitas
        </a>
        <?php if (($_SESSION['role'] ?? '') === 'manajer'): ?>
        <a class="nav-link <?= isActive('users', $currentPage) ?>" href="?page=users">
            <i class="bi bi-people-fill"></i> Manajemen User
        </a>
        <?php endif; ?>
    </nav>
</aside>

<!-- Main Content Wrapper -->
<div class="main-wrapper">
    <header class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="document.getElementById('sidebarMenu').classList.toggle('show')">
                <i class="bi bi-list"></i>
            </button>
            <span class="text-muted small d-none d-sm-inline">Sistem Manajemen Inventaris Perangkat Jaringan</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <div class="fw-semibold small lh-1"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pengguna') ?></div>
                <span class="badge bg-dark-subtle text-dark border" style="font-size: 0.65rem;"><?= strtoupper($_SESSION['role'] ?? 'USER') ?></span>
            </div>
            <a href="logout.php" class="btn btn-outline-danger btn-sm" title="Keluar">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </header>

    <main class="content-area">
