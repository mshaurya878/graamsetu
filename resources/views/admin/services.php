<?php
/**
 * Admin Services Management View — GraamSetu
 * Available variables: $services, $pagination, $categories
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Public Service Directory Management</h1>
    <p class="section-subtitle">Add and configure village utilities, welfare programs, and government services</p>
  </div>
</div>

<div class="grid grid--2" style="gap: 2rem; align-items: flex-start; margin-bottom: 2.5rem;">
  <!-- Create Service Form -->
  <div class="card" style="padding: 1.75rem;">
    <h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1.25rem;">Add New Public Service</h2>
    <form action="<?= url('admin/services/create') ?>" method="POST">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="category_id" class="form-label form-label--required">Category</label>
        <select id="category_id" name="category_id" class="form-control" required>
          <option value="">Select Category...</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= escape($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="title" class="form-label form-label--required">Service Title</label>
        <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Free Soil Health Card Testing" required>
      </div>

      <div class="form-group">
        <label for="contact_info" class="form-label">Contact / Center Information</label>
        <input type="text" id="contact_info" name="contact_info" class="form-control" placeholder="e.g. Kisan Seva Kendra, Mon–Fri 9am–4pm">
      </div>

      <div class="form-group">
        <label for="description" class="form-label">Description & Eligibility</label>
        <textarea id="description" name="description" class="form-control" rows="3" placeholder="Provide requirements, timings, application process..."></textarea>
      </div>

      <button type="submit" class="btn btn--primary">Create Service</button>
    </form>
  </div>

  <!-- Services Overview Card -->
  <div class="card" style="padding: 1.75rem; background: #fafbfc;">
    <h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.75rem;">Service Directory Guidelines</h2>
    <p style="font-size: 0.9rem; color: #4a5568; line-height: 1.6; margin-bottom: 1rem;">
      Services listed here appear directly in the public catalog under their respective categories. Ensure that contact phone numbers, center addresses, and working hours are verified with local village authorities.
    </p>
    <div style="font-size: 0.85rem; color: #718096;">
      Total active public services: <strong><?= (int)($pagination['total'] ?? 0) ?></strong>
    </div>
  </div>
</div>

<!-- Services Table -->
<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>Service Title</th>
        <th>Category</th>
        <th>Contact Information</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($services)): ?>
        <?php foreach ($services as $srv): ?>
          <tr>
            <td>
              <strong><?= escape($srv['title']) ?></strong>
              <div style="font-size: 0.8rem; color: #718096;"><?= escape($srv['slug']) ?></div>
            </td>
            <td><?= escape($srv['category_name']) ?></td>
            <td><?= escape($srv['contact_info'] ?? '—') ?></td>
            <td>
              <?php if (($srv['status'] ?? 'active') === 'active'): ?>
                <span class="badge badge--success" style="background-color: #def7ec; color: #03543f; border: 1px solid #bcf0da; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                  <i class="fa-solid fa-circle-check me-1" style="color: #2d9e5f;"></i> Active
                </span>
              <?php else: ?>
                <span class="badge badge--neutral" style="background-color: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; padding: 0.35rem 0.65rem; border-radius: 9999px; font-weight: 600; display: inline-flex; align-items: center;">
                  <i class="fa-solid fa-circle-xmark me-1"></i> Inactive
                </span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/services');
  include APP_VIEWS . '/components/pagination.php';
?>
