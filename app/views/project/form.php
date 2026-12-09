<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">New project</h1><p class="text-muted mb-0">Assign a project manager for procurement approvals</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=projects">Back</a>
</div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card shadow-sm" style="max-width:680px">
  <div class="card-body">
    <form method="post" action="<?= $base ?>index.php?route=project_store">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <div class="row g-3">
        <div class="col-md-5"><label class="form-label">Code *</label><input class="form-control" name="code" required placeholder="BLDY-02"></div>
        <div class="col-md-7"><label class="form-label">Project name *</label><input class="form-control" name="name" required></div>
        <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
        <div class="col-md-7"><label class="form-label">Project manager</label>
          <select class="form-select" name="manager_user_id">
            <option value="">Unassigned</option>
            <?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5"><label class="form-label">Status</label>
          <select class="form-select" name="status"><option value="active">Active</option><option value="closed">Closed</option></select>
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Create project</button>
        <a class="btn btn-outline-secondary" href="<?= $base ?>index.php?route=projects">Cancel</a>
      </div>
    </form>
  </div>
</div>
