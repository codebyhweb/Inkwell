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
    <div class="crumb"><a href="/">Home</a> / Legal / Content Policy</div>
    <h1>Content Policy</h1>
    <p>What can be published on Inkwell, how content is rated, and what has to be removed.</p>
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
      <h2 id="scope">What this policy covers</h2>
      <p>This policy applies to everything published on Inkwell: story titles and descriptions, chapters, cover images, comments, reviews, replies, reading list names and descriptions, and profile text and avatars.</p>

      <h2 id="welcome">What is welcome</h2>
      <p>Inkwell exists for fiction and narrative nonfiction. We want original, ambitious, unpolished, strange and difficult work. In practice that means we are broad in what we accept:</p>
      <ul>
        <li>All genres, including literary fiction, genre fiction, poetry, essays and serialised work in progress.</li>
        <li>Difficult themes handled with craft: violence, grief, addiction, mental illness, abuse, moral ambiguity.</li>
        <li>Explicit sexual content between adults, when correctly rated and tagged.</li>
        <li>Fan fiction, provided it respects the rights of the original creators.</li>
        <li>Unfinished and abandoned work. We do not remove a story for being incomplete.</li>
      </ul>

      <h2 id="ratings">Content ratings</h2>
      <p>Every story must carry a rating. The rating controls which filters hide the story and is shown on the story page before a reader opens it.</p>
      <table>
        <tr><th>Rating</th><th>Intended audience</th><th>May contain</th></tr>
        <tr><td>General</td><td>All ages</td><td>Mild peril, no profanity, no sexual content</td></tr>
        <tr><td>Teen</td><td>13 and above</td><td>Moderate violence, mild profanity, romance without explicit content</td></tr>
        <tr><td>Mature</td><td>17 and above</td><td>Graphic violence, strong language, sexual themes, substance use</td></tr>
        <tr><td>Explicit</td><td>18 and above</td><td>Explicit sexual content between adults, extreme violence</td></tr>
      </table>
      <p>Deliberately under-rating a story to reach a wider audience is a violation. This is the single most common cause of post-publication removal.</p>

      <h2 id="tags">Tags and honesty</h2>
      <p>Tags describe tone and content so readers can find what they want and avoid what they do not. Misleading tags — tagging a comedy as horror, or hiding a central relationship dynamic — are treated as a policy issue, not a matter of taste.</p>

      <h2 id="prohibited">Prohibited content</h2>
      <ul>
        <li><strong>Sexual content involving minors.</strong> Any depiction, any framing, any implication. Accounts are terminated and reports escalated.</li>
        <li><strong>Content that instructs real-world harm.</strong> Weapons manufacture, targeting instructions, self-harm encouragement.</li>
        <li><strong>Plagiarised text.</strong> Work copied from another author, published or unpublished.</li>
        <li><strong>Non-consensual intimate imagery.</strong> Real or generated, of a real person.</li>
        <li><strong>Targeted harassment.</strong> Content whose primary purpose is to harm a specific real person.</li>
        <li><strong>Private information.</strong> Addresses, phone numbers, workplace details, family members' details.</li>
        <li><strong>Impersonation.</strong> Passing yourself off as another author, a public figure, or Inkwell staff.</li>
        <li><strong>Spam and manipulation.</strong> Bulk promotional content, coordinated rating manipulation, or SEO farms.</li>
      </ul>

      <h2 id="images">Cover images</h2>
      <p>Covers must be either your own work, licensed for your use, or generated with tools whose terms permit commercial use. Stock images must be properly licensed. Do not use a photograph of a real, identifiable person without their permission.</p>

      <h2 id="ai">AI-assisted writing</h2>
      <p>You may use writing tools as part of your process. You remain fully responsible for the accuracy, originality and rights compliance of everything you publish, and you may not present another author's work as your own by laundering it through a tool.</p>

      <h2 id="policy-workflow">How publication and moderation interact</h2>
      <p>By default, Inkwell publishes directly and moderates afterwards. This is a deliberate choice: it means new writers are not stuck waiting for approval, and it means readers and moderators flag problems rather than a pre-screen catch everything.</p>
      <p>Administrators can switch the platform to a review-before-publication policy. Under that policy, new stories wait for a moderator's decision before they appear in the catalogue. You will see the current policy stated on the story management pages.</p>

      <h2 id="removal">Removal and records</h2>
      <p>When content is removed, the decision records the moderator, the timestamp, the reason and the specific content affected. If your story is removed, you receive a note explaining which rule was applied.</p>

      <h2 id="appeal">Appealing a removal</h2>
      <p>Reply to the removal notice or email <a href="mailto:safety@inkwell.app">safety@inkwell.app</a> with the story or chapter reference and the specific point you are contesting. Editing the content to comply is usually faster than appealing.</p>

      <h2 id="contact">Contact</h2>
      <p>Content questions: <a href="mailto:safety@inkwell.app">safety@inkwell.app</a></p>
    </div>
  </div>
</div>
