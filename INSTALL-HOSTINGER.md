# NILAM BAG NIRMAN – PHP + MySQL Backend: Hostinger Installation Guide

Requirements: Hostinger shared/Business/Cloud hosting, **PHP 8.1 or newer**, MySQL, a free SSL certificate.

## What is in this folder
```
index.html              Your website (design unchanged; the enquiry form now posts to the backend)
config.php              Database + SMTP + upload settings (edit this)
database.sql            Creates all tables (import once)
setup-admin.php         One-time page to create the admin login (deletes itself)
api/enquiry.php         Receives the Bulk Quote form, validates, saves to MySQL, sends email
admin/                  Admin dashboard: login.php, index.php, view.php, update.php, delete.php,
                        download.php, logout.php, assets/admin.css, assets/admin.js
includes/               bootstrap.php (DB, sessions, CSRF), uploads.php, mailer.php   [blocked from web]
vendor/phpmailer/       PHPMailer 6.9.3 (SMTP email)                                  [blocked from web]
storage/uploads/        Customer uploads, served ONLY through the admin download page [blocked from web]
.htaccess files         Force HTTPS and block config, SQL, includes and uploads
```

## Step 1 – Create the database
1. hPanel → **Websites → Manage → Databases → MySQL Databases**.
2. Create a database + user + password. Write down the three values (Hostinger adds a prefix such as `u123456789_`).
3. Click **Enter phpMyAdmin** for that database → **Import** → choose `database.sql` → **Go**.
   You should see 4 tables: `enquiries`, `enquiry_files`, `admins`, `login_attempts`.

## Step 2 – Create the sender mailbox (SMTP)
1. hPanel → **Emails → Email Accounts** → create e.g. `enquiry@yourdomain.com` with a strong password.
2. SMTP details used by the site: host `smtp.hostinger.com`, port `465`, encryption `SSL`
   (alternative: port `587` with `tls`).
3. Enquiries are delivered to **nilambagnirman@gmail.com** (already set in `config.php`).

## Step 3 – Edit `config.php`
Fill in: `DB_NAME`, `DB_USER`, `DB_PASS`, `SMTP_USER`, `SMTP_PASS`, `MAIL_FROM` (same mailbox as `SMTP_USER`).
Leave `APP_DEBUG` as `false`.

## Step 4 – Upload
1. hPanel → **File Manager → public_html**. Upload the whole project (zip it, upload, **Extract**).
   Files such as `index.html`, `config.php` and the `admin/` folder must sit directly inside `public_html`.
2. **Advanced → PHP Configuration**: choose PHP 8.1+ and set
   `upload_max_filesize = 8M` and `post_max_size = 32M` (5 files × 5 MB).
3. **Security → SSL**: install the free SSL and enable **Force HTTPS**.

## Step 5 – Create your admin login
1. Open `https://yourdomain.com/setup-admin.php`.
2. Choose a username and a strong password (12+ characters). The password is stored hashed.
3. The file deletes itself. In File Manager confirm `setup-admin.php` is gone (delete it if not).
4. Sign in at `https://yourdomain.com/admin/login.php`.
5. Delete `database.sql` from the server after importing (it is also blocked from the web).

## Step 6 – Test
1. Submit the Bulk Quote form on the website with a logo (JPG/PNG/WEBP) and a PDF.
2. You should see the green success message, an email in nilambagnirman@gmail.com (check Spam the first time),
   and the enquiry in the admin dashboard with downloadable files.
3. In the dashboard test: search, filter, status change, delete (with confirmation), logout.

## Recommended: keep uploads outside the website folder
Create a folder next to `public_html`, e.g. `/home/u123456789/nilam_uploads`, and set in `config.php`:
`define('UPLOAD_DIR', '/home/u123456789/nilam_uploads');`
Files then cannot be reached by URL at all; only the admin download page can read them.

## Security features included
- Passwords hashed with `password_hash()`; automatic rehash when PHP defaults improve.
- 100% prepared SQL statements (PDO, native prepares).
- Sessions: HttpOnly + Secure + SameSite=Strict cookie, strict mode, ID regenerated on login, 30-minute idle timeout,
  user-agent binding, CSRF token on every admin action (status, delete, logout).
- Login throttling: 6 failed attempts per IP/username locks sign-in for 15 minutes.
- Uploads: server-side check of extension **and** real content type, image/PDF validation, 5 MB limit, 5 files max,
  random file names, stored outside public URLs, served only to a logged-in admin as downloads
  (images may preview inline in the admin only).
- Public form: honeypot field + 10 enquiries/hour per IP, all input validated and length-limited.
- All output HTML-escaped. Secrets (database, SMTP) exist only in `config.php` and are never sent to the browser.

## Troubleshooting
| Problem | Fix |
|---|---|
| Form says "could not submit" | Check DB values in `config.php`; confirm `database.sql` was imported; read the error log in hPanel → Advanced → Error Logs. |
| Enquiry saved but no email | Dashboard shows "Notification email: NOT sent". Re-check `SMTP_USER/SMTP_PASS`, `MAIL_FROM` = the same mailbox, port/encryption pair (465+ssl or 587+tls). Check Spam. |
| "files too large" | Raise `upload_max_filesize` / `post_max_size` (Step 4). |
| Blank page / 500 | Set `APP_DEBUG` to `true` briefly, reload, read the message, then set it back to `false`. |
| Locked out of admin | Wait 15 minutes, or run `DELETE FROM login_attempts;` in phpMyAdmin. |
| Forgot admin password | In phpMyAdmin run `DELETE FROM admins;`, then upload `setup-admin.php` again and create a new admin. |

## Backups
Export the database from phpMyAdmin monthly and download the uploads folder. Hostinger's backup tool also covers both.
