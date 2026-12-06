<?php
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign in — Readora Writer Studio</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Lora:wght@600&display=swap" rel="stylesheet">
<style>
:root{--bg:#F7F3EE;--card:#FFFFFF;--ink:#2A211B;--muted:#8A7A6B;--line:#E8DED3;--purple:#6F4E37;--accent:#B08968;--danger:#B3261E}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.55}
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.login-card{width:100%;max-width:400px;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:34px}
h1{font-family:Lora,serif;font-size:24px;margin-bottom:4px}
.sub{color:var(--muted);font-size:13px;margin-bottom:24px}
label{display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px}
input{width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:10px;font-family:inherit;font-size:14px;outline:none;background:#fff;color:var(--ink)}
input:focus{border-color:var(--accent)}
.field{margin-bottom:16px}
button{width:100%;background:var(--purple);color:#fff;padding:12px;border-radius:10px;font-size:14px;font-weight:600;border:none;cursor:pointer;font-family:inherit}
button:hover{opacity:.92}
.flash{padding:11px 15px;border-radius:10px;font-size:13px;margin-bottom:18px;background:#FBEAE8;color:var(--danger)}
.hint{margin-top:18px;font-size:11px;color:var(--muted);text-align:center}
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <h1>Writer Studio</h1>
    <div class="sub">Sign in to manage your stories.</div>

    <?php if (!empty($error)): ?>
      <div class="flash"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/studio/login">
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
      </div>
      <button type="submit">Sign in</button>
    </form>

    <div class="hint">Reader accounts cannot sign in here.</div>
  </div>
</div>
</body>
</html>
