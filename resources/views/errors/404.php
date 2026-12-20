<?php
/**
 * 404 Not Found View — GraamSetu
 */
?>
<section class="section">
  <div class="container" style="text-align: center; padding: 4rem 1.25rem;">
    <div style="font-size: 4rem; color: #1a6b3c; margin-bottom: 1rem;">🧭</div>
    <h1 style="font-size: 2.5rem; font-weight: 800; color: #1a1a1a; margin-bottom: 1rem;">404 — Page Not Found</h1>
    <p style="font-size: 1.1rem; color: #4a5568; max-width: 540px; margin: 0 auto 2rem auto; line-height: 1.6;">
      The requested civic service, business profile, notice, or portal page does not exist or may have been relocated.
    </p>
    <div style="display: flex; gap: 1rem; justify-content: center;">
      <a href="<?= url('/') ?>" class="btn btn--primary">Return to Homepage</a>
      <a href="<?= url('services') ?>" class="btn btn--secondary">Browse Services</a>
    </div>
  </div>
</section>
