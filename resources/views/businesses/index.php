<?php
/**
 * Business Directory View — GraamSetu
 * Available variables: $businesses, $pagination, $categories, $locality, $selectedCat
 */
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Local Business Directory</h1>
        <p class="section-subtitle">Verified village shops, service craftsmen, agricultural dealers, and micro-enterprises</p>
      </div>
      <a href="<?= url('owner/listings/create') ?>" class="btn btn--primary">Register Your Business</a>
    </div>

    <!-- Filters Bar -->
    <div class="card" style="padding: 1.25rem; margin-bottom: 2rem;">
      <form action="<?= url('businesses') ?>" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <div style="flex: 1 1 200px;">
          <input 
            type="text" 
            name="locality" 
            class="form-control" 
            placeholder="Filter by village/locality..." 
            value="<?= escape($locality) ?>"
          >
        </div>
        <div style="flex: 1 1 200px;">
          <select name="category" class="form-control">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= (!empty($selectedCat) && (int)$selectedCat === (int)$cat['id']) ? 'selected' : '' ?>>
                <?= escape($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn--secondary">Apply Filter</button>
        <?php if (!empty($locality) || !empty($selectedCat)): ?>
          <a href="<?= url('businesses') ?>" class="btn btn--ghost">Clear</a>
        <?php endif; ?>
      </form>
    </div>

    <?php if (!empty($businesses)): ?>
      <div class="grid grid--3">
        <?php foreach ($businesses as $b): ?>
          <div class="card">
            <div class="card__body">
              <span class="badge badge--success" style="margin-bottom: 0.5rem;"><?= escape($b['category_name'] ?? 'Local Business') ?></span>
              <h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">
                <a href="<?= url('businesses/' . escape($b['slug'])) ?>" style="text-decoration: none; color: inherit;">
                  <?= escape($b['business_name']) ?>
                </a>
              </h2>
              <?php if (!empty($b['locality'])): ?>
                <p style="font-size: 0.85rem; color: #718096; margin-bottom: 0.75rem;">
                  📍 <?= escape($b['locality']) ?>
                </p>
              <?php endif; ?>
              <p style="font-size: 0.9rem; color: #4a5568; line-height: 1.5; margin-bottom: 1rem;">
                <?= escape(mb_strimwidth($b['description'] ?? '', 0, 110, '...')) ?>
              </p>
            </div>
            <div class="card__footer">
              <span style="font-size: 0.85rem; font-weight: 600; color: #1a6b3c;">
                <?= !empty($b['contact_phone']) ? '📞 ' . escape($b['contact_phone']) : 'Verified' ?>
              </span>
              <a href="<?= url('businesses/' . escape($b['slug'])) ?>" class="btn btn--sm btn--secondary">Details &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php
        $baseUrl = url('businesses?locality=' . urlencode($locality) . '&category=' . (int)$selectedCat);
        include APP_VIEWS . '/components/pagination.php';
      ?>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">🏪</div>
        <h3 class="empty-state__title">No Verified Businesses Found</h3>
        <p class="empty-state__description">There are no approved listings matching your filter criteria. Are you an entrepreneur? Register your business today!</p>
        <a href="<?= url('owner/listings/create') ?>" class="btn btn--primary">Register Your Business</a>
      </div>
    <?php endif; ?>
  </div>
</section>
