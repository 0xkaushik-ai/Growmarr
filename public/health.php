<?php
declare(strict_types=1);

// Lightweight uptime check: returns 200 when PHP and the database respond.
const GROWMARR_NO_SESSION = true;
require dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

try {
    db()->query('SELECT 1')->fetchColumn();
    echo json_encode(['status' => 'ok']);
} catch (Throwable $exception) {
    http_response_code(503);
    echo json_encode(['status' => 'unavailable']);
}
