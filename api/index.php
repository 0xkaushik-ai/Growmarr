<?php
declare(strict_types=1);

/**
 * Vercel entry point (vercel-php runtime). vercel.json routes every request
 * here; this file serves whitelisted static assets and dispatches to the page
 * scripts in public/. Only the routes below are reachable.
 *
 * Local emulation:  php -S 127.0.0.1:8000 api/index.php
 */
$publicDir = dirname(__DIR__) . '/public';
$path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$path = '/' . ltrim($path, '/');

$routes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/contact.php' => 'contact.php',
    '/sitemap.php' => 'sitemap.php',
    '/sitemap.xml' => 'sitemap.php',
    '/health.php' => 'health.php',
    '/image.php' => 'image.php',
    '/admin' => 'admin/index.php',
    '/admin/' => 'admin/index.php',
    '/admin/index.php' => 'admin/index.php',
    '/admin/login.php' => 'admin/login.php',
    '/admin/logout.php' => 'admin/logout.php',
    '/admin/dashboard.php' => 'admin/dashboard.php',
    '/admin/action.php' => 'admin/action.php',
];

if (isset($routes[$path])) {
    $script = $publicDir . '/' . $routes[$path];
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/' . $routes[$path];
    $_SERVER['SCRIPT_FILENAME'] = $script;
    chdir(dirname($script));
    require $script;
    return;
}

// Static files: only from public/assets plus a few root files, never PHP.
$static = ['/favicon.svg' => true, '/robots.txt' => true];
$types = [
    'css' => 'text/css; charset=UTF-8', 'js' => 'application/javascript; charset=UTF-8',
    'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
    'webp' => 'image/webp', 'ico' => 'image/x-icon', 'txt' => 'text/plain; charset=UTF-8',
    'woff2' => 'font/woff2', 'woff' => 'font/woff',
];
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
if ((isset($static[$path]) || str_starts_with($path, '/assets/')) && isset($types[$extension])) {
    $file = realpath($publicDir . $path);
    $root = realpath($publicDir);
    if ($file !== false && $root !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
        $etag = '"' . substr(sha1_file($file), 0, 20) . '"';
        header('Content-Type: ' . $types[$extension]);
        header('X-Content-Type-Options: nosniff');
        header('ETag: ' . $etag);
        // Browsers revalidate daily; Vercel's CDN caches until the next deployment.
        header('Cache-Control: public, max-age=86400, s-maxage=31536000');
        if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Length: ' . filesize($file));
        readfile($file);
        return;
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>Page not found | Growmarr Media</title><link rel="stylesheet" href="/assets/css/styles.css"></head>'
    . '<body><main class="section-wrap"><h1>Page not found</h1>'
    . '<p><a href="/">← Back to Growmarr Media</a></p></main></body></html>';
