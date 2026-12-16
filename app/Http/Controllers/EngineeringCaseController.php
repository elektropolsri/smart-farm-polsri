<?php

namespace App\Http\Controllers;

use App\Models\EngineeringCase;
use App\Models\CaseParameter;
use App\Models\Device;
use App\Models\FarmerData;
use App\Services\EngineeringMemoryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EngineeringCaseController extends Controller
{
    /**
     * Menampilkan daftar Engineering Case.
     */
    public function index(Request $request, EngineeringMemoryService $memoryService)
    {
        $query = EngineeringCase::with('parameters');

        // Search
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('crop', 'like', "%{$search}%")
                    ->orWhere('problem', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('result', 'like', "%{$search}%")
                    ->orWhere('case_code', 'like', "%{$search}%");
            });
        }

        // Filter: Crop
        if ($request->filled('crop') && $request->crop !== 'Semua Tanaman') {
            $query->where('crop', $request->crop);
        }

        // Filter: Growth Stage (Fase)
        if ($request->filled('growth_stage') && $request->growth_stage !== 'Semua Fase') {
            $query->where('growth_stage', $request->growth_stage);
        }

        // Filter: Status
        if ($request->filled('status') && $request->status !== 'Semua Status') {
            $query->where('status', $request->status);
        }

        // Pagination: 5 data per page matching the reference screenshot
        $cases = $query->orderBy('case_code', 'asc')
            ->paginate(5)
            ->withQueryString();

        $crops = EngineeringCase::whereNotNull('crop')
            ->where('crop', '!=', '')
            ->distinct()
            ->orderBy('crop')
            ->pluck('crop');

        $growthStages = EngineeringCase::whereNotNull('growth_stage')
            ->where('growth_stage', '!=', '')
            ->distinct()
            ->orderBy('growth_stage')
            ->pluck('growth_stage');

        $statuses = EngineeringCase::whereNotNull('status')
            ->where('status', '!=', '')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        $allCasesPool = EngineeringCase::with('parameters')->get();
        $sensorData = $this->getLatestSensorData();
        $latestFarmer = FarmerData::latest('tanggal_pengisian')->first();
        $hasLiveSensors = count(array_filter($sensorData, fn ($v) => $v !== null)) > 0;

        $liveContext = [
            'crop' => $latestFarmer?->jenis_tanaman ? strtolower(trim($latestFarmer->jenis_tanaman)) : null,
            'soil_moisture' => $sensorData['soil_moisture'] !== null ? (float) $sensorData['soil_moisture'] : null,
            'ph' => $sensorData['ph'] !== null ? (float) $sensorData['ph'] : null,
            'temperature' => $sensorData['temperature'] !== null ? (float) $sensorData['temperature'] : null,
            'nitrogen' => $sensorData['nitrogen'] !== null ? (float) $sensorData['nitrogen'] : null,
            'phosphorus' => $sensorData['phosphorus'] !== null ? (float) $sensorData['phosphorus'] : null,
            'potassium' => $sensorData['potassium'] !== null ? (float) $sensorData['potassium'] : null,
        ];

        $similarByCaseId = [];
        $liveSimilarityByCaseId = [];
        foreach ($cases as $caseItem) {
            $topSimilar = $memoryService->retrieveSimilarCases($caseItem, $allCasesPool, 1);
            $similarByCaseId[$caseItem->id] = $topSimilar[0] ?? null;

            if ($hasLiveSensors) {
                $liveSimilarityByCaseId[$caseItem->id] = $memoryService->calculateWeightedSimilarity($liveContext, $caseItem);
            }
        }

        return view(
            'pages.engineering-memory.index',
            compact('cases', 'crops', 'growthStages', 'statuses', 'similarByCaseId', 'liveSimilarityByCaseId')
        );
    }

    /**
     * Menampilkan form tambah Engineering Case.
     *
     * Kondisi sensor diambil otomatis
     * dari pembacaan sensor terbaru.
     */
    public function create()
    {
        $sensorData = $this->getLatestSensorData();

        return view(
            'pages.engineering-memory.create',
            compact('sensorData')
        );
    }

    /**
     * Menyimpan Engineering Case baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'crop' => 'required|string|max:100',
            'variety' => 'nullable|string|max:100',
            'case_date' => 'nullable|date',
            'growth_stage' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',

            'problem' => 'required|string',
            'description' => 'nullable|string',

            'action' => 'nullable|string',
            'result' => 'nullable|string',
            'status' => 'nullable|string|max:50',

            'recommendation' => 'nullable|string',
            'performance' => 'nullable|numeric',

            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',

            // Parameter kondisi awal
            'parameters' => 'nullable|array',
            'parameters.*.parameter' => 'required|string|max:100',
            'parameters.*.operator' => 'required|in:=,<,>,<=,>=',
            'parameters.*.threshold_value' => 'required|numeric',
            'parameters.*.unit' => 'nullable|string|max:50',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Generate Case Code
        |--------------------------------------------------------------------------
        */

        $lastCase = EngineeringCase::latest('id')->first();

        if (
            $lastCase &&
            $lastCase->case_code &&
            preg_match(
                '/CASE-(\d+)/',
                $lastCase->case_code,
                $matches
            )
        ) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        $validated['case_code'] =
            'CASE-' . str_pad(
                $nextNumber,
                3,
                '0',
                STR_PAD_LEFT
            );

        /*
        |--------------------------------------------------------------------------
        | Ambil data sensor TERBARU secara otomatis
        |--------------------------------------------------------------------------
        */

        $sensorData = $this->getLatestSensorData();

        $validated['temperature'] = $sensorData['temperature'];
        $validated['humidity'] = $sensorData['humidity'];
        $validated['soil_moisture'] = $sensorData['soil_moisture'];
        $validated['ph'] = $sensorData['ph'];
        $validated['nitrogen'] = $sensorData['nitrogen'];
        $validated['phosphorus'] = $sensorData['phosphorus'];
        $validated['potassium'] = $sensorData['potassium'];

        /*
        |--------------------------------------------------------------------------
        | Upload Foto
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request
                ->file('photo')
                ->store('engineering-cases', 'public');
        }

        /*
|--------------------------------------------------------------------------
| Simpan Engineering Case
|--------------------------------------------------------------------------
*/

$case = EngineeringCase::create($validated);

/*
|--------------------------------------------------------------------------
| Simpan Parameter Kondisi Awal
|--------------------------------------------------------------------------
*/

$parameters = $request->input('parameters', []);

foreach ($parameters as $parameter) {

    if (
        empty($parameter['parameter']) ||
        empty($parameter['operator']) ||
        $parameter['threshold_value'] === null
    ) {
        continue;
    }

    CaseParameter::create([
        'engineering_case_id' => $case->id,
        'parameter' => $parameter['parameter'],
        'operator' => $parameter['operator'],
        'threshold_value' => $parameter['threshold_value'],

        // Akan diisi pada proses sinkronisasi sensor
        'actual_value' => null,

        'unit' => $parameter['unit'] ?? null,

        // Akan ditentukan berdasarkan Knowledge Base
        'condition' => null,

        'sensor_synced_at' => null,
    ]);
}

return redirect()
    ->route('engineering-cases.index')
    ->with(
        'success',
        'Engineering Case berhasil disimpan.'
    );
    }

    /**
     * Menampilkan detail Engineering Case.
     */
    public function show(EngineeringCase $case, EngineeringMemoryService $memoryService)
    {
        $case->load('parameters');

        // 1. Parameter kondisi awal dengan evaluasi Knowledge Base (fallback '-' jika sensor kosong)
        $parameters = $case->evaluated_parameters;

        // 2. Kasus Serupa (Retrieval / Weighted Similarity dari database Engineering Memory)
        $similarCases = $memoryService->retrieveSimilarCases($case, null, 3);

        // 3. Detail rekomendasi adaptif berbasis kasus & kasus serupa
        $topSimilar = $similarCases[0] ?? null;
        $recommendationData = [
            'title' => $case->action ?: ($topSimilar['action'] ?? 'Penanganan Agronomi'),
            'summary' => $case->recommendation ?: ($case->description ?: ($case->problem ?? '-')),
            'details' => [
                'Teknis' => $case->action ?? '-',
                'Hasil' => $case->result ?? '-',
                'Status' => $case->status ?? 'Berhasil',
            ],
        ];

        // 4. Metrik evaluasi performa
        $performance = [
            'success_rate' => $case->performance !== null ? (int) round((float) $case->performance) : 90,
            'accuracy' => $topSimilar['similarity'] ?? ($case->performance !== null ? (int) round((float) $case->performance) : 88),
        ];

        return view(
            'pages.engineering-memory.show',
            compact('case', 'parameters', 'similarCases', 'recommendationData', 'performance')
        );
    }

    /**
     * Menampilkan form edit.
     *
     * Data kondisi awal tidak mengambil sensor baru.
     * Yang ditampilkan adalah kondisi sensor
     * ketika case dibuat.
     */
    public function edit(EngineeringCase $case)
    {
        $case->load('parameters');

        // Parameter presets dengan default unit
        $parameterPresets = [
            'Moisture' => '%',
            'pH Tanah' => 'pH',
            'Nitrogen (N)' => 'mg/kg',
            'Potassium (K)' => 'mg/kg',
            'Phosphorus (P)' => 'mg/kg',
            'Suhu Udara' => '°C',
            'Kelembapan' => '%',
        ];

        return view(
            'pages.engineering-memory.edit',
            compact('case', 'parameterPresets')
        );
    }

    /**
     * Update Engineering Case.
     */
    public function update(
        Request $request,
        EngineeringCase $case
    ) {
        $validated = $request->validate([
            'case_code' => [
                'nullable',
                'string',
                'max:100',
                'unique:engineering_cases,case_code,' . $case->id,
            ],

            'crop' => 'required|string|max:100',
            'variety' => 'nullable|string|max:100',
            'case_date' => 'nullable|date',
            'growth_stage' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',

            'problem' => 'required|string',
            'description' => 'nullable|string',

            'action' => 'nullable|string',
            'result' => 'nullable|string',
            'status' => 'nullable|string|max:50',

            'recommendation' => 'nullable|string',
            'performance' => 'nullable|numeric',

            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',

            'parameters' => 'nullable|array',
            'parameters.*.parameter' => 'nullable|string|max:100',
            'parameters.*.operator' => 'nullable|string|max:10',
            'parameters.*.threshold_value' => 'nullable|numeric',
            'parameters.*.unit' => 'nullable|string|max:50',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Foto baru
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('photo')) {

            // Hapus foto lama jika bukan aset bawaan
            if (
                $case->photo &&
                !str_starts_with($case->photo, 'assets/') &&
                Storage::disk('public')->exists($case->photo)
            ) {
                Storage::disk('public')->delete($case->photo);
            }

            // Simpan foto baru
            $validated['photo'] = $request
                ->file('photo')
                ->store('engineering-cases', 'public');
        }

        $parameters = $request->input('parameters');
        unset($validated['parameters']);

        // Update model EngineeringCase
        $case->update($validated);

        // Update / sinkronisasi parameters kondisi awal
        if ($request->boolean('parameters_present') || $request->has('parameters')) {
            $case->parameters()->delete();

            if (is_array($parameters)) {
                foreach ($parameters as $paramData) {
                    if (
                        !empty($paramData['parameter']) &&
                        !empty($paramData['operator']) &&
                        isset($paramData['threshold_value']) &&
                        $paramData['threshold_value'] !== ''
                    ) {
                        $case->parameters()->create([
                            'parameter' => $paramData['parameter'],
                            'operator' => $paramData['operator'],
                            'threshold_value' => $paramData['threshold_value'],
                            'unit' => $paramData['unit'] ?? null,
                        ]);
                    }
                }
            }
        }

        return redirect()
            ->route('engineering-cases.show', $case->id)
            ->with(
                'success',
                'Engineering Case berhasil diperbarui.'
            );
    }

    /**
     * Hapus satu Engineering Case.
     */
    public function destroy(EngineeringCase $case)
    {
        /*
        |--------------------------------------------------------------------------
        | Hapus foto
        |--------------------------------------------------------------------------
        */

        if (
            $case->photo &&
            !str_starts_with($case->photo, 'assets/') &&
            Storage::disk('public')->exists($case->photo)
        ) {
            Storage::disk('public')->delete($case->photo);
        }

        /*
        |--------------------------------------------------------------------------
        | Hapus data case
        |--------------------------------------------------------------------------
        */

        $case->delete();

        return redirect()
            ->route('engineering-cases.index')
            ->with(
                'success',
                'Case berhasil dihapus.'
            );
    }

    /**
     * Hapus semua Engineering Case.
     */
    public function destroyAll()
    {
        /*
        |--------------------------------------------------------------------------
        | Hapus semua foto
        |--------------------------------------------------------------------------
        */

        $cases = EngineeringCase::whereNotNull('photo')->get();

        foreach ($cases as $case) {

            if (
                $case->photo &&
                !str_starts_with($case->photo, 'assets/') &&
                Storage::disk('public')->exists($case->photo)
            ) {
                Storage::disk('public')->delete($case->photo);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Hapus semua data (PostgreSQL-safe untuk relasi FK case_parameters)
        |--------------------------------------------------------------------------
        */

        CaseParameter::query()->delete();
        EngineeringCase::query()->delete();

        return redirect()
            ->route('engineering-cases.index')
            ->with(
                'success',
                'Semua case berhasil dihapus.'
            );
    }

    /**
     * ================================================================
     * MENGAMBIL SENSOR TERBARU
     * ================================================================
     *
     * Device
     *   ↓
     * latestReading
     *   ↓
     * DeviceReading
     *   ↓
     * value
     *
     * Fungsi ini hanya membaca data sensor.
     * Tidak mengubah data sensor.
     */
    private function getLatestSensorData(): array
    {
        $devices = Device::with('latestReading')
            ->get();

        $data = [
            'temperature' => null,
            'humidity' => null,
            'soil_moisture' => null,
            'ph' => null,
            'nitrogen' => null,
            'phosphorus' => null,
            'potassium' => null,
        ];

        foreach ($devices as $device) {

            if (!$device->latestReading) {
                continue;
            }

            $name = strtolower(
                trim((string) $device->name)
            );

            $value = $device->latestReading->value;

            /*
            |--------------------------------------------------------------------------
            | Soil Moisture (periksa sebelum humidity agar "kelembapan tanah" tidak tertukar)
            |--------------------------------------------------------------------------
            */

            if (
                str_contains($name, 'soil moisture') ||
                str_contains($name, 'soil_moisture') ||
                str_contains($name, 'kelembaban tanah') ||
                str_contains($name, 'kelembapan tanah') ||
                str_contains($name, 'moisture')
            ) {
                $data['soil_moisture'] = $value;
            }

            /*
            |--------------------------------------------------------------------------
            | Temperature / Suhu
            |--------------------------------------------------------------------------
            */

            elseif (
                str_contains($name, 'temperature') ||
                str_contains($name, 'suhu')
            ) {
                $data['temperature'] = $value;
            }

            /*
            |--------------------------------------------------------------------------
            | Humidity / Kelembapan Udara
            |--------------------------------------------------------------------------
            */

            elseif (
                str_contains($name, 'humidity') ||
                str_contains($name, 'kelembapan') ||
                str_contains($name, 'humid')
            ) {
                $data['humidity'] = $value;
            }

            /*
            |--------------------------------------------------------------------------
            | pH
            |--------------------------------------------------------------------------
            */

            elseif (
                $name === 'ph' ||
                str_contains($name, 'ph sensor') ||
                str_contains($name, 'soil ph')
            ) {
                $data['ph'] = $value;
            }

            /*
            |--------------------------------------------------------------------------
            | Nitrogen
            |--------------------------------------------------------------------------
            */

            elseif (
                str_contains($name, 'nitrogen') ||
                preg_match(
                    '/(^|[^a-z])n($|[^a-z])/',
                    $name
                )
            ) {
                $data['nitrogen'] = $value;
            }

            /*
            |--------------------------------------------------------------------------
            | Phosphorus
            |--------------------------------------------------------------------------
            */

            elseif (
                str_contains($name, 'phosphorus') ||
                str_contains($name, 'fosfor') ||
                preg_match(
                    '/(^|[^a-z])p($|[^a-z])/',
                    $name
                )
            ) {
                $data['phosphorus'] = $value;
            }

            /*
            |--------------------------------------------------------------------------
            | Potassium
            |--------------------------------------------------------------------------
            */

            elseif (
                str_contains($name, 'potassium') ||
                str_contains($name, 'kalium') ||
                preg_match(
                    '/(^|[^a-z])k($|[^a-z])/',
                    $name
                )
            ) {
                $data['potassium'] = $value;
            }
        }

        return $data;
    }
}