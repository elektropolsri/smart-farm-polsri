<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    @endpush

    @php
        // Keep export column selection outside inline @json ternaries to avoid Blade parsing issues.
        $deviceExportColumns = config('features.cctv_capture_enabled') ? [1, 2, 3, 4, 5] : [1, 2, 3, 4];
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

    <div x-data="{ createModal: {{ session('show_create_modal') ? 'true' : 'false' }}, deleteModal: false, deviceId: null }" x-init="$watch('createModal', value => window.setModalPageScrollLock(value || deleteModal));
    $watch('deleteModal', value => window.setModalPageScrollLock(createModal || value))">

        <!-- Table Section (Premium Tailwind) -->
        <div
            class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
            <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Sensor Inventory</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage individual sensor parameters
                            and data extraction paths</p>
                    </div>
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
                        <button @click="createModal = true"
                            class="inline-flex items-center px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            New Sensor
                        </button>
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
                                <th class="px-4 py-3 text-center">Type</th>
                                <th class="px-4 py-3 text-center">Unit</th>
                                @if (config('features.cctv_capture_enabled'))
                                    <th class="px-4 py-3 text-center">CCTV</th>
                                @endif
                                <th class="px-4 py-3 text-center w-24">Action</th>
                            </tr>
                        </thead>
                        <tbody class="space-y-4">
                            @foreach ($devices as $index => $device)
                                <tr
                                    class="group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700">
                                    <td
                                        class="px-4 py-4 text-sm text-slate-500 dark:text-slate-400 text-center rounded-l-xl border-y border-l border-slate-100 dark:border-slate-800 font-medium">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-4 py-4 border-y border-slate-100 dark:border-slate-800">
                                        <div class="flex flex-col">
                                            <span
                                                class="text-sm font-bold text-slate-900 dark:text-white">{{ $device->name }}</span>
                                            <code
                                                class="text-[10px] text-brand-500 font-mono mt-0.5">{{ $device->value_path ?? 'RAW' }}</code>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 border-y border-slate-100 dark:border-slate-800">
                                        <span
                                            class="text-sm text-slate-600 dark:text-slate-300">{{ $device->node->name ?? '—' }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest
                                            {{ $device->type === 'level' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200' : 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-200' }}">
                                            {{ $device->type === 'level' ? '🌊 Level' : '🌧️ Rainfall' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800">
                                        <span
                                            class="text-sm font-black text-slate-700 dark:text-slate-200">{{ $device->unit }}</span>
                                    </td>
                                    @if (config('features.cctv_capture_enabled'))
                                        <td
                                            class="px-4 py-4 text-center border-y border-slate-100 dark:border-slate-800">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest
                                                {{ $device->hasCctvConfig() ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                {{ $device->hasCctvConfig() ? '📸 Ready' : '— None' }}
                                            </span>
                                        </td>
                                    @endif
                                    <td
                                        class="px-4 py-4 text-center rounded-r-xl border-y border-r border-slate-100 dark:border-slate-800">
                                        <div class="flex items-center justify-center space-x-2">
                                            <a href="{{ route('devices.show', $device->id) }}"
                                                class="p-2 text-slate-400 hover:text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 rounded-lg transition-all"
                                                title="View Sensor Detail">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12H9m12 0c-2.485 4-6 6-9 6s-6.515-2-9-6c2.485-4 6-6 9-6s6.515 2 9 6z" />
                                                </svg>
                                            </a>
                                            <a href="{{ route('devices.edit', $device->id) }}"
                                                class="p-2 text-slate-400 hover:text-brand-500 hover:bg-brand-50 dark:hover:bg-brand-500/10 rounded-lg transition-all"
                                                title="Edit Sensor">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </a>
                                            <button @click="deleteModal = true; deviceId = {{ $device->id }}"
                                                class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-all"
                                                title="Delete Sensor">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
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
                            class="flex min-h-0 flex-1 flex-col overflow-hidden">
                            @csrf
                            <input type="hidden" name="is_active" value="1">
                            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4 sm:px-6 sm:py-5">
                                <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                                    <div>
                                        <label for="name"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Sensor Name
                                            <span class="text-red-500">*</span></label>
                                        <input id="name" type="text" name="name" required
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-brand-500 focus:ring-2 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            placeholder="e.g. Water Level Sensor A1">
                                    </div>

                                    <div>
                                        <label for="node_id"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Parent
                                            Sensor Device</label>
                                        <select id="node_id" name="node_id" required
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-brand-500 focus:ring-2 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                            <option value="">-- Choose Sensor Device --</option>
                                            @foreach ($nodes as $node)
                                                <option value="{{ $node->id }}"
                                                    {{ old('node_id') == $node->id ? 'selected' : '' }}>{{ $node->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label for="type"
                                                class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Sensor
                                                Type</label>
                                            <select id="type" name="type" required
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-brand-500 focus:ring-2 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                <option value="level">🌊 Water Level</option>
                                                <option value="rainfall">🌧️ Rainfall</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="unit"
                                                class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Measurement
                                                Unit</label>
                                            <input id="unit" type="text" name="unit" value="mm" required
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition-all focus:border-brand-500 focus:ring-2 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                placeholder="e.g. mm or cm">
                                        </div>
                                    </div>

                                    <div>
                                        <label for="value_path"
                                            class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">JSON Value
                                            Path</label>
                                        <input id="value_path" type="text" name="value_path"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] font-mono outline-none transition-all focus:border-brand-500 focus:ring-2 focus:ring-brand-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                            placeholder="e.g. sensors.water_level">
                                        <p class="mt-1.5 text-[10px] italic text-slate-400">Leave empty if payload is raw
                                            numeric data.</p>
                                    </div>

                                    @if (config('features.cctv_capture_enabled'))
                                        <div
                                            class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:col-span-2 sm:p-5 dark:border-slate-700 dark:bg-slate-800/40">
                                            <div class="flex items-center justify-between gap-3">
                                                <div>
                                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Optional CCTV
                                                        Capture</h3>
                                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Used for
                                                        automatic image capture when this sensor detail page is opened.</p>
                                                </div>
                                                <label
                                                    class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-300">
                                                    <input type="checkbox" name="cctv_enabled" value="1"
                                                        class="rounded border-slate-300 text-brand-500 focus:ring-brand-500"
                                                        {{ old('cctv_enabled') ? 'checked' : '' }}>
                                                    Enable CCTV
                                                </label>
                                            </div>

                                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                                <div>
                                                    <label for="cctv_source_type"
                                                        class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Source
                                                        Type</label>
                                                    <select id="cctv_source_type" name="cctv_source_type"
                                                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                                        <option value="">-- Choose Source --</option>
                                                        <option value="snapshot"
                                                            {{ old('cctv_source_type') === 'snapshot' ? 'selected' : '' }}>HTTP
                                                            Snapshot</option>
                                                        <option value="vendor_api"
                                                            {{ old('cctv_source_type') === 'vendor_api' ? 'selected' : '' }}>
                                                            Vendor API Image</option>
                                                        <option value="rtsp"
                                                            {{ old('cctv_source_type') === 'rtsp' ? 'selected' : '' }}>RTSP
                                                            (requires custom backend support)</option>
                                                    </select>
                                                    @error('cctv_source_type')
                                                        <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                                <div>
                                                    <label for="cctv_timeout_seconds"
                                                        class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Capture
                                                        Timeout</label>
                                                    <input id="cctv_timeout_seconds" type="number"
                                                        name="cctv_timeout_seconds"
                                                        value="{{ old('cctv_timeout_seconds', 10) }}" min="1"
                                                        max="60"
                                                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                                    @error('cctv_timeout_seconds')
                                                        <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div>
                                                <label for="cctv_capture_url"
                                                    class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Capture
                                                    URL</label>
                                                <input id="cctv_capture_url" type="url" name="cctv_capture_url"
                                                    value="{{ old('cctv_capture_url') }}"
                                                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                    placeholder="https://camera.example/snapshot.jpg">
                                                @error('cctv_capture_url')
                                                    <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                                <div>
                                                    <label for="cctv_auth_type"
                                                        class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Auth
                                                        Type</label>
                                                    <select id="cctv_auth_type" name="cctv_auth_type"
                                                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                                        <option value="none"
                                                            {{ old('cctv_auth_type', 'none') === 'none' ? 'selected' : '' }}>
                                                            None</option>
                                                        <option value="basic"
                                                            {{ old('cctv_auth_type') === 'basic' ? 'selected' : '' }}>Basic
                                                            Auth</option>
                                                        <option value="bearer"
                                                            {{ old('cctv_auth_type') === 'bearer' ? 'selected' : '' }}>Bearer
                                                            Token</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="cctv_username"
                                                        class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Username</label>
                                                    <input id="cctv_username" type="text" name="cctv_username"
                                                        value="{{ old('cctv_username') }}"
                                                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                        placeholder="Optional">
                                                </div>
                                                <div>
                                                    <label for="cctv_password_or_token"
                                                        class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Password
                                                        / Token</label>
                                                    <input id="cctv_password_or_token" type="text"
                                                        name="cctv_password_or_token"
                                                        value="{{ old('cctv_password_or_token') }}"
                                                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                        placeholder="Optional">
                                                </div>
                                            </div>

                                            <div>
                                                <label for="cctv_notes"
                                                    class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">CCTV
                                                    Notes</label>
                                                <textarea id="cctv_notes" name="cctv_notes" rows="3"
                                                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                    placeholder="Vendor-specific notes, channel info, or deployment reminders.">{{ old('cctv_notes') }}</textarea>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="sticky bottom-0 z-10 flex shrink-0 gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:justify-end sm:px-6 dark:border-slate-800 dark:bg-slate-900">
                                <button type="button" @click="createModal = false"
                                    class="px-4 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all sm:min-w-36">Cancel</button>
                                <button type="submit"
                                    class="px-4 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-500/20 transition-all sm:min-w-40">Create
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
                $('#devicesTable').DataTable({
                    processing: true,
                    pageLength: 10,
                    lengthMenu: [
                        [10, 25, 50, -1],
                        [10, 25, 50, "All"]
                    ],
                    dom: '<"flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6"<"flex items-center gap-4"lB><"relative"f>>rtip',
                    buttons: [{
                        extend: 'collection',
                        text: '<span class="flex items-center gap-2">📥 Export</span>',
                        className: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-4 py-2 rounded-xl text-sm font-bold border border-slate-200 dark:border-slate-700 hover:bg-slate-200 transition-all',
                        buttons: [{
                                extend: 'copy',
                                text: '📋 Copy',
                                exportOptions: {
                                    columns: @json($deviceExportColumns)
                                }
                            },
                            {
                                extend: 'excel',
                                text: '📊 Excel',
                                exportOptions: {
                                    columns: @json($deviceExportColumns)
                                }
                            },
                            {
                                extend: 'pdf',
                                text: '📄 PDF',
                                exportOptions: {
                                    columns: @json($deviceExportColumns)
                                }
                            }
                        ]
                    }],
                    language: {
                        search: "",
                        searchPlaceholder: "Search sensors...",
                        lengthMenu: "Show _MENU_"
                    },
                    initComplete: function() {
                        $('.dataTables_filter input').addClass(
                            'w-64 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-brand-500 transition-all dark:text-white'
                        );
                    }
                });
                window.refreshTable = function() {
                    location.reload();
                }
            });
        </script>
    @endpush
</x-app-layout>
