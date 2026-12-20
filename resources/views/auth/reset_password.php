<?php
/**
 * Reset Password View — GraamSetu
 * Available variables: $token, $error, $csrf_token
 */
?>
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-header">
      <h1 class="auth-title">Reset Your Password</h1>
      <p class="auth-subtitle">Choose a new, strong password for your account</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert--error" role="alert">
        <?= escape($error) ?>
      </div>
    <?php elseif (!empty($errors)): ?>
      <div class="alert alert--error" role="alert">
        <ul style="margin: 0; padding-left: 1.25rem;">
          <?php foreach ((array)$errors as $e): ?>
            <li><?= escape($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form action="<?= url('reset-password') ?>" method="POST" class="auth-form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= escape($token ?? '') ?>">

      <div class="form-group">
        <label for="password" class="form-label form-label--required">New Password</label>
        <div style="position: relative;">
          <input 
            type="password" 
            id="password" 
            name="password" 
            class="form-control" 
            style="padding-right: 40px;"
            required 
            autocomplete="new-password"
            autofocus
          >
          <button type="button" onclick="togglePasswordVisibility('password', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #64748b;" title="Show/Hide Password">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>
        <div class="form-help">Minimum 10 characters.</div>
      </div>

      <div class="form-group">
        <label for="confirm_password" class="form-label form-label--required">Confirm New Password</label>
        <div style="position: relative;">
          <input 
            type="password" 
            id="confirm_password" 
            name="confirm_password" 
            class="form-control" 
            style="padding-right: 40px;"
            required 
            autocomplete="new-password"
          >
          <button type="button" onclick="togglePasswordVisibility('confirm_password', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #64748b;" title="Show/Hide Password">
            <i class="fa-solid fa-eye"></i>
          </button>
        </div>
      </div>

      <div class="form-group" style="margin-top: 1.5rem;">
        <button type="submit" class="btn btn--primary btn--full btn--lg">Update Password</button>
      </div>
    </form>

    <div class="auth-footer">
      <a href="<?= url('login') ?>">Back to Sign In</a>
    </div>
  </div>
</div>

<script>
function togglePasswordVisibility(fieldId, btn) {
    const input = document.getElementById(fieldId);
    if (!input) return;
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}
</script>
