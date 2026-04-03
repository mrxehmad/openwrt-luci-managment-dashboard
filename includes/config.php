<?php
// includes/config.php

define('DB_PATH', __DIR__ . '/../db/database.sqlite');
define('APP_NAME', 'openwrt-luci-managment-dashboard');
define('VERSION', '1.0.0');

// Initial defaults (These should be overwritten by DB settings if needed, but keeping fallback)
define('DEFAULT_READ_ONLY', false);
define('DEFAULT_AUTO_BLOCK', false);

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
