<x-app-layout>
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 pb-4 dark:border-slate-800">
        <a href="{{ route('dashboard.index', ['view' => 'card']) }}"
            class="inline-flex items-center rounded-2xl px-4 py-2.5 text-sm font-bold transition-all {{ $view === 'card' ? 'bg-primary-500 text-white shadow-lg shadow-primary-500/20' : 'border border-slate-200 bg-white text-slate-600 hover:border-primary-300 hover:text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-500/40 dark:hover:text-primary-300' }}">
            Card View
        </a>
        <a href="{{ route('dashboard.index', ['view' => 'map']) }}"
            class="inline-flex items-center rounded-2xl px-4 py-2.5 text-sm font-bold transition-all {{ $view === 'map' ? 'bg-primary-500 text-white shadow-lg shadow-primary-500/20' : 'border border-slate-200 bg-white text-slate-600 hover:border-primary-300 hover:text-primary-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-500/40 dark:hover:text-primary-300' }}">
            Map View
        </a>
    </div>

    @if ($view === 'map')
        @include('pages.dashboard.partials.map-view')
    @else
        @include('pages.dashboard.partials.card-view')
    @endif
</x-app-layout>
