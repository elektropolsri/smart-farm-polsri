<x-app-layout>
    @push('styles')
        <style>
            .node-card {
                transition: all 0.2s ease;
            }

            .node-card:hover {
                transform: translateY(-2px);
            }

            .search-container {
                position: relative;
            }

            .search-input {
                transition: all 0.2s ease;
            }

            .search-input:focus {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            }

            .search-clear-btn {
                transition: all 0.2s ease;
            }

            .search-clear-btn:hover {
                background-color: rgba(239, 68, 68, 0.1);
            }

            .node-card.hidden {
                display: none;
            }

            .no-results {
                animation: fadeIn 0.3s ease;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @keyframes dataFlash {
                0% { background-color: rgba(34, 197, 94, 0.15); }
                100% { background-color: transparent; }
            }

            .sensor-row-flash {
                animation: dataFlash 0.8s ease-out;
            }

            .status-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 10px;
                border-radius: 9999px;
                font-size: 12px;
                font-weight: 600;
                border: 1px solid transparent;
            }

            .status-live {
                color: #166534;
                background: #dcfce7;
                border-color: #86efac;
            }

            .status-stale {
                color: #991b1b;
                background: #fee2e2;
                border-color: #fecaca;
            }

            .status-disconnected {
                color: #374151;
                background: #e5e7eb;
                border-color: #d1d5db;
            }

            .status-waiting {
                color: #1f2937;
                background: #f3f4f6;
                border-color: #e5e7eb;
            }

            .status-dot {
                width: 8px;
                height: 8px;
                border-radius: 9999px;
                background: currentColor;
            }

            .sensor-row {
                transition: background-color 0.3s ease;
                border-radius: 8px;
                padding: 12px 16px;
            }

            .sensor-row:not(:last-child) {
                border-bottom: 1px solid rgba(229, 231, 235, 0.5);
            }

            .dark .sensor-row:not(:last-child) {
                border-bottom-color: rgba(55, 65, 81, 0.5);
            }

            .sensor-value {
                font-size: 1.5rem;
                font-weight: 700;
                line-height: 1.2;
                font-variant-numeric: tabular-nums;
            }

            .sensor-unit {
                font-size: 0.75rem;
                font-weight: 500;
                opacity: 0.7;
            }
        </style>
    @endpush

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Dashboard</h2>
        <div class="flex items-center gap-3">
            <span id="realtimeStatus" class="status-pill status-waiting">
                <span class="status-dot"></span>
                <span class="status-text">Waiting</span>
            </span>
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Last update: <span id="lastUpdate">—</span>
            </span>
        </div>
    </div>

    <div class="mt-5">
        <div class="search-container flex justify-start md:justify-end mb-4">
            <div class="relative w-full md:w-auto">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text"
                    class="search-input block w-full sm:w-64 pl-10 pr-10 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent"
                    placeholder="Search devices..." data-device-search>
                <button type="button"
                    class="search-clear-btn absolute inset-y-0 right-0 pr-3 flex items-center opacity-0 pointer-events-none text-gray-400 hover:text-red-500 transition-all duration-200"
                    data-clear-search>
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" data-device-grid>
            @forelse ($groupedDevices as $nodeName => $devices)
                <div class="node-card bg-white dark:bg-white/[0.03] rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm hover:shadow-md overflow-hidden"
                    data-node-name="{{ strtolower($nodeName) }}">

                    {{-- Node Header --}}
                    <div class="px-5 py-3 bg-gray-50 dark:bg-white/[0.02] border-b border-gray-200 dark:border-gray-800">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-base">🖥️</span>
                                <h3 class="font-semibold text-sm text-gray-800 dark:text-white">{{ $nodeName }}</h3>
                            </div>
                            <span class="text-xs text-gray-400 dark:text-gray-500">{{ $devices->count() }} sensor{{ $devices->count() > 1 ? 's' : '' }}</span>
                        </div>
                    </div>

                    {{-- Sensor Rows --}}
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($devices as $device)
                            <div class="sensor-row flex items-center justify-between gap-3 px-5 py-3"
                                data-device-id="{{ $device->id }}" data-device-name="{{ strtolower($device->name) }}">

                                {{-- Left: Sensor info --}}
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <span class="text-lg flex-shrink-0">{{ $device->type === 'level' ? '🌊' : '🌧️' }}</span>
                                    <div class="min-w-0">
                                        <p class="device-name text-sm font-medium text-gray-900 dark:text-white truncate">{{ $device->name }}</p>
                                        <p class="timestamp-value text-[11px] text-gray-400 dark:text-gray-500 mt-0.5" 
                                           data-time="{{ $device->latestReading ? $device->latestReading->received_at : '' }}">
                                            {{ $device->latestReading ? \Carbon\Carbon::parse($device->latestReading->received_at)->format('Y-m-d H:i:s') : 'Waiting...' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Right: Value + Unit --}}
                                <div class="flex items-baseline gap-1 flex-shrink-0">
                                    <span class="sensor-value text-gray-900 dark:text-white">
                                        {{ $device->latestReading ? number_format($device->latestReading->value, 2) : '—' }}
                                    </span>
                                    <span class="sensor-unit text-gray-500 dark:text-gray-400">{{ $device->unit }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12">
                    <p class="text-gray-500 dark:text-gray-400 text-lg">No active devices found.</p>
                    <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Add devices in the
                        <a href="{{ route('devices.index') }}" class="text-blue-500 hover:underline">Device Management</a> page.
                    </p>
                </div>
            @endforelse
        </div>

        <div class="no-results hidden mt-4 text-center py-8" data-no-results>
            <div class="text-gray-400 dark:text-gray-500">
                <svg class="mx-auto h-12 w-12 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <h3 class="text-sm font-medium text-gray-900 dark:text-gray-300">No devices found</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Try searching with different keywords</p>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.socket.io/4.7.4/socket.io.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const STALE_MS = 5 * 60 * 1000;
                let socketConnected = false;
                let lastGlobalUpdate = null;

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
                    const nodeCards = deviceGrid.querySelectorAll('.node-card');
                    let visibleCount = 0;

                    nodeCards.forEach(nodeCard => {
                        const nodeName = nodeCard.getAttribute('data-node-name') || '';
                        const sensorRows = nodeCard.querySelectorAll('.sensor-row');
                        let nodeHasMatch = nodeName.includes(searchTerm);

                        // Also check sensor names within this node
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

                function setStatusPill(el, status, text) {
                    el.classList.remove('status-live', 'status-stale', 'status-disconnected', 'status-waiting');
                    el.classList.add(status);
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
                        setStatusPill(statusEl, 'status-disconnected', 'Disconnected');
                        return;
                    }

                    if (!lastGlobalUpdate) {
                        setStatusPill(statusEl, 'status-waiting', 'No data');
                        return;
                    }

                    const diff = Date.now() - lastGlobalUpdate.getTime();
                    if (diff > STALE_MS) {
                        setStatusPill(statusEl, 'status-stale', 'Stale');
                    } else {
                        setStatusPill(statusEl, 'status-live', 'Live');
                    }

                    lastUpdateEl.textContent = formatLastUpdate(lastGlobalUpdate);
                }

                // Socket.IO connection
                const socket = io("{{ env('WEBSOCKET_SERVER_URL') }}", {
                    transports: ['websocket', 'polling'],
                    reconnection: true,
                    reconnectionAttempts: Infinity,
                    reconnectionDelay: 1000,
                    reconnectionDelayMax: 5000,
                    timeout: 20000,
                });

                socket.on('connect', () => {
                    console.log('Socket.IO Connected successfully');
                    socketConnected = true;
                    updateGlobalStatus();
                });

                socket.on('disconnect', () => {
                    console.log('Socket.IO Disconnected');
                    socketConnected = false;
                    updateGlobalStatus();
                });

                socket.on('connect_error', (error) => {
                    console.error('Connection error:', error);
                    socketConnected = false;
                    updateGlobalStatus();
                });

                socket.on('sensor_data', function(data) {
                    // data = { deviceId, deviceName, value, unit, type, receivedAt }
                    const row = document.querySelector(`.sensor-row[data-device-id="${data.deviceId}"]`);

                    if (row) {
                        const receivedAt = data.receivedAt ? new Date(data.receivedAt) : new Date();
                        lastGlobalUpdate = receivedAt;

                        // Update value
                        const valueEl = row.querySelector('.sensor-value');
                        if (valueEl && data.value !== undefined) {
                            valueEl.textContent = parseFloat(data.value).toFixed(2);
                        }

                        // Update timestamp
                        const tsEl = row.querySelector('.timestamp-value');
                        if (tsEl) {
                            tsEl.textContent = formatLastUpdate(receivedAt);
                        }

                        // Flash animation on the sensor row
                        row.classList.remove('sensor-row-flash');
                        void row.offsetWidth;
                        row.classList.add('sensor-row-flash');
                        setTimeout(() => row.classList.remove('sensor-row-flash'), 800);

                        updateGlobalStatus();
                    }
                });

                updateGlobalStatus();
                setInterval(updateGlobalStatus, 30 * 1000);
            })
        </script>
    @endpush
</x-app-layout>
