<?php
/**
 * Categories List View — GraamSetu
 * Available variables: $categories
 */
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">All Service Categories</h1>
        <p class="section-subtitle">Taxonomy of rural civic support, agricultural schemes, and community infrastructure</p>
      </div>
    </div>

    <div class="grid grid--3">
      <?php if (!empty($categories)): ?>
        <?php foreach ($categories as $cat): ?>
          <a href="<?= url('categories/' . escape($cat['slug'])) ?>" class="card--category">
            <div class="category-icon" aria-hidden="true">
              <?php
                $icons = [
                  'healthcare' => '🏥',
                  'education'  => '🏫',
                  'agriculture'=> '🌾',
                  'transport'  => '🚌',
                  'government' => '🏛️',
                  'market'     => '🛒',
                ];
                $key = strtolower($cat['icon_key'] ?? '');
                echo $icons[$key] ?? '📁';
              ?>
            </div>
            <h2 class="category-title"><?= escape($cat['name']) ?></h2>
            <p style="font-size: 0.85rem; color: #718096; margin-bottom: 0.5rem;">
              <?= escape($cat['description'] ?? '') ?>
            </p>
            <span class="category-count"><?= (int)($cat['service_count'] ?? 0) ?> Services Available</span>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
