<?php
/**
 * Admin Security Events View — GraamSetu
 * Available variables: $events, $pagination
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Authentication & Security Event Logs</h1>
    <p class="section-subtitle">Real-time telemetry on login successes, failed attempts, and progressive lockouts</p>
  </div>
</div>

<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>Timestamp</th>
        <th>Username Attempted</th>
        <th>Event Type</th>
        <th>Success</th>
        <th>Lock Level</th>
        <th>Lock Until</th>
        <th>IP / Agent</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($events)): ?>
        <?php foreach ($events as $ev): ?>
          <tr>
            <td><small><?= date('M d, Y · H:i:s', strtotime($ev['created_at'])) ?></small></td>
            <td><strong><?= escape($ev['username'] ?? '—') ?></strong></td>
            <td>
              <span class="badge badge--<?= ($ev['event_type'] === 'login_success') ? 'success' : (($ev['event_type'] === 'lockout') ? 'danger' : 'warning') ?>">
                <?= escape($ev['event_type']) ?>
              </span>
            </td>
            <td><?= $ev['success'] ? '✅ Yes' : '❌ No' ?></td>
            <td><?= (int)($ev['lock_level'] ?? 0) ?></td>
            <td><small><?= !empty($ev['lock_until']) ? date('M d, H:i:s', strtotime($ev['lock_until'])) : '—' ?></small></td>
            <td><small style="color: #718096;"><?= escape($ev['ip_address'] ?? '127.0.0.1') ?></small></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align: center; color: #718096; padding: 2rem;">No security events logged yet.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/security-events');
  include APP_VIEWS . '/components/pagination.php';
?>
