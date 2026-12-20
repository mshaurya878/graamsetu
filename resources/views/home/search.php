<?php
/**
 * Search Results View — GraamSetu
 * Available variables: $query, $services, $businesses, $announcements, $total
 */
?>
<section class="section">
  <div class="container">
    <div class="search-hero-box" style="margin-bottom: 2.5rem;">
      <form action="<?= url('search') ?>" method="GET" class="search-bar" role="search">
        <input 
          type="search" 
          name="q" 
          class="search-input" 
          value="<?= escape($query) ?>" 
          placeholder="Search services, businesses, notices..." 
          required
        >
        <button type="submit" class="btn btn--primary search-btn">Search</button>
      </form>
    </div>

    <div class="section-header">
      <div>
        <h1 class="section-title">
          <?php if ($query !== ''): ?>
            Search Results for "<?= escape($query) ?>"
          <?php else: ?>
            Search Directory
          <?php endif; ?>
        </h1>
        <p class="section-subtitle"><?= (int)$total ?> matching results discovered</p>
      </div>
    </div>

    <?php if ($total > 0): ?>
      <!-- Services Matches -->
      <?php if (!empty($services)): ?>
        <h2 style="font-size: 1.3rem; font-weight: 700; margin: 2rem 0 1rem 0; color: #1a6b3c;">Public Services (<?= count($services) ?>)</h2>
        <div class="grid grid--3">
          <?php foreach ($services as $s): ?>
            <div class="card">
              <div class="card__body">
                <span class="badge badge--info" style="margin-bottom: 0.5rem;"><?= escape($s['category_name']) ?></span>
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">
                  <a href="<?= url('services/' . escape($s['slug'])) ?>" style="text-decoration: none; color: inherit;">
                    <?= escape($s['title']) ?>
                  </a>
                </h3>
                <p style="font-size: 0.85rem; color: #4a5568; line-height: 1.5;">
                  <?= escape(mb_strimwidth($s['description'] ?? '', 0, 100, '...')) ?>
                </p>
              </div>
              <div class="card__footer">
                <a href="<?= url('services/' . escape($s['slug'])) ?>" class="btn btn--sm btn--secondary">View Service &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Businesses Matches -->
      <?php if (!empty($businesses)): ?>
        <h2 style="font-size: 1.3rem; font-weight: 700; margin: 2.5rem 0 1rem 0; color: #1a6b3c;">Local Businesses (<?= count($businesses) ?>)</h2>
        <div class="grid grid--3">
          <?php foreach ($businesses as $b): ?>
            <div class="card">
              <div class="card__body">
                <span class="badge badge--success" style="margin-bottom: 0.5rem;"><?= escape($b['category_name'] ?? 'Local Enterprise') ?></span>
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">
                  <a href="<?= url('businesses/' . escape($b['slug'])) ?>" style="text-decoration: none; color: inherit;">
                    <?= escape($b['business_name']) ?>
                  </a>
                </h3>
                <?php if (!empty($b['locality'])): ?>
                  <p style="font-size: 0.825rem; color: #718096; margin-bottom: 0.5rem;">📍 <?= escape($b['locality']) ?></p>
                <?php endif; ?>
                <p style="font-size: 0.85rem; color: #4a5568; line-height: 1.5;">
                  <?= escape(mb_strimwidth($b['description'] ?? '', 0, 100, '...')) ?>
                </p>
              </div>
              <div class="card__footer">
                <a href="<?= url('businesses/' . escape($b['slug'])) ?>" class="btn btn--sm btn--secondary">View Business &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Announcements Matches -->
      <?php if (!empty($announcements)): ?>
        <h2 style="font-size: 1.3rem; font-weight: 700; margin: 2.5rem 0 1rem 0; color: #1a6b3c;">Public Notices (<?= count($announcements) ?>)</h2>
        <div class="grid grid--3">
          <?php foreach ($announcements as $a): ?>
            <div class="card">
              <div class="card__body">
                <span style="font-size: 0.8rem; color: #718096; display: block; margin-bottom: 0.25rem;">
                  <?= date('M d, Y', strtotime($a['published_at'] ?? $a['created_at'])) ?>
                </span>
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">
                  <a href="<?= url('announcements/' . escape($a['slug'])) ?>" style="text-decoration: none; color: inherit;">
                    <?= escape($a['title']) ?>
                  </a>
                </h3>
                <p style="font-size: 0.85rem; color: #4a5568; line-height: 1.5;">
                  <?= escape($a['summary'] ?? mb_strimwidth(strip_tags($a['content']), 0, 100, '...')) ?>
                </p>
              </div>
              <div class="card__footer">
                <a href="<?= url('announcements/' . escape($a['slug'])) ?>" class="btn btn--sm btn--ghost">Read Notice &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">🔍</div>
        <h3 class="empty-state__title">No Matches Found</h3>
        <p class="empty-state__description">We couldn't find any services, approved businesses, or notices matching "<?= escape($query) ?>". Try a broader search term.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
