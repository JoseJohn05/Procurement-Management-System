<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$canVerify = \App\Core\App::auth()->hasPermission('suppliers.verify');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Suppliers</h1><p class="text-muted mb-0">Registration and verification</p></div>
  <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>index.php?route=supplier_register">Registration form</a>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr><th>Company</th><th>Registration no.</th><th>Email</th><th>Status</th><th>Registered</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($suppliers as $s): ?>
        <tr>
          <td class="fw-semibold"><?= htmlspecialchars($s['company_name']) ?></td>
          <td><?= htmlspecialchars($s['registration_no'] ?: '-') ?></td>
          <td><?= htmlspecialchars($s['email']) ?></td>
          <td><span class="badge bg-<?= $s['status'] === 'verified' ? 'success' : ($s['status'] === 'pending' ? 'warning text-dark' : ($s['status'] === 'blacklisted' ? 'dark' : 'danger')) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
          <td class="small text-muted"><?= htmlspecialchars($s['created_at']) ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=supplier_view&id=<?= (int)$s['id'] ?>">View</a>
            <?php if ($canVerify && $s['status'] === 'pending'): ?>
              <form class="d-inline" method="post" action="<?= $base ?>index.php?route=supplier_verify_post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($supplier_csrf ?? '') ?>">
                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                <button class="btn btn-sm btn-success" name="status" value="verified" type="submit">Approve</button>
                <button class="btn btn-sm btn-outline-danger" name="status" value="rejected" type="submit">Reject</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
