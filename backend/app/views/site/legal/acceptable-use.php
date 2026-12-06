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
    <div class="crumb"><a href="/">Home</a> / Legal / Acceptable Use</div>
    <h1>Acceptable Use Policy</h1>
    <p>Technical rules for using the platform. This is about how you use Inkwell, not what you read.</p>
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
      <h2 id="purpose">Purpose</h2>
      <p>Inkwell runs on shared infrastructure. Rules that look pedantic from the outside exist because they keep the service fast and available for everyone else. This policy lists what you may not do with the platform, independent of what content you post.</p>

      <h2 id="prohibited">Prohibited technical use</h2>
      <ul>
        <li><strong>Automated scraping.</strong> Crawling the catalogue, chapter text or user profiles with bots, except for standard search-engine crawling that respects <code>robots.txt</code>.</li>
        <li><strong>Bulk downloading.</strong> Extracting chapters or images in bulk outside the app's own offline caching.</li>
        <li><strong>Rate abuse.</strong> Sending an unreasonable volume of requests, opening thousands of connections, or repeatedly retrying failed requests without backoff.</li>
        <li><strong>Unauthorised access.</strong> Probing, scanning or exploiting the service, its API, or other users' accounts. This includes attempting to bypass authorisation, guessing credentials, or using found tokens.</li>
        <li><strong>Circumventing limits.</strong> Evading rate limits, account suspensions, publishing restrictions or content filters using alternate accounts, proxies or automation.</li>
        <li><strong>Load generation.</strong> Deliberately generating artificial traffic, fake views, fake reads or fake ratings.</li>
        <li><strong>Interference.</strong> Uploading malicious code, attempting denial of service, or doing anything that degrades the service for other users.</li>
        <li><strong>Reverse engineering</strong> the mobile application beyond what applicable law expressly permits.</li>
        <li><strong>Resale.</strong> Selling, sublicensing or commercially redistributing access to Inkwell content or APIs without a written agreement.</li>
      </ul>

      <h2 id="api">API use</h2>
      <p>The Inkwell API is provided for the operation of our own clients. It is not a public data service. If you want to build on Inkwell — a reading tracker, a recommendation tool, an analytics dashboard for your own stories — contact us first so we can agree terms and avoid your integration being mistaken for abuse.</p>

      <h2 id="accounts">Accounts</h2>
      <ul>
        <li>Do not create multiple accounts to gain an advantage, including additional votes, reviews or challenge progress.</li>
        <li><strong>Do not share credentials.</strong> Accounts are personal. Shared accounts are suspended.</li>
        <li>Do not sell, transfer or offer an account for sale.</li>
        <li>Do not use a temporary or disposable email address to evade verification requirements.</li>
      </ul>

      <h2 id="reports">Using reports and moderation</h2>
      <p>Report options exist for genuine problems. Mass-reporting content you disagree with, or filing reports to pressure an author, wastes moderator time and can lead to your own account being restricted. Moderation decisions are made on the content, not on who complained loudest.</p>

      <h2 id="security">Security research</h2>
      <p>If you believe you have found a vulnerability, we would rather hear about it than not. Email <a href="mailto:security@inkwell.app">security@inkwell.app</a> with enough detail to reproduce the issue. Do not access other users' data, do not degrade the service, and give us reasonable time to fix the issue before disclosing it publicly. Good-faith research conducted within those bounds will not be treated as a violation.</p>

      <h2 id="enforcement">Enforcement</h2>
      <p>Breaching this policy may result in rate limiting, feature restriction, suspension or termination, depending on severity. Where a breach also affects other users' data or service security, we may act immediately without a warning step.</p>

      <h2 id="contact">Contact</h2>
      <p>Abuse reports: <a href="mailto:safety@inkwell.app">safety@inkwell.app</a><br>Security: <a href="mailto:security@inkwell.app">security@inkwell.app</a></p>
    </div>
  </div>
</div>
