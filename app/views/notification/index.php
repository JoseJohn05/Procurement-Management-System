<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Notifications</h1><p class="text-muted mb-0">Approvals, bids, awards and deliveries</p></div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=password_change">Change password</a>
    <form method="post" action="<?= $base ?>index.php?route=notification_mark_all_post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <button class="btn btn-outline-secondary btn-sm" type="submit">Mark all as read</button>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <?php if (!$notifications): ?><div class="card-body text-muted">No notifications yet.</div><?php endif; ?>
  <?php foreach ($notifications as $n): ?>
    <div class="d-flex justify-content-between align-items-start border-bottom p-3 <?= $n['read_at'] ? 'bg-white' : 'bg-light' ?>">
      <div>
        <strong><?= htmlspecialchars($n['title']) ?></strong>
        <?php if ($n['body']): ?><div class="small text-muted"><?= htmlspecialchars($n['body']) ?></div><?php endif; ?>
        <div class="small text-muted mt-1"><?= htmlspecialchars($n['created_at']) ?></div>
      </div>
      <div class="d-flex gap-2 align-items-center">
        <?php if ($n['link']): ?><a class="btn btn-sm btn-outline-primary" href="<?= $base ?><?= htmlspecialchars($n['link']) ?>">Open</a><?php endif; ?>
        <?php if (!$n['read_at']): ?>
          <form method="post" action="<?= $base ?>index.php?route=notification_mark_read_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
            <button class="btn btn-sm btn-outline-secondary" type="submit">Mark read</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
