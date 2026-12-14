<?php
/**
 * ONE-TIME admin account creator. Works only while the admins table is empty.
 * It deletes itself after success. If it can't, DELETE THIS FILE MANUALLY.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
admin_headers();
start_secure_session();
$pdo = db();
$exists = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
$msg = ''; $done = false;

if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = trim((string)($_POST['username'] ?? ''));
    $p = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{4,50}$/', $u))      $msg = 'Username: 4-50 letters, numbers, dot, dash or underscore.';
    elseif (strlen($p) < 12)                              $msg = 'Password must be at least 12 characters.';
    elseif ($p !== (string)($_POST['password2'] ?? ''))   $msg = 'Passwords do not match.';
    else {
        $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
        $done = true; $exists = true;
        @unlink(__FILE__);
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Create admin</title>
<link rel="stylesheet" href="admin/assets/admin.css"></head><body class="login-page">
<div class="login-card">
<div class="brand big">NILAM <b>BAG</b> NIRMAN</div>
<?php if ($done): ?>
  <h1>Admin created</h1>
  <div class="flash">Done. This setup file has been removed. If you can still see it in File Manager, delete <b>setup-admin.php</b> now.</div>
  <a class="btn" href="admin/login.php">Go to login</a>
<?php elseif ($exists): ?>
  <h1>Setup already completed</h1>
  <div class="flash err">An admin account already exists. Delete <b>setup-admin.php</b> from the server.</div>
<?php else: ?>
  <h1>Create admin account</h1>
  <?php if ($msg): ?><div class="flash err"><?= e($msg) ?></div><?php endif; ?>
  <form method="post" class="plain"><?= csrf_field() ?>
    <label>Username<input name="username" required minlength="4" maxlength="50" autocomplete="off"></label>
    <label>Password (min 12 characters)<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
    <label>Confirm password<input type="password" name="password2" required minlength="12" autocomplete="new-password"></label>
    <button class="btn" type="submit">Create admin</button>
  </form>
<?php endif; ?>
</div></body></html>
