<?php
/** @var array $meta */
/** @var array $story */
/** @var array $chapter */
$storyUrl = htmlspecialchars($meta['url']);
?>
<div class="card">
  <div class="muted" style="margin-bottom:6px">
    <a href="/story/<?= htmlspecialchars($story['uuid']) ?>"><?= htmlspecialchars($story['title']) ?></a>
    · by <?= htmlspecialchars($story['author']) ?>
  </div>
  <h1>Chapter <?= (int) $chapter['chapter_number'] ?>: <?= htmlspecialchars((string) $chapter['title']) ?></h1>
  <div class="share-bar">
    <a class="btn" href="/">Keep reading on Readora</a>
    <button class="btn ghost" type="button" data-copy="<?= $storyUrl ?>">Copy link</button>
    <button class="btn ghost" type="button" data-native-share data-url="<?= $storyUrl ?>" data-title="<?= htmlspecialchars((string) $chapter['title']) ?>">Share</button>
  </div>
</div>

<div class="card">
  <div class="body-text"><?= \app\services\ContentSanitizer::render((string) $chapter['content']) ?></div>
</div>

<div class="card">
  <div style="display:flex;gap:10px;justify-content:space-between;flex-wrap:wrap">
    <?php if ((int) $chapter['chapter_number'] > 1): ?>
      <a class="btn ghost" href="/story/<?= htmlspecialchars($story['uuid']) ?>/chapter/<?= (int) $chapter['chapter_number'] - 1 ?>">← Previous</a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>
    <a class="btn ghost" href="/story/<?= htmlspecialchars($story['uuid']) ?>/chapter/<?= (int) $chapter['chapter_number'] + 1 ?>">Next →</a>
  </div>
</div>
