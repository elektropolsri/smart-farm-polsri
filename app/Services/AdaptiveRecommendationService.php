<?php

namespace App\Services;

use App\Models\CaseParameter;
use App\Models\Device;
use App\Models\EngineeringCase;
use App\Models\FarmerData;
use App\Models\Node;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdaptiveRecommendationService
{
    /**
     * Bobot fitur untuk perhitungan Weighted Similarity CBR.
     */
    protected array $weights = [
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

    /**
     * Rentang normalisasi jarak numerik antar parameter.
     */
    protected array $numericRanges = [
        'soil_moisture' => 100.0,
        'ph' => 7.0,
        'nitrogen' => 100.0,
        'phosphorus' => 100.0,
        'potassium' => 100.0,
        'temperature' => 40.0,
        'salinity' => 500.0,
    ];

    /**
     * Cache in-memory per request untuk potongan workbook Engineering Knowledge yang sudah difilter.
     */
    protected static array $requestKbCache = [];
    protected static array $requestRuleCache = [];

    public function __construct(
        protected EngineeringKnowledgeService $knowledgeService
    ) {
    }

    /**
     * Ambil daftar node Soil Sensor (tidak mencampur Weather Sensor).
     */
    public function getSoilSensorNodes(): Collection
    {
        return Node::with(['area', 'devices.latestReading'])
            ->orderBy('name')
            ->get()
            ->reject(fn (Node $node) => $this->isWeatherOrRainNode($node))
            ->values();
    }

    protected function isWeatherOrRainNode(Node $node): bool
    {
        $text = strtolower(trim(
            ($node->name ?? '') . ' ' . ($node->mqtt_topic ?? '') . ' ' . ($node->area?->name ?? '')
        ));

        return (bool) preg_match('/weather|cuaca|rain|stasiun\s*cuaca/i', $text);
    }

    /**
     * Bangun kondisi terkini (Current Case) dari EngineeringKnowledgeService + IoT aktual.
     */
    public function buildCurrentCondition(?int $selectedNodeId = null): array
    {
        $soilNodes = $this->getSoilSensorNodes();

        $selectedNode = null;
        if ($selectedNodeId !== null) {
            $selectedNode = $soilNodes->firstWhere('id', $selectedNodeId);
        }
        if (!$selectedNode) {
            // Prioritaskan node Soil Sensor yang memiliki devices/readings
            $selectedNode = $soilNodes->first(function (Node $node) {
                return $node->devices->contains(fn (Device $d) => $d->latestReading && $d->latestReading->value !== null);
            }) ?? $soilNodes->first(fn (Node $node) => $node->devices->isNotEmpty())
              ?? $soilNodes->first();
        }

        // Ambil seluruh device untuk evaluasi konteks lengkap EngineeringKnowledgeService (termasuk cuaca bila ada),
        // namun jika user memilih node spesifik, fokuskan sensor tanah pada node tersebut + cuaca non-soil bila ada.
        $allDevices = Device::with(['latestReading', 'node.area'])
            ->orderBy('name')
            ->get();

        $evalDevices = $allDevices;
        if ($selectedNode) {
            $evalDevices = $allDevices->filter(function (Device $device) use ($selectedNode) {
                if (!$device->node) {
                    return true;
                }
                if ($this->isWeatherOrRainNode($device->node)) {
                    return true;
                }
                return $device->node_id === $selectedNode->id;
            })->values();
        }

        $ekError = null;
        $ekResult = null;
        try {
            $this->prepareKnowledgeWorkbookForEvaluation($evalDevices);
            $ekResult = $this->knowledgeService->evaluateNodeSensors($evalDevices);
        } catch (\Throwable $e) {
            report($e);
            $ekError = 'Data Knowledge Base belum dapat dievaluasi.';
        }

        /** @var FarmerData|null $farmerData */
        $farmerData = $ekResult['farmer_data'] ?? FarmerData::latest('tanggal_pengisian')->first();
        $analyzedByKey = collect($ekResult['analyzed_sensors'] ?? [])->keyBy('param_key');
        $reasoningBlock = $ekResult['engineering_reasoning'] ?? [];
        $matchedRules = $ekResult['matched_rules'] ?? [];
        $topMatchedRule = $matchedRules[0]['rule'] ?? null;

        // Ekstrak pembacaan aktual parameter tanah dari device milik Soil Sensor terpilih (atau semua Soil Sensor)
        $soilDevices = $selectedNode
            ? $selectedNode->devices->loadMissing('latestReading')
            : $allDevices->filter(fn (Device $d) => !$d->node || !$this->isWeatherOrRainNode($d->node));

        $soilMetrics = $this->extractSoilDeviceMetrics($soilDevices, $analyzedByKey);

        $latestAt = $soilDevices
            ->pluck('latestReading.received_at')
            ->filter()
            ->max();

        $hasLiveSensors = collect($soilMetrics)->contains(fn (array $m) => $m['has_reading'] === true);

        // Status hara tanah berdasarkan klasifikasi aktual N, P, K dari Engineering Knowledge
        $nutrientStatuses = [];
        foreach (['nitrogen' => 'Nitrogen (N)', 'phosphorus' => 'Phosphorus (P)', 'potassium' => 'Potassium (K)'] as $key => $label) {
            $item = $soilMetrics[$key] ?? null;
            $nutrientStatuses[] = [
                'key' => $key,
                'label' => $label,
                'value_display' => $item ? $item['display'] : 'Data belum tersedia',
                'condition' => $item ? $item['condition'] : 'Belum Ada Data',
                'has_reading' => $item ? $item['has_reading'] : false,
            ];
        }

        $hasAnyNutrient = collect($nutrientStatuses)->contains(fn (array $n) => $n['has_reading']);
        if (!$hasAnyNutrient) {
            $soilNutrientSummary = 'Belum ada data pembacaan unsur hara N, P, dan K dari sensor IoT.';
        } else {
            $parts = [];
            foreach ($nutrientStatuses as $n) {
                if ($n['has_reading']) {
                    $parts[] = "{$n['label']}: {$n['condition']} ({$n['value_display']})";
                }
            }
            $soilNutrientSummary = implode(' | ', $parts);
        }

        // Implikasi & klasifikasi kondisi tanah murni dari EngineeringKnowledgeService
        $landClassification = !empty($reasoningBlock['land_condition'])
            ? (string) $reasoningBlock['land_condition']
            : ($hasLiveSensors
                ? 'Belum ada aturan Rule Base yang seluruh kondisinya cocok dengan pembacaan sensor saat ini.'
                : 'Belum tersedia klasifikasi kondisi tanah (menunggu data pembacaan sensor IoT).');

        $reasoningImplication = !empty($reasoningBlock['reasoning'])
            ? (string) $reasoningBlock['reasoning']
            : ($ekError ?? 'Belum ada implikasi reasoning karena data sensor belum tersedia.');

        $fertilizerRec = $topMatchedRule
            ? trim((string) ($topMatchedRule['Rekomendasi Pupuk'] ?? ''))
            : '';
        $fertilizerType = $topMatchedRule
            ? trim((string) ($topMatchedRule['Nama/Jenis Pupuk'] ?? ''))
            : '';

        $sourceLabel = $selectedNode
            ? ($selectedNode->area?->name ? "{$selectedNode->name} – {$selectedNode->area->name}" : $selectedNode->name)
            : 'Belum ada node Soil Sensor';

        return [
            'soil_nodes' => $soilNodes,
            'selected_node' => $selectedNode,
            'selected_node_id' => $selectedNode?->id,
            'source_label' => $sourceLabel,
            'has_live_sensors' => $hasLiveSensors,
            'last_reading_at' => $latestAt
                ? Carbon::parse($latestAt)->translatedFormat('d M Y, H:i') . ' WIB'
                : 'Belum ada pembacaan sensor',
            'farmer_data' => $farmerData,
            'crop' => $farmerData?->jenis_tanaman ? ucwords(trim($farmerData->jenis_tanaman)) : null,
            'variety' => $farmerData?->varietas ? ucwords(trim($farmerData->varietas)) : null,
            'location' => $farmerData?->lokasi_lahan ? ucwords(trim($farmerData->lokasi_lahan)) : null,
            'growth_stage' => 'Vegetatif',
            'soil_metrics' => $soilMetrics,
            'nutrient_statuses' => $nutrientStatuses,
            'soil_nutrient_summary' => $soilNutrientSummary,
            'land_classification' => $landClassification,
            'reasoning_implication' => $reasoningImplication,
            'parameter_analysis' => (string) ($reasoningBlock['parameter_analysis'] ?? ''),
            'farmer_recommendation' => (string) ($reasoningBlock['farmer_recommendation'] ?? ''),
            'if_matched' => $reasoningBlock['if_matched'] ?? null,
            'rule_matched' => (bool) ($reasoningBlock['is_custom'] ?? false),
            'fertilizer_recommendation' => $fertilizerRec,
            'fertilizer_type' => $fertilizerType,
            'analyzed_sensors' => $ekResult['analyzed_sensors'] ?? [],
            'ek_error' => $ekError,
        ];
    }

    /**
     * Ekstrak metrik Soil Sensor aktual (Moisture, pH, N, P, K, Temperature, Salinity) tanpa data palsu.
     */
    protected function extractSoilDeviceMetrics(Collection $devices, Collection $analyzedByKey): array
    {
        $metrics = [
            'moisture' => ['label' => 'Moisture', 'value' => null, 'unit' => '%', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
            'ph' => ['label' => 'pH', 'value' => null, 'unit' => 'pH', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
            'nitrogen' => ['label' => 'Nitrogen (N)', 'value' => null, 'unit' => 'mg/kg', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
            'phosphorus' => ['label' => 'Phosphorus (P)', 'value' => null, 'unit' => 'mg/kg', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
            'potassium' => ['label' => 'Potassium (K)', 'value' => null, 'unit' => 'mg/kg', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
            'temperature' => ['label' => 'Suhu Tanah', 'value' => null, 'unit' => '°C', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
            'salinity' => ['label' => 'Salinity', 'value' => null, 'unit' => 'mg/kg', 'display' => 'Belum ada data', 'condition' => 'Belum Ada Data', 'has_reading' => false, 'knowledge' => ''],
        ];

        $sortedDevices = $devices->sortByDesc(function (Device $d) {
            return $d->latestReading && $d->latestReading->value !== null
                ? ($d->latestReading->received_at?->timestamp ?? 1)
                : 0;
        });

        foreach ($sortedDevices as $device) {
            $reading = $device->latestReading;
            if (!$reading || $reading->value === null) {
                continue;
            }

            $name = strtolower(trim((string) $device->name));
            $val = (float) $reading->value;
            $unit = trim((string) ($device->unit ?? ''));

            $targetKey = null;
            $ekKey = null;

            if (str_contains($name, 'moisture') || str_contains($name, 'kelembapan tanah') || str_contains($name, 'kelembaban tanah')) {
                $targetKey = 'moisture';
                $ekKey = 'moisture';
            } elseif ($name === 'ph' || str_contains($name, 'soil ph') || str_contains($name, 'ph tanah')) {
                $targetKey = 'ph';
                $ekKey = 'ph';
            } elseif (str_contains($name, 'nitrogen') || preg_match('/(^|[^a-z])n($|[^a-z])/', $name)) {
                $targetKey = 'nitrogen';
                $ekKey = 'nitrogen';
            } elseif (str_contains($name, 'phosphorus') || str_contains($name, 'fosfor') || preg_match('/(^|[^a-z])p($|[^a-z])/', $name)) {
                $targetKey = 'phosphorus';
                $ekKey = 'phosphorus';
            } elseif (str_contains($name, 'potassium') || str_contains($name, 'kalium') || preg_match('/(^|[^a-z])k($|[^a-z])/', $name)) {
                $targetKey = 'potassium';
                $ekKey = 'potassium';
            } elseif (str_contains($name, 'salinity') || str_contains($name, 'salinitas')) {
                $targetKey = 'salinity';
                $ekKey = 'salinity';
            } elseif ((str_contains($name, 'temperature') || str_contains($name, 'suhu')) && !str_contains($name, 'air') && !str_contains($name, 'udara')) {
                $targetKey = 'temperature';
                $ekKey = 'soil_temperature';
            }

            if ($targetKey === null || $metrics[$targetKey]['has_reading']) {
                continue;
            }

            $kb = $analyzedByKey->get($ekKey);
            $fmtVal = rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
            $finalUnit = $unit !== '' ? $unit : $metrics[$targetKey]['unit'];

            $metrics[$targetKey] = [
                'label' => $metrics[$targetKey]['label'],
                'value' => $val,
                'unit' => $finalUnit,
                'display' => $fmtVal . ($finalUnit !== '' && $finalUnit !== 'pH' ? ' ' . $finalUnit : ''),
                'condition' => $kb['condition'] ?? 'Terbaca',
                'has_reading' => true,
                'knowledge' => $kb['knowledge'] ?? '',
                'rekomendasi_petani' => $kb['rekomendasi_petani'] ?? '',
            ];
        }

        return $metrics;
    }

    /**
     * Tahap CBR 1 — Retrieve: cari kasus serupa dari Engineering Memory.
     * Data kosong tidak dianggap memiliki kemiripan 100%.
     */
    public function retrieveSimilarCases(array $currentCondition): array
    {
        if (!Schema::hasTable('engineering_cases')) {
            return [];
        }

        $cases = EngineeringCase::with(['node.area', 'parameters'])
            ->orderByDesc('id')
            ->get();

        if ($cases->isEmpty()) {
            return [];
        }

        $metrics = $currentCondition['soil_metrics'] ?? [];
        $targetFeatures = [
            'crop' => $currentCondition['crop'] ? strtolower(trim($currentCondition['crop'])) : null,
            'growth_stage' => !empty($currentCondition['has_live_sensors']) && !empty($currentCondition['growth_stage'])
                ? strtolower(trim($currentCondition['growth_stage']))
                : null,
            'soil_moisture' => $metrics['moisture']['value'] ?? null,
            'ph' => $metrics['ph']['value'] ?? null,
            'nitrogen' => $metrics['nitrogen']['value'] ?? null,
            'phosphorus' => $metrics['phosphorus']['value'] ?? null,
            'potassium' => $metrics['potassium']['value'] ?? null,
            'temperature' => $metrics['temperature']['value'] ?? null,
            'salinity' => $metrics['salinity']['value'] ?? null,
        ];

        $retrieved = [];
        foreach ($cases as $case) {
            $simResult = $this->calculateWeightedSimilarity($targetFeatures, $case);

            $retrieved[] = [
                'id' => $case->id,
                'case_code' => $case->case_code,
                'crop' => $case->crop ?? '-',
                'variety' => $case->variety ?? '-',
                'growth_stage' => $case->growth_stage ?? '-',
                'location' => $case->location ?? '-',
                'sensor_source' => $case->sensor_source_name ?? ($case->node?->name ?? '-'),
                'case_date' => $case->case_date ? Carbon::parse($case->case_date)->translatedFormat('d M Y') : '-',
                'initial_condition' => $this->formatCaseInitialCondition($case),
                'problem' => $case->problem ?? '-',
                'action' => $case->action ?? '-',
                'result' => $case->result ?? '-',
                'performance' => $case->performance !== null
                    ? rtrim(rtrim(number_format((float) $case->performance, 2, ',', '.'), '0'), ',') . '%'
                    : '-',
                'performance_num' => $case->performance !== null ? (float) $case->performance : 0.0,
                'feedback' => $case->feedback ?? ($case->recommendation ?? ($case->description ?? '-')),
                'status' => $case->status ?? '-',
                'similarity' => $simResult['score'],
                'similarity_display' => $simResult['score'] !== null ? ($simResult['score'] . '%') : 'Tidak dapat dihitung',
                'compared_features' => $simResult['compared_features'],
                'has_numeric_overlap' => $simResult['numeric_overlap_count'] > 0,
            ];
        }

        usort($retrieved, function (array $a, array $b) {
            $sa = $a['similarity'] ?? -1;
            $sb = $b['similarity'] ?? -1;
            if ($sa !== $sb) {
                return $sb <=> $sa;
            }
            return $b['performance_num'] <=> $a['performance_num'];
        });

        // Tambahkan nomor urut setelah sorting
        foreach ($retrieved as $idx => &$item) {
            $item['no'] = $idx + 1;
        }
        unset($item);

        return $retrieved;
    }

    /**
     * Hitung kemiripan berbobot menggunakan union-weight pada fitur yang tersedia di kedua atau salah satu sisi,
     * sehingga fitur kosong tidak menghasilkan kemiripan semu 100%.
     */
    protected function calculateWeightedSimilarity(array $targetFeatures, EngineeringCase $candidate): array
    {
        $candFeatures = $this->extractCandidateFeatures($candidate);

        $weightedScore = 0.0;
        $unionWeight = 0.0;
        $comparedFeatures = [];
        $numericOverlapCount = 0;

        foreach ($this->weights as $key => $weight) {
            $tVal = $targetFeatures[$key] ?? null;
            $cVal = $candFeatures[$key] ?? null;

            $hasTarget = $tVal !== null && $tVal !== '';
            $hasCand = $cVal !== null && $cVal !== '';

            if (!$hasTarget && !$hasCand) {
                continue;
            }

            // Fitur yang ada di salah satu sisi ikut dalam penyebut unionWeight agar data kosong tidak menjadi 100%
            $unionWeight += $weight;

            if (!$hasTarget || !$hasCand) {
                continue;
            }

            if (isset($this->numericRanges[$key])) {
                $range = $this->numericRanges[$key];
                $sim = max(0.0, 1.0 - (abs((float) $tVal - (float) $cVal) / $range));
                $numericOverlapCount++;
            } else {
                $tNorm = strtolower(trim((string) $tVal));
                $cNorm = strtolower(trim((string) $cVal));
                if ($tNorm === $cNorm) {
                    $sim = 1.0;
                } elseif (str_contains($tNorm, $cNorm) || str_contains($cNorm, $tNorm)) {
                    $sim = 0.6;
                } else {
                    $sim = 0.0;
                }
            }

            $weightedScore += $weight * $sim;
            $comparedFeatures[] = $key;
        }

        if ($unionWeight <= 0.0 || empty($comparedFeatures)) {
            return [
                'score' => null,
                'compared_features' => [],
                'numeric_overlap_count' => 0,
            ];
        }

        return [
            'score' => (int) round(($weightedScore / $unionWeight) * 100),
            'compared_features' => $comparedFeatures,
            'numeric_overlap_count' => $numericOverlapCount,
        ];
    }

    protected function extractCandidateFeatures(EngineeringCase $case): array
    {
        $paramMap = [];
        if ($case->relationLoaded('parameters') && $case->parameters) {
            foreach ($case->parameters as $p) {
                $name = strtolower(trim((string) ($p->parameter ?? $p->device_name)));
                $val = $p->actual_value ?? $p->threshold_value;
                if ($name !== '' && $val !== null && $val !== '') {
                    $paramMap[$name] = (float) $val;
                }
            }
        }

        $pick = function (?string $col, array $aliases) use ($case, $paramMap): ?float {
            if ($col !== null && $case->{$col} !== null && $case->{$col} !== '') {
                return (float) $case->{$col};
            }
            foreach ($aliases as $alias) {
                if (isset($paramMap[$alias])) {
                    return $paramMap[$alias];
                }
            }
            return null;
        };

        return [
            'crop' => $case->crop ? strtolower(trim($case->crop)) : null,
            'growth_stage' => $case->growth_stage ? strtolower(trim($case->growth_stage)) : null,
            'soil_moisture' => $pick('soil_moisture', ['moisture', 'soil moisture']),
            'ph' => $pick('ph', ['ph', 'ph tanah', 'soil ph']),
            'nitrogen' => $pick('nitrogen', ['nitrogen (n)', 'nitrogen', 'n']),
            'phosphorus' => $pick('phosphorus', ['phosphorus (p)', 'phosphorus', 'fosfor', 'p']),
            'potassium' => $pick('potassium', ['potassium (k)', 'potassium', 'kalium', 'k']),
            'temperature' => $pick('temperature', ['temperature', 'suhu tanah', 'suhu']),
            'salinity' => $pick('salinity', ['salinity', 'salinitas']),
        ];
    }

    protected function formatCaseInitialCondition(EngineeringCase $case): string
    {
        $parts = [];
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');

        if ($case->soil_moisture !== null) {
            $parts[] = 'Moisture: ' . $fmt($case->soil_moisture) . '%';
        }
        if ($case->ph !== null) {
            $parts[] = 'pH: ' . $fmt($case->ph);
        }
        if ($case->nitrogen !== null) {
            $parts[] = 'N: ' . $fmt($case->nitrogen) . ' mg/kg';
        }
        if ($case->phosphorus !== null) {
            $parts[] = 'P: ' . $fmt($case->phosphorus) . ' mg/kg';
        }
        if ($case->potassium !== null) {
            $parts[] = 'K: ' . $fmt($case->potassium) . ' mg/kg';
        }
        if ($case->salinity !== null) {
            $parts[] = 'Salinity: ' . $fmt($case->salinity) . ' mg/kg';
        }
        if ($case->temperature !== null) {
            $parts[] = 'Suhu: ' . $fmt($case->temperature) . '°C';
        }

        if (empty($parts) && $case->relationLoaded('parameters') && $case->parameters->isNotEmpty()) {
            foreach ($case->parameters as $p) {
                if ($p->actual_value !== null) {
                    $parts[] = $p->parameter . ': ' . $fmt($p->actual_value) . ($p->unit ? ' ' . $p->unit : '');
                } elseif ($p->threshold_value !== null) {
                    $parts[] = $p->parameter . ' ' . ($p->operator ?: '=') . ' ' . $fmt($p->threshold_value) . ($p->unit ? ' ' . $p->unit : '');
                }
            }
        }

        return !empty($parts) ? implode(', ', $parts) : 'Data sensor awal tidak tersedia';
    }

    /**
     * Tahap CBR 2 & 3 — Reuse & Revise berdasarkan hasil Retrieve & Engineering Knowledge aktual.
     */
    public function buildCbrProcess(array $currentCondition, array $retrievedCases): array
    {
        $topCase = collect($retrievedCases)->first(function (array $c) {
            return $c['similarity'] !== null && $c['similarity'] > 0;
        });

        $hasLiveSensors = (bool) ($currentCondition['has_live_sensors'] ?? false);
        $ruleMatched = (bool) ($currentCondition['rule_matched'] ?? false);

        // 1. Retrieve summary
        $retrieveStep = [
            'status' => $topCase ? 'Tersedia' : 'Belum Tersedia',
            'total_cases' => count($retrievedCases),
            'best_case' => $topCase,
            'summary' => $topCase
                ? "Ditemukan kasus rujukan {$topCase['case_code']} ({$topCase['crop']}) dengan kemiripan {$topCase['similarity_display']}."
                : (empty($retrievedCases)
                    ? 'Belum ada data kasus tersimpan di Engineering Memory.'
                    : 'Belum ditemukan kasus yang cukup relevan dengan kondisi saat ini.'),
        ];

        // 2. Reuse summary
        $reuseStep = [
            'has_reference' => $topCase !== null,
            'case_code' => $topCase['case_code'] ?? null,
            'action' => $topCase['action'] ?? null,
            'result' => $topCase['result'] ?? null,
            'performance' => $topCase['performance'] ?? null,
            'feedback' => $topCase['feedback'] ?? null,
            'summary' => $topCase
                ? "Menggunakan pengalaman tindakan dari {$topCase['case_code']}: {$topCase['action']}."
                : 'Referensi tindakan terdahulu belum tersedia karena belum ada kasus relevan di Engineering Memory.',
        ];

        // 3. Revise summary (hanya dari data Engineering Knowledge aktual + kasus rujukan bila ada)
        $reviseActions = [];
        $adjustmentNotes = [];

        if ($hasLiveSensors) {
            foreach ($currentCondition['analyzed_sensors'] as $sensor) {
                $condLower = strtolower((string) ($sensor['condition'] ?? ''));
                $isNormal = str_contains($condLower, 'normal') || str_contains($condLower, 'optimal') || str_contains($condLower, 'netral');
                if (!$isNormal && !empty($sensor['rekomendasi_petani'])) {
                    $reviseActions[] = "{$sensor['name']} ({$sensor['condition']}): {$sensor['rekomendasi_petani']}";
                }
            }

            if (!empty($currentCondition['farmer_recommendation'])) {
                $adjustmentNotes[] = $currentCondition['farmer_recommendation'];
            }
            if (!empty($currentCondition['fertilizer_recommendation'])) {
                $adjustmentNotes[] = 'Rekomendasi Pupuk (Rule Base): ' . $currentCondition['fertilizer_recommendation'];
            }
            if (!empty($currentCondition['fertilizer_type'])) {
                $adjustmentNotes[] = 'Jenis Pupuk: ' . $currentCondition['fertilizer_type'];
            }
        }

        if (!$hasLiveSensors) {
            $reviseStatus = 'Menunggu Data Sensor';
            $reviseSummary = 'Data pembacaan sensor IoT aktual belum tersedia sehingga penyesuaian rekomendasi belum dapat disusun dari kondisi lapangan saat ini.';
            $proposedAction = $topCase ? $topCase['action'] : '';
        } elseif (!$ruleMatched && empty($reviseActions) && !$topCase) {
            $reviseStatus = 'Referensi Terbatas';
            $reviseSummary = $currentCondition['reasoning_implication'];
            $proposedAction = $currentCondition['farmer_recommendation'] ?: '';
        } else {
            $reviseStatus = 'Siap Diterapkan';
            $parts = [];
            if ($topCase) {
                $parts[] = "Tindakan dasar dari {$topCase['case_code']} ({$topCase['action']}) disesuaikan dengan kondisi aktual {$currentCondition['land_classification']}.";
            } else {
                $parts[] = "Penyesuaian disusun langsung dari hasil reasoning Engineering Knowledge ({$currentCondition['land_classification']}).";
            }
            if (!empty($currentCondition['farmer_recommendation'])) {
                $parts[] = $currentCondition['farmer_recommendation'];
            }
            $reviseSummary = implode(' ', $parts);
            $proposedAction = implode(' ', array_unique(array_filter([
                $topCase['action'] ?? null,
                $currentCondition['farmer_recommendation'] ?: null,
            ])));
        }

        $reviseStep = [
            'status' => $reviseStatus,
            'summary' => $reviseSummary,
            'adjustments' => array_values(array_unique(array_filter(array_merge($adjustmentNotes, $reviseActions)))),
            'proposed_action' => $proposedAction,
            'can_recommend' => $hasLiveSensors || $topCase !== null,
        ];

        // 4. Retain readiness
        $retainStep = [
            'status' => 'Siap Dievaluasi',
            'summary' => 'Setelah tindakan diterapkan pada lahan dan hasilnya dievaluasi, simpan sebagai kasus baru (CASE-XXX) ke Engineering Memory tanpa mengubah riwayat kasus sebelumnya.',
        ];

        return [
            'retrieve' => $retrieveStep,
            'reuse' => $reuseStep,
            'revise' => $reviseStep,
            'retain' => $retainStep,
        ];
    }

    /**
     * Tahap CBR 4 — Retain: simpan hasil evaluasi menjadi Engineering Case baru (CASE-XXX) tanpa menimpa kasus lama.
     */
    public function retainAsNewCase(array $data): EngineeringCase
    {
        return DB::transaction(function () use ($data) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SELECT pg_advisory_xact_lock(hashtext('engineering_cases_case_code'))");
            }

            $caseCode = $this->generateUniqueCaseCode();

            $statusMap = [
                'Berhasil' => 'Berhasil',
                'Gagal' => 'Gagal',
                'Dalam Proses' => 'Dalam Analisis',
            ];
            $mappedStatus = $statusMap[$data['action_status']] ?? 'Dalam Analisis';

            $soilNode = !empty($data['node_id'])
                ? Node::with(['area', 'devices.latestReading'])->find((int) $data['node_id'])
                : null;

            $sourceName = $soilNode
                ? ($soilNode->area?->name ? "{$soilNode->name} – {$soilNode->area->name}" : $soilNode->name)
                : ($data['sensor_source_name'] ?? null);

            $descriptionParts = [];
            $descriptionParts[] = 'Disimpan melalui Adaptive Recommendation (CBR) — Status tindakan: ' . $data['action_status'] . '.';
            if (!empty($data['reference_case_code'])) {
                $descriptionParts[] = 'Kasus referensi (Retrieve/Reuse): ' . $data['reference_case_code'] . '.';
            }
            if (!empty($data['reasoning_summary'])) {
                $descriptionParts[] = 'Implikasi Engineering Knowledge: ' . $data['reasoning_summary'];
            }

            $postMoisture = $data['post_moisture'] ?? null;
            $postPh = $data['post_ph'] ?? null;
            $postNitrogen = $data['post_nitrogen'] ?? null;
            $postPhosphorus = $data['post_phosphorus'] ?? null;
            $postPotassium = $data['post_potassium'] ?? null;
            $postTemperature = $data['post_temperature'] ?? null;
            $postSalinity = $data['post_salinity'] ?? null;

            $syncedAt = null;
            if (!empty($data['sync_latest_sensors']) && $soilNode) {
                $live = $this->extractSoilDeviceMetrics(
                    $soilNode->devices,
                    collect()
                );
                $postMoisture = $postMoisture ?? $live['moisture']['value'];
                $postPh = $postPh ?? $live['ph']['value'];
                $postNitrogen = $postNitrogen ?? $live['nitrogen']['value'];
                $postPhosphorus = $postPhosphorus ?? $live['phosphorus']['value'];
                $postPotassium = $postPotassium ?? $live['potassium']['value'];
                $postTemperature = $postTemperature ?? $live['temperature']['value'];
                $postSalinity = $postSalinity ?? $live['salinity']['value'];
                $syncedAt = $soilNode->devices->pluck('latestReading.received_at')->filter()->max();
            }

            $newCase = EngineeringCase::create([
                'case_code' => $caseCode,
                'node_id' => $soilNode?->id,
                'sensor_source_name' => $sourceName,
                'sensor_synced_at' => $syncedAt,
                'crop' => $data['crop'],
                'variety' => $data['variety'] ?? null,
                'growth_stage' => $data['growth_stage'],
                'location' => $data['location'] ?? '-',
                'case_date' => now()->toDateString(),
                'status' => $mappedStatus,
                'soil_moisture' => $postMoisture,
                'ph' => $postPh,
                'nitrogen' => $postNitrogen,
                'phosphorus' => $postPhosphorus,
                'potassium' => $postPotassium,
                'temperature' => $postTemperature,
                'salinity' => $postSalinity,
                'problem' => $data['problem_summary'],
                'action' => $data['applied_action'],
                'result' => $data['observation_result'],
                'description' => implode(' ', $descriptionParts),
                'recommendation' => $data['feedback'] ?? null,
                'feedback' => $data['feedback'] ?? null,
                'performance' => $data['performance'],
            ]);

            $paramDefs = [
                ['label' => 'Moisture', 'value' => $postMoisture, 'unit' => '%'],
                ['label' => 'pH', 'value' => $postPh, 'unit' => 'pH'],
                ['label' => 'Nitrogen (N)', 'value' => $postNitrogen, 'unit' => 'mg/kg'],
                ['label' => 'Phosphorus (P)', 'value' => $postPhosphorus, 'unit' => 'mg/kg'],
                ['label' => 'Potassium (K)', 'value' => $postPotassium, 'unit' => 'mg/kg'],
                ['label' => 'Temperature', 'value' => $postTemperature, 'unit' => '°C'],
                ['label' => 'Salinity', 'value' => $postSalinity, 'unit' => 'mg/kg'],
            ];

            foreach ($paramDefs as $def) {
                if ($def['value'] === null || $def['value'] === '') {
                    continue;
                }
                CaseParameter::create([
                    'engineering_case_id' => $newCase->id,
                    'device_id' => null,
                    'device_name' => $def['label'],
                    'parameter' => $def['label'],
                    'operator' => '=',
                    'threshold_value' => (float) $def['value'],
                    'actual_value' => (float) $def['value'],
                    'unit' => $def['unit'],
                    'condition' => null,
                    'sensor_synced_at' => $syncedAt ?? now(),
                ]);
            }

            return $newCase;
        });
    }

    protected function generateUniqueCaseCode(): string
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

    /**
     * Siapkan potongan workbook Engineering Knowledge yang ringkas dan ter-cache
     * sebelum memanggil EngineeringKnowledgeService::evaluateNodeSensors(),
     * agar tidak memicu PhpSpreadsheet/cache full-workbook (~194-488 MB) yang melebihi batas 128 MB.
     */
    protected function prepareKnowledgeWorkbookForEvaluation(Collection $evalDevices): void
    {
        $hasAnyReading = $evalDevices->contains(function (Device $device) {
            return $device->latestReading && $device->latestReading->value !== null;
        });

        if (!$hasAnyReading) {
            $this->injectWorkbookCacheIntoKnowledgeService([
                'knownladge base' => [],
                'rule base' => [],
                'reasoning' => [],
            ]);
            return;
        }

        $workbookPath = storage_path('app/knowledge/engineering knownladge.xlsx');
        if (!file_exists($workbookPath) || (int) @filesize($workbookPath) <= 0) {
            throw new \RuntimeException(
                'File engineering knownladge.xlsx tidak ditemukan atau kosong di storage/app/knowledge.'
            );
        }

        $farmerData = FarmerData::latest('tanggal_pengisian')->first();
        $crop = $farmerData ? (string) $farmerData->jenis_tanaman : null;
        $cropNorm = $this->normalizeCropForWorkbook($crop);

        $mtime = @filemtime($workbookPath) ?: 0;
        $size = @filesize($workbookPath) ?: 0;
        $wbSignature = md5($workbookPath . '|' . $mtime . '|' . $size);

        $kbCacheKey = 'ar_ek_kb_v1_' . $wbSignature . '_' . md5($cropNorm);
        if (isset(self::$requestKbCache[$kbCacheKey])) {
            $kbRows = self::$requestKbCache[$kbCacheKey];
        } else {
            $kbRows = Cache::remember($kbCacheKey, 86400 * 7, function () use ($workbookPath, $cropNorm) {
                return $this->streamKnowledgeBaseForCrop($workbookPath, $cropNorm);
            });
            self::$requestKbCache[$kbCacheKey] = $kbRows;
        }

        // Suntikkan Knowledge Base terlebih dahulu agar classifyReading() tidak memuat workbook penuh
        $this->injectWorkbookCacheIntoKnowledgeService([
            'knownladge base' => $kbRows,
            'rule base' => [],
            'reasoning' => [],
        ]);

        // Klasifikasikan pembacaan sensor aktif untuk membentuk kondisi pencarian Rule Base
        $observedByParam = [];
        foreach ($evalDevices as $device) {
            $reading = $device->latestReading;
            if (!$reading || $reading->value === null) {
                continue;
            }
            $paramKey = $this->knowledgeService->normalizeParamKey((string) $device->name);
            $classification = $this->knowledgeService->classifyReading(
                $paramKey,
                (float) $reading->value,
                $crop
            );
            $cond = $classification['kondisi'] ?? null;
            if ($cond !== null && trim((string) $cond) !== '') {
                $observedByParam[$paramKey][$this->normalizeConditionText((string) $cond)] = true;
            }
        }

        if (empty($observedByParam)) {
            return;
        }

        ksort($observedByParam);
        foreach ($observedByParam as &$condSet) {
            ksort($condSet);
        }
        unset($condSet);

        $condSignature = md5((string) json_encode($observedByParam));
        $evalCacheKey = 'ar_ek_eval_v1_' . $wbSignature . '_' . md5($cropNorm) . '_' . $condSignature;

        if (isset(self::$requestRuleCache[$evalCacheKey])) {
            $matchedBundle = self::$requestRuleCache[$evalCacheKey];
        } else {
            $matchedBundle = Cache::remember($evalCacheKey, 86400 * 7, function () use ($workbookPath, $cropNorm, $observedByParam) {
                return $this->streamMatchedRulesAndReasoning($workbookPath, $cropNorm, $observedByParam);
            });
            self::$requestRuleCache[$evalCacheKey] = $matchedBundle;
        }

        $this->injectWorkbookCacheIntoKnowledgeService([
            'knownladge base' => $kbRows,
            'rule base' => $matchedBundle['rule base'] ?? [],
            'reasoning' => $matchedBundle['reasoning'] ?? [],
        ]);
    }

    /**
     * Suntikkan array workbook ke properti cache in-memory EngineeringKnowledgeService pada request berjalan.
     */
    protected function injectWorkbookCacheIntoKnowledgeService(array $workbookData): void
    {
        $setter = \Closure::bind(function (array $data): void {
            $this->workbookDataCache = $data;
        }, $this->knowledgeService, EngineeringKnowledgeService::class);

        $setter($workbookData);
    }

    protected function normalizeCropForWorkbook(?string $crop): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $crop)));
    }

    protected function normalizeConditionText(string $value): string
    {
        $value = strtolower(trim($value));
        $value = (string) preg_replace('/\s+/', ' ', $value);

        return trim($value, " \t\n\r\0\x0B.");
    }

    protected function normalizeProgramText(string $program): string
    {
        $program = strtolower(trim($program));

        return (string) preg_replace('/\s+/', ' ', $program);
    }

    /**
     * Pecah kondisi IF (PROGRAM) mengikuti daftar alias EngineeringKnowledgeService.
     */
    protected function parseProgramConditionsForFilter(string $program): array
    {
        $aliases = [
            'air temperature' => 'air_temperature',
            'air humidity' => 'air_humidity',
            'soil moisture' => 'moisture',
            'soil ph' => 'ph',
            'phosphorus' => 'phosphorus',
            'potassium' => 'potassium',
            'curah hujan' => 'rainfall',
            'temperature' => 'soil_temperature',
            'nitrogen' => 'nitrogen',
            'moisture' => 'moisture',
            'rainfall' => 'rainfall',
            'fosfor' => 'phosphorus',
            'kalium' => 'potassium',
            'ph' => 'ph',
        ];

        $program = (string) preg_replace('/^IF\s+/i', '', trim($program));
        $parts = preg_split('/\s+AND\s+/i', $program) ?: [];
        $conditions = [];

        foreach ($parts as $part) {
            $part = strtolower(trim($part));
            if ($part === '') {
                continue;
            }
            $found = false;
            foreach ($aliases as $alias => $paramKey) {
                $pattern = '/^' . preg_quote($alias, '/') . '(?:\s*\([a-z]+\))?\s+(.+)$/iu';
                if (preg_match($pattern, $part, $match)) {
                    $conditions[] = [
                        'param_key' => $paramKey,
                        'condition' => $this->normalizeConditionText($match[1]),
                    ];
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return [];
            }
        }

        return $conditions;
    }

    /**
     * Streaming pembacaan sheet 'knownladge base' khusus tanaman aktif tanpa PhpSpreadsheet Cell objects.
     */
    protected function streamKnowledgeBaseForCrop(string $workbookPath, string $cropNorm): array
    {
        $meta = $this->readWorkbookSheetMetadata($workbookPath);
        $target = $meta['targets']['knownladge base'] ?? null;
        if (!$target) {
            throw new \RuntimeException("Sheet 'knownladge base' tidak ditemukan.");
        }

        $wantedIds = $this->collectSheetSharedStringIds($workbookPath, $target, range(1, 15));
        $ssMap = $meta['hasSs'] ? $this->loadSelectiveSharedStrings($workbookPath, $wantedIds) : [];
        unset($wantedIds);

        $rows = $this->streamSelectiveSheetRows(
            $workbookPath,
            $target,
            ['Tanaman', 'Parameter', 'Kondisi', 'Rentang Nilai', 'Knowledge', 'Rekomendasi Petani'],
            $cropNorm,
            $ssMap,
            $meta['hasSs']
        );

        unset($ssMap);
        gc_collect_cycles();

        return $rows;
    }

    /**
     * Streaming pembacaan sheet 'rule base' dan 'reasoning' dengan filter tanaman + kondisi sensor aktif,
     * hanya mengekstrak sharedString dari baris yang benar-benar cocok agar penggunaan RAM tetap << 128 MB.
     */
    protected function streamMatchedRulesAndReasoning(string $workbookPath, string $cropNorm, array $observedByParam): array
    {
        $meta = $this->readWorkbookSheetMetadata($workbookPath);
        $rbTarget = $meta['targets']['rule base'] ?? null;
        $rsTarget = $meta['targets']['reasoning'] ?? null;

        if (!$rbTarget || !$rsTarget) {
            throw new \RuntimeException("Sheet 'rule base' atau 'reasoning' tidak ditemukan.");
        }

        // Deteksi indeks kolom lookup (Tanaman, IF, IF (PROGRAM)) secara dinamis dari baris header
        $rbHeaderIds = $this->collectSheetSharedStringIds($workbookPath, $rbTarget, []);
        $rsHeaderIds = $this->collectSheetSharedStringIds($workbookPath, $rsTarget, []);
        $headerSsMap = $meta['hasSs'] ? $this->loadSelectiveSharedStrings($workbookPath, $rbHeaderIds + $rsHeaderIds) : [];

        $rbLookupCols = $this->detectLookupColumnIndices($workbookPath, $rbTarget, $headerSsMap, $meta['hasSs']);
        $rsLookupCols = $this->detectLookupColumnIndices($workbookPath, $rsTarget, $headerSsMap, $meta['hasSs']);
        unset($rbHeaderIds, $rsHeaderIds, $headerSsMap);

        $rbLookupIds = $this->collectSheetSharedStringIds($workbookPath, $rbTarget, $rbLookupCols);
        $rsLookupIds = $this->collectSheetSharedStringIds($workbookPath, $rsTarget, $rsLookupCols);
        $lookupSsMap = $meta['hasSs'] ? $this->loadSelectiveSharedStrings($workbookPath, $rbLookupIds + $rsLookupIds) : [];
        unset($rbLookupIds, $rsLookupIds);

        $matchedPrograms = [];
        $matchedIfs = [];
        $missingSsIds = [];

        $rbWantedCols = [
            'Tanaman',
            'IF',
            'THEN (Kondisi Lahan)',
            'Rekomendasi Pupuk',
            'Nama/Jenis Pupuk',
            'Rekomendasi Petani',
            'IF (PROGRAM)',
        ];

        $matchedRbRows = $this->streamSelectiveSheetRows(
            $workbookPath,
            $rbTarget,
            $rbWantedCols,
            $cropNorm,
            $lookupSsMap,
            $meta['hasSs'],
            function (array $row) use ($observedByParam, &$matchedPrograms, &$matchedIfs): bool {
                $prog = trim((string) ($row['IF (PROGRAM)'] ?? ''));
                if ($prog === '') {
                    return false;
                }
                $conditions = $this->parseProgramConditionsForFilter($prog);
                if (empty($conditions)) {
                    return false;
                }
                foreach ($conditions as $cond) {
                    if (empty($observedByParam[$cond['param_key']][$cond['condition']])) {
                        return false;
                    }
                }
                $matchedPrograms[$this->normalizeProgramText($prog)] = true;
                $ifTxt = trim((string) ($row['IF'] ?? ''));
                if ($ifTxt !== '') {
                    $matchedIfs[$this->normalizeProgramText($ifTxt)] = true;
                }
                return true;
            },
            $missingSsIds
        );

        $matchedRsRows = [];
        if (!empty($matchedRbRows)) {
            $rsWantedCols = [
                'Tanaman',
                'IF',
                'Reasoning',
                'THEN (Kondisi Lahan)',
                'Rekomendasi Pupuk',
                'Nama/Jenis Pupuk',
                'Rekomendasi Petani',
                'IF (PROGRAM)',
            ];

            $matchedRsRows = $this->streamSelectiveSheetRows(
                $workbookPath,
                $rsTarget,
                $rsWantedCols,
                $cropNorm,
                $lookupSsMap,
                $meta['hasSs'],
                function (array $row) use ($matchedPrograms, $matchedIfs): bool {
                    $p = $this->normalizeProgramText((string) ($row['IF (PROGRAM)'] ?? ''));
                    if ($p !== '' && isset($matchedPrograms[$p])) {
                        return true;
                    }
                    $i = $this->normalizeProgramText((string) ($row['IF'] ?? ''));
                    if ($i !== '' && isset($matchedIfs[$i])) {
                        return true;
                    }
                    return false;
                },
                $missingSsIds
            );
        }

        unset($lookupSsMap);

        if (!empty($missingSsIds) && $meta['hasSs']) {
            $extraSsMap = $this->loadSelectiveSharedStrings($workbookPath, $missingSsIds);
            $matchedRbRows = $this->hydrateSharedStringPlaceholders($matchedRbRows, $extraSsMap);
            $matchedRsRows = $this->hydrateSharedStringPlaceholders($matchedRsRows, $extraSsMap);
            unset($extraSsMap);
        } else {
            $matchedRbRows = $this->hydrateSharedStringPlaceholders($matchedRbRows, []);
            $matchedRsRows = $this->hydrateSharedStringPlaceholders($matchedRsRows, []);
        }

        gc_collect_cycles();

        return [
            'rule base' => $matchedRbRows,
            'reasoning' => $matchedRsRows,
        ];
    }

    protected function readWorkbookSheetMetadata(string $workbookPath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($workbookPath) !== true) {
            throw new \RuntimeException('Gagal membuka file workbook Engineering Knowledge.');
        }

        $wbContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $hasSs = $zip->locateName('xl/sharedStrings.xml') !== false;
        $zip->close();

        if ($wbContent === false || $relsContent === false) {
            throw new \RuntimeException('Struktur XML workbook Engineering Knowledge tidak valid.');
        }

        $wbXml = simplexml_load_string($wbContent);
        $relsXml = simplexml_load_string($relsContent);

        $relMap = [];
        foreach ($relsXml->Relationship as $rel) {
            $relMap[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $ns = $wbXml->getNamespaces(true);
        $rNs = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        $targets = [];
        foreach ($wbXml->sheets->sheet as $sh) {
            $rid = (string) $sh->attributes($rNs)['id'];
            if (!isset($relMap[$rid])) {
                continue;
            }
            $t = ltrim($relMap[$rid], '/');
            $targets[(string) $sh['name']] = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
        }

        return [
            'targets' => $targets,
            'hasSs' => $hasSs,
        ];
    }

    protected function columnIndexFromCellRef(string $cellRef): int
    {
        if (!preg_match('/^([A-Z]+)/', $cellRef, $m)) {
            return 0;
        }
        $col = $m[1];
        $idx = 0;
        for ($i = 0, $len = strlen($col); $i < $len; $i++) {
            $idx = $idx * 26 + (ord($col[$i]) - 64);
        }

        return $idx;
    }

    protected function collectSheetSharedStringIds(string $workbookPath, string $target, array $onlyCols): array
    {
        $ids = [];
        $xr = new \XMLReader();
        if (!$xr->open('zip://' . $workbookPath . '#' . $target)) {
            return [];
        }

        $rowIdx = 0;
        $cellCol = 0;
        $cellType = '';
        $inV = false;
        $valBuf = '';
        $onlyHeader = empty($onlyCols);

        while ($xr->read()) {
            $nt = $xr->nodeType;
            $ln = $xr->localName;

            if ($nt === \XMLReader::ELEMENT && $ln === 'row') {
                $rowIdx++;
                if ($onlyHeader && $rowIdx > 1) {
                    break;
                }
            } elseif ($nt === \XMLReader::ELEMENT && $ln === 'c') {
                $c = $this->columnIndexFromCellRef((string) $xr->getAttribute('r'));
                if (($rowIdx === 1 && $c >= 1 && $c <= 15) || in_array($c, $onlyCols, true)) {
                    $cellCol = $c;
                    $cellType = (string) $xr->getAttribute('t');
                } else {
                    $cellCol = 0;
                }
                $valBuf = '';
            } elseif ($cellCol > 0) {
                if ($nt === \XMLReader::ELEMENT && $ln === 'v') {
                    $inV = true;
                } elseif ($inV && ($nt === \XMLReader::TEXT || $nt === \XMLReader::CDATA)) {
                    $valBuf .= $xr->value;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'v') {
                    $inV = false;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'c') {
                    if ($cellType === 's' && $valBuf !== '') {
                        $ids[(int) $valBuf] = true;
                    }
                    $cellCol = 0;
                    $inV = false;
                }
            }
        }
        $xr->close();

        return $ids;
    }

    protected function detectLookupColumnIndices(string $workbookPath, string $target, array $headerSsMap, bool $hasSs): array
    {
        $xr = new \XMLReader();
        if (!$xr->open('zip://' . $workbookPath . '#' . $target)) {
            return [1, 2, 7, 8];
        }

        $rowIdx = 0;
        $cellCol = 0;
        $cellType = '';
        $inV = false;
        $inIs = false;
        $inT = false;
        $valBuf = '';
        $cols = [];

        while ($xr->read()) {
            $nt = $xr->nodeType;
            $ln = $xr->localName;

            if ($nt === \XMLReader::ELEMENT && $ln === 'row') {
                $rowIdx++;
                if ($rowIdx > 1) {
                    break;
                }
            } elseif ($nt === \XMLReader::ELEMENT && $ln === 'c') {
                $c = $this->columnIndexFromCellRef((string) $xr->getAttribute('r'));
                $cellCol = ($c >= 1 && $c <= 15) ? $c : 0;
                $cellType = (string) $xr->getAttribute('t');
                $valBuf = '';
            } elseif ($cellCol > 0) {
                if ($nt === \XMLReader::ELEMENT && $ln === 'v') {
                    $inV = true;
                } elseif ($nt === \XMLReader::ELEMENT && $ln === 'is') {
                    $inIs = true;
                } elseif ($inIs && $nt === \XMLReader::ELEMENT && $ln === 't') {
                    $inT = true;
                } elseif (($inV || ($inIs && $inT)) && ($nt === \XMLReader::TEXT || $nt === \XMLReader::CDATA)) {
                    $valBuf .= $xr->value;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'v') {
                    $inV = false;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 't') {
                    $inT = false;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'is') {
                    $inIs = false;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'c') {
                    $text = ($cellType === 's' && $hasSs && $valBuf !== '')
                        ? ($headerSsMap[(int) $valBuf] ?? '')
                        : $valBuf;
                    $norm = strtolower((string) preg_replace('/[^a-z0-9]/', '', trim((string) $text)));
                    if (in_array($norm, ['tanaman', 'if', 'ifprogram'], true)) {
                        $cols[] = $cellCol;
                    }
                    $cellCol = 0;
                    $inV = false;
                    $inIs = false;
                    $inT = false;
                }
            }
        }
        $xr->close();

        return !empty($cols) ? $cols : [1, 2, 7, 8];
    }

    protected function loadSelectiveSharedStrings(string $workbookPath, array $wantedIds): array
    {
        if (empty($wantedIds)) {
            return [];
        }

        $map = [];
        $xr = new \XMLReader();
        if (!$xr->open('zip://' . $workbookPath . '#xl/sharedStrings.xml')) {
            return [];
        }

        $idx = -1;
        $inSi = false;
        $inT = false;
        $inRPh = false;
        $wanted = false;
        $buf = '';

        while ($xr->read()) {
            $nt = $xr->nodeType;
            $ln = $xr->localName;

            if ($nt === \XMLReader::ELEMENT && $ln === 'si') {
                $idx++;
                $inSi = true;
                $wanted = isset($wantedIds[$idx]);
                $buf = '';
            } elseif ($wanted && $inSi && $nt === \XMLReader::ELEMENT && $ln === 'rPh') {
                $inRPh = true;
            } elseif ($wanted && $inSi && $nt === \XMLReader::END_ELEMENT && $ln === 'rPh') {
                $inRPh = false;
            } elseif ($wanted && $inSi && !$inRPh && $nt === \XMLReader::ELEMENT && $ln === 't') {
                $inT = true;
            } elseif ($wanted && $inSi && !$inRPh && $nt === \XMLReader::END_ELEMENT && $ln === 't') {
                $inT = false;
            } elseif ($wanted && $inSi && $inT && ($nt === \XMLReader::TEXT || $nt === \XMLReader::CDATA || $nt === \XMLReader::SIGNIFICANT_WHITESPACE)) {
                $buf .= $xr->value;
            } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'si') {
                if ($wanted) {
                    $map[$idx] = $buf;
                }
                $inSi = false;
                $inT = false;
                $inRPh = false;
                $wanted = false;
            }
        }
        $xr->close();

        return $map;
    }

    protected function streamSelectiveSheetRows(
        string $workbookPath,
        string $target,
        array $wantedCols,
        string $cropNorm,
        array $ssMap,
        bool $hasSs,
        ?callable $rowFilter = null,
        ?array &$missingSsIds = null
    ): array {
        $xr = new \XMLReader();
        if (!$xr->open('zip://' . $workbookPath . '#' . $target)) {
            return [];
        }

        $isHeaderRow = true;
        $colToHeader = [];
        $tanamanColIdx = null;
        $currRow = [];
        $currRawSs = [];
        $cellCol = 0;
        $cellType = '';
        $inV = false;
        $inIs = false;
        $inT = false;
        $inRPh = false;
        $valBuf = '';
        $rows = [];

        while ($xr->read()) {
            $nt = $xr->nodeType;
            $ln = $xr->localName;

            if ($nt === \XMLReader::ELEMENT && $ln === 'row') {
                $currRow = [];
                $currRawSs = [];
            } elseif ($nt === \XMLReader::ELEMENT && $ln === 'c') {
                $c = $this->columnIndexFromCellRef((string) $xr->getAttribute('r'));
                if ($c >= 1 && $c <= 15) {
                    $cellCol = $c;
                    $cellType = (string) $xr->getAttribute('t');
                } else {
                    $cellCol = 0;
                }
                $valBuf = '';
            } elseif ($cellCol > 0) {
                if ($nt === \XMLReader::ELEMENT && $ln === 'v') {
                    $inV = true;
                } elseif ($nt === \XMLReader::ELEMENT && $ln === 'is') {
                    $inIs = true;
                } elseif ($inIs && $nt === \XMLReader::ELEMENT && $ln === 'rPh') {
                    $inRPh = true;
                } elseif ($inIs && $nt === \XMLReader::END_ELEMENT && $ln === 'rPh') {
                    $inRPh = false;
                } elseif ($inIs && !$inRPh && $nt === \XMLReader::ELEMENT && $ln === 't') {
                    $inT = true;
                } elseif ($inIs && !$inRPh && $nt === \XMLReader::END_ELEMENT && $ln === 't') {
                    $inT = false;
                } elseif (($inV || ($inIs && $inT)) && ($nt === \XMLReader::TEXT || $nt === \XMLReader::CDATA || $nt === \XMLReader::SIGNIFICANT_WHITESPACE)) {
                    $valBuf .= $xr->value;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'v') {
                    $inV = false;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'is') {
                    $inIs = false;
                    $inT = false;
                    $inRPh = false;
                } elseif ($nt === \XMLReader::END_ELEMENT && $ln === 'c') {
                    if ($cellType === 's' && $valBuf !== '' && $hasSs) {
                        $sid = (int) $valBuf;
                        if (isset($ssMap[$sid])) {
                            $currRow[$cellCol] = $ssMap[$sid];
                        } else {
                            $currRawSs[$cellCol] = $sid;
                        }
                    } elseif ($cellType === 'b') {
                        $currRow[$cellCol] = ($valBuf === '1');
                    } elseif ($valBuf !== '') {
                        $currRow[$cellCol] = $valBuf;
                    }
                    $cellCol = 0;
                    $inV = false;
                    $inIs = false;
                    $inT = false;
                    $inRPh = false;
                }
            }

            if ($nt === \XMLReader::END_ELEMENT && $ln === 'row') {
                if ($isHeaderRow) {
                    foreach ($currRow as $cIdx => $hVal) {
                        $h = trim((string) $hVal);
                        if ($h === '') {
                            continue;
                        }
                        if (in_array($h, $wantedCols, true)) {
                            $colToHeader[$cIdx] = $h;
                        }
                        if (strtolower($h) === 'tanaman') {
                            $tanamanColIdx = $cIdx;
                        }
                    }
                    $isHeaderRow = false;
                } else {
                    if ($tanamanColIdx !== null && isset($currRow[$tanamanColIdx])) {
                        $rc = trim((string) $currRow[$tanamanColIdx]);
                        if ($rc !== '' && ($cropNorm === '' || $this->normalizeCropForWorkbook($rc) !== $cropNorm)) {
                            continue;
                        }
                    }

                    $record = [];
                    $hasValue = false;
                    foreach ($colToHeader as $cIdx => $hName) {
                        if (array_key_exists($cIdx, $currRow)) {
                            $record[$hName] = $currRow[$cIdx];
                            if (trim((string) $currRow[$cIdx]) !== '') {
                                $hasValue = true;
                            }
                        } elseif (isset($currRawSs[$cIdx])) {
                            $record[$hName] = ['__ssid' => $currRawSs[$cIdx]];
                            $hasValue = true;
                        } else {
                            $record[$hName] = null;
                        }
                    }

                    if ($hasValue && ($rowFilter === null || $rowFilter($record))) {
                        if ($missingSsIds !== null) {
                            foreach ($record as $val) {
                                if (is_array($val) && isset($val['__ssid'])) {
                                    $missingSsIds[(int) $val['__ssid']] = true;
                                }
                            }
                        }
                        $rows[] = $record;
                    }
                }
            }
        }

        $xr->close();

        return $rows;
    }

    protected function hydrateSharedStringPlaceholders(array $rows, array $extraSsMap): array
    {
        foreach ($rows as &$row) {
            foreach ($row as &$val) {
                if (is_array($val) && array_key_exists('__ssid', $val)) {
                    $sid = (int) $val['__ssid'];
                    $val = $extraSsMap[$sid] ?? '';
                }
            }
            unset($val);
        }
        unset($row);

        return $rows;
    }
}
