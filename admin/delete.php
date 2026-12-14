<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
csrf_check();
$id = (int)($_POST['id'] ?? 0);
$pdo = db();
$f = $pdo->prepare('SELECT stored_name FROM enquiry_files WHERE enquiry_id = ?'); $f->execute([$id]);
$names = $f->fetchAll(PDO::FETCH_COLUMN);
$d = $pdo->prepare('DELETE FROM enquiries WHERE id = ?'); $d->execute([$id]);   // files rows cascade
if ($d->rowCount()) {
    foreach ($names as $n) { $p = upload_path($n); if (is_file($p)) @unlink($p); }
    flash("Enquiry #$id deleted.");
} else { flash('Enquiry not found.', 'err'); }
header('Location: index.php'); exit;
