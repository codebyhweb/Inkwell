<?php
/** @var array $story */
/** @var array $chapters */
/** @var array $reports */
/** @var array $records */
/** @var string $policy */
$canManage = $adminCan('content.manage');
$canRemove = $adminCan('content.remove');
$uuid = (string) $story['uuid'];
$ms = (string) ($story['moderation_status'] ?? 'approved');
$n = fn($v) => number_format((int) $v);
?>
<div class="top">
  <div>
    <h1><?= htmlspecialchars((string) $story['title']) ?></h1>
    <div class="sub">
      <span class="pill <?= htmlspecialchars((string) $story['status']) ?>"><?= htmlspecialchars((string) $story['status']) ?></span>
      <span class="pill <?= $ms === 'removed' ? 'banned' : ($ms === 'pending' ? 'pending' : 'active') ?>"><?= htmlspecialchars($ms) ?></span>
      &nbsp; <?= htmlspecialchars((string) ($story['pen_name'] ?? '—')) ?>
      &nbsp;·&nbsp; <?= $n($story['chapter_count']) ?> chapters
      &nbsp;·&nbsp; <?= $n($story['views']) ?> reads
    </div>
  </div>
  <div class="actions">
    <a class="btn ghost" href="/story/<?= htmlspecialchars($uuid) ?>" target="_blank" rel="noopener">Public page</a>
    <a class="btn ghost" href="/admin/content">Back</a>
  </div>
</div>

<?php if (!empty($story['removed_reason'])): ?>
  <div class="flash error">Removed: <?= htmlspecialchars((string) $story['removed_reason']) ?></div>
<?php endif; ?>

<?php if ($canManage): ?>
  <div class="card">
    <h2>Moderation decision</h2>
    <p class="muted" style="font-size:12px;margin-bottom:12px">
      Publishing policy is currently
      <strong><?= $policy === 'review' ? 'review before publication' : 'direct publication' ?></strong>.
    </p>
    <form method="post" action="/admin/content/<?= htmlspecialchars($uuid) ?>/moderate">
      <div class="row">
        <div class="field">
          <label for="decision">Decision</label>
          <select id="decision" name="decision">
            <option value="approve">Approve &amp; publish</option>
            <option value="reject">Send back for changes</option>
          </select>
        </div>
        <div class="field" style="flex:2">
          <label for="reason">Reason / note</label>
          <input id="reason" type="text" name="reason" placeholder="Required when sending back">
        </div>
      </div>
      <button class="btn" type="submit" onclick="return confirm('Apply this moderation decision?');">Record decision</button>
    </form>
  </div>
<?php endif; ?>

<?php if ($canRemove): ?>
  <div class="card">
    <h2>Remove or restore</h2>
    <form method="post" action="/admin/content/<?= htmlspecialchars($uuid) ?>/remove"
          onsubmit="return confirm('Remove this story from public view? This is recorded in the moderation log.');">
      <div class="row">
        <div class="field" style="flex:2">
          <label for="rreason">Removal reason (required)</label>
          <input id="rreason" type="text" name="reason" placeholder="e.g. Copyright infringement">
        </div>
      </div>
      <button class="btn danger" type="submit">Remove story</button>
    </form>
    <form method="post" action="/admin/content/<?= htmlspecialchars($uuid) ?>/restore" style="margin-top:10px">
      <button class="btn ghost" type="submit">Restore story</button>
    </form>
  </div>
<?php endif; ?>

<div class="card">
  <h2>Description</h2>
  <p class="muted" style="font-size:13px;line-height:1.7"><?= nl2br(htmlspecialchars(strip_tags((string) ($story['description'] ?? '')))) ?></p>
</div>

<div class="card">
  <h2>Chapters (<?= count($chapters) ?>)</h2>
  <?php if (empty($chapters)): ?>
    <div class="empty">No chapters.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>#</th><th>Chapter</th><th>Status</th><th>Moderation</th><th class="right">Words</th><th class="right"></th></tr></thead>
      <tbody>
        <?php foreach ($chapters as $c): ?>
          <tr>
            <td class="mono"><?= str_pad((string) $c['chapter_number'], 2, '0', STR_PAD_LEFT) ?></td>
            <td><?= htmlspecialchars((string) $c['title']) ?></td>
            <td><span class="pill <?= htmlspecialchars((string) $c['status']) ?>"><?= htmlspecialchars((string) $c['status']) ?></span></td>
            <td>
              <?php $cms = (string) ($c['moderation_status'] ?? 'approved'); ?>
              <span class="pill <?= $cms === 'removed' ? 'banned' : 'active' ?>"><?= htmlspecialchars($cms) ?></span>
            </td>
            <td class="right"><?= $n($c['word_count']) ?></td>
            <td class="right">
              <?php if ($canRemove): ?>
                <form method="post" action="/admin/content/<?= htmlspecialchars($uuid) ?>/chapters/<?= htmlspecialchars((string) $c['uuid']) ?>/remove"
                      onsubmit="return confirm('Remove this chapter?');" style="display:inline">
                  <input type="hidden" name="reason" value="Chapter removed by moderator">
                  <button class="btn ghost sm" type="submit">Remove</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Reports on this story (<?= count($reports) ?>)</h2>
  <?php if (empty($reports)): ?>
    <div class="empty">No reports.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Reason</th><th>Detail</th><th>Status</th><th>Decision</th><th class="right">Filed</th></tr></thead>
      <tbody>
        <?php foreach ($reports as $r): ?>
          <tr>
            <td><span class="reason"><?= htmlspecialchars((string) $r['reason']) ?></span></td>
            <td class="detail"><?= htmlspecialchars(mb_substr((string) ($r['details'] ?? ''), 0, 120)) ?></td>
            <td><span class="pill <?= htmlspecialchars((string) $r['status']) ?>"><?= htmlspecialchars((string) $r['status']) ?></span></td>
            <td class="muted"><?= htmlspecialchars((string) ($r['decision'] ?? '—')) ?></td>
            <td class="right mono"><?= htmlspecialchars((string) $r['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Moderation record</h2>
  <?php if (empty($records)): ?>
    <div class="empty">No moderation decisions recorded.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Decision</th><th>Administrator</th><th>Reason</th><th class="right">When</th></tr></thead>
      <tbody>
        <?php foreach ($records as $rec): ?>
          <tr>
            <td><span class="pill <?= $rec['decision'] === 'remove' ? 'banned' : 'active' ?>"><?= htmlspecialchars((string) $rec['decision']) ?></span></td>
            <td class="muted"><?= htmlspecialchars((string) ($rec['admin_name'] ?? 'system')) ?></td>
            <td class="detail"><?= htmlspecialchars((string) ($rec['reason'] ?? '—')) ?></td>
            <td class="right mono"><?= htmlspecialchars((string) $rec['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
