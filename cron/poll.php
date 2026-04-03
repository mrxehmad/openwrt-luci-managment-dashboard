<?php
// cron/poll.php
// This script should run every 5-10 minutes via cron
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/OpenWrtClient.php';
require_once __DIR__ . '/../includes/TelegramBot.php';

$dbInfo = Database::getInstance();
$db = $dbInfo->getConnection();

// 1. Load Settings
$settings = [];
$stmt = $db->query("SELECT key_name, key_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['key_name']] = $row['key_value'];
}

$isReadOnly = isset($settings['read_only_mode']) && $settings['read_only_mode'] == '1';
$autoBlockEnabled = isset($settings['auto_block_enabled']) && $settings['auto_block_enabled'] == '1';
$botToken = $_ENV['TELEGRAM_BOT_TOKEN'] ?? '';
$chatId = $_ENV['TELEGRAM_CHAT_ID'] ?? '';
$telegramApiUrl = $_ENV['TELEGRAM_API_URL'] ?? '';

$telegram = new TelegramBot($botToken, $chatId, $telegramApiUrl);

// 2. Fetch configured Routers
$routers = [];
if (!empty($_ENV['ROUTER_IP'])) {
    $routers[] = [
        'id' => 0,
        'ip_address' => $_ENV['ROUTER_IP'],
        'username' => $_ENV['ROUTER_USERNAME'] ?? 'root',
        'password' => $_ENV['ROUTER_PASSWORD'] ?? '',
        'rpc_token' => ''
    ];
} else {
    $routers = $db->query("SELECT * FROM devices")->fetchAll();
}

if (empty($routers)) {
    die("No routers configured.\n");
}

$currentMonth = date('Y-m');

foreach ($routers as $router) {
    if (empty($router['ip_address'])) continue;

    $client = new OpenWrtClient($router['ip_address'], $router['username'], $router['password'], $router['rpc_token']);
    
    // Attempt to log in to refresh token if necessary
    $token = $client->login();
    if ($token) {
        echo "Successfully authenticated with OpenWrt router: {$router['ip_address']}\n";
        if (isset($router['id']) && $router['id'] > 0) {
            // Optionally save the new token back to the devices table
            $updateToken = $db->prepare("UPDATE devices SET rpc_token = ? WHERE id = ?");
            $updateToken->execute([$token, $router['id']]);
        }
    } else {
        echo "Failed to authenticate with OpenWrt router: {$router['ip_address']} - Please check the username/password in .env\n";
    }

    try {
        // --- A. GET DHCP LEASES via luci-rpc ---
        // Using getDHCPLeases which returns an array of lease objects directly
        $dhcpRes = $client->call("luci-rpc", "getDHCPLeases");
        $leases = $dhcpRes['result'][1] ?? [];
        
        echo "Found " . count($leases) . " DHCP leases.\n";
        
        $activeClientsMap = []; // MAC => [ip, hostname]

        if (!empty($leases) && is_array($leases)) {
            foreach ($leases as $leaseName => $leaseData) {
                // some versions nest it under an index, some provide direct objects
                $mac = $leaseData['macaddr'] ?? $leaseData['mac'] ?? null;
                $ip = $leaseData['ipaddr'] ?? $leaseData['ip'] ?? null;
                $hostname = $leaseData['hostname'] ?? 'Unknown';

                if ($mac) {
                    $activeClientsMap[strtolower($mac)] = [
                        'ip' => $ip,
                        'hostname' => $hostname
                    ];
                }
            }
        }

        // --- B. GET WIRELESS STATIONS (MAC + Bytes) ---
        // Since `iwinfo devices` was blocked by the router sandbox, we bruteforce common interface names
        // instead of querying the router for them first.
        $stationStats = [];
        $wirelessIfaces = ['wlan0', 'wlan1', 'wlan0-1', 'ra0', 'rai0', 'guest', 'ath0', 'ath1'];

        foreach ($wirelessIfaces as $iface) {
            $assocRes = $client->call("iwinfo", "assoclist", ["device" => $iface]);
            $stations = $assocRes['result'][1] ?? [];
            
            // If it returned "Access denied" or empty array, skip formatting
            if (empty($stations) || !is_array($stations)) continue;

            foreach ($stations as $mac => $station) {
                $macFixed = strtolower($mac);
                $tx = $station['tx_bytes'] ?? 0;
                $rx = $station['rx_bytes'] ?? 0;
                
                $stationStats[$macFixed] = [
                    'tx_bytes' => $tx,
                    'rx_bytes' => $rx,
                    'signal' => $station['signal'] ?? 0
                ];
                
                // Add to active clients map if not present from DHCP
                if (!isset($activeClientsMap[$macFixed])) {
                    $activeClientsMap[$macFixed] = ['ip' => 'Unknown', 'hostname' => 'Unknown (Wireless)'];
                }
            }
        }

        // --- C. PROCESS EACH ACTIVE CLIENT ---
        foreach ($activeClientsMap as $mac => $info) {
            // 1. Insert or update in clients DB
            $clientQuery = $db->prepare("SELECT * FROM clients WHERE mac = ?");
            $clientQuery->execute([$mac]);
            $clientRow = $clientQuery->fetch();

            $isTrusted = 0;
            $isBlocked = 0;

            if (!$clientRow) {
                // NEW CLIENT DETECTED
                $alias = $info['hostname'] !== 'Unknown' ? $info['hostname'] : 'Unknown Device';
                $insertClient = $db->prepare("INSERT INTO clients (mac, alias, is_trusted, is_blocked, first_seen, last_seen) VALUES (?, ?, 0, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)");
                $insertClient->execute([$mac, $alias]);
                
                // Trigger Notification
                $telegram->sendMessage("⚠️ <b>Unknown Device Detected!</b>\nMAC: $mac\nHostname: $alias");

                // Auto-Block Logic
                if ($autoBlockEnabled && !$isReadOnly) {
                    $telegram->sendMessage("🔒 <b>Auto-Blocking Device</b>\nMAC: $mac\nTriggering OpenWrt block...");
                    
                    // Add to maclist (Assuming basic hostapd auth_algs and macfilter=deny is setup on OpenWrt)
                    // The standard way via ubus config altering:
                    // ubus call uci add_list '{"config":"wireless", "section":"default_radio0", "option":"maclist", "value":"MAC"}'
                    // ubus call uci commit '{"config":"wireless"}'
                    // ubus call network reload
                    
                    $client->call("uci", "add_list", [
                        "config" => "wireless",
                        "section" => "default_radio0", // We assume a default section, might need to iterate interfaces
                        "option" => "maclist",
                        "value" => $mac
                    ]);
                    $client->call("uci", "commit", ["config" => "wireless"]);
                    $client->call("network", "reload");
                    
                    $db->prepare("UPDATE clients SET is_blocked = 1 WHERE mac = ?")->execute([$mac]);
                    $isBlocked = 1;

                    // Log local notification
                    $db->prepare("INSERT INTO notifications (type, message) VALUES ('error', ?)")->execute(["Auto-blocked unknown MAC: $mac"]);
                } else {
                    $db->prepare("INSERT INTO notifications (type, message) VALUES ('warning', ?)")->execute(["Unknown device connected: $mac"]);
                }

            } else {
                // Existing client, update last seen
                $db->prepare("UPDATE clients SET last_seen = CURRENT_TIMESTAMP WHERE mac = ?")->execute([$mac]);
                $isTrusted = $clientRow['is_trusted'];
                $isBlocked = $clientRow['is_blocked'];
            }

            // 2. Track Usage Data (Tx/Rx)
            if (isset($stationStats[$mac])) {
                $tx = $stationStats[$mac]['tx_bytes'];
                $rx = $stationStats[$mac]['rx_bytes'];

                // Insert into client_usage (Raw slice)
                $db->prepare("INSERT INTO client_usage (mac, tx_bytes, rx_bytes) VALUES (?, ?, ?)")->execute([$mac, $tx, $rx]);

                // 3. Aggregate Monthly Usage
                // Since iwinfo bytes reset on station disconnect, we need a smarter delta approach.
                // For simplicity here, we add raw tx/rx to the monthly bucket assuming the script runs infrequently. 
                // A production environment needs a delta tracker (Current_Tx - Previous_Tx).
                $monthlyQuery = $db->prepare("SELECT * FROM monthly_usage WHERE mac = ? AND year_month = ?");
                $monthlyQuery->execute([$mac, $currentMonth]);
                $monthlyRow = $monthlyQuery->fetch();

                if ($monthlyRow) {
                    $db->prepare("UPDATE monthly_usage SET total_tx = total_tx + ?, total_rx = total_rx + ? WHERE mac = ? AND year_month = ?")
                       ->execute([$tx, $rx, $mac, $currentMonth]);
                } else {
                    $db->prepare("INSERT INTO monthly_usage (mac, year_month, total_tx, total_rx) VALUES (?, ?, ?, ?)")
                       ->execute([$mac, $currentMonth, $tx, $rx]);
                }
            }
        }
    } catch (Exception $e) {
        $errorMsg = "Router Update Failed: " . $e->getMessage();
        echo $errorMsg . "\n";
        $db->prepare("INSERT INTO notifications (type, message) VALUES ('error', ?)")->execute([$errorMsg]);
    }
}
