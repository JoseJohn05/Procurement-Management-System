<?php
/** @var string $message */
/** @var string $base */
/** @var \App\Core\Auth $auth */
?>
<div class="access-card">
  <div class="access-icon access-icon--missing" aria-hidden="true">?</div>
  <p class="access-code">404</p>
  <h1>Page not found</h1>
  <p class="access-message"><?= htmlspecialchars($message) ?></p>
  <p class="access-hint">The link may be out of date, or the record may have been removed. Use the button below to return somewhere familiar.</p>
  <div class="access-actions">
    <?php if ($auth->check()): ?>
      <a class="btn btn-primary" href="<?= $base ?>index.php?route=dashboard">Back to dashboard</a>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= $base ?>index.php?route=login">Go to sign in</a>
    <?php endif; ?>
  </div>
</div>
