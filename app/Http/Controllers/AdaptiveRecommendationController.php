<?php

namespace App\Http\Controllers;

use App\Services\AdaptiveRecommendationService;
use App\Services\EngineeringKnowledgeService;
use Illuminate\Http\Request;

class AdaptiveRecommendationController extends Controller
{
    public function index(Request $request, AdaptiveRecommendationService $cbrService)
    {
        $selectedNodeId = $request->filled('node_id') ? (int) $request->input('node_id') : null;

        // 1. Kondisi Terkini (integrasi Engineering Knowledge + IoT)
        $currentCondition = $cbrService->buildCurrentCondition($selectedNodeId);

        // 2. Retrieve Kasus Serupa (integrasi Engineering Memory)
        $retrievedCases = $cbrService->retrieveSimilarCases($currentCondition);

        // 3. Proses CBR berurutan: Retrieve -> Reuse -> Revise -> Retain
        $cbrProcess = $cbrService->buildCbrProcess($currentCondition, $retrievedCases);

        return view('pages.adaptive-recommendation.index', compact(
            'currentCondition',
            'retrievedCases',
            'cbrProcess'
        ));
    }

    public function retain(
        Request $request,
        AdaptiveRecommendationService $cbrService,
        EngineeringKnowledgeService $knowledgeService
    ) {
        $validated = $request->validate([
            'action_status' => 'required|in:Belum Dilakukan,Dalam Proses,Berhasil,Gagal',
            'applied_action' => 'required|string',
            'observation_result' => 'required|string',
            'performance' => 'required|numeric|min:0|max:100',
            'feedback' => 'nullable|string',
            'crop' => 'required|string|max:100',
            'variety' => 'nullable|string|max:100',
            'growth_stage' => 'required|string|max:100',
            'location' => 'nullable|string|max:150',
            'problem_summary' => 'required|string|max:255',
            'node_id' => 'nullable|integer|exists:nodes,id',
            'sensor_source_name' => 'nullable|string|max:150',
            'reference_case_code' => 'nullable|string|max:50',
            'reasoning_summary' => 'nullable|string',
            'sync_latest_sensors' => 'nullable|boolean',
            'post_moisture' => 'nullable|numeric|min:0|max:100',
            'post_ph' => 'nullable|numeric|min:0|max:14',
            'post_nitrogen' => 'nullable|numeric|min:0',
            'post_phosphorus' => 'nullable|numeric|min:0',
            'post_potassium' => 'nullable|numeric|min:0',
            'post_temperature' => 'nullable|numeric',
            'post_salinity' => 'nullable|numeric|min:0',
        ], [
            'action_status.required' => 'Status tindakan wajib dipilih.',
            'applied_action.required' => 'Tindakan yang diterapkan wajib diisi.',
            'observation_result.required' => 'Hasil pengamatan setelah tindakan wajib diisi.',
            'performance.required' => 'Nilai performance / keberhasilan wajib diisi.',
            'crop.required' => 'Komoditas wajib diisi sebelum menyimpan case.',
            'problem_summary.required' => 'Ringkasan masalah wajib diisi.',
        ]);

        if ($validated['action_status'] === 'Belum Dilakukan') {
            return back()
                ->withInput()
                ->withErrors([
                    'action_status' => 'Case baru hanya dapat disimpan setelah tindakan diterapkan dan dievaluasi (pilih Dalam Proses, Berhasil, atau Gagal).',
                ]);
        }

        $savedCase = $cbrService->retainAsNewCase($validated);

        return redirect()
            ->route('adaptive-recommendation.index', array_filter([
                'node_id' => $validated['node_id'] ?? null,
            ]))
            ->with('success', "Evaluasi berhasil disimpan sebagai kasus baru ({$savedCase->case_code}) di Engineering Memory tanpa mengubah riwayat kasus sebelumnya.");
    }
}
