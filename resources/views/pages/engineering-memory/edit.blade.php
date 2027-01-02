<x-app-layout>

@php
    $fmtDec = fn ($v, $decimals = 2) => $v !== null && $v !== ''
        ? rtrim(rtrim(number_format((float) $v, $decimals, ',', '.'), '0'), ',')
        : null;

    $initialRows = [];
    if (is_array(old('parameters'))) {
        foreach (old('parameters') as $p) {
            $initialRows[] = [
                'id' => $p['id'] ?? null,
                'device_id' => $p['device_id'] ?? '',
                'parameter' => $p['parameter'] ?? '',
                'actual_display' => $p['actual_display'] ?? 'Data tidak tersedia',
                'unit' => $p['unit'] ?? '-',
            ];
        }
    } elseif ($case->parameters->isNotEmpty()) {
        foreach ($case->parameters as $p) {
            $initialRows[] = [
                'id' => $p->id,
                'device_id' => $p->device_id ? (string) $p->device_id : '',
                'parameter' => $p->parameter ?? ($p->device_name ?? '-'),
                'actual_display' => $p->actual_value !== null && $p->actual_value !== ''
                    ? $fmtDec($p->actual_value)
                    : 'Data tidak tersedia',
                'unit' => $p->unit ?: '-',
            ];
        }
    } else {
        $initialRows[] = [
            'id' => null,
            'device_id' => '',
            'parameter' => '',
            'actual_display' => 'Data tidak tersedia',
            'unit' => '-',
        ];
    }

    $currentPhoto = null;
    if (!empty($case->photo)) {
        $currentPhoto = str_starts_with($case->photo, 'http')
            ? $case->photo
            : (str_starts_with($case->photo, 'assets/') ? asset($case->photo) : asset('storage/' . $case->photo));
    }

    $sourceLabel = $case->sensor_source_name ?: ($case->node?->name ?? 'Data tidak tersedia');
    $syncedLabel = $case->sensor_synced_at
        ? \Carbon\Carbon::parse($case->sensor_synced_at)->translatedFormat('d M Y, H:i') . ' WIB'
        : 'Data tidak tersedia';
@endphp

<div class="space-y-5" x-data="{
    problemText: {{ json_encode((string) old('problem', $case->problem ?? '')) }},
    photoPreview: {{ json_encode($currentPhoto) }},
    isDragging: false,
    handleFile(file) {
        if (!file) return;
        this.photoPreview = URL.createObjectURL(file);
    },
    previewPhoto(e) {
        this.handleFile(e.target.files[0]);
    },
    handleDrop(e) {
        this.isDragging = false;
        const file = e.dataTransfer?.files?.[0];
        if (file) {
            if (this.$refs.photoInput) {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.photoInput.files = dt.files;
            }
            this.handleFile(file);
        }
    }
}">

    {{-- Header & Breadcrumb --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white md:text-2xl">
                    Engineering Memory
                </h1>
                <p class="text-xs text-slate-500 dark:text-gray-400 md:text-sm">
                    Edit Engineering Case — {{ $case->case_code }}
                </p>
            </div>
        </div>

        <nav class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-gray-400">
            <a href="{{ route('engineering-memory.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400">Engineering Memory</a>
            <span>&gt;</span>
            <span class="font-semibold text-slate-800 dark:text-gray-200">Edit Case</span>
        </nav>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('engineering-memory.update', $case->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">

            {{-- Kolom Kiri (6/12) --}}
            <div class="space-y-5 lg:col-span-6">

                {{-- 1. Informasi Case --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Informasi Case</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">Kode Case</label>
                            <input type="text"
                                   value="{{ $case->case_code }}"
                                   readonly
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Komoditas <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="crop"
                                   value="{{ old('crop', $case->crop) }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">Varietas</label>
                            <input type="text"
                                   name="variety"
                                   value="{{ old('variety', $case->variety) }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Fase Tanaman <span class="text-red-500">*</span>
                            </label>
                            <select name="growth_stage"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach(['Pembibitan', 'Vegetatif', 'Generatif', 'Panen'] as $stage)
                                    <option value="{{ $stage }}" {{ old('growth_stage', $case->growth_stage) === $stage ? 'selected' : '' }}>{{ $stage }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Lokasi / Titik Lahan <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="location"
                                   value="{{ old('location', $case->location) }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Tanggal Case <span class="text-red-500">*</span>
                            </label>
                            <input type="date"
                                   name="case_date"
                                   value="{{ old('case_date', $case->case_date ? $case->case_date->format('Y-m-d') : '') }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                    </div>
                </div>

                {{-- 2. Sumber Case --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Sumber Case</h2>
                    </div>
                    <div class="space-y-2 p-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">Soil Sensor</label>
                        <select name="node_id" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Pilih Soil Sensor</option>
                            @foreach(($soilNodes ?? []) as $nodeItem)
                                <option value="{{ $nodeItem['id'] }}"
                                    {{ (string) old('node_id', $case->node_id) === (string) $nodeItem['id'] ? 'selected' : '' }}>
                                    {{ $nodeItem['label'] ?? $nodeItem['name'] }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] leading-relaxed text-slate-500 dark:text-gray-400">Sumber ini hanya menunjukkan titik Soil Sensor yang tercatat pada case. Nilai parameter di bawah dapat diedit secara manual dan tidak mengambil pembacaan IoT terbaru.</p>
                    </div>
                </div>

                {{-- 3. Parameter Kondisi Case (Input Manual) --}}
                @php
                    $manualParameters = [
                        'moisture' => ['label' => 'Moisture', 'field' => 'soil_moisture'],
                        'ph' => ['label' => 'pH', 'field' => 'ph'],
                        'ec' => ['label' => 'EC', 'field' => 'ec'],
                        'nitrogen' => ['label' => 'Nitrogen (N)', 'field' => 'nitrogen'],
                        'phosphorus' => ['label' => 'Phosphorus (P)', 'field' => 'phosphorus'],
                        'potassium' => ['label' => 'Potassium (K)', 'field' => 'potassium'],
                        'temperature' => ['label' => 'Suhu Tanah', 'field' => 'temperature'],
                        'salinity' => ['label' => 'Salinity', 'field' => 'salinity'],
                    ];
                @endphp
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex flex-col gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-blue-900/40 dark:bg-blue-950/30">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Parameter Kondisi Case</h2>
                        <p class="text-[11px] text-slate-500 dark:text-gray-400">Perbarui nilai berdasarkan hasil pengukuran manual.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2">
                        @foreach($manualParameters as $key => $parameter)
                            <div>
                                <label for="edit_parameter_{{ $key }}" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                    {{ $parameter['label'] }} <span class="text-red-500">*</span>
                                </label>
                                <input id="edit_parameter_{{ $key }}" type="number"
                                       name="parameters[{{ $key }}]"
                                       value="{{ old('parameters.' . $key, $case->{$parameter['field']} ?? '') }}"
                                       step="any" required placeholder="Masukkan nilai"
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>

            {{-- Kolom Tengah (3/12) --}}
            <div class="space-y-5 lg:col-span-3">

                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                            Masalah (Problem) <span class="text-red-500">*</span>
                        </h2>
                    </div>

                    <div class="p-4">
                        <textarea name="problem"
                                  rows="5"
                                  maxlength="255"
                                  x-model="problemText"
                                  required
                                  class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                        <p class="mt-1 text-right text-[11px] text-slate-400" x-text="(problemText ? problemText.length : 0) + ' / 255'"></p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tindakan, Hasil, dan Evaluasi</h2>
                    </div>

                    <div class="space-y-3.5 p-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Tindakan <span class="text-red-500">*</span>
                            </label>
                            <textarea name="action"
                                      rows="3"
                                      required
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('action', $case->action) }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Hasil <span class="text-red-500">*</span>
                            </label>
                            <textarea name="result"
                                      rows="3"
                                      required
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('result', $case->result) }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Catatan / Deskripsi
                            </label>
                            <textarea name="description"
                                      rows="3"
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('description', $case->description) }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Kolom Kanan (3/12) --}}
            <div class="space-y-5 lg:col-span-3">

                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Dokumentasi</h2>
                    </div>

                    <div class="space-y-3 p-4">
                        <label for="editCasePhotoInput"
                               @dragover.prevent="isDragging = true"
                               @dragleave.prevent="isDragging = false"
                               @drop.prevent="handleDrop($event)"
                               :class="isDragging ? 'border-blue-600 bg-blue-100/60' : 'border-blue-300 bg-blue-50/40'"
                               class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-5 text-center transition hover:border-blue-500 hover:bg-blue-50 dark:border-blue-800 dark:bg-blue-950/20">
                            <span class="text-xs font-bold text-slate-800 dark:text-white">Ganti Foto (Opsional)</span>
                            <span class="mt-1 text-[11px] text-slate-400">JPG, JPEG, PNG &middot; Maks. 5 MB</span>
                            <input id="editCasePhotoInput"
                                   x-ref="photoInput"
                                   type="file"
                                   name="photo"
                                   accept="image/jpeg,image/png"
                                   class="hidden"
                                   @change="previewPhoto($event)">
                        </label>

                        <template x-if="photoPreview">
                            <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-gray-700">
                                <img :src="photoPreview" alt="Dokumentasi Case" class="h-32 w-full object-cover">
                            </div>
                        </template>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Kinerja &amp; Feedback</h2>
                    </div>

                    <div class="space-y-3.5 p-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Performance (%) <span class="text-red-500">*</span>
                            </label>
                            <input type="number"
                                   name="performance"
                                   min="0"
                                   max="100"
                                   step="0.1"
                                   value="{{ old('performance', $case->performance !== null ? (float) $case->performance : '') }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">Feedback</label>
                            <textarea name="feedback"
                                      rows="3"
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('feedback', $case->feedback ?? $case->recommendation) }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Status Case <span class="text-red-500">*</span>
                            </label>
                            <select name="status"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach(['Selesai', 'Berhasil', 'Dalam Analisis', 'Gagal'] as $st)
                                    <option value="{{ $st }}" {{ old('status', $case->status) === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <a href="{{ route('engineering-memory.index') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                <span>&larr; Batal</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700">
                <span>Simpan Perubahan</span>
            </button>
        </div>

    </form>

</div>

</x-app-layout>
