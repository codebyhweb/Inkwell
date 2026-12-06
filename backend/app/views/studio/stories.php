<?php
/** @var array $stories */
$fmt = fn($n) => number_format((int) $n);
?>
<div class="top">
  <div>
    <h1>Stories</h1>
    <div class="sub"><?= count($stories) ?> <?= count($stories) === 1 ? 'story' : 'stories' ?> in your library.</div>
  </div>
  <a class="btn" href="/studio/stories/new">New story</a>
</div>

<div class="card">
  <?php if (empty($stories)): ?>
    <div class="empty">No stories yet. <a href="/studio/stories/new">Create your first story.</a></div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Title</th>
          <th>Status</th>
          <th>Completion</th>
          <th class="right">Chapters</th>
          <th class="right">Words</th>
          <th class="right">Reads</th>
          <th class="right">Rating</th>
          <th class="right"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($stories as $s): ?>
          <tr>
            <td><a href="/studio/stories/<?= htmlspecialchars($s['uuid']) ?>"><strong><?= htmlspecialchars($s['title']) ?></strong></a></td>
            <td><span class="pill <?= htmlspecialchars($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
            <td class="muted"><?= htmlspecialchars($s['completion_status']) ?></td>
            <td class="right"><?= $fmt($s['chapter_count']) ?></td>
            <td class="right"><?= $fmt($s['word_count']) ?></td>
            <td class="right"><?= $fmt($s['views']) ?></td>
            <td class="right">
              <?= $s['rating_count'] > 0 ? number_format((float) $s['avg_rating'], 1) . ' (' . $fmt($s['rating_count']) . ')' : '—' ?>
            </td>
            <td class="right"><a class="btn ghost sm" href="/studio/stories/<?= htmlspecialchars($s['uuid']) ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
