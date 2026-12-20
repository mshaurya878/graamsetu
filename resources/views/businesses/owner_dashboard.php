<?php
/**
 * Business Owner Dashboard View — GraamSetu
 * Available variables: $listings, $statusCounts
 */
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">My Business Listings</h1>
        <p class="section-subtitle">Manage your registered enterprise profiles and check moderation review status</p>
      </div>
      <a href="<?= url('owner/listings/create') ?>" class="btn btn--primary">+ Add New Business</a>
    </div>

    <!-- Status Overview Cards -->
    <div class="grid grid--4" style="margin-bottom: 2rem;">
      <div class="card card--stat">
        <div class="stat-number"><?= (int)($statusCounts['approved'] ?? 0) ?></div>
        <div class="stat-label">Live / Approved</div>
      </div>
      <div class="card card--stat" style="border-left-color: #f59e0b;">
        <div class="stat-number" style="color: #f59e0b;"><?= (int)($statusCounts['pending'] ?? 0) ?></div>
        <div class="stat-label">Pending Review</div>
      </div>
      <div class="card card--stat" style="border-left-color: #ef4444;">
        <div class="stat-number" style="color: #ef4444;"><?= (int)($statusCounts['rejected'] ?? 0) ?></div>
        <div class="stat-label">Rejected</div>
      </div>
      <div class="card card--stat" style="border-left-color: #6b7280;">
        <div class="stat-number" style="color: #6b7280;"><?= (int)($statusCounts['suspended'] ?? 0) ?></div>
        <div class="stat-label">Suspended</div>
      </div>
    </div>

    <?php if (!empty($listings)): ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Business Name</th>
              <th>Category</th>
              <th>Locality</th>
              <th>Status</th>
              <th>Submission Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $b): ?>
              <tr>
                <td>
                  <strong><?= escape($b['business_name']) ?></strong>
                  <?php if (!empty($b['rejection_reason']) && $b['moderation_status'] === 'rejected'): ?>
                    <div style="font-size: 0.8rem; color: #dc2626; margin-top: 0.25rem;">
                      ⚠️ Rejection Reason: <?= escape($b['rejection_reason']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td><?= escape($b['category_name'] ?? 'General') ?></td>
                <td><?= escape($b['locality'] ?? '—') ?></td>
                <td>
                  <span class="badge badge--<?= escape($b['moderation_status']) ?>">
                    <?= escape($b['moderation_status']) ?>
                  </span>
                </td>
                <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
                <td>
                  <a href="<?= url('owner/listings/' . $b['id'] . '/edit') ?>" class="btn btn--sm btn--secondary">Edit</a>
                  <?php if ($b['moderation_status'] === 'approved'): ?>
                    <a href="<?= url('businesses/' . escape($b['slug'])) ?>" class="btn btn--sm btn--ghost" target="_blank">View Live</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">🏬</div>
        <h3 class="empty-state__title">No Listings Registered Yet</h3>
        <p class="empty-state__description">You have not registered any village enterprise profiles under your account.</p>
        <a href="<?= url('owner/listings/create') ?>" class="btn btn--primary">Register Your First Business</a>
      </div>
    <?php endif; ?>
  </div>
</section>
