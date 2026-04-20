<x-app-layout>
    <div x-data="{ pageName: `Sensor Detail` }">
        <x-breadcrumb />
    </div>

    <div class="mt-6 space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">{{ $device->name }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $device->node->name ?? 'Standalone Sensor' }} · {{ strtoupper($device->type) }} · Unit {{ $device->unit }}
                </p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('dashboard.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    Back to Dashboard
                </a>
                <a href="{{ route('devices.edit', $device->id) }}" class="inline-flex items-center rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600">
                    Edit Sensor
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Latest Reading</p>
                <div class="mt-3 flex items-end gap-2">
                    <span class="text-4xl font-black text-slate-900 dark:text-white">
                        {{ $device->latestReading ? number_format($device->latestReading->value, 2) : '—' }}
                    </span>
                    <span class="pb-1 text-sm font-semibold text-slate-400">{{ $device->unit }}</span>
                </div>
                <p class="mt-3 text-xs font-mono text-slate-400">
                    {{ $device->latestReading?->received_at?->format('Y-m-d H:i:s') ?? 'No reading received yet.' }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Alarm Status</p>
                @if ($device->alarmRule)
                    <p class="mt-3 text-lg font-black text-slate-900 dark:text-white">{{ $device->alarmRule->name ?: 'Alarm Rule Active' }}</p>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Cooldown {{ $device->alarmRule->cooldown_seconds }}s · {{ $device->alarmRule->is_enabled ? 'Enabled' : 'Paused' }}</p>
                @else
                    <p class="mt-3 text-lg font-black text-slate-900 dark:text-white">No alarm rule</p>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">This sensor does not have threshold monitoring configured yet.</p>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">CCTV Status</p>
                <p class="mt-3 text-lg font-black text-slate-900 dark:text-white">
                    {{ $device->hasCctvConfig() ? 'Configured' : 'Not configured' }}
                </p>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    {{ $device->hasCctvConfig() ? 'Auto-capture runs every time this detail page is opened.' : 'No CCTV source is attached to this sensor.' }}
                </p>
            </div>
        </div>

        @if (config('features.cctv_capture_enabled') && $device->cctv_enabled)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 dark:text-white">Latest CCTV Capture</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            The image below is captured automatically when this page is opened.
                        </p>
                    </div>
                    <div class="rounded-xl px-4 py-2 text-sm font-semibold
                        {{ $captureResult['status'] === 'success' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-300' }}">
                        {{ $captureResult['message'] }}
                    </div>
                </div>

                @if ($device->latestSuccessfulCapture)
                    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-950">
                        <img src="{{ asset($device->latestSuccessfulCapture->image_path) }}" alt="Latest CCTV capture for {{ $device->name }}" class="h-auto w-full object-cover">
                    </div>
                    <p class="mt-3 text-xs font-mono text-slate-400">
                        Captured at {{ $device->latestSuccessfulCapture->captured_at?->format('Y-m-d H:i:s') ?? '—' }}
                    </p>
                @else
                    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        No successful CCTV capture has been stored yet.
                    </div>
                @endif

                @if ($device->captures->isNotEmpty())
                    <div class="mt-6">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Recent Capture Attempts</h3>
                        <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                                <thead class="bg-slate-50 dark:bg-slate-800/50">
                                    <tr class="text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        <th class="px-4 py-3">Time</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Source</th>
                                        <th class="px-4 py-3">Message</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($device->captures as $capture)
                                        <tr class="bg-white dark:bg-slate-900">
                                            <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">{{ $capture->captured_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                            <td class="px-4 py-3 text-sm font-semibold {{ $capture->status === 'success' ? 'text-emerald-600 dark:text-emerald-300' : 'text-red-600 dark:text-red-300' }}">{{ strtoupper($capture->status) }}</td>
                                            <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">{{ $capture->source_type ?: '—' }}</td>
                                            <td class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">{{ $capture->error_message ?: 'Capture stored successfully.' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-black text-slate-900 dark:text-white">Recent Readings</h2>
                <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-50 dark:bg-slate-800/50">
                            <tr class="text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-4 py-3">Time</th>
                                <th class="px-4 py-3">Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($device->deviceReadings as $reading)
                                <tr class="bg-white dark:bg-slate-900">
                                    <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">{{ $reading->received_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold text-slate-900 dark:text-white">{{ number_format($reading->value, 2) }} {{ $device->unit }}</td>
                                </tr>
                            @empty
                                <tr class="bg-white dark:bg-slate-900">
                                    <td colspan="2" class="px-4 py-6 text-center text-sm text-slate-500 dark:text-slate-400">No readings available yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-black text-slate-900 dark:text-white">Recent Alarm Logs</h2>
                <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead class="bg-slate-50 dark:bg-slate-800/50">
                            <tr class="text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-4 py-3">Time</th>
                                <th class="px-4 py-3">Level</th>
                                <th class="px-4 py-3">Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($device->alarmLogs as $log)
                                <tr class="bg-white dark:bg-slate-900">
                                    <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">{{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold text-slate-900 dark:text-white">{{ $log->alarm_level }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">{{ number_format($log->value, 2) }} {{ $device->unit }}</td>
                                </tr>
                            @empty
                                <tr class="bg-white dark:bg-slate-900">
                                    <td colspan="3" class="px-4 py-6 text-center text-sm text-slate-500 dark:text-slate-400">No alarm logs recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
