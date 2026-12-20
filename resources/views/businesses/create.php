<?php
/**
 * Create Business Listing View — GraamSetu
 * Available variables: $categories, $errors, $old
 */
?>
<section class="section">
  <div class="container" style="max-width: 760px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('owner/dashboard') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Owner Dashboard</a>
    </div>

    <div class="card" style="padding: 2.25rem;">
      <h1 class="section-title" style="margin-bottom: 0.5rem;">Register New Business Listing</h1>
      <p class="section-subtitle" style="margin-bottom: 2rem;">All submissions are reviewed by village administration before publication.</p>

      <form action="<?= url('owner/listings/create') ?>" method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="business_name" class="form-label form-label--required">Business / Shop Name</label>
          <input 
            type="text" 
            id="business_name" 
            name="business_name" 
            class="form-control <?= !empty($errors['business_name']) ? 'form-control--error' : '' ?>" 
            value="<?= escape($old['business_name'] ?? '') ?>" 
            required 
            placeholder="e.g. Kisan Agro Kendra & Seeds"
          >
          <?php if (!empty($errors['business_name'])): ?>
            <div class="form-error"><?= escape($errors['business_name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="category_id" class="form-label form-label--required">Category</label>
          <select id="category_id" name="category_id" class="form-control <?= !empty($errors['category_id']) ? 'form-control--error' : '' ?>" required>
            <option value="">Select a Category...</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= (!empty($old['category_id']) && (int)$old['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                <?= escape($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['category_id'])): ?>
            <div class="form-error"><?= escape($errors['category_id']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="locality" class="form-label">Village / Locality / Ward</label>
          <input 
            type="text" 
            id="locality" 
            name="locality" 
            class="form-control" 
            value="<?= escape($old['locality'] ?? '') ?>" 
            placeholder="e.g. Rampur Main Chowk"
          >
        </div>

        <div class="form-group">
          <label for="address" class="form-label">Full Street Address</label>
          <textarea id="address" name="address" class="form-control" rows="2" placeholder="Near Temple / Primary School..."><?= escape($old['address'] ?? '') ?></textarea>
        </div>

        <div class="grid grid--2">
          <div class="form-group">
            <label for="contact_phone" class="form-label">Contact Phone</label>
            <input 
              type="tel" 
              id="contact_phone" 
              name="contact_phone" 
              class="form-control" 
              value="<?= escape($old['contact_phone'] ?? '') ?>" 
              placeholder="e.g. 9876543210"
            >
          </div>
          <div class="form-group">
            <label for="contact_email" class="form-label">Contact Email (Optional)</label>
            <input 
              type="email" 
              id="contact_email" 
              name="contact_email" 
              class="form-control <?= !empty($errors['contact_email']) ? 'form-control--error' : '' ?>" 
              value="<?= escape($old['contact_email'] ?? '') ?>" 
              placeholder="shop@example.com"
            >
            <?php if (!empty($errors['contact_email'])): ?>
              <div class="form-error"><?= escape($errors['contact_email']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group">
          <label for="website" class="form-label">Website or WhatsApp Link (Optional)</label>
          <input 
            type="url" 
            id="website" 
            name="website" 
            class="form-control" 
            value="<?= escape($old['website'] ?? '') ?>" 
            placeholder="https://..."
          >
        </div>

        <div class="form-group">
          <label for="description" class="form-label">Business Description</label>
          <textarea id="description" name="description" class="form-control" rows="4" placeholder="Describe the products, services, operating hours, and specialties of your enterprise..."><?= escape($old['description'] ?? '') ?></textarea>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
          <button type="submit" class="btn btn--primary btn--lg">Submit Listing for Review</button>
          <a href="<?= url('owner/dashboard') ?>" class="btn btn--secondary btn--lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</section>
