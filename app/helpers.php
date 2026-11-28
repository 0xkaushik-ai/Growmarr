<?php
declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): void
{
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new RuntimeException('Your session expired. Refresh the page and try again.');
    }
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function require_admin(): void
{
    if (!isset($_SESSION['admin_id'])) {
        redirect('/admin/login.php');
    }
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return is_string($message) ? $message : null;
}

function safe_text(string $value, int $maxLength = 5000): string
{
    $value = trim(strip_tags($value));
    if ($value === '' || strlen($value) > $maxLength) {
        throw new RuntimeException('Please complete all required fields using the indicated limits.');
    }

    return $value;
}

function admin_header(string $title): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | Growmarr Media</title>
        <link rel="stylesheet" href="/assets/css/admin.css">
    </head>
    <body>
    <header class="admin-topbar">
        <a class="admin-brand" href="/admin/dashboard.php">GROWMARR <span>MEDIA</span></a>
        <nav aria-label="Admin navigation">
            <a href="/admin/dashboard.php">Dashboard</a>
            <form action="/admin/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <button class="link-button" type="submit">Log out</button>
            </form>
        </nav>
    </header>
    <main class="admin-main">
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
    </body>
    </html>
    <?php
}
