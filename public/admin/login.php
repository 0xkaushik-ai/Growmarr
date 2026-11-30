<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';

no_store_headers();
if (isset($_SESSION['admin_id'])) {
    redirect('/admin/dashboard.php');
}

$error = flash('error');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf($_POST['csrf_token'] ?? null);
        $now = time();
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'started' => $now];
        if ($now - (int) $attempts['started'] > 900) {
            $attempts = ['count' => 0, 'started' => $now];
        }
        if ((int) $attempts['count'] >= 5) {
            throw new RuntimeException('Too many attempts. Wait 15 minutes before trying again.');
        }

        // Per-IP limit stored in the database; the session limit above cannot be
        // bypassed by a browser, this one cannot be bypassed by dropping cookies.
        if (!rate_limit_hit('admin-login', 10, 900)) {
            throw new RuntimeException('Too many attempts. Wait 15 minutes before trying again.');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $admin = $statement->fetch();
        // Verify against a dummy hash for unknown emails so response time does not reveal which emails exist.
        $hash = $admin ? (string) $admin['password_hash'] : '$2y$12$hU7Ox2oRISMiaN9D.Y3Y6eQwteksi1QClhQoA0./ckhAw9H3Af2OS';
        $passwordOk = password_verify($password, $hash);
        if (!$admin || !$passwordOk) {
            $attempts['count'] = (int) $attempts['count'] + 1;
            $_SESSION['login_attempts'] = $attempts;
            throw new RuntimeException('Email or password is incorrect.');
        }

        session_regenerate_id(true);
        unset($_SESSION['login_attempts']);
        rate_limit_clear('admin-login');
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id')
                ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int) $admin['id']]);
        }
        $_SESSION['admin_last_seen'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        redirect('/admin/dashboard.php');
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Growmarr admin login failed (' . get_class($exception) . ').');
        $error = 'Admin login is unavailable. Please try again later.';
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Admin login | Growmarr Media</title><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body class="login-page">
<main class="login-card">
    <a class="admin-brand" href="/"><img class="admin-logo" src="/assets/images/logo-128.webp" width="34" height="34" alt="">GROWMARR <span>MEDIA</span></a>
    <p class="login-eyebrow">PRIVATE ADMIN AREA</p>
    <h1>Welcome back.</h1>
    <p>Sign in to manage your website content and inquiries.</p>
    <?php if ($error !== null): ?><div class="notice notice-error" role="alert"><?= h($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/login.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label>Email address<input type="email" name="email" autocomplete="username" required maxlength="254"></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="admin-button" type="submit">Sign in <span aria-hidden="true">↗</span></button>
    </form>
    <a class="back-link" href="/">← Back to the website</a>
</main>
</body>
</html>
