<x-app-layout>

@php
    $oldParams = old('parameters');
    $initialRows = [];
    if (is_array($oldParams) && count($oldParams) > 0) {
        foreach ($oldParams as $p) {
            $initialRows[] = [
                'device_id' => (string) ($p['device_id'] ?? ''),
                'operator' => (string) ($p['operator'] ?? ''),
                'threshold_value' => (string) ($p['threshold_value'] ?? ''),
            ];
        }
    } else {
        $initialRows[] = ['device_id' => '', 'operator' => '', 'threshold_value' => ''];
    }
@endphp

<div class="space-y-5" x-data="{
    nodes: {{ json_encode($soilNodes) }},
    selectedNodeId: {{ json_encode((string) old('node_id', '')) }},
    problemText: {{ json_encode((string) old('problem', '')) }},
    photoPreview: null,
    isDragging: false,
    parameters: {{ json_encode($initialRows) }},
    get activeNode() {
        return this.nodes.find(n => String(n.id) === String(this.selectedNodeId)) || null;
    },
    get availableDevices() {
        return this.activeNode ? this.activeNode.devices : [];
    },
    findDevice(deviceId) {
        if (!deviceId) return null;
        return this.availableDevices.find(d => String(d.device_id) === String(deviceId)) || null;
    },
    rowActualDisplay(row) {
        if (!this.activeNode) return 'Menunggu data sensor';
        const dev = this.findDevice(row.device_id);
        if (!dev) return 'Menunggu data sensor';
        return dev.actual_display || 'Data tidak tersedia';
    },
    rowUnit(row) {
        const dev = this.findDevice(row.device_id);
        return dev ? (dev.unit || '-') : '-';
    },
    onNodeChange() {
        this.parameters = [{ device_id: '', operator: '', threshold_value: '' }];
    },
    addParameter() {
        this.parameters.push({ device_id: '', operator: '', threshold_value: '' });
    },
    removeParameter(index) {
        if (this.parameters.length > 1) {
            this.parameters.splice(index, 1);
        } else {
            this.parameters[0] = { device_id: '', operator: '', threshold_value: '' };
        }
    },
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
    },
    clearPhoto() {
        this.photoPreview = null;
        if (this.$refs.photoInput) {
            this.$refs.photoInput.value = '';
        }
    },
    resetAll() {
        this.selectedNodeId = '';
        this.problemText = '';
        this.parameters = [{ device_id: '', operator: '', threshold_value: '' }];
        this.clearPhoto();
    }
}">

    {{-- Header Halaman & Breadcrumb --}}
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
                    Tambah Engineering Case
                </p>
            </div>
        </div>

        <nav class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-gray-400">
            <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <a href="{{ route('engineering-memory.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400">Engineering Memory</a>
            <span>&gt;</span>
            <span class="font-semibold text-slate-800 dark:text-gray-200">Tambah Case</span>
        </nav>
    </div>

    {{-- Validasi Error --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
            <p class="mb-1 font-semibold">Periksa kembali input form:</p>
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('engineering-memory.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        {{-- Susunan Tiga Kolom --}}
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">

            {{-- ═══════════════ KOLOM KIRI (6/12) ═══════════════ --}}
            <div class="space-y-5 lg:col-span-6">

                {{-- 1. Card Informasi Case --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Informasi Case</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Kode Case <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="text"
                                       value=""
                                       placeholder="Otomatis ({{ $nextCaseCodePreview }})"
                                       readonly
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-8 pl-3 text-xs text-slate-700 placeholder-slate-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                <svg class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Komoditas <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="crop"
                                   value="{{ old('crop') }}"
                                   placeholder="Masukkan komoditas"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Varietas
                            </label>
                            <input type="text"
                                   name="variety"
                                   value="{{ old('variety') }}"
                                   placeholder="Masukkan varietas"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Fase Tanaman <span class="text-red-500">*</span>
                            </label>
                            <select name="growth_stage"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="">Pilih Fase</option>
                                <option value="Pembibitan" {{ old('growth_stage') === 'Pembibitan' ? 'selected' : '' }}>Pembibitan</option>
                                <option value="Vegetatif" {{ old('growth_stage') === 'Vegetatif' ? 'selected' : '' }}>Vegetatif</option>
                                <option value="Generatif" {{ old('growth_stage') === 'Generatif' ? 'selected' : '' }}>Generatif</option>
                                <option value="Panen" {{ old('growth_stage') === 'Panen' ? 'selected' : '' }}>Panen</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Lokasi / Titik Lahan <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="location"
                                   value="{{ old('location') }}"
                                   placeholder="Masukkan lokasi lahan"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Tanggal Case <span class="text-red-500">*</span>
                            </label>
                            <input type="date"
                                   name="case_date"
                                   value="{{ old('case_date') }}"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                    </div>
                </div>

                {{-- 2. Card Data Sensor & Sumber Data --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                        </svg>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Data Sensor &amp; Sumber Data</h2>
                    </div>

                    <div class="space-y-3 p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <div class="flex-1">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                    Soil Sensor (Sumber Data) <span class="text-red-500">*</span>
                                </label>
                                <select name="node_id"
                                        x-model="selectedNodeId"
                                        @change="onNodeChange()"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">Pilih Soil Sensor</option>
                                    @foreach($soilNodes as $nodeItem)
                                        <option value="{{ $nodeItem['id'] }}" {{ (string) old('node_id') === (string) $nodeItem['id'] ? 'selected' : '' }}>
                                            {{ $nodeItem['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="shrink-0 pb-0.5">
                                <span :class="activeNode?.is_connected
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                        : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                      class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-[11px] font-semibold">
                                    <span class="h-2 w-2 rounded-full" :class="activeNode?.is_connected ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    <span x-text="!activeNode ? 'Menunggu data sensor' : (activeNode.is_connected ? 'Terhubung' : 'Data tidak tersedia')"></span>
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-gray-400">
                            <svg class="h-3.5 w-3.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Pembacaan terakhir : <strong class="font-medium text-slate-700 dark:text-gray-200" x-text="activeNode ? activeNode.last_reading : 'Menunggu data sensor'"></strong></span>
                        </div>

                        {{-- Area Read-only Nilai Sensor Aktual IoT --}}
                        <div class="rounded-xl border border-dashed border-blue-200 bg-blue-50/30 p-3 text-xs dark:border-blue-900/40 dark:bg-blue-950/10">
                            <template x-if="!activeNode">
                                <div class="flex items-center justify-between gap-2 text-slate-500 dark:text-gray-400">
                                    <span>Data sensor aktual (Read-only dari IoT Smart Farm)</span>
                                    <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-medium text-slate-500 shadow-2xs dark:bg-gray-800 dark:text-gray-300">
                                        Menunggu data sensor
                                    </span>
                                </div>
                            </template>

                            <template x-if="activeNode">
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    <template x-for="dev in availableDevices" :key="dev.device_id">
                                        <div class="rounded-lg border border-blue-100 bg-white px-2.5 py-2 dark:border-gray-700 dark:bg-gray-800/70">
                                            <p class="truncate text-[10px] font-medium text-slate-500 dark:text-gray-400" x-text="dev.name"></p>
                                            <p class="mt-0.5 text-xs font-bold text-slate-900 dark:text-white"
                                               x-text="dev.actual_value !== null ? (dev.actual_display + (dev.unit !== '-' ? ' ' + dev.unit : '')) : 'Data tidak tersedia'"></p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- 3. Card Parameter Kondisi Case (Dinamis) --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex flex-col gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-blue-900/40 dark:bg-blue-950/30">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Parameter Kondisi Case (Dinamis)</h2>
                        </div>
                        <p class="text-[11px] leading-snug text-slate-500 dark:text-gray-400">
                            Nilai sensor diambil otomatis dari IoT. Tambahkan parameter, operator, dan nilai kondisi.
                        </p>
                    </div>

                    <div class="space-y-3 p-4">
                        <div class="overflow-x-auto rounded-xl border border-blue-100 dark:border-gray-700">
                            <table class="w-full border-collapse text-left text-xs">
                                <thead>
                                    <tr class="bg-blue-600 text-[11px] font-semibold text-white">
                                        <th class="w-10 px-2.5 py-2.5 text-center">No</th>
                                        <th class="min-w-[140px] px-2.5 py-2.5">Parameter</th>
                                        <th class="min-w-[125px] px-2.5 py-2.5 text-center">Nilai Sensor (Aktual)</th>
                                        <th class="w-24 px-2.5 py-2.5 text-center">Operator</th>
                                        <th class="min-w-[90px] px-2.5 py-2.5 text-center">Nilai Kondisi</th>
                                        <th class="w-20 px-2.5 py-2.5 text-center">Satuan</th>
                                        <th class="w-12 px-2.5 py-2.5 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                    <template x-for="(row, index) in parameters" :key="index">
                                        <tr class="bg-white dark:bg-gray-900">
                                            <td class="px-2.5 py-2 text-center font-medium text-slate-600 dark:text-gray-300" x-text="index + 1"></td>

                                            <td class="px-2 py-2">
                                                <select :name="'parameters[' + index + '][device_id]'"
                                                        x-model="row.device_id"
                                                        required
                                                        class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                                    <option value="">Pilih Parameter</option>
                                                    <template x-for="dev in availableDevices" :key="dev.device_id">
                                                        <option :value="String(dev.device_id)" x-text="dev.name"></option>
                                                    </template>
                                                </select>
                                            </td>

                                            {{-- Nilai Sensor Aktual Read-only --}}
                                            <td class="px-2 py-2 text-center">
                                                <span class="inline-block w-full rounded-lg border border-blue-100 bg-blue-50/60 px-2 py-1.5 text-[11px] font-medium text-slate-600 select-none dark:border-blue-900/40 dark:bg-blue-950/20 dark:text-gray-300"
                                                      x-text="rowActualDisplay(row)">
                                                </span>
                                            </td>

                                            <td class="px-2 py-2">
                                                <select :name="'parameters[' + index + '][operator]'"
                                                        x-model="row.operator"
                                                        required
                                                        class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                                    <option value="">Pilih</option>
                                                    <option value="<">&lt;</option>
                                                    <option value="<=">&le;</option>
                                                    <option value="=">=</option>
                                                    <option value=">=">&ge;</option>
                                                    <option value=">">&gt;</option>
                                                </select>
                                            </td>

                                            <td class="px-2 py-2">
                                                <input type="number"
                                                       step="any"
                                                       :name="'parameters[' + index + '][threshold_value]'"
                                                       x-model="row.threshold_value"
                                                       required
                                                       placeholder="Nilai"
                                                       class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                            </td>

                                            <td class="px-2 py-2 text-center text-xs font-medium text-slate-600 dark:text-gray-300" x-text="rowUnit(row)"></td>

                                            <td class="px-2 py-2 text-center">
                                                <button type="button"
                                                        @click="removeParameter(index)"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 transition hover:bg-red-100 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-400"
                                                        title="Hapus Parameter">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <button type="button"
                                @click="addParameter()"
                                class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-dashed border-blue-400 bg-blue-50/40 px-4 py-2.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-700 dark:bg-blue-950/20 dark:text-blue-300 dark:hover:bg-blue-950/40">
                            <span>+ Tambah Parameter</span>
                        </button>
                    </div>
                </div>

            </div>

            {{-- ═══════════════ KOLOM TENGAH (3/12) ═══════════════ --}}
            <div class="space-y-5 lg:col-span-3">

                {{-- 1. Card Masalah (Problem) --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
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
                                  placeholder="Tuliskan masalah atau kendala pada lahan/tanaman..."
                                  class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                        <p class="mt-1 text-right text-[11px] text-slate-400" x-text="(problemText ? problemText.length : 0) + ' / 255'"></p>
                    </div>
                </div>

                {{-- 2. Card Tindakan, Hasil, dan Evaluasi --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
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
                                      placeholder="Tuliskan tindakan yang dilakukan..."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('action') }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Hasil <span class="text-red-500">*</span>
                            </label>
                            <textarea name="result"
                                      rows="3"
                                      required
                                      placeholder="Tuliskan hasil setelah tindakan..."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('result') }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Catatan / Deskripsi
                            </label>
                            <textarea name="description"
                                      rows="3"
                                      placeholder="Tuliskan catatan atau deskripsi tambahan..."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ═══════════════ KOLOM KANAN (3/12) ═══════════════ --}}
            <div class="space-y-5 lg:col-span-3">

                {{-- 1. Card Dokumentasi --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4-4a3 3 0 014 0l4 4m-2-2l1-1a3 3 0 014 0l1 1M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Dokumentasi</h2>
                    </div>

                    <div class="space-y-3 p-4">
                        <label for="casePhotoInput"
                               @dragover.prevent="isDragging = true"
                               @dragleave.prevent="isDragging = false"
                               @drop.prevent="handleDrop($event)"
                               :class="isDragging ? 'border-blue-600 bg-blue-100/60' : 'border-blue-300 bg-blue-50/40'"
                               class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-6 text-center transition hover:border-blue-500 hover:bg-blue-50 dark:border-blue-800 dark:bg-blue-950/20">
                            <svg class="mb-2 h-8 w-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                            <span class="text-xs font-bold text-slate-800 dark:text-white">Unggah Foto (Opsional)</span>
                            <span class="mt-1 text-[11px] text-slate-500 dark:text-gray-400">Tarik file ke sini atau klik untuk memilih</span>
                            <span class="mt-0.5 text-[11px] text-slate-400">JPG, JPEG, PNG &middot; Maks. 5 MB</span>
                            <input id="casePhotoInput"
                                   x-ref="photoInput"
                                   type="file"
                                   name="photo"
                                   accept="image/jpeg,image/png"
                                   class="hidden"
                                   @change="previewPhoto($event)">
                        </label>

                        <template x-if="photoPreview">
                            <div class="relative overflow-hidden rounded-xl border border-slate-200 dark:border-gray-700">
                                <img :src="photoPreview" alt="Preview Dokumentasi" class="h-32 w-full object-cover">
                                <button type="button"
                                        @click="clearPhoto()"
                                        class="absolute top-1.5 right-1.5 inline-flex h-7 w-7 items-center justify-center rounded-lg bg-red-600 text-white shadow-xs hover:bg-red-700"
                                        title="Hapus Foto">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- 2. Card Kinerja & Feedback --}}
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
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
                                   value="{{ old('performance') }}"
                                   placeholder="0 - 100"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Feedback
                            </label>
                            <textarea name="feedback"
                                      rows="3"
                                      placeholder="Tuliskan feedback efektivitas tindakan..."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('feedback') }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-gray-300">
                                Status Case <span class="text-red-500">*</span>
                            </label>
                            <select name="status"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="">Pilih Status</option>
                                <option value="Selesai" {{ old('status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="Berhasil" {{ old('status') === 'Berhasil' ? 'selected' : '' }}>Berhasil</option>
                                <option value="Dalam Analisis" {{ old('status') === 'Dalam Analisis' ? 'selected' : '' }}>Dalam Analisis</option>
                                <option value="Gagal" {{ old('status') === 'Gagal' ? 'selected' : '' }}>Gagal</option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        {{-- Action Bar Bawah --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <a href="{{ route('engineering-memory.index') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span>&larr; Batal</span>
            </a>

            <div class="flex items-center gap-2.5">
                <button type="reset"
                        @click="resetAll()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <span>Reset</span>
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    <span>Simpan Case</span>
                </button>
            </div>
        </div>

    </form>

</div>

</x-app-layout>
