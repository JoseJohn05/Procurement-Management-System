<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$menuAuth = \App\Core\App::auth();
$can = static fn(string $slug): bool => $menuAuth->hasPermission($slug);
$isSupplier = $menuAuth->hasRole('supplier');
$supplierId = (int)($menuAuth->user()['supplier_id'] ?? 0);

// Only show navigation the current role can actually open.
$nav = [];
if ($can('users.manage')) {
    $nav[] = ['label' => 'Admin console', 'route' => 'admin', 'section' => 'admin'];
}
$nav[] = ['label' => 'Dashboard', 'route' => 'dashboard', 'section' => 'dashboard'];
$nav[] = ['label' => 'Organisation', 'route' => 'organisation', 'section' => 'organisation'];
if ($can('requests.view_all') || $can('requests.view_own')) {
    $nav[] = ['label' => 'Procurement', 'route' => 'requests', 'section' => 'requests'];
}
if ($can('users.manage') || $menuAuth->hasRole('project_manager')) {
    $nav[] = ['label' => 'Projects', 'route' => 'projects', 'section' => 'projects'];
}
if ($can('suppliers.manage')) {
    $nav[] = ['label' => 'Suppliers', 'route' => 'suppliers', 'section' => 'suppliers'];
} elseif ($isSupplier && $supplierId > 0) {
    $nav[] = ['label' => 'My supplier profile', 'route' => 'supplier_view&id=' . $supplierId, 'section' => 'suppliers'];
}
if ($can('tenders.manage') || $isSupplier) {
    $nav[] = ['label' => 'Tenders & bids', 'route' => 'tenders', 'section' => 'tenders'];
}
if ($can('bids.evaluate')) {
    $nav[] = ['label' => 'Supplier evaluation', 'route' => 'evaluations', 'section' => 'evaluations'];
}
if ($can('po.manage') || $isSupplier) {
    $nav[] = ['label' => 'Purchase orders', 'route' => 'orders', 'section' => 'orders'];
}
if ($can('budgets.manage') || $can('reports.view')) {
    $nav[] = ['label' => 'Budgets', 'route' => 'budgets', 'section' => 'budgets'];
}
if ($can('invoices.verify')) {
    $nav[] = ['label' => 'Invoices', 'route' => 'invoices', 'section' => 'invoices'];
}
if ($can('reports.view')) {
    $nav[] = ['label' => 'Reports', 'route' => 'reports', 'section' => 'reports'];
}

$currentRoute = (string)($_GET['route'] ?? '');
$section = match (true) {
    str_starts_with($currentRoute, 'request') => 'requests',
    str_starts_with($currentRoute, 'supplier') => 'suppliers',
    str_starts_with($currentRoute, 'tender') => 'tenders',
    str_starts_with($currentRoute, 'evaluation') => 'evaluations',
    str_starts_with($currentRoute, 'order') => 'orders',
    str_starts_with($currentRoute, 'budget') => 'budgets',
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
        <?php $active = $section === $item['section']; ?>
        <a class="nav-link text-white<?= $active ? ' active' : '' ?>" href="<?= htmlspecialchars(\App\Core\App::url($item['route'])) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label']) ?></a>
      <?php endforeach; ?>
    </nav>
  </aside>

  <div class="flex-grow-1 d-flex flex-column min-w-0">
    <header class="navbar navbar-light bg-white border-bottom px-3 gap-2">
      <details class="mobile-nav d-md-none">
        <summary>Menu</summary>
        <nav aria-label="Primary">
          <?php foreach ($nav as $item): ?>
            <?php $active = $section === $item['section']; ?>
            <a href="<?= htmlspecialchars(\App\Core\App::url($item['route'])) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label']) ?></a>
          <?php endforeach; ?>
        </nav>
      </details>
      <a class="navbar-brand d-md-none mb-0" href="<?= $base ?>index.php?route=dashboard">Procurement</a>
      <div class="ms-auto d-flex align-items-center gap-2 gap-sm-3">
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=notifications"><?= htmlspecialchars($noticeLabel) ?></a>
        <?php $avatar = $menuAuth->user()['picture'] ?? null; ?>
        <a class="text-decoration-none d-flex align-items-center gap-2" href="<?= htmlspecialchars(\App\Core\App::url('profile')) ?>" title="My profile">
          <?php if ($avatar): ?>
            <img class="header-avatar" src="<?= htmlspecialchars($base) ?>index.php?route=profile_picture&id=<?= (int)$menuAuth->id() ?>" alt="Profile picture">
          <?php else: ?>
            <span class="header-avatar header-avatar--placeholder" aria-hidden="true"><?= strtoupper(substr((string)($menuAuth->user()['name'] ?? '?'), 0, 1)) ?></span>
          <?php endif; ?>
          <span class="small text-muted d-none d-sm-inline"><?= htmlspecialchars($auth->user()['name'] ?? '') ?> &middot; <?= htmlspecialchars($auth->user()['role_name'] ?? '') ?></span>
        </a>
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
