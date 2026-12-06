<section class="page-head">
  <div class="wrap">
    <div class="crumb"><a href="/">Home</a> / Premium</div>
    <h1>Inkwell Premium.</h1>
    <p>An optional tier for readers who want an uninterrupted experience. Reading, writing and commenting stay free — Premium adds convenience, not access to the catalogue.</p>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <?php if (($monetizationOn ?? false) === false): ?>
      <div class="card" style="border-left:3px solid var(--gold);margin-bottom:26px">
        <h3 style="margin-bottom:8px">Premium is not available yet</h3>
        <p>Inkwell is free to read and free to publish. There is no paid tier, no billing, and nothing on this page can be purchased. Any price you see on a third-party site claiming to be Inkwell is not ours.</p>
      </div>
    <?php endif; ?>
    <div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
      <div class="card">
        <h3>Free</h3>
        <p style="font-size:26px;font-family:Lora,serif;color:var(--ink);margin:10px 0 4px">No charge</p>
        <p style="margin-bottom:16px">Everything currently available on Inkwell.</p>
        <ul style="margin:0 0 0 20px;color:var(--muted);font-size:14px;line-height:1.9">
          <li>Unlimited reading</li>
          <li>Full library and lists</li>
          <li>Publish unlimited stories</li>
          <li>Comments and reviews</li>
          <li>Reading goals and badges</li>
        </ul>
        <a class="btn ghost" href="/mobile" style="width:100%;margin-top:20px">Start reading</a>
      </div>
      <div class="card" style="border-color:var(--accent)">
        <h3>Premium <span style="font-size:10px;background:var(--gold);color:#3A2A16;padding:2px 9px;border-radius:999px;margin-left:6px;vertical-align:middle">NOT YET AVAILABLE</span></h3>
        <p style="font-size:26px;font-family:Lora,serif;color:var(--ink);margin:10px 0 4px">Price to be confirmed</p>
        <p style="margin-bottom:16px">Planned, not on sale.</p>
        <ul style="margin:0 0 0 20px;color:var(--muted);font-size:14px;line-height:1.9">
          <li>Early access to selected chapters</li>
          <li>Advanced reading statistics</li>
          <li>Larger offline chapter cache</li>
          <li>Custom reader themes</li>
          <li>Priority support</li>
        </ul>
        <a class="btn" href="/contact" style="width:100%;margin-top:20px">Register interest</a>
      </div>
    </div>
  </div>
</section>

<section class="band alt">
  <div class="wrap">
    <div class="sect-head">
      <div class="kicker">What will never change</div>
      <h2>Three promises about the free tier.</h2>
    </div>
    <div class="cards">
      <div class="card"><div class="ico">◈</div><h3>The catalogue stays open</h3><p>No story that is free today will move behind Premium. Premium adds features, not content gates.</p></div>
      <div class="card"><div class="ico">✦</div><h3>Publishing stays free</h3><p>Writers are never charged to publish. Any future monetization is optional and opt-in.</p></div>
      <div class="card"><div class="ico">◐</div><h3>No reading data for ads</h3><p>What you read is never sold or shared with advertisers, on any tier.</p></div>
    </div>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <div class="sect-head"><div class="kicker">Billing</div><h2>If and when Premium launches.</h2></div>
    <div class="faq">
      <details open><summary>Will it be a subscription?</summary><p>Yes, most likely monthly. Annual pricing will be offered at a discount. Nothing is charged today — Payments are not enabled on Inkwell.</p></details>
      <details><summary>Can I cancel?</summary><p>Subscriptions will be cancellable at any time and remain active until the end of the paid period. See <a href="/refunds">Refunds &amp; Cancellation</a>.</p></details>
      <details><summary>Will my reading progress be affected?</summary><p>No. Progress, lists and follows are tied to your account, not to your subscription tier.</p></details>
    </div>
  </div>
</section>

<section class="band alt" style="padding-bottom:78px">
  <div class="wrap">
    <div class="cta-band">
      <div><h2>Want to be told when it opens?</h2><p>Send us a note and we will email you once Premium is live.</p></div>
      <div><a class="btn" href="/contact">Join the waitlist</a></div>
    </div>
  </div>
</section>
