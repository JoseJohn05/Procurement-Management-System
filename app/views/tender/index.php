<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$canManage = \App\Core\App::auth()->hasPermission('tenders.manage');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Tenders</h1><p class="text-muted mb-0"><?= $isSupplier ? 'Open invitations' : 'Tender notices and bidding' ?></p></div>
  <?php if ($canManage): ?><a class="btn btn-primary btn-sm" href="<?= $base ?>index.php?route=tender_create">New tender</a><?php endif; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Ref</th><th>Title</th><th>Department</th><th>Closing</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$tenders): ?><tr><td colspan="6" class="text-center text-muted py-4">No tenders yet.</td></tr><?php endif; ?>
      <?php foreach ($tenders as $t): ?>
        <tr>
          <td class="small"><?= htmlspecialchars($t['reference']) ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($t['title']) ?></td>
          <td><?= htmlspecialchars($t['department_name']) ?></td>
          <td class="small"><?= htmlspecialchars($t['closing_at']) ?></td>
          <td><span class="badge bg-<?= $t['status'] === 'published' ? 'success' : ($t['status'] === 'awarded' ? 'primary' : ($t['status'] === 'closed' ? 'dark' : 'secondary')) ?>"><?= htmlspecialchars($t['status']) ?></span></td>
          <td><a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=tender_view&id=<?= (int)$t['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
