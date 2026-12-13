<?php
$base = ''; // relative URLs work on any host/path

$hour = (int)date('G');
$partOfDay = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$queueCount = count($queue);
$urgentCount = 0;
foreach ($queue as $item) {
    if (!empty($item['urgent'])) {
        $urgentCount++;
    }
}

$statusOrder = ['draft', 'submitted', 'pending_approval', 'approved', 'completed', 'rejected', 'cancelled'];
$statusLabel = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'pending_approval' => 'Pending approval',
    'approved' => 'Approved',
    'completed' => 'Completed',
    'rejected' => 'Rejected',
    'cancelled' => 'Cancelled',
];
$statusTone = [
    'draft' => 'quiet',
    'submitted' => 'moving',
    'pending_approval' => 'action',
    'approved' => 'done',
    'completed' => 'done',
    'rejected' => 'stop',
    'cancelled' => 'quiet',
];

$pipelineMap = [];
$pipelineTotal = 0;
$pipelineValue = 0.0;
foreach ($pipeline as $row) {
    $pipelineMap[$row['status']] = $row;
    $pipelineTotal += (int)$row['total'];
    $pipelineValue += (float)$row['amount'];
}

$scopeLine = $isSupplier
    ? 'Your invitations, bids and orders.'
    : ($viewAll ? 'Organisation-wide procurement.' : 'Limited to requests you raised.');
?>
<div class="dash">
  <header class="dash-hero">
    <div class="dash-hero__copy">
      <p class="dash-kicker">
        <time datetime="<?= date('Y-m-d') ?>"><?= date('l, j F Y') ?></time>
        <span aria-hidden="true"> · </span>
        <span><?= htmlspecialchars($partOfDay) ?></span>
      </p>
      <h1>Welcome, <?= htmlspecialchars($user['name']) ?></h1>
      <p class="dash-role"><?= htmlspecialchars($user['role_name']) ?></p>
      <p class="dash-lead"><?= htmlspecialchars($scopeLine) ?> Red means a person still has to decide. Gray means the work is already moving.</p>
    </div>
    <?php if ($urgentCount > 0): ?>
      <a class="dash-signal dash-signal--hot" href="#queue">
        <span class="dash-signal__count" aria-hidden="true"><?= $urgentCount ?></span>
        <span class="dash-signal__copy">
          <span class="dash-signal__title"><?= $urgentCount === 1 ? '1 item needs you' : $urgentCount . ' items need you' ?></span>
          <span class="dash-signal__sub">Go to the queue</span>
        </span>
      </a>
    <?php else: ?>
      <p class="dash-signal dash-signal--calm">
        <span class="dash-signal__count" aria-hidden="true">0</span>
        <span class="dash-signal__copy">
          <span class="dash-signal__title">Nothing is waiting on you</span>
          <span class="dash-signal__sub"><?= $queueCount > 0 ? 'The remaining items are on track' : 'The queue is clear' ?></span>
        </span>
      </p>
    <?php endif; ?>
  </header>

  <section class="dash-section dash-panel" aria-labelledby="ai-policy-title">
    <div class="dash-section__head"><h2 id="ai-policy-title">Policy help</h2><p>Grounded in seeded approval rules. AI never changes records.</p></div>
    <form id="ai-policy-form" class="d-flex gap-2">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <input class="form-control" name="question" maxlength="300" required placeholder="Ask about thresholds or approvals">
      <button class="btn btn-primary" type="submit">Ask</button>
    </form>
    <div id="ai-policy-output" class="mt-3 small text-muted">AI-generated decision aid — verify before acting.</div>
  </section>

  <?php if ($actions): ?>
    <section class="dash-section" aria-labelledby="dash-actions-title">
      <div class="dash-section__head">
        <h2 id="dash-actions-title">Start here</h2>
      </div>

      <script>
      document.getElementById('ai-policy-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const output = document.getElementById('ai-policy-output');
        output.textContent = 'Checking policy rules...';
        const response = await fetch('index.php?route=ai_policy_post', {method:'POST', body:new URLSearchParams(new FormData(event.currentTarget))});
        const data = await response.json();
        if (!response.ok) { output.textContent = data.error || 'Policy answer failed.'; return; }
        output.textContent = data.text;
        if (data.sources?.length) output.textContent += ' Sources: ' + data.sources.join(', ');
      });
      </script>
      <ul class="dash-actions">
        <?php foreach ($actions as $action): ?>
          <li>
            <a class="dash-action" href="<?= $base ?>index.php?route=<?= urlencode($action['route']) ?>">
              <span class="dash-action__label"><?= htmlspecialchars($action['label']) ?></span>
              <span class="dash-action__detail"><?= htmlspecialchars($action['detail']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <section class="dash-section" aria-labelledby="dash-metrics-title">
    <div class="dash-section__head">
      <h2 id="dash-metrics-title">At a glance</h2>
    </div>
    <ul class="dash-metrics">
      <?php foreach ($metrics as $metric): ?>
        <li>
          <a class="dash-stat<?= !empty($metric['urgent']) ? ' dash-stat--urgent' : '' ?>" href="<?= $base ?>index.php?route=<?= urlencode($metric['route']) ?>">
            <span class="dash-stat__label"><?= htmlspecialchars($metric['label']) ?></span>
            <span class="dash-stat__value"><?= number_format((int)$metric['value']) ?></span>
            <span class="dash-stat__hint"><?= htmlspecialchars($metric['hint']) ?></span>
            <?php if (!empty($metric['urgent'])): ?>
              <span class="dash-flag">Needs attention</span>
            <?php endif; ?>
            <span class="dash-stat__go"><?= htmlspecialchars($metric['action']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <?php if ($viewAll || !$isSupplier): ?>
    <section class="dash-section" aria-labelledby="dash-pipeline-title">
      <div class="dash-section__head">
        <h2 id="dash-pipeline-title"><?= $viewAll ? 'Request pipeline' : 'Your request pipeline' ?></h2>
        <p><?= $pipelineTotal === 0 ? 'No requests in this view yet.' : number_format($pipelineTotal) . ' requests · MWK ' . number_format($pipelineValue, 0) ?></p>
      </div>
      <?php if ($pipelineTotal === 0): ?>
        <div class="dash-empty">
          <p>When a request is drafted it will appear here, split by where it sits in approval.</p>
          <?php if (\App\Core\App::auth()->hasPermission('requests.create')): ?>
            <a class="dash-textlink" href="<?= $base ?>index.php?route=request_create">Create the first request</a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="dash-bar" aria-hidden="true">
          <?php foreach ($statusOrder as $status): ?>
            <?php if (empty($pipelineMap[$status])) continue; ?>
            <span class="dash-seg dash-seg--<?= $statusTone[$status] ?>" style="flex-grow: <?= (int)$pipelineMap[$status]['total'] ?>"></span>
          <?php endforeach; ?>
        </div>
        <ul class="dash-legend">
          <?php foreach ($statusOrder as $status): ?>
            <?php if (empty($pipelineMap[$status])) continue; ?>
            <?php
              $count = (int)$pipelineMap[$status]['total'];
              $share = (int)round(($count / $pipelineTotal) * 100);
            ?>
            <li>
              <span class="dash-swatch dash-seg--<?= $statusTone[$status] ?>" aria-hidden="true"></span>
              <span class="dash-legend__name"><?= htmlspecialchars($statusLabel[$status]) ?></span>
              <span class="dash-legend__count"><?= number_format($count) ?></span>
              <span class="dash-legend__share"><?= $share ?>%</span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <div class="dash-split">
    <section class="dash-panel" id="queue" aria-labelledby="dash-queue-title">
      <div class="dash-section__head">
        <h2 id="dash-queue-title"><?= $isSupplier ? 'Open invitations' : 'Your queue' ?></h2>
        <p><?= $queueCount === 0 ? 'Nothing assigned right now.' : $queueCount . ($queueCount === 1 ? ' item' : ' items') ?></p>
      </div>
      <?php if (!$queue): ?>
        <div class="dash-empty">
          <p><?= $isSupplier ? 'No published tender is waiting for your bid.' : 'Approvals, supplier checks and closing tenders will collect here.' ?></p>
        </div>
      <?php else: ?>
        <ol class="dash-queue">
          <?php foreach ($queue as $item): ?>
            <li>
              <a class="dash-queue__link<?= !empty($item['urgent']) ? ' is-urgent' : '' ?>" href="<?= $base . htmlspecialchars($item['href']) ?>">
                <span class="dash-queue__kicker"><?= htmlspecialchars($item['kicker']) ?><?php if (!empty($item['urgent'])): ?> <span class="dash-flag">Needs attention</span><?php endif; ?></span>
                <span class="dash-queue__title"><?= htmlspecialchars($item['title']) ?></span>
                <span class="dash-queue__meta"><?= htmlspecialchars($item['meta']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>

    <div class="dash-stack">
      <section class="dash-panel" aria-labelledby="dash-recent-title">
        <div class="dash-section__head">
          <h2 id="dash-recent-title"><?= $isSupplier ? 'Your bids' : 'Recent requests' ?></h2>
        </div>
        <?php if ($isSupplier): ?>
          <?php if (!$bids): ?>
            <div class="dash-empty"><p>You have not submitted a bid yet.</p></div>
          <?php else: ?>
            <ul class="dash-feed">
              <?php foreach ($bids as $bid): ?>
                <li>
                  <a href="<?= $base ?>index.php?route=tender_view&id=<?= (int)$bid['tender_id'] ?>">
                    <span class="dash-feed__title"><?= htmlspecialchars($bid['reference']) ?> · <?= htmlspecialchars($bid['title']) ?></span>
                    <span class="dash-feed__meta"><?= htmlspecialchars(str_replace('_', ' ', (string)$bid['status'])) ?> · MWK <?= number_format((float)$bid['total_price'], 0) ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        <?php elseif (!$recentRequests): ?>
          <div class="dash-empty"><p>No requests to show yet.</p></div>
        <?php else: ?>
          <ul class="dash-feed">
            <?php foreach ($recentRequests as $request): ?>
              <?php $tone = $statusTone[$request['status']] ?? 'quiet'; ?>
              <li>
                <a href="<?= $base ?>index.php?route=request_view&id=<?= (int)$request['id'] ?>">
                  <span class="dash-feed__title"><?= htmlspecialchars($request['title']) ?></span>
                  <span class="dash-feed__meta">
                    <span class="dash-swatch dash-seg--<?= $tone ?>" aria-hidden="true"></span>
                    <?= htmlspecialchars($statusLabel[$request['status']] ?? $request['status']) ?>
                    · <?= htmlspecialchars($request['reference']) ?>
                    · MWK <?= number_format((float)$request['total_amount'], 0) ?>
                  </span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <section class="dash-panel" aria-labelledby="dash-notes-title">
        <div class="dash-section__head">
          <h2 id="dash-notes-title">Notices</h2>
          <a class="dash-textlink" href="<?= $base ?>index.php?route=notifications">View all<?php if ($unread): ?> <span class="visually-hidden">, <?= (int)$unread ?> unread</span><?php endif; ?></a>
        </div>
        <?php if (!$notifications): ?>
          <div class="dash-empty"><p>No notices yet. Approvals, bids and deliveries show up here.</p></div>
        <?php else: ?>
          <ul class="dash-feed">
            <?php foreach ($notifications as $note): ?>
              <?php
                $link = (string)($note['link'] ?? '');
                $safe = (bool)preg_match('#^index\.php\?route=[A-Za-z0-9_&=]+$#', $link);
              ?>
              <li>
                <?php if ($safe): ?><a href="<?= $base . htmlspecialchars($link) ?>"><?php else: ?><div class="dash-feed__static"><?php endif; ?>
                  <span class="dash-feed__title">
                    <?php if (empty($note['read_at'])): ?><span class="dash-flag">Unread</span> <?php endif; ?>
                    <?= htmlspecialchars($note['title']) ?>
                  </span>
                  <span class="dash-feed__meta"><?= htmlspecialchars(date('j M Y, H:i', strtotime((string)$note['created_at']) ?: time())) ?></span>
                <?php if ($safe): ?></a><?php else: ?></div><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <?php if ($budgets): ?>
    <section class="dash-section dash-panel" aria-labelledby="dash-budget-title">
      <div class="dash-section__head">
        <h2 id="dash-budget-title">Open budgets</h2>
        <p>Committed spend against the annual amount. A red bar means 90% or more is already committed.</p>
      </div>
      <div class="table-responsive">
        <table class="dash-table">
          <caption class="visually-hidden">Open department budgets and how much is already committed</caption>
          <thead>
            <tr>
              <th scope="col">Department</th>
              <th scope="col">Year</th>
              <th scope="col">Committed</th>
              <th scope="col">Budget</th>
              <th scope="col">Used</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($budgets as $budget): ?>
              <?php
                $total = (float)$budget['total_amount'];
                $committed = (float)$budget['committed_amount'];
                $pct = $total > 0 ? (int)round(($committed / $total) * 100) : 0;
                $hot = $pct >= 90;
              ?>
              <tr>
                <th scope="row"><?= htmlspecialchars($budget['department_name']) ?></th>
                <td><?= htmlspecialchars($budget['financial_year']) ?></td>
                <td>MWK <?= number_format($committed, 0) ?></td>
                <td>MWK <?= number_format($total, 0) ?></td>
                <td>
                  <span class="dash-meter<?= $hot ? ' is-hot' : '' ?>">
                    <span class="dash-meter__fill" style="width: <?= min($pct, 100) ?>%"></span>
                  </span>
                  <span class="dash-meter__label"><?= $pct ?>% committed<?= $pct > 100 ? ', over budget' : '' ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($showDemo): ?>
    <details class="dash-demo">
      <summary>Demonstration accounts</summary>
      <p>These sign-ins exist for the project demo only. Do not reuse the passwords outside this system.</p>
      <div class="table-responsive">
        <table class="dash-table">
          <caption class="visually-hidden">Demonstration accounts and passwords</caption>
          <thead>
            <tr><th scope="col">Role</th><th scope="col">Email</th><th scope="col">Password</th></tr>
          </thead>
          <tbody>
            <tr><td>Administrator</td><td>admin@built-environs.mw</td><td><code>Admin@123</code></td></tr>
            <tr><td>Procurement Officer</td><td>officer@built-environs.mw</td><td><code>Officer@123</code></td></tr>
            <tr><td>Procurement Manager</td><td>manager@built-environs.mw</td><td><code>Manager@123</code></td></tr>
            <tr><td>Finance Officer</td><td>finance@built-environs.mw</td><td><code>Finance@123</code></td></tr>
            <tr><td>Requester</td><td>staff@built-environs.mw</td><td><code>Staff@123</code></td></tr>
            <tr><td>Supplier</td><td>supplier@chikondi.mw</td><td><code>Supplier@123</code></td></tr>
          </tbody>
        </table>
      </div>
    </details>
  <?php endif; ?>
</div>
