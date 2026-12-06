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
    <div class="crumb"><a href="/">Home</a> / Legal / Child Safety</div>
    <h1>Child Safety Standards</h1>
    <p>Inkwell's published standards against child sexual abuse and exploitation (CSAE). This page also satisfies the child safety standards requirement for apps distributed on Google Play.</p>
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
      <h2 id="commitment">Our commitment</h2>
      <div class="callout">
        <p>Inkwell has zero tolerance for child sexual abuse material (CSAM) and for any content that sexualises minors. Content of this kind is removed immediately, the account is terminated permanently, and the matter is reported to the appropriate authorities. There is no warning step and no appeal.</p>
      </div>

      <h2 id="prohibited">What is prohibited</h2>
      <ul>
        <li>Any depiction, description or implication of sexual activity involving a person under 18.</li>
        <li>Sexualised depictions of minors in text, illustration or any other medium.</li>
        <li>Content that grooms, solicits or attempts to contact a minor for a sexual purpose.</li>
        <li>Content that encourages or instructs self-harm, particularly where directed at minors.</li>
        <li>Any attempt to use the platform to share or request CSAM, including through private messages, comments, list descriptions or cover images.</li>
      </ul>
      <p>Fictional framing is not a defence. Age-ambiguous characters presented in a sexual context are treated as a violation.</p>

      <h2 id="age-minimum">Minimum age and age assurance</h2>
      <p>You must be at least 13 years old to create a Inkwell account. Stories rated Mature or Explicit are intended for users aged 17 and above, and the catalogue can be filtered by age rating.</p>
      <p>Where the law in a jurisdiction requires a higher minimum age or verified parental consent, that requirement applies. We may remove accounts that we have reason to believe belong to underage users.</p>

      <h2 id="reporting">How to report a child safety issue</h2>
      <p>Report immediately by either route:</p>
      <ul>
        <li>Use the in-app report option on the story, chapter, comment or profile, selecting the closest available reason and stating clearly that the report concerns child safety.</li>
        <li>Email <a href="mailto:safety@inkwell.app">safety@inkwell.app</a> with the subject line "CHILD SAFETY" and include the URL of the content.</li>
      </ul>
      <p>Do not download, forward or screenshot the material. Send us the location, not the content.</p>

      <h2 id="response">Our response process</h2>
      <ol>
        <li><strong>Acknowledge.</strong> Child safety reports are separated from the general moderation queue and prioritised above all other work.</li>
        <li><strong>Preserve and restrict.</strong> Content is made inaccessible while the report is assessed. We preserve a record sufficient for law enforcement without redistributing the material.</li>
        <li><strong>Terminate.</strong> Where a violation is confirmed, the account is terminated permanently. Re-registration is blocked.</li>
        <li><strong>Report.</strong> Confirmed CSAM is reported to the relevant national authority and, where applicable, to a recognised reporting body such as an INHOPE member hotline or the National Center for Missing &amp; Exploited Children.</li>
        <li><strong>Record.</strong> The action is recorded in our moderation records with the moderator identity, timestamp and reason, and is retained for the period required by law.</li>
      </ol>

      <h2 id="prevention">Prevention</h2>
      <ul>
        <li>Content ratings are mandatory on every story, and under-rating a story is itself a policy violation.</li>
        <li>Reported content is reviewed by a human moderator; we do not rely on automated removal alone.</li>
        <li>Accounts can be suspended immediately while a report is investigated, limiting further exposure.</li>
        <li>Cover images and profile avatars are subject to the same rules as text.</li>
      </ul>

      <h2 id="compliance">Legal compliance contacts</h2>
      <p>Inkwell designates a child safety point of contact responsible for compliance with child safety obligations:</p>
      <p><strong>Child Safety Point of Contact</strong><br>
      Email: <a href="mailto:childsafety@inkwell.app">childsafety@inkwell.app</a><br>
      Escalation: <a href="mailto:safety@inkwell.app">safety@inkwell.app</a></p>
      <p>We respond to law enforcement requests through this contact and cooperate with investigations to the extent required by law.</p>

      <h2 id="parents">For parents and guardians</h2>
      <p>If you believe your child has created an account, or that your child's image or details have been posted, email <a href="mailto:childsafety@inkwell.app">childsafety@inkwell.app</a>. You do not need your child's password; we will verify your relationship in another way and act as a priority.</p>

      <h2 id="review">Review</h2>
      <p>These standards are reviewed at least annually and whenever a relevant law or platform requirement changes.</p>
    </div>
  </div>
</div>
