<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1"><?= htmlspecialchars($order['reference']) ?></h1>
    <p class="text-muted mb-0"><?= htmlspecialchars($order['company_name']) ?> &middot; issued <?= htmlspecialchars($order['issued_at']) ?> &middot;
      <span class="badge bg-<?= $order['status'] === 'completed' ? 'success' : 'warning text-dark' ?>"><?= htmlspecialchars($order['status']) ?></span>
    </p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=orders">Back</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between"><strong>Items</strong><span>MWK <?= number_format((float)$order['total_amount'], 2) ?></span></div>
      <table class="table table-sm mb-0">
        <thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th class="text-end">Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr><td><?= htmlspecialchars($i['description']) ?></td><td><?= htmlspecialchars($i['quantity']) ?></td><td><?= number_format((float)$i['unit_price'], 2) ?></td><td class="text-end"><?= number_format((float)$i['quantity'] * (float)$i['unit_price'], 2) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Delivery tracking</strong></div>
      <div class="card-body">
        <?php if (!$deliveries): ?><p class="text-muted mb-0">No delivery record.</p><?php endif; ?>
        <?php foreach ($deliveries as $d): ?>
          <p><span class="badge bg-<?= $d['status'] === 'complete' ? 'success' : ($d['status'] === 'partial' ? 'warning text-dark' : 'secondary') ?>"><?= htmlspecialchars($d['status']) ?></span>
          <small class="text-muted d-block"><?= htmlspecialchars($d['received_at'] ?? 'Awaiting delivery') ?> &middot; <?= htmlspecialchars($d['received_by_name'] ?? '-') ?></small></p>
          <?php if ($d['note']): ?><p class="small"><?= nl2br(htmlspecialchars($d['note'])) ?></p><?php endif; ?>
        <?php endforeach; ?>

        <?php if ($canDeliver && $order['status'] !== 'completed'): ?>
          <form class="mt-3" method="post" action="<?= $base ?>index.php?route=order_deliver_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
            <div class="mb-2"><label class="form-label small">Note</label><textarea class="form-control form-control-sm" name="note" rows="2"></textarea></div>
            <div class="d-flex gap-2">
              <button class="btn btn-sm btn-outline-warning" name="status" value="partial" type="submit">Partial</button>
              <button class="btn btn-sm btn-success" name="status" value="complete" type="submit">Mark complete</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
