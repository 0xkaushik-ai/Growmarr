<?php
declare(strict_types=1);

/**
 * Pre-deployment checklist. Run on the server:  php bin/check-production.php
 * Exits non-zero if any required check fails.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$failures = 0;
$report = static function (string $status, string $message) use (&$failures): void {
    if ($status === 'FAIL') {
        $failures++;
    }
    fwrite(STDOUT, sprintf("[%s] %s\n", $status, $message));
};

$report(PHP_VERSION_ID >= 80100 ? 'OK' : 'FAIL', 'PHP ' . PHP_VERSION . ' (8.1+ required)');
foreach (['pdo_sqlite', 'fileinfo', 'mbstring', 'curl'] as $extension) {
    $report(extension_loaded($extension) ? 'OK' : 'FAIL', "PHP extension {$extension}");
}

$report(is_file(ROOT_PATH . '/.env') ? 'OK' : 'WARN', '.env file present (or variables provided by the host)');
$report(is_production() ? 'OK' : 'FAIL', 'APP_ENV=production (currently "' . env('APP_ENV', 'production') . '")');
$report(str_starts_with(app_url(), 'https://') ? 'OK' : 'FAIL', 'APP_URL uses HTTPS (' . app_url() . ')');
$report(!str_contains(app_url(), 'localhost') && !str_contains(app_url(), '127.0.0.1') ? 'OK' : 'FAIL', 'APP_URL is the public domain');
$report(ini_get('display_errors') === '0' || ini_get('display_errors') === '' ? 'OK' : 'WARN', 'display_errors is off');

if (uses_turso()) {
    $report('OK', 'Database: Turso (' . preg_replace('#//.*@#', '//', env('TURSO_DATABASE_URL')) . ')');
    $report(env('TURSO_AUTH_TOKEN') !== '' || str_starts_with(env('TURSO_DATABASE_URL'), 'http://') ? 'OK' : 'FAIL', 'TURSO_AUTH_TOKEN is set');
    $report(session_driver() === 'database' ? 'OK' : 'FAIL', 'Sessions stored in the database (SESSION_DRIVER)');
} else {
    foreach (['storage', 'storage/logs'] as $directory) {
        $path = ROOT_PATH . '/' . $directory;
        $report(is_dir($path) && is_writable($path) ? 'OK' : 'FAIL', "{$directory}/ is writable by PHP");
    }
}

try {
    $pdo = db();
    if (!uses_turso()) {
        $report($pdo->query('PRAGMA integrity_check')->fetchColumn() === 'ok' ? 'OK' : 'FAIL', 'SQLite database integrity (' . database_path() . ')');
    }
    $report((int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn() > 0 ? 'OK' : 'FAIL', 'Database migrations applied');
    $report((int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0 ? 'OK' : 'FAIL', 'An admin account exists (php bin/create-admin.php)');
    $demo = (int) $pdo->query('SELECT COUNT(*) FROM portfolio WHERE is_demo = 1 AND is_published = 1')->fetchColumn();
    $report($demo === 0 ? 'OK' : 'WARN', "{$demo} sample-concept portfolio item(s) still published");
} catch (Throwable $exception) {
    $report('FAIL', 'Database could not be opened: ' . $exception->getMessage());
}

$report(class_exists(\PHPMailer\PHPMailer\PHPMailer::class) ? 'OK' : 'WARN', 'PHPMailer installed (composer install --no-dev)');
$report(env('SMTP_PASSWORD') !== '' ? 'OK' : 'WARN', 'SMTP_PASSWORD set (inquiry email alerts)');

$robots = (string) @file_get_contents(ROOT_PATH . '/public/robots.txt');
$report(stripos($robots, 'Sitemap:') !== false ? 'OK' : 'WARN', 'robots.txt lists the sitemap URL');

fwrite(STDOUT, $failures === 0 ? "\nReady for production.\n" : "\n{$failures} required check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
