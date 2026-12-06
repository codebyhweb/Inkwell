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
    <div class="crumb"><a href="/">Home</a> / Legal / Copyright &amp; DMCA</div>
    <h1>Copyright &amp; DMCA Policy</h1>
    <p>How to report copied work, how to respond if your story is reported, and how repeat infringement is handled.</p>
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
      <h2 id="position">Our position</h2>
      <p>Inkwell hosts original work uploaded by its users. We do not review every story for copyright before publication, but we act on valid notices of infringement. Authors on Inkwell keep their copyright; we hold only the licence described in our <a href="/terms">Terms of Service</a>.</p>

      <h2 id="notice">Filing a notice of claimed infringement</h2>
      <p>Send written notice to <a href="mailto:copyright@inkwell.app">copyright@inkwell.app</a> with the subject line "DMCA Notice". To be actioned, your notice must include all of the following:</p>
      <ol>
        <li>Your physical or electronic signature.</li>
        <li>Identification of the copyrighted work you say has been infringed — a URL, ISBN, or publication reference.</li>
        <li>The exact URL on Inkwell of the material you say is infringing, specific enough for us to locate it. "Everything by this author" is not sufficient.</li>
        <li>Your name, address, telephone number and email address.</li>
        <li>A statement that you have a good-faith belief the use is not authorised by the copyright owner, its agent, or the law.</li>
        <li>A statement that the information in your notice is accurate, and that you are the copyright owner or authorised to act on the owner's behalf, made under penalty of perjury.</li>
      </ol>
      <div class="callout">
        <p><strong>Do not file a notice you are unsure about.</strong> Knowingly filing a materially false notice can make you liable for damages, including the other party's legal costs.</p>
      </div>

      <h2 id="process">What we do with a notice</h2>
      <ul>
        <li>We acknowledge receipt within two business days.</li>
        <li>If the notice is complete, we remove or disable access to the material promptly, usually within one business day.</li>
        <li>We notify the account holder who posted it, including a copy of the notice and instructions for filing a counter-notice.</li>
        <li>We record the action in our moderation records with the date and the reason.</li>
      </ul>

      <h2 id="counter">Filing a counter-notice</h2>
      <p>If your work was removed because of a mistake or misidentification, you may send a counter-notice to <a href="mailto:copyright@inkwell.app">copyright@inkwell.app</a>. It must include:</p>
      <ol>
        <li>Your physical or electronic signature.</li>
        <li>Identification of the removed material and the URL where it appeared.</li>
        <li>A statement under penalty of perjury that you have a good-faith belief the material was removed as a result of mistake or misidentification.</li>
        <li>Your name, address and telephone number, and a statement that you consent to the jurisdiction of the courts where the operator of Inkwell is established.</li>
      </ol>
      <p>On receiving a valid counter-notice, we forward it to the original complainant. If they do not notify us within 10 business days that they have filed a court action, we may restore the content.</p>

      <h2 id="repeat">Repeat infringement</h2>
      <p>We maintain a record of infringement notices against each account. An account that receives repeated valid notices is terminated. Termination on these grounds is permanent and the account holder may not create a new account.</p>

      <h2 id="appeal-within">Disputes between users</h2>
      <p>Inkwell is not the arbiter of who wrote what. If two users claim the same work, we will ask both for evidence — drafts, publication history, version timestamps — and may remove the contested content until the dispute is resolved between the parties or by a court.</p>

      <h2 id="agent">Designated agent</h2>
      <p>Copyright notices should be directed to <a href="mailto:copyright@inkwell.app">copyright@inkwell.app</a>, addressed to the Copyright Agent. Only copyright notices should go to this address; other issues go to <a href="mailto:<?= htmlspecialchars($supportEmail ?? 'support@inkwell.app') ?>"><?= htmlspecialchars($supportEmail ?? 'support@inkwell.app') ?></a>.</p>

      <h2 id="abuse">Misuse of this process</h2>
      <p>Using the takedown process to remove criticism, competing work, or content you simply dislike is a violation of our <a href="/guidelines">Community Guidelines</a> and may result in account restriction.</p>
    </div>
  </div>
</div>
