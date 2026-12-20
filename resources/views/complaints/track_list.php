<?php
/**
 * Citizen Complaints List View — GraamSetu
 * Available variables: $complaints
 */
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">My Registered Grievances</h1>
        <p class="section-subtitle">Monitor the review, assignment, and resolution progress of your civic reports</p>
      </div>
      <a href="<?= url('complaints/submit') ?>" class="btn btn--primary">+ Submit New Grievance</a>
    </div>

    <?php if (!empty($complaints)): ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Reference #</th>
              <th>Category</th>
              <th>Subject</th>
              <th>Priority</th>
              <th>Status</th>
              <th>Submitted Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($complaints as $c): ?>
              <tr>
                <td>
                  <strong style="font-family: monospace; color: #1a6b3c;"><?= escape($c['reference_number']) ?></strong>
                </td>
                <td><?= escape($c['complaint_type']) ?></td>
                <td>
                  <a href="<?= url('complaints/track/' . escape($c['reference_number'])) ?>" style="text-decoration: none; font-weight: 600; color: inherit;">
                    <?= escape($c['subject']) ?>
                  </a>
                </td>
                <td>
                  <span class="badge badge--<?= ($c['priority'] === 'urgent' || $c['priority'] === 'high') ? 'danger' : 'neutral' ?>">
                    <?= ucfirst(escape($c['priority'])) ?>
                  </span>
                </td>
                <td>
                  <span class="badge badge--<?= escape($c['status']) ?>">
                    <?= escape(str_replace('_', ' ', $c['status'])) ?>
                  </span>
                </td>
                <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                <td>
                  <a href="<?= url('complaints/track/' . escape($c['reference_number'])) ?>" class="btn btn--sm btn--secondary">
                    Track &rarr;
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-state__icon">📋</div>
        <h3 class="empty-state__title">No Grievances Submitted</h3>
        <p class="empty-state__description">You have not submitted any civic complaints or reports yet.</p>
        <a href="<?= url('complaints/submit') ?>" class="btn btn--primary">File a Civic Grievance</a>
      </div>
    <?php endif; ?>
  </div>
</section>
