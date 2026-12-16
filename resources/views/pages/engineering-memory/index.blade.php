<x-app-layout>

<div class="container-fluid space-y-6" x-data="{ 
    showDetail: false, 
    detailCase: null,
    openDetail(data) {
        this.detailCase = data;
        this.showDetail = true;
    },
    closeDetail() {
        this.showDetail = false;
    }
}">

    {{-- Top Header Section with Breadcrumb --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white tracking-tight">
                Engineering Memory
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Simpan dan kelola pengalaman dari pengelolaan lahan untuk mendukung rekomendasi adaptif.
            </p>
        </div>

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs md:text-sm text-gray-500 dark:text-gray-400 shrink-0">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <a href="{{ route('engineering-cases.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                Engineering Memory
            </a>
            <span class="text-gray-400">&gt;</span>
            <span class="text-gray-700 dark:text-gray-300 font-medium">
                Daftar Case
            </span>
        </nav>
    </div>

    {{-- Success Flash Alert --}}
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" class="flex items-center justify-between p-4 rounded-xl bg-blue-50 dark:bg-blue-950/50 border border-blue-200 dark:border-blue-800/60 text-blue-800 dark:text-blue-300 text-sm shadow-xs">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="show = false" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    @endif

    {{-- Filter & Action Controls --}}
    <form action="{{ route('engineering-cases.index') }}" method="GET" class="flex flex-wrap items-center gap-3">

        {{-- Search Input --}}
        <div class="relative flex-1 min-w-[280px]">
            <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z">
                </path>
            </svg>

            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari kasus berdasarkan tanaman, masalah, atau tindakan..."
                class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700
                       bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 text-sm
                       focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 shadow-xs"
            >
        </div>

        {{-- Dropdown: Tanaman --}}
        <div class="relative min-w-[150px]">
            <select
                name="crop"
                onchange="this.form.submit()"
                class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700
                       bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 text-sm focus:outline-none
                       focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 shadow-xs cursor-pointer"
            >
                <option value="">Semua Tanaman</option>
                @foreach($crops as $cropItem)
                    <option value="{{ $cropItem }}" {{ request('crop') == $cropItem ? 'selected' : '' }}>
                        {{ $cropItem }}
                    </option>
                @endforeach
            </select>
            <svg class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>

        {{-- Dropdown: Fase Tanaman --}}
        <div class="relative min-w-[140px]">
            <select
                name="growth_stage"
                onchange="this.form.submit()"
                class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700
                       bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 text-sm focus:outline-none
                       focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 shadow-xs cursor-pointer"
            >
                <option value="">Semua Fase</option>
                @foreach($growthStages as $stageItem)
                    <option value="{{ $stageItem }}" {{ request('growth_stage') == $stageItem ? 'selected' : '' }}>
                        {{ $stageItem }}
                    </option>
                @endforeach
            </select>
            <svg class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>

        {{-- Dropdown: Status --}}
        <div class="relative min-w-[140px]">
            <select
                name="status"
                onchange="this.form.submit()"
                class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700
                       bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 text-sm focus:outline-none
                       focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 shadow-xs cursor-pointer"
            >
                <option value="">Semua Status</option>
                @foreach($statuses as $statusItem)
                    <option value="{{ $statusItem }}" {{ request('status') == $statusItem ? 'selected' : '' }}>
                        {{ $statusItem }}
                    </option>
                @endforeach
            </select>
            <svg class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>

        {{-- Reset Button --}}
        <a
            href="{{ route('engineering-cases.index') }}"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700
                   bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200
                   text-sm font-medium shadow-xs transition"
        >
            <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                </path>
            </svg>
            Reset
        </a>

        {{-- Tambah Case Button --}}
        <a
            href="{{ route('engineering-cases.create') }}"
            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl
                   bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm
                   shadow-sm transition active:scale-95 ml-auto md:ml-0"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Tambah Case
        </a>

    </form>

    {{-- Table Container Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 shadow-xs overflow-hidden">

        @if($cases->count() > 0)
            <div class="overflow-x-auto min-h-[300px]">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/70 dark:bg-gray-700/40 border-b border-gray-100 dark:border-gray-700/60 text-[12px] font-semibold text-gray-600 dark:text-gray-300">
                            <th class="px-4 py-3.5 text-center w-12 font-medium">No</th>
                            <th class="px-4 py-3.5 font-medium">Foto</th>
                            <th class="px-4 py-3.5 font-medium">Kode Case</th>
                            <th class="px-4 py-3.5 font-medium">Tanaman</th>
                            <th class="px-4 py-3.5 font-medium">Fase Tanaman</th>
                            <th class="px-4 py-3.5 font-medium">Kondisi Awal (Parameter)</th>
                            <th class="px-4 py-3.5 font-medium">Masalah</th>
                            <th class="px-4 py-3.5 font-medium">Tindakan</th>
                            <th class="px-4 py-3.5 font-medium">Hasil</th>
                            <th class="px-4 py-3.5 text-center font-medium">Similarity</th>
                            <th class="px-4 py-3.5 text-center font-medium">Status</th>
                            <th class="px-4 py-3.5 font-medium">Tanggal</th>
                            <th class="px-4 py-3.5 text-center font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50 text-sm text-gray-700 dark:text-gray-200">
                        @foreach($cases as $index => $case)
                            @php
                                // Helper to determine image source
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

                                // Format parameter display text
                                $condParts = [];
                                if ($case->soil_moisture !== null) {
                                    $condParts[] = 'Moisture: ' . rtrim(rtrim(number_format($case->soil_moisture, 2), '0'), '.') . '%';
                                }
                                if ($case->ph !== null) {
                                    $condParts[] = 'pH: ' . rtrim(rtrim(number_format($case->ph, 2), '0'), '.');
                                }
                                if ($case->nitrogen !== null) {
                                    $condParts[] = 'N: ' . rtrim(rtrim(number_format($case->nitrogen, 2), '0'), '.') . ' mg/kg';
                                }
                                if ($case->temperature !== null && count($condParts) < 3) {
                                    $condParts[] = 'Suhu: ' . rtrim(rtrim(number_format($case->temperature, 2), '0'), '.') . '°C';
                                }
                                if (empty($condParts) && $case->parameters && $case->parameters->isNotEmpty()) {
                                    foreach ($case->parameters->take(3) as $p) {
                                        $condParts[] = $p->parameter . ': ' . $p->threshold_value . ($p->unit ? ' ' . $p->unit : '');
                                    }
                                }
                                $paramText = !empty($condParts) ? implode(', ', $condParts) : ($case->description ?? '-');

                                // Format Indonesian Date
                                $dateStr = '-';
                                if ($case->case_date) {
                                    $months = [
                                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                    ];
                                    $carbonDate = \Carbon\Carbon::parse($case->case_date);
                                    $dateStr = $carbonDate->format('j') . ' ' . ($months[$carbonDate->month] ?? $carbonDate->format('F')) . ' ' . $carbonDate->format('Y');
                                }

                                $topSim = $similarByCaseId[$case->id] ?? null;
                                $displaySimilarity = $liveSimilarityByCaseId[$case->id] ?? ($case->performance ?? 80);

                                $caseJsonData = [
                                    'id' => $case->id,
                                    'case_code' => $case->case_code ?? ('CASE-' . str_pad($case->id, 3, '0', STR_PAD_LEFT)),
                                    'crop' => $case->crop ?? '-',
                                    'variety' => $case->variety ?? '-',
                                    'growth_stage' => $case->growth_stage ?? 'Vegetatif',
                                    'location' => $case->location ?? 'Greenhouse',
                                    'case_date' => $dateStr,
                                    'status' => $case->status ?? 'Berhasil',
                                    'problem' => $case->problem ?? 'Teridentifikasi anomali pada kondisi fisik dan kimia tanah.',
                                    'description' => $case->description ?? 'Menghambat laju pertumbuhan dan produksi tanaman bila tidak ditangani.',
                                    'recommendation' => $case->recommendation ?? 'Lakukan tindakan penyesuaian parameter agronomi.',
                                    'action' => $case->action ?? 'Lakukan penanganan agronomi sesuai petunjuk operasional.',
                                    'result' => $case->result ?? 'Kondisi tanaman membaik dan pertumbuhan kembali normal.',
                                    'performance' => (int)($case->performance ?? 90),
                                    'photo' => $imgSrc,
                                    'parameters' => $case->evaluated_parameters,
                                    'show_url' => route('engineering-cases.show', $case->id),
                                    'edit_url' => route('engineering-cases.edit', $case->id),
                                    'similar_case' => [
                                        'code' => $topSim['case_code'] ?? '-',
                                        'crop' => $topSim['crop'] ?? ($case->crop ?? '-'),
                                        'similarity' => isset($topSim['similarity']) ? ($topSim['similarity'] . '%') : '-',
                                        'initial_condition' => $topSim['initial_condition'] ?? 'Belum ada kasus pembanding',
                                        'action' => $topSim['action'] ?? '-',
                                        'result' => $topSim['result'] ?? '-',
                                    ],
                                ];
                            @endphp

                            <tr class="hover:bg-blue-50/30 dark:hover:bg-gray-700/30 transition-colors">
                                {{-- 1. No --}}
                                <td class="px-4 py-4 text-center text-gray-500 dark:text-gray-400 font-medium text-xs">
                                    {{ $cases->firstItem() + $index }}
                                </td>

                                {{-- 2. Foto --}}
                                <td class="px-4 py-4">
                                    @if($imgSrc)
                                        <img
                                            src="{{ $imgSrc }}"
                                            alt="Foto {{ $case->crop }}"
                                            class="w-12 h-12 object-cover rounded-xl border border-gray-100 dark:border-gray-700 shadow-2xs"
                                        >
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4-4a3 3 0 014 0l4 4m-2-2l1-1a3 3 0 014 0l1 1M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    @endif
                                </td>

                                {{-- 3. Kode Case --}}
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <a
                                        href="{{ route('engineering-cases.show', $case->id) }}"
                                        class="font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                                    >
                                        {{ $case->case_code ?? ('CASE-' . str_pad($case->id, 3, '0', STR_PAD_LEFT)) }}
                                    </a>
                                </td>

                                {{-- 4. Tanaman --}}
                                <td class="px-4 py-4 whitespace-nowrap text-gray-800 dark:text-gray-200">
                                    {{ $case->crop ?? '-' }}
                                </td>

                                {{-- 5. Fase Tanaman --}}
                                <td class="px-4 py-4 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                    {{ $case->growth_stage ?? '-' }}
                                </td>

                                {{-- 6. Kondisi Awal (Parameter) --}}
                                <td class="px-4 py-4 text-xs text-gray-700 dark:text-gray-300 min-w-[200px]">
                                    {{ $paramText }}
                                </td>

                                {{-- 7. Masalah --}}
                                <td class="px-4 py-4 text-gray-800 dark:text-gray-200 min-w-[140px]">
                                    {{ $case->problem ?? '-' }}
                                </td>

                                {{-- 8. Tindakan --}}
                                <td class="px-4 py-4 text-gray-600 dark:text-gray-300 min-w-[150px]">
                                    {{ $case->action ?? '-' }}
                                </td>

                                {{-- 9. Hasil --}}
                                <td class="px-4 py-4 text-gray-600 dark:text-gray-300 min-w-[140px]">
                                    {{ $case->result ?? '-' }}
                                </td>

                                {{-- 10. Similarity --}}
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60">
                                        {{ number_format($displaySimilarity, 0) }}%
                                    </span>
                                </td>

                                {{-- 11. Status --}}
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    @if($case->status === 'Berhasil' || empty($case->status))
                                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60">
                                            Berhasil
                                        </span>
                                    @elseif($case->status === 'Dalam Analisis')
                                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60">
                                            Dalam Analisis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-semibold bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/60">
                                            {{ $case->status }}
                                        </span>
                                    @endif
                                </td>

                                {{-- 12. Tanggal --}}
                                <td class="px-4 py-4 text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                    {{ $dateStr }}
                                </td>

                                {{-- 13. Aksi --}}
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        {{-- View / Detail Drawer Button --}}
                                        <button
                                            type="button"
                                            @click="openDetail({{ json_encode($caseJsonData) }})"
                                            class="w-7 h-7 rounded-lg flex items-center justify-center text-blue-600 bg-blue-50/70 hover:bg-blue-100 border border-blue-200/90 transition shadow-2xs cursor-pointer"
                                            title="Lihat Detail Case"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>

                                        {{-- Edit Button --}}
                                        <a
                                            href="{{ route('engineering-cases.edit', $case->id) }}"
                                            class="w-7 h-7 rounded-lg flex items-center justify-center text-white bg-amber-400 hover:bg-amber-500 transition shadow-2xs"
                                            title="Edit Case"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                        </a>

                                        {{-- Delete Button --}}
                                        <form
                                            action="{{ route('engineering-cases.destroy', $case->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus case ini?');"
                                            class="inline-block"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-white bg-red-500 hover:bg-red-600 transition shadow-2xs cursor-pointer"
                                                title="Hapus Case"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination & Summary Footer --}}
            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700/60 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-500 dark:text-gray-400">
                <div>
                    Menampilkan <span class="font-medium text-gray-700 dark:text-gray-300">{{ $cases->firstItem() ?? 0 }}</span> - <span class="font-medium text-gray-700 dark:text-gray-300">{{ $cases->lastItem() ?? 0 }}</span> dari <span class="font-medium text-gray-700 dark:text-gray-300">{{ $cases->total() }}</span> data
                </div>

                {{-- Custom Pagination --}}
                <div class="flex items-center gap-1.5">
                    {{-- Previous Page Link --}}
                    @if($cases->onFirstPage())
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-300 dark:text-gray-600 bg-gray-50 dark:bg-gray-800 cursor-not-allowed border border-gray-100 dark:border-gray-700">
                            &laquo;
                        </span>
                    @else
                        <a href="{{ $cases->previousPageUrl() }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 transition-colors">
                            &laquo;
                        </a>
                    @endif

                    {{-- Numeric Page Links --}}
                    @foreach($cases->getUrlRange(1, $cases->lastPage()) as $page => $url)
                        @if($page == $cases->currentPage())
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center font-medium text-white bg-blue-600 shadow-2xs">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 transition-colors">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if($cases->hasMorePages())
                        <a href="{{ $cases->nextPageUrl() }}" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 transition-colors">
                            &raquo;
                        </a>
                    @else
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-300 dark:text-gray-600 bg-gray-50 dark:bg-gray-800 cursor-not-allowed border border-gray-100 dark:border-gray-700">
                            &raquo;
                        </span>
                    @endif
                </div>
            </div>

        @else
            {{-- Empty State --}}
            <div class="text-center py-16 px-4">
                <div class="w-16 h-16 rounded-full bg-blue-50 dark:bg-blue-950/60 border border-blue-100 dark:border-blue-800/40 text-blue-600 dark:text-blue-400 mx-auto flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">
                    Belum ada Case Memory
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm mx-auto mb-6">
                    Belum terdapat pengalaman keputusan yang tersimpan atau tidak ada hasil yang cocok dengan kata kunci pencarian.
                </p>
                <a
                    href="{{ route('engineering-cases.create') }}"
                    class="group inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm transition-all shadow-md shadow-blue-600/20 active:scale-95"
                >
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Tambah Case Pertama</span>
                </a>
            </div>
        @endif

    </div>

    {{-- ══════════════════════════════════════════════════════════════ --}}
    {{-- SLIDE-OVER DRAWER: DETAIL CASE MEMORY                          --}}
    {{-- ══════════════════════════════════════════════════════════════ --}}
    <div
        x-show="showDetail"
        x-cloak
        class="fixed inset-0 z-50 overflow-hidden"
        style="display: none;"
    >
        {{-- Backdrop --}}
        <div
            x-show="showDetail"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeDetail()"
            class="fixed inset-0 bg-gray-900/40 backdrop-blur-xs transition-opacity"
        ></div>

        {{-- Slide-Over Panel Container --}}
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-6 sm:pl-10">
            <div
                x-show="showDetail"
                x-transition:enter="transform transition ease-out duration-300"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="w-screen max-w-md sm:max-w-lg xl:max-w-xl bg-white dark:bg-gray-800 shadow-2xl border-l border-gray-100 dark:border-gray-700/60 flex flex-col h-full"
            >
                {{-- 1. Drawer Header --}}
                <div class="flex items-center justify-between p-5 pb-3 border-b border-gray-100 dark:border-gray-700/50 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                      d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">
                                Detail Case Memory
                            </h2>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                Pengalaman kasus teknik dari basis memori
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="closeDetail()"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer"
                        title="Tutup Panel"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- 2. Scrollable Body --}}
                <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">

                    {{-- Active Case Highlight Card --}}
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white truncate" x-text="detailCase?.case_code"></h3>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold shrink-0"
                                      :class="detailCase?.status === 'Berhasil' 
                                          ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/60' 
                                          : (detailCase?.status === 'Dalam Analisis' 
                                              ? 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200/60' 
                                              : 'bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/60')"
                                      x-text="detailCase?.status || 'Berhasil'">
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-snug"
                               x-text="'Komoditas: ' + (detailCase?.crop || '-') + ' • Fase: ' + (detailCase?.growth_stage || '-') + ' • ' + (detailCase?.location || 'Greenhouse')">
                            </p>
                        </div>
                    </div>

                    {{-- 1. Ringkasan Rekomendasi --}}
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                            <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            <span>Ringkasan Rekomendasi</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-blue-50/50 dark:bg-blue-950/20 border border-blue-100/60 dark:border-blue-900/40 space-y-1.5">
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 leading-relaxed" x-text="detailCase?.problem || '-'"></p>
                            <template x-if="detailCase?.recommendation">
                                <p class="text-xs text-blue-900 dark:text-blue-300 leading-relaxed font-normal" x-text="detailCase.recommendation"></p>
                            </template>
                        </div>
                    </div>

                    {{-- 2. Parameter Terkait Table --}}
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
                                    <template x-for="(param, idx) in (detailCase?.parameters || [])" :key="idx">
                                        <tr class="text-gray-700 dark:text-gray-300">
                                            <td class="p-2.5 font-medium" x-text="param.name"></td>
                                            <td class="p-2.5 font-bold" x-text="param.value"></td>
                                            <td class="p-2.5">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold"
                                                      :class="param.condition_type === 'danger' 
                                                          ? 'bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400 border border-red-200/50' 
                                                          : (param.condition_type === 'success' 
                                                              ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/50' 
                                                              : 'bg-gray-100 text-gray-500 dark:bg-gray-700/50 dark:text-gray-400 border border-gray-200/50')"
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

                    {{-- 3. Kondisi dan Reasoning --}}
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
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="detailCase?.problem || 'Teridentifikasi anomali pada kondisi fisik dan kimia tanah.'"></span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Dasar Rule Base</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white">Jika parameter sensor berada di luar rentang optimal maka tindakan diterapkan.</span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Fase Tanaman</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="detailCase?.growth_stage || 'Vegetatif'"></span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Dampak</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="detailCase?.description || 'Menghambat laju pertumbuhan dan produksi tanaman bila tidak ditangani.'"></span>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Kasus Serupa dari Engineering Memory --}}
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                          d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                                </svg>
                                <span>Kasus Serupa dari Engineering Memory</span>
                            </div>

                            <a :href="detailCase?.show_url"
                               class="px-2.5 py-1 rounded-lg border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-[11px] font-semibold transition">
                                Lihat Detail Kasus
                            </a>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/60 divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                            <div class="grid grid-cols-12 p-2.5 gap-2 bg-gray-50/50 dark:bg-gray-700/30">
                                <span class="col-span-4 text-gray-500">Case Code</span>
                                <div class="col-span-8 flex items-center justify-between">
                                    <span class="font-bold text-gray-900 dark:text-white" x-text="detailCase?.similar_case?.code"></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400"
                                          x-text="detailCase?.similar_case?.similarity"></span>
                                </div>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Komoditas</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="detailCase?.similar_case?.crop"></span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Kondisi Awal</span>
                                <span class="col-span-8 font-mono text-[11px] text-gray-700 dark:text-gray-300" x-text="detailCase?.similar_case?.initial_condition"></span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Tindakan</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="detailCase?.similar_case?.action"></span>
                            </div>
                            <div class="grid grid-cols-12 p-2.5 gap-2">
                                <span class="col-span-4 text-gray-500">Hasil</span>
                                <span class="col-span-8 font-medium text-gray-900 dark:text-white" x-text="detailCase?.similar_case?.result"></span>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Tindakan yang Disarankan & Diterapkan --}}
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Tindakan yang Disarankan & Diterapkan</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40 space-y-1.5 text-xs text-emerald-950 dark:text-emerald-200">
                            <div class="flex items-start gap-1.5">
                                <span class="font-bold">1.</span>
                                <span class="leading-relaxed font-medium" x-text="detailCase?.action || 'Lakukan tindakan penanganan sesuai panduan agronomi.'"></span>
                            </div>
                            <div class="flex items-start gap-1.5">
                                <span class="font-bold">2.</span>
                                <span class="leading-relaxed font-medium">Pantau kestabilan sensor tanah (moisture, pH, hara) pasca aplikasi.</span>
                            </div>
                            <div class="flex items-start gap-1.5">
                                <span class="font-bold">3.</span>
                                <span class="leading-relaxed font-medium" x-text="'Hasil tercatat: ' + (detailCase?.result || 'Kondisi tanaman membaik dan pertumbuhan kembali normal.')"></span>
                            </div>
                            <div class="flex items-start gap-1.5">
                                <span class="font-bold">4.</span>
                                <span class="leading-relaxed font-medium">Evaluasi berkelanjutan untuk memperkaya basis memori kasus berikutnya.</span>
                            </div>
                        </div>
                    </div>

                    {{-- 6. Evaluasi Performa Case --}}
                    <div class="p-3.5 rounded-xl border border-gray-100 dark:border-gray-700/60 bg-white dark:bg-gray-800 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Evaluasi Performa Case</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <div>
                                <span class="text-[11px] text-gray-500 block mb-0.5">Tingkat Keberhasilan</span>
                                <span class="text-base font-bold text-gray-900 dark:text-white block mb-1" x-text="(detailCase?.performance || 90) + '%'"></span>
                                <div class="w-full bg-gray-100 dark:bg-gray-700 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-emerald-500 h-full rounded-full" :style="'width: ' + (detailCase?.performance || 90) + '%'"></div>
                                </div>
                            </div>
                            <div>
                                <span class="text-[11px] text-gray-500 block mb-0.5">Akurasi Rekomendasi</span>
                                <span class="text-base font-bold text-gray-900 dark:text-white block mb-1">88%</span>
                                <div class="w-full bg-gray-100 dark:bg-gray-700 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-blue-600 h-full rounded-full" style="width: 88%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- 3. Drawer Footer Buttons --}}
                <div class="p-4 border-t border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800 flex items-center gap-2 shrink-0">
                    <a
                        :href="detailCase?.show_url"
                        class="flex-1 py-2.5 px-3 rounded-xl border border-blue-600 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40 text-xs font-semibold text-center transition flex items-center justify-center gap-1.5 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span>Buka Halaman Penuh</span>
                    </a>

                    <a
                        :href="detailCase?.edit_url"
                        class="flex-1 py-2.5 px-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold text-center transition shadow-xs flex items-center justify-center gap-1.5 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                        <span>Edit Case</span>
                    </a>
                </div>

            </div>
        </div>
    </div>

</div>

</x-app-layout>