<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">New procurement request</h1><p class="text-muted mb-0">Submit for approval and budget verification</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=requests">Back</a>
</div>

<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="post" action="<?= $base ?>index.php?route=request_store">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Title *</label><input class="form-control" name="title" required></div>
        <div class="col-md-3"><label class="form-label">Department *</label>
          <select class="form-select" name="department_id" required>
            <option value="">Select...</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3"><label class="form-label">Budget *</label>
          <select class="form-select" name="budget_id" required>
            <option value="">Select...</option>
            <?php foreach ($budgets as $b): ?>
              <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['department_name'] . ' - ' . $b['financial_year']) ?> (available MWK <?= number_format((float)$b['total_amount'] - (float)$b['committed_amount'], 2) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Project <small class="text-muted">(for construction projects)</small></label>
          <select class="form-select" name="project_id">
            <option value="">Not project-related</option>
            <?php foreach ($projects as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['code'] . ' - ' . $p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Category *</label>
          <select class="form-select" name="category_id" required>
            <option value="">Select...</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Selecting "Safety equipment" adds a mandatory Health &amp; Safety review.</small>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="contract_related" value="1" id="contractRelated">
            <label class="form-check-label small" for="contractRelated">This is a contract / service purchase</label>
          </div>
        </div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <strong>Line items</strong>
      <button type="button" class="btn btn-sm btn-outline-primary" id="addItem">Add item</button>
    </div>
    <div class="card-body">
      <table class="table table-sm align-middle" id="itemsTable">
        <thead><tr><th>Description</th><th style="width:90px">Qty</th><th style="width:80px">Unit</th><th style="width:140px">Unit price</th><th></th></tr></thead>
        <tbody>
          <tr>
            <td><input class="form-control form-control-sm" name="item_description[]" required></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="item_quantity[]" value="1"></td>
            <td><input class="form-control form-control-sm" name="item_uom[]"></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="item_price[]" value="0"></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger removeItem">&times;</button></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <button type="submit" class="btn btn-primary">Submit request</button>
</form>

<script>
document.getElementById('addItem').addEventListener('click', function () {
  const row = document.querySelector('#itemsTable tbody tr').cloneNode(true);
  row.querySelectorAll('input').forEach(i => { i.value = i.name.includes('quantity') ? '1' : (i.name.includes('price') ? '0' : ''); });
  document.querySelector('#itemsTable tbody').appendChild(row);
});
document.addEventListener('click', function (e) {
  if (e.target.classList.contains('removeItem')) {
    const rows = document.querySelectorAll('#itemsTable tbody tr');
    if (rows.length > 1) e.target.closest('tr').remove();
  }
});
</script>
