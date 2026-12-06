<?php
$legalNav = [
    '/privacy' => 'Privacy Policy', '/terms' => 'Terms of Service', '/cookies' => 'Cookie Policy',
    '/guidelines' => 'Community Guidelines', '/copyright' => 'Copyright & DMCA', '/content-policy' => 'Content Policy',
    '/acceptable-use' => 'Acceptable Use', '/refunds' => 'Refunds & Cancellation',
    '/data-deletion' => 'Data Deletion', '/child-safety' => 'Child Safety',
];
?>
<section class="page-head">
  <div class="wrap">
    <div class="crumb"><a href="/">Home</a> / Legal / Data Deletion</div>
    <h1>Data Deletion</h1>
    <p>How to delete your account and what happens to your data afterwards. This page also serves as the data deletion disclosure required for the Readora app on Google Play.</p>
    <div class="updated">Last updated: <?= htmlspecialchars($updated ?? '26 October 2026') ?></div>
  </div>
</section>

<div class="wrap">
  <div class="legal-grid">
    <aside class="legal-nav">
      <div class="lbl">Legal documents</div>
      <?php foreach ($legalNav as $path => $label): ?>
        <a class="<?= $currentPath === $path ? 'on' : '' ?>" href="<?= $path ?>"><?= htmlspecialchars($label) ?></a>
      <?php endforeach; ?>
      <div class="tools"><a href="/help">Help Centre</a><a href="/contact">Contact us</a></div>
    </aside>
    <div class="prose">
      <h2 id="two-options">Two ways to reduce your data</h2>
      <p>Readora offers both deactivation and permanent deletion. They do different things.</p>
      <table>
        <tr><th></th><th>Deactivate</th><th>Delete</th></tr>
        <tr><td>Profile visible to others</td><td>No</td><td>No</td></tr>
        <tr><td>Your stories visible</td><td>Unpublished</td><td>Removed</td></tr>
        <tr><td>Reversible</td><td>Yes, by signing in again</td><td>No</td></tr>
        <tr><td>Data retained</td><td>Yes, in full</td><td>Removed, subject to the exceptions below</td></tr>
      </table>

      <h2 id="how">How to delete your account in the app</h2>
      <ol>
        <li>Open Readora and sign in.</li>
        <li>Go to <strong>Profile → Settings → Account &amp; security</strong>.</li>
        <li>Choose <strong>Request account deletion</strong> and confirm.</li>
        <li>You will be asked to confirm your password so an accidental tap cannot destroy your account.</li>
      </ol>
      <p>Deletion is processed immediately for public-facing content. Your account is then scheduled for full erasure.</p>

      <h2 id="email">If you cannot sign in</h2>
      <p>Email <a href="mailto:privacy@readora.app">privacy@readora.app</a> from the address associated with the account, with the subject "Account deletion request". If you no longer have access to that inbox, we will ask for information that lets us verify ownership without giving us access to anyone else's data. We will confirm once the request has been processed.</p>
      <p>If your account was registered through a third-party sign-in, tell us which one so we can locate it.</p>

      <h2 id="what-is-deleted">What is deleted</h2>
      <ul>
        <li>Your profile: display name, username, email address, biography and avatar.</li>
        <li>Your credentials and any active session tokens.</li>
        <li>Your library: saved stories, favourites, bookmarks, reading lists and reading history.</li>
        <li>Your reading progress and reading session logs.</li>
        <li>Your follows, blocked-user entries, notification preferences and reading goals.</li>
        <li>Your comments, replies and reactions.</li>
        <li>Your stories, chapters and cover images, together with their view and analytics records.</li>
        <li>Your challenge participation and badge records.</li>
        <li>Your notification history.</li>
      </ul>

      <h2 id="what-remains">What may be retained, and why</h2>
      <p>Deletion cannot always be instantaneous or total. The following are retained, and for the periods stated:</p>
      <ul>
        <li><strong>Backups.</strong> Encrypted backups may contain your data for up to 90 days after deletion. They are not restored except in a disaster-recovery event, and your data is purged on the next rotation.</li>
        <li><strong>Moderation and audit records.</strong> Records of moderation decisions and administrative actions are kept for up to three years. These record that an action occurred, the reason, and the moderator — they may reference your content by identifier even after the content itself is gone.</li>
        <li><strong>Legal and financial records.</strong> Records required for tax, accounting or legal compliance are kept for the period the law requires.</li>
        <li><strong>Anonymised reviews.</strong> Reviews you left on other people's stories are anonymised rather than deleted, so the author's rating history is not silently altered. No personal identifier remains attached.</li>
        <li><strong>Aggregate statistics</strong> such as total reads or platform counts, which contain no personal data.</li>
      </ul>

      <h2 id="third-party">Third-party sign-in</h2>
      <p>If you created your account using a third-party provider, deleting your Readora account does not delete your account with that provider. You must manage that separately through them.</p>

      <h2 id="children">Accounts belonging to children</h2>
      <p>If an account belongs to a child under 13, a parent or guardian can request deletion by emailing <a href="mailto:privacy@readora.app">privacy@readora.app</a>. We act on these requests as a priority and do not require the child's password.</p>

      <h2 id="timing">Timing</h2>
      <p>Public content is removed immediately on request. Full erasure from live systems completes within 30 days. Backup expiry completes within 90 days. You will receive a confirmation email when erasure is complete.</p>

      <h2 id="contact">Contact</h2>
      <p>Data deletion: <a href="mailto:privacy@readora.app">privacy@readora.app</a><br>See also the <a href="/privacy">Privacy Policy</a>.</p>
    </div>
  </div>
</div>
