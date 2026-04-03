<?php
require_once __DIR__ . '/includes/Database.php';

if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.\n");
}

if ($argc < 5) {
    echo "Usage: php add_router.php <name> <ip_address> <username> <password>\n";
    echo "Example: php add_router.php \"Home Router\" 192.168.1.1 root mypassword\n";
    exit(1);
}

$name = $argv[1];
$ip = $argv[2];
$user = $argv[3];
$pass = $argv[4];

try {
    $dbInfo = Database::getInstance();
    $db = $dbInfo->getConnection();

    $stmt = $db->prepare("INSERT INTO devices (name, ip_address, username, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $ip, $user, $pass]);
    
    echo "Successfully added router '{$name}' ({$ip}) to the database!\n";
} catch (Exception $e) {
    echo "Error inserting router: " . $e->getMessage() . "\n";
    exit(1);
}
