<?php
/** @var object|null $story */
/** @var array $categories */
/** @var array $tags */
/** @var array $languages */
/** @var array $selectedGenres */
/** @var array $selectedTags */
$isEdit = $story !== null;
$action = $isEdit ? '/studio/stories/' . htmlspecialchars((string) $story->uuid) : '/studio/stories';
$val = fn(string $key, $default = '') => htmlspecialchars((string) ($isEdit ? ($story->$key ?? $default) : $default));
$currentLanguage = $isEdit ? (int) ($story->language_id ?? 0) : (int) ($languages[0]['id'] ?? 1);
$declared = $isEdit && (int) ($story->copyright_declared ?? 0) === 1;
?>
<div class="top">
  <div>
    <h1><?= $isEdit ? 'Edit story' : 'New story' ?></h1>
    <div class="sub"><?= $isEdit ? 'Update the details readers see.' : 'Start with the basics — you can change everything later.' ?></div>
  </div>
  <a class="btn ghost" href="<?= $isEdit ? '/studio/stories/' . htmlspecialchars((string) $story->uuid) : '/studio/stories' ?>">Cancel</a>
</div>

<form class="card" id="storyForm" method="post" action="<?= $action ?>">
  <div class="field">
    <label for="title">Title <span class="req">required</span></label>
    <input id="title" type="text" name="title" value="<?= $val('title') ?>" required>
  </div>

  <div class="field">
    <label for="subtitle">Subtitle</label>
    <input id="subtitle" type="text" name="subtitle" value="<?= $val('subtitle') ?>" placeholder="One line that hooks a reader">
  </div>

  <div class="field">
    <label for="description">Description <span class="req">required before publishing</span></label>
    <textarea id="description" name="description" rows="6"><?= $val('description') ?></textarea>
  </div>

  <div class="row">
    <div class="field">
      <label for="category_id">Primary genre</label>
      <select id="category_id" name="category_id">
        <option value="">Uncategorised</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $isEdit && (int) $story->category_id === (int) $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="language_id">Language <span class="req">required</span></label>
      <select id="language_id" name="language_id" required>
        <?php foreach ($languages as $l): ?>
          <option value="<?= (int) $l['id'] ?>" <?= $currentLanguage === (int) $l['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($l['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="age_rating">Content rating <span class="req">required</span></label>
      <select id="age_rating" name="age_rating">
        <?php foreach (['all' => 'All ages', 'teen' => 'Teen', 'mature' => 'Mature'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= $isEdit && $story->age_rating === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="completion_status">Story status</label>
      <select id="completion_status" name="completion_status">
        <?php foreach (['ongoing' => 'Ongoing', 'completed' => 'Completed', 'hiatus' => 'On hiatus'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= $isEdit && $story->completion_status === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="field">
    <label>Additional genres</label>
    <div style="display:flex;flex-wrap:wrap;gap:8px 16px;padding:12px;border:1px solid var(--line);border-radius:10px;background:var(--card)">
      <?php foreach ($categories as $c): ?>
        <label style="display:flex;align-items:center;gap:6px;color:var(--ink);font-size:12.5px;font-weight:500;margin:0">
          <input type="checkbox" name="genres[]" value="<?= (int) $c['id'] ?>" style="width:auto"
            <?= in_array((int) $c['id'], $selectedGenres, true) ? 'checked' : '' ?>>
          <?= htmlspecialchars($c['name']) ?>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="meta" style="margin-top:6px">Stories can belong to more than one genre.</div>
  </div>

  <div class="field">
    <label>Tags</label>
    <div style="display:flex;flex-wrap:wrap;gap:8px 16px;padding:12px;border:1px solid var(--line);border-radius:10px;background:var(--card)">
      <?php foreach ($tags as $t): ?>
        <label style="display:flex;align-items:center;gap:6px;color:var(--ink);font-size:12.5px;font-weight:500;margin:0">
          <input type="checkbox" name="tags[]" value="<?= (int) $t['id'] ?>" style="width:auto"
            <?= in_array((int) $t['id'], $selectedTags, true) ? 'checked' : '' ?>>
          <?= htmlspecialchars($t['name']) ?>
        </label>
      <?php endforeach; ?>
      <?php if (empty($tags)): ?>
        <span class="meta">No tags available yet.</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="field">
    <label for="cover">Cover <span class="req">required before publishing</span></label>
    <input id="cover" type="text" name="cover" value="<?= $val('cover') ?>" placeholder="purple, coral, blue… or https://">
  </div>

  <div class="field">
    <label style="display:flex;align-items:center;gap:8px;color:var(--ink)">
      <input type="checkbox" name="is_premium" value="1" style="width:auto" <?= $isEdit && (int) $story->is_premium ? 'checked' : '' ?>>
      Premium story
    </label>
  </div>

  <div class="field">
    <label style="display:flex;align-items:flex-start;gap:9px;color:var(--ink);font-weight:500">
      <input type="checkbox" name="copyright_declared" value="1" style="width:auto;margin-top:3px" <?= $declared ? 'checked' : '' ?>>
      <span>I declare that I own the rights to this work, or have permission to publish it, and that it does not infringe anyone else's copyright. <span class="req">required before publishing</span></span>
    </label>
  </div>

  <div class="actions">
    <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Create story' ?></button>
  </div>
</form>

<script>
(function () {
  var form = document.getElementById('storyForm');
  if (!form) { return; }
  var dirty = false;
  var submitting = false;

  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('change', function () { dirty = true; });
  form.addEventListener('submit', function () { submitting = true; });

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
})();
</script>
