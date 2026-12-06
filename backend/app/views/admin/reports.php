<?php
/** @var array $reports */
/** @var array $counts */
/** @var string $status */
/** @var string $target */
/** @var string $q */
/** @var array $targets */
/** @var bool $canManage */
$tabs = [
    'all' => 'All',
    'open' => 'Open',
    'under_review' => 'Under review',
    'action_taken' => 'Action taken',
    'dismissed' => 'Dismissed',
];
$statusLabels = ['open' => 'Open', 'investigating' => 'Under review', 'resolved' => 'Action taken', 'dismissed' => 'Dismissed'];
?>
<div class="top">
  <div>
    <h1>Reports &amp; moderation</h1>
    <div class="sub">Review reports, record decisions, and act on violating content.</div>
  </div>
</div>

<div class="grid">
  <div class="kpi"><div class="v"><?= number_format((int) $counts['open']) ?></div><div class="l">Open</div></div>
  <div class="kpi"><div class="v"><?= number_format((int) $counts['investigating']) ?></div><div class="l">Under review</div></div>
  <div class="kpi"><div class="v"><?= number_format((int) $counts['resolved']) ?></div><div class="l">Action taken</div></div>
  <div class="kpi"><div class="v"><?= number_format((int) $counts['dismissed']) ?></div><div class="l">Dismissed</div></div>
</div>

<div class="tabs">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="tab <?= $status === $key ? 'active' : '' ?>" href="/admin/reports?status=<?= $key ?>&target=<?= htmlspecialchars($target) ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<form class="card" method="get" action="/admin/reports">
  <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
  <div class="row">
    <div class="field" style="flex:2">
      <label for="q">Search reason, details or target</label>
      <input id="q" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="e.g. copyright">
    </div>
    <div class="field">
      <label for="target">Target type</label>
      <select id="target" name="target">
        <option value="all">All targets</option>
        <?php foreach ($targets as $t): ?>
          <option value="<?= htmlspecialchars((string) $t) ?>" <?= $target === $t ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst((string) $t)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="flex:0;min-width:auto;display:flex;align-items:flex-end">
      <button class="btn" type="submit">Filter</button>
    </div>
  </div>
</form>

<?php if (empty($reports)): ?>
  <div class="card"><div class="empty">No reports match this filter.</div></div>
<?php else: ?>
  <?php foreach ($reports as $r): ?>
    <div class="card">
      <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start">
        <div style="flex:1;min-width:240px">
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px">
            <span class="reason"><?= htmlspecialchars((string) $r['reason']) ?></span>
            <span class="pill <?= htmlspecialchars((string) $r['status']) ?>">
              <?= htmlspecialchars($statusLabels[(string) $r['status']] ?? (string) $r['status']) ?>
            </span>
            <span class="muted" style="font-size:11px"><?= htmlspecialchars(ucfirst((string) $r['target_type'])) ?></span>
          </div>
          <div style="font-size:13.5px;font-weight:600"><?= htmlspecialchars((string) $r['target_label']) ?></div>
          <?php if (!empty($r['details'])): ?>
            <div class="detail"><?= htmlspecialchars((string) $r['details']) ?></div>
          <?php endif; ?>
          <div class="mono" style="margin-top:8px">
            Reported by <?= htmlspecialchars((string) ($r['reporter_name'] ?? 'a user')) ?>
            · <?= htmlspecialchars((string) $r['created_at']) ?>
            <?php if (!empty($r['handler_name'])): ?>
              · handled by <?= htmlspecialchars((string) $r['handler_name']) ?>
            <?php endif; ?>
          </div>
          <?php if (!empty($r['resolution_notes'])): ?>
            <div class="detail" style="margin-top:6px"><strong>Decision:</strong> <?= htmlspecialchars((string) $r['resolution_notes']) ?></div>
          <?php endif; ?>
        </div>

        <div style="min-width:250px">
          <div class="actions" style="margin-bottom:8px;justify-content:flex-end">
            <?php if ((string) $r['target_type'] === 'story' && !empty($r['story_uuid'])): ?>
              <a class="btn ghost sm" href="/admin/content/<?= htmlspecialchars((string) $r['story_uuid']) ?>">Open story</a>
            <?php endif; ?>
          </div>

          <?php if ($canManage): ?>
            <form method="post" action="/admin/reports/<?= htmlspecialchars((string) $r['uuid']) ?>/decide">
              <div class="field" style="margin-bottom:8px">
                <label>Decision</label>
                <select name="decision">
                  <option value="under_review">Mark under review</option>
                  <option value="action_taken">Close — action taken</option>
                  <option value="dismissed">Dismiss — no violation</option>
                  <option value="open">Reopen</option>
                </select>
              </div>
              <div class="field" style="margin-bottom:8px">
                <label>Reason / notes</label>
                <input type="text" name="notes" placeholder="Required when closing">
              </div>
              <button class="btn sm" type="submit" onclick="return confirm('Record this decision?');">Save decision</button>
            </form>

            <form method="post" action="/admin/reports/<?= htmlspecialchars((string) $r['uuid']) ?>/act" style="margin-top:10px"
                  onsubmit="return confirm('Apply this moderation action? It will be recorded and the report closed.');">
              <div class="field" style="margin-bottom:8px">
                <label>Moderation action</label>
                <select name="action">
                  <option value="none">Record only</option>
                  <?php if (in_array((string) $r['target_type'], ['story', 'comment', 'review'], true)): ?>
                    <option value="remove_content">Remove the content</option>
                  <?php endif; ?>
                  <option value="warn">Issue a warning</option>
                  <option value="suspend">Suspend the account</option>
                </select>
              </div>
              <div class="field" style="margin-bottom:8px">
                <label>Action reason</label>
                <input type="text" name="reason" placeholder="Shown in the moderation record">
              </div>
              <button class="btn danger sm" type="submit">Apply action</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
