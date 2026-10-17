# Deployment (cPanel shared hosting)

Deploy to a **staging** subdomain first (for example `staging.smartvisionacademy.com`). Production goes live only after written UAT approval from Smart Vision Academy.

## Requirements

- PHP 8.3 with `pdo_mysql`, `mbstring`, `gd`, `zip`, `xml`, `fileinfo`, `openssl`, `intl`
- MySQL 8 or MariaDB 10.4+, database collation `utf8mb4_unicode_ci`
- SSL certificate (AutoSSL) on the domain
- One cron job (below)

All accounts (domain, hosting, cPanel, database, email, Search Console, Analytics) must be owned by Smart Vision Academy.

## First deploy

1. Create the MySQL database and user in cPanel, grant ALL PRIVILEGES, then set the password again (cPanel sometimes keeps the first one wrong).
2. Zip the project with forward-slash paths (Git Bash `zip` or PHP ZipArchive, never PowerShell). Exclude `.env`, `node_modules`, `storage/logs/*`, `tests`.
3. Upload and extract to `~/smartvision` (outside `public_html`).
4. Copy the contents of `public/` into `public_html/`, and edit `public_html/index.php` so the paths point to `../smartvision/vendor/autoload.php` and `../smartvision/bootstrap/app.php`. Add `$app->usePublicPath(__DIR__);` so uploads land in `public_html/uploads`.
5. Create `.env` from `.env.example`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://smartvisionacademy.com`
   - `DB_*` values
   - `MAIL_MAILER=smtp`, `MAIL_HOST=mail.smartvisionacademy.com`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps`, `MAIL_USERNAME=info@smartvisionacademy.com`, `MAIL_PASSWORD=...`
   - `SESSION_SECURE_COOKIE=true`
   - `SEED_ADMIN_PASSWORD` (strong, then remove the line after seeding)
6. Run (SSH, or a one-time PHP runner if SSH is disabled):
   ```bash
   mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs storage/app/private storage/app/backups
   php artisan key:generate --force
   php artisan migrate --force
   php artisan db:seed --force          # staging only, or a cut-down production seed
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
7. Cron (cPanel > Cron Jobs, every minute):
   ```
   * * * * * /usr/local/bin/php /home/USER/smartvision/artisan schedule:run >> /dev/null 2>&1
   ```
   This runs daily backups (02:30), weekly full backups (Friday 03:00), hourly access expiry and auto-submission of abandoned exam attempts.
8. Verify every main route returns 200 (`/`, `/coaching`, `/publications`, `/tests`, `/free-resources`, `/notices`, `/contact`, `/admin/login`, `/sitemap.xml`, `/robots.txt`, `/api/v1/home`).
9. In Admin > Site settings > Email routing, send a test email. Check SPF, DKIM and DMARC in cPanel > Email Deliverability.
10. Log in as Super Admin, change the password, turn on two-step verification, and create real staff accounts.

## Updates

Upload only the changed files, then:

```bash
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:clear
```

If the host uses OPcache and serves old code, clear it (`opcache_reset()` from a one-time runner) before re-caching routes.

## Security checklist

- `APP_DEBUG=false` on production
- `storage/app/private` and `storage/app/backups` are outside the web root
- `public/uploads/.htaccess` blocks script execution in uploads
- Strict Content-Security-Policy and security headers are sent by `App\Http\Middleware\SecurityHeaders`
- Login rate limiting is on for staff, students and the API
