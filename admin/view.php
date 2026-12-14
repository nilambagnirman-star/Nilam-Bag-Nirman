<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM enquiries WHERE id = ?'); $s->execute([$id]);
$r = $s->fetch();
if (!$r) { http_response_code(404); flash('Enquiry not found.', 'err'); header('Location: index.php'); exit; }
$f = $pdo->prepare('SELECT * FROM enquiry_files WHERE enquiry_id = ? ORDER BY id'); $f->execute([$id]);
$files = $f->fetchAll();

admin_head('Enquiry #' . $id);
$rowsOut = [
    'Name' => $r['name'], 'Company' => $r['company'], 'Business email' => $r['email'], 'Phone' => $r['phone'],
    'Product category' => $r['category'], 'Product' => $r['product'] ?: '-', 'Quantity' => number_format((int)$r['quantity']),
    'Expected delivery' => $r['expected_delivery'] ? date('d M Y', strtotime($r['expected_delivery'])) : '-',
    'Received' => date('d M Y, h:i A', strtotime($r['created_at'])), 'Last updated' => date('d M Y, h:i A', strtotime($r['updated_at'])),
    'Notification email' => $r['email_sent'] ? 'Sent' : 'NOT sent (check SMTP settings)', 'IP address' => $r['ip_address'],
];
?>
<p><a href="index.php">&larr; All enquiries</a></p>
<h1>Enquiry #<?= $id ?> <span class="pill <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span></h1>

<div class="grid2">
  <section class="panel">
    <h2>Customer details</h2>
    <dl>
      <?php foreach ($rowsOut as $k => $v): ?><dt><?= e($k) ?></dt><dd>
        <?php if ($k === 'Business email'): ?><a href="mailto:<?= e($v) ?>"><?= e($v) ?></a>
        <?php elseif ($k === 'Phone'): ?><a href="tel:<?= e($v) ?>"><?= e($v) ?></a>
        <?php else: echo e($v); endif; ?></dd><?php endforeach; ?>
      <dt>Customization requirements</dt><dd class="pre"><?= e($r['message'] ?: '-') ?></dd>
    </dl>
  </section>

  <div>
    <section class="panel">
      <h2>Update status</h2>
      <form method="post" action="update.php" class="inline"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="view.php?id=<?= $id ?>">
        <select name="status"><?php foreach (ENQUIRY_STATUSES as $st): ?><option <?= $r['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select>
        <button class="btn" type="submit">Save status</button>
      </form>
    </section>

    <section class="panel">
      <h2>Uploaded files (<?= count($files) ?>)</h2>
      <?php if (!$files): ?><p class="muted">No files uploaded.</p><?php endif; ?>
      <ul class="files">
      <?php foreach ($files as $fl): $img = strncmp($fl['mime_type'], 'image/', 6) === 0; ?>
        <li>
          <?php if ($img): ?><a href="download.php?id=<?= (int)$fl['id'] ?>&amp;inline=1" target="_blank" rel="noopener"><img src="download.php?id=<?= (int)$fl['id'] ?>&amp;inline=1" alt="<?= e($fl['original_name']) ?>"></a>
          <?php else: ?><div class="pdf">PDF</div><?php endif; ?>
          <div><b><?= e($fl['original_name']) ?></b><br><span class="muted"><?= e(format_bytes((int)$fl['file_size'])) ?></span><br>
          <a class="btn sm" href="download.php?id=<?= (int)$fl['id'] ?>">Download</a></div>
        </li>
      <?php endforeach; ?>
      </ul>
    </section>

    <section class="panel danger-zone">
      <h2>Delete enquiry</h2>
      <form method="post" action="delete.php" data-confirm="Delete enquiry #<?= $id ?> and its uploaded files permanently?"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>"><button class="btn danger" type="submit">Delete permanently</button></form>
    </section>
  </div>
</div>
<?php admin_foot(); ?>
