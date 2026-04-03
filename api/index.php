<?php
// includes/ApiRouter.php
require_once __DIR__ . '/../includes/Database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$dbInfo = Database::getInstance();
$db = $dbInfo->getConnection();

function getSettings($db) {
    $settings = [];
    $stmt = $db->query("SELECT key_name, key_value FROM settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['key_name']] = $row['key_value'];
    }
    return $settings;
}

try {
    switch ($action) {
        case 'dashboard_stats':
            // Fast metrics for top widget
            $totalClients = $db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
            $blockedClients = $db->query("SELECT COUNT(*) FROM clients WHERE is_blocked = 1")->fetchColumn();
            
            // Usage for this month
            $currentMonth = date('Y-m');
            $txMonth = $db->query("SELECT SUM(total_tx) FROM monthly_usage WHERE year_month='$currentMonth'")->fetchColumn() ?: 0;
            $rxMonth = $db->query("SELECT SUM(total_rx) FROM monthly_usage WHERE year_month='$currentMonth'")->fetchColumn() ?: 0;
            
            echo json_encode([
                'total_clients' => $totalClients,
                'blocked_clients' => $blockedClients,
                'usage_tx_gb' => round($txMonth / 1073741824, 2),
                'usage_rx_gb' => round($rxMonth / 1073741824, 2),
            ]);
            break;

        case 'clients':
            $stmt = $db->query("SELECT c.*, mu.total_tx as tx_month, mu.total_rx as rx_month 
                                 FROM clients c 
                                 LEFT JOIN monthly_usage mu ON c.mac = mu.mac AND mu.year_month = '" . date('Y-m') . "'
                                 ORDER BY c.last_seen DESC");
            echo json_encode($stmt->fetchAll());
            break;

        case 'notifications':
            $stmt = $db->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 50");
            echo json_encode($stmt->fetchAll());
            break;

        case 'settings':
            echo json_encode(getSettings($db));
            break;

        case 'update_setting':
            $data = json_decode(file_get_contents('php://input'), true);
            $key = $data['key_name'] ?? '';
            $val = $data['key_value'] ?? '';
            if ($key) {
                // Ensure the setting exists before updating or insert
                $stmt = $db->prepare("INSERT INTO settings (key_name, key_value) VALUES (?, ?) ON CONFLICT(key_name) DO UPDATE SET key_value=?");
                $stmt->execute([$key, $val, $val]);
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'msg' => 'Missing key']);
            }
            break;

        case 'trust_client':
            $data = json_decode(file_get_contents('php://input'), true);
            $mac = $data['mac'] ?? '';
            if ($mac) {
                $db->prepare("UPDATE clients SET is_trusted = 1 WHERE mac = ?")->execute([$mac]);
                echo json_encode(['status' => 'success']);
            }
            break;

        case 'unblock_client':
            $settings = getSettings($db);
            $isReadOnly = isset($settings['read_only_mode']) && $settings['read_only_mode'] == '1';
            
            if ($isReadOnly) {
                echo json_encode(['status' => 'error', 'msg' => 'Read Only Mode active!']);
                exit;
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $mac = $data['mac'] ?? '';
            
            // Logic to remove from openwrt `maclist` would go here, mapped exactly like poll.php but removing
            // uci del_list wireless.default_radio0.maclist=$mac
            $db->prepare("UPDATE clients SET is_blocked = 0 WHERE mac = ?")->execute([$mac]);
            echo json_encode(['status' => 'success']);
            break;

        default:
            echo json_encode(['status' => 'error', 'msg' => 'Unknown action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
}
