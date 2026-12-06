<?php
/** @var array $meta */
/** @var array $profile */
$authorUrl = htmlspecialchars($meta['url']);
$stats = $profile['stats'] ?? [];
?>
<div class="card">
  <div class="hero">
    <img class="cover" style="width:110px;height:110px;border-radius:50%" src="<?= htmlspecialchars($meta['image']) ?>" alt="<?= htmlspecialchars($profile['display_name']) ?>">
    <div style="flex:1;min-width:220px">
      <h1><?= htmlspecialchars($profile['display_name']) ?></h1>
      <div class="muted">@<?= htmlspecialchars($profile['handle']) ?><?= !empty($profile['verified']) ? ' · Verified' : '' ?></div>
      <?php if (!empty($profile['bio'])): ?>
        <p style="margin-top:10px;font-size:14px"><?= htmlspecialchars((string) $profile['bio']) ?></p>
      <?php endif; ?>
      <?php if (!empty($profile['genre_focus'])): ?>
        <div class="chips"><span class="chip"><?= htmlspecialchars((string) $profile['genre_focus']) ?></span></div>
      <?php endif; ?>
      <div class="stat-row">
        <div class="stat"><b><?= number_format((int) ($stats['stories_published'] ?? 0)) ?></b><span>Stories</span></div>
        <div class="stat"><b><?= number_format((int) ($stats['followers'] ?? 0)) ?></b><span>Followers</span></div>
        <div class="stat"><b><?= number_format((int) ($stats['total_reads'] ?? 0)) ?></b><span>Reads</span></div>
        <div class="stat"><b><?= (float) ($stats['avg_rating'] ?? 0) > 0 ? number_format((float) $stats['avg_rating'], 2) : '—' ?></b><span>Rating</span></div>
      </div>
      <div class="share-bar">
        <a class="btn" href="/">Follow on Inkwell</a>
        <button class="btn ghost" type="button" data-copy="<?= $authorUrl ?>">Copy link</button>
        <button class="btn ghost" type="button" data-native-share data-url="<?= $authorUrl ?>" data-title="<?= htmlspecialchars($profile['display_name']) ?>">Share</button>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($profile['social_links'])): ?>
  <div class="card">
    <h2>Links</h2>
    <?php foreach ($profile['social_links'] as $link): ?>
      <div style="padding:6px 0"><a href="<?= htmlspecialchars($link['url']) ?>" rel="noopener nofollow"><?= htmlspecialchars($link['label']) ?></a></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <h2>Published stories</h2>
  <?php if (empty($profile['stories'])): ?>
    <div class="empty">No published stories yet.</div>
  <?php else: ?>
    <?php foreach ($profile['stories'] as $s): ?>
      <div class="story-row">
        <img class="mini" src="/social-cover?title=<?= rawurlencode((string) $s['title']) ?>&key=<?= rawurlencode((string) ($s['cover'] ?? 'purple')) ?>" alt="">
        <div style="flex:1;min-width:0">
          <a href="/story/<?= htmlspecialchars((string) $s['uuid']) ?>" style="font-weight:600;font-size:14.5px"><?= htmlspecialchars((string) $s['title']) ?></a>
          <div class="muted"><?= htmlspecialchars((string) $s['genre']) ?> · <?= (int) $s['chapter_count'] ?> chapters · <?= number_format((int) $s['views']) ?> reads</div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
