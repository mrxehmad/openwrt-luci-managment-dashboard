// assets/js/app.js
function dashboardData() {
    return {
        view: 'home',
        showNotifications: false,
        stats: {},
        clients: [],
        notifications: [],
        settings: {
            read_only_mode: '1',
            auto_block_enabled: '0',
            telegram_bot_token: '',
            telegram_chat_id: ''
        },
        search: '',

        init() {
            this.fetchData();
            // Poll for updates every 10 seconds
            setInterval(() => {
                this.fetchData();
            }, 10000);
        },

        fetchData() {
            // Stats
            fetch('api/index.php?action=dashboard_stats')
                .then(res => res.json())
                .then(data => this.stats = data);
            
            // Clients
            fetch('api/index.php?action=clients')
                .then(res => res.json())
                .then(data => this.clients = data || []);

            // Notifications
            fetch('api/index.php?action=notifications')
                .then(res => res.json())
                .then(data => this.notifications = data || []);

            // Settings
            fetch('api/index.php?action=settings')
                .then(res => res.json())
                .then(data => {
                    this.settings = {...this.settings, ...data};
                });
        },

        get filteredClients() {
            if (this.search === '') return this.clients;
            return this.clients.filter(c => {
                return (c.alias && c.alias.toLowerCase().includes(this.search.toLowerCase())) ||
                       (c.mac && c.mac.toLowerCase().includes(this.search.toLowerCase()));
            });
        },

        updateSetting(key, value) {
            fetch('api/index.php?action=update_setting', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({key_name: key, key_value: value})
            }).then(() => {
                this.fetchData(); // Refresh UI after saving
            });
        },

        trustClient(mac) {
            fetch('api/index.php?action=trust_client', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({mac: mac})
            }).then(() => this.fetchData());
        },

        unblockClient(mac) {
            if (this.settings.read_only_mode == '1') {
                alert("Read only mode is active. Cannot push changes to router.");
                return;
            }
            fetch('api/index.php?action=unblock_client', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({mac: mac})
            }).then(res => res.json())
              .then(data => {
                  if (data.status === 'success') {
                      this.fetchData();
                  } else {
                      alert("Error: " + data.msg);
                  }
              });
        },

        formatBytes(bytes) {
            if (bytes === 0 || !bytes) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    }
}
