<?php
/**
 * Pagination Component
 * Expected: $pagination array with keys: page, pages, total
 *           $baseUrl string
 */
$page  = (int)($pagination['page'] ?? 1);
$pages = (int)($pagination['pages'] ?? 1);
if ($pages <= 1) return;

$baseUrl = $baseUrl ?? '?';
$separator = str_contains($baseUrl, '?') ? '&' : '?';
?>
<nav aria-label="Page navigation">
  <ul class="pagination">
    <?php if ($page > 1): ?>
      <li class="pagination__item">
        <a href="<?= htmlspecialchars($baseUrl . $separator . 'page=' . ($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Previous page">&laquo; Prev</a>
      </li>
    <?php endif; ?>

    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
      <?php if ($i === $page): ?>
        <li class="pagination__item pagination__item--active">
          <span aria-current="page"><?= $i ?></span>
        </li>
      <?php else: ?>
        <li class="pagination__item">
          <a href="<?= htmlspecialchars($baseUrl . $separator . 'page=' . $i, ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
        </li>
      <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $pages): ?>
      <li class="pagination__item">
        <a href="<?= htmlspecialchars($baseUrl . $separator . 'page=' . ($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Next page">Next &raquo;</a>
      </li>
    <?php endif; ?>
  </ul>
</nav>
