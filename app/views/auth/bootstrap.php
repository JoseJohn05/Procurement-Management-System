<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 mb-1">First-time administrator setup</h1>
          <p class="text-muted small mb-4">Welcome, Benjamin Katola. Create your own password to activate the administrator account. This page closes once setup is complete.</p>

          <?php if ($error !== ''): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>

          <form method="post" action="<?= $base ?>index.php?route=bootstrap_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <div class="mb-3"><label class="form-label">Your password</label><input type="password" class="form-control" name="password" minlength="<?= (int)$min ?>" maxlength="<?= (int)$max ?>" required></div>
            <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" class="form-control" name="confirm_password" minlength="<?= (int)$min ?>" maxlength="<?= (int)$max ?>" required></div>
            <small class="text-muted d-block mb-3">Use at least <?= (int)$min ?> characters — a short passphrase is fine. Avoid common passwords.</small>
            <button type="submit" class="btn btn-primary w-100">Activate administrator account</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
