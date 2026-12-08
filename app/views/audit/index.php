<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Audit log</h1><p class="text-muted mb-0">Recorded system actions (latest 200)</p></div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <form class="row g-2 align-items-end" method="get" action="<?= $base ?>index.php">
      <input type="hidden" name="route" value="audit">
      <div class="col-md-4"><label class="form-label small">Action contains</label><input class="form-control form-control-sm" name="action" value="<?= htmlspecialchars($action) ?>"></div>
      <div class="col-md-4"><label class="form-label small">Entity</label><input class="form-control form-control-sm" name="entity" value="<?= htmlspecialchars($entity) ?>" placeholder="supplier, tender..."></div>
      <div class="col-md-2"><button class="btn btn-primary btn-sm" type="submit">Filter</button></div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
      <thead class="table-light"><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>ID</th><th>Details</th></tr></thead>
      <tbody>
      <?php if (!$logs): ?><tr><td colspan="6" class="text-muted text-center py-4">No audit entries found.</td></tr><?php endif; ?>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td class="small text-muted"><?= htmlspecialchars($log['created_at']) ?></td>
          <td><?= htmlspecialchars($log['user_name'] ?? 'system') ?></td>
          <td><code><?= htmlspecialchars($log['action']) ?></code></td>
          <td><?= htmlspecialchars($log['entity']) ?></td>
          <td><?= htmlspecialchars($log['entity_id'] ?? '-') ?></td>
          <td class="small text-muted"><?= htmlspecialchars($log['details'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
