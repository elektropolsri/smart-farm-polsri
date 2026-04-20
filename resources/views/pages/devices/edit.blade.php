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
                    <select id="node_id" name="node_id" class="block mt-1 w-full rounded-md border-gray-300 outline-none  dark:bg-gray-800 dark:border-gray-700 dark:text-white dark:focus:ring-brand-500 dark:focus:border-brand-500 shadow-sm focus:ring-brand-500 focus:border-brand-500 focus:ring focus:ring-opacity-50">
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

            @if (config('features.cctv_capture_enabled'))
                <!-- CCTV is configured per sensor so projects can opt in gradually without changing core monitoring flows. -->
                <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40 p-5 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Optional CCTV Capture</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Auto-captures a fresh CCTV image whenever the sensor detail page is opened.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
                            <input type="checkbox" name="cctv_enabled" value="1" class="rounded border-gray-300 text-brand-500 focus:ring-brand-500" {{ old('cctv_enabled', $device->cctv_enabled) ? 'checked' : '' }}>
                            Enable CCTV
                        </label>
                    </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="cctv_source_type" :value="__('Source Type')" class="text-xs" />
                        <select id="cctv_source_type" name="cctv_source_type" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm text-sm">
                            <option value="">-- Choose Source --</option>
                            <option value="snapshot" {{ old('cctv_source_type', $device->cctv_source_type) === 'snapshot' ? 'selected' : '' }}>HTTP Snapshot</option>
                            <option value="vendor_api" {{ old('cctv_source_type', $device->cctv_source_type) === 'vendor_api' ? 'selected' : '' }}>Vendor API Image</option>
                            <option value="rtsp" {{ old('cctv_source_type', $device->cctv_source_type) === 'rtsp' ? 'selected' : '' }}>RTSP</option>
                        </select>
                        <x-input-error :messages="$errors->get('cctv_source_type')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="cctv_timeout_seconds" :value="__('Capture Timeout (Seconds)')" class="text-xs" />
                        <x-text-input id="cctv_timeout_seconds" class="block mt-1 w-full" type="number" min="1" max="60" name="cctv_timeout_seconds"
                            :value="old('cctv_timeout_seconds', $device->cctv_timeout_seconds ?? 10)" />
                        <x-input-error :messages="$errors->get('cctv_timeout_seconds')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="cctv_capture_url" :value="__('Capture URL')" class="text-xs" />
                    <x-text-input id="cctv_capture_url" class="block mt-1 w-full" type="url" name="cctv_capture_url"
                        :value="old('cctv_capture_url', $device->cctv_capture_url)" placeholder="https://camera.example/snapshot.jpg" />
                    <x-input-error :messages="$errors->get('cctv_capture_url')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <x-input-label for="cctv_auth_type" :value="__('Auth Type')" class="text-xs" />
                        <select id="cctv_auth_type" name="cctv_auth_type" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm text-sm">
                            <option value="none" {{ old('cctv_auth_type', $device->cctv_auth_type ?? 'none') === 'none' ? 'selected' : '' }}>None</option>
                            <option value="basic" {{ old('cctv_auth_type', $device->cctv_auth_type) === 'basic' ? 'selected' : '' }}>Basic Auth</option>
                            <option value="bearer" {{ old('cctv_auth_type', $device->cctv_auth_type) === 'bearer' ? 'selected' : '' }}>Bearer Token</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="cctv_username" :value="__('Username')" class="text-xs" />
                        <x-text-input id="cctv_username" class="block mt-1 w-full" type="text" name="cctv_username"
                            :value="old('cctv_username', $device->cctv_username)" />
                    </div>
                    <div>
                        <x-input-label for="cctv_password_or_token" :value="__('Password / Token')" class="text-xs" />
                        <x-text-input id="cctv_password_or_token" class="block mt-1 w-full" type="text" name="cctv_password_or_token"
                            :value="old('cctv_password_or_token', $device->cctv_password_or_token)" />
                    </div>
                </div>

                <div>
                    <x-input-label for="cctv_notes" :value="__('CCTV Notes')" class="text-xs" />
                    <textarea id="cctv_notes" name="cctv_notes" rows="3" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm text-sm">{{ old('cctv_notes', $device->cctv_notes) }}</textarea>
                </div>
                </div>
            @endif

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
