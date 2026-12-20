<?php
/**
 * 500 Internal Server Error View — GraamSetu
 */
?>
<section class="section">
  <div class="container" style="text-align: center; padding: 4rem 1.25rem;">
    <div style="font-size: 4rem; color: #dc2626; margin-bottom: 1rem;">⚠️</div>
    <h1 style="font-size: 2.5rem; font-weight: 800; color: #1a1a1a; margin-bottom: 1rem;">500 — Application Server Error</h1>
    <p style="font-size: 1.1rem; color: #4a5568; max-width: 540px; margin: 0 auto 2rem auto; line-height: 1.6;">
      An unexpected internal server error occurred while processing your request. The incident has been recorded in our secure diagnostic log.
    </p>
    <div style="display: flex; gap: 1rem; justify-content: center;">
      <a href="<?= url('/') ?>" class="btn btn--primary">Return to Homepage</a>
    </div>
  </div>
</section>
