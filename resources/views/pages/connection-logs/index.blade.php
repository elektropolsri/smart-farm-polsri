<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <style>
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar { width: 6px; height: 6px; }
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-track { background: transparent; }
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            .dark .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #475569; }
        </style>
    @endpush

    <div x-data="{ pageName: `Connection Logs` }">
        <x-breadcrumb />
    </div>

    <!-- Filter Section -->
    <div class="bg-slate-50 dark:bg-slate-900/40 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd" />
                    </svg>
                    Filter Logs
                </h4>
                <p class="text-sm text-slate-500 dark:text-slate-400">Monitor MQTT and WebSocket connection health</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold">
                    Total: {{ count($logs) }} records
                </span>
                @if ($showingToday)
                    <span class="px-3 py-1 bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300 rounded-lg text-xs font-bold animate-pulse">
                        📅 Today Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" method="GET" action="{{ route('connection-logs.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-5 items-end">
            <div class="space-y-2">
                <label for="serviceFilter" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Service</label>
                <select id="serviceFilter" name="service" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                    <option value="all">All Services</option>
                    @foreach ($services as $service)
                        <option value="{{ $service }}" {{ request('service') === $service ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $service)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="eventFilter" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Event</label>
                <select id="eventFilter" name="event" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                    <option value="all">All Events</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" {{ request('event') === $event ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $event)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="startDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Start Date</label>
                <input type="date" id="startDate" name="start_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white"
                    value="{{ request('start_date') }}" placeholder="Select start date">
            </div>

            <div class="space-y-2">
                <label for="endDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">End Date</label>
                <input type="date" id="endDate" name="end_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white"
                    value="{{ request('end_date') }}" placeholder="Select end date">
            </div>

            <div class="flex gap-2">
                <button type="button" id="applyFilter" class="flex-1 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-primary-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm">
                    Apply
                </button>
                <a href="{{ route('connection-logs.index') }}" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm flex items-center justify-center" title="Show today's data">
                    Today
                </a>
            </div>
        </form>
    </div>

    <!-- Table Section -->
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
        <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Connection Health Log</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Track MQTT broker and WebSocket server connectivity events</p>
                </div>
                <button onclick="refreshTable()" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                    <svg class="w-4 h-4 mr-2 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Refresh
                </button>
            </div>
        </div>

        <div class="p-6">
            <div class="overflow-x-auto">
                <table id="connectionLogsTable" class="w-full border-separate border-spacing-y-2">
                    <thead>
                        <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                            <th class="px-4 py-3 text-center w-12">#</th>
                            <th class="px-4 py-3 text-left">Service</th>
                            <th class="px-4 py-3 text-center">Event</th>
                            <th class="px-4 py-3 text-left">Message</th>
                            <th class="px-4 py-3 text-left">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="space-y-4">
                        @foreach ($logs as $index => $log)
                            @php
                                $eventColors = [
                                    'connected'    => ['bg' => 'bg-emerald-100 dark:bg-emerald-900/30', 'text' => 'text-emerald-700 dark:text-emerald-300', 'dot' => 'bg-emerald-500'],
                                    'disconnected' => ['bg' => 'bg-red-100 dark:bg-red-900/30',        'text' => 'text-red-700 dark:text-red-300',        'dot' => 'bg-red-500'],
                                    'error'        => ['bg' => 'bg-red-100 dark:bg-red-900/30',        'text' => 'text-red-700 dark:text-red-300',        'dot' => 'bg-red-500'],
                                    'reconnecting' => ['bg' => 'bg-amber-100 dark:bg-amber-900/30',    'text' => 'text-amber-700 dark:text-amber-300',    'dot' => 'bg-amber-500'],
                                    'offline'      => ['bg' => 'bg-slate-100 dark:bg-slate-800',       'text' => 'text-slate-600 dark:text-slate-400',    'dot' => 'bg-slate-400'],
                                    'shutdown'     => ['bg' => 'bg-purple-100 dark:bg-purple-900/30',  'text' => 'text-purple-700 dark:text-purple-300',  'dot' => 'bg-purple-500'],
                                    'started'      => ['bg' => 'bg-blue-100 dark:bg-blue-900/30',      'text' => 'text-blue-700 dark:text-blue-300',      'dot' => 'bg-blue-500'],
                                ];
                                $color = $eventColors[$log->event] ?? ['bg' => 'bg-slate-100 dark:bg-slate-800', 'text' => 'text-slate-600 dark:text-slate-400', 'dot' => 'bg-slate-400'];

                                $serviceIcons = [
                                    'mqtt_client'      => '📡',
                                    'websocket_server' => '🔌',
                                ];
                                $icon = $serviceIcons[$log->service] ?? '⚙️';
                            @endphp
                            <tr class="group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700">
                                <td class="px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800 font-medium">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-4 border-y border-slate-100 dark:border-slate-800">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center text-lg">
                                            {{ $icon }}
                                        </div>
                                        <span class="text-sm font-bold text-slate-900 dark:text-white">{{ ucwords(str_replace('_', ' ', $log->service)) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest {{ $color['bg'] }} {{ $color['text'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $color['dot'] }}"></span>
                                        {{ $log->event }}
                                    </div>
                                </td>
                                <td class="px-4 py-4 border-y border-slate-100 dark:border-slate-800">
                                    <p class="text-sm text-slate-600 dark:text-slate-400 max-w-md truncate font-medium" title="{{ $log->message }}">
                                        {{ $log->message ?? '—' }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-sm text-slate-500 dark:text-slate-400 rounded-r-xl border-y border-r border-slate-100 dark:border-slate-800 font-mono">
                                    {{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

        <script>
            $(document).ready(function() {
                $('#connectionLogsTable').DataTable({
                    processing: true,
                    pageLength: 25,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                    order: [[4, 'desc']],
                    dom: '<"flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6"<"flex items-center gap-4"lB><"relative"f>>rtip',
                    buttons: [{
                        extend: 'collection',
                        text: '<span class="flex items-center gap-2">📥 Export</span>',
                        className: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-4 py-2 rounded-xl text-sm font-bold border border-slate-200 dark:border-slate-700 hover:bg-slate-200 transition-all',
                        buttons: [
                            { extend: 'copy', text: '📋 Copy', className: 'dt-button' },
                            { extend: 'excel', text: '📊 Excel', className: 'dt-button' },
                            { extend: 'pdf', text: '📄 PDF', className: 'dt-button' }
                        ]
                    }],
                    language: {
                        search: "",
                        searchPlaceholder: "Search logs...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function() {
                        $('.dataTables_filter input').addClass('w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all dark:text-white');
                    }
                });

                flatpickr(".datepicker", { dateFormat: "Y-m-d", allowInput: true });

                $('#applyFilter').on('click', function() {
                    var url = new URL(window.location.href);
                    var serviceFilter = $('#serviceFilter').val();
                    var eventFilter = $('#eventFilter').val();
                    var startDate = $('#startDate').val();
                    var endDate = $('#endDate').val();

                    if (serviceFilter && serviceFilter !== 'all') url.searchParams.set('service', serviceFilter);
                    else url.searchParams.delete('service');

                    if (eventFilter && eventFilter !== 'all') url.searchParams.set('event', eventFilter);
                    else url.searchParams.delete('event');

                    if (startDate) url.searchParams.set('start_date', startDate);
                    else url.searchParams.delete('start_date');

                    if (endDate) url.searchParams.set('end_date', endDate);
                    else url.searchParams.delete('end_date');

                    window.location.href = url.toString();
                });

                window.refreshTable = function() { location.reload(); };
            });
        </script>
    @endpush
</x-app-layout>
