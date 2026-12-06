<?php
/** @var array $meta */
/** @var array $story */
/** @var array $chapters */
$cover = htmlspecialchars($meta['image']);
$storyUrl = htmlspecialchars($meta['url']);
?>
<div class="card">
  <div class="hero">
    <img class="cover" src="<?= $cover ?>" alt="<?= htmlspecialchars($story['title']) ?> cover">
    <div style="flex:1;min-width:220px">
      <h1><?= htmlspecialchars($story['title']) ?></h1>
      <div class="muted">by <a href="/author/<?= htmlspecialchars($story['writer_uuid']) ?>"><?= htmlspecialchars($story['author']) ?></a></div>
      <div class="chips">
        <?php if (!empty($story['genre'])): ?><span class="chip"><?= htmlspecialchars($story['genre']) ?></span><?php endif; ?>
        <span class="chip"><?= htmlspecialchars($story['completion_status']) ?></span>
        <span class="chip"><?= htmlspecialchars($story['age_rating']) ?></span>
        <?php if (!empty($story['is_premium'])): ?><span class="chip">Premium</span><?php endif; ?>
      </div>
      <div class="stat-row">
        <div class="stat"><b><?= number_format((int) $story['views']) ?></b><span>Reads</span></div>
        <div class="stat"><b><?= (int) $story['chapter_count'] ?></b><span>Chapters</span></div>
        <div class="stat"><b><?= (int) $story['rating_count'] > 0 ? number_format((float) $story['rating'], 1) : '—' ?></b><span>Rating</span></div>
        <div class="stat"><b><?= htmlspecialchars($story['reading_time']) ?></b><span>Read time</span></div>
      </div>
      <div class="share-bar">
        <a class="btn" href="/">Read on Readora</a>
        <button class="btn ghost" type="button" data-copy="<?= $storyUrl ?>">Copy link</button>
        <button class="btn ghost" type="button" data-native-share data-url="<?= $storyUrl ?>" data-title="<?= htmlspecialchars($story['title']) ?>">Share</button>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($story['description'])): ?>
  <div class="card">
    <h2>About this story</h2>
    <div class="body-text"><?= \app\services\ContentSanitizer::render((string) $story['description']) ?></div>
  </div>
<?php endif; ?>

<div class="card">
  <h2>Chapters</h2>
  <?php if (empty($chapters)): ?>
    <div class="empty">No chapters published yet.</div>
  <?php else: ?>
    <?php foreach ($chapters as $c): ?>
      <div class="story-row">
        <div style="width:34px;color:var(--accent);font-family:Georgia,serif"><?= str_pad((string) $c['chapter_number'], 2, '0', STR_PAD_LEFT) ?></div>
        <div style="flex:1;min-width:0">
          <div style="font-weight:600;font-size:14px"><?= htmlspecialchars((string) $c['title']) ?></div>
          <div class="muted"><?= htmlspecialchars((string) ($c['reading_time'] ?? '')) ?></div>
        </div>
        <a class="btn ghost" href="/story/<?= htmlspecialchars($story['uuid']) ?>/chapter/<?= (int) $c['chapter_number'] ?>">Read</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
