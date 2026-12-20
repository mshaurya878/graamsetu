<?php
/**
 * Announcements Index View — GraamSetu
 * Available variables: $announcements, $pagination
 */
?>
<section class="section">
  <div class="container">
    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
      <div>
        <h1 class="section-title">Public Announcements & Bulletins</h1>
        <p class="section-subtitle">Verified village notices, health drives, agricultural alerts, and council circulars</p>
      </div>
      <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
        <div>
          <a href="<?= url('admin/announcements/create') ?>" class="btn btn--primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-bullhorn"></i> Post New Notice
          </a>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($announcements)): ?>
      <div class="grid grid--3">
        <?php foreach ($announcements as $ann): ?>
          <div class="card">
            <div class="card__body">
              <span style="font-size: 0.825rem; font-weight: 600; color: #718096; display: block; margin-bottom: 0.5rem;">
                📅 <?= date('M d, Y', strtotime($ann['published_at'] ?? $ann['created_at'])) ?>
              </span>
              <h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.75rem;">
                <a href="<?= url('announcements/' . escape($ann['slug'])) ?>" style="text-decoration: none; color: inherit;">
                  <?= escape($ann['title']) ?>
                </a>
              </h2>
              <p style="font-size: 0.9rem; color: #4a5568; line-height: 1.5; margin-bottom: 1rem;">
                <?= escape($ann['summary'] ?? mb_strimwidth(strip_tags($ann['content']), 0, 120, '...')) ?>
              </p>
            </div>
            <div class="card__footer">
              <span style="font-size: 0.8rem; color: #718096;">By <?= escape($ann['author_name'] ?? 'Panchayat') ?></span>
              <a href="<?= url('announcements/' . escape($ann['slug'])) ?>" class="btn btn--sm btn--ghost">Read Full Notice &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php
        $baseUrl = url('announcements');
        include APP_VIEWS . '/components/pagination.php';
      ?>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">📢</div>
        <h3 class="empty-state__title">No Active Announcements</h3>
        <p class="empty-state__description">There are no circulars currently posted by the village council.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
