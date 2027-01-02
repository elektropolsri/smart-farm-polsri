<x-app-layout>
    @php
        $soilMetrics = $currentCondition['soil_metrics'] ?? [];
        $soilNodes = $currentCondition['soil_nodes'] ?? collect();
        $selectedNodeId = $currentCondition['selected_node_id'] ?? null;
        $hasLiveSensors = (bool) ($currentCondition['has_live_sensors'] ?? false);
        $topCase = $cbrProcess['retrieve']['best_case'] ?? null;
        $defaultCaseId = $retrievedCases[0]['id'] ?? null;
        $defaultAppliedAction = old('applied_action', $cbrProcess['revise']['proposed_action'] ?? '');
        $defaultProblem = old('problem_summary', $topCase['problem'] ?? ($hasLiveSensors ? ($currentCondition['land_classification'] ?? '') : ''));
        $defaultCrop = old('crop', $currentCondition['crop'] ?? ($topCase['crop'] ?? ''));
        $defaultVariety = old('variety', $currentCondition['variety'] ?? ($topCase['variety'] ?? ''));
        $defaultStage = old('growth_stage', $currentCondition['growth_stage'] ?? 'Vegetatif');
        $defaultLocation = old('location', $currentCondition['location'] ?? '');
    @endphp

    <div
        x-data="{
            cases: @js($retrievedCases),
            selectedId: @js($defaultCaseId),
            actionStatus: @js(old('action_status', 'Belum Dilakukan')),
            get selectedCase() {
                if (!this.cases || this.cases.length === 0) return null;
                return this.cases.find(c => c.id === this.selectedId) || this.cases[0];
            },
            selectCase(id) {
                this.selectedId = id;
            },
            canRetain() {
                return this.actionStatus !== 'Belum Dilakukan';
            }
        }"
        class="mx-auto w-full max-w-none space-y-6 px-1 pb-10 sm:px-2"
    >
        {{-- HEADER & SOURCE SELECTOR --}}
        <div class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                                Adaptive Recommendation
                            </h1>
                            <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                                Case-Based Reasoning (CBR)
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">
                            Integrasi hasil reasoning <span class="font-semibold text-blue-700">Engineering Knowledge</span> dengan pengalaman kasus terdahulu pada <span class="font-semibold text-blue-700">Engineering Memory</span>.
                        </p>
                    </div>
                </div>

                <form method="GET" action="{{ route('adaptive-recommendation.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="node_id" class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Sumber Soil Sensor:
                    </label>
                    <select
                        id="node_id"
                        name="node_id"
                        onchange="this.form.submit()"
                        class="rounded-xl border border-blue-200 bg-blue-50/40 px-3 py-2 text-sm font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                        @forelse ($soilNodes as $node)
                            <option value="{{ $node->id }}" @selected($selectedNodeId === $node->id)>
                                {{ $node->name }}{{ $node->area?->name ? ' – ' . $node->area->name : '' }}
                            </option>
                        @empty
                            <option value="">Belum ada node Soil Sensor</option>
                        @endforelse
                    </select>
                </form>
            </div>
        </div>

        {{-- ALERTS --}}
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 shadow-sm">
                <p class="font-semibold">Periksa kembali input evaluasi Anda:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- A. KONDISI TERKINI (ENGINEERING KNOWLEDGE) --}}
        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-blue-100 bg-blue-50/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">A</span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Kondisi Terkini (Engineering Knowledge)</h2>
                        <p class="text-xs text-slate-600">
                            Sumber Soil Sensor: <span class="font-semibold text-blue-800">{{ $currentCondition['source_label'] ?? '-' }}</span>
                            &bull; Pembacaan terakhir: <span class="font-medium text-slate-700">{{ $currentCondition['last_reading_at'] ?? '-' }}</span>
                        </p>
                    </div>
                </div>
                <div>
                    @if ($hasLiveSensors)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Data IoT Aktual Tersedia
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                            Menunggu Pembacaan Sensor IoT
                        </span>
                    @endif
                </div>
            </div>

            <div class="space-y-5 p-5">
                {{-- 5 Parameter Utama: Moisture, pH, N, P, K --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach (['moisture', 'ph', 'nitrogen', 'phosphorus', 'potassium'] as $metricKey)
                        @php
                            $m = $soilMetrics[$metricKey] ?? [
                                'label' => ucfirst($metricKey),
                                'display' => 'Belum ada data',
                                'condition' => 'Belum Ada Data',
                                'has_reading' => false,
                            ];
                            $condLower = strtolower((string) ($m['condition'] ?? ''));
                            $badgeClass = !$m['has_reading']
                                ? 'border-slate-200 bg-slate-100 text-slate-600'
                                : (str_contains($condLower, 'normal') || str_contains($condLower, 'optimal') || str_contains($condLower, 'netral')
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : (str_contains($condLower, 'rendah') || str_contains($condLower, 'kering') || str_contains($condLower, 'asam') || str_contains($condLower, 'tinggi')
                                        ? 'border-amber-200 bg-amber-50 text-amber-800'
                                        : 'border-blue-200 bg-blue-50 text-blue-700'));
                        @endphp
                        <div class="rounded-xl border border-blue-100 bg-gradient-to-b from-white to-blue-50/30 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $m['label'] }}</span>
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $m['condition'] }}
                                </span>
                            </div>
                            <p class="mt-2 text-xl font-bold {{ $m['has_reading'] ? 'text-slate-900' : 'text-sm font-medium text-slate-400' }}">
                                {{ $m['display'] }}
                            </p>
                        </div>
                    @endforeach
                </div>

                {{-- Hasil Klasifikasi Tanah, Status Hara Tanah & Implikasi Reasoning --}}
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-800">Klasifikasi Kondisi Tanah</p>
                        <p class="mt-2 text-sm font-semibold leading-relaxed text-slate-800">
                            {{ $currentCondition['land_classification'] ?? '-' }}
                        </p>
                        @if (!empty($currentCondition['crop']) || !empty($currentCondition['location']))
                            <div class="mt-3 flex flex-wrap gap-2 border-t border-blue-100 pt-2.5 text-xs text-slate-600">
                                @if (!empty($currentCondition['crop']))
                                    <span class="rounded-md bg-white px-2 py-0.5 font-medium text-slate-700 ring-1 ring-blue-100">
                                        Komoditas: {{ $currentCondition['crop'] }}
                                    </span>
                                @endif
                                @if (!empty($currentCondition['location']))
                                    <span class="rounded-md bg-white px-2 py-0.5 font-medium text-slate-700 ring-1 ring-blue-100">
                                        Lokasi: {{ $currentCondition['location'] }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-800">Status Hara Tanah (N-P-K)</p>
                        <div class="mt-2 space-y-1.5">
                            @foreach ($currentCondition['nutrient_statuses'] ?? [] as $nutrient)
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-slate-700">{{ $nutrient['label'] }}</span>
                                    <span class="font-semibold {{ $nutrient['has_reading'] ? 'text-blue-800' : 'text-slate-400' }}">
                                        {{ $nutrient['condition'] }}
                                        @if ($nutrient['has_reading'])
                                            ({{ $nutrient['value_display'] }})
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-2.5 border-t border-blue-100 pt-2 text-xs text-slate-600">
                            {{ $currentCondition['soil_nutrient_summary'] ?? '' }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-blue-800">Implikasi Reasoning</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-700">
                            {{ $currentCondition['reasoning_implication'] ?? '-' }}
                        </p>
                        @if (!empty($currentCondition['if_matched']))
                            <p class="mt-2.5 rounded-lg bg-white px-2.5 py-1.5 font-mono text-[11px] text-blue-900 ring-1 ring-blue-100">
                                Rule: {{ $currentCondition['if_matched'] }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- B. KASUS SERUPA (RETRIEVE) --}}
        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-blue-100 bg-blue-50/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">B</span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Kasus Serupa (Retrieve)</h2>
                        <p class="text-xs text-slate-600">
                            Perbandingan berbobot dari <span class="font-semibold text-blue-800">Engineering Memory</span> berdasarkan fitur kondisi yang tersedia.
                        </p>
                    </div>
                </div>
                <span class="inline-flex items-center rounded-full border border-blue-200 bg-white px-3 py-1 text-xs font-semibold text-blue-700">
                    {{ count($retrievedCases) }} Kasus Ditemukan
                </span>
            </div>

            <div class="p-5">
                @if (empty($retrievedCases))
                    <div class="rounded-xl border border-dashed border-blue-200 bg-blue-50/30 p-8 text-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-10 w-10 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <ellipse cx="12" cy="5" rx="9" ry="3"/>
                            <path d="M3 5v14c0 1.66 4.03 3 9 3s9-1.34 9-3V5"/>
                            <path d="M3 12c0 1.66 4.03 3 9 3s9-1.34 9-3"/>
                        </svg>
                        <h3 class="mt-3 text-sm font-bold text-slate-900">Belum tersedia kasus serupa</h3>
                        <p class="mx-auto mt-1 max-w-lg text-xs leading-relaxed text-slate-600">
                            Belum ada pengalaman kasus yang tersimpan di tabel Engineering Memory. Anda dapat menambahkan kasus referensi melalui menu Engineering Memory atau menyimpan evaluasi baru pada panel Retain di bagian bawah halaman ini.
                        </p>
                    </div>
                @else
                    <div class="grid w-full min-w-0 grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(340px,0.9fr)]">
                        {{-- Tabel Kasus Serupa --}}
                        <div class="min-w-0 w-full overflow-x-auto rounded-xl border border-blue-100">
                            <table class="w-full min-w-[760px] divide-y divide-blue-100 text-left text-xs sm:text-sm">
                                <thead class="bg-blue-600 text-white">
                                    <tr>
                                        <th class="px-3 py-3 font-semibold">No</th>
                                        <th class="px-3 py-3 font-semibold">Case Code</th>
                                        <th class="px-3 py-3 font-semibold">Komoditas</th>
                                        <th class="px-3 py-3 font-semibold">Fase Tanaman</th>
                                        <th class="px-3 py-3 font-semibold">Masalah</th>
                                        <th class="px-3 py-3 font-semibold">Kemiripan</th>
                                        <th class="px-3 py-3 text-center font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-blue-50 bg-white">
                                    @foreach ($retrievedCases as $case)
                                        @php
                                            $simVal = $case['similarity'];
                                            $simClass = $simVal === null
                                                ? 'bg-slate-100 text-slate-600 border-slate-200'
                                                : ($simVal >= 75
                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                    : ($simVal >= 45
                                                        ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                        : 'bg-amber-50 text-amber-800 border-amber-200'));
                                        @endphp
                                        <tr
                                            @click="selectCase({{ $case['id'] }})"
                                            :class="selectedCase && selectedCase.id === {{ $case['id'] }} ? 'bg-blue-50/70' : 'hover:bg-blue-50/40'"
                                            class="cursor-pointer transition-colors"
                                        >
                                            <td class="px-3 py-3 font-medium text-slate-600">{{ $case['no'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 font-bold text-blue-700">{{ $case['case_code'] }}</td>
                                            <td class="px-3 py-3 text-slate-800">{{ $case['crop'] }}</td>
                                            <td class="px-3 py-3 text-slate-700">{{ $case['growth_stage'] }}</td>
                                            <td class="max-w-[200px] truncate px-3 py-3 text-slate-700" title="{{ $case['problem'] }}">
                                                {{ $case['problem'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-3">
                                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $simClass }}">
                                                    {{ $case['similarity_display'] }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <button
                                                    type="button"
                                                    @click.stop="selectCase({{ $case['id'] }})"
                                                    class="inline-flex items-center rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-600 hover:text-white"
                                                >
                                                    Detail
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Panel Detail Kasus Terpilih --}}
                        <div class="min-w-0 w-full rounded-xl border border-blue-200 bg-blue-50/30 p-4" x-show="selectedCase">
                            <div class="flex items-center justify-between border-b border-blue-100 pb-3">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Detail Kasus Terpilih</p>
                                    <h3 class="text-base font-bold text-slate-900" x-text="selectedCase ? selectedCase.case_code : '-'"></h3>
                                </div>
                                <span
                                    class="inline-flex rounded-full border border-blue-200 bg-white px-2.5 py-1 text-xs font-bold text-blue-700"
                                    x-text="selectedCase ? ('Kemiripan: ' + selectedCase.similarity_display) : ''"
                                ></span>
                            </div>

                            <dl class="mt-3 space-y-2.5 text-xs sm:text-sm">
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Komoditas</dt>
                                    <dd class="col-span-2 font-medium text-slate-900" x-text="selectedCase ? selectedCase.crop : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Varietas</dt>
                                    <dd class="col-span-2 text-slate-800" x-text="selectedCase ? selectedCase.variety : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Fase Tanaman</dt>
                                    <dd class="col-span-2 text-slate-800" x-text="selectedCase ? selectedCase.growth_stage : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Kondisi Awal</dt>
                                    <dd class="col-span-2 rounded-lg bg-white p-2 text-xs text-slate-700 ring-1 ring-blue-100" x-text="selectedCase ? selectedCase.initial_condition : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Masalah</dt>
                                    <dd class="col-span-2 text-slate-800" x-text="selectedCase ? selectedCase.problem : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Tindakan</dt>
                                    <dd class="col-span-2 font-medium text-blue-900" x-text="selectedCase ? selectedCase.action : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Hasil</dt>
                                    <dd class="col-span-2 text-slate-800" x-text="selectedCase ? selectedCase.result : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Performance</dt>
                                    <dd class="col-span-2 font-bold text-emerald-700" x-text="selectedCase ? selectedCase.performance : '-'"></dd>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <dt class="font-semibold text-slate-500">Feedback</dt>
                                    <dd class="col-span-2 text-slate-700" x-text="selectedCase ? selectedCase.feedback : '-'"></dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- C. PROSES ADAPTIVE RECOMMENDATION (RETRIEVE -> REUSE -> REVISE -> RETAIN) --}}
        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="border-b border-blue-100 bg-blue-50/80 px-5 py-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">C</span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Proses Adaptive Recommendation (Alur CBR)</h2>
                        <p class="text-xs text-slate-600">
                            Siklus berurutan <span class="font-semibold text-blue-800">Retrieve &rarr; Reuse &rarr; Revise &rarr; Retain</span> berbasis bukti sensor IoT &amp; Engineering Memory.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2 xl:grid-cols-4">
                {{-- 1. RETRIEVE --}}
                <div class="flex flex-col rounded-xl border border-blue-100 bg-blue-50/30 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-700">1. Retrieve</span>
                        <span class="rounded-full border border-blue-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                            {{ $cbrProcess['retrieve']['status'] ?? '-' }}
                        </span>
                    </div>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-700">
                        {{ $cbrProcess['retrieve']['summary'] ?? '-' }}
                    </p>
                    @if (!empty($cbrProcess['retrieve']['best_case']))
                        <div class="mt-auto pt-3 text-xs text-slate-600">
                            Referensi utama: <span class="font-bold text-blue-800">{{ $cbrProcess['retrieve']['best_case']['case_code'] }}</span>
                            ({{ $cbrProcess['retrieve']['best_case']['similarity_display'] }})
                        </div>
                    @endif
                </div>

                {{-- 2. REUSE --}}
                <div class="flex flex-col rounded-xl border border-blue-100 bg-blue-50/30 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-700">2. Reuse</span>
                        <span class="rounded-full border border-blue-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                            {{ !empty($cbrProcess['reuse']['has_reference']) ? 'Referensi Aktif' : 'Belum Tersedia' }}
                        </span>
                    </div>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-700">
                        {{ $cbrProcess['reuse']['summary'] ?? '-' }}
                    </p>
                    @if (!empty($cbrProcess['reuse']['has_reference']))
                        <div class="mt-auto space-y-1 border-t border-blue-100 pt-2.5 text-xs text-slate-600">
                            <div><span class="font-semibold">Hasil:</span> {{ $cbrProcess['reuse']['result'] }}</div>
                            <div><span class="font-semibold">Performance:</span> {{ $cbrProcess['reuse']['performance'] }}</div>
                        </div>
                    @endif
                </div>

                {{-- 3. REVISE --}}
                <div class="flex flex-col rounded-xl border border-blue-200 bg-blue-50/60 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-800">3. Revise</span>
                        <span class="rounded-full border border-blue-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-blue-800">
                            {{ $cbrProcess['revise']['status'] ?? '-' }}
                        </span>
                    </div>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-800">
                        {{ $cbrProcess['revise']['summary'] ?? '-' }}
                    </p>
                    @if (!empty($cbrProcess['revise']['adjustments']))
                        <ul class="mt-3 list-disc space-y-1 pl-4 text-xs text-slate-700">
                            @foreach ($cbrProcess['revise']['adjustments'] as $adj)
                                <li>{{ $adj }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- 4. RETAIN --}}
                <div class="flex flex-col rounded-xl border border-blue-100 bg-blue-50/30 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-700">4. Retain</span>
                        <span class="rounded-full border border-blue-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                            {{ $cbrProcess['retain']['status'] ?? '-' }}
                        </span>
                    </div>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-700">
                        {{ $cbrProcess['retain']['summary'] ?? '-' }}
                    </p>
                    <p class="mt-auto pt-3 text-xs font-medium text-blue-800">
                        Isi panel Evaluasi &amp; Retain di bawah setelah tindakan dilakukan di lapangan.
                    </p>
                </div>
            </div>
        </section>

        {{-- PANEL EVALUASI & RETAIN --}}
        <section class="overflow-hidden rounded-2xl border border-blue-200 bg-white shadow-sm">
            <div class="border-b border-blue-100 bg-blue-600 px-5 py-4 text-white">
                <h2 class="text-base font-bold">Evaluasi Tindakan &amp; Simpan ke Engineering Memory (Retain)</h2>
                <p class="mt-0.5 text-xs text-blue-100">
                    Kasus baru hanya disimpan setelah tindakan diterapkan dan dievaluasi. Penyimpanan membuat Case Code baru (CASE-XXX) tanpa menimpa kasus lama.
                </p>
            </div>

            <form method="POST" action="{{ route('adaptive-recommendation.retain') }}" class="space-y-5 p-5 sm:p-6">
                @csrf
                <input type="hidden" name="node_id" value="{{ $selectedNodeId }}">
                <input type="hidden" name="sensor_source_name" value="{{ $currentCondition['source_label'] ?? '' }}">
                <input type="hidden" name="reference_case_code" value="{{ $topCase['case_code'] ?? '' }}">
                <input type="hidden" name="reasoning_summary" value="{{ $currentCondition['reasoning_implication'] ?? '' }}">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="action_status" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Status Tindakan <span class="text-rose-600">*</span>
                        </label>
                        <select
                            id="action_status"
                            name="action_status"
                            x-model="actionStatus"
                            class="mt-1.5 w-full rounded-xl border border-blue-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                            @foreach (['Belum Dilakukan', 'Dalam Proses', 'Berhasil', 'Gagal'] as $statusOpt)
                                <option value="{{ $statusOpt }}">{{ $statusOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="crop" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Komoditas <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="crop"
                            type="text"
                            name="crop"
                            value="{{ $defaultCrop }}"
                            placeholder="Mis. Kelapa"
                            required
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>

                    <div>
                        <label for="growth_stage" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Fase Tanaman <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="growth_stage"
                            type="text"
                            name="growth_stage"
                            value="{{ $defaultStage }}"
                            placeholder="Mis. Vegetatif / Generatif"
                            required
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>

                    <div>
                        <label for="performance" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Performance / Keberhasilan (%) <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="performance"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            name="performance"
                            value="{{ old('performance') }}"
                            placeholder="0 - 100"
                            required
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="variety" class="block text-xs font-bold uppercase tracking-wide text-slate-700">Varietas</label>
                        <input
                            id="variety"
                            type="text"
                            name="variety"
                            value="{{ $defaultVariety }}"
                            placeholder="Opsional"
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                    <div>
                        <label for="location" class="block text-xs font-bold uppercase tracking-wide text-slate-700">Lokasi Lahan</label>
                        <input
                            id="location"
                            type="text"
                            name="location"
                            value="{{ $defaultLocation }}"
                            placeholder="Opsional"
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                    <div>
                        <label for="problem_summary" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Ringkasan Masalah <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="problem_summary"
                            type="text"
                            name="problem_summary"
                            value="{{ $defaultProblem }}"
                            maxlength="255"
                            placeholder="Tuliskan kondisi / kendala lapangan..."
                            required
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div>
                        <label for="applied_action" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Tindakan yang Diterapkan <span class="text-rose-600">*</span>
                        </label>
                        <textarea
                            id="applied_action"
                            name="applied_action"
                            rows="3"
                            required
                            placeholder="Tuliskan tindakan yang telah diterapkan di lahan..."
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >{{ $defaultAppliedAction }}</textarea>
                    </div>

                    <div>
                        <label for="observation_result" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Hasil Pengamatan Setelah Tindakan <span class="text-rose-600">*</span>
                        </label>
                        <textarea
                            id="observation_result"
                            name="observation_result"
                            rows="3"
                            required
                            placeholder="Tuliskan respon tanaman / perubahan kondisi tanah..."
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >{{ old('observation_result') }}</textarea>
                    </div>

                    <div>
                        <label for="feedback" class="block text-xs font-bold uppercase tracking-wide text-slate-700">
                            Feedback Pengguna
                        </label>
                        <textarea
                            id="feedback"
                            name="feedback"
                            rows="3"
                            placeholder="Catatan efektivitas atau saran perbaikan untuk kasus berikutnya..."
                            class="mt-1.5 w-full rounded-xl border border-blue-200 px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >{{ old('feedback') }}</textarea>
                    </div>
                </div>

                {{-- Data Sensor Setelah Tindakan (Opsional) --}}
                <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-blue-800">
                                Data Sensor Setelah Tindakan (Opsional)
                            </h3>
                            <p class="text-xs text-slate-600">
                                Isi nilai pengukuran terbaru bila tersedia, atau centang sinkronisasi otomatis dari pembacaan Soil Sensor aktual.
                            </p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                            <input
                                type="checkbox"
                                name="sync_latest_sensors"
                                value="1"
                                @checked(old('sync_latest_sensors', true))
                                class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500"
                            >
                            Sinkronkan otomatis dari pembacaan IoT jika kolom kosong
                        </label>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                        @foreach ([
                            'post_moisture' => 'Moisture (%)',
                            'post_ph' => 'pH',
                            'post_nitrogen' => 'N (mg/kg)',
                            'post_phosphorus' => 'P (mg/kg)',
                            'post_potassium' => 'K (mg/kg)',
                            'post_temperature' => 'Suhu (°C)',
                            'post_salinity' => 'Salinity (mg/kg)',
                        ] as $field => $label)
                            <div>
                                <label for="{{ $field }}" class="block text-[11px] font-semibold text-slate-600">{{ $label }}</label>
                                <input
                                    id="{{ $field }}"
                                    type="number"
                                    step="0.01"
                                    name="{{ $field }}"
                                    value="{{ old($field) }}"
                                    placeholder="-"
                                    class="mt-1 w-full rounded-lg border border-blue-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-blue-500 focus:outline-none"
                                >
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col items-start justify-between gap-3 border-t border-blue-100 pt-4 sm:flex-row sm:items-center">
                    <p
                        x-show="!canRetain()"
                        class="text-xs font-medium text-amber-700"
                    >
                        Pilih status <strong>Dalam Proses</strong>, <strong>Berhasil</strong>, atau <strong>Gagal</strong> untuk mengaktifkan penyimpanan kasus baru setelah tindakan dievaluasi.
                    </p>
                    <p
                        x-show="canRetain()"
                        class="text-xs font-medium text-blue-700"
                    >
                        Siap menyimpan evaluasi sebagai case baru dengan kode otomatis <strong>CASE-XXX</strong>.
                    </p>

                    <button
                        type="submit"
                        :disabled="!canRetain()"
                        :class="canRetain()
                            ? 'bg-blue-600 hover:bg-blue-700 cursor-pointer shadow-sm'
                            : 'bg-slate-300 cursor-not-allowed'"
                        class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition-colors"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Simpan sebagai Case
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
