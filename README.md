# OpenWrt Admin Dashboard

A standalone, PHP-based dashboard to remotely manage and monitor an OpenWrt router, leveraging the OpenWrt JSON-RPC (ubus) API for communication. It features client management, monitoring, automated notifications via Telegram, and unknown-client auto-blocking capabilities.

## Features
- **Dashboard Metrics:** Visual representation of clients connected, blocked clients, and total data usage.
- **Client Management:** View connected MACs, trust unknown clients, and trigger OpenWrt macro blocks directly.
- **Auto-Blocking:** Configurable via UI. Automatically blocks unrecognized MAC addresses via OpenWrt's `maclist` and alerts via Telegram.
- **Read-Only Mode:** Ability to lock down the interface to prevent unauthorized changes while still having access to metrics.
- **Telegram Warnings:** Uses a Telegram Bot to send automated alerts on new unseen devices or specific network events.

## Prerequisites
- **Web Server:** Nginx, Apache, or another web server with PHP 8.x configured.
- **PHP Extensions:** `pdo_sqlite`, `curl`.
- **OpenWrt Router:** Router configured with **uhttpd-mod-ubus** for JSON-RPC access.

## Initialization & Setup

### 1. Database Setup
The dashboard utilizes SQLite for portability.
- Ensure the `db` directory has write permissions by the web server process (e.g. `www-data`).
- Navigate to the dashboard directory via a web browser and execute the `setup.php` script. This will provision your database schema inside `/db/database.sqlite`.
  ```url
  http://your-server-ip/luci-admin-dash/setup.php
  ```
- **IMPORTANT**: Delete or rename `setup.php` post-installation for security purposes.

### 2. Configure Your First Router
Presently, adding a router is done directly through SQLite. You can use standard CLI tools or a GUI (like DB Browser for SQLite) to add your router configuration:
```sql
INSERT INTO devices (name, ip_address, username, password) 
VALUES ('Main Router', '192.168.1.1', 'root', 'your_password_here');
```

The RPC token dynamically refreshes upon API interactions.

### 3. Cron Job (Automated Polling)
The `cron/poll.php` script handles polling OpenWrt for newly connected interfaces, synchronizing bandwidth values, and triggering the macro-block/Telegram processes.
Run this script every 5-10 minutes. Use `crontab -e`:

```cron
*/5 * * * * php /path/to/luci-admin-dash/cron/poll.php > /dev/null 2>&1
```

## Security Adjustments (TODO List / What's Left)
The following tasks are actively missing to consider this v1.0 complete:
1. **Frontend Authentication Form:** The frontend interface (`index.php`) currently lacks an admin login. A session-protected login form should be implemented across `index.php` and `api/index.php`.
2. **Device Management UI:** Add a UI tab for managing connection credentials to physical OpenWrt edge routers (removing the need to map via SQLite manually).
3. **Finish OpenWrt Block/Unblock Implementation:** `api/index.php` has a commented-out section for the UI's unblock mapping. The `uci del_list wireless.default_radio0.maclist=$mac` logic needs to mirror `cron/poll.php`.
4. **Bandwidth Tracker Deltas:** Current monthly bandwidth aggregations only push raw TX/RX dumps from iwinfo to the aggregate DB bucket, which acts incorrectly when devices disconnect and reconnect. A Tx/Rx delta map tracker should be used to fix accurate measurements per device.
