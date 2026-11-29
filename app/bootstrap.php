<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

function load_environment(string $file): void
{
    if (!is_file($file)) {
        return;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if ($name === '' || getenv($name) !== false) {
            continue;
        }

        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }

        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
    }
}

load_environment(ROOT_PATH . '/.env');

/** Reads an environment variable, treating unset and empty values as the default. */
function env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false || $value === '' ? $default : $value;
}

function env_bool(string $name, bool $default = false): bool
{
    $value = strtolower(env($name));
    return $value === '' ? $default : in_array($value, ['1', 'true', 'yes', 'on'], true);
}

/** True when running on Vercel (it sets VERCEL=1 in every function). */
function is_vercel(): bool
{
    return env('VERCEL') !== '';
}

function uses_turso(): bool
{
    return env('TURSO_DATABASE_URL') !== '';
}

function trusts_proxy(): bool
{
    // Vercel's edge always sets X-Forwarded-* itself, so they are trustworthy there.
    return env_bool('TRUST_PROXY') || is_vercel();
}

function is_production(): bool
{
    return env('APP_ENV', 'production') === 'production';
}

/** Resolves a path from .env relative to the project root unless it is absolute. */
function project_path(string $path): string
{
    if ($path === ':memory:' || str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $path)) {
        return $path;
    }

    return ROOT_PATH . '/' . ltrim($path, './');
}

// ---------------------------------------------------------------------------
// Error handling: never show internals to visitors in production.
// ---------------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('log_errors', '1');
if (!is_vercel()) {
    // On Vercel, errors go to stderr and appear in the project's runtime logs.
    $logFile = project_path(env('LOG_PATH', 'storage/logs/app.log'));
    if (is_dir(dirname($logFile)) || @mkdir(dirname($logFile), 0775, true)) {
        ini_set('error_log', $logFile);
    }
    unset($logFile);
}

if (is_production()) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
} else {
    ini_set('display_errors', PHP_SAPI === 'cli' ? 'stderr' : '1');
}

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf('Uncaught %s: %s in %s:%d', get_class($exception), $exception->getMessage(), $exception->getFile(), $exception->getLine()));
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Unexpected error. See the application log for details.\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo is_production() ? 'Something went wrong. Please try again later.' : (string) $exception;
});

if (is_file(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}
require_once ROOT_PATH . '/app/turso.php';
require_once ROOT_PATH . '/app/session.php';
require_once ROOT_PATH . '/app/media.php';

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kolkata'));

// ---------------------------------------------------------------------------
// Request helpers
// ---------------------------------------------------------------------------
function request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    return trusts_proxy()
        && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function client_ip(): string
{
    if (trusts_proxy() && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $forwarded = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
            return $forwarded;
        }
    }

    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function app_url(): string
{
    return rtrim(env('APP_URL', 'http://localhost:8000'), '/');
}

function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; "
        . "base-uri 'self'; object-src 'none'"
        . (request_is_https() ? '; upgrade-insecure-requests' : ''));
    if (request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

send_security_headers();

require_once ROOT_PATH . '/app/helpers.php';

// ---------------------------------------------------------------------------
// Database (SQLite)
// ---------------------------------------------------------------------------
function database_path(): string
{
    return project_path(trim(env('DB_PATH', 'storage/growmarr.sqlite')));
}

/**
 * Returns the database connection: Turso (hosted libSQL over HTTPS) when
 * TURSO_DATABASE_URL is set, otherwise a local SQLite file via PDO. Both expose
 * the same API, so callers don't care which one they get.
 */
function db(): PDO|TursoConnection
{
    static $connection;
    if ($connection !== null) {
        return $connection;
    }

    if (uses_turso()) {
        try {
            $turso = new TursoConnection(env('TURSO_DATABASE_URL'), env('TURSO_AUTH_TOKEN'));
            migrate_database($turso);
        } catch (Throwable $exception) {
            error_log(sprintf('Growmarr Turso database unavailable (%s: %s).', get_class($exception), $exception->getMessage()));
            throw $exception;
        }
        return $connection = $turso;
    }

    $path = database_path();
    try {
        if ($path !== ':memory:') {
            $directory = dirname($path);
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new RuntimeException('The database directory could not be created.');
            }
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($path !== ':memory:') {
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA synchronous = NORMAL');
        }

        migrate_database($pdo);
    } catch (Throwable $exception) {
        error_log(sprintf(
            'Growmarr SQLite database could not be opened (%s: %s; path %s).',
            get_class($exception),
            $exception->getMessage(),
            $path
        ));
        throw $exception;
    }

    return $connection = $pdo;
}

/**
 * Applies database/migrations/NNN_name.sql files in order, recording each in
 * the schema_migrations table so it runs exactly once (and seed rows the admin
 * deletes never come back). Web requests remember the result in the temp
 * directory, so a warm serverless instance doesn't re-check on every request.
 */
function migrate_database(PDO|TursoConnection $pdo): void
{
    $migrations = [];
    foreach (glob(ROOT_PATH . '/database/migrations/*.sql') ?: [] as $file) {
        if (preg_match('/^(\d+)_/', basename($file), $match)) {
            $migrations[(int) $match[1]] = $file;
        }
    }
    ksort($migrations);
    $latest = $migrations === [] ? 0 : max(array_keys($migrations));

    $marker = sys_get_temp_dir() . '/growmarr-migrated-' . hash('sha256', (uses_turso() ? env('TURSO_DATABASE_URL') : database_path()) . '|' . $latest);
    if (PHP_SAPI !== 'cli' && is_file($marker)) {
        return;
    }

    $current = applied_migration_version($pdo);
    if ($current < $latest) {
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            // Re-read inside the write lock in case a concurrent request migrated first.
            $current = applied_migration_version($pdo);
            foreach ($migrations as $version => $file) {
                if ($version <= $current) {
                    continue;
                }
                $sql = file_get_contents($file);
                if ($sql === false) {
                    throw new RuntimeException('Migration could not be read: ' . basename($file));
                }
                $pdo->exec($sql);
                $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)')->execute(['version' => $version]);
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    if (PHP_SAPI !== 'cli') {
        @touch($marker);
    }
}

function applied_migration_version(PDO|TursoConnection $pdo): int
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        version INTEGER PRIMARY KEY,
        applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $version = (int) $pdo->query('SELECT COALESCE(MAX(version), 0) FROM schema_migrations')->fetchColumn();

    // Databases created before schema_migrations existed tracked PRAGMA user_version.
    if ($version === 0 && $pdo instanceof PDO) {
        $legacy = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        for ($v = 1; $v <= $legacy; $v++) {
            $pdo->prepare('INSERT OR IGNORE INTO schema_migrations (version) VALUES (:v)')->execute(['v' => $v]);
        }
        $version = $legacy;
    }

    return $version;
}

/** Formats a UTC database timestamp in the application timezone. */
function format_db_date(?string $value, string $format = 'M j, Y'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()))
            ->format($format);
    } catch (Exception) {
        return $value;
    }
}

/**
 * Fixed-window rate limiter backed by the database, so limits survive cookie
 * resets and work across serverless instances. One atomic statement per call.
 * Returns true when the action is allowed (and records the hit).
 */
function rate_limit_hit(string $bucket, int $maxHits, int $windowSeconds): bool
{
    $statement = db()->prepare(
        'INSERT INTO rate_limits (bucket_key, hits, window_start) VALUES (:key, 1, :now)
         ON CONFLICT(bucket_key) DO UPDATE SET
           hits = CASE WHEN :now - window_start >= :window THEN 1 ELSE hits + 1 END,
           window_start = CASE WHEN :now - window_start >= :window THEN :now ELSE window_start END
         RETURNING hits'
    );
    $statement->execute(['key' => hash('sha256', $bucket . '|' . client_ip()), 'now' => time(), 'window' => $windowSeconds]);
    $hits = (int) $statement->fetchColumn();

    if (random_int(1, 50) === 1) {
        db()->prepare('DELETE FROM rate_limits WHERE window_start < :cutoff')->execute(['cutoff' => time() - 86400]);
    }

    return $hits <= $maxHits;
}

function rate_limit_clear(string $bucket): void
{
    db()->prepare('DELETE FROM rate_limits WHERE bucket_key = :key')
        ->execute(['key' => hash('sha256', $bucket . '|' . client_ip())]);
}

// ---------------------------------------------------------------------------
// Sessions (started last: the database handler needs db()).
// Define GROWMARR_NO_SESSION before requiring this file to skip them.
// ---------------------------------------------------------------------------
function session_driver(): string
{
    $driver = env('SESSION_DRIVER', uses_turso() || is_vercel() ? 'database' : 'files');
    return $driver === 'database' ? 'database' : 'files';
}

if (PHP_SAPI !== 'cli' && !defined('GROWMARR_NO_SESSION') && session_status() !== PHP_SESSION_ACTIVE) {
    $secureCookie = request_is_https() || (is_production() && str_starts_with(app_url(), 'https://'));
    $sessionLifetime = 14400;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    if (session_driver() === 'database') {
        session_set_save_handler(new DatabaseSessionHandler($sessionLifetime), true);
    }
    session_name($secureCookie ? '__Host-growmarr' : 'growmarr_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    try {
        session_start();
    } catch (Throwable $exception) {
        // Database unreachable: keep the public site rendering (pages fall back
        // to built-in content); forms will fail their CSRF check until it's back.
        error_log('Growmarr session could not start (' . get_class($exception) . ': ' . $exception->getMessage() . ').');
        $_SESSION = [];
    }
    unset($secureCookie, $sessionLifetime);
}
