<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$base = rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/');
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc><?= h($base) ?>/</loc></url>
</urlset>
