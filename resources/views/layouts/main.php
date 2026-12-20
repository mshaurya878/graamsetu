<?php
/**
 * GraamSetu — Main Layout Template
 * Exact Design System with Plus Jakarta Sans, Bootstrap 5, Font Awesome, and Custom Saffron/Forest Palette.
 */

$isLoggedIn = isset($_SESSION['user_id']);
$userRole   = $_SESSION['user_role'] ?? 'citizen';
$userName   = $isLoggedIn ? htmlspecialchars($_SESSION['user_name'] ?? 'Account', ENT_QUOTES, 'UTF-8') : '';
$safeTitle  = htmlspecialchars($pageTitle ?? 'GraamSetu | Rural Digital Services Platform', ENT_QUOTES, 'UTF-8');
$currentUri = $_SERVER['REQUEST_URI'] ?? '/';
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

    <!-- Leaflet OpenStreetMap CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- GraamSetu Exact Custom Design System -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>">
</head>
<body>

    <!-- Skip Navigation for Accessibility -->
    <a class="visually-hidden-focusable p-2 bg-primary text-white position-absolute" href="#main-content" style="z-index: 9999;">Skip to main content</a>

    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-graamsetu sticky-top">
        <div class="container">
            <!-- Brand Logo -->
            <a class="navbar-brand-logo d-flex align-items-center gap-2 text-decoration-none" href="<?= url('/') ?>">
                <img src="<?= url('assets/images/logo.png') ?>" alt="GraamSetu Logo" style="height: 48px; width: 48px; object-fit: contain; border-radius: 8px;">
                <div>
                    <div class="brand-text">Graam<span>Setu</span></div>
                    <span class="brand-tagline">Connecting Rural India</span>
                </div>
            </a>

            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#graamsetuNavbar" aria-controls="graamsetuNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="graamsetuNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link nav-link-gs <?= (str_ends_with($currentUri, 'public/') || str_ends_with($currentUri, 'public')) ? 'active' : '' ?>" href="<?= url('/') ?>">
                            <i class="fa-solid fa-house me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-gs <?= str_contains($currentUri, '/services') ? 'active' : '' ?>" href="<?= url('services') ?>">
                            <i class="fa-solid fa-store me-1"></i> Services & Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-gs <?= str_contains($currentUri, '/businesses') ? 'active' : '' ?>" href="<?= url('businesses') ?>">
                            <i class="fa-solid fa-shop me-1"></i> Local Businesses
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-gs <?= str_contains($currentUri, '/announcements') ? 'active' : '' ?>" href="<?= url('announcements') ?>">
                            <i class="fa-solid fa-bullhorn me-1"></i> Announcements
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-gs <?= str_contains($currentUri, '/complaints') ? 'active' : '' ?>" href="<?= url('complaints/submit') ?>">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> Report Grievance
                        </a>
                    </li>
                </ul>

                <!-- Auth Action Buttons / User Menu -->
                <div class="d-flex align-items-center gap-2">
                    <?php if ($isLoggedIn): ?>
                        <?php
                        $dashLink = match ($userRole) {
                            'admin'          => url('admin'),
                            'business_owner' => url('owner/dashboard'),
                            default          => url('account'),
                        };
                        ?>
                        <?php if ($userRole === 'admin'): ?>
                            <a href="<?= url('admin') ?>" class="btn btn-primary-gs d-flex align-items-center gap-1 shadow-sm px-3">
                                <i class="fa-solid fa-shield-halved"></i> Admin Panel
                            </a>
                        <?php endif; ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-gs dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-user-circle fs-5"></i>
                                <span><?= $userName ?></span>
                                <span class="badge bg-<?= ($userRole === 'admin') ? 'danger' : 'secondary' ?> text-capitalize"><?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                <?php if ($userRole === 'admin'): ?>
                                    <li>
                                        <a class="dropdown-item py-2 fw-semibold text-primary-gs" href="<?= url('admin') ?>">
                                            <i class="fa-solid fa-shield-halved me-2"></i> Admin Panel
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="<?= $dashLink ?>">
                                        <i class="fa-solid fa-gauge me-2 text-primary-gs"></i> Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= url('account') ?>">
                                        <i class="fa-solid fa-id-card me-2 text-muted"></i> My Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= url('account/change-password') ?>">
                                        <i class="fa-solid fa-key me-2 text-muted"></i> Change Password
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= url('complaints/track') ?>">
                                        <i class="fa-solid fa-clipboard-list me-2 text-muted"></i> My Complaints
                                    </a>
                                </li>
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
                        <form action="<?= url('logout') ?>" method="POST" class="m-0 p-0 d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" title="Logout" aria-label="Logout">
                                <i class="fa-solid fa-right-from-bracket"></i>
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="<?= url('login') ?>" class="btn btn-outline-gs">
                            <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                        </a>
                        <a href="<?= url('register') ?>" class="btn btn-primary-gs">
                            <i class="fa-solid fa-user-plus me-1"></i> Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Page Content Area -->
    <main id="main-content" role="main">
        <?php
        $flashMap = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
        foreach ($flashMap as $fKey => $bsClass):
            $fMsg = flash($fKey);
            if ($fMsg !== null && $fMsg !== ''):
        ?>
            <div class="container mt-3">
                <div class="alert alert-<?= $bsClass ?> alert-dismissible fade show" role="<?= $fKey === 'error' ? 'alert' : 'status' ?>">
                    <?= escape($fMsg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; endforeach; ?>
        <?= $content ?? '' ?>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row g-4 mb-4">
                <!-- Brand Column -->
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="<?= url('assets/images/logo.png') ?>" alt="GraamSetu Logo" style="height: 42px; width: 42px; object-fit: contain; border-radius: 8px; background: #fff; padding: 2px;">
                        <span class="fs-4 fw-bold text-white">Graam<span class="text-primary-gs">Setu</span></span>
                    </div>
                    <p class="small text-secondary-light">
                        GraamSetu is a modern civic-tech platform empowering rural citizens, local kirana merchants, skilled service providers, and Gram Panchayats with digital connectivity.
                    </p>
                    <div class="d-flex gap-3 mt-3 fs-5">
                        <a href="#" class="text-secondary-light"><i class="fa-brands fa-facebook"></i></a>
                        <a href="#" class="text-secondary-light"><i class="fa-brands fa-whatsapp"></i></a>
                        <a href="#" class="text-secondary-light"><i class="fa-brands fa-x-twitter"></i></a>
                        <a href="#" class="text-secondary-light"><i class="fa-brands fa-youtube"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><a href="<?= url('/') ?>">Home Portal</a></li>
                        <li><a href="<?= url('services') ?>">Find Services</a></li>
                        <li><a href="<?= url('businesses') ?>">Local Shops</a></li>
                        <li><a href="<?= url('announcements') ?>">Village Notices</a></li>
                        <li><a href="<?= url('complaints/submit') ?>">Report Grievance</a></li>
                    </ul>
                </div>

                <!-- Rural Ecosystem -->
                <div class="col-lg-3 col-md-6">
                    <h5>Rural Ecosystem</h5>
                    <ul class="list-unstyled small d-flex flex-column gap-2 text-secondary-light">
                        <li><i class="fa-solid fa-angle-right me-2 text-primary-gs"></i>Gram Panchayat Notices</li>
                        <li><i class="fa-solid fa-angle-right me-2 text-primary-gs"></i>Jan Seva Kendra (CSC)</li>
                        <li><i class="fa-solid fa-angle-right me-2 text-primary-gs"></i>Kirana & Agri Kendra</li>
                        <li><i class="fa-solid fa-angle-right me-2 text-primary-gs"></i>Electrician & Plumber</li>
                        <li><i class="fa-solid fa-angle-right me-2 text-primary-gs"></i>Tractor & Freight Haulage</li>
                    </ul>
                </div>

                <!-- Emergency Helplines -->
                <div class="col-lg-3 col-md-6">
                    <h5>Emergency Helplines</h5>
                    <div class="bg-dark p-3 rounded-3 border border-secondary small">
                        <div class="d-flex justify-content-between mb-2">
                            <span><i class="fa-solid fa-phone-volume text-warning me-2"></i>National Emergency:</span>
                            <strong class="text-white">112</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span><i class="fa-solid fa-truck-medical text-danger me-2"></i>Ambulance:</span>
                            <strong class="text-white">108</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span><i class="fa-solid fa-wheat-awn text-success me-2"></i>Kisan Call Center:</span>
                            <strong class="text-white">1800-180-1551</strong>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="border-secondary my-4">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-secondary-light">
                <p class="mb-2 mb-md-0">&copy; <?= date('Y') ?> GraamSetu. Built for Digital India & Rural Prosperity.</p>
                <div>
                    <a href="#" class="me-3 text-secondary-light">Privacy Policy</a>
                    <a href="#" class="me-3 text-secondary-light">Terms of Service</a>
                    <a href="<?= url('login') ?>" class="text-secondary-light">Portal Access</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Leaflet OpenStreetMap JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- GraamSetu Global JS -->
    <script src="<?= url('assets/js/main.js') ?>"></script>
    <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
