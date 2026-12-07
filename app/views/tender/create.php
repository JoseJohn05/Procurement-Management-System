<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">New tender</h1><p class="text-muted mb-0">Publish to invite verified suppliers</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=tenders">Back</a>
</div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" action="<?= $base ?>index.php?route=tender_store">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Title *</label><input class="form-control" name="title" required></div>
        <div class="col-md-4"><label class="form-label">Department *</label>
          <select class="form-select" name="department_id" required>
            <option value="">Select...</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Budget (optional)</label>
          <select class="form-select" name="budget_id"><option value="">None</option>
            <?php foreach ($budgets as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['department_name'] . ' - ' . $b['financial_year']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Opens *</label><input type="datetime-local" class="form-control" name="opening_at" required></div>
        <div class="col-md-4"><label class="form-label">Closes *</label><input type="datetime-local" class="form-control" name="closing_at" required></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
        <div class="col-12"><label class="form-label">Tender documents</label><input type="file" class="form-control" name="documents[]" multiple></div>
      </div>
    </div>
  </div>
  <button class="btn btn-primary" type="submit">Create draft</button>
</form>
