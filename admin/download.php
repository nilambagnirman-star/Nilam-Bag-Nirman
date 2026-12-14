<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare('SELECT * FROM enquiry_files WHERE id = ?'); $s->execute([$id]);
$f = $s->fetch();
$base = realpath(UPLOAD_DIR);
$path = $f ? realpath(upload_path($f['stored_name'])) : false;
if (!$f || !$base || !$path || strpos($path, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404); exit('File not found.');
}
$inline = !empty($_GET['inline']) && strncmp($f['mime_type'], 'image/', 6) === 0;   // only images may display inline
$safe = preg_replace('/[^A-Za-z0-9._ -]/', '_', $f['original_name']);
header('Content-Type: ' . $f['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, no-store');
readfile($path);
