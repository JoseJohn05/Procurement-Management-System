<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 mb-1">Set your password</h1>
          <p class="text-muted small mb-4">Hello <?= htmlspecialchars($user['name']) ?> — choose your own password to activate your account.</p>

          <?php if ($error !== ''): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>

          <form method="post" action="<?= $base ?>index.php?route=account_setup_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <div class="mb-3"><label class="form-label">New password</label><input type="password" class="form-control" name="password" minlength="<?= \App\Core\Security::minLength() ?>" maxlength="<?= \App\Core\Security::maxLength() ?>" required></div>
            <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" class="form-control" name="confirm_password" minlength="<?= \App\Core\Security::minLength() ?>" maxlength="<?= \App\Core\Security::maxLength() ?>" required></div>
            <small class="text-muted d-block mb-3">At least <?= \App\Core\Security::minLength() ?> characters. Use something only you know.</small>
            <button type="submit" class="btn btn-primary w-100">Activate account</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
