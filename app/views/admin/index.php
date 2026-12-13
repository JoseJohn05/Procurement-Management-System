<?php
$base = ''; // relative URLs work on any host/path
$cards = [
    ['Users', $metrics['active_users'] . '/' . $metrics['users'], 'active / total'],
    ['Need setup', $metrics['needs_setup'], 'awaiting activation'],
    ['Roles', $metrics['roles'], 'configured roles'],
    ['Supplier approvals', $metrics['pending_suppliers'], 'pending'],
    ['Pending approvals', $metrics['pending_approvals'], 'across requests'],
    ['Open tenders', $metrics['open_tenders'], 'published'],
    ['Invoices to verify', $metrics['pending_invoices'], 'pending'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Admin console</h1><p class="text-muted mb-0">System metrics and account management</p></div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=roles">Role permissions</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=audit">Audit log</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=ai_audit">AI audit</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=ai_health">AI health</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=organisation">Organisation</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=mail_test">SMTP test</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($cards as $card): ?>
    <div class="col-6 col-lg-3">
      <div class="card shadow-sm h-100"><div class="card-body">
        <div class="text-muted small"><?= htmlspecialchars($card[0]) ?></div>
        <div class="display-6 fw-semibold"><?= htmlspecialchars((string)$card[1]) ?></div>
        <div class="small text-muted"><?= htmlspecialchars($card[2]) ?></div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>User accounts</strong>
        <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>index.php?route=user_create">Full create form</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
          <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Designation</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td class="fw-semibold small"><?= htmlspecialchars($u['name']) ?></td>
              <td class="small"><?= htmlspecialchars($u['email']) ?></td>
              <td class="small"><?= htmlspecialchars($u['role_name']) ?></td>
              <td class="small"><?= htmlspecialchars($u['designation_name'] ?? '-') ?></td>
              <td>
                <span class="badge bg-<?= $u['active'] ? 'success' : 'secondary' ?>"><?= $u['active'] ? 'active' : 'off' ?></span>
                <?php if (!$u['activated_at']): ?><span class="badge bg-warning text-dark">setup</span><?php endif; ?>
              </td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-secondary" href="<?= $base ?>index.php?route=user_edit&id=<?= (int)$u['id'] ?>">Edit</a>
                <form class="d-inline" method="post" action="<?= $base ?>index.php?route=user_setup_link_post">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button class="btn btn-sm btn-outline-dark" type="submit"><?= $u['activated_at'] ? 'Reset' : 'Setup link' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Role summary</strong></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Role</th><th>Users</th><th>Permissions</th></tr></thead>
          <tbody>
          <?php foreach ($roles as $r): ?>
            <tr><td><?= htmlspecialchars($r['name']) ?></td><td><?= (int)$r['user_count'] ?></td><td><?= (int)$r['permission_count'] ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white"><strong>Policy assistant</strong></div>
      <div class="card-body">
        <p class="small text-muted">AI-generated decision aid — verify before acting.</p>
        <form id="admin-ai-policy-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <input class="form-control form-control-sm mb-2" name="question" maxlength="300" required placeholder="Ask about a threshold">
          <button class="btn btn-primary btn-sm w-100" type="submit">Ask policy assistant</button>
        </form>
        <div id="admin-ai-policy-output" class="small mt-2"></div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white"><strong>Quick create user</strong></div>
      <div class="card-body">
        <p class="small text-muted">A one-time activation link is generated; the user chooses their own password.</p>
        <form method="post" action="<?= $base ?>index.php?route=admin_user_store">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <div class="mb-2"><label class="form-label small">Name</label><input class="form-control form-control-sm" name="name" required></div>
          <div class="mb-2"><label class="form-label small">Email</label><input type="email" class="form-control form-control-sm" name="email" required></div>
          <div class="mb-2"><label class="form-label small">Role</label>
            <select class="form-select form-select-sm" name="role_id" required>
              <option value="">Select...</option>
              <?php foreach ($rolesList as $r): ?><option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option><?php endforeach; ?>
            </select>
          </div>

          <script>
          document.getElementById('admin-ai-policy-form').addEventListener('submit', async (event) => {
            event.preventDefault();
            const output = document.getElementById('admin-ai-policy-output');
            output.textContent = 'Checking policy rules...';
            const response = await fetch('index.php?route=ai_policy_post', {method:'POST', body:new URLSearchParams(new FormData(event.currentTarget))});
            const data = await response.json();
            if (!response.ok) { output.textContent = data.error || 'Policy answer failed.'; return; }
            output.textContent = data.text + (data.sources?.length ? ' Sources: ' + data.sources.join(', ') : '');
          });
          </script>
          <div class="mb-2"><label class="form-label small">Designation</label>
            <select class="form-select form-select-sm" name="designation_id">
              <option value="">Unassigned</option>
              <?php foreach ($designations as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label small">Supervisor</label>
            <select class="form-select form-select-sm" name="supervisor_id">
              <option value="">None</option>
              <?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary btn-sm w-100" type="submit">Create &amp; generate setup link</button>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Recent activity</strong></div>
      <div class="card-body">
        <?php if (!$audit): ?><p class="text-muted small mb-0">No activity recorded.</p><?php endif; ?>
        <?php foreach ($audit as $a): ?>
          <div class="border-bottom py-2 small">
            <strong><?= htmlspecialchars($a['user_name'] ?? 'system') ?></strong>
            <span class="text-muted"><?= htmlspecialchars($a['action']) ?> &middot; <?= htmlspecialchars($a['created_at']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
