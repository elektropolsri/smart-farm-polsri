<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;

class DashboardController extends Controller
{
    public function index()
    {
        $nodes = Node::with(['area', 'devices.latestReading'])
            ->orderBy('name')
            ->get();

        // Each dashboard card now represents one physical sensor node and may contain multiple parameters.
        $sensorCards = $nodes->map(function ($node) {
            return [
                'id' => $node->id,
                'name' => $node->name,
                'area_name' => $node->area?->name,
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
                'area_name' => null,
                'devices' => collect([$device]),
                'is_standalone' => true,
            ]);
        }

        // Group the cards by area name
        $groupedCards = $sensorCards->groupBy(function ($card) {
            return $card['area_name'] ?: 'Unassigned Area';
        })->sortKeys();

        // Ensure "Unassigned Area" is always at the bottom if it exists
        if ($groupedCards->has('Unassigned Area')) {
            $unassigned = $groupedCards->pull('Unassigned Area');
            $groupedCards->put('Unassigned Area', $unassigned);
        }

        return view('pages.dashboard.index', compact('groupedCards'));
    }
}
