<?php
/** @var array $categories */
?>
<div class="top">
  <div>
    <h1>Genres</h1>
    <div class="sub">Add, reorder, disable or remove content categories.</div>
  </div>
</div>

<div class="card">
  <h2>Add category</h2>
  <form method="post" action="/admin/categories">
    <div class="row">
      <div class="field" style="flex:2">
        <label for="name">Name</label>
        <input id="name" type="text" name="name" placeholder="e.g. Folklore and Mythology" required>
      </div>
      <div class="field" style="flex:3">
        <label for="description">Description</label>
        <input id="description" type="text" name="description" placeholder="Optional">
      </div>
      <div class="field" style="flex:0 0 auto;display:flex;align-items:flex-end">
        <button class="btn" type="submit">Add</button>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <h2>All categories (<?= count($categories) ?>)</h2>
  <?php if (empty($categories)): ?>
    <div class="empty">No categories yet.</div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Order</th>
          <th>Name</th>
          <th>Slug</th>
          <th class="right">Stories</th>
          <th>Status</th>
          <th class="right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td class="mono"><?= (int) $c['sort_order'] ?></td>
            <td>
              <form method="post" action="/admin/categories/<?= htmlspecialchars((string) $c['uuid']) ?>" style="display:flex;gap:6px;align-items:center">
                <input type="text" name="name" value="<?= htmlspecialchars((string) $c['name']) ?>" style="width:190px">
                <input type="text" name="description" value="<?= htmlspecialchars((string) ($c['description'] ?? '')) ?>" placeholder="Description" style="width:200px">
                <input type="number" name="sort_order" value="<?= (int) $c['sort_order'] ?>" style="width:70px">
                <input type="checkbox" name="is_active" value="1" style="width:auto" <?= (int) $c['is_active'] === 1 ? 'checked' : '' ?>>
                <button class="btn ghost sm" type="submit">Save</button>
              </form>
            </td>
            <td class="mono"><?= htmlspecialchars((string) $c['slug']) ?></td>
            <td class="right"><?= (int) $c['primary_count'] ?></td>
            <td>
              <span class="pill <?= (int) $c['is_active'] === 1 ? 'active' : 'draft' ?>">
                <?= (int) $c['is_active'] === 1 ? 'active' : 'disabled' ?>
              </span>
            </td>
            <td class="right">
              <div class="actions" style="justify-content:flex-end">
                <form method="post" action="/admin/categories/<?= htmlspecialchars((string) $c['uuid']) ?>/reorder">
                  <input type="hidden" name="uuid" value="<?= htmlspecialchars((string) $c['uuid']) ?>">
                  <input type="hidden" name="direction" value="up">
                  <button class="btn ghost sm" type="submit">↑</button>
                </form>
                <form method="post" action="/admin/categories/<?= htmlspecialchars((string) $c['uuid']) ?>/reorder">
                  <input type="hidden" name="uuid" value="<?= htmlspecialchars((string) $c['uuid']) ?>">
                  <input type="hidden" name="direction" value="down">
                  <button class="btn ghost sm" type="submit">↓</button>
                </form>
                <form method="post" action="/admin/categories/<?= htmlspecialchars((string) $c['uuid']) ?>/toggle">
                  <button class="btn ghost sm" type="submit"><?= (int) $c['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
                </form>
                <form method="post" action="/admin/categories/<?= htmlspecialchars((string) $c['uuid']) ?>/delete"
                      onsubmit="return confirm('Remove this category?');">
                  <button class="btn danger sm" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
