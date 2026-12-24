<x-app-layout>
    @php
        $frText = trans('fertilizer', [], $lang);
        $cropLabel = $frText[$tanaman === 'Kelapa' ? 'coconut' : 'rubber'];
        $decisionKeys = ['Berikan'=>'apply', 'Jangan Ditambahkan'=>'do_not_apply', 'Tidak Perlu Ditambahkan'=>'not_needed', 'Perlu Pemeriksaan'=>'check_required'];
        $translateDecision = fn($value) => $frText[$decisionKeys[$value ?? ''] ?? ''] ?? ($value ?? '-');
        $translateSummary = fn($value) => in_array($value, ['Tidak ada pupuk yang perlu ditambahkan', 'Tidak ada pupuk direkomendasikan'], true) ? $frText['no_fertilizer'] : str_replace('Perlu pemeriksaan', $frText['check_required'], $value ?? '-');
        $filterParams = array_filter(
            $filters,
            fn($value) => $value !== null
        );

        $frLiveSnapshot = [
            'version' => $frVersion,
            'filters' => $filters,
            'crop' => $tanaman,
            'lang' => $lang,
            'history' => $history->values(),
            'hourlyData' => $hourlyData->values(),
        ];
    @endphp
    <script id="frLiveSnapshot" type="application/json">@json($frLiveSnapshot)</script>
    <script>
        let frSnapshot = JSON.parse(document.getElementById('frLiveSnapshot').textContent);
        const frText = {{ \Illuminate\Support\Js::from($frText) }};
        const frDecisionKeys = {{ \Illuminate\Support\Js::from($decisionKeys) }};
        const frDecision = value => frText[frDecisionKeys[value]] ?? value ?? '-';
        const frSummary = value => {
            if (value == null) {
                return '-';
            }

            let summary = String(value);

            if ([
                'Tidak ada pupuk yang perlu ditambahkan',
                'Tidak ada pupuk direkomendasikan'
            ].includes(summary.trim())) {
                return frText.no_fertilizer;
            }

            return summary
                .replace(/Tidak Perlu Ditambahkan/gi, frDecision('Tidak Perlu Ditambahkan'))
                .replace(/Jangan Ditambahkan/gi, frDecision('Jangan Ditambahkan'))
                .replace(/Perlu Pemeriksaan/gi, frDecision('Perlu Pemeriksaan'))
                .replace(/Berikan/gi, frDecision('Berikan'));
        };
        const frCrop = value => ({kelapa: frText.coconut, karet: frText.rubber})[String(value).toLowerCase()] ?? value;
        const frCategory = value => frText[({'Sangat Rendah':'very_low','Rendah':'low','Normal':'normal','Tinggi':'high','Sangat Tinggi':'very_high'})[value]] ?? value;
    </script>
    <style>
        .fr-toolbar,.fr-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px}
        .fr-toolbar{display:flex;align-items:center;flex-wrap:wrap;gap:8px;padding:16px 20px;font-size:13px;font-weight:600}
        .fr-pill{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:8px 18px;color:#334155;text-decoration:none}
        .fr-pill.active{background:#2563eb;color:white;border-color:#2563eb}
        #frSearch{margin-left:auto;border:1px solid #e2e8f0;border-radius:9px;padding:8px 12px;max-width:100%;font-size:13px}
        .fr-grid{
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:16px;
        }
        .fr-card{min-width:0;transition:box-shadow .2s}.fr-card:hover{box-shadow:0 6px 20px rgba(15,23,42,.05)}
        .fr-head{display:flex;justify-content:space-between;gap:8px;margin-bottom:16px;flex-wrap:wrap}.fr-head small{text-align:right;font-size:11px;color:#64748b}
        .fr-card h3{font-size:13px;font-weight:600;color:#64748b;margin:0 0 8px}
        .fr-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:16px}
        .fr-metrics div{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:8px 4px;text-align:center}.fr-metrics small{display:block;font-size:11px;color:#64748b}.fr-metrics strong{font-size:14px;color:#0f172a}
        .fr-scroll{overflow-x:auto}.fr-table{width:100%;font-size:12px;text-align:left;margin-bottom:16px;border-collapse:collapse}.fr-table th,.fr-table td{padding:6px 3px;vertical-align:middle}.fr-table thead{border-bottom:1px solid #e2e8f0;color:#64748b}
        .fr-badge{display:inline-block;padding:3px 7px;border-radius:6px;font-size:11.5px;font-weight:600}.fr-rec{border:1px solid currentColor;border-radius:10px;padding:12px;font-size:13px}
        .fr-berikan{background:#dcfce7;color:#15803d}.fr-tidak-perlu{background:#fef3c7;color:#b45309}.fr-jangan{background:#fee2e2;color:#b91c1c}.fr-periksa{background:#e0e7ff;color:#3730a3}.fr-note{font-size:12px;color:#b45309;margin-bottom:12px}
        .dark .fr-card,.dark .fr-toolbar{background:#111827;border-color:#374151}.dark .fr-metrics div,.dark .fr-pill:not(.active),.dark #frSearch{background:#1f2937;color:#e5e7eb;border-color:#374151}.dark .fr-metrics strong{color:#f8fafc}.dark .fr-card h3,.dark .fr-head small,.dark .fr-table thead{color:#9ca3af}
        @media(max-width:1100px){.fr-grid{grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))}}

        .fr-quality {
            border: 1px solid;
            border-left-width: 4px;
            border-radius: 8px;
            padding: 12px 14px;
            margin: 12px 0;
            font-size: 13px;
            line-height: 1.6;
        }

        .fr-quality strong {
            display: block;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .fr-quality p {
            margin: 0;
        }

        .fr-quality small {
            display: block;
            margin-top: 6px;
            font-size: 11px;
        }

        .fr-quality-red {
            background: #fef2f2;
            border-color: #fca5a5;
            border-left-color: #dc2626;
            color: #991b1b;
        }

        .fr-quality-amber {
            background: #fffbeb;
            border-color: #fcd34d;
            border-left-color: #d97706;
            color: #92400e;
        }

        .fr-quality-blue {
            background: #eff6ff;
            border-color: #93c5fd;
            border-left-color: #2563eb;
            color: #1e40af;
        }

        .dark .fr-quality-red {
            background: #450a0a;
            color: #fecaca;
            border-color: #b91c1c;
        }

        .dark .fr-quality-amber {
            background: #451a03;
            color: #fde68a;
            border-color: #b45309;
        }

        .dark .fr-quality-blue {
            background: #172554;
            color: #bfdbfe;
            border-color: #1d4ed8;
        }
        #frCards {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        @media (max-width: 1100px) {
            #frCards {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            #frCards {
                grid-template-columns: 1fr;
            }
        }
    </style>


    <div class="space-y-6 text-gray-800 dark:text-white">

        <!-- Judul halaman dan pilihan bahasa -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">

            <div>
                <h1 class="text-2xl font-bold">
                    {{ __('fertilizer.title', [], $lang) }}
                </h1>

                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('fertilizer.subtitle', [], $lang) }}
                </p>
            </div>


            <!-- Jam, tanggal, dan pilihan bahasa -->
            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">

                <!-- Tanggal dan jam real-time -->
                <div style="text-align: right;">
                    <div id="frDate"
                        style="font-size: 13px; color: #64748b; font-weight: 500;">
                        --
                    </div>

                    <div id="frClock"
                        style="font-size: 26px; font-weight: 700; font-variant-numeric: tabular-nums;">
                        --:--:-- WIB
                    </div>
                </div>

                <!-- Tombol pilihan bahasa -->
                <div style="display: flex; gap: 6px;">


                <a href="{{ route('rekomendasi-pemupukan.index', ['tanaman' => $tanaman, 'lang' => 'id']) }}"
                class="fr-pill {{ $lang === 'id' ? 'active' : '' }}">
                    ID
                </a>

                <a href="{{ route('rekomendasi-pemupukan.index', ['tanaman' => $tanaman, 'lang' => 'en']) }}"
                class="fr-pill {{ $lang === 'en' ? 'active' : '' }}">
                    EN
                </a>

            </div>
            </div>

        </div>

        <div class="fr-toolbar">
            <span>{{ __('fertilizer.crop', [], $lang) }}:</span>

            @foreach (['Kelapa', 'Karet'] as $jenis)

                <a href="{{ route('rekomendasi-pemupukan.index', ['tanaman' => $jenis, 'lang' => $lang]) }}"
                class="fr-pill {{ $tanaman === $jenis ? 'active' : '' }}">

                    {{ __('fertilizer.' . ($jenis === 'Kelapa' ? 'coconut' : 'rubber'), [], $lang) }}

                    @if($tanaman === $jenis) ✓ @endif

                </a>

            @endforeach
        <div style="margin-left: auto; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('rekomendasi-pemupukan.export-excel', array_merge($filterParams, ['tanaman' => $tanaman, 'lang' => $lang])) }}"
            class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
            {{ __('fertilizer.export_excel', [], $lang) }}
        </a>
            <button type="button"
                id="btnExportPDF"
                class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
             {{ __('fertilizer.export_pdf', [], $lang) }}
            </button>
        <input id="frSearch"
                type="search"
                placeholder="{{ __('fertilizer.search', [], $lang) }}"
                aria-label="{{ __('fertilizer.search', [], $lang) }}">
        </div>

        </div>
        <!-- Filter data rekomendasi pemupukan -->
        <form id="frFilterForm"
            method="GET"
            action="{{ route('rekomendasi-pemupukan.index') }}"
            class="fr-card">

            <input type="hidden" name="tanaman" value="{{ $tanaman }}">
            <input type="hidden" name="lang" value="{{ $lang }}">

            <h2 class="mb-4 text-base font-bold">
                {{ $lang === 'en' ? 'Data Filters' : 'Filter Data' }}
            </h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                <!-- Periode -->
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        {{ $lang === 'en' ? 'Period' : 'Periode' }}
                    </label>

                    <select name="period" id="frPeriod"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">

                        <option value="all" @selected($filters['period'] === 'all')>
                            {{ $lang === 'en' ? 'All Data' : 'Semua Data' }}
                        </option>

                        <option value="day" @selected($filters['period'] === 'day')>
                            {{ $lang === 'en' ? 'Daily' : 'Per Hari' }}
                        </option>

                        <option value="range" @selected($filters['period'] === 'range')>
                            {{ $lang === 'en' ? 'Date Range' : 'Rentang Tanggal' }}
                        </option>

                    </select>
                </div>

                <!-- Tanggal harian -->
                <div data-fr-period="day">
                    <label class="mb-2 block text-sm font-medium">
                        {{ $lang === 'en' ? 'Date' : 'Tanggal' }}
                    </label>

                    <input type="date" name="date"
                        value="{{ $filters['date'] ?? now('Asia/Jakarta')->toDateString() }}"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <!-- Tanggal awal -->
                <div data-fr-period="range">
                    <label class="mb-2 block text-sm font-medium">
                        {{ $lang === 'en' ? 'Start Date' : 'Tanggal Awal' }}
                    </label>

                    <input type="date" name="date_from"
                        value="{{ $filters['date_from'] ?? now('Asia/Jakarta')->toDateString() }}"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <!-- Tanggal akhir -->
                <div data-fr-period="range">
                    <label class="mb-2 block text-sm font-medium">
                        {{ $lang === 'en' ? 'End Date' : 'Tanggal Akhir' }}
                    </label>

                    <input type="date" name="date_to"
                        value="{{ $filters['date_to'] ?? now('Asia/Jakarta')->toDateString() }}"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <!-- Sensor -->
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Sensor
                    </label>

                    <select name="sensor"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">

                        <option value="all" @selected($filters['sensor'] === 'all')>
                            {{ $lang === 'en' ? 'All Sensors' : 'Semua Sensor' }}
                        </option>

                        @foreach (['Sensor Soil', 'Sensor Soil 1', 'Sensor Soil 2', 'Sensor Soil 3'] as $code)
                            <option value="{{ $code }}" @selected($filters['sensor'] === $code)>
                                {{ $code }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <!-- Sumber data -->
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        {{ $lang === 'en' ? 'Data Source' : 'Sumber Data' }}
                    </label>

                    <select name="source"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">

                        <option value="all" @selected($filters['source'] === 'all')>
                            {{ $lang === 'en' ? 'All Data' : 'Semua Data' }}
                        </option>

                        <option value="historical" @selected($filters['source'] === 'historical')>
                            {{ $lang === 'en' ? 'Historical' : 'Historis' }}
                        </option>

                        <option value="live" @selected($filters['source'] === 'live')>
                            MQTT
                        </option>

                    </select>
                </div>

            </div>

            @if ($errors->any())
                <div class="mt-4 text-sm text-red-600">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="mt-4 flex flex-wrap gap-3">

                <button type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    {{ $lang === 'en' ? 'Apply Filters' : 'Terapkan Filter' }}
                </button>

                <a href="{{ route('rekomendasi-pemupukan.index', ['tanaman' => $tanaman, 'lang' => $lang]) }}"
                    class="fr-pill">
                    Reset
                </a>

            </div>
        </form>

        <script>
            (() => {
                const form = document.getElementById('frFilterForm');
                const period = form.elements.period;

                function updateDateFields() {
                    form.querySelectorAll('[data-fr-period]').forEach(group => {
                        const visible = group.dataset.frPeriod === period.value;

                        group.hidden = !visible;

                        group.querySelectorAll('input').forEach(input => {
                            input.disabled = !visible;
                            input.required = visible;
                        });
                    });

                    form.elements.date_to.min = form.elements.date_from.value;
                }

                period.addEventListener('change', updateDateFields);
                form.querySelectorAll('input[type="date"]').forEach(input => {
                    input.addEventListener('click', function () {
                        if (typeof this.showPicker === 'function') {
                            this.showPicker();
                        }
                    });
                });
                form.elements.date_from.addEventListener('change', updateDateFields);

                updateDateFields();
            })();
        </script>
        <div id="frSourceInfo" class="rounded-xl border border-yellow-300 bg-yellow-50 p-4 text-sm text-yellow-800 dark:border-yellow-800 dark:bg-gray-800 dark:text-yellow-400">

            {{ __('fertilizer.data_source_info', [
                'crop' => $cropLabel,
                'count' => $totalData,
                'historical' => $history->where('measurement_source', 'historical')->count(),
                'mqtt' => $history->where('measurement_source', 'live')->count(),
            ], $lang) }}
        </div>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-300">
            {{ __('fertilizer.calculation_note', [], $lang) }}
        </p>
        <p id="frRefreshStatus" class="text-sm text-amber-700 dark:text-amber-400" role="status" hidden></p>
        <h2 class="text-base font-bold">
            {{ $lang === 'en'
                ? 'Latest Sensor Readings'
                : 'Data Sensor Terbaru' }}
        </h2>

        <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ $lang === 'en'
                ? 'Sensor status is based on MQTT data received within the last 15 minutes.'
                : 'Status sensor ditentukan berdasarkan penerimaan data MQTT dalam 15 menit terakhir.' }}
        </p>
        <div class="fr-grid" id="frCards">
            @foreach ($sensors as $sensorCode => $sensor)
                <section class="fr-card" data-search="{{ strtolower($sensorCode . ' ' . ($sensor->rekomendasi_teks ?? '') . ' ' . $translateSummary($sensor->rekomendasi_teks ?? null)) }}">
                    <div class="fr-head">
                        <strong>{{ $sensorCode }}</strong>

                        <small>
                            {{ __('fertilizer.' . match ($sensor?->measurement_source) {
                                'live' => 'mqtt_data',
                                'historical' => 'historical_data',
                                default => 'no_data_status',
                            }, [], $lang) }}

                            <br>

                            {{ __('fertilizer.updated', [], $lang) }}:
                            {{ $sensor?->created_at ?? '-' }}
                        </small>
                    </div>
                    @php
                        $lastMqtt = $lastMqttTimes->get($sensorCode);

                        $lastMqttAt = $lastMqtt
                            ? \Carbon\CarbonImmutable::parse($lastMqtt, 'UTC')
                            : null;
                    @endphp

                    <div class="mb-3">

                        <span class="fr-badge fr-periksa"
                            data-fr-sensor-status
                            data-received-at="{{ $lastMqttAt?->timestamp ?? '' }}">
                            {{ $lang === 'en' ? 'Checking' : 'Memeriksa' }}
                        </span>

                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">

                            {{ $lang === 'en'
                                ? 'Last MQTT Reception'
                                : 'Penerimaan MQTT Terakhir' }}:

                            {{ $lastMqttAt?->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-' }}

                        </p>

                    </div>
                    @if ($sensor?->measurement_source === 'live' && !empty($sensor->measured_crop) && $sensor->measured_crop !== $tanaman)
                        <p class="fr-note">
                            {{ __('fertilizer.scenario_other_crop', [], $lang) }}
                        </p>
                    @endif
                    @if ($sensor)
                        @php
                            $npkValues = [
                                $sensor->n_val,
                                $sensor->p_val,
                                $sensor->k_val,
                            ];
                            $invalidNpk = false;
                            $zeroCount = 0;
                            foreach ($npkValues as $value) {
                                if (
                                    !is_numeric($value) ||
                                    !is_finite((float) $value) ||
                                    (float) $value < 0
                                ) {
                                    $invalidNpk = true;
                                } elseif ((float) $value === 0.0) {
                                    $zeroCount++;
                                }
                            }
                            if ($invalidNpk) {
                                $qualityStatus = 'invalid';
                                $qualityColor = 'red';
                            } elseif ($zeroCount === 3) {
                                $qualityStatus = 'all_zero';
                                $qualityColor = 'red';
                            } elseif ($zeroCount > 0) {
                                $qualityStatus = 'partial_zero';
                                $qualityColor = 'amber';
                            } else {
                                $qualityStatus = 'positive';
                                $qualityColor = 'blue';
                            }
                        @endphp
                        <div class="fr-quality fr-quality-{{ $qualityColor }}">
                            <strong>
                                {{ __('fertilizer.quality_' . $qualityStatus, [], $lang) }}
                            </strong>

                            <p>
                                {{ __('fertilizer.quality_' . $qualityStatus . '_desc', [], $lang) }}
                            </p>

                            <small>
                                {{ __('fertilizer.quality_simulation', [], $lang) }}
                            </small>
                        </div>
                        <h3>{{ __('fertilizer.soil_data', [], $lang) }}</h3>
                        <div class="fr-metrics">
                            @foreach (['n','p','k'] as $key)
                                <div><small>{{ strtoupper($key) }}</small><strong>{{ $sensor->{$key.'_val'} ?? '-' }} mg/kg</strong></div>
                            @endforeach
                        </div>
                        <h3>{{ __('fertilizer.fertilizer_result', [], $lang) }}</h3>
                        <div class="fr-scroll"><table class="fr-table">
                            <thead><tr><th>{{ __('fertilizer.element', [], $lang) }}</th><th>{{ __('fertilizer.score', [], $lang) }} (0–1)</th><th>{{ __('fertilizer.category', [], $lang) }}</th><th>{{ __('fertilizer.fertilizer', [], $lang) }}</th></tr></thead>
                            <tbody>
                            @foreach (['n'=>'Urea','p'=>'SP-36','k'=>'KCl'] as $key=>$pupuk)
                                @php
                                    $keputusan = $sensor->{'kategori_'.$key};
                                    $skor = $sensor->{'skor_'.$key};
                                    $warna = match($keputusan) {
                                        'Berikan' => 'berikan',
                                        'Jangan Ditambahkan' => 'jangan',
                                        'Tidak Perlu Ditambahkan' => 'tidak-perlu',
                                        default => 'periksa',
                                    };
                                @endphp
                                <tr><td><strong>{{ strtoupper($key) }}</strong></td><td><strong>{{ $skor === null ? '-' : number_format((float)$skor,4,'.','') }}</strong></td><td><span class="fr-badge fr-{{ $warna }}">{{ $translateDecision($keputusan) }}</span></td><td>{{ $pupuk }}</td></tr>
                            @endforeach
                            </tbody>
                        </table></div>
                        @php
                            $kategori = [$sensor->kategori_n,$sensor->kategori_p,$sensor->kategori_k];
                            $box = in_array('Berikan',$kategori,true) ? 'berikan' : (in_array('Perlu Pemeriksaan',$kategori,true) ? 'periksa' : (in_array('Tidak Perlu Ditambahkan',$kategori,true) ? 'tidak-perlu' : 'jangan'));
                        @endphp
                        <div class="fr-rec fr-{{ $box }}"><strong>{{ __('fertilizer.recommendation', [], $lang) }}:</strong><br>{{ $translateSummary($sensor->rekomendasi_teks) }}</div>
                    @else
                        <p>{{ __('fertilizer.no_sensor_data', [], $lang) }}</p>
                    @endif
                </section>
            @endforeach
        </div>
        <script>
            function frApplySearch() {
                const query = document.getElementById('frSearch').value.toLowerCase().trim();
                document.querySelectorAll('#frCards [data-search]').forEach(card => {
                    card.hidden = !card.dataset.search.includes(query);
                });
            }

            document.getElementById('frSearch').addEventListener('input', frApplySearch);
            function updateSensorStatus() {

                const now = Date.now() / 1000;
                const activeLimit = 15 * 60;
                const isEnglish = frSnapshot.lang === 'en';

                document.querySelectorAll('[data-fr-sensor-status]')
                    .forEach(badge => {

                        const raw = badge.dataset.receivedAt;
                        const received = Number(raw);

                        badge.className = 'fr-badge';

                        if (!raw || !Number.isFinite(received)) {

                            badge.textContent = isEnglish
                                ? 'No MQTT Data'
                                : 'Belum Ada Data MQTT';

                            badge.classList.add('fr-periksa');

                            return;
                        }

                        const age = now - received;

                        if (age < -60) {

                            badge.textContent = isEnglish
                                ? 'Check Timestamp'
                                : 'Periksa Waktu';

                            badge.classList.add('fr-periksa');

                        } else if (age <= activeLimit) {

                            badge.textContent = isEnglish
                                ? 'Active'
                                : 'Aktif';

                            badge.classList.add('fr-berikan');

                        } else {

                            badge.textContent = isEnglish
                                ? 'Inactive'
                                : 'Tidak Aktif';

                            badge.classList.add('fr-tidak-perlu');

                        }

                    });
            }

            updateSensorStatus();

            setInterval(updateSensorStatus, 15000);

            document.addEventListener(
                'frDataUpdated',
                updateSensorStatus
            );
        </script>

        <!-- Statistik NPK berdasarkan filter -->
        <section class="fr-card">

            <h2 class="mb-2 text-base font-bold">
                {{ $lang === 'en' ? 'NPK Statistics' : 'Statistik NPK' }}
            </h2>

            <p class="mb-4 text-xs text-gray-500">
                {{ $lang === 'en'
                    ? 'Statistics based on the selected data filters (mg/kg).'
                    : 'Statistik berdasarkan filter data yang dipilih (mg/kg).' }}
            </p>

            <div class="fr-scroll">
                <table class="fr-table">

                    <thead>
                        <tr>
                            <th>Sensor</th>

                            <th>
                                {{ $lang === 'en' ? 'Element' : 'Unsur' }}
                            </th>

                            <th>
                                {{ $lang === 'en' ? 'Samples' : 'Jumlah Data' }}
                            </th>

                            <th>Minimum</th>

                            <th>
                                {{ $lang === 'en' ? 'Average' : 'Rata-rata' }}
                            </th>

                            <th>{{ $lang === 'en' ? 'Maximum' : 'Maksimum' }}</th>
                        </tr>
                    </thead>

                    <tbody id="frStatsBody"></tbody>

                </table>
            </div>

            <p class="text-xs text-gray-500">
                {{ $lang === 'en'
                    ? 'Zero values are included as recorded measurements. Measurement validity must still be verified.'
                    : 'Nilai nol tetap dihitung sebagai data pengukuran tercatat. Validitas pengukuran tetap perlu diperiksa.' }}
            </p>

        </section>

        <script>
            function renderNpkStatistics() {

                const tbody = document.getElementById('frStatsBody');
                const history = frSnapshot.history;

                const fields = [
                    ['N', 'n_val'],
                    ['P', 'p_val'],
                    ['K', 'k_val']
                ];

                const groups = new Map();

                // Mengelompokkan data berdasarkan sensor
                history.forEach(row => {

                    if (!groups.has(row.sensor_code)) {
                        groups.set(row.sensor_code, {
                            n_val: [],
                            p_val: [],
                            k_val: []
                        });
                    }

                    const group = groups.get(row.sensor_code);

                    fields.forEach(([label, field]) => {
                        const raw = row[field];

                        if (raw === null ||
                            raw === undefined ||
                            String(raw).trim() === '') {
                            return;
                        }

                        const value = Number(raw);

                        if (Number.isFinite(value) && value >= 0) {
                            group[field].push(value);
                        }
                    });

                });

                tbody.replaceChildren();

                if (groups.size === 0) {

                    const tr = document.createElement('tr');
                    const td = document.createElement('td');

                    td.colSpan = 6;

                    td.textContent = frSnapshot.lang === 'en'
                        ? 'No data for the selected filters.'
                        : 'Tidak ada data untuk filter yang dipilih.';

                    tr.appendChild(td);
                    tbody.appendChild(tr);

                    return;
                }

                const formatter = new Intl.NumberFormat(
                    frSnapshot.lang === 'en' ? 'en-GB' : 'id-ID',
                    {
                        maximumFractionDigits: 2
                    }
                );

                // Menghitung minimum, rata-rata, dan maksimum
                [...groups.keys()].sort().forEach(sensor => {

                    const group = groups.get(sensor);

                    fields.forEach(([label, field]) => {

                        const values = group[field];
                        const count = values.length;

                        let min = Infinity;
                        let max = -Infinity;
                        let sum = 0;

                        values.forEach(value => {
                            min = Math.min(min, value);
                            max = Math.max(max, value);
                            sum += value;
                        });

                        const result = [
                            sensor,
                            label,
                            count,
                            count ? formatter.format(min) : '-',
                            count ? formatter.format(sum / count) : '-',
                            count ? formatter.format(max) : '-'
                        ];

                        const tr = document.createElement('tr');

                        result.forEach(value => {
                            const td = document.createElement('td');

                            td.textContent = value;
                            tr.appendChild(td);
                        });

                        tbody.appendChild(tr);

                    });

                });
            }

            // Memperbarui statistik ketika data MQTT berubah
            document.addEventListener(
                'frDataUpdated',
                renderNpkStatistics
            );

            renderNpkStatistics();

        </script>

        <!-- Grafik historis rekomendasi pemupukan -->
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">

            <!-- Grafik NPK -->
            <div class="rounded-xl border border-gray-200 bg-white p-5
                        dark:border-gray-700 dark:bg-gray-900">

                <h2 class="text-base font-bold">
                    {{ __('fertilizer.npk_chart', [], $lang) }}
                </h2>

                <p class="mb-4 mt-1 text-xs text-gray-500">
                    {{ __('fertilizer.crop', [], $lang) }}: {{ $cropLabel }} — {{ __('fertilizer.hourly', [], $lang) }} (mg/kg)
                </p>

                <div style="position: relative; height: 320px;">
                    <canvas id="grafikNPK"></canvas>
                </div>

            </div>

            <!-- Grafik Defuzzifikasi -->
            <div class="rounded-xl border border-gray-200 bg-white p-5
                        dark:border-gray-700 dark:bg-gray-900">

                <h2 class="text-base font-bold">
                    {{ __('fertilizer.score_chart', [], $lang) }}
                </h2>

                <p class="mb-4 mt-1 text-xs text-gray-500">
                    Urea, SP-36 & KCl — {{ __('fertilizer.hourly', [], $lang) }}
                </p>

                <div style="position: relative; height: 320px;">
                    <canvas id="grafikSkor"></canvas>
                </div>

            </div>

        </div>

        <p id="statusGrafik" class="text-sm text-gray-500"></p>

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const data = frSnapshot.hourlyData;

                if (!window.Chart) {
                    document.getElementById('statusGrafik').textContent =
                        frText.chart_error;
                    return;
                }

                const labels = data.map(item => item.waktu);

                function dataset(label, field, color) {
                    return {
                        label: label,
                        data: data.map(item => item[field]),
                        borderColor: color,
                        backgroundColor: color,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        tension: 0,
                        fill: false
                    };
                }

                // Grafik nilai NPK
                const chartNPK = new Chart(document.getElementById('grafikNPK'), {
                    type: 'line',

                    data: {
                        labels: labels,
                        datasets: [
                            dataset(frText.nitrogen + ' (N) mg/kg', 'n', '#2563eb'),
                            dataset(frText.phosphorus + ' (P) mg/kg', 'p', '#f59e0b'),
                            dataset(frText.potassium + ' (K) mg/kg', 'k', '#16a34a')
                        ]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,

                        interaction: {
                            mode: 'index',
                            intersect: false
                        },

                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        },

                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'mg/kg'
                                }
                            },
                            x: {
                                ticks: {
                                    maxRotation: 45,
                                    autoSkip: true
                                }
                            }
                        }
                    }
                });

                // Grafik skor defuzzifikasi
                const chartSkor = new Chart(document.getElementById('grafikSkor'), {
                    type: 'line',

                    data: {
                        labels: labels,
                        datasets: [
                            dataset(frText.urea_score + ' (0–1)', 'skor_n', '#2563eb'),
                            dataset(frText.sp36_score + ' (0–1)', 'skor_p', '#f59e0b'),
                            dataset(frText.kcl_score + ' (0–1)', 'skor_k', '#16a34a')
                        ]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,

                        interaction: {
                            mode: 'index',
                            intersect: false
                        },

                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        },

                        scales: {
                            y: {
                                min: 0,
                                max: 1,
                                ticks: {
                                    stepSize: 0.2
                                }
                            },
                            x: {
                                ticks: {
                                    maxRotation: 45,
                                    autoSkip: true
                                }
                            }
                        }
                    }
                });

                function refreshCharts() {
                    const latest = frSnapshot.hourlyData;
                    const latestLabels = latest.map(item => item.waktu);
                    chartNPK.data.labels = [...latestLabels];
                    chartSkor.data.labels = [...latestLabels];

                    ['n', 'p', 'k'].forEach((field, index) => {
                        chartNPK.data.datasets[index].data = latest.map(item => item[field]);
                    });
                    ['skor_n', 'skor_p', 'skor_k'].forEach((field, index) => {
                        chartSkor.data.datasets[index].data = latest.map(item => item[field]);
                    });

                    chartNPK.update('none');
                    chartSkor.update('none');
                    document.getElementById('statusGrafik').textContent =
                        latest.length ? '' : frText.no_chart_data;
                }

                document.addEventListener('frDataUpdated', refreshCharts);
                refreshCharts();
            });
        </script>

        <details class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
            <summary class="cursor-pointer font-semibold">{{ __('fertilizer.manual_test', [], $lang) }}</summary>
            <div class="mt-4 space-y-4">
        <!-- Informasi mode pengujian -->
        <div class="rounded-xl border border-yellow-300 bg-yellow-50 p-4 text-yellow-800 dark:border-yellow-800 dark:bg-gray-800 dark:text-yellow-400">
            {{ __('fertilizer.manual_mode', [], $lang) }}
        </div>

        <!-- Form input -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">

            <h2 class="mb-4 text-lg font-semibold">
                {{ __('fertilizer.soil_plain', [], $lang) }}
            </h2>

            <form id="fuzzyForm"
                  action="{{ route('rekomendasi-pemupukan.calculate') }}"
                  method="POST">

                @csrf

                <div class="mb-4">
                    <label for="tanaman" class="mb-2 block text-sm font-medium">
                        {{ __('fertilizer.crop_type', [], $lang) }}
                    </label>

                    <select id="tanaman" name="tanaman"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">

                        <option value="kelapa" @selected($tanaman === 'Kelapa')>{{ __('fertilizer.coconut', [], $lang) }}</option>
                        <option value="karet" @selected($tanaman === 'Karet')>{{ __('fertilizer.rubber', [], $lang) }}</option>

                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                    <div>
                        <label for="n" class="mb-2 block text-sm font-medium">
                            {{ __('fertilizer.nitrogen', [], $lang) }} (N) — mg/kg
                        </label>

                        <input type="number" id="n" name="n"
                            value="25" min="0" step="any" required
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div>
                        <label for="p" class="mb-2 block text-sm font-medium">
                            {{ __('fertilizer.phosphorus', [], $lang) }} (P) — mg/kg
                        </label>

                        <input type="number" id="p" name="p"
                            value="12" min="0" step="any" required
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div>
                        <label for="k" class="mb-2 block text-sm font-medium">
                            {{ __('fertilizer.potassium', [], $lang) }} (K) — mg/kg
                        </label>

                        <input type="number" id="k" name="k"
                            value="45" min="0" step="any" required
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                </div>

                <button type="submit" id="btnHitung"
                    class="mt-5 rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white hover:bg-blue-700 disabled:opacity-50">

                    {{ __('fertilizer.calculate', [], $lang) }}

                </button>

            </form>

            <p id="statusFuzzy" role="status"
                class="mt-4 text-sm text-gray-500 dark:text-gray-400">
            </p>

        </div>

        <!-- Hasil perhitungan -->
        <div id="hasilFuzzy" hidden
            class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">

            <h2 class="text-lg font-semibold">
                {{ __('fertilizer.fertilizer_result', [], $lang) }}
            </h2>

            <p id="infoTanaman"
                class="mb-5 mt-2 text-sm text-gray-500 dark:text-gray-400">
            </p>

            <!-- Nilai NPK -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">

                <div class="rounded-xl bg-gray-100 p-4 text-center dark:bg-gray-800">
                    <p class="text-sm">{{ __('fertilizer.nitrogen', [], $lang) }} (N)</p>
                    <p id="nilaiN" class="text-2xl font-bold">-</p>
                    <p class="text-xs">mg/kg</p>
                    <p id="kategoriN" class="mt-2 font-semibold"></p>
                </div>

                <div class="rounded-xl bg-gray-100 p-4 text-center dark:bg-gray-800">
                    <p class="text-sm">{{ __('fertilizer.phosphorus', [], $lang) }} (P)</p>
                    <p id="nilaiP" class="text-2xl font-bold">-</p>
                    <p class="text-xs">mg/kg</p>
                    <p id="kategoriP" class="mt-2 font-semibold"></p>
                </div>

                <div class="rounded-xl bg-gray-100 p-4 text-center dark:bg-gray-800">
                    <p class="text-sm">{{ __('fertilizer.potassium', [], $lang) }} (K)</p>
                    <p id="nilaiK" class="text-2xl font-bold">-</p>
                    <p class="text-xs">mg/kg</p>
                    <p id="kategoriK" class="mt-2 font-semibold"></p>
                </div>

            </div>

            <!-- Tabel rekomendasi -->
            <div class="overflow-x-auto">

                <table class="w-full text-left text-sm">

                    <thead class="bg-gray-100 dark:bg-gray-800">
                        <tr>
                            <th class="p-3">{{ __('fertilizer.element', [], $lang) }}</th>
                            <th class="p-3">{{ __('fertilizer.score', [], $lang) }} (0–1)</th>
                            <th class="p-3">{{ __('fertilizer.fertilizer', [], $lang) }}</th>
                            <th class="p-3">{{ __('fertilizer.recommendation', [], $lang) }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                        <tr>
                            <td class="p-3">N</td>
                            <td id="skorN" class="p-3 font-bold">-</td>
                            <td class="p-3">Urea</td>
                            <td class="p-3">
                                <span id="recN"></span>
                            </td>
                        </tr>

                        <tr>
                            <td class="p-3">P</td>
                            <td id="skorP" class="p-3 font-bold">-</td>
                            <td class="p-3">SP-36</td>
                            <td class="p-3">
                                <span id="recP"></span>
                            </td>
                        </tr>

                        <tr>
                            <td class="p-3">K</td>
                            <td id="skorK" class="p-3 font-bold">-</td>
                            <td class="p-3">KCl</td>
                            <td class="p-3">
                                <span id="recK"></span>
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

            <!-- Ringkasan -->
            <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-gray-800">

                <h3 class="font-bold text-blue-800 dark:text-blue-400">
                    {{ __('fertilizer.recommendation', [], $lang) }}
                </h3>

                <p id="ringkasanRekomendasi"
                    class="mt-2 text-sm">
                </p>

            </div>

        </div>

            </div>
        </details>

    </div>

    <script>

        const fuzzyForm = document.getElementById('fuzzyForm');
        const btnHitung = document.getElementById('btnHitung');
        const statusFuzzy = document.getElementById('statusFuzzy');
        const hasilFuzzy = document.getElementById('hasilFuzzy');

        function tampilkanTeks(id, nilai) {
            document.getElementById(id).textContent = nilai;
        }

        function tampilkanRekomendasi(id, nilai) {

            const elemen = document.getElementById(id);

            elemen.textContent = frDecision(nilai);

            elemen.className =
                'inline-block rounded-lg px-3 py-1 text-xs font-semibold';

            if (nilai === 'Berikan') {
                elemen.classList.add(
                    'bg-green-100', 'text-green-700'
                );
            } else if (nilai === 'Jangan Ditambahkan') {
                elemen.classList.add(
                    'bg-red-100', 'text-red-700'
                );
            } else if (nilai === 'Tidak Perlu Ditambahkan') {
                elemen.classList.add(
                    'bg-yellow-100', 'text-yellow-700'
                );
            } else {
                elemen.classList.add(
                    'bg-blue-100', 'text-blue-700'
                );
            }

        }

        fuzzyForm.addEventListener('submit', async function(event) {

            event.preventDefault();

            const formData = new FormData(fuzzyForm);

            btnHitung.disabled = true;
            btnHitung.textContent = frText.calculating;

            statusFuzzy.textContent =
                frText.running;

            hasilFuzzy.hidden = true;

            try {

                const response = await fetch(fuzzyForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                if (response.status === 419) {
                    throw new Error(
                        frText.expired
                    );
                }

                if (response.redirected) {
                    throw new Error(
                        frText.login_expired
                    );
                }

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        frText.calculation_failed
                    );
                }

                tampilkanTeks(
                    'infoTanaman',
                    frText.crop + ': ' + frCrop(data.tanaman) +
                    ' | ' + frText.method + ': ' + (frText.crop === 'Crop' ? String(data.metode).replace('Defuzzifikasi Centroid', 'Centroid Defuzzification') : data.metode) +
                    ' | Rule Base: ' + data.jumlah_aturan +
                    ' | ' + frText.active_rules + ': ' + data.aturan_aktif
                );

                tampilkanTeks('nilaiN', data.npk.N);
                tampilkanTeks('nilaiP', data.npk.P);
                tampilkanTeks('nilaiK', data.npk.K);

                tampilkanTeks('kategoriN', frCategory(data.kategori.N));
                tampilkanTeks('kategoriP', frCategory(data.kategori.P));
                tampilkanTeks('kategoriK', frCategory(data.kategori.K));

                tampilkanTeks(
                    'skorN', Number(data.skor.N).toFixed(4)
                );

                tampilkanTeks(
                    'skorP', Number(data.skor.P).toFixed(4)
                );

                tampilkanTeks(
                    'skorK', Number(data.skor.K).toFixed(4)
                );

                tampilkanRekomendasi(
                    'recN', data.rekomendasi['Urea']
                );

                tampilkanRekomendasi(
                    'recP', data.rekomendasi['SP-36']
                );

                tampilkanRekomendasi(
                    'recK', data.rekomendasi['KCl']
                );

                const ringkasan = Object.entries(data.rekomendasi)
                    .map(([pupuk, keputusan]) =>
                        pupuk + ': ' + frDecision(keputusan)
                    )
                    .join(' | ');

                tampilkanTeks(
                    'ringkasanRekomendasi', ringkasan
                );

                hasilFuzzy.hidden = false;

                statusFuzzy.textContent =
                    frText.success;

            } catch (error) {

                statusFuzzy.textContent =
                    'Error: ' + error.message;

            } finally {

                btnHitung.disabled = false;

                btnHitung.textContent =
                    frText.calculate;

            }

        });

    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const btnPDF = document.getElementById('btnExportPDF');
            const tanaman = @json($tanaman);
            const lang = @json($lang);

            if (!btnPDF) return;

            btnPDF.addEventListener('click', function () {

                const history = frSnapshot.history;

                if (!window.jsPDF || !window.autoTable) {
                    alert(frText.pdf_error);
                    return;
                }

                if (history.length === 0) {
                    alert(frText.no_export_data);
                    return;
                }

                // Menghitung jumlah data historis dan MQTT
                const mqttCount = history.filter(
                    row => row.measurement_source === 'live'
                ).length;

                const historicalCount = history.length - mqttCount;

                const doc = new window.jsPDF({
                    orientation: 'landscape',
                    unit: 'mm',
                    format: 'a4'
                });

                // Judul laporan
                doc.setFontSize(17);
                doc.setFont('helvetica', 'bold');
                doc.text(frText.report_title, 14, 16);

                doc.setFontSize(10);
                doc.setFont('helvetica', 'normal');

                doc.text('Smart Farm Polsri', 14, 23);
                doc.text(frText.crop + ': ' + frCrop(tanaman), 14, 29);

                doc.text(
                    frText.method + ': ' + (
                        lang === 'en'
                            ? 'Mamdani Fuzzy - Centroid Defuzzification'
                            : 'Fuzzy Mamdani - Defuzzifikasi Centroid'
                    ),
                    14, 35
                );

                // Informasi jumlah dan sumber data
                doc.text(
                    lang === 'en'
                        ? `Total data: ${history.length} (Historical: ${historicalCount}, MQTT: ${mqttCount})`
                        : `Jumlah data: ${history.length} (Historis: ${historicalCount}, MQTT: ${mqttCount})`,
                    14, 41
                );

                // Format skor empat angka desimal
                function formatSkor(value) {
                    return value == null
                        ? '-'
                        : Number(value).toFixed(4);
                }

                // Menyiapkan data historis dan realtime
                const rows = history.map((row, index) => [
                    index + 1,
                    row.created_at ?? '-',
                    row.sensor_code,

                    row.measurement_source === 'live'
                        ? 'MQTT (Real-time)' + (
                            row.measured_crop === tanaman
                                ? ''
                                : (lang === 'en'
                                    ? ' (crop scenario)'
                                    : ' (skenario tanaman)')
                        )
                        : frText.historical_data,

                    row.n_val ?? '-',
                    row.p_val ?? '-',
                    row.k_val ?? '-',

                    formatSkor(row.skor_n),
                    frDecision(row.kategori_n),

                    formatSkor(row.skor_p),
                    frDecision(row.kategori_p),

                    formatSkor(row.skor_k),
                    frDecision(row.kategori_k),

                    frSummary(row.rekomendasi_teks)
                ]);

                // Membuat tabel PDF
                window.autoTable(doc, {
                    startY: 47,

                    head: [[
                        'No',
                        frText.time,
                        frText.sensor,
                        lang === 'en' ? 'Data Source' : 'Sumber Data',
                        'N',
                        'P',
                        'K',
                        frText.urea_score,
                        frText.decision + ' Urea',
                        frText.sp36_score,
                        frText.decision + ' SP-36',
                        frText.kcl_score,
                        frText.decision + ' KCl',
                        frText.recommendation
                    ]],

                    body: rows,

                    theme: 'grid',

                    styles: {
                        fontSize: 7,
                        cellPadding: 2,
                        overflow: 'linebreak',
                        valign: 'middle'
                    },

                    headStyles: {
                        fillColor: [22, 101, 52],
                        textColor: [255, 255, 255],
                        fontStyle: 'bold'
                    },

                    alternateRowStyles: {
                        fillColor: [245, 250, 245]
                    },

                    margin: {
                        top: 15,
                        right: 10,
                        bottom: 18,
                        left: 10
                    },

                    showHead: 'everyPage'
                });

                // Nomor halaman dan catatan
                const totalPages = doc.getNumberOfPages();

                for (let i = 1; i <= totalPages; i++) {

                    doc.setPage(i);
                    doc.setFontSize(8);
                    doc.setTextColor(100);

                    doc.text(
                        lang === 'en'
                            ? 'NPK in mg/kg - Verify measurements before fertilizer application.'
                            : 'NPK dalam mg/kg - Validasi pengukuran sebelum pemupukan.',
                        10,
                        202
                    );

                    doc.text(
                        frText.page + ' ' + i + ' ' +
                        frText.of + ' ' + totalPages,
                        287,
                        202,
                        { align: 'right' }
                    );
                }

                // Download PDF
                let filename = lang === 'en'
                    ? 'fertilizer_recommendation_' +
                        frCrop(tanaman).toLowerCase()
                    : 'rekomendasi_' +
                        tanaman.toLowerCase();

                const filters = frSnapshot.filters;

                if (filters.period === 'day') {
                    filename += '_' + filters.date;
                }

                if (filters.period === 'range') {
                    filename += '_' + filters.date_from
                        + '_' + filters.date_to;
                }

                filename += '.pdf';

                doc.save(filename);

            });

        });
    </script>

    <!-- Memeriksa pembaruan data tanpa reload halaman -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cards = document.getElementById('frCards');
            const sourceInfo = document.getElementById('frSourceInfo');
            const status = document.getElementById('frRefreshStatus');
            const snapshotElement = document.getElementById('frLiveSnapshot');
            const pageUrl = new URL(window.location.href);
            pageUrl.searchParams.delete('fr_version');
            pageUrl.searchParams.set('tanaman', frSnapshot.crop);
            pageUrl.searchParams.set('lang', frSnapshot.lang);
            pageUrl.hash = '';

            const versionUrl = new URL(pageUrl);
            versionUrl.searchParams.set('fr_version', '1');
            let busy = false;

            function showError(message) {
                status.hidden = false;
                status.textContent = frSnapshot.lang === 'en'
                    ? 'Automatic update failed. Showing the last available data.'
                    : 'Pembaruan otomatis gagal. Data terakhir tetap ditampilkan.';
                console.warn('[Fuzzy update]', message);
            }

            function clearError() {
                status.hidden = true;
                status.textContent = '';
            }

            async function checkForUpdates() {
                if (busy || document.hidden) return;
                busy = true;
                const controller = new AbortController();
                const timeout = setTimeout(() => controller.abort(), 20000);

                try {
                    const options = {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        redirect: 'error',
                        signal: controller.signal,
                    };
                    const check = await fetch(versionUrl, {
                        ...options,
                        headers: { Accept: 'application/json' },
                    });

                    if (!check.ok) throw new Error('HTTP ' + check.status);

                    let html;
                    const contentType = check.headers.get('content-type') || '';

                    if (contentType.includes('application/json')) {
                        const meta = await check.json();
                        if (typeof meta.version !== 'string') {
                            throw new Error('Invalid version response');
                        }
                        if (meta.version === frSnapshot.version) {
                            clearError();
                            return;
                        }

                        const page = await fetch(pageUrl, {
                            ...options,
                            headers: { Accept: 'text/html' },
                        });
                        if (!page.ok) throw new Error('HTTP ' + page.status);
                        html = await page.text();
                    } else if (contentType.includes('text/html')) {
                        // Kompatibilitas jika controller belum memiliki mode fr_version.
                        html = await check.text();
                    } else {
                        throw new Error('Unexpected response type');
                    }

                    const nextDoc = new DOMParser().parseFromString(html, 'text/html');
                    const nextSnapshotElement = nextDoc.getElementById('frLiveSnapshot');
                    const nextCards = nextDoc.getElementById('frCards');
                    const nextInfo = nextDoc.getElementById('frSourceInfo');
                    if (!nextSnapshotElement || !nextCards || !nextInfo) {
                        throw new Error('Recommendation page was not returned');
                    }

                    const next = JSON.parse(nextSnapshotElement.textContent);
                    if (next.crop !== frSnapshot.crop || next.lang !== frSnapshot.lang ||
                        typeof next.version !== 'string' ||
                        !Array.isArray(next.history) || !Array.isArray(next.hourlyData)) {
                        throw new Error('Invalid recommendation data');
                    }

                    if (next.version !== frSnapshot.version) {
                        // Hanya konten kartu dan ringkasan yang diganti, bukan seluruh halaman.
                        cards.replaceChildren(...Array.from(nextCards.children));
                        sourceInfo.textContent = nextInfo.textContent.trim();
                        frSnapshot = next;
                        snapshotElement.textContent = nextSnapshotElement.textContent;
                        frApplySearch();
                        document.dispatchEvent(new Event('frDataUpdated'));
                    }

                    clearError();
                } catch (error) {
                    showError(error.message);
                } finally {
                    clearTimeout(timeout);
                    busy = false;
                }
            }

            // Interval ini hanya untuk pengecekan tampilan, bukan interval pengukuran MQTT.
            setInterval(checkForUpdates, 15000);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) checkForUpdates();
            });
            checkForUpdates();
        });
    </script>

    <!-- Script jam dan tanggal real-time -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const locale = "{{ $lang === 'en' ? 'en-GB' : 'id-ID' }}";

            const dateElement = document.getElementById('frDate');
            const clockElement = document.getElementById('frClock');

            const dateFormatter = new Intl.DateTimeFormat(locale, {
                timeZone: 'Asia/Jakarta',
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            const timeFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23'
            });

            function updateClock() {
                const now = new Date();

                dateElement.textContent = dateFormatter.format(now);

                clockElement.textContent =
                    timeFormatter.format(now) + ' WIB';
            }

            updateClock();

            setInterval(updateClock, 1000);
        });
    </script>

</x-app-layout>