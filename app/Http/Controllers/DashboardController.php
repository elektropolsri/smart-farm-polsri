<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $view = $request->query('view', 'card');

        if (! in_array($view, ['card', 'map'], true)) {
            $view = 'card';
        }

        $nodes = Node::with(['area', 'devices.latestReading'])
            ->orderBy('name')
            ->get();

        // Each dashboard card now represents one physical sensor node and may contain multiple parameters.
        $sensorCards = $nodes->map(function ($node) {
            return [
                'id' => $node->id,
                'name' => $node->name,
                'devices' => $node->devices->sortBy('name')->values(),
                'is_standalone' => false,
                'latitude' => $node->latitude,
                'longitude' => $node->longitude,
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
                'latitude' => null,
                'longitude' => null,
            ]);
        }

        $mapNodes = $nodes
            ->filter(fn ($node) => filled($node->latitude) && filled($node->longitude))
            ->map(function ($node) {
                return [
                    'id' => $node->id,
                    'name' => $node->name,
                    'area_name' => $node->area?->name,
                    'latitude' => (float) $node->latitude,
                    'longitude' => (float) $node->longitude,
                    'detail_url' => route('nodes.show', $node->id),
                    'devices' => $node->devices->sortBy('name')->values()->map(fn ($device) => [
                        'id' => $device->id,
                        'name' => $device->name,
                        'type' => $device->type,
                        'unit' => $device->unit,
                        'latest_value' => $device->latestReading?->value !== null ? (float) $device->latestReading->value : null,
                        'latest_received_at' => $device->latestReading?->received_at?->toIso8601String(),
                    ])->values(),
                ];
            })
            ->values();

        $mapSummary = [
            'mapped_nodes' => $mapNodes->count(),
            'missing_coordinates' => $nodes->filter(fn ($node) => blank($node->latitude) || blank($node->longitude))->count(),
            'standalone_devices' => $standaloneDevices->count(),
        ];

        return view('pages.dashboard.index', compact('sensorCards', 'view', 'mapNodes', 'mapSummary'));
    }
}
