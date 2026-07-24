<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    @endpush

    @php
        $deviceExportColumns = [0, 1, 2, 3];
    @endphp

    <div x-data="{ pageName: `Device Management` }">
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

    <div x-data="{ createModal: {{ $errors->any() || session('show_create_modal') ? 'true' : 'false' }}, deleteModal: false, deviceId: null }" x-init="$watch('createModal', value => window.setModalPageScrollLock(value || deleteModal));
    $watch('deleteModal', value => window.setModalPageScrollLock(createModal || value))">

        <!-- Table Section (Premium Tailwind) -->
        <div
            class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
            <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Sensor Inventory</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage individual sensor parameters
                            and data mapping rules</p>
                    </div>
                    <div class="flex flex-col sm:flex-row flex-wrap items-start sm:items-center justify-start lg:justify-end gap-3 w-full lg:w-auto">
                        <div id="exportButtonsContainer" class="flex flex-wrap gap-2"></div>
                        <div class="flex items-center gap-2">
                            <button onclick="refreshTable()"
                                class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                                <svg class="w-4 h-4 mr-2 text-amber-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Refresh
                            </button>
                            @can('manage-parameters')
                            <button @click="createModal = true" class="group flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-primary-500/20 transition-all hover:bg-primary-600 hover:shadow-primary-500/40">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                                New Parameter
                            </button>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="overflow-x-auto">
                    <table id="devicesTable" class="w-full border-separate border-spacing-y-2">
                        <thead>
                            <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                                <th class="px-4 py-3 text-center w-12">#</th>
                                <th class="px-4 py-3 text-left">Sensor Info</th>
                                <th class="px-4 py-3 text-left">Sensor Device</th>

                                <th class="px-4 py-3 text-center">Unit</th>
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
                <div class="pointer-events-auto absolute inset-0 flex items-center justify-center overflow-hidden p-4 sm:p-6 lg:p-10">
                    <div @click="createModal = false"
                        class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
                        x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"></div>

                    <div class="relative flex w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white dark:bg-slate-900 shadow-2xl transition-all max-h-[calc(100dvh-2rem)] sm:max-h-[calc(100dvh-3rem)] lg:max-h-[calc(100dvh-5rem)]"
                        x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">
                        <div
                            class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white px-5 py-4 sm:px-6 sm:py-5 dark:border-slate-800 dark:bg-slate-900">
                            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Sensor Registration</h2>
                            <button @click="createModal = false"
                                class="text-slate-400 hover:text-slate-500 dark:hover:text-slate-300">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('devices.store') }}"
                            class="flex min-h-0 flex-1 flex-col overflow-hidden"
                            x-data="{
                                nodeProtocols: {
                                    @foreach($nodes as $node)
                                        '{{ $node->id }}': '{{ $node->protocol_type ?? 'MQTT' }}',
                                    @endforeach
                                },
                                selectedNodeId: '{{ old('node_id') }}',
                                modbusDataType: '{{ old('modbus_data_type', 'INT16') }}',
                                get selectedProtocol() {
                                    return this.selectedNodeId ? this.nodeProtocols[this.selectedNodeId] : 'MQTT';
                                }
                            }">
                            @csrf
                            <input type="hidden" name="is_active" value="1">
                            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4 sm:px-6 sm:py-5">
                                <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                                    <div>
                                        <label for="name"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Sensor Name
                                            <span class="text-red-500">*</span></label>
                                        <input id="name" type="text" name="name" required
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            placeholder="e.g. Water Level Sensor A1">
                                    </div>

                                    <div>
                                        <label for="node_id"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Parent
                                            Sensor Device</label>
                                        <select id="node_id" name="node_id" required x-model="selectedNodeId"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            <option value="">-- Choose Sensor Device --</option>
                                            @foreach ($nodes as $node)
                                                <option value="{{ $node->id }}"
                                                    {{ old('node_id') == $node->id ? 'selected' : '' }}>{{ $node->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4">

                                        <div>
                                            <label for="unit"
                                                class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Measurement
                                                Unit</label>
                                            <input id="unit" type="text" name="unit" value="mm" required
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                placeholder="e.g. mm or cm">
                                        </div>
                                    </div>

                                    <div x-show="selectedProtocol === 'MQTT'" x-transition>
                                        <label for="value_path"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">JSON Value
                                            Path</label>
                                        <input id="value_path" type="text" name="value_path"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] font-mono outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            placeholder="e.g. sensors.water_level">
                                        <p class="mt-1.5 text-[10px] italic text-slate-400">Leave empty if payload is raw
                                            numeric data.
                                            <a href="{{ route('docs.value-path-guide') }}" target="_blank" class="not-italic font-bold text-primary-500 hover:text-primary-600 dark:text-primary-400 hover:underline ml-1">📖 View Syntax Guide →</a>
                                        </p>
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="notes"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Notes</label>
                                        <textarea id="notes" name="notes" rows="2"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            placeholder="e.g. Suhu ideal untuk pertumbuhan tanaman">{{ old('notes') }}</textarea>
                                        <p class="mt-1.5 text-[10px] italic text-slate-400">Keterangan ini akan tampil di dashboard untuk parameter ini.</p>
                                    </div>

                                    <div x-show="selectedProtocol === 'MODBUS_TCP'" x-transition class="col-span-1 sm:col-span-2 space-y-4" style="display: none;">
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label for="modbus_register_address" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Register Address <span class="text-red-500">*</span></label>
                                                <input id="modbus_register_address" type="number" name="modbus_register_address" :required="selectedProtocol === 'MODBUS_TCP'" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] font-mono outline-none transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white" placeholder="e.g. 0">
                                            </div>
                                            <div>
                                                <label for="modbus_register_type" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Register Type</label>
                                                <select id="modbus_register_type" name="modbus_register_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                    <option value="HOLDING_REGISTER">Holding Register</option>
                                                    <option value="INPUT_REGISTER">Input Register</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label for="modbus_data_type" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Data Type</label>
                                                <select id="modbus_data_type" name="modbus_data_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white" x-model="modbusDataType">
                                                    <option value="INT16">INT16 — Signed (1 Reg)</option>
                                                    <option value="UINT16">UINT16 — Unsigned (1 Reg)</option>
                                                    <option value="FLOAT32">FLOAT32 (2 Regs)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="modbus_scale" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Scale Factor</label>
                                                <input id="modbus_scale" type="number" step="0.01" name="modbus_scale" value="1" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            </div>
                                        </div>
                                        <div x-show="modbusDataType === 'FLOAT32'" x-transition class="grid grid-cols-1 gap-4" style="display: none;">
                                            <div>
                                                <label for="modbus_byte_order" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Byte Order (Endianness)</label>
                                                <select id="modbus_byte_order" name="modbus_byte_order" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                    <option value="ABCD">ABCD — Big-Endian (Default)</option>
                                                    <option value="DCBA">DCBA — Little-Endian</option>
                                                    <option value="CDAB">CDAB — Mid-Big (Word Swap)</option>
                                                    <option value="BADC">BADC — Mid-Little (Byte Swap)</option>
                                                </select>
                                                <p class="mt-1.5 text-[10px] italic text-slate-400">Sesuaikan dengan datasheet PLC/Sensor Anda. Default ABCD cocok untuk kebanyakan merek.</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Value Processing (Universal) -->
                                    <div class="col-span-1 sm:col-span-2 space-y-4 border-t border-slate-100 dark:border-slate-800 pt-4 mt-2"
                                         x-data="formulaTester('')">
                                        <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest">Value Processing</h4>
                                        
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label for="value_formula" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Conversion Formula</label>
                                                <input id="value_formula" type="text" name="value_formula" x-model="formulaValue" @input="calculate()"
                                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] font-mono outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                    placeholder="e.g. x / 100">
                                                <p class="mt-1.5 text-[10px] italic text-slate-400">Use <code class="text-primary-500">x</code> as variable. E.g. <code>x / 100</code>, <code>x * 0.01</code>, <code>sqrt(x)</code>. Applied before saving to DB.</p>
                                            </div>
                                            <div>
                                                <label for="display_decimals" class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Decimal Places</label>
                                                <input id="display_decimals" type="number" name="display_decimals" min="0" max="10"
                                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] outline-none transition-all focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                    placeholder="Auto">
                                                <p class="mt-1.5 text-[10px] italic text-slate-400">Digits after decimal point on display. Leave empty to show raw value.</p>
                                            </div>
                                        </div>

                                        <!-- Formula Test UI -->
                                        <div x-show="formulaValue.trim() !== ''" x-transition.opacity class="p-4 rounded-xl border border-blue-100 dark:border-blue-900/30 bg-blue-50/50 dark:bg-blue-900/10" style="display: none;">
                                            <div class="flex items-center gap-2 mb-3">
                                                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                                                <h4 class="text-sm font-bold text-slate-700 dark:text-slate-300">Test Formula Preview</h4>
                                            </div>
                                            <div class="flex flex-col sm:flex-row items-center gap-3">
                                                <div class="w-full sm:w-1/3">
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Input Raw (x)</label>
                                                    <input type="number" step="any" x-model.number="testInput" @input="calculate()" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none dark:text-white">
                                                </div>
                                                <div class="hidden sm:block text-slate-400 pt-5">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                                </div>
                                                <div class="w-full sm:flex-1">
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Output Result</label>
                                                    <div class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2 text-sm font-mono flex items-center h-[38px]" 
                                                        :class="error ? 'text-red-500 bg-red-50 dark:bg-red-900/10' : 'text-primary-600 dark:text-primary-400 font-bold'">
                                                        <span x-text="result"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <div class="sticky bottom-0 z-10 flex shrink-0 gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:justify-end sm:px-6 dark:border-slate-800 dark:bg-slate-900">
                                <button type="button" @click="createModal = false"
                                    class="px-4 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all sm:min-w-36">Cancel</button>
                                <button type="submit"
                                    class="px-4 py-3 bg-primary-500 hover:bg-primary-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-primary-500/20 transition-all sm:min-w-40">Create
                                    Sensor</button>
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
                    <div @click="deleteModal = false"
                        class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

                    <div
                        class="relative w-full max-w-sm transform overflow-hidden rounded-2xl bg-white dark:bg-slate-900 p-8 shadow-2xl transition-all">
                        <div
                            class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-6 text-red-600 dark:text-red-400">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>

                        <h2 class="text-xl font-bold text-slate-900 dark:text-white text-center mb-2">Remove Sensor?
                        </h2>
                        <p class="text-slate-500 dark:text-slate-400 text-center text-sm mb-8">This sensor will stop
                            providing data to your dashboards. This action is irreversible.</p>

                        <div class="flex gap-3">
                            <button type="button" @click="deleteModal = false"
                                class="flex-1 px-4 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">Keep
                                it</button>
                            <form method="POST" :action="`/devices/${deviceId}`" class="flex-1">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="w-full px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-red-500/20 transition-all">Confirm</button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        </template>
    </div>

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/mathjs/12.4.1/math.min.js"></script>
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('formulaTester', (initialFormula = '') => ({
                    formulaValue: initialFormula,
                    testInput: 150,
                    result: '—',
                    error: false,
                    
                    init() {
                        this.calculate();
                    },
                    
                    calculate() {
                        if (!this.formulaValue || this.formulaValue.trim() === '') {
                            this.result = '—';
                            this.error = false;
                            return;
                        }
                        
                        try {
                            const res = math.evaluate(this.formulaValue, { x: Number(this.testInput) });
                            if (typeof res !== 'number' || !isFinite(res)) {
                                this.result = 'Invalid result';
                                this.error = true;
                            } else {
                                this.result = parseFloat(res.toPrecision(10)).toString();
                                this.error = false;
                            }
                        } catch (e) {
                            this.result = 'Error: ' + e.message;
                            this.error = true;
                        }
                    }
                }))
            });
        </script>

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

                $('#devicesTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: "{{ route('devices.index') }}",
                    columns: [
                        { data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false },
                        { data: 'sensor_info', name: 'name' },
                        { data: 'sensor_device', name: 'node_id' },
                        { data: 'unit', name: 'unit' },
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
                    lengthMenu: [
                        [10, 25, 50, -1],
                        [10, 25, 50, "All"]
                    ],
                    dom: '<"flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6"<"flex items-center gap-3"l><"relative w-full lg:w-auto"f>>rtip',
                    buttons: {
                        dom: {
                            button: {
                                className: ''
                            }
                        },
                        buttons: [
                            { extend: 'excel', text: 'Excel', exportOptions: { columns: @json($deviceExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800 border border-emerald-200 dark:border-emerald-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'pdf', text: 'PDF', exportOptions: { columns: @json($deviceExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-900 dark:text-rose-100 dark:hover:bg-rose-800 border border-rose-200 dark:border-rose-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'print', text: 'Print', exportOptions: { columns: @json($deviceExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600 border border-slate-200 dark:border-slate-600 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction },
                            { extend: 'copy', text: 'Copy', exportOptions: { columns: @json($deviceExportColumns) }, className: 'inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900 dark:text-indigo-100 dark:hover:bg-indigo-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-4 py-2 text-xs font-bold transition-all shadow-sm', action: newExportAction }
                        ]
                    },
                    language: {
                        search: "",
                        searchPlaceholder: "Search sensors...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function() {
                        $('.dataTables_filter input').addClass(
                            'w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-primary-500 transition-all dark:text-white'
                        );
                        $('#devicesTable').DataTable().buttons().container().appendTo('#exportButtonsContainer');
                    }
                });
                window.refreshTable = function() {
                    $('#devicesTable').DataTable().ajax.reload();
                }
            });
        </script>
    @endpush
</x-app-layout>
