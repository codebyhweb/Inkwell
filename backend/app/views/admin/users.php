<?php
/** @var string $kind */
/** @var array $users */
/** @var string $search */
/** @var string $status */
/** @var string $sort */
/** @var array $summary */
/** @var array $roles */
$canManage = $adminCan('users.manage');
$canRoles = $adminCan('roles.manage');
$labels = ['reader' => 'Readers', 'writer' => 'Writers', 'admin' => 'Administrators'];
?>
<div class="top">
  <div>
    <h1>Users</h1>
    <div class="sub">Search, review and manage accounts. Every action is written to the audit log.</div>
  </div>
</div>

<div class="tabs">
  <?php foreach ($labels as $key => $label): ?>
    <a class="tab <?= $kind === $key ? 'active' : '' ?>" href="/admin/users?type=<?= $key ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<div class="grid">
  <div class="kpi"><div class="v"><?= number_format((int) $summary['total']) ?></div><div class="l">Total</div></div>
  <div class="kpi"><div class="v"><?= number_format((int) $summary['active']) ?></div><div class="l">Active</div></div>
  <div class="kpi"><div class="v"><?= number_format((int) $summary['suspended']) ?></div><div class="l">Suspended</div></div>
  <div class="kpi"><div class="v"><?= number_format((int) $summary['banned']) ?></div><div class="l">Banned</div></div>
</div>

<form class="card" method="get" action="/admin/users">
  <input type="hidden" name="type" value="<?= htmlspecialchars($kind) ?>">
  <div class="row">
    <div class="field" style="flex:2">
      <label for="q">Search by name or email</label>
      <input id="q" type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="e.g. amara or @example.com">
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['all' => 'Any status', 'active' => 'Active', 'suspended' => 'Suspended', 'banned' => 'Banned'] as $key => $label): ?>
          <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="sort">Sort</label>
      <select id="sort" name="sort">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
      </select>
    </div>
    <div class="field" style="flex:0;min-width:auto;display:flex;align-items:flex-end">
      <button class="btn" type="submit">Filter</button>
    </div>
  </div>
</form>

<div class="card">
  <?php if (empty($users)): ?>
    <div class="empty">No accounts match this filter.</div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Account</th>
          <?php if ($kind === 'admin'): ?><th>Role</th><?php endif; ?>
          <th>Status</th>
          <th class="right">Joined</th>
          <th class="right">Last sign-in</th>
          <th class="right"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars((string) $u['name']) ?></strong>
              <div class="mono"><?= htmlspecialchars((string) $u['email']) ?></div>
            </td>
            <?php if ($kind === 'admin'): ?>
              <td class="muted"><?= htmlspecialchars((string) ($roles[$u['role']] ?? $u['role'])) ?></td>
            <?php endif; ?>
            <td><span class="pill <?= htmlspecialchars((string) $u['status']) ?>"><?= htmlspecialchars((string) $u['status']) ?></span></td>
            <td class="right mono"><?= htmlspecialchars(substr((string) $u['created_at'], 0, 10)) ?></td>
            <td class="right mono"><?= htmlspecialchars((string) ($u['last_login_at'] ?? '—')) ?></td>
            <td class="right">
              <div class="actions">
                <a class="btn ghost sm" href="/admin/users/<?= htmlspecialchars($kind) ?>/<?= htmlspecialchars((string) $u['uuid']) ?>">Review</a>
                <?php if ($canManage): ?>
                  <?php if ((string) $u['status'] === 'active'): ?>
                    <form method="post" action="/admin/users/<?= htmlspecialchars((string) $u['uuid']) ?>/status" style="display:inline"
                          onsubmit="return confirm('Suspend <?= htmlspecialchars(addslashes((string) $u['name'])) ?>? They lose access until restored.');">
                      <input type="hidden" name="type" value="<?= htmlspecialchars($kind) ?>">
                      <input type="hidden" name="status" value="suspended">
                      <input type="hidden" name="reason" value="Suspended from the users list">
                      <button class="btn ghost sm" type="submit">Suspend</button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="/admin/users/<?= htmlspecialchars((string) $u['uuid']) ?>/status" style="display:inline">
                      <input type="hidden" name="type" value="<?= htmlspecialchars($kind) ?>">
                      <input type="hidden" name="status" value="active">
                      <button class="btn ghost sm" type="submit">Restore</button>
                    </form>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php if ($kind === 'admin' && $canRoles): ?>
  <div class="card">
    <h2>Create administrator</h2>
    <form method="post" action="/admin/users/admin/create">
      <div class="row">
        <div class="field"><label for="aname">Name</label><input id="aname" type="text" name="name" required></div>
        <div class="field"><label for="aemail">Email</label><input id="aemail" type="email" name="email" required></div>
        <div class="field"><label for="apass">Password (8+ chars)</label><input id="apass" type="password" name="password" required></div>
        <div class="field">
          <label for="arole">Role</label>
          <select id="arole" name="role">
            <?php foreach ($roles as $key => $label): ?>
              <option value="<?= htmlspecialchars($key) ?>" <?= $key === 'moderator' ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <button class="btn" type="submit">Create admin</button>
    </form>
  </div>
<?php endif; ?>
