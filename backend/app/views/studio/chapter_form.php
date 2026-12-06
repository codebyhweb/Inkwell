<?php
/** @var object $story */
/** @var object|null $chapter */
/** @var int $nextNumber */
$isEdit = $chapter !== null;
$storyUuid = htmlspecialchars((string) $story->uuid);
$back = '/studio/stories/' . $storyUuid;
$action = $isEdit
    ? '/studio/stories/' . $storyUuid . '/chapters/' . (int) $chapter->chapter_number
    : '/studio/stories/' . $storyUuid . '/chapters';
$val = fn(string $key, $default = '') => htmlspecialchars((string) ($isEdit ? ($chapter->$key ?? $default) : $default));
$words = $isEdit ? (int) $chapter->word_count : 0;
$reading = max(1, (int) ceil($words / 200));
?>
<div class="top">
  <div>
    <h1><?= $isEdit ? 'Edit chapter' : 'New chapter' ?></h1>
    <div class="sub">
      <?= htmlspecialchars((string) $story->title) ?>
      &nbsp;·&nbsp; Chapter <?= (int) $nextNumber ?>
      &nbsp;·&nbsp; <span id="wordCount"><?= number_format($words) ?></span> words
      &nbsp;·&nbsp; <span id="readTime"><?= $reading ?></span> min read
      <span id="saveState" class="meta"></span>
    </div>
  </div>
  <div class="actions">
    <?php if ($isEdit): ?>
      <a class="btn ghost" href="/studio/stories/<?= $storyUuid ?>/chapters/<?= (int) $chapter->chapter_number ?>/preview" target="_blank" rel="noopener">Preview</a>
    <?php endif; ?>
    <a class="btn ghost" href="<?= $back ?>">Back to story</a>
  </div>
</div>

<form class="card" id="chapterForm" method="post" action="<?= $action ?>"
      data-autosave="/studio/stories/<?= $storyUuid ?>/chapters/autosave"
      data-chapter="<?= $isEdit ? (int) $chapter->chapter_number : 0 ?>">
  <div class="field">
    <label for="title">Chapter title</label>
    <input id="title" type="text" name="title" value="<?= $val('title') ?>" required>
  </div>

  <div class="field">
    <label for="content">Content</label>
    <div class="toolbar">
      <button type="button" class="tbtn" data-cmd="bold"><b>B</b></button>
      <button type="button" class="tbtn" data-cmd="italic"><i>I</i></button>
      <button type="button" class="tbtn" data-cmd="underline"><u>U</u></button>
      <button type="button" class="tbtn" data-block="h2">H2</button>
      <button type="button" class="tbtn" data-block="h3">H3</button>
      <button type="button" class="tbtn" data-block="blockquote">Quote</button>
      <button type="button" class="tbtn" data-block="p">Paragraph</button>
      <button type="button" class="tbtn" id="saveNow">Save draft</button>
    </div>
    <div id="editor" class="editor" contenteditable="true" role="textbox" aria-multiline="true"><?= $val('content') ?></div>
    <input type="hidden" name="content" id="contentField" value="<?= $val('content') ?>">
    <div class="meta" style="margin-top:6px">Formatting is limited to headings, emphasis, quotes and lists. Scripts and inline handlers are stripped before saving.</div>
  </div>

  <div class="row">
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= $isEdit && $chapter->status === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="actions">
    <button class="btn" type="submit"><?= $isEdit ? 'Save chapter' : 'Create chapter' ?></button>
  </div>
</form>

<?php if ($isEdit): ?>
  <form method="post" action="/studio/stories/<?= $storyUuid ?>/chapters/<?= (int) $chapter->chapter_number ?>/delete"
        onsubmit="return confirm('Delete this chapter?');">
    <button class="btn danger" type="submit">Delete chapter</button>
  </form>
<?php endif; ?>

<script>
(function () {
  var form = document.getElementById('chapterForm');
  var editor = document.getElementById('editor');
  var hidden = document.getElementById('contentField');
  var wordCount = document.getElementById('wordCount');
  var readTime = document.getElementById('readTime');
  var saveState = document.getElementById('saveState');
  if (!form || !editor || !hidden) { return; }

  var dirty = false;
  var submitting = false;
  var timer = null;
  var chapterNumber = parseInt(form.getAttribute('data-chapter'), 10) || 0;
  var autosaveUrl = form.getAttribute('data-autosave');

  function sync() {
    hidden.value = editor.innerHTML;
  }

  function countWords(text) {
    var plain = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    return plain === '' ? 0 : plain.split(' ').length;
  }

  function updateStats() {
    var words = countWords(editor.innerHTML);
    if (wordCount) { wordCount.textContent = words.toLocaleString(); }
    if (readTime) { readTime.textContent = String(Math.max(1, Math.ceil(words / 200))); }
  }

  function setState(text) {
    if (saveState) { saveState.textContent = text ? ' · ' + text : ''; }
  }

  function autosave() {
    if (!dirty || !autosaveUrl) { return; }
    var body = new URLSearchParams();
    body.append('chapter_number', String(chapterNumber));
    body.append('title', document.getElementById('title').value);
    body.append('content', editor.innerHTML);

    setState('saving…');
    fetch(autosaveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (json) {
      if (json && json.success) {
        dirty = false;
        if (json.data) {
          chapterNumber = json.data.chapter_number || chapterNumber;
          form.setAttribute('data-chapter', String(chapterNumber));
        }
        var stamp = new Date().toLocaleTimeString();
        setState('saved ' + stamp);
      } else {
        setState('not saved');
      }
    }).catch(function () {
      setState('not saved');
    });
  }

  function scheduleSave() {
    if (timer) { clearTimeout(timer); }
    timer = setTimeout(autosave, 2500);
  }

  editor.addEventListener('input', function () {
    dirty = true;
    sync();
    updateStats();
    setState('unsaved changes');
    scheduleSave();
  });

  var titleInput = document.getElementById('title');
  if (titleInput) {
    titleInput.addEventListener('input', function () {
      dirty = true;
      setState('unsaved changes');
      scheduleSave();
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('.tbtn[data-cmd]'), function (btn) {
    btn.addEventListener('click', function () {
      document.execCommand(btn.getAttribute('data-cmd'), false, null);
      editor.focus();
      sync();
      dirty = true;
      setState('unsaved changes');
      scheduleSave();
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.tbtn[data-block]'), function (btn) {
    btn.addEventListener('click', function () {
      document.execCommand('formatBlock', false, btn.getAttribute('data-block'));
      editor.focus();
      sync();
      dirty = true;
      setState('unsaved changes');
      scheduleSave();
    });
  });

  var saveNow = document.getElementById('saveNow');
  if (saveNow) {
    saveNow.addEventListener('click', function () { autosave(); });
  }

  form.addEventListener('submit', function () {
    submitting = true;
    sync();
  });

  window.addEventListener('beforeunload', function (event) {
    if (dirty && !submitting) {
      event.preventDefault();
      event.returnValue = '';
      return '';
    }
    return undefined;
  });

  Array.prototype.forEach.call(document.querySelectorAll('a[href]'), function (link) {
    link.addEventListener('click', function (event) {
      if (dirty && !submitting && !window.confirm('You have unsaved changes. Leave this page anyway?')) {
        event.preventDefault();
      }
    });
  });

  updateStats();
})();
</script>
