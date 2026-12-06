<?php
/** @var array $logs */
/** @var string $q */
/** @var string $entity */
/** @var array $entities */
/** @var int $total */
?>
<div class="top">
  <div>
    <h1>Audit log</h1>
    <div class="sub">Every administrative action, with the responsible admin, timestamp and affected record.</div>
  </div>
  <span class="mono"><?= number_format((int) $total) ?> entries</span>
</div>

<form class="card" method="get" action="/admin/audit">
  <div class="row">
    <div class="field" style="flex:2">
      <label for="q">Search action, entity or admin</label>
      <input id="q" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="e.g. banned">
    </div>
    <div class="field">
      <label for="entity">Entity</label>
      <select id="entity" name="entity">
        <option value="all">All entities</option>
        <?php foreach ($entities as $e): ?>
          <option value="<?= htmlspecialchars((string) $e) ?>" <?= $entity === $e ? 'selected' : '' ?>><?= htmlspecialchars((string) $e) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" style="flex:0;min-width:auto;display:flex;align-items:flex-end">
      <button class="btn" type="submit">Filter</button>
    </div>
  </div>
</form>

<div class="card">
  <?php if (empty($logs)): ?>
    <div class="empty">No audit entries match this filter.</div>
  <?php else: ?>
    <table>
      <thead>
        <tr><th>Action</th><th>Entity</th><th>Administrator</th><th>Detail</th><th class="right">When</th></tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><span class="pill <?= str_contains((string) $log['action'], 'banned') || str_contains((string) $log['action'], 'remove') ? 'banned' : 'pending' ?>">
              <?= htmlspecialchars((string) $log['action']) ?>
            </span></td>
            <td class="muted"><?= htmlspecialchars((string) $log['entity_type']) ?><?= $log['entity_id'] !== null ? '#' . (int) $log['entity_id'] : '' ?></td>
            <td>
              <?= htmlspecialchars((string) ($log['admin_name'] ?? 'system')) ?>
              <div class="mono"><?= htmlspecialchars((string) ($log['admin_email'] ?? '')) ?></div>
            </td>
            <td class="mono"><?= htmlspecialchars(mb_substr((string) ($log['new_value'] ?? '—'), 0, 70)) ?></td>
            <td class="right mono"><?= htmlspecialchars((string) $log['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
