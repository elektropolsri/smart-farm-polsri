<?php

namespace App\Http\Controllers;

use App\Models\AlarmLog;
use App\Models\Device;
use Illuminate\Http\Request;

class AlarmLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AlarmLog::with(['device' => function ($q) {
            $q->withTrashed()->select('id', 'name', 'unit', 'type');
        }])->orderBy('created_at', 'desc');

        // Filter by device
        if ($request->filled('device_id') && $request->device_id !== 'all') {
            $query->where('device_id', $request->device_id);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Default: today's data only (when no date filters are set)
        $showingToday = false;
        if (!$request->filled('start_date') && !$request->filled('end_date')) {
            $query->whereDate('created_at', today());
            $showingToday = true;
        }

        $logs = $query->get();
        $devices = Device::select('id', 'name')->orderBy('name')->get();

        return view('pages.alarm-logs.index', compact('logs', 'devices', 'showingToday'));
    }
}
