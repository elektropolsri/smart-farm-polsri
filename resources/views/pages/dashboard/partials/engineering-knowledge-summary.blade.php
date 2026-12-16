@if (!empty($globalEngineeringKnowledge))
    @php
        $ek = $globalEngineeringKnowledge;
        $ekReasoning = $ek['engineering_reasoning'] ?? [];
        $ekFarmer = $ek['farmer_data'] ?? null;
    @endphp
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    Engineering Knowledge — Ringkasan Reasoning
                </h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Hasil evaluasi Knowledge Base, Rule Base, dan Context Reasoning dari pembacaan multisensor terbaru
                    @if ($ekFarmer && !empty($ekFarmer->jenis_tanaman))
                        &middot; Tanaman: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ ucwords($ekFarmer->jenis_tanaman) }}</span>
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if (!empty($ekReasoning['is_custom']))
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Rule Cocok
                    </span>
                @endif
                <a href="{{ route('engineering-knowledge.index') }}"
                   class="inline-flex items-center rounded-xl border border-blue-600 px-3 py-1.5 text-xs font-semibold text-blue-600 transition hover:bg-blue-50 dark:hover:bg-blue-950/40">
                    Detail Reasoning &rarr;
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="rounded-xl border border-sky-100 bg-sky-50/70 p-3.5 dark:border-sky-900/40 dark:bg-sky-950/30">
                <p class="text-xs font-bold text-sky-900 dark:text-sky-200">Analisis Parameter</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                    {{ $ekReasoning['parameter_analysis'] ?? 'Belum ada analisis parameter.' }}
                </p>
            </div>

            <div class="rounded-xl border border-purple-100 bg-purple-50/70 p-3.5 dark:border-purple-900/40 dark:bg-purple-950/30">
                <p class="text-xs font-bold text-purple-900 dark:text-purple-200">Hasil Reasoning</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                    {{ $ekReasoning['reasoning'] ?? 'Belum ada hasil reasoning.' }}
                </p>
                @if (!empty($ekReasoning['if_matched']))
                    <p class="mt-1.5 font-mono text-[11px] text-purple-700 dark:text-purple-300">
                        Rule: {{ $ekReasoning['if_matched'] }}
                    </p>
                @endif
            </div>

            <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3.5 dark:border-emerald-900/40 dark:bg-emerald-950/30">
                <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">Rekomendasi Petani</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                    {{ $ekReasoning['farmer_recommendation'] ?? 'Belum ada rekomendasi.' }}
                </p>
            </div>
        </div>
    </div>
@endif
