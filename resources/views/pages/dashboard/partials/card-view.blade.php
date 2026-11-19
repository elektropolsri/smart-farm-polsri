@push('styles')
    <style>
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

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    @php
        $allLatestTimes = collect();
        foreach ($groupedCards as $cardsInArea) {
            foreach ($cardsInArea as $c) {
                foreach ($c['devices'] as $d) {
                    if ($d->latestReading && $d->latestReading->received_at) {
                        $allLatestTimes->push(\Carbon\Carbon::parse($d->latestReading->received_at));
                    }
                }
            }
        }
        $initialGlobalLast = $allLatestTimes->max();
        $isGlobalIdle = !$initialGlobalLast || $initialGlobalLast->diffInSeconds(now()) > 300;
    @endphp
    <div>
        <h2 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">Dashboard</h2>
    </div>
    <div class="flex items-center gap-3">
        <span id="realtimeStatus"
            class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold transition-all {{ $isGlobalIdle ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400' : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-400' }}">
            <span class="status-dot h-2 w-2 rounded-full {{ $isGlobalIdle ? 'bg-red-500' : 'bg-emerald-500 animate-pulse' }}"></span>
            <span class="status-text">{{ $isGlobalIdle ? 'Idle' : 'Live' }}</span>
        </span>
        <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">
            Last: <span id="lastUpdate">{{ $initialGlobalLast ? $initialGlobalLast->format('Y-m-d H:i:s') : '—' }}</span>
        </span>
    </div>
</div>

<div class="mt-4">
    <div class="mb-3 flex justify-start md:justify-end">
        <div class="relative w-full sm:w-72">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input type="text"
                class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-10 text-sm text-slate-900 shadow-sm outline-none transition-all placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/30 dark:border-slate-800 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500"
                placeholder="Search devices..." data-device-search>
            <button type="button"
                class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 opacity-0 transition-all duration-200 hover:text-red-500"
                data-clear-search>
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <div data-device-grid>
        @forelse ($groupedCards as $areaName => $cards)
            @php
                $hideHeader = $groupedCards->count() === 1 && $areaName === 'Unassigned Area';
            @endphp
            <div class="mb-5 last:mb-0 area-group">
                @if (!$hideHeader)
                <div class="flex items-center gap-2.5 mb-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-100 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400">
                        @if($areaName === 'Unassigned Area')
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @else
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        @endif
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">{{ $areaName }}</h3>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $cards->count() }}</span>
                </div>
                @endif

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($cards as $card)
                        @if ($card['is_standalone'])
                            @php
                                $standaloneDevice = $card['devices']->first();
                                $cardLastTime = $standaloneDevice?->latestReading?->received_at ? \Carbon\Carbon::parse($standaloneDevice->latestReading->received_at) : null;
                                $isCardOnline = ($card['is_active'] ?? true) && $cardLastTime && $cardLastTime->diffInSeconds(now()) <= 300;
                            @endphp
                            <div
                                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900"
                                data-node-card
                                data-node-name="{{ strtolower($card['name']) }}"
                                data-last-update="{{ $cardLastTime ? $cardLastTime->toISOString() : '' }}"
                                data-is-active="{{ ($card['is_active'] ?? true) ? '1' : '0' }}">
                                <div class="border-b border-slate-100 bg-slate-50/80 px-4 py-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <div class="node-icon-box flex h-7 w-7 items-center justify-center rounded-lg transition-colors duration-300 {{ $isCardOnline ? 'bg-primary-50 text-primary-500 dark:bg-primary-500/10' : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500' }}">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                                </svg>
                                            </div>
                                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $card['name'] }}</h3>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="card-status-badge inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider transition-all duration-300 {{ $isCardOnline ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400' : 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' }}"
                                                title="{{ $isCardOnline ? 'Sensor AKTIF' : 'Sensor IDLE' }}">
                                                <span class="status-dot h-2 w-2 rounded-full {{ $isCardOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400 dark:bg-slate-500' }}"></span>
                                                <span class="status-label">{{ $isCardOnline ? 'AKTIF' : 'IDLE' }}</span>
                                            </span>
                                            <span
                                                class="text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Standalone</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                    @foreach ($card['devices'] as $device)
                                        <div class="sensor-row px-4 py-2.5 transition-colors duration-300"
                                            data-device-id="{{ $device->id }}" data-device-name="{{ strtolower($device->name) }}"
                                            data-decimal-places="{{ $device->display_decimals ?? '' }}">
                                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1">
                                                <p class="device-name truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $device->name }}</p>
                                                <div class="flex items-baseline justify-self-end gap-1">
                                                <span class="sensor-value text-2xl font-black tabular-nums text-slate-900 dark:text-white">
                                                    @if($device->latestReading)
                                                        @if($device->display_decimals !== null)
                                                            {{ number_format($device->latestReading->value, $device->display_decimals) }}
                                                        @else
                                                            {{ rtrim(rtrim(number_format($device->latestReading->value, 6), '0'), '.') }}
                                                        @endif
                                                    @else
                                                        —
                                                    @endif
                                                </span>
                                                <span class="text-xs font-medium text-slate-400 dark:text-slate-500">{{ $device->unit }}</span>
                                                </div>
                                                <p class="timestamp-value font-mono text-[10px] text-slate-400 dark:text-slate-500"
                                                    data-time="{{ $device->latestReading ? $device->latestReading->received_at : '' }}">
                                                    {{ $device->latestReading ? \Carbon\Carbon::parse($device->latestReading->received_at)->format('Y-m-d H:i:s') : 'Waiting...' }}
                                                </p>
                                                <p class="max-w-48 truncate justify-self-end text-right text-[11px] text-slate-500 dark:text-slate-400" title="{{ $device->notes }}">{{ $device->notes ?: '—' }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @php
                                $cardLastTime = $card['devices']->pluck('latestReading.received_at')->filter()->map(fn($t) => \Carbon\Carbon::parse($t))->max();
                                $isCardOnline = ($card['is_active'] ?? true) && $cardLastTime && $cardLastTime->diffInSeconds(now()) <= 300;
                            @endphp
                            <a href="{{ route('nodes.show', $card['id']) }}"
                                class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900"
                                data-node-card
                                data-node-name="{{ strtolower($card['name']) }}"
                                data-last-update="{{ $cardLastTime ? $cardLastTime->toISOString() : '' }}"
                                data-is-active="{{ ($card['is_active'] ?? true) ? '1' : '0' }}">
                                <div
                                    class="block border-b border-slate-100 bg-slate-50/80 px-4 py-2.5 transition-colors hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800/70">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <div class="node-icon-box flex h-7 w-7 items-center justify-center rounded-lg transition-colors duration-300 {{ $isCardOnline ? 'bg-primary-50 text-primary-500 dark:bg-primary-500/10' : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500' }}">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                                </svg>
                                            </div>
                                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $card['name'] }}</h3>
                                        </div>
                                        <span class="card-status-badge inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider transition-all duration-300 {{ $isCardOnline ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400' : 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' }}"
                                            title="{{ $isCardOnline ? 'Sensor AKTIF' : 'Sensor IDLE' }}">
                                            <span class="status-dot h-2 w-2 rounded-full {{ $isCardOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400 dark:bg-slate-500' }}"></span>
                                            <span class="status-label">{{ $isCardOnline ? 'AKTIF' : 'IDLE' }}</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                    @foreach ($card['devices'] as $device)
                                        <div class="sensor-row px-4 py-2.5 transition-colors duration-300"
                                            data-device-id="{{ $device->id }}" data-device-name="{{ strtolower($device->name) }}"
                                            data-decimal-places="{{ $device->display_decimals ?? '' }}">
                                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1">
                                                <p class="device-name truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $device->name }}</p>
                                                <div class="flex items-baseline justify-self-end gap-1">
                                                <span class="sensor-value text-2xl font-black tabular-nums text-slate-900 dark:text-white">
                                                    @if($device->latestReading)
                                                        @if($device->display_decimals !== null)
                                                            {{ number_format($device->latestReading->value, $device->display_decimals) }}
                                                        @else
                                                            {{ rtrim(rtrim(number_format($device->latestReading->value, 6), '0'), '.') }}
                                                        @endif
                                                    @else
                                                        —
                                                    @endif
                                                </span>
                                                <span class="text-xs font-medium text-slate-400 dark:text-slate-500">{{ $device->unit }}</span>
                                                </div>
                                                <p class="timestamp-value font-mono text-[10px] text-slate-400 dark:text-slate-500"
                                                    data-time="{{ $device->latestReading ? $device->latestReading->received_at : '' }}">
                                                    {{ $device->latestReading ? \Carbon\Carbon::parse($device->latestReading->received_at)->format('Y-m-d H:i:s') : 'Waiting...' }}
                                                </p>
                                                <p class="max-w-48 truncate justify-self-end text-right text-[11px] text-slate-500 dark:text-slate-400" title="{{ $device->notes }}">{{ $device->notes ?: '—' }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center">
                <div
                    class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800">
                    <svg class="h-8 w-8 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <p class="text-lg font-bold text-slate-500 dark:text-slate-400">No active devices found</p>
                <p class="mt-1 text-sm text-slate-400 dark:text-slate-500">Add devices in the
                    <a href="{{ route('devices.index') }}" class="font-semibold text-primary-500 hover:underline">Sensor Inventory</a> page.
                </p>
            </div>
        @endforelse
    </div>

    <div class="mt-6 hidden rounded-2xl border border-dashed border-slate-300 bg-slate-50 py-12 text-center dark:border-slate-700 dark:bg-slate-900/50"
        data-no-results>
        <svg class="mx-auto mb-4 h-12 w-12 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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

            const STATUS_CLASSES = {
                live: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800',
                stale: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800',
                disconnected: 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
                waiting: 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
            };
            const ALL_STATUS_CLASSES = Object.values(STATUS_CLASSES).join(' ').split(' ');

            document.querySelectorAll('.timestamp-value[data-time]').forEach((el) => {
                const timeStr = el.getAttribute('data-time');
                if (timeStr) {
                    const parsed = new Date(timeStr);
                    if (!lastGlobalUpdate || parsed > lastGlobalUpdate) {
                        lastGlobalUpdate = parsed;
                    }
                }
            });

            const searchInput = document.querySelector('[data-device-search]');
            const clearButton = document.querySelector('[data-clear-search]');
            const noResultsDiv = document.querySelector('[data-no-results]');
            const deviceGrid = document.querySelector('[data-device-grid]');

            function performSearch() {
                const searchTerm = searchInput.value.toLowerCase().trim();
                const nodeCards = deviceGrid.querySelectorAll('[data-node-name]');
                let visibleCount = 0;

                nodeCards.forEach((nodeCard) => {
                    const nodeName = nodeCard.getAttribute('data-node-name') || '';
                    const sensorRows = nodeCard.querySelectorAll('.sensor-row');
                    const statusLabel = nodeCard.querySelector('.card-status-badge .status-label');
                    const statusText = statusLabel ? statusLabel.textContent.toLowerCase() : '';
                    let nodeHasMatch = nodeName.includes(searchTerm) || statusText.includes(searchTerm);

                    sensorRows.forEach((row) => {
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

                // Hide area groups if all their cards are hidden
                deviceGrid.querySelectorAll('.area-group').forEach((group) => {
                    const hasVisibleCards = Array.from(group.querySelectorAll('[data-node-name]')).some(card => !card.classList.contains('hidden'));
                    if (hasVisibleCards) {
                        group.classList.remove('hidden');
                    } else {
                        group.classList.add('hidden');
                    }
                });

                noResultsDiv.classList.toggle('hidden', !(visibleCount === 0 && searchTerm !== ''));
                clearButton.style.opacity = searchTerm !== '' ? '1' : '0';
                clearButton.style.pointerEvents = searchTerm !== '' ? 'auto' : 'none';
            }

            searchInput?.addEventListener('input', performSearch);
            searchInput?.addEventListener('keyup', performSearch);
            clearButton?.addEventListener('click', function() {
                searchInput.value = '';
                searchInput.focus();
                performSearch();
            });
            searchInput?.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    performSearch();
                    searchInput.blur();
                }
            });

            function setStatusPill(el, statusKey, text) {
                ALL_STATUS_CLASSES.forEach((cls) => {
                    if (cls) {
                        el.classList.remove(cls);
                    }
                });

                STATUS_CLASSES[statusKey].split(' ').forEach((cls) => el.classList.add(cls));
                const label = el.querySelector('.status-text');
                if (label) {
                    label.textContent = text;
                }
                const dot = el.querySelector('.status-dot');
                if (dot) {
                    if (statusKey === 'live') {
                        dot.className = 'status-dot h-2 w-2 rounded-full bg-emerald-500 animate-pulse';
                    } else if (statusKey === 'stale') {
                        dot.className = 'status-dot h-2 w-2 rounded-full bg-red-500';
                    } else {
                        dot.className = 'status-dot h-2 w-2 rounded-full bg-current';
                    }
                }
            }

            function updateCardStatus(card, isOnline) {
                const badge = card.querySelector('.card-status-badge');
                const iconBox = card.querySelector('.node-icon-box');
                if (!badge) return;

                const dot = badge.querySelector('.status-dot');
                const label = badge.querySelector('.status-label');

                if (isOnline) {
                    badge.className = 'card-status-badge inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-700 transition-all duration-300 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400';
                    if (dot) {
                        dot.className = 'status-dot h-2 w-2 rounded-full bg-emerald-500 animate-pulse';
                    }
                    if (label) {
                        label.textContent = 'AKTIF';
                    }
                    badge.setAttribute('title', 'Sensor AKTIF');
                    if (iconBox) {
                        iconBox.className = 'node-icon-box flex h-7 w-7 items-center justify-center rounded-lg transition-colors duration-300 bg-primary-50 text-primary-500 dark:bg-primary-500/10';
                    }
                } else {
                    badge.className = 'card-status-badge inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-slate-600 transition-all duration-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400';
                    if (dot) {
                        dot.className = 'status-dot h-2 w-2 rounded-full bg-slate-400 dark:bg-slate-500';
                    }
                    if (label) {
                        label.textContent = 'IDLE';
                    }
                    badge.setAttribute('title', 'Sensor IDLE');
                    if (iconBox) {
                        iconBox.className = 'node-icon-box flex h-7 w-7 items-center justify-center rounded-lg transition-colors duration-300 bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500';
                    }
                }
            }

            function updateAllCardsStatus() {
                const now = Date.now();
                document.querySelectorAll('[data-node-card]').forEach((card) => {
                    const isActive = card.getAttribute('data-is-active') !== '0';
                    const lastUpdateStr = card.getAttribute('data-last-update');
                    let isOnline = false;

                    if (isActive && lastUpdateStr) {
                        const lastUpdate = new Date(lastUpdateStr);
                        if (!isNaN(lastUpdate.getTime())) {
                            const diff = now - lastUpdate.getTime();
                            isOnline = diff <= STALE_MS;
                        }
                    }

                    updateCardStatus(card, isOnline);
                });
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
                if (!statusEl || !lastUpdateEl) {
                    return;
                }

                if (!socketConnected) {
                    setStatusPill(statusEl, 'disconnected', 'Disconnected');
                    return;
                }

                if (!lastGlobalUpdate) {
                    setStatusPill(statusEl, 'waiting', 'No data');
                    return;
                }

                const diff = Date.now() - lastGlobalUpdate.getTime();
                setStatusPill(statusEl, diff > STALE_MS ? 'stale' : 'live', diff > STALE_MS ? 'Idle' : 'Live');
                lastUpdateEl.textContent = formatLastUpdate(lastGlobalUpdate);
            }

            const socket = window.socket;

            if (socket) {
                if (socket.connected) {
                    socketConnected = true;
                    updateGlobalStatus();
                }

                socket.on('connect', () => {
                    socketConnected = true;
                    updateGlobalStatus();
                });

                socket.on('disconnect', () => {
                    socketConnected = false;
                    updateGlobalStatus();
                });

                socket.on('sensor_data', function(data) {
                    const row = document.querySelector(`.sensor-row[data-device-id="${data.deviceId}"]`);
                    if (!row) {
                        return;
                    }

                    const receivedAt = data.receivedAt ? new Date(data.receivedAt) : new Date();
                    lastGlobalUpdate = receivedAt;

                    const valueEl = row.querySelector('.sensor-value');
                    if (valueEl && data.value !== undefined) {
                        const dp = data.displayDecimals ?? row.getAttribute('data-decimal-places');
                        const num = parseFloat(data.value);
                        if (dp !== null && dp !== '' && dp !== undefined) {
                            valueEl.textContent = num.toFixed(parseInt(dp));
                        } else {
                            valueEl.textContent = String(num);
                        }
                    }

                    const tsEl = row.querySelector('.timestamp-value');
                    if (tsEl) {
                        tsEl.textContent = formatLastUpdate(receivedAt);
                        tsEl.dataset.time = receivedAt.toISOString();
                    }

                    row.classList.remove('sensor-row-flash');
                    void row.offsetWidth;
                    row.classList.add('sensor-row-flash');
                    setTimeout(() => row.classList.remove('sensor-row-flash'), 800);

                    const card = row.closest('[data-node-card]');
                    if (card) {
                        card.setAttribute('data-last-update', receivedAt.toISOString());
                        updateCardStatus(card, true);
                    }

                    if (data.alarmLevel) {
                        const isSafe = data.isFallback === true;
                        const nameContainer = row.querySelector('.device-name').parentElement;
                        let badge = nameContainer.querySelector('.alarm-badge');
                        const color = data.alarmColor || '#ef4444';

                        row.style.transition = 'background-color 0.4s ease';
                        if (valueEl) {
                            valueEl.style.transition = 'color 0.3s ease';
                        }

                        if (isSafe) {
                            row.style.backgroundColor = '';
                            if (valueEl) {
                                valueEl.style.fontWeight = '700';
                                valueEl.style.color = '';
                            }
                            if (badge) {
                                badge.style.display = 'none';
                            }
                        } else {
                            if (!badge) {
                                badge = document.createElement('span');
                                badge.className =
                                    'alarm-badge inline-flex w-max flex-shrink-0 items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide shadow-sm transition-all duration-300';
                                badge.innerHTML = `
                                    <span class="h-1.5 w-1.5 rounded-full bg-current animate-pulse-soft"></span>
                                    <span class="alarm-badge-text"></span>
                                `;
                                row.querySelector('.device-name').after(badge);
                            }

                            badge.style.display = 'inline-flex';
                            badge.querySelector('.alarm-badge-text').textContent = data.alarmLevel;
                            badge.style.color = color;
                            badge.style.backgroundColor = `${color}25`;
                            badge.style.border = `1px solid ${color}40`;

                            row.style.backgroundColor = `${color}08`;
                            if (valueEl) {
                                valueEl.style.fontWeight = '700';
                                valueEl.style.color = color;
                            }
                        }
                    }

                    updateGlobalStatus();
                });
            }

            updateGlobalStatus();
            updateAllCardsStatus();
            setInterval(function() {
                updateGlobalStatus();
                updateAllCardsStatus();
            }, 15 * 1000);
        });
    </script>
@endpush
