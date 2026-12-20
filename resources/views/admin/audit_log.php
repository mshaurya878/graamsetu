<?php
/**
 * Admin Audit Log View — GraamSetu
 * Available variables: $logs, $pagination, $action
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">System Audit Trail & Compliance Log</h1>
    <p class="section-subtitle">Immutable audit trail of administrative state modifications and governance actions</p>
  </div>
</div>

<div class="table-responsive">
  <table class="table">
    <thead>
      <tr>
        <th>Timestamp</th>
        <th>Actor</th>
        <th>Action</th>
        <th>Resource Target</th>
        <th>Metadata Summary</th>
        <th>Request ID</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($logs)): ?>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td><small><?= date('M d, Y · H:i:s', strtotime($l['created_at'])) ?></small></td>
            <td><strong><?= escape($l['actor_username'] ?? 'System') ?></strong></td>
            <td><code><?= escape($l['action']) ?></code></td>
            <td><?= escape(($l['resource_type'] ?? '') . ' #' . ($l['resource_id'] ?? '')) ?></td>
            <td>
              <pre style="margin: 0; font-size: 0.75rem; max-width: 280px; overflow: hidden; text-overflow: ellipsis; background: #f8fafc; padding: 0.25rem;"><?= escape($l['metadata'] ?? '{}') ?></pre>
            </td>
            <td><code style="font-size: 0.75rem; color: #718096;"><?= escape($l['request_id'] ?? '—') ?></code></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" style="text-align: center; color: #718096; padding: 2rem;">No audit logs recorded.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
  $baseUrl = url('admin/audit-log');
  include APP_VIEWS . '/components/pagination.php';
?>
