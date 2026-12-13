<?php $base = ''; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">AI health</h1><p class="text-muted mb-0">Gemini availability and feature switches.</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=admin">Admin console</a>
</div>
<div class="row g-3">
  <div class="col-md-6"><div class="card shadow-sm"><div class="card-body">
    <h2 class="h6">Provider</h2>
    <p class="mb-1"><strong><?= $enabled ? 'Enabled' : 'Disabled' ?></strong></p>
    <p class="text-muted small mb-0">Template fallback remains available when Gemini is disabled or fails.</p>
  </div></div></div>
  <div class="col-md-6"><div class="card shadow-sm"><div class="card-body">
    <h2 class="h6">Last successful call</h2>
    <p><?= $success ? htmlspecialchars($success['created_at']) : 'No successful call recorded.' ?></p>
    <h2 class="h6">Last failure</h2>
    <p class="mb-0"><?= $failure ? htmlspecialchars($failure['created_at']) : 'No failure recorded.' ?></p>
  </div></div></div>
</div>
<div class="card shadow-sm mt-3"><div class="card-body">
  <h2 class="h6">Feature switches</h2>
  <?php foreach ($features as $name => $enabledFeature): ?>
    <span class="badge <?= $enabledFeature ? 'bg-success' : 'bg-secondary' ?> me-1"><?= htmlspecialchars($name) ?>: <?= $enabledFeature ? 'on' : 'off' ?></span>
  <?php endforeach; ?>
</div></div>
