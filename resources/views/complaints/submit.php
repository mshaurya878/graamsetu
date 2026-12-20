<?php
/**
 * Complaint Submission View — GraamSetu
 * Available variables: $errors, $old
 */
?>
<section class="section">
  <div class="container" style="max-width: 760px;">
    <div style="margin-bottom: 1.5rem;">
      <a href="<?= url('complaints/track') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; View My Grievances</a>
    </div>

    <div class="card" style="padding: 2.25rem;">
      <h1 class="section-title" style="margin-bottom: 0.5rem;">Report a Civic Grievance</h1>
      <p class="section-subtitle" style="margin-bottom: 2rem;">
        Your submission will receive an immutable reference number for tracking. All communications remain confidential between you and the administration.
      </p>

      <form action="<?= url('complaints/submit') ?>" method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="complaint_type" class="form-label form-label--required">Grievance Category</label>
          <select id="complaint_type" name="complaint_type" class="form-control <?= !empty($errors['complaint_type']) ? 'form-control--error' : '' ?>" required>
            <option value="">Select Grievance Category...</option>
            <?php
              $types = ['Infrastructure', 'Water Supply', 'Electricity', 'Sanitation', 'Roads & Transport', 'Healthcare', 'Education', 'Public Safety', 'Other'];
              foreach ($types as $t):
            ?>
              <option value="<?= $t ?>" <?= (($old['complaint_type'] ?? '') === $t) ? 'selected' : '' ?>>
                <?= $t ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['complaint_type'])): ?>
            <div class="form-error"><?= escape($errors['complaint_type']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="subject" class="form-label form-label--required">Subject / Title</label>
          <input 
            type="text" 
            id="subject" 
            name="subject" 
            class="form-control <?= !empty($errors['subject']) ? 'form-control--error' : '' ?>" 
            value="<?= escape($old['subject'] ?? '') ?>" 
            placeholder="Brief summary of the issue (e.g. Broken handpump near Ward 4 school)"
            required
          >
          <?php if (!empty($errors['subject'])): ?>
            <div class="form-error"><?= escape($errors['subject']) ?></div>
          <?php endif; ?>
        </div>

        <div class="grid grid--2">
          <div class="form-group">
            <label for="location" class="form-label">Relevant Location / Landmark</label>
            <input 
              type="text" 
              id="location" 
              name="location" 
              class="form-control" 
              value="<?= escape($old['location'] ?? '') ?>" 
              placeholder="e.g. Near Panchayat Bhawan, Ward 2"
            >
          </div>
          <div class="form-group">
            <label for="priority" class="form-label">Urgency Level</label>
            <select id="priority" name="priority" class="form-control">
              <option value="low" <?= (($old['priority'] ?? '') === 'low') ? 'selected' : '' ?>>Low — Routine issue</option>
              <option value="medium" <?= (($old['priority'] ?? 'medium') === 'medium') ? 'selected' : '' ?>>Medium — Normal attention</option>
              <option value="high" <?= (($old['priority'] ?? '') === 'high') ? 'selected' : '' ?>>High — Serious inconvenience</option>
              <option value="urgent" <?= (($old['priority'] ?? '') === 'urgent') ? 'selected' : '' ?>>Urgent — Hazard / Immediate risk</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="description" class="form-label form-label--required">Detailed Description</label>
          <textarea 
            id="description" 
            name="description" 
            class="form-control <?= !empty($errors['description']) ? 'form-control--error' : '' ?>" 
            rows="5" 
            placeholder="Please describe when the problem started, who is affected, and any specific details that will help local authorities investigate..."
            required
          ><?= escape($old['description'] ?? '') ?></textarea>
          <div class="form-help">Minimum 20 characters. Be specific to speed up resolution.</div>
          <?php if (!empty($errors['description'])): ?>
            <div class="form-error"><?= escape($errors['description']) ?></div>
          <?php endif; ?>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
          <button type="submit" class="btn btn--primary btn--lg">Submit Grievance</button>
          <a href="<?= url('/') ?>" class="btn btn--secondary btn--lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</section>
