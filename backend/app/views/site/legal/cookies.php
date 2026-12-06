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
    <div class="crumb"><a href="/">Home</a> / Legal / Cookie Policy</div>
    <h1>Cookie Policy</h1>
    <p>Which small files we store in your browser, and what each one is for.</p>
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
      <h2 id="what">What cookies are</h2>
      <p>A cookie is a small text file a website stores in your browser. Some are deleted when you close the tab (session cookies); others persist for a set period (persistent cookies). Readora also uses your browser's local storage and, in the mobile app, secure device storage — this policy covers all three, because the purpose is the same.</p>

      <h2 id="categories">Categories we use</h2>

      <h3>1. Strictly necessary</h3>
      <table>
        <tr><th>Name</th><th>Purpose</th><th>Duration</th></tr>
        <tr><td><code>PHPSESSID</code></td><td>Identifies your browser session so you stay signed in to the Writer Studio or admin console.</td><td>Session</td></tr>
        <tr><td><code>csrf_token</code></td><td>Session-stored security token used to prevent cross-site request forgery on form submissions.</td><td>Session</td></tr>
        <tr><td><code>readora.pos.*</code></td><td>Stores your current reading position per story in device storage so the reader can resume instantly.</td><td>Until cleared</td></tr>
        <tr><td><code>readora.reader.prefs</code></td><td>Stores your reader settings — theme, typeface, size, line spacing and margins.</td><td>Until cleared</td></tr>
      </table>
      <p>These cannot be switched off without breaking core functionality. They contain no advertising identifiers.</p>

      <h3>2. Preference cookies</h3>
      <table>
        <tr><th>Name</th><th>Purpose</th><th>Duration</th></tr>
        <tr><td><code>theme</code></td><td>Remembers whether you chose the light or dark interface theme.</td><td>12 months</td></tr>
        <tr><td><code>cookie_consent</code></td><td>Records that you have seen and responded to the cookie notice, so we do not ask again.</td><td>12 months</td></tr>
      </table>

      <h3>3. Analytics</h3>
      <p>We measure how the product is used in aggregate — which pages fail, which features are opened — so we can fix what is broken. Analytics data is aggregated; it is not used to build a profile of you, and it is never sold.</p>
      <p>If analytics cookies are present, you can refuse them using the cookie notice without losing any access to reading or publishing.</p>

      <h3>4. What we do not use</h3>
      <ul>
        <li>No advertising or retargeting cookies.</li>
        <li>No cross-site tracking pixels.</li>
        <li>No social media tracking buttons that load third-party scripts before you interact.</li>
        <li>No cookie-based fingerprinting.</li>
      </ul>

      <h2 id="mobile">The Android app</h2>
      <p>The app does not use browser cookies. It stores your session token, reader preferences and cached chapters in encrypted app storage. This data is removed when you sign out or uninstall the app.</p>

      <h2 id="control">How to control them</h2>
      <p>Every major browser lets you view, delete and block cookies in its privacy or security settings. Blocking strictly necessary cookies will prevent you from signing in. Clearing local storage will reset your reader preferences and reading position on that device — your account-synced progress is unaffected.</p>
      <p>In the Android app you can clear cached data through the system app settings, or sign out to remove your session token.</p>

      <h2 id="third">Third parties</h2>
      <p>Where we embed a third-party service — for example a font delivery network — that provider may receive your IP address and user agent in order to serve the file. We choose providers that do not set advertising cookies.</p>

      <h2 id="changes">Changes</h2>
      <p>If we add a cookie for a new purpose, we will update this page and, where the change is material, ask for your choice again.</p>

      <h2 id="contact">Questions</h2>
      <p>Email <a href="mailto:privacy@readora.app">privacy@readora.app</a>. See also our <a href="/privacy">Privacy Policy</a>.</p>
    </div>
  </div>
</div>
