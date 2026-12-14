<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
admin_headers();
start_secure_session();
if (!empty($_SESSION['admin_id'])) { header('Location: index.php'); exit; }

const MAX_FAILS = 6; const LOCK_MINUTES = 15;
$error = '';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = mb_substr(trim((string)($_POST['username'] ?? '')), 0, 50);
    $pass = (string)($_POST['password'] ?? '');
    $ip = client_ip();

    $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
    $q = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE (ip_address = ? OR username = ?) AND attempted_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)');
    $q->execute([$ip, $user]);

    if ((int)$q->fetchColumn() >= MAX_FAILS) {
        $error = 'Too many failed attempts. Please try again in ' . LOCK_MINUTES . ' minutes.';
    } else {
        $s = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
        $s->execute([$user]);
        $row = $s->fetch();
        // Always run a hash check so response time does not reveal whether the username exists
        $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltexampleOnlyAbCdEfGhIjKlMnOpQrStUv';
        $valid = password_verify($pass, $hash) && $row;

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_user'] = $row['username'];
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            $pdo->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?')->execute([$row['id']]);
            $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? OR username = ?')->execute([$ip, $user]);
            header('Location: index.php'); exit;
        }
        $pdo->prepare('INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)')->execute([$ip, $user]);
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Admin Login | Nilam Bag Nirman</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="assets/admin.css">
</head><body class="login-page">
<form class="login-card" method="post" autocomplete="off">
  <div class="brand big">NILAM <b>BAG</b> NIRMAN</div>
  <h1>Admin login</h1>
  <?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Username<input name="username" required maxlength="50" autofocus autocomplete="username"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn" type="submit">Sign in</button>
  <a class="back" href="../index.html">&larr; Back to website</a>
</form>
</body></html>
