@php
    $overallReasoning = $engineeringKnowledge['engineering_reasoning'] ?? null;
    $soilCards = $engineeringKnowledge['soil_cards'] ?? ($engineeringKnowledge['portable_cards'] ?? []);
    $weatherCard = $engineeringKnowledge['weather_card'] ?? ($engineeringKnowledge['non_portable_card'] ?? null);
    $secondarySoilCard = $engineeringKnowledge['secondary_soil_card'] ?? null;
    $secondaryWeatherCard = $engineeringKnowledge['secondary_weather_card'] ?? null;
    $monitoredDeviceIds = $engineeringKnowledge['monitored_device_ids'] ?? [];
    $summaryBlocks = $engineeringKnowledge['summary_blocks'] ?? [];

    $cropLabel = ($farmerData && !empty($farmerData->jenis_tanaman))
        ? ucwords($farmerData->jenis_tanaman)
        : 'Belum diisi';

    $blockLabel = !empty($summaryBlocks)
        ? implode(', ', $summaryBlocks)
        : (($farmerData && !empty($farmerData->lokasi_lahan)) ? ucwords($farmerData->lokasi_lahan) : '-');

    $resolveBadgeClass = function (?string $conditionRaw, bool $hasReading): string {
        if (!$hasReading) {
            return 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
        }

        $c = strtolower(trim((string) $conditionRaw));

        if (
            str_contains($c, 'sangat') ||
            $c === 'tinggi' ||
            str_contains($c, 'kritis') ||
            str_contains($c, 'buruk')
        ) {
            return 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800';
        }

        if (
            str_contains($c, 'rendah') ||
            str_contains($c, 'sedang') ||
            str_contains($c, 'agak') ||
            str_contains($c, 'masam') ||
            str_contains($c, 'asam') ||
            str_contains($c, 'alkalis') ||
            str_contains($c, 'basa') ||
            str_contains($c, 'kering') ||
            str_contains($c, 'basah') ||
            str_contains($c, 'belum')
        ) {
            return 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
        }

        if (
            str_contains($c, 'normal') ||
            str_contains($c, 'optimal') ||
            str_contains($c, 'netral') ||
            str_contains($c, 'baik') ||
            str_contains($c, 'ideal')
        ) {
            return 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800';
        }

        return 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
    };

    $formatSensorValue = function ($value): string {
        if ($value === null || $value === '') {
            return '-';
        }
        $num = (float) $value;
        return fmod($num, 1.0) === 0.0 ? number_format($num, 0, '.', '') : number_format($num, 1, '.', '');
    };

    $displayParamLabels = [
        'moisture' => 'Moisture',
        'nitrogen' => 'Nitrogen (N)',
        'ph' => 'PH',
        'phosphorus' => 'Phosphorus (P)',
        'potassium' => 'Potassium (K)',
        'air_humidity' => 'Air Humidity',
        'air_temperature' => 'Air Temperature',
        'rainfall' => 'Cumulative Rainfall',
    ];

    $resolveDisplayLabel = function (array $param) use ($displayParamLabels): string {
        $key = (string) ($param['param_key'] ?? '');
        return $displayParamLabels[$key] ?? (string) ($param['label'] ?? '');
    };
@endphp

<div class="space-y-5" data-ek-device-ids='@json($monitoredDeviceIds)'>

    {{-- ========================================================= --}}
    {{-- HEADER HALAMAN + INFORMASI TANAMAN / BLOK / MQTT          --}}
    {{-- ========================================================= --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5 dark:border-gray-800 dark:bg-gray-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-white">
                    Engineering Knowledge
                </h1>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-gray-400">
                    Pemantauan parameter tanah dan cuaca berdasarkan Knowledge Base dan Rule Base
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-1.5 text-sm font-medium text-slate-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-gray-200">
                    <span class="text-emerald-600 dark:text-emerald-400" aria-hidden="true">🌱</span>
                    <span>Tanaman : <strong class="font-semibold text-slate-900 dark:text-white">{{ $cropLabel }}</strong></span>
                </div>

                <div class="inline-flex items-center gap-2 rounded-xl border border-sky-200 bg-sky-50/70 px-3.5 py-1.5 text-sm font-medium text-slate-700 dark:border-sky-800/60 dark:bg-sky-950/40 dark:text-gray-200">
                    <svg class="h-4 w-4 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Blok : <strong class="font-semibold text-slate-900 dark:text-white">{{ $blockLabel }}</strong></span>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    DATA MQTT
                </span>
            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- BARIS 1: SOIL SENSOR - 1, 2, 3 (3 KOLOM SEJAJAR)          --}}
    {{-- ========================================================= --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @foreach($soilCards as $index => $card)
            @php
                $isGreenHeader = $index === 2;
                $headerBg = $isGreenHeader
                    ? 'bg-emerald-50/85 border-emerald-100 dark:bg-emerald-950/30 dark:border-emerald-900/50'
                    : 'bg-sky-50/85 border-sky-100 dark:bg-sky-950/30 dark:border-sky-900/50';

                $analysisItems = $card['parameter_analysis_items'] ?? [];
                $availableAnalysisItems = array_values(array_filter(
                    $analysisItems,
                    fn ($item) => !empty($item['has_reading'])
                ));
                $missingParams = !empty($analysisItems)
                    ? array_values(array_map(function ($item) use ($resolveDisplayLabel) {
                        $label = $resolveDisplayLabel($item);
                        $unit = trim((string) ($item['unit'] ?? ''));
                        return $unit !== '' ? "{$label} ({$unit})" : $label;
                    }, array_filter($analysisItems, fn ($item) => empty($item['has_reading']))))
                    : ($card['missing_params'] ?? []);
                $isMatched = !empty($card['reasoning_matched']);
            @endphp

            <section class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

                {{-- HEADER KARTU: hanya ikon sensor, nama sensor, dan indikator Aktif bila terhubung --}}
                <div class="border-b px-4 py-3 {{ $headerBg }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/90 text-sky-600 shadow-xs dark:bg-gray-800 dark:text-sky-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                </svg>
                            </span>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $card['name'] }}
                            </h2>
                        </div>

                        @if(!empty($card['is_active']))
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                        @endif
                    </div>
                </div>

                {{-- 5 PARAMETER TANAH (LEBAR PENUH KARTU, TANPA WEATHER SENSOR) --}}
                <div class="p-3.5">
                    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="flex items-center gap-1.5 border-b border-emerald-100 bg-emerald-50/90 px-3.5 py-2 dark:border-emerald-900/50 dark:bg-emerald-950/40">
                            <span class="text-sm" aria-hidden="true">🌿</span>
                            <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-emerald-200">
                                Soil Sensor
                            </span>
                        </div>

                        <div class="divide-y divide-slate-200/70 px-3.5 py-1 dark:divide-gray-700/70">
                            @foreach($card['soil_sensors'] as $param)
                                @php
                                    $hasReading = !empty($param['has_reading']);
                                    $badgeClass = $resolveBadgeClass($param['condition'] ?? null, $hasReading);
                                    $unitText = trim((string) ($param['unit'] ?? ''));
                                @endphp
                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 py-2.5">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-slate-700 dark:text-gray-200">
                                            {{ $resolveDisplayLabel($param) }}@if($unitText !== '') <span class="text-slate-500 dark:text-gray-400">({{ $unitText }})</span>@endif
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <span class="text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                            {{ $formatSensorValue($param['value'] ?? null) }}@if($hasReading && $unitText !== '') <span class="text-xs font-medium text-slate-500 dark:text-gray-400">{{ $unitText }}</span>@endif
                                        </span>
                                        <span class="inline-flex rounded-md border px-2 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                            {{ $param['condition'] ?? 'Belum Ada Data' }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 3 PANEL BAWAH KARTU: ANALISIS PARAMETER, HASIL REASONING, REKOMENDASI PETANI --}}
                <div class="mt-auto space-y-2.5 px-3.5 pb-3.5">

                    {{-- Analisis Parameter (Biru Muda) --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50/90 p-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-xs font-bold text-white">
                            i
                        </span>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <p class="text-xs font-bold text-slate-900 dark:text-sky-200">
                                Analisis Parameter
                            </p>

                            @if(!empty($availableAnalysisItems))
                                <div class="space-y-1.5">
                                    @foreach($availableAnalysisItems as $item)
                                        @php
                                            $itemUnit = trim((string) ($item['unit'] ?? ''));
                                            $itemBadgeClass = $resolveBadgeClass($item['condition'] ?? null, true);
                                            $groupLabel = ($item['group'] ?? '') === 'weather' ? 'Cuaca' : 'Tanah';
                                        @endphp
                                        <div class="rounded-lg border border-sky-200/70 bg-white/75 p-2 dark:border-sky-900/60 dark:bg-gray-900/40">
                                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                                <span class="text-[11px] font-semibold text-slate-800 dark:text-gray-100">
                                                    {{ $resolveDisplayLabel($item) }}@if($itemUnit !== '') ({{ $itemUnit }})@endif
                                                    <span class="font-normal text-slate-500 dark:text-gray-400">&middot; {{ $groupLabel }}</span>
                                                </span>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="text-[11px] font-bold tabular-nums text-slate-900 dark:text-white">
                                                        {{ $formatSensorValue($item['value'] ?? null) }}@if($itemUnit !== '') {{ $itemUnit }}@endif
                                                    </span>
                                                    <span class="inline-flex rounded border px-1.5 py-0.5 text-[10px] font-semibold leading-tight {{ $itemBadgeClass }}">
                                                        {{ $item['condition'] }}
                                                    </span>
                                                </div>
                                            </div>
                                            @if(!empty($item['range']) && $item['range'] !== '-')
                                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                    Rentang KB: <span class="font-medium text-slate-700 dark:text-gray-200">{{ $item['range'] }}</span>
                                                </p>
                                            @endif
                                            @if(!empty($item['knowledge']))
                                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-700 dark:text-gray-300">
                                                    {{ $item['knowledge'] }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                    Belum ada data pembacaan sensor dari MQTT.
                                </p>
                            @endif

                            @if(!empty($missingParams))
                                <p class="text-[11px] leading-relaxed text-amber-800 dark:text-amber-300">
                                    <span class="font-semibold">Parameter belum tersedia:</span> {{ implode(', ', $missingParams) }}.
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Hasil Reasoning (Ungu Muda) --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-purple-100 bg-purple-50/90 p-3 dark:border-purple-900/50 dark:bg-purple-950/30">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-purple-600 text-white">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-xs font-bold text-slate-900 dark:text-purple-200">
                                Hasil Reasoning
                            </p>
                            <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $card['reasoning'] }}
                            </p>
                            @if($isMatched && !empty($card['land_condition']))
                                <p class="pt-0.5 text-[11px] leading-relaxed text-purple-900 dark:text-purple-200">
                                    <span class="font-semibold">Kondisi Lahan:</span> {{ $card['land_condition'] }}
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Rekomendasi Petani (Hijau Muda) --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-emerald-100 bg-emerald-50/90 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-xs font-bold text-slate-900 dark:text-emerald-200">
                                Rekomendasi Petani
                            </p>
                            @if(!empty($card['fertilizer_recommendation']))
                                <p class="text-[11px] leading-relaxed text-slate-700 dark:text-gray-300">
                                    <span class="font-semibold text-emerald-900 dark:text-emerald-200">Rekomendasi Pupuk:</span>
                                    {{ $card['fertilizer_recommendation'] }}
                                </p>
                            @endif
                            @if(!empty($card['fertilizer_type']))
                                <p class="text-[11px] leading-relaxed text-slate-700 dark:text-gray-300">
                                    <span class="font-semibold text-emerald-900 dark:text-emerald-200">Nama/Jenis Pupuk:</span>
                                    {{ $card['fertilizer_type'] }}
                                </p>
                            @endif
                            <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                @if(!empty($card['fertilizer_recommendation']) || !empty($card['fertilizer_type']))
                                    <span class="font-semibold text-emerald-900 dark:text-emerald-200">Tindakan:</span>
                                @endif
                                {{ $card['farmer_recommendation'] }}
                            </p>
                        </div>
                    </div>

                </div>
            </section>
        @endforeach
    </div>

    {{-- ========================================================= --}}
    {{-- BARIS 2: WEATHER SENSOR - 99 (LEBAR PENUH, HORIZONTAL)    --}}
    {{-- ========================================================= --}}
    @if($weatherCard)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            {{-- HEADER KARTU: hanya ikon sensor, nama sensor, dan indikator Aktif bila terhubung --}}
            <div class="flex items-center justify-between gap-3 border-b border-sky-100 bg-sky-50/85 px-5 py-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/90 text-sky-600 shadow-xs dark:bg-gray-800 dark:text-sky-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                        </svg>
                    </span>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ $weatherCard['name'] }}
                    </h2>
                </div>

                @if(!empty($weatherCard['is_active']))
                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Aktif
                    </span>
                @endif
            </div>

            {{-- 3 PARAMETER CUACA SECARA HORIZONTAL --}}
            <div class="p-4">
                <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                    <div class="flex items-center gap-1.5 border-b border-sky-100 bg-sky-50/90 px-4 py-2 dark:border-sky-900/50 dark:bg-sky-950/40">
                        <span class="text-sm" aria-hidden="true">⛅</span>
                        <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-sky-200">
                            Weather Sensor
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 p-3.5 md:grid-cols-3">
                        @foreach($weatherCard['weather_sensors'] as $param)
                            @php
                                $hasReading = !empty($param['has_reading']);
                                $badgeClass = $resolveBadgeClass($param['condition'] ?? null, $hasReading);
                                $unitText = trim((string) ($param['unit'] ?? ''));
                            @endphp
                            <div class="flex flex-col justify-between gap-2 rounded-xl border border-slate-200/80 bg-white p-3.5 dark:border-gray-700/70 dark:bg-gray-900/60">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-gray-200">
                                        {{ $resolveDisplayLabel($param) }}@if($unitText !== '') <span class="font-normal text-slate-500 dark:text-gray-400">({{ $unitText }})</span>@endif
                                    </span>
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                        {{ $param['condition'] ?? 'Belum Ada Data' }}
                                    </span>
                                </div>

                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $formatSensorValue($param['value'] ?? null) }}
                                    </span>
                                    @if($hasReading && $unitText !== '')
                                        <span class="text-sm font-medium text-slate-500 dark:text-gray-400">{{ $unitText }}</span>
                                    @endif
                                </div>

                                @if($hasReading && !empty($param['range']) && $param['range'] !== '-')
                                    <p class="text-[11px] text-slate-500 dark:text-gray-400">
                                        Rentang KB: <span class="font-medium text-slate-700 dark:text-gray-300">{{ $param['range'] }}</span>
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ========================================================= --}}
    {{-- BARIS 3: PASANGAN BARU (SOIL SENSOR + WEATHER SENSOR)     --}}
    {{-- ========================================================= --}}
    @if($secondarySoilCard || $secondaryWeatherCard)
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">

            {{-- KARTU SOIL SENSOR (BARU, BERPASANGAN DENGAN WEATHER SENSOR BARU) --}}
            @if($secondarySoilCard)
                @php
                    $secAnalysisItems = $secondarySoilCard['parameter_analysis_items'] ?? [];
                    $secAvailableAnalysisItems = array_values(array_filter(
                        $secAnalysisItems,
                        fn ($item) => !empty($item['has_reading'])
                    ));
                    $secMissingParams = !empty($secAnalysisItems)
                        ? array_values(array_map(function ($item) use ($resolveDisplayLabel) {
                            $label = $resolveDisplayLabel($item);
                            $unit = trim((string) ($item['unit'] ?? ''));
                            return $unit !== '' ? "{$label} ({$unit})" : $label;
                        }, array_filter($secAnalysisItems, fn ($item) => empty($item['has_reading']))))
                        : ($secondarySoilCard['missing_params'] ?? []);
                    $secIsMatched = !empty($secondarySoilCard['reasoning_matched']);
                    $secHasReadings = !empty($secondarySoilCard['has_readings']);
                @endphp

                <section class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-1 dark:border-gray-800 dark:bg-gray-900">
                    {{-- HEADER KARTU --}}
                    <div class="border-b border-sky-100 bg-sky-50/85 px-4 py-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/90 text-sky-600 shadow-xs dark:bg-gray-800 dark:text-sky-400">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                    </svg>
                                </span>
                                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                    {{ $secondarySoilCard['name'] }}
                                </h2>
                            </div>

                            @if($secHasReadings && !empty($secondarySoilCard['is_active']))
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Aktif
                                </span>
                            @elseif(!$secHasReadings)
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Waiting
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- 5 PARAMETER TANAH --}}
                    <div class="p-3.5">
                        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                            <div class="flex items-center gap-1.5 border-b border-emerald-100 bg-emerald-50/90 px-3.5 py-2 dark:border-emerald-900/50 dark:bg-emerald-950/40">
                                <span class="text-sm" aria-hidden="true">🌿</span>
                                <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-emerald-200">
                                    Soil Sensor
                                </span>
                            </div>

                            <div class="divide-y divide-slate-200/70 px-3.5 py-1 dark:divide-gray-700/70">
                                @foreach($secondarySoilCard['soil_sensors'] as $param)
                                    @php
                                        $hasReading = !empty($param['has_reading']);
                                        $badgeClass = $resolveBadgeClass($param['condition'] ?? null, $hasReading);
                                        $unitText = trim((string) ($param['unit'] ?? ''));
                                    @endphp
                                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 py-2.5">
                                        <div class="min-w-0">
                                            <p class="text-xs font-medium text-slate-700 dark:text-gray-200">
                                                {{ $resolveDisplayLabel($param) }}@if($unitText !== '') <span class="text-slate-500 dark:text-gray-400">({{ $unitText }})</span>@endif
                                            </p>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <span class="text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                                {{ $formatSensorValue($param['value'] ?? null) }}@if($hasReading && $unitText !== '') <span class="text-xs font-medium text-slate-500 dark:text-gray-400">{{ $unitText }}</span>@endif
                                            </span>
                                            <span class="inline-flex rounded-md border px-2 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                                {{ $param['condition'] ?? 'Belum Ada Data' }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 3 PANEL BAWAH: ANALISIS PARAMETER, HASIL REASONING, REKOMENDASI PETANI --}}
                    <div class="mt-auto space-y-2.5 px-3.5 pb-3.5">
                        {{-- Analisis Parameter --}}
                        <div class="flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50/90 p-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-xs font-bold text-white">
                                i
                            </span>
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <p class="text-xs font-bold text-slate-900 dark:text-sky-200">
                                    Analisis Parameter
                                </p>

                                @if(!empty($secAvailableAnalysisItems))
                                    <div class="space-y-1.5">
                                        @foreach($secAvailableAnalysisItems as $item)
                                            @php
                                                $itemUnit = trim((string) ($item['unit'] ?? ''));
                                                $itemBadgeClass = $resolveBadgeClass($item['condition'] ?? null, true);
                                                $groupLabel = ($item['group'] ?? '') === 'weather' ? 'Cuaca' : 'Tanah';
                                            @endphp
                                            <div class="rounded-lg border border-sky-200/70 bg-white/75 p-2 dark:border-sky-900/60 dark:bg-gray-900/40">
                                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                                    <span class="text-[11px] font-semibold text-slate-800 dark:text-gray-100">
                                                        {{ $resolveDisplayLabel($item) }}@if($itemUnit !== '') ({{ $itemUnit }})@endif
                                                        <span class="font-normal text-slate-500 dark:text-gray-400">&middot; {{ $groupLabel }}</span>
                                                    </span>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="text-[11px] font-bold tabular-nums text-slate-900 dark:text-white">
                                                            {{ $formatSensorValue($item['value'] ?? null) }}@if($itemUnit !== '') {{ $itemUnit }}@endif
                                                        </span>
                                                        <span class="inline-flex rounded border px-1.5 py-0.5 text-[10px] font-semibold leading-tight {{ $itemBadgeClass }}">
                                                            {{ $item['condition'] }}
                                                        </span>
                                                    </div>
                                                </div>
                                                @if(!empty($item['range']) && $item['range'] !== '-')
                                                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                        Rentang KB: <span class="font-medium text-slate-700 dark:text-gray-200">{{ $item['range'] }}</span>
                                                    </p>
                                                @endif
                                                @if(!empty($item['knowledge']))
                                                    <p class="mt-0.5 text-[11px] leading-relaxed text-slate-700 dark:text-gray-300">
                                                        {{ $item['knowledge'] }}
                                                    </p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                        Belum ada data pembacaan sensor dari MQTT.
                                    </p>
                                @endif

                                @if(!empty($secMissingParams))
                                    <p class="text-[11px] leading-relaxed text-amber-800 dark:text-amber-300">
                                        <span class="font-semibold">Parameter belum tersedia:</span> {{ implode(', ', $secMissingParams) }}.
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Hasil Reasoning --}}
                        <div class="flex items-start gap-2.5 rounded-xl border border-purple-100 bg-purple-50/90 p-3 dark:border-purple-900/50 dark:bg-purple-950/30">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-purple-600 text-white">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="text-xs font-bold text-slate-900 dark:text-purple-200">
                                    Hasil Reasoning
                                </p>
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                    {{ $secondarySoilCard['reasoning'] }}
                                </p>
                                @if($secIsMatched && !empty($secondarySoilCard['land_condition']))
                                    <p class="pt-0.5 text-[11px] leading-relaxed text-purple-900 dark:text-purple-200">
                                        <span class="font-semibold">Kondisi Lahan:</span> {{ $secondarySoilCard['land_condition'] }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Rekomendasi Petani --}}
                        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-100 bg-emerald-50/90 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="text-xs font-bold text-slate-900 dark:text-emerald-200">
                                    Rekomendasi Petani
                                </p>
                                @if(!empty($secondarySoilCard['fertilizer_recommendation']))
                                    <p class="text-[11px] leading-relaxed text-slate-700 dark:text-gray-300">
                                        <span class="font-semibold text-emerald-900 dark:text-emerald-200">Rekomendasi Pupuk:</span>
                                        {{ $secondarySoilCard['fertilizer_recommendation'] }}
                                    </p>
                                @endif
                                @if(!empty($secondarySoilCard['fertilizer_type']))
                                    <p class="text-[11px] leading-relaxed text-slate-700 dark:text-gray-300">
                                        <span class="font-semibold text-emerald-900 dark:text-emerald-200">Nama/Jenis Pupuk:</span>
                                        {{ $secondarySoilCard['fertilizer_type'] }}
                                    </p>
                                @endif
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                    @if(!empty($secondarySoilCard['fertilizer_recommendation']) || !empty($secondarySoilCard['fertilizer_type']))
                                        <span class="font-semibold text-emerald-900 dark:text-emerald-200">Tindakan:</span>
                                    @endif
                                    {{ $secondarySoilCard['farmer_recommendation'] }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- KARTU WEATHER SENSOR (BARU, TERPISAH DARI WEATHER SENSOR - 99) --}}
            @if($secondaryWeatherCard)
                @php
                    $secWeatherHasReadings = !empty($secondaryWeatherCard['has_readings']);
                @endphp
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2 dark:border-gray-800 dark:bg-gray-900">
                    {{-- HEADER KARTU --}}
                    <div class="flex items-center justify-between gap-3 border-b border-sky-100 bg-sky-50/85 px-5 py-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/90 text-sky-600 shadow-xs dark:bg-gray-800 dark:text-sky-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                </svg>
                            </span>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $secondaryWeatherCard['name'] }}
                            </h2>
                        </div>

                        @if($secWeatherHasReadings && !empty($secondaryWeatherCard['is_active']))
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Aktif
                            </span>
                        @elseif(!$secWeatherHasReadings)
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                Waiting
                            </span>
                        @endif
                    </div>

                    {{-- 3 PARAMETER CUACA SECARA HORIZONTAL --}}
                    <div class="p-4">
                        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                            <div class="flex items-center gap-1.5 border-b border-sky-100 bg-sky-50/90 px-4 py-2 dark:border-sky-900/50 dark:bg-sky-950/40">
                                <span class="text-sm" aria-hidden="true">⛅</span>
                                <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-sky-200">
                                    Weather Sensor
                                </span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 p-3.5 md:grid-cols-3">
                                @foreach($secondaryWeatherCard['weather_sensors'] as $param)
                                    @php
                                        $hasReading = !empty($param['has_reading']);
                                        $badgeClass = $resolveBadgeClass($param['condition'] ?? null, $hasReading);
                                        $unitText = trim((string) ($param['unit'] ?? ''));
                                    @endphp
                                    <div class="flex flex-col justify-between gap-2 rounded-xl border border-slate-200/80 bg-white p-3.5 dark:border-gray-700/70 dark:bg-gray-900/60">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <span class="text-xs font-semibold text-slate-700 dark:text-gray-200">
                                                {{ $resolveDisplayLabel($param) }}@if($unitText !== '') <span class="font-normal text-slate-500 dark:text-gray-400">({{ $unitText }})</span>@endif
                                            </span>
                                            <span class="inline-flex rounded-md border px-2 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                                {{ $param['condition'] ?? 'Belum Ada Data' }}
                                            </span>
                                        </div>

                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                                {{ $formatSensorValue($param['value'] ?? null) }}
                                            </span>
                                            @if($hasReading && $unitText !== '')
                                                <span class="text-sm font-medium text-slate-500 dark:text-gray-400">{{ $unitText }}</span>
                                            @endif
                                        </div>

                                        @if($hasReading && !empty($param['range']) && $param['range'] !== '-')
                                            <p class="text-[11px] text-slate-500 dark:text-gray-400">
                                                Rentang KB: <span class="font-medium text-slate-700 dark:text-gray-300">{{ $param['range'] }}</span>
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            @endif

        </div>
    @endif

    {{-- ========================================================= --}}
    {{-- INFORMASI DARI PETANI (TETAP BERJALAN)                    --}}
    {{-- ========================================================= --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">
                    Informasi dari Petani
                </h2>
                <p class="text-xs text-slate-500 dark:text-gray-400">
                    Data petani terakhir yang tersimpan sebagai acuan tanaman pada Knowledge Base dan Rule Base
                </p>
            </div>
        </div>

        @if(isset($farmerData) && $farmerData)
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Jenis Tanaman</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->jenis_tanaman }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Varietas</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->varietas ?: '-' }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Luas Lahan</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->luas_lahan }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Umur Tanaman</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->umur_tanaman }} tahun</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Jumlah Pohon</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->jumlah_pohon }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Lokasi Lahan</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->lokasi_lahan }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Aktivitas Terakhir</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ $farmerData->jenis_aktivitas }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <p class="text-[11px] text-slate-400">Tanggal Pengisian</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ \Carbon\Carbon::parse($farmerData->tanggal_pengisian)->format('d M Y') }}</p>
                </div>
            </div>
        @else
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                Belum ada data petani.
            </div>
        @endif
    </section>

    {{-- ========================================================= --}}
    {{-- HASIL REASONING KESELURUHAN (PALING BAWAH HALAMAN)        --}}
    {{-- ========================================================= --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-purple-600 text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
                <h2 class="text-lg font-bold text-indigo-900 dark:text-purple-200">
                    Hasil Reasoning Keseluruhan
                </h2>
            </div>

            @if($overallReasoning && ($overallReasoning['is_custom'] ?? false))
                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    Rule Cocok
                </span>
            @else
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    Menunggu Data / Rule Cocok
                </span>
            @endif
        </div>

        <div class="border-l-4 border-indigo-600 pl-4">
            <p class="text-sm leading-relaxed text-slate-700 md:text-base dark:text-gray-200">
                {{ $overallReasoning['reasoning'] ?? 'Belum ada hasil reasoning.' }}
            </p>

            @if(!empty($overallReasoning['land_condition']) || !empty($overallReasoning['farmer_recommendation']) || !empty($overallReasoning['fertilizer_recommendation']) || !empty($overallReasoning['fertilizer_type']))
                <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @if(!empty($overallReasoning['land_condition']))
                        <div class="rounded-xl border border-purple-100 bg-purple-50/70 p-3 dark:border-purple-900/50 dark:bg-purple-950/30">
                            <p class="text-xs font-bold text-purple-900 dark:text-purple-200">Kondisi Lahan</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $overallReasoning['land_condition'] }}
                            </p>
                        </div>
                    @endif

                    @if(!empty($overallReasoning['farmer_recommendation']) || !empty($overallReasoning['fertilizer_recommendation']) || !empty($overallReasoning['fertilizer_type']))
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 space-y-1 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                            <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">Rekomendasi Petani</p>
                            @if(!empty($overallReasoning['fertilizer_recommendation']))
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                    <span class="font-semibold">Rekomendasi Pupuk:</span> {{ $overallReasoning['fertilizer_recommendation'] }}
                                </p>
                            @endif
                            @if(!empty($overallReasoning['fertilizer_type']))
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                    <span class="font-semibold">Nama/Jenis Pupuk:</span> {{ $overallReasoning['fertilizer_type'] }}
                                </p>
                            @endif
                            @if(!empty($overallReasoning['farmer_recommendation']))
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                    {{ $overallReasoning['farmer_recommendation'] }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            @if(!empty($overallReasoning['if_matched']))
                <p class="mt-3 text-xs text-slate-500 dark:text-gray-400">
                    <span class="font-semibold">Rule Terpenuhi:</span> {{ $overallReasoning['if_matched'] }}
                </p>
            @endif
        </div>
    </section>

</div>
