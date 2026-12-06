<?php
/** @var string $kind */
/** @var array $account */
/** @var array $activity */
/** @var array $content */
/** @var array $reports */
/** @var array $logs */
/** @var string|null $role */
/** @var array $roles */
/** @var array $permissions */
/** @var array $permissionLabels */
/** @var array $roleDefaults */
$canManage = $adminCan('users.manage');
$canSensitive = $adminCan('users.sensitive');
$canRoles = $adminCan('roles.manage');
$uuid = (string) $account['uuid'];
$isActive = (string) $account['status'] === 'active';
?>
<div class="top">
  <div>
    <h1><?= htmlspecialchars((string) ($account['username'] ?? $account['pen_name'] ?? $account['name'] ?? 'Account')) ?></h1>
    <div class="sub">
      <span class="pill <?= htmlspecialchars((string) $account['status']) ?>"><?= htmlspecialchars((string) $account['status']) ?></span>
      &nbsp; <?= htmlspecialchars($kind) ?>
      &nbsp;·&nbsp; <?= htmlspecialchars((string) $account['email']) ?>
      &nbsp;·&nbsp; joined <?= htmlspecialchars(substr((string) $account['created_at'], 0, 10)) ?>
    </div>
  </div>
  <a class="btn ghost" href="/admin/users?type=<?= htmlspecialchars($kind) ?>">Back to users</a>
</div>

<div class="grid">
  <?php if ($kind === 'reader'): ?>
    <div class="kpi"><div class="v"><?= number_format((int) ($activity['books'] ?? 0)) ?></div><div class="l">Books in library</div></div>
    <div class="kpi"><div class="v"><?= number_format((int) floor(((int) ($activity['seconds'] ?? 0)) / 3600)) ?></div><div class="l">Hours read</div></div>
    <div class="kpi"><div class="v"><?= number_format((int) ($activity['comments'] ?? 0)) ?></div><div class="l">Comments</div></div>
    <div class="kpi"><div class="v"><?= number_format((int) ($activity['reviews'] ?? 0)) ?></div><div class="l">Reviews</div></div>
    <div class="kpi"><div class="v"><?= number_format((int) ($activity['reports_filed'] ?? 0)) ?></div><div class="l">Reports filed</div></div>
  <?php elseif ($kind === 'writer'): ?>
    <div class="kpi"><div class="v"><?= number_format(count($content)) ?></div><div class="l">Stories</div></div>
    <div class="kpi"><div class="v"><?= number_format((int) ($activity['reviews_received'] ?? 0)) ?></div><div class="l">Reviews received</div></div>
    <div class="kpi"><div class="v"><?= number_format(array_sum(array_map(fn($s) => (int) $s['views'], $content))) ?></div><div class="l">Total reads</div></div>
  <?php else: ?>
    <div class="kpi"><div class="v"><?= htmlspecialchars((string) ($roles[$role] ?? $role ?? '—')) ?></div><div class="l">Role</div></div>
  <?php endif; ?>
</div>

<?php if ($canManage): ?>
  <div class="card">
    <h2>Account status</h2>
    <form method="post" action="/admin/users/<?= htmlspecialchars($uuid) ?>/status">
      <input type="hidden" name="type" value="<?= htmlspecialchars($kind) ?>">
      <div class="row">
        <div class="field">
          <label for="status">Set status</label>
          <select id="status" name="status">
            <option value="active" <?= $isActive ? 'selected' : '' ?>>Active (restore access)</option>
            <option value="suspended" <?= (string) $account['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            <option value="banned" <?= (string) $account['status'] === 'banned' ? 'selected' : '' ?>>Banned</option>
          </select>
        </div>
        <div class="field" style="flex:2">
          <label for="reason">Reason (required for suspend / ban)</label>
          <input id="reason" type="text" name="reason" placeholder="Shown in the audit log and moderation record">
        </div>
      </div>
      <?php if (!$canSensitive): ?>
        <p class="muted" style="font-size:12px;margin-bottom:10px">Your role can restore accounts but not suspend or ban them.</p>
      <?php endif; ?>
      <button class="btn" type="submit"
              onclick="return confirm('Apply this status change to the account?');">Apply status change</button>
    </form>
  </div>
<?php endif; ?>

<?php if ($kind === 'admin' && $canRoles): ?>
  <div class="card">
    <h2>Role &amp; permissions</h2>
    <form method="post" action="/admin/users/<?= htmlspecialchars($uuid) ?>/role">
      <div class="row">
        <div class="field">
          <label for="role">Role</label>
          <select id="role" name="role">
            <?php foreach ($roles as $key => $label): ?>
              <option value="<?= htmlspecialchars($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <p class="muted" style="font-size:12px;margin-bottom:12px">Changing the role replaces this admin's permission set with the role defaults below.</p>
      <button class="btn" type="submit" onclick="return confirm('Change this admin\\'s role?');">Save role</button>
    </form>

    <table style="margin-top:16px">
      <thead><tr><th>Permission</th><th>Included in role</th></tr></thead>
      <tbody>
        <?php foreach ($permissions as $permission): ?>
          <tr>
            <td><?= htmlspecialchars($permissionLabels[$permission] ?? $permission) ?><div class="mono"><?= htmlspecialchars($permission) ?></div></td>
            <td>
              <?php if (in_array($permission, $roleDefaults[$role] ?? [], true)): ?>
                <span class="pill active">included</span>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($kind === 'writer' && !empty($content)): ?>
  <div class="card">
    <h2>Stories</h2>
    <table>
      <thead><tr><th>Title</th><th>Status</th><th class="right">Chapters</th><th class="right">Reads</th><th class="right"></th></tr></thead>
      <tbody>
        <?php foreach ($content as $s): ?>
          <tr>
            <td><strong><?= htmlspecialchars((string) $s['title']) ?></strong></td>
            <td><span class="pill <?= htmlspecialchars((string) $s['status']) ?>"><?= htmlspecialchars((string) $s['status']) ?></span></td>
            <td class="right"><?= number_format((int) $s['chapter_count']) ?></td>
            <td class="right"><?= number_format((int) $s['views']) ?></td>
            <td class="right"><a class="btn ghost sm" href="/admin/content?q=<?= rawurlencode((string) $s['title']) ?>">Manage</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<div class="card">
  <h2>Reported against this account (<?= count($reports) ?>)</h2>
  <?php if (empty($reports)): ?>
    <div class="empty">No reports.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Target</th><th>Reason</th><th>Status</th><th class="right">Filed</th></tr></thead>
      <tbody>
        <?php foreach ($reports as $r): ?>
          <tr>
            <td class="muted"><?= htmlspecialchars((string) $r['target_type']) ?></td>
            <td><span class="reason"><?= htmlspecialchars((string) $r['reason']) ?></span></td>
            <td><span class="pill <?= htmlspecialchars((string) $r['status']) ?>"><?= htmlspecialchars((string) $r['status']) ?></span></td>
            <td class="right mono"><?= htmlspecialchars((string) $r['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Suspicious activity / admin history</h2>
  <?php if (empty($logs)): ?>
    <div class="empty">No administrative actions recorded for this account.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Action</th><th>Detail</th><th class="right">When</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><span class="pill <?= str_contains((string) $log['action'], 'banned') ? 'banned' : 'pending' ?>"><?= htmlspecialchars((string) $log['action']) ?></span></td>
            <td class="mono"><?= htmlspecialchars((string) ($log['new_value'] ?? '—')) ?></td>
            <td class="right mono"><?= htmlspecialchars((string) $log['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
