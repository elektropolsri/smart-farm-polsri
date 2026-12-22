<?php

namespace App\Http\Controllers;

use App\Models\CaseParameter;
use App\Models\Device;
use App\Models\EngineeringCase;
use App\Models\Node;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EngineeringMemoryController extends Controller
{
    /**
     * Menampilkan daftar Engineering Case, ringkasan, panel detail, dan kasus serupa.
     */
    public function index(Request $request)
    {
        $stats = [
            'total' => 0,
            'stored' => 0,
            'success' => 0,
            'success_rate' => null,
        ];

        $cases = new LengthAwarePaginator([], 0, 5, 1, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        $crops = collect();
        $growthStages = collect();
        $statuses = collect();
        $similarCases = [];
        $similarityByCaseId = [];

        if (!Schema::hasTable('engineering_cases')) {
            return view('pages.engineering-memory.index', compact(
                'stats',
                'cases',
                'crops',
                'growthStages',
                'statuses',
                'similarCases',
                'similarityByCaseId'
            ));
        }

        $stats['total'] = EngineeringCase::count();
        $stats['stored'] = $stats['total'];
        $stats['success'] = EngineeringCase::whereIn('status', ['Berhasil', 'Selesai'])->count();
        $avgPerf = EngineeringCase::avg('performance');
        $stats['success_rate'] = $avgPerf !== null ? round((float) $avgPerf, 2) : null;

        $query = EngineeringCase::with(['node.area', 'parameters.device'])
            ->withCount('parameters');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('case_code', 'like', "%{$search}%")
                    ->orWhere('crop', 'like', "%{$search}%")
                    ->orWhere('variety', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('problem', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('result', 'like', "%{$search}%");
            });
        }

        if ($request->filled('crop')) {
            $query->where('crop', $request->input('crop'));
        }

        if ($request->filled('growth_stage')) {
            $query->where('growth_stage', $request->input('growth_stage'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $cases = $query->orderByDesc('id')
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

        // Hitung kemiripan nyata terhadap kondisi sensor Soil Sensor aktual jika tersedia
        $liveSnapshot = $this->getLiveSoilReferenceSnapshot();
        $allCases = EngineeringCase::with('parameters')->orderByDesc('id')->get();

        if ($liveSnapshot !== null && $allCases->isNotEmpty()) {
            $scored = [];
            foreach ($allCases as $caseItem) {
                $sim = $this->calculateSnapshotSimilarity($liveSnapshot, $caseItem);
                $similarityByCaseId[$caseItem->id] = $sim;
                if ($sim !== null) {
                    $scored[] = [
                        'id' => $caseItem->id,
                        'case_code' => $caseItem->case_code,
                        'crop' => $caseItem->crop ?? '-',
                        'growth_stage' => $caseItem->growth_stage ?? '-',
                        'problem' => $caseItem->problem ?? '-',
                        'similarity' => $sim,
                    ];
                }
            }

            usort($scored, fn (array $a, array $b) => $b['similarity'] <=> $a['similarity']);
            $similarCases = array_slice($scored, 0, 3);
        } elseif ($cases->count() > 1) {
            // Jika pembacaan sensor IoT belum tersedia, bandingkan antar-case terhadap case terbaru yang dipilih
            $referenceCase = $cases->first();
            $refFeatures = $this->extractCaseFeatureMap($referenceCase);
            $scored = [];
            foreach ($allCases as $caseItem) {
                if ($caseItem->id === $referenceCase->id) {
                    continue;
                }
                $sim = $this->calculateSnapshotSimilarity($refFeatures, $caseItem);
                if ($sim !== null) {
                    $scored[] = [
                        'id' => $caseItem->id,
                        'case_code' => $caseItem->case_code,
                        'crop' => $caseItem->crop ?? '-',
                        'growth_stage' => $caseItem->growth_stage ?? '-',
                        'problem' => $caseItem->problem ?? '-',
                        'similarity' => $sim,
                    ];
                }
            }
            usort($scored, fn (array $a, array $b) => $b['similarity'] <=> $a['similarity']);
            $similarCases = array_slice($scored, 0, 3);
        }

        return view('pages.engineering-memory.index', compact(
            'stats',
            'cases',
            'crops',
            'growthStages',
            'statuses',
            'similarCases',
            'similarityByCaseId'
        ));
    }

    /**
     * Menampilkan form Tambah Engineering Case dengan opsi Soil Sensor & device aktual.
     */
    public function create()
    {
        $soilNodes = $this->getSoilSensorNodesPayload();
        $nextCaseCodePreview = Schema::hasTable('engineering_cases')
            ? $this->peekNextCaseCode()
            : 'CASE-001';

        return view('pages.engineering-memory.create', compact('soilNodes', 'nextCaseCodePreview'));
    }

    /**
     * Menyimpan Engineering Case baru beserta snapshot sensor IoT permanen & parameter kondisi.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'crop' => 'required|string|max:100',
            'variety' => 'nullable|string|max:100',
            'growth_stage' => 'required|string|max:100',
            'location' => 'required|string|max:150',
            'case_date' => 'required|date',
            'node_id' => 'required|integer|exists:nodes,id',
            'problem' => 'required|string|max:255',
            'action' => 'required|string',
            'result' => 'required|string',
            'description' => 'nullable|string',
            'performance' => 'required|numeric|min:0|max:100',
            'feedback' => 'nullable|string',
            'status' => 'required|in:Selesai,Berhasil,Dalam Analisis,Gagal',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'parameters' => 'required|array|min:1',
            'parameters.*.device_id' => 'required|integer|exists:devices,id',
            'parameters.*.operator' => 'required|in:<,<=,=,>=,>',
            'parameters.*.threshold_value' => 'required|numeric',
        ], [
            'node_id.required' => 'Sumber Soil Sensor wajib dipilih.',
            'parameters.required' => 'Minimal harus ada satu parameter kondisi case.',
            'parameters.min' => 'Minimal harus ada satu parameter kondisi case.',
            'parameters.*.device_id.required' => 'Parameter pada setiap baris wajib dipilih.',
            'parameters.*.operator.required' => 'Operator pada setiap baris wajib dipilih.',
            'parameters.*.threshold_value.required' => 'Nilai kondisi pada setiap baris wajib diisi.',
        ]);

        $soilNode = Node::with(['area', 'devices.latestReading'])
            ->findOrFail($validated['node_id']);

        if ($this->isWeatherOrRainNode($soilNode)) {
            throw ValidationException::withMessages([
                'node_id' => 'Sumber data harus berupa Soil Sensor, bukan Weather Sensor.',
            ]);
        }

        $nodeDevicesById = $soilNode->devices->keyBy('id');

        foreach ($validated['parameters'] as $idx => $paramRow) {
            if (!$nodeDevicesById->has((int) $paramRow['device_id'])) {
                throw ValidationException::withMessages([
                    "parameters.{$idx}.device_id" => 'Device parameter harus berasal dari Soil Sensor yang dipilih.',
                ]);
            }
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('engineering-cases', 'public');
        }

        try {
            DB::transaction(function () use ($validated, $soilNode, $nodeDevicesById, $photoPath) {
                if (DB::getDriverName() === 'pgsql') {
                    DB::statement("SELECT pg_advisory_xact_lock(hashtext('engineering_cases_case_code'))");
                }

                $caseCode = $this->generateUniqueCaseCode();
                $snapshot = $this->buildNodeSnapshot($soilNode);

                $case = EngineeringCase::create([
                    'case_code' => $caseCode,
                    'node_id' => $soilNode->id,
                    'sensor_source_name' => $snapshot['sensor_source_name'],
                    'sensor_synced_at' => $snapshot['sensor_synced_at'],
                    'crop' => $validated['crop'],
                    'variety' => $validated['variety'] ?? null,
                    'growth_stage' => $validated['growth_stage'],
                    'location' => $validated['location'],
                    'case_date' => $validated['case_date'],
                    'status' => $validated['status'],
                    'temperature' => $snapshot['temperature'],
                    'humidity' => null,
                    'soil_moisture' => $snapshot['soil_moisture'],
                    'ph' => $snapshot['ph'],
                    'nitrogen' => $snapshot['nitrogen'],
                    'phosphorus' => $snapshot['phosphorus'],
                    'potassium' => $snapshot['potassium'],
                    'salinity' => $snapshot['salinity'],
                    'problem' => $validated['problem'],
                    'action' => $validated['action'],
                    'result' => $validated['result'],
                    'description' => $validated['description'] ?? null,
                    'recommendation' => $validated['feedback'] ?? null,
                    'feedback' => $validated['feedback'] ?? null,
                    'performance' => $validated['performance'],
                    'photo' => $photoPath,
                ]);

                foreach ($validated['parameters'] as $paramRow) {
                    /** @var Device $device */
                    $device = $nodeDevicesById->get((int) $paramRow['device_id']);
                    $reading = $device->latestReading;

                    CaseParameter::create([
                        'engineering_case_id' => $case->id,
                        'device_id' => $device->id,
                        'device_name' => $device->name,
                        'parameter' => $device->name,
                        'operator' => $paramRow['operator'],
                        'threshold_value' => $paramRow['threshold_value'],
                        'actual_value' => $reading?->value,
                        'unit' => $device->unit,
                        'condition' => null,
                        'sensor_synced_at' => $reading?->received_at,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            throw $e;
        }

        return redirect()
            ->route('engineering-memory.index')
            ->with('success', 'Engineering Case berhasil disimpan beserta snapshot sensor.');
    }

    /**
     * Menampilkan form Edit Engineering Case (snapshot sensor awal dipertahankan).
     */
    public function edit(EngineeringCase $engineeringCase)
    {
        $engineeringCase->load(['node.area', 'parameters.device']);

        $nodeOptions = [];
        if ($engineeringCase->node) {
            $nodeOptions = $this->deduplicateNodeDevices($engineeringCase->node);
        } else {
            $firstSoil = $this->getSoilSensorNodes()->first();
            if ($firstSoil) {
                $nodeOptions = $this->deduplicateNodeDevices($firstSoil);
            }
        }

        return view('pages.engineering-memory.edit', [
            'case' => $engineeringCase,
            'nodeDeviceOptions' => $nodeOptions,
        ]);
    }

    /**
     * Memperbarui informasi case dan parameter kondisi tanpa mengubah snapshot sensor awal.
     */
    public function update(Request $request, EngineeringCase $engineeringCase)
    {
        $validated = $request->validate([
            'crop' => 'required|string|max:100',
            'variety' => 'nullable|string|max:100',
            'growth_stage' => 'required|string|max:100',
            'location' => 'required|string|max:150',
            'case_date' => 'required|date',
            'problem' => 'required|string|max:255',
            'action' => 'required|string',
            'result' => 'required|string',
            'description' => 'nullable|string',
            'performance' => 'required|numeric|min:0|max:100',
            'feedback' => 'nullable|string',
            'status' => 'required|in:Selesai,Berhasil,Dalam Analisis,Gagal',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'parameters' => 'required|array|min:1',
            'parameters.*.id' => 'nullable|integer',
            'parameters.*.device_id' => 'nullable|integer|exists:devices,id',
            'parameters.*.operator' => 'required|in:<,<=,=,>=,>',
            'parameters.*.threshold_value' => 'required|numeric',
        ], [
            'parameters.required' => 'Minimal harus ada satu parameter kondisi case.',
            'parameters.min' => 'Minimal harus ada satu parameter kondisi case.',
        ]);

        $newPhotoPath = null;
        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')->store('engineering-cases', 'public');
        }

        $oldPhoto = $engineeringCase->photo;

        try {
            DB::transaction(function () use ($validated, $engineeringCase, $newPhotoPath) {
                $updateData = [
                    'crop' => $validated['crop'],
                    'variety' => $validated['variety'] ?? null,
                    'growth_stage' => $validated['growth_stage'],
                    'location' => $validated['location'],
                    'case_date' => $validated['case_date'],
                    'problem' => $validated['problem'],
                    'action' => $validated['action'],
                    'result' => $validated['result'],
                    'description' => $validated['description'] ?? null,
                    'recommendation' => $validated['feedback'] ?? null,
                    'feedback' => $validated['feedback'] ?? null,
                    'performance' => $validated['performance'],
                    'status' => $validated['status'],
                ];

                if ($newPhotoPath !== null) {
                    $updateData['photo'] = $newPhotoPath;
                }

                // Snapshot awal (node_id, sensor_source_name, sensor_synced_at, dan kolom sensor) tidak diubah
                $engineeringCase->update($updateData);

                $existingParams = $engineeringCase->parameters()->get()->keyBy('id');
                $keptIds = [];

                $sourceDevicesById = collect();
                if ($engineeringCase->node_id) {
                    $node = Node::with('devices.latestReading')->find($engineeringCase->node_id);
                    if ($node && !$this->isWeatherOrRainNode($node)) {
                        $sourceDevicesById = $node->devices->keyBy('id');
                    }
                }

                foreach ($validated['parameters'] as $row) {
                    $paramId = !empty($row['id']) ? (int) $row['id'] : null;

                    if ($paramId && $existingParams->has($paramId)) {
                        // Pertahankan snapshot awal (device_id, device_name, parameter, actual_value, unit, sensor_synced_at)
                        $existing = $existingParams->get($paramId);
                        $existing->update([
                            'operator' => $row['operator'],
                            'threshold_value' => $row['threshold_value'],
                        ]);
                        $keptIds[] = $existing->id;
                    } elseif (!empty($row['device_id'])) {
                        $device = $sourceDevicesById->get((int) $row['device_id'])
                            ?? Device::with('latestReading')->find((int) $row['device_id']);

                        if ($device && (!$device->node || !$this->isWeatherOrRainNode($device->node))) {
                            $reading = $device->latestReading;
                            $created = CaseParameter::create([
                                'engineering_case_id' => $engineeringCase->id,
                                'device_id' => $device->id,
                                'device_name' => $device->name,
                                'parameter' => $device->name,
                                'operator' => $row['operator'],
                                'threshold_value' => $row['threshold_value'],
                                'actual_value' => $reading?->value,
                                'unit' => $device->unit,
                                'sensor_synced_at' => $reading?->received_at,
                            ]);
                            $keptIds[] = $created->id;
                        }
                    }
                }

                $engineeringCase->parameters()
                    ->whereNotIn('id', $keptIds)
                    ->delete();
            });
        } catch (\Throwable $e) {
            if ($newPhotoPath && Storage::disk('public')->exists($newPhotoPath)) {
                Storage::disk('public')->delete($newPhotoPath);
            }
            throw $e;
        }

        if ($newPhotoPath !== null && $oldPhoto && !str_starts_with($oldPhoto, 'assets/')) {
            if (Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
        }

        return redirect()
            ->route('engineering-memory.index')
            ->with('success', 'Engineering Case berhasil diperbarui.');
    }

    /**
     * Menghapus Engineering Case beserta parameter dan foto dokumentasi (bila bukan aset bawaan).
     */
    public function destroy(EngineeringCase $engineeringCase)
    {
        if (
            $engineeringCase->photo &&
            !str_starts_with($engineeringCase->photo, 'assets/') &&
            Storage::disk('public')->exists($engineeringCase->photo)
        ) {
            Storage::disk('public')->delete($engineeringCase->photo);
        }

        $engineeringCase->delete();

        return redirect()
            ->route('engineering-memory.index')
            ->with('success', 'Engineering Case berhasil dihapus.');
    }

    /**
     * Ambil daftar node Soil Sensor saja (tidak mencampur Weather Sensor).
     */
    private function getSoilSensorNodes()
    {
        return Node::with(['area', 'devices.latestReading'])
            ->orderBy('name')
            ->get()
            ->reject(fn (Node $node) => $this->isWeatherOrRainNode($node))
            ->values();
    }

    private function isWeatherOrRainNode(Node $node): bool
    {
        $text = strtolower(trim(($node->name ?? '') . ' ' . ($node->mqtt_topic ?? '') . ' ' . ($node->area?->name ?? '')));

        return (bool) preg_match('/weather|cuaca|rain|stasiun\s*cuaca/i', $text);
    }

    /**
     * Susun payload node Soil Sensor beserta device ter-deduplikasi untuk frontend.
     */
    private function getSoilSensorNodesPayload(): array
    {
        return $this->getSoilSensorNodes()->map(function (Node $node) {
            $deviceOptions = $this->deduplicateNodeDevices($node);
            $latestAt = $node->devices
                ->pluck('latestReading.received_at')
                ->filter()
                ->max();

            $hasAnyReading = $node->devices->contains(fn (Device $d) => $d->latestReading && $d->latestReading->value !== null);

            return [
                'id' => $node->id,
                'name' => $node->name,
                'label' => $node->area?->name ? "{$node->name} – {$node->area->name}" : $node->name,
                'is_connected' => $hasAnyReading,
                'last_reading' => $latestAt
                    ? Carbon::parse($latestAt)->translatedFormat('d M Y, H:i') . ' WIB'
                    : 'Data tidak tersedia',
                'devices' => $deviceOptions,
            ];
        })->all();
    }

    /**
     * Deduplikasi device pada satu node berdasarkan nama parameter ternormalisasi (mengatasi duplikasi Nitrogen #6 & #9).
     * Memprioritaskan device yang memiliki latestReading aktual, lalu fallback deterministik berdasarkan ID terkecil.
     */
    private function deduplicateNodeDevices(Node $node): array
    {
        $grouped = [];

        foreach ($node->devices->sortBy('id') as $device) {
            $key = strtolower(trim((string) $device->name));
            if ($key === '') {
                continue;
            }
            $grouped[$key][] = $device;
        }

        $options = [];
        foreach ($grouped as $candidates) {
            usort($candidates, function (Device $a, Device $b) {
                $aHas = $a->latestReading && $a->latestReading->value !== null ? 1 : 0;
                $bHas = $b->latestReading && $b->latestReading->value !== null ? 1 : 0;

                if ($aHas !== $bHas) {
                    return $bHas <=> $aHas;
                }

                if ($aHas === 1) {
                    $aTime = $a->latestReading->received_at?->timestamp ?? 0;
                    $bTime = $b->latestReading->received_at?->timestamp ?? 0;
                    if ($aTime !== $bTime) {
                        return $bTime <=> $aTime;
                    }
                }

                return $a->id <=> $b->id;
            });

            /** @var Device $selected */
            $selected = $candidates[0];
            $reading = $selected->latestReading;
            $hasVal = $reading && $reading->value !== null;

            $options[] = [
                'device_id' => $selected->id,
                'name' => $selected->name,
                'unit' => trim((string) ($selected->unit ?? '')) ?: '-',
                'actual_value' => $hasVal ? (float) $reading->value : null,
                'actual_display' => $hasVal
                    ? rtrim(rtrim(number_format((float) $reading->value, 2, ',', '.'), '0'), ',')
                    : 'Data tidak tersedia',
                'received_at' => $reading?->received_at
                    ? Carbon::parse($reading->received_at)->translatedFormat('d M Y, H:i') . ' WIB'
                    : null,
            ];
        }

        return $options;
    }

    /**
     * Bangun snapshot sensor permanen dari satu node Soil Sensor.
     */
    private function buildNodeSnapshot(Node $node): array
    {
        $options = $this->deduplicateNodeDevices($node);
        $latestAt = $node->devices
            ->pluck('latestReading.received_at')
            ->filter()
            ->max();

        $snapshot = [
            'sensor_source_name' => $node->area?->name ? "{$node->name} – {$node->area->name}" : $node->name,
            'sensor_synced_at' => $latestAt,
            'soil_moisture' => null,
            'ph' => null,
            'nitrogen' => null,
            'phosphorus' => null,
            'potassium' => null,
            'temperature' => null,
            'salinity' => null,
        ];

        foreach ($options as $opt) {
            if ($opt['actual_value'] === null) {
                continue;
            }

            $name = strtolower(trim((string) $opt['name']));
            $val = $opt['actual_value'];

            if (str_contains($name, 'moisture') || str_contains($name, 'kelembapan tanah') || str_contains($name, 'kelembaban tanah')) {
                $snapshot['soil_moisture'] = $val;
            } elseif ($name === 'ph' || str_contains($name, 'soil ph') || str_contains($name, 'ph tanah')) {
                $snapshot['ph'] = $val;
            } elseif (str_contains($name, 'nitrogen') || preg_match('/(^|[^a-z])n($|[^a-z])/', $name)) {
                $snapshot['nitrogen'] = $val;
            } elseif (str_contains($name, 'phosphorus') || str_contains($name, 'fosfor') || preg_match('/(^|[^a-z])p($|[^a-z])/', $name)) {
                $snapshot['phosphorus'] = $val;
            } elseif (str_contains($name, 'potassium') || str_contains($name, 'kalium') || preg_match('/(^|[^a-z])k($|[^a-z])/', $name)) {
                $snapshot['potassium'] = $val;
            } elseif (str_contains($name, 'salinity') || str_contains($name, 'salinitas')) {
                $snapshot['salinity'] = $val;
            } elseif (str_contains($name, 'temperature') || str_contains($name, 'suhu')) {
                $snapshot['temperature'] = $val;
            }
        }

        return $snapshot;
    }

    private function peekNextCaseCode(): string
    {
        $codes = EngineeringCase::pluck('case_code');
        $maxNum = 0;

        foreach ($codes as $code) {
            if (preg_match('/CASE-(\d+)/i', (string) $code, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return 'CASE-' . str_pad((string) ($maxNum + 1), 3, '0', STR_PAD_LEFT);
    }

    private function generateUniqueCaseCode(): string
    {
        $codes = EngineeringCase::pluck('case_code');
        $maxNum = 0;

        foreach ($codes as $code) {
            if (preg_match('/CASE-(\d+)/i', (string) $code, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = $maxNum + 1;
        do {
            $candidate = 'CASE-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $exists = EngineeringCase::where('case_code', $candidate)->exists();
            $nextNum++;
        } while ($exists);

        return $candidate;
    }

    private function getLiveSoilReferenceSnapshot(): ?array
    {
        $firstSoil = $this->getSoilSensorNodes()->first();
        if (!$firstSoil) {
            return null;
        }

        $snap = $this->buildNodeSnapshot($firstSoil);
        $hasNumeric = false;
        foreach (['soil_moisture', 'ph', 'nitrogen', 'phosphorus', 'potassium', 'temperature', 'salinity'] as $k) {
            if ($snap[$k] !== null) {
                $hasNumeric = true;
                break;
            }
        }

        return $hasNumeric ? $snap : null;
    }

    private function extractCaseFeatureMap(EngineeringCase $case): array
    {
        return [
            'crop' => $case->crop ? strtolower(trim($case->crop)) : null,
            'growth_stage' => $case->growth_stage ? strtolower(trim($case->growth_stage)) : null,
            'soil_moisture' => $case->soil_moisture !== null ? (float) $case->soil_moisture : null,
            'ph' => $case->ph !== null ? (float) $case->ph : null,
            'nitrogen' => $case->nitrogen !== null ? (float) $case->nitrogen : null,
            'phosphorus' => $case->phosphorus !== null ? (float) $case->phosphorus : null,
            'potassium' => $case->potassium !== null ? (float) $case->potassium : null,
            'temperature' => $case->temperature !== null ? (float) $case->temperature : null,
            'salinity' => $case->salinity !== null ? (float) $case->salinity : null,
        ];
    }

    private function calculateSnapshotSimilarity(array $target, EngineeringCase $candidate): ?int
    {
        $weights = [
            'crop' => 0.20,
            'growth_stage' => 0.10,
            'soil_moisture' => 0.20,
            'ph' => 0.15,
            'nitrogen' => 0.10,
            'phosphorus' => 0.075,
            'potassium' => 0.075,
            'temperature' => 0.05,
            'salinity' => 0.05,
        ];

        $ranges = [
            'soil_moisture' => 100.0,
            'ph' => 7.0,
            'nitrogen' => 100.0,
            'phosphorus' => 100.0,
            'potassium' => 100.0,
            'temperature' => 40.0,
            'salinity' => 500.0,
        ];

        $candFeatures = $this->extractCaseFeatureMap($candidate);
        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach ($weights as $key => $weight) {
            $tVal = $target[$key] ?? null;
            $cVal = $candFeatures[$key] ?? null;

            if ($tVal === null || $tVal === '' || $cVal === null || $cVal === '') {
                continue;
            }

            if (isset($ranges[$key])) {
                $sim = max(0.0, 1.0 - (abs((float) $tVal - (float) $cVal) / $ranges[$key]));
            } else {
                $sim = strtolower(trim((string) $tVal)) === strtolower(trim((string) $cVal)) ? 1.0 : 0.0;
            }

            $weightedSum += $weight * $sim;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0.0) {
            return null;
        }

        return (int) round(($weightedSum / $totalWeight) * 100);
    }
}

