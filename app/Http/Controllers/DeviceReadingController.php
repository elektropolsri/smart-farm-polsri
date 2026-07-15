<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceReading;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class DeviceReadingController extends Controller
{
    public function index(Request $request)
    {
        $query = DeviceReading::with(['device' => function ($q) {
            $q->withTrashed()->with(['node' => function ($q2) {
                $q2->withTrashed();
            }]);
        }]);

        if ($request->filled('device_id') && $request->device_id !== 'all') {
            $query->where('device_id', $request->device_id);
        }

        $hasDateFilter =
            $request->filled('start_date') ||
            $request->filled('end_date');

        if ($request->filled('start_date')) {
            $query->whereDate('received_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('received_at', '<=', $request->end_date);
        }

        if (! $hasDateFilter) {
            $query->whereDate('received_at', Carbon::today());
            $showingToday = true;
        } else {
            $showingToday = false;
        }

        if ($request->ajax()) {
            return DataTables::of($query)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('device_name', function($log) {
                    $nodeName = $log->device->node->name ?? 'Unknown Node';
                    $name = $log->device->name ?? 'Deleted Device';
                    return '<span class="text-sm font-bold text-slate-900 dark:text-white">' . $nodeName . ' &raquo; ' . $name . '</span>';
                })
                ->addColumn('value', function($log) {
                    return '<span class="text-sm font-black text-slate-900 dark:text-white">' . $log->value . '</span>';
                })
                ->addColumn('unit', function($log) {
                    $unit = $log->device->unit ?? '';
                    return '<span class="text-xs text-slate-400 font-medium">' . $unit . '</span>';
                })
                ->editColumn('received_at', function($log) {
                    $date = Carbon::parse($log->received_at)->format('d/m/Y H:i:s');
                    return '<span class="font-mono text-sm text-slate-500 dark:text-slate-400">' . $date . '</span>';
                })
                ->rawColumns(['device_name', 'value', 'unit', 'received_at'])
                ->make(true);
        }

        $devices = Device::with(['node' => function($q) {
            $q->withTrashed();
        }])->get(['id', 'name', 'node_id'])->sortBy(function ($device) {
            return ($device->node->name ?? '') . ' - ' . $device->name;
        });

        return view('pages.logs.index', compact('devices', 'showingToday'));
    }

    public function filter(Request $request)
    {
        $query = DeviceReading::with(['device' => function ($q) {
            $q->withTrashed()->with(['node' => function ($q2) {
                $q2->withTrashed();
            }]);
        }]);

        if ($request->filled('device_id') && $request->device_id !== 'all') {
            $query->where('device_id', $request->device_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('received_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('received_at', '<=', $request->end_date);
        }

        if ($request->filled('period')) {
            $now = Carbon::now();

            if ($request->period === 'daily') {
                $query->whereDate('received_at', $now->toDateString());
            } elseif ($request->period === 'monthly') {
                $query->whereMonth('received_at', $now->month)
                    ->whereYear('received_at', $now->year);
            }
        }

        $logs = $query->orderBy('received_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $logs->map(function ($log, $index) {
                return [
                    'no' => $index + 1,
                    'device_name' => ($log->device->node->name ?? 'Unknown Node') . ' &raquo; ' . ($log->device->name ?? 'Deleted Device'),

                    'value' => $log->value,
                    'unit' => $log->device->unit ?? '',
                    'received_at' => Carbon::parse($log->received_at)->format('d/m/Y H:i:s'),
                    'received_at_raw' => $log->received_at
                ];
            })
        ]);
    }

    /**
     * Store sensor reading from MQTT Client (Node.js).
     * Expects: { device_id: int, value: float }
     */
    public function store(Request $request): JsonResponse
    {
        $timestamp = now();
        try {
            $deviceId = $request->input('device_id');
            $device = Device::find($deviceId);

            if (!$device) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device not found',
                ], 404);
            }

            DB::table('device_readings')->insert([
                'device_id'   => $device->id,
                'value'       => $request->input('value') ?? 0,
                'received_at' => $timestamp,
                'created_at'  => $timestamp,
                'updated_at'  => $timestamp,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Sensor data stored successfully',
            ], 201);
        } catch (\Throwable $e) {
            Log::error('Failed to store sensor data.', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to store sensor data',
                'error' => app()->isLocal() ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }
}
