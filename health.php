<?php
declare(strict_types=1);

require_once __DIR__ . '/config/conexion.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    db()->query('SELECT 1')->fetchColumn();
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $ex) {
    error_log('ZENIT health: ' . $ex->getMessage());
    http_response_code(503);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
}
