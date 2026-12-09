<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Projects</h1><p class="text-muted mb-0">Construction projects and their managers</p></div>
  <?php if ($canCreate): ?><a class="btn btn-primary btn-sm" href="<?= $base ?>index.php?route=project_create">New project</a><?php endif; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Code</th><th>Project</th><th>Manager</th><th>Requests</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (!$projects): ?><tr><td colspan="5" class="text-center text-muted py-4">No projects yet.</td></tr><?php endif; ?>
      <?php foreach ($projects as $p): ?>
        <tr>
          <td class="small"><code><?= htmlspecialchars($p['code']) ?></code></td>
          <td class="fw-semibold"><?= htmlspecialchars($p['name']) ?><small class="text-muted d-block"><?= htmlspecialchars($p['description'] ?? '') ?></small></td>
          <td><?= htmlspecialchars($p['manager_name'] ?? 'Unassigned') ?></td>
          <td><?= (int)$p['request_count'] ?></td>
          <td><span class="badge bg-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($p['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
