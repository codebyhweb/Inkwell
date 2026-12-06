<?php
$g = $genres ?? [];
$f = $featured ?? [];
$icons = [
    'fantasy' => '✦', 'romance' => '♡', 'science-fiction' => '◈', 'mystery' => '◐',
    'thriller' => '◭', 'horror' => '◮', 'historical-fiction' => '◰', 'poetry' => '❧',
];
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumb"><a href="/">Home</a> / Genres</div>
    <h1>Browse by genre.</h1>
    <p>Twenty-two categories, from sweeping fantasy to quiet literary fiction. Every genre page lists stories sorted by what readers are actually finishing.</p>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <div class="cards">
      <?php foreach ($g as $genre): ?>
        <?php $slug = (string) $genre['slug']; ?>
        <a class="card" href="/#<?= htmlspecialchars($slug) ?>" style="display:block">
          <div class="ico"><?= $icons[$slug] ?? '◈' ?></div>
          <h3><?= htmlspecialchars((string) $genre['name']) ?></h3>
          <p><?= (int) $genre['story_count'] ?> <?= (int) $genre['story_count'] === 1 ? 'story' : 'stories' ?> published</p>
        </a>
      <?php endforeach; ?>
      <?php if ($g === []): ?>
        <div class="card"><h3>Genres are loading</h3><p>Genre shelves appear here as soon as the catalogue has active categories.</p></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($f !== []): ?>
<section class="band alt">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">Across all genres</div>
      <h2>What readers are opening right now.</h2>
    </div>
    <div class="book-list">
      <?php foreach ($f as $b): ?>
        <a class="book" href="/story/<?= htmlspecialchars((string) $b['uuid']) ?>">
          <div class="cv"><?= htmlspecialchars((string) $b['title']) ?></div>
          <div class="bd">
            <b><?= htmlspecialchars((string) $b['title']) ?></b>
            <small><?= htmlspecialchars((string) ($b['genre_name'] ?? 'Inkwell')) ?> · <?= htmlspecialchars((string) ($b['writer_name'] ?? '')) ?></small>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="band">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">Not sure where to start</div>
      <h2>Search by what the story feels like.</h2>
      <p>Tags describe tone and content rather than category — slow burn, enemies to lovers, found family, magic system, unreliable narrator. Combine a genre with a tag and the catalogue narrows fast.</p>
    </div>
    <div class="pillrow">
      <span>slow burn</span><span>enemies to lovers</span><span>found family</span><span>magic system</span>
      <span>second chance</span><span>dark academia</span><span>morally grey</span><span>coming of age</span>
      <span>unreliable narrator</span><span>chosen one</span><span>royal intrigue</span><span>small town</span>
    </div>
    <div style="margin-top:26px"><a class="btn" href="/mobile">Open the app to search</a></div>
  </div>
</section>
