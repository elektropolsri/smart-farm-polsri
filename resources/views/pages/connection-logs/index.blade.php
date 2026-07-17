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

    @php
        $connectionExportColumns = [0, 1, 2, 3, 4];
    @endphp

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
                @if ($showingToday)
                    <span class="px-3 py-1 bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300 rounded-lg text-xs font-bold animate-pulse">
                        📅 Today Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" class="grid grid-cols-1 md:grid-cols-5 gap-5 items-end">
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
                <input type="text" id="startDate" name="start_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white"
                    value="{{ request('start_date') }}" placeholder="Select start date">
            </div>

            <div class="space-y-2">
                <label for="endDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">End Date</label>
                <input type="text" id="endDate" name="end_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white"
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
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex-1">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Connection Health Log</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Track MQTT broker and WebSocket server connectivity events</p>
                </div>
                <div class="flex flex-col sm:flex-row flex-wrap items-start sm:items-center justify-start lg:justify-end gap-3 w-full lg:w-auto">
                    <div id="exportButtonsContainer" class="flex flex-wrap gap-2"></div>
                    <div class="flex items-center gap-2">
                        <button onclick="refreshTable()" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                            <svg class="w-4 h-4 mr-2 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Refresh
                        </button>
                    </div>
                </div>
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
                var oldExportAction = function (self, e, dt, button, config) {
                    if (button[0].className.indexOf('buttons-excel') >= 0) {
                        if ($.fn.dataTable.ext.buttons.excelHtml5.available(dt, config)) {
                            $.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e, dt, button, config);
                        } else {
                            $.fn.dataTable.ext.buttons.excelFlash.action.call(self, e, dt, button, config);
                        }
                    } else if (button[0].className.indexOf('buttons-print') >= 0) {
                        $.fn.dataTable.ext.buttons.print.action(e, dt, button, config);
                    } else if (button[0].className.indexOf('buttons-pdf') >= 0) {
                        $.fn.dataTable.ext.buttons.pdfHtml5.action.call(self, e, dt, button, config);
                    } else if (button[0].className.indexOf('buttons-copy') >= 0) {
                        $.fn.dataTable.ext.buttons.copyHtml5.action.call(self, e, dt, button, config);
                    }
                };

                var newExportAction = function (e, dt, button, config) {
                    var self = this;
                    var oldStart = dt.settings()[0]._iDisplayStart;
                    dt.one('preXhr', function (e, s, data) {
                        data.start = 0;
                        data.length = -1; // Get all
                        dt.one('preDraw', function (e, settings) {
                            oldExportAction(self, e, dt, button, config);
                            dt.one('preXhr', function (e, s, data) {
                                settings._iDisplayStart = oldStart;
                                data.start = oldStart;
                            });
                            setTimeout(dt.ajax.reload, 0);
                            return false;
                        });
                    });
                    dt.ajax.reload();
                };

                $('#connectionLogsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: "{{ route('connection-logs.index') }}",
                        data: function (d) {
                            d.service = $('#serviceFilter').val();
                            d.event = $('#eventFilter').val();
                            d.start_date = $('#startDate').val();
                            d.end_date = $('#endDate').val();
                        }
                    },
                    columns: [
                        { data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false },
                        { data: 'service_html', name: 'service' },
                        { data: 'event_html', name: 'event' },
                        { data: 'message_html', name: 'message' },
                        { data: 'timestamp', name: 'created_at' }
                    ],
                    columnDefs: [
                        { targets: 0, className: 'px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800 font-medium' },
                        { targets: 1, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800' },
                        { targets: 2, className: 'px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800' },
                        { targets: 3, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800' },
                        { targets: 4, className: 'px-4 py-4 text-sm text-slate-500 dark:text-slate-400 rounded-r-xl border-y border-r border-slate-100 dark:border-slate-800 font-mono' }
                    ],
                    pageLength: 25,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                    order: [[4, 'desc']],
                    dom: '<"flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6"<"flex items-center gap-3"l><"relative w-full lg:w-auto"f>>rtip',
                    buttons: {
                        dom: {
                            button: {
                                className: ''
                            }
                        },
                        buttons: [
                            { extend: 'excel', text: 'Excel', exportOptions: { columns: @json($connectionExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800 border border-emerald-200 dark:border-emerald-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'pdf', text: 'PDF', exportOptions: { columns: @json($connectionExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-900 dark:text-rose-100 dark:hover:bg-rose-800 border border-rose-200 dark:border-rose-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'print', text: 'Print', exportOptions: { columns: @json($connectionExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'copy', text: 'Copy', exportOptions: { columns: @json($connectionExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900 dark:text-indigo-100 dark:hover:bg-indigo-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction }
                        ]
                    },
                    language: {
                        search: "",
                        searchPlaceholder: "Search logs...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function() {
                        $('.dataTables_filter input').addClass('w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all dark:text-white');
                        $('#connectionLogsTable').DataTable().buttons().container().appendTo('#exportButtonsContainer');
                    }
                });

                flatpickr(".datepicker", { dateFormat: "Y-m-d", allowInput: true });

                $('#applyFilter').on('click', function() {
                    $('#connectionLogsTable').DataTable().ajax.reload();
                    
                    // Update URL silently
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

                    window.history.replaceState({}, '', url);
                });

                window.refreshTable = function() { $('#connectionLogsTable').DataTable().ajax.reload(); };
            });
        </script>
    @endpush
</x-app-layout>
