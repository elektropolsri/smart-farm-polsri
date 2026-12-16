<x-app-layout>

@php
    // Persiapan data initial parameter untuk Alpine.js
    $initialParameters = [];
    if ($case->parameters && $case->parameters->isNotEmpty()) {
        foreach ($case->parameters as $p) {
            $initialParameters[] = [
                'parameter' => $p->parameter,
                'operator' => $p->operator,
                'threshold_value' => (float)$p->threshold_value,
                'unit' => $p->unit ?? '%',
            ];
        }
    } else {
        // Default rows yang cocok dengan screenshot jika data parameter belum ada
        $initialParameters = [
            ['parameter' => 'Moisture', 'operator' => '<', 'threshold_value' => 50, 'unit' => '%'],
            ['parameter' => 'pH Tanah', 'operator' => '<', 'threshold_value' => 5.5, 'unit' => 'pH'],
            ['parameter' => 'Nitrogen (N)', 'operator' => '<', 'threshold_value' => 10, 'unit' => 'mg/kg'],
            ['parameter' => 'Potassium (K)', 'operator' => '<', 'threshold_value' => 20, 'unit' => 'mg/kg'],
        ];
    }

    // Gambar saat ini
    $currentImgSrc = null;
    if ($case->photo) {
        $currentImgSrc = str_starts_with($case->photo, 'http')
            ? $case->photo
            : (str_starts_with($case->photo, 'assets/')
                ? asset($case->photo)
                : asset('storage/' . $case->photo));
    } else {
        $cropLower = strtolower($case->crop ?? 'padi');
        if (file_exists(public_path('assets/images/crops/' . $cropLower . '.png'))) {
            $currentImgSrc = asset('assets/images/crops/' . $cropLower . '.png');
        } elseif (file_exists(public_path('assets/images/crops/padi.png'))) {
            $currentImgSrc = asset('assets/images/crops/padi.png');
        }
    }

    $lastUpdated = $case->updated_at ? $case->updated_at->translatedFormat('d M Y, H:i') : date('d M Y, H:i');
@endphp

<div
    class="container-fluid space-y-6"
    x-data="{
        photoPreview: '{{ $currentImgSrc }}',
        parameters: {{ json_encode($initialParameters) }},
        unitMap: {
            'Moisture': '%',
            'pH Tanah': 'pH',
            'EC': 'dS/m',
            'Nitrogen (N)': 'mg/kg',
            'Phosphorus (P)': 'mg/kg',
            'Potassium (K)': 'mg/kg',
            'Suhu Tanah': '°C',
            'Salinity': 'dS/m',
            'Suhu Udara': '°C',
            'Kelembapan': '%',
            'Kelembapan Udara': '%',
            'Cumulative Rainfall': 'mm',
            'Atmospheric Pressure': 'hPa',
            'Illumination': 'lux',
            'Total Radiation': 'W/m²',
            'Wind Speed': 'm/s',
            'Average Wind Speed': 'm/s'
        },
        addParameter() {
            this.parameters.push({
                parameter: 'Moisture',
                operator: '<',
                threshold_value: '',
                unit: '%'
            });
        },
        removeParameter(index) {
            this.parameters.splice(index, 1);
        },
        onParamChange(index) {
            let pName = this.parameters[index].parameter;
            this.parameters[index].unit = this.unitMap[pName] || '%';
        },
        previewFile(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (event) => {
                    this.photoPreview = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        }
    }"
>

    {{-- Breadcrumb Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <h1 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white tracking-tight">
                    Engineering Memory
                </h1>
            </div>
            <nav class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 mt-1 pl-10.5">
                <a href="{{ route('dashboard.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400">Beranda</a>
                <span class="text-gray-400">&gt;</span>
                <a href="{{ route('engineering-cases.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400">Engineering Memory</a>
                <span class="text-gray-400">&gt;</span>
                <span class="text-gray-700 dark:text-gray-300 font-medium">Edit Case</span>
            </nav>
        </div>
    </div>

    {{-- Page Header Section --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-1">
        <div class="flex items-center gap-3">
            {{-- Tombol Kembali --}}
            <a
                href="{{ route('engineering-cases.show', $case->id) }}"
                class="w-10 h-10 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-center text-blue-600 dark:text-blue-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition shadow-2xs shrink-0"
                title="Kembali"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
            </a>

            {{-- Icon Box --}}
            <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-100 dark:border-blue-800/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
            </div>

            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white tracking-tight">
                    Edit Engineering Case
                </h2>
                <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    Ubah data kasus dan parameter kondisi awal sesuai dengan pengalaman terbaru.
                </p>
            </div>
        </div>

        {{-- Info Box: Case Code & Last Updated --}}
        <div class="flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-blue-50/70 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-800/60 shrink-0">
            <div class="w-8 h-8 rounded-xl bg-blue-600 flex items-center justify-center text-white shrink-0 shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <span class="text-xs font-bold text-blue-600 dark:text-blue-400 block leading-tight">
                    Case Code: {{ $case->case_code ?? ('CASE-' . str_pad($case->id, 3, '0', STR_PAD_LEFT)) }}
                </span>
                <span class="text-[11px] text-gray-500 dark:text-gray-400 block mt-0.5">
                    Terakhir diperbarui: {{ $lastUpdated }}
                </span>
            </div>
        </div>
    </div>

    {{-- Error Flash Alert --}}
    @if (isset($errors) && $errors->any())
        <div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800/60 text-red-700 dark:text-red-300 text-sm shadow-xs">
            <div class="font-semibold mb-1">Terdapat kesalahan pada formulir:</div>
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Edit --}}
    <form
        action="{{ route('engineering-cases.update', $case->id) }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-6"
    >
        @csrf
        @method('PUT')

        {{-- Hidden input for case_code & parameters presence --}}
        <input type="hidden" name="case_code" value="{{ $case->case_code }}">
        <input type="hidden" name="parameters_present" value="1">

        {{-- Main 2-Column Grid Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- ========================================================= --}}
            {{-- KOLOM KIRI (Informasi Kasus, Kondisi Awal Parameter, Kondisi Kasus, Tindakan & Hasil) --}}
            {{-- ========================================================= --}}
            <div class="lg:col-span-8 space-y-6">

                {{-- 1. Card Informasi Kasus --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm md:text-base font-bold text-gray-900 dark:text-white">
                            Informasi Kasus
                        </h3>
                    </div>

                    <div class="space-y-4">
                        {{-- Row 1: Komoditas, Varietas, Tanggal --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Komoditas <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="crop"
                                    value="{{ old('crop', $case->crop ?? 'Padi') }}"
                                    required
                                    placeholder="Contoh: Padi"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Varietas
                                </label>
                                <input
                                    type="text"
                                    name="variety"
                                    value="{{ old('variety', $case->variety ?? 'Ciherang') }}"
                                    placeholder="Contoh: Ciherang"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Tanggal <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        type="date"
                                        name="case_date"
                                        value="{{ old('case_date', $case->case_date ? \Carbon\Carbon::parse($case->case_date)->format('Y-m-d') : date('Y-m-d')) }}"
                                        required
                                        class="w-full pl-3.5 pr-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                    >
                                </div>
                            </div>
                        </div>

                        {{-- Row 2: Fase Tanaman, Lokasi --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Fase Tanaman <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <select
                                        name="growth_stage"
                                        required
                                        class="w-full appearance-none px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 cursor-pointer pr-10"
                                    >
                                        <option value="Vegetatif" {{ old('growth_stage', $case->growth_stage) == 'Vegetatif' ? 'selected' : '' }}>Vegetatif</option>
                                        <option value="Generatif" {{ old('growth_stage', $case->growth_stage) == 'Generatif' ? 'selected' : '' }}>Generatif</option>
                                        <option value="Pembibitan" {{ old('growth_stage', $case->growth_stage) == 'Pembibitan' ? 'selected' : '' }}>Pembibitan</option>
                                        <option value="Pematangan" {{ old('growth_stage', $case->growth_stage) == 'Pematangan' ? 'selected' : '' }}>Pematangan</option>
                                    </select>
                                    <svg class="w-4 h-4 text-gray-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Lokasi
                                </label>
                                <input
                                    type="text"
                                    name="location"
                                    value="{{ old('location', $case->location ?? 'Blok A') }}"
                                    placeholder="Contoh: Blok A"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                                >
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Card Kondisi Awal (Parameter) --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center justify-between gap-4 mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm md:text-base font-bold text-gray-900 dark:text-white">
                                    Kondisi Awal (Parameter)
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Masukkan parameter kondisi awal yang menjadi bagian dari kasus.
                                </p>
                            </div>
                        </div>

                        {{-- Tombol Tambah Parameter --}}
                        <button
                            type="button"
                            @click="addParameter()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs shadow-2xs transition active:scale-95 cursor-pointer shrink-0"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Tambah Parameter
                        </button>
                    </div>

                    {{-- Table Parameter --}}
                    <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-700/60">
                        <table class="w-full text-left border-collapse text-xs md:text-sm">
                            <thead>
                                <tr class="bg-gray-50/70 dark:bg-gray-700/40 border-b border-gray-100 dark:border-gray-700/60 text-gray-600 dark:text-gray-300 font-semibold text-[11px] uppercase tracking-wider">
                                    <th class="px-4 py-3 text-center w-12">No</th>
                                    <th class="px-4 py-3 min-w-[170px]">Parameter</th>
                                    <th class="px-4 py-3 text-center min-w-[90px]">Operator</th>
                                    <th class="px-4 py-3 min-w-[120px]">Nilai</th>
                                    <th class="px-4 py-3 min-w-[100px]">Satuan</th>
                                    <th class="px-4 py-3 text-center w-14">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                <template x-for="(row, index) in parameters" :key="index">
                                    <tr class="hover:bg-blue-50/20 dark:hover:bg-gray-700/20 transition-colors">
                                        {{-- No --}}
                                        <td class="px-4 py-3 text-center text-gray-500 font-medium" x-text="index + 1"></td>

                                        {{-- Parameter Select --}}
                                        <td class="px-4 py-3">
                                            <div class="relative">
                                                <select
                                                    :name="'parameters[' + index + '][parameter]'"
                                                    x-model="row.parameter"
                                                    @change="onParamChange(index)"
                                                    class="w-full appearance-none px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 pr-8 cursor-pointer"
                                                >
                                                    <option value="Moisture">Moisture</option>
                                                    <option value="pH Tanah">pH Tanah</option>
                                                    <option value="EC">EC</option>
                                                    <option value="Nitrogen (N)">Nitrogen (N)</option>
                                                    <option value="Phosphorus (P)">Phosphorus (P)</option>
                                                    <option value="Potassium (K)">Potassium (K)</option>
                                                    <option value="Suhu Tanah">Suhu Tanah</option>
                                                    <option value="Salinity">Salinity</option>
                                                    <option value="Suhu Udara">Suhu Udara</option>
                                                    <option value="Kelembapan">Kelembapan</option>
                                                    <option value="Kelembapan Udara">Kelembapan Udara</option>
                                                    <option value="Cumulative Rainfall">Cumulative Rainfall</option>
                                                    <option value="Atmospheric Pressure">Atmospheric Pressure</option>
                                                    <option value="Illumination">Illumination</option>
                                                    <option value="Total Radiation">Total Radiation</option>
                                                    <option value="Wind Speed">Wind Speed</option>
                                                    <option value="Average Wind Speed">Average Wind Speed</option>
                                                </select>
                                                <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                </svg>
                                            </div>
                                        </td>

                                        {{-- Operator Select --}}
                                        <td class="px-4 py-3">
                                            <div class="relative">
                                                <select
                                                    :name="'parameters[' + index + '][operator]'"
                                                    x-model="row.operator"
                                                    class="w-full appearance-none px-3 py-2 text-center rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 cursor-pointer pr-7"
                                                >
                                                    <option value="<">&lt;</option>
                                                    <option value=">">&gt;</option>
                                                    <option value="=">=</option>
                                                    <option value="<=">&le;</option>
                                                    <option value=">=">&ge;</option>
                                                </select>
                                                <svg class="w-3 h-3 text-gray-400 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                </svg>
                                            </div>
                                        </td>

                                        {{-- Nilai Input --}}
                                        <td class="px-4 py-3">
                                            <input
                                                type="number"
                                                step="any"
                                                :name="'parameters[' + index + '][threshold_value]'"
                                                x-model="row.threshold_value"
                                                placeholder="Nilai"
                                                required
                                                class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                                            >
                                        </td>

                                        {{-- Satuan Input --}}
                                        <td class="px-4 py-3">
                                            <input
                                                type="text"
                                                :name="'parameters[' + index + '][unit]'"
                                                x-model="row.unit"
                                                placeholder="Satuan"
                                                class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-700 dark:text-gray-300 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                            >
                                        </td>

                                        {{-- Aksi Delete --}}
                                        <td class="px-4 py-3 text-center">
                                            <button
                                                type="button"
                                                @click="removeParameter(index)"
                                                class="p-1.5 text-red-500 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-950/40 rounded-lg transition cursor-pointer"
                                                title="Hapus baris"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 3. Card Kondisi Kasus --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm md:text-base font-bold text-gray-900 dark:text-white">
                            Kondisi Kasus
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Masalah <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="problem"
                                value="{{ old('problem', $case->problem ?? 'Pertumbuhan terhambat') }}"
                                required
                                placeholder="Contoh: Pertumbuhan terhambat"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Deskripsi Kondisi
                            </label>
                            <textarea
                                name="description"
                                rows="3"
                                placeholder="Masukkan detail kondisi tanaman di lapangan..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed"
                            >{{ old('description', $case->description ?? 'Pertumbuhan tanaman padi terhambat dengan daun menguning pada fase vegetatif. Kondisi tanah terlihat kering dan unsur hara rendah berdasarkan hasil pengukuran.') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- 4. Card Tindakan dan Hasil --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm md:text-base font-bold text-gray-900 dark:text-white">
                            Tindakan dan Hasil
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Tindakan <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                name="action"
                                rows="3"
                                required
                                placeholder="Masukkan tindakan pemulihan yang dilakukan..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed"
                            >{{ old('action', $case->action ?? 'Irigasi sesuai kebutuhan dan pemupukan NPK dengan dosis 50 kg/ha.') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Hasil <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                name="result"
                                rows="3"
                                required
                                placeholder="Masukkan hasil yang didapat setelah penanganan..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed"
                            >{{ old('result', $case->result ?? 'Pertumbuhan tanaman mulai membaik setelah 2 minggu. Daun kembali hijau dan tanaman lebih segar.') }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ========================================================= --}}
            {{-- KOLOM KANAN (Foto Kasus, Status dan Evaluasi, Tombol Submit) --}}
            {{-- ========================================================= --}}
            <div class="lg:col-span-4 space-y-6">

                {{-- 1. Card Foto Kasus --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm md:text-base font-bold text-gray-900 dark:text-white">
                            Foto Kasus
                        </h3>
                    </div>

                    {{-- Image Preview Container --}}
                    <div class="w-full aspect-4/3 rounded-2xl overflow-hidden bg-gray-50 dark:bg-gray-700/50 border border-gray-100 dark:border-gray-700 mb-4 flex items-center justify-center relative group">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" alt="Foto Kasus" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!photoPreview">
                            <div class="text-center p-6 text-gray-400">
                                <svg class="w-12 h-12 mx-auto mb-2 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4-4a3 3 0 014 0l4 4m-2-2l1-1a3 3 0 014 0l1 1M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                                <span class="text-xs">Belum ada foto</span>
                            </div>
                        </template>
                    </div>

                    {{-- Upload Input & Button --}}
                    <div>
                        <input
                            type="file"
                            name="photo"
                            id="photoInput"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="previewFile($event)"
                        >
                        <label
                            for="photoInput"
                            class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl border border-blue-200 dark:border-blue-800 text-blue-600 dark:text-blue-400 bg-white dark:bg-gray-800 hover:bg-blue-50 dark:hover:bg-blue-950/30 font-medium text-xs md:text-sm transition cursor-pointer shadow-2xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                            </svg>
                            Pilih Foto Baru
                        </label>
                        <p class="text-[11px] text-gray-400 text-center mt-2">
                            Format: JPG, PNG (Maks. 2MB)
                        </p>
                    </div>
                </div>

                {{-- 2. Card Status dan Evaluasi --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 p-5 shadow-xs space-y-4">
                    <div class="flex items-center gap-2.5 mb-1">
                        <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm md:text-base font-bold text-gray-900 dark:text-white">
                            Status dan Evaluasi
                        </h3>
                    </div>

                    {{-- Status Dropdown --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <select
                                name="status"
                                required
                                class="w-full appearance-none px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 cursor-pointer pr-10"
                            >
                                <option value="Berhasil" {{ old('status', $case->status) == 'Berhasil' ? 'selected' : '' }}>
                                    🟢 Berhasil
                                </option>
                                <option value="Dalam Analisis" {{ old('status', $case->status) == 'Dalam Analisis' ? 'selected' : '' }}>
                                    🟡 Dalam Analisis
                                </option>
                                <option value="Gagal" {{ old('status', $case->status) == 'Gagal' ? 'selected' : '' }}>
                                    🔴 Gagal
                                </option>
                            </select>
                            <svg class="w-4 h-4 text-gray-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>

                    {{-- Kemiripan Input Group --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Kemiripan
                        </label>
                        <div class="relative flex rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden focus-within:ring-2 focus-within:ring-blue-500/20 focus-within:border-blue-500">
                            <input
                                type="number"
                                name="performance"
                                min="0"
                                max="100"
                                value="{{ old('performance', $case->performance ? (int)$case->performance : 92) }}"
                                placeholder="92"
                                class="flex-1 px-3.5 py-2.5 text-sm bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none"
                            >
                            <span class="px-3.5 py-2.5 bg-gray-50 dark:bg-gray-700/60 text-gray-500 dark:text-gray-400 border-l border-gray-200 dark:border-gray-700 text-xs font-semibold flex items-center justify-center">
                                %
                            </span>
                        </div>
                    </div>

                    {{-- Catatan Evaluasi --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Catatan Evaluasi
                        </label>
                        <textarea
                            name="recommendation"
                            rows="3"
                            placeholder="Catatan hasil penanganan..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs md:text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 leading-relaxed"
                        >{{ old('recommendation', $case->recommendation ?? 'Tindakan efektif dan tanaman menunjukkan perbaikan yang signifikan.') }}</textarea>
                    </div>
                </div>

                {{-- Action Submit Buttons --}}
                <div class="flex items-center gap-3 pt-2">
                    {{-- Batal --}}
                    <a
                        href="{{ route('engineering-cases.show', $case->id) }}"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium text-xs md:text-sm shadow-2xs transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Batal
                    </a>

                    {{-- Simpan Perubahan --}}
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-medium text-xs md:text-sm shadow-sm transition active:scale-95 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                        Simpan Perubahan
                    </button>
                </div>

            </div>

        </div>

    </form>

</div>

</x-app-layout>