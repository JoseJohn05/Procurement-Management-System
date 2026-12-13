<?php
$base = ''; // relative URLs work on any host/path
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1"><?= htmlspecialchars($request['title']) ?> <small class="text-muted fs-6"><?= htmlspecialchars($request['reference']) ?></small></h1>
    <p class="text-muted mb-0">
      <?= htmlspecialchars($request['requester_name']) ?> &middot; <?= htmlspecialchars($request['department_name']) ?> &middot;
      <span class="badge bg-<?= $request['status'] === 'approved' ? 'success' : ($request['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= htmlspecialchars(str_replace('_', ' ', $request['status'])) ?></span>
    </p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=requests">Back</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm mb-3">
      <div class="card-header bg-white"><strong>Details</strong></div>
      <div class="card-body">
        <p class="mb-2"><?= nl2br(htmlspecialchars($request['description'] ?: 'No description.')) ?></p>
        <dl class="row mb-0">
          <dt class="col-sm-4">Budget</dt><dd class="col-sm-8"><?= htmlspecialchars($request['financial_year'] ?: '-') ?></dd>
          <dt class="col-sm-4">Project</dt><dd class="col-sm-8"><?= htmlspecialchars($request['project_code'] ? ($request['project_code'] . ' - ' . $request['project_name']) : 'Not project-related') ?></dd>
          <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= htmlspecialchars($request['category_name'] ?: 'Not specified') ?></dd>
          <dt class="col-sm-4">Contract / service</dt><dd class="col-sm-8"><?= $request['contract_related'] ? 'Yes' : 'No' ?></dd>
          <dt class="col-sm-4">Total amount</dt><dd class="col-sm-8 fw-semibold">MWK <?= number_format((float)$request['total_amount'], 2) ?></dd>
          <dt class="col-sm-4">Budget verified</dt>
          <dd class="col-sm-8">
            <?php if ($request['budget_verified_at']): ?>
              <span class="badge bg-success">Verified</span> <small class="text-muted"><?= htmlspecialchars($request['budget_verified_at']) ?></small>
            <?php else: ?><span class="badge bg-secondary">Pending</span><?php endif; ?>
          </dd>
          <?php if ($request['project_id']): ?>
            <dt class="col-sm-4">Materials verified</dt>
            <dd class="col-sm-8">
              <?php if ($request['materials_verified_at']): ?>
                <span class="badge bg-success">Verified</span> <small class="text-muted"><?= htmlspecialchars($request['materials_verified_at']) ?></small>
              <?php else: ?><span class="badge bg-secondary">Pending</span><?php endif; ?>
            </dd>
          <?php endif; ?>
          <dt class="col-sm-4">Submitted</dt><dd class="col-sm-8"><?= htmlspecialchars($request['created_at']) ?></dd>
        </dl>
      </div>
    </div>
    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Line items</strong></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Description</th><th>Qty</th><th>Unit</th><th>Unit price</th><th class="text-end">Total</th></tr></thead>
          <tbody>
          <?php foreach ($items as $i): ?>
            <tr>
              <td><?= htmlspecialchars($i['description']) ?></td>
              <td><?= htmlspecialchars($i['quantity']) ?></td>
              <td><?= htmlspecialchars($i['uom']) ?></td>
              <td><?= number_format((float)$i['unit_price'], 2) ?></td>
              <td class="text-end"><?= number_format((float)$i['quantity'] * (float)$i['unit_price'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="card shadow-sm mt-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <strong>Request explainer</strong>
          <button class="btn btn-outline-primary btn-sm" type="button" id="ai-request-button">Explain this request</button>
        </div>
        <div class="card-body">
          <p class="small text-muted">AI-generated decision aid — verify before acting.</p>
          <div id="ai-request-output">
            <?php if ($aiOutput): ?>
              <p><?= nl2br(htmlspecialchars($aiOutput['text'])) ?></p>
              <ul><?php foreach ($aiOutput['points'] ?? [] as $point): ?><li><?= htmlspecialchars($point) ?></li><?php endforeach; ?></ul>
            <?php else: ?><p class="text-muted mb-0">No explanation has been generated yet.</p><?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <script>
    document.getElementById('ai-request-button').addEventListener('click', async () => {
      const output = document.getElementById('ai-request-output');
      output.textContent = 'Generating explanation...';
      const body = new URLSearchParams({csrf_token: <?= json_encode($csrf) ?>, id: <?= (int)$request['id'] ?>});
      const response = await fetch('index.php?route=ai_request_summary_post', {method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body});
      const data = await response.json();
      if (!response.ok) { output.textContent = data.error || 'AI explanation failed.'; return; }
      output.innerHTML = '<p></p><ul></ul>';
      output.querySelector('p').textContent = data.text;
      for (const point of data.points || []) {
        const li = document.createElement('li'); li.textContent = point; output.querySelector('ul').appendChild(li);
      }
    });
    </script>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm mb-3">
      <div class="card-header bg-white"><strong>Approvals</strong></div>
      <div class="card-body">
        <?php if (!$approvals): ?><p class="text-muted mb-0">No approvals recorded.</p><?php endif; ?>
        <ol class="list-group list-group-numbered list-group-flush">
          <?php foreach ($approvals as $a): ?>
            <li class="list-group-item d-flex justify-content-between px-0">
              <span>
                Step <?= (int)$a['step'] ?>: <?= htmlspecialchars($a['approver_name']) ?>
                <small class="text-muted d-block"><?= htmlspecialchars($a['role_name']) ?><?= $a['rule_slug'] ? ' &middot; ' . htmlspecialchars($a['rule_slug']) : '' ?> &middot; due <?= htmlspecialchars($a['due_at'] ?? '-') ?></small>
                <?php if (!empty($a['is_advisory'])): ?><span class="badge bg-info text-dark">Advisory</span><?php endif; ?>
                <?php if ($a['waived_at'] ?? $a['waived_by'] ?? false): ?><span class="badge bg-dark">Waived</span><?php endif; ?>
                <?php if ($a['comment']): ?><em class="small d-block"><?= htmlspecialchars($a['comment']) ?></em><?php endif; ?>
                <?php if ($canWaive && $a['status'] === 'pending' && empty($a['is_advisory'])): ?>
                  <form class="mt-1 d-flex gap-1" method="post" action="<?= $base ?>index.php?route=approval_waive_post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="approval_id" value="<?= (int)$a['id'] ?>">
                    <input class="form-control form-control-sm" name="reason" placeholder="Reason to waive" required>
                    <button class="btn btn-sm btn-outline-dark" type="submit">Waive</button>
                  </form>
                <?php endif; ?>
              </span>
              <span class="badge bg-<?= $a['status'] === 'approved' ? 'success' : ($a['status'] === 'rejected' ? 'danger' : ($a['status'] === 'escalated' ? 'dark' : 'warning text-dark')) ?>"><?= htmlspecialchars($a['status']) ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>

    <?php if ($canVerifyBudget || $canVerifyMaterials): ?>
      <div class="card shadow-sm mb-3 border-info">
        <div class="card-header bg-white"><strong>Verification</strong></div>
        <div class="card-body d-flex flex-wrap gap-2">
          <?php if ($canVerifyBudget): ?>
            <form method="post" action="<?= $base ?>index.php?route=budget_verify_post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$request['id'] ?>">
              <button class="btn btn-sm btn-outline-primary" type="submit">Verify budget availability</button>
            </form>
          <?php endif; ?>
          <?php if ($canVerifyMaterials): ?>
            <form method="post" action="<?= $base ?>index.php?route=materials_verify_post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$request['id'] ?>">
              <button class="btn btn-sm btn-outline-dark" type="submit">Verify material requirements</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canApprove): ?>
      <div class="card shadow-sm border-primary">
        <div class="card-header bg-white"><strong>Your decision</strong></div>
        <div class="card-body">
          <form method="post" action="<?= $base ?>index.php?route=request_decision_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$request['id'] ?>">
            <div class="mb-2"><label class="form-label small">Comment</label><textarea class="form-control form-control-sm" name="comment" rows="2"></textarea></div>
            <div class="d-flex gap-2">
              <button class="btn btn-success btn-sm" name="decision" value="approved" type="submit">Approve</button>
              <button class="btn btn-outline-danger btn-sm" name="decision" value="rejected" type="submit">Reject</button>
            </div>
          </form>
          <?php if ($canEscalate): ?>
            <hr>
            <form method="post" action="<?= $base ?>index.php?route=request_escalate_post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$request['id'] ?>">
              <div class="mb-2"><label class="form-label small">Escalation reason</label><input class="form-control form-control-sm" name="reason" value="No action within SLA"></div>
              <button class="btn btn-outline-dark btn-sm" type="submit">Escalate to manager</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
