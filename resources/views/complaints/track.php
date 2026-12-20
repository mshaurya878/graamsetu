<?php
/**
 * Single Complaint Tracking View — GraamSetu
 * Available variables: $complaint, $updates
 */
?>
<section class="section">
  <div class="container" style="max-width: 820px;">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
      <a href="<?= url('complaints/track') ?>" style="text-decoration: none; color: #1a6b3c; font-weight: 600; font-size: 0.9rem;">&larr; My Grievance History</a>
      <button type="button" class="btn btn--sm btn--ghost" onclick="window.print()">🖨️ Print Receipt</button>
    </div>

    <!-- Grievance Header Card -->
    <div class="card" style="padding: 2.25rem; margin-bottom: 2rem;">
      <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
        <div>
          <span style="font-size: 0.85rem; font-weight: 700; color: #718096; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 0.25rem;">
            Official Tracking Reference
          </span>
          <span style="font-size: 1.75rem; font-weight: 800; font-family: monospace; color: #1a6b3c; letter-spacing: 0.05em;">
            <?= escape($complaint['reference_number']) ?>
          </span>
        </div>
        <div style="text-align: right;">
          <span class="badge badge--<?= escape($complaint['status']) ?>" style="font-size: 0.9rem; padding: 0.4rem 0.85rem;">
            Status: <?= escape(str_replace('_', ' ', $complaint['status'])) ?>
          </span>
          <div style="font-size: 0.8rem; color: #718096; margin-top: 0.25rem;">Priority: <?= ucfirst(escape($complaint['priority'])) ?></div>
        </div>
      </div>

      <h1 style="font-size: 1.4rem; font-weight: 700; color: #1a1a1a; margin-bottom: 1rem;">
        <?= escape($complaint['subject']) ?>
      </h1>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; background: #f8fafc; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.9rem;">
        <div>
          <span style="color: #718096;">Category:</span> <strong><?= escape($complaint['complaint_type']) ?></strong>
        </div>
        <div>
          <span style="color: #718096;">Reported On:</span> <strong><?= date('M d, Y · h:i A', strtotime($complaint['created_at'])) ?></strong>
        </div>
        <?php if (!empty($complaint['location'])): ?>
          <div style="grid-column: span 2;">
            <span style="color: #718096;">Location:</span> <strong><?= escape($complaint['location']) ?></strong>
          </div>
        <?php endif; ?>
      </div>

      <div>
        <h3 style="font-size: 0.95rem; font-weight: 700; color: #4a5568; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.03em;">Citizen Grievance Description</h3>
        <p style="font-size: 0.95rem; line-height: 1.6; color: #2d3748; margin: 0;">
          <?= nl2br(escape($complaint['description'])) ?>
        </p>
      </div>
    </div>

    <!-- Timeline of Updates -->
    <div class="card" style="padding: 2.25rem;">
      <h2 style="font-size: 1.25rem; font-weight: 700; color: #1a1a1a; margin-bottom: 1.5rem;">
        Official Progress & Resolution Timeline
      </h2>

      <?php if (!empty($updates)): ?>
        <div class="timeline">
          <?php foreach ($updates as $up): ?>
            <div class="timeline-item">
              <div class="timeline-marker"></div>
              <div class="timeline-date"><?= date('F j, Y · h:i A', strtotime($up['created_at'])) ?></div>
              <div class="timeline-status">
                Status Updated to: <strong><?= escape(ucfirst(str_replace('_', ' ', $up['new_status']))) ?></strong>
              </div>
              <?php if (!empty($up['public_message'])): ?>
                <div class="timeline-message">
                  <?= escape($up['public_message']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p style="color: #718096;">No updates recorded yet. Your grievance is awaiting initial review by the designated official.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
