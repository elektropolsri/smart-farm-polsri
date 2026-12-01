<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <style>
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar { width: 6px; height: 6px; }
            .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            .dark .dataTables_wrapper .dataTables_scrollBody::-webkit-scrollbar-thumb { background: #475569; }
            
            /* Select2 Tailwind Styling */
            .select2-container .select2-selection--single { height: 42px !important; border-radius: 0.75rem !important; border-color: #cbd5e1 !important; display: flex; align-items: center; }
            .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 42px !important; padding-left: 1rem !important; padding-right: 2rem !important; font-size: 0.875rem !important; color: #334155; }
            .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px !important; right: 0.5rem !important; }
            
            .dark .select2-container .select2-selection--single { background-color: #1e293b !important; border-color: #334155 !important; }
            .dark .select2-container--default .select2-selection--single .select2-selection__rendered { color: #f8fafc !important; }
            .dark .select2-dropdown { background-color: #1e293b !important; border-color: #334155 !important; color: #f8fafc !important; }
            .dark .select2-container--default .select2-search--dropdown .select2-search__field { background-color: #0f172a !important; border-color: #334155 !important; color: #f8fafc !important; border-radius: 0.5rem; }
            .dark .select2-container--default .select2-results__option[aria-selected=true] { background-color: #334155 !important; }
            .dark .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: #475569 !important; color: white !important; }
        </style>
    @endpush

    <div x-data="{ pageName: `Sensor Logs` }">
        <x-breadcrumb />
    </div>

    <!-- Filter Section (Premium Tailwind) -->
    <div class="bg-slate-50 dark:bg-slate-900/40 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd" />
                    </svg>
                    History Filters
                </h4>
                <p class="text-sm text-slate-500 dark:text-slate-400">Search through raw sensor data packets</p>
            </div>
            <div class="flex items-center gap-2">
                <span id="totalRecords" class="px-3 py-1 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold">
                    Total: <span id="dtTotalRecords">0</span> records
                </span>
                @if ($showingToday ?? false)
                    <span class="px-3 py-1 bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300 rounded-lg text-xs font-bold animate-pulse">
                        📅 Today Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" method="GET" action="{{ route('logs.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-5 items-end">
            <div class="space-y-2">
                <label for="deviceFilter" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Device</label>
                <select id="deviceFilter" name="device_id" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                    <option value="all">All Devices</option>
                    @foreach ($devices as $device)
                        <option value="{{ $device->id }}" {{ (string) request('device_id') === (string) $device->id ? 'selected' : '' }}>
                            @if ($device->node)
                                {{ $device->node->name }} &raquo; {{ $device->name }}
                            @else
                                {{ $device->name }}
                            @endif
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
                    Apply Filter
                </button>
                <a href="{{ route('logs.index') }}" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm flex items-center justify-center" title="Reset to today">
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
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Device Sensor Packets</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Real-time incoming data stream from all connected sensors</p>
                </div>
                <div class="flex flex-col sm:flex-row flex-wrap items-start sm:items-center justify-start lg:justify-end gap-3 w-full lg:w-auto">
                    @can('export-logs')
                    <div id="exportButtonsContainer" class="flex flex-wrap gap-2"></div>
                    @endcan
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
                <table id="logsTable" class="w-full border-separate border-spacing-y-2">
                    <thead>
                        <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                            <th class="px-4 py-3 text-center w-12">#</th>
                            <th class="px-4 py-3 text-left">Device Name</th>
                            <th class="px-4 py-3 text-center">Value</th>
                            <th class="px-4 py-3 text-center">Unit</th>
                            <th class="px-4 py-3 text-left">Received at</th>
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
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            $(document).ready(function() {
                // Initialize Select2
                $('#deviceFilter').select2({
                    width: '100%',
                    placeholder: "Select a Device"
                });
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

                var cleanExportBody = function (data, row, column, node) {
                    if (column >= 1 && column <= 4) {
                        var stripped = String(data ?? '—').replace(/<[^>]*>/g, '');
                        return $('<textarea/>').html(stripped).text().trim();
                    }
                    return data;
                };

                var sharedExportOptions = {
                    columns: [0, 1, 2, 3, 4],
                    format: {
                        body: cleanExportBody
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

                $('#logsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: "{{ route('logs.index') }}",
                        data: function (d) {
                            d.device_id = $('#deviceFilter').val();
                            d.start_date = $('#startDate').val();
                            d.end_date = $('#endDate').val();
                        }
                    },
                    columns: [
                        { data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false },
                        { data: 'device_name', name: 'device.name' },
                        { data: 'value', name: 'value' },
                        { data: 'unit', name: 'device.unit', orderable: false, searchable: false },
                        { data: 'received_at', name: 'received_at' }
                    ],
                    columnDefs: [
                        { targets: 0, className: 'px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800 font-medium' },
                        { targets: 1, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800' },
                        { targets: 2, className: 'px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800' },
                        { targets: 3, className: 'px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800' },
                        { targets: 4, className: 'px-4 py-4 text-sm text-slate-500 dark:text-slate-400 rounded-r-xl border-y border-r border-slate-100 dark:border-slate-800 font-mono' }
                    ],
                    pageLength: 10,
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
                            {
                                extend: 'excel',
                                text: 'Excel',
                                title: 'Smart Farm',
                                className: 'inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800 border border-emerald-200 dark:border-emerald-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm',
                                action: newExportAction,
                                exportOptions: sharedExportOptions,
                                customize: function (xlsx) {
                                    var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                    var styles = xlsx.xl['styles.xml'];
                                    var ns = sheet.documentElement.namespaceURI || 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
                                    var styleNs = styles.documentElement.namespaceURI || ns;

                                    // Add custom numFmt 165 for dd/mm/yyyy hh:mm:ss
                                    var numFmts = $('numFmts', styles);
                                    if (numFmts.length === 0) {
                                        var numFmtsEl = styles.createElementNS(styleNs, 'numFmts');
                                        numFmtsEl.setAttribute('count', '1');
                                        var numFmtEl = styles.createElementNS(styleNs, 'numFmt');
                                        numFmtEl.setAttribute('numFmtId', '165');
                                        numFmtEl.setAttribute('formatCode', 'dd/mm/yyyy hh:mm:ss');
                                        numFmtsEl.appendChild(numFmtEl);
                                        var fontsEl = $('fonts', styles)[0];
                                        styles.documentElement.insertBefore(numFmtsEl, fontsEl || styles.documentElement.firstChild);
                                    } else {
                                        var numFmtEl = styles.createElementNS(styleNs, 'numFmt');
                                        numFmtEl.setAttribute('numFmtId', '165');
                                        numFmtEl.setAttribute('formatCode', 'dd/mm/yyyy hh:mm:ss');
                                        numFmts[0].appendChild(numFmtEl);
                                        var count = parseInt(numFmts.attr('count') || '0', 10) + 1;
                                        numFmts.attr('count', count);
                                    }

                                    // Add cellXf for DateTime (numFmtId 165) and Text (built-in numFmtId 49 '@')
                                    var cellXfs = $('cellXfs', styles);
                                    var dateStyleIdx = $('xf', cellXfs).length;
                                    var dateXf = styles.createElementNS(styleNs, 'xf');
                                    dateXf.setAttribute('numFmtId', '165');
                                    dateXf.setAttribute('fontId', '0');
                                    dateXf.setAttribute('fillId', '0');
                                    dateXf.setAttribute('borderId', '0');
                                    dateXf.setAttribute('xfId', '0');
                                    dateXf.setAttribute('applyNumberFormat', '1');
                                    cellXfs[0].appendChild(dateXf);

                                    var textStyleIdx = dateStyleIdx + 1;
                                    var textXf = styles.createElementNS(styleNs, 'xf');
                                    textXf.setAttribute('numFmtId', '49');
                                    textXf.setAttribute('fontId', '0');
                                    textXf.setAttribute('fillId', '0');
                                    textXf.setAttribute('borderId', '0');
                                    textXf.setAttribute('xfId', '0');
                                    textXf.setAttribute('applyNumberFormat', '1');
                                    cellXfs[0].appendChild(textXf);

                                    cellXfs.attr('count', textStyleIdx + 1);

                                    // Ensure Value (col 3) and Received at (col 5) columns are wide enough
                                    $('col[min="3"]', sheet).attr('width', '18').attr('customWidth', '1');
                                    $('col[min="5"]', sheet).attr('width', '22').attr('customWidth', '1');

                                    var getCellText = function (cell) {
                                        var cellVal = $('v', cell).text();
                                        if (cell.attr('t') === 's' && xlsx.xl['sharedStrings.xml']) {
                                            var sIdx = parseInt(cellVal, 10);
                                            return $('si', xlsx.xl['sharedStrings.xml']).eq(sIdx).text();
                                        }
                                        if (cell.attr('t') === 'inlineStr') {
                                            return $('is t', cell).text();
                                        }
                                        return cellVal;
                                    };

                                    $('row', sheet).each(function () {
                                        var rowNum = parseInt($(this).attr('r'), 10);
                                        if (rowNum <= 2) return;

                                        // Column C (Value): keep 13-digit Raw Timestamp as verbatim text so Excel doesn't show scientific notation (1.79E+12) or round
                                        var cellC = $('c[r="C' + rowNum + '"]', this);
                                        if (cellC.length) {
                                            var origCText = (getCellText(cellC) || '').trim();
                                            if (/^\d{10,16}$/.test(origCText)) {
                                                var isEl = sheet.createElementNS(ns, 'is');
                                                var tEl = sheet.createElementNS(ns, 't');
                                                tEl.textContent = origCText;
                                                isEl.appendChild(tEl);
                                                cellC.empty().attr('t', 'inlineStr').attr('s', textStyleIdx);
                                                cellC[0].appendChild(isEl);
                                            }
                                        }

                                        // Column E (Received at): store as Excel numeric DateTime
                                        var cellE = $('c[r="E' + rowNum + '"]', this);
                                        if (cellE.length) {
                                            var origText = getCellText(cellE);
                                            if (origText) {
                                                var p = origText.split(/[/ :]/);
                                                if (p.length >= 6) {
                                                    var d = parseInt(p[0], 10), m = parseInt(p[1], 10) - 1, y = parseInt(p[2], 10);
                                                    var h = parseInt(p[3], 10), min = parseInt(p[4], 10), s = parseInt(p[5], 10);
                                                    var utc = Date.UTC(y, m, d, h, min, s);
                                                    var excelSerial = (utc - Date.UTC(1899, 11, 30)) / (24 * 60 * 60 * 1000);
                                                    cellE.empty().removeAttr('t').attr('s', dateStyleIdx);
                                                    var vEl = sheet.createElementNS(ns, 'v');
                                                    vEl.textContent = excelSerial.toFixed(8);
                                                    cellE[0].appendChild(vEl);
                                                }
                                            }
                                        }
                                    });
                                }
                            },
                            {
                                extend: 'pdf',
                                text: 'PDF',
                                title: 'Smart Farm',
                                className: 'inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-900 dark:text-rose-100 dark:hover:bg-rose-800 border border-rose-200 dark:border-rose-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm',
                                action: newExportAction,
                                exportOptions: sharedExportOptions,
                                customize: function (doc) {
                                    doc.defaultStyle.fontSize = 8;
                                    doc.styles.tableHeader.fontSize = 9;
                                    doc.styles.tableHeader.fillColor = '#10b981';
                                    doc.styles.title.fontSize = 14;
                                    doc.content[1].table.widths = ['7%', '37%', '20%', '12%', '24%'];
                                    doc.content[1].table.body.forEach(function (row, i) {
                                        row.forEach(function (cell, j) {
                                            if (j === 0 || j === 2 || j === 3) cell.alignment = 'center';
                                            if (j === 1 || j === 4) cell.alignment = 'left';
                                        });
                                    });
                                }
                            },
                            {
                                extend: 'print',
                                text: 'Print',
                                title: 'Smart Farm',
                                className: 'inline-flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm',
                                action: newExportAction,
                                exportOptions: sharedExportOptions
                            },
                            {
                                extend: 'copy',
                                text: 'Copy',
                                title: 'Smart Farm',
                                className: 'inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900 dark:text-indigo-100 dark:hover:bg-indigo-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm',
                                action: newExportAction,
                                exportOptions: sharedExportOptions
                            }
                        ]
                    },
                    language: {
                        search: "",
                        searchPlaceholder: "Search readings...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function(settings, json) {
                        $('.dataTables_filter input').addClass('w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all dark:text-white');

                        // Move export buttons to the header card next to refresh
                        if ($('#exportButtonsContainer').length) {
                            $('#logsTable').DataTable().buttons().container().appendTo('#exportButtonsContainer');
                        }
                    },
                    drawCallback: function(settings) {
                        $('#dtTotalRecords').text(settings.fnRecordsDisplay());
                    }
                });

                flatpickr(".datepicker", { dateFormat: "Y-m-d", allowInput: true });

                $('#applyFilter').on('click', function() {
                    $('#logsTable').DataTable().ajax.reload();

                    // Update URL silently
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

                    window.history.replaceState({}, '', url);
                });

                window.refreshTable = function() { $('#logsTable').DataTable().ajax.reload(); };
            });
        </script>
    @endpush
</x-app-layout>
