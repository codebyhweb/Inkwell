<?php
/** @var string|null $error */
/** @var string $email */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin sign in — Inkwell</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0F1115;--panel:#171A21;--panel2:#1E222B;--line:#2A2F3A;--ink:#E9EDF4;--muted:#8C94A6;--accent:#6C8CFF;--bad:#FF6B6B}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.5;font-size:14px}
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.login-card{width:100%;max-width:390px;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:32px}
h1{font-size:19px;font-weight:700;letter-spacing:-.2px;margin-bottom:3px}
h1 span{color:var(--accent)}
.sub{color:var(--muted);font-size:12px;margin-bottom:22px}
label{display:block;font-size:11px;font-weight:600;color:var(--muted);margin-bottom:5px}
input{width:100%;padding:9px 12px;border:1px solid var(--line);border-radius:8px;font-family:inherit;font-size:13px;color:var(--ink);background:var(--panel2);outline:none}
input:focus{border-color:var(--accent)}
.field{margin-bottom:14px}
button{width:100%;background:var(--accent);color:#fff;padding:10px;border-radius:8px;font-size:13px;font-weight:600;border:none;cursor:pointer;font-family:inherit}
button:hover{opacity:.9}
.flash{padding:10px 13px;border-radius:8px;font-size:12px;margin-bottom:16px;background:rgba(255,107,107,.12);color:var(--bad)}
.hint{margin-top:16px;font-size:10.5px;color:var(--muted);text-align:center;letter-spacing:.3px}
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <h1>Inkwell<span>.</span> Admin</h1>
    <div class="sub">Staff access only.</div>

    <?php if (!empty($error)): ?>
      <div class="flash"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/login">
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

    <div class="hint">Reader and writer accounts cannot sign in here.</div>
  </div>
</div>
</body>
</html>
