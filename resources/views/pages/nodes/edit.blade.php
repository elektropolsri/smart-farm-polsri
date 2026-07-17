<x-app-layout>
    <div x-data="{ pageName: `Update Sensor Device` }">
        <x-breadcrumb />
    </div>

    @error('error')
        <x-error-alert message="{{ $message }}" />
    @enderror
    @if ($errors->has('area_id'))
        <x-error-alert message="{{ $errors->first('area_id') }}" />
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

        <form method="POST" action="{{ route('nodes.update', $node->id) }}" class="p-6 space-y-4" x-data="{ protocol: '{{ old('protocol_type', $node->protocol_type ?? 'MQTT') }}' }">
            @csrf
            @method('PUT')

            <div class="bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500 p-4 rounded-r-lg mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800 dark:text-blue-200">Sensor Device Info</h3>
                        <p class="mt-1 text-sm text-blue-700 dark:text-blue-300">
                            Update the physical sensor device configuration here. Attached parameters are managed separately.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Name & Area -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="name" :value="__('Sensor Device Name')" required />
                    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name"
                        :value="old('name', $node->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="area_id" :value="__('Area (Optional)')" />
                    <select id="area_id" name="area_id" class="block mt-1 w-full rounded-md border-gray-300 outline-none dark:bg-gray-800 dark:border-gray-700 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500 shadow-sm focus:ring-primary-500 focus:border-primary-500 focus:ring focus:ring-opacity-50">
                        <option value="">-- Standalone Sensor Device --</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id', $node->area_id) == $area->id ? 'selected' : '' }}>
                                {{ $area->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('area_id')" class="mt-2" />
                </div>
            </div>

            <!-- Protocol Type -->
            <div>
                <x-input-label :value="__('Protocol Type')" required class="text-xs mb-2" />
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

            <!-- MQTT & Filters -->
            <div x-show="protocol === 'MQTT'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <x-input-label for="mqtt_topic" :value="__('MQTT Topic')" required />
                    <x-text-input id="mqtt_topic" class="block mt-1 w-full font-mono text-sm" type="text" name="mqtt_topic"
                        :value="old('mqtt_topic', $node->mqtt_topic)" required />
                    <x-input-error :messages="$errors->get('mqtt_topic')" class="mt-2" />
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="mqtt_broker_id" :value="__('MQTT Broker')" />
                    <select id="mqtt_broker_id" name="mqtt_broker_id" class="block mt-1 w-full rounded-md border-gray-300 outline-none dark:bg-gray-800 dark:border-gray-700 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500 shadow-sm focus:ring-primary-500 focus:border-primary-500 focus:ring focus:ring-opacity-50">
                        <option value="">-- Use Default Broker (.env) --</option>
                        @foreach ($mqttBrokers as $broker)
                            <option value="{{ $broker->id }}" {{ old('mqtt_broker_id', $node->mqtt_broker_id) == $broker->id ? 'selected' : '' }}>
                                {{ $broker->name }} ({{ $broker->host }}:{{ $broker->port }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Leave empty to use the system's main broker configured in .env</p>
                    <x-input-error :messages="$errors->get('mqtt_broker_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="filter_key" :value="__('Filter Key (Opt)')" />
                    <x-text-input id="filter_key" class="block mt-1 w-full font-mono text-sm" type="text" name="filter_key"
                        :value="old('filter_key', $node->filter_key)" placeholder="e.g. devEUI" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JSON key to identify unique hardware (e.g. <code>devEUI</code>). Leave empty if the topic is unique.</p>
                </div>

                <div>
                    <x-input-label for="filter_value" :value="__('Filter Value (Opt)')" />
                    <x-text-input id="filter_value" class="block mt-1 w-full font-mono text-sm" type="text" name="filter_value"
                        :value="old('filter_value', $node->filter_value)" placeholder="e.g. 71c8d219c4" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">The specific ID value to match within the payload.</p>
                </div>
            </div>

            <!-- Modbus Config -->
            <div x-show="protocol === 'MODBUS_TCP'" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-6" style="display: none;">
                <div class="md:col-span-1">
                    <x-input-label for="modbus_ip" :value="__('Modbus IP Address')" required />
                    <x-text-input id="modbus_ip" class="block mt-1 w-full font-mono text-sm" type="text" name="modbus_ip"
                        :value="old('modbus_ip', $node->modbus_ip)" placeholder="192.168.1.100" />
                    <x-input-error :messages="$errors->get('modbus_ip')" class="mt-2" />
                </div>
                <div class="md:col-span-1">
                    <x-input-label for="modbus_port" :value="__('Modbus Port')" required />
                    <x-text-input id="modbus_port" class="block mt-1 w-full font-mono text-sm" type="number" name="modbus_port"
                        :value="old('modbus_port', $node->modbus_port ?? 502)" />
                    <x-input-error :messages="$errors->get('modbus_port')" class="mt-2" />
                </div>
                <div class="md:col-span-1">
                    <x-input-label for="modbus_unit_id" :value="__('Unit ID / Slave ID')" required />
                    <x-text-input id="modbus_unit_id" class="block mt-1 w-full" type="number" name="modbus_unit_id"
                        :value="old('modbus_unit_id', $node->modbus_unit_id ?? 1)" />
                    <x-input-error :messages="$errors->get('modbus_unit_id')" class="mt-2" />
                </div>
                <div class="md:col-span-1">
                    <x-input-label for="modbus_polling_interval" :value="__('Polling Interval (ms)')" required />
                    <x-text-input id="modbus_polling_interval" class="block mt-1 w-full" type="number" name="modbus_polling_interval"
                        :value="old('modbus_polling_interval', $node->modbus_polling_interval ?? 3000)" />
                    <x-input-error :messages="$errors->get('modbus_polling_interval')" class="mt-2" />
                </div>
            </div>


            <!-- Status -->
            <div>
                <x-input-label for="is_active" :value="__('Status')" required class="text-xs" />
                <select id="is_active" name="is_active" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="1" {{ old('is_active', $node->is_active) ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ !old('is_active', $node->is_active) ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>



            <!-- Actions -->
            <div class="flex justify-end space-x-3 pt-4">
                <a href="{{ route('nodes.index') }}"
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

</x-app-layout>
