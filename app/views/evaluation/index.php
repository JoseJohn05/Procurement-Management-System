<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Supplier evaluation</h1><p class="text-muted mb-0">Weighted 5 Rs scoring with optional AI-written rationale</p></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=tenders">Back to tenders</a>
</div>

<?php if (!$tenders): ?>
  <div class="alert alert-info">No closed or awarded tenders to evaluate yet.</div>
<?php else: ?>
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><strong>Run evaluation</strong></div>
    <div class="card-body">
      <form method="post" action="<?= $base ?>index.php?route=evaluation_run_post" class="row g-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <div class="col-md-6">
          <label class="form-label small">Tender</label>
          <select class="form-select form-select-sm" name="tender_id" required>
            <?php foreach ($tenders as $t): ?><option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['reference'] . ' - ' . $t['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3"><button class="btn btn-primary btn-sm" type="submit">Score all bids</button></div>
      </form>
      <small class="text-muted d-block mt-2">Only criterion names, weights and scores are sent to the hosted LLM; no supplier names or prices.</small>
    </div>
  </div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Tender</th><th>Supplier</th><th>Bid price</th><th>Score</th><th>Model</th><th></th></tr></thead>
      <tbody>
      <?php if (!$evaluations): ?><tr><td colspan="6" class="text-center text-muted py-4">No evaluations yet.</td></tr><?php endif; ?>
      <?php foreach ($evaluations as $e): ?>
        <tr>
          <td><?= htmlspecialchars($e['tender_title']) ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($e['company_name']) ?></td>
          <td>MWK <?= number_format((float)$e['total_price'], 2) ?></td>
          <td><strong><?= htmlspecialchars($e['total_score']) ?></strong> / 100</td>
          <td class="small text-muted"><?= htmlspecialchars($e['model']) ?></td>
          <td><a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=evaluation_show&id=<?= (int)$e['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
