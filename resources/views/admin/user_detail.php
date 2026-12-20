<?php
/**
 * Admin User Detail & Privilege Control View — GraamSetu
 * Available variables: $user, $roles
 */
?>
<div style="margin-bottom: 1.5rem;">
  <a href="<?= url('admin/users') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Users Directory</a>
</div>

<div class="card" style="padding: 2.25rem; max-width: 760px;">
  <h1 class="section-title" style="margin-bottom: 0.5rem;">User Account: <?= escape($user['username']) ?></h1>
  <p class="section-subtitle" style="margin-bottom: 2rem;">Registered ID: #<?= (int)$user['id'] ?> · Public ID: <?= escape($user['public_id']) ?></p>

  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; background: #f8fafc; padding: 1.25rem; border-radius: 8px; margin-bottom: 2rem; font-size: 0.95rem;">
    <div><span style="color: #718096;">Full Name:</span> <strong><?= escape($user['full_name']) ?></strong></div>
    <div><span style="color: #718096;">Email Address:</span> <strong><?= escape($user['email']) ?></strong></div>
    <div><span style="color: #718096;">Phone:</span> <strong><?= escape($user['phone'] ?? '—') ?></strong></div>
    <div><span style="color: #718096;">Registration Date:</span> <strong><?= date('M d, Y · H:i', strtotime($user['created_at'])) ?></strong></div>
    <div><span style="color: #718096;">Last Login:</span> <strong><?= !empty($user['last_login_at']) ? date('M d, Y · H:i', strtotime($user['last_login_at'])) : 'Never' ?></strong></div>
    <div>
      <span style="color: #718096;">Current Status:</span> 
      <span class="badge badge--<?= escape($user['status']) ?>"><?= escape($user['status']) ?></span>
    </div>
  </div>

  <div class="grid grid--2" style="gap: 2rem; margin-top: 1.5rem;">
    <!-- Update Status Form -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem;">
      <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem;">Update Account Status</h3>
      <form action="<?= url('admin/users/' . $user['id'] . '/status') ?>" method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <select name="status" class="form-control">
            <option value="active" <?= ($user['status'] === 'active') ? 'selected' : '' ?>>active</option>
            <option value="pending" <?= ($user['status'] === 'pending') ? 'selected' : '' ?>>pending</option>
            <option value="suspended" <?= ($user['status'] === 'suspended') ? 'selected' : '' ?>>suspended</option>
            <option value="disabled" <?= ($user['status'] === 'disabled') ? 'selected' : '' ?>>disabled</option>
          </select>
        </div>
        <button type="submit" class="btn btn--sm btn--primary">Save Status</button>
      </form>
    </div>

    <!-- Assign Role Form -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem;">
      <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem;">Assign Role Privilege</h3>
      <div style="margin-bottom: 0.75rem;">
        <span style="font-size: 0.85rem; color: #718096;">Current Roles:</span>
        <?php foreach ($roles as $r): ?>
          <span class="badge badge--success"><?= escape($r) ?></span>
        <?php endforeach; ?>
      </div>
      <form action="<?= url('admin/users/' . $user['id'] . '/role') ?>" method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <select name="role" class="form-control">
            <option value="citizen">citizen</option>
            <option value="business_owner">business_owner</option>
            <option value="admin">admin</option>
          </select>
        </div>
        <button type="submit" class="btn btn--sm btn--secondary">Grant Role</button>
      </form>
    </div>
  </div>
</div>
