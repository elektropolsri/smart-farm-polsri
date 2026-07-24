<x-app-layout>
    <div x-data="{ pageName: `Update Device` }">
        <x-breadcrumb />
    </div>

    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror
    @if ($errors->has('area_id'))
        <x-error-alert message="{{ $errors->first('area_id') }}" />
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

        <form method="POST" action="{{ route('devices.update', $device->id) }}" class="p-6 space-y-4"
            x-data="{
                nodeProtocols: {
                    @foreach($nodes as $node)
                        '{{ $node->id }}': '{{ $node->protocol_type ?? 'MQTT' }}',
                    @endforeach
                },
                selectedNodeId: '{{ old('node_id', $device->node_id) }}',
                modbusDataType: '{{ old('modbus_data_type', $device->modbus_data_type ?? 'INT16') }}',
                get selectedProtocol() {
                    return this.selectedNodeId ? this.nodeProtocols[this.selectedNodeId] : 'MQTT';
                }
            }">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="name" :value="__('Sensor Name')" required />
                    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name"
                        :value="old('name', $device->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="node_id" :value="__('Parent Sensor Device')" />
                    <select id="node_id" name="node_id" x-model="selectedNodeId" class="block mt-1 w-full rounded-md border-gray-300 outline-none  dark:bg-gray-800 dark:border-gray-700 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500 shadow-sm focus:ring-primary-500 focus:border-primary-500 focus:ring focus:ring-opacity-50">
                        <option value="">-- Choose Sensor Device --</option>
                        @foreach ($nodes as $node)
                            <option value="{{ $node->id }}" {{ old('node_id', $device->node_id) == $node->id ? 'selected' : '' }}>
                                {{ $node->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('node_id')" class="mt-2" />
                </div>
            </div>

            <!-- Unit -->
            <div class="grid grid-cols-1 gap-4">

                <div>
                    <x-input-label for="unit" :value="__('Unit')" required class="text-xs" />
                    <x-text-input id="unit" class="block mt-1 w-full" type="text" name="unit"
                        :value="old('unit', $device->unit)" required placeholder="e.g. mm" />
                </div>
            </div>

            <div>
                <x-input-label for="notes" :value="__('Notes')" class="text-xs" />
                <textarea id="notes" name="notes" rows="3"
                    class="block mt-1 w-full rounded-md border-gray-300 shadow-sm outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:border-primary-500 focus:ring-primary-500"
                    placeholder="e.g. Suhu ideal untuk pertumbuhan tanaman">{{ old('notes', $device->notes) }}</textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Keterangan ini akan ditampilkan di dashboard untuk parameter ini.</p>
                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
            </div>



            <!-- Value Path -->
            <div x-show="selectedProtocol === 'MQTT'" x-transition>
                <x-input-label for="value_path" :value="__('Value Path (JSON)')" class="text-xs" />
                <x-text-input id="value_path" class="block mt-1 w-full font-mono text-sm" type="text" name="value_path"
                    :value="old('value_path', $device->value_path)" placeholder="e.g. mm_per_menit" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">The specific JSON key used to extract the sensor value (e.g. <code>level_a</code>). Leave empty if the payload is a raw numeric string.
                    <a href="{{ route('docs.value-path-guide') }}" target="_blank" class="font-bold text-primary-500 hover:text-primary-600 dark:text-primary-400 hover:underline ml-1">📖 View Syntax Guide →</a>
                </p>
            </div>

            <!-- Modbus Register Config -->
            <div x-show="selectedProtocol === 'MODBUS_TCP'" x-transition class="space-y-4" style="display: none;">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="modbus_register_address" :value="__('Register Address')" required class="text-xs" />
                        <x-text-input id="modbus_register_address" class="block mt-1 w-full font-mono text-sm" type="number" name="modbus_register_address"
                            :value="old('modbus_register_address', $device->modbus_register_address ?? 0)" />
                    </div>
                    <div>
                        <x-input-label for="modbus_register_type" :value="__('Register Type')" required class="text-xs" />
                        <select id="modbus_register_type" name="modbus_register_type" class="block mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-white shadow-sm text-sm">
                            <option value="HOLDING_REGISTER" {{ old('modbus_register_type', $device->modbus_register_type) == 'HOLDING_REGISTER' ? 'selected' : '' }}>Holding Register</option>
                            <option value="INPUT_REGISTER" {{ old('modbus_register_type', $device->modbus_register_type) == 'INPUT_REGISTER' ? 'selected' : '' }}>Input Register</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="modbus_data_type" :value="__('Data Type')" required class="text-xs" />
                        <select id="modbus_data_type" name="modbus_data_type" x-model="modbusDataType" class="block mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-white shadow-sm text-sm">
                            <option value="INT16" {{ old('modbus_data_type', $device->modbus_data_type) == 'INT16' ? 'selected' : '' }}>INT16 — Signed (1 Reg)</option>
                            <option value="UINT16" {{ old('modbus_data_type', $device->modbus_data_type) == 'UINT16' ? 'selected' : '' }}>UINT16 — Unsigned (1 Reg)</option>
                            <option value="FLOAT32" {{ old('modbus_data_type', $device->modbus_data_type) == 'FLOAT32' ? 'selected' : '' }}>FLOAT32 (2 Regs)</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="modbus_scale" :value="__('Scale Factor')" required class="text-xs" />
                        <x-text-input id="modbus_scale" class="block mt-1 w-full text-sm" type="number" step="0.01" name="modbus_scale"
                            :value="old('modbus_scale', $device->modbus_scale ?? 1)" />
                    </div>
                </div>
                <div x-show="modbusDataType === 'FLOAT32'" x-transition class="grid grid-cols-1 gap-4" style="display: none;">
                    <div>
                        <x-input-label for="modbus_byte_order" :value="__('Byte Order (Endianness)')" class="text-xs" />
                        <select id="modbus_byte_order" name="modbus_byte_order" class="block mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-white shadow-sm text-sm">
                            <option value="ABCD" {{ old('modbus_byte_order', $device->modbus_byte_order) == 'ABCD' ? 'selected' : '' }}>ABCD — Big-Endian (Default)</option>
                            <option value="DCBA" {{ old('modbus_byte_order', $device->modbus_byte_order) == 'DCBA' ? 'selected' : '' }}>DCBA — Little-Endian</option>
                            <option value="CDAB" {{ old('modbus_byte_order', $device->modbus_byte_order) == 'CDAB' ? 'selected' : '' }}>CDAB — Mid-Big (Word Swap)</option>
                            <option value="BADC" {{ old('modbus_byte_order', $device->modbus_byte_order) == 'BADC' ? 'selected' : '' }}>BADC — Mid-Little (Byte Swap)</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Sesuaikan dengan datasheet PLC/Sensor Anda. Default ABCD cocok untuk kebanyakan merek.</p>
                    </div>
                </div>
            </div> <!-- Close Modbus Register Config -->

            <!-- Value Processing -->
            <div class="space-y-4 border-t border-gray-200 dark:border-gray-700 pt-4 mt-6"
                 x-data="formulaTester('{{ addslashes(old('value_formula', $device->value_formula)) }}')">
                <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest">Value Processing</h4>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="value_formula" :value="__('Conversion Formula')" class="text-xs" />
                        <x-text-input id="value_formula" x-model="formulaValue" @input="calculate()" class="block mt-1 w-full font-mono text-sm" type="text" name="value_formula"
                            placeholder="e.g. x / 100" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Use <code>x</code> as variable. E.g. <code>x / 100</code>, <code>x * 0.01</code>, <code>sqrt(x)</code>. Applied before saving to DB.</p>
                    </div>
                    <div>
                        <x-input-label for="display_decimals" :value="__('Decimal Places')" class="text-xs" />
                        <x-text-input id="display_decimals" class="block mt-1 w-full text-sm" type="number" min="0" max="10" name="display_decimals"
                            :value="old('display_decimals', $device->display_decimals)" placeholder="Auto" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Digits after decimal point on display. Leave empty to show raw value.</p>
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
                            <input type="number" step="any" x-model.number="testInput" @input="calculate()" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm py-2">
                        </div>
                        <div class="hidden sm:block text-slate-400 pt-5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </div>
                        <div class="w-full sm:flex-1">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Output Result</label>
                            <div class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-gray-900 px-4 py-2 text-sm font-mono flex items-center h-[38px]"
                                :class="error ? 'text-red-500 bg-red-50 dark:bg-red-900/10' : 'text-primary-600 dark:text-primary-400 font-bold'">
                                <span x-text="result"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status -->
            <div>
                <x-input-label for="is_active" :value="__('Status')" required class="text-xs" />
                <select id="is_active" name="is_active" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="1" {{ old('is_active', $device->is_active) == '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ old('is_active', $device->is_active) == '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <!-- Actions -->
            <div class="flex justify-end space-x-3 pt-4">
                <a href="{{ route('devices.index') }}"
                    class="px-4 py-2 text-xs font-medium text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200">
                    Back
                </a>
                <button type="submit"
                    class="px-4 py-2 text-xs font-medium text-white bg-gradient-to-r from-blue-500 to-purple-600 rounded-xl">
                    Update
                </button>
            </div>
        </form>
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
        })
    </script>
    @endpush

</x-app-layout>
