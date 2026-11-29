# Growmarr Media

A responsive digital agency website with a PHP 8.1+ public site, PDO/SQLite persistence (zero-config, file-based), a password-protected content dashboard, secure portfolio image uploads, and optional Gmail SMTP notifications.

## Requirements

- PHP 8.1 or newer with the PDO SQLite (`pdo_sqlite`) and Fileinfo extensions
  (Debian/Ubuntu/Kali: `sudo apt install php-sqlite3`; macOS Homebrew PHP includes it)
- Composer (needed for PHPMailer email notifications)
- A web server whose document root is `public/`

No Node.js, build step, or frontend framework is required. Google Fonts are loaded from Google Fonts; the page remains usable with system fonts if that service is unavailable.

## Local setup

Run commands from the project directory.

1. Check PHP and the SQLite driver are available:

   ```sh
   php -v
   php -m | grep -i pdo_sqlite
   ```

2. Install PHP dependencies (optional). Composer is only needed for email delivery; the contact form still stores inquiries when SMTP or PHPMailer is unavailable.

   ```sh
   composer install
   ```

3. Create your local environment file and edit it. Do not commit `.env`.

   ```sh
   cp .env.example .env
   ```

   `.env.example` contains non-secret defaults. `APP_URL` should match the local URL below; set it to your real HTTPS site URL when deploying.

4. The database needs no setup. On the first request (or first CLI command) the app creates the SQLite file at `DB_PATH` (default `storage/growmarr.sqlite`), applies the migrations in `database/migrations/`, and seeds the four services and the labelled sample concepts. The `storage/` directory must be writable by PHP. The last applied migration is tracked with `PRAGMA user_version`, so each migration runs once and seed rows you delete will not come back. To change the schema later, add `database/migrations/003_description.sql`; it is applied automatically on the next request.

   To start over with a fresh database, stop the server and delete `storage/growmarr.sqlite*`.

5. Inspect the data any time with the `sqlite3` CLI (optional):

   ```sh
   sqlite3 storage/growmarr.sqlite '.tables'
   ```

6. Set `ADMIN_EMAIL` in `.env`, then create the first admin from the terminal. The script generates a cryptographically random password, hashes it with `password_hash()`, stores the hash, and prints the generated password once. Save it in your password manager; it is not emailed and Gmail is not used for admin authentication. If the configured account already exists, no password is generated unless `--reset` is explicitly supplied.

   ```sh
   php bin/create-admin.php
   ```

   To reset the configured admin password after losing access, run this locally from the project directory. It updates only the account matching `ADMIN_EMAIL` and prints the new generated password once:

   ```sh
   php bin/create-admin.php --reset
   ```

7. Start PHP's built-in server with the public folder as its document root:

   ```sh
   php -S 127.0.0.1:8000 -t public
   ```

   Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser. The admin login is at [http://127.0.0.1:8000/admin/login.php](http://127.0.0.1:8000/admin/login.php).

8. Test the contact form by submitting a message on the website, then sign in to the dashboard. The submission should appear under **Inquiries** even when SMTP is not configured. Update its status from the dashboard.

9. To test Gmail delivery, first enable 2-Step Verification on the Google account and create a Google App Password yourself. Put that App Password in `SMTP_PASSWORD` in your local `.env`; never use your regular Gmail password. Keep SMTP optional in development. Submit another inquiry and check the inbox for `growmarr17@gmail.com`. If email isn't configured or delivery fails, the inquiry is still saved and the form explains that the email alert was unavailable.

10. Stop the local PHP server with `Ctrl-C` when finished.

## Admin dashboard

The admin can:

- Review inquiries, mark them new, contacted, qualified, or closed, and delete them.
- Add, edit, hide, publish, and delete services and portfolio entries.
- Upload JPG, PNG, or WebP project artwork (4 MB maximum).
- Add, edit, publish, unpublish, and delete genuine testimonials.
- Change your password from the signed-in dashboard using your current password. If you cannot sign in, use the local CLI reset command above; no email or Gmail login is required.

Only publish testimonials shared by real clients with permission. Portfolio examples installed by the SQL seed are labelled **Sample concept** on the public site; edit or remove those before presenting them as client work.

## Deploying to Vercel (with Turso)

Vercel runs PHP as serverless functions, using the community [`vercel-php`](https://github.com/vercel-community/php) runtime, and its filesystem isn't kept between requests. So on Vercel:

- **The database is [Turso](https://turso.tech)**, hosted SQLite reached over HTTPS. It's used when `TURSO_DATABASE_URL` is set. Migrations run automatically on first request, as they do locally.
- **Sessions are stored in the database**, so logins work no matter which function instance serves a request.
- **Portfolio images are stored in the database** and served by `/image.php` with year-long CDN caching. The upload limit is **4 MB**, because Vercel rejects request bodies over 4.5 MB.
- `vercel.json` routes every request to `api/index.php`. It serves `public/assets` and runs only the whitelisted pages in `public/`; everything else returns 404.

### 1. Create the Turso database

```sh
curl -sSfL https://get.tur.so/install.sh | bash      # install the Turso CLI
turso auth signup                                     # or: turso auth login
turso db create growmarr --location bom               # pick the region closest to Vercel's (bom1 = Mumbai)
turso db show growmarr --url                          # -> TURSO_DATABASE_URL (libsql://...)
turso db tokens create growmarr                       # -> TURSO_AUTH_TOKEN
```

### 2. Create the admin (run from your computer)

```sh
TURSO_DATABASE_URL='libsql://growmarr-<you>.turso.io' TURSO_AUTH_TOKEN='<token>' \
ADMIN_EMAIL='growmarr17@gmail.com' php bin/create-admin.php
```

This creates the tables, seeds the content, and prints the admin password once.

### 3. Deploy

```sh
npm i -g vercel
vercel login
vercel link                       # create/link the project (Framework preset: Other)
vercel env add APP_ENV production            # value: production
vercel env add APP_URL production            # value: https://<your-project>.vercel.app (or your domain)
vercel env add TURSO_DATABASE_URL production
vercel env add TURSO_AUTH_TOKEN production
vercel env add SMTP_PASSWORD production      # optional: Gmail App Password for inquiry emails
vercel --prod
```

Also set `ADMIN_EMAIL`, `SMTP_USERNAME` and the other `SMTP_*` values if they differ from the defaults in `.env.example`. In **Project → Settings → Functions**, set the function region to match the Turso location, for example `bom1` for `--location bom`, to keep queries fast. Composer dependencies install automatically during the build; `.vercelignore` keeps `.env`, `vendor/` and `storage/` out of the upload.

### 4. Verify

- `https://<your-project>.vercel.app/health.php` returns `{"status":"ok"}`.
- Submit the contact form, then sign in at `/admin/login.php`. The inquiry should be listed.
- Run the checklist against production settings from your computer:
  `APP_ENV=production APP_URL=https://... TURSO_DATABASE_URL=... TURSO_AUTH_TOKEN=... VERCEL=1 php bin/check-production.php`
- Add `Sitemap: https://<your-domain>/sitemap.xml` to `public/robots.txt` and redeploy.

To reproduce Vercel's routing locally, run `php -S 127.0.0.1:8000 api/index.php`. Logs appear under **Vercel → Project → Logs**. Turso keeps point-in-time backups automatically; to export a copy, run `turso db shell growmarr .dump > backup.sql`.

## Production deployment (VPS / Docker)


The app is production-ready once it runs with `APP_ENV=production` behind HTTPS. The steps:

1. **Upload the code** to the server, for example `/var/www/growmarr`, then install dependencies:

   ```sh
   composer install --no-dev --optimize-autoloader
   ```

2. **Point the web server's document root at `public/`.** Example configs are in `deploy/`:
   - `deploy/nginx.conf`: nginx + PHP-FPM, with HTTPS redirect, upload hardening and caching
   - `deploy/apache-vhost.conf`: Apache (`a2enmod rewrite headers expires deflate ssl`)
   - `deploy/php-production.ini`: recommended PHP settings

   On shared hosting where the document root can't be changed, the root `.htaccess` rewrites every request into `public/`, so `.env`, `storage/` and `app/` stay unreachable.

3. **Get HTTPS**, for example `certbot --nginx -d your-domain.example`.

4. **Create `.env`** from `.env.example` and set at least:

   ```ini
   APP_ENV=production
   APP_URL=https://your-domain.example
   TRUST_PROXY=0          # 1 only behind Cloudflare / a load balancer / a reverse proxy
   SMTP_PASSWORD=...      # Gmail App Password, for inquiry email alerts
   ```

   Make it readable by the PHP user only: `chmod 640 .env`.

5. **Set permissions.** PHP must be able to write `storage/` and `public/uploads/portfolio/`:

   ```sh
   sudo chown -R www-data:www-data storage public/uploads/portfolio
   ```

6. **Create the admin** as the web user, so the database file has the right owner:

   ```sh
   sudo -u www-data php bin/create-admin.php
   ```

7. **Run the go-live checklist** and fix anything marked FAIL:

   ```sh
   sudo -u www-data php bin/check-production.php
   ```

8. **Schedule backups.** `bin/backup-db.php` makes a consistent, integrity-checked copy while the site is running and keeps the latest 14 copies. Also copy `storage/backups/` and `public/uploads/portfolio/` off the server.

   ```cron
   30 2 * * * cd /var/www/growmarr && php bin/backup-db.php >> storage/logs/backup.log 2>&1
   ```

   To restore, stop PHP, replace `storage/growmarr.sqlite` with a backup file, and delete any `storage/growmarr.sqlite-wal` and `-shm` files.

9. **Monitor** `https://your-domain.example/health.php`. It returns HTTP 200 `{"status":"ok"}` when PHP and the database respond, and 503 otherwise. Application errors are logged to `storage/logs/app.log`.

10. **Before launch:** edit or unpublish the sample-concept portfolio items, add `Sitemap: https://your-domain.example/sitemap.php` to `public/robots.txt`, and submit the sitemap to Google Search Console.

### Docker

```sh
cp .env.example .env              # set APP_ENV=production, APP_URL, TRUST_PROXY=1, SMTP_*
docker compose up -d --build
docker compose exec -u www-data web php bin/create-admin.php
docker compose exec -u www-data web php bin/check-production.php
```

The container listens on port 8080. Put a TLS-terminating proxy (Caddy, nginx or Traefik) in front of it and set `TRUST_PROXY=1`. The database and uploads are kept in named volumes. Back up the database with `docker compose exec -u www-data web php bin/backup-db.php`.

## Configuration and security

- **Environments:** `APP_ENV=production` (the default when unset) hides error details from visitors, logs them to `storage/logs/app.log`, sends a generic success message from the contact form, and marks the session cookie `Secure` with the `__Host-` prefix when `APP_URL` is HTTPS.
- **Headers:** every PHP response sends a strict Content-Security-Policy (no inline scripts), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy` and `Permissions-Policy`, plus HSTS over HTTPS. Admin pages also send `no-store` and `noindex`.
- **Abuse protection:** the contact form has a honeypot field and allows 5 submissions per IP per hour. Admin login allows 10 attempts per IP per 15 minutes, enforced in the database so clearing cookies doesn't bypass it, on top of a per-session limit. Unknown emails take as long to reject as wrong passwords, so the response time doesn't reveal which accounts exist. Rate-limit keys are SHA-256 hashes, so raw IPs aren't stored.
- **Admin sessions** expire after 2 hours of inactivity. Login regenerates the session ID, and logout is a CSRF-protected POST. Password hashes are upgraded automatically when PHP's default algorithm changes.
- **Database access** uses PDO (SQLite in WAL mode, with a busy timeout), exception mode and prepared statements. Timestamps are stored in UTC and shown in `APP_TIMEZONE`.
- **Passwords:** admin passwords are generated with `random_bytes()`, hashed with `password_hash()` and verified with `password_verify()`. The CLI setup/reset command shows each generated password once and never writes it to a file or log.
- **Forms:** admin and public forms use session-backed CSRF tokens.
- **Uploads:** user content is escaped on output. Image uploads (JPG, PNG or WebP, up to 4 MB) are checked by MIME type and image decoding and limited by dimensions. They are stored in the database in 1 MB chunks and served by `public/image.php` with a sandboxing CSP, so no uploaded file ever lands in the web root.
- **Database:** local and VPS installs use an SQLite file. With `TURSO_DATABASE_URL` set, the same SQL runs against Turso through `app/turso.php`, a small client that offers the same API as PDO. Sessions use the database when `SESSION_DRIVER=database`, the default on Vercel and Turso.
- **Mail:** `SMTP_ENCRYPTION` accepts `tls` (port 587), `ssl` (port 465) or `none`. `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` and `MAIL_TO_ADDRESS` are optional; Gmail requires the From address to be the SMTP account. Inquiries are always saved, even if email delivery fails, and the failure is logged.
- **Secrets:** keep `.env`, `vendor/`, `storage/` and private application files outside the public document root.

## Project layout

```text
api/index.php, vercel.json Vercel entry point and routing (api/php.ini: PHP settings there)
app/                       Bootstrap (env, errors, headers, sessions, database, rate limits), Turso client,
                           database session handler, image storage, helpers, mailer
bin/create-admin.php       Create/reset the admin account
bin/backup-db.php          Online SQLite backup with rotation
bin/check-production.php   Go-live checklist
database/migrations/       Versioned SQLite schema + seed content (auto-applied)
deploy/                    nginx, Apache and PHP production config examples
storage/                   SQLite database, logs, backups (git-ignored, never web-served)
public/                    Website document root and public assets
public/admin/              Login and content management
public/health.php          Uptime check endpoint
public/image.php           Serves portfolio artwork stored in the database
Dockerfile, docker-compose.yml
```
