<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$filters = ['pending', 'verified', 'rejected'];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Invoice verification</h1><p class="text-muted mb-0">Supplier invoices awaiting finance review</p></div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body d-flex gap-2 flex-wrap">
    <a class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= $base ?>index.php?route=invoices">All</a>
    <?php foreach ($filters as $filter): ?>
      <a class="btn btn-sm <?= $status === $filter ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= $base ?>index.php?route=invoices&status=<?= $filter ?>"><?= ucfirst($filter) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Reference</th><th>Supplier</th><th>PO</th><th>Invoice no.</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (!$invoices): ?><tr><td colspan="7" class="text-center text-muted py-4">No invoices found.</td></tr><?php endif; ?>
      <?php foreach ($invoices as $invoice): ?>
        <tr>
          <td class="small"><?= htmlspecialchars($invoice['reference']) ?></td>
          <td class="fw-semibold"><?= htmlspecialchars($invoice['company_name']) ?></td>
          <td class="small"><?= htmlspecialchars($invoice['po_reference']) ?></td>
          <td><?= htmlspecialchars($invoice['invoice_no']) ?></td>
          <td class="text-end">MWK <?= number_format((float)$invoice['amount'], 2) ?></td>
          <td><span class="badge bg-<?= $invoice['status'] === 'verified' ? 'success' : ($invoice['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= htmlspecialchars($invoice['status']) ?></span></td>
          <td class="text-end">
            <?php if ($invoice['file_path']): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=invoice_file&id=<?= (int)$invoice['id'] ?>">File</a>
            <?php endif; ?>
            <?php if ($invoice['status'] === 'pending'): ?>
              <form class="d-inline" method="post" action="<?= $base ?>index.php?route=invoice_verify_post" onsubmit="return confirm('Confirm this invoice?')">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$invoice['id'] ?>">
                <input type="hidden" name="note" value="Verified by finance">
                <button class="btn btn-sm btn-success" name="status" value="verified" type="submit">Verify</button>
                <button class="btn btn-sm btn-outline-danger" name="status" value="rejected" type="submit">Reject</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
