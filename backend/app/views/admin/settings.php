<?php
/** @var array $sections */
/** @var array $sectionMeta */
/** @var array $challenges */
/** @var array $genres */
/** @var array $tags */
/** @var array $collections */
/** @var bool $canManage */
/** @var bool $canTaxonomy */

$fieldLabel = function (string $key): string {
    $labels = [
        'site_name' => 'Site name',
        'site_tagline' => 'Tagline',
        'site_description' => 'Site description (metadata)',
        'site_logo_text' => 'Logo text',
        'support_email' => 'Support email',
        'terms_url' => 'Terms of service URL',
        'privacy_url' => 'Privacy policy URL',
        'publication_policy' => 'Publication policy',
        'content_review_required' => 'Content review required (legacy)',
        'auto_approve_writers' => 'Auto-approve new writers',
        'content_ratings_enabled' => 'Allowed content ratings',
        'comments_enabled' => 'Comments enabled',
        'comments_require_approval' => 'Comments require approval',
        'comments_rate_limit' => 'Comments per hour limit',
        'comment_max_length' => 'Max comment length',
        'review_require_reading' => 'Require reading before rating',
        'review_min_progress' => 'Minimum progress (%) to rate',
        'review_min_chapters' => 'Minimum chapters opened',
        'review_allow_self' => 'Allow authors to review their own work',
        'homepage_sections' => 'Homepage sections (comma separated)',
        'featured_collections' => 'Featured collection slugs',
        'max_chapters_free' => 'Free chapters per story',
        'registration_open' => 'Registration open',
        'registration_requires_verification' => 'Require email verification',
        'notifications_email_enabled' => 'Email notifications',
        'notifications_push_enabled' => 'Browser push notifications',
        'notification_template_new_chapter' => 'New chapter template',
        'notification_template_follow' => 'New follower template',
        'notification_template_comment' => 'New comment template',
        'enable_book_clubs' => 'Book clubs',
        'enable_challenges' => 'Reading challenges',
        'monetization_enabled' => 'Monetization enabled',
        'maintenance_mode' => 'Maintenance mode',
        'maintenance_message' => 'Maintenance message',
    ];
    return $labels[$key] ?? ucwords(str_replace('_', ' ', $key));
};
?>
<div class="top">
  <div>
    <h1>Platform settings</h1>
    <div class="sub">Branding, policies, moderation rules and feature switches.</div>
  </div>
</div>

<div class="tabs" style="margin-bottom:18px">
  <?php foreach ($sectionMeta as $key => $meta): ?>
    <a class="tab" href="#<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($meta['label']) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($canManage): ?>
  <form method="post" action="/admin/settings">
    <?php foreach ($sectionMeta as $key => $meta): ?>
      <?php if (empty($sections[$key])) { continue; } ?>
      <div class="card" id="<?= htmlspecialchars($key) ?>">
        <h2><?= htmlspecialchars($meta['label']) ?></h2>
        <p class="muted" style="font-size:12px;margin-bottom:14px"><?= htmlspecialchars($meta['description']) ?></p>

        <?php foreach ($sections[$key] as $row): ?>
          <?php $name = (string) $row['setting_key']; ?>
          <div class="field">
            <?php if ($row['type'] === 'bool'): ?>
              <label style="display:flex;align-items:center;gap:9px;color:var(--ink);font-weight:600">
                <input type="checkbox" name="<?= htmlspecialchars($name) ?>" value="1" style="width:auto"
                  <?= (string) $row['value'] === '1' ? 'checked' : '' ?>>
                <?= htmlspecialchars($fieldLabel($name)) ?>
              </label>
            <?php elseif ($name === 'publication_policy'): ?>
              <label for="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars($fieldLabel($name)) ?></label>
              <select id="<?= htmlspecialchars($name) ?>" name="<?= htmlspecialchars($name) ?>">
                <option value="direct" <?= (string) $row['value'] === 'direct' ? 'selected' : '' ?>>Direct publication (moderate afterwards)</option>
                <option value="review" <?= (string) $row['value'] === 'review' ? 'selected' : '' ?>>Review before publication</option>
              </select>
            <?php elseif ($row['type'] === 'text'): ?>
              <label for="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars($fieldLabel($name)) ?></label>
              <textarea id="<?= htmlspecialchars($name) ?>" name="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars((string) $row['value']) ?></textarea>
            <?php else: ?>
              <label for="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars($fieldLabel($name)) ?></label>
              <input id="<?= htmlspecialchars($name) ?>" type="text" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars((string) $row['value']) ?>">
            <?php endif; ?>
            <?php if (!empty($row['is_public'])): ?>
              <div class="mono" style="margin-top:4px">public</div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <div style="position:sticky;bottom:0;background:var(--bg);padding:14px 0;border-top:1px solid var(--line)">
      <button class="btn" type="submit" style="width:100%">Save all settings</button>
    </div>
  </form>
<?php else: ?>
  <div class="card"><div class="empty">Your role can view settings but not change them.</div></div>
<?php endif; ?>

<div class="card" id="taxonomy">
  <h2>Genres</h2>
  <p class="muted" style="font-size:12px;margin-bottom:12px">Reorder, rename and disable genres from the dedicated editor.</p>
  <div class="actions" style="margin-bottom:12px">
    <a class="btn" href="/admin/categories">Manage genres</a>
  </div>
  <table>
    <thead><tr><th>Genre</th><th>Slug</th><th>Status</th><th>Featured</th></tr></thead>
    <tbody>
      <?php foreach (array_slice($genres, 0, 12) as $g): ?>
        <tr>
          <td><?= htmlspecialchars((string) $g['name']) ?></td>
          <td class="mono"><?= htmlspecialchars((string) $g['slug']) ?></td>
          <td><span class="pill <?= (int) $g['is_active'] === 1 ? 'active' : 'draft' ?>"><?= (int) $g['is_active'] === 1 ? 'enabled' : 'disabled' ?></span></td>
          <td><?= (int) ($g['is_featured'] ?? 0) === 1 ? '<span class="pill active">yes</span>' : '<span class="muted">—</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <h2>Tags</h2>
  <p class="muted" style="font-size:12px;margin-bottom:12px"><?= count($tags) ?> tags in use. Highest usage first.</p>
  <div style="display:flex;gap:7px;flex-wrap:wrap">
    <?php foreach ($tags as $t): ?>
      <span class="tag" style="background:var(--panel2);color:var(--ink);padding:4px 11px;border-radius:999px;font-size:11.5px">
        <?= htmlspecialchars((string) $t['name']) ?> <span class="muted">·<?= (int) $t['usage_count'] ?></span>
      </span>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <h2>Featured collections</h2>
  <?php if (empty($collections)): ?>
    <div class="empty">No public collections yet.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Collection</th><th>Owner</th><th>Featured</th><th class="right"></th></tr></thead>
      <tbody>
        <?php foreach (array_slice($collections, 0, 30) as $c): ?>
          <tr>
            <td><?= htmlspecialchars((string) $c['name']) ?></td>
            <td class="muted"><?= htmlspecialchars((string) $c['username']) ?></td>
            <td><?= (int) $c['is_featured'] === 1 ? '<span class="pill active">featured</span>' : '<span class="muted">—</span>' ?></td>
            <td class="right">
              <?php if ($canTaxonomy): ?>
                <form method="post" action="/admin/content/collections/<?= htmlspecialchars((string) $c['uuid']) ?>/feature" style="display:inline">
                  <button class="btn ghost sm" type="submit"><?= (int) $c['is_featured'] === 1 ? 'Unfeature' : 'Feature' ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Reading challenges</h2>
  <?php if (empty($challenges)): ?>
    <div class="empty">No challenges configured.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Challenge</th><th>Metric</th><th class="right">Target</th><th>Runs</th><th class="right">Participants</th></tr></thead>
      <tbody>
        <?php foreach ($challenges as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars((string) $c['title']) ?></strong></td>
            <td class="mono"><?= htmlspecialchars((string) $c['metric']) ?></td>
            <td class="right"><?= number_format((int) $c['target']) ?></td>
            <td class="mono"><?= htmlspecialchars(substr((string) $c['starts_at'], 0, 10)) ?> → <?= htmlspecialchars(substr((string) $c['ends_at'], 0, 10)) ?></td>
            <td class="right"><?= number_format((int) $c['participants_count']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
