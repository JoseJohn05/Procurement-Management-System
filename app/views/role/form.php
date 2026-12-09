<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1">Permissions: <?= htmlspecialchars($role['name']) ?></h1>
    <p class="text-muted mb-0">Tick the actions this role may perform</p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=roles">Back</a>
</div>

<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="alert alert-warning py-2">
  Users keep the permissions from their current session. They must <strong>sign out and sign in again</strong> after a change.
</div>

<div class="card shadow-sm" style="max-width:820px">
  <div class="card-body">
    <form method="post" action="<?= $base ?>index.php?route=role_update_post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)$role['id'] ?>">
      <div class="row g-2">
        <?php foreach ($permissions as $permission): ?>
          <?php $checked = in_array((int)$permission['id'], $selected, true); ?>
          <div class="col-md-6">
            <label class="d-flex gap-2 align-items-start border rounded p-2 h-100">
              <input type="checkbox" class="mt-1" name="permissions[]" value="<?= (int)$permission['id'] ?>" <?= $checked ? 'checked' : '' ?>>
              <span>
                <code><?= htmlspecialchars($permission['slug']) ?></code>
                <?php if ($permission['description']): ?>
                  <span class="d-block small text-muted"><?= htmlspecialchars($permission['description']) ?></span>
                <?php endif; ?>
              </span>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Save permissions</button>
        <a class="btn btn-outline-secondary" href="<?= $base ?>index.php?route=roles">Cancel</a>
      </div>
    </form>
  </div>
</div>
