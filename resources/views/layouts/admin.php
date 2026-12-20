<?php
/**
 * GraamSetu — Admin Layout Template
 * Exact Design System with Bootstrap 5, Font Awesome, and Dashboard Sidebar Architecture.
 */

if (!is_logged_in() || !has_role('admin')) {
    http_response_code(403);
    $view = APP_VIEWS . '/errors/403.php';
    if (file_exists($view)) {
        require $view;
    } else {
        echo '<h1>403 &ndash; Forbidden</h1><p>Admin access required.</p>';
    }
    exit;
}

$safeTitle    = htmlspecialchars($pageTitle ?? 'Administrator Dashboard | GraamSetu', ENT_QUOTES, 'UTF-8');
$adminName    = htmlspecialchars($_SESSION['user_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$currentUri   = $_SERVER['REQUEST_URI'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-refresh-url" content="<?= escape(url('csrf-token')) ?>">
    <title><?= $safeTitle ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= url('assets/images/logo.png') ?>">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6.4.2 CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- GraamSetu Custom Design & Dashboard CSS -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/components.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>">
</head>
<body class="bg-light">

    <!-- Top Admin Header -->
    <header class="navbar navbar-expand-lg navbar-dark bg-dark py-2 px-3 shadow-sm border-bottom border-secondary sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('admin') ?>">
                <img src="<?= url('assets/images/logo.png') ?>" alt="GraamSetu Logo" style="height: 38px; width: 38px; object-fit: contain; border-radius: 8px; background: #fff; padding: 2px;">
                <span class="fw-bold fs-5 text-white">Graam<span class="text-primary-gs">Setu</span> <span class="badge bg-danger ms-2 fs-6">Admin Console</span></span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <a href="<?= url('/') ?>" target="_blank" class="btn btn-outline-light btn-sm">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View Public Site
                </a>
                <div class="dropdown">
                    <button class="btn btn-outline-gs dropdown-toggle text-white d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-solid fa-user-shield text-warning"></i>
                        <span><?= $adminName ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                        <li><a class="dropdown-item py-2" href="<?= url('admin/settings') ?>"><i class="fa-solid fa-sliders me-2"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= url('logout') ?>" method="POST" class="m-0 p-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item py-2 text-danger fw-semibold" style="background: none; border: none; width: 100%; text-align: left;">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <!-- Dashboard Layout Wrapper -->
    <div class="dashboard-wrapper">
        <!-- Sidebar Navigation -->
        <aside class="dashboard-sidebar">
            <div class="sidebar-heading">Navigation</div>
            <ul class="sidebar-menu">
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin') ?>" class="sidebar-link <?= (str_ends_with($currentUri, '/admin') || str_ends_with($currentUri, '/admin/')) ? 'active' : '' ?>">
                        <i class="fa-solid fa-gauge"></i> Overview
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/users') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/users') ? 'active' : '' ?>">
                        <i class="fa-solid fa-users"></i> Users & Roles
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/businesses') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/businesses') ? 'active' : '' ?>">
                        <i class="fa-solid fa-shop"></i> Business Moderation
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/complaints') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/complaints') ? 'active' : '' ?>">
                        <i class="fa-solid fa-circle-exclamation"></i> Grievances
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/announcements') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/announcements') ? 'active' : '' ?>">
                        <i class="fa-solid fa-bullhorn"></i> Announcements
                    </a>
                </li>
            </ul>

            <div class="sidebar-heading">Taxonomy & Directory</div>
            <ul class="sidebar-menu">
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/categories') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/categories') ? 'active' : '' ?>">
                        <i class="fa-solid fa-layer-group"></i> Categories
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/services') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/services') ? 'active' : '' ?>">
                        <i class="fa-solid fa-hand-holding-hand"></i> Services
                    </a>
                </li>
            </ul>

            <div class="sidebar-heading">Security & Observability</div>
            <ul class="sidebar-menu">
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/audit-log') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/audit-log') ? 'active' : '' ?>">
                        <i class="fa-solid fa-list-check"></i> Audit Trail
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/security-events') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/security-events') ? 'active' : '' ?>">
                        <i class="fa-solid fa-shield-halved"></i> Security Telemetry
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="<?= url('admin/settings') ?>" class="sidebar-link <?= str_contains($currentUri, '/admin/settings') ? 'active' : '' ?>">
                        <i class="fa-solid fa-sliders"></i> Portal Settings
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Dashboard Content -->
        <main class="dashboard-content" role="main">
            <?= $content ?? '' ?>
        </main>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
