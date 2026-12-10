<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$render = function (int $parentId) use (&$render, $children, $base): void {
    $items = $children[$parentId] ?? [];
    if (!$items) {
        return;
    }
    echo '<ul class="org-tree">';
    foreach ($items as $person) {
        echo '<li><div class="org-node">';
        echo '<strong>' . htmlspecialchars($person['name']) . '</strong>';
        echo '<span class="small text-muted d-block">' . htmlspecialchars($person['designation_name'] ?? 'Unassigned') . '</span>';
        echo '<span class="small text-muted d-block">' . htmlspecialchars($person['email']) . '</span>';
        echo '</div>';
        $render((int)$person['id']);
        echo '</li>';
    }
    echo '</ul>';
};
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Organisation</h1><p class="text-muted mb-0">Built Environs reporting structure</p></div>
</div>
<div class="card shadow-sm p-4">
  <?php $render(0); ?>
</div>
