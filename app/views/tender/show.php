<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1"><?= htmlspecialchars($tender['title']) ?> <small class="text-muted fs-6"><?= htmlspecialchars($tender['reference']) ?></small></h1>
    <p class="text-muted mb-0"><?= htmlspecialchars($tender['department_name']) ?> &middot; closes <?= htmlspecialchars($tender['closing_at']) ?> &middot;
      <span class="badge bg-<?= $tender['status'] === 'published' ? 'success' : ($tender['status'] === 'awarded' ? 'primary' : 'secondary') ?>"><?= htmlspecialchars($tender['status']) ?></span>
    </p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=tenders">Back</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm mb-3">
      <div class="card-header bg-white"><strong>Tender details</strong></div>
      <div class="card-body">
        <p><?= nl2br(htmlspecialchars($tender['description'] ?: 'No description provided.')) ?></p>
        <p class="text-muted small mb-0">Opens <?= htmlspecialchars($tender['opening_at']) ?> &middot; Created by <?= htmlspecialchars($tender['created_by_name']) ?></p>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-header bg-white"><strong>Documents</strong></div>
      <div class="card-body">
        <?php if (!$documents): ?><p class="text-muted mb-0">No documents uploaded.</p><?php endif; ?>
        <?php foreach ($documents as $d): ?>
          <div class="small mb-1"><?= htmlspecialchars($d['original_name']) ?></div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($canManage): ?>
      <div class="card shadow-sm">
        <div class="card-header bg-white"><strong>Manage tender</strong></div>
        <div class="card-body d-flex gap-2">
          <?php if ($tender['status'] === 'draft'): ?>
            <form method="post" action="<?= $base ?>index.php?route=tender_publish_post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$tender['id'] ?>">
              <button class="btn btn-success btn-sm" type="submit">Publish & invite suppliers</button>
            </form>
          <?php elseif ($tender['status'] === 'published'): ?>
            <form method="post" action="<?= $base ?>index.php?route=tender_close_post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$tender['id'] ?>">
              <button class="btn btn-outline-dark btn-sm" type="submit">Close bidding</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-5">
    <?php if ($canBid): ?>
      <div class="card shadow-sm border-primary mb-3">
        <div class="card-header bg-white"><strong>Submit your bid</strong></div>
        <div class="card-body">
          <form method="post" action="<?= $base ?>index.php?route=tender_bid_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$tender['id'] ?>">
            <div class="row g-2">
              <div class="col-6"><label class="form-label small">Total price (MWK)</label><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="total_price" required></div>
              <div class="col-6"><label class="form-label small">Lead time (days)</label><input type="number" min="0" class="form-control form-control-sm" name="lead_time_days" value="0"></div>
              <div class="col-12"><label class="form-label small">Notes</label><textarea class="form-control form-control-sm" name="notes" rows="2"></textarea></div>
              <div class="col-12"><label class="form-label small">Bid items (one per line)</label>
                <input class="form-control form-control-sm mb-1" name="item_description[]" placeholder="Description">
                <div class="d-flex gap-1"><input type="number" class="form-control form-control-sm" name="item_quantity[]" value="1" placeholder="Qty"><input type="number" class="form-control form-control-sm" name="item_price[]" value="0" placeholder="Unit price"></div>
              </div>
            </div>
            <button class="btn btn-primary btn-sm mt-3" type="submit">Submit sealed bid</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong><?= $canManage ? 'Bids received' : 'Bidding status' ?></strong></div>
      <div class="card-body">
        <?php if (!$bids): ?><p class="text-muted mb-0">No bids submitted yet.</p><?php endif; ?>
        <?php foreach ($bids as $b): ?>
          <div class="d-flex justify-content-between small border-bottom py-2">
            <span><?= htmlspecialchars($b['company_name']) ?> <small class="text-muted"><?= htmlspecialchars($b['status']) ?></small></span>
            <strong>MWK <?= number_format((float)$b['total_price'], 2) ?></strong>
          </div>
        <?php endforeach; ?>
        <?php if ($invites): ?>
          <hr><small class="text-muted">Invited: <?= count($invites) ?> suppliers</small>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
