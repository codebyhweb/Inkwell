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
    <div class="crumb"><a href="/">Home</a> / Legal / Refunds &amp; Cancellation</div>
    <h1>Refunds &amp; Cancellation</h1>
    <p>Inkwell is free to use today. This page sets out how billing will work when paid features launch, and how to cancel.</p>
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
      <h2 id="today">Nothing is charged today</h2>
      <div class="callout">
        <p>Payments are not currently enabled on Inkwell. Reading, publishing, commenting and building lists are free. If you have not been charged by Inkwell, there is nothing to refund — and any charge claiming to be from us should be reported to <a href="mailto:safety@inkwell.app">safety@inkwell.app</a>.</p>
      </div>

      <h2 id="future">If paid features launch</h2>
      <p>When Premium or writer monetization becomes available, the following terms will apply. They will also be shown at checkout before you pay.</p>

      <h3>Subscription billing</h3>
      <ul>
        <li>Subscriptions renew automatically at the interval shown at checkout until cancelled.</li>
        <li>Payment is taken at the start of each period, through a third-party payment processor. Inkwell does not store your full card details.</li>
        <li>Prices are shown with applicable taxes included or added at checkout, depending on your region.</li>
      </ul>

      <h3>How to cancel</h3>
      <ul>
        <li><strong>Web:</strong> Account → Subscription → Cancel. Cancellation takes effect at the end of the current paid period.</li>
        <li><strong>Android:</strong> subscriptions purchased through Google Play must be cancelled in the Play Store under Subscriptions. Cancelling in the app after purchase through Play may not stop the charge.</li>
        <li>Cancelling does not delete your account or remove your library.</li>
      </ul>

      <h3>Refunds</h3>
      <ul>
        <li><strong>Statutory rights.</strong> Where consumer law gives you a right to withdraw within a set period, we honour it. If you have accessed digital content immediately, your right to withdraw may be limited — this will be stated at checkout.</li>
        <li><strong>Faulty or unavailable service.</strong> If Premium features are unavailable for a sustained period through our fault, contact us and we will refund the affected portion.</li>
        <li><strong>Unintended renewal.</strong> If you were charged for a renewal you did not intend and contact us within 7 days of the charge without having used the paid features in that period, we will normally refund it as a goodwill gesture.</li>
        <li><strong>App store purchases</strong> are refunded under Google Play's policies; we cannot issue refunds for charges processed by Google.</li>
      </ul>

      <h3>Chargebacks</h3>
      <p>Please contact us before filing a chargeback. A chargeback filed without contacting us may result in the account being suspended while the dispute is investigated. We will always try to resolve the issue directly first.</p>

      <h2 id="writers">Writer payouts</h2>
      <p>Reader-funded writer earnings are not enabled. If they become available, payout terms will be published separately and will cover thresholds, verification, tax documentation and the schedule on which earnings are released.</p>

      <h2 id="contact">Contact</h2>
      <p>Billing questions: <a href="mailto:billing@inkwell.app">billing@inkwell.app</a><br>General support: <a href="mailto:<?= htmlspecialchars($supportEmail ?? 'support@inkwell.app') ?>"><?= htmlspecialchars($supportEmail ?? 'support@inkwell.app') ?></a></p>
      <p>Include the email address on your account and, if available, the transaction reference from your receipt.</p>
    </div>
  </div>
</div>
