<?php
/**
 * GraamSetu — Auth Layout Template
 * Exact Design System: Bootstrap 5, Font Awesome, Plus Jakarta Sans, Custom Saffron/Forest Theme
 */

$safeTitle = htmlspecialchars($pageTitle ?? 'Portal Access | GraamSetu', ENT_QUOTES, 'UTF-8');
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

    <!-- GraamSetu Exact Custom Design System -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="bg-light">

    <!-- Top Simple Nav / Logo -->
    <header class="py-3 bg-white border-bottom shadow-sm">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="navbar-brand-logo d-flex align-items-center gap-2 text-decoration-none" href="<?= url('/') ?>">
                <img src="<?= url('assets/images/logo.png') ?>" alt="GraamSetu Logo" style="height: 48px; width: 48px; object-fit: contain; border-radius: 8px;">
                <div>
                    <div class="brand-text">Graam<span>Setu</span></div>
                    <span class="brand-tagline">Connecting Rural India</span>
                </div>
            </a>
            <a href="<?= url('/') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Home
            </a>
        </div>
    </header>

    <!-- Main Auth Card Container -->
    <main class="container py-5" role="main">
        <?php
        $flashMap = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
        foreach ($flashMap as $fKey => $bsClass):
            $fMsg = flash($fKey);
            if ($fMsg !== null && $fMsg !== ''):
        ?>
            <div class="alert alert-<?= $bsClass ?> alert-dismissible fade show mb-4" role="<?= $fKey === 'error' ? 'alert' : 'status' ?>">
                <?= escape($fMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; endforeach; ?>
        <?= $content ?? '' ?>
    </main>

    <!-- Minimal Clean Footer -->
    <footer class="py-4 bg-dark text-white-50 text-center small mt-auto border-top border-secondary">
        <div class="container">
            <p class="mb-1">&copy; <?= date('Y') ?> GraamSetu. Built for Digital India & Rural Prosperity.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="<?= url('/') ?>" class="text-white-50 text-decoration-none">Home Portal</a>
                <span>&bull;</span>
                <a href="<?= url('services') ?>" class="text-white-50 text-decoration-none">Services</a>
                <span>&bull;</span>
                <a href="<?= url('complaints/submit') ?>" class="text-white-50 text-decoration-none">Helpline & Grievance</a>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
