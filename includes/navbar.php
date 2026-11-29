<?php
$currentPage = $_GET['page'] ?? 'dashboard';
function isActive($page, $currentPage)
{
    return $currentPage === $page ? 'active' : '';
}
$userRole = $_SESSION['role'] ?? 'admin';
$userName = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$roleClass = $userRole === 'manajer' ? 'role-manajer' : 'role-admin';
$roleLabel = strtoupper($userRole);
?>
<!-- Sidebar Backdrop (mobile) -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebarMenu">
    <div class="sidebar-brand">
        <span class="dot"></span>
        <span class="brand-text">INVENTORY GO</span>
    </div>

    <div class="sidebar-nav">
        <div class="nav-section-title">UTAMA</div>
        <nav class="nav flex-column">
            <a class="nav-link <?= isActive('dashboard', $currentPage) ?>" href="?page=dashboard">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
        </nav>

        <div class="nav-section-title">MASTER DATA</div>
        <nav class="nav flex-column">
            <a class="nav-link <?= isActive('devices', $currentPage) ?>" href="?page=devices">
                <i class="bi bi-cpu-fill"></i> Data Perangkat
            </a>
            <a class="nav-link <?= isActive('clients', $currentPage) ?>" href="?page=clients">
                <i class="bi bi-buildings"></i> Data Klien
            </a>
        </nav>

        <div class="nav-section-title">OPERASIONAL & SIKLUS</div>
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

        <div class="nav-section-title">AUDIT & SISTEM</div>
        <nav class="nav flex-column">
            <a class="nav-link <?= isActive('logs', $currentPage) ?>" href="?page=logs">
                <i class="bi bi-clock-history"></i> Riwayat Aktivitas
            </a>
            <?php if ($userRole === 'manajer'): ?>
                <a class="nav-link <?= isActive('users', $currentPage) ?>" href="?page=users">
                    <i class="bi bi-people-fill"></i> Manajemen User
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="sidebar-footer d-flex align-items-center justify-content-between gap-2">
        <div>
            <div class="user-name"><?= e($userName) ?></div>
            <span class="user-role <?= $roleClass ?>"><?= e($roleLabel) ?></span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-light border-secondary-subtle text-light" data-bs-toggle="modal" data-bs-target="#modalChangeOwnPassword" title="Ganti Password Saya">
            <i class="bi bi-key"></i>
        </button>
    </div>
</aside>

<!-- Main Content Wrapper -->
<div class="main-wrapper">
    <header class="topbar">
        <div class="d-flex align-items-center">
            <button class="btn-menu-mobile d-lg-none" type="button" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <span class="topbar-title"><?= e($currentTitle) ?></span>
            <span class="topbar-date d-none d-sm-inline">
                <i class="bi bi-calendar3 me-1"></i><?= tgl_indo(date('Y-m-d')) ?>
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn-logout-top" data-bs-toggle="modal" data-bs-target="#modalChangeOwnPassword" title="Ganti Password">
                <i class="bi bi-key"></i>
                <span class="d-none d-md-inline">Password</span>
            </button>
            <a href="logout.php" class="btn-logout-top">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-sm-inline">Keluar</span>
            </a>
        </div>
    </header>

    <main class="content-area">

        <script>
            function toggleSidebar() {
                document.getElementById('sidebarMenu').classList.toggle('show');
                document.getElementById('sidebarBackdrop').classList.toggle('show');
            }
            function closeSidebar() {
                document.getElementById('sidebarMenu').classList.remove('show');
                document.getElementById('sidebarBackdrop').classList.remove('show');
            }
        </script>