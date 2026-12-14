<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/uploads.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function reply(bool $ok, string $msg, int $code = 200, array $extra = []): never {
    http_response_code($code);
    echo json_encode(['success' => $ok, 'message' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

function send_to_google_sheet(array $payload): void {
    $url = defined('GOOGLE_SHEET_WEBHOOK_URL') ? trim((string)GOOGLE_SHEET_WEBHOOK_URL) : '';
    if ($url === '') return;

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($body === false) return;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 8,
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false || $code >= 400) {
            error_log('[NBN Google Sheet] cURL error (' . $code . '): ' . $err);
        }
        return;
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $body,
            'timeout' => 8,
            'follow_location' => 1,
        ],
    ]);
    if (@file_get_contents($url, false, $ctx) === false) {
        error_log('[NBN Google Sheet] HTTP request failed.');
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') reply(false, 'Invalid request.', 405);
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    reply(false, 'The files you selected are too large. Please upload smaller files.', 413);
}
if (trim((string)($_POST['website'] ?? '')) !== '') reply(true, 'Thank you.');   // honeypot: pretend success to bots

$in = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
$d = [
    'name' => $in('name', 100), 'company' => $in('company', 150), 'email' => $in('email', 150),
    'phone' => $in('mobile', 25), 'category' => $in('cat', 100), 'product' => $in('prod', 150),
    'quantity' => (int)($_POST['qty'] ?? 0), 'expected_delivery' => $in('date', 10),
    'message' => $in('req', 3000),
];

$err = [];
if (mb_strlen($d['name']) < 2)                         $err[] = 'Please enter your full name.';
if (mb_strlen($d['company']) < 2)                      $err[] = 'Please enter your company name.';
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL))   $err[] = 'Please enter a valid business email.';
if (!preg_match('/^[+()\d][\d\s\-().+]{6,24}$/', $d['phone'])) $err[] = 'Please enter a valid mobile number.';
if ($d['category'] === '')                             $err[] = 'Please select a product category.';
if ($d['quantity'] < 1 || $d['quantity'] > 10000000)   $err[] = 'Please enter a valid quantity.';
if ($d['expected_delivery'] !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $d['expected_delivery']);
    if (!$dt || $dt->format('Y-m-d') !== $d['expected_delivery']) $err[] = 'Please enter a valid delivery date.';
} else { $d['expected_delivery'] = null; }

$uploads = collect_uploads('files');
if (count($uploads) > MAX_FILES) $err[] = 'You can upload up to ' . MAX_FILES . ' files.';
$checked = [];
if (!$err) {
    try { foreach ($uploads as $u) $checked[] = array_merge([$u], validate_upload($u)); }
    catch (RuntimeException $x) { $err[] = $x->getMessage(); }
}
if ($err) reply(false, $err[0], 422);

try {
    $pdo = db();
    $c = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $c->execute([client_ip()]);
    if ((int)$c->fetchColumn() >= ENQUIRY_LIMIT_PER_HOUR) reply(false, 'Too many enquiries from your connection. Please try again later or call us.', 429);

    $dir = rtrim(UPLOAD_DIR, '/\\');
    if ($checked && !is_dir($dir) && !mkdir($dir, 0750, true)) throw new RuntimeException('Upload folder is not writable.');

    $moved = []; $saved = [];
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO enquiries (name, company, email, phone, category, product, quantity, expected_delivery, message, ip_address, user_agent)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$d['name'], $d['company'], $d['email'], $d['phone'], $d['category'], $d['product'], $d['quantity'],
                       $d['expected_delivery'], $d['message'], client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]);
        $id = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO enquiry_files (enquiry_id, original_name, stored_name, mime_type, file_size) VALUES (?,?,?,?,?)');
        foreach ($checked as [$u, $ext, $mime]) {
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;               // 32 hex + dot + ext
            if (!move_uploaded_file($u['tmp_name'], upload_path($stored))) throw new RuntimeException('Could not store file.');
            @chmod(upload_path($stored), 0640);
            $moved[] = $stored;
            $orig = clean_filename($u['name']);
            $ins->execute([$id, $orig, $stored, $mime, $u['size']]);
            $saved[] = ['original_name' => $orig, 'stored_name' => $stored, 'file_size' => $u['size']];
        }
        $pdo->commit();
    } catch (Throwable $x) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($moved as $s) @unlink(upload_path($s));
        throw $x;
    }

    $sent = send_enquiry_mail($id, $d, $saved);                             // enquiry is already safely stored
    $pdo->prepare('UPDATE enquiries SET email_sent = ? WHERE id = ?')->execute([$sent ? 1 : 0, $id]);

    $attachmentNames = array_map(fn($f) => $f['original_name'], $saved);
    send_to_google_sheet([
        'timestamp' => date('Y-m-d H:i:s'),
        'enquiry_id' => 'NBN-' . $id,
        'name' => $d['name'],
        'company' => $d['company'],
        'email' => $d['email'],
        'mobile' => $d['phone'],
        'category' => $d['category'],
        'product' => $d['product'] !== '' ? $d['product'] : 'Any / Not specified',
        'quantity' => $d['quantity'],
        'expected_delivery' => $d['expected_delivery'] ?? 'Not specified',
        'requirements' => $d['message'],
        'attachments' => $attachmentNames ? implode(', ', $attachmentNames) : 'None',
        'source' => 'hostinger',
    ]);

    reply(true, 'Thank you, ' . $d['name'] . '. Our sales team will reply to your business email with a quotation.', 200, ['id' => $id]);
} catch (Throwable $x) {
    error_log('[NBN enquiry] ' . $x->getMessage());
    reply(false, 'Sorry, we could not submit your enquiry right now. Please try again or call +91 93410 70278.', 500);
}
