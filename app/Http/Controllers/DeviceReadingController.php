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
        $selectedDeviceId = $request->device_id;
        $selectedDevice = null;
        $isRawTsSelected = false;

        if ($request->filled('device_id') && $request->device_id !== 'all') {
            $selectedDevice = Device::withTrashed()->with(['node' => function ($q) {
                $q->withTrashed();
            }])->find($selectedDeviceId);

            if ($selectedDevice && ($selectedDevice->name === 'Raw Timestamp' || $selectedDevice->value_path === 'timestamp_ms')) {
                $isRawTsSelected = true;
            }
        }

        $query = DeviceReading::with(['device' => function ($q) {
            $q->withTrashed()->with(['node' => function ($q2) {
                $q2->withTrashed();
            }]);
        }]);

        if ($isRawTsSelected && $selectedDevice->node_id) {
            $nodeDeviceIds = Device::withTrashed()->where('node_id', $selectedDevice->node_id)->pluck('id');
            $query->whereIn('device_id', $nodeDeviceIds)->whereNotNull('raw_timestamp');
        } elseif ($request->filled('device_id') && $request->device_id !== 'all') {
            $query->where('device_id', $selectedDeviceId);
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
            $readings = $query->orderBy('received_at', 'desc')->orderBy('id', 'asc')->get();
            $onlySingleRegularDevice = $request->filled('device_id') && $request->device_id !== 'all' && ! $isRawTsSelected;
            $logsCollection = $this->appendPacketRawTimestampRows(
                $readings,
                $onlySingleRegularDevice,
                $isRawTsSelected ? $selectedDevice : null
            );

            return DataTables::of($logsCollection)
                ->addIndexColumn()
                ->setRowId('id')
                ->setRowClass('group bg-white dark:bg-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all border border-slate-200 dark:border-slate-700')
                ->addColumn('device_name', function($log) {
                    if ($log->device?->node_id) {
                        $nodeName = $log->device->node->name ?? 'Unknown Node';
                        $name = $log->device->name ?? 'Deleted Device';
                        return '<span class="text-sm font-bold text-slate-900 dark:text-white">' . $nodeName . ' &raquo; ' . $name . '</span>';
                    }
                    $name = $log->device->name ?? 'Deleted Device';
                    return '<span class="text-sm font-bold text-slate-900 dark:text-white">' . $name . '</span>';
                })
                ->addColumn('value', function($log) {
                    $isRawTs = ($log->device?->name === 'Raw Timestamp' || $log->device?->value_path === 'timestamp_ms');
                    if ($isRawTs) {
                        $val = $log->raw_timestamp ? (string) $log->raw_timestamp : '—';
                        return '<span class="text-sm font-black text-slate-900 dark:text-white">' . $val . '</span>';
                    }
                    return '<span class="text-sm font-black text-slate-900 dark:text-white">' . ($log->value ?? '—') . '</span>';
                })
                ->addColumn('unit', function($log) {
                    $unit = $log->device->unit ?? '';
                    return '<span class="text-xs text-slate-400 font-medium">' . $unit . '</span>';
                })
                ->editColumn('received_at', function($log) {
                    $date = Carbon::parse($log->received_at)->format('d/m/Y H:i:s');
                    return '<span class="font-mono text-sm text-slate-500 dark:text-slate-400">' . $date . '</span>';
                })
                ->addColumn('_sort_ts', function($log) {
                    return Carbon::parse($log->received_at)->getTimestampMs();
                })
                ->order(function ($instance) use ($request) {
                    $orders = $request->input('order', []);
                    if (empty($orders)) {
                        return;
                    }
                    $colIdx = (int) ($orders[0]['column'] ?? 4);
                    $dir = strtolower($orders[0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

                    $indexed = $instance->collection->values()->map(function ($item, $idx) {
                        $item['_orig_idx'] = $idx;
                        return $item;
                    });

                    $instance->collection = $indexed->sort(function ($a, $b) use ($colIdx, $dir) {
                        $cmp = 0;
                        if ($colIdx === 4) {
                            $cmp = ($a['_sort_ts'] ?? 0) <=> ($b['_sort_ts'] ?? 0);
                        } elseif ($colIdx === 2) {
                            $va = strip_tags((string) ($a['value'] ?? ''));
                            $vb = strip_tags((string) ($b['value'] ?? ''));
                            if (is_numeric($va) && is_numeric($vb)) {
                                $cmp = (float) $va <=> (float) $vb;
                            } else {
                                $cmp = strcmp($va, $vb);
                            }
                        } elseif ($colIdx === 1) {
                            $na = html_entity_decode(strip_tags((string) ($a['device_name'] ?? '')), ENT_QUOTES, 'UTF-8');
                            $nb = html_entity_decode(strip_tags((string) ($b['device_name'] ?? '')), ENT_QUOTES, 'UTF-8');
                            $cmp = strcasecmp($na, $nb);
                        }

                        if ($cmp === 0) {
                            // Preserve packet grouping order when timestamps match
                            return ($a['_orig_idx'] ?? 0) <=> ($b['_orig_idx'] ?? 0);
                        }
                        return $dir === 'asc' ? $cmp : -$cmp;
                    })->map(function ($item) {
                        unset($item['_orig_idx'], $item['_sort_ts']);
                        return $item;
                    })->values();
                })
                ->filter(function ($instance) use ($request) {
                    $search = $request->input('search.value');
                    if ($search === null || trim($search) === '') {
                        return;
                    }
                    $term = mb_strtolower(trim($search));
                    $instance->collection = $instance->collection->filter(function ($row) use ($term) {
                        $devName = html_entity_decode(strip_tags((string) ($row['device_name'] ?? '')), ENT_QUOTES, 'UTF-8');
                        $valStr = strip_tags((string) ($row['value'] ?? ''));
                        $unitStr = strip_tags((string) ($row['unit'] ?? ''));
                        $recStr = strip_tags((string) ($row['received_at'] ?? ''));

                        $haystack = mb_strtolower($devName . ' ' . $valStr . ' ' . $unitStr . ' ' . $recStr);
                        return str_contains($haystack, $term);
                    })->values();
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
        $selectedDeviceId = $request->device_id;
        $selectedDevice = null;
        $isRawTsSelected = false;

        if ($request->filled('device_id') && $request->device_id !== 'all') {
            $selectedDevice = Device::withTrashed()->with(['node' => function ($q) {
                $q->withTrashed();
            }])->find($selectedDeviceId);

            if ($selectedDevice && ($selectedDevice->name === 'Raw Timestamp' || $selectedDevice->value_path === 'timestamp_ms')) {
                $isRawTsSelected = true;
            }
        }

        $query = DeviceReading::with(['device' => function ($q) {
            $q->withTrashed()->with(['node' => function ($q2) {
                $q2->withTrashed();
            }]);
        }]);

        if ($isRawTsSelected && $selectedDevice->node_id) {
            $nodeDeviceIds = Device::withTrashed()->where('node_id', $selectedDevice->node_id)->pluck('id');
            $query->whereIn('device_id', $nodeDeviceIds)->whereNotNull('raw_timestamp');
        } elseif ($request->filled('device_id') && $request->device_id !== 'all') {
            $query->where('device_id', $selectedDeviceId);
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

        $readings = $query->orderBy('received_at', 'desc')->orderBy('id', 'asc')->get();
        $onlySingleRegularDevice = $request->filled('device_id') && $request->device_id !== 'all' && ! $isRawTsSelected;
        $logs = $this->appendPacketRawTimestampRows(
            $readings,
            $onlySingleRegularDevice,
            $isRawTsSelected ? $selectedDevice : null
        );

        return response()->json([
            'success' => true,
            'data' => $logs->values()->map(function ($log, $index) {
                $isRawTs = ($log->device?->name === 'Raw Timestamp' || $log->device?->value_path === 'timestamp_ms');
                $val = $isRawTs
                    ? ($log->raw_timestamp ? (string) $log->raw_timestamp : '—')
                    : ($log->value ?? '—');

                $deviceLabel = $log->device?->node_id
                    ? (($log->device->node->name ?? 'Unknown Node') . ' &raquo; ' . ($log->device->name ?? 'Deleted Device'))
                    : ($log->device->name ?? 'Deleted Device');

                return [
                    'no' => $index + 1,
                    'device_name' => $deviceLabel,
                    'value' => $val,
                    'unit' => $log->device->unit ?? '',
                    'received_at' => Carbon::parse($log->received_at)->format('d/m/Y H:i:s'),
                    'received_at_raw' => $log->received_at,
                ];
            })
        ]);
    }

    /**
     * Append a single "[Node Name] » Raw Timestamp" row for each sensor packet
     * that has a stored raw_timestamp, avoiding duplicates and never creating
     * fake timestamps for historical data without raw_timestamp.
     */
    private function appendPacketRawTimestampRows($readings, bool $onlySingleRegularDevice, $selectedRawTsDevice = null)
    {
        if ($onlySingleRegularDevice) {
            return $readings;
        }

        if ($selectedRawTsDevice) {
            $seen = [];
            $result = collect();
            foreach ($readings as $reading) {
                if (empty($reading->raw_timestamp)) {
                    continue;
                }
                $nodeId = $reading->device?->node_id ?? $selectedRawTsDevice->node_id ?? 0;
                $packetKey = $nodeId . '_' . $reading->raw_timestamp;
                if (isset($seen[$packetKey])) {
                    continue;
                }
                $seen[$packetKey] = true;

                $result->push((object) [
                    'id' => 'raw_ts_' . $nodeId . '_' . $reading->raw_timestamp,
                    'device_id' => $selectedRawTsDevice->id,
                    'device' => $selectedRawTsDevice,
                    'value' => (string) $reading->raw_timestamp,
                    'raw_timestamp' => $reading->raw_timestamp,
                    'received_at' => $reading->getRawOriginal('received_at') ?? $reading->received_at,
                ]);
            }
            return $result;
        }

        // 1. Identify existing DB Raw Timestamp rows and the last reading index of each packet
        $existingDbRawTsPackets = [];
        $lastIndexByPacket = [];

        foreach ($readings as $idx => $reading) {
            if (empty($reading->raw_timestamp)) {
                continue;
            }
            $packetOwnerKey = $reading->device?->node_id
                ? ('node_' . $reading->device->node_id)
                : ('dev_' . $reading->device_id);
            $packetKey = $packetOwnerKey . '_' . $reading->raw_timestamp;
            $isRawTs = ($reading->device?->name === 'Raw Timestamp' || $reading->device?->value_path === 'timestamp_ms');

            if ($isRawTs) {
                $existingDbRawTsPackets[$packetKey] = true;
            } else {
                $lastIndexByPacket[$packetKey] = $idx;
            }
        }

        $emittedRawTsPackets = [];
        $result = collect();

        foreach ($readings as $idx => $reading) {
            $nodeId = $reading->device?->node_id;
            $packetOwnerKey = $nodeId
                ? ('node_' . $nodeId)
                : ('dev_' . $reading->device_id);
            $rawTs = $reading->raw_timestamp;
            $isRawTs = ($reading->device?->name === 'Raw Timestamp' || $reading->device?->value_path === 'timestamp_ms');

            if ($isRawTs) {
                if (empty($rawTs)) {
                    // Historical or empty Raw Timestamp device row without timestamp_ms: skip creating fake timestamp
                    continue;
                }
                $packetKey = $packetOwnerKey . '_' . $rawTs;
                if (isset($emittedRawTsPackets[$packetKey])) {
                    // Prevent duplicate Raw Timestamp rows for the same packet
                    continue;
                }
                $emittedRawTsPackets[$packetKey] = true;
                $result->push($reading);
                continue;
            }

            $result->push($reading);

            if (! empty($rawTs)) {
                $packetKey = $packetOwnerKey . '_' . $rawTs;
                if (
                    ($lastIndexByPacket[$packetKey] ?? null) === $idx
                    && ! isset($existingDbRawTsPackets[$packetKey])
                    && ! isset($emittedRawTsPackets[$packetKey])
                ) {
                    $emittedRawTsPackets[$packetKey] = true;
                    $nodeObj = $nodeId
                        ? ($reading->device->node ?? (object) ['id' => $nodeId, 'name' => 'Unknown Node'])
                        : (object) ['id' => null, 'name' => ($reading->device?->name ?? 'Standalone Device')];
                    $rawDeviceObj = (object) [
                        'id' => 'raw_ts_dev_' . $packetOwnerKey,
                        'node_id' => $nodeId ?? ('standalone_' . $reading->device_id),
                        'name' => 'Raw Timestamp',
                        'unit' => 'ms',
                        'value_path' => 'timestamp_ms',
                        'node' => $nodeObj,
                    ];

                    $result->push((object) [
                        'id' => 'raw_ts_' . $packetOwnerKey . '_' . $rawTs,
                        'device_id' => $rawDeviceObj->id,
                        'device' => $rawDeviceObj,
                        'value' => (string) $rawTs,
                        'raw_timestamp' => $rawTs,
                        'received_at' => $reading->getRawOriginal('received_at') ?? $reading->received_at,
                    ]);
                }
            }
        }

        return $result;
    }

    /**
     * Store sensor reading from MQTT Client (Node.js).
     * Expects: { device_id: int, value: float|null, raw_timestamp?: int }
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

            $rawTimestamp = $request->input('raw_timestamp');
            $value = $request->input('value');

            $isRawTsDevice = ($device->name === 'Raw Timestamp' || $device->value_path === 'timestamp_ms');
            if ($isRawTsDevice) {
                if (($rawTimestamp === null || $rawTimestamp === '' || !is_numeric($rawTimestamp)) && is_numeric($value)) {
                    $rawTimestamp = (int) $value;
                } elseif ($rawTimestamp !== null && $rawTimestamp !== '' && is_numeric($rawTimestamp)) {
                    $rawTimestamp = (int) $rawTimestamp;
                } else {
                    $rawTimestamp = null;
                }
                // Do not insert 13-digit number into decimal(10,2) column 'value' to prevent numeric overflow
                $value = null;
            } elseif ($rawTimestamp !== null && $rawTimestamp !== '' && is_numeric($rawTimestamp)) {
                $rawTimestamp = (int) $rawTimestamp;
            } else {
                $rawTimestamp = null;
            }

            DB::table('device_readings')->insert([
                'device_id'     => $device->id,
                'value'         => $value,
                'raw_timestamp' => $rawTimestamp,
                'received_at'   => $timestamp,
                'created_at'    => $timestamp,
                'updated_at'    => $timestamp,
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
