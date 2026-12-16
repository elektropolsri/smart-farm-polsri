<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;
use App\Services\EngineeringKnowledgeService;

class DashboardController extends Controller
{
    public function index(EngineeringKnowledgeService $knowledgeService)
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
                'is_active' => (bool) $node->is_active,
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
                'is_active' => (bool) $device->is_active,
            ]);
        }

        // Evaluate ONE global Engineering Knowledge decision combining ALL multisensors in the dashboard
        $allDevices = Device::with(['latestReading', 'node.area'])->get();
        $globalEngineeringKnowledge = null;
        try {
            $globalEngineeringKnowledge = $knowledgeService->evaluateNodeSensors($allDevices);
        } catch (\Throwable $e) {
            report($e);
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

        return view('pages.dashboard.index', compact('groupedCards', 'globalEngineeringKnowledge'));
    }
}