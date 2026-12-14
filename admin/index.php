<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();

$q      = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$status = in_array($_GET['status'] ?? '', ENQUIRY_STATUSES, true) ? $_GET['status'] : '';
$cat    = mb_substr(trim((string)($_GET['category'] ?? '')), 0, 100);
$from   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['from'] ?? '')) ? $_GET['from'] : '';
$to     = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['to'] ?? '')) ? $_GET['to'] : '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = 20;

$where = []; $args = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(name LIKE ? OR company LIKE ? OR email LIKE ? OR phone LIKE ? OR product LIKE ? OR category LIKE ? OR message LIKE ? OR id = ?)';
    array_push($args, $like, $like, $like, $like, $like, $like, $like, ctype_digit($q) ? (int)$q : 0);
}
if ($status !== '') { $where[] = 'status = ?'; $args[] = $status; }
if ($cat !== '')    { $where[] = 'category = ?'; $args[] = $cat; }
if ($from !== '')   { $where[] = 'created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if ($to !== '')     { $where[] = 'created_at <= ?'; $args[] = $to . ' 23:59:59'; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$c = $pdo->prepare("SELECT COUNT(*) FROM enquiries $w"); $c->execute($args);
$total = (int)$c->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$off = ($page - 1) * $per;

$st = $pdo->prepare("SELECT e.*, (SELECT COUNT(*) FROM enquiry_files f WHERE f.enquiry_id = e.id) AS files FROM enquiries e $w ORDER BY created_at DESC, id DESC LIMIT $per OFFSET $off");
$st->execute($args);
$rows = $st->fetchAll();

$counts = array_fill_keys(ENQUIRY_STATUSES, 0);
foreach ($pdo->query('SELECT status, COUNT(*) n FROM enquiries GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
$cats = $pdo->query("SELECT DISTINCT category FROM enquiries ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

function qs(array $over = []): string {
    $p = array_merge($_GET, $over);
    return '?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null));
}
admin_head('Enquiries');
?>
<h1>Customer enquiries</h1>
<div class="cards">
  <a class="card <?= $status === '' ? 'on' : '' ?>" href="index.php"><b><?= array_sum($counts) ?></b><span>All</span></a>
  <?php foreach (ENQUIRY_STATUSES as $s): ?>
    <a class="card <?= status_class($s) ?> <?= $status === $s ? 'on' : '' ?>" href="index.php?status=<?= urlencode($s) ?>"><b><?= $counts[$s] ?></b><span><?= e($s) ?></span></a>
  <?php endforeach; ?>
</div>

<form class="filters" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, company, email, phone, product, ID...">
  <select name="status"><option value="">All statuses</option>
    <?php foreach (ENQUIRY_STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
  <select name="category"><option value="">All categories</option>
    <?php foreach ($cats as $k): ?><option <?= $cat === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select>
  <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn sm" type="submit">Filter</button>
  <a class="btn ghost sm" href="index.php">Reset</a>
</form>

<p class="muted"><?= $total ?> enquir<?= $total === 1 ? 'y' : 'ies' ?> found</p>
<div class="table-wrap">
<table>
  <thead><tr><th>ID</th><th>Received</th><th>Customer</th><th>Product</th><th>Qty</th><th>Files</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td>#<?= (int)$r['id'] ?></td>
      <td><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td>
      <td><b><?= e($r['name']) ?></b><br><span class="muted"><?= e($r['company']) ?></span><br><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
      <td><?= e($r['category']) ?><br><span class="muted"><?= e($r['product']) ?></span></td>
      <td><?= number_format((int)$r['quantity']) ?></td>
      <td><?= (int)$r['files'] ?: '-' ?></td>
      <td>
        <form method="post" action="update.php"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="index.php<?= e(qs()) ?>">
          <select name="status" data-autosubmit class="pill <?= status_class($r['status']) ?>" aria-label="Status">
            <?php foreach (ENQUIRY_STATUSES as $s): ?><option <?= $r['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
          </select>
        </form>
      </td>
      <td class="acts">
        <a class="btn sm" href="view.php?id=<?= (int)$r['id'] ?>">View</a>
        <form method="post" action="delete.php" data-confirm="Delete enquiry #<?= (int)$r['id'] ?> and its uploaded files permanently?"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn danger sm" type="submit">Delete</button></form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="empty">No enquiries match your search.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>

<?php if ($pages > 1): ?>
<nav class="pager"><?php
  if ($page > 1) echo '<a href="' . e(qs(['page' => $page - 1])) . '">&larr; Prev</a>';
  echo '<span>Page ' . $page . ' of ' . $pages . '</span>';
  if ($page < $pages) echo '<a href="' . e(qs(['page' => $page + 1])) . '">Next &rarr;</a>';
?></nav>
<?php endif; admin_foot(); ?>
