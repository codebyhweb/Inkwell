<?php
/** @var string $content */
$nav = [
    '/studio' => 'Dashboard',
    '/studio/analytics' => 'Analytics',
    '/studio/stories' => 'Stories',
    '/studio/chapters' => 'Chapters',
    '/studio/profile' => 'Profile',
];
$here = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/studio', PHP_URL_PATH) ?: '/studio', '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Writer Studio — Readora</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Lora:wght@600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#F7F3EE; --card:#FFFFFF; --ink:#2A211B; --muted:#8A7A6B;
  --line:#E8DED3; --purple:#6F4E37; --accent:#B08968; --gold:#D4A24C;
  --soft:#F1E8DD; --danger:#B3261E;
}
*{margin:0;padding:0;box-sizing:border-box}
html,body{max-width:100%;overflow-x:hidden}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.55}
a{color:inherit;text-decoration:none}
.shell{display:flex;min-height:100vh}
.side{width:232px;flex:0 0 232px;background:var(--card);border-right:1px solid var(--line);padding:24px 16px;display:flex;flex-direction:column;gap:6px;position:sticky;top:0;height:100vh}
.brand{font-family:Lora,serif;font-size:19px;padding:0 10px 18px;letter-spacing:-.2px}
.brand small{display:block;font-family:Inter,sans-serif;font-size:10px;letter-spacing:1.4px;text-transform:uppercase;color:var(--muted);margin-top:2px}
.navlink{display:block;padding:10px 12px;border-radius:10px;font-size:14px;color:var(--muted);font-weight:500}
.navlink:hover{background:var(--soft);color:var(--ink)}
.navlink.active{background:var(--purple);color:#fff}
.side .spacer{flex:1}
.who{padding:12px;border-top:1px solid var(--line);font-size:12px;color:var(--muted)}
.who strong{display:block;color:var(--ink);font-size:13px;margin-bottom:2px}
.logout{color:var(--danger);font-weight:600;font-size:12px;display:inline-block;margin-top:8px}
.main{flex:1;min-width:0;padding:32px 36px 64px}
.top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:26px}
h1{font-family:Lora,serif;font-size:26px;letter-spacing:-.3px}
.sub{color:var(--muted);font-size:13px;margin-top:4px}
.btn{display:inline-block;background:var(--purple);color:#fff;padding:10px 18px;border-radius:10px;font-size:13px;font-weight:600;border:none;cursor:pointer}
.btn:hover{opacity:.92}
.btn.sm{padding:7px 14px;font-size:12px}
.btn.ghost{background:transparent;color:var(--ink);border:1px solid var(--line)}
.btn.danger{background:transparent;color:var(--danger);border:1px solid #E4C4C0}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:26px}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:18px}
.kpi .v{font-family:Lora,serif;font-size:26px;line-height:1.1}
.kpi .l{font-size:11px;letter-spacing:.7px;text-transform:uppercase;color:var(--muted);margin-top:6px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:18px}
.card h2{font-family:Lora,serif;font-size:17px;margin-bottom:14px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;font-size:10px;letter-spacing:.8px;text-transform:uppercase;color:var(--muted);padding:0 10px 10px;font-weight:600}
td{padding:12px 10px;border-top:1px solid var(--line);vertical-align:middle}
tr:hover td{background:#FDFBF8}
.pill{display:inline-block;font-size:10px;font-weight:600;padding:3px 9px;border-radius:999px;letter-spacing:.4px;text-transform:uppercase}
.pill.published{background:#E4F1E6;color:#256B3B}
.pill.draft{background:#F1E8DD;color:#8A6B44}
.pill.scheduled{background:#E7EEF8;color:#2E5A96}
.muted{color:var(--muted)}
.right{text-align:right}
label{display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px}
input[type=text],input[type=email],input[type=password],input[type=number],select,textarea{
  width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:10px;font-family:inherit;
  font-size:14px;color:var(--ink);background:var(--card);outline:none
}
input:focus,select:focus,textarea:focus{border-color:var(--accent)}
textarea{resize:vertical;min-height:110px;line-height:1.6}
.field{margin-bottom:16px}
.row{display:flex;gap:14px;flex-wrap:wrap}
.row>.field{flex:1;min-width:180px}
.flash{padding:11px 15px;border-radius:10px;font-size:13px;margin-bottom:18px}
.flash.success{background:#E4F1E6;color:#256B3B}
.flash.error{background:#FBEAE8;color:#8E2419}
.empty{padding:34px;text-align:center;color:var(--muted);font-size:13px}
.actions{display:flex;gap:8px;align-items:center}
.tabs{display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap}
.tab{padding:8px 15px;border-radius:999px;font-size:12px;font-weight:600;background:var(--card);border:1px solid var(--line);color:var(--muted)}
.tab.active{background:var(--purple);border-color:var(--purple);color:#fff}
.chapter-list{display:flex;flex-direction:column}
.chapter-row{display:flex;align-items:center;gap:14px;padding:13px 0;border-top:1px solid var(--line)}
.chapter-row:first-child{border-top:0}
.num{width:30px;font-family:Lora,serif;color:var(--accent);font-size:14px}
.grow{flex:1;min-width:0}
.ttl{font-size:14px;font-weight:600}
.meta{font-size:11px;color:var(--muted);margin-top:2px}
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.login-card{width:100%;max-width:400px;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:34px}
.login-card h1{font-size:24px;margin-bottom:4px}
.login-card .sub{margin-bottom:24px}
.pill.archived{background:#EDEAE5;color:#6E6357}
.req{font-size:10px;font-weight:600;color:var(--accent);text-transform:uppercase;letter-spacing:.4px}
.checks{margin:0;padding-left:18px;font-size:13px;color:var(--ink);line-height:1.9}
.toolbar{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px}
.tbtn{padding:6px 11px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);font-size:12px;font-weight:600;cursor:pointer;font-family:inherit}
.tbtn:hover{border-color:var(--accent);color:var(--accent)}
.editor{min-height:340px;padding:16px 18px;border:1px solid var(--line);border-radius:10px;background:var(--card);font-family:Lora,serif;font-size:15px;line-height:1.75;color:var(--ink);outline:none}
.editor:focus{border-color:var(--accent)}
.editor h2{font-size:19px;margin:16px 0 8px}
.editor h3{font-size:16px;margin:14px 0 6px}
.editor blockquote{margin:12px 0;padding:8px 16px;border-left:3px solid var(--accent);color:var(--muted);font-style:italic}
.editor ul,.editor ol{padding-left:24px;margin:10px 0}
.preview-head{display:flex;gap:20px;align-items:flex-start}
.preview-cover{width:104px;height:150px;border-radius:12px;object-fit:cover;flex:none;background:#EEE}
.preview-cover-key{display:flex;align-items:center;justify-content:center;font-size:11px;color:var(--muted);text-align:center;padding:8px;box-sizing:border-box}
.tag-row{display:flex;gap:6px;flex-wrap:wrap}
.tag{padding:4px 11px;border-radius:999px;background:#F1E8DD;color:#8A6B44;font-size:11px;font-weight:600}
.reader-body{font-family:Lora,serif;font-size:15.5px;line-height:1.85;color:var(--ink)}
.reader-body p{margin:0 0 16px}
.reader-body h2{font-size:19px;margin:20px 0 10px}
.reader-body h3{font-size:16px;margin:18px 0 8px}
.reader-body blockquote{margin:14px 0;padding:8px 16px;border-left:3px solid var(--accent);color:var(--muted);font-style:italic}
.chart{display:flex;align-items:flex-end;gap:6px;height:150px;padding-top:10px}
.chart-col{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;min-width:0;max-width:64px}
.chart-bar{width:100%;border-radius:4px 4px 0 0;min-height:2px;transition:opacity .15s}
.chart-col:hover .chart-bar{opacity:.75}
.chart-label{font-size:9px;color:var(--muted);margin-top:5px;white-space:nowrap;overflow:hidden}
.topbar{display:none;position:sticky;top:0;z-index:60;align-items:center;gap:12px;padding:12px 16px;background:rgba(247,243,238,.96);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.topbar .tb-brand{font-family:Lora,serif;font-size:17px;letter-spacing:-.2px}
.burger{display:flex;flex-direction:column;justify-content:center;gap:4px;width:38px;height:34px;padding:0 9px;background:var(--card);border:1px solid var(--line);border-radius:9px;cursor:pointer}
.burger i{display:block;height:2px;background:var(--ink);border-radius:2px}
.scrim{display:none;position:fixed;inset:0;background:rgba(42,33,27,.42);z-index:70}
.side-close{display:none;margin-left:auto;background:transparent;border:none;font-size:22px;line-height:1;color:var(--muted);cursor:pointer;padding:0 4px}
.side-head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
.side-head .brand{flex:1;min-width:0}
.table-wrap{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
.table-wrap table{min-width:560px}
@media(max-width:860px){
  .shell{flex-direction:column}
  .topbar{display:flex}
  .side{position:fixed;top:0;left:0;bottom:0;width:280px;max-width:84vw;height:100%;flex:none;z-index:80;padding:20px 16px;overflow-y:auto;gap:4px;transform:translateX(-100%);transition:transform .22s ease;box-shadow:0 0 40px rgba(42,33,27,.18)}
  body.nav-open .side{transform:translateX(0)}
  body.nav-open .scrim{display:block}
  .side-close{display:block}
  .side-head{padding-bottom:14px}
  .brand{padding:0}
  .navlink{display:block}
  .side .spacer{display:none}
  .who{display:block}
  .main{width:100%;max-width:100%;padding:20px 18px 48px}
  h1{font-size:22px}
  .top{flex-wrap:wrap}
  .grid{grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
  .kpi{padding:14px}
  .kpi .v{font-size:21px}
  .card{padding:16px;border-radius:14px}
  .row>.field{min-width:100%}
  .chart{height:100px}
  .chart-col{max-width:32px}
  .preview-head{flex-direction:column}
  .preview-cover{width:88px;height:126px}
  .editor{min-height:260px}
  table{display:block;width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;white-space:nowrap}
  thead,tbody{display:table;width:100%;min-width:520px}
}
</style>
</head>
<body>
<div class="topbar">
  <button class="burger" type="button" aria-label="Open menu" onclick="document.body.classList.add('nav-open')"><i></i><i></i><i></i></button>
  <div class="tb-brand">Readora</div>
</div>
<div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>
<div class="shell">
  <aside class="side">
    <div class="side-head">
      <div class="brand">Readora<small>Writer Studio</small></div>
      <button class="side-close" type="button" aria-label="Close menu" onclick="document.body.classList.remove('nav-open')">&times;</button>
    </div>
    <?php foreach ($nav as $path => $label): ?>
      <a class="navlink<?= $here === $path ? ' active' : '' ?>" href="<?= $path ?>"><?= $label ?></a>
    <?php endforeach; ?>
    <div class="spacer"></div>
    <div class="who">
      <strong><?= htmlspecialchars($writerName ?? 'Writer') ?></strong>
      <?= htmlspecialchars($writerEmail ?? '') ?>
      <a class="logout" href="/studio/logout">Sign out</a>
    </div>
  </aside>
  <main class="main">
    <?php if ($flash = session()->getFlash('success')): ?>
      <div class="flash success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if ($flash = session()->getFlash('error')): ?>
      <div class="flash error"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    {{content}}
  </main>
</div>
<script>
document.addEventListener('click', function (e) {
  var a = e.target.closest && e.target.closest('.side a[href]');
  if (a) { document.body.classList.remove('nav-open'); }
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') { document.body.classList.remove('nav-open'); }
});
window.addEventListener('resize', function () {
  if (window.innerWidth > 860) { document.body.classList.remove('nav-open'); }
});
</script>
</body>
</html>
