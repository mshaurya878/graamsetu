<?php
/**
 * Admin Grievance Examination & Resolution View — GraamSetu
 * Available variables: $complaint, $updates
 */
?>
<div style="margin-bottom: 1.5rem;">
  <a href="<?= url('admin/complaints') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; Back to Grievance Oversight</a>
</div>

<div class="grid grid--2" style="gap: 2rem; align-items: flex-start; margin-bottom: 2rem;">
  <!-- Complaint Info Card -->
  <div class="card" style="padding: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
      <span style="font-family: monospace; font-size: 1.5rem; font-weight: 800; color: #1a6b3c;">
        <?= escape($complaint['reference_number']) ?>
      </span>
      <span class="badge badge--<?= escape($complaint['status']) ?>">
        <?= escape($complaint['status']) ?>
      </span>
    </div>

    <h1 style="font-size: 1.35rem; font-weight: 700; color: #1a1a1a; margin-bottom: 1rem;">
      <?= escape($complaint['subject']) ?>
    </h1>

    <div style="background: #f8fafc; padding: 1rem; border-radius: 6px; font-size: 0.9rem; margin-bottom: 1.5rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
      <div><span style="color: #718096;">Category:</span> <strong><?= escape($complaint['complaint_type']) ?></strong></div>
      <div><span style="color: #718096;">Priority:</span> <strong><?= ucfirst(escape($complaint['priority'])) ?></strong></div>
      <div><span style="color: #718096;">Submitted By:</span> <strong><?= escape($complaint['submitted_by_name'] ?? ('User #' . $complaint['submitted_by'])) ?></strong></div>
      <div><span style="color: #718096;">Date:</span> <strong><?= date('M d, Y · H:i', strtotime($complaint['created_at'])) ?></strong></div>
      <?php if (!empty($complaint['location'])): ?>
        <div style="grid-column: span 2;"><span style="color: #718096;">Location:</span> <strong><?= escape($complaint['location']) ?></strong></div>
      <?php endif; ?>
    </div>

    <div>
      <h3 style="font-size: 0.95rem; font-weight: 700; color: #4a5568; margin-bottom: 0.5rem; text-transform: uppercase;">Citizen Description</h3>
      <p style="font-size: 0.95rem; line-height: 1.6; color: #2d3748; margin: 0;">
        <?= nl2br(escape($complaint['description'])) ?>
      </p>
    </div>
  </div>

  <!-- Status Transition & Update Form -->
  <div class="card" style="padding: 2rem;">
    <h2 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;">Dispatch Status Update</h2>

    <form action="<?= url('admin/complaints/' . $complaint['id'] . '/update') ?>" method="POST">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="status" class="form-label form-label--required">New Status Transition</label>
        <select id="status" name="status" class="form-control" required>
          <option value="submitted" <?= ($complaint['status'] === 'submitted') ? 'selected' : '' ?>>submitted</option>
          <option value="under_review" <?= ($complaint['status'] === 'under_review') ? 'selected' : '' ?>>under_review</option>
          <option value="in_progress" <?= ($complaint['status'] === 'in_progress') ? 'selected' : '' ?>>in_progress</option>
          <option value="resolved" <?= ($complaint['status'] === 'resolved') ? 'selected' : '' ?>>resolved</option>
          <option value="rejected" <?= ($complaint['status'] === 'rejected') ? 'selected' : '' ?>>rejected</option>
        </select>
      </div>

      <div class="form-group">
        <label for="public_message" class="form-label">Public Message (Visible to Citizen on Tracking Page)</label>
        <textarea id="public_message" name="public_message" class="form-control" rows="3" placeholder="e.g. Field inspection completed by junior engineer. Maintenance scheduled for tomorrow."></textarea>
      </div>

      <div class="form-group">
        <label for="internal_note" class="form-label">Internal Administrative Note (Auditors & Admins Only)</label>
        <textarea id="internal_note" name="internal_note" class="form-control" rows="3" placeholder="Private internal note regarding vendor assignment or budget allocation..."></textarea>
        <div class="form-help">🔒 Internal notes are NEVER shown to the citizen or public.</div>
      </div>

      <button type="submit" class="btn btn--primary btn--full">Record Update & Notify</button>
    </form>
  </div>
</div>

<!-- Full Audit History of Complaint Updates -->
<div class="card" style="padding: 2.25rem;">
  <h2 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem;">Comprehensive Update History</h2>

  <?php if (!empty($updates)): ?>
    <div class="timeline">
      <?php foreach ($updates as $up): ?>
        <div class="timeline-item">
          <div class="timeline-marker"></div>
          <div class="timeline-date">
            <?= date('M d, Y · H:i:s', strtotime($up['created_at'])) ?> · Updated by <strong><?= escape($up['updated_by_name'] ?? ('Admin #' . $up['updated_by'])) ?></strong>
          </div>
          <div class="timeline-status">
            Transitioned: <code><?= escape($up['previous_status'] ?? 'none') ?></code> &rarr; <strong><?= escape($up['new_status']) ?></strong>
          </div>
          <?php if (!empty($up['public_message'])): ?>
            <div class="timeline-message" style="margin-bottom: 0.5rem;">
              <strong>Public message:</strong> <?= escape($up['public_message']) ?>
            </div>
          <?php endif; ?>
          <?php if (!empty($up['internal_note'])): ?>
            <div style="background: #fffbeb; border: 1px dashed #fcd34d; padding: 0.6rem 0.85rem; border-radius: 6px; font-size: 0.85rem; color: #92400e;">
              🔒 <strong>Internal Admin Note:</strong> <?= escape($up['internal_note']) ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p style="color: #718096;">No updates recorded yet.</p>
  <?php endif; ?>
</div>
