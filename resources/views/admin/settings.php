<?php
/**
 * Admin Application Settings View — GraamSetu
 * Available variables: $settings
 */
?>
<div class="section-header" style="margin-bottom: 2rem;">
  <div>
    <h1 class="section-title">Application Configuration & Governance Settings</h1>
    <p class="section-subtitle">Portal parameters, public identity, and operational preferences</p>
  </div>
</div>

<div class="card" style="padding: 2.25rem; max-width: 760px;">
  <form action="<?= url('admin/settings') ?>" method="POST">
    <?= csrf_field() ?>

    <?php foreach ($settings as $st): ?>
      <div class="form-group">
        <label for="setting_<?= escape($st['setting_key']) ?>" class="form-label">
          <?= ucwords(str_replace('_', ' ', escape($st['setting_key']))) ?>
        </label>
        <input 
          type="text" 
          id="setting_<?= escape($st['setting_key']) ?>" 
          name="setting_<?= escape($st['setting_key']) ?>" 
          class="form-control" 
          value="<?= escape($st['setting_value']) ?>"
        >
        <div class="form-help">Key identifier: <code><?= escape($st['setting_key']) ?></code></div>
      </div>
    <?php endforeach; ?>

    <div style="margin-top: 2rem;">
      <button type="submit" class="btn btn--primary btn--lg">Save Application Settings</button>
    </div>
  </form>
</div>
