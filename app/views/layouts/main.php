<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$nav = [
    ['label' => 'Dashboard',      'route' => 'dashboard', 'icon' => 'bi-grid'],
    ['label' => 'Procurement',    'route' => 'requests', 'icon' => 'bi-file-earmark-text'],
    ['label' => 'Suppliers',      'route' => 'suppliers', 'icon' => 'bi-truck'],
    ['label' => 'Tenders & bids', 'route' => 'tenders', 'icon' => 'bi-gavel'],
    ['label' => 'Supplier evaluation', 'route' => 'evaluations', 'icon' => 'bi-stars'],
    ['label' => 'Purchase orders', 'route' => 'orders', 'icon' => 'bi-box-seam'],
    ['label' => 'Budgets',        'route' => '', 'icon' => 'bi-wallet2'],
    ['label' => 'Reports',        'route' => 'reports', 'icon' => 'bi-bar-chart'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($appName) ?></title>
  <link href="<?= $base ?>assets/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $base ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex min-vh-100">
  <aside class="sidebar p-3 d-none d-md-block">
    <a class="d-flex align-items-center mb-4 text-decoration-none text-white" href="<?= $base ?>index.php?route=dashboard">
      <span class="fs-4 me-2">&#9679;</span>
      <span class="fw-semibold">Built Environs<br><small class="text-white-50">Procurement System</small></span>
    </a>
    <nav class="nav flex-column gap-1">
      <?php foreach ($nav as $item): ?>
        <?php if ($item['route'] === ''): ?>
          <span class="nav-link text-white-50 disabled"><?= htmlspecialchars($item['label']) ?> <small>(soon)</small></span>
        <?php else: ?>
          <a class="nav-link text-white" href="<?= $base ?>index.php?route=<?= urlencode($item['route']) ?>"><?= htmlspecialchars($item['label']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </aside>

  <div class="flex-grow-1">
    <header class="navbar navbar-light bg-white border-bottom px-3">
      <a class="navbar-brand d-md-none" href="<?= $base ?>index.php?route=dashboard">Procurement System</a>
      <div class="ms-auto d-flex align-items-center gap-3">
        <?php $unread = \App\Services\NotificationService::unreadCount((int)$auth->id()); ?>
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=notifications">Notifications <?php if ($unread): ?><span class="badge bg-danger"><?= $unread ?></span><?php endif; ?></a>
        <span class="small text-muted d-none d-sm-inline"><?= htmlspecialchars($auth->user()['name'] ?? '') ?> &middot; <?= htmlspecialchars($auth->user()['role_name'] ?? '') ?></span>
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=logout">Sign out</a>
      </div>
    </header>
    <main class="p-4">
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= $base ?>assets/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>assets/js/index.js"></script>
</body>
</html>
