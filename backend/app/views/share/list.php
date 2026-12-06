<?php
/** @var array $meta */
/** @var array $list */
/** @var array $stories */
$listUrl = htmlspecialchars($meta['url']);
?>
<div class="card">
  <h1><?= htmlspecialchars($list['name']) ?></h1>
  <div class="muted">A reading list by <?= htmlspecialchars($list['username']) ?> · <?= count($stories) ?> <?= count($stories) === 1 ? 'story' : 'stories' ?></div>
  <?php if (!empty($list['description'])): ?>
    <p style="margin-top:12px;font-size:14px"><?= htmlspecialchars((string) $list['description']) ?></p>
  <?php endif; ?>
  <div class="share-bar">
    <a class="btn" href="/">Open on Inkwell</a>
    <button class="btn ghost" type="button" data-copy="<?= $listUrl ?>">Copy link</button>
    <button class="btn ghost" type="button" data-native-share data-url="<?= $listUrl ?>" data-title="<?= htmlspecialchars($list['name']) ?>">Share</button>
  </div>
</div>

<div class="card">
  <h2>Stories in this list</h2>
  <?php if ($stories === []): ?>
    <div class="empty">This list is empty right now.</div>
  <?php else: ?>
    <?php foreach ($stories as $i => $s): ?>
      <div class="story-row">
        <div style="width:26px;color:var(--muted);font-size:12px"><?= $i + 1 ?></div>
        <img class="mini" src="/social-cover?title=<?= rawurlencode((string) $s['title']) ?>&key=<?= rawurlencode((string) ($s['cover'] ?? 'purple')) ?>" alt="">
        <div style="flex:1;min-width:0">
          <a href="/story/<?= htmlspecialchars((string) $s['uuid']) ?>" style="font-weight:600;font-size:14.5px"><?= htmlspecialchars((string) $s['title']) ?></a>
          <div class="muted"><?= htmlspecialchars((string) $s['author']) ?> · <?= htmlspecialchars((string) $s['genre']) ?> · <?= (int) $s['chapter_count'] ?> chapters</div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
