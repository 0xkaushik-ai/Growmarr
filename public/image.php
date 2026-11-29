<?php
declare(strict_types=1);

// Serves portfolio artwork stored in the database. URLs carry a content hash
// (?v=...), so responses are cached for a year by browsers and Vercel's CDN.
const GROWMARR_NO_SESSION = true;
require dirname(__DIR__) . '/app/bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$media = $id ? media_fetch($id) : null;
if ($media === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: public, max-age=60');
    exit('Image not found.');
}

$etag = '"' . substr($media['sha256'], 0, 32) . '"';
header('ETag: ' . $etag);
header('Cache-Control: public, max-age=31536000, s-maxage=31536000, immutable');
header("Content-Security-Policy: default-src 'none'; sandbox");
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}

header('Content-Type: ' . $media['mime']);
header('Content-Length: ' . strlen($media['bytes']));
echo $media['bytes'];
