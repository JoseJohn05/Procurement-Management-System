<?php
$base = ''; // relative URLs work on any host/path
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h3 mb-1"><?= htmlspecialchars($evaluation['company_name']) ?></h1>
    <p class="text-muted mb-0"><?= htmlspecialchars($evaluation['tender_title']) ?> &middot; bid MWK <?= number_format((float)$evaluation['total_price'], 2) ?></p>
  </div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>index.php?route=evaluations">Back</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm mb-3">
      <div class="card-header bg-white d-flex justify-content-between"><strong>Criterion breakdown</strong><span class="badge bg-primary">Total <?= htmlspecialchars($evaluation['total_score']) ?> / 100</span></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Criterion</th><th>Weight</th><th>Normalised</th><th>Contribution</th></tr></thead>
          <tbody>
          <?php foreach ($scores as $s): ?>
            <tr>
              <td><?= htmlspecialchars($s['name']) ?></td>
              <td><?= htmlspecialchars($s['weight']) ?>%</td>
              <td><?= htmlspecialchars(round((float)$s['normalised_score'], 1)) ?></td>
              <td><strong><?= htmlspecialchars(round((float)$s['weighted_score'], 2)) ?></strong></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Recommendation rationale</strong></div>
      <div class="card-body"><p class="mb-0"><?= nl2br(htmlspecialchars($evaluation['rationale'] ?: 'No rationale recorded.')) ?></p></div>
    </div>

    <div class="card shadow-sm mt-3" id="ai-bid-panel">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Bid comparison assistant</strong>
        <button class="btn btn-outline-primary btn-sm" type="button" id="ai-bid-button">Compare bids with AI</button>
      </div>
      <div class="card-body">
        <p class="small text-muted">AI-generated decision aid — verify before acting.</p>
        <div id="ai-bid-output">
          <?php if ($aiOutput): ?>
            <p><?= nl2br(htmlspecialchars($aiOutput['text'])) ?></p>
            <ul><?php foreach ($aiOutput['points'] ?? [] as $point): ?><li><?= htmlspecialchars($point) ?></li><?php endforeach; ?></ul>
          <?php else: ?><p class="text-muted mb-0">No comparison has been generated yet.</p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script>
  document.getElementById('ai-bid-button').addEventListener('click', async () => {
    const output = document.getElementById('ai-bid-output');
    output.textContent = 'Generating comparison...';
    const body = new URLSearchParams({csrf_token: <?= json_encode($csrf) ?>, tender_id: <?= (int)$evaluation['tender_id'] ?>});
    const response = await fetch('index.php?route=ai_bid_compare_post', {method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body});
    const data = await response.json();
    if (!response.ok) { output.textContent = data.error || 'AI comparison failed.'; return; }
    output.innerHTML = '<p></p><ul></ul>';
    output.querySelector('p').textContent = data.text;
    for (const point of data.points || []) {
      const li = document.createElement('li');
      li.textContent = point;
      output.querySelector('ul').appendChild(li);
    }
  });
  </script>

  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white"><strong>Decision</strong></div>
      <div class="card-body">
        <p class="small text-muted">Scoring is a decision aid. Awarding creates a purchase order and requires human confirmation.</p>
        <?php if (str_contains((string)$evaluation['model'], 'awarded')): ?>
          <div class="alert alert-success py-2 mb-0">This supplier has been awarded and a purchase order issued.</div>
        <?php elseif ($evaluation['bid_status'] === 'evaluated'): ?>
          <form method="post" action="<?= $base ?>index.php?route=evaluation_award_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$evaluation['id'] ?>">
            <button class="btn btn-success btn-sm" type="submit" onclick="return confirm('Award this bid and issue a purchase order?')">Award this bid</button>
          </form>
        <?php else: ?>
          <div class="alert alert-secondary py-2 mb-0">Bid status: <?= htmlspecialchars($evaluation['bid_status']) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
