<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;

class DeviceController extends Controller
{
    /**
     * GET /api/devices/latest
     *
     * Mengembalikan semua device yang terdaftar beserta data reading
     * terakhirnya (value, unit, type, received_at).
     *
     * Diakses oleh Mobile App via Bearer Token (Sanctum).
     */
    public function latestReadings()
    {
        $devices = Device::with(['latestReading', 'node.area'])
            ->orderBy('name')
            ->get();

        // Group devices by node name, matching the web dashboard logic
        $groupedDevices = $devices->groupBy(function ($device) {
            return $device->node ? $device->node->name : 'Standalone Sensors';
        });

        // Ensure 'Standalone Sensors' is always at the bottom if it exists
        $standalone = $groupedDevices->pull('Standalone Sensors');
        if ($standalone) {
            $groupedDevices->put('Standalone Sensors', $standalone);
        }

        // Transform the nested structure for mobile consumption
        $formattedResponse = [];
        
        foreach ($groupedDevices as $nodeName => $nodeDevices) {
            // Assume area from the first device of this node, if node exists
            $areaName = $nodeDevices->first()->node && $nodeDevices->first()->node->area 
                ? $nodeDevices->first()->node->area->name 
                : 'Unassigned Area';

            $formattedResponse[] = [
                'node_name' => $nodeName,
                'area_name' => $nodeName === 'Standalone Sensors' ? null : $areaName,
                'devices' => $nodeDevices->map(function ($device) {
                    $reading = $device->latestReading;
                    return [
                        'id'               => $device->id,
                        'name'             => $device->name,
                        'is_active'        => $device->is_active,
                        'unit'             => $device->unit,
                        'display_decimals' => $device->display_decimals,
                        'latest_reading'   => $reading ? [
                            'value'       => $reading->value,
                            'received_at' => $reading->received_at?->toIso8601String(),
                        ] : null,
                    ];
                })->values()->all(),
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Devices with latest readings fetched successfully.',
            'data'    => $formattedResponse,
        ]);
    }
}
