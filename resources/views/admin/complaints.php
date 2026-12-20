<?php
/**
 * Admin Complaints Management View — GraamSetu
 * Available variables: $complaints, $pagination, $status
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Civic Grievance & Complaint Oversight</h1>
    <p class="section-subtitle">Review resident submissions, assign action items, and record verified status updates</p>
  </div>
</div>

<!-- Status Filters -->
<div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
  <a href="<?= url('admin/complaints') ?>" class="btn btn--sm <?= empty($status) ? 'btn--primary' : 'btn--secondary' ?>">All Grievances</a>
  <a href="<?= url('admin/complaints?status=submitted') ?>" class="btn btn--sm <?= ($status === 'submitted') ? 'btn--primary' : 'btn--secondary' ?>">Submitted</a>
  <a href="<?= url('admin/complaints?status=under_review') ?>" class="btn btn--sm <?= ($status === 'under_review') ? 'btn--primary' : 'btn--secondary' ?>">Under Review</a>
  <a href="<?= url('admin/complaints?status=in_progress') ?>" class="btn btn--sm <?= ($status === 'in_progress') ? 'btn--primary' : 'btn--secondary' ?>">In Progress</a>
  <a href="<?= url('admin/complaints?status=resolved') ?>" class="btn btn--sm <?= ($status === 'resolved') ? 'btn--primary' : 'btn--secondary' ?>">Resolved</a>
  <a href="<?= url('admin/complaints?status=rejected') ?>" class="btn btn--sm <?= ($status === 'rejected') ? 'btn--primary' : 'btn--secondary' ?>">Rejected</a>
</div>

<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>Reference #</th>
        <th>Category</th>
        <th>Subject</th>
        <th>Submitted By</th>
        <th>Priority</th>
        <th>Status</th>
        <th>Date</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($complaints)): ?>
        <?php foreach ($complaints as $c): ?>
          <tr>
            <td><code style="color: #1a6b3c; font-weight: 700;"><?= escape($c['reference_number']) ?></code></td>
            <td><?= escape($c['complaint_type']) ?></td>
            <td><strong><?= escape(mb_strimwidth($c['subject'], 0, 36, '...')) ?></strong></td>
            <td><?= escape($c['submitted_by_name'] ?? ('User #' . $c['submitted_by'])) ?></td>
            <td>
              <span class="badge badge--<?= ($c['priority'] === 'urgent' || $c['priority'] === 'high') ? 'danger' : 'neutral' ?>">
                <?= ucfirst(escape($c['priority'])) ?>
              </span>
            </td>
            <td>
              <span class="badge badge--<?= escape($c['status']) ?>">
                <?= escape($c['status']) ?>
              </span>
            </td>
            <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
            <td>
              <a href="<?= url('admin/complaints/' . $c['id']) ?>" class="btn btn--sm btn--secondary">Examine &rarr;</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="8" style="text-align: center; color: #718096; padding: 2rem;">No grievance records match the filter criteria.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/complaints?status=' . urlencode($status));
  include APP_VIEWS . '/components/pagination.php';
?>
