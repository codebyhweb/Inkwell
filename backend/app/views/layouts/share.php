<?php
$meta = \app\services\ShareMeta::get();
$canonical = $meta['url'] ?? '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($meta['title']) ?></title>
<meta name="description" content="<?= htmlspecialchars($meta['description']) ?>">
<link rel="canonical" href="<?= htmlspecialchars($canonical) ?>">

<meta property="og:site_name" content="<?= htmlspecialchars($meta['site_name'] ?? 'Inkwell') ?>">
<meta property="og:type" content="<?= htmlspecialchars($meta['type'] ?? 'website') ?>">
<meta property="og:title" content="<?= htmlspecialchars($meta['title']) ?>">
<meta property="og:description" content="<?= htmlspecialchars($meta['description']) ?>">
<meta property="og:url" content="<?= htmlspecialchars($meta['url']) ?>">
<?php if (!empty($meta['image'])): ?>
<meta property="og:image" content="<?= htmlspecialchars($meta['image']) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= htmlspecialchars($meta['title']) ?>">
<?php endif; ?>

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($meta['title']) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($meta['description']) ?>">
<?php if (!empty($meta['image'])): ?>
<meta name="twitter:image" content="<?= htmlspecialchars($meta['image']) ?>">
<?php endif; ?>

<meta name="theme-color" content="#1E1B2E">
<script type="application/ld+json"><?= json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => ($meta['type'] ?? '') === 'book' ? 'Book' : (($meta['type'] ?? '') === 'profile' ? 'Person' : 'WebPage'),
    'name' => $meta['title'],
    'description' => $meta['description'],
    'url' => $meta['url'],
    'image' => $meta['image'] ?? null,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<style>
:root{--bg:#14121C;--card:#1E1B2E;--ink:#EDEAF6;--muted:#9C97B3;--line:#2C2740;--accent:#8B7CFF;--gold:#F4C542}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--bg);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;line-height:1.65;-webkit-font-smoothing:antialiased}
a{color:var(--accent);text-decoration:none}
.wrap{max-width:760px;margin:0 auto;padding:28px 22px 80px}
.top{display:flex;align-items:center;justify-content:space-between;padding-bottom:22px;border-bottom:1px solid var(--line);margin-bottom:26px}
.brand{font-family:Georgia,serif;font-size:20px;letter-spacing:.4px;color:var(--ink)}
.brand span{display:block;font-family:-apple-system,sans-serif;font-size:10px;letter-spacing:1.6px;text-transform:uppercase;color:var(--muted);margin-top:2px}
.btn{display:inline-block;padding:10px 18px;border-radius:10px;background:var(--accent);color:#12101A;font-size:13px;font-weight:700;border:0;cursor:pointer;font-family:inherit}
.btn.ghost{background:transparent;border:1px solid var(--line);color:var(--ink);font-weight:600}
h1{font-family:Georgia,serif;font-size:30px;line-height:1.25;margin-bottom:8px;letter-spacing:-.2px}
h2{font-family:Georgia,serif;font-size:19px;margin:26px 0 12px}
.muted{color:var(--muted);font-size:13.5px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:16px}
.hero{display:flex;gap:22px;align-items:flex-start;flex-wrap:wrap}
.cover{width:150px;height:216px;border-radius:12px;flex:none;object-fit:cover;background:linear-gradient(145deg,#2A1B5E,#7C5CFF)}
.chips{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}
.chip{padding:4px 12px;border-radius:999px;background:#2A2540;color:#C6BFE6;font-size:11.5px;font-weight:600}
.stat-row{display:flex;gap:26px;flex-wrap:wrap;margin-top:16px}
.stat b{display:block;font-size:19px;font-family:Georgia,serif}
.stat span{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.7px}
.story-row{display:flex;gap:14px;padding:14px 0;border-top:1px solid var(--line);align-items:flex-start}
.story-row:first-of-type{border-top:0}
.mini{width:56px;height:80px;border-radius:8px;flex:none;object-fit:cover;background:linear-gradient(145deg,#2A1B5E,#7C5CFF)}
.body-text{font-family:Georgia,serif;font-size:16px;line-height:1.85;color:#DEDAF0}
.body-text p{margin:0 0 16px}
.body-text h2,.body-text h3{font-family:Georgia,serif;color:var(--ink);margin:22px 0 10px}
.body-text blockquote{margin:16px 0;padding:10px 18px;border-left:3px solid var(--accent);color:var(--muted);font-style:italic}
.share-bar{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
.foot{margin-top:46px;padding-top:22px;border-top:1px solid var(--line);text-align:center;font-size:12px;color:var(--muted)}
.empty{padding:36px;text-align:center;color:var(--muted);font-size:13.5px}
@media(max-width:620px){h1{font-size:24px}.cover{width:104px;height:150px}.wrap{padding:20px 16px 60px}}
</style>
</head>
<body>
<div class="wrap">
  <div class="top">
    <a class="brand" href="/">Inkwell<span>Read freely</span></a>
    <a class="btn" href="/">Open Inkwell</a>
  </div>
  {{content}}
  <div class="foot">
    Shared from Inkwell · <a href="<?= htmlspecialchars($meta['url']) ?>"><?= htmlspecialchars($meta['url']) ?></a>
  </div>
</div>
<script>
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('[data-copy]'), function (btn) {
    btn.addEventListener('click', function () {
      var value = btn.getAttribute('data-copy');
      var done = function () {
        var old = btn.textContent;
        btn.textContent = 'Link copied';
        setTimeout(function () { btn.textContent = old; }, 1500);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(done).catch(function () { window.prompt('Copy this link', value); });
      } else {
        window.prompt('Copy this link', value);
      }
    });
  });
  var nativeShare = document.querySelector('[data-native-share]');
  if (nativeShare && navigator.share) {
    nativeShare.addEventListener('click', function () {
      navigator.share({ title: nativeShare.getAttribute('data-title'), url: nativeShare.getAttribute('data-url') }).catch(function () {});
    });
  } else if (nativeShare) {
    nativeShare.style.display = 'none';
  }
})();
</script>
</body>
</html>
