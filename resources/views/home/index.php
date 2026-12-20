<?php
/**
 * Homepage View — GraamSetu
 * Exact Design System with Hero, Quick Search, Notice Ticker, 4 Pillars, Interactive Map, and Featured Businesses.
 */
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?= url('assets/images/logo.png') ?>" alt="GraamSetu Official Emblem" style="height: 64px; width: 64px; object-fit: contain; border-radius: 12px; background: #fff; padding: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                    <div class="badge bg-primary-gs px-3 py-2 rounded-pill fw-bold" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-seedling me-1"></i> Digital India Civic-Tech Initiative
                    </div>
                </div>
                <h1 class="hero-title mb-3">Connecting Villages, Empowering Citizens & Local Commerce</h1>
                <p class="hero-subtitle mb-4">
                    GraamSetu bridges the gap between rural citizens, village merchants, skilled local service providers, and Panchayat administration through one unified digital ecosystem.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= url('services') ?>" class="btn btn-primary-gs btn-lg shadow-sm">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Explore Services & Shops
                    </a>
                    <a href="<?= url('register') ?>" class="btn btn-outline-light btn-lg">
                        <i class="fa-solid fa-store me-2"></i> Register Business / Skill
                    </a>
                </div>

                <!-- Quick Stats Row -->
                <div class="row g-3 text-center border-top border-secondary pt-4 mt-2">
                    <div class="col-6 col-sm-3">
                        <h3 class="fw-bold text-warning mb-0">150+</h3>
                        <small class="text-white-50">Rural Citizens</small>
                    </div>
                    <div class="col-6 col-sm-3">
                        <h3 class="fw-bold text-info mb-0"><?= count($recentBusinesses) > 0 ? count($recentBusinesses) : '12+' ?></h3>
                        <small class="text-white-50">Verified Shops</small>
                    </div>
                    <div class="col-6 col-sm-3">
                        <h3 class="fw-bold text-success mb-0"><?= count($categories) ?></h3>
                        <small class="text-white-50">Service Sectors</small>
                    </div>
                    <div class="col-6 col-sm-3">
                        <h3 class="fw-bold text-danger mb-0"><?= count($announcements) ?></h3>
                        <small class="text-white-50">Active Notices</small>
                    </div>
                </div>
            </div>
            
            <!-- Quick Search Card -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-lg rounded-4 p-4 text-dark bg-white">
                    <h4 class="fw-bold mb-3 text-dark d-flex align-items-center">
                        <i class="fa-solid fa-compass text-primary-gs me-2"></i> Find Local Services
                    </h4>
                    <form action="<?= url('search') ?>" method="GET">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">What service or shop do you need?</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
                                <input type="text" name="q" class="form-control form-control-gs border-start-0" placeholder="e.g. Healthcare, Solar, Ration, Seeds..." required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Category Filter</label>
                            <select name="type" class="form-select form-select-gs">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= escape($cat['slug']) ?>"><?= escape($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary-gs w-100 py-2 fs-6">
                            <i class="fa-solid fa-filter me-2"></i> Search Village Directory
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Village Announcements Ticker -->
<?php if (!empty($announcements)): ?>
<section class="bg-warning-subtle py-3 border-bottom border-warning">
    <div class="container">
        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-danger fs-6 px-3 py-2 text-uppercase d-flex align-items-center gap-1 shadow-sm">
                <i class="fa-solid fa-bullhorn"></i> Notice
            </span>
            <div class="overflow-hidden flex-grow-1">
                <div class="d-flex gap-4 fw-semibold text-dark flex-wrap">
                    <?php foreach ($announcements as $a): ?>
                        <span>
                            <strong class="text-primary-gs">[<?= escape($a['title']) ?>]</strong> 
                            <?= escape($a['summary'] ?? substr(strip_tags($a['content'] ?? ''), 0, 100)) ?>
                            <a href="<?= url('announcements/' . ($a['slug'] ?? '')) ?>" class="text-primary-gs text-decoration-none ms-1">Read more &rarr;</a>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 4 Core Pillars Section -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center max-w-700 mx-auto mb-5" style="max-width: 700px;">
            <span class="text-primary-gs fw-bold text-uppercase tracking-wider">Modular Platform Ecosystem</span>
            <h2 class="fw-bold text-dark mt-1">One Platform for the Entire Village</h2>
            <p class="text-muted">Designed specifically to connect every stakeholder in the rural community with dignity and convenience.</p>
        </div>

        <div class="row g-4">
            <!-- Citizen Pillar -->
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="icon-box icon-box-saffron">
                        <i class="fa-solid fa-user-group"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Rural Citizens</h4>
                    <p class="text-muted small mb-3">Access verified local shops, discover nearby public healthcare, track grievances and obtain official circulars.</p>
                    <a href="<?= url('complaints/submit') ?>" class="text-primary-gs fw-semibold small text-decoration-none">
                        Report Issue <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <!-- Merchant Pillar -->
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="icon-box icon-box-forest">
                        <i class="fa-solid fa-shop"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Local Merchants</h4>
                    <p class="text-muted small mb-3">Digitalize your Kirana, Agro or Medical store. List contact details, receive citizen inquiries and grow shop visibility.</p>
                    <a href="<?= url('register') ?>" class="text-secondary-gs fw-semibold small text-decoration-none">
                        Register Shop <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <!-- Public Services Pillar -->
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="icon-box icon-box-gold">
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Essential Utilities</h4>
                    <p class="text-muted small mb-3">Water supplies, electricity maintenance, solar grids, tractor haulage and transport logistics directory.</p>
                    <a href="<?= url('services') ?>" class="text-warning fw-semibold small text-decoration-none">
                        Browse Utilities <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <!-- Gram Panchayat / Admin Pillar -->
            <div class="col-md-6 col-lg-3">
                <div class="feature-card">
                    <div class="icon-box icon-box-saffron" style="background-color: rgba(15, 23, 42, 0.1); color: var(--gs-dark);">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Gram Panchayat</h4>
                    <p class="text-muted small mb-3">Administrative console to moderate businesses, broadcast urgent announcements and triage citizen complaints.</p>
                    <a href="<?= url('login') ?>" class="text-dark fw-semibold small text-decoration-none">
                        Admin Login <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Village Map Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center mb-4">
            <div class="col-md-8">
                <span class="text-secondary-gs fw-bold text-uppercase">Geographic Connectivity</span>
                <h2 class="fw-bold text-dark">Interactive Local Village Map</h2>
                <p class="text-muted mb-0">Discover verified merchants, public health sub-centers, and emergency services in your village.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="<?= url('services') ?>" class="btn btn-outline-gs">
                    <i class="fa-solid fa-expand me-1"></i> View All Services
                </a>
            </div>
        </div>

        <div id="villageMap"></div>
    </div>
</section>

<!-- Local Businesses Section -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="text-primary-gs fw-bold text-uppercase">Verified Local Listings</span>
                <h2 class="fw-bold text-dark">Local Businesses & Enterprises</h2>
            </div>
            <a href="<?= url('businesses') ?>" class="btn btn-link text-primary-gs fw-bold text-decoration-none">
                View All Businesses <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <?php if (!empty($recentBusinesses)): ?>
            <div class="row g-4">
                <?php foreach ($recentBusinesses as $m): ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                            <div class="bg-primary-gs p-3 text-white d-flex justify-content-between align-items-center">
                                <span class="badge bg-white text-dark"><?= escape($m['locality'] ?? 'Village Area') ?></span>
                                <span class="badge bg-success"><i class="fa-solid fa-shield-check me-1"></i> Verified</span>
                            </div>
                            <div class="card-body p-4">
                                <h5 class="fw-bold text-dark mb-2"><?= escape($m['business_name']) ?></h5>
                                <p class="text-muted small mb-2">
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i> <?= escape($m['address'] ?? 'Village Center') ?>
                                </p>
                                <p class="small text-secondary mb-3">
                                    <?= escape(substr($m['description'] ?? 'Local merchant providing services.', 0, 110)) ?>...
                                </p>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                    <span class="small fw-semibold text-dark">
                                        <i class="fa-solid fa-phone text-success me-1"></i> <?= escape($m['contact_phone'] ?? 'Contact Available') ?>
                                    </span>
                                    <a href="<?= url('businesses/' . ($m['slug'] ?? $m['id'])) ?>" class="btn btn-sm btn-outline-gs">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5 bg-light rounded-4 border">
                <i class="fa-solid fa-shop text-muted fs-1 mb-3"></i>
                <h5 class="fw-bold text-dark">No local businesses listed yet</h5>
                <p class="text-muted small">Are you a village merchant or entrepreneur? Register your business today!</p>
                <a href="<?= url('register') ?>" class="btn btn-primary-gs btn-sm">Register Business</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Leaflet Map Initialization Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof L !== 'undefined' && document.getElementById('villageMap')) {
        const map = L.map('villageMap').setView([23.2054, 77.0872], 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors | GraamSetu'
        }).addTo(map);

        const shopIcon = L.divIcon({
            className: 'custom-map-icon',
            html: '<div style="background-color:#E05A10; color:#fff; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; border:2px solid white; box-shadow:0 4px 8px rgba(0,0,0,0.3);"><i class="fa-solid fa-shop"></i></div>',
            iconSize: [36, 36]
        });

        const cscIcon = L.divIcon({
            className: 'custom-map-icon',
            html: '<div style="background-color:#055938; color:#fff; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; border:2px solid white; box-shadow:0 4px 8px rgba(0,0,0,0.3);"><i class="fa-solid fa-laptop-code"></i></div>',
            iconSize: [36, 36]
        });

        L.marker([23.2054, 77.0872], {icon: shopIcon}).addTo(map)
            .bindPopup('<strong>Gupta Kirana & General Store</strong><br>Main Market, Ward 2<br><em>Open 07:00 AM - 09:00 PM</em>');

        L.marker([23.2062, 77.0890], {icon: shopIcon}).addTo(map)
            .bindPopup('<strong>Kisan Agri Seeds & Pesticides</strong><br>Near Cooperative Bank<br><em>Certified Hybrid Seeds</em>');

        L.marker([23.2040, 77.0845], {icon: cscIcon}).addTo(map)
            .bindPopup('<strong>Gramin Jan Seva Kendra (CSC)</strong><br>Panchayat Bhawan Complex<br><em>Aadhaar & Land Records</em>');
    }
});
</script>
