<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$canCreate = \App\Core\App::auth()->hasPermission('requests.create');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Procurement requests</h1><p class="text-muted mb-0"><?= $viewAll ? 'All requests' : 'Your requests' ?></p></div>
  <?php if ($canCreate): ?>
    <a class="btn btn-primary btn-sm" href="<?= $base ?>index.php?route=request_create">New request</a>
  <?php endif; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Ref</th><th>Title</th><th>Department</th><th>Amount (MWK)</th><th>Status</th><th>Created</th><th></th></tr></thead>
      <tbody>
      <?php if (!$requests): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No requests yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($requests as $r): ?>
        <tr>
          <td class="small"><?= htmlspecialchars($r['reference']) ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($r['title']) ?></td>
          <td><?= htmlspecialchars($r['department_name']) ?></td>
          <td><?= number_format((float)$r['total_amount'], 2) ?></td>
          <td><span class="badge bg-<?= $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : ($r['status'] === 'pending_approval' ? 'warning text-dark' : 'secondary')) ?>"><?= htmlspecialchars(str_replace('_', ' ', $r['status'])) ?></span></td>
          <td class="small text-muted"><?= htmlspecialchars($r['created_at']) ?></td>
          <td><a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=request_view&id=<?= (int)$r['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
