<?php
/** @var string $permission */
?>
<div class="top">
  <div>
    <h1>Not permitted</h1>
    <div class="sub">Your admin role does not include this action.</div>
  </div>
</div>

<div class="card">
  <h2>Permission required</h2>
  <p class="muted" style="font-size:13px;line-height:1.7">
    This area needs <strong class="mono"><?= htmlspecialchars($permission) ?></strong>.
    Ask a super admin to grant it from Users → Roles.
  </p>
  <div class="actions" style="margin-top:14px">
    <a class="btn" href="/admin">Back to dashboard</a>
  </div>
</div>
