<x-app-layout>

@php
    $overallReasoning = $engineeringKnowledge['engineering_reasoning'] ?? null;
    $portableCards = $engineeringKnowledge['portable_cards'] ?? [];
    $nonPortableCards = $engineeringKnowledge['non_portable_cards'] ?? [];
    $nonPortableCard = $engineeringKnowledge['non_portable_card'] ?? ($nonPortableCards[0] ?? null);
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
        if ($value === null) {
            return '-';
        }
        $num = (float) $value;
        return fmod($num, 1.0) === 0.0 ? number_format($num, 0, '.', '') : number_format($num, 1, '.', '');
    };
@endphp

<div class="space-y-5">

    {{-- ========================================================= --}}
    {{-- HEADER HALAMAN + FILTER RINGKAS TANAMAN / BLOK / MQTT     --}}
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
    {{-- KARTU PORTABLE SENSOR 1 - 3 (3 KOLOM DESKTOP)             --}}
    {{-- ========================================================= --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @foreach($portableCards as $index => $card)
            @php
                $isGreenHeader = $index === 2;
                $headerBg = $isGreenHeader
                    ? 'bg-emerald-50/85 border-emerald-100 dark:bg-emerald-950/30 dark:border-emerald-900/50'
                    : 'bg-sky-50/85 border-sky-100 dark:bg-sky-950/30 dark:border-sky-900/50';
            @endphp

            <section class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">

                {{-- HEADER KARTU --}}
                <div class="border-b px-4 py-3 {{ $headerBg }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/90 text-sky-600 shadow-xs dark:bg-gray-800 dark:text-sky-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                </svg>
                            </span>
                            <h2 class="truncate text-base font-bold text-slate-900 dark:text-white">
                                {{ $card['name'] }}
                            </h2>
                        </div>

                        @if($card['is_active'])
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                {{ $card['status_label'] }}
                            </span>
                        @else
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white/90 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                {{ $card['status_label'] }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-2 flex items-center gap-1.5 text-sm font-semibold text-slate-700 dark:text-gray-300">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">{{ $card['block'] }}</span>
                    </div>
                </div>

                {{-- KELOMPOK SOIL SENSOR & WEATHER SENSOR --}}
                <div class="grid grid-cols-1 gap-3 p-3.5 sm:grid-cols-2">
                    {{-- SOIL SENSOR --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="flex items-center gap-1.5 border-b border-emerald-100 bg-emerald-50/90 px-3 py-2 dark:border-emerald-900/50 dark:bg-emerald-950/40">
                            <span class="text-sm" aria-hidden="true">🌿</span>
                            <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-emerald-200">
                                Soil Sensor
                            </span>
                        </div>

                        <div class="divide-y divide-slate-200/70 px-2.5 py-1 dark:divide-gray-700/70">
                            @foreach($card['soil_sensors'] as $param)
                                @php
                                    $badgeClass = $resolveBadgeClass($param['condition'], $param['has_reading']);
                                    $unitText = $param['unit'] !== '' ? ' (' . $param['unit'] . ')' : '';
                                @endphp
                                <div class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <span class="min-w-0 truncate text-slate-600 dark:text-gray-300" title="{{ $param['label'] . $unitText }}">
                                        {{ $param['label'] }}@if($param['unit'] !== '') <span class="text-slate-400">({{ $param['unit'] }})</span>@endif
                                    </span>

                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <span class="font-bold tabular-nums text-slate-900 dark:text-white">
                                            {{ $formatSensorValue($param['value']) }}
                                        </span>
                                        <span class="inline-flex rounded-md border px-1.5 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                            {{ $param['condition'] }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- WEATHER SENSOR --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="flex items-center gap-1.5 border-b border-sky-100 bg-sky-50/90 px-3 py-2 dark:border-sky-900/50 dark:bg-sky-950/40">
                            <span class="text-sm" aria-hidden="true">⛅</span>
                            <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-sky-200">
                                Weather Sensor
                            </span>
                        </div>

                        <div class="divide-y divide-slate-200/70 px-2.5 py-1 dark:divide-gray-700/70">
                            @foreach($card['weather_sensors'] as $param)
                                @php
                                    $badgeClass = $resolveBadgeClass($param['condition'], $param['has_reading']);
                                    $unitText = $param['unit'] !== '' ? ' (' . $param['unit'] . ')' : '';
                                @endphp
                                <div class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <span class="min-w-0 truncate text-slate-600 dark:text-gray-300" title="{{ $param['label'] . $unitText }}">
                                        {{ $param['label'] }}@if($param['unit'] !== '') <span class="text-slate-400">({{ $param['unit'] }})</span>@endif
                                    </span>

                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <span class="font-bold tabular-nums text-slate-900 dark:text-white">
                                            {{ $formatSensorValue($param['value']) }}
                                        </span>
                                        <span class="inline-flex rounded-md border px-1.5 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                            {{ $param['condition'] }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 3 PANEL BAWAH KARTU: ANALISIS, REASONING, REKOMENDASI --}}
                <div class="mt-auto space-y-2.5 px-3.5 pb-3.5">
                    {{-- Analisis Parameter (Biru Muda) --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50/90 p-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-xs font-bold text-white">
                            i
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-sky-200">
                                Analisis Parameter
                            </p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $card['parameter_analysis'] }}
                            </p>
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
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-purple-200">
                                Hasil Reasoning
                            </p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $card['reasoning'] }}
                            </p>
                        </div>
                    </div>

                    {{-- Rekomendasi Petani (Hijau Muda) --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-emerald-100 bg-emerald-50/90 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-emerald-200">
                                Rekomendasi Petani
                            </p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $card['farmer_recommendation'] }}
                            </p>
                        </div>
                    </div>
                </div>

            </section>
        @endforeach
    </div>

    {{-- ========================================================= --}}
    {{-- NON-PORTABLE SENSOR (TEPAT DI BAWAH PORTABLE SENSOR)      --}}
    {{-- ========================================================= --}}
    @if($nonPortableCard)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sky-100 bg-sky-50/85 px-5 py-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/90 text-sky-600 shadow-xs dark:bg-gray-800 dark:text-sky-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                        </svg>
                    </span>
                    <h2 class="text-base font-bold tracking-wide text-slate-900 uppercase dark:text-white">
                        NON-PORTABLE SENSOR
                    </h2>

                    @if($nonPortableCard['is_active'])
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ $nonPortableCard['status_label'] }}
                        </span>
                    @elseif($nonPortableCard['has_node'])
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            {{ $nonPortableCard['status_label'] }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                            {{ $nonPortableCard['status_label'] }}
                        </span>
                    @endif
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-white/90 px-3 py-1 text-xs font-semibold text-slate-700 dark:border-sky-800 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ $nonPortableCard['station_label'] ?? 'Stasiun Tetap' }}@if(!empty($nonPortableCard['location_label']) && strtolower($nonPortableCard['location_label']) !== 'stasiun tetap') &middot; {{ $nonPortableCard['location_label'] }}@endif</span>
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 p-4 lg:grid-cols-2">
                {{-- SOIL SENSOR (NON-PORTABLE) --}}
                <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                    <div class="flex items-center gap-1.5 border-b border-emerald-100 bg-emerald-50/90 px-3.5 py-2 dark:border-emerald-900/50 dark:bg-emerald-950/40">
                        <span class="text-sm" aria-hidden="true">🌿</span>
                        <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-emerald-200">
                            Soil Sensor
                        </span>
                    </div>
                    <div class="grid grid-cols-1 gap-x-4 px-3 py-1 sm:grid-cols-2">
                        @foreach($nonPortableCard['soil_sensors'] as $param)
                            @php
                                $badgeClass = $resolveBadgeClass($param['condition'], $param['has_reading']);
                            @endphp
                            <div class="flex items-center justify-between gap-2 border-b border-slate-200/60 py-2 text-xs last:border-b-0 dark:border-gray-700/60">
                                <span class="min-w-0 truncate text-slate-700 dark:text-gray-300">
                                    {{ $param['label'] }}@if($param['unit'] !== '' && $param['param_key'] === 'moisture') <span class="text-slate-400">({{ $param['unit'] }})</span>@endif
                                </span>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <span class="font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $formatSensorValue($param['value']) }}@if($param['has_reading'] && $param['unit'] !== '') <span class="font-medium text-slate-500 dark:text-gray-400">{{ $param['unit'] }}</span>@endif
                                    </span>
                                    <span class="inline-flex rounded-md border px-1.5 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                        {{ $param['condition'] }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- WEATHER SENSOR (NON-PORTABLE) --}}
                <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-gray-800 dark:bg-gray-800/40">
                    <div class="flex items-center gap-1.5 border-b border-sky-100 bg-sky-50/90 px-3.5 py-2 dark:border-sky-900/50 dark:bg-sky-950/40">
                        <span class="text-sm" aria-hidden="true">⛅</span>
                        <span class="text-xs font-bold tracking-wide text-slate-800 uppercase dark:text-sky-200">
                            Weather Sensor
                        </span>
                    </div>
                    <div class="grid grid-cols-1 gap-x-4 px-3 py-1 sm:grid-cols-2">
                        @foreach($nonPortableCard['weather_sensors'] as $param)
                            @php
                                $badgeClass = $resolveBadgeClass($param['condition'], $param['has_reading']);
                            @endphp
                            <div class="flex items-center justify-between gap-2 border-b border-slate-200/60 py-2 text-xs last:border-b-0 dark:border-gray-700/60">
                                <span class="min-w-0 truncate text-slate-700 dark:text-gray-300">
                                    {{ $param['label'] }}@if($param['unit'] !== '') <span class="text-slate-400">({{ $param['unit'] }})</span>@endif
                                </span>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <span class="font-bold tabular-nums text-slate-900 dark:text-white">
                                        {{ $formatSensorValue($param['value']) }}@if($param['has_reading'] && $param['unit'] !== '') <span class="font-medium text-slate-500 dark:text-gray-400">{{ $param['unit'] }}</span>@endif
                                    </span>
                                    <span class="inline-flex rounded-md border px-1.5 py-0.5 text-[11px] font-semibold leading-tight {{ $badgeClass }}">
                                        {{ $param['condition'] }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 3 PANEL ANALISIS / REASONING / REKOMENDASI UNTUK NON-PORTABLE --}}
            <div class="grid grid-cols-1 gap-3 px-4 pb-4 md:grid-cols-3">
                <div class="flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50/90 p-3 dark:border-sky-900/50 dark:bg-sky-950/30">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-xs font-bold text-white">i</span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-sky-200">Analisis Parameter</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">{{ $nonPortableCard['parameter_analysis'] }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 rounded-xl border border-purple-100 bg-purple-50/90 p-3 dark:border-purple-900/50 dark:bg-purple-950/30">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-purple-600 text-white">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-purple-200">Hasil Reasoning</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">{{ $nonPortableCard['reasoning'] }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-100 bg-emerald-50/90 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-emerald-200">Rekomendasi Petani</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">{{ $nonPortableCard['farmer_recommendation'] }}</p>
                    </div>
                </div>
            </div>
        </section>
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

            @if(!empty($overallReasoning['land_condition']) || !empty($overallReasoning['farmer_recommendation']))
                <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @if(!empty($overallReasoning['land_condition']))
                        <div class="rounded-xl border border-purple-100 bg-purple-50/70 p-3 dark:border-purple-900/50 dark:bg-purple-950/30">
                            <p class="text-xs font-bold text-purple-900 dark:text-purple-200">Kondisi Lahan</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $overallReasoning['land_condition'] }}
                            </p>
                        </div>
                    @endif

                    @if(!empty($overallReasoning['farmer_recommendation']))
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                            <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">Rekomendasi Petani</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-700 dark:text-gray-300">
                                {{ $overallReasoning['farmer_recommendation'] }}
                            </p>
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

</x-app-layout>
