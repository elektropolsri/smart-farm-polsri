<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    @endpush

    @php
        $nodeExportColumns = [0, 1, 2, 3];
    @endphp

    <div x-data="{ pageName: `Sensor Devices Management` }">
        <x-breadcrumb />
    </div>

    @session('success')
        <x-success-alert message="{{ session('success') }}" />
    @endsession

    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror

    @if ($errors->any() && !$errors->has('error'))
        <x-error-alert message="Validation failed. Please check your inputs and try again." />
    @endif

    <div x-data="{ createModal: {{ $errors->any() || session('show_create_modal') ? 'true' : 'false' }}, deleteModal: false, nodeId: null }"
        x-init="$watch('createModal', value => window.setModalPageScrollLock(value || deleteModal)); $watch('deleteModal', value => window.setModalPageScrollLock(createModal || value))">

        <!-- Table Section (Premium Tailwind) -->
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
            <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Sensor Devices</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Configure physical sensor devices and their MQTT integration parameters</p>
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
                            @can('manage-sensors')
                            <button @click="createModal = true" class="group flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-primary-500/20 transition-all hover:bg-primary-600 hover:shadow-primary-500/40">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Add Sensor
                            </button>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="overflow-x-auto">
                    <table id="nodesTable" class="w-full border-separate border-spacing-y-2">
                        <thead>
                            <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                                <th class="px-4 py-3 text-center w-12">#</th>
                                <th class="px-4 py-3 text-left">Sensor Device Details</th>
                                <th class="px-4 py-3 text-left">Protocol & Config</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-center w-24">Action</th>
                            </tr>
                        </thead>
                        <tbody class="space-y-4">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create Modal (Premium) -->
        <template x-teleport="#page-modal-root">
        <template x-if="createModal">
            <div class="pointer-events-auto absolute inset-0 flex items-center justify-center p-4 sm:p-6 lg:p-10">
                <div @click="createModal = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"></div>

                <!-- Keep the dialog centered while long forms scroll inside the modal body only. -->
                <div class="relative flex min-h-0 max-h-[calc(100vh-2rem)] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white dark:bg-slate-900 shadow-2xl transition-all" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">
                    <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white px-8 py-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Sensor Device Configuration</h2>
                        <button @click="createModal = false" class="text-slate-400 hover:text-slate-500 dark:hover:text-slate-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('nodes.store') }}" class="flex min-h-0 flex-1 flex-col overflow-hidden" x-data="{ protocol: 'MQTT' }">
                        @csrf
                        <input type="hidden" name="is_active" value="1">
                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-8 py-6">

                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Protocol Type</label>
                            <div class="grid grid-cols-2 gap-4">
                                <label class="cursor-pointer">
                                    <input type="radio" name="protocol_type" value="MQTT" x-model="protocol" class="peer sr-only">
                                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-center transition-all peer-checked:border-primary-500 peer-checked:bg-primary-50 dark:border-slate-700 dark:bg-slate-800 dark:peer-checked:border-primary-500 dark:peer-checked:bg-primary-500/10">
                                        <span class="block text-sm font-bold text-slate-700 dark:text-slate-200">MQTT</span>
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="protocol_type" value="MODBUS_TCP" x-model="protocol" class="peer sr-only">
                                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-center transition-all peer-checked:border-indigo-500 peer-checked:bg-indigo-50 dark:border-slate-700 dark:bg-slate-800 dark:peer-checked:border-indigo-500 dark:peer-checked:bg-indigo-500/10">
                                        <span class="block text-sm font-bold text-slate-700 dark:text-slate-200">Modbus TCP</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <label for="name" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Sensor Device Name <span class="text-red-500">*</span></label>
                                <input id="name" type="text" name="name" required class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="e.g. Gateway Building A">
                            </div>
                            <div class="col-span-2">
                                <label for="area_id" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Assigned Area</label>
                                <select id="area_id" name="area_id" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                                    <option value="">-- Standalone Sensor Device --</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- MQTT Configuration -->
                        <div x-show="protocol === 'MQTT'" x-transition class="space-y-4">
                            <div>
                                <label for="mqtt_broker_id" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">MQTT Broker</label>
                                <select id="mqtt_broker_id" name="mqtt_broker_id" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                                    <option value="">-- Use Default Broker (.env) --</option>
                                    @foreach ($mqttBrokers as $broker)
                                        <option value="{{ $broker->id }}" {{ old('mqtt_broker_id') == $broker->id ? 'selected' : '' }}>
                                            {{ $broker->name }} ({{ $broker->host }}:{{ $broker->port }})
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-400">Leave empty to use the system's main broker configured in .env</p>
                            </div>

                            <div>
                                <label for="mqtt_topic" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">MQTT Topic <span class="text-red-500">*</span></label>
                                <input id="mqtt_topic" type="text" name="mqtt_topic" :required="protocol === 'MQTT'" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="sensor/topic/path">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="filter_key" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Filter Key</label>
                                    <input id="filter_key" type="text" name="filter_key" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="e.g. devEUI">
                                </div>
                                <div>
                                    <label for="filter_value" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Filter Value</label>
                                    <input id="filter_value" type="text" name="filter_value" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white" placeholder="e.g. ABC123">
                                </div>
                            </div>
                        </div>

                        <!-- Modbus Configuration -->
                        <div x-show="protocol === 'MODBUS_TCP'" x-transition class="space-y-4" style="display: none;">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="modbus_ip" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Modbus IP Address <span class="text-red-500">*</span></label>
                                    <input id="modbus_ip" type="text" name="modbus_ip" :required="protocol === 'MODBUS_TCP'" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all outline-none dark:text-white" placeholder="192.168.1.100">
                                </div>
                                <div>
                                    <label for="modbus_port" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Port</label>
                                    <input id="modbus_port" type="number" name="modbus_port" value="502" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-[13px] font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all outline-none dark:text-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="modbus_unit_id" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Unit ID / Slave ID</label>
                                    <input id="modbus_unit_id" type="number" name="modbus_unit_id" value="1" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all outline-none dark:text-white">
                                </div>
                                <div>
                                    <label for="modbus_polling_interval" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Polling Interval (ms)</label>
                                    <input id="modbus_polling_interval" type="number" name="modbus_polling_interval" value="3000" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all outline-none dark:text-white">
                                </div>
                            </div>
                        </div>

                        </div>

                        <div class="sticky bottom-0 z-10 flex gap-3 border-t border-slate-100 bg-white px-8 py-6 dark:border-slate-800 dark:bg-slate-900">
                            <button type="button" @click="createModal = false" class="flex-1 px-4 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                            <button type="submit" class="flex-1 px-4 py-3 bg-primary-500 hover:bg-primary-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-primary-500/20 transition-all">Create Sensor Device</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
        </template>

        <!-- Delete Modal (Premium) -->
        <template x-teleport="#page-modal-root">
        <template x-if="deleteModal">
            <div class="pointer-events-auto absolute inset-0 flex items-center justify-center p-4">
                <div @click="deleteModal = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

                <div class="relative w-full max-w-sm transform overflow-hidden rounded-2xl bg-white dark:bg-slate-900 p-8 shadow-2xl transition-all">
                    <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-6 text-red-600 dark:text-red-400">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>

                    <h2 class="text-xl font-bold text-slate-900 dark:text-white text-center mb-2">Delete Sensor Device?</h2>
                    <p class="text-slate-500 dark:text-slate-400 text-center text-sm mb-8">All parameters linked to this sensor device will be unlinked. This action is permanent.</p>

                    <div class="flex gap-3">
                        <button type="button" @click="deleteModal = false" class="flex-1 px-4 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Cancel</button>
                        <form method="POST" :action="`/nodes/${nodeId}`" class="flex-1">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-full px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-red-500/20 transition-all">Confirm</button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
        </template>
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

                $('#nodesTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: "{{ route('nodes.index') }}",
                    columns: [
                        { data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false },
                        { data: 'node_details', name: 'name' },
                        { data: 'protocol_config', name: 'protocol_type' },
                        { data: 'status', name: 'is_active' },
                        { data: 'action', name: 'action', orderable: false, searchable: false }
                    ],
                    columnDefs: [
                        { targets: 0, className: 'px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800 font-medium' },
                        { targets: 1, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800' },
                        { targets: 2, className: 'px-4 py-4 border-y border-slate-100 dark:border-slate-800' },
                        { targets: 3, className: 'px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800' },
                        { targets: 4, className: 'px-4 py-4 text-center rounded-r-xl border-y border-r border-slate-100 dark:border-slate-800' }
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
                            { extend: 'excel', text: 'Excel', exportOptions: { columns: @json($nodeExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800 border border-emerald-200 dark:border-emerald-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'pdf', text: 'PDF', orientation: 'landscape', exportOptions: { columns: @json($nodeExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-900 dark:text-rose-100 dark:hover:bg-rose-800 border border-rose-200 dark:border-rose-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'print', text: 'Print', exportOptions: { columns: @json($nodeExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'copy', text: 'Copy', exportOptions: { columns: @json($nodeExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900 dark:text-indigo-100 dark:hover:bg-indigo-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction }
                        ]
                    },
                    language: {
                        search: "",
                        searchPlaceholder: "Search sensor devices...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function() {
                        $('.dataTables_filter input').addClass('w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all dark:text-white');
                        $('#nodesTable').DataTable().buttons().container().appendTo('#exportButtonsContainer');
                    }
                });
                window.refreshTable = function() { $('#nodesTable').DataTable().ajax.reload(); }
            });
        </script>
    @endpush
</x-app-layout>
