<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $nodes = Node::with(['devices.latestReading'])
            ->orderBy('name')
            ->get();

        // Each dashboard card now represents one physical sensor node and may contain multiple parameters.
        $sensorCards = $nodes->map(function ($node) {
            return [
                'id' => $node->id,
                'name' => $node->name,
                'devices' => $node->devices->sortBy('name')->values(),
                'is_standalone' => false,
            ];
        });

        $standaloneDevices = Device::with('latestReading')
            ->whereNull('node_id')
            ->orderBy('name')
            ->get();

        foreach ($standaloneDevices as $device) {
            $sensorCards->push([
                'id' => null,
                'name' => $device->name,
                'devices' => collect([$device]),
                'is_standalone' => true,
            ]);
        }

        return view('pages.dashboard.index', compact('sensorCards'));
    }
}
