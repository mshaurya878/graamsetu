<?php
/**
 * Admin Business Moderation View — GraamSetu
 * Available variables: $businesses, $pagination, $status
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Business Moderation Queue</h1>
    <p class="section-subtitle">Review, approve, or reject business listing submissions from local entrepreneurs</p>
  </div>
</div>

<!-- Moderation Filter Tabs -->
<div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
  <a href="<?= url('admin/businesses') ?>" class="btn btn--sm <?= empty($status) ? 'btn--primary' : 'btn--secondary' ?>">All Listings</a>
  <a href="<?= url('admin/businesses?status=pending') ?>" class="btn btn--sm <?= ($status === 'pending') ? 'btn--primary' : 'btn--secondary' ?>">Pending Review</a>
  <a href="<?= url('admin/businesses?status=approved') ?>" class="btn btn--sm <?= ($status === 'approved') ? 'btn--primary' : 'btn--secondary' ?>">Approved</a>
  <a href="<?= url('admin/businesses?status=rejected') ?>" class="btn btn--sm <?= ($status === 'rejected') ? 'btn--primary' : 'btn--secondary' ?>">Rejected</a>
  <a href="<?= url('admin/businesses?status=suspended') ?>" class="btn btn--sm <?= ($status === 'suspended') ? 'btn--primary' : 'btn--secondary' ?>">Suspended</a>
</div>

<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>Business Name</th>
        <th>Owner ID</th>
        <th>Category</th>
        <th>Locality / Phone</th>
        <th>Moderation Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($businesses)): ?>
        <?php foreach ($businesses as $b): ?>
          <tr>
            <td>
              <strong><?= escape($b['business_name']) ?></strong>
              <div style="font-size: 0.8rem; color: #718096;"><?= escape($b['slug']) ?></div>
              <?php if (!empty($b['rejection_reason'])): ?>
                <div style="font-size: 0.8rem; color: #dc2626; margin-top: 0.25rem;">
                  Rejection note: <?= escape($b['rejection_reason']) ?>
                </div>
              <?php endif; ?>
            </td>
            <td>User #<?= (int)$b['owner_user_id'] ?></td>
            <td><?= escape($b['category_name'] ?? 'General') ?></td>
            <td>
              <div>📍 <?= escape($b['locality'] ?? '—') ?></div>
              <small style="color: #718096;"><?= escape($b['contact_phone'] ?? '—') ?></small>
            </td>
            <td>
              <span class="badge badge--<?= escape($b['moderation_status']) ?>">
                <?= escape($b['moderation_status']) ?>
              </span>
            </td>
            <td>
              <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                <?php if ($b['moderation_status'] !== 'approved'): ?>
                  <form action="<?= url('admin/businesses/' . $b['id'] . '/approve') ?>" method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--sm btn--primary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">Approve</button>
                  </form>
                <?php endif; ?>

                <?php if ($b['moderation_status'] === 'pending'): ?>
                  <button type="button" class="btn btn--sm btn--danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick="document.getElementById('reject-form-<?= $b['id'] ?>').style.display='block'">Reject</button>
                <?php endif; ?>

                <?php if ($b['moderation_status'] === 'approved'): ?>
                  <form action="<?= url('admin/businesses/' . $b['id'] . '/suspend') ?>" method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--sm btn--ghost" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: #dc2626;">Suspend</button>
                  </form>
                <?php endif; ?>
              </div>

              <!-- Rejection Reason Modal/Inline Form -->
              <div id="reject-form-<?= $b['id'] ?>" style="display: none; margin-top: 0.5rem; background: #fff5f5; border: 1px solid #fecaca; padding: 0.5rem; border-radius: 4px;">
                <form action="<?= url('admin/businesses/' . $b['id'] . '/reject') ?>" method="POST">
                  <?= csrf_field() ?>
                  <input type="text" name="rejection_reason" class="form-control" style="font-size: 0.8rem; margin-bottom: 0.35rem;" placeholder="Reason for rejection..." required>
                  <div style="display: flex; gap: 0.25rem;">
                    <button type="submit" class="btn btn--sm btn--danger" style="font-size: 0.75rem;">Confirm Reject</button>
                    <button type="button" class="btn btn--sm btn--ghost" style="font-size: 0.75rem;" onclick="this.parentElement.parentElement.parentElement.style.display='none'">Cancel</button>
                  </div>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" style="text-align: center; color: #718096; padding: 2rem;">No business listings found matching criteria.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/businesses?status=' . urlencode($status));
  include APP_VIEWS . '/components/pagination.php';
?>
