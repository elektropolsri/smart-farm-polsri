<?php

namespace App\Http\Controllers;

use App\Models\ConnectionLog;
use Illuminate\Http\Request;

class ConnectionLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ConnectionLog::orderBy('created_at', 'desc');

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
        $showingToday = false;
        if (!$request->hasAny(['service', 'event', 'start_date', 'end_date'])) {
            $query->whereDate('created_at', now()->toDateString());
            $showingToday = true;
        }

        $logs = $query->get();

        // Get distinct services and events for filter dropdowns
        $services = ConnectionLog::distinct()->pluck('service')->filter()->sort()->values();
        $events = ConnectionLog::distinct()->pluck('event')->filter()->sort()->values();

        return view('pages.connection-logs.index', compact('logs', 'services', 'events', 'showingToday'));
    }
}
