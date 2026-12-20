<?php
/**
 * Category Detail View — GraamSetu
 * Available variables: $category, $services
 */
?>
<section class="section">
  <div class="container">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('categories') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; All Categories</a>
    </div>

    <div class="section-header">
      <div>
        <h1 class="section-title"><?= escape($category['name']) ?> Services</h1>
        <p class="section-subtitle"><?= escape($category['description'] ?? 'Directory of services in this category.') ?></p>
      </div>
    </div>

    <?php if (!empty($services)): ?>
      <div class="grid grid--3">
        <?php foreach ($services as $srv): ?>
          <div class="card">
            <div class="card__body">
              <h2 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">
                <a href="<?= url('services/' . escape($srv['slug'])) ?>" style="text-decoration: none; color: inherit;">
                  <?= escape($srv['title']) ?>
                </a>
              </h2>
              <p style="font-size: 0.9rem; color: #4a5568; line-height: 1.5; margin-bottom: 1rem;">
                <?= escape(mb_strimwidth($srv['description'] ?? '', 0, 120, '...')) ?>
              </p>
              <?php if (!empty($srv['contact_info'])): ?>
                <div style="font-size: 0.825rem; color: #718096; background: #f8fafc; padding: 0.5rem; border-radius: 4px;">
                  ℹ️ <?= escape($srv['contact_info']) ?>
                </div>
              <?php endif; ?>
            </div>
            <div class="card__footer">
              <span class="badge badge--success">Active</span>
              <a href="<?= url('services/' . escape($srv['slug'])) ?>" class="btn btn--sm btn--secondary">Details &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">📂</div>
        <h3 class="empty-state__title">No Services in this Category</h3>
        <p class="empty-state__description">Services under this category are currently being curated by village administration.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
