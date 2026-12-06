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
    <div class="crumb"><a href="/">Home</a> / Legal / Community Guidelines</div>
    <h1>Community Guidelines</h1>
    <p>Readora is a place to read and to publish. These rules keep it usable for everyone, including people who disagree with you.</p>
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
      <h2 id="spirit">The short version</h2>
      <div class="callout">
        <p>Criticise stories, not their authors. Do not post what you did not write. Do not use the platform to reach someone who has asked you to stop. If a moderator tells you a thing is not allowed, change it once rather than arguing about it five times.</p>
      </div>

      <h2 id="fiction">Fiction is allowed to be difficult</h2>
      <p>Readora hosts fiction. Fiction can describe violence, cruelty, addiction, grief, unhealthy relationships and moral failure. Depicting something is not the same as endorsing it, and we do not remove a story merely because its subject matter is uncomfortable.</p>
      <p>What matters is how it is presented. Every story carries a content rating and tags describing tone and content. A story with difficult material must be rated for the right audience and tagged so readers can choose.</p>

      <h2 id="not-allowed">Not allowed, regardless of framing</h2>
      <ul>
        <li><strong>Sexual content involving minors.</strong> No exceptions, no ambiguous depiction, no "it is only implied". Accounts are terminated immediately and reported where required.</li>
        <li><strong>Content that instructs or incites real-world violence,</strong> including detailed technical instructions for weapons or explosives.</li>
        <li><strong>Plagiarism.</strong> Submitting someone else's text as your own.</li>
        <li><strong>Real-person harassment.</strong> Posting content designed to expose, intimidate or coordinate against a named individual.</li>
        <li><strong>Private information.</strong> Sharing someone's address, phone number, workplace or family details without their consent.</li>
        <li><strong>Illegal activity.</strong> Selling illegal goods, distributing pirated material, or running scams.</li>
        <li><strong>Impersonation.</strong> Pretending to be a specific person, an author you are not, or a member of the Readora team.</li>
      </ul>

      <h2 id="comments">Comments, reviews and replies</h2>
      <ul>
        <li>Discuss the work. Critique of a story is welcome and does not need to be gentle.</li>
        <li>Do not attack a writer's person, appearance, family or identity as a substitute for criticising their writing.</li>
        <li>Do not spoil a major plot point without warning.</li>
        <li>Do not post promotional links to unrelated goods or services.</li>
        <li>Do not manipulate ratings by coordinating with other accounts, creating alternate accounts, or trading reviews.</li>
      </ul>

      <h2 id="age-ratings">Age ratings</h2>
      <p>Every story must be rated for its intended audience. The rating you choose affects who sees it and which filters hide it. Deliberately under-rating a story to reach a wider audience is a violation — and the most common reason content gets removed after publication.</p>

      <h2 id="copyright">Copyright</h2>
      <p>Only publish work you wrote or have permission to publish, including cover images and fonts. If your work has been copied onto Readora, use the process in our <a href="/copyright">Copyright &amp; DMCA Policy</a>.</p>

      <h2 id="reporting">Reporting</h2>
      <p>Every story, chapter, comment, review and profile has a report option. Reports enter a queue and move through these statuses:</p>
      <table>
        <tr><th>Status</th><th>Meaning</th></tr>
        <tr><td>Open</td><td>Received, awaiting a moderator.</td></tr>
        <tr><td>Under Review</td><td>A moderator is actively assessing the report.</td></tr>
        <tr><td>Action Taken</td><td>Content removed, warning issued, or account restricted.</td></tr>
        <tr><td>Dismissed</td><td>The report was reviewed and the content does not break the rules.</td></tr>
      </table>
      <p>Filing reports in bad faith — to harass, to suppress criticism, or in bulk against a person you dislike — is itself a violation.</p>

      <h2 id="enforcement">What happens when you break a rule</h2>
      <p>Enforcement is proportional and depends on severity and history:</p>
      <ul>
        <li><strong>Content removal</strong> for a first, minor breach, with a note explaining why.</li>
        <li><strong>Formal warning</strong> for repeated issues. Warnings are recorded on the account.</li>
        <li><strong>Suspension</strong> for continued or deliberate breaches. Suspended accounts cannot read, comment or publish.</li>
        <li><strong>Permanent termination</strong> for severe breaches, repeat infringement, or any child safety violation.</li>
      </ul>
      <p>Moderators record the reason for each action. If you think a decision was wrong, reply to the notice or email <a href="mailto:safety@readora.app">safety@readora.app</a>; where staffing allows, a different moderator reviews the appeal.</p>

      <h2 id="appeals">Appeals</h2>
      <p>Include the content reference, what decision you are appealing, and the specific point you think was wrong. "It was unfair" is not appealable; "the passage describes a fictional war and does not instruct anyone" is.</p>

      <h2 id="contact">Contact</h2>
      <p>Safety team: <a href="mailto:safety@readora.app">safety@readora.app</a></p>
    </div>
  </div>
</div>
