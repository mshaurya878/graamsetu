<?php
/**
 * Service Detail View — GraamSetu
 * Available variables: $service
 */
?>
<section class="section">
  <div class="container" style="max-width: 800px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('services') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Services</a>
    </div>

    <div class="card" style="padding: 2.5rem;">
      <div style="display: flex; gap: 0.75rem; align-items: center; margin-bottom: 1rem;">
        <span class="badge badge--info"><?= escape($service['category_name']) ?></span>
        <span class="badge badge--success">Verified Public Service</span>
      </div>

      <h1 style="font-size: 2rem; font-weight: 800; color: #1a1a1a; margin-bottom: 1.5rem;">
        <?= escape($service['title']) ?>
      </h1>

      <div style="font-size: 1.05rem; line-height: 1.7; color: #2d3748; margin-bottom: 2rem;">
        <?= nl2br(escape($service['description'] ?? '')) ?>
      </div>

      <?php if (!empty($service['contact_info'])): ?>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem; margin-bottom: 2rem;">
          <h3 style="font-size: 0.95rem; font-weight: 700; color: #1a1a1a; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.04em;">Contact & Access Information</h3>
          <p style="margin: 0; color: #4a5568; font-size: 0.95rem;">
            <?= escape($service['contact_info']) ?>
          </p>
        </div>
      <?php endif; ?>

      <!-- Service Need Verification & Confirmation Box -->
      <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 1.5rem; margin-bottom: 2rem;">
        <h3 style="font-size: 1.05rem; font-weight: 700; color: #1a1a1a; margin-bottom: 0.5rem;">
          Request This Service
        </h3>

        <?php if (!is_logged_in()): ?>
          <p style="margin-bottom: 1rem; color: #4a5568; font-size: 0.92rem;">
            To request this service, please sign in first and verify that you genuinely need it.
          </p>
          <a href="<?= url('login') ?>" class="btn btn--primary">Sign In to Verify &amp; Request Service</a>
        <?php elseif (!empty($confirmedRequest)): ?>
          <div class="alert alert--success" role="status" style="margin-bottom: 1rem;">
            <strong>Service Confirmed!</strong> Reference: <code><?= escape($confirmedRequest['reference']) ?></code>
            <div style="font-size: 0.85rem; margin-top: 0.35rem;">
              Confirmed on <?= escape($confirmedRequest['confirmed_at']) ?> — Reason: <?= escape($confirmedRequest['reason']) ?>
            </div>
          </div>
          <button type="button" class="btn btn--primary" disabled aria-disabled="true">
            &#10003; Service Request Confirmed
          </button>
        <?php elseif (!empty($verifiedNeed)): ?>
          <div class="alert alert--success" role="status" style="margin-bottom: 1rem;">
            <strong>Need Verified:</strong> <?= escape($verifiedNeed['reason']) ?>
          </div>
          <p style="margin-bottom: 1rem; color: #2d3748; font-size: 0.92rem;">
            Your need has been verified. Click the confirmation button below to confirm your service request.
          </p>
          <form action="<?= url('services/' . urlencode($service['slug']) . '/confirm') ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--primary btn--lg">
              Confirm Service Request
            </button>
          </form>
        <?php else: ?>
          <p style="margin-bottom: 1rem; color: #4a5568; font-size: 0.92rem;">
            First verify that you actually need this service. Once verified, the confirmation button will appear on your screen.
          </p>
          <form action="<?= url('services/' . urlencode($service['slug']) . '/verify') ?>" method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="form-group" style="margin-bottom: 1rem;">
              <label style="display: flex; align-items: flex-start; gap: 0.5rem; font-weight: 600; cursor: pointer;">
                <input type="checkbox" name="confirm_need" value="1" <?= (($old['confirm_need'] ?? '') === '1') ? 'checked' : '' ?> required>
                <span>I verify that I actually need this service (<?= escape($service['title']) ?>)</span>
              </label>
              <?php if (!empty($errors['confirm_need'])): ?>
                <div class="form-error"><?= escape($errors['confirm_need']) ?></div>
              <?php endif; ?>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
              <label for="need_reason" class="form-label form-label--required">Briefly describe why you need this service</label>
              <textarea
                id="need_reason"
                name="need_reason"
                class="form-control <?= !empty($errors['need_reason']) ? 'form-control--error' : '' ?>"
                rows="3"
                placeholder="Explain your requirement (minimum 10 characters)..."
                required
              ><?= escape($old['need_reason'] ?? '') ?></textarea>
              <?php if (!empty($errors['need_reason'])): ?>
                <div class="form-error"><?= escape($errors['need_reason']) ?></div>
              <?php endif; ?>
            </div>

            <button type="submit" class="btn btn--secondary">Verify My Need</button>
          </form>
        <?php endif; ?>
      </div>

      <div style="display: flex; gap: 1rem; border-top: 1px solid #e2e8f0; padding-top: 1.5rem;">
        <a href="<?= url('complaints/submit') ?>" class="btn btn--secondary">Report Issue with this Service</a>
        <a href="<?= url('categories/' . escape($service['category_slug'])) ?>" class="btn btn--ghost">More in <?= escape($service['category_name']) ?> &rarr;</a>
      </div>
    </div>
  </div>
</section>
