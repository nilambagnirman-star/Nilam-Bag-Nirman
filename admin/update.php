<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
csrf_check();
$id = (int)($_POST['id'] ?? 0);
$status = (string)($_POST['status'] ?? '');
$back = (string)($_POST['back'] ?? 'index.php');
if (!preg_match('/^(index|view)\.php(\?[A-Za-z0-9_=&%.\-+]*)?$/', $back)) $back = 'index.php';   // no open redirects

if ($id > 0 && in_array($status, ENQUIRY_STATUSES, true)) {
    $u = db()->prepare('UPDATE enquiries SET status = ? WHERE id = ?'); $u->execute([$status, $id]);
    flash("Enquiry #$id marked as $status.");
} else { flash('Invalid request.', 'err'); }
header('Location: ' . $back); exit;
