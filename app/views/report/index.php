<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$d = $data ?? [];
$reports = [
    ['suppliers', 'Supplier registration report'],
    ['requests', 'Procurement request report'],
    ['budget', 'Budget utilisation report'],
    ['bidding', 'Bidding report'],
    ['monthly', 'Monthly procurement summary'],
    ['finance', 'Financial report'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Reports & analytics</h1><p class="text-muted mb-0">Procurement performance overview</p></div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=profile">My profile</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=audit">Audit log</a>
    <?php if (\App\Core\App::auth()->hasPermission('budgets.manage')): ?>
      <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>index.php?route=budgets">Manage budgets</a>
    <?php endif; ?>
    <?php if (\App\Core\App::auth()->hasPermission('users.manage')): ?>
      <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>index.php?route=users">Users</a>
      <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>index.php?route=roles">Role permissions</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Pending approvals</div><div class="display-6"><?= (int)($d['pending'] ?? 0) ?></div></div></div></div>
  <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Active tenders</div><div class="display-6"><?= (int)($d['tenderStats']['active'] ?? 0) ?></div></div></div></div>
  <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Awarded tenders</div><div class="display-6"><?= (int)($d['tenderStats']['completed'] ?? 0) ?></div></div></div></div>
</div>

<?php if (!empty($d['alerts'])): ?>
  <div class="card shadow-sm border-danger mb-4">
    <div class="card-header bg-white text-danger"><strong>Budget alerts</strong></div>
    <div class="card-body">
      <?php foreach ($d['alerts'] as $alert): ?>
        <div class="d-flex justify-content-between border-bottom py-2 small">
          <span><?= htmlspecialchars($alert['name'] . ' - ' . $alert['financial_year']) ?></span>
          <strong><?= htmlspecialchars($alert['utilisation']) ?>% committed</strong>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white"><strong>Expenditure by department</strong></div>
      <table class="table table-sm mb-0"><thead><tr><th>Department</th><th>Requests</th><th class="text-end">Amount (MWK)</th></tr></thead><tbody>
      <?php foreach (($d['expenditure'] ?? []) as $r): ?>
        <tr><td><?= htmlspecialchars($r['name']) ?></td><td><?= (int)$r['requests'] ?></td><td class="text-end"><?= number_format((float)($r['amount'] ?? 0), 2) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Budget utilisation</strong></div>
      <table class="table table-sm mb-0"><thead><tr><th>Department</th><th>Year</th><th>Committed / Total</th><th>Used</th></tr></thead><tbody>
      <?php foreach (($d['budgets'] ?? []) as $b): ?>
        <tr><td><?= htmlspecialchars($b['name']) ?></td><td><?= htmlspecialchars($b['financial_year']) ?></td>
          <td><?= number_format((float)$b['committed_amount'], 2) ?> / <?= number_format((float)$b['total_amount'], 2) ?></td>
          <td><?= htmlspecialchars($b['utilisation']) ?>%</td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white"><strong>Supplier performance</strong></div>
      <table class="table table-sm mb-0"><thead><tr><th>Supplier</th><th>Evaluations</th><th>Avg score</th></tr></thead><tbody>
      <?php foreach (($d['suppliers'] ?? []) as $s): ?>
        <tr><td><?= htmlspecialchars($s['company_name']) ?></td><td><?= (int)$s['evaluations'] ?></td><td><?= htmlspecialchars($s['avg_score'] ?? '-') ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white"><strong>Monthly procurement statistics</strong></div>
      <table class="table table-sm mb-0"><thead><tr><th>Month</th><th>Requests</th><th class="text-end">Amount</th></tr></thead><tbody>
      <?php foreach (($d['monthly'] ?? []) as $m): ?>
        <tr><td><?= htmlspecialchars($m['month']) ?></td><td><?= (int)$m['requests'] ?></td><td class="text-end"><?= number_format((float)($m['amount'] ?? 0), 2) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Downloadable reports</strong></div>
      <div class="card-body d-flex flex-wrap gap-2">
        <?php foreach ($reports as [$key, $label]): ?>
          <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>index.php?route=report_download&type=<?= $key ?>"><?= htmlspecialchars($label) ?> (CSV)</a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
