<x-app-layout>
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @endpush

    <div x-data="{ pageName: `Sensor Device Detail` }">
        <x-breadcrumb />
    </div>

    <div class="mt-6 space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">{{ $node->name }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $node->area?->name ?? 'Standalone Sensor Device' }} · {{ $node->devices->count() }}
                    parameter{{ $node->devices->count() > 1 ? 's' : '' }}
                </p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('dashboard.index') }}"
                    class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    Back to Dashboard
                </a>
                <a href="{{ route('nodes.edit', $node->id) }}"
                    class="inline-flex items-center rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-600">
                    Edit Sensor Device
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <div
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">MQTT Topic</p>
                <p class="mt-3 break-all text-lg font-black text-slate-900 dark:text-white">{{ $node->mqtt_topic }}</p>
                @if ($node->filter_key)
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Filter
                        {{ $node->filter_key }}={{ $node->filter_value }}</p>
                @endif
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Sensor Device Status</p>
                <p class="mt-3 text-lg font-black text-slate-900 dark:text-white">
                    {{ $node->is_active ? 'Active' : 'Inactive' }}</p>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">This sensor device groups all parameters
                    reported by the same physical unit.</p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">CCTV Status</p>
                <p class="mt-3 text-lg font-black text-slate-900 dark:text-white">
                    {{ $node->hasCctvConfig() ? 'Configured' : 'Not configured' }}</p>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    {{ $node->hasCctvConfig() ? 'A fresh capture is taken whenever this sensor device detail is opened.' : 'No CCTV source is attached to this physical sensor device.' }}
                </p>
            </div>
        </div>

        @if (config('features.cctv_capture_enabled') && $node->cctv_enabled)
            <div
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 dark:text-white">Latest CCTV Capture</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">The image below is captured
                            automatically when this card detail is opened.</p>
                    </div>
                    <div
                        class="rounded-xl px-4 py-2 text-sm font-semibold {{ $captureResult['status'] === 'success' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-300' }}">
                        {{ $captureResult['message'] }}
                    </div>
                </div>

                @if ($node->latestSuccessfulCapture)
                    <div
                        class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-950">
                        <img src="{{ asset($node->latestSuccessfulCapture->image_path) }}"
                            alt="Latest CCTV capture for {{ $node->name }}" class="h-auto w-full object-cover">
                    </div>
                    <p class="mt-3 text-xs font-mono text-slate-400">Captured at
                        {{ $node->latestSuccessfulCapture->captured_at?->format('Y-m-d H:i:s') ?? '—' }}</p>
                @endif
            </div>
        @endif

        <div class="space-y-6">
            @foreach ($node->devices as $device)
                <div
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ $device->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ strtoupper($device->type) }}
                                · Unit {{ $device->unit }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-3xl font-black text-slate-900 dark:text-white">
                                {{ $device->latestReading ? number_format($device->latestReading->value, 2) : '—' }}
                            </p>
                            <p class="text-xs font-mono text-slate-400">
                                {{ $device->latestReading?->received_at?->format('Y-m-d H:i:s') ?? 'Waiting...' }}</p>
                        </div>
                    </div>

                    @php
                        $chartReadings = $device->deviceReadings->sortBy('received_at')->values();
                        $chartSeries = [
                            [
                                'name' => $device->name,
                                'unit' => $device->unit,
                                'data' => $chartReadings
                                    ->map(
                                        fn($reading) => [
                                            'x' => optional($reading->received_at)->getTimestamp()
                                                ? optional($reading->received_at)->getTimestamp() * 1000
                                                : null,
                                            'y' => (float) $reading->value,
                                        ],
                                    )
                                    ->filter(fn($point) => filled($point['x']))
                                    ->values(),
                            ],
                        ];
                    @endphp

                    <div class="mt-5 grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Recent Readings</h3>
                            <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                                    <thead class="bg-slate-50 dark:bg-slate-800/50">
                                        <tr
                                            class="text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            <th class="px-4 py-3">Time</th>
                                            <th class="px-4 py-3">Value</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @forelse ($device->deviceReadings as $reading)
                                            <tr class="bg-white dark:bg-slate-900">
                                                <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">
                                                    {{ $reading->received_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                                <td
                                                    class="px-4 py-3 text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ number_format($reading->value, 2) }} {{ $device->unit }}</td>
                                            </tr>
                                        @empty
                                            <tr class="bg-white dark:bg-slate-900">
                                                <td colspan="2"
                                                    class="px-4 py-6 text-center text-sm text-slate-500 dark:text-slate-400">
                                                    No readings available yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Recent Alarm Logs</h3>
                            <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                                    <thead class="bg-slate-50 dark:bg-slate-800/50">
                                        <tr
                                            class="text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            <th class="px-4 py-3">Time</th>
                                            <th class="px-4 py-3">Level</th>
                                            <th class="px-4 py-3">Value</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @forelse ($device->alarmLogs as $log)
                                            <tr class="bg-white dark:bg-slate-900">
                                                <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">
                                                    {{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                                <td
                                                    class="px-4 py-3 text-sm font-semibold text-slate-900 dark:text-white">
                                                    {{ $log->alarm_level }}</td>
                                                <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">
                                                    {{ number_format($log->value, 2) }} {{ $device->unit }}</td>
                                            </tr>
                                        @empty
                                            <tr class="bg-white dark:bg-slate-900">
                                                <td colspan="3"
                                                    class="px-4 py-6 text-center text-sm text-slate-500 dark:text-slate-400">
                                                    No alarm logs recorded yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Reading Trend</h3>
                        <div
                            class="mt-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/60">
                            @if ($chartReadings->count() >= 2)
                                <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Trend
                                        </p>
                                        <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">Last
                                            {{ $chartReadings->count() }} readings</p>
                                    </div>
                                    <div class="text-left text-xs text-slate-500 dark:text-slate-400 md:text-right">
                                        <p>Min {{ number_format($chartReadings->min('value'), 2) }}
                                            {{ $device->unit }}</p>
                                        <p class="mt-1">Max {{ number_format($chartReadings->max('value'), 2) }}
                                            {{ $device->unit }}</p>
                                    </div>
                                </div>

                                <div id="device-trend-chart-{{ $device->id }}" class="mt-4 h-64 w-full"
                                    data-series='@json($chartSeries)' data-unit="{{ $device->unit }}">
                                </div>

                                <div
                                    class="mt-2 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>{{ optional($chartReadings->first()->received_at)->format('H:i:s') ?? '—' }}</span>
                                    <span>{{ optional($chartReadings->last()->received_at)->format('H:i:s') ?? '—' }}</span>
                                </div>
                            @else
                                <p class="text-sm text-slate-500 dark:text-slate-400">At least two readings are needed
                                    to render a trend chart.</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[id^="device-trend-chart-"]').forEach((chartEl) => {
                    const series = JSON.parse(chartEl.dataset.series || '[]');

                    if (!series.length || !series[0].data || series[0].data.length < 2) {
                        return;
                    }

                    // Mirror the trending page chart style so dashboard detail and analytics feel consistent.
                    const chartOptions = {
                        chart: {
                            type: 'line',
                            height: 220,
                            fontFamily: 'Outfit, sans-serif',
                            foreColor: '#64748b',
                            toolbar: {
                                show: false
                            },
                            zoom: {
                                enabled: false
                            }
                        },
                        series,
                        stroke: {
                            curve: 'smooth',
                            width: 3
                        },
                        markers: {
                            size: 0
                        },
                        xaxis: {
                            type: 'datetime',
                            labels: {
                                datetimeUTC: false,
                                style: {
                                    colors: '#2f9695'
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                formatter: (val) => Number(val).toFixed(2),
                                style: {
                                    colors: '#2f9695'
                                }
                            }
                        },
                        tooltip: {
                            theme: 'dark',
                            x: {
                                format: 'dd/MM/yyyy HH:mm:ss'
                            },
                            y: {
                                formatter: function(value, {
                                    seriesIndex,
                                    w
                                }) {
                                    const unit = w.config.series[seriesIndex].unit || '';
                                    return Number(value).toFixed(2) + ' ' + unit;
                                }
                            }
                        },
                        grid: {
                            borderColor: document.documentElement.classList.contains('dark') ? '#184646' :
                                '#cceeee'
                        },
                        legend: {
                            show: false
                        },
                        colors: ['#2f9695']
                    };

                    const chart = new ApexCharts(chartEl, chartOptions);
                    chart.render();
                });
            });
        </script>
    @endpush
</x-app-layout>
