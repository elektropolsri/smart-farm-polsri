<x-app-layout>

<div class="container-fluid space-y-6" x-data="{ 
    activeTab: 'all',
    showDetail: true,
    appliedToast: false,
    recommendationsList: {{ json_encode($recommendations) }},
    selectedRec: {{ json_encode($recommendations[0]) }},
    selectDetail(rec) {
        this.selectedRec = rec;
        this.showDetail = true;
    },
    applyAction() {
        this.appliedToast = true;
        setTimeout(() => { this.appliedToast = false; }, 3500);
    }
}">

    {{-- Notification Toast --}}
    <div x-show="appliedToast" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-5 right-5 z-50 flex items-center gap-3 p-4 rounded-xl bg-emerald-600 text-white shadow-lg text-xs font-semibold"
         style="display: none;">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <span>Tindakan rekomendasi berhasil diterapkan pada lahan!</span>
    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- MAIN FLEX LAYOUT: DASHBOARD (LEFT) + DETAIL PANEL (RIGHT)    --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-col xl:flex-row items-start gap-6">

        {{-- ── LEFT CONTENT AREA ── --}}
        <div class="flex-1 min-w-0 space-y-6 w-full">

            {{-- Top Header Section --}}
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white tracking-tight">
                        Adaptive Recommendation System
                    </h1>
                    <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                        Rekomendasi tindakan adaptif berdasarkan hasil reasoning, pengalaman kasus, dan kondisi aktual.
                    </p>
                </div>
            </div>

            {{-- ── TOP 2 CARDS: KONDISI AKTUAL & INFORMASI DARI PETANI ── --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                {{-- Card 1: Kondisi Aktual (Sensor) --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">
                                Kondisi Aktual (Sensor)
                            </h2>
                            <p class="text-xs text-gray-400 dark:text-gray-500">
                                Data sensor terbaru dari MQTT ({{ $sensorUpdatedAt }})
                            </p>
                        </div>
                    </div>

                    {{-- 8 Sensor Tiles Grid --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach($sensorTiles as $tile)
                            <div class="p-2.5 rounded-xl bg-gray-50/80 dark:bg-gray-700/30 border border-gray-100 dark:border-gray-700/50">
                                <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400 text-xs">
                                    @if($tile['icon'] === 'water')
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                            </svg>
                                        </span>
                                    @elseif($tile['icon'] === 'flask')
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                            </svg>
                                        </span>
                                    @elseif($tile['icon'] === 'lightning')
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                        </span>
                                    @elseif($tile['icon'] === 'leaf')
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                                            </svg>
                                        </span>
                                    @elseif($tile['icon'] === 'sprout')
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                            </svg>
                                        </span>
                                    @elseif($tile['icon'] === 'thermometer')
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2z" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="{{ $tile['icon_color'] }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                        </span>
                                    @endif
                                    <span class="font-medium truncate text-[11px]">{{ $tile['name'] }}</span>
                                </div>

                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="font-bold text-gray-900 dark:text-white text-xs">
                                        {{ $tile['display'] }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold 
                                        @if($tile['condition_type'] === 'danger') bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/50
                                        @elseif($tile['condition_type'] === 'warning') bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200/50
                                        @elseif($tile['condition_type'] === 'success') bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/50
                                        @else bg-gray-100 text-gray-500 dark:bg-gray-700/50 dark:text-gray-400 border border-gray-200/50
                                        @endif">
                                        {{ $tile['condition'] }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Card 2: Informasi dari Petani --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">
                                Informasi dari Petani
                            </h2>
                            <p class="text-xs text-gray-400 dark:text-gray-500">
                                Data petani terakhir yang digunakan
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Jenis Tanaman</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['crop'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Varietas</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['variety'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Fase Tanaman</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['growth_stage'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Umur Tanaman</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['age'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Luas Lahan</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['area'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Lokasi</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['location'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Aktivitas Terakhir</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['last_activity'] }}</span>
                        </div>
                        <div class="grid grid-cols-12 gap-1 py-0.5">
                            <span class="col-span-5 text-gray-500 dark:text-gray-400">Tanggal Input</span>
                            <span class="col-span-7 font-semibold text-gray-900 dark:text-white">: {{ $farmerInfo['input_date'] }}</span>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ── MIDDLE SECTION: REKOMENDASI ADAPTIF ── --}}
            <div class="space-y-4">

                <div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base md:text-lg font-bold text-gray-900 dark:text-white">
                                Rekomendasi Adaptif
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Rekomendasi disusun berdasarkan hasil reasoning, kasus serupa dari Engineering Memory, dan kondisi aktual lahan.
                            </p>
                        </div>
                    </div>

                    {{-- Filter Tabs --}}
                    <div class="flex flex-wrap items-center gap-2 mt-4">
                        <button 
                            @click="activeTab = 'all'"
                            :class="activeTab === 'all' 
                                ? 'bg-blue-600 text-white font-semibold shadow-xs' 
                                : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50'"
                            class="px-4 py-2 rounded-xl text-xs font-medium transition-all">
                            Semua Rekomendasi
                        </button>

                        <button 
                            @click="activeTab = 'Penyiraman'"
                            :class="activeTab === 'Penyiraman' 
                                ? 'bg-blue-600 text-white font-semibold shadow-xs' 
                                : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50'"
                            class="px-4 py-2 rounded-xl text-xs font-medium transition-all">
                            Penyiraman
                        </button>

                        <button 
                            @click="activeTab = 'Pemupukan'"
                            :class="activeTab === 'Pemupukan' 
                                ? 'bg-blue-600 text-white font-semibold shadow-xs' 
                                : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50'"
                            class="px-4 py-2 rounded-xl text-xs font-medium transition-all">
                            Pemupukan
                        </button>

                        <button 
                            @click="activeTab = 'Perawatan Tanaman'"
                            :class="activeTab === 'Perawatan Tanaman' 
                                ? 'bg-blue-600 text-white font-semibold shadow-xs' 
                                : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50'"
                            class="px-4 py-2 rounded-xl text-xs font-medium transition-all">
                            Perawatan Tanaman
                        </button>

                        <button 
                            @click="activeTab = 'Panen'"
                            :class="activeTab === 'Panen' 
                                ? 'bg-blue-600 text-white font-semibold shadow-xs' 
                                : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50'"
                            class="px-4 py-2 rounded-xl text-xs font-medium transition-all">
                            Panen
                        </button>
                    </div>
                </div>

                {{-- 4 Recommendation Cards Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($recommendations as $rec)
                        <div 
                            x-show="activeTab === 'all' || activeTab === '{{ $rec['category'] }}'"
                            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow">
                            
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        @if($rec['icon'] === 'water')
                                            <span class="text-blue-500">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                                </svg>
                                            </span>
                                        @elseif($rec['icon'] === 'leaf')
                                            <span class="text-emerald-500">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                                                </svg>
                                            </span>
                                        @else
                                            <span class="text-lime-600">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                                </svg>
                                            </span>
                                        @endif
                                        <h3 class="font-bold text-gray-900 dark:text-white text-sm">
                                            {{ $rec['title'] }}
                                        </h3>
                                    </div>

                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold 
                                        @if($rec['priority_type'] === 'danger') bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/60
                                        @else bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200/60
                                        @endif">
                                        {{ $rec['priority'] }}
                                    </span>
                                </div>

                                <p class="text-xs text-gray-600 dark:text-gray-300 mt-2.5 leading-relaxed min-h-[48px]">
                                    {{ $rec['description'] }}
                                </p>

                                <div class="mt-3 p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-100 dark:border-blue-900/40 flex items-center gap-2.5">
                                    <span class="text-blue-500 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-[10px] text-gray-400 uppercase font-medium">
                                            {{ $rec['param_label'] }}
                                        </p>
                                        <p class="text-xs font-bold text-gray-900 dark:text-white">
                                            {{ $rec['param_value'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <button 
                                    type="button"
                                    @click="selectDetail({{ json_encode($rec) }})"
                                    :class="selectedRec?.id === {{ $rec['id'] }} && showDetail ? 'bg-blue-700 ring-2 ring-blue-400' : 'bg-blue-600 hover:bg-blue-700'"
                                    class="w-full py-2.5 px-4 rounded-xl text-white text-xs font-semibold shadow-xs transition text-center">
                                    Lihat Detail
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

            </div>

            {{-- ── BOTTOM SECTION: KASUS SERUPA DARI ENGINEERING MEMORY ── --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-4">

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">
                                Kasus Serupa dari Engineering Memory
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Kasus dengan kondisi yang mirip dengan kondisi saat ini yang digunakan sebagai dasar rekomendasi.
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('engineering-cases.index') }}" 
                       class="inline-flex items-center justify-center px-4 py-2 rounded-xl border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-xs font-semibold transition shrink-0">
                        Lihat Semua Kasus
                    </a>
                </div>

                {{-- Table with Kondisi Awal Utama --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                        <thead class="text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700/60">
                            <tr>
                                <th class="py-3 px-3 font-semibold">No</th>
                                <th class="py-3 px-3 font-semibold">Case Code</th>
                                <th class="py-3 px-3 font-semibold">Komoditas</th>
                                <th class="py-3 px-3 font-semibold">Fase Tanaman</th>
                                <th class="py-3 px-3 font-semibold">Kondisi Awal Utama</th>
                                <th class="py-3 px-3 font-semibold">Tindakan</th>
                                <th class="py-3 px-3 font-semibold">Hasil</th>
                                <th class="py-3 px-3 font-semibold text-center">Kemiripan</th>
                                <th class="py-3 px-3 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            @forelse($similarCases as $case)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                    <td class="py-3.5 px-3 font-medium text-gray-900 dark:text-white">
                                        {{ $case['no'] }}
                                    </td>
                                    <td class="py-3.5 px-3 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                                        {{ $case['case_code'] }}
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        {{ $case['crop'] }}
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        {{ $case['growth_stage'] }}
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap text-gray-500 font-mono text-[11px]">
                                        {{ $case['initial_condition'] }}
                                    </td>
                                    <td class="py-3.5 px-3">
                                        {{ $case['action'] }}
                                    </td>
                                    <td class="py-3.5 px-3">
                                        {{ $case['result'] }}
                                    </td>
                                    <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400">
                                            {{ $case['similarity'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                        @if(!empty($case['id']))
                                            <a href="{{ route('engineering-cases.show', $case['id']) }}" 
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 transition-colors"
                                               title="Lihat Detail Kasus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                        @else
                                            <a href="{{ route('engineering-cases.index') }}" 
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 transition-colors"
                                               title="Lihat Kasus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                        Belum ada kasus pembanding di Engineering Memory.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>

        </div>

        {{-- ── RIGHT PANEL: DETAIL REKOMENDASI DRAWER / SIDEBAR ── --}}
        <div x-show="showDetail" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-x-8"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-x-0"
             x-transition:leave-end="opacity-0 translate-x-8"
             class="w-full xl:w-[420px] 2xl:w-[460px] shrink-0 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-4 xl:sticky xl:top-6"
             style="display: none;">

            {{-- 1. Panel Header --}}
            <div class="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-gray-700/50">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">
                    Detail Rekomendasi
                </h2>
                <button 
                    type="button"
                    @click="showDetail = false"
                    class="p-1 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                    title="Tutup Panel">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- 2. Active Card Highlight --}}
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white truncate" x-text="selectedRec?.title"></h3>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold shrink-0"
                              :class="selectedRec?.priority_type === 'danger' 
                                  ? 'bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/60' 
                                  : 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200/60'"
                              x-text="selectedRec?.priority">
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-snug" x-text="selectedRec?.subtitle"></p>
                </div>
            </div>

            {{-- 3. Ringkasan Rekomendasi --}}
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span>Ringkasan Rekomendasi</span>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed p-3 rounded-xl bg-blue-50/50 dark:bg-blue-950/20 border border-blue-100/60 dark:border-blue-900/40"
                   x-text="selectedRec?.summary"></p>
            </div>

            {{-- 4. Parameter Terkait Table --}}
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                    <span>Parameter Terkait</span>
                </div>
                <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/60">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50/70 dark:bg-gray-700/30 text-gray-500 font-semibold border-b border-gray-100 dark:border-gray-700/50">
                            <tr>
                                <th class="p-2.5">Parameter</th>
                                <th class="p-2.5">Nilai Saat Ini</th>
                                <th class="p-2.5">Kondisi</th>
                                <th class="p-2.5">Batas Ideal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            <template x-for="(param, idx) in (selectedRec?.parameters || [])" :key="idx">
                                <tr class="text-gray-700 dark:text-gray-300">
                                    <td class="p-2.5 font-medium" x-text="param.name"></td>
                                    <td class="p-2.5 font-bold" x-text="param.value"></td>
                                    <td class="p-2.5">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold"
                                              :class="param.condition_type === 'danger' 
                                                  ? 'bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/50' 
                                                  : (param.condition_type === 'success' 
                                                      ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/50' 
                                                      : 'bg-gray-100 text-gray-500 border border-gray-200/50')"
                                              x-text="param.condition">
                                        </span>
                                    </td>
                                    <td class="p-2.5 text-gray-500 font-medium" x-text="param.ideal"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 5. Kondisi dan Reasoning --}}
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Kondisi dan Reasoning</span>
                </div>
                <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/60 divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Hasil Reasoning</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.reasoning?.hasil"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Dasar Rule Base</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.reasoning?.rule"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Fase Tanaman</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.reasoning?.fase"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Dampak</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.reasoning?.dampak"></span>
                    </div>
                </div>
            </div>

            {{-- 6. Kasus Serupa dari Engineering Memory Box --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                  d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                        </svg>
                        <span>Kasus Serupa dari Engineering Memory</span>
                    </div>

                    <a :href="selectedRec?.similar_case?.case_id ? '/engineering-memory/cases/' + selectedRec.similar_case.case_id : '/engineering-memory/cases'"
                       class="px-2.5 py-1 rounded-lg border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-[11px] font-semibold transition">
                        Lihat Detail Kasus
                    </a>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/60 divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Case Code</span>
                        <span class="col-span-8 font-semibold text-gray-900 dark:text-white" x-text="selectedRec?.similar_case?.code"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Komoditas</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.similar_case?.crop"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Kemiripan</span>
                        <div class="col-span-8">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400"
                                  x-text="selectedRec?.similar_case?.similarity"></span>
                        </div>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Kondisi Awal</span>
                        <span class="col-span-8 font-mono text-[11px] text-gray-700 dark:text-gray-300" x-text="selectedRec?.similar_case?.initial_condition"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Tindakan</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.similar_case?.action"></span>
                    </div>
                    <div class="grid grid-cols-12 p-2.5 gap-2">
                        <span class="col-span-4 text-gray-500">Hasil</span>
                        <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="selectedRec?.similar_case?.result"></span>
                    </div>
                </div>
            </div>

            {{-- 7. Tindakan yang Disarankan --}}
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tindakan yang Disarankan</span>
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40 space-y-1.5 text-xs text-emerald-950 dark:text-emerald-200">
                    <template x-for="(action, idx) in (selectedRec?.actions || [])" :key="idx">
                        <div class="flex items-start gap-1.5">
                            <span class="font-bold" x-text="(idx + 1) + '.'"></span>
                            <span class="leading-relaxed font-medium" x-text="action"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- 8. Footer Buttons --}}
            <div class="flex items-center gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                <a :href="selectedRec?.similar_case?.case_id ? '/engineering-memory/cases/' + selectedRec.similar_case.case_id : '/engineering-memory/cases'"
                   class="flex-1 py-2.5 px-3 rounded-xl border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-xs font-semibold text-center transition flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Lihat Case Serupa</span>
                </a>

                <button 
                    type="button"
                    @click="applyAction()"
                    class="flex-1 py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold text-center transition shadow-xs flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Terapkan Tindakan</span>
                </button>
            </div>

        </div>

    </div>

</div>

</x-app-layout>
