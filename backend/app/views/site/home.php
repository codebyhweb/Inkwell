<?php
$fmt = static function (int $n): string {
    if ($n >= 1000000) { return round($n / 1000000, 1) . 'M'; }
    if ($n >= 1000) { return round($n / 1000, 1) . 'k'; }
    return (string) $n;
};
$g = $genres ?? [];
$f = $featured ?? [];
?>

<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <span class="eyebrow">Now on Android</span>
      <h1>Every story begins <em>somewhere.</em></h1>
      <p class="lead">
        Inkwell is a home for serialised fiction. Follow stories chapter by chapter, keep a library
        that syncs across devices, and publish your own work to readers who are actually waiting.
      </p>
      <div class="hero-cta">
        <a class="btn" href="/mobile">Download the app</a>
        <a class="btn ghost" href="/for-writers">Start writing</a>
      </div>
      <p class="hero-note">Free to read · No account needed to browse · <?= (int) ($stats['stories'] ?? 0) ?> stories online</p>
    </div>
    <div class="hero-art">
      <?php if ($f !== []): ?>
        <?php foreach (array_slice($f, 0, 4) as $b): ?>
          <a class="art-card" href="/story/<?= htmlspecialchars((string) $b['uuid']) ?>">
            <div class="cover-ph"><?= htmlspecialchars((string) $b['title']) ?></div>
            <div class="cover-meta">
              <b><?= htmlspecialchars((string) $b['title']) ?></b>
              <span><?= htmlspecialchars((string) ($b['writer_name'] ?? '')) ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="art-empty">
          <div class="art-empty-mark">R</div>
          <p>The catalogue is just getting started. New stories appear here as writers publish.</p>
          <a class="btn ghost sm" href="/for-writers">Publish the first one</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="band" style="border-top:none;padding-top:0">
  <div class="wrap">
    <div class="stat-row" style="margin-top:0">
      <div class="stat"><div class="n"><?= $fmt((int) ($stats['stories'] ?? 0)) ?></div><div class="t">Stories</div></div>
      <div class="stat"><div class="n"><?= $fmt((int) ($stats['chapters'] ?? 0)) ?></div><div class="t">Chapters</div></div>
      <div class="stat"><div class="n"><?= $fmt((int) ($stats['writers'] ?? 0)) ?></div><div class="t">Writers</div></div>
      <div class="stat"><div class="n"><?= $fmt((int) ($stats['genres'] ?? 0)) ?></div><div class="t">Genres</div></div>
      <div class="stat"><div class="n"><?= $fmt((int) ($stats['words'] ?? 0)) ?></div><div class="t">Words published</div></div>
    </div>
  </div>
</section>

<section class="band alt">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">Why Inkwell</div>
      <h2>A reading app that respects your time and your attention.</h2>
      <p>No infinite scroll designed to trap you. Just a clean reader, a library that remembers where you stopped, and writers who publish on their own schedule.</p>
    </div>
    <div class="cards">
      <div class="card">
        <div class="ico">◫</div>
        <h3>Read without clutter</h3>
        <p>A distraction-free reader with adjustable type, sepia and night themes, and a chapter progress bar that tells you how long is left.</p>
      </div>
      <div class="card">
        <div class="ico">◐</div>
        <h3>Your library, synced</h3>
        <p>Progress, bookmarks and reading lists travel with your account. Start on your phone, pick up on the web at the same paragraph.</p>
      </div>
      <div class="card">
        <div class="ico">✦</div>
        <h3>Discover by voice, not algorithm</h3>
        <p>Browse by genre and tag, or follow authors you already trust. Recommendations come from what you finish, not from ad budgets.</p>
      </div>
      <div class="card">
        <div class="ico">✎</div>
        <h3>Publish chapter by chapter</h3>
        <p>A studio built for serials: autosaving drafts, a rich text editor, scheduled publishing and analytics on every chapter you post.</p>
      </div>
      <div class="card">
        <div class="ico">◈</div>
        <h3>Talk about what you read</h3>
        <p>Comments, ratings and reading lists keep discussion next to the story instead of scattering it across social platforms.</p>
      </div>
      <div class="card">
        <div class="ico">◎</div>
        <h3>Own your work</h3>
        <p>You keep the copyright to everything you publish. Inkwell holds a licence to display it and nothing more.</p>
      </div>
    </div>
  </div>
</section>

<?php if ($g !== []): ?>
<section class="band">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">Browse</div>
      <h2>Find a genre that fits the mood.</h2>
      <p>Twenty-two categories, from sweeping fantasy to quiet literary fiction.</p>
    </div>
    <div class="genre-cloud">
      <?php foreach ($g as $genre): ?>
        <a href="/genres#<?= htmlspecialchars((string) $genre['slug']) ?>"><?= htmlspecialchars((string) $genre['name']) ?><i><?= (int) $genre['story_count'] ?></i></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="band alt">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">How it works</div>
      <h2>Three steps from curious to captivated.</h2>
    </div>
    <div class="steps">
      <div class="step">
        <h3>Pick a story</h3>
        <p>Browse the catalogue or search by title, author, genre or tag. Every story page shows the rating, chapter count and reading time before you commit.</p>
      </div>
      <div class="step">
        <h3>Read at your pace</h3>
        <p>Tap in and the reader remembers your place. Adjust the font, switch to night mode, or have a chapter read aloud.</p>
      </div>
      <div class="step">
        <h3>Follow what you love</h3>
        <p>Follow the author and you will be notified the moment a new chapter lands. Build lists, leave reviews, and join the discussion.</p>
      </div>
    </div>
  </div>
</section>

<?php if ($f !== []): ?>
<section class="band">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">Most read this month</div>
      <h2>Stories readers keep coming back to.</h2>
    </div>
    <div class="book-list">
      <?php foreach (array_slice($f, 0, 6) as $b): ?>
        <a class="book" href="/story/<?= htmlspecialchars((string) $b['uuid']) ?>">
          <div class="cv"><?= htmlspecialchars((string) $b['title']) ?></div>
          <div class="bd">
            <b><?= htmlspecialchars((string) $b['title']) ?></b>
            <small><?= htmlspecialchars((string) ($b['writer_name'] ?? 'Inkwell')) ?> · <?= (int) ($b['chapter_count'] ?? 0) ?> chapters</small>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="band alt">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">For writers</div>
      <h2>You write the chapters. We handle the rest.</h2>
      <p>The Writer Studio is a full publishing desk — drafts, cover art, scheduling, analytics and reader comments — without a single line of markup.</p>
    </div>
    <div class="cards">
      <div class="card">
        <h3>Autosaving drafts</h3>
        <p>Your chapter saves itself every few seconds. Close the tab, lose your connection, come back to the same paragraph.</p>
      </div>
      <div class="card">
        <h3>Real analytics</h3>
        <p>Views, unique readers, completion rate and follower growth for every story and every chapter.</p>
      </div>
      <div class="card">
        <h3>Publishing on your terms</h3>
        <p>Publish as you finish a chapter, schedule ahead, or keep a story private until it is ready.</p>
      </div>
    </div>
    <div style="margin-top:28px;display:flex;gap:12px;flex-wrap:wrap">
      <a class="btn" href="/for-writers">Learn more</a>
      <a class="btn ghost" href="/studio/login">Open Writer Studio</a>
    </div>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">Common questions</div>
      <h2>Before you sign up.</h2>
    </div>
    <div class="faq">
      <details open>
        <summary>Is Inkwell free?</summary>
        <p>Yes. Reading, publishing, commenting and building lists are free. A Premium tier is planned for ad-free reading and early chapter access, but nothing that exists today will move behind it.</p>
      </details>
      <details>
        <summary>Do I need an account to read?</summary>
        <p>No. You can browse the catalogue and read any public story without signing in. An account is only needed to save progress, follow authors, comment or publish.</p>
      </details>
      <details>
        <summary>Who owns the stories I publish?</summary>
        <p>You do. Publishing on Inkwell grants us a non-exclusive licence to display, store and distribute your work on the platform. You can unpublish or delete it at any time and the licence ends.</p>
      </details>
      <details>
        <summary>Which devices are supported?</summary>
        <p>The Android app is available now on Google Play. The site works in any modern browser on desktop and mobile, and your library syncs across all of them.</p>
      </details>
      <details>
        <summary>How do you handle reported content?</summary>
        <p>Every report is reviewed by a moderator, and each decision records the administrator, timestamp and reason. Serious cases are escalated within 24 hours. See our <a href="/guidelines">Community Guidelines</a>.</p>
      </details>
    </div>
  </div>
</section>

<section class="band alt" style="padding-bottom:78px">
  <div class="wrap">
    <div class="cta-band">
      <div>
        <h2>Your next favourite story is one tap away.</h2>
        <p>Join the readers and writers already building Inkwell's library.</p>
      </div>
      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <a class="btn" href="/mobile">Get the app</a>
        <a class="btn ghost" href="/for-writers">Publish a story</a>
      </div>
    </div>
  </div>
</section>
