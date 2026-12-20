<?php
/**
 * Admin Dashboard View — GraamSetu
 * Exact Design System: Stat Cards, Font Awesome, Bootstrap 5 Tables.
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Administrative Command Dashboard</h2>
        <p class="text-muted small mb-0">Real-time civic intelligence, moderation queues, and governance analytics</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/announcements/create') ?>" class="btn btn-primary-gs btn-sm">
            <i class="fa-solid fa-plus me-1"></i> New Notice
        </a>
        <a href="<?= url('admin/businesses') ?>" class="btn btn-outline-gs btn-sm">
            <i class="fa-solid fa-list-check me-1"></i> Moderation Queue
        </a>
    </div>
</div>

<!-- Primary Real-Time Metric Counters -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-value"><?= (int)$totalUsers ?></div>
                <div class="stat-label">Registered Citizens</div>
                <small class="text-muted"><?= (int)($userCounts['active'] ?? 0) ?> active · <?= (int)($userCounts['suspended'] ?? 0) ?> suspended</small>
            </div>
            <div class="stat-icon bg-primary-subtle text-primary-gs">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-value text-warning"><?= (int)($businessCounts['pending'] ?? 0) ?></div>
                <div class="stat-label">Pending Listings</div>
                <small class="text-muted"><?= (int)($businessCounts['approved'] ?? 0) ?> approved & live</small>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning">
                <i class="fa-solid fa-store"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-value text-danger"><?= (int)(($complaintCounts['submitted'] ?? 0) + ($complaintCounts['under_review'] ?? 0) + ($complaintCounts['in_progress'] ?? 0)) ?></div>
                <div class="stat-label">Open Grievances</div>
                <small class="text-muted"><?= (int)($complaintCounts['resolved'] ?? 0) ?> resolved to date</small>
            </div>
            <div class="stat-icon bg-danger-subtle text-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-value text-success"><?= count($announcements) ?></div>
                <div class="stat-label">Recent Notices</div>
                <small class="text-muted">Public alerts & schemes</small>
            </div>
            <div class="stat-icon bg-success-subtle text-success">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Pending Business Listings Queue -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-shop text-primary-gs me-2"></i>Pending Business Approvals</h6>
                <a href="<?= url('admin/businesses') ?>" class="text-primary-gs small text-decoration-none fw-semibold">View All &rarr;</a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentPendingBiz)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Business</th>
                                    <th>Category</th>
                                    <th>Locality</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentPendingBiz as $b): ?>
                                    <tr>
                                        <td><strong><?= escape($b['business_name']) ?></strong></td>
                                        <td><span class="badge bg-light text-dark"><?= escape($b['category_name'] ?? 'General') ?></span></td>
                                        <td><?= escape($b['locality'] ?? '—') ?></td>
                                        <td class="text-end">
                                            <form action="<?= url('admin/businesses/' . $b['id'] . '/approve') ?>" method="POST" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-success py-1 px-2 fs-7">
                                                    <i class="fa-solid fa-check me-1"></i> Approve
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted small">
                        <i class="fa-solid fa-check-circle text-success fs-3 mb-2 d-block"></i>
                        No pending business submissions awaiting review.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Grievance Submissions -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-circle-exclamation text-danger me-2"></i>Recent Civic Grievances</h6>
                <a href="<?= url('admin/complaints') ?>" class="text-primary-gs small text-decoration-none fw-semibold">View All &rarr;</a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentComplaints)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Ref #</th>
                                    <th>Subject</th>
                                    <th>Priority</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentComplaints as $c): ?>
                                    <tr>
                                        <td><code><?= escape($c['reference_number']) ?></code></td>
                                        <td><?= escape(substr($c['subject'], 0, 32)) ?>...</td>
                                        <td>
                                            <?php
                                            $badgeClass = match ($c['priority'] ?? 'medium') {
                                                'urgent', 'high' => 'bg-danger',
                                                'low'            => 'bg-secondary',
                                                default          => 'bg-warning text-dark',
                                            };
                                            ?>
                                            <span class="badge <?= $badgeClass ?> text-uppercase"><?= escape($c['priority'] ?? 'medium') ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= url('admin/complaints/' . $c['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2 fs-7">
                                                Review
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted small">
                        <i class="fa-solid fa-inbox text-muted fs-3 mb-2 d-block"></i>
                        No civic complaints recorded yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
