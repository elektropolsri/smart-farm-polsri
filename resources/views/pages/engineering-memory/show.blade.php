<x-app-layout>

<div class="container-fluid space-y-6">

    {{-- Top Header Section with Breadcrumb & Action Buttons --}}
    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white tracking-tight">
                            Detail Case Memory - {{ $case->case_code ?? ('CASE-' . str_pad($case->id, 3, '0', STR_PAD_LEFT)) }}
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold 
                            @if(($case->status ?? 'Berhasil') === 'Berhasil') bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/60
                            @elseif(($case->status ?? '') === 'Dalam Analisis') bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200/60
                            @else bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/60
                            @endif">
                            {{ $case->status ?? 'Berhasil' }}
                        </span>
                    </div>
                    <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Rekomendasi tindakan adaptif berdasarkan kondisi aktual dan pengalaman kasus.
                    </p>
                </div>
            </div>
        </div>

        {{-- Right Controls: Breadcrumb & Actions --}}
        <div class="flex flex-col items-start md:items-end gap-3 shrink-0">
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
                <a href="{{ route('engineering-cases.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                    Engineering Memory
                </a>
                <span class="text-gray-400">&gt;</span>
                <span class="text-gray-700 dark:text-gray-300 font-medium">
                    Detail Case
                </span>
            </nav>

            {{-- Action Buttons --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('engineering-cases.index') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 text-gray-700 dark:text-gray-300 font-medium text-xs shadow-2xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Kembali</span>
                </a>

                <a href="{{ route('engineering-cases.edit', $case->id) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-medium text-xs shadow-2xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                    <span>Edit Case</span>
                </a>

                <form action="{{ route('engineering-cases.destroy', $case->id) }}" method="POST"
                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus case ini?');"
                      class="inline-block">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-500 hover:bg-red-600 text-white font-medium text-xs shadow-2xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- MAIN 2-COLUMN STRUCTURE: IDENTICAL TO ADAPTIVE DETAIL LAYOUT --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        {{-- ── LEFT / MAIN CONTENT (COL 7) ── --}}
        <div class="xl:col-span-7 space-y-5">

            {{-- Active Case Header Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ $case->case_code ?? ('CASE-' . str_pad($case->id, 3, '0', STR_PAD_LEFT)) }}
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold 
                            @if(($case->status ?? 'Berhasil') === 'Berhasil') bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/60
                            @elseif(($case->status ?? '') === 'Dalam Analisis') bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200/60
                            @else bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/60
                            @endif">
                            {{ $case->status ?? 'Berhasil' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Komoditas: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $case->crop ?? '-' }}</span> • Fase: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $case->growth_stage ?? '-' }}</span> • Lokasi: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $case->location ?? 'Greenhouse' }}</span>
                    </p>
                </div>
            </div>

            {{-- 1. Card Ringkasan Rekomendasi & Masalah --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span>Ringkasan Rekomendasi</span>
                </div>
                
                <div class="p-4 rounded-xl bg-blue-50/50 dark:bg-blue-950/20 border border-blue-100/60 dark:border-blue-900/40 text-xs md:text-sm text-gray-700 dark:text-gray-300 leading-relaxed font-medium">
                    {{ $case->problem ?? 'Kondisi lahan terdeteksi memerlukan perhatian.' }}
                    @if($case->recommendation)
                        <p class="mt-2 text-blue-950 dark:text-blue-200 font-normal">
                            {{ $case->recommendation }}
                        </p>
                    @endif
                </div>
            </div>

            {{-- 2. Card Parameter Terkait (Tabel Parameter Persis Format Rekomendasi) --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                    <span>Parameter Terkait</span>
                </div>

                <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-700/60">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50/70 dark:bg-gray-700/30 text-gray-500 font-semibold border-b border-gray-100 dark:border-gray-700/50">
                            <tr>
                                <th class="p-3">Parameter</th>
                                <th class="p-3">Nilai Saat Ini</th>
                                <th class="p-3 text-center">Kondisi</th>
                                <th class="p-3 text-center">Batas Ideal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            @foreach($parameters as $param)
                                <tr class="text-gray-700 dark:text-gray-300 hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                    <td class="p-3 font-medium text-gray-900 dark:text-white">
                                        {{ $param['name'] }}
                                    </td>
                                    <td class="p-3 font-bold text-gray-900 dark:text-white">
                                        {{ $param['value'] }}{{ (!empty($param['unit']) && $param['value'] !== '-') ? ' ' . $param['unit'] : '' }}
                                    </td>
                                    <td class="p-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-semibold 
                                            @if(($param['condition_type'] ?? '') === 'success' || ($param['is_normal'] ?? null) === true) bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/50
                                            @elseif(($param['condition_type'] ?? '') === 'danger' || ($param['is_normal'] ?? null) === false) bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/50
                                            @else bg-gray-100 text-gray-500 dark:bg-gray-700/50 dark:text-gray-400 border border-gray-200/50
                                            @endif">
                                            {{ $param['condition'] }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-center text-gray-500 font-medium whitespace-nowrap">
                                        {{ $param['ideal'] ?? ($param['normal'] ?? '-') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 3. Card Kondisi dan Reasoning --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Kondisi dan Reasoning</span>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/60 divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                    <div class="grid grid-cols-12 p-3 gap-2">
                        <span class="col-span-4 text-gray-500">Hasil Reasoning</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white">{{ $case->problem ?? 'Teridentifikasi anomali pada kondisi fisik dan kimia tanah.' }}</span>
                    </div>
                    <div class="grid grid-cols-12 p-3 gap-2">
                        <span class="col-span-4 text-gray-500">Dasar Rule Base</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white">Jika parameter melebihi rentang wajar maka tindakan korektif diterapkan.</span>
                    </div>
                    <div class="grid grid-cols-12 p-3 gap-2">
                        <span class="col-span-4 text-gray-500">Fase Tanaman</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white">{{ $case->growth_stage ?? 'Vegetatif' }}</span>
                    </div>
                    <div class="grid grid-cols-12 p-3 gap-2">
                        <span class="col-span-4 text-gray-500">Dampak</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white">{{ $case->description ?? 'Menghambat laju pertumbuhan dan produksi tanaman bila tidak ditangani.' }}</span>
                    </div>
                </div>
            </div>

            {{-- 4. Card Tindakan yang Disarankan --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tindakan yang Disarankan & Diterapkan</span>
                </div>

                <div class="p-4 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40 space-y-2 text-xs text-emerald-950 dark:text-emerald-200">
                    <div class="flex items-start gap-2">
                        <span class="font-bold">1.</span>
                        <span class="leading-relaxed font-medium">{{ $case->action ?? 'Lakukan tindakan penanganan sesuai panduan agronomi.' }}</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="font-bold">2.</span>
                        <span class="leading-relaxed font-medium">Pantau kestabilan sensor tanah (moisture, pH, hara) pasca aplikasi.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="font-bold">3.</span>
                        <span class="leading-relaxed font-medium">Hasil tercatat: {{ $case->result ?? 'Kondisi tanaman membaik dan pertumbuhan kembali normal.' }}</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="font-bold">4.</span>
                        <span class="leading-relaxed font-medium">Evaluasi berkelanjutan untuk memperkaya basis memori kasus berikutnya.</span>
                    </div>
                </div>
            </div>

        </div>

        {{-- ── RIGHT COLUMN (COL 5): KASUS SERUPA & DETAIL CASE ── --}}
        <div class="xl:col-span-5 space-y-5">

            {{-- 1. Card Kasus Serupa dari Engineering Memory --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                  d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                        </svg>
                        <span>Kasus Serupa dari Engineering Memory</span>
                    </div>

                    <a href="{{ route('engineering-cases.index') }}" 
                       class="px-2.5 py-1 rounded-lg border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-[11px] font-semibold transition">
                        Semua Kasus
                    </a>
                </div>

                {{-- List Kasus Serupa --}}
                <div class="space-y-3">
                    @foreach($similarCases as $sim)
                        @php
                            $simModel = \App\Models\EngineeringCase::where('case_code', $sim['case_code'])->first();
                        @endphp
                        <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/60 divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                            <div class="grid grid-cols-12 p-2.5 gap-2 bg-gray-50/50 dark:bg-gray-700/30">
                                <span class="col-span-4 text-gray-500">Case Code</span>
                                <div class="col-span-8 flex items-center justify-between">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $sim['case_code'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400">
                                        {{ $sim['similarity'] }}%
                                    </span>
                                </div>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Komoditas</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white">{{ $sim['crop'] }}</span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Kondisi Awal</span>
                                <span class="col-span-8 font-mono text-[11px] text-gray-700 dark:text-gray-300">{{ $sim['main_condition'] }}</span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Status</span>
                                <span class="col-span-8 font-medium text-emerald-600 dark:text-emerald-400">{{ $sim['status'] }}</span>
                            </div>
                            @if($simModel)
                                <div class="p-2 text-right bg-gray-50/30 dark:bg-gray-700/20">
                                    <a href="{{ route('engineering-cases.show', $simModel->id) }}" class="text-blue-600 dark:text-blue-400 hover:underline text-[11px] font-semibold">
                                        Buka Detail Kasus &rarr;
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 2. Card Informasi Tanaman & Foto --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4-4a3 3 0 014 0l4 4m-2-2l1-1a3 3 0 014 0l1 1M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <span>Dokumentasi Kasus</span>
                </div>

                @php
                    $imgSrc = null;
                    if ($case->photo) {
                        $imgSrc = str_starts_with($case->photo, 'http')
                            ? $case->photo
                            : (str_starts_with($case->photo, 'assets/')
                                ? asset($case->photo)
                                : asset('storage/' . $case->photo));
                    } else {
                        $cropLower = strtolower($case->crop ?? '');
                        if (file_exists(public_path('assets/images/crops/' . $cropLower . '.png'))) {
                            $imgSrc = asset('assets/images/crops/' . $cropLower . '.png');
                        }
                    }
                @endphp

                <div class="flex flex-col sm:flex-row gap-4 items-center">
                    <div class="w-28 h-28 rounded-xl overflow-hidden bg-gray-50 dark:bg-gray-700 border border-gray-100 dark:border-gray-700 shrink-0">
                        @if($imgSrc)
                            <img src="{{ $imgSrc }}" alt="Foto {{ $case->crop }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4-4a3 3 0 014 0l4 4m-2-2l1-1a3 3 0 014 0l1 1M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        @endif
                    </div>

                    <div class="flex-1 w-full space-y-1.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-gray-50 dark:border-gray-700/40">
                            <span class="text-gray-500">Komoditas</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $case->crop ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-gray-50 dark:border-gray-700/40">
                            <span class="text-gray-500">Varietas</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $case->variety ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-gray-50 dark:border-gray-700/40">
                            <span class="text-gray-500">Lokasi</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $case->location ?? 'Greenhouse' }}</span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-gray-500">Tanggal Kasus</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $case->case_date ? \Carbon\Carbon::parse($case->case_date)->translatedFormat('d M Y') : '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Card Performa Kasus --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-3">
                <div class="flex items-center gap-2 text-xs md:text-sm font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Evaluasi Performa Case</span>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-1">
                    <div>
                        <span class="text-xs text-gray-500 dark:text-gray-400 block mb-1">Tingkat Keberhasilan</span>
                        <span class="text-xl font-bold text-gray-900 dark:text-white block mb-2">{{ $performance['success_rate'] ?? 90 }}%</span>
                        <div class="w-full bg-gray-100 dark:bg-gray-700 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $performance['success_rate'] ?? 90 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500 dark:text-gray-400 block mb-1">Akurasi Rekomendasi</span>
                        <span class="text-xl font-bold text-gray-900 dark:text-white block mb-2">{{ $performance['accuracy'] ?? 88 }}%</span>
                        <div class="w-full bg-gray-100 dark:bg-gray-700 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-blue-600 h-full rounded-full" style="width: {{ $performance['accuracy'] ?? 88 }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Footer Quick Action --}}
            <div class="flex items-center gap-2 pt-2">
                <a href="{{ route('engineering-cases.index') }}"
                   class="flex-1 py-2.5 px-3 rounded-xl border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-xs font-semibold text-center transition flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Daftar Case Memory</span>
                </a>

                <a href="{{ route('adaptive-recommendation.index') }}"
                   class="flex-1 py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold text-center transition shadow-xs flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Rekomendasi Adaptif</span>
                </a>
            </div>

        </div>

    </div>

</div>

</x-app-layout>