<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FertilizerMeasurementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FertilizerMeasurementController extends Controller
{
    public function store(
        Request $request,
        FertilizerMeasurementService $service
    ) {
        $request->validate([
            'dry_run' => 'sometimes|boolean',
        ]);

        $dryRun = $request->boolean('dry_run');

        $data = $request->only([
            'sample_key',
            'node_id',
            'n',
            'p',
            'k',
            'received_at',
        ]);

        $data['source'] = $dryRun ? 'simulation' : 'live';
        $data['measured_crop'] = null;

        if ($dryRun) {
            abort_unless(app()->environment('local'), 403);

            DB::beginTransaction();

            try {
                $result = $service->record($data);
            } finally {
                DB::rollBack();
            }

            return response()->json($result + ['dry_run' => true]);
        }

        $result = $service->record($data);

        return response()->json(
            $result + ['dry_run' => false],
            $result['duplicate'] ? 200 : 201
        );
    }
}