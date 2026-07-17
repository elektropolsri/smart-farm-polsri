<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <style>
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar { width: 6px; height: 6px; }
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            .dark .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #475569; }
        </style>
    @endpush

    <div x-data="{ pageName: `User Activity Logs` }">
        <x-breadcrumb />
    </div>

    <!-- Table Section -->
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden mt-6">
        <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex-1">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Audit Trail</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Track all configurations and changes made by users</p>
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
                <table id="activityLogsTable" class="w-full border-separate border-spacing-y-2">
                    <thead>
                        <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                            <th class="px-4 py-3 text-center w-48">Time</th>
                            <th class="px-4 py-3 text-left">User</th>
                            <th class="px-4 py-3 text-left">Description</th>
                            <th class="px-4 py-3 text-left">Subject</th>
                            <th class="px-4 py-3 text-left w-1/3">Changes</th>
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

                $('#activityLogsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: '{{ route('activity-logs.index') }}',
                    order: [[0, 'desc']],
                    columns: [
                        { data: 'created_at_formatted', name: 'created_at' },
                        { data: 'causer_name', name: 'causer_name', searchable: false },
                        { data: 'description', name: 'description' },
                        { 
                            data: 'subject_type', 
                            name: 'subject_type',
                            render: function(data, type, row) {
                                if (!data) return '-';
                                let model = data.split('\\').pop();
                                return '<span class="px-2 py-1 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-md text-xs font-semibold">' + model + ' #' + row.subject_id + '</span>';
                            }
                        },
                        { 
                            data: 'properties', 
                            name: 'properties',
                            orderable: false,
                            render: function(data) {
                                if (!data || data === '[]') return '<span class="text-slate-400">-</span>';
                                try {
                                    let props = JSON.parse(data);
                                    let html = '<div class="text-xs space-y-1 bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg font-mono overflow-x-auto">';
                                    
                                    if (props.old) {
                                        html += '<div class="text-rose-500 dark:text-rose-400"><strong>Old:</strong> ' + JSON.stringify(props.old) + '</div>';
                                    }
                                    if (props.attributes) {
                                        html += '<div class="text-emerald-600 dark:text-emerald-400"><strong>New:</strong> ' + JSON.stringify(props.attributes) + '</div>';
                                    }
                                    
                                    html += '</div>';
                                    return html;
                                } catch (e) {
                                    return data;
                                }
                            }
                        }
                    ],
                    columnDefs: [
                        { targets: 0, className: 'px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800 font-mono' },
                        { targets: 1, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800 font-semibold text-slate-900 dark:text-white' },
                        { targets: 2, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800 text-slate-700 dark:text-slate-300' },
                        { targets: 3, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800 text-slate-700 dark:text-slate-300' },
                        { targets: 4, className: 'px-4 py-4 rounded-r-xl border-y border-r border-slate-100 dark:border-slate-800 text-slate-700 dark:text-slate-300' }
                    ],
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                    dom: '<"flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6"<"flex items-center gap-3"l><"relative w-full lg:w-auto"f>>rtip',
                    buttons: {
                        dom: {
                            button: {
                                className: ''
                            }
                        },
                        buttons: [
                            { extend: 'excel', text: 'Excel', className: 'inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800 border border-emerald-200 dark:border-emerald-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'pdf', text: 'PDF', className: 'inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-900 dark:text-rose-100 dark:hover:bg-rose-800 border border-rose-200 dark:border-rose-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'print', text: 'Print', className: 'inline-flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'copy', text: 'Copy', className: 'inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900 dark:text-indigo-100 dark:hover:bg-indigo-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction }
                        ]
                    },
                    language: {
                        search: "",
                        searchPlaceholder: "Search logs...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function(settings, json) {
                        $('.dataTables_filter input').addClass('w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all dark:text-white');

                        // Move export buttons to the header card next to refresh
                        $('#activityLogsTable').DataTable().buttons().container().appendTo('#exportButtonsContainer');
                    }
                });

                window.refreshTable = function() { $('#activityLogsTable').DataTable().ajax.reload(); };
            });
        </script>
    @endpush
</x-app-layout>
