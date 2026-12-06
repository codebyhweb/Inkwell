<?php
/** @var string $tab */
/** @var string $status */
/** @var string $moderation */
/** @var string $q */
/** @var array $stories */
/** @var array $chapters */
/** @var array $featuredAuthors */
/** @var array $featuredCollections */
/** @var string $policy */
/** @var int $pendingCount */
/** @var int $removedCount */
$canManage = $adminCan('content.manage');
$canRemove = $adminCan('content.remove');
$n = fn($v) => number_format((int) $v);
?>
<div class="top">
  <div>
    <h1>Content</h1>
    <div class="sub">Review, feature and moderate stories and chapters.</div>
  </div>
</div>

<div class="card" style="padding:14px 18px">
  <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;font-size:12.5px">
    <span class="muted">Publishing policy:</span>
    <?php if ($policy === 'review'): ?>
      <span class="pill pending">Review before publication</span>
      <span class="muted">New stories wait for approval before going live.</span>
    <?php else: ?>
      <span class="pill active">Direct publication</span>
      <span class="muted">Stories go live immediately; you moderate afterwards.</span>
    <?php endif; ?>
    <a class="btn ghost sm" href="/admin/settings#moderation" style="margin-left:auto">Change policy</a>
  </div>
</div>

<div class="grid">
  <div class="kpi"><div class="v"><?= $n($pendingCount) ?></div><div class="l">Awaiting review</div></div>
  <div class="kpi"><div class="v"><?= $n($removedCount) ?></div><div class="l">Removed</div></div>
  <div class="kpi"><div class="v"><?= $n(count($featuredAuthors)) ?></div><div class="l">Featured authors</div></div>
  <div class="kpi"><div class="v"><?= $n(count($featuredCollections)) ?></div><div class="l">Featured collections</div></div>
</div>

<div class="tabs">
  <?php foreach (['stories' => 'Stories', 'chapters' => 'Chapters', 'authors' => 'Featured authors', 'collections' => 'Featured collections'] as $key => $label): ?>
    <a class="tab <?= $tab === $key ? 'active' : '' ?>"
       href="/admin/content?tab=<?= $key ?>&q=<?= rawurlencode($q) ?>&moderation=<?= htmlspecialchars($moderation) ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<?php if (in_array($tab, ['stories', 'chapters'], true)): ?>
  <form class="card" method="get" action="/admin/content">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
    <div class="row">
      <div class="field" style="flex:2">
        <label for="q">Search</label>
        <input id="q" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Title or author">
      </div>
      <?php if ($tab === 'stories'): ?>
        <div class="field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <?php foreach (['all' => 'Any', 'published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $key => $label): ?>
              <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="field">
        <label for="moderation">Moderation</label>
        <select id="moderation" name="moderation">
          <?php foreach (['all' => 'Any', 'approved' => 'Approved', 'pending' => 'Pending', 'removed' => 'Removed'] as $key => $label): ?>
            <option value="<?= $key ?>" <?= $moderation === $key ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="flex:0;min-width:auto;display:flex;align-items:flex-end">
        <button class="btn" type="submit">Filter</button>
      </div>
    </div>
  </form>
<?php endif; ?>

<?php if ($tab === 'stories'): ?>
  <div class="card">
    <?php if (empty($stories)): ?>
      <div class="empty">No stories match this filter.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Story</th><th>Status</th><th>Moderation</th>
            <th class="right">Chapters</th><th class="right">Reads</th><th class="right"></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($stories as $s): ?>
            <tr>
              <td>
                <a href="/admin/content/<?= htmlspecialchars((string) $s['uuid']) ?>"><strong><?= htmlspecialchars((string) $s['title']) ?></strong></a>
                <div class="mono"><?= htmlspecialchars((string) ($s['pen_name'] ?? '—')) ?></div>
              </td>
              <td>
                <span class="pill <?= htmlspecialchars((string) $s['status']) ?>"><?= htmlspecialchars((string) $s['status']) ?></span>
                <?php if ((int) $s['is_featured'] === 1): ?><span class="pill active">featured</span><?php endif; ?>
              </td>
              <td>
                <?php $ms = (string) ($s['moderation_status'] ?? 'approved'); ?>
                <span class="pill <?= $ms === 'removed' ? 'banned' : ($ms === 'pending' ? 'pending' : 'active') ?>"><?= htmlspecialchars($ms) ?></span>
              </td>
              <td class="right"><?= $n($s['chapter_count']) ?></td>
              <td class="right"><?= $n($s['views']) ?></td>
              <td class="right">
                <div class="actions">
                  <a class="btn ghost sm" href="/admin/content/<?= htmlspecialchars((string) $s['uuid']) ?>">Review</a>
                  <?php if ($canManage): ?>
                    <form method="post" action="/admin/content/<?= htmlspecialchars((string) $s['uuid']) ?>/feature" style="display:inline">
                      <button class="btn ghost sm" type="submit"><?= (int) $s['is_featured'] === 1 ? 'Unfeature' : 'Feature' ?></button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($tab === 'chapters'): ?>
  <div class="card">
    <?php if (empty($chapters)): ?>
      <div class="empty">No chapters match this filter.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Chapter</th><th>Story</th><th>Status</th><th>Moderation</th><th class="right">Reads</th></tr></thead>
        <tbody>
          <?php foreach ($chapters as $c): ?>
            <tr>
              <td><strong><?= str_pad((string) $c['chapter_number'], 2, '0', STR_PAD_LEFT) ?>. <?= htmlspecialchars((string) $c['title']) ?></strong></td>
              <td class="muted"><?= htmlspecialchars((string) $c['story_title']) ?></td>
              <td><span class="pill <?= htmlspecialchars((string) $c['status']) ?>"><?= htmlspecialchars((string) $c['status']) ?></span></td>
              <td>
                <?php $ms = (string) ($c['moderation_status'] ?? 'approved'); ?>
                <span class="pill <?= $ms === 'removed' ? 'banned' : 'active' ?>"><?= htmlspecialchars($ms) ?></span>
              </td>
              <td class="right"><?= $n($c['views']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($tab === 'authors'): ?>
  <div class="card">
    <h2>Featured authors</h2>
    <?php if (empty($featuredAuthors)): ?>
      <div class="empty">No authors are featured yet. Feature one from a story page.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Author</th><th class="right"></th></tr></thead>
        <tbody>
          <?php foreach ($featuredAuthors as $a): ?>
            <tr>
              <td><strong><?= htmlspecialchars((string) $a['pen_name']) ?></strong></td>
              <td class="right">
                <?php if ($canManage): ?>
                  <form method="post" action="/admin/content/authors/<?= htmlspecialchars((string) $a['uuid']) ?>/feature" style="display:inline">
                    <button class="btn ghost sm" type="submit">Unfeature</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($tab === 'collections'): ?>
  <div class="card">
    <h2>Featured collections</h2>
    <?php if (empty($featuredCollections)): ?>
      <div class="empty">No collections are featured yet.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Collection</th><th>Owner</th><th class="right"></th></tr></thead>
        <tbody>
          <?php foreach ($featuredCollections as $c): ?>
            <tr>
              <td><strong><?= htmlspecialchars((string) $c['name']) ?></strong></td>
              <td class="muted"><?= htmlspecialchars((string) $c['username']) ?></td>
              <td class="right">
                <?php if ($canManage): ?>
                  <form method="post" action="/admin/content/collections/<?= htmlspecialchars((string) $c['uuid']) ?>/feature" style="display:inline">
                    <button class="btn ghost sm" type="submit">Unfeature</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
<?php endif; ?>
