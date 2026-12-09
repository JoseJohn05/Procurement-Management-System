<?php
/** @var string $message */
/** @var string $base */
/** @var \App\Core\Auth $auth */
$roleName = $auth->check() ? (string)($auth->user()['role_name'] ?? 'Your account') : 'Guest';
?>
<div class="access-card">
  <div class="access-icon access-icon--denied" aria-hidden="true">!</div>
  <p class="access-code">403</p>
  <h1>Access restricted</h1>
  <p class="access-message"><?= htmlspecialchars($message) ?></p>
  <p class="access-hint">You are signed in as <strong><?= htmlspecialchars($roleName) ?></strong>. This area is not available to your role. If you believe this is a mistake, contact your system administrator.</p>
  <div class="access-actions">
    <?php if ($auth->check()): ?>
      <a class="btn btn-primary" href="<?= $base ?>index.php?route=dashboard">Back to dashboard</a>
      <a class="btn btn-outline-secondary" href="<?= $base ?>index.php?route=notifications">Notifications</a>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= $base ?>index.php?route=login">Go to sign in</a>
    <?php endif; ?>
  </div>
</div>
