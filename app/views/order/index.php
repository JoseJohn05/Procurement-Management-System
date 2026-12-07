<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Purchase orders</h1><p class="text-muted mb-0">Issued orders and delivery tracking</p></div>
</div>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Ref</th><th>Supplier</th><th>Amount (MWK)</th><th>Status</th><th>Issued</th><th></th></tr></thead>
      <tbody>
      <?php if (!$orders): ?><tr><td colspan="6" class="text-center text-muted py-4">No purchase orders yet.</td></tr><?php endif; ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="small"><?= htmlspecialchars($o['reference']) ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($o['company_name']) ?></td>
          <td><?= number_format((float)$o['total_amount'], 2) ?></td>
          <td><span class="badge bg-<?= $o['status'] === 'completed' ? 'success' : ($o['status'] === 'cancelled' ? 'danger' : 'warning text-dark') ?>"><?= htmlspecialchars($o['status']) ?></span></td>
          <td class="small text-muted"><?= htmlspecialchars($o['issued_at']) ?></td>
          <td><a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=order_view&id=<?= (int)$o['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
