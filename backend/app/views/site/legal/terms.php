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
    <div class="crumb"><a href="/">Home</a> / Legal / Terms of Service</div>
    <h1>Terms of Service</h1>
    <p>The agreement between you and Readora. Short version: read what you like, publish what you own, treat people decently.</p>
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
      <h2 id="acceptance">1. Accepting these terms</h2>
      <p>By creating an account, using the Readora app, or publishing content on the platform, you agree to these Terms of Service. If you do not agree, do not use the service. If you are using Readora on behalf of an organisation, you confirm you have authority to bind that organisation.</p>

      <h2 id="eligibility">2. Who can use Readora</h2>
      <p>You must be at least 13 years old to create an account. If you are under the age of majority where you live, you need permission from a parent or guardian. We may ask you to verify your age where required by law.</p>

      <h2 id="account">3. Your account</h2>
      <ul>
        <li>You are responsible for keeping your password confidential and for everything done through your account.</li>
        <li>You must provide accurate registration details and keep your email address up to date.</li>
        <li>One person, one account. Do not create accounts to evade a suspension or to manipulate ratings.</li>
        <li>Tell us immediately at <a href="mailto:safety@readora.app">safety@readora.app</a> if you believe your account has been compromised.</li>
      </ul>

      <h2 id="reading">4. Reading on Readora</h2>
      <p>You may read public content free of charge, for personal, non-commercial use. You may not scrape, systematically download, republish, resell or redistribute content you do not own. Downloading content for offline reading inside the app is permitted; extracting it into another format for distribution is not.</p>

      <h2 id="your-content">5. Your content</h2>
      <h3>You keep ownership</h3>
      <p>You retain all copyright and other rights in the stories, chapters, comments, reviews, lists and images you publish. Nothing in these terms transfers ownership to us.</p>
      <h3>The licence you grant us</h3>
      <p>By publishing content, you grant Readora a worldwide, non-exclusive, royalty-free licence to store, reproduce, display, distribute and technically format your content strictly for the purpose of operating and promoting the platform. This includes generating previews and social sharing images for links to your work.</p>
      <p>This licence ends when you delete the content or unpublish it, except for copies retained in backups for up to 90 days and copies retained where we are legally required to keep a record (for example, a moderation decision).</p>
      <h3>Your responsibilities</h3>
      <ul>
        <li>You must own the content or have permission from the rights holder to publish it.</li>
        <li>You must not publish material that infringes copyright, trademark or privacy rights.</li>
        <li>You are responsible for the accuracy of any statement presented as fact.</li>
      </ul>

      <h2 id="conduct">6. Acceptable conduct</h2>
      <p>You agree not to post content that is illegal, that harasses or threatens a specific person, that sexualises minors, that incites violence, or that impersonates someone else. You also agree not to attack the platform: no unauthorised access attempts, no automated scraping, no attempts to overwhelm the service.</p>
      <p>The full detail is in our <a href="/guidelines">Community Guidelines</a>, <a href="/content-policy">Content Policy</a> and <a href="/acceptable-use">Acceptable Use Policy</a>. Those documents form part of these terms.</p>

      <h2 id="moderation">7. Moderation and enforcement</h2>
      <p>We may remove content, restrict features, suspend accounts, or terminate accounts that break these terms. We aim to tell you why a decision was made, and every administrative action is recorded with the moderator's identity, a timestamp and a reason.</p>
      <p>If you believe a decision was wrong, you may appeal by replying to the notice or emailing <a href="mailto:safety@readora.app">safety@readora.app</a>. An appeal is reviewed by someone other than the original decision-maker where staffing allows.</p>
      <p>Accounts may be terminated immediately without notice for child sexual abuse material, credible threats of violence, or repeated serious infringement.</p>

      <h2 id="copyright">8. Copyright complaints</h2>
      <p>We respond to valid notices of claimed infringement under our <a href="/copyright">Copyright &amp; DMCA Policy</a>. Repeat infringers have their accounts terminated.</p>

      <h2 id="availability">9. Service availability and changes</h2>
      <p>We work to keep Readora available, but we do not guarantee uninterrupted service. We may change, suspend or discontinue features. If we discontinue a feature you paid for, we will refund the unused portion.</p>
      <p>We may schedule maintenance and will announce planned downtime in the app where practical.</p>

      <h2 id="paid">10. Paid features</h2>
      <p>Readora is currently free to read and to publish. If we introduce paid features, the price, billing period and cancellation terms will be shown before you pay, and payment will be handled by a third-party processor. We never store your full card details.</p>

      <h2 id="disclaimers">11. Disclaimers</h2>
      <p>The service is provided "as is". We do not warrant that content is accurate, complete or suitable for any particular purpose. Stories on Readora are works of fiction unless explicitly stated otherwise; they do not represent our views.</p>

      <h2 id="liability">12. Limitation of liability</h2>
      <p>To the fullest extent permitted by law, Readora is not liable for indirect, incidental or consequential losses, or for loss of profit, revenue or data, arising from your use of the service. Our total liability for any claim relating to the service is limited to the greater of the amount you paid us in the previous twelve months, or the equivalent of one hundred US dollars.</p>
      <p>Nothing in these terms limits liability that cannot lawfully be limited.</p>

      <h2 id="termination">13. Ending your use</h2>
      <p>You may stop using Readora at any time and delete your account. We may suspend or terminate your access if you materially breach these terms. On termination, the licence you granted us ends, subject to backup retention described in section 5.</p>

      <h2 id="governing">14. Governing terms</h2>
      <p>These terms are governed by the laws applicable where the operator of Readora is established. If any clause is found unenforceable, the remaining clauses stay in force. We may update these terms; material changes will be notified at least 14 days before they take effect.</p>

      <h2 id="contact">15. Contact</h2>
      <p>Questions about these terms: <a href="mailto:legal@readora.app">legal@readora.app</a><br>Safety and abuse issues: <a href="mailto:safety@readora.app">safety@readora.app</a></p>
    </div>
  </div>
</div>
