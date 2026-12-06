<?php
$currentPath = $currentPath ?? '/';
$link = static function (string $path, string $label) use ($currentPath): string {
    $on = ($path === '/' && $currentPath === '/') || ($path !== '/' && str_starts_with($currentPath, $path));
    return '<a class="' . ($on ? 'on' : '') . '" href="' . $path . '">' . htmlspecialchars($label) . '</a>';
};
$primaryNav = [
    '/features' => 'Features',
    '/for-readers' => 'For Readers',
    '/for-writers' => 'For Writers',
    '/genres' => 'Genres',
    '/premium' => 'Premium',
];
$footerProduct = [
    '/features' => 'Features',
    '/genres' => 'Browse genres',
    '/for-readers' => 'For readers',
    '/for-writers' => 'For writers',
    '/mobile' => 'Mobile app',
    '/premium' => 'Premium',
];
$footerCompany = [
    '/about' => 'About us',
    '/careers' => 'Careers',
    '/press' => 'Press',
    '/blog' => 'Journal',
    '/community' => 'Community',
    '/contact' => 'Contact',
];
$footerLegal = [
    '/privacy' => 'Privacy Policy',
    '/terms' => 'Terms of Service',
    '/cookies' => 'Cookie Policy',
    '/guidelines' => 'Community Guidelines',
    '/copyright' => 'Copyright & DMCA',
    '/content-policy' => 'Content Policy',
    '/acceptable-use' => 'Acceptable Use',
    '/refunds' => 'Refunds',
    '/data-deletion' => 'Data Deletion',
    '/child-safety' => 'Child Safety',
];
$footerSupport = [
    '/help' => 'Help Centre',
    '/accessibility' => 'Accessibility',
    '/contact' => 'Contact support',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars(($title ?? $siteName) . ' — ' . $siteName) ?></title>
<meta name="description" content="<?= htmlspecialchars($description ?? '') ?>">
<meta property="og:title" content="<?= htmlspecialchars($title ?? $siteName) ?>">
<meta property="og:description" content="<?= htmlspecialchars($description ?? '') ?>">
<meta property="og:type" content="website">
<meta name="theme-color" content="#6F4E37">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#FAF6F1; --card:#FFFFFF; --card-alt:#F6F0E9; --line:#E8DFD5; --line-soft:#F1EAE1;
  --ink:#2B211A; --muted:#8A7A6B; --purple:#6F4E37; --accent:#B08968;
  --gold:#D4A24C; --soft:#F3EDE5; --ok:#256B3B;
  --max:1120px;
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.65;font-size:15px}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
.wrap{max-width:var(--max);margin:0 auto;padding:0 24px}
.serif{font-family:Lora,serif}

header.site{position:sticky;top:0;z-index:50;background:rgba(250,246,241,.92);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.bar{display:flex;align-items:center;gap:28px;height:68px}
.brand{font-family:Lora,serif;font-size:21px;letter-spacing:-.3px;flex:none}
.brand span{color:var(--accent)}
nav.mainnav{display:flex;gap:4px;flex:1}
nav.mainnav a{padding:8px 13px;border-radius:9px;font-size:13.5px;font-weight:500;color:var(--muted)}
nav.mainnav a:hover{background:var(--soft);color:var(--ink)}
nav.mainnav a.on{color:var(--purple);font-weight:600}
.hd-actions{display:flex;gap:9px;align-items:center;flex:none}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;background:var(--purple);color:#fff;padding:11px 20px;border-radius:11px;font-size:13.5px;font-weight:600;border:none;cursor:pointer;font-family:inherit;transition:opacity .15s}
.btn:hover{opacity:.92}
.btn.sm{padding:8px 15px;font-size:12.5px}
.btn.ghost{background:transparent;color:var(--ink);border:1px solid var(--line)}
.btn.ghost:hover{border-color:var(--accent);color:var(--accent);opacity:1}
.btn.gold{background:var(--gold);color:#3A2A16}
.menu-toggle{display:none;background:transparent;border:1px solid var(--line);border-radius:9px;padding:7px 11px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;color:var(--ink)}

.hero{padding:78px 0 64px;position:relative;overflow:hidden}
.hero::before{content:"";position:absolute;inset:0;background:radial-gradient(900px 420px at 78% -8%, rgba(176,137,104,.18), transparent 70%),radial-gradient(700px 360px at 10% 105%, rgba(212,162,76,.13), transparent 70%);pointer-events:none}
.hero .wrap{position:relative}
.eyebrow{display:inline-flex;align-items:center;gap:7px;background:var(--card);border:1px solid var(--line);border-radius:999px;padding:6px 14px;font-size:11.5px;font-weight:600;letter-spacing:.7px;text-transform:uppercase;color:var(--accent);margin-bottom:22px}
.hero h1{font-family:Lora,serif;font-size:clamp(34px,5vw,56px);line-height:1.12;letter-spacing:-1.2px;max-width:16ch}
.hero h1 em{font-style:normal;color:var(--accent)}
.hero p.lead{font-size:17px;color:var(--muted);max-width:56ch;margin-top:20px;line-height:1.7}
.hero-cta{display:flex;gap:12px;flex-wrap:wrap;margin-top:32px}
.hero-note{font-size:12.5px;color:var(--muted);margin-top:16px}
.hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:56px;align-items:center}
.hero-art{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.art-card{background:var(--card);border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:0 12px 32px rgba(43,33,26,.07)}
.art-card:nth-child(2){margin-top:26px}
.art-card:nth-child(3){margin-top:-26px}
.cover-ph{aspect-ratio:2/3;display:flex;align-items:flex-end;padding:16px;color:#fff;font-family:Lora,serif;font-size:15px;line-height:1.25;background:linear-gradient(150deg,#6F4E37,#B08968)}
.art-card:nth-child(2) .cover-ph{background:linear-gradient(150deg,#A0522D,#C68863)}
.art-card:nth-child(3) .cover-ph{background:linear-gradient(150deg,#3E2723,#6F4E37)}
.art-card:nth-child(4) .cover-ph{background:linear-gradient(150deg,#B5651D,#E0A96D)}
.art-empty{grid-column:1 / -1;background:var(--card);border:1px dashed var(--line);border-radius:18px;padding:34px 26px;text-align:center}
.art-empty-mark{width:64px;height:64px;border-radius:16px;background:linear-gradient(150deg,#6F4E37,#B08968);color:#fff;font-family:Lora,serif;font-size:28px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.art-empty p{color:var(--muted);font-size:13.5px;line-height:1.7;margin-bottom:16px}
.cover-meta{padding:12px 14px}
.cover-meta b{display:block;font-size:13px;font-weight:600}
.cover-meta span{font-size:11px;color:var(--muted)}

section.band{padding:66px 0;border-top:1px solid var(--line-soft)}
section.band.alt{background:var(--card-alt)}
.sect-head{max-width:720px;margin-bottom:40px}
.sect-head .kicker{font-size:11.5px;letter-spacing:1.3px;text-transform:uppercase;color:var(--accent);font-weight:700;margin-bottom:12px}
.sect-head h2{font-family:Lora,serif;font-size:clamp(26px,3.4vw,36px);line-height:1.22;letter-spacing:-.6px}
.sect-head p{color:var(--muted);font-size:15.5px;margin-top:14px;line-height:1.7}

.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:26px}
.card:hover{border-color:#DCCDBB}
.card .ico{width:42px;height:42px;border-radius:12px;background:var(--soft);display:flex;align-items:center;justify-content:center;color:var(--purple);margin-bottom:16px;font-size:18px}
.card h3{font-family:Lora,serif;font-size:18px;margin-bottom:9px;letter-spacing:-.2px}
.card p{font-size:14px;color:var(--muted);line-height:1.7}

.steps{counter-reset:step;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:22px}
.step{position:relative;padding-left:52px}
.step::before{counter-increment:step;content:counter(step);position:absolute;left:0;top:0;width:34px;height:34px;border-radius:50%;background:var(--purple);color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;font-family:Lora,serif}
.step h3{font-size:15px;font-weight:600;margin-bottom:6px}
.step p{font-size:13.5px;color:var(--muted);line-height:1.65}

.stat-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px;margin-top:44px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;text-align:center}
.stat .n{font-family:Lora,serif;font-size:29px;line-height:1.1;letter-spacing:-.6px}
.stat .t{font-size:11px;letter-spacing:.9px;text-transform:uppercase;color:var(--muted);margin-top:7px;font-weight:600}

.genre-cloud{display:flex;flex-wrap:wrap;gap:10px}
.genre-cloud a{background:var(--card);border:1px solid var(--line);border-radius:999px;padding:9px 17px;font-size:13.5px;font-weight:500;color:var(--ink)}
.genre-cloud a:hover{border-color:var(--accent);color:var(--accent)}
.genre-cloud a i{font-style:normal;color:var(--muted);font-size:11.5px;margin-left:7px}

.book-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:18px}
.book{background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden}
.book .cv{aspect-ratio:2/3;background:linear-gradient(150deg,#6F4E37,#B08968);display:flex;align-items:flex-end;padding:14px;color:#fff;font-family:Lora,serif;font-size:14px;line-height:1.25}
.book:nth-child(2n) .cv{background:linear-gradient(150deg,#A0522D,#C68863)}
.book:nth-child(3n) .cv{background:linear-gradient(150deg,#3E2723,#6F4E37)}
.book .bd{padding:12px 14px}
.book .bd b{display:block;font-size:13px;font-weight:600;line-height:1.35}
.book .bd small{color:var(--muted);font-size:11.5px}

.quote{background:var(--card);border:1px solid var(--line);border-left:3px solid var(--accent);border-radius:14px;padding:26px 28px}
.quote p{font-family:Lora,serif;font-size:18px;line-height:1.65;color:var(--ink)}
.quote .by{margin-top:16px;font-size:12.5px;color:var(--muted);font-family:Inter,sans-serif}

.faq{border-top:1px solid var(--line)}
.faq details{border-bottom:1px solid var(--line);padding:18px 0}
.faq summary{font-size:15px;font-weight:600;cursor:pointer;list-style:none;display:flex;justify-content:space-between;gap:14px;align-items:flex-start}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";font-size:19px;color:var(--accent);line-height:1;flex:none;font-weight:400}
.faq details[open] summary::after{content:"–"}
.faq p{color:var(--muted);font-size:14px;line-height:1.7;margin-top:11px;max-width:76ch}

.page-head{padding:56px 0 40px;border-bottom:1px solid var(--line-soft);background:linear-gradient(180deg,#FBF7F2,var(--bg))}
.page-head .crumb{font-size:12px;color:var(--muted);margin-bottom:14px}
.page-head .crumb a:hover{color:var(--accent)}
.page-head h1{font-family:Lora,serif;font-size:clamp(30px,4vw,44px);line-height:1.15;letter-spacing:-.9px;max-width:20ch}
.page-head p{color:var(--muted);font-size:16px;margin-top:16px;max-width:64ch;line-height:1.7}
.page-head .updated{font-size:12.5px;color:var(--muted);margin-top:14px}

.legal-grid{display:grid;grid-template-columns:250px 1fr;gap:52px;padding:52px 0 80px;align-items:start}
.legal-nav{position:sticky;top:92px;border-right:1px solid var(--line);padding-right:22px}
.legal-nav .lbl{font-size:10.5px;letter-spacing:1.2px;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:12px}
.legal-nav a{display:block;padding:7px 11px;border-radius:8px;font-size:13px;color:var(--muted);margin-bottom:2px}
.legal-nav a:hover{background:var(--soft);color:var(--ink)}
.legal-nav a.on{background:var(--soft);color:var(--purple);font-weight:600}
.legal-nav .tools{border-top:1px solid var(--line);margin-top:14px;padding-top:14px}
.prose{max-width:74ch}
.prose h2{font-family:Lora,serif;font-size:22px;margin:38px 0 12px;letter-spacing:-.3px;scroll-margin-top:92px}
.prose h2:first-child{margin-top:0}
.prose h3{font-size:15.5px;font-weight:600;margin:24px 0 8px}
.prose p{color:#4A3E34;font-size:14.5px;line-height:1.78;margin-bottom:14px}
.prose ul,.prose ol{margin:0 0 16px 22px;color:#4A3E34;font-size:14.5px;line-height:1.78}
.prose li{margin-bottom:8px}
.prose a{color:var(--accent);text-decoration:underline;text-underline-offset:2px}
.prose strong{color:var(--ink);font-weight:600}
.prose .callout{background:var(--card);border:1px solid var(--line);border-left:3px solid var(--gold);border-radius:12px;padding:18px 20px;margin:20px 0}
.prose .callout p:last-child{margin-bottom:0}
.prose table{width:100%;border-collapse:collapse;font-size:13.5px;margin-bottom:18px}
.prose th{text-align:left;font-size:10.5px;letter-spacing:.9px;text-transform:uppercase;color:var(--muted);padding:0 12px 10px;font-weight:700;border-bottom:1px solid var(--line)}
.prose td{padding:12px;border-bottom:1px solid var(--line-soft);vertical-align:top;color:#4A3E34}

.cta-band{background:var(--purple);color:#fff;border-radius:22px;padding:52px 44px;display:flex;align-items:center;justify-content:space-between;gap:32px;flex-wrap:wrap;margin:16px 0 0}
.cta-band h2{font-family:Lora,serif;font-size:clamp(24px,3vw,32px);letter-spacing:-.5px;max-width:22ch;line-height:1.25}
.cta-band p{color:rgba(255,255,255,.78);font-size:14.5px;margin-top:10px;max-width:50ch}
.cta-band .btn{background:var(--gold);color:#3A2A16}
.cta-band .btn.ghost{background:transparent;color:#fff;border-color:rgba(255,255,255,.35)}

footer.site{background:var(--card);border-top:1px solid var(--line);padding:56px 0 32px;margin-top:0}
.foot-grid{display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr 1fr;gap:34px}
.foot-brand .brand{font-size:20px;margin-bottom:12px}
.foot-brand p{font-size:13px;color:var(--muted);line-height:1.7;max-width:32ch}
.foot-col h4{font-size:11px;letter-spacing:1.1px;text-transform:uppercase;color:var(--ink);font-weight:700;margin-bottom:13px}
.foot-col a{display:block;font-size:13px;color:var(--muted);padding:4px 0}
.foot-col a:hover{color:var(--accent)}
.foot-bottom{border-top:1px solid var(--line);margin-top:42px;padding-top:22px;display:flex;justify-content:space-between;gap:18px;flex-wrap:wrap;font-size:12px;color:var(--muted)}
.foot-bottom .socials{display:flex;gap:8px}
.foot-bottom .socials a{width:30px;height:30px;border-radius:50%;background:var(--soft);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:var(--purple)}

.pillrow{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px}
.pillrow span{background:var(--soft);color:var(--purple);border-radius:999px;padding:5px 13px;font-size:11.5px;font-weight:600}

@media(max-width:980px){
  .hero-grid{grid-template-columns:1fr;gap:40px}
  .hero-art{max-width:460px;grid-template-columns:repeat(2,1fr)}
  .legal-grid{grid-template-columns:1fr;gap:0}
  .legal-nav{position:static;border-right:none;border-bottom:1px solid var(--line);padding:0 0 18px;margin-bottom:28px;display:flex;flex-wrap:wrap;gap:4px;align-items:center}
  .legal-nav .lbl{width:100%}
  .legal-nav a{display:inline-block;margin:0 3px 3px 0}
  .legal-nav .tools{width:100%;border-top:none;margin:0;padding:0}
  .foot-grid{grid-template-columns:1fr 1fr;gap:28px}
  .cta-band{padding:40px 30px}
  .stat-row{grid-template-columns:repeat(auto-fit,minmax(120px,1fr))}
}
@media(max-width:820px){
  .wrap{padding:0 18px}
  nav.mainnav{display:flex;position:fixed;top:0;left:0;bottom:0;width:290px;max-width:84vw;background:var(--card);border-right:1px solid var(--line);flex-direction:column;align-items:stretch;padding:22px 16px;gap:3px;z-index:90;transform:translateX(-100%);transition:transform .22s ease;box-shadow:0 0 44px rgba(43,33,26,.2);overflow-y:auto}
  nav.mainnav.open{transform:translateX(0)}
  nav.mainnav::before{content:"Menu";font-size:10.5px;letter-spacing:1.3px;text-transform:uppercase;color:var(--muted);font-weight:700;padding:0 11px 12px}
  nav.mainnav a{padding:12px 13px;font-size:15px;border-radius:10px}
  nav.mainnav a.on{background:var(--soft)}
  .menu-toggle{display:block}
  .bar{gap:12px;height:62px}
  .hd-actions .btn.ghost{display:inline-flex;padding:8px 12px;font-size:12px}
  .hd-actions .btn.sm{padding:8px 12px;font-size:12px}
  .hero{padding:44px 0 40px}
  .hero h1{letter-spacing:-.9px}
  .hero p.lead{font-size:15.5px}
  .hero-cta{gap:10px}
  .hero-cta .btn{flex:1;min-width:140px}
  .cta-band{padding:32px 22px;border-radius:16px;flex-direction:column;align-items:flex-start}
  .cta-band .btn{width:100%}
  .foot-grid{grid-template-columns:1fr;gap:26px}
  .foot-bottom{flex-direction:column;gap:12px}
  section.band{padding:44px 0}
  .page-head{padding:40px 0 30px}
  .card{padding:22px}
  .sect-head{margin-bottom:30px}
  .book-list{grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px}
  .prose h2{font-size:20px}
  .prose table{font-size:12.5px}
  .prose th,.prose td{padding:9px 8px}
  .steps{gap:24px}
  .stat .n{font-size:24px}
}
@media(max-width:520px){
  .hero-art{grid-template-columns:1fr 1fr;gap:10px}
  .art-card:nth-child(2),.art-card:nth-child(3){margin-top:0}
  .hero-cta .btn{flex:1 1 100%}
  .stat-row{grid-template-columns:1fr 1fr}
  .cards{grid-template-columns:1fr}
  .quote p{font-size:16px}
  .email-capture{flex-direction:column}
  .email-capture .btn{width:100%}
}
body.nav-open{overflow:hidden}
.nav-scrim{display:none;position:fixed;inset:0;background:rgba(43,33,26,.44);z-index:85}
body.nav-open .nav-scrim{display:block}
</style>
</head>
<body>

<header class="site">
  <div class="wrap bar">
    <button class="menu-toggle" type="button" aria-label="Open menu" onclick="document.body.classList.add('nav-open')">&#9776;</button>
    <a class="brand" href="/">Readora<span>.</span></a>
    <nav class="mainnav" id="mainnav">
      <?php foreach ($primaryNav as $path => $label): ?><?= $link($path, $label) ?><?php endforeach; ?>
      <div style="flex:1"></div>
      <a href="/help" style="font-size:13px;color:var(--muted)">Help Centre</a>
      <a href="/studio/login" style="font-size:13px;color:var(--muted)">Writer sign in</a>
      <a href="/admin/login" style="font-size:13px;color:var(--muted)">Staff sign in</a>
    </nav>
    <div class="hd-actions">
      <a class="btn ghost sm" href="/studio/login">Writer sign in</a>
      <a class="btn sm" href="/mobile">Get the app</a>
    </div>
  </div>
</header>
<div class="nav-scrim" onclick="document.body.classList.remove('nav-open')"></div>

{{content}}

<footer class="site">
  <div class="wrap">
    <div class="foot-grid">
      <div class="foot-brand">
        <div class="brand">Readora<span style="color:var(--accent)">.</span></div>
        <p><?= htmlspecialchars($description ?? '') ?></p>
      </div>
      <div class="foot-col">
        <h4>Product</h4>
        <?php foreach ($footerProduct as $path => $label): ?><a href="<?= $path ?>"><?= htmlspecialchars($label) ?></a><?php endforeach; ?>
      </div>
      <div class="foot-col">
        <h4>Company</h4>
        <?php foreach ($footerCompany as $path => $label): ?><a href="<?= $path ?>"><?= htmlspecialchars($label) ?></a><?php endforeach; ?>
      </div>
      <div class="foot-col">
        <h4>Legal</h4>
        <?php foreach ($footerLegal as $path => $label): ?><a href="<?= $path ?>"><?= htmlspecialchars($label) ?></a><?php endforeach; ?>
      </div>
      <div class="foot-col">
        <h4>Support</h4>
        <?php foreach ($footerSupport as $path => $label): ?><a href="<?= $path ?>"><?= htmlspecialchars($label) ?></a><?php endforeach; ?>
        <a href="mailto:<?= htmlspecialchars($supportEmail ?? '') ?>"><?= htmlspecialchars($supportEmail ?? '') ?></a>
      </div>
    </div>
    <div class="foot-bottom">
      <span>© <?= date('Y') ?> Readora. All rights reserved. Stories remain the property of their authors.</span>
      <div class="socials">
        <a href="/blog" title="Journal">J</a>
        <a href="/community" title="Community">C</a>
        <a href="mailto:<?= htmlspecialchars($supportEmail ?? '') ?>" title="Email">@</a>
      </div>
    </div>
  </div>
</footer>

<script>
document.addEventListener('click', function (e) {
  var a = e.target.closest && e.target.closest('#mainnav a[href]');
  if (a) { document.body.classList.remove('nav-open'); }
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') { document.body.classList.remove('nav-open'); }
});
window.addEventListener('resize', function () {
  if (window.innerWidth > 820) { document.body.classList.remove('nav-open'); }
});
</script>

</body>
</html>
