<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $devices = Device::with('area')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Group devices by area name, use 'Tanpa Area' for devices without an area
        $groupedDevices = $devices->groupBy(function ($device) {
            return $device->area ? $device->area->name : 'Tanpa Area';
        });

        // Ensure 'Tanpa Area' is always at the bottom if it exists
        $tanpaArea = $groupedDevices->pull('Tanpa Area');
        if ($tanpaArea) {
            $groupedDevices->put('Tanpa Area', $tanpaArea);
        }

        return view('pages.dashboard.index', compact('groupedDevices'));
    }
}
