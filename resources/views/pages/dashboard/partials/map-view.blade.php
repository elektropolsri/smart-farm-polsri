@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        .dashboard-map-marker {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 9999px;
            background: #0f766e;
            border: 3px solid rgba(255, 255, 255, 0.95);
            box-shadow: 0 10px 25px rgba(15, 118, 110, 0.35);
        }

        .dashboard-map-marker::after {
            content: '';
            position: absolute;
            width: 34px;
            height: 34px;
            border-radius: 9999px;
            border: 1px solid rgba(15, 118, 110, 0.25);
            animation: mapPulse 2.4s ease-out infinite;
        }

        @keyframes mapPulse {
            0% {
                transform: scale(0.55);
                opacity: 0.85;
            }

            100% {
                transform: scale(1.45);
                opacity: 0;
            }
        }

        .leaflet-popup-content-wrapper,
        .leaflet-popup-tip {
            background: transparent;
            box-shadow: none;
        }

        .leaflet-popup-content {
            margin: 0;
            width: 256px !important;
        }

        .leaflet-touch .leaflet-control-attribution {
            display: none !important;
        }

        .dashboard-map-shell.is-fullscreen {
            width: 100vw;
            height: 100vh;
            background: #0f172a;
        }

        .dashboard-map-shell.is-fullscreen #dashboardMap {
            height: 100vh !important;
        }

        .leaflet-control-dashboard-fullscreen a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            background: #fff;
            color: #0f172a;
            text-decoration: none;
            font-size: 16px;
            font-weight: 700;
        }

        .dark .leaflet-control-dashboard-fullscreen a {
            background: #0f172a;
            color: #e2e8f0;
        }
    </style>
@endpush

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">Dashboard Map</h2>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Monitor sensor devices by geographic location</p>
    </div>
    <div class="flex items-center gap-3">
        <span id="mapRealtimeStatus"
            class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-500 transition-all dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
            <span class="h-2 w-2 rounded-full bg-current"></span>
            <span class="status-text">Waiting</span>
        </span>
        <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">
            Last: <span id="mapLastUpdate">—</span>
        </span>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Mapped Sensor Devices</p>
        <p class="mt-3 text-3xl font-black text-slate-900 dark:text-white">{{ $mapSummary['mapped_nodes'] }}</p>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ready to render as Markers.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Need Coordinates</p>
        <p class="mt-3 text-3xl font-black text-slate-900 dark:text-white">{{ $mapSummary['missing_coordinates'] }}</p>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Fill latitude and longitude in Sensor Devices.</p>
    </div>
    {{-- <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Standalone Parameters</p>
        <p class="mt-3 text-3xl font-black text-slate-900 dark:text-white">{{ $mapSummary['standalone_devices'] }}</p>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Not plotted because they are not attached to a sensor
            device.</p>
    </div> --}}
</div>

@if ($mapNodes->isEmpty())
    <div
        class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center dark:border-slate-700 dark:bg-slate-900/50">
        <h3 class="text-lg font-bold text-slate-900 dark:text-white">No sensor device coordinates yet</h3>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Open Sensor Devices management, then fill both
            latitude and longitude to show markers here.</p>
    </div>
@else
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div id="dashboardMapShell"
            class="dashboard-map-shell overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
            data-fullscreen-label-enter="Enter fullscreen" data-fullscreen-label-exit="Exit fullscreen">
            <div id="dashboardMap" class="h-[620px] w-full"></div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Mapped Sensor Devices</h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Click item to focus marker on the map.
                    </p>
                </div>
                <span
                    class="rounded-full bg-primary-50 px-3 py-1 text-[11px] font-bold text-primary-600 dark:bg-primary-500/10 dark:text-primary-300">
                    {{ $mapNodes->count() }} markers
                </span>
            </div>

            <div class="mt-4 space-y-3" id="mapNodeList">
                @foreach ($mapNodes as $node)
                    <button type="button"
                        class="flex w-full items-start justify-between rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-left transition hover:border-primary-300 hover:bg-primary-50/60 dark:border-slate-800 dark:bg-slate-950 dark:hover:border-primary-500/40 dark:hover:bg-primary-500/10"
                        data-node-focus="{{ $node['id'] }}">
                        <div>
                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $node['name'] }}</p>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $node['area_name'] ?? 'Standalone Sensor Device' }}</p>
                        </div>
                        <span
                            class="text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
                            {{ count($node['devices']) }} param
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
@endif

@push('scripts')
    @if ($mapNodes->isNotEmpty())
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script src="https://unpkg.com/leaflet-rotate@0.2.8/dist/leaflet-rotate-src.js"></script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const DEFAULT_MAP_CENTER = [-6.1177473, 106.6656611];
            const DEFAULT_MAP_ZOOM = 16.2;
            const DEFAULT_MAP_BEARING = 21.5;
            const STALE_MS = 5 * 60 * 1000;
            const statusEl = document.getElementById('mapRealtimeStatus');
            const lastUpdateEl = document.getElementById('mapLastUpdate');
            const mapData = @json($mapNodes);
            const socket = window.socket;
            let socketConnected = false;
            let lastGlobalUpdate = null;

            const STATUS_CLASSES = {
                live: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800',
                stale: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800',
                disconnected: 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
                waiting: 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
            };
            const ALL_STATUS_CLASSES = Object.values(STATUS_CLASSES).join(' ').split(' ');
            const deviceNodeMap = new Map();
            const markers = new Map();

            mapData.forEach((node) => {
                node.devices.forEach((device) => {
                    deviceNodeMap.set(String(device.id), node.id);
                    if (device.latest_received_at) {
                        const parsed = new Date(device.latest_received_at);
                        if (!lastGlobalUpdate || parsed > lastGlobalUpdate) {
                            lastGlobalUpdate = parsed;
                        }
                    }
                });
            });

            function formatDateTime(value) {
                if (!value) {
                    return 'Waiting...';
                }

                return new Date(value).toLocaleString('en-CA', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).replace(',', '');
            }

            function setStatus(statusKey, text) {
                if (!statusEl) {
                    return;
                }

                ALL_STATUS_CLASSES.forEach((cls) => {
                    if (cls) {
                        statusEl.classList.remove(cls);
                    }
                });
                STATUS_CLASSES[statusKey].split(' ').forEach((cls) => statusEl.classList.add(cls));
                const label = statusEl.querySelector('.status-text');
                if (label) {
                    label.textContent = text;
                }
            }

            function updateStatus() {
                if (!statusEl || !lastUpdateEl) {
                    return;
                }

                if (!socketConnected) {
                    setStatus('disconnected', 'Disconnected');
                    return;
                }

                if (!lastGlobalUpdate) {
                    setStatus('waiting', 'No data');
                    return;
                }

                const diff = Date.now() - lastGlobalUpdate.getTime();
                setStatus(diff > STALE_MS ? 'stale' : 'live', diff > STALE_MS ? 'Stale' : 'Live');
                lastUpdateEl.textContent = formatDateTime(lastGlobalUpdate.toISOString());
            }

            function deviceIcon(type) {
                return type === 'level' ? '🌊' : '🌧️';
            }

            function renderPopupContent(node) {
                const rows = node.devices.map((device) => {
                    const valueText = device.latest_value === null ? '—' : Number(device.latest_value)
                        .toFixed(2);
                    return `
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-2 dark:border-slate-700 dark:bg-slate-900/70">
                            <div class="min-w-0">
                                <p class="text-[12px] font-bold leading-snug text-slate-900 dark:text-white">${deviceIcon(device.type)} ${device.name}</p>
                                <p class="mt-0.5 text-[10px] font-mono text-slate-400 dark:text-slate-500">${formatDateTime(device.latest_received_at)}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[17px] font-black text-slate-900 dark:text-white">${valueText}</p>
                                <p class="text-[9px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">${device.unit || ''}</p>
                            </div>
                        </div>
                    `;
                }).join('');

                return `
                    <div class="rounded-[18px] border border-slate-200 bg-slate-50 p-3 shadow-2xl dark:border-slate-700 dark:bg-slate-950">
                        <div class="mb-2.5 flex items-start justify-between gap-2">
                            <div>
                                <p class="text-[14px] font-black leading-tight text-slate-900 dark:text-white">${node.name}</p>
                                <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">${node.area_name || 'Standalone Sensor Device'}</p>
                            </div>
                            <a href="${node.detail_url}" class="inline-flex rounded-lg bg-primary-500 px-2 py-1.5 text-[10px] font-bold text-white hover:bg-primary-600" style="color: white !important;">
                                Open Detail
                            </a>
                        </div>
                        <div class="space-y-2">${rows}</div>
                    </div>
                `;
            }

            if (mapData.length && window.L) {
                const mapShell = document.getElementById('dashboardMapShell');
                const map = L.map('dashboardMap', {
                    zoomControl: true,
                    scrollWheelZoom: true,
                    zoomSnap: 0.25,
                    rotate: true,
                    bearing: DEFAULT_MAP_BEARING,
                    touchRotate: true,
                    shiftKeyRotate: true,
                    rotateControl: {
                        closeOnZeroBearing: false
                    }
                });

                map.setView(DEFAULT_MAP_CENTER, DEFAULT_MAP_ZOOM);

                if (typeof map.setBearing === 'function') {
                    map.setBearing(DEFAULT_MAP_BEARING);
                }

                const FullscreenControl = L.Control.extend({
                    options: {
                        position: 'topleft'
                    },

                    onAdd() {
                        const container = L.DomUtil.create('div',
                            'leaflet-bar leaflet-control leaflet-control-dashboard-fullscreen');
                        const link = L.DomUtil.create('a', '', container);
                        link.href = '#';
                        link.innerHTML = '&#x26F6;';
                        link.setAttribute('role', 'button');
                        link.setAttribute('aria-label', mapShell?.dataset.fullscreenLabelEnter ||
                            'Enter fullscreen');
                        link.title = mapShell?.dataset.fullscreenLabelEnter || 'Enter fullscreen';

                        L.DomEvent.disableClickPropagation(container);
                        L.DomEvent.on(link, 'click', function(event) {
                            L.DomEvent.stop(event);
                            toggleFullscreen();
                        });

                        return container;
                    }
                });

                map.addControl(new FullscreenControl());

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                mapData.forEach((node) => {
                    const marker = L.marker([node.latitude, node.longitude], {
                        icon: L.divIcon({
                            className: '',
                            html: '<span class="dashboard-map-marker"></span>',
                            iconSize: [18, 18],
                            iconAnchor: [9, 9],
                            popupAnchor: [0, -12]
                        })
                    }).addTo(map);

                    marker.bindPopup(renderPopupContent(node), {
                        closeButton: false,
                        maxWidth: 360,
                        className: 'dashboard-leaflet-popup'
                    });

                    markers.set(String(node.id), marker);
                });

                function updateFullscreenControl() {
                    const button = document.querySelector('.leaflet-control-dashboard-fullscreen a');
                    const isFullscreen = document.fullscreenElement === mapShell;

                    mapShell?.classList.toggle('is-fullscreen', isFullscreen);

                    if (!button) {
                        return;
                    }

                    button.innerHTML = isFullscreen ? '&#x2715;' : '&#x26F6;';
                    button.title = isFullscreen ? (mapShell?.dataset.fullscreenLabelExit ||
                        'Exit fullscreen') : (mapShell?.dataset.fullscreenLabelEnter ||
                        'Enter fullscreen');
                    button.setAttribute('aria-label', button.title);

                    window.setTimeout(() => {
                        map.invalidateSize();
                    }, 120);
                }

                function toggleFullscreen() {
                    if (!mapShell) {
                        return;
                    }

                    if (document.fullscreenElement === mapShell) {
                        document.exitFullscreen?.();
                        return;
                    }

                    mapShell.requestFullscreen?.();
                }

                document.addEventListener('fullscreenchange', updateFullscreenControl);
                updateFullscreenControl();

                document.querySelectorAll('[data-node-focus]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const marker = markers.get(button.dataset.nodeFocus);
                        if (!marker) {
                            return;
                        }

                        map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 14), {
                            duration: 0.7
                        });
                        marker.openPopup();
                    });
                });

                function refreshPopup(nodeId) {
                    const node = mapData.find((item) => String(item.id) === String(nodeId));
                    const marker = markers.get(String(nodeId));
                    if (!node || !marker) {
                        return;
                    }

                    marker.setPopupContent(renderPopupContent(node));
                    if (marker.isPopupOpen()) {
                        marker.openPopup();
                    }
                }

                if (socket) {
                    if (socket.connected) {
                        socketConnected = true;
                        updateStatus();
                    }

                    socket.on('connect', () => {
                        socketConnected = true;
                        updateStatus();
                    });

                    socket.on('disconnect', () => {
                        socketConnected = false;
                        updateStatus();
                    });

                    socket.on('sensor_data', function(data) {
                        const nodeId = deviceNodeMap.get(String(data.deviceId));
                        if (!nodeId) {
                            return;
                        }

                        const node = mapData.find((item) => String(item.id) === String(nodeId));
                        const device = node?.devices.find((item) => String(item.id) === String(data
                            .deviceId));
                        if (!device) {
                            return;
                        }

                        device.latest_value = data.value !== undefined && data.value !== null ? parseFloat(
                            data.value) : device.latest_value;
                        device.latest_received_at = data.receivedAt || new Date().toISOString();
                        lastGlobalUpdate = new Date(device.latest_received_at);
                        refreshPopup(nodeId);
                        updateStatus();
                    });
                }

                updateStatus();
                setInterval(updateStatus, 30 * 1000);
            } else {
                updateStatus();
            }
        });
    </script>
@endpush
