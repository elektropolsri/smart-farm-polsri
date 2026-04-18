<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <style>
            /* Enhanced Filter Styles */
            .filter-container {
                background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 20px;
                border: 1px solid #e2e8f0;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            }

            .dark .filter-container {
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.02) 0%, rgba(255, 255, 255, 0.05) 100%);
                border-color: #374151;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            }

            .filter-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 16px;
                align-items: end;
            }

            .filter-group label {
                display: flex;
                align-items: center;
                font-size: 0.875rem;
                font-weight: 500;
                color: #374151;
                margin-bottom: 6px;
            }

            .dark .filter-group label {
                color: #d1d5db;
            }

            .filter-group select,
            .filter-group input {
                width: 100%;
                padding: 10px 12px;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                font-size: 0.875rem;
                background: white;
                transition: all 0.2s ease;
            }

            .dark .filter-group select,
            .dark .filter-group input {
                background: rgba(255, 255, 255, 0.05);
                border-color: #4b5563;
                color: #f3f4f6;
            }

            .filter-group select:focus,
            .filter-group input:focus {
                outline: none;
                border-color: #3b82f6;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
                transform: translateY(-1px);
            }

            .filter-actions button {
                padding: 10px 16px;
                border-radius: 8px;
                font-size: 0.875rem;
                font-weight: 500;
                transition: all 0.2s ease;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            }

            .filter-actions button:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            }

            .btn-apply {
                background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
                color: white;
                border: none;
            }

            .btn-apply:hover {
                background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            }

            /* Table Row Hover Effects */
            #alarmLogsTable tbody tr:hover {
                background: linear-gradient(90deg, #f8fafc 0%, #f1f5f9 100%) !important;
                transform: scale(1.002);
                transition: all 0.2s ease;
            }

            .dark #alarmLogsTable tbody tr:hover {
                background: linear-gradient(90deg, rgba(255, 255, 255, 0.02) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
            }

            @media (max-width: 768px) {
                .filter-grid {
                    grid-template-columns: 1fr;
                }
            }

            #filterStatus {
                padding: 8px 12px;
                background: rgba(59, 130, 246, 0.1);
                border: 1px solid rgba(59, 130, 246, 0.2);
                border-radius: 6px;
                font-size: 0.8rem;
                color: #1e40af;
                animation: slideIn 0.3s ease-out;
            }

            .dark #filterStatus {
                background: rgba(59, 130, 246, 0.2);
                border-color: rgba(59, 130, 246, 0.3);
                color: #93c5fd;
            }

            @keyframes slideIn {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .alarm-level-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 12px;
                border-radius: 9999px;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                border: 1px solid;
            }
        </style>
    @endpush

    <div x-data="{ pageName: `Alarm Logs` }">
        <x-breadcrumb />
    </div>

    <!-- Backend Filter Section -->
    <div class="filter-container">
        <div class="flex items-center justify-between mb-4">
            <h4 class="text-lg font-medium text-gray-900 dark:text-white">Filter Data</h4>
            <div class="text-sm text-gray-500 dark:text-gray-400">
                <span id="totalRecords">Total: {{ count($logs) }} records</span>
                @if ($showingToday ?? false)
                    <span
                        class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 rounded-full text-xs">
                        📅 Today's Data Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" method="GET" action="{{ route('alarm-logs.index') }}">
            <div class="filter-grid">
                <div class="filter-group">
                    <label for="deviceFilter">Sensor</label>
                    <select id="deviceFilter" name="device_id">
                        <option value="all">All Sensors</option>
                        @foreach ($devices as $device)
                            <option value="{{ $device->id }}"
                                {{ (string) request('device_id') === (string) $device->id ? 'selected' : '' }}>
                                {{ $device->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label for="startDate">Start Date</label>
                    <input type="date" id="startDate" name="start_date" class="datepicker"
                        value="{{ request('start_date') }}" placeholder="Select start date">
                </div>

                <div class="filter-group">
                    <label for="endDate">End Date</label>
                    <input type="date" id="endDate" name="end_date" class="datepicker"
                        value="{{ request('end_date') }}" placeholder="Select end date">
                </div>

                <div class="filter-group filter-actions">
                    <div class="flex gap-2">
                        <button type="button" id="applyFilter" class="btn-apply" title="Apply filters">
                            Apply Filter
                        </button>
                        <a href="{{ route('alarm-logs.index') }}"
                            class="btn bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded text-sm inline-flex items-center"
                            title="Show all data">
                            Today's Data
                        </a>
                    </div>
                </div>
            </div>
        </form>

        <div id="filterStatus" class="mt-3 text-sm text-blue-600 dark:text-blue-400" style="display: none;"></div>
    </div>

    <!-- Table Section -->
    <div
        class="mt-6 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden shadow-md">
        <div class="px-6 py-4 mb-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Alarm History</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        View alarm events triggered by sensor threshold violations
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="refreshTable()"
                        class="inline-flex items-center px-3 py-2 border border-transparent shadow-sm text-sm leading-4 font-medium rounded-md text-white bg-yellow-500 hover:bg-yellow-600 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Refresh
                    </button>
                </div>
            </div>
        </div>

        <div class="relative">
            <div class="overflow-x-auto px-6 py-4">
                <table id="alarmLogsTable" class="min-w-full border dark:border-gray-600 rounded">
                    <thead class="bg-gray-200 dark:bg-gray-800">
                        <tr>
                            <th scope="col"
                                class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider w-12">
                                No</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Sensor</th>
                            <th scope="col"
                                class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Alarm Level</th>
                            <th scope="col"
                                class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Value</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Message</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Triggered At</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-transparent">
                        @foreach ($logs as $index => $log)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-center dark:text-white">
                                    {{ $index + 1 }}
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                    <div class="flex items-center gap-2">
                                        <span>{{ ($log->device->type ?? 'level') === 'level' ? '🌊' : '🌧️' }}</span>
                                        {{ $log->device->name ?? 'Deleted Sensor' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                    @php
                                        $level = $log->alarm_level;
                                        $isSafe = strtolower($level) === 'safe';
                                        // Try to find the color from alarm rules for this device
                                        $color = '#6b7280'; // default gray
                                        if ($isSafe) {
                                            $color = '#22c55e';
                                        } else {
                                            $rule = $log->device?->alarmRule;
                                            if ($rule && $rule->thresholds) {
                                                $thresholds = is_string($rule->thresholds) ? json_decode($rule->thresholds, true) : $rule->thresholds;
                                                foreach ($thresholds as $t) {
                                                    if (($t['label'] ?? '') === $level) {
                                                        $color = $t['color'] ?? '#6b7280';
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    @endphp
                                    <span class="alarm-level-badge"
                                        style="color: {{ $color }}; background-color: {{ $color }}20; border-color: {{ $color }}40;">
                                        <span style="width:6px;height:6px;border-radius:50%;background:{{ $color }};"></span>
                                        {{ $level }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ $log->value }} <span class="text-xs text-gray-400 font-normal">{{ $log->device->unit ?? '' }}</span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-300 max-w-xs truncate" title="{{ $log->message }}">
                                    {{ $log->message ?? '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm dark:text-white"
                                    data-order="{{ $log->created_at }}">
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
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, "All"]
                    ],
                    order: [
                        [5, 'desc']
                    ],
                    columnDefs: [{
                        targets: [0],
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }],
                    dom: '<"flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4"<"flex sm:flex-row sm:items-center gap-5"lB><"search-container"f>>rtip',
                    buttons: [{
                        extend: 'collection',
                        text: 'Export',
                        className: '',
                        autoClose: true,
                        buttons: [{
                                extend: 'copy',
                                text: '📋 Copy to clipboard',
                                exportOptions: { columns: [1, 2, 3, 4, 5] }
                            },
                            {
                                extend: 'excel',
                                text: '📄 Export as Excel',
                                exportOptions: { columns: [1, 2, 3, 4, 5] }
                            },
                            {
                                extend: 'pdf',
                                text: '🧾 Export as PDF',
                                orientation: 'landscape',
                                pageSize: 'A4',
                                exportOptions: { columns: [0, 1, 2, 3, 4, 5] }
                            },
                            {
                                extend: 'print',
                                text: '🖨️ Print',
                                exportOptions: { columns: [0, 1, 2, 3, 4, 5] }
                            }
                        ]
                    }],
                    search: { caseInsensitive: true },
                    initComplete: function() {
                        $('.dataTables_filter input').attr('placeholder', 'Search in current data...');
                        $('.dataTables_filter input').addClass('px-3 py-2 border border-gray-300 rounded-md text-sm');
                    }
                });

                flatpickr(".datepicker", {
                    dateFormat: "Y-m-d",
                    allowInput: true
                });

                function applyFiltersWithReload() {
                    var url = new URL(window.location.href);
                    url.searchParams.delete('device_id');
                    url.searchParams.delete('start_date');
                    url.searchParams.delete('end_date');

                    var deviceFilter = $('#deviceFilter').val();
                    var startDate = $('#startDate').val();
                    var endDate = $('#endDate').val();

                    if (deviceFilter && deviceFilter !== 'all') url.searchParams.set('device_id', deviceFilter);
                    if (startDate) url.searchParams.set('start_date', startDate);
                    if (endDate) url.searchParams.set('end_date', endDate);

                    window.location.href = url.toString();
                }

                function updateFilterStatus() {
                    var activeFilters = [];
                    if ($('#deviceFilter').val() && $('#deviceFilter').val() !== 'all') {
                        activeFilters.push('Sensor: ' + $('#deviceFilter option:selected').text());
                    }
                    if ($('#startDate').val()) activeFilters.push('From: ' + $('#startDate').val());
                    if ($('#endDate').val()) activeFilters.push('To: ' + $('#endDate').val());

                    var statusElement = $('#filterStatus');
                    if (activeFilters.length > 0) {
                        statusElement.html('Active filters: ' + activeFilters.join(', '));
                        statusElement.show();
                    } else {
                        statusElement.hide();
                    }
                }

                $('#applyFilter').on('click', function() {
                    applyFiltersWithReload();
                });

                function restoreFiltersFromURL() {
                    var urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('device_id')) $('#deviceFilter').val(urlParams.get('device_id'));
                    if (urlParams.get('start_date')) $('#startDate').val(urlParams.get('start_date'));
                    if (urlParams.get('end_date')) $('#endDate').val(urlParams.get('end_date'));
                    updateFilterStatus();
                }

                window.refreshTable = function() {
                    location.reload();
                };

                restoreFiltersFromURL();
            });
        </script>
    @endpush
</x-app-layout>
