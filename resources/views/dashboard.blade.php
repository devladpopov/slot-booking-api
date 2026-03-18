<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slot Booking — Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        filament: {
                            bg: '#111827',
                            card: '#1f2937',
                            border: '#374151',
                            primary: '#f59e0b',
                            success: '#10b981',
                            danger: '#ef4444',
                            warning: '#f59e0b',
                            info: '#3b82f6',
                            muted: '#6b7280',
                            text: '#f9fafb',
                            'text-muted': '#9ca3af',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .log-entry { animation: fadeIn 0.3s ease-in; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideIn { from { opacity: 0; transform: translateX(100%); } to { opacity: 1; transform: translateX(0); } }
        @keyframes slideOut { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(100%); } }
        .badge { @apply inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium; }
        .toast-in { animation: slideIn 0.3s ease-out; }
        .toast-out { animation: slideOut 0.3s ease-in forwards; }
    </style>
</head>
<body class="bg-filament-bg text-filament-text min-h-screen">
    {{-- Toast notifications --}}
    <div id="toast-container" class="fixed top-4 right-4 z-50 flex flex-col gap-2"></div>

    <div x-data="slotDashboard()" x-init="init()" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-white flex items-center gap-3">
                    <svg class="w-8 h-8 text-filament-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Slot Booking API
                </h1>
                <p class="text-filament-text-muted text-sm mt-1">Dashboard — бронирование слотов доставки</p>
            </div>
            <div class="flex items-center gap-3">
                <button @click="refreshSlots()" class="inline-flex items-center gap-2 px-4 py-2 bg-filament-card border border-filament-border rounded-lg text-sm text-filament-text-muted hover:text-white hover:border-filament-primary transition-colors">
                    <svg class="w-4 h-4" :class="loading && 'animate-spin'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Обновить
                </button>
                <button @click="resetDb()" class="inline-flex items-center gap-2 px-4 py-2 bg-filament-danger/10 border border-filament-danger/30 rounded-lg text-sm text-filament-danger hover:bg-filament-danger/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Сброс БД
                </button>
            </div>
        </div>

        {{-- Stats cards --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-filament-card border border-filament-border rounded-xl p-4">
                <div class="text-filament-text-muted text-xs uppercase tracking-wide">Всего слотов</div>
                <div class="text-2xl font-bold mt-1" x-text="slots.length">0</div>
            </div>
            <div class="bg-filament-card border border-filament-border rounded-xl p-4">
                <div class="text-filament-text-muted text-xs uppercase tracking-wide">Свободных мест</div>
                <div class="text-2xl font-bold text-filament-success mt-1" x-text="totalRemaining">0</div>
            </div>
            <div class="bg-filament-card border border-filament-border rounded-xl p-4">
                <div class="text-filament-text-muted text-xs uppercase tracking-wide">Активные холды</div>
                <div class="text-2xl font-bold text-filament-warning mt-1" x-text="holds.filter(h => h.status === 'held').length">0</div>
            </div>
            <div class="bg-filament-card border border-filament-border rounded-xl p-4">
                <div class="text-filament-text-muted text-xs uppercase tracking-wide">Подтверждённые</div>
                <div class="text-2xl font-bold text-filament-info mt-1" x-text="holds.filter(h => h.status === 'confirmed').length">0</div>
            </div>
        </div>

        {{-- Slots table --}}
        <div class="bg-filament-card border border-filament-border rounded-xl overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-filament-border">
                <h2 class="text-lg font-semibold">Доступные слоты</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-filament-border">
                            <th class="px-6 py-3 text-left text-xs font-medium text-filament-text-muted uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-filament-text-muted uppercase tracking-wider">Маршрут</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-filament-text-muted uppercase tracking-wider">Дата</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-filament-text-muted uppercase tracking-wider">Вместимость</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-filament-text-muted uppercase tracking-wider">Свободно</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-filament-text-muted uppercase tracking-wider">Заполненность</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-filament-text-muted uppercase tracking-wider">Действие</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-filament-border">
                        <template x-for="slot in slots" :key="slot.slot_id">
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="px-6 py-4 text-sm text-filament-text-muted" x-text="'#' + slot.slot_id"></td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-white" x-text="slot.name"></div>
                                </td>
                                <td class="px-6 py-4 text-sm text-filament-text-muted" x-text="formatDate(slot.date)"></td>
                                <td class="px-6 py-4 text-center text-sm" x-text="slot.capacity"></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="badge"
                                          :class="slot.remaining === 0 ? 'bg-filament-danger/20 text-filament-danger' : slot.remaining <= 2 ? 'bg-filament-warning/20 text-filament-warning' : 'bg-filament-success/20 text-filament-success'"
                                          x-text="slot.remaining">
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="w-full bg-gray-700 rounded-full h-2">
                                        <div class="h-2 rounded-full transition-all duration-500"
                                             :class="occupancyPercent(slot) > 80 ? 'bg-filament-danger' : occupancyPercent(slot) > 50 ? 'bg-filament-warning' : 'bg-filament-success'"
                                             :style="'width: ' + occupancyPercent(slot) + '%'"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button @click="createHold(slot.slot_id)"
                                            :disabled="slot.remaining === 0"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-filament-primary/10 border border-filament-primary/30 rounded-lg text-xs font-medium text-filament-primary hover:bg-filament-primary/20 transition-colors disabled:opacity-30 disabled:cursor-not-allowed">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        Hold
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Active holds --}}
        <div class="bg-filament-card border border-filament-border rounded-xl overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-filament-border flex items-center justify-between">
                <h2 class="text-lg font-semibold">Холды</h2>
                <span class="text-xs text-filament-text-muted" x-text="holds.length + ' записей'"></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full" x-show="holds.length > 0">
                    <thead>
                        <tr class="border-b border-filament-border">
                            <th class="px-6 py-3 text-left text-xs font-medium text-filament-text-muted uppercase tracking-wider">Hold ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-filament-text-muted uppercase tracking-wider">Слот</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-filament-text-muted uppercase tracking-wider">Статус</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-filament-text-muted uppercase tracking-wider">Истекает</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-filament-text-muted uppercase tracking-wider">Действия</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-filament-border">
                        <template x-for="hold in holds" :key="hold.hold_id">
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="px-6 py-4 text-xs font-mono text-filament-text-muted" x-text="hold.hold_id.substring(0, 8) + '...'"></td>
                                <td class="px-6 py-4 text-sm" x-text="'Slot #' + hold.slot_id"></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="badge"
                                          :class="{
                                              'bg-filament-warning/20 text-filament-warning': hold.status === 'held',
                                              'bg-filament-success/20 text-filament-success': hold.status === 'confirmed',
                                              'bg-filament-danger/20 text-filament-danger': hold.status === 'cancelled',
                                          }"
                                          x-text="hold.status"></span>
                                </td>
                                <td class="px-6 py-4 text-sm text-filament-text-muted" x-text="hold.expires_at ? formatTime(hold.expires_at) : '—'"></td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2" x-show="hold.status === 'held'">
                                        <button @click="confirmHold(hold.hold_id)"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-filament-success/10 border border-filament-success/30 rounded-lg text-xs font-medium text-filament-success hover:bg-filament-success/20 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Confirm
                                        </button>
                                        <button @click="cancelHold(hold.hold_id)"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-filament-danger/10 border border-filament-danger/30 rounded-lg text-xs font-medium text-filament-danger hover:bg-filament-danger/20 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            Cancel
                                        </button>
                                    </div>
                                    <span x-show="hold.status !== 'held'" class="text-xs text-filament-text-muted">—</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <div x-show="holds.length === 0" class="px-6 py-12 text-center text-filament-text-muted text-sm">
                    Нет холдов. Нажмите "Hold" на любом слоте.
                </div>
            </div>
        </div>

        {{-- Request log --}}
        <div class="bg-filament-card border border-filament-border rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-filament-border flex items-center justify-between">
                <h2 class="text-lg font-semibold">API Log</h2>
                <button @click="logs = []" class="text-xs text-filament-text-muted hover:text-white transition-colors">Очистить</button>
            </div>
            <div class="max-h-64 overflow-y-auto">
                <div x-show="logs.length === 0" class="px-6 py-8 text-center text-filament-text-muted text-sm">
                    Логи запросов появятся здесь
                </div>
                <template x-for="(log, i) in logs.slice().reverse()" :key="i">
                    <div class="log-entry px-6 py-3 border-b border-filament-border/50 text-sm font-mono flex items-start gap-3">
                        <span class="badge mt-0.5 shrink-0"
                              :class="{
                                  'bg-filament-success/20 text-filament-success': log.ok,
                                  'bg-filament-danger/20 text-filament-danger': !log.ok,
                              }"
                              x-text="log.status"></span>
                        <span class="text-filament-primary shrink-0" x-text="log.method"></span>
                        <span class="text-filament-text-muted truncate" x-text="log.url"></span>
                        <span class="text-xs text-filament-text-muted ml-auto shrink-0" x-text="log.time"></span>
                    </div>
                </template>
            </div>
        </div>

    </div>

    <script>
        function slotDashboard() {
            return {
                slots: [],
                holds: [],
                logs: [],
                loading: false,
                idempotencyCounter: 0,

                get totalRemaining() {
                    return this.slots.reduce((sum, s) => sum + s.remaining, 0);
                },

                async init() {
                    await this.refreshSlots();
                    await this.refreshHolds();
                },

                occupancyPercent(slot) {
                    if (slot.capacity === 0) return 0;
                    return Math.round(((slot.capacity - slot.remaining) / slot.capacity) * 100);
                },

                formatDate(dateStr) {
                    return new Date(dateStr).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' });
                },

                formatTime(dateStr) {
                    return new Date(dateStr).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                },

                addLog(method, url, status, ok) {
                    this.logs.push({
                        method, url, status, ok,
                        time: new Date().toLocaleTimeString('ru-RU')
                    });
                    if (this.logs.length > 50) this.logs.shift();
                },

                toast(message, type = 'success') {
                    const container = document.getElementById('toast-container');
                    const colors = {
                        success: 'bg-emerald-600/90 border-emerald-500',
                        error: 'bg-red-600/90 border-red-500',
                        warning: 'bg-amber-600/90 border-amber-500',
                        info: 'bg-blue-600/90 border-blue-500',
                    };
                    const icons = {
                        success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>',
                        error: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>',
                        warning: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>',
                        info: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                    };
                    const el = document.createElement('div');
                    el.className = `toast-in flex items-center gap-3 px-4 py-3 rounded-lg border text-white text-sm shadow-xl backdrop-blur-sm ${colors[type]}`;
                    el.innerHTML = `<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">${icons[type]}</svg><span>${message}</span>`;
                    container.appendChild(el);
                    setTimeout(() => { el.className = el.className.replace('toast-in', 'toast-out'); setTimeout(() => el.remove(), 300); }, 3000);
                },

                async api(method, url, headers = {}) {
                    try {
                        const res = await fetch(url, { method, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', ...headers } });
                        const data = await res.json();
                        this.addLog(method, url.replace(location.origin, ''), res.status, res.ok);
                        return { ok: res.ok, status: res.status, data };
                    } catch (e) {
                        this.addLog(method, url, 'ERR', false);
                        return { ok: false, status: 0, data: null };
                    }
                },

                async refreshSlots() {
                    this.loading = true;
                    const res = await this.api('GET', '/api/slots/availability');
                    if (res.ok) this.slots = res.data.data;
                    this.loading = false;
                },

                async refreshHolds() {
                    const res = await this.api('GET', '/api/holds');
                    if (res.ok) this.holds = res.data.data || [];
                },

                async createHold(slotId) {
                    this.idempotencyCounter++;
                    const key = 'dashboard-' + Date.now() + '-' + this.idempotencyCounter;
                    const res = await this.api('POST', '/api/slots/' + slotId + '/hold', { 'Idempotency-Key': key });
                    if (res.ok || res.status === 201) {
                        this.toast('Hold создан для слота #' + slotId, 'success');
                    } else if (res.data && res.data.message) {
                        this.toast(res.data.message, 'error');
                    }
                    await this.refreshSlots();
                    await this.refreshHolds();
                },

                async confirmHold(holdId) {
                    const res = await this.api('POST', '/api/holds/' + holdId + '/confirm');
                    if (res.ok) {
                        this.toast('Hold подтверждён', 'success');
                    } else if (res.data && res.data.message) {
                        this.toast(res.data.message, 'error');
                    }
                    await this.refreshSlots();
                    await this.refreshHolds();
                },

                async cancelHold(holdId) {
                    const res = await this.api('DELETE', '/api/holds/' + holdId);
                    if (res.ok) {
                        this.toast('Hold отменён, место возвращено', 'warning');
                    } else if (res.data && res.data.message) {
                        this.toast(res.data.message, 'error');
                    }
                    await this.refreshSlots();
                    await this.refreshHolds();
                },

                async resetDb() {
                    if (!confirm('Сбросить базу данных? Все данные будут удалены.')) return;
                    const res = await this.api('POST', '/api/admin/reset');
                    if (res.ok) {
                        this.holds = [];
                        await this.refreshSlots();
                        this.toast('База данных сброшена', 'info');
                    }
                }
            };
        }
    </script>
</body>
</html>
