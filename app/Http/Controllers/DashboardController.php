<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $devices = Device::with(['node', 'latestReading'])
            ->orderBy('name')
            ->get();

        // Group devices by node name
        $groupedDevices = $devices->groupBy(function ($device) {
            return $device->node ? $device->node->name : 'Standalone Sensors';
        });

        // Ensure 'Standalone Sensors' is always at the bottom if it exists
        $standalone = $groupedDevices->pull('Standalone Sensors');
        if ($standalone) {
            $groupedDevices->put('Standalone Sensors', $standalone);
        }

        return view('pages.dashboard.index', compact('groupedDevices'));
    }
}
