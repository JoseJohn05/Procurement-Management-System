<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Budgets</h1><p class="text-muted mb-0">Annual allocations and committed spend</p></div>
  <?php if ($canEdit): ?><a class="btn btn-primary btn-sm" href="<?= $base ?>index.php?route=budget_create">New budget</a><?php endif; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Department</th><th>Year</th><th class="text-end">Total (MWK)</th><th class="text-end">Committed</th><th>Utilisation</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (!$budgets): ?><tr><td colspan="7" class="text-center text-muted py-4">No budgets yet.</td></tr><?php endif; ?>
      <?php foreach ($budgets as $b): ?>
        <?php $pct = (float)$b['utilisation']; ?>
        <tr>
          <td class="fw-semibold"><?= htmlspecialchars($b['department_name']) ?></td>
          <td><?= htmlspecialchars($b['financial_year']) ?></td>
          <td class="text-end"><?= number_format((float)$b['total_amount'], 2) ?></td>
          <td class="text-end"><?= number_format((float)$b['committed_amount'], 2) ?></td>
          <td style="min-width:170px">
            <div class="progress" style="height:8px">
              <div class="progress-bar <?= $pct >= 90 ? 'bg-danger' : ($pct >= 70 ? 'bg-warning' : 'bg-success') ?>" role="progressbar" style="width: <?= min(100, max(0, $pct)) ?>%" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <small class="text-muted"><?= htmlspecialchars($pct) ?>% used</small>
          </td>
          <td><span class="badge bg-<?= $b['status'] === 'open' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($b['status']) ?></span></td>
          <td class="text-end">
            <?php if ($canEdit): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=budget_edit&id=<?= (int)$b['id'] ?>">Edit</a>
              <?php if ($b['status'] === 'open'): ?>
                <form class="d-inline" method="post" action="<?= $base ?>index.php?route=budget_close_post">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <button class="btn btn-sm btn-outline-dark" type="submit">Close</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
