<?php
/**
 * Business Detail View — GraamSetu
 * Available variables: $business
 */
?>
<section class="section">
  <div class="container" style="max-width: 820px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('businesses') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Business Directory</a>
    </div>

    <div class="card" style="padding: 2.5rem;">
      <div style="display: flex; gap: 0.75rem; align-items: center; margin-bottom: 1rem;">
        <span class="badge badge--success"><?= escape($business['category_name'] ?? 'Local Business') ?></span>
        <span class="badge badge--approved">Verified & Approved</span>
      </div>

      <h1 style="font-size: 2.25rem; font-weight: 800; color: #1a1a1a; margin-bottom: 0.5rem;">
        <?= escape($business['business_name']) ?>
      </h1>

      <?php if (!empty($business['locality'])): ?>
        <p style="font-size: 1rem; color: #718096; margin-bottom: 1.5rem;">
          📍 Located in: <strong><?= escape($business['locality']) ?></strong>
        </p>
      <?php endif; ?>

      <div style="font-size: 1.05rem; line-height: 1.7; color: #2d3748; margin-bottom: 2rem;">
        <?= nl2br(escape($business['description'] ?? 'No detailed description provided.')) ?>
      </div>

      <!-- Contact Card -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem;">
        <h3 style="font-size: 0.95rem; font-weight: 700; color: #1a1a1a; margin-bottom: 1rem; text-transform: uppercase; letter-spacing: 0.04em;">Contact & Location Details</h3>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
          <?php if (!empty($business['contact_phone'])): ?>
            <div>
              <span style="font-size: 0.8rem; color: #718096; display: block;">Phone Number:</span>
              <a href="tel:<?= escape($business['contact_phone']) ?>" style="font-size: 1rem; font-weight: 700; color: #1a6b3c; text-decoration: none;">
                📞 <?= escape($business['contact_phone']) ?>
              </a>
            </div>
          <?php endif; ?>

          <?php if (!empty($business['contact_email'])): ?>
            <div>
              <span style="font-size: 0.8rem; color: #718096; display: block;">Email:</span>
              <a href="mailto:<?= escape($business['contact_email']) ?>" style="font-size: 0.95rem; color: #1a1a1a; text-decoration: none;">
                ✉️ <?= escape($business['contact_email']) ?>
              </a>
            </div>
          <?php endif; ?>

          <?php if (!empty($business['address'])): ?>
            <div style="grid-column: span 2;">
              <span style="font-size: 0.8rem; color: #718096; display: block;">Physical Address:</span>
              <span style="font-size: 0.95rem; color: #2d3748;">
                🏠 <?= escape($business['address']) ?>
              </span>
            </div>
          <?php endif; ?>

          <?php if (!empty($business['website'])): ?>
            <div style="grid-column: span 2;">
              <span style="font-size: 0.8rem; color: #718096; display: block;">Website / Catalog:</span>
              <a href="<?= escape($business['website']) ?>" target="_blank" rel="noopener noreferrer" style="font-size: 0.95rem; color: #1a6b3c;">
                🌐 <?= escape($business['website']) ?> &rarr;
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div style="display: flex; gap: 1rem; border-top: 1px solid #e2e8f0; padding-top: 1.5rem;">
        <a href="<?= url('businesses') ?>" class="btn btn--secondary">&larr; Back to Directory</a>
        <?php if (!empty($business['contact_phone'])): ?>
          <a href="tel:<?= escape($business['contact_phone']) ?>" class="btn btn--primary">Call Business</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
