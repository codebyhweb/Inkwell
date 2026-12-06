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
    <div class="crumb"><a href="/">Home</a> / Legal / Privacy Policy</div>
    <h1>Privacy Policy</h1>
    <p>What we collect, why we collect it, and what we never do with it.</p>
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
      <h2 id="summary">Summary</h2>
      <div class="callout">
        <p>We collect the minimum needed to run a reading platform: your account details, what you read so we can save your place, and what you write if you publish. We do not sell your data. We do not share what you read with advertisers. You can delete your account and your data at any time.</p>
      </div>

      <h2 id="who">Who we are</h2>
      <p>Inkwell ("we", "us") operates the Inkwell website and the Inkwell Android application. For any privacy question, contact <a href="mailto:privacy@inkwell.app">privacy@inkwell.app</a>. We are the data controller for the personal data described in this policy.</p>

      <h2 id="collect">What we collect</h2>
      <h3>Information you give us</h3>
      <ul>
        <li><strong>Account details.</strong> Your display name, username, email address and a hashed password. Passwords are stored with a one-way hash; we never see the original.</li>
        <li><strong>Profile information.</strong> A biography and an avatar image, if you choose to add them.</li>
        <li><strong>Content you create.</strong> Stories, chapters, comments, reviews, replies and reading lists, including the timestamps of when they were created and edited.</li>
        <li><strong>Communications.</strong> Messages you send to our support addresses.</li>
      </ul>
      <h3>Information created as you use the service</h3>
      <ul>
        <li><strong>Reading activity.</strong> Which stories you open, the chapter you reach, the percentage you complete, and how long a session lasted. This is what makes cross-device progress possible.</li>
        <li><strong>Library data.</strong> Favourites, bookmarks, lists and reading history.</li>
        <li><strong>Interaction data.</strong> Follows, comments, reactions, ratings and reports you file.</li>
        <li><strong>Technical data.</strong> Device type, app version, operating system, and the IP address associated with a request. IP addresses are recorded against administrative actions for security purposes.</li>
      </ul>
      <h3>What we do not collect</h3>
      <ul>
        <li>We do not collect your contacts, your precise location, or your device's advertising identifier.</li>
        <li>We do not read other apps on your device.</li>
        <li>We do not record audio or camera input. Photo access is used only when you choose an avatar.</li>
      </ul>

      <h2 id="why">Why we use it</h2>
      <table>
        <tr><th>Purpose</th><th>Data used</th><th>Basis</th></tr>
        <tr><td>Providing your account and library</td><td>Account details, reading activity, library data</td><td>Performance of a contract</td></tr>
        <tr><td>Showing your published work</td><td>Content you create, profile information</td><td>Performance of a contract</td></tr>
        <tr><td>Saving and syncing your place</td><td>Reading activity</td><td>Performance of a contract</td></tr>
        <tr><td>Moderation and safety</td><td>Content, reports, IP address</td><td>Legitimate interests; legal obligation</td></tr>
        <tr><td>Sending notifications you asked for</td><td>Email address, notification preferences</td><td>Consent</td></tr>
        <tr><td>Understanding what breaks</td><td>Technical data, aggregated usage</td><td>Legitimate interests</td></tr>
      </table>

      <h2 id="sharing">Who we share it with</h2>
      <p>We share personal data only in these circumstances:</p>
      <ul>
        <li><strong>Publicly, because you published it.</strong> Your username, avatar, biography, stories, chapters, public reviews and public lists are visible to anyone, including people without an account. Your email address is never public.</li>
        <li><strong>Service providers.</strong> Hosting, email delivery and error monitoring providers that process data on our instructions. They may not use it for their own purposes.</li>
        <li><strong>Legal requirements.</strong> When we receive a valid legal request, or when disclosure is necessary to prevent serious harm. We publish nothing about individual requests unless legally permitted and practically safe.</li>
        <li><strong>Business transfer.</strong> If the platform is sold or merged, data may transfer to the acquirer under the same terms. We will notify you first.</li>
      </ul>
      <p>We do <strong>not</strong> sell personal data, and we do not share reading activity with advertisers or data brokers.</p>

      <h2 id="privacy-controls">Your privacy controls</h2>
      <ul>
        <li><strong>Public profile.</strong> You can hide your public reader profile entirely.</li>
        <li><strong>Reading visibility.</strong> You can hide your reading history and lists from other people. Your own access is unaffected.</li>
        <li><strong>Notifications.</strong> New chapter, follow and achievement emails can be switched off individually.</li>
        <li><strong>Blocking.</strong> Blocking a user hides their comments from you.</li>
      </ul>

      <h2 id="retention">How long we keep it</h2>
      <p>Account data is kept while your account exists. Reading history and progress are kept until you delete them or your account. Comments and reviews that you delete are removed from public view immediately and purged from backups within 90 days.</p>
      <p>Moderation records and audit logs are retained for up to three years, because they document decisions that may need to be reviewed or defended.</p>

      <h2 id="rights">Your rights</h2>
      <p>Depending on where you live, you may have the right to access your data, correct it, delete it, restrict how it is used, object to processing, or receive it in a portable format. To exercise any of these, email <a href="mailto:privacy@inkwell.app">privacy@inkwell.app</a>.</p>
      <p>You can delete most data yourself without contacting us: individual comments, reviews, lists, stories and your whole account. See <a href="/data-deletion">Data Deletion</a>.</p>

      <h2 id="security">Security</h2>
      <p>Passwords are hashed with a modern algorithm and never stored in readable form. Sessions use signed tokens. Administrative access to user data requires an authenticated administrator with an explicit permission, and every administrative action is written to an audit log recording who did it, when, and why.</p>
      <p>No system is perfectly secure. If we become aware of a breach affecting your personal data, we will notify you and the relevant authority as required by law.</p>

      <h2 id="children">Children</h2>
      <p>Inkwell is not directed at children under 13. We do not knowingly collect personal data from a child under 13. If you believe a child has created an account, contact <a href="mailto:privacy@inkwell.app">privacy@inkwell.app</a> and we will remove it. Accounts belonging to users under the age of majority are subject to the additional protections described in our <a href="/child-safety">Child Safety Standards</a>.</p>

      <h2 id="transfers">International transfers</h2>
      <p>Our infrastructure may store data in countries other than yours. Where data leaves a region with stricter protections, we rely on appropriate safeguards such as standard contractual clauses.</p>

      <h2 id="changes">Changes to this policy</h2>
      <p>If we make a material change, we will notify you in the app or by email at least 14 days before it takes effect. The date at the top of this page always reflects the current version.</p>

      <h2 id="contact">Contact</h2>
      <p>Privacy questions: <a href="mailto:privacy@inkwell.app">privacy@inkwell.app</a><br>General support: <a href="mailto:<?= htmlspecialchars($supportEmail ?? 'support@inkwell.app') ?>"><?= htmlspecialchars($supportEmail ?? 'support@inkwell.app') ?></a></p>
    </div>
  </div>
</div>
