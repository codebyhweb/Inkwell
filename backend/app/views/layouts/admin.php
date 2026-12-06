<?php
$navAll = [
    '/admin' => ['Overview', 'dashboard.view'],
    '/admin/users' => ['Users', 'users.view'],
    '/admin/content' => ['Content', 'content.view'],
    '/admin/categories' => ['Genres', 'taxonomy.manage'],
    '/admin/reports' => ['Reports', 'reports.view'],
    '/admin/audit' => ['Audit log', 'audit.view'],
    '/admin/settings' => ['Settings', 'settings.view'],
];
$nav = [];
foreach ($navAll as $path => [$label, $permission]) {
    if (\app\services\AdminContext::can($permission)) {
        $nav[$path] = $label;
    }
}
if ($nav === []) {
    $nav = ['/admin' => 'Overview'];
}
$here = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin', '/');
$reportOpen = (int) ($openReports ?? 0);

$groups = [
    'Operations' => ['/admin', '/admin/users', '/admin/content', '/admin/categories'],
    'Trust & safety' => ['/admin/reports', '/admin/audit'],
    'Configuration' => ['/admin/settings'],
];
$grouped = [];
foreach ($groups as $groupLabel => $paths) {
    foreach ($paths as $path) {
        if (isset($nav[$path])) {
            $grouped[$groupLabel][$path] = $nav[$path];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Readora</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#F7F3EE; --card:#FFFFFF; --card-alt:#FBF8F4; --line:#E8DED3;
  --ink:#2A211B; --muted:#8A7A6B; --purple:#6F4E37; --accent:#B08968;
  --gold:#D4A24C; --soft:#F1E8DD; --danger:#B3261E;
  --ok:#256B3B; --ok-bg:#E4F1E6; --warn:#8A6B44; --warn-bg:#F7EEDD; --bad:#8E2419; --bad-bg:#FBEAE8;
}
*{margin:0;padding:0;box-sizing:border-box}
html,body{max-width:100%;overflow-x:hidden}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.55;font-size:13.5px}
a{color:inherit;text-decoration:none}
.shell{display:flex;min-height:100vh}
.side{width:238px;flex:0 0 238px;background:var(--card);border-right:1px solid var(--line);padding:24px 16px;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
.brand{font-family:Lora,serif;font-size:19px;padding:0 10px 18px;letter-spacing:-.2px}
.brand small{display:block;font-family:Inter,sans-serif;font-size:10px;letter-spacing:1.4px;text-transform:uppercase;color:var(--muted);margin-top:2px}
.navgroup{font-size:9.5px;letter-spacing:1.3px;text-transform:uppercase;color:var(--muted);font-weight:700;padding:16px 10px 7px}
.navlink{display:flex;align-items:center;justify-content:space-between;padding:9px 12px;border-radius:10px;font-size:13.5px;color:var(--muted);font-weight:500}
.navlink:hover{background:var(--soft);color:var(--ink)}
.navlink.active{background:var(--purple);color:#fff}
.count{font-size:10px;font-weight:700;background:var(--danger);color:#fff;border-radius:999px;padding:1px 7px}
.navlink.active .count{background:rgba(255,255,255,.28)}
.spacer{flex:1;min-height:16px}
.who{padding:12px 10px 0;border-top:1px solid var(--line);font-size:11.5px;color:var(--muted)}
.who strong{display:block;color:var(--ink);font-size:12.5px;margin-bottom:1px}
.logout{color:var(--danger);font-weight:600;font-size:11.5px;display:inline-block;margin-top:8px}
.main{flex:1;min-width:0;padding:32px 36px 64px}
.top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px;flex-wrap:wrap}
h1{font-family:Lora,serif;font-size:25px;letter-spacing:-.3px}
.sub{color:var(--muted);font-size:12.5px;margin-top:4px}
.btn{display:inline-block;background:var(--purple);color:#fff;padding:9px 16px;border-radius:10px;font-size:12.5px;font-weight:600;border:none;cursor:pointer;font-family:inherit}
.btn:hover{opacity:.92}
.btn.sm{padding:6px 12px;font-size:11.5px}
.btn.ghost{background:transparent;color:var(--ink);border:1px solid var(--line)}
.btn.danger{background:transparent;color:var(--danger);border:1px solid #E4C4C0}
.btn.ok{background:transparent;color:var(--ok);border:1px solid #C6DFC9}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:14px;margin-bottom:24px}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:17px}
.kpi .v{font-family:Lora,serif;font-size:24px;line-height:1.1;letter-spacing:-.3px}
.kpi .l{font-size:10px;letter-spacing:.8px;text-transform:uppercase;color:var(--muted);margin-top:6px;font-weight:600}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:18px}
.card h2{font-family:Lora,serif;font-size:16.5px;margin-bottom:14px;letter-spacing:-.1px}
table{width:100%;border-collapse:collapse;font-size:12.5px}
th{text-align:left;font-size:9.5px;letter-spacing:.9px;text-transform:uppercase;color:var(--muted);padding:0 10px 10px;font-weight:600}
td{padding:11px 10px;border-top:1px solid var(--line);vertical-align:middle}
tr:hover td{background:var(--card-alt)}
.right{text-align:right}
.muted{color:var(--muted)}
.mono{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:11px;color:var(--muted)}
.pill{display:inline-block;font-size:9.5px;font-weight:700;padding:3px 9px;border-radius:999px;letter-spacing:.5px;text-transform:uppercase}
.pill.active,.pill.published,.pill.resolved{background:var(--ok-bg);color:var(--ok)}
.pill.pending,.pill.scheduled,.pill.investigating,.pill.under_review{background:var(--warn-bg);color:var(--warn)}
.pill.suspended,.pill.draft,.pill.dismissed{background:var(--soft);color:var(--muted)}
.pill.open,.pill.banned,.pill.removed,.pill.action_taken{background:var(--bad-bg);color:var(--bad)}
.actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
label{display:block;font-size:11.5px;font-weight:600;color:var(--muted);margin-bottom:5px}
input[type=text],input[type=email],input[type=password],input[type=number],select,textarea{
  width:100%;padding:9px 12px;border:1px solid var(--line);border-radius:10px;font-family:inherit;
  font-size:13px;color:var(--ink);background:var(--card);outline:none
}
input:focus,select:focus,textarea:focus{border-color:var(--accent)}
textarea{resize:vertical;min-height:90px;line-height:1.55}
.field{margin-bottom:14px}
.row{display:flex;gap:12px;flex-wrap:wrap}
.row>.field{flex:1;min-width:170px}
.flash{padding:11px 15px;border-radius:10px;font-size:12.5px;margin-bottom:18px}
.flash.success{background:var(--ok-bg);color:var(--ok)}
.flash.error{background:var(--bad-bg);color:var(--bad)}
.empty{padding:32px;text-align:center;color:var(--muted);font-size:12.5px}
.tabs{display:flex;gap:7px;margin-bottom:18px;flex-wrap:wrap}
.tab{padding:7px 14px;border-radius:999px;font-size:11.5px;font-weight:600;background:var(--card);border:1px solid var(--line);color:var(--muted)}
.tab:hover{border-color:var(--accent);color:var(--accent)}
.tab.active{background:var(--purple);border-color:var(--purple);color:#fff}
.tab.active:hover{color:#fff}
.reason{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--warn)}
.detail{font-size:12.5px;color:var(--muted);margin-top:3px;max-width:520px}
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg)}
.login-card{width:100%;max-width:400px;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:34px}
.chart{display:flex;align-items:flex-end;gap:5px;height:110px;padding-top:8px}
.chart-col{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;min-width:0;max-width:42px}
.chart-bar{width:100%;border-radius:4px 4px 0 0;background:var(--accent);min-height:0}
.chart-col:hover .chart-bar{opacity:.75}
.chart-foot{font-size:9px;color:var(--muted);margin-top:6px;display:flex;justify-content:space-between}
.sect{font-size:10px;letter-spacing:1.1px;text-transform:uppercase;color:var(--muted);font-weight:700;margin:24px 0 10px}
.grid-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px}
.locked{background:var(--card-alt);border:1px dashed var(--line);border-radius:12px;padding:18px;font-size:12.5px;color:var(--muted);text-align:center}
.topbar{display:none;position:sticky;top:0;z-index:60;align-items:center;gap:12px;padding:12px 16px;background:rgba(247,243,238,.96);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.topbar .tb-brand{font-family:Lora,serif;font-size:17px;letter-spacing:-.2px}
.topbar .tb-brand span{color:var(--accent)}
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
  .side{position:fixed;top:0;left:0;bottom:0;width:280px;max-width:84vw;height:100%;flex:none;z-index:80;padding:20px 16px;overflow-y:auto;transform:translateX(-100%);transition:transform .22s ease;box-shadow:0 0 40px rgba(42,33,27,.18)}
  body.nav-open .side{transform:translateX(0)}
  body.nav-open .scrim{display:block}
  .side-close{display:block}
  .side-head{padding-bottom:14px}
  .brand{padding:0}
  .navlink{display:flex}
  .navgroup{padding:14px 10px 6px}
  .main{width:100%;max-width:100%;padding:20px 16px 48px}
  .grid{grid-template-columns:repeat(auto-fit,minmax(132px,1fr));gap:10px}
  .kpi{padding:14px}
  .kpi .v{font-size:20px}
  .card{padding:16px;border-radius:14px}
  .chart{height:88px}
  h1{font-size:21px}
  .row>.field{min-width:100%}
  table{display:block;width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;font-size:11.5px;white-space:nowrap}
  th,td{padding:8px 6px}
  thead,tbody{display:table;width:100%;min-width:520px;table-layout:auto}
  .grid-2{grid-template-columns:1fr}
}
</style>
</head>
<body>
<div class="topbar">
  <button class="burger" type="button" aria-label="Open menu" onclick="document.body.classList.add('nav-open')"><i></i><i></i><i></i></button>
  <div class="tb-brand">Readora<span>.</span></div>
</div>
<div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>
<div class="shell">
  <aside class="side">
    <div class="side-head">
      <div class="brand">Readora<span style="color:var(--accent)">.</span><small>Admin Portal</small></div>
      <button class="side-close" type="button" aria-label="Close menu" onclick="document.body.classList.remove('nav-open')">&times;</button>
    </div>

    <?php foreach ($grouped as $groupLabel => $links): ?>
      <div class="navgroup"><?= htmlspecialchars($groupLabel) ?></div>
      <?php foreach ($links as $path => $label): ?>
        <a class="navlink<?= $here === $path ? ' active' : '' ?>" href="<?= $path ?>">
          <span><?= $label ?></span>
          <?php if ($path === '/admin/reports' && $reportOpen > 0): ?>
            <span class="count"><?= $reportOpen ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <div class="spacer"></div>
    <div class="who">
      <strong><?= htmlspecialchars($adminName ?? 'Admin') ?></strong>
      <?= htmlspecialchars($adminEmail ?? '') ?>
      <a class="logout" href="/admin/logout">Sign out</a>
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
