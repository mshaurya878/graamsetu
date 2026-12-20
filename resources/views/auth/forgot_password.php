<?php
/**
 * Forgot Password View — GraamSetu
 * Available variables: $error, $success, $old, $csrf_token
 */
?>
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-header">
      <h1 class="auth-title">Password Recovery</h1>
      <p class="auth-subtitle">Enter your registered email address or username to reset your password</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert--error" role="alert">
        <?= escape($error) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($sent)): ?>
      <div class="alert alert--info" role="alert">
        If an active account exists for that email or username, password reset instructions (valid for 15 minutes) have been sent to the registered email address.
      </div>
    <?php endif; ?>

    <form action="<?= url('forgot-password') ?>" method="POST" class="auth-form" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="email" class="form-label form-label--required">Email Address or Username</label>
        <input 
          type="text" 
          id="email" 
          name="email" 
          class="form-control" 
          placeholder="e.g. mishrashaurya556@gmail.com or shaurya_mishra"
          value="<?= escape($old['email'] ?? '') ?>" 
          required 
          autocomplete="username"
          autofocus
        >
      </div>

      <div class="form-group" style="margin-top: 1.5rem;">
        <button type="submit" class="btn btn--primary btn--full btn--lg">Generate Reset Token</button>
      </div>
    </form>

    <div class="auth-footer">
      Remembered credentials? <a href="<?= url('login') ?>">Back to Sign In</a>
    </div>
  </div>
</div>
