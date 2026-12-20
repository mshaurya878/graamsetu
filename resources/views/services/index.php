<?php
/**
 * Services Index View — GraamSetu
 * Available variables: $services, $pagination, $categories, $selectedCat
 */
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Public Services Directory</h1>
        <p class="section-subtitle">Verified village-level government utilities, welfare schemes, and public services</p>
      </div>
    </div>

    <!-- Category Filter Bar -->
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 2rem;">
      <a href="<?= url('services') ?>" class="btn btn--sm <?= empty($selectedCat) ? 'btn--primary' : 'btn--secondary' ?>">All Categories</a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= url('services?category=' . $c['id']) ?>" class="btn btn--sm <?= (!empty($selectedCat) && (int)$selectedCat === (int)$c['id']) ? 'btn--primary' : 'btn--secondary' ?>">
          <?= escape($c['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($services)): ?>
      <div class="grid grid--3">
        <?php foreach ($services as $srv): ?>
          <div class="card">
            <div class="card__body">
              <span class="badge badge--info" style="margin-bottom: 0.5rem;"><?= escape($srv['category_name']) ?></span>
              <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">
                <a href="<?= url('services/' . escape($srv['slug'])) ?>" style="text-decoration: none; color: inherit;">
                  <?= escape($srv['title']) ?>
                </a>
              </h3>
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
              <span style="font-size: 0.8rem; color: #1a6b3c; font-weight: 600;">Active Service</span>
              <a href="<?= url('services/' . escape($srv['slug'])) ?>" class="btn btn--sm btn--secondary">Details &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php
        $baseUrl = url('services' . (!empty($selectedCat) ? '?category=' . $selectedCat : ''));
        include APP_VIEWS . '/components/pagination.php';
      ?>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">🔍</div>
        <h3 class="empty-state__title">No Services Found</h3>
        <p class="empty-state__description">No services match the selected filter category.</p>
        <a href="<?= url('services') ?>" class="btn btn--secondary">Reset Filters</a>
      </div>
    <?php endif; ?>
  </div>
</section>
