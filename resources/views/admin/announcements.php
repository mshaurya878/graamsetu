<?php
/**
 * Admin Announcements Management View — GraamSetu
 * Available variables: $announcements, $pagination, $status
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Public Announcements Oversight</h1>
    <p class="section-subtitle">Publish, draft, or archive village notices, alerts, and council resolutions</p>
  </div>
  <a href="<?= url('admin/announcements/create') ?>" class="btn btn--primary">+ Create Announcement</a>
</div>

<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>Title</th>
        <th>Author</th>
        <th>Status</th>
        <th>Published On</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($announcements)): ?>
        <?php foreach ($announcements as $a): ?>
          <tr>
            <td>
              <strong><?= escape($a['title']) ?></strong>
              <div style="font-size: 0.8rem; color: #718096;"><?= escape($a['slug']) ?></div>
            </td>
            <td><?= escape($a['author_name'] ?? 'Admin') ?></td>
            <td>
              <span class="badge badge--<?= ($a['pub_status'] === 'published') ? 'success' : 'neutral' ?>">
                <?= escape($a['pub_status']) ?>
              </span>
            </td>
            <td><?= !empty($a['published_at']) ? date('M d, Y', strtotime($a['published_at'])) : '—' ?></td>
            <td>
              <div style="display: flex; gap: 0.35rem;">
                <?php if ($a['pub_status'] !== 'published'): ?>
                  <form action="<?= url('admin/announcements/' . $a['id'] . '/publish') ?>" method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--sm btn--primary" style="font-size: 0.75rem;">Publish</button>
                  </form>
                <?php else: ?>
                  <form action="<?= url('admin/announcements/' . $a['id'] . '/archive') ?>" method="POST" style="display: inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--sm btn--ghost" style="font-size: 0.75rem;">Archive</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="5" style="text-align: center; color: #718096; padding: 2rem;">No announcements found.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/announcements');
  include APP_VIEWS . '/components/pagination.php';
?>
