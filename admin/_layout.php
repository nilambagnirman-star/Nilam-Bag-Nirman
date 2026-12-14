<?php
function admin_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> | Nilam Bag Nirman Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="assets/admin.css">
</head><body>
<header class="top"><div class="wrap bar">
  <a class="brand" href="index.php">NILAM <b>BAG</b> NIRMAN <span>Admin</span></a>
  <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn ghost sm" type="submit">Logout</button></form>
</div></header>
<main class="wrap">
<?php $f = take_flash(); if ($f): ?><div class="flash <?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></div><?php endif;
}
function admin_foot(): void { ?>
</main><script src="assets/admin.js" defer></script></body></html>
<?php }
function status_class(string $s): string { return 'st-' . strtolower(str_replace(' ', '-', $s)); }
