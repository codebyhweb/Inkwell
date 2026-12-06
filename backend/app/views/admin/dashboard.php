<?php
/** @var array $stats */
/** @var array $engagement */
/** @var array $revenue */
/** @var array $userGrowth */
/** @var array $writerGrowth */
/** @var array $contentGrowth */
/** @var array $chapterGrowth */
/** @var array $recentStories */
/** @var array $recentReports */
/** @var array $recentUsers */

$n = fn($v) => number_format((int) $v);

$bars = function (array $series, string $colour) {
    $max = 1;
    foreach ($series as $p) {
        $max = max($max, (int) $p['count']);
    }
    echo '<div class="chart">';
    foreach ($series as $p) {
        $value = (int) $p['count'];
        $h = $value > 0 ? max(4, (int) round($value / $max * 100)) : 0;
        echo '<div class="chart-col" title="' . htmlspecialchars($p['date']) . ': ' . $value . '">'
            . '<div class="chart-bar" style="height:' . $h . '%;background:' . $colour . '"></div></div>';
    }
    echo '</div>';
    $total = array_sum(array_map(fn($p) => (int) $p['count'], $series));
    echo '<div class="chart-foot"><span>' . htmlspecialchars($series[0]['date'] ?? '') . '</span>'
        . '<span>' . number_format($total) . ' in 14 days</span>'
        . '<span>' . htmlspecialchars($series[count($series) - 1]['date'] ?? '') . '</span></div>';
};
?>
<div class="top">
  <div>
    <h1>Platform overview</h1>
    <div class="sub">All figures are computed live from system data.</div>
  </div>
  <a class="btn ghost" href="/admin/reports"><?= $n($stats['reports_open']) ?> reports awaiting review</a>
</div>

<div class="sect">People</div>
<div class="grid">
  <div class="kpi"><div class="v"><?= $n($stats['readers']) ?></div><div class="l">Registered readers</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['readers_active']) ?></div><div class="l">Active readers</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['readers_new']) ?></div><div class="l">New readers (30d)</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['writers']) ?></div><div class="l">Registered writers</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['writers_active']) ?></div><div class="l">Active writers</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['writers_new']) ?></div><div class="l">New writers (30d)</div></div>
</div>

<div class="sect">Content</div>
<div class="grid">
  <div class="kpi"><div class="v"><?= $n($stats['stories']) ?></div><div class="l">Stories</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['stories_published']) ?></div><div class="l">Published stories</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['chapters']) ?></div><div class="l">Chapters</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['chapters_published']) ?></div><div class="l">Published chapters</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['stories_new']) ?></div><div class="l">New stories (30d)</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['chapters_new']) ?></div><div class="l">New chapters (30d)</div></div>
</div>

<div class="sect">Engagement</div>
<div class="grid">
  <div class="kpi"><div class="v"><?= $n($engagement['total_views']) ?></div><div class="l">Lifetime reads</div></div>
  <div class="kpi"><div class="v"><?= $n($engagement['chapter_views_7d']) ?></div><div class="l">Chapter views (7d)</div></div>
  <div class="kpi"><div class="v"><?= $n($engagement['active_readers_7d']) ?></div><div class="l">Reading (7d)</div></div>
  <div class="kpi"><div class="v"><?= $n($engagement['finishes_7d']) ?></div><div class="l">Books finished (7d)</div></div>
  <div class="kpi"><div class="v"><?= $n($engagement['reading_minutes_7d']) ?></div><div class="l">Minutes read (7d)</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['comments']) ?></div><div class="l">Comments</div></div>
  <div class="kpi"><div class="v"><?= $n($stats['reviews']) ?></div><div class="l">Reviews</div></div>
  <div class="kpi"><div class="v"><?= $n($engagement['follows']) ?></div><div class="l">Follows</div></div>
  <div class="kpi"><div class="v"><?= $engagement['avg_rating'] > 0 ? number_format((float) $engagement['avg_rating'], 2) : '—' ?></div><div class="l">Avg rating</div></div>
</div>

<div class="sect">Growth (last 14 days)</div>
<div class="grid-2">
  <div class="card">
    <h2>User growth — readers</h2>
    <?php $bars($userGrowth, '#7C5CFF'); ?>
  </div>
  <div class="card">
    <h2>User growth — writers</h2>
    <?php $bars($writerGrowth, '#3BA1FF'); ?>
  </div>
  <div class="card">
    <h2>Content growth — stories</h2>
    <?php $bars($contentGrowth, '#3DD68C'); ?>
  </div>
  <div class="card">
    <h2>Content growth — chapters</h2>
    <?php $bars($chapterGrowth, '#F5A623'); ?>
  </div>
</div>

<div class="card">
  <h2>Revenue</h2>
  <?php if (empty($revenue['available'])): ?>
    <div class="locked">Revenue metrics appear once monetization is enabled.</div>
  <?php else: ?>
    <div class="grid" style="margin-bottom:0">
      <div class="kpi"><div class="v"><?= number_format((float) $revenue['gross'], 2) ?></div><div class="l">Gross revenue</div></div>
      <div class="kpi"><div class="v"><?= number_format((float) $revenue['subscriptions']) ?></div><div class="l">Subscriptions</div></div>
      <div class="kpi"><div class="v"><?= number_format((float) $revenue['payouts'], 2) ?></div><div class="l">Payouts</div></div>
    </div>
  <?php endif; ?>
</div>

<div class="grid-2">
  <div class="card">
    <h2>Newest stories</h2>
    <?php if (empty($recentStories)): ?>
      <div class="empty">No stories yet.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Story</th><th>Status</th><th class="right">Reads</th></tr></thead>
        <tbody>
          <?php foreach ($recentStories as $s): ?>
            <tr>
              <td><strong><?= htmlspecialchars((string) $s['title']) ?></strong><div class="mono"><?= htmlspecialchars((string) ($s['pen_name'] ?? '—')) ?></div></td>
              <td><span class="pill <?= htmlspecialchars((string) $s['status']) ?>"><?= htmlspecialchars((string) $s['status']) ?></span></td>
              <td class="right"><?= $n($s['views']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Newest accounts</h2>
    <table>
      <thead><tr><th>Name</th><th>Type</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentUsers as $u): ?>
          <tr>
            <td><strong><?= htmlspecialchars((string) $u['name']) ?></strong><div class="mono"><?= htmlspecialchars((string) $u['email']) ?></div></td>
            <td class="muted"><?= htmlspecialchars((string) $u['kind']) ?></td>
            <td><span class="pill <?= htmlspecialchars((string) $u['status']) ?>"><?= htmlspecialchars((string) $u['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h2>Reports awaiting review (<?= $n($stats['reports_open']) ?>)</h2>
  <?php if (empty($recentReports)): ?>
    <div class="empty">Nothing in the queue.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Target</th><th>Reason</th><th>Status</th><th class="right">Filed</th></tr></thead>
      <tbody>
        <?php foreach ($recentReports as $r): ?>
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
