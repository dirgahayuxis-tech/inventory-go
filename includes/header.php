<?php
$pageTitles = [
    'dashboard' => 'Dashboard Operasional',
    'devices' => 'Data Perangkat Inventaris',
    'clients' => 'Data Klien & Mitra',
    'contracts' => 'Kontrak & Perangkat Keluar',
    'returns' => 'Penarikan & Pengembalian',
    'repairs' => 'Perbaikan & Pemeliharaan',
    'disposals' => 'Penghapusan Aset (Disposal)',
    'logs' => 'Riwayat Aktivitas (Audit Trail)',
    'users' => 'Manajemen Pengguna',
];
$activePage = $page ?? 'dashboard';
$currentTitle = $pageTitles[$activePage] ?? 'Sistem Manajemen Aset & Kontrak';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($currentTitle) ?> — INVENTORY GO</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --bg-main: #F8FAFC;
            --bg-card: #FFFFFF;
            --sidebar-bg: #0F172A;
            --sidebar-hover: rgba(255,255,255,0.06);
            --sidebar-active-bg: rgba(220,38,38,0.1);
            --accent: #DC2626;
            --accent-hover: #B91C1C;
            --border: #E2E8F0;
            --text-primary: #0F172A;
            --text-secondary: #475569;
            --text-muted: #94A3B8;
            --sidebar-w: 268px;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-primary);
            overflow-x: hidden;
            margin: 0;
        }
        h1,h2,h3,h4,h5,.font-heading { font-family: 'Plus Jakarta Sans', sans-serif; }
        code,.font-mono { font-family: 'JetBrains Mono', monospace; font-size: 0.85em; }

        /* ═══ SIDEBAR ═══ */
        .sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            background: var(--sidebar-bg);
            color: #94A3B8;
            position: fixed; top: 0; left: 0;
            z-index: 1045;
            display: flex; flex-direction: column;
            transition: transform 0.3s ease;
        }
        .sidebar-brand {
            padding: 1.4rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex; align-items: center; gap: 10px;
            flex-shrink: 0;
        }
        .sidebar-brand .dot {
            width: 10px; height: 10px; background: var(--accent);
            border-radius: 50%; box-shadow: 0 0 10px rgba(220,38,38,0.4);
        }
        .sidebar-brand .brand-text {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800; font-size: 1.15rem; color: #fff; letter-spacing: 0.3px;
        }
        .sidebar-nav { flex: 1; overflow-y: auto; padding-bottom: 0.5rem; }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }
        .nav-section-title {
            font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1.2px;
            color: #475569; padding: 1.4rem 1.5rem 0.5rem; font-weight: 700;
        }
        .sidebar .nav-link {
            color: #CBD5E1; padding: 0.65rem 1.5rem;
            display: flex; align-items: center; gap: 12px;
            font-size: 0.88rem; font-weight: 500;
            border-left: 3px solid transparent;
            transition: all 0.2s; position: relative;
        }
        .sidebar .nav-link:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }
        .sidebar .nav-link.active {
            background: var(--sidebar-active-bg);
            color: #fff;
            border-left-color: var(--accent);
        }
        .sidebar .nav-link i {
            font-size: 1.05rem; width: 20px; text-align: center; color: #64748B;
            transition: color 0.2s;
        }
        .sidebar .nav-link:hover i,
        .sidebar .nav-link.active i { color: var(--accent); }
        .sidebar-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.06);
            flex-shrink: 0;
        }
        .sidebar-footer .user-name {
            font-size: 0.85rem; font-weight: 600; color: #E2E8F0;
        }
        .sidebar-footer .user-role {
            font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; padding: 2px 8px; border-radius: 6px;
            display: inline-block; margin-top: 2px;
        }
        .sidebar-footer .role-admin { background: rgba(59,130,246,0.15); color: #60A5FA; }
        .sidebar-footer .role-manajer { background: rgba(220,38,38,0.15); color: #F87171; }

        /* ═══ BACKDROP OVERLAY (mobile) ═══ */
        .sidebar-backdrop {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.5); z-index: 1040;
            backdrop-filter: blur(2px);
        }
        .sidebar-backdrop.show { display: block; }

        /* ═══ MAIN WRAPPER ═══ */
        .main-wrapper {
            margin-left: var(--sidebar-w);
            min-height: 100vh; display: flex; flex-direction: column;
        }

        /* ═══ TOPBAR ═══ */
        .topbar {
            position: sticky; top: 0; z-index: 1030;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 0 1.75rem; height: 64px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .topbar-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700; font-size: 1.05rem; color: var(--text-primary);
        }
        .topbar-date {
            font-size: 0.8rem; color: var(--text-muted); margin-left: 1rem;
        }
        .btn-menu-mobile {
            border: 1.5px solid var(--border); border-radius: 10px;
            background: #fff; width: 38px; height: 38px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.15rem; color: var(--text-secondary);
            margin-right: 0.75rem; cursor: pointer;
            transition: all 0.2s;
        }
        .btn-menu-mobile:hover { border-color: var(--accent); color: var(--accent); }
        .btn-logout-top {
            border: 1.5px solid var(--border); border-radius: 10px;
            background: #fff; padding: 0.4rem 0.9rem;
            font-size: 0.82rem; font-weight: 600; color: var(--text-secondary);
            text-decoration: none; display: flex; align-items: center; gap: 6px;
            transition: all 0.2s;
        }
        .btn-logout-top:hover {
            border-color: #DC2626; color: #DC2626; background: #FEF2F2;
        }

        /* ═══ CONTENT AREA ═══ */
        .content-area {
            padding: 1.75rem;
            flex: 1;
        }

        /* ═══ CARD MODERN ═══ */
        .card-modern {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
        }

        /* ═══ BTN ACCENT ═══ */
        .btn-accent {
            background: linear-gradient(135deg, #DC2626, #B91C1C);
            color: #fff; border: none;
            font-weight: 600; border-radius: 10px;
            box-shadow: 0 2px 10px rgba(220,38,38,0.2);
            transition: all 0.25s;
            padding: 0.5rem 1.25rem;
        }
        .btn-accent:hover {
            background: linear-gradient(135deg, #B91C1C, #991B1B);
            color: #fff; transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(220,38,38,0.3);
        }

        /* ═══ TABLE STYLES ═══ */
        .table thead th {
            background-color: #F1F5F9;
            font-size: 0.75rem; text-transform: uppercase;
            letter-spacing: 0.6px; color: var(--text-secondary);
            font-weight: 700; border-bottom: 1px solid var(--border);
            padding: 0.8rem 1rem; white-space: nowrap;
        }
        .table tbody td {
            padding: 0.85rem 1rem; vertical-align: middle;
            font-size: 0.88rem; border-bottom: 1px solid #F1F5F9;
        }
        .table tbody tr:hover { background-color: #F8FAFC; }
        .table tbody tr:last-child td { border-bottom: none; }
        .badge { font-weight: 600; }
        .badge.rounded-pill { border-radius: 50rem !important; }

        /* ═══ STAT CARD ═══ */
        .stat-card {
            transition: all 0.25s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -4px rgba(15,23,42,0.1);
        }

        /* ═══ MODAL UPGRADE ═══ */
        .modal .modal-content {
            border: 0; border-radius: 16px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.15);
        }
        .modal .modal-header {
            border-bottom: 1px solid #F1F5F9;
            padding: 1.25rem 1.5rem;
        }
        .modal .modal-body { padding: 1.5rem; }
        .modal .modal-footer {
            border-top: 1px solid #F1F5F9;
            padding: 1rem 1.5rem;
        }
        .modal .modal-title { font-family: 'Plus Jakarta Sans', sans-serif; }

        /* ═══ FORM CONTROLS ═══ */
        .form-control, .form-select {
            border: 1.5px solid var(--border);
            border-radius: 10px; padding: 0.6rem 0.9rem;
            font-size: 0.88rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(220,38,38,0.08);
        }

        /* ═══ ALERTS ═══ */
        .alert-modern {
            border: none; border-radius: 12px;
            padding: 0.85rem 1.25rem;
            font-size: 0.88rem;
            animation: alertSlideIn 0.35s ease;
        }
        .alert-modern.alert-success {
            background: linear-gradient(135deg, #F0FDF4, #DCFCE7);
            color: #166534;
        }
        .alert-modern.alert-danger {
            background: linear-gradient(135deg, #FEF2F2, #FEE2E2);
            color: #991B1B;
        }
        @keyframes alertSlideIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ═══ RBAC READ-ONLY BADGE ═══ */
        .alert-readonly {
            background: linear-gradient(135deg, #EFF6FF, #DBEAFE);
            border: none; border-radius: 12px; color: #1E40AF;
            font-size: 0.85rem; padding: 0.65rem 1rem;
        }

        /* ═══ RESPONSIVE ═══ */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
                box-shadow: 8px 0 30px rgba(0,0,0,0.3);
            }
            .main-wrapper { margin-left: 0; }
            .content-area { padding: 1.25rem; }
            .topbar { padding: 0 1rem; }
        }
        @media (min-width: 992px) {
            .btn-menu-mobile { display: none !important; }
        }
        @media (max-width: 575.98px) {
            .content-area { padding: 1rem; }
            .topbar { height: 56px; }
        }
    </style>
</head>
<body>
