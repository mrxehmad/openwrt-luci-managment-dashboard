<?php
// setup.php
// This script initializes the SQLite tables. It should be run once.
require_once __DIR__ . '/includes/Database.php';

$dbInfo = Database::getInstance();
$db = $dbInfo->getConnection();

echo "Initializing Database...<br/>";

try {
    // 1. Settings Table
    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        key_name TEXT UNIQUE NOT NULL,
        key_value TEXT
    )");
    
    // Insert default settings
    $stmt = $db->prepare("INSERT OR IGNORE INTO settings (key_name, key_value) VALUES (?, ?)");
    $stmt->execute(['read_only_mode', '1']);
    $stmt->execute(['auto_block_enabled', '0']);
    $stmt->execute(['telegram_bot_token', '']);
    $stmt->execute(['telegram_chat_id', '']);
    
    // 2. OpenWrt Devices (Routers) Table
    $db->exec("CREATE TABLE IF NOT EXISTS devices (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        ip_address TEXT NOT NULL,
        username TEXT,
        password TEXT,
        rpc_token TEXT
    )");

    // 3. Clients Table (MAC based)
    $db->exec("CREATE TABLE IF NOT EXISTS clients (
        mac TEXT PRIMARY KEY,
        alias TEXT,
        is_trusted INTEGER DEFAULT 0,
        is_blocked INTEGER DEFAULT 0,
        first_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_seen DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 4. Client Usage (Daily/Hourly tracking)
    $db->exec("CREATE TABLE IF NOT EXISTS client_usage (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mac TEXT NOT NULL,
        timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
        tx_bytes BIGINT DEFAULT 0,
        rx_bytes BIGINT DEFAULT 0,
        FOREIGN KEY(mac) REFERENCES clients(mac)
    )");

    // 5. Monthly Usage (Aggregated)
    $db->exec("CREATE TABLE IF NOT EXISTS monthly_usage (
        mac TEXT NOT NULL,
        year_month TEXT NOT NULL, -- Format: YYYY-MM
        total_tx BIGINT DEFAULT 0,
        total_rx BIGINT DEFAULT 0,
        PRIMARY KEY (mac, year_month),
        FOREIGN KEY(mac) REFERENCES clients(mac)
    )");

    // 6. Notifications Table (Local dashboard logging)
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type TEXT NOT NULL,
        message TEXT NOT NULL,
        is_read INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    echo "Database setup completed successfully.<br/>";
    echo "Delete or protect this file after running!";

} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
