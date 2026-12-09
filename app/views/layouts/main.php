<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$nav = [
    ['label' => 'Dashboard',      'route' => 'dashboard'],
    ['label' => 'Procurement',    'route' => 'requests'],
    ['label' => 'Suppliers',      'route' => 'suppliers'],
    ['label' => 'Tenders & bids', 'route' => 'tenders'],
    ['label' => 'Supplier evaluation', 'route' => 'evaluations'],
    ['label' => 'Purchase orders', 'route' => 'orders'],
    ['label' => 'Budgets',        'route' => (\App\Core\App::auth()->hasPermission('budgets.manage') || \App\Core\App::auth()->hasPermission('reports.view')) ? 'budgets' : ''],
    ['label' => 'Reports',        'route' => 'reports'],
];
$currentRoute = (string)($_GET['route'] ?? '');
$section = match (true) {
    str_starts_with($currentRoute, 'request') => 'requests',
    str_starts_with($currentRoute, 'supplier') => 'suppliers',
    str_starts_with($currentRoute, 'tender') => 'tenders',
    str_starts_with($currentRoute, 'evaluation') => 'evaluations',
    str_starts_with($currentRoute, 'order') => 'orders',
    str_starts_with($currentRoute, 'report') => 'reports',
    default => $currentRoute,
};
$documentTitle = !empty($pageTitle) ? $pageTitle . ' · ' . $appName : $appName;
$unread = \App\Services\NotificationService::unreadCount((int)$auth->id());
$noticeLabel = 'Notifications' . ($unread > 0 ? ', ' . $unread . ' unread' : '');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($documentTitle) ?></title>
  <link href="<?= $base ?>assets/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $base ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="d-flex min-vh-100">
  <aside class="sidebar p-3 d-none d-md-block">
    <a class="d-flex align-items-center mb-4 text-decoration-none text-white" href="<?= $base ?>index.php?route=dashboard">
      <span class="fs-4 me-2" aria-hidden="true">&#9679;</span>
      <span class="fw-semibold">Built Environs<br><span class="brand-sub">Procurement System</span></span>
    </a>
    <nav class="nav flex-column gap-1" aria-label="Primary">
      <?php foreach ($nav as $item): ?>
        <?php if ($item['route'] === ''): ?>
          <span class="nav-link text-white-50 disabled" aria-disabled="true"><?= htmlspecialchars($item['label']) ?> <small>(soon)</small></span>
        <?php else: ?>
          <a class="nav-link text-white<?= $section === $item['route'] ? ' active' : '' ?>" href="<?= $base ?>index.php?route=<?= urlencode($item['route']) ?>"<?= $section === $item['route'] ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </aside>

  <div class="flex-grow-1 d-flex flex-column min-w-0">
    <header class="navbar navbar-light bg-white border-bottom px-3 gap-2">
      <details class="mobile-nav d-md-none">
        <summary>Menu</summary>
        <nav aria-label="Primary">
          <?php foreach ($nav as $item): ?>
            <?php if ($item['route'] === ''): ?>
              <span class="mobile-nav__soon"><?= htmlspecialchars($item['label']) ?> (soon)</span>
            <?php else: ?>
              <a href="<?= $base ?>index.php?route=<?= urlencode($item['route']) ?>"<?= $section === $item['route'] ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label']) ?></a>
            <?php endif; ?>
          <?php endforeach; ?>
        </nav>
      </details>
      <a class="navbar-brand d-md-none mb-0" href="<?= $base ?>index.php?route=dashboard">Procurement</a>
      <div class="ms-auto d-flex align-items-center gap-2 gap-sm-3">
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=notifications"><?= htmlspecialchars($noticeLabel) ?></a>
        <span class="small text-muted d-none d-sm-inline"><?= htmlspecialchars($auth->user()['name'] ?? '') ?> &middot; <?= htmlspecialchars($auth->user()['role_name'] ?? '') ?></span>
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=logout">Sign out</a>
      </div>
    </header>
    <main class="p-3 p-md-4" id="main" tabindex="-1">
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= $base ?>assets/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>assets/js/index.js"></script>
</body>
</html>
