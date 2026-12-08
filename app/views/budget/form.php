<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$editing = $budget !== null;
$action = $editing ? 'budget_update_post' : 'budget_store';
$value = static fn(string $key, string $default = '') => htmlspecialchars((string)($budget[$key] ?? $default));
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1"><?= $editing ? 'Edit budget' : 'New budget' ?></h1><p class="text-muted mb-0">Department annual allocation</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=budgets">Back</a>
</div>

<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card shadow-sm" style="max-width:680px">
  <div class="card-body">
    <form method="post" action="<?= $base ?>index.php?route=<?= $action ?>">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$budget['id'] ?>"><?php endif; ?>
      <div class="row g-3">
        <div class="col-md-7">
          <label class="form-label">Department *</label>
          <select class="form-select" name="department_id" required>
            <option value="">Select...</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= $editing && (int)$budget['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label">Financial year *</label>
          <input class="form-control" name="financial_year" pattern="\d{4}" maxlength="4" required value="<?= $value('financial_year', date('Y')) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Total amount (MWK) *</label>
          <input type="number" step="0.01" min="0.01" class="form-control" name="total_amount" required value="<?= $editing ? htmlspecialchars($budget['total_amount']) : '' ?>">
        </div>
        <?php if ($editing): ?>
          <div class="col-md-6">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
              <option value="open" <?= $budget['status'] === 'open' ? 'selected' : '' ?>>Open</option>
              <option value="closed" <?= $budget['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
          </div>
          <div class="col-12">
            <div class="alert alert-info py-2 mb-0">
              Already committed: MWK <?= number_format((float)$budget['committed_amount'], 2) ?> across <?= (int)$commitments ?> request(s).
              The new total cannot be lower than this amount.
            </div>
          </div>
        <?php endif; ?>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create budget' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $base ?>index.php?route=budgets">Cancel</a>
      </div>
    </form>
  </div>
</div>
