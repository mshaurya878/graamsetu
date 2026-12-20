<?php
/**
 * Account Profile View — GraamSetu
 * Available variables: $user, $roles, $errors
 */
?>
<section class="section">
  <div class="container" style="max-width: 760px;">
    <div class="section-header">
      <div>
        <h1 class="section-title">My Account Profile</h1>
        <p class="section-subtitle">Manage your personal information and account security settings</p>
      </div>
      <a href="<?= url('account/change-password') ?>" class="btn btn--secondary">Change Password</a>
    </div>

    <div class="card" style="padding: 2.25rem;">
      <form action="<?= url('account/update') ?>" method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label class="form-label">Username</label>
          <input type="text" class="form-control" value="<?= escape($user['username']) ?>" disabled>
          <div class="form-help">Username is unique and permanent to ensure audit integrity.</div>
        </div>

        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" class="form-control" value="<?= escape($user['email']) ?>" disabled>
        </div>

        <div class="form-group">
          <label class="form-label">Assigned Roles</label>
          <div style="display: flex; gap: 0.5rem; margin-top: 0.25rem;">
            <?php foreach ($roles as $r): ?>
              <span class="badge badge--success"><?= escape($r) ?></span>
            <?php endforeach; ?>
          </div>
        </div>

        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 1.5rem 0;">

        <div class="form-group">
          <label for="full_name" class="form-label form-label--required">Full Legal Name</label>
          <input 
            type="text" 
            id="full_name" 
            name="full_name" 
            class="form-control <?= !empty($errors['full_name']) ? 'form-control--error' : '' ?>" 
            value="<?= escape($user['full_name']) ?>" 
            required
          >
          <?php if (!empty($errors['full_name'])): ?>
            <div class="form-error"><?= escape($errors['full_name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="phone" class="form-label">Contact Phone</label>
          <input 
            type="tel" 
            id="phone" 
            name="phone" 
            class="form-control" 
            value="<?= escape($user['phone'] ?? '') ?>" 
            placeholder="Mobile number"
          >
        </div>

        <div style="margin-top: 2rem;">
          <button type="submit" class="btn btn--primary btn--lg">Update Profile Information</button>
        </div>
      </form>
    </div>
  </div>
</section>
