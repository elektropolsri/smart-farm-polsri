<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <style>
            /* Select2 Tailwind Styling */
            .select2-container .select2-selection--single { height: 42px !important; border-radius: 0.75rem !important; border-color: #cbd5e1 !important; display: flex; align-items: center; }
            .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 42px !important; padding-left: 1rem !important; padding-right: 2rem !important; font-size: 0.875rem !important; color: #334155; }
            .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px !important; right: 0.5rem !important; }
            
            .dark .select2-container .select2-selection--single { background-color: #1e293b !important; border-color: #334155 !important; }
            .dark .select2-container--default .select2-selection--single .select2-selection__rendered { color: #f8fafc !important; }
            .dark .select2-dropdown { background-color: #1e293b !important; border-color: #334155 !important; color: #f8fafc !important; }
            .dark .select2-container--default .select2-search--dropdown .select2-search__field { background-color: #0f172a !important; border-color: #334155 !important; color: #f8fafc !important; border-radius: 0.5rem; }
            .dark .select2-container--default .select2-results__option[aria-selected=true] { background-color: #334155 !important; }
            .dark .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: #475569 !important; color: white !important; }
        </style>
    @endpush

    <div x-data="{ pageName: `Trending Analytics` }">
        <x-breadcrumb />
    </div>

    <!-- Filter Section (Premium Tailwind) -->
    <div class="bg-slate-50 dark:bg-slate-900/40 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h4 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-500" fill="currentColor" viewBox="0 0 20 20">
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
                    <span class="px-3 py-1 bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300 rounded-lg text-xs font-bold">
                        📅 Today Only
                    </span>
                @endif
            </div>
        </div>

        <form id="filterForm" method="GET" action="{{ route('trending.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-5 items-end">
            <div class="space-y-2">
                <label for="deviceFilter" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Target Device</label>
                <select id="deviceFilter" name="device_id" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white">
                    @foreach($devices as $device)
                        <option value="{{ $device->id }}" {{ $selectedDevice == $device->id ? 'selected' : '' }}>
                            {{ $device->node->name ?? 'Unknown Node' }} &raquo; {{ $device->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="startDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Start Date</label>
                <input type="date" id="startDate" name="start_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white"
                    value="{{ $startDate }}" placeholder="Select start date">
            </div>

            <div class="space-y-2">
                <label for="endDate" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">End Date</label>
                <input type="date" id="endDate" name="end_date" class="datepicker w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all outline-none dark:text-white"
                    value="{{ $endDate }}" placeholder="Select end date">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-primary-500 hover:bg-primary-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-primary-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm">
                    Generate Chart
                </button>
                <a href="{{ route('trending.index') }}" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-500/20 transition-all hover:-translate-y-0.5 active:translate-y-0 text-sm flex items-center justify-center" title="Reset to today">
                    Today
                </a>
            </div>
        </form>

        <div id="filterStatus" class="mt-4 px-4 py-2 bg-primary-50 dark:bg-primary-500/10 border border-primary-200 dark:border-primary-500/20 rounded-lg text-sm text-primary-700 dark:text-primary-400 hidden"></div>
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
        <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(document).ready(function() {
                $('#deviceFilter').select2({
                    width: '100%',
                    placeholder: "Select a Target Device"
                });
            });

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
                    labels: { datetimeUTC: false, style: { colors: '#2f9695' } }
                },
                yaxis: {
                    labels: { 
                        formatter: function(val) {
                            const dec = series.length > 0 && series[0].decimals != null ? series[0].decimals : 2;
                            return val.toFixed(dec);
                        },
                        style: { colors: '#2f9695' }
                    }
                },
                tooltip: {
                    theme: 'dark',
                    x: { format: 'dd/MM/yyyy HH:mm:ss' },
                    y: {
                        formatter: function(value, { seriesIndex, w }) {
                            const unit = w.config.series[seriesIndex].unit || '';
                            const decimals = w.config.series[seriesIndex].decimals;
                            const dec = decimals != null ? decimals : 2;
                            return value.toFixed(dec) + ' ' + unit;
                        }
                    }
                },
                grid: { borderColor: '#cceeee' },
                legend: { position: 'top', fontSize: '14px', fontWeight: 600 },
                colors: ['#2f9695', '#277979', '#3fb3b2', '#184646', '#66cccc', '#205f5f', '#99dddd', '#113232']
            };

            // Fix grid color for dark mode
            if (document.documentElement.classList.contains('dark')) {
                chartOptions.grid.borderColor = '#184646';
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
