<?php
/**
 * Edit Business Listing View — GraamSetu
 * Available variables: $business, $categories, $errors
 */
?>
<section class="section">
  <div class="container" style="max-width: 760px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('owner/dashboard') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Owner Dashboard</a>
    </div>

    <div class="card" style="padding: 2.25rem;">
      <h1 class="section-title" style="margin-bottom: 0.5rem;">Edit Business Listing</h1>
      <p class="section-subtitle" style="margin-bottom: 2rem;">Updating your listing details for <?= escape($business['business_name']) ?>.</p>

      <form action="<?= url('owner/listings/' . $business['id'] . '/edit') ?>" method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="business_name" class="form-label form-label--required">Business Name</label>
          <input 
            type="text" 
            id="business_name" 
            name="business_name" 
            class="form-control <?= !empty($errors['business_name']) ? 'form-control--error' : '' ?>" 
            value="<?= escape($business['business_name'] ?? '') ?>" 
            required
          >
          <?php if (!empty($errors['business_name'])): ?>
            <div class="form-error"><?= escape($errors['business_name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="category_id" class="form-label form-label--required">Category</label>
          <select id="category_id" name="category_id" class="form-control" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= ((int)$business['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                <?= escape($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="locality" class="form-label">Village / Locality</label>
          <input 
            type="text" 
            id="locality" 
            name="locality" 
            class="form-control" 
            value="<?= escape($business['locality'] ?? '') ?>"
          >
        </div>

        <div class="form-group">
          <label for="address" class="form-label">Full Street Address</label>
          <textarea id="address" name="address" class="form-control" rows="2"><?= escape($business['address'] ?? '') ?></textarea>
        </div>

        <div class="grid grid--2">
          <div class="form-group">
            <label for="contact_phone" class="form-label">Contact Phone</label>
            <input 
              type="tel" 
              id="contact_phone" 
              name="contact_phone" 
              class="form-control" 
              value="<?= escape($business['contact_phone'] ?? '') ?>"
            >
          </div>
          <div class="form-group">
            <label for="contact_email" class="form-label">Contact Email</label>
            <input 
              type="email" 
              id="contact_email" 
              name="contact_email" 
              class="form-control" 
              value="<?= escape($business['contact_email'] ?? '') ?>"
            >
          </div>
        </div>

        <div class="form-group">
          <label for="website" class="form-label">Website</label>
          <input 
            type="url" 
            id="website" 
            name="website" 
            class="form-control" 
            value="<?= escape($business['website'] ?? '') ?>"
          >
        </div>

        <div class="form-group">
          <label for="description" class="form-label">Business Description</label>
          <textarea id="description" name="description" class="form-control" rows="4"><?= escape($business['description'] ?? '') ?></textarea>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
          <button type="submit" class="btn btn--primary btn--lg">Save Changes</button>
          <a href="<?= url('owner/dashboard') ?>" class="btn btn--secondary btn--lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</section>
