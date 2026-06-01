<?php

namespace App\Http\Controllers;

use App\Models\ConnectionLog;
use Illuminate\Http\Request;

class ConnectionLogController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ConnectionLog::query();

            // Filter by service
            if ($request->filled('service') && $request->service !== 'all') {
                $query->where('service', $request->service);
            }

            // Filter by event
            if ($request->filled('event') && $request->event !== 'all') {
                $query->where('event', $request->event);
            }

            // Filter by date range
            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            // Default: show today only when no filters are applied
            if (!$request->hasAny(['service', 'event', 'start_date', 'end_date'])) {
                $query->whereDate('created_at', now()->toDateString());
            }

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('service_html', function($log) {
                    $serviceIcons = [
                        'mqtt_client'      => '📡',
                        'websocket_server' => '🔌',
                    ];
                    $icon = $serviceIcons[$log->service] ?? '⚙️';
                    $serviceName = ucwords(str_replace('_', ' ', $log->service));
                    
                    return '<div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center text-lg">' . $icon . '</div>
                        <span class="text-sm font-bold text-slate-900 dark:text-white">' . $serviceName . '</span>
                    </div>';
                })
                ->addColumn('event_html', function($log) {
                    $eventColors = [
                        'connected'    => ['bg' => 'bg-emerald-100 dark:bg-emerald-900/30', 'text' => 'text-emerald-700 dark:text-emerald-300', 'dot' => 'bg-emerald-500'],
                        'disconnected' => ['bg' => 'bg-red-100 dark:bg-red-900/30',        'text' => 'text-red-700 dark:text-red-300',        'dot' => 'bg-red-500'],
                        'error'        => ['bg' => 'bg-red-100 dark:bg-red-900/30',        'text' => 'text-red-700 dark:text-red-300',        'dot' => 'bg-red-500'],
                        'reconnecting' => ['bg' => 'bg-amber-100 dark:bg-amber-900/30',    'text' => 'text-amber-700 dark:text-amber-300',    'dot' => 'bg-amber-500'],
                        'offline'      => ['bg' => 'bg-slate-100 dark:bg-slate-800',       'text' => 'text-slate-600 dark:text-slate-400',    'dot' => 'bg-slate-400'],
                        'shutdown'     => ['bg' => 'bg-purple-100 dark:bg-purple-900/30',  'text' => 'text-purple-700 dark:text-purple-300',  'dot' => 'bg-purple-500'],
                        'started'      => ['bg' => 'bg-blue-100 dark:bg-blue-900/30',      'text' => 'text-blue-700 dark:text-blue-300',      'dot' => 'bg-blue-500'],
                    ];
                    $color = $eventColors[$log->event] ?? ['bg' => 'bg-slate-100 dark:bg-slate-800', 'text' => 'text-slate-600 dark:text-slate-400', 'dot' => 'bg-slate-400'];
                    
                    return '<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest ' . $color['bg'] . ' ' . $color['text'] . '">
                        <span class="w-1.5 h-1.5 rounded-full ' . $color['dot'] . '"></span>
                        ' . $log->event . '
                    </div>';
                })
                ->addColumn('message_html', function($log) {
                    $message = $log->message ?? '—';
                    return '<p class="text-sm text-slate-600 dark:text-slate-400 max-w-md truncate font-medium" title="' . htmlspecialchars($message) . '">' . $message . '</p>';
                })
                ->addColumn('timestamp', function($log) {
                    return \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s');
                })
                ->rawColumns(['service_html', 'event_html', 'message_html'])
                ->make(true);
        }

        // Default: show today only when no filters are applied
        $showingToday = false;
        if (!$request->hasAny(['service', 'event', 'start_date', 'end_date'])) {
            $showingToday = true;
        }

        // Get distinct services and events for filter dropdowns
        $services = ConnectionLog::distinct()->pluck('service')->filter()->sort()->values();
        $events = ConnectionLog::distinct()->pluck('event')->filter()->sort()->values();

        return view('pages.connection-logs.index', compact('services', 'events', 'showingToday'));
    }
}
