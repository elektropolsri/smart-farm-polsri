<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\FarmerData;
use App\Services\EngineeringKnowledgeService;
use Illuminate\Http\Request;

class EngineeringKnowledgeController extends Controller
{
    public function index(Request $request, EngineeringKnowledgeService $knowledgeService)
    {
        ini_set("memory_limit", "512M");
        $devices = Device::with(['latestReading', 'node.area'])
            ->orderBy('name')
            ->get();

        $engineeringKnowledge =
            $knowledgeService->evaluateNodeSensors($devices);

        $farmerData = $engineeringKnowledge['farmer_data']
            ?? FarmerData::latest('id')->first();

        if ($request->boolean('partial') || $request->ajax()) {
            return view(
                'pages.engineering-knowledge.partials.reasoning-content',
                compact('engineeringKnowledge', 'farmerData')
            );
        }

        return view(
            'pages.engineering-knowledge.index',
            compact('engineeringKnowledge', 'farmerData')
        );
    }
}