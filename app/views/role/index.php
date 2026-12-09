<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Role permissions</h1><p class="text-muted mb-0">Control what each role can do</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=users">Back to users</a>
</div>

<?php if (empty($roles)): ?>
  <div class="alert alert-info">No roles found.</div>
<?php else: ?>
  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-light"><tr><th>Role</th><th>Slug</th><th>Permissions</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($roles as $role): ?>
          <?php $slugs = $assigned[(int)$role['id']] ?? []; sort($slugs); ?>
          <tr>
            <td class="fw-semibold"><?= htmlspecialchars($role['name']) ?></td>
            <td><code><?= htmlspecialchars($role['slug']) ?></code></td>
            <td>
              <span class="badge bg-secondary mb-1"><?= (int)$role['permission_count'] ?> assigned</span>
              <div class="d-flex flex-wrap gap-1">
                <?php foreach ($slugs as $slug): ?>
                  <span class="badge bg-light text-dark border"><?= htmlspecialchars($slug) ?></span>
                <?php endforeach; ?>
              </div>
            </td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= $base ?>index.php?route=role_edit&id=<?= (int)$role['id'] ?>">Edit permissions</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
