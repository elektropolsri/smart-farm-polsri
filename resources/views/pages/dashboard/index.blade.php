<x-app-layout>
    @push('styles')
        <style>
            /* Animations only — everything else is Tailwind */
            @keyframes dataFlash {
                0% {
                    background-color: rgba(34, 197, 94, 0.12);
                }

                100% {
                    background-color: transparent;
                }
            }

            .sensor-row-flash {
                animation: dataFlash 0.8s ease-out;
            }

            @keyframes pulse-soft {

                0%,
                100% {
                    opacity: 1;
                }

                50% {
                    opacity: 0.5;
                }
            }

            .animate-pulse-soft {
                animation: pulse-soft 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
            }
        </style>
    @endpush

    {{-- ═══ Page Header ═══ --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Dashboard</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Real-time sensor monitoring overview</p>
        </div>
        <div class="flex items-center gap-3">
            {{-- Status Pill --}}
            <span id="realtimeStatus"
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold border transition-all
                bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">
                <span class="w-2 h-2 rounded-full bg-current status-dot"></span>
                <span class="status-text">Waiting</span>
            </span>
            <span class="text-[11px] text-slate-400 dark:text-slate-500 font-mono">
                Last: <span id="lastUpdate">—</span>
            </span>
        </div>
    </div>

    {{-- ═══ Content Area ═══ --}}
    <div class="mt-6">
        {{-- Search Bar --}}
        <div class="flex justify-start md:justify-end mb-5">
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text"
                    class="block w-full pl-11 pr-10 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 outline-none focus:ring-2 focus:ring-primary-500/30 focus:border-primary-500 transition-all shadow-sm"
                    placeholder="Search devices..." data-device-search>
                <button type="button"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center opacity-0 pointer-events-none text-slate-400 hover:text-red-500 transition-all duration-200"
                    data-clear-search>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Device Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" data-device-grid>
            @forelse ($sensorCards as $card)
                <a href="{{ route('nodes.show', $card['id']) }}"
                    class="group bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden"
                    data-node-name="{{ strtolower($card['name']) }}">

                    {{-- Node Header --}}
                    @if ($card['is_standalone'])
                        <div
                            class="px-5 py-3.5 bg-slate-50/80 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
                                        <span class="text-sm">🖥️</span>
                                    </div>
                                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">{{ $card['name'] }}
                                    </h3>
                                </div>
                                <span
                                    class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Standalone</span>
                            </div>
                        </div>
                    @else
                        <div
                            class="block px-5 py-3.5 bg-slate-50/80 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800/70 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
                                        <span class="text-sm">🖥️</span>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-sm text-slate-900 dark:text-white">{{ $card['name'] }}
                                        </h3>
                                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                            Open sensor device detail</p>
                                    </div>
                                </div>
                                <span
                                    class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ $card['devices']->count() }}
                                    parameter{{ $card['devices']->count() > 1 ? 's' : '' }}</span>
                            </div>
                        </div>
                    @endif

                    {{-- Sensor Rows --}}
                    <div class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @foreach ($card['devices'] as $device)
                            <div class="sensor-row flex items-center justify-between gap-3 px-5 py-3.5 transition-colors duration-300"
                                data-device-id="{{ $device->id }}" data-device-name="{{ strtolower($device->name) }}">

                                {{-- Left: Sensor info --}}
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <span
                                        class="text-lg flex-shrink-0">{{ $device->type === 'level' ? '🌊' : '🌧️' }}</span>
                                    <div class="min-w-0 flex flex-col justify-center flex-1 pr-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p
                                                class="device-name text-sm font-semibold text-slate-900 dark:text-white truncate max-w-full">
                                                {{ $device->name }}</p>
                                        </div>
                                        <p class="timestamp-value text-[10px] text-slate-400 dark:text-slate-500 mt-0.5 font-mono"
                                            data-time="{{ $device->latestReading ? $device->latestReading->received_at : '' }}">
                                            {{ $device->latestReading ? \Carbon\Carbon::parse($device->latestReading->received_at)->format('Y-m-d H:i:s') : 'Waiting...' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Right: Value + Unit --}}
                                <div class="flex items-baseline gap-1 flex-shrink-0">
                                    <span
                                        class="sensor-value text-2xl font-black text-slate-900 dark:text-white tabular-nums">
                                        {{ $device->latestReading ? number_format($device->latestReading->value, 2) : '—' }}
                                    </span>
                                    <span
                                        class="text-xs font-medium text-slate-400 dark:text-slate-500">{{ $device->unit }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </a>
            @empty
                <div class="col-span-full text-center py-16">
                    <div
                        class="w-16 h-16 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400 text-lg font-bold">No active devices found</p>
                    <p class="text-slate-400 dark:text-slate-500 text-sm mt-1">Add devices in the
                        <a href="{{ route('devices.index') }}"
                            class="text-primary-500 hover:underline font-semibold">Sensor Inventory</a> page.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- No Search Results --}}
        <div class="hidden mt-6 text-center py-12 bg-slate-50 dark:bg-slate-900/50 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700"
            data-no-results>
            <svg class="mx-auto w-12 h-12 text-slate-300 dark:text-slate-600 mb-4" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <h3 class="text-sm font-bold text-slate-700 dark:text-slate-300">No devices found</h3>
            <p class="mt-1 text-sm text-slate-400 dark:text-slate-500">Try searching with different keywords</p>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const STALE_MS = 5 * 60 * 1000;
                let socketConnected = false;
                let lastGlobalUpdate = null;

                // Status pill CSS classes map
                const STATUS_CLASSES = {
                    live: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800',
                    stale: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800',
                    disconnected: 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
                    waiting: 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
                };
                const ALL_STATUS_CLASSES = Object.values(STATUS_CLASSES).join(' ').split(' ');

                // Sync initial DOM dates to find real lastGlobalUpdate from seeded state
                const allTimestamps = document.querySelectorAll('.timestamp-value[data-time]');
                allTimestamps.forEach(el => {
                    const timeStr = el.getAttribute('data-time');
                    if (timeStr) {
                        const d = new Date(timeStr);
                        if (!lastGlobalUpdate || d > lastGlobalUpdate) {
                            lastGlobalUpdate = d;
                        }
                    }
                });

                // Search functionality
                const searchInput = document.querySelector('[data-device-search]');
                const clearButton = document.querySelector('[data-clear-search]');
                const noResultsDiv = document.querySelector('[data-no-results]');
                const deviceGrid = document.querySelector('[data-device-grid]');

                function performSearch() {
                    const searchTerm = searchInput.value.toLowerCase().trim();
                    const nodeCards = deviceGrid.querySelectorAll('[data-node-name]');
                    let visibleCount = 0;

                    nodeCards.forEach(nodeCard => {
                        const nodeName = nodeCard.getAttribute('data-node-name') || '';
                        const sensorRows = nodeCard.querySelectorAll('.sensor-row');
                        let nodeHasMatch = nodeName.includes(searchTerm);

                        sensorRows.forEach(row => {
                            const sensorName = row.getAttribute('data-device-name') || '';
                            if (sensorName.includes(searchTerm)) {
                                nodeHasMatch = true;
                            }
                        });

                        if (nodeHasMatch || searchTerm === '') {
                            nodeCard.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            nodeCard.classList.add('hidden');
                        }
                    });

                    if (visibleCount === 0 && searchTerm !== '') {
                        noResultsDiv.classList.remove('hidden');
                    } else {
                        noResultsDiv.classList.add('hidden');
                    }

                    if (searchTerm !== '') {
                        clearButton.style.opacity = '1';
                        clearButton.style.pointerEvents = 'auto';
                    } else {
                        clearButton.style.opacity = '0';
                        clearButton.style.pointerEvents = 'none';
                    }
                }

                searchInput.addEventListener('input', performSearch);
                searchInput.addEventListener('keyup', performSearch);
                clearButton.addEventListener('click', function() {
                    searchInput.value = '';
                    searchInput.focus();
                    performSearch();
                });
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        searchInput.value = '';
                        performSearch();
                        searchInput.blur();
                    }
                });

                function setStatusPill(el, statusKey, text) {
                    ALL_STATUS_CLASSES.forEach(cls => {
                        if (cls) el.classList.remove(cls);
                    });
                    STATUS_CLASSES[statusKey].split(' ').forEach(cls => el.classList.add(cls));
                    const label = el.querySelector('.status-text');
                    if (label) label.textContent = text;
                }

                function formatLastUpdate(date) {
                    return date.toLocaleString('en-CA', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    }).replace(',', '');
                }

                function updateGlobalStatus() {
                    const statusEl = document.getElementById('realtimeStatus');
                    const lastUpdateEl = document.getElementById('lastUpdate');
                    if (!statusEl || !lastUpdateEl) return;

                    if (!socketConnected) {
                        setStatusPill(statusEl, 'disconnected', 'Disconnected');
                        return;
                    }

                    if (!lastGlobalUpdate) {
                        setStatusPill(statusEl, 'waiting', 'No data');
                        return;
                    }

                    const diff = Date.now() - lastGlobalUpdate.getTime();
                    if (diff > STALE_MS) {
                        setStatusPill(statusEl, 'stale', 'Stale');
                    } else {
                        setStatusPill(statusEl, 'live', 'Live');
                    }

                    lastUpdateEl.textContent = formatLastUpdate(lastGlobalUpdate);
                }

                // Sensor data handling for real-time dashboard updates
                const socket = window.socket;

                if (socket) {
                    if (socket.connected) {
                        socketConnected = true;
                        updateGlobalStatus();
                    }

                    socket.on('connect', () => {
                        console.log('Dashboard tapping into global socket');
                        socketConnected = true;
                        updateGlobalStatus();
                    });

                    socket.on('disconnect', () => {
                        socketConnected = false;
                        updateGlobalStatus();
                    });

                    socket.on('sensor_data', function(data) {
                        const row = document.querySelector(`.sensor-row[data-device-id="${data.deviceId}"]`);
                        if (row) {
                            const receivedAt = data.receivedAt ? new Date(data.receivedAt) : new Date();
                            lastGlobalUpdate = receivedAt;

                            const valueEl = row.querySelector('.sensor-value');
                            if (valueEl && data.value !== undefined) {
                                valueEl.textContent = parseFloat(data.value).toFixed(2);
                            }

                            const tsEl = row.querySelector('.timestamp-value');
                            if (tsEl) {
                                tsEl.textContent = formatLastUpdate(receivedAt);
                            }

                            row.classList.remove('sensor-row-flash');
                            void row.offsetWidth;
                            row.classList.add('sensor-row-flash');
                            setTimeout(() => row.classList.remove('sensor-row-flash'), 800);

                            if (data.alarmLevel) {
                                const isSafe = data.isFallback === true;
                                const nameContainer = row.querySelector('.device-name').parentElement;
                                let badge = nameContainer.querySelector('.alarm-badge');
                                const color = data.alarmColor || '#ef4444';

                                row.style.transition = 'background-color 0.4s ease';
                                if (valueEl) valueEl.style.transition = 'color 0.3s ease';

                                if (isSafe) {
                                    row.style.backgroundColor = '';
                                    if (valueEl) {
                                        valueEl.style.fontWeight = '700';
                                        valueEl.style.color = '';
                                    }
                                    if (badge) badge.style.display = 'none';
                                } else {
                                    if (!badge) {
                                        badge = document.createElement('span');
                                        badge.className =
                                            'alarm-badge text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide inline-flex w-max flex-shrink-0 items-center gap-1.5 shadow-sm transition-all duration-300';
                                        badge.innerHTML = `
                                            <span class="w-1.5 h-1.5 rounded-full bg-current animate-pulse-soft"></span>
                                            <span class="alarm-badge-text"></span>
                                        `;
                                        row.querySelector('.device-name').after(badge);
                                    }

                                    badge.style.display = 'inline-flex';
                                    badge.querySelector('.alarm-badge-text').textContent = data.alarmLevel;
                                    badge.style.color = color;
                                    badge.style.backgroundColor = color + '25';
                                    badge.style.border = `1px solid ${color}40`;

                                    row.style.backgroundColor = color + '08';
                                    if (valueEl) {
                                        valueEl.style.fontWeight = '700';
                                        valueEl.style.color = color;
                                    }
                                }
                            }
                            updateGlobalStatus();
                        }
                    });
                }

                updateGlobalStatus();
                setInterval(updateGlobalStatus, 30 * 1000);
            })
        </script>
    @endpush
</x-app-layout>
