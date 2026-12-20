<?php
/**
 * Admin Users Directory View — GraamSetu
 * Available variables: $users, $pagination, $status
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">User Account Administration</h1>
    <p class="section-subtitle">Manage registered citizen and business owner accounts, statuses, and role privileges</p>
  </div>
</div>

<!-- Filter Bar -->
<div class="card" style="padding: 1.25rem; margin-bottom: 2rem;">
  <form action="<?= url('admin/users') ?>" method="GET" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
    <div style="flex: 1 1 200px;">
      <select name="status" class="form-control" onchange="this.form.submit()">
        <option value="">All Account Statuses</option>
        <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>>Active Only</option>
        <option value="pending" <?= ($status === 'pending') ? 'selected' : '' ?>>Pending Verification</option>
        <option value="suspended" <?= ($status === 'suspended') ? 'selected' : '' ?>>Suspended</option>
        <option value="disabled" <?= ($status === 'disabled') ? 'selected' : '' ?>>Disabled</option>
      </select>
    </div>
    <?php if ($status !== ''): ?>
      <a href="<?= url('admin/users') ?>" class="btn btn--ghost btn--sm">Clear Filter</a>
    <?php endif; ?>
  </form>
</div>

<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>User ID</th>
        <th>Full Name</th>
        <th>Username</th>
        <th>Email Address</th>
        <th>Status</th>
        <th>Registered</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($users)): ?>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>#<?= (int)$u['id'] ?></td>
            <td><strong><?= escape($u['full_name']) ?></strong></td>
            <td><code><?= escape($u['username']) ?></code></td>
            <td><?= escape($u['email']) ?></td>
            <td>
              <?php if ($u['status'] === 'pending'): ?>
                <span class="badge badge--warning" style="background-color: #fef08a; color: #854d0e; border: 1px solid #fde047; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                  <i class="fa-solid fa-clock me-1"></i> Pending Approval
                </span>
              <?php elseif ($u['status'] === 'active'): ?>
                <span class="badge badge--success" style="background-color: #def7ec; color: #03543f; border: 1px solid #bcf0da; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                  <i class="fa-solid fa-circle-check me-1"></i> Active
                </span>
              <?php else: ?>
                <span class="badge badge--danger" style="background-color: #fde8e8; color: #9b1c1c; border: 1px solid #f8b4b4; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                  <i class="fa-solid fa-ban me-1"></i> <?= ucfirst(escape($u['status'])) ?>
                </span>
              <?php endif; ?>
            </td>
            <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
            <td>
              <div style="display: flex; gap: 0.35rem; align-items: center;">
                <?php if ($u['status'] === 'pending'): ?>
                  <form action="<?= url('admin/users/' . $u['id'] . '/approve') ?>" method="POST" style="display: inline; margin: 0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-success" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; border-radius: 5px; cursor: pointer;">
                      <i class="fa-solid fa-check me-1"></i> Approve
                    </button>
                  </form>
                <?php endif; ?>
                <a href="<?= url('admin/users/' . $u['id']) ?>" class="btn btn--sm btn--secondary" style="font-size: 0.75rem; padding: 0.25rem 0.55rem;">Manage</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align: center; color: #718096; padding: 2rem;">No user accounts found matching query.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/users?status=' . urlencode($status));
  include APP_VIEWS . '/components/pagination.php';
?>
