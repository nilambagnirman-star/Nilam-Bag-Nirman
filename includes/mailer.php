<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';

/** Sends the enquiry notification via SMTP. Returns true on success. Never throws. */
function send_enquiry_mail(int $id, array $d, array $files): bool {
    try {
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host       = SMTP_HOST;
        $m->SMTPAuth   = true;
        $m->Username   = SMTP_USER;
        $m->Password   = SMTP_PASS;
        $m->SMTPSecure = SMTP_SECURE === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $m->Port       = SMTP_PORT;
        $m->Timeout    = 15;
        $m->CharSet    = 'UTF-8';

        $m->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $m->addAddress(MAIL_TO);
        $m->addReplyTo($d['email'], $d['name']);
        $m->Subject = "New Bulk Enquiry #$id - " . preg_replace('/[\r\n]+/', ' ', $d['company']);

        $rows = [
            'Enquiry ID' => '#' . $id, 'Name' => $d['name'], 'Company' => $d['company'],
            'Email' => $d['email'], 'Phone' => $d['phone'], 'Product category' => $d['category'],
            'Product' => $d['product'] ?: '-', 'Quantity' => number_format((int)$d['quantity']),
            'Expected delivery' => $d['expected_delivery'] ?: '-',
            'Message' => $d['message'] ?: '-',
            'Files' => $files ? implode(', ', array_column($files, 'original_name')) : 'None',
        ];
        $html = '<div style="font-family:Arial,sans-serif;max-width:640px"><h2 style="color:#111D30">New bulk quote enquiry</h2><table cellpadding="8" style="border-collapse:collapse;width:100%">';
        $text = "New bulk quote enquiry\n\n";
        foreach ($rows as $k => $v) {
            $html .= '<tr><td style="border-bottom:1px solid #e1e5ea;background:#f4f6f8;width:170px"><b>' . e($k) . '</b></td><td style="border-bottom:1px solid #e1e5ea">' . nl2br(e($v)) . '</td></tr>';
            $text .= "$k: $v\n";
        }
        $html .= '</table><p style="color:#5b667a;font-size:13px">Reply to this email to respond to the customer. Manage enquiries in the admin dashboard.</p></div>';
        $m->isHTML(true); $m->Body = $html; $m->AltBody = $text;

        $total = 0;
        foreach ($files as $f) {                                  // attach uploads (max ~20 MB total)
            $p = upload_path($f['stored_name']);
            if (is_file($p) && ($total += (int)$f['file_size']) <= 20 * 1048576) {
                $m->addAttachment($p, $f['original_name']);
            }
        }
        return $m->send();
    } catch (MailException | Throwable $ex) {
        error_log('[NBN mail] ' . $ex->getMessage());
        return false;
    }
}
