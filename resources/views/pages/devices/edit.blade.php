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

        <form method="POST" action="{{ route('devices.update', $device->id) }}" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <!-- Name -->
            <div>
                <x-input-label for="name" :value="__('Device Name')" required class="text-xs" />
                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $device->name)"
                    required autocomplete="name" placeholder="Enter the name" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <!-- Area -->
            <div>
                <x-input-label for="area_id" :value="__('Area')" required class="text-xs" />
                <select name="area_id" id="area_id"
                    class="form-input w-full px-4 py-2.5 transition-all duration-200 text-sm text-gray-800 bg-transparent border border-gray-300 rounded-lg appearance-none dark:bg-dark-900 h-11 bg-none shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                    autofocus>
                    <option value="">-- No Area (Optional) --</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" {{ old('area_id', $device->area_id) == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('area_id')" class="mt-2" />
            </div>

            <!-- Type & Unit -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="type" :value="__('Sensor Type')" required class="text-xs" />
                    <select id="type" name="type" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <option value="level" {{ old('type', $device->type) === 'level' ? 'selected' : '' }}>🌊 Level</option>
                        <option value="rainfall" {{ old('type', $device->type) === 'rainfall' ? 'selected' : '' }}>🌧️ Rainfall</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="unit" :value="__('Unit')" required class="text-xs" />
                    <x-text-input id="unit" class="block mt-1 w-full" type="text" name="unit"
                        :value="old('unit', $device->unit)" required placeholder="e.g. mm" />
                </div>
            </div>

            <!-- MQTT Topic -->
            <div>
                <x-input-label for="mqtt_topic" :value="__('MQTT Topic')" class="text-xs" />
                <x-text-input id="mqtt_topic" class="block mt-1 w-full" type="text" name="mqtt_topic"
                    :value="old('mqtt_topic', $device->mqtt_topic)" placeholder="e.g. AP2/T1/Data" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">The MQTT topic this sensor's data arrives on.</p>
            </div>

            <!-- Value Path -->
            <div>
                <x-input-label for="value_path" :value="__('Value Path (JSON)')" class="text-xs" />
                <x-text-input id="value_path" class="block mt-1 w-full" type="text" name="value_path"
                    :value="old('value_path', $device->value_path)" placeholder="e.g. sensors.level_a (leave empty for raw)" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JSON path to extract value. Leave empty if payload is a raw number.</p>
            </div>

            <!-- Status -->
            <div>
                <x-input-label for="is_active" :value="__('Status')" required class="text-xs" />
                <select id="is_active" name="is_active" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="1" {{ old('is_active', $device->is_active) ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ !old('is_active', $device->is_active) ? 'selected' : '' }}>Inactive</option>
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

</x-app-layout>
