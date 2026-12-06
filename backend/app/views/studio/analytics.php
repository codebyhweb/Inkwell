<?php
/** @var array $overview */
/** @var array $performance */
/** @var array $chapterReadership */
/** @var array $progression */
/** @var array $daily */
/** @var array $weekly */
/** @var array $monthly */
/** @var array $followers */
/** @var array $recentReviews */
/** @var array $recentComments */
/** @var object $writer */
/** @var string $range */

$fmt = fn($n) => number_format((int) $n);
$pct = fn($v) => number_format((float) $v, 1) . '%';

$renderBars = function (array $points, string $key, string $colour) {
    if ($points === []) {
        echo '<div class="empty">No activity recorded in this period.</div>';
        return;
    }
    $max = 0;
    foreach ($points as $p) {
        $max = max($max, (int) $p[$key]);
    }
    $max = max(1, $max);
    echo '<div class="chart">';
    foreach ($points as $p) {
        $value = (int) $p[$key];
        $height = max(2, (int) round($value / $max * 100));
        $label = htmlspecialchars((string) $p['bucket']);
        echo '<div class="chart-col" title="' . $label . ': ' . $value . '">'
            . '<div class="chart-bar" style="height:' . $height . '%;background:' . $colour . '"></div>'
            . '<div class="chart-label">' . htmlspecialchars(substr((string) $p['bucket'], -5)) . '</div>'
            . '</div>';
    }
    echo '</div>';
};
?>
<div class="top">
  <div>
    <h1>Analytics</h1>
    <div class="sub">Performance for your own stories only. Other writers' data is never shown here.</div>
  </div>
  <div class="actions">
    <?php foreach (['7d' => '7 days', '30d' => '30 days', '90d' => '90 days', '365d' => '1 year'] as $key => $label): ?>
      <a class="btn <?= $range === $key ? '' : 'ghost' ?> sm" href="/studio/analytics?range=<?= $key ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid">
  <div class="kpi"><div class="v"><?= $fmt($overview['views']) ?></div><div class="l">Total story views</div></div>
  <div class="kpi"><div class="v"><?= $fmt($overview['views_in_range']) ?></div><div class="l">Chapter views (<?= htmlspecialchars($range) ?>)</div></div>
  <div class="kpi"><div class="v"><?= $fmt($overview['unique_readers']) ?></div><div class="l">Unique readers</div></div>
  <div class="kpi"><div class="v"><?= $fmt($overview['completions']) ?></div><div class="l">Finished reads</div></div>
  <div class="kpi"><div class="v"><?= $pct($overview['completion_rate']) ?></div><div class="l">Completion rate</div></div>
  <div class="kpi"><div class="v"><?= $fmt($overview['followers']) ?></div><div class="l">Followers (+<?= $fmt($overview['new_followers']) ?>)</div></div>
  <div class="kpi"><div class="v"><?= $overview['avg_rating'] > 0 ? number_format((float) $overview['avg_rating'], 2) : '—' ?></div><div class="l">Average rating</div></div>
  <div class="kpi"><div class="v"><?= $fmt($overview['reviews']) ?></div><div class="l">Reviews</div></div>
  <div class="kpi"><div class="v"><?= $fmt($overview['comments']) ?></div><div class="l">Comments</div></div>
</div>

<div class="card">
  <h2>Daily trend (last 14 days)</h2>
  <div class="meta" style="margin-bottom:10px">Chapter views from recorded reader sessions.</div>
  <?php $renderBars($daily, 'views', '#7C5CFF'); ?>
</div>

<div class="row" style="gap:18px">
  <div class="card" style="flex:1;min-width:280px">
    <h2>Weekly trend</h2>
    <?php $renderBars($weekly, 'views', '#8A6B44'); ?>
  </div>
  <div class="card" style="flex:1;min-width:280px">
    <h2>Monthly trend</h2>
    <?php $renderBars($monthly, 'views', '#256B3B'); ?>
  </div>
</div>

<div class="card">
  <h2>Follower growth (last 30 days)</h2>
  <?php $renderBars($followers, 'total', '#E0245E'); ?>
</div>

<div class="card">
  <h2>Story performance</h2>
  <?php if ($performance === []): ?>
    <div class="empty">No stories yet.</div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Story</th>
          <th>Status</th>
          <th class="right">Views</th>
          <th class="right">Readers</th>
          <th class="right">Avg progress</th>
          <th class="right">Rating</th>
          <th class="right">Comments</th>
          <th class="right">Reviews</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($performance as $s): ?>
          <tr>
            <td><a href="/studio/stories/<?= htmlspecialchars($s['uuid']) ?>"><strong><?= htmlspecialchars($s['title']) ?></strong></a></td>
            <td><span class="pill <?= htmlspecialchars($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
            <td class="right"><?= $fmt($s['views']) ?></td>
            <td class="right"><?= $fmt($s['unique_readers']) ?></td>
            <td class="right"><?= $pct($s['avg_progress']) ?></td>
            <td class="right"><?= $s['rating_count'] > 0 ? number_format($s['avg_rating'], 2) . ' (' . $fmt($s['rating_count']) . ')' : '—' ?></td>
            <td class="right"><?= $fmt($s['comments']) ?></td>
            <td class="right"><?= $fmt($s['reviews']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Reading progression &amp; completion</h2>
  <?php if ($progression === []): ?>
    <div class="empty">No reading data yet.</div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Story</th>
          <th class="right">Chapters</th>
          <th class="right">Readers</th>
          <th class="right">Avg progress</th>
          <th class="right">Finished</th>
          <th class="right">In progress</th>
          <th class="right">Completion</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($progression as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['title']) ?></td>
            <td class="right"><?= $fmt($p['chapters']) ?></td>
            <td class="right"><?= $fmt($p['readers']) ?></td>
            <td class="right"><?= $pct($p['avg_progress']) ?></td>
            <td class="right"><?= $fmt($p['finished']) ?></td>
            <td class="right"><?= $fmt($p['in_progress']) ?></td>
            <td class="right"><?= $pct($p['completion_rate']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Chapter-by-chapter readership</h2>
  <?php if ($chapterReadership === []): ?>
    <div class="empty">No chapters yet.</div>
  <?php else: ?>
    <?php $current = null; ?>
    <?php foreach ($chapterReadership as $c): ?>
      <?php if ($current !== $c['story_title']): ?>
        <?php if ($current !== null): ?></tbody></table><?php endif; ?>
        <?php $current = $c['story_title']; ?>
        <h3 style="font-family:Lora,serif;font-size:15px;margin:18px 0 8px"><?= htmlspecialchars($current) ?></h3>
        <table>
          <thead>
            <tr>
              <th style="width:44px">#</th>
              <th>Chapter</th>
              <th>Status</th>
              <th class="right">Views</th>
              <th class="right">Readers</th>
              <th class="right">Words</th>
              <th class="right">Comments</th>
            </tr>
          </thead>
          <tbody>
      <?php endif; ?>
        <tr>
          <td><?= str_pad((string) $c['chapter_number'], 2, '0', STR_PAD_LEFT) ?></td>
          <td><?= htmlspecialchars($c['chapter_title']) ?></td>
          <td><span class="pill <?= htmlspecialchars($c['status']) ?>"><?= htmlspecialchars($c['status']) ?></span></td>
          <td class="right"><?= $fmt($c['views']) ?></td>
          <td class="right"><?= $fmt($c['readers']) ?></td>
          <td class="right"><?= $fmt($c['word_count']) ?></td>
          <td class="right"><?= $fmt($c['comments']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table>
  <?php endif; ?>
</div>

<div class="row" style="gap:18px">
  <div class="card" style="flex:1;min-width:300px">
    <h2>Recent reviews</h2>
    <?php if ($recentReviews === []): ?>
      <div class="empty">No reviews yet.</div>
    <?php else: ?>
      <?php foreach ($recentReviews as $r): ?>
        <div style="padding:12px 0;border-top:1px solid var(--line)">
          <div class="ttl">
            <?= str_repeat('★', max(0, min(5, $r['rating']))) ?><span class="muted"><?= str_repeat('☆', max(0, 5 - $r['rating'])) ?></span>
            <?= htmlspecialchars($r['reader_name']) ?>
          </div>
          <div class="meta"><?= htmlspecialchars($r['story_title']) ?> · <?= htmlspecialchars($r['created_at']) ?></div>
          <?php if (!empty($r['body'])): ?>
            <div style="font-size:13px;margin-top:6px;line-height:1.6"><?= htmlspecialchars(substr($r['body'], 0, 220)) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card" style="flex:1;min-width:300px">
    <h2>Recent comments</h2>
    <?php if ($recentComments === []): ?>
      <div class="empty">No comments yet.</div>
    <?php else: ?>
      <?php foreach ($recentComments as $c): ?>
        <div style="padding:12px 0;border-top:1px solid var(--line)">
          <div class="ttl"><?= htmlspecialchars($c['reader_name']) ?></div>
          <div class="meta"><?= htmlspecialchars($c['story_title']) ?> · <?= htmlspecialchars($c['created_at']) ?></div>
          <div style="font-size:13px;margin-top:6px;line-height:1.6"><?= htmlspecialchars(substr($c['body'], 0, 220)) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
