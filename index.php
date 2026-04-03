<?php
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        dark: '#0f172a',
                        card: '#1e293b',
                        primary: '#3b82f6',
                        accent: '#10b981',
                        danger: '#ef4444'
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-dark text-slate-300 font-sans antialiased" x-data="dashboardData()">
    
    <!-- Sidebar / Nav -->
    <nav class="fixed top-0 left-0 w-64 h-full bg-card shadow-lg border-r border-slate-700/50 hidden md:block z-50">
        <div class="p-6">
            <h1 class="text-2xl font-bold text-white tracking-widest bg-clip-text text-transparent bg-gradient-to-r from-primary to-accent">OpenWrt<br>Dash</h1>
        </div>
        <ul class="mt-8 space-y-2 px-4">
            <li><a href="#" @click="view = 'home'" :class="{ 'bg-primary/10 text-primary': view === 'home' }" class="flex items-center gap-3 px-4 py-3 rounded-xl transition hover:bg-slate-700/50">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard
            </a></li>
            <li><a href="#" @click="view = 'clients'" :class="{ 'bg-primary/10 text-primary': view === 'clients' }" class="flex items-center gap-3 px-4 py-3 rounded-xl transition hover:bg-slate-700/50">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Clients
            </a></li>
            <li><a href="#" @click="view = 'settings'" :class="{ 'bg-primary/10 text-primary': view === 'settings' }" class="flex items-center gap-3 px-4 py-3 rounded-xl transition hover:bg-slate-700/50">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Settings
            </a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="md:ml-64 p-8">
        
        <!-- Top bar (Mobile toggle / Read Only indicator) -->
        <header class="flex justify-between items-center mb-10 bg-card p-4 rounded-2xl shadow-sm border border-slate-700/50">
            <h2 class="text-xl font-semibold text-white capitalize" x-text="view"></h2>
            
            <div class="flex items-center gap-4">
                <template x-if="settings.read_only_mode == '1'">
                    <span class="px-3 py-1 bg-yellow-500/20 text-yellow-500 text-xs font-bold rounded-full border border-yellow-500/30">Read Only Mode</span>
                </template>
                <div class="relative">
                    <button @click="showNotifications = !showNotifications" class="p-2 bg-slate-800 rounded-full hover:bg-slate-700 transition relative">
                        <svg class="w-5 h-5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span x-show="notifications.length > 0" class="absolute top-0 right-0 w-2.5 h-2.5 bg-danger rounded-full ring-2 ring-card animate-pulse"></span>
                    </button>
                    <!-- Notification Dropdown -->
                    <div x-show="showNotifications" @click.away="showNotifications = false" style="display: none;" class="absolute right-0 mt-2 w-80 bg-card border border-slate-700 rounded-xl shadow-2xl z-50 overflow-hidden">
                        <div class="p-4 border-b border-slate-700 bg-slate-800/50">
                            <h3 class="font-semibold text-white">Notifications</h3>
                        </div>
                        <div class="max-h-64 overflow-y-auto">
                            <template x-for="n in notifications">
                                <div class="p-4 border-b border-slate-700/50 hover:bg-slate-700/20 transition">
                                    <p class="text-sm font-medium" :class="n.type === 'error' ? 'text-danger' : 'text-yellow-400'" x-text="n.message"></p>
                                    <p class="text-xs text-slate-500 mt-1" x-text="n.created_at"></p>
                                </div>
                            </template>
                            <div x-show="notifications.length === 0" class="p-4 text-center text-slate-500 text-sm">No new notifications</div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- VIEWS -->
        
        <!-- Dashboard / Home -->
        <div x-show="view === 'home'" style="display: none;">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Stat Cards -->
                <div class="bg-card p-6 rounded-2xl shadow-sm border border-slate-700/50 flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-6 -top-6 w-24 h-24 bg-primary/10 rounded-full group-hover:scale-150 transition duration-500"></div>
                    <h3 class="text-slate-400 font-medium z-10">Total Clients</h3>
                    <p class="text-4xl font-bold text-white mt-4 z-10" x-text="stats.total_clients || '0'"></p>
                </div>
                
                <div class="bg-card p-6 rounded-2xl shadow-sm border border-slate-700/50 flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-6 -top-6 w-24 h-24 bg-danger/10 rounded-full group-hover:scale-150 transition duration-500"></div>
                    <h3 class="text-slate-400 font-medium z-10">Blocked Clients</h3>
                    <p class="text-4xl font-bold text-white mt-4 z-10" x-text="stats.blocked_clients || '0'"></p>
                </div>

                <div class="bg-card p-6 rounded-2xl shadow-sm border border-slate-700/50 flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-6 -top-6 w-24 h-24 bg-accent/10 rounded-full group-hover:scale-150 transition duration-500"></div>
                    <h3 class="text-slate-400 font-medium z-10">Monthly TX (GB)</h3>
                    <p class="text-4xl font-bold text-accent mt-4 z-10" x-text="stats.usage_tx_gb || '0.00'"></p>
                </div>

                <div class="bg-card p-6 rounded-2xl shadow-sm border border-slate-700/50 flex flex-col justify-between relative overflow-hidden group">
                    <div class="absolute -right-6 -top-6 w-24 h-24 bg-purple-500/10 rounded-full group-hover:scale-150 transition duration-500"></div>
                    <h3 class="text-slate-400 font-medium z-10">Monthly RX (GB)</h3>
                    <p class="text-4xl font-bold text-purple-400 mt-4 z-10" x-text="stats.usage_rx_gb || '0.00'"></p>
                </div>
            </div>

            <!-- Recent Activity Skeleton / Placeholders -->
            <div class="bg-card rounded-2xl border border-slate-700/50 p-6">
                <h3 class="text-lg font-semibold text-white mb-4">Quick Insights</h3>
                <p class="text-sm text-slate-400">Background polling runs via cron. Monthly usage is aggregated automatically.</p>
            </div>
        </div>

        <!-- Clients View -->
        <div x-show="view === 'clients'" style="display: none;">
            <div class="bg-card rounded-2xl border border-slate-700/50 overflow-hidden shadow-lg">
                <div class="p-6 border-b border-slate-700/50 flex justify-between items-center bg-slate-800/30">
                    <h3 class="text-lg font-semibold text-white">Network Clients</h3>
                    <input type="text" x-model="search" placeholder="Search MAC or Alias..." class="bg-slate-900 border border-slate-700 text-sm rounded-lg focus:ring-primary focus:border-primary block p-2.5 outline-none w-64 text-white">
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-400">
                        <thead class="text-xs text-slate-300 uppercase bg-slate-800/80">
                            <tr>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Alias / Hostname</th>
                                <th class="px-6 py-4">MAC Address</th>
                                <th class="px-6 py-4 hidden md:table-cell">Monthly Data (TX/RX)</th>
                                <th class="px-6 py-4">Last Seen</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="client in filteredClients" :key="client.mac">
                                <tr class="bg-card border-b border-slate-700/30 hover:bg-slate-800/50 transition">
                                    <td class="px-6 py-4">
                                        <template x-if="client.is_blocked == 1">
                                            <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-danger/10 text-danger border border-danger/20">Blocked</span>
                                        </template>
                                        <template x-if="client.is_blocked == 0 && client.is_trusted == 1">
                                            <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-accent/10 text-accent border border-accent/20">Trusted</span>
                                        </template>
                                        <template x-if="client.is_blocked == 0 && client.is_trusted == 0">
                                            <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-slate-500/10 text-slate-400 border border-slate-500/20">Unknown</span>
                                        </template>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-white" x-text="client.alias"></td>
                                    <td class="px-6 py-4 font-mono text-xs text-slate-500" x-text="client.mac"></td>
                                    <td class="px-6 py-4 hidden md:table-cell">
                                        <span class="text-emerald-400" x-text="formatBytes(client.tx_month)"></span> / 
                                        <span class="text-blue-400" x-text="formatBytes(client.rx_month)"></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs" x-text="client.last_seen"></td>
                                    <td class="px-6 py-4 text-right">
                                        <template x-if="settings.read_only_mode != '1'">
                                            <div class="flex justify-end gap-2 text-xs">
                                                <template x-if="client.is_trusted == 0 && client.is_blocked == 0">
                                                    <button @click="trustClient(client.mac)" class="px-3 py-1.5 bg-accent/20 text-accent hover:bg-accent/40 rounded transition">Trust</button>
                                                </template>
                                                <template x-if="client.is_blocked == 1">
                                                    <button @click="unblockClient(client.mac)" class="px-3 py-1.5 bg-primary/20 text-primary hover:bg-primary/40 rounded transition">Unblock</button>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="settings.read_only_mode == '1'">
                                            <span class="text-xs text-slate-500 italic">Read Only</span>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Settings View -->
        <div x-show="view === 'settings'" style="display: none;">
            <div class="bg-card rounded-2xl border border-slate-700/50 p-6 max-w-2xl">
                <h3 class="text-lg font-semibold text-white mb-6 border-b border-slate-700/50 pb-4">Global Preferences</h3>
                
                <div class="space-y-6">
                    <!-- Toggle Read Only -->
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-medium text-white">Read-Only Mode</p>
                            <p class="text-sm text-slate-400">Disable any configuration changes to the router</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" :checked="settings.read_only_mode == '1'" @change="updateSetting('read_only_mode', $event.target.checked ? '1' : '0')">
                            <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>

                    <!-- Toggle Auto Block -->
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-medium text-white">Auto-Block Unknown Mac</p>
                            <p class="text-sm text-slate-400">If enabled, automatically add unknown clients to wireless maclist deny</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer z-0">
                            <input type="checkbox" class="sr-only peer" :disabled="settings.read_only_mode == '1'" :checked="settings.auto_block_enabled == '1'" @change="updateSetting('auto_block_enabled', $event.target.checked ? '1' : '0')">
                            <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-danger" :class="{'opacity-50': settings.read_only_mode == '1'}"></div>
                        </label>
                    </div>

                    <hr class="border-slate-700/50">

                    <!-- Telegram Config -->
                    <div>
                        <h4 class="font-medium text-white mb-2">Telegram Bot Settings</h4>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm text-slate-400 mb-1">Bot Token</label>
                                <input type="text" x-model="settings.telegram_bot_token" @change="updateSetting('telegram_bot_token', $event.target.value)" class="w-full bg-slate-900 border border-slate-700 rounded-lg p-2.5 text-white text-sm focus:ring-primary focus:border-primary outline-none">
                            </div>
                            <div>
                                <label class="block text-sm text-slate-400 mb-1">Chat ID</label>
                                <input type="text" x-model="settings.telegram_chat_id" @change="updateSetting('telegram_chat_id', $event.target.value)" class="w-full bg-slate-900 border border-slate-700 rounded-lg p-2.5 text-white text-sm focus:ring-primary focus:border-primary outline-none">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="assets/js/app.js"></script>
</body>
</html>
