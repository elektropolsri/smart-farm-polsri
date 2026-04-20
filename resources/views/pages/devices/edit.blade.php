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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="name" :value="__('Sensor Name')" required />
                    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name"
                        :value="old('name', $device->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="node_id" :value="__('Parent Sensor Device')" />
                    <select id="node_id" name="node_id" class="block mt-1 w-full rounded-md border-gray-300 outline-none  dark:bg-gray-800 dark:border-gray-700 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500 shadow-sm focus:ring-primary-500 focus:border-primary-500 focus:ring focus:ring-opacity-50">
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



            <!-- Value Path -->
            <div>
                <x-input-label for="value_path" :value="__('Value Path (JSON)')" class="text-xs" />
                <x-text-input id="value_path" class="block mt-1 w-full font-mono text-sm" type="text" name="value_path"
                    :value="old('value_path', $device->value_path)" placeholder="e.g. mm_per_menit" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">The specific JSON key used to extract the sensor value (e.g. <code>level_a</code>). Leave empty if the payload is a raw numeric string.</p>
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

</x-app-layout>
