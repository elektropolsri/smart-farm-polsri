<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\FarmerData;
use App\Services\EngineeringKnowledgeService;

class EngineeringKnowledgeController extends Controller
{
    public function index(EngineeringKnowledgeService $knowledgeService)
    {
        $devices = Device::with(['latestReading', 'node.area'])
            ->orderBy('name')
            ->get();

        $engineeringKnowledge =
            $knowledgeService->evaluateNodeSensors($devices);

        $farmerData =
            FarmerData::latest('tanggal_pengisian')->first();

        return view(
            'pages.engineering-knowledge.index',
            compact('engineeringKnowledge', 'farmerData')
        );
    }
}