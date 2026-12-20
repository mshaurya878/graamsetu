<?php
/**
 * Create Announcement View — GraamSetu Admin
 * Available variables: $errors, $old
 */
?>
<div style="margin-bottom: 1.5rem;">
  <a href="<?= url('admin/announcements') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Announcements</a>
</div>

<div class="card" style="padding: 2.25rem; max-width: 760px;">
  <h1 class="section-title" style="margin-bottom: 0.5rem;">Draft New Public Announcement</h1>
  <p class="section-subtitle" style="margin-bottom: 2rem;">Official circulars are broadcast to all village residents via the homepage and notices feed.</p>

  <form action="<?= url('admin/announcements/create') ?>" method="POST" novalidate>
    <?= csrf_field() ?>

    <div class="form-group">
      <label for="title" class="form-label form-label--required">Notice Title</label>
      <input 
        type="text" 
        id="title" 
        name="title" 
        class="form-control <?= !empty($errors['title']) ? 'form-control--error' : '' ?>" 
        value="<?= escape($old['title'] ?? '') ?>" 
        placeholder="e.g. Pulse Polio Immunization Drive: Sunday at Community Center"
        required
      >
      <?php if (!empty($errors['title'])): ?>
        <div class="form-error"><?= escape($errors['title']) ?></div>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label for="summary" class="form-label">Key Highlight / Summary Excerpt</label>
      <textarea id="summary" name="summary" class="form-control" rows="2" placeholder="One or two sentences highlighting the critical notice message..."><?= escape($old['summary'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label for="content" class="form-label form-label--required">Complete Announcement Content</label>
      <textarea 
        id="content" 
        name="content" 
        class="form-control <?= !empty($errors['content']) ? 'form-control--error' : '' ?>" 
        rows="8" 
        placeholder="Detailed notice body including dates, eligibility, timings, and contact officers..."
        required
      ><?= escape($old['content'] ?? '') ?></textarea>
      <?php if (!empty($errors['content'])): ?>
        <div class="form-error"><?= escape($errors['content']) ?></div>
      <?php endif; ?>
    </div>

    <div class="grid grid--2">
      <div class="form-group">
        <label for="pub_status" class="form-label">Publication State</label>
        <select id="pub_status" name="pub_status" class="form-control">
          <option value="draft" <?= (($old['pub_status'] ?? 'published') === 'draft') ? 'selected' : '' ?>>Save as Draft</option>
          <option value="published" <?= (($old['pub_status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Publish Immediately</option>
        </select>
      </div>

      <div class="form-group">
        <label for="expires_at" class="form-label">Expiration Date (Optional)</label>
        <input type="datetime-local" id="expires_at" name="expires_at" class="form-control" value="<?= escape($old['expires_at'] ?? '') ?>">
      </div>
    </div>

    <div style="margin-top: 2rem; display: flex; gap: 1rem;">
      <button type="submit" class="btn btn--primary btn--lg">Save Announcement</button>
      <a href="<?= url('admin/announcements') ?>" class="btn btn--secondary btn--lg">Cancel</a>
    </div>
  </form>
</div>
