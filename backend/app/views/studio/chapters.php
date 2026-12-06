<?php
/** @var array $chapters */
$fmt = fn($n) => number_format((int) $n);
?>
<div class="top">
  <div>
    <h1>Chapters</h1>
    <div class="sub">Every chapter across all of your stories.</div>
  </div>
  <a class="btn" href="/studio/stories">Manage stories</a>
</div>

<div class="card">
  <?php if (empty($chapters)): ?>
    <div class="empty">No chapters yet. Open a story to add one.</div>
  <?php else: ?>
    <div class="chapter-list">
      <?php foreach ($chapters as $c): ?>
        <div class="chapter-row">
          <div class="num"><?= str_pad((string) $c['chapter_number'], 2, '0', STR_PAD_LEFT) ?></div>
          <div class="grow">
            <div class="ttl"><?= htmlspecialchars((string) $c['title']) ?></div>
            <div class="meta">
              <?= htmlspecialchars((string) $c['story_title']) ?>
              &nbsp;·&nbsp; <?= $fmt($c['word_count']) ?> words
              &nbsp;·&nbsp; <?= $fmt($c['views']) ?> reads
            </div>
          </div>
          <span class="pill <?= htmlspecialchars((string) $c['status']) ?>"><?= htmlspecialchars((string) $c['status']) ?></span>
          <a class="btn ghost sm" href="/studio/stories/<?= htmlspecialchars((string) $c['story_uuid']) ?>/chapters/<?= (int) $c['chapter_number'] ?>/edit">Edit</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
