<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceReading;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TrendingController extends Controller
{
    public function index(Request $request)
    {
        $devices = Device::with(['node' => function($q) {
            $q->withTrashed();
        }])->get()->sortBy(function ($device) {
            return ($device->node->name ?? '') . ' - ' . $device->name;
        });

        $query = DeviceReading::with(['device' => function ($q) {
            $q->withTrashed()->with(['node' => function ($q2) {
                $q2->withTrashed();
            }]);
        }]);

        $selectedDevice = $request->device_id;
        if (!$selectedDevice && $devices->count() > 0) {
            $selectedDevice = $devices->first()->id;
        }

        if ($selectedDevice) {
            $query->where('device_id', $selectedDevice);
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

        if (!$hasDateFilter) {
            $query->whereDate('received_at', Carbon::today());
            $showingToday = true;
        } else {
            $showingToday = false;
        }

        $readings = $query->orderBy('received_at')->get();

        $series = $readings
            ->groupBy('device_id')
            ->map(function ($rows) {
                $device = optional($rows->first()->device);
                $deviceName = ($device->node->name ?? 'Unknown Node') . ' » ' . ($device->name ?? 'Deleted Device');
                $data = $rows->map(function ($row) {
                    return [
                        'x' => $row->received_at->getTimestamp() * 1000,
                        'y' => (float) $row->value,
                    ];
                })->values();

                return [
                    'name' => $deviceName,
                    'unit' => $device->unit ?? '',
                    'decimals' => $device->display_decimals,
                    'data' => $data,
                ];
            })
            ->values();

        return view('pages.trending.index', [
            'series' => $series,
            'showingToday' => $showingToday,
            'startDate' => $request->start_date,
            'endDate' => $request->end_date,
            'totalRecords' => $readings->count(),
            'devices' => $devices,
            'selectedDevice' => $selectedDevice,
        ]);
    }
}
