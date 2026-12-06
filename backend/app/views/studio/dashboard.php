<?php
/** @var array $stats */
/** @var array $stories */
/** @var array $comments */
/** @var array $activity */
/** @var object $writer */
$fmt = fn($n) => number_format((int) $n);
?>
<div class="top">
  <div>
    <h1>Welcome back, <?= htmlspecialchars($writer->pen_name) ?></h1>
    <div class="sub">Here is how your writing is doing right now.</div>
  </div>
  <div class="actions">
    <a class="btn ghost" href="/studio/chapters">All chapters</a>
    <a class="btn" href="/studio/stories/new">New story</a>
  </div>
</div>

<div class="grid">
  <div class="kpi"><div class="v"><?= $fmt($stats['published']) ?></div><div class="l">Published stories</div></div>
  <div class="kpi"><div class="v"><?= $fmt($stats['drafts']) ?></div><div class="l">Drafts</div></div>
  <div class="kpi"><div class="v"><?= $fmt($stats['published_chapters']) ?></div><div class="l">Published chapters</div></div>
  <div class="kpi"><div class="v"><?= $fmt($stats['views']) ?></div><div class="l">Total reads</div></div>
  <div class="kpi"><div class="v"><?= $fmt($stats['followers']) ?></div><div class="l">Followers</div></div>
  <div class="kpi"><div class="v"><?= $fmt($stats['comments']) ?></div><div class="l">Recent comments</div></div>
</div>

<div class="card">
  <h2>Story performance</h2>
  <?php if (empty($stories)): ?>
    <div class="empty">You have not created a story yet. <a href="/studio/stories/new">Start your first one.</a></div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Story</th>
          <th>Status</th>
          <th class="right">Chapters</th>
          <th class="right">Reads</th>
          <th class="right">Rating</th>
          <th class="right">Updated</th>
          <th class="right"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($stories as $s): ?>
          <tr>
            <td><strong><?= htmlspecialchars((string) $s['title']) ?></strong></td>
            <td><span class="pill <?= htmlspecialchars((string) $s['status']) ?>"><?= htmlspecialchars((string) $s['status']) ?></span></td>
            <td class="right"><?= $fmt($s['chapter_count']) ?></td>
            <td class="right"><?= $fmt($s['views']) ?></td>
            <td class="right">
              <?= $s['rating_count'] > 0 ? number_format((float) $s['avg_rating'], 1) . ' (' . $fmt($s['rating_count']) . ')' : '—' ?>
            </td>
            <td class="right meta"><?= htmlspecialchars((string) $s['updated_at']) ?></td>
            <td class="right"><a class="btn ghost sm" href="/studio/stories/<?= htmlspecialchars((string) $s['uuid']) ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Recent comments</h2>
  <?php if (empty($comments)): ?>
    <div class="empty">No comments on your stories yet.</div>
  <?php else: ?>
    <?php foreach ($comments as $c): ?>
      <div class="chapter-row">
        <div class="grow">
          <div class="ttl"><?= htmlspecialchars((string) ($c['reader_name'] ?: 'A reader')) ?></div>
          <div class="meta">on <?= htmlspecialchars((string) $c['story_title']) ?> · <?= htmlspecialchars((string) $c['created_at']) ?></div>
          <div style="font-size:13px;margin-top:6px;line-height:1.6"><?= htmlspecialchars((string) $c['body']) ?></div>
        </div>
        <a class="btn ghost sm" href="/studio/stories/<?= htmlspecialchars((string) $c['story_uuid']) ?>">Open</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Publishing activity</h2>
  <?php if (empty($activity)): ?>
    <div class="empty">Nothing published yet.</div>
  <?php else: ?>
    <?php foreach ($activity as $a): ?>
      <div class="chapter-row">
        <div class="num"><?= (int) $a['chapter_number'] ?></div>
        <div class="grow">
          <div class="ttl"><?= htmlspecialchars((string) $a['title']) ?></div>
          <div class="meta">
            <?= htmlspecialchars((string) $a['story_title']) ?>
            · <?= htmlspecialchars((string) ($a['published_at'] ?: $a['updated_at'])) ?>
          </div>
        </div>
        <span class="pill <?= htmlspecialchars((string) $a['status']) ?>"><?= htmlspecialchars((string) $a['status']) ?></span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
