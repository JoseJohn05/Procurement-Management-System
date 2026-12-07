<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$cards = [
    ['label' => 'Procurement requests', 'value' => $stats['requests'],         'tone' => 'primary'],
    ['label' => 'Pending approvals',   'value' => $stats['pending_approvals'], 'tone' => 'warning'],
    ['label' => 'Suppliers',           'value' => $stats['suppliers'],         'tone' => 'success'],
    ['label' => 'Suppliers pending',   'value' => $stats['pending_suppliers'], 'tone' => 'info'],
    ['label' => 'Open tenders',        'value' => $stats['open_tenders'],      'tone' => 'dark'],
    ['label' => 'Purchase orders',     'value' => $stats['purchase_orders'],   'tone' => 'secondary'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1">Welcome, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="text-muted mb-0">Signed in as <?= htmlspecialchars($user['role_name']) ?></p>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($cards as $card): ?>
    <div class="col-6 col-lg-4 col-xl-3">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="text-muted small"><?= htmlspecialchars($card['label']) ?></div>
          <div class="display-6 fw-semibold text-<?= $card['tone'] ?>"><?= (int)$card['value'] ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card shadow-sm mt-4">
  <div class="card-header bg-white"><strong>Demo accounts</strong></div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead>
        <tbody>
          <tr><td>Administrator</td><td>admin@built-environs.mw</td><td>Admin@123</td></tr>
          <tr><td>Procurement Officer</td><td>officer@built-environs.mw</td><td>Officer@123</td></tr>
          <tr><td>Procurement Manager</td><td>manager@built-environs.mw</td><td>Manager@123</td></tr>
          <tr><td>Finance Officer</td><td>finance@built-environs.mw</td><td>Finance@123</td></tr>
          <tr><td>Requester</td><td>staff@built-environs.mw</td><td>Staff@123</td></tr>
          <tr><td>Supplier</td><td>supplier@chikondi.mw</td><td>Supplier@123</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
