<x-app-layout>

@php
    $fmtDec = fn ($v, $decimals = 2) => $v !== null && $v !== ''
        ? rtrim(rtrim(number_format((float) $v, $decimals, ',', '.'), '0'), ',')
        : null;

    $caseItems = collect($cases->items())->map(function ($c) use ($fmtDec, $similarityByCaseId) {
        $photoSrc = null;
        if (!empty($c->photo)) {
            if (str_starts_with($c->photo, 'http')) {
                $photoSrc = $c->photo;
            } elseif (str_starts_with($c->photo, 'assets/')) {
                $photoSrc = asset($c->photo);
            } else {
                $photoSrc = asset('storage/' . $c->photo);
            }
        }

        $simVal = $similarityByCaseId[$c->id] ?? null;

        $params = $c->parameters->map(function ($p) use ($fmtDec) {
            $actualStr = $p->actual_value !== null && $p->actual_value !== ''
                ? $fmtDec($p->actual_value) . (!empty($p->unit) ? ' ' . $p->unit : '')
                : 'Data tidak tersedia';

            $condStr = $p->threshold_value !== null && $p->threshold_value !== ''
                ? $fmtDec($p->threshold_value) . (!empty($p->unit) ? ' ' . $p->unit : '')
                : '-';

            return [
                'id' => $p->id,
                'parameter' => $p->parameter ?? ($p->device_name ?? '-'),
                'actual' => $actualStr,
                'operator' => $p->operator ?? '-',
                'threshold' => $condStr,
            ];
        })->values();

        return [
            'id' => $c->id,
            'case_code' => $c->case_code,
            'crop' => $c->crop ?? '-',
            'variety' => $c->variety ?? '-',
            'growth_stage' => $c->growth_stage ?? '-',
            'location' => $c->location ?? '-',
            'sensor_source' => $c->sensor_source_name ?? ($c->node?->name ?? ($c->location ?? '-')),
            'case_date' => $c->case_date
                ? \Carbon\Carbon::parse($c->case_date)->translatedFormat('d M Y')
                : '-',
            'sensor_synced_at' => $c->sensor_synced_at
                ? \Carbon\Carbon::parse($c->sensor_synced_at)->translatedFormat('d M Y, H:i') . ' WIB'
                : 'Data tidak tersedia',
            'status' => $c->status ?? '-',
            'problem' => $c->problem ?? '-',
            'action' => $c->action ?? '-',
            'result' => $c->result ?? '-',
            'performance' => $c->performance !== null ? $fmtDec($c->performance) . '%' : '-',
            'feedback' => $c->feedback ?? ($c->recommendation ?? ($c->description ?? '-')),
            'similarity' => $simVal !== null ? $simVal . '%' : '-',
            'parameters_count' => $c->parameters_count ?? $params->count(),
            'parameters' => $params,
            'photo' => $photoSrc,
            'edit_url' => route('engineering-memory.edit', $c->id),
        ];
    })->values();

    $initialSelected = $caseItems->first();
@endphp

<div class="space-y-5" x-data="{
    casesMap: {{ json_encode($caseItems->keyBy('id')) }},
    selectedCase: {{ json_encode($initialSelected) }},
    selectCase(item) {
        this.selectedCase = item;
    },
    selectById(id) {
        if (this.casesMap[id]) {
            this.selectedCase = this.casesMap[id];
        }
    }
}">

    {{-- Header Halaman --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <ellipse cx="12" cy="5" rx="9" ry="3" stroke-width="2"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5v14c0 1.66 4.03 3 9 3s9-1.34 9-3V5"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12c0 1.66 4.03 3 9 3s9-1.34 9-3"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white md:text-2xl">
                    Engineering Memory
                </h1>
                <p class="text-xs text-slate-500 dark:text-gray-400 md:text-sm">
                    Daftar Engineering Case
                </p>
            </div>
        </div>
    </div>

    {{-- Flash Alert --}}
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show"
             class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
            <span>{{ session('success') }}</span>
            <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 dark:text-emerald-300">&times;</button>
        </div>
    @endif

    {{-- 1. Empat Kartu Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center gap-4 rounded-2xl border border-blue-100 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-gray-400">Total Case</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total'] > 0 ? $stats['total'] : '-' }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl border border-blue-100 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-gray-400">Case Tersimpan</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['stored'] > 0 ? $stats['stored'] : '-' }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl border border-blue-100 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-gray-400">Tindakan Berhasil</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total'] > 0 ? $stats['success'] : '-' }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl border border-blue-100 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-blue-600 dark:bg-sky-950/50 dark:text-blue-400">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-gray-400">Tingkat Keberhasilan</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">
                    {{ $stats['success_rate'] !== null ? number_format((float) $stats['success_rate'], 2, ',', '.') . '%' : '-' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Konten Utama 2 Kolom --}}
    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-12">

        {{-- Kolom Kiri (8/12): Navigasi, Filter, Tabel 11 Kolom & Kasus Serupa --}}
        <div class="space-y-5 xl:col-span-8">

            {{-- Card Tabel Engineering Case --}}
            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">

                {{-- 2. Area Navigasi Tab --}}
                <div class="flex flex-wrap items-center gap-2 border-b border-blue-100 bg-blue-50/50 px-4 pt-3 dark:border-gray-800 dark:bg-gray-800/40">
                    <a href="{{ route('engineering-memory.index') }}"
                       class="inline-flex items-center gap-2 rounded-t-xl border border-b-0 border-blue-600 bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs">
                        Daftar Engineering Case
                    </a>
                    <a href="{{ route('engineering-memory.create') }}"
                       class="inline-flex items-center gap-1.5 rounded-t-xl border border-b-0 border-blue-100 bg-white px-4 py-2 text-xs font-semibold text-blue-600 transition hover:bg-blue-50 dark:border-gray-700 dark:bg-gray-800 dark:text-blue-400 dark:hover:bg-gray-700">
                        <span>+ Tambah Case</span>
                    </a>
                </div>

                {{-- 3. Area Pencarian & Filter --}}
                <form action="{{ route('engineering-memory.index') }}" method="GET"
                      class="grid grid-cols-1 gap-2.5 border-b border-slate-100 p-4 sm:grid-cols-12 dark:border-gray-800">
                    <div class="relative sm:col-span-5">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari case (kode, komoditas, masalah, tindakan)..."
                               class="w-full rounded-xl border border-slate-200 bg-white py-2 pr-3 pl-9 text-xs text-slate-800 placeholder-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div class="sm:col-span-2">
                        <select name="crop"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Semua Komoditas</option>
                            @foreach($crops as $cropItem)
                                <option value="{{ $cropItem }}" {{ request('crop') === $cropItem ? 'selected' : '' }}>{{ $cropItem }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <select name="growth_stage"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Semua Fase</option>
                            @foreach($growthStages as $stageItem)
                                <option value="{{ $stageItem }}" {{ request('growth_stage') === $stageItem ? 'selected' : '' }}>{{ $stageItem }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <select name="status"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Semua Status</option>
                            @foreach($statuses as $statusItem)
                                <option value="{{ $statusItem }}" {{ request('status') === $statusItem ? 'selected' : '' }}>{{ $statusItem }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-1">
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-1 rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>Cari</span>
                        </button>
                    </div>
                </form>

                {{-- 4. Tabel Engineering Case (11 Kolom) --}}
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="bg-blue-600 text-[11px] font-semibold text-white">
                                <th class="px-3 py-3 text-center">No</th>
                                <th class="px-3 py-3 whitespace-nowrap">Kode Case</th>
                                <th class="px-3 py-3 whitespace-nowrap">Komoditas</th>
                                <th class="px-3 py-3 whitespace-nowrap">Fase Tanaman</th>
                                <th class="px-3 py-3">Masalah</th>
                                <th class="px-3 py-3 text-center whitespace-nowrap">Jumlah Parameter</th>
                                <th class="px-3 py-3">Tindakan</th>
                                <th class="px-3 py-3">Hasil</th>
                                <th class="px-3 py-3 text-center">Status</th>
                                <th class="px-3 py-3 text-center">Kemiripan</th>
                                <th class="px-3 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-200">
                            @forelse($caseItems as $idx => $item)
                                <tr @click="selectCase({{ json_encode($item) }})"
                                    :class="selectedCase?.id === {{ $item['id'] }} ? 'bg-blue-50/70 dark:bg-blue-950/30' : 'hover:bg-slate-50/80 dark:hover:bg-gray-800/50'"
                                    class="cursor-pointer transition-colors">
                                    <td class="px-3 py-3 text-center font-medium text-slate-500">
                                        {{ ($cases->firstItem() ?? 1) + $idx }}
                                    </td>
                                    <td class="px-3 py-3 font-bold whitespace-nowrap text-blue-600 dark:text-blue-400">
                                        {{ $item['case_code'] }}
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">{{ $item['crop'] }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap">{{ $item['growth_stage'] }}</td>
                                    <td class="max-w-[160px] truncate px-3 py-3" title="{{ $item['problem'] }}">{{ $item['problem'] }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-blue-100 bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
                                            {{ $item['parameters_count'] }}
                                        </span>
                                    </td>
                                    <td class="max-w-[140px] truncate px-3 py-3" title="{{ $item['action'] }}">{{ $item['action'] }}</td>
                                    <td class="max-w-[140px] truncate px-3 py-3" title="{{ $item['result'] }}">{{ $item['result'] }}</td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        @php
                                            $isOk = in_array($item['status'], ['Berhasil', 'Selesai'], true);
                                            $isAnalysis = $item['status'] === 'Dalam Analisis';
                                        @endphp
                                        <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold
                                            {{ $isOk
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                : ($isAnalysis
                                                    ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'
                                                    : 'border-red-200 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300') }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $isOk ? 'bg-emerald-500' : ($isAnalysis ? 'bg-amber-500' : 'bg-red-500') }}"></span>
                                            {{ $item['status'] }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-center font-semibold whitespace-nowrap text-slate-800 dark:text-white">
                                        {{ $item['similarity'] }}
                                    </td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap" @click.stop>
                                        <div class="inline-flex items-center gap-1">
                                            {{-- Detail --}}
                                            <button type="button"
                                                    @click="selectCase({{ json_encode($item) }})"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-600 transition hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-400"
                                                    title="Detail">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </button>

                                            {{-- Edit --}}
                                            <a href="{{ $item['edit_url'] }}"
                                               class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-blue-200 bg-white text-blue-600 transition hover:bg-blue-50 dark:border-blue-800 dark:bg-gray-800 dark:text-blue-400"
                                               title="Edit">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </a>

                                            {{-- Hapus --}}
                                            <form action="{{ route('engineering-memory.destroy', $item['id']) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus case {{ $item['case_code'] }}?');"
                                                  class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 transition hover:bg-red-100 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-400"
                                                        title="Hapus">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-4 py-12 text-center">
                                        <div class="mx-auto max-w-md space-y-2">
                                            <p class="text-sm font-semibold text-slate-700 dark:text-gray-200">
                                                Belum ada data Engineering Case
                                            </p>
                                            <p class="text-xs text-slate-500 dark:text-gray-400">
                                                Silakan tambahkan Engineering Case baru untuk mulai menyimpan pengalaman kasus lahan.
                                            </p>
                                            <div class="pt-2">
                                                <a href="{{ route('engineering-memory.create') }}"
                                                   class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700">
                                                    + Tambah Case
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Footer Pagination --}}
                <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-xs text-slate-500 sm:flex-row dark:border-gray-800 dark:text-gray-400">
                    <div>
                        Menampilkan <span class="font-semibold text-slate-700 dark:text-gray-200">{{ $cases->firstItem() ?? 0 }}</span> - <span class="font-semibold text-slate-700 dark:text-gray-200">{{ $cases->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-slate-700 dark:text-gray-200">{{ $cases->total() }}</span> data
                    </div>
                    <div>
                        {{ $cases->links() }}
                    </div>
                </div>
            </div>

            {{-- 6. Kasus Serupa dengan Kondisi Saat Ini --}}
            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-4 py-3 dark:border-blue-900/40 dark:bg-blue-950/30">
                    <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                        Kasus Serupa dengan Kondisi Saat Ini
                    </h2>
                </div>

                <div class="p-4">
                    @if(!empty($similarCases))
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                            @foreach($similarCases as $sim)
                                <div class="flex flex-col justify-between rounded-xl border border-blue-100 bg-blue-50/20 p-3.5 dark:border-gray-700 dark:bg-gray-800/40">
                                    <div class="space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-900 dark:text-white">{{ $sim['case_code'] }}</span>
                                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                                Kemiripan: {{ $sim['similarity'] }}%
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-12 gap-1 text-[11px]">
                                            <span class="col-span-4 text-slate-500 dark:text-gray-400">Komoditas</span>
                                            <span class="col-span-8 font-medium text-slate-700 dark:text-gray-200">: {{ $sim['crop'] }}</span>
                                        </div>
                                        <div class="grid grid-cols-12 gap-1 text-[11px]">
                                            <span class="col-span-4 text-slate-500 dark:text-gray-400">Fase</span>
                                            <span class="col-span-8 font-medium text-slate-700 dark:text-gray-200">: {{ $sim['growth_stage'] }}</span>
                                        </div>
                                        <div class="grid grid-cols-12 gap-1 text-[11px]">
                                            <span class="col-span-4 text-slate-500 dark:text-gray-400">Masalah</span>
                                            <span class="col-span-8 truncate text-slate-600 dark:text-gray-300" title="{{ $sim['problem'] }}">: {{ $sim['problem'] }}</span>
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click="selectById({{ $sim['id'] }})"
                                            class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-blue-600 transition hover:bg-blue-50 dark:border-blue-800 dark:bg-gray-800 dark:text-blue-400 dark:hover:bg-gray-700">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat Detail</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-blue-200 bg-blue-50/20 px-4 py-6 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-gray-800/30 dark:text-gray-400">
                            Menunggu data kasus dan pembacaan sensor untuk menampilkan kemiripan.
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- 5. Panel Detail Engineering Case (Sebelah Kanan Tabel) --}}
        <div class="xl:col-span-4 xl:sticky xl:top-6">
            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between gap-2 bg-blue-600 px-4 py-3 text-white">
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <h2 class="text-sm font-bold">Detail Engineering Case</h2>
                    </div>

                    <template x-if="selectedCase?.edit_url">
                        <a :href="selectedCase.edit_url"
                           class="rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-white/25">
                            Edit
                        </a>
                    </template>
                </div>

                <div class="space-y-4 p-4 text-xs">
                    {{-- Informasi Case & Sumber Data --}}
                    <div class="space-y-2">
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Kode Case</span>
                            <span class="col-span-7 font-bold text-slate-900 dark:text-white" x-text="': ' + (selectedCase?.case_code ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Komoditas</span>
                            <span class="col-span-7 font-semibold text-slate-900 dark:text-white" x-text="': ' + (selectedCase?.crop ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Fase Tanaman</span>
                            <span class="col-span-7 font-medium text-slate-900 dark:text-white" x-text="': ' + (selectedCase?.growth_stage ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Tanggal Case</span>
                            <span class="col-span-7 font-medium text-slate-900 dark:text-white" x-text="': ' + (selectedCase?.case_date ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Sumber Data</span>
                            <span class="col-span-7 font-medium text-slate-900 dark:text-white" x-text="': ' + (selectedCase?.sensor_source ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Waktu Snapshot</span>
                            <span class="col-span-7 font-medium text-slate-700 dark:text-gray-300" x-text="': ' + (selectedCase?.sensor_synced_at ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 items-center gap-2">
                            <span class="col-span-5 text-slate-500 dark:text-gray-400">Status</span>
                            <div class="col-span-7 flex items-center gap-1.5">
                                <span>:</span>
                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                                      x-text="selectedCase?.status ?? '-'"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Parameter Kondisi Case --}}
                    <div class="overflow-hidden rounded-xl border border-blue-100 dark:border-blue-900/40">
                        <div class="flex items-center gap-2 border-b border-blue-100 bg-blue-50/90 px-3 py-2 text-xs font-bold text-slate-900 dark:border-blue-900/40 dark:bg-blue-950/30 dark:text-white">
                            <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                            <span>Parameter Kondisi Case</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left text-[11px]">
                                <thead>
                                    <tr class="bg-blue-600 font-semibold text-white">
                                        <th class="px-2 py-2 text-center">No</th>
                                        <th class="px-2 py-2">Parameter</th>
                                        <th class="px-2 py-2 text-center">Nilai Sensor</th>
                                        <th class="px-2 py-2 text-center">Operator</th>
                                        <th class="px-2 py-2 text-center">Nilai Kondisi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                    <template x-if="selectedCase?.parameters && selectedCase.parameters.length > 0">
                                        <template x-for="(param, pIdx) in selectedCase.parameters" :key="param.id || pIdx">
                                            <tr class="bg-white dark:bg-gray-900">
                                                <td class="px-2 py-2 text-center text-slate-500" x-text="pIdx + 1"></td>
                                                <td class="px-2 py-2 font-medium text-slate-800 dark:text-gray-200" x-text="param.parameter"></td>
                                                <td class="px-2 py-2 text-center text-slate-700 dark:text-gray-300" x-text="param.actual"></td>
                                                <td class="px-2 py-2 text-center font-semibold text-slate-700 dark:text-gray-200" x-text="param.operator"></td>
                                                <td class="px-2 py-2 text-center font-semibold text-slate-900 dark:text-white" x-text="param.threshold"></td>
                                            </tr>
                                        </template>
                                    </template>
                                    <template x-if="!selectedCase?.parameters || selectedCase.parameters.length === 0">
                                        <tr>
                                            <td colspan="5" class="px-3 py-4 text-center text-slate-400 dark:text-gray-500">
                                                Belum ada parameter kondisi case.
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Masalah, Tindakan, Hasil, Performance, Feedback --}}
                    <div class="space-y-2 border-t border-slate-100 pt-3 dark:border-gray-800">
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-4 font-semibold text-slate-600 dark:text-gray-400">Masalah</span>
                            <span class="col-span-8 text-slate-800 dark:text-gray-200" x-text="': ' + (selectedCase?.problem ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-4 font-semibold text-slate-600 dark:text-gray-400">Tindakan</span>
                            <span class="col-span-8 text-slate-800 dark:text-gray-200" x-text="': ' + (selectedCase?.action ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-4 font-semibold text-slate-600 dark:text-gray-400">Hasil</span>
                            <span class="col-span-8 text-slate-800 dark:text-gray-200" x-text="': ' + (selectedCase?.result ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-4 font-semibold text-slate-600 dark:text-gray-400">Performance</span>
                            <span class="col-span-8 font-bold text-slate-900 dark:text-white" x-text="': ' + (selectedCase?.performance ?? '-')"></span>
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <span class="col-span-4 font-semibold text-slate-600 dark:text-gray-400">Feedback</span>
                            <span class="col-span-8 text-slate-800 dark:text-gray-200" x-text="': ' + (selectedCase?.feedback ?? '-')"></span>
                        </div>
                    </div>

                    {{-- Dokumentasi --}}
                    <div class="border-t border-slate-100 pt-3 dark:border-gray-800">
                        <p class="mb-2 font-semibold text-slate-600 dark:text-gray-400">Dokumentasi</p>
                        <template x-if="selectedCase?.photo">
                            <img :src="selectedCase.photo" alt="Dokumentasi Case" class="h-32 w-full rounded-xl border border-slate-200 object-cover dark:border-gray-700">
                        </template>
                        <template x-if="!selectedCase?.photo">
                            <div class="flex h-24 items-center justify-center rounded-xl border border-dashed border-blue-200 bg-blue-50/20 text-slate-400 dark:border-gray-700 dark:bg-gray-800/40">
                                Belum ada foto dokumentasi
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

</x-app-layout>
