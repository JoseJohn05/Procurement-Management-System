<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Change password</h1><p class="text-muted mb-0">Update your account password</p></div>
</div>
<div class="card shadow-sm" style="max-width:560px">
  <div class="card-body">
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <form method="post" action="<?= $base ?>index.php?route=password_change_post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <div class="mb-3"><label class="form-label">Current password</label><input type="password" class="form-control" name="current_password" required></div>
      <div class="mb-3"><label class="form-label">New password</label><input type="password" class="form-control" name="new_password" minlength="8" required></div>
      <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" class="form-control" name="confirm_password" minlength="8" required></div>
      <button class="btn btn-primary" type="submit">Change password</button>
    </form>
  </div>
</div>
