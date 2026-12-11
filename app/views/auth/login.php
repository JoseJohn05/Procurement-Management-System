<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="container">
  <div class="row justify-content-center align-items-center" style="min-height:100vh">
    <div class="col-12 col-sm-8 col-md-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 mb-1">Procurement Management System</h1>
          <p class="text-muted small mb-4">Built Environs Ltd</p>

          <?php if ($activated): ?>
            <div class="alert alert-success py-2">Your password is set. You can now sign in.</div>
          <?php endif; ?>
          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="post" action="<?= $base ?>index.php?route=login_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <div class="mb-3">
              <label for="email" class="form-label">Email address</label>
              <input type="email" class="form-control" id="email" name="email" required autofocus placeholder="you@built-environs.mw">
            </div>
            <div class="mb-3">
              <label for="password" class="form-label">Password</label>
              <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign in</button>
          </form>
          <?php if (!empty($bootstrap)): ?>
            <div class="alert alert-info py-2 mt-3 mb-0">First time here? <a href="<?= $base ?>index.php?route=bootstrap">Set up the administrator account</a>.</div>
          <?php endif; ?>
          <p class="text-muted small mt-3 mb-0">Demo: admin@built-environs.mw / Admin@123</p>
        </div>
      </div>
    </div>
  </div>
</div>
