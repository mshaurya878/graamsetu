<?php
/**
 * Change Password View — GraamSetu
 * Available variables: $errors
 */
?>
<section class="section">
  <div class="container" style="max-width: 600px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('account') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Profile</a>
    </div>

    <div class="card" style="padding: 2.25rem;">
      <h1 class="section-title" style="margin-bottom: 0.5rem;">Change Account Password</h1>
      <p class="section-subtitle" style="margin-bottom: 2rem;">Ensure your new password contains at least 10 characters.</p>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert--error" role="alert">
          <?= escape($errors['general']) ?>
        </div>
      <?php endif; ?>

      <form action="<?= url('account/change-password') ?>" method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="current_password" class="form-label form-label--required">Current Password</label>
          <input 
            type="password" 
            id="current_password" 
            name="current_password" 
            class="form-control <?= !empty($errors['current_password']) ? 'form-control--error' : '' ?>" 
            required 
            autocomplete="current-password"
          >
          <?php if (!empty($errors['current_password'])): ?>
            <div class="form-error"><?= escape($errors['current_password']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="new_password" class="form-label form-label--required">New Password</label>
          <input 
            type="password" 
            id="new_password" 
            name="new_password" 
            class="form-control <?= !empty($errors['new_password']) ? 'form-control--error' : '' ?>" 
            required 
            autocomplete="new-password"
          >
          <div class="form-help">Minimum 10 characters.</div>
          <?php if (!empty($errors['new_password'])): ?>
            <div class="form-error"><?= escape($errors['new_password']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="confirm_password" class="form-label form-label--required">Confirm New Password</label>
          <input 
            type="password" 
            id="confirm_password" 
            name="confirm_password" 
            class="form-control <?= !empty($errors['confirm_password']) ? 'form-control--error' : '' ?>" 
            required 
            autocomplete="new-password"
          >
          <?php if (!empty($errors['confirm_password'])): ?>
            <div class="form-error"><?= escape($errors['confirm_password']) ?></div>
          <?php endif; ?>
        </div>

        <div style="margin-top: 2rem;">
          <button type="submit" class="btn btn--primary btn--lg">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</section>
