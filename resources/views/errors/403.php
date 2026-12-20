<?php
/**
 * 403 Forbidden View — GraamSetu
 */
?>
<section class="section">
  <div class="container" style="text-align: center; padding: 4rem 1.25rem;">
    <div style="font-size: 4rem; color: #dc2626; margin-bottom: 1rem;">🔒</div>
    <h1 style="font-size: 2.5rem; font-weight: 800; color: #1a1a1a; margin-bottom: 1rem;">403 — Access Denied</h1>
    <p style="font-size: 1.1rem; color: #4a5568; max-width: 540px; margin: 0 auto 2rem auto; line-height: 1.6;">
      You do not possess the required role permissions to access this administrative resource or private record.
    </p>
    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
      <a href="<?= url('/') ?>" class="btn btn--primary">Return to Homepage</a>
      <a href="<?= url('logout') ?>" class="btn btn--secondary">Log Out & Sign In</a>
      <a href="<?= url('account') ?>" class="btn btn--ghost" style="border: 1px solid #cbd5e1;">Go to Citizen Profile</a>
    </div>
  </div>
</section>
