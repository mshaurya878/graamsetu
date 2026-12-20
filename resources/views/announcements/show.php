<?php
/**
 * Single Announcement View — GraamSetu
 * Available variables: $announcement
 */
?>
<section class="section">
  <div class="container" style="max-width: 820px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('announcements') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Notices</a>
    </div>

    <article class="card" style="padding: 2.5rem;">
      <div style="display: flex; gap: 0.75rem; align-items: center; margin-bottom: 1rem;">
        <span class="badge badge--success">Official Notice</span>
        <span style="font-size: 0.85rem; color: #718096;">
          Published on <?= date('F j, Y', strtotime($announcement['published_at'] ?? $announcement['created_at'])) ?>
        </span>
      </div>

      <h1 style="font-size: 2.25rem; font-weight: 800; color: #1a1a1a; margin-bottom: 1rem; line-height: 1.25;">
        <?= escape($announcement['title']) ?>
      </h1>

      <div style="font-size: 0.9rem; color: #4a5568; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
        Authorized by: <strong><?= escape($announcement['author_name'] ?? 'Panchayat Administration') ?></strong>
      </div>

      <?php if (!empty($announcement['summary'])): ?>
        <div style="font-size: 1.15rem; font-weight: 500; color: #1a6b3c; background: #e8f5ee; padding: 1.25rem; border-radius: 8px; margin-bottom: 2rem; line-height: 1.6;">
          <?= nl2br(escape($announcement['summary'])) ?>
        </div>
      <?php endif; ?>

      <div style="font-size: 1.05rem; line-height: 1.8; color: #2d3748;">
        <?= nl2br(escape($announcement['content'])) ?>
      </div>

      <div style="border-top: 1px solid #e2e8f0; margin-top: 2.5rem; padding-top: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <a href="<?= url('announcements') ?>" class="btn btn--secondary">&larr; Back to All Notices</a>
        <button type="button" class="btn btn--ghost" onclick="window.print()">🖨️ Print Notice</button>
      </div>
    </article>
  </div>
</section>
