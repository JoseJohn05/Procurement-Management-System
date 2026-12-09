<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Users</h1><p class="text-muted mb-0">Accounts, roles and access</p></div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=roles">Role permissions</a>
    <a class="btn btn-primary btn-sm" href="<?= $base ?>index.php?route=user_create">New user</a>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="fw-semibold"><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= htmlspecialchars($u['role_name']) ?></td>
          <td><?= htmlspecialchars($u['department_name'] ?? $u['company_name'] ?? '-') ?></td>
          <td><span class="badge bg-<?= $u['active'] ? 'success' : 'secondary' ?>"><?= $u['active'] ? 'active' : 'disabled' ?></span></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=user_edit&id=<?= (int)$u['id'] ?>">Edit</a>
            <form class="d-inline" method="post" action="<?= $base ?>index.php?route=user_reset_post" onsubmit="return confirm('Reset password for <?= htmlspecialchars($u['name'], ENT_QUOTES) ?>?')">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <input type="hidden" name="new_password" value="Temp@12345">
              <button class="btn btn-sm btn-outline-dark" type="submit">Reset password</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted small mt-2">Password reset sets the temporary password <code>Temp@12345</code>. Ask the user to change it after signing in.</p>
