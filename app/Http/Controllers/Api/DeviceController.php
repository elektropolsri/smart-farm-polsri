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
        $devices = Device::with(['latestReading'])
            ->orderBy('name')
            ->get()
            ->map(function (Device $device) {
                $reading = $device->latestReading;

                return [
                    'id'         => $device->id,
                    'name'       => $device->name,
                    'is_active'  => $device->is_active,
                    'area_id'    => $device->area_id,
                    'type'       => $device->type,
                    'unit'       => $device->unit,
                    'latest_reading' => $reading ? [
                        'value'       => $reading->value,
                        'received_at' => $reading->received_at?->toIso8601String(),
                    ] : null,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Devices with latest readings fetched successfully.',
            'data'    => $devices,
        ]);
    }
}
