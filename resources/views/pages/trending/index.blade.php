<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    @endpush

    <div x-data="{ pageName: `Trending Analytics` }">
        <x-breadcrumb />
    </div>

    <!-- Filter Section (Premium Tailwind) -->
    <div class="bg-slate-50 dark:bg-slate-900/40 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-brand-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd" />
                    </svg>
                    Analytical Filters
                </h4>
                <p class="text-sm text-slate-500 dark:text-slate-400">Select device and date range to visualize trends</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold">
                    Total: {{ $totalRecords }} records
                </span>
                @if ($showingToday ?? false)
                    <span class="px-3 py-1 bg-brand-100 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300 rounded-lg text-xs font-bold">
                        📅 Today Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" method="GET" action="{{ route('trending.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-5 items-end">
            <div class="space-y-2">
                <label for="deviceFilter" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Target Device</label>
                <select id="deviceFilter" name="device_id" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all outline-none dark:text-white">
                    @foreach($devices as $device)
                        <option value="{{ $device->id }}" {{ $selectedDevice == $device->id ? 'selected' : '' }}>
                            {{ $device->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="startDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Start Date</label>
                <input type="date" id="startDate" name="start_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all outline-none dark:text-white"
                    value="{{ $startDate }}" placeholder="Select start date">
            </div>

            <div class="space-y-2">
                <label for="endDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">End Date</label>
                <input type="date" id="endDate" name="end_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all outline-none dark:text-white"
                    value="{{ $endDate }}" placeholder="Select end date">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-brand-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm">
                    Generate Chart
                </button>
                <a href="{{ route('trending.index') }}" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm flex items-center justify-center" title="Reset to today">
                    Today
                </a>
            </div>
        </form>

        <div id="filterStatus" class="mt-4 px-4 py-2 bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/20 rounded-lg text-sm text-brand-700 dark:text-brand-400 hidden"></div>
    </div>

    <!-- Chart Section -->
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
        <div class="px-6 py-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
            <h3 class="text-xl font-bold text-slate-900 dark:text-white">Sensor Value Trends</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Real-time data visualization for the selected period</p>
        </div>
        <div class="p-6">
            <div id="trendingChart" class="w-full"></div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
        <script>
            const series = @json($series);

            const chartOptions = {
                chart: {
                    type: 'line',
                    height: 420,
                    fontFamily: 'Outfit, sans-serif',
                    foreColor: '#64748b',
                    toolbar: { show: true },
                    zoom: { enabled: true }
                },
                series,
                stroke: { curve: 'smooth', width: 3 },
                markers: { size: 0 },
                xaxis: {
                    type: 'datetime',
                    labels: { datetimeUTC: false, style: { colors: '#64748b' } }
                },
                yaxis: {
                    labels: { 
                        formatter: val => val.toFixed(2),
                        style: { colors: '#64748b' }
                    }
                },
                tooltip: {
                    theme: 'dark',
                    x: { format: 'dd/MM/yyyy HH:mm:ss' },
                    y: {
                        formatter: function(value, { seriesIndex, w }) {
                            const unit = w.config.series[seriesIndex].unit || '';
                            return value.toFixed(2) + ' ' + unit;
                        }
                    }
                },
                grid: { borderColor: '#f1f5f9' },
                legend: { position: 'top', fontSize: '14px', fontWeight: 600 },
                colors: ['#465fff', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316']
            };

            // Fix grid color for dark mode
            if (document.documentElement.classList.contains('dark')) {
                chartOptions.grid.borderColor = '#1e293b';
            }

            const chartEl = document.querySelector('#trendingChart');
            if (chartEl) {
                const chart = new ApexCharts(chartEl, chartOptions);
                chart.render();
            }

            flatpickr(".datepicker", { dateFormat: "Y-m-d", allowInput: true });
        </script>
    @endpush
</x-app-layout>
