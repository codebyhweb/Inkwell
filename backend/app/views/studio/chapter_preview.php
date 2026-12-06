<?php
/** @var object $story */
/** @var object $chapter */
$storyUuid = htmlspecialchars((string) $story->uuid);
?>
<div class="top">
  <div>
    <h1>Preview — Chapter <?= (int) $chapter->chapter_number ?></h1>
    <div class="sub">
      <?= htmlspecialchars((string) $story->title) ?>
      &nbsp;·&nbsp; <?= htmlspecialchars((string) $chapter->title) ?>
      &nbsp;·&nbsp; <?= number_format((int) $chapter->word_count) ?> words
      &nbsp;·&nbsp; <?= max(1, (int) ceil(((int) $chapter->word_count) / 200)) ?> min read
    </div>
  </div>
  <div class="actions">
    <a class="btn ghost" href="/studio/stories/<?= $storyUuid ?>/chapters/<?= (int) $chapter->chapter_number ?>/edit">Back to editor</a>
  </div>
</div>

<div class="card">
  <h2 style="margin-top:0"><?= htmlspecialchars((string) $chapter->title) ?></h2>
  <div class="reader-body"><?= \app\services\ContentSanitizer::render((string) $chapter->content) ?></div>
</div>
