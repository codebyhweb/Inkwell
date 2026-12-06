<?php
/** @var object $story */
/** @var array $chapters */
$fmt = fn($n) => number_format((int) $n);
$uuid = htmlspecialchars((string) $story->uuid);
$status = (string) $story->status;
$blockers = [];
if (trim((string) $story->description) === '') { $blockers[] = 'Add a description'; }
if (trim((string) $story->cover) === '') { $blockers[] = 'Add a cover'; }
if ((int) $story->category_id <= 0) { $blockers[] = 'Choose at least one genre'; }
if ((int) $story->language_id <= 0) { $blockers[] = 'Choose a language'; }
if (!(int) ($story->copyright_declared ?? 0)) { $blockers[] = 'Confirm the copyright declaration'; }
$publishedChapters = 0;
foreach ($chapters as $c) {
    if ((string) $c['status'] === 'published') { $publishedChapters++; }
}
if ($publishedChapters === 0) { $blockers[] = 'Publish at least one chapter'; }
?>
<div class="top">
  <div>
    <h1><?= htmlspecialchars((string) $story->title) ?></h1>
    <div class="sub">
      <span class="pill <?= htmlspecialchars($status) ?>"><?= htmlspecialchars($status) ?></span>
      &nbsp; <?= htmlspecialchars((string) $story->completion_status) ?>
      &nbsp;·&nbsp; <?= $fmt(count($chapters)) ?> chapters
      &nbsp;·&nbsp; <?= $fmt($story->views) ?> reads
      <?php if (!empty($story->archived_at)): ?>
        &nbsp;·&nbsp; archived <?= htmlspecialchars((string) $story->archived_at) ?>
      <?php endif; ?>
    </div>
  </div>
  <div class="actions">
    <a class="btn ghost" href="/studio/stories/<?= $uuid ?>/preview" target="_blank" rel="noopener">Preview</a>
    <a class="btn ghost" href="/studio/stories/<?= $uuid ?>/edit">Edit details</a>
    <?php if ($status === 'archived'): ?>
      <form method="post" action="/studio/stories/<?= $uuid ?>/restore" style="display:inline">
        <button class="btn" type="submit">Restore to draft</button>
      </form>
    <?php elseif ($status === 'published'): ?>
      <form method="post" action="/studio/stories/<?= $uuid ?>/unpublish" style="display:inline">
        <button class="btn ghost" type="submit">Unpublish</button>
      </form>
      <form method="post" action="/studio/stories/<?= $uuid ?>/archive" style="display:inline"
            onsubmit="return confirm('Archive this story? Readers will no longer see it.');">
        <button class="btn ghost" type="submit">Archive</button>
      </form>
    <?php else: ?>
      <form method="post" action="/studio/stories/<?= $uuid ?>/publish" style="display:inline">
        <button class="btn" type="submit">Publish</button>
      </form>
      <form method="post" action="/studio/stories/<?= $uuid ?>/archive" style="display:inline"
            onsubmit="return confirm('Archive this story?');">
        <button class="btn ghost" type="submit">Archive</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($blockers !== [] && $status !== 'published'): ?>
  <div class="card">
    <h2>Before you publish</h2>
    <ul class="checks">
      <?php foreach ($blockers as $b): ?>
        <li><?= htmlspecialchars($b) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if (!empty($story->description)): ?>
  <div class="card">
    <h2>Description</h2>
    <p class="muted" style="font-size:13px;line-height:1.7"><?= nl2br(htmlspecialchars(strip_tags((string) $story->description), ENT_QUOTES, 'UTF-8')) ?></p>
  </div>
<?php endif; ?>

<div class="card">
  <div class="top" style="margin-bottom:10px">
    <h2 style="margin:0">Chapters</h2>
    <div class="actions">
      <a class="btn sm ghost" href="/studio/chapters">All chapters</a>
      <a class="btn sm" href="/studio/stories/<?= $uuid ?>/chapters/new">Add chapter</a>
    </div>
  </div>

  <?php if (empty($chapters)): ?>
    <div class="empty">No chapters yet. <a href="/studio/stories/<?= $uuid ?>/chapters/new">Write the first chapter.</a></div>
  <?php else: ?>
    <div class="chapter-list" id="chapterList" data-story="<?= $uuid ?>">
      <?php foreach ($chapters as $c): ?>
        <div class="chapter-row" draggable="true" data-number="<?= (int) $c['chapter_number'] ?>">
          <div class="num"><?= str_pad((string) $c['chapter_number'], 2, '0', STR_PAD_LEFT) ?></div>
          <div class="grow">
            <div class="ttl"><?= htmlspecialchars((string) $c['title']) ?></div>
            <div class="meta">
              <?= $fmt($c['word_count']) ?> words ·
              <?= max(1, (int) ceil(((int) $c['word_count']) / 200)) ?> min read ·
              <?= $fmt($c['views']) ?> reads ·
              <?= $fmt($c['comments_count']) ?> comments
            </div>
          </div>
          <span class="pill <?= htmlspecialchars((string) $c['status']) ?>"><?= htmlspecialchars((string) $c['status']) ?></span>
          <a class="btn ghost sm" href="/studio/stories/<?= $uuid ?>/chapters/<?= (int) $c['chapter_number'] ?>/preview" target="_blank" rel="noopener">Preview</a>
          <a class="btn ghost sm" href="/studio/stories/<?= $uuid ?>/chapters/<?= (int) $c['chapter_number'] ?>/edit">Edit</a>
          <form method="post" style="display:inline"
                action="/studio/stories/<?= $uuid ?>/chapters/<?= (int) $c['chapter_number'] ?>/<?= (string) $c['status'] === 'published' ? 'unpublish' : 'publish' ?>">
            <button class="btn ghost sm" type="submit"><?= (string) $c['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="meta" style="margin-top:10px">Drag a chapter to reorder it.</div>
  <?php endif; ?>
</div>

<form method="post" action="/studio/stories/<?= $uuid ?>/delete"
      onsubmit="return confirm('Delete this story and all of its chapters? This cannot be undone.');">
  <button class="btn danger" type="submit">Delete story</button>
</form>

<script>
(function () {
  var list = document.getElementById('chapterList');
  if (!list) { return; }
  var dragging = null;

  function numbers() {
    return Array.prototype.map.call(list.querySelectorAll('.chapter-row'), function (row) {
      return parseInt(row.getAttribute('data-number'), 10);
    });
  }

  function save() {
    var body = new URLSearchParams();
    numbers().forEach(function (n) { body.append('order[]', String(n)); });
    fetch('/studio/stories/' + list.getAttribute('data-story') + '/chapters/reorder', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (json) {
      if (json && json.success) {
        window.location.reload();
      }
    }).catch(function () {});
  }

  list.addEventListener('dragstart', function (event) {
    var row = event.target.closest('.chapter-row');
    if (!row) { return; }
    dragging = row;
    row.style.opacity = '0.4';
  });

  list.addEventListener('dragend', function () {
    if (dragging) { dragging.style.opacity = ''; }
    dragging = null;
  });

  list.addEventListener('dragover', function (event) {
    event.preventDefault();
    var row = event.target.closest('.chapter-row');
    if (!row || !dragging || row === dragging) { return; }
    var rect = row.getBoundingClientRect();
    var after = (event.clientY - rect.top) > rect.height / 2;
    list.insertBefore(dragging, after ? row.nextSibling : row);
  });

  list.addEventListener('drop', function (event) {
    event.preventDefault();
    save();
  });
})();
</script>
