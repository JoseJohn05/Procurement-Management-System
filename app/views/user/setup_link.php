<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Account setup link</h1><p class="text-muted mb-0">Give this one-time link privately to <?= htmlspecialchars($target['name']) ?></p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=users">Back to users</a>
</div>

<div class="card shadow-sm" style="max-width:760px">
  <div class="card-body">
    <?php if (!empty($emailSent)): ?>
      <div class="alert alert-success py-2">The link was also emailed to the user's registered address.</div>
    <?php else: ?>
      <div class="alert alert-warning py-2">Email delivery is not configured or failed. Copy this link and send it privately.</div>
    <?php endif; ?>
    <div class="alert alert-info py-2">
      This link works once and expires in <?= (int)$hours ?> hours. It is shown only now.
    </div>
    <label class="form-label small">One-time setup link</label>
    <input class="form-control form-control-sm" id="setupLink" readonly value="<?= htmlspecialchars($link) ?>">
    <button class="btn btn-primary btn-sm mt-3" type="button" onclick="navigator.clipboard.writeText(document.getElementById('setupLink').value)">Copy link</button>
  </div>
</div>
