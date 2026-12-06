<?php
/** @var object $story */
/** @var array|null $firstChapter */
/** @var array $genres */
$uuid = htmlspecialchars((string) $story->uuid);
$cover = (string) ($story->cover ?: '');
$isUrl = strpos($cover, 'http') === 0;
?>
<div class="top">
  <div>
    <h1>Preview — <?= htmlspecialchars((string) $story->title) ?></h1>
    <div class="sub">This is how readers see your story page.</div>
  </div>
  <div class="actions">
    <a class="btn ghost" href="/studio/stories/<?= $uuid ?>">Back to editor</a>
  </div>
</div>

<div class="card">
  <div class="preview-head">
    <?php if ($isUrl): ?>
      <img class="preview-cover" src="<?= htmlspecialchars($cover) ?>" alt="">
    <?php else: ?>
      <div class="preview-cover preview-cover-key"><?= htmlspecialchars($cover !== '' ? $cover : 'no cover') ?></div>
    <?php endif; ?>
    <div class="grow">
      <h2 style="margin:0 0 6px"><?= htmlspecialchars((string) $story->title) ?></h2>
      <?php if (!empty($story->subtitle)): ?>
        <div class="muted" style="font-size:13px;margin-bottom:8px"><?= htmlspecialchars((string) $story->subtitle) ?></div>
      <?php endif; ?>
      <div class="meta" style="margin-bottom:8px">
        <?= htmlspecialchars((string) $writerName) ?>
        &nbsp;·&nbsp; <?= htmlspecialchars((string) $story->completion_status) ?>
        &nbsp;·&nbsp; <?= htmlspecialchars((string) $story->age_rating) ?>
        &nbsp;·&nbsp; <?= (int) $story->chapter_count ?> chapters
        &nbsp;·&nbsp; <?= number_format((int) $story->views) ?> reads
      </div>
      <?php if ($genres !== []): ?>
        <div class="tag-row">
          <?php foreach ($genres as $g): ?>
            <span class="tag"><?= htmlspecialchars($g) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (!empty($story->description)): ?>
  <div class="card">
    <h2>About this story</h2>
    <div class="reader-body"><?= \app\services\ContentSanitizer::render((string) $story->description) ?></div>
  </div>
<?php endif; ?>

<?php if ($firstChapter): ?>
  <div class="card">
    <h2>Chapter <?= (int) $firstChapter['chapter_number'] ?> — <?= htmlspecialchars((string) $firstChapter['title']) ?></h2>
    <div class="reader-body"><?= \app\services\ContentSanitizer::render((string) $firstChapter['content']) ?></div>
  </div>
<?php endif; ?>
