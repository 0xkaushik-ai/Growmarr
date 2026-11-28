# Growmarr Media

A responsive digital agency website with a PHP 8.1+ public site, PDO/MySQL persistence, a password-protected content dashboard, secure portfolio image uploads, and optional Gmail SMTP notifications.

## Requirements

- PHP 8.1 or newer with PDO MySQL and Fileinfo extensions
- MySQL 8+ (or a compatible local MySQL installation)
- Composer (needed for PHPMailer email notifications)
- A web server whose document root is `public/`

No Node.js, build step, or frontend framework is required. Google Fonts are loaded from Google Fonts; the page remains usable with system fonts if that service is unavailable.

## Local setup on macOS

Run commands from the project directory.

1. Check PHP and MySQL are installed:

   ```sh
   php -v
   mysql --version
   ```

2. Confirm MySQL is running and that your local account can connect. Adjust the username/host for your own installation:

   ```sh
   mysql -h 127.0.0.1 -u root -p -e 'SELECT VERSION();'
   ```

   For a Homebrew MySQL server that is not running yet, start it with `brew services start mysql`. XAMPP users can start MySQL from the XAMPP manager.

3. Install PHP dependencies. Composer is only needed for email delivery; the contact form still stores inquiries when SMTP or PHPMailer is unavailable.

   ```sh
   composer install
   ```

4. Create your local environment file and edit it. Set the database username/password for your MySQL installation. Do not commit `.env`.

   ```sh
   cp .env.example .env
   code .env
   ```

   `.env.example` contains non-secret defaults. `APP_URL` should match the local URL below; set it to your real HTTPS site URL when deploying.

5. Create the database and tables, then seed the four service descriptions and explicitly labelled sample concepts:

   ```sh
   mysql -h 127.0.0.1 -u root -p < database/growmarr_db.sql
   ```

   Alternatively, create/import `growmarr_db.sql` using phpMyAdmin. The import creates `growmarr_db`.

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

- Review inquiries and mark them new, contacted, qualified, or closed.
- Add, edit, hide, publish, and delete services and portfolio entries.
- Upload JPG, PNG, or WebP project artwork (5 MB maximum).
- Add, edit, publish, unpublish, and delete genuine testimonials.
- Change your password from the signed-in dashboard using your current password. If you cannot sign in, use the local CLI reset command above; no email or Gmail login is required.

Only publish testimonials shared by real clients with permission. Portfolio examples installed by the SQL seed are labelled **Sample concept** on the public site; edit or remove those before presenting them as client work.

## Configuration and security

- Copy `.env.example` to `.env`; environment variables already present in the process take precedence over values in the file.
- Database access uses PDO, UTF-8, exception mode, and prepared statements.
- Admin passwords are generated with `random_bytes()`, hashed with `password_hash()`, and verified with `password_verify()`. The CLI setup/reset command displays each generated password once and never writes it to a file or log.
- Admin login regenerates the session ID, uses HTTP-only SameSite cookies, and applies a basic per-session attempt limit. Logout is a CSRF-protected POST.
- Admin and public forms use session-backed CSRF tokens. The session cookie is HTTP-only, SameSite=Lax, and Secure when HTTPS is active.
- User content is escaped on output. Image uploads are checked by MIME type and image decoding, limited by size/dimensions, assigned random non-executable filenames, and stored under `public/uploads/portfolio/`.
- Upload storage must be writable by the PHP process. On the local Mac, create permissions only as needed, for example:

  ```sh
  chmod u+w public/uploads/portfolio
  ```

- On a production Apache host, the included `.htaccess` files disable directory listings and deny PHP-like files in the upload folder. Configure your production web server with `public/` as its document root, HTTPS enabled, and PHP execution disabled for uploads regardless of server type.
- Keep `.env`, `vendor/`, and private application files outside the public document root. Configure production database credentials and SMTP App Password through the host's secret/environment-variable manager.
- The project has not been deployed to a hosting provider. Deployment requires your domain, hosting account, HTTPS certificate, production MySQL database, and environment secrets.

## SEO and deployment notes

- Update `APP_URL` to the canonical production origin before deployment. `public/sitemap.php` emits the homepage sitemap using this value.
- After deployment, add the absolute sitemap URL (for example `https://your-domain.example/sitemap.php`) to `public/robots.txt`, replace its setup comment, and submit it to your search console.
- The page includes a canonical URL, title, description, Open Graph metadata, semantic headings, a favicon, and responsive image loading for uploaded portfolio artwork.
- Portfolio artwork should be compressed for the web before upload. The admin accepts up to 5 MB; a smaller image improves load time.

## Project layout

```text
app/                    Environment, database, security helpers, mailer
bin/create-admin.php    One-time CLI admin setup
database/               MySQL schema and sample content
public/                 Website document root and public assets
public/admin/            Login and content management
public/uploads/          Validated portfolio artwork
```
