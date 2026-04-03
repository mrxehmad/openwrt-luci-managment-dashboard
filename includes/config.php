<?php
// includes/config.php

define('DB_PATH', __DIR__ . '/../db/database.sqlite');
define('APP_NAME', 'openwrt-luci-managment-dashboard');
define('VERSION', '1.0.0');

// Initial defaults (These should be overwritten by DB settings if needed, but keeping fallback)
define('DEFAULT_READ_ONLY', false);
define('DEFAULT_AUTO_BLOCK', false);

// Simple .env loader
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            // Remove surround quotes if present
            $value = trim($value, '"\'');
            $_ENV[trim($name)] = $value;
        }
    }
}

// Helper function to return JSON response
function jsonResponse($status, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}
