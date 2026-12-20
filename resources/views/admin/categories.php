<?php
/**
 * Admin Categories View — GraamSetu
 * Available variables: $categories
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Category Hierarchy & Taxonomy</h1>
    <p class="section-subtitle">Manage public service categories and portal classification</p>
  </div>
</div>

<div class="grid grid--2" style="gap: 2rem; align-items: flex-start;">
  <!-- Create New Category Card -->
  <div class="card" style="padding: 1.75rem;">
    <h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1.25rem;">Add New Category</h2>
    <form action="<?= url('admin/categories/create') ?>" method="POST">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="name" class="form-label form-label--required">Category Name</label>
        <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Sanitation & Waste" required>
      </div>

      <div class="form-group">
        <label for="icon_key" class="form-label">Icon Identifier</label>
        <select id="icon_key" name="icon_key" class="form-control">
          <option value="healthcare">Healthcare (🏥)</option>
          <option value="education">Education (🏫)</option>
          <option value="agriculture">Agriculture (🌾)</option>
          <option value="transport">Transport (🚌)</option>
          <option value="government">Government (🏛️)</option>
          <option value="market">Market / Commerce (🛒)</option>
          <option value="folder">General Utility (📁)</option>
        </select>
      </div>

      <div class="form-group">
        <label for="display_order" class="form-label">Display Order</label>
        <input type="number" id="display_order" name="display_order" class="form-control" value="0">
      </div>

      <div class="form-group">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" class="form-control" rows="3" placeholder="Brief summary..."></textarea>
      </div>

      <button type="submit" class="btn btn--primary">Create Category</button>
    </form>
  </div>

  <!-- Categories Table -->
  <div class="card" style="padding: 0;">
    <div class="table-responsive">
      <table class="table" style="margin: 0;">
        <thead>
          <tr>
            <th>Name</th>
            <th>Slug</th>
            <th>Services</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td><strong><?= escape($cat['name']) ?></strong></td>
              <td><code><?= escape($cat['slug']) ?></code></td>
              <td><?= (int)($cat['service_count'] ?? 0) ?></td>
              <td>
                <?php if (($cat['status'] ?? 'active') === 'active'): ?>
                  <span class="badge badge--success" style="background-color: #def7ec; color: #03543f; border: 1px solid #bcf0da; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                    <i class="fa-solid fa-circle-check me-1" style="color: #2d9e5f;"></i> Active
                  </span>
                <?php else: ?>
                  <span class="badge badge--neutral" style="background-color: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                    <i class="fa-solid fa-circle-xmark me-1"></i> Inactive
                  </span>
                <?php endif; ?>
              </td>
              <td>
                <form action="<?= url('admin/categories/' . $cat['id'] . '/toggle') ?>" method="POST" style="display: inline;">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm <?= ($cat['status'] === 'active') ? 'btn-outline-danger' : 'btn-outline-success' ?>" style="font-size: 0.78rem; padding: 0.28rem 0.65rem; border-radius: 6px; cursor: pointer;">
                    <?= ($cat['status'] === 'active') ? '<i class="fa-solid fa-power-off me-1"></i> Deactivate' : '<i class="fa-solid fa-check me-1"></i> Activate' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
