<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$editing = $user !== null;
$action = $editing ? 'user_update_post' : 'user_store';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1"><?= $editing ? 'Edit user' : 'New user' ?></h1><p class="text-muted mb-0">Account and access details</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=users">Back</a>
</div>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card shadow-sm" style="max-width:720px">
  <div class="card-body">
    <form method="post" action="<?= $base ?>index.php?route=<?= $action ?>">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><?php endif; ?>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Name *</label><input class="form-control" name="name" required value="<?= htmlspecialchars($user['name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Email *</label><input type="email" class="form-control" name="email" required value="<?= htmlspecialchars($user['email'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Role *</label>
          <select class="form-select" name="role_id" required>
            <option value="">Select...</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int)$r['id'] ?>" <?= $editing && (int)$user['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Department</label>
          <select class="form-select" name="department_id">
            <option value="">None</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= $editing && (int)($user['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (!$editing): ?>
          <div class="col-12"><label class="form-label">Temporary password *</label><input class="form-control" name="password" minlength="<?= \App\Core\Security::minLength() ?>" maxlength="<?= \App\Core\Security::maxLength() ?>" required></div>
        <?php else: ?>
          <div class="col-md-6">
            <label class="form-label">Account status</label>
            <select class="form-select" name="active">
              <option value="1" <?= $user['active'] ? 'selected' : '' ?>>Active</option>
              <option value="0" <?= !$user['active'] ? 'selected' : '' ?>>Disabled</option>
            </select>
          </div>
        <?php endif; ?>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create user' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $base ?>index.php?route=users">Cancel</a>
      </div>
    </form>
  </div>
</div>
