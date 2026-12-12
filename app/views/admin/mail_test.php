<?php
$base = ''; // relative URLs work on any host/path
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">SMTP test</h1><p class="text-muted mb-0">Send a test message using the configured mail sender</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=admin">Back to admin console</a>
</div>

<?php if ($result === true): ?>
  <div class="alert alert-success">Test email sent successfully to <?= htmlspecialchars($recipient) ?>.</div>
<?php elseif ($result === false): ?>
  <div class="alert alert-danger">Sending failed. Check <code>app/storage/logs/mail.log</code> for the SMTP error.</div>
<?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-warning"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card shadow-sm" style="max-width:640px">
  <div class="card-body">
    <p class="small text-muted">SMTP is currently <strong><?= $enabled ? 'enabled' : 'disabled' ?></strong>. A Gmail app password must be exactly 16 characters with no spaces.</p>
    <form method="post" action="<?= $base ?>index.php?route=mail_test_post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <label class="form-label">Send test email to</label>
      <input type="email" class="form-control" name="recipient" required value="<?= htmlspecialchars($recipient) ?>">
      <small class="text-muted d-block mt-1">If <code>test_recipient</code> is set in config, all messages are redirected there.</small>
      <button class="btn btn-primary mt-3" type="submit">Send test email</button>
    </form>
  </div>
</div>
