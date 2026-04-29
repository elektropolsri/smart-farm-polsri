<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <style>
            /* Custom Scrollbar for DataTables */
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar { width: 6px; height: 6px; }
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-track { background: transparent; }
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            .dark .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #475569; }
        </style>
    @endpush

    <div x-data="{ pageName: `Alarm Logs` }">
        <x-breadcrumb />
    </div>

    <!-- Backend Filter Section -->
    <div class="bg-slate-50 dark:bg-slate-900/40 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd" />
                    </svg>
                    Filter Data
                </h4>
                <p class="text-sm text-slate-500 dark:text-slate-400">Narrow down your alarm history search</p>
            </div>
            <div class="flex items-center gap-2">
                <span id="totalRecords" class="px-3 py-1 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold">
                    Total: {{ count($logs) }} records
                </span>
                @if ($showingToday ?? false)
                    <span class="px-3 py-1 bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300 rounded-lg text-xs font-bold animate-pulse">
                        📅 Today Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" method="GET" action="{{ route('alarm-logs.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-5 items-end">
            <div class="space-y-2">
                <label for="deviceFilter" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Sensor</label>
                <select id="deviceFilter" name="device_id" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none">
                    <option value="all">All Sensors</option>
                    @foreach ($devices as $device)
                        <option value="{{ $device->id }}" {{ (string) request('device_id') === (string) $device->id ? 'selected' : '' }}>
                            {{ $device->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="startDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Start Date</label>
                <input type="date" id="startDate" name="start_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none"
                    value="{{ request('start_date') }}" placeholder="Select start date">
            </div>

            <div class="space-y-2">
                <label for="endDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">End Date</label>
                <input type="date" id="endDate" name="end_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none"
                    value="{{ request('end_date') }}" placeholder="Select end date">
            </div>

            <div class="flex gap-2">
                <button type="button" id="applyFilter" class="flex-1 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-primary-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm">
                    Apply Filter
                </button>
                <a href="{{ route('alarm-logs.index') }}" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm flex items-center justify-center" title="Show all data">
                    Today
                </a>
            </div>
        </form>

        <div id="filterStatus" class="mt-4 px-4 py-2 bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/20 rounded-lg text-sm text-primary-700 dark:text-primary-400 hidden animate-in slide-in-from-top-2"></div>
    </div>

    <!-- Table Section -->
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
        <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Alarm History</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Detailed log of all sensor threshold violations</p>
                </div>
                <button onclick="refreshTable()" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                    <svg class="w-4 h-4 mr-2 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Refresh Data
                </button>
            </div>
        </div>

        <div class="p-6">
            <div class="overflow-x-auto">
                <table id="alarmLogsTable" class="w-full border-separate border-spacing-y-2">
                    <thead>
                        <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                            <th class="px-4 py-3 text-center w-12">#</th>
                            <th class="px-4 py-3 text-left">Sensor</th>
                            <th class="px-4 py-3 text-center">Alarm Level</th>
                            <th class="px-4 py-3 text-center">Value</th>
                            <th class="px-4 py-3 text-left">Notification Message</th>
                            <th class="px-4 py-3 text-left">Triggered At</th>
                        </tr>
                    </thead>
                    <tbody class="space-y-4">
                        @foreach ($logs as $index => $log)
                            <tr class="group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700">
                                <td class="px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-4 border-y border-slate-100 dark:border-slate-800">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center text-primary-500">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                            </svg>
                                        </div>
                                        <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $log->device->name ?? 'Deleted Sensor' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800">
                                    @php
                                        $level = $log->alarm_level;
                                        $isSafe = strtolower($level) === 'safe';
                                        $color = '#64748b'; // default slate-500
                                        if ($isSafe) {
                                            $color = '#22c55e';
                                        } else {
                                            $rule = $log->device?->alarmRule;
                                            if ($rule && $rule->thresholds) {
                                                $thresholds = is_string($rule->thresholds) ? json_decode($rule->thresholds, true) : $rule->thresholds;
                                                foreach ($thresholds as $t) {
                                                    if (($t['label'] ?? '') === $level) {
                                                        $color = $t['color'] ?? '#64748b';
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    @endphp
                                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border"
                                         style="color: {{ $color }}; background-color: {{ $color }}15; border-color: {{ $color }}30;">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $color }}; box-shadow: 0 0 8px {{ $color }}60;"></span>
                                        {{ $level }}
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800">
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ $log->value }}</span>
                                    <span class="text-[10px] text-slate-400 font-medium ml-0.5">{{ $log->device->unit ?? '' }}</span>
                                </td>
                                <td class="px-4 py-4 border-y border-slate-100 dark:border-slate-800">
                                    <p class="text-sm text-slate-600 dark:text-slate-400 max-w-xs truncate font-medium" title="{{ $log->message }}">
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
                var table = $('#alarmLogsTable').DataTable({
                    processing: true,
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                    order: [[5, 'desc']],
                    dom: '<"flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6"<"flex items-center gap-4"lB><"relative"f>>rtip',
                    buttons: [{
                        extend: 'collection',
                        text: '<span class="flex items-center gap-2">📥 Export Data</span>',
                        className: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-4 py-2 rounded-xl text-sm font-bold border border-slate-200 dark:border-slate-700 hover:bg-slate-200 transition-all',
                        buttons: [
                            { extend: 'copy', text: '📋 Copy', className: 'dt-button' },
                            { extend: 'excel', text: '📊 Excel', className: 'dt-button' },
                            { extend: 'pdf', text: '📄 PDF', className: 'dt-button' },
                            { extend: 'print', text: '🖨️ Print', className: 'dt-button' }
                        ]
                    }],
                    language: {
                        search: "",
                        searchPlaceholder: "Search records...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function() {
                        // Style search input
                        $('.dataTables_filter input').addClass('w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all');
                    }
                });

                flatpickr(".datepicker", { dateFormat: "Y-m-d", allowInput: true });

                $('#applyFilter').on('click', function() {
                    var url = new URL(window.location.href);
                    var deviceFilter = $('#deviceFilter').val();
                    var startDate = $('#startDate').val();
                    var endDate = $('#endDate').val();

                    if (deviceFilter && deviceFilter !== 'all') url.searchParams.set('device_id', deviceFilter);
                    else url.searchParams.delete('device_id');
                    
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
