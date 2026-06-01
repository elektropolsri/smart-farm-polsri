<?php

namespace App\Http\Controllers;

use App\Models\AlarmLog;
use App\Models\Device;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AlarmLogController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = AlarmLog::with(['device' => function ($q) {
                $q->withTrashed()->select('id', 'name', 'unit');
            }, 'device.alarmRule']);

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
            if (!$request->filled('start_date') && !$request->filled('end_date')) {
                $query->whereDate('created_at', today());
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('sensor_html', function($log) {
                    $deviceName = $log->device->name ?? 'Deleted Sensor';
                    return '<div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center text-primary-500">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                        </div>
                        <span class="text-sm font-bold text-slate-900 dark:text-white">' . $deviceName . '</span>
                    </div>';
                })
                ->addColumn('alarm_level_html', function($log) {
                    $level = $log->alarm_level;
                    $isSafe = strtolower($level) === 'safe';
                    $color = '#64748b'; // default slate-500
                    if ($isSafe) {
                        $color = '#22c55e';
                    } else {
                        $rule = $log->device ? $log->device->alarmRule : null;
                        if ($rule && $rule->thresholds) {
                            $thresholds = is_string($rule->thresholds) ? json_decode($rule->thresholds, true) : $rule->thresholds;
                            foreach ($thresholds as $t) {
                                if (($t['label'] ?? '') === $level) {
                                    $color = $t['color'] ?? '#64748b';
                                    break;
                                }
                            }
                        }
                    }

                    return '<div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border"
                                 style="color: ' . $color . '; background-color: ' . $color . '15; border-color: ' . $color . '30;">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color: ' . $color . '; box-shadow: 0 0 8px ' . $color . '60;"></span>
                                ' . $level . '
                            </div>';
                })
                ->addColumn('value_html', function($log) {
                    $unit = $log->device->unit ?? '';
                    return '<span class="text-sm font-black text-slate-900 dark:text-white">' . $log->value . '</span>
                            <span class="text-[10px] text-slate-400 font-medium ml-0.5">' . $unit . '</span>';
                })
                ->addColumn('message_html', function($log) {
                    $message = $log->message ?? '—';
                    return '<p class="text-sm text-slate-600 dark:text-slate-400 max-w-xs truncate font-medium" title="' . htmlspecialchars($message) . '">' . $message . '</p>';
                })
                ->addColumn('timestamp', function($log) {
                    return \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s');
                })
                ->rawColumns(['sensor_html', 'alarm_level_html', 'value_html', 'message_html'])
                ->make(true);
        }

        // Default: today's data only (when no date filters are set)
        $showingToday = false;
        if (!$request->filled('start_date') && !$request->filled('end_date')) {
            $showingToday = true;
        }

        $devices = Device::select('id', 'name')->orderBy('name')->get();

        return view('pages.alarm-logs.index', compact('devices', 'showingToday'));
    }
}
