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

        <form method="POST" action="{{ route('nodes.update', $node->id) }}" class="p-6 space-y-4">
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

            <!-- MQTT & Filters -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <x-input-label for="mqtt_topic" :value="__('MQTT Topic')" required />
                    <x-text-input id="mqtt_topic" class="block mt-1 w-full font-mono text-sm" type="text" name="mqtt_topic"
                        :value="old('mqtt_topic', $node->mqtt_topic)" required />
                    <x-input-error :messages="$errors->get('mqtt_topic')" class="mt-2" />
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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="latitude" :value="__('Latitude')" />
                    <x-text-input id="latitude" class="block mt-1 w-full" type="number" step="0.0000001" min="-90" max="90" name="latitude"
                        :value="old('latitude', $node->latitude)" placeholder="-6.2000000" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Optional. Used to place this sensor device on the dashboard map. Decimal comma or dot is accepted.</p>
                    <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="longitude" :value="__('Longitude')" />
                    <x-text-input id="longitude" class="block mt-1 w-full" type="number" step="0.0000001" min="-180" max="180" name="longitude"
                        :value="old('longitude', $node->longitude)" placeholder="106.8000000" />
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Optional. Decimal comma or dot is accepted. The map marker is shown only when both coordinates are filled.</p>
                    <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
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

            @if (config('features.cctv_capture_enabled'))
                <!-- CCTV belongs to the physical card/node because one sensor card can expose multiple parameters. -->
                <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40 p-5 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Optional CCTV Capture</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Auto-captures one image whenever this sensor device detail page is opened.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
                            <input type="checkbox" name="cctv_enabled" value="1" class="rounded border-gray-300 text-primary-500 focus:ring-primary-500" {{ old('cctv_enabled', $node->cctv_enabled) ? 'checked' : '' }}>
                            Enable CCTV
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="cctv_source_type" :value="__('Source Type')" class="text-xs" />
                            <select id="cctv_source_type" name="cctv_source_type" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm text-sm">
                                <option value="">-- Choose Source --</option>
                                <option value="snapshot" {{ old('cctv_source_type', $node->cctv_source_type) === 'snapshot' ? 'selected' : '' }}>HTTP Snapshot</option>
                                <option value="vendor_api" {{ old('cctv_source_type', $node->cctv_source_type) === 'vendor_api' ? 'selected' : '' }}>Vendor API Image</option>
                                <option value="rtsp" {{ old('cctv_source_type', $node->cctv_source_type) === 'rtsp' ? 'selected' : '' }}>RTSP</option>
                            </select>
                            <x-input-error :messages="$errors->get('cctv_source_type')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="cctv_timeout_seconds" :value="__('Capture Timeout (Seconds)')" class="text-xs" />
                            <x-text-input id="cctv_timeout_seconds" class="block mt-1 w-full" type="number" min="1" max="60" name="cctv_timeout_seconds"
                                :value="old('cctv_timeout_seconds', $node->cctv_timeout_seconds ?? 10)" />
                            <x-input-error :messages="$errors->get('cctv_timeout_seconds')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="cctv_capture_url" :value="__('Capture URL')" class="text-xs" />
                        <x-text-input id="cctv_capture_url" class="block mt-1 w-full" type="url" name="cctv_capture_url"
                            :value="old('cctv_capture_url', $node->cctv_capture_url)" placeholder="https://camera.example/snapshot.jpg" />
                        <x-input-error :messages="$errors->get('cctv_capture_url')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="cctv_auth_type" :value="__('Auth Type')" class="text-xs" />
                            <select id="cctv_auth_type" name="cctv_auth_type" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm text-sm">
                                <option value="none" {{ old('cctv_auth_type', $node->cctv_auth_type ?? 'none') === 'none' ? 'selected' : '' }}>None</option>
                                <option value="basic" {{ old('cctv_auth_type', $node->cctv_auth_type) === 'basic' ? 'selected' : '' }}>Basic Auth</option>
                                <option value="bearer" {{ old('cctv_auth_type', $node->cctv_auth_type) === 'bearer' ? 'selected' : '' }}>Bearer Token</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="cctv_username" :value="__('Username')" class="text-xs" />
                            <x-text-input id="cctv_username" class="block mt-1 w-full" type="text" name="cctv_username"
                                :value="old('cctv_username', $node->cctv_username)" />
                        </div>
                        <div>
                            <x-input-label for="cctv_password_or_token" :value="__('Password / Token')" class="text-xs" />
                            <x-text-input id="cctv_password_or_token" class="block mt-1 w-full" type="text" name="cctv_password_or_token"
                                :value="old('cctv_password_or_token', $node->cctv_password_or_token)" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="cctv_notes" :value="__('CCTV Notes')" class="text-xs" />
                        <textarea id="cctv_notes" name="cctv_notes" rows="3" class="block mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm text-sm">{{ old('cctv_notes', $node->cctv_notes) }}</textarea>
                    </div>
                </div>
            @endif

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
