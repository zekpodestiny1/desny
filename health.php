<?php
declare(strict_types=1);

// EthioDeploy health check. Keep this endpoint fast and independent of MySQL.
// Set EthioDeploy Settings -> Health Check Path to /health.php.
http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
echo json_encode([
    'status' => 'ok',
    'service' => 'DESNY',
    'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
], JSON_UNESCAPED_SLASHES);
