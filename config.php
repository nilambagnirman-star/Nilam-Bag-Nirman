<?php
/**
 * NILAM BAG NIRMAN - configuration
 * Edit the values below, then upload. NEVER share this file.
 * (It is blocked from the browser by .htaccess.)
 */

// ---- MySQL (hPanel > Databases > MySQL Databases) ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'u000000000_nilam');
define('DB_USER', 'u000000000_nilam');
define('DB_PASS', 'CHANGE_THIS_PASSWORD');

// ---- SMTP (hPanel > Emails > create a mailbox on your domain) ----
define('SMTP_HOST',   'smtp.hostinger.com');
define('SMTP_PORT',   465);              // 465 = SSL, 587 = TLS
define('SMTP_SECURE', 'ssl');            // 'ssl' or 'tls'
define('SMTP_USER',   'enquiry@yourdomain.com');
define('SMTP_PASS',   'CHANGE_THIS_PASSWORD');

define('MAIL_FROM',      'enquiry@yourdomain.com'); // must be the mailbox above
define('MAIL_FROM_NAME', 'Nilam Bag Nirman Website');
define('MAIL_TO',        'nilambagnirman@gmail.com');

// ---- Google Sheets Webhook (Apps Script Web App URL) ----
define('GOOGLE_SHEET_WEBHOOK_URL', 'https://script.google.com/macros/s/AKfycbz_56GJpN4mbJqEqeivef1cWnT3ivzgIJ-bfVM_nSDvsARp8ZlbC_gBa9TBPgoFJOjx/exec');

// ---- Uploads ----
// Default is inside the site (protected by .htaccess). Best practice on Hostinger:
// use a folder ABOVE public_html, e.g. '/home/u000000000/nilam_uploads'
define('UPLOAD_DIR',   __DIR__ . '/storage/uploads');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB per file
define('MAX_FILES',     5);

// ---- Security / misc ----
define('ADMIN_SESSION_TIMEOUT', 1800);   // seconds of inactivity (30 min)
define('ENQUIRY_LIMIT_PER_HOUR', 10);    // per visitor IP
define('TIMEZONE', 'Asia/Kolkata');
define('APP_DEBUG', false);              // keep false in production
