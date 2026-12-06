<?php
/** @var object $writer */
?>
<div class="top">
  <div>
    <h1>Writer profile</h1>
    <div class="sub">This is how readers see you across Inkwell.</div>
  </div>
</div>

<form class="card" method="post" action="/studio/profile">
  <div class="row">
    <div class="field">
      <label for="pen_name">Pen name</label>
      <input id="pen_name" type="text" name="pen_name" value="<?= htmlspecialchars((string) $writer->pen_name) ?>" required>
    </div>
    <div class="field">
      <label for="display_name">Display name</label>
      <input id="display_name" type="text" name="display_name" value="<?= htmlspecialchars((string) ($writer->display_name ?? '')) ?>">
    </div>
  </div>

  <div class="field">
    <label for="genre_focus">Genre focus</label>
    <input id="genre_focus" type="text" name="genre_focus" value="<?= htmlspecialchars((string) ($writer->genre_focus ?? '')) ?>" placeholder="e.g. Fantasy, literary fiction">
  </div>

  <div class="field">
    <label for="website">Website</label>
    <input id="website" type="text" name="website" value="<?= htmlspecialchars((string) ($writer->website ?? '')) ?>" placeholder="https://">
  </div>

  <div class="field">
    <label for="bio">Bio</label>
    <textarea id="bio" name="bio" rows="5"><?= htmlspecialchars((string) ($writer->bio ?? '')) ?></textarea>
  </div>

  <div class="actions">
    <button class="btn" type="submit">Save profile</button>
    <span class="muted" style="font-size:12px"><?= htmlspecialchars((string) $writer->email) ?></span>
  </div>
</form>
