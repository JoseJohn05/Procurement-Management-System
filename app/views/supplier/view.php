<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$canVerify = \App\Core\App::auth()->hasPermission('suppliers.verify');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1"><?= htmlspecialchars($supplier['company_name']) ?></h1>
    <p class="text-muted mb-0">
      <?= htmlspecialchars($supplier['registration_no'] ?: 'No registration number') ?> &middot;
      <span class="badge bg-<?= $supplier['status'] === 'verified' ? 'success' : ($supplier['status'] === 'pending' ? 'warning text-dark' : 'danger') ?>"><?= htmlspecialchars($supplier['status']) ?></span>
    </p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=suppliers">Back</a>
</div>

<div class="row g-4">
  <div class="col-md-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white"><strong>Company details</strong></div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= htmlspecialchars($supplier['email']) ?></dd>
          <dt class="col-sm-4">Tax ID</dt><dd class="col-sm-8"><?= htmlspecialchars($supplier['tax_id'] ?: '-') ?></dd>
          <dt class="col-sm-4">Product categories</dt>
          <dd class="col-sm-8">
            <?php if ($categoryNames): ?>
              <?php foreach ($categoryNames as $name): ?><span class="badge bg-light text-dark border me-1 mb-1"><?= htmlspecialchars($name) ?></span><?php endforeach; ?>
            <?php else: ?>Not specified<?php endif; ?>
          </dd>
          <dt class="col-sm-4">Phone</dt><dd class="col-sm-8"><?= htmlspecialchars($supplier['phone'] ?: '-') ?></dd>
          <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= nl2br(htmlspecialchars($supplier['address'] ?: '-')) ?></dd>
          <dt class="col-sm-4">Registered</dt><dd class="col-sm-8"><?= htmlspecialchars($supplier['created_at']) ?></dd>
          <?php if ($supplier['verified_at']): ?>
            <dt class="col-sm-4">Verified</dt><dd class="col-sm-8"><?= htmlspecialchars($supplier['verified_at']) ?></dd>
          <?php endif; ?>
        </dl>
        <?php if ($canVerify && $supplier['status'] === 'pending'): ?>
          <form class="d-flex gap-2 mt-3" method="post" action="<?= $base ?>index.php?route=supplier_verify_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($supplier_csrf ?? '') ?>">
            <input type="hidden" name="id" value="<?= (int)$supplier['id'] ?>">
            <button class="btn btn-success btn-sm" name="status" value="verified" type="submit">Approve registration</button>
            <button class="btn btn-outline-danger btn-sm" name="status" value="rejected" type="submit">Reject</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white"><strong>Submitted documents</strong></div>
      <div class="card-body">
        <?php if (!$documents): ?>
          <p class="text-muted mb-0">No documents were uploaded.</p>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($documents as $doc): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                <span><?= htmlspecialchars($doc['original_name']) ?> <small class="text-muted">(<?= htmlspecialchars($doc['doc_type']) ?>)</small></span>
                <span class="badge bg-secondary"><?= htmlspecialchars($doc['status']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
