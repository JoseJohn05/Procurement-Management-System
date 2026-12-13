<?php $base = ''; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">AI audit</h1><p class="text-muted mb-0">Stored AI outputs and the model used for each request.</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=admin">Admin console</a>
</div>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>User</th><th>Type</th><th>Record</th><th>Model</th><th>Prompt hash</th><th>Created</th></tr></thead>
      <tbody>
      <?php foreach ($outputs as $output): ?>
        <tr>
          <td><?= htmlspecialchars($output['user_name'] ?? 'system') ?></td>
          <td><?= htmlspecialchars($output['type']) ?></td>
          <td><?= htmlspecialchars($output['record_type']) ?> #<?= (int)$output['record_id'] ?></td>
          <td><?= htmlspecialchars($output['model']) ?></td>
          <td><code><?= htmlspecialchars(substr($output['prompt_hash'], 0, 12)) ?></code></td>
          <td><?= htmlspecialchars($output['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
