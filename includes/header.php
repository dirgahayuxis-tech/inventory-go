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
    <!-- Google Fonts: Space Grotesk & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --bg-main: #f4f6f9;
            --sidebar-bg: #111827;
            --sidebar-hover: #1f2937;
            --accent-color: #dc2626; /* High-contrast red accent */
            --accent-hover: #b91c1c;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-main);
            color: #1f2937;
            overflow-x: hidden;
        }
        h1, h2, h3, h4, .brand-font {
            font-family: 'Space Grotesk', sans-serif;
        }
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: var(--sidebar-bg);
            color: #9ca3af;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            transition: all 0.3s;
        }
        .sidebar-brand {
            padding: 1.5rem;
            color: #ffffff;
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-brand span.dot {
            width: 10px;
            height: 10px;
            background-color: var(--accent-color);
            border-radius: 50%;
            display: inline-block;
        }
        .nav-section-title {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6b7280;
            padding: 1.25rem 1.5rem 0.5rem;
            font-weight: 700;
        }
        .sidebar .nav-link {
            color: #d1d5db;
            padding: 0.7rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: var(--sidebar-hover);
            color: #ffffff;
            border-left-color: var(--accent-color);
        }
        .sidebar .nav-link i {
            font-size: 1.1rem;
            color: #9ca3af;
        }
        .sidebar .nav-link:hover i, .sidebar .nav-link.active i {
            color: var(--accent-color);
        }
        .main-wrapper {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #ffffff;
            height: 68px;
            padding: 0 2rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .content-area {
            padding: 2rem;
            flex: 1;
        }
        .card-modern {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .btn-accent {
            background-color: var(--accent-color);
            color: #ffffff;
            border: none;
            font-weight: 600;
        }
        .btn-accent:hover {
            background-color: var(--accent-hover);
            color: #ffffff;
        }
        .table thead th {
            background-color: #f9fafb;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b7280;
            font-weight: 700;
            border-bottom: 1px solid #e5e7eb;
            padding: 0.85rem 1rem;
        }
        .table tbody td {
            padding: 0.9rem 1rem;
            vertical-align: middle;
            font-size: 0.9rem;
        }
        @media (max-width: 991.98px) {
            .sidebar { margin-left: -260px; }
            .sidebar.show { margin-left: 0; box-shadow: 5px 0 25px rgba(0,0,0,0.3); }
            .main-wrapper { margin-left: 0; }
        }
    </style>
</head>
<body>
